<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\SumberDaya;
use App\Models\User;
use App\Services\LdapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

class TendikRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dosenUser;
    private Dosen $dosen;
    private User $tendikUser;
    private Dosen $tendikDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'andreas.febrian@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Andreas Febrian, Ph.D.',
            'nip' => '1402021001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'no_telepon' => '08123456789',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        // Skenario 1: Tendik diangkat dari akun dosen
        $this->tendikUser = User::forceCreate([
            'email' => 'umikalsum.tendik@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $this->tendikDosen = Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Umi Kalsum, M.Kom.',
            'nip' => '1402021099',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'no_telepon' => '08123456700',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    public function test_admin_dapat_mengangkat_dosen_menjadi_tendik_lewat_detail_dosen(): void
    {
        $this->actingAs($this->adminUser)
            ->get('/detail-dosen/' . $this->dosen->id)
            ->assertStatus(200)
            ->assertSee('value="tendik"', false);

        $this->actingAs($this->adminUser)
            ->postJson(route('update.dosen'), [
                'id' => $this->dosen->id,
                'namaLengkap' => $this->dosen->nama_lengkap,
                'nip' => $this->dosen->nip,
                'fakultas' => $this->dosen->fakultas,
                'prodi' => $this->dosen->prodi,
                'nomerTelpon' => $this->dosen->no_telepon,
                'role' => 'tendik',
            ])
            ->assertStatus(200);

        $this->assertEquals('tendik', $this->dosenUser->fresh()->role);
    }

    public function test_tendik_bisa_login_dengan_akun_dan_password_pengujian_lokal(): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('authenticate')->never();
        });

        $response = $this->postJson('/login-check', [
            'email' => 'umikalsum.tendik@yarsi.ac.id',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('msg', 'Login berhasil.')
            ->assertJsonPath('user.role', 'tendik');

        $this->assertAuthenticatedAs($this->tendikUser);
    }

    public function test_dashboard_tendik_bisa_diakses_dan_menampilkan_data_konsisten_admin(): void
    {
        $response = $this->actingAs($this->tendikUser)->get('/home');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.home.home');
        $response->assertViewHas('totalRekognisi');
    }

    public function test_navbar_dropdown_profil_menampilkan_nama_asli_tendik_dan_akses_profile(): void
    {
        $response = $this->actingAs($this->tendikUser)->get('/home');

        $response->assertStatus(200);
        $response->assertSee($this->tendikDosen->nama_lengkap);
        $response->assertSee('Tendik');
        $response->assertSee('Logout');
        $response->assertSee('/profile');

        // Tendik yang diangkat dari dosen dapat mengakses halaman profil miliknya sendiri
        $this->actingAs($this->tendikUser)
            ->get('/profile')
            ->assertStatus(200)
            ->assertSee($this->tendikDosen->nama_lengkap);

        // Tendik dapat mengubah profil miliknya sendiri
        $this->actingAs($this->tendikUser)
            ->postJson('/update-dosen', [
                'id' => $this->tendikDosen->id,
                'namaLengkap' => 'Umi Kalsum, M.Kom.',
                'fakultas' => $this->tendikDosen->fakultas,
                'prodi' => $this->tendikDosen->prodi,
                'nomerTelpon' => '08123456701',
            ])
            ->assertStatus(200);
    }

    public function test_sidebar_tendik_hanya_menampilkan_5_menu_dan_tanpa_visi_misi(): void
    {
        $response = $this->actingAs($this->tendikUser)->get('/home');

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Dosen');
        $response->assertSee('Rekognisi Dosen');
        $response->assertSee('Rekognisi Lainnya');
        $response->assertSee('Sumber Daya');
        $response->assertDontSee('/visi-misi');
    }

    public function test_tendik_diblokir_dari_halaman_dan_endpoint_visi_misi(): void
    {
        $this->actingAs($this->tendikUser)->get('/visi-misi')->assertStatus(403);
        $this->actingAs($this->tendikUser)->post('/add-visi', ['visi' => 'Visi baru'])->assertStatus(403);
    }

    public function test_tendik_dapat_melihat_daftar_dan_detail_dosen_tetapi_read_only(): void
    {
        // Daftar Dosen
        $responseDosen = $this->actingAs($this->tendikUser)->get('/kelola-dosen');
        $responseDosen->assertStatus(200);
        $responseDosen->assertSee($this->dosen->nama_lengkap);
        $responseDosen->assertDontSee('Tambah Data Dosen');
        $responseDosen->assertDontSee('+ Data Dosen');

        // Detail Dosen
        $responseDetail = $this->actingAs($this->tendikUser)->get('/detail-dosen/' . $this->dosen->id);
        $responseDetail->assertStatus(200);
        $responseDetail->assertSee($this->dosen->nama_lengkap);
        $responseDetail->assertSee($this->dosen->nip);
        $responseDetail->assertSee('Kembali');
        $responseDetail->assertDontSee('Edit Dosen');
        $responseDetail->assertDontSee('Hapus Dosen');
        $responseDetail->assertDontSee('Simpan Perubahan');
        $responseDetail->assertDontSee('Unggah Foto Baru');
    }

    public function test_backend_menolak_tendik_menambah_mengubah_menghapus_atau_mengunggah_foto_dosen(): void
    {
        // Add Dosen ditolak
        $this->actingAs($this->tendikUser)->post('/add-dosen', [
            'namaLengkap' => 'Dosen Baru',
            'nip' => '1402021999',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'email' => 'dosen.baru@yarsi.ac.id',
            'password' => 'password',
            'nomerTelepon' => '08123456789',
        ])->assertStatus(403);

        // Update Dosen ditolak
        $this->actingAs($this->tendikUser)->postJson('/update-dosen', [
            'id' => $this->dosen->id,
            'namaLengkap' => 'Nama Diubah Oleh Tendik',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ])->assertStatus(403);

        // Delete Dosen ditolak
        $this->actingAs($this->tendikUser)->delete('/delete-dosen/' . $this->dosen->user_id)->assertStatus(403);

        // Delete Foto Dosen ditolak
        $this->actingAs($this->tendikUser)->postJson('/delete-foto-dosen', [
            'id' => $this->dosen->id,
        ])->assertStatus(403);
    }

    public function test_tendik_dapat_menambah_rekognisi_dosen_atas_nama_dosen_lain(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->tendikUser)->postJson('/add-rekognisi', [
            'dosen_id' => $this->dosen->id,
            'bentuk_rekognisi' => 'Pembicara Ilmiah AI Internasional',
            'tahun' => 2024,
            'penyelenggara' => 'IEEE Computer Society',
            'tingkat' => 'Internasional',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Data Rekognisi berhasil ditambahkan!');

        $this->assertDatabaseHas('rekognisi', [
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Pembicara Ilmiah AI Internasional',
            'tahun' => 2024,
            'status' => 'Draft',
        ]);
    }

    public function test_tendik_dapat_mengedit_rekognisi_berstatus_draft_tetapi_dilarang_memverifikasi(): void
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Visiting Scholar Kyoto Univ',
            'tahun' => 2024,
            'penyelenggara' => 'Kyoto University',
            'tingkat' => 'Internasional',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);

        // Tendik berhasil mengedit data rekognisi -> 200
        $this->actingAs($this->tendikUser)->postJson('/update-rekognisi', [
            'id' => $rekognisi->id,
            'bentuk_rekognisi' => 'Visiting Scholar Kyoto Univ Updated',
            'tahun' => 2025,
            'penyelenggara' => 'Kyoto University Japan',
            'tingkat' => 'Internasional',
            'status' => 'Draft',
        ])->assertStatus(200);

        $this->assertDatabaseHas('rekognisi', [
            'id' => $rekognisi->id,
            'dosen_id' => $this->dosen->id,
            'bentuk_rekognisi' => 'Visiting Scholar Kyoto Univ Updated',
            'tahun' => 2025,
            'penyelenggara' => 'Kyoto University Japan',
            'status' => 'Draft',
        ]);

        // Tendik dilarang menyetujui rekognisi -> 403
        $this->actingAs($this->tendikUser)->postJson('/update-rekognisi', [
            'id' => $rekognisi->id,
            'bentuk_rekognisi' => 'Visiting Scholar Kyoto Univ Updated',
            'tahun' => 2025,
            'penyelenggara' => 'Kyoto University Japan',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ])->assertStatus(403);
    }

    public function test_tendik_dapat_menghapus_rekognisi_yang_dibuat_admin_dosen_maupun_tendik_pada_semua_status(): void
    {
        // 1. Dibuat oleh Admin, status Draft
        $rekognisiAdmin = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Rekognisi Buatan Admin',
            'tahun' => 2024,
            'penyelenggara' => 'Kemdikbud',
            'tingkat' => 'Nasional',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);

        // 2. Dibuat oleh Dosen, status Diajukan
        $rekognisiDosen = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Rekognisi Buatan Dosen',
            'tahun' => 2024,
            'penyelenggara' => 'BRIN',
            'tingkat' => 'Nasional',
            'status' => 'Diajukan',
            'created_by' => $this->dosenUser->id,
        ]);

        // 3. Dibuat oleh Tendik, status Disetujui
        $rekognisiTendik = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Rekognisi Buatan Tendik',
            'tahun' => 2024,
            'penyelenggara' => 'DIKTI',
            'tingkat' => 'Nasional',
            'status' => 'Disetujui',
            'created_by' => $this->tendikUser->id,
        ]);

        // 4. Status Ditolak
        $rekognisiDitolak = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Rekognisi Ditolak',
            'tahun' => 2024,
            'penyelenggara' => 'Institusi Luar',
            'tingkat' => 'Regional',
            'status' => 'Ditolak',
            'created_by' => $this->adminUser->id,
        ]);

        // Tendik menghapus rekognisi buatan admin -> 200
        $this->actingAs($this->tendikUser)->delete('/delete-rekognisi/' . $rekognisiAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi', ['id' => $rekognisiAdmin->id]);

        // Tendik menghapus rekognisi buatan dosen -> 200
        $this->actingAs($this->tendikUser)->delete('/delete-rekognisi/' . $rekognisiDosen->id)->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi', ['id' => $rekognisiDosen->id]);

        // Tendik menghapus rekognisi buatan tendik sendiri -> 200
        $this->actingAs($this->tendikUser)->delete('/delete-rekognisi/' . $rekognisiTendik->id)->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi', ['id' => $rekognisiTendik->id]);

        // Tendik menghapus rekognisi berstatus ditolak -> 200
        $this->actingAs($this->tendikUser)->delete('/delete-rekognisi/' . $rekognisiDitolak->id)->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi', ['id' => $rekognisiDitolak->id]);
    }

    public function test_halaman_rekognisi_dosen_dan_rekognisi_lainnya_menampilkan_tombol_hapus_untuk_tendik(): void
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker 2024',
            'tahun' => 2024,
            'penyelenggara' => 'Kemdikbud',
            'tingkat' => 'Nasional',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);

        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Reviewer Jurnal Internasional',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Internasional',
            'penyelenggara_rekognisi' => 'Elsevier',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);

        // Halaman Rekognisi Dosen Hub
        $respHub = $this->actingAs($this->tendikUser)->get('/rekognisi-dosen-hub');
        $respHub->assertStatus(200);
        $respHub->assertSee('deleteDataRekognisiHub');

        // Halaman Sub-Menu Rekognisi
        $respSub = $this->actingAs($this->tendikUser)->get('/rekognisi-dosen');
        $respSub->assertStatus(200);
        $respSub->assertSee('deleteDataRekognisi');

        // Halaman Rekognisi Lainnya
        $respRl = $this->actingAs($this->tendikUser)->get('/rekognisi-lainnya');
        $respRl->assertStatus(200);
        $respRl->assertSee('hapusRekognisiLainnya');
    }

    public function test_tendik_dapat_mengajukan_rekognisi_atas_nama_dosen(): void
    {
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker 2024',
            'tahun' => 2024,
            'penyelenggara' => 'Kemdikbud',
            'tingkat' => 'Nasional',
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($this->tendikUser)->postJson('/update-rekognisi', [
            'id' => $rekognisi->id,
            'bentuk_rekognisi' => 'Keynote Speaker 2024',
            'tahun' => 2024,
            'penyelenggara' => 'Kemdikbud',
            'tingkat' => 'Nasional',
            'status' => 'Diajukan',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Diajukan', $rekognisi->fresh()->status);
    }

    public function test_tendik_dapat_mengajukan_delapan_jenis_sub_rekognisi_dari_draft_menjadi_diajukan(): void
    {
        // 1. Publikasi
        $pub = \App\Models\Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Paper AI Health',
            'jenis' => 'Jurnal Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'kontributor' => 'Penulis Pertama',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Paper AI Health',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $pub->fresh()->status);

        // 2. HKI
        $hki = \App\Models\Hki::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis' => 'Hak Cipta',
            'judul' => 'Aplikasi Telemedicine YARSI',
            'hak_cipta' => 'EC00202499',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-hki', [
            'id' => $hki->id,
            'jenis' => 'Hak Cipta',
            'judul' => 'Aplikasi Telemedicine YARSI',
            'tahun' => 2024,
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $hki->fresh()->status);

        // 3. Penelitian
        $penelitian = \App\Models\Penelitian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Riset Bioinformatika Terapan',
            'jabatan' => 'Ketua Peneliti',
            'besaran_dana' => 75000000,
            'sumber_dana' => 'DIKTI',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-penelitian', [
            'id' => $penelitian->id,
            'jabatan' => 'Ketua Peneliti',
            'judul' => 'Riset Bioinformatika Terapan',
            'tahun' => 2024,
            'besaran_dana' => 75000000,
            'sumber_dana' => 'DIKTI',
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $penelitian->fresh()->status);

        // 4. Pengabdian
        $pengabdian = \App\Models\Pengabdian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua Pelaksana',
            'besaran_dana' => 25000000,
            'sumber_dana' => 'Internal YARSI',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-pengabdian', [
            'id' => $pengabdian->id,
            'jabatan' => 'Ketua Pelaksana',
            'tahun' => 2024,
            'besaran_dana' => 25000000,
            'sumber_dana' => 'Internal YARSI',
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $pengabdian->fresh()->status);

        // 5. Visiting Lecture
        $vl = \App\Models\VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu di UTM Malaysia',
            'institusi_tujuan' => 'Universiti Teknologi Malaysia',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Deep Learning in Medicine',
            'tahun_kegiatan' => 2024,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-visiting-lecture', [
            'id' => $vl->id,
            'judul_kegiatan' => 'Kuliah Tamu di UTM Malaysia',
            'institusi_tujuan' => 'Universiti Teknologi Malaysia',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Deep Learning in Medicine',
            'tahun_kegiatan' => 2024,
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $vl->fresh()->status);

        // 6. Penghargaan
        $ph = \App\Models\Penghargaan::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_penghargaan' => 'Peneliti Muda Terbaik',
            'jenis_penghargaan' => 'Sains dan Teknologi',
            'instansi_pemberi' => 'Kemdikbudristek',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-penghargaan', [
            'id' => $ph->id,
            'nama_penghargaan' => 'Peneliti Muda Terbaik',
            'jenis_penghargaan' => 'Sains dan Teknologi',
            'instansi_pemberi' => 'Kemdikbudristek',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2024,
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $ph->fresh()->status);

        // 7. Sertifikasi
        $st = \App\Models\Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Keahlian Cloud Computing',
            'no_registrasi_pendidik' => 'CC-987654',
            'no_sk' => 'SK-KOMINFO-2024',
            'tahun_sertifikasi' => 2024,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-sertifikasi', [
            'id' => $st->id,
            'jenis_sertifikasi' => 'Sertifikasi Keahlian Cloud Computing',
            'no_registrasi_pendidik' => 'CC-987654',
            'no_sk' => 'SK-KOMINFO-2024',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2024,
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $st->fresh()->status);

        // 8. Anggota Profesi
        $ap = \App\Models\AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'Asosiasi Ilmuwan Data Indonesia',
            'jenis_organisasi' => 'Profesi',
            'peran_jabatan' => 'Anggota Dewan Pakar',
            'periode_keanggotaan' => '2024 - 2027',
            'instansi_profesi' => 'AIDI Pusat',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-anggota-profesi', [
            'id' => $ap->id,
            'nama_organisasi' => 'Asosiasi Ilmuwan Data Indonesia',
            'jenis_organisasi' => 'Profesi',
            'peran_jabatan' => 'Anggota Dewan Pakar',
            'periode_keanggotaan' => '2024 - 2027',
            'instansi_profesi' => 'AIDI Pusat',
            'status' => 'Diajukan',
        ])->assertStatus(200);
        $this->assertEquals('Diajukan', $ap->fresh()->status);
    }

    public function test_tendik_dapat_mengedit_sub_rekognisi_tetapi_dilarang_memverifikasi_atau_mengedit_status_terkunci(): void
    {
        $pub = \App\Models\Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Paper Asli',
            'jenis' => 'Jurnal Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'kontributor' => 'Penulis Pertama',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);

        // Tendik berhasil mengedit isi data berstatus Draft -> 200
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Korespondensi',
            'judul' => 'Judul Diubah Oleh Tendik',
            'jenis' => 'Jurnal Internasional Terindeks Scopus',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'Elsevier',
            'tahun' => 2025,
            'status' => 'Draft',
        ])->assertStatus(200);

        $this->assertDatabaseHas('publikasi', [
            'id' => $pub->id,
            'dosen_id' => $this->dosen->id,
            'judul' => 'Judul Diubah Oleh Tendik',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);

        // Tendik mencoba menyetujui -> 403
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Judul Diubah Oleh Tendik',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'status' => 'Disetujui',
        ])->assertStatus(403);

        // Tendik mencoba menolak -> 403
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Judul Diubah Oleh Tendik',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'status' => 'Ditolak',
        ])->assertStatus(403);

        // Tendik mencoba mengedit data yang sudah Diajukan -> 403
        $pub->update(['status' => 'Diajukan']);
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Ubah Saat Diajukan',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'status' => 'Draft',
        ])->assertStatus(403);

        // Tendik mencoba mengedit data yang sudah Disetujui -> 403
        $pub->update(['status' => 'Disetujui']);
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Ubah Saat Disetujui',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'status' => 'Draft',
        ])->assertStatus(403);

        // Tendik mencoba mengajukan data yang statusnya bukan Draft (misal sudah Disetujui) -> 400
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Pertama',
            'judul' => 'Paper Asli',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'status' => 'Diajukan',
        ])->assertStatus(400);
    }

    public function test_tendik_dapat_menambah_rekognisi_lainnya_atas_nama_dosen_lain(): void
    {
        $response = $this->actingAs($this->tendikUser)->postJson('/rekognisi-lainnya/simpan', [
            'dosen_id' => $this->dosen->id,
            'judul_rekognisi' => 'Reviewer Hibah Riset Internasional',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Internasional',
            'penyelenggara_rekognisi' => 'Global Science Fund',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Data Rekognisi Lainnya berhasil ditambahkan!');

        $this->assertDatabaseHas('rekognisi_lainnyas', [
            'dosen_id' => $this->dosen->id,
            'judul_rekognisi' => 'Reviewer Hibah Riset Internasional',
            'status' => 'Draft',
        ]);

        $this->assertDatabaseHas('rekognisi', [
            'dosen_id' => $this->dosen->id,
            'bentuk_rekognisi' => 'Reviewer Hibah Riset Internasional',
            'kategori' => 'Rekognisi Lainnya',
            'status' => 'Draft',
        ]);
    }

    public function test_tendik_dapat_mengedit_rekognisi_lainnya_tetapi_dilarang_memverifikasi_atau_mengedit_status_terkunci(): void
    {
        $rlAdmin = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Penasihat Ahli IT Admin',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kominfo',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);

        $rlTendik = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Penasihat Ahli IT Tendik',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kominfo',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);

        // Tendik berhasil mengedit rekognisi lainnya buatan admin -> 200
        $this->actingAs($this->tendikUser)->postJson('/rekognisi-lainnya/' . $rlAdmin->id . '/update', [
            'judul_rekognisi' => 'Judul Diubah Tendik',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Internasional',
            'penyelenggara_rekognisi' => 'Kominfo RI',
            'status' => 'Draft',
        ])->assertStatus(200);

        $this->assertDatabaseHas('rekognisi_lainnyas', [
            'id' => $rlAdmin->id,
            'dosen_id' => $this->dosen->id,
            'judul_rekognisi' => 'Judul Diubah Tendik',
            'tahun_rekognisi' => 2025,
            'status' => 'Draft',
        ]);

        // Tendik mencoba menyetujui -> 403
        $this->actingAs($this->tendikUser)->postJson('/rekognisi-lainnya/' . $rlAdmin->id . '/update', [
            'judul_rekognisi' => 'Penasihat Ahli IT Admin',
            'tahun_rekognisi' => 2024,
            'status' => 'Disetujui',
        ])->assertStatus(403);

        // Tendik mencoba mengedit jika status sudah Disetujui -> 403
        $rlAdmin->update(['status' => 'Disetujui']);
        $this->actingAs($this->tendikUser)->postJson('/rekognisi-lainnya/' . $rlAdmin->id . '/update', [
            'judul_rekognisi' => 'Penasihat Ahli IT Admin Gagal',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Draft',
        ])->assertStatus(403);

        // Tendik dapat menghapus rekognisi lainnya milik admin -> 200
        $this->actingAs($this->tendikUser)->deleteJson('/rekognisi-lainnya/' . $rlAdmin->id . '/hapus')->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi_lainnyas', ['id' => $rlAdmin->id]);

        // Tendik dapat menghapus rekognisi lainnya milik sendiri -> 200
        $this->actingAs($this->tendikUser)->deleteJson('/rekognisi-lainnya/' . $rlTendik->id . '/hapus')->assertStatus(200);
        $this->assertDatabaseMissing('rekognisi_lainnyas', ['id' => $rlTendik->id]);
    }

    public function test_tendik_bisa_hapus_seluruh_jenis_sub_rekognisi_tanpa_dibatasi_pembuat(): void
    {
        // 1. Publikasi buatan admin
        $pubAdmin = \App\Models\Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Paper Admin',
            'jenis' => 'Jurnal Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2024,
            'kontributor' => 'Penulis Pertama',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-publikasi/' . $pubAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('publikasi', ['id' => $pubAdmin->id]);

        // 2. HKI buatan admin
        $hkiAdmin = \App\Models\Hki::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis' => 'Hak Cipta',
            'judul' => 'Sistem AI YARSI',
            'hak_cipta' => 'EC00202401',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-hki/' . $hkiAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('hki', ['id' => $hkiAdmin->id]);

        // 3. Penelitian buatan admin
        $penelitianAdmin = \App\Models\Penelitian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Riset Komputasi Medis',
            'jabatan' => 'Ketua Peneliti',
            'besaran_dana' => 50000000,
            'sumber_dana' => 'DIKTI',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-penelitian/' . $penelitianAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('penelitian', ['id' => $penelitianAdmin->id]);

        // 4. Pengabdian buatan admin
        $pengabdianAdmin = \App\Models\Pengabdian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua Pelaksana',
            'besaran_dana' => 20000000,
            'sumber_dana' => 'Internal',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-pengabdian/' . $pengabdianAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('pengabdian', ['id' => $pengabdianAdmin->id]);

        // 5. Visiting Lecture buatan admin
        $vlAdmin = \App\Models\VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu Osaka Univ',
            'institusi_tujuan' => 'Osaka University',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Bioinformatics',
            'tahun_kegiatan' => 2024,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-visiting-lecture/' . $vlAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('visiting_lectures', ['id' => $vlAdmin->id]);

        // 6. Penghargaan buatan admin
        $phAdmin = \App\Models\Penghargaan::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_penghargaan' => 'Dosen Berprestasi Nasional',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'Kemdikbud',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2024,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-penghargaan/' . $phAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('penghargaans', ['id' => $phAdmin->id]);

        // 7. Sertifikasi buatan admin
        $stAdmin = \App\Models\Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Pendidik',
            'no_registrasi_pendidik' => 'REG-12345678',
            'no_sk' => 'SK-2024-001',
            'tahun_sertifikasi' => 2024,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-sertifikasi/' . $stAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('sertifikasis', ['id' => $stAdmin->id]);

        // 8. Anggota Profesi buatan admin
        $apAdmin = \App\Models\AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'IEEE Indonesia Section',
            'jenis_organisasi' => 'Profesi',
            'peran_jabatan' => 'Member',
            'periode_keanggotaan' => '2024 - Sekarang',
            'instansi_profesi' => 'IEEE',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->getJson('/delete-anggota-profesi/' . $apAdmin->id)->assertStatus(200);
        $this->assertDatabaseMissing('anggota_profesis', ['id' => $apAdmin->id]);
    }

    public function test_tendik_dapat_melihat_dan_mengunduh_sumber_daya_tetapi_tidak_bisa_unggah_atau_hapus(): void
    {
        $file = UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf');

        $sumberDaya = SumberDaya::create([
            'file_path' => 'storage/file/file-rekognisi/panduan.pdf',
            'nama_file' => 'panduan.pdf',
            'tipe' => 'pdf',
            'size' => 102400,
            'uploaded_at' => now(),
        ]);

        // Tendik bisa melihat daftar sumber daya
        $this->actingAs($this->tendikUser)->get('/sumber-daya')->assertStatus(200);

        // Tendik dilarang mengunggah sumber daya -> 403
        $this->actingAs($this->tendikUser)->post('/upload-sumber-daya', [
            'namaFile' => 'Ilegal Upload',
            'file' => $file,
        ])->assertStatus(403);

        // Tendik dilarang menghapus sumber daya -> 403
        $this->actingAs($this->tendikUser)->delete('/delete-sumber-daya/' . $sumberDaya->id)->assertStatus(403);
    }

    public function test_hak_akses_admin_dan_dosen_tetap_berfungsi_seperti_sebelumnya(): void
    {
        // Admin bisa akses visi misi
        $this->actingAs($this->adminUser)->get('/visi-misi')->assertStatus(200);

        // Dosen bisa melihat detail dirinya dan mengedit nomor telepon
        $this->actingAs($this->dosenUser)->get('/detail-dosen/' . $this->dosen->id)->assertStatus(200);

        // Dosen dilarang akses visi misi -> 403
        $this->actingAs($this->dosenUser)->get('/visi-misi')->assertStatus(403);
    }

    public function test_tendik_dapat_mengedit_seluruh_sepuluh_jenis_rekognisi_berstatus_draft(): void
    {
        // 1. Rekognisi
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Bentuk Awal Rekognisi',
            'tahun' => 2023,
            'penyelenggara' => 'Kemdikbud',
            'tingkat' => 'Nasional',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-rekognisi', [
            'id' => $rekognisi->id,
            'bentuk_rekognisi' => 'Bentuk Rekognisi Baru',
            'tahun' => 2024,
            'penyelenggara' => 'Kemdikbudristek',
            'tingkat' => 'Internasional',
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('rekognisi', [
            'id' => $rekognisi->id,
            'dosen_id' => $this->dosen->id,
            'bentuk_rekognisi' => 'Bentuk Rekognisi Baru',
            'status' => 'Draft',
        ]);

        // 2. Publikasi
        $pub = \App\Models\Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'Judul Awal Publikasi',
            'jenis' => 'Jurnal Nasional',
            'penerbit' => 'Penerbit A',
            'tahun' => 2023,
            'kontributor' => 'Penulis Pertama',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-publikasi', [
            'id' => $pub->id,
            'kontributor' => 'Penulis Korespondensi',
            'judul' => 'Judul Baru Publikasi',
            'jenis' => 'Jurnal Internasional',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'Elsevier',
            'tahun' => 2024,
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('publikasi', [
            'id' => $pub->id,
            'dosen_id' => $this->dosen->id,
            'judul' => 'Judul Baru Publikasi',
            'status' => 'Draft',
        ]);

        // 3. HKI
        $hki = \App\Models\Hki::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis' => 'Hak Cipta',
            'judul' => 'Judul Awal HKI',
            'hak_cipta' => 'EC001122',
            'tahun' => 2023,
            'status' => 'Draft',
            'created_by' => $this->dosenUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-hki', [
            'id' => $hki->id,
            'jenis' => 'Paten',
            'judul' => 'Judul Baru HKI',
            'tahun' => 2024,
            'hak_cipta' => 'EC001122-REV',
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('hki', [
            'id' => $hki->id,
            'dosen_id' => $this->dosen->id,
            'judul' => 'Judul Baru HKI',
            'status' => 'Draft',
        ]);

        // 4. Penelitian
        $penelitian = \App\Models\Penelitian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Anggota Peneliti',
            'judul' => 'Judul Awal Penelitian',
            'besaran_dana' => 30000000,
            'sumber_dana' => 'Internal',
            'tahun' => 2023,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-penelitian', [
            'id' => $penelitian->id,
            'jabatan' => 'Ketua Peneliti',
            'judul' => 'Judul Baru Penelitian',
            'tahun' => 2024,
            'besaran_dana' => 60000000,
            'sumber_dana' => 'Kemenristek',
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('penelitian', [
            'id' => $penelitian->id,
            'dosen_id' => $this->dosen->id,
            'judul' => 'Judul Baru Penelitian',
            'jabatan' => 'Ketua Peneliti',
            'status' => 'Draft',
        ]);

        // 5. Pengabdian
        $pengabdian = \App\Models\Pengabdian::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Anggota Pelaksana',
            'besaran_dana' => 10000000,
            'sumber_dana' => 'Internal',
            'tahun' => 2023,
            'status' => 'Draft',
            'created_by' => $this->dosenUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-pengabdian', [
            'id' => $pengabdian->id,
            'jabatan' => 'Ketua Pelaksana',
            'tahun' => 2024,
            'besaran_dana' => 20000000,
            'sumber_dana' => 'Hibah Pengabdian Masyarakat',
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('pengabdian', [
            'id' => $pengabdian->id,
            'dosen_id' => $this->dosen->id,
            'jabatan' => 'Ketua Pelaksana',
            'status' => 'Draft',
        ]);

        // 6. Visiting Lecture
        $vl = \App\Models\VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu Awal',
            'institusi_tujuan' => 'Univ A',
            'tingkat_rekognisi' => 'Nasional',
            'topik' => 'AI',
            'tahun_kegiatan' => 2023,
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-visiting-lecture', [
            'id' => $vl->id,
            'judul_kegiatan' => 'Kuliah Tamu Diperbarui',
            'institusi_tujuan' => 'Univ Tokyo',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Advanced AI',
            'tahun_kegiatan' => 2024,
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('visiting_lectures', [
            'id' => $vl->id,
            'dosen_id' => $this->dosen->id,
            'judul_kegiatan' => 'Kuliah Tamu Diperbarui',
            'status' => 'Draft',
        ]);

        // 7. Penghargaan
        $ph = \App\Models\Penghargaan::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_penghargaan' => 'Penghargaan Awal',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'Instansi A',
            'tingkat_penghargaan' => 'Lokal',
            'tahun' => 2023,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-penghargaan', [
            'id' => $ph->id,
            'nama_penghargaan' => 'Penghargaan Terbaik 2024',
            'jenis_penghargaan' => 'Sains',
            'instansi_pemberi' => 'Kemdikbud',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2024,
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('penghargaans', [
            'id' => $ph->id,
            'dosen_id' => $this->dosen->id,
            'nama_penghargaan' => 'Penghargaan Terbaik 2024',
            'status' => 'Draft',
        ]);

        // 8. Sertifikasi
        $st = \App\Models\Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Awal',
            'no_registrasi_pendidik' => 'REG-111',
            'no_sk' => 'SK-001',
            'tahun_sertifikasi' => 2023,
            'status' => 'Draft',
            'created_by' => $this->dosenUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-sertifikasi', [
            'id' => $st->id,
            'jenis_sertifikasi' => 'Sertifikasi Keahlian AI',
            'no_registrasi_pendidik' => 'REG-222',
            'no_sk' => 'SK-002',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2024,
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('sertifikasis', [
            'id' => $st->id,
            'dosen_id' => $this->dosen->id,
            'jenis_sertifikasi' => 'Sertifikasi Keahlian AI',
            'status' => 'Draft',
        ]);

        // 9. Anggota Profesi
        $ap = \App\Models\AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'Organisasi Awal',
            'jenis_organisasi' => 'Profesi',
            'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2023',
            'instansi_profesi' => 'Instansi A',
            'status' => 'Draft',
            'created_by' => $this->tendikUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/update-anggota-profesi', [
            'id' => $ap->id,
            'nama_organisasi' => 'IEEE Computer Society',
            'jenis_organisasi' => 'Profesi Internasional',
            'peran_jabatan' => 'Senior Member',
            'periode_keanggotaan' => '2024 - 2027',
            'instansi_profesi' => 'IEEE',
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('anggota_profesis', [
            'id' => $ap->id,
            'dosen_id' => $this->dosen->id,
            'nama_organisasi' => 'IEEE Computer Society',
            'status' => 'Draft',
        ]);

        // 10. Rekognisi Lainnya
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Judul Awal Rekognisi Lainnya',
            'tahun_rekognisi' => 2023,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Penyelenggara A',
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);
        $this->actingAs($this->tendikUser)->postJson('/rekognisi-lainnya/' . $rl->id . '/update', [
            'judul_rekognisi' => 'Judul Baru Rekognisi Lainnya',
            'tahun_rekognisi' => 2024,
            'tingkat_rekognisi' => 'Internasional',
            'penyelenggara_rekognisi' => 'UNESCO',
            'status' => 'Draft',
        ])->assertStatus(200);
        $this->assertDatabaseHas('rekognisi_lainnyas', [
            'id' => $rl->id,
            'dosen_id' => $this->dosen->id,
            'judul_rekognisi' => 'Judul Baru Rekognisi Lainnya',
            'status' => 'Draft',
        ]);

        // Verifikasi Halaman Detail Rekognisi & Rekognisi Lainnya menampilkan tombol Edit dan Ubah untuk Tendik
        $detailRek = $this->actingAs($this->tendikUser)->get('/detail-rekognisi/' . $rekognisi->id);
        $detailRek->assertStatus(200);
        $detailRek->assertSee('Edit Rekognisi');
        $detailRek->assertSee('btnUbahRekognisi');

        $detailRl = $this->actingAs($this->tendikUser)->get('/rekognisi-lainnya/' . $rl->id);
        $detailRl->assertStatus(200);
        $detailRl->assertSee('Edit Rekognisi');
        $detailRl->assertSee('btnUbah');
    }

    public function test_tendik_dapat_mengajukan_dan_mengedit_draft_lama_publikasi_dan_sertifikasi_tanpa_tingkat_rekognisi(): void
    {
        // 1. Draft lama Publikasi dengan tingkat_rekognisi = null
        $legacyPublikasi = \App\Models\Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Publikasi Legacy Tanpa Tingkat',
            'jenis' => 'Jurnal Nasional',
            'penerbit' => 'Universitas YARSI',
            'tahun' => 2022,
            'tingkat_rekognisi' => null,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);

        // Tendik dapat mengedit draft lama tanpa dipaksa mengisi tingkat_rekognisi
        $this->actingAs($this->tendikUser)
            ->postJson('/update-publikasi', [
                'id' => $legacyPublikasi->id,
                'kontributor' => 'Penulis Utama',
                'judul' => 'Publikasi Legacy Diedit Tendik',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'Universitas YARSI',
                'tahun' => 2022,
                'status' => 'Draft',
            ])
            ->assertStatus(200);
        $this->assertSame('Publikasi Legacy Diedit Tendik', $legacyPublikasi->fresh()->judul);

        // Tendik dapat mengajukan Draft lama -> Diajukan tanpa tingkat_rekognisi
        $this->actingAs($this->tendikUser)
            ->postJson('/update-publikasi', [
                'id' => $legacyPublikasi->id,
                'kontributor' => 'Penulis Utama',
                'judul' => 'Publikasi Legacy Diedit Tendik',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'Universitas YARSI',
                'tahun' => 2022,
                'status' => 'Diajukan',
            ])
            ->assertStatus(200);
        $this->assertSame('Diajukan', $legacyPublikasi->fresh()->status);

        // Tendik tetap tidak boleh memverifikasi (Disetujui / Ditolak)
        $this->actingAs($this->tendikUser)
            ->postJson('/update-publikasi', [
                'id' => $legacyPublikasi->id,
                'kontributor' => 'Penulis Utama',
                'judul' => 'Publikasi Legacy Diedit Tendik',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'Universitas YARSI',
                'tahun' => 2022,
                'status' => 'Disetujui',
            ])
            ->assertStatus(403);

        // 2. Draft lama Sertifikasi dengan tingkat_rekognisi = null
        $legacySertifikasi = \App\Models\Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Serdos',
            'no_registrasi_pendidik' => 'REG-OLD-001',
            'no_sk' => 'SK-OLD-001',
            'tingkat_rekognisi' => null,
            'tahun_sertifikasi' => 2022,
            'status' => 'Draft',
            'created_by' => $this->adminUser->id,
        ]);

        // Tendik dapat mengedit draft lama Sertifikasi tanpa tingkat_rekognisi
        $this->actingAs($this->tendikUser)
            ->postJson('/update-sertifikasi', [
                'id' => $legacySertifikasi->id,
                'jenis_sertifikasi' => 'Serdos Revisi',
                'no_registrasi_pendidik' => 'REG-OLD-001',
                'no_sk' => 'SK-OLD-001',
                'tahun_sertifikasi' => 2022,
                'status' => 'Draft',
            ])
            ->assertStatus(200);
        $this->assertSame('Serdos Revisi', $legacySertifikasi->fresh()->jenis_sertifikasi);

        // Tendik dapat mengajukan Draft lama Sertifikasi -> Diajukan tanpa tingkat_rekognisi
        $this->actingAs($this->tendikUser)
            ->postJson('/update-sertifikasi', [
                'id' => $legacySertifikasi->id,
                'jenis_sertifikasi' => 'Serdos Revisi',
                'no_registrasi_pendidik' => 'REG-OLD-001',
                'no_sk' => 'SK-OLD-001',
                'tahun_sertifikasi' => 2022,
                'status' => 'Diajukan',
            ])
            ->assertStatus(200);
        $this->assertSame('Diajukan', $legacySertifikasi->fresh()->status);

        // Tendik tetap tidak boleh membuat Sertifikasi baru tanpa tingkat_rekognisi (422)
        $this->actingAs($this->tendikUser)
            ->postJson('/add-sertifikasi', [
                'id_dosen' => $this->dosen->id,
                'nama_dosen' => $this->dosen->nama_lengkap,
                'jenis_sertifikasi' => 'Serdos Baru',
                'no_registrasi_pendidik' => 'REG-NEW-001',
                'no_sk' => 'SK-NEW-001',
                'tahun_sertifikasi' => 2025,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tingkat_rekognisi');
    }
}
