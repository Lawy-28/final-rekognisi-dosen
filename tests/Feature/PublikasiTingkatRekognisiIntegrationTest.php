<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Publikasi;
use App\Models\User;
use App\Services\RekognisiLevelStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublikasiTingkatRekognisiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $tendikUser;
    private User $dosenUser;
    private User $pjUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.pub@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.pub@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.pub@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Publikasi Tester, M.Kom.',
            'nip' => '199001010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->pjUser = User::forceCreate([
            'email' => 'pj.pub@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);

        Dosen::create([
            'user_id' => $this->pjUser->id,
            'nama_lengkap' => 'PJ Publikasi Tester',
            'nip' => '198001010003',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    public function test_simpan_dan_ubah_tingkat_rekognisi_publikasi_untuk_role_berwenang(): void
    {
        // Dosen menambah Publikasi dengan Tingkat Rekognisi Internasional
        $createRes = $this->actingAs($this->dosenUser)->postJson(route('add.publikasi'), [
            'kontributor' => 'Penulis Utama',
            'judul' => 'Deep Learning in Healthcare',
            'jenis' => 'Jurnal Internasional Bereputasi',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'IEEE Access',
            'tahun' => 2025,
        ]);

        $createRes->assertStatus(200);

        $pub = Publikasi::where('judul', 'Deep Learning in Healthcare')->firstOrFail();
        $this->assertSame('Internasional', $pub->tingkat_rekognisi);
        $this->assertSame('Jurnal Internasional Bereputasi', $pub->jenis);

        // Tendik dapat mengedit tingkat_rekognisi pada status Draft
        $tendikEdit = $this->actingAs($this->tendikUser)->postJson(route('update.publikasi'), [
            'id' => $pub->id,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Deep Learning in Healthcare',
            'jenis' => 'Jurnal Internasional Bereputasi',
            'tingkat_rekognisi' => 'Nasional',
            'penerbit' => 'IEEE Access',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        $tendikEdit->assertStatus(200);
        $this->assertSame('Nasional', $pub->fresh()->tingkat_rekognisi);

        // Tendik tetap tidak boleh memverifikasi (Disetujui)
        $tendikVerify = $this->actingAs($this->tendikUser)->postJson(route('update.publikasi'), [
            'id' => $pub->id,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Deep Learning in Healthcare',
            'jenis' => 'Jurnal Internasional Bereputasi',
            'tingkat_rekognisi' => 'Nasional',
            'penerbit' => 'IEEE Access',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);
        $tendikVerify->assertStatus(403);
    }

    public function test_halaman_utama_rekognisi_dosen_menampilkan_level_dan_filter_publikasi(): void
    {
        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Publikasi Global AI',
            'jenis' => 'Jurnal Q1',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'Springer',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Publikasi Regional Jawa',
            'jenis' => 'Prosiding',
            'tingkat_rekognisi' => 'Regional',
            'penerbit' => 'APTIKOM DKI',
            'tahun' => 2024,
            'status' => 'Draft',
        ]);

        // Data lama tanpa tingkat_rekognisi meskipun teks jenis menyebut "Konferensi Internasional"
        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Kedua',
            'judul' => 'Publikasi Legacy',
            'jenis' => 'Konferensi Internasional',
            'tingkat_rekognisi' => null,
            'penerbit' => 'ACM',
            'tahun' => 2023,
            'status' => 'Disetujui',
        ]);

        // Halaman utama memuat data-has-level="1" untuk Publikasi
        $page = $this->actingAs($this->dosenUser)->get(route('rekognisi.dosen.hub'));
        $page->assertStatus(200);
        $page->assertSee('value="Publikasi" data-has-level="1"', false);

        // Filter kombinasi jenis=Publikasi + tingkat=Internasional + tahun=2025
        $comboRes = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'jenis' => 'Publikasi',
            'tingkat' => 'Internasional',
            'tahun' => '2025',
        ]));
        $comboRes->assertStatus(200);
        $data = $comboRes->json();
        $this->assertCount(1, $data);
        $this->assertSame('Publikasi', $data[0]['kategori']);
        $this->assertSame('Internasional', $data[0]['tingkat']);
        $this->assertSame(2025, $data[0]['tahun']);

        // Filter level saja (Regional)
        $levelRes = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'tingkat' => 'Regional',
        ]));
        $levelRes->assertStatus(200);
        $this->assertCount(1, $levelRes->json());
        $this->assertSame('Regional', $levelRes->json()[0]['tingkat']);
    }

    public function test_dashboard_persentase_level_detail_ikon_mata_dan_export_untuk_publikasi(): void
    {
        $p1 = Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Artikel Q1',
            'jenis' => 'Jurnal',
            'tingkat_rekognisi' => 'Internasional',
            'penerbit' => 'Elsevier',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Artikel Sinta 2 A',
            'jenis' => 'Jurnal',
            'tingkat_rekognisi' => 'Nasional',
            'penerbit' => 'LIPI',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Artikel Sinta 2 B',
            'jenis' => 'Jurnal',
            'tingkat_rekognisi' => 'Nasional',
            'penerbit' => 'LIPI',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Utama',
            'judul' => 'Artikel Lokal',
            'jenis' => 'Buletin',
            'tingkat_rekognisi' => 'Lokal',
            'penerbit' => 'YARSI',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // Status non-Disetujui dan data lama tanpa level HARUS diabaikan
        foreach (['Draft', 'Diajukan', 'Ditolak'] as $st) {
            Publikasi::create([
                'dosen_id' => $this->dosen->id,
                'nama_dosen' => $this->dosen->nama_lengkap,
                'kontributor' => 'Penulis',
                'judul' => 'Ignored ' . $st,
                'jenis' => 'Jurnal',
                'tingkat_rekognisi' => 'Regional',
                'penerbit' => 'Test',
                'tahun' => 2025,
                'status' => $st,
            ]);
        }

        Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis',
            'judul' => 'Legacy No Level',
            'jenis' => 'Konferensi Internasional',
            'tingkat_rekognisi' => null,
            'penerbit' => 'ACM',
            'tahun' => 2022,
            'status' => 'Disetujui',
        ]);

        // 1. Persentase Level (total = 4: 1 Int = 25%, 2 Nas = 50%, 0 Reg = 0%, 1 Lok = 25%)
        $stats = RekognisiLevelStatisticsService::getForDosen($this->dosen->id);
        $this->assertFalse($stats['is_empty']);
        $this->assertSame(4, $stats['total']);
        $this->assertSame(100.0, $stats['total_percentage']);

        $byKey = collect($stats['levels'])->keyBy('key');
        $this->assertSame(1, $byKey['internasional']['count']);
        $this->assertSame(25.0, $byKey['internasional']['percentage']);
        $this->assertSame(2, $byKey['nasional']['count']);
        $this->assertSame(50.0, $byKey['nasional']['percentage']);
        $this->assertSame(0, $byKey['regional']['count']);
        $this->assertSame(1, $byKey['lokal']['count']);
        $this->assertSame(25.0, $byKey['lokal']['percentage']);

        // 2. Detail Breakdown + URL ikon mata
        $detail = RekognisiLevelStatisticsService::getDetailBreakdownForDosen($this->dosen->id);
        $this->assertSame(4, $detail['total']);
        $this->assertCount(3, $detail['rows']);

        $intRow = collect($detail['rows'])->firstWhere('level_key', 'internasional');
        $this->assertSame('Publikasi', $intRow['jenis_label']);
        $this->assertSame(1, $intRow['count']);
        $this->assertSame(route('detail.publikasi', ['publikasi_id' => $p1->id, 'from' => 'dashboard']), $intRow['action_url']);

        $nasRow = collect($detail['rows'])->firstWhere('level_key', 'nasional');
        $this->assertSame(2, $nasRow['count']);
        $this->assertSame(route('publikasi.dosen'), $nasRow['action_url']);

        // 3. Tombol Kembali dari detail publikasi ke Dashboard saat ?from=dashboard
        $detailPage = $this->actingAs($this->dosenUser)->get(route('detail.publikasi', ['publikasi_id' => $p1->id, 'from' => 'dashboard']));
        $detailPage->assertStatus(200);
        $detailPage->assertSee('Kembali ke Dashboard');

        // 4. Ekspor Excel dengan pencarian Publikasi
        $exportRes = $this->actingAs($this->dosenUser)->get(route('home.export-detail-level', ['keyword' => 'Publikasi']));
        $exportRes->assertStatus(200);

        // 5. Hak akses tetap terjaga
        $this->actingAs($this->adminUser)->get(route('home.export-detail-level'))->assertStatus(403);
        $this->actingAs($this->pjUser)->get(route('home.export-detail-level'))->assertStatus(403);
    }

    public function test_data_publikasi_lama_tanpa_level_tetap_aman_dan_tidak_diberi_level_otomatis(): void
    {
        $legacy = Publikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis Tunggal',
            'judul' => 'Legacy Paper',
            'jenis' => 'Konferensi Internasional',
            'tingkat_rekognisi' => null,
            'penerbit' => 'IEEE',
            'tahun' => 2022,
            'status' => 'Diajukan',
        ]);

        // Admin menyetujui publikasi lama tanpa tingkat_rekognisi
        $res = $this->actingAs($this->adminUser)->postJson(route('update.publikasi'), [
            'id' => $legacy->id,
            'kontributor' => 'Penulis Tunggal',
            'judul' => 'Legacy Paper',
            'jenis' => 'Konferensi Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2022,
            'status' => 'Disetujui',
        ]);

        $res->assertStatus(200);
        $this->assertNull($legacy->fresh()->tingkat_rekognisi);
    }
}
