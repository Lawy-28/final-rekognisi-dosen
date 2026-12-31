<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\FeedbackReport;
use App\Models\Notifikasi;
use App\Models\Rekognisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotifikasiPageTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dosenUser;
    private Dosen $dosen;
    private User $dosenLainUser;
    private Dosen $dosenLain;
    private User $tendikUser;
    private User $pjUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.notif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'can_access_super_admin' => true,
            'auth_provider' => 'local',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.notif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Andi Pratama, M.Kom.',
            'nip' => '198901010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->dosenLainUser = User::forceCreate([
            'email' => 'dosen.lain.notif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenLain = Dosen::create([
            'user_id' => $this->dosenLainUser->id,
            'nama_lengkap' => 'Herika Hayurani, M.Kom.',
            'nip' => '198901010002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.notif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Budi Santoso, S.Kom.',
            'nip' => '198901010003',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->pjUser = User::forceCreate([
            'email' => 'pj.notif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjUser->id,
            'nama_lengkap' => 'Mubarik Ahmad, S.Kom., M.Kom.',
            'nip' => '198901010004',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    public function test_dropdown_notifikasi_menampilkan_tombol_lihat_semua_notifikasi_di_semua_role_dan_mode(): void
    {
        // Operational mode (0 notifikasi -> tombol tetap tampil agar riwayat tetap bisa dibuka)
        foreach ([$this->adminUser, $this->dosenUser, $this->tendikUser, $this->pjUser] as $actor) {
            $this->actingAs($actor)
                ->get(route('home'))
                ->assertStatus(200)
                ->assertSee('Lihat Semua Notifikasi')
                ->assertSee(route('notifikasi.index'), false);
        }

        // Super Admin mode -> tombol mengarah ke route super-admin.notifikasi.index
        $this->actingAs($this->adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Lihat Semua Notifikasi')
            ->assertSee(route('super-admin.notifikasi.index'), false);
    }

    public function test_halaman_daftar_notifikasi_menampilkan_riwayat_dan_filter_dengan_benar(): void
    {
        Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Herika Hayurani, M.Kom.',
            'profile_pengirim' => '',
            'komentar' => 'Notifikasi lama sudah dibaca.',
            'status' => 'read',
            'url' => null,
            'created_at' => now()->subHours(2),
        ]);

        Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Mubarik Ahmad, S.Kom., M.Kom.',
            'profile_pengirim' => '',
            'komentar' => 'Notifikasi baru belum dibaca.',
            'status' => 'unread',
            'url' => null,
            'created_at' => now()->subMinutes(5),
        ]);

        // Filter Semua (terbaru di atas)
        $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.index'))
            ->assertStatus(200)
            ->assertSeeInOrder(['Notifikasi baru belum dibaca.', 'Notifikasi lama sudah dibaca.']);

        // Filter Belum Dibaca (panel daftar hanya memuat notifikasi unread)
        $unreadRes = $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.index', ['filter' => 'unread']));
        $unreadRes->assertStatus(200)
            ->assertViewHas('notifications', function ($paginator) {
                return $paginator->count() === 1
                    && $paginator->first()->komentar === 'Notifikasi baru belum dibaca.';
            });

        // Filter Sudah Dibaca (riwayat tetap tersimpan dan panel daftar hanya memuat notifikasi read)
        $readRes = $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.index', ['filter' => 'read']));
        $readRes->assertStatus(200)
            ->assertViewHas('notifications', function ($paginator) {
                return $paginator->count() === 1
                    && $paginator->first()->komentar === 'Notifikasi lama sudah dibaca.';
            });
    }

    public function test_membuka_detail_notifikasi_menandai_dibaca_dan_menampilkan_tujuan_valid(): void
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker IEEE',
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'tahun' => 2026,
            'status' => 'Disetujui',
        ]);

        $notif = Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Mubarik Ahmad, S.Kom., M.Kom.',
            'profile_pengirim' => '',
            'komentar' => 'Data rekognisi anda telah disetujui, silakan cek detail rekognisi.',
            'status' => 'unread',
            'url' => 'detail-rekognisi/' . $rekognisi->id,
            'created_at' => now(),
        ]);

        // Buka via AJAX JSON -> otomatis menandai read & mengembalikan target yang dapat dibuka
        $jsonRes = $this->actingAs($this->dosenUser)
            ->getJson(route('notifikasi.show', ['id' => $notif->id]));

        $jsonRes->assertStatus(200)
            ->assertJsonPath('notification.id', $notif->id)
            ->assertJsonPath('notification.status', 'read')
            ->assertJsonPath('notification.sender_display_name', 'Mubarik Ahmad, S.Kom., M.Kom.')
            ->assertJsonPath('notification.sender_role_badge', 'Penanggung Jawab')
            ->assertJsonPath('notification.type_label', 'Pengajuan Disetujui')
            ->assertJsonPath('notification.target.can_open', true)
            ->assertJsonPath('notification.target.url', '/detail-rekognisi/' . $rekognisi->id)
            ->assertJsonPath('counts.unread', 0)
            ->assertJsonPath('counts.read', 1);

        $this->assertDatabaseHas('notifikasi', [
            'id' => $notif->id,
            'status' => 'read',
        ]);

        // Buka via GET HTML langsung -> tampil detail lengkap & tombol Lihat Detail Rekognisi
        $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.show', ['id' => $notif->id]))
            ->assertStatus(200)
            ->assertSee('Data rekognisi anda telah disetujui, silakan cek detail rekognisi.')
            ->assertSee('Lihat Detail Rekognisi')
            ->assertSee('/detail-rekognisi/' . $rekognisi->id, false);
    }

    public function test_detail_notifikasi_menangani_tujuan_hilang_atau_tanpa_akses_serta_pengirim_sistem(): void
    {
        // 1. Data rekognisi milik dosen lain (tidak ada akses untuk $this->dosenUser)
        $rekognisiOrangLain = Rekognisi::create([
            'dosen_id' => $this->dosenLain->id,
            'nama_dosen' => $this->dosenLain->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Reviewer Eksternal',
            'penyelenggara' => 'ACM',
            'tingkat' => 'Internasional',
            'tahun' => 2026,
            'status' => 'Draft',
        ]);

        $notifUnauthorizedTarget = Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Sistem',
            'profile_pengirim' => '',
            'komentar' => 'Tautan uji menuju rekognisi yang tidak dimiliki pengguna.',
            'status' => 'unread',
            'url' => 'detail-rekognisi/' . $rekognisiOrangLain->id,
            'created_at' => now(),
        ]);

        $this->actingAs($this->dosenUser)
            ->getJson(route('notifikasi.show', ['id' => $notifUnauthorizedTarget->id]))
            ->assertStatus(200)
            ->assertJsonPath('notification.is_system_sender', true)
            ->assertJsonPath('notification.sender_display_name', 'Sistem Rekognisi Dosen')
            ->assertJsonPath('notification.target.can_open', false)
            ->assertJsonPath('notification.target.url', null);

        // 2. Data rekognisi sudah dihapus (ID tidak ada)
        $notifDeletedTarget = Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => '',
            'komentar' => 'Data rekognisi lama sudah dihapus.',
            'status' => 'unread',
            'url' => 'detail-rekognisi/999999',
            'created_at' => now(),
        ]);

        $this->actingAs($this->dosenUser)
            ->getJson(route('notifikasi.show', ['id' => $notifDeletedTarget->id]))
            ->assertStatus(200)
            ->assertJsonPath('notification.target.can_open', false)
            ->assertJsonPath('notification.target.url', null);
    }

    public function test_tandai_semua_sudah_dibaca_memperbarui_status_dan_riwayat_tetap_tersimpan(): void
    {
        Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => '',
            'komentar' => 'Notifikasi 1',
            'status' => 'unread',
            'created_at' => now()->subMinutes(10),
        ]);
        Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => '',
            'komentar' => 'Notifikasi 2',
            'status' => 'unread',
            'created_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($this->dosenUser)
            ->postJson(route('notifikasi.read-all'))
            ->assertStatus(200)
            ->assertJsonPath('counts.total', 2)
            ->assertJsonPath('counts.unread', 0)
            ->assertJsonPath('counts.read', 2);

        $this->assertEquals(2, Notifikasi::where('user_id', $this->dosenUser->id)->where('status', 'read')->count());
    }

    public function test_pengguna_tidak_dapat_mengakses_atau_mengubah_notifikasi_milik_pengguna_lain(): void
    {
        $notifMilikDosen = Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => '',
            'komentar' => 'Notifikasi rahasia milik Andi.',
            'status' => 'unread',
            'created_at' => now(),
        ]);

        // Dosen lain tidak boleh membuka detail (HTML, JSON, ?selected) maupun mark-as-read
        $this->actingAs($this->dosenLainUser)
            ->get(route('notifikasi.show', ['id' => $notifMilikDosen->id]))
            ->assertStatus(403);

        $this->actingAs($this->dosenLainUser)
            ->getJson(route('notifikasi.show', ['id' => $notifMilikDosen->id]))
            ->assertStatus(403);

        $this->actingAs($this->dosenLainUser)
            ->get(route('notifikasi.index', ['selected' => $notifMilikDosen->id]))
            ->assertStatus(403);

        $this->actingAs($this->dosenLainUser)
            ->postJson(route('notifikasi.read', ['id' => $notifMilikDosen->id]))
            ->assertStatus(403);

        // Status notifikasi milik Andi tetap unread
        $this->assertDatabaseHas('notifikasi', [
            'id' => $notifMilikDosen->id,
            'status' => 'unread',
        ]);
    }

    public function test_sinkronisasi_mode_admin_dan_mode_super_admin_serta_isolasi_layout(): void
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pembicara Seminar',
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        $notifRekognisi = Notifikasi::create([
            'user_id' => $this->adminUser->id,
            'nama_pengirim' => $this->dosen->nama_lengkap,
            'profile_pengirim' => '',
            'komentar' => 'Data rekognisi telah diajukan untuk diperiksa.',
            'status' => 'unread',
            'url' => 'detail-rekognisi/' . $rekognisi->id,
            'created_at' => now()->subMinutes(5),
        ]);

        $notifFeedback = Notifikasi::create([
            'user_id' => $this->adminUser->id,
            'nama_pengirim' => $this->dosen->nama_lengkap,
            'profile_pengirim' => '',
            'komentar' => 'Laporan & Saran baru: uji masukan.',
            'status' => 'unread',
            'url' => 'laporan-saran/99',
            'created_at' => now()->subMinutes(2),
        ]);

        // 1. Mode Admin: melihat kedua notifikasi, menggunakan layout operasional (tanpa super-admin-design-system)
        $adminPage = $this->actingAs($this->adminUser)->get(route('notifikasi.index'));
        $adminPage->assertStatus(200)
            ->assertSee('Data rekognisi telah diajukan untuk diperiksa.')
            ->assertSee('Laporan &amp; Saran baru: uji masukan.', false)
            ->assertDontSee('id="super-admin-design-system"', false);

        // 2. Beralih ke Mode Super Admin melalui endpoint resmi account.switch-mode
        $this->actingAs($this->adminUser)
            ->post(route('account.switch-mode'), ['mode' => 'super_admin'])
            ->assertRedirect(route('super-admin.dashboard'));

        // 3. Mode Super Admin: menggunakan layout Super Admin, menyembunyikan laporan-saran tanpa menghapus/mengubah statusnya
        $saPage = $this->actingAs($this->adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.notifikasi.index'));
        $saPage->assertStatus(200)
            ->assertSee('id="super-admin-design-system"', false)
            ->assertSee('Data rekognisi telah diajukan untuk diperiksa.')
            ->assertDontSee('Laporan &amp; Saran baru: uji masukan.', false);

        // 4. Membuka detail notifikasi di Mode Super Admin: status dibaca tersinkronisasi, mode tetap super_admin, tidak membuka link operasional langsung
        $saDetail = $this->actingAs($this->adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->getJson(route('super-admin.notifikasi.show', ['id' => $notifRekognisi->id]));

        $saDetail->assertStatus(200)
            ->assertJsonPath('notification.status', 'read')
            ->assertJsonPath('notification.target.can_open', false)
            ->assertJsonPath('counts.unread', 0);

        $this->assertEquals('super_admin', session('active_mode'));

        // 5. Laporan & Saran tetap unread & utuh saat kembali ke Mode Admin (tidak terhapus/terubah oleh Mode Super Admin)
        $this->assertDatabaseHas('notifikasi', [
            'id' => $notifRekognisi->id,
            'status' => 'read',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'id' => $notifFeedback->id,
            'status' => 'unread',
        ]);

        // 6. Kembali ke Mode Admin -> status dibaca notifRekognisi tersinkronisasi, jumlah total tetap 2 (tidak ada duplikasi)
        $this->actingAs($this->adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('account.switch-mode'), ['mode' => 'admin'])
            ->assertRedirect(route('home'));

        $this->assertEquals(2, Notifikasi::where('user_id', $this->adminUser->id)->count());
    }

    public function test_pagination_notifikasi_berfungsi_saat_jumlah_notifikasi_banyak(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            Notifikasi::create([
                'user_id' => $this->dosenUser->id,
                'nama_pengirim' => 'Admin FTI',
                'profile_pengirim' => '',
                'komentar' => "Notifikasi ke-{$i}",
                'status' => 'unread',
                'created_at' => now()->subMinutes(25 - $i),
            ]);
        }

        // Halaman 1 memuat 15 item terbaru (20..6)
        $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.index'))
            ->assertStatus(200)
            ->assertSee('Notifikasi ke-20')
            ->assertSee('Notifikasi ke-6')
            ->assertDontSee('Notifikasi ke-1"');

        // Halaman 2 memuat 5 item terlama (5..1)
        $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.index', ['page' => 2]))
            ->assertStatus(200)
            ->assertSee('Notifikasi ke-5')
            ->assertSee('Notifikasi ke-1');
    }

    public function test_seluruh_role_dapat_mengakses_halaman_notifikasi(): void
    {
        foreach ([$this->adminUser, $this->dosenUser, $this->tendikUser, $this->pjUser] as $actor) {
            Notifikasi::create([
                'user_id' => $actor->id,
                'nama_pengirim' => 'Admin FTI',
                'profile_pengirim' => '',
                'komentar' => 'Halo role ' . $actor->role,
                'status' => 'unread',
                'created_at' => now(),
            ]);

            $this->actingAs($actor)
                ->get(route('notifikasi.index'))
                ->assertStatus(200)
                ->assertSee('Halo role ' . $actor->role)
                ->assertSee('id="notifPageBackBtn"', false)
                ->assertSee('Kembali');
        }
    }

    public function test_tombol_kembali_mengingat_halaman_asal_lintas_filter_dan_detail_pada_semua_role(): void
    {
        $notif = Notifikasi::create([
            'user_id' => $this->dosenUser->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => '',
            'komentar' => 'Uji tombol kembali lintas filter dan detail.',
            'status' => 'unread',
            'created_at' => now(),
        ]);

        // 1. Buka Notifikasi dari halaman Rekognisi Dosen Hub
        $first = $this->actingAs($this->dosenUser)
            ->withHeader('Referer', url('/rekognisi-dosen-hub'))
            ->get(route('notifikasi.index'));

        $first->assertStatus(200)
            ->assertViewHas('backUrl', '/rekognisi-dosen-hub')
            ->assertSee('href="/rekognisi-dosen-hub" id="notifPageBackBtn"', false)
            ->assertSee('bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm', false);

        // 2. Pindah ke filter Belum Dibaca (Referer berasal dari halaman /notifikasi) -> halaman asal tetap diingat
        $filtered = $this->actingAs($this->dosenUser)
            ->withHeader('Referer', route('notifikasi.index'))
            ->get(route('notifikasi.index', ['filter' => 'unread']));

        $filtered->assertStatus(200)
            ->assertViewHas('backUrl', '/rekognisi-dosen-hub');

        // 3. Buka detail notifikasi -> halaman asal tetap /rekognisi-dosen-hub
        $detail = $this->actingAs($this->dosenUser)
            ->withHeader('Referer', route('notifikasi.index', ['filter' => 'unread']))
            ->get(route('notifikasi.show', ['id' => $notif->id]));

        $detail->assertStatus(200)
            ->assertViewHas('backUrl', '/rekognisi-dosen-hub');

        // 4. Verifikasi pada Admin, Tendik, dan Penanggung Jawab dari Sumber Daya
        foreach ([$this->adminUser, $this->tendikUser, $this->pjUser] as $actor) {
            $this->actingAs($actor)
                ->withHeader('Referer', url('/sumber-daya'))
                ->get(route('notifikasi.index'))
                ->assertStatus(200)
                ->assertViewHas('backUrl', '/sumber-daya');
        }
    }

    public function test_tombol_kembali_fallback_aman_dan_isolasi_mode_super_admin(): void
    {
        // 1. Tanpa Referer -> fallback ke Dashboard Operasional (/home)
        $this->actingAs($this->dosenUser)
            ->get(route('notifikasi.index'))
            ->assertStatus(200)
            ->assertViewHas('backUrl', route('home'));

        // 2. Referer eksternal (open redirect attempt) -> ditolak, fallback ke /home
        $this->actingAs($this->dosenUser)
            ->withHeader('Referer', 'https://evil.example.com/phishing')
            ->get(route('notifikasi.index'))
            ->assertStatus(200)
            ->assertViewHas('backUrl', route('home'));

        // 3. Referer rute khusus Admin oleh Dosen -> ditolak, fallback ke /home
        $this->actingAs($this->dosenUser)
            ->withHeader('Referer', url('/kepegawaian/admin/export'))
            ->get(route('notifikasi.index'))
            ->assertStatus(200)
            ->assertViewHas('backUrl', route('home'));

        // 4. Mode Super Admin dengan Referer operasional (/home) tanpa session sebelumnya -> ditolak, fallback ke Dashboard Super Admin
        $saWithOperationalRef = $this->actingAs($this->adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->withHeader('Referer', url('/home'))
            ->get(route('super-admin.notifikasi.index'));

        $saWithOperationalRef->assertStatus(200)
            ->assertViewHas('backUrl', route('super-admin.dashboard'));
        $this->assertEquals('super_admin', session('active_mode'));

        // 5. Mode Super Admin dari halaman Panduan Super Admin -> kembali ke /super-admin/panduan (tanpa pindah mode)
        $saFromPanduan = $this->actingAs($this->adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->withHeader('Referer', url('/super-admin/panduan'))
            ->get(route('super-admin.notifikasi.index'));

        $saFromPanduan->assertStatus(200)
            ->assertViewHas('backUrl', '/super-admin/panduan');
        $this->assertEquals('super_admin', session('active_mode'));
    }
}
