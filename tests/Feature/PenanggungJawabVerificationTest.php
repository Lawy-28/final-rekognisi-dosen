<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenanggungJawabVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $pjTiUser;
    private Dosen $pjTiDosen;
    private User $dosenTiUser;
    private Dosen $dosenTi;
    private User $dosenPdSiUser;
    private Dosen $dosenPdSi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        // Penanggung Jawab Prodi Teknik Informatika (misal: Mubarik Ahmad)
        $this->pjTiUser = User::forceCreate([
            'email' => 'mubarik.ahmad@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        $this->pjTiDosen = Dosen::create([
            'user_id' => $this->pjTiUser->id,
            'nama_lengkap' => 'Mubarik Ahmad, S.Kom., M.Kom.',
            'nip' => '11111111',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        // Dosen satu prodi (Teknik Informatika)
        $this->dosenTiUser = User::forceCreate([
            'email' => 'andreas.febrian@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenTi = Dosen::create([
            'user_id' => $this->dosenTiUser->id,
            'nama_lengkap' => 'Andreas Febrian, Ph.D.',
            'nip' => '22222222',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        // Dosen berbeda prodi (Perpustakaan Sains Informasi)
        $this->dosenPdSiUser = User::forceCreate([
            'email' => 'herika.hayurani@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenPdSi = Dosen::create([
            'user_id' => $this->dosenPdSiUser->id,
            'nama_lengkap' => 'Herika Hayurani, M.Kom.',
            'nip' => '33333333',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Perpustakaan Sains Informasi',
        ]);
    }

    public function test_admin_dapat_mengangkat_dosen_menjadi_penanggung_jawab(): void
    {
        $this->actingAs($this->adminUser)
            ->postJson(route('update.dosen'), [
                'id' => $this->dosenTi->id,
                'namaLengkap' => $this->dosenTi->nama_lengkap,
                'nip' => $this->dosenTi->nip,
                'fakultas' => $this->dosenTi->fakultas,
                'prodi' => $this->dosenTi->prodi,
                'nomerTelpon' => '08123456789',
                'role' => 'penanggung_jawab',
            ])
            ->assertStatus(200);

        $this->assertEquals('penanggung_jawab', $this->dosenTiUser->fresh()->role);
    }

    public function test_ac1_sistem_menampilkan_pengajuan_sesuai_kewenangan_prodi_penanggung_jawab(): void
    {
        Rekognisi::create([
            'dosen_id' => $this->dosenTi->id,
            'nama_dosen' => $this->dosenTi->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker TI',
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'tahun' => 2025,
            'status' => 'Diajukan',
        ]);

        Rekognisi::create([
            'dosen_id' => $this->dosenPdSi->id,
            'nama_dosen' => $this->dosenPdSi->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Reviewer Jurnal PDSI',
            'penyelenggara' => 'Perpusnas',
            'tingkat' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Diajukan',
        ]);

        $response = $this->actingAs($this->pjTiUser)
            ->getJson(route('search.rekognisi.hub', ['status' => 'Diajukan']));

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertCount(1, $data);
        $this->assertEquals('Keynote Speaker TI', $data[0]['bentuk_rekognisi']);
    }

    public function test_ac2_penanggung_jawab_dapat_menyetujui_atau_menolak_dan_mencatat_komentar_prodi_kewenangannya(): void
    {
        $pengajuan = Rekognisi::create([
            'dosen_id' => $this->dosenTi->id,
            'nama_dosen' => $this->dosenTi->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Juri Lomba Nasional TI',
            'penyelenggara' => 'Kemendikbud',
            'tingkat' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Diajukan',
        ]);

        // 0. Dosen mengajukan rekognisi -> PJ satu prodi & Admin harus mendapat notifikasi
        $this->actingAs($this->dosenTiUser)
            ->postJson(route('update.rekognisi'), [
                'id' => $pengajuan->id,
                'bentuk_rekognisi' => $pengajuan->bentuk_rekognisi,
                'penyelenggara' => $pengajuan->penyelenggara,
                'tingkat' => $pengajuan->tingkat,
                'tahun' => $pengajuan->tahun,
                'status' => 'Diajukan',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->pjTiUser->id,
            'url' => 'detail-rekognisi/' . $pengajuan->id,
        ]);

        // 1. Setujui pengajuan
        $this->actingAs($this->pjTiUser)
            ->postJson(route('update.rekognisi'), [
                'id' => $pengajuan->id,
                'bentuk_rekognisi' => $pengajuan->bentuk_rekognisi,
                'penyelenggara' => $pengajuan->penyelenggara,
                'tingkat' => $pengajuan->tingkat,
                'tahun' => $pengajuan->tahun,
                'status' => 'Disetujui',
            ])
            ->assertStatus(200);

        $this->assertEquals('Disetujui', $pengajuan->fresh()->status);

        // 2. Tambahkan catatan/komentar verifikasi
        $this->actingAs($this->pjTiUser)
            ->postJson(route('add.komentar.rekognisi'), [
                'rekognisi_id' => (string) $pengajuan->id,
                'isi_komentar' => 'Bukti sertifikat valid dan disetujui oleh PJ Prodi TI.',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('komentar_rekognisi', [
            'rekognisi_id' => $pengajuan->id,
            'nama_lengkap' => $this->pjTiDosen->nama_lengkap,
            'komentar' => 'Bukti sertifikat valid dan disetujui oleh PJ Prodi TI.',
        ]);
    }

    public function test_ac3_penanggung_jawab_ditolak_saat_memverifikasi_pengajuan_prodi_lain(): void
    {
        $pengajuanProdiLain = Rekognisi::create([
            'dosen_id' => $this->dosenPdSi->id,
            'nama_dosen' => $this->dosenPdSi->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Narasumber Workshop PDSI',
            'penyelenggara' => 'Perpusnas',
            'tingkat' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Diajukan',
        ]);

        // 1. Akses halaman detail prodi lain harus ditolak 403
        $this->actingAs($this->pjTiUser)
            ->get(route('detail.rekognisi', $pengajuanProdiLain->id))
            ->assertStatus(403);

        // 2. Percobaan menyetujui pengajuan prodi lain harus ditolak 403
        $this->actingAs($this->pjTiUser)
            ->postJson(route('update.rekognisi'), [
                'id' => $pengajuanProdiLain->id,
                'bentuk_rekognisi' => $pengajuanProdiLain->bentuk_rekognisi,
                'penyelenggara' => $pengajuanProdiLain->penyelenggara,
                'tingkat' => $pengajuanProdiLain->tingkat,
                'tahun' => $pengajuanProdiLain->tahun,
                'status' => 'Disetujui',
            ])
            ->assertStatus(403);

        // Status di database tetap 'Diajukan' (tidak berubah)
        $this->assertEquals('Diajukan', $pengajuanProdiLain->fresh()->status);

        // 3. Percobaan memberi komentar verifikasi pada prodi lain harus ditolak 403
        $this->actingAs($this->pjTiUser)
            ->postJson(route('add.komentar.rekognisi'), [
                'rekognisi_id' => (string) $pengajuanProdiLain->id,
                'isi_komentar' => 'Komentar lintas prodi tidak sah',
            ])
            ->assertStatus(403);
    }

    public function test_penanggung_jawab_tetap_bisa_menambahkan_rekognisi_miliknya_sendiri(): void
    {
        $this->actingAs($this->pjTiUser)
            ->postJson(route('rekognisi-lainnya.store'), [
                'judul_rekognisi' => 'Rekognisi Pribadi PJ',
                'tahun_rekognisi' => 2025,
                'tingkat_rekognisi' => 'Nasional',
                'penyelenggara_rekognisi' => 'Universitas YARSI',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('rekognisi_lainnyas', [
            'dosen_id' => $this->pjTiDosen->id,
            'judul_rekognisi' => 'Rekognisi Pribadi PJ',
            'status' => 'Draft',
        ]);
    }

    public function test_pj_sidebar_menampilkan_menu_verifikasi_kecuali_visi_misi(): void
    {
        $response = $this->actingAs($this->pjTiUser)->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Dosen');
        $response->assertSee(route('rekognisi.dosen.hub'));
        $response->assertSee(route('rekognisi-lainnya.index'));
        $response->assertSee('/sumber-daya');
        $response->assertDontSee('/visi-misi');
    }

    public function test_pj_dashboard_menampilkan_tabel_data_dosen_mengikuti_tampilan_admin(): void
    {
        $response = $this->actingAs($this->pjTiUser)->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Data Dosen');
        $response->assertSee($this->dosenTi->nama_lengkap);
    }

    public function test_penanggung_jawab_dapat_mengakses_profile_dan_navbar_menampilkan_nama_asli(): void
    {
        $homeResponse = $this->actingAs($this->pjTiUser)->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee($this->pjTiDosen->nama_lengkap);
        $homeResponse->assertSee('Penanggung Jawab');
        $homeResponse->assertSee('/profile');

        $profileResponse = $this->actingAs($this->pjTiUser)->get('/profile');
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee($this->pjTiDosen->nama_lengkap);
        $profileResponse->assertSee('Penanggung Jawab');
    }

    public function test_penanggung_jawab_dapat_kelola_rekognisi_sendiri_tetapi_tidak_bisa_hapus_atau_ubah_kolaborasi_milik_dosen_lain(): void
    {
        $pengajuanDosenLain = Rekognisi::create([
            'dosen_id' => $this->dosenTi->id,
            'nama_dosen' => $this->dosenTi->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pengajuan Dosen Lain',
            'penyelenggara' => 'DIKTI',
            'tingkat' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Diajukan',
        ]);

        // 1. Halaman daftar rekognisi menampilkan tombol tambah bagi PJ
        $this->actingAs($this->pjTiUser)
            ->get(route('rekognisi.dosen'))
            ->assertStatus(200)
            ->assertSee('data-modal-target="tambahRekognisiModal"', false);

        // 2. PJ bisa menambah rekognisi miliknya sendiri
        $this->actingAs($this->pjTiUser)
            ->postJson(route('add.rekognisi'), [
                'bentuk_rekognisi' => 'Keynote Speaker Pribadi PJ',
                'penyelenggara' => 'Universitas YARSI',
                'tingkat' => 'Nasional',
                'tahun' => 2025,
            ])
            ->assertStatus(200);

        $rekognisiPj = Rekognisi::where('dosen_id', $this->pjTiDosen->id)
            ->where('bentuk_rekognisi', 'Keynote Speaker Pribadi PJ')
            ->first();
        $this->assertNotNull($rekognisiPj);

        // 3. PJ bisa menambah kolaborator pada rekognisi miliknya sendiri
        $this->actingAs($this->pjTiUser)
            ->postJson(route('add.kolaborasi.rekognisi'), [
                'rekognisi_id' => (string) $rekognisiPj->id,
                'dosen_id' => (string) $this->dosenTi->id,
            ])
            ->assertStatus(200);

        // 4. PJ tidak boleh menambah kolaborator pada rekognisi dosen lain
        $this->actingAs($this->pjTiUser)
            ->postJson(route('add.kolaborasi.rekognisi'), [
                'rekognisi_id' => (string) $pengajuanDosenLain->id,
                'dosen_id' => (string) $this->pjTiDosen->id,
            ])
            ->assertStatus(403);

        // 5. PJ tidak boleh menghapus rekognisi milik dosen lain
        $this->actingAs($this->pjTiUser)
            ->deleteJson(route('delete.rekognisi', $pengajuanDosenLain->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('rekognisi', [
            'id' => $pengajuanDosenLain->id,
        ]);

        // 6. PJ boleh menghapus rekognisi miliknya sendiri
        $this->actingAs($this->pjTiUser)
            ->deleteJson(route('delete.rekognisi', $rekognisiPj->id))
            ->assertStatus(200);

        $this->assertDatabaseMissing('rekognisi', [
            'id' => $rekognisiPj->id,
        ]);
    }
}
