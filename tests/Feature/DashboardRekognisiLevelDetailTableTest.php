<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Hki;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\Penghargaan;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\User;
use App\Models\VisitingLecture;
use App\Services\RekognisiLevelStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardRekognisiLevelDetailTableTest extends TestCase
{
    use RefreshDatabase;

    protected User $dosenUserA;
    protected User $dosenUserB;
    protected Dosen $dosenA;
    protected Dosen $dosenB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosenUserA = User::forceCreate([
            'email' => 'dosen.detail.a@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosenA = Dosen::create([
            'user_id' => $this->dosenUserA->id,
            'nip' => '198601010001',
            'nama_lengkap' => 'Dr. Detail A',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->dosenUserB = User::forceCreate([
            'email' => 'dosen.detail.b@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosenB = Dosen::create([
            'user_id' => $this->dosenUserB->id,
            'nip' => '198601010002',
            'nama_lengkap' => 'Dr. Detail B',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    public function test_detail_table_calculates_only_4_level_types_approved_for_logged_in_dosen_with_shared_denominator(): void
    {
        // 4 jenis rekognisi berlevel (Disetujui) untuk Dosen A -> Total = 10 data
        // 1) Rekognisi: 2 Internasional + 3 Lokal (1 jenis memiliki beberapa level!)
        for ($i = 0; $i < 2; $i++) {
            Rekognisi::create([
                'dosen_id' => $this->dosenA->id,
                'nama_dosen' => $this->dosenA->nama_lengkap,
                'kategori' => 'Rekognisi',
                'bentuk_rekognisi' => 'Keynote ' . $i,
                'tahun' => 2025,
                'penyelenggara' => 'IEEE',
                'tingkat' => 'Internasional',
                'status' => 'Disetujui',
            ]);
        }
        for ($i = 0; $i < 3; $i++) {
            Rekognisi::create([
                'dosen_id' => $this->dosenA->id,
                'nama_dosen' => $this->dosenA->nama_lengkap,
                'kategori' => 'Rekognisi',
                'bentuk_rekognisi' => 'Juri Lokal ' . $i,
                'tahun' => 2025,
                'penyelenggara' => 'YARSI',
                'tingkat' => 'Lokal',
                'status' => 'Disetujui',
            ]);
        }

        // 2) Visiting Lecture: 1 Internasional
        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture Abroad',
            'institusi_tujuan' => 'NUS',
            'tingkat_rekognisi' => 'Internasional',
            'topik' => 'AI',
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);

        // 3) Penghargaan: 2 Nasional + 1 Wilayah (harus digabung ke Regional / Wilayah)
        for ($i = 0; $i < 2; $i++) {
            Penghargaan::create([
                'dosen_id' => $this->dosenA->id,
                'nama_dosen' => $this->dosenA->nama_lengkap,
                'nama_penghargaan' => 'Penghargaan Nasional ' . $i,
                'jenis_penghargaan' => 'Akademik',
                'instansi_pemberi' => 'Kemdikbud',
                'tingkat_penghargaan' => 'Nasional',
                'tahun' => 2025,
                'status' => 'Disetujui',
            ]);
        }
        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Penghargaan Wilayah',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'LLDIKTI III',
            'tingkat_penghargaan' => 'Wilayah',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // 4) Rekognisi Lainnya: 1 Regional (harus digabung ke Regional / Wilayah)
        RekognisiLainnya::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_rekognisi' => 'Reviewer Regional',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Regional',
            'penyelenggara_rekognisi' => 'APTIKOM',
            'status' => 'Disetujui',
        ]);

        // Data NON-Disetujui (harus diabaikan)
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pending',
            'tahun' => 2025,
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Nasional',
            'status' => 'Diproses',
        ]);
        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Ditolak',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Lokal',
            'tahun' => 2025,
            'status' => 'Ditolak',
        ]);

        // Data level kosong / tidak valid (harus diabaikan)
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Tanpa Tingkat',
            'tahun' => 2025,
            'penyelenggara' => 'YARSI',
            'tingkat' => '',
            'status' => 'Disetujui',
        ]);
        RekognisiLainnya::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_rekognisi' => 'Level Tidak Valid',
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Global Khusus',
            'penyelenggara_rekognisi' => 'Lainnya',
            'status' => 'Disetujui',
        ]);

        // Jenis rekognisi TANPA field level berstatus Disetujui (harus TIDAK ikut perhitungan!)
        Publikasi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kontributor' => 'Penulis 1',
            'judul' => 'Jurnal AI',
            'jenis' => 'Jurnal',
            'penerbit' => 'IEEE',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);
        Hki::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul' => 'Paten AI',
            'jenis' => 'Paten',
            'hak_cipta' => 'Hak Cipta',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);
        Penelitian::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'jabatan' => 'Ketua',
            'judul' => 'Riset AI',
            'tahun' => 2025,
            'besaran_dana' => '50000000',
            'sumber_dana' => 'DIKTI',
            'status' => 'Disetujui',
        ]);
        Pengabdian::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'jabatan' => 'Ketua',
            'tahun' => 2025,
            'besaran_dana' => '10000000',
            'sumber_dana' => 'Internal',
            'status' => 'Disetujui',
        ]);
        Sertifikasi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'jenis_sertifikasi' => 'Serdos',
            'no_registrasi_pendidik' => 'REG-001',
            'no_sk' => 'SK-001',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);

        // Data milik Dosen B (tidak boleh ikut terhitung saat Dosen A login)
        Rekognisi::create([
            'dosen_id' => $this->dosenB->id,
            'nama_dosen' => $this->dosenB->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Milik Dosen B',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($this->dosenUserA)->get(route('home'));
        $response->assertStatus(200);

        $panelStats = $response->viewData('rekognisiLevelStats');
        $detail = $response->viewData('rekognisiLevelDetail');

        // Konsistensi total & penyebut dengan panel Persentase Level Rekognisi
        $this->assertFalse($detail['is_empty']);
        $this->assertSame($panelStats['total'], $detail['total']);
        $this->assertSame(10, $detail['total']);
        $this->assertSame($panelStats['total_percentage'], $detail['total_percentage']);
        $this->assertSame(100.0, $detail['total_percentage']);

        // Tepat 6 kombinasi yang memiliki data > 0, terurut Internasional -> Nasional -> Regional / Wilayah -> Lokal
        $rows = $detail['rows'];
        $this->assertCount(6, $rows);

        $expected = [
            ['internasional', 'Rekognisi', 2, 20.0],
            ['internasional', 'Visiting Lecture', 1, 10.0],
            ['nasional', 'Penghargaan', 2, 20.0],
            ['regional', 'Rekognisi Lainnya', 1, 10.0],
            ['regional', 'Penghargaan', 1, 10.0],
            ['lokal', 'Rekognisi', 3, 30.0],
        ];

        foreach ($expected as $idx => [$levelKey, $jenisLabel, $count, $pct]) {
            $this->assertSame($levelKey, $rows[$idx]['level_key']);
            $this->assertSame($jenisLabel, $rows[$idx]['jenis_label']);
            $this->assertSame($count, $rows[$idx]['count']);
            $this->assertSame($pct, $rows[$idx]['percentage']);
            $this->assertNotEmpty($rows[$idx]['action_url']);
        }

        // Baris dengan count === 1 mengarah langsung ke halaman detail rekognisi terkait dengan ?from=dashboard
        $this->assertStringContainsString('/detail-visiting-lecture/', $rows[1]['action_url']);
        $this->assertStringContainsString('from=dashboard', $rows[1]['action_url']);
        $this->assertStringContainsString('/rekognisi-lainnya/', $rows[3]['action_url']);
        $this->assertStringContainsString('from=dashboard', $rows[3]['action_url']);
        $this->assertStringContainsString('/detail-penghargaan/', $rows[4]['action_url']);
        $this->assertStringContainsString('from=dashboard', $rows[4]['action_url']);

        // Verifikasi 2 kondisi tombol Kembali di halaman detail:
        // 1) Dari dashboard (?from=dashboard) -> Kembali ke Dashboard (/home)
        $fromDashboardDetail = $this->actingAs($this->dosenUserA)->get($rows[1]['action_url']);
        $fromDashboardDetail->assertStatus(200);
        $fromDashboardDetail->assertSee('Kembali ke Dashboard');
        $fromDashboardDetail->assertSee('href="' . route('home') . '"', false);

        // 2) Default (tanpa ?from=dashboard) -> Kembali ke Daftar Visiting Lecture
        $defaultDetailUrl = strtok($rows[1]['action_url'], '?');
        $defaultDetail = $this->actingAs($this->dosenUserA)->get($defaultDetailUrl);
        $defaultDetail->assertStatus(200);
        $defaultDetail->assertSee('Kembali ke Daftar Visiting Lecture');
        $defaultDetail->assertSee('href="' . route('visiting-lecture.index') . '"', false);

        // Baris dengan count > 1 mengarah ke halaman daftar kategori terkait
        $this->assertSame(route('rekognisi.dosen'), $rows[0]['action_url']);
        $this->assertSame(route('penghargaan.index'), $rows[2]['action_url']);
        $this->assertSame(route('rekognisi.dosen'), $rows[5]['action_url']);

        // Pastikan urutan kolom No, Nama Lengkap, Jenis Rekognisi, Level, Tahun, Jumlah, Persentase, Aksi tampil
        $response->assertSeeInOrder([
            'No</th>',
            'Nama Lengkap</th>',
            'Jenis Rekognisi</th>',
            'Level</th>',
            'Tahun</th>',
            'Jumlah</th>',
            'Persentase</th>',
            'Aksi</th>',
        ], false);
        $response->assertSee($this->dosenA->nama_lengkap);
        $response->assertSee($rows[1]['action_url'], false);

        // Pastikan tabel otomatis mengikuti mode panel Pengajuan Ditolak (!hideDitolakCard), tanpa tombol Lihat Detail,
        // dan menampilkan ringkasan 4 level + tabel rincian full width
        $response->assertSee('id="sectionDetailPersentaseLevel"', false);
        $response->assertSee('id="cardDetailPersentaseLevelRekognisi"', false);
        $response->assertSee('id="detailLevelSummaryGrid"', false);
        $response->assertSee('Detail Persentase Level Rekognisi');
        $response->assertSee('x-show="!hideDitolakCard"', false);
        $response->assertDontSee('id="btnToggleDetailPersentaseLevel"', false);
        $response->assertDontSee('Lihat Detail');
        $response->assertDontSee('Sembunyikan Detail');
    }

    public function test_detail_table_shows_empty_state_when_dosen_has_no_approved_level_records(): void
    {
        $response = $this->actingAs($this->dosenUserA)->get(route('home'));

        $response->assertStatus(200);
        $detail = $response->viewData('rekognisiLevelDetail');
        $this->assertTrue($detail['is_empty']);
        $this->assertSame(0, $detail['total']);
        $this->assertSame(0.0, $detail['total_percentage']);
        $this->assertSame([], $detail['rows']);

        $response->assertSee('id="detailPersentaseLevelEmptyState"', false);
        $response->assertSee('Belum ada data detail persentase level rekognisi');
    }

    public function test_detail_table_is_strictly_isolated_to_dosen_and_hidden_for_admin_tendik_pj_and_super_admin(): void
    {
        $superAdmin = new User();
        $superAdmin->email = 'admin@gmail.com';
        $superAdmin->password = Hash::make('password');
        $superAdmin->role = 'admin';
        $superAdmin->auth_provider = 'local';
        $superAdmin->can_access_super_admin = true;
        $superAdmin->save();

        Admin::create([
            'user_id' => $superAdmin->id,
            'nama_lengkap' => 'Admin Utama',
            'email' => 'admin@gmail.com',
            'fakultas' => 'FTI',
            'prodi' => 'TI',
            'telepon' => '081234567890',
        ]);

        $tendik = User::forceCreate([
            'email' => 'tendik.detail@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $pj = User::forceCreate([
            'email' => 'pj.detail@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $pj->id,
            'nip' => '198001010099',
            'nama_lengkap' => 'PJ Detail',
            'fakultas' => 'FTI',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        // 1. Admin mode di /home
        $adminHome = $this->actingAs($superAdmin)->withSession(['active_mode' => 'admin'])->get(route('home'));
        $adminHome->assertStatus(200);
        $this->assertNull($adminHome->viewData('rekognisiLevelDetail'));
        $adminHome->assertDontSee('id="sectionDetailPersentaseLevel"', false);
        $adminHome->assertDontSee('id="cardDetailPersentaseLevelRekognisi"', false);

        // 2. Super Admin mode di /super-admin/dashboard
        $saDashboard = $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])->get(route('super-admin.dashboard'));
        $saDashboard->assertStatus(200);
        $saDashboard->assertDontSee('id="sectionDetailPersentaseLevel"', false);
        $saDashboard->assertDontSee('Detail Persentase Level Rekognisi');

        // 3. Tendik di /home
        $tendikHome = $this->actingAs($tendik)->get(route('home'));
        $tendikHome->assertStatus(200);
        $this->assertNull($tendikHome->viewData('rekognisiLevelDetail'));
        $tendikHome->assertDontSee('id="sectionDetailPersentaseLevel"', false);

        // 4. Penanggung Jawab di /home
        $pjHome = $this->actingAs($pj)->get(route('home'));
        $pjHome->assertStatus(200);
        $this->assertNull($pjHome->viewData('rekognisiLevelDetail'));
        $pjHome->assertDontSee('id="sectionDetailPersentaseLevel"', false);
    }

    public function test_detail_breakdown_total_percentage_matches_100_percent_for_odd_distributions(): void
    {
        // 3 data sama besar di 3 kombinasi berbeda -> 33.4% + 33.3% + 33.3% = 100.0%
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);
        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'VL 1',
            'institusi_tujuan' => 'UI',
            'tingkat_rekognisi' => 'Nasional',
            'topik' => 'Cloud',
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);
        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Award 1',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Lokal',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        $panel = RekognisiLevelStatisticsService::getForDosen($this->dosenA->id);
        $detail = RekognisiLevelStatisticsService::getDetailBreakdownForDosen($this->dosenA->id);

        $this->assertSame($panel['total'], $detail['total']);
        $this->assertSame(100.0, $detail['total_percentage']);
        $this->assertSame(100.0, round(collect($detail['rows'])->sum('percentage'), 1));
    }

    public function test_detail_table_has_search_pagination_and_styled_excel_export_restricted_to_dosen(): void
    {
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);
        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Award Lokal',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Lokal',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // 1. Pastikan elemen search, tombol Excel, sort (Urutkan), dan paginasi (10 per halaman) tampil di Dashboard Dosen
        $home = $this->actingAs($this->dosenUserA)->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('id="searchDetailLevelRekognisi"', false);
        $home->assertSee('placeholder="Cari Jenis Rekognisi"', false);
        $home->assertSee('id="btnExportDetailLevelExcel"', false);
        $home->assertSee('id="detailLevelPaginationBar"', false);
        $home->assertSee('id="btnDetailLevelSort"', false);
        $home->assertSee('id="btnDetailLevelNext"', false);
        $home->assertSee('perPage: 10', false);

        // 2. Ekspor Excel berhasil untuk Dosen (tanpa filter & dengan filter keyword)
        $exportAll = $this->actingAs($this->dosenUserA)->get(route('home.export-detail-level'));
        $exportAll->assertStatus(200);
        $this->assertStringContainsString(
            'detail-persentase-level-rekognisi.xlsx',
            (string) $exportAll->headers->get('content-disposition')
        );

        $exportFiltered = $this->actingAs($this->dosenUserA)->get(route('home.export-detail-level', ['keyword' => 'Internasional']));
        $exportFiltered->assertStatus(200);

        // 3. Role selain dosen (mis. tendik) ditolak (403)
        $tendik = User::forceCreate([
            'email' => 'tendik.export@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        $this->actingAs($tendik)->get(route('home.export-detail-level'))->assertStatus(403);
    }

    public function test_detail_table_has_jenis_and_level_dropdown_filters_and_filtered_excel_export(): void
    {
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
        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Dosen Berprestasi',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // 1. Pastikan dropdown filter Jenis Rekognisi, Level, dan tombol Reset Filter tampil sejajar di atas diagram
        $home = $this->actingAs($this->dosenUserA)->get(route('home'));
        $home->assertStatus(200)
            ->assertSee('id="detailLevelFilterToolbar"', false)
            ->assertSee('id="filterJenisDetailLevel"', false)
            ->assertSee('id="filterLevelDetailLevel"', false)
            ->assertSee('id="btnResetDetailLevelFilter"', false)
            ->assertSee('Semua Jenis Rekognisi')
            ->assertSee('Semua Level')
            ->assertSeeInOrder([
                'Detail Persentase Level Rekognisi',
                'id="detailLevelFilterToolbar"',
                'id="filterJenisDetailLevel"',
                'id="filterLevelDetailLevel"',
                'id="rekognisiLevelDetailChart"',
                'id="detailLevelTableWrapper"',
            ], false);

        // 2. Pastikan endpoint Export Excel menerima filter jenis, level, dan kombinasi keduanya
        $this->actingAs($this->dosenUserA)
            ->get(route('home.export-detail-level', ['jenis' => 'penghargaan']))
            ->assertStatus(200);

        $this->actingAs($this->dosenUserA)
            ->get(route('home.export-detail-level', ['level' => 'internasional']))
            ->assertStatus(200);

        $this->actingAs($this->dosenUserA)
            ->get(route('home.export-detail-level', ['jenis' => 'rekognisi', 'level' => 'internasional']))
            ->assertStatus(200);

        // 3. Pastikan subtitle RekognisiLevelDetailExport menyertakan label filter Jenis & Level
        $export = new \App\Exports\RekognisiLevelDetailExport(
            $this->dosenA->nama_lengkap,
            [['jenis_label' => 'Rekognisi', 'level_label' => 'Internasional', 'tahun' => 2025, 'count' => 1, 'percentage_formatted' => '50%']],
            1,
            50.0,
            '',
            'Rekognisi',
            'Internasional'
        );
        $sheetRows = $export->array();
        $this->assertStringContainsString('Jenis: Rekognisi', $sheetRows[1][0]);
        $this->assertStringContainsString('Level: Internasional', $sheetRows[1][0]);
    }

    public function test_persentase_level_has_per_year_filter_and_tahun_column_in_table_and_excel(): void
    {
        // 2025: 1 Internasional (Rekognisi) + 1 Nasional (Penghargaan)
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote 2025',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);
        Penghargaan::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'nama_penghargaan' => 'Award Nasional 2025',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'Dikti',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // 2024: 1 Internasional (Rekognisi) + 1 Regional (Visiting Lecture)
        Rekognisi::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Reviewer 2024',
            'tahun' => 2024,
            'penyelenggara' => 'ACM',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);
        VisitingLecture::create([
            'dosen_id' => $this->dosenA->id,
            'nama_dosen' => $this->dosenA->nama_lengkap,
            'judul_kegiatan' => 'Guest Lecture Regional 2024',
            'institusi_tujuan' => 'Univ Regional',
            'tingkat_rekognisi' => 'Regional',
            'topik' => 'Topik 2024',
            'tahun_kegiatan' => 2024,
            'status' => 'Disetujui',
        ]);

        // 1. Verifikasi statistik service per tahun (available_years & by_year)
        $stats = RekognisiLevelStatisticsService::getForDosen($this->dosenA->id);
        $this->assertSame(4, $stats['total']);
        $this->assertSame([2025, 2024], $stats['available_years']);
        $this->assertArrayHasKey('2025', $stats['by_year']);
        $this->assertArrayHasKey('2024', $stats['by_year']);
        $this->assertSame(2, $stats['by_year']['2025']['total']);
        $this->assertSame(2, $stats['by_year']['2024']['total']);

        $stats2024 = RekognisiLevelStatisticsService::getForDosen($this->dosenA->id, 2024);
        $this->assertSame(2, $stats2024['total']);
        $levels2024 = collect($stats2024['levels'])->keyBy('key');
        $this->assertSame(1, $levels2024['internasional']['count']);
        $this->assertSame(50.0, $levels2024['internasional']['percentage']);
        $this->assertSame(1, $levels2024['regional']['count']);
        $this->assertSame(50.0, $levels2024['regional']['percentage']);

        // 2. Verifikasi rincian detail memisahkan baris per tahun & menyertakan kolom tahun
        $detail = RekognisiLevelStatisticsService::getDetailBreakdownForDosen($this->dosenA->id);
        $this->assertSame([2025, 2024], $detail['available_years']);
        $this->assertCount(4, $detail['rows']);
        $this->assertSame(2025, $detail['rows'][0]['tahun']);
        $this->assertSame('internasional', $detail['rows'][0]['level_key']);
        $this->assertSame(2024, $detail['rows'][1]['tahun']);
        $this->assertSame('internasional', $detail['rows'][1]['level_key']);

        // 3. Verifikasi UI dashboard menampilkan dropdown Filter Tahun di panel kompak & panel detail, serta kolom Tahun di tabel
        $home = $this->actingAs($this->dosenUserA)->get(route('home'));
        $home->assertStatus(200)
            ->assertSee('id="filterTahunPersentaseLevel"', false)
            ->assertSee('id="filterTahunDetailLevel"', false)
            ->assertSee('Semua Tahun')
            ->assertSee('<option value="2099">2099</option>', false)
            ->assertSee('<option value="2000">2000</option>', false)
            ->assertSeeInOrder([
                'id="detailLevelFilterToolbar"',
                'id="filterJenisDetailLevel"',
                'id="filterLevelDetailLevel"',
                'id="filterTahunDetailLevel"',
                'id="rekognisiLevelDetailChart"',
                'No</th>',
                'Nama Lengkap</th>',
                'Jenis Rekognisi</th>',
                'Level</th>',
                'Tahun</th>',
                'Jumlah</th>',
                'Persentase</th>',
                'Aksi</th>',
            ], false);

        // 4. Verifikasi ekspor Excel dengan filter tahun & kolom TAHUN
        $this->actingAs($this->dosenUserA)
            ->get(route('home.export-detail-level', ['tahun' => '2024']))
            ->assertStatus(200);

        $export = new \App\Exports\RekognisiLevelDetailExport(
            $this->dosenA->nama_lengkap,
            [['jenis_label' => 'Rekognisi', 'level_label' => 'Internasional', 'level_key' => 'internasional', 'tahun' => 2024, 'count' => 1, 'percentage_formatted' => '50%']],
            1,
            100.0,
            '',
            '',
            '',
            '2024'
        );
        $sheetRows = $export->array();
        $this->assertStringContainsString('Tahun: 2024', $sheetRows[1][0]);
        $this->assertSame(['NO', 'NAMA LENGKAP', 'JENIS REKOGNISI', 'LEVEL', 'TAHUN', 'JUMLAH', 'PERSENTASE'], $sheetRows[3]);
        $this->assertSame(2024, $sheetRows[4][4]);
        $this->assertSame(1, $sheetRows[4][5]);
        $this->assertSame('50%', $sheetRows[4][6]);
    }
}
