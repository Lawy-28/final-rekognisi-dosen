<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Penghargaan;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use App\Models\VisitingLecture;
use App\Services\RekognisiLevelStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardRekognisiLevelChartTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $pjUser;
    protected User $dosenUserA;
    protected User $dosenUserB;
    protected Dosen $dosenA;
    protected Dosen $dosenB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.chart@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->pjUser = User::forceCreate([
            'email' => 'pj.chart@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);

        Dosen::create([
            'user_id' => $this->pjUser->id,
            'nip' => '198001010001',
            'nama_lengkap' => 'PJ Chart',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->dosenUserA = User::forceCreate([
            'email' => 'dosen.a@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosenA = Dosen::create([
            'user_id' => $this->dosenUserA->id,
            'nip' => '198501010001',
            'nama_lengkap' => 'Dr. Dosen A',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->dosenUserB = User::forceCreate([
            'email' => 'dosen.b@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosenB = Dosen::create([
            'user_id' => $this->dosenUserB->id,
            'nip' => '198501010002',
            'nama_lengkap' => 'Dr. Dosen B',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    /**
     * AC 1: Grafik hanya menghitung data milik dosen yang sedang login dari 4 modul bertingkat.
     */
    public function test_dosen_melihat_persentase_level_hanya_dari_data_miliknya_sendiri(): void
    {
        // Data Dosen A (4 modul bertingkat, masing-masing 1 berstatus Disetujui -> 25% per level)
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'Kuliah Tamu AI',
            'institusi_tujuan' => 'UI',
            'tingkat_rekognisi' => 'Nasional',
            'topik' => 'Machine Learning',
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);

        RekognisiLainnya::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_rekognisi' => 'Reviewer Jurnal Wilayah',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Regional',
            'penyelenggara_rekognisi' => 'APTIKOM DKI',
            'status' => 'Disetujui',
        ]);

        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Dosen Berprestasi',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'Universitas YARSI',
            'tingkat_penghargaan' => 'Lokal',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // Data milik Dosen B (tidak boleh ikut terhitung saat Dosen A login)
        for ($i = 0; $i < 5; $i++) {
            Rekognisi::create([
                'dosen_id' => $this->dosenB->id,
                'nama_dosen' => $this->dosenB->nama_lengkap,
                'kategori' => 'Rekognisi',
                'bentuk_rekognisi' => 'Narasumber',
                'tahun' => 2025,
                'penyelenggara' => 'Kampus',
                'tingkat' => 'Lokal',
                'status' => 'Disetujui',
            ]);
        }

        $response = $this->actingAs($this->dosenUserA)->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Persentase Level Rekognisi');
        $response->assertSee('id="rekognisiLevelChart"', false);
        $response->assertDontSee('Data Rekognisi Belum Tersedia');

        $stats = $response->viewData('rekognisiLevelStats');
        $this->assertFalse($stats['is_empty']);
        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(100.0, $stats['total_percentage']);

        $byKey = collect($stats['levels'])->keyBy('key');
        $this->assertEquals(1, $byKey['internasional']['count']);
        $this->assertEquals(25.0, $byKey['internasional']['percentage']);
        $this->assertEquals(1, $byKey['nasional']['count']);
        $this->assertEquals(25.0, $byKey['nasional']['percentage']);
        $this->assertEquals(1, $byKey['regional']['count']);
        $this->assertEquals(25.0, $byKey['regional']['percentage']);
        $this->assertEquals(1, $byKey['lokal']['count']);
        $this->assertEquals(25.0, $byKey['lokal']['percentage']);
    }

    /**
     * Memastikan hanya data berstatus "Disetujui" yang masuk ke perhitungan.
     */
    public function test_hanya_rekognisi_berstatus_disetujui_yang_dihitung(): void
    {
        // Disetujui: 1 Internasional + 1 Nasional
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote',
            'tahun' => 2025,
            'penyelenggara' => 'ACM',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Best Paper',
            'jenis_penghargaan' => 'Riset',
            'instansi_pemberi' => 'BRIN',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // Status Diproses, Ditolak, Draft -> harus diabaikan
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Juri',
            'tahun' => 2025,
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Lokal',
            'status' => 'Diproses',
        ]);

        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'Seminar Ditolak',
            'institusi_tujuan' => 'Kampus X',
            'tingkat_rekognisi' => 'Regional',
            'topik' => 'Security',
            'tahun_kegiatan' => 2025,
            'status' => 'Ditolak',
        ]);

        RekognisiLainnya::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_rekognisi' => 'Draft Rekognisi',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Lokal',
            'penyelenggara_rekognisi' => 'Internal',
            'status' => 'Draft',
        ]);

        $stats = RekognisiLevelStatisticsService::getForDosen($this->dosenA->id);

        $this->assertFalse($stats['is_empty']);
        $this->assertEquals(2, $stats['total']);
        $this->assertEquals(100.0, $stats['total_percentage']);

        $byKey = collect($stats['levels'])->keyBy('key');
        $this->assertEquals(50.0, $byKey['internasional']['percentage']);
        $this->assertEquals(50.0, $byKey['nasional']['percentage']);
        $this->assertEquals(0.0, $byKey['regional']['percentage']);
        $this->assertEquals(0.0, $byKey['lokal']['percentage']);
    }

    /**
     * Memastikan tingkat "Regional" (Rekognisi/VL/Lainnya) dan "Wilayah" (Penghargaan)
     * digabungkan ke kategori "Regional / Wilayah".
     */
    public function test_tingkat_regional_dan_wilayah_digabung_menjadi_satu_kategori(): void
    {
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pembicara',
            'tahun' => 2025,
            'penyelenggara' => 'LLDIKTI III',
            'tingkat' => 'Regional',
            'status' => 'Disetujui',
        ]);

        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Dosen Terbaik Wilayah',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'LLDIKTI III',
            'tingkat_penghargaan' => 'Wilayah',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture',
            'institusi_tujuan' => 'ITB',
            'tingkat_rekognisi' => 'Nasional',
            'topik' => 'Cloud',
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);

        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture 2',
            'institusi_tujuan' => 'UGM',
            'tingkat_rekognisi' => 'Nasional',
            'topik' => 'AI',
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);

        $stats = RekognisiLevelStatisticsService::getForDosen($this->dosenA->id);
        $byKey = collect($stats['levels'])->keyBy('key');

        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(2, $byKey['regional']['count']);
        $this->assertEquals(50.0, $byKey['regional']['percentage']);
        $this->assertEquals(2, $byKey['nasional']['count']);
        $this->assertEquals(50.0, $byKey['nasional']['percentage']);
    }

    /**
     * AC 2: Total persentase seluruh level selalu tepat 100% pada berbagai pembagian ganjil.
     */
    public function test_total_persentase_selalu_tepat_100_persen_pada_pembagian_ganjil(): void
    {
        $testCases = [
            ['internasional' => 1, 'nasional' => 1, 'regional' => 1, 'lokal' => 0], // total 3
            ['internasional' => 1, 'nasional' => 1, 'regional' => 1, 'lokal' => 4], // total 7
            ['internasional' => 2, 'nasional' => 1, 'regional' => 0, 'lokal' => 0], // total 3
            ['internasional' => 1, 'nasional' => 2, 'regional' => 3, 'lokal' => 5], // total 11
            ['internasional' => 0, 'nasional' => 0, 'regional' => 0, 'lokal' => 1], // total 1
        ];

        foreach ($testCases as $counts) {
            $percentages = RekognisiLevelStatisticsService::calculatePercentages($counts, 1);
            $this->assertEquals(
                100.0,
                round(array_sum($percentages), 1),
                'Total persentase harus tepat 100.0% untuk distribusi: ' . json_encode($counts)
            );
        }
    }

    /**
     * AC 3: Dosen tanpa rekognisi Disetujui melihat kondisi kosong (empty state) tanpa error.
     */
    public function test_dosen_tanpa_data_rekognisi_disetujui_menampilkan_empty_state(): void
    {
        // Hanya punya data berstatus Diproses (tidak ada yang Disetujui)
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Moderator',
            'tahun' => 2025,
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Lokal',
            'status' => 'Diproses',
        ]);

        $response = $this->actingAs($this->dosenUserA)->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Persentase Level Rekognisi');
        $response->assertSee('Data Rekognisi Belum Tersedia');
        $response->assertDontSee('id="rekognisiLevelChart"', false);

        $stats = $response->viewData('rekognisiLevelStats');
        $this->assertTrue($stats['is_empty']);
        $this->assertEquals(0, $stats['total']);
        $this->assertEquals(0.0, $stats['total_percentage']);
    }

    /**
     * Memastikan grafik persentase level rekognisi hanya tampil di role dosen (tidak tampil di admin & PJ).
     */
    public function test_grafik_persentase_level_hanya_tampil_untuk_role_dosen(): void
    {
        $adminResponse = $this->actingAs($this->adminUser)->get(route('home'));
        $adminResponse->assertStatus(200);
        $this->assertNull($adminResponse->viewData('rekognisiLevelStats'));
        $adminResponse->assertDontSee('id="cardPersentaseLevelRekognisi"', false);

        $pjResponse = $this->actingAs($this->pjUser)->get(route('home'));
        $pjResponse->assertStatus(200);
        $this->assertNull($pjResponse->viewData('rekognisiLevelStats'));
        $pjResponse->assertDontSee('id="cardPersentaseLevelRekognisi"', false);
    }

    /**
     * Memastikan baris pada tabel rekognisi dengan kategori selain 'Rekognisi' tidak ikut terhitung.
     */
    public function test_baris_rekognisi_dengan_kategori_lain_tidak_ikut_terhitung(): void
    {
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Publikasi',
            'bentuk_rekognisi' => 'Jurnal',
            'tahun' => 2025,
            'penyelenggara' => 'Elsevier',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        $stats = RekognisiLevelStatisticsService::getForDosen($this->dosenA->id);

        $this->assertTrue($stats['is_empty']);
        $this->assertEquals(0, $stats['total']);
    }
}
