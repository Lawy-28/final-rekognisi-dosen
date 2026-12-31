<?php

namespace Tests\Feature;

use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\Penghargaan;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use App\Models\VisitingLecture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RekognisiFilterJenisLevelTest extends TestCase
{
    use RefreshDatabase;

    private User $dosenUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.filter@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Filter Tester, M.Kom.',
            'nip' => '198801010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        // 1. Rekognisi (Internasional & Lokal)
        Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker IEEE',
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pembicara Seminar Kampus',
            'penyelenggara' => 'Universitas YARSI',
            'tingkat' => 'Lokal',
            'tahun' => 2024,
            'status' => 'Draft',
        ]);

        // 2. Rekognisi Lainnya (Nasional)
        RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Reviewer Jurnal Sinta 2',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'APTIKOM',
            'status' => 'Disetujui',
        ]);

        // 3. Visiting Lecture (Internasional)
        VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture AI',
            'institusi_tujuan' => 'NTU Singapore',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'Deep Learning',
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);

        // 4. Penghargaan (Wilayah)
        Penghargaan::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_penghargaan' => 'Dosen Berprestasi LLDIKTI III',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'LLDIKTI III',
            'tingkat_penghargaan' => 'Wilayah',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // 5. Anggota Profesi (Nasional)
        AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'APTIKOM',
            'jenis_organisasi' => 'Nasional',
            'peran_jabatan' => 'Pengurus Asosiasi',
            'periode_keanggotaan' => '2024-2027',
            'instansi_profesi' => 'APTIKOM Pusat',
            'status' => 'Disetujui',
        ]);
    }

    public function test_ac1_hub_memfilter_berdasarkan_jenis_dan_level(): void
    {
        // Filter jenis=Rekognisi Lainnya + level=Nasional (jenis yang mendukung Level)
        $response = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'jenis' => 'Rekognisi Lainnya',
            'tingkat' => 'Nasional',
        ]));

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'kategori' => 'Rekognisi Lainnya',
                'tingkat' => 'Nasional',
            ]);

        // Filter level=Internasional (semua jenis) -> harus dapat Rekognisi + Visiting Lecture (2 data)
        $responseIntl = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'tingkat' => 'Internasional',
        ]));

        $responseIntl->assertStatus(200)->assertJsonCount(2);
    }

    public function test_anggota_profesi_diperlakukan_tanpa_level_pada_hub_dan_filter(): void
    {
        // Tambahkan Anggota Profesi dengan jenis_organisasi "Internasional" dan nilai bebas "a"
        $apIntl = AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'ACM International',
            'jenis_organisasi' => 'Internasional',
            'peran_jabatan' => 'Member',
            'periode_keanggotaan' => '2025-2028',
            'instansi_profesi' => 'ACM',
            'status' => 'Disetujui',
        ]);

        $apBebas = AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'Organisasi Uji',
            'jenis_organisasi' => 'a',
            'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2025',
            'instansi_profesi' => 'Instansi Uji',
            'status' => 'Draft',
        ]);

        // 1. Filter jenis=Anggota Profesi mengembalikan seluruh data Anggota Profesi dengan tingkat=null (tampil "-")
        $resJenis = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'jenis' => 'Anggota Profesi',
        ]));

        $resJenis->assertStatus(200)->assertJsonCount(3);
        foreach ($resJenis->json() as $row) {
            $this->assertSame('Anggota Profesi', $row['kategori']);
            $this->assertNull($row['tingkat']);
        }

        // 2. Kombinasi filter jenis=Anggota Profesi + status=Draft + tahun=2025 tetap bekerja
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi.hub', [
                'jenis' => 'Anggota Profesi',
                'status' => 'Draft',
                'tahun' => '2025',
            ]))
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'kategori' => 'Anggota Profesi',
                'tingkat' => null,
                'status' => 'Draft',
            ]);

        // 3. Filter Level umum (Nasional, Internasional, a) TIDAK mencocokkan Anggota Profesi
        $resNasional = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'tingkat' => 'Nasional',
        ]));
        $resNasional->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['kategori' => 'Rekognisi Lainnya'])
            ->assertJsonMissing(['kategori' => 'Anggota Profesi']);

        $resIntl = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'tingkat' => 'Internasional',
        ]));
        $resIntl->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonMissing(['kategori' => 'Anggota Profesi']);

        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi.hub', ['tingkat' => 'a']))
            ->assertStatus(200)
            ->assertJsonCount(0);

        // 4. Filter jenis=Anggota Profesi + tingkat=Nasional mengembalikan 0 (konsisten dengan HKI/Penelitian/Pengabdian)
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi.hub', [
                'jenis' => 'Anggota Profesi',
                'tingkat' => 'Nasional',
            ]))
            ->assertStatus(200)
            ->assertJsonCount(0);

        // 5. Data asli jenis_organisasi pada database tetap utuh
        $this->assertDatabaseHas('anggota_profesis', [
            'id' => $apIntl->id,
            'jenis_organisasi' => 'Internasional',
        ]);
        $this->assertDatabaseHas('anggota_profesis', [
            'id' => $apBebas->id,
            'jenis_organisasi' => 'a',
        ]);
    }

    public function test_dropdown_hub_tanpa_badge_level_untuk_anggota_profesi_pada_semua_role(): void
    {
        $admin = User::forceCreate([
            'email' => 'admin.hub.ap@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $tendik = User::forceCreate([
            'email' => 'tendik.hub.ap@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $pj = User::forceCreate([
            'email' => 'pj.hub.ap@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $pj->id,
            'nama_lengkap' => 'PJ Teknik Informatika',
            'nip' => '198801010002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        foreach ([$admin, $tendik, $pj, $this->dosenUser] as $actor) {
            $page = $this->actingAs($actor)->get(route('rekognisi.dosen.hub'));
            $page->assertStatus(200)
                ->assertSee('<option value="Anggota Profesi" data-has-level="0">Anggota Profesi</option>', false)
                ->assertDontSee('<option value="Anggota Profesi" data-has-level="1">★ Anggota Profesi</option>', false)
                ->assertSee('<option value="Rekognisi" data-has-level="1">★ Rekognisi</option>', false)
                ->assertSee('<option value="Sertifikasi" data-has-level="1">★ Sertifikasi</option>', false);

            $json = $this->actingAs($actor)->getJson(route('search.rekognisi.hub', [
                'jenis' => 'Anggota Profesi',
            ]));
            $json->assertStatus(200)
                ->assertJsonCount(1)
                ->assertJsonFragment([
                    'kategori' => 'Anggota Profesi',
                    'tingkat' => null,
                ]);
        }
    }

    public function test_ac1_setiap_modul_berlevel_memfilter_berdasarkan_tingkat(): void
    {
        // Modul Rekognisi -> Lokal
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi', ['tingkat' => 'Lokal']))
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['bentuk_rekognisi' => 'Pembicara Seminar Kampus']);

        // Modul Rekognisi Lainnya -> Nasional
        $this->actingAs($this->dosenUser)
            ->getJson(route('rekognisi-lainnya.search', ['tingkat' => 'Nasional']))
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['judul_rekognisi' => 'Reviewer Jurnal Sinta 2']);

        // Modul Visiting Lecture -> Internasional
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.visiting-lecture', ['tingkat' => 'Internasional']))
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['judul_kegiatan' => 'Guest Lecture AI']);

        // Modul Penghargaan -> Regional / Wilayah
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.penghargaan', ['tingkat' => 'Regional']))
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['nama_penghargaan' => 'Dosen Berprestasi LLDIKTI III']);
    }

    public function test_ac2_mengembalikan_kosong_bila_tidak_ada_data_sesuai_filter(): void
    {
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi.hub', [
                'jenis' => 'Visiting Lecture',
                'tingkat' => 'Lokal',
            ]))
            ->assertStatus(200)
            ->assertJsonCount(0);

        $this->actingAs($this->dosenUser)
            ->getJson(route('search.penghargaan', ['tingkat' => 'Internasional']))
            ->assertStatus(200)
            ->assertJsonCount(0);
    }

    public function test_ac3_reset_filter_menampilkan_seluruh_data_tanpa_penyaringan(): void
    {
        // Tanpa parameter filter (setelah reset) -> semua 6 data muncul di Hub
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi.hub'))
            ->assertStatus(200)
            ->assertJsonCount(6);

        // Tanpa parameter filter di modul Rekognisi -> semua 2 data muncul
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.rekognisi'))
            ->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_dropdown_dan_tombol_reset_tampil_pada_halaman_modul_berlevel(): void
    {
        $this->actingAs($this->dosenUser)->get(route('rekognisi.dosen.hub'))
            ->assertStatus(200)
            ->assertSee('filterJenisRekognisiHub')
            ->assertSee('filterLevelRekognisiHub')
            ->assertSee('btnResetFilterRekognisiHub');

        $this->actingAs($this->dosenUser)->get(route('rekognisi.dosen'))
            ->assertStatus(200)
            ->assertSee('filterTingkatRekognisi')
            ->assertSee('btnResetFilterRekognisi');

        $this->actingAs($this->dosenUser)->get(route('rekognisi-lainnya.index'))
            ->assertStatus(200)
            ->assertSee('filterTingkat')
            ->assertSee('btnResetFilterRekognisiLainnya');

        $this->actingAs($this->dosenUser)->get('/visiting-lecture')
            ->assertStatus(200)
            ->assertSee('filterTingkatVisitingLecture')
            ->assertSee('btnResetFilterVisitingLecture');

        $this->actingAs($this->dosenUser)->get('/penghargaan')
            ->assertStatus(200)
            ->assertSee('filterTingkatPenghargaan')
            ->assertSee('btnResetFilterPenghargaan');
    }

    public function test_filter_tetap_terjaga_setelah_hapus_data_visiting_lecture(): void
    {
        $vlLokal1 = VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu Lokal 1',
            'institusi_tujuan' => 'Kampus Lokal A',
            'tingkat_rekognisi' => 'Lokal',
            'topik' => 'Topik A',
            'tahun_kegiatan' => 2023,
            'status' => 'Draft',
        ]);

        $vlLokal2 = VisitingLecture::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu Lokal 2',
            'institusi_tujuan' => 'Kampus Lokal B',
            'tingkat_rekognisi' => 'Lokal',
            'topik' => 'Topik B',
            'tahun_kegiatan' => 2023,
            'status' => 'Draft',
        ]);

        // Pastikan halaman menggunakan FilterStateHelper dan refresh via AJAX setelah hapus (tanpa window.location.reload)
        $this->actingAs($this->dosenUser)->get('/visiting-lecture')
            ->assertStatus(200)
            ->assertSee('FilterStateHelper.restoreAndApply')
            ->assertSee('FilterStateHelper.syncUrl')
            ->assertSee('searchDataVisitingLecture();', false);

        // Hapus salah satu data Lokal 2023
        $this->actingAs($this->dosenUser)
            ->getJson('/delete-visiting-lecture/' . $vlLokal1->id)
            ->assertStatus(200);

        // Re-query dengan filter Lokal + 2023 hanya mengembalikan sisa data Lokal 2023 (tidak bocor ke Internasional/tahun lain)
        $this->actingAs($this->dosenUser)
            ->getJson(route('search.visiting-lecture', [
                'tingkat' => 'Lokal',
                'tahun' => 2023,
            ]))
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['judul_kegiatan' => $vlLokal2->judul_kegiatan])
            ->assertJsonMissing(['judul_kegiatan' => 'Guest Lecture AI']);
    }
}
