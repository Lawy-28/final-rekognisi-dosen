<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\Sertifikasi;
use App\Models\User;
use App\Services\RekognisiLevelStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SertifikasiTingkatRekognisiIntegrationTest extends TestCase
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
            'email' => 'admin.sertif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.sertif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.sertif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Sertifikasi Tester, M.Kom.',
            'nip' => '198901010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->pjUser = User::forceCreate([
            'email' => 'pj.sertif@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);

        Dosen::create([
            'user_id' => $this->pjUser->id,
            'nama_lengkap' => 'PJ Sertifikasi Tester',
            'nip' => '198001010002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    public function test_simpan_ubah_dan_sinkronisasi_tingkat_rekognisi_sertifikasi_tanpa_duplikasi(): void
    {
        // Dosen menambah Sertifikasi berlevel Internasional
        $createRes = $this->actingAs($this->dosenUser)->postJson(route('add.sertifikasi'), [
            'jenis_sertifikasi' => 'AWS Solutions Architect',
            'no_registrasi_pendidik' => 'REG-001',
            'no_sk' => 'SK-AWS-2025',
            'tingkat_rekognisi' => 'Internasional',
            'tahun_sertifikasi' => 2025,
        ]);

        $createRes->assertStatus(200);

        $sertif = Sertifikasi::where('no_sk', 'SK-AWS-2025')->firstOrFail();
        $this->assertSame('Internasional', $sertif->tingkat_rekognisi);

        // Sinkron ke tabel rekognisi
        $this->assertDatabaseHas('rekognisi', [
            'dosen_id' => $this->dosen->id,
            'kategori' => 'Sertifikasi',
            'bentuk_rekognisi' => 'AWS Solutions Architect - SK-AWS-2025',
            'tingkat' => 'Internasional',
            'status' => 'Draft',
        ]);

        // Ubah tingkat rekognisi ke Regional
        $updateRes = $this->actingAs($this->dosenUser)->postJson(route('update.sertifikasi'), [
            'id' => $sertif->id,
            'jenis_sertifikasi' => 'AWS Solutions Architect',
            'no_registrasi_pendidik' => 'REG-001',
            'no_sk' => 'SK-AWS-2025',
            'tingkat_rekognisi' => 'Regional',
            'tahun_sertifikasi' => 2025,
            'status' => 'Draft',
        ]);

        $updateRes->assertStatus(200);
        $this->assertSame('Regional', $sertif->fresh()->tingkat_rekognisi);

        // Tabel rekognisi ikut tersinkronisasi tanpa duplikasi
        $this->assertSame(1, Rekognisi::where('kategori', 'Sertifikasi')->where('dosen_id', $this->dosen->id)->count());
        $this->assertDatabaseHas('rekognisi', [
            'dosen_id' => $this->dosen->id,
            'kategori' => 'Sertifikasi',
            'tingkat' => 'Regional',
        ]);
    }

    public function test_halaman_utama_rekognisi_dosen_menampilkan_level_dan_filter_sertifikasi(): void
    {
        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'CISCO Cybersecurity',
            'no_registrasi_pendidik' => 'REG-101',
            'no_sk' => 'SK-101',
            'tingkat_rekognisi' => 'Internasional',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);

        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'BNSP Web Dev',
            'no_registrasi_pendidik' => 'REG-102',
            'no_sk' => 'SK-102',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2024,
            'status' => 'Draft',
        ]);

        // Data lama tanpa tingkat_rekognisi
        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Lama',
            'no_registrasi_pendidik' => 'REG-100',
            'no_sk' => 'SK-100',
            'tingkat_rekognisi' => null,
            'tahun_sertifikasi' => 2023,
            'status' => 'Disetujui',
        ]);

        // Halaman utama memuat data-has-level="1" untuk Sertifikasi dan menampilkan levelnya
        $page = $this->actingAs($this->dosenUser)->get(route('rekognisi.dosen.hub'));
        $page->assertStatus(200);
        $page->assertSee('value="Sertifikasi" data-has-level="1"', false);
        $page->assertSee('Internasional');

        // Filter kombinasi jenis=Sertifikasi + tingkat=Internasional + tahun=2025
        $comboRes = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'jenis' => 'Sertifikasi',
            'tingkat' => 'Internasional',
            'tahun' => '2025',
        ]));
        $comboRes->assertStatus(200);
        $data = $comboRes->json();
        $this->assertCount(1, $data);
        $this->assertSame('Sertifikasi', $data[0]['kategori']);
        $this->assertSame('Internasional', $data[0]['tingkat']);
        $this->assertSame(2025, $data[0]['tahun']);

        // Filter level saja (Nasional)
        $levelOnlyRes = $this->actingAs($this->dosenUser)->getJson(route('search.rekognisi.hub', [
            'tingkat' => 'Nasional',
        ]));
        $levelOnlyRes->assertStatus(200);
        $this->assertCount(1, $levelOnlyRes->json());
        $this->assertSame('Nasional', $levelOnlyRes->json()[0]['tingkat']);
    }

    public function test_dashboard_persentase_level_dan_detail_menghitung_sertifikasi_disetujui_saja(): void
    {
        // 1 Disetujui Internasional
        $s1 = Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi A',
            'no_registrasi_pendidik' => 'REG-201',
            'no_sk' => 'SK-201',
            'tingkat_rekognisi' => 'Internasional',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);

        // Baris sinkronisasi di tabel rekognisi (kategori=Sertifikasi) tidak boleh dihitung ganda!
        Rekognisi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Sertifikasi A - SK-201',
            'kategori' => 'Sertifikasi',
            'tahun' => 2025,
            'penyelenggara' => 'No. Reg: REG-201',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        // 2 Disetujui Regional
        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi B1',
            'no_registrasi_pendidik' => 'REG-202',
            'no_sk' => 'SK-202',
            'tingkat_rekognisi' => 'Regional',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);
        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi B2',
            'no_registrasi_pendidik' => 'REG-203',
            'no_sk' => 'SK-203',
            'tingkat_rekognisi' => 'Regional',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);

        // 1 Disetujui Lokal
        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi C',
            'no_registrasi_pendidik' => 'REG-204',
            'no_sk' => 'SK-204',
            'tingkat_rekognisi' => 'Lokal',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);

        // Data yang HARUS diabaikan: Draft, Diajukan, Ditolak, dan Disetujui tanpa level (null)
        foreach (['Draft', 'Diajukan', 'Ditolak'] as $idx => $st) {
            Sertifikasi::create([
                'dosen_id' => $this->dosen->id,
                'nama_dosen' => $this->dosen->nama_lengkap,
                'jenis_sertifikasi' => 'Ignored ' . $st,
                'no_registrasi_pendidik' => 'REG-IGN-' . $idx,
                'no_sk' => 'SK-IGN-' . $idx,
                'tingkat_rekognisi' => 'Nasional',
                'tahun_sertifikasi' => 2025,
                'status' => $st,
            ]);
        }

        Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Lama Tanpa Level',
            'no_registrasi_pendidik' => 'REG-OLD',
            'no_sk' => 'SK-OLD',
            'tingkat_rekognisi' => null,
            'tahun_sertifikasi' => 2022,
            'status' => 'Disetujui',
        ]);

        // 1. Cek Persentase Level Rekognisi (total = 4: 1 Int = 25%, 0 Nas = 0%, 2 Reg = 50%, 1 Lok = 25%)
        $stats = RekognisiLevelStatisticsService::getForDosen($this->dosen->id);
        $this->assertFalse($stats['is_empty']);
        $this->assertSame(4, $stats['total']);
        $this->assertSame(100.0, $stats['total_percentage']);

        $byKey = collect($stats['levels'])->keyBy('key');
        $this->assertSame(1, $byKey['internasional']['count']);
        $this->assertSame(25.0, $byKey['internasional']['percentage']);
        $this->assertSame(0, $byKey['nasional']['count']);
        $this->assertSame(2, $byKey['regional']['count']);
        $this->assertSame(50.0, $byKey['regional']['percentage']);
        $this->assertSame(1, $byKey['lokal']['count']);
        $this->assertSame(25.0, $byKey['lokal']['percentage']);

        // 2. Cek Detail Breakdown + URL ikon mata
        $detail = RekognisiLevelStatisticsService::getDetailBreakdownForDosen($this->dosen->id);
        $this->assertSame(4, $detail['total']);
        $this->assertCount(3, $detail['rows']);

        $intRow = collect($detail['rows'])->firstWhere('level_key', 'internasional');
        $this->assertSame('Sertifikasi', $intRow['jenis_label']);
        $this->assertSame(1, $intRow['count']);
        $this->assertSame(route('detail.sertifikasi', ['id' => $s1->id, 'from' => 'dashboard']), $intRow['action_url']);

        $regRow = collect($detail['rows'])->firstWhere('level_key', 'regional');
        $this->assertSame(2, $regRow['count']);
        $this->assertSame(route('sertifikasi.index'), $regRow['action_url']);

        // 3. Cek Export Excel Detail Persentase Level dengan filter keyword=Sertifikasi
        $exportRes = $this->actingAs($this->dosenUser)->get(route('home.export-detail-level', ['keyword' => 'Sertifikasi']));
        $exportRes->assertStatus(200);

        // 4. Cek hak akses: admin/tendik tetap tidak bisa mengakses export detail level khusus dosen
        $this->actingAs($this->adminUser)->get(route('home.export-detail-level'))->assertStatus(403);
        $this->actingAs($this->tendikUser)->get(route('home.export-detail-level'))->assertStatus(403);
    }

    public function test_data_sertifikasi_lama_tanpa_level_tidak_diberi_level_otomatis_saat_diverifikasi(): void
    {
        $oldSertif = Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Legacy',
            'no_registrasi_pendidik' => 'REG-LEG',
            'no_sk' => 'SK-LEG',
            'tingkat_rekognisi' => null,
            'tahun_sertifikasi' => 2022,
            'status' => 'Diajukan',
        ]);

        // Admin menyetujui data lama tanpa mengisi tingkat_rekognisi
        $res = $this->actingAs($this->adminUser)->postJson(route('update.sertifikasi'), [
            'id' => $oldSertif->id,
            'jenis_sertifikasi' => 'Sertifikasi Legacy',
            'no_registrasi_pendidik' => 'REG-LEG',
            'no_sk' => 'SK-LEG',
            'tahun_sertifikasi' => 2022,
            'status' => 'Disetujui',
        ]);

        $res->assertStatus(200);
        $this->assertNull($oldSertif->fresh()->tingkat_rekognisi);
    }
}
