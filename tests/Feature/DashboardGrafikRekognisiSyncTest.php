<?php

namespace Tests\Feature;

use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\KolaboratorPenghargaan;
use App\Models\Penghargaan;
use App\Models\User;
use App\Services\DashboardRekognisiChartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardGrafikRekognisiSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithDosen(string $email, string $role, string $prodi, string $nama, string $nip): array
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role = $role;
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'prodi' => $prodi,
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        return [$user, $dosen];
    }

    public function test_a_exact_record_counts_1_4_10_25_and_no_0_1_scaling_in_view(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen(
            'dosen.count@yarsi.ac.id',
            'dosen',
            'Teknik Informatika',
            'Dr. Count Uji',
            '198801012020010001'
        );

        // Buat 1 data di 2022, 4 data di 2023, 10 data di 2024, 25 data di 2025
        $plan = [2022 => 1, 2023 => 4, 2024 => 10, 2025 => 25];
        foreach ($plan as $year => $qty) {
            for ($i = 1; $i <= $qty; $i++) {
                Penghargaan::create([
                    'dosen_id' => $dosen->id,
                    'nama_dosen' => $dosen->nama_lengkap,
                    'nama_penghargaan' => "Penghargaan {$year}-{$i}",
                    'jenis_penghargaan' => 'Akademik',
                    'instansi_pemberi' => 'YARSI',
                    'tingkat_penghargaan' => 'Nasional',
                    'tahun' => $year,
                    'status' => 'Disetujui',
                ]);
            }
        }

        $rangeData = DashboardRekognisiChartService::getChartDataForRange($dosenUser, 2022, 2025);
        $this->assertSame([2022, 2023, 2024, 2025], $rangeData['years']);
        $this->assertSame([1, 4, 10, 25], $rangeData['series']['penghargaanByYear']);
        $this->assertSame(40, $rangeData['totals']['penghargaanByYear']);

        // Pastikan HTML Dashboard tidak lagi memakai perkalian 0.1 ataupun stepSize 0.1
        $response = $this->actingAs($dosenUser)->get(route('home', ['tahun_awal' => 2022, 'tahun_akhir' => 2025]));
        $response->assertStatus(200)
            ->assertDontSee('* 0.1', false)
            ->assertDontSee('stepSize: 0.1', false)
            ->assertSee('precision: 0', false);
        $this->assertMatchesRegularExpression('/id="legend-count-7"[^>]*>\s*40\s*</', $response->getContent());
    }

    public function test_b_all_statuses_counted_in_chart_while_summary_card_only_counts_disetujui(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen(
            'dosen.status@yarsi.ac.id',
            'dosen',
            'Teknik Informatika',
            'Dr. Status Uji',
            '198801012020010002'
        );

        foreach (['Draft', 'Diajukan', 'Disetujui', 'Ditolak'] as $idx => $status) {
            Penghargaan::create([
                'dosen_id' => $dosen->id,
                'nama_dosen' => $dosen->nama_lengkap,
                'nama_penghargaan' => "Penghargaan {$status} {$idx}",
                'jenis_penghargaan' => 'Akademik',
                'instansi_pemberi' => 'YARSI',
                'tingkat_penghargaan' => 'Nasional',
                'tahun' => 2025,
                'status' => $status,
            ]);
        }

        $rangeData = DashboardRekognisiChartService::getChartDataForRange($dosenUser, 2022, 2026);
        $this->assertSame(4, $rangeData['totals']['penghargaanByYear']);

        $response = $this->actingAs($dosenUser)->get(route('home'));
        $response->assertStatus(200);
        // Grafik & legend menghitung seluruh 4 status
        $this->assertSame(4, (int) ($response->viewData('penghargaanByYear')[2025] ?? 0));
        // Kartu ringkasan Disetujui tetap 1
        $this->assertSame(1, (int) $response->viewData('totalPenghargaanAktif'));
    }

    public function test_c_role_scoping_and_collaborator_deduplication(): void
    {
        $admin = User::factory()->create(['email' => 'admin.sync@yarsi.ac.id']);
        $admin->role = 'admin';
        $admin->save();

        $tendik = User::factory()->create(['email' => 'tendik.sync@yarsi.ac.id']);
        $tendik->role = 'tendik';
        $tendik->save();

        [$pjTi, $dosenPjTi] = $this->createUserWithDosen('pj.ti@yarsi.ac.id', 'penanggung_jawab', 'Teknik Informatika', 'PJ TI', '198001012020010003');
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen.a@yarsi.ac.id', 'dosen', 'Teknik Informatika', 'Dosen A', '198801012020010004');
        [$dosenBUser, $dosenB] = $this->createUserWithDosen('dosen.b@yarsi.ac.id', 'dosen', 'Kedokteran', 'Dosen B', '198801012020010005');

        // 2 record milik Dosen A (TI), salah satunya berkolaborasi dengan Dosen B + Dosen A juga tercantum di kolaborator
        $p1 = Penghargaan::create([
            'dosen_id' => $dosenA->id,
            'nama_dosen' => $dosenA->nama_lengkap,
            'nama_penghargaan' => 'Penghargaan A1',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Draft',
        ]);
        $p2 = Penghargaan::create([
            'dosen_id' => $dosenA->id,
            'nama_dosen' => $dosenA->nama_lengkap,
            'nama_penghargaan' => 'Penghargaan A2 Collab',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);
        KolaboratorPenghargaan::create(['penghargaan_id' => $p2->id, 'dosen_id' => $dosenB->id]);
        KolaboratorPenghargaan::create(['penghargaan_id' => $p2->id, 'dosen_id' => $dosenA->id]);

        // 1 record eksklusif milik Dosen B (Kedokteran)
        Penghargaan::create([
            'dosen_id' => $dosenB->id,
            'nama_dosen' => $dosenB->nama_lengkap,
            'nama_penghargaan' => 'Penghargaan B1',
            'jenis_penghargaan' => 'Akademik',
            'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Diajukan',
        ]);

        // Admin & Tendik: seluruh 3 record
        $this->assertSame(3, DashboardRekognisiChartService::getChartDataForRange($admin, 2022, 2026)['totals']['penghargaanByYear']);
        $this->assertSame(3, DashboardRekognisiChartService::getChartDataForRange($tendik, 2022, 2026)['totals']['penghargaanByYear']);

        // Dosen A: 2 record (A1 + A2 tanpa dihitung ganda meski jadi kolaborator juga), tidak melihat B1
        $this->assertSame(2, DashboardRekognisiChartService::getChartDataForRange($dosenAUser, 2022, 2026)['totals']['penghargaanByYear']);

        // Dosen B: 2 record (B1 miliknya + A2 kolaborator), tidak melihat A1
        $this->assertSame(2, DashboardRekognisiChartService::getChartDataForRange($dosenBUser, 2022, 2026)['totals']['penghargaanByYear']);

        // PJ Teknik Informatika: hanya 2 record prodi TI (A1 + A2), tidak melihat B1 (Kedokteran)
        $this->assertSame(2, DashboardRekognisiChartService::getChartDataForRange($pjTi, 2022, 2026)['totals']['penghargaanByYear']);
    }

    public function test_d_year_filter_excludes_out_of_range_and_default_uses_last_5_years_to_current(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen(
            'dosen.years@yarsi.ac.id',
            'dosen',
            'Teknik Informatika',
            'Dr. Filter Tahun',
            '198801012020010006'
        );

        foreach ([2021, 2022, 2023, 2025, 2026, 2027] as $yr) {
            Penghargaan::create([
                'dosen_id' => $dosen->id,
                'nama_dosen' => $dosen->nama_lengkap,
                'nama_penghargaan' => "Award {$yr}",
                'jenis_penghargaan' => 'Akademik',
                'instansi_pemberi' => 'YARSI',
                'tingkat_penghargaan' => 'Nasional',
                'tahun' => $yr,
                'status' => 'Disetujui',
            ]);
        }

        // Default 5 tahun terakhir untuk referensi 2026 -> 2022..2026
        $this->assertSame([2022, 2023, 2024, 2025, 2026], DashboardRekognisiChartService::defaultYears(2026));

        // Filter 2021-2025: [2021:1, 2022:1, 2023:1, 2024:0, 2025:1] => total 4
        $r1 = DashboardRekognisiChartService::getChartDataForRange($dosenUser, 2021, 2025);
        $this->assertSame([1, 1, 1, 0, 1], $r1['series']['penghargaanByYear']);
        $this->assertSame(4, $r1['totals']['penghargaanByYear']);
        $this->assertCount(10, $r1['series']);

        // Filter 2022-2026: [2022:1, 2023:1, 2024:0, 2025:1, 2026:1] => total 4
        $r2 = DashboardRekognisiChartService::getChartDataForRange($dosenUser, 2022, 2026);
        $this->assertSame([1, 1, 0, 1, 1], $r2['series']['penghargaanByYear']);
        $this->assertSame(4, $r2['totals']['penghargaanByYear']);

        // Filter 2026-2027: [2026:1, 2027:1] => total 2
        $r3 = DashboardRekognisiChartService::getChartDataForRange($dosenUser, 2026, 2027);
        $this->assertSame([1, 1], $r3['series']['penghargaanByYear']);
        $this->assertSame(2, $r3['totals']['penghargaanByYear']);
    }

    public function test_e_anggota_profesi_parsing_handles_whitespace_and_legacy_formats(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen(
            'dosen.anggota@yarsi.ac.id',
            'dosen',
            'Teknik Informatika',
            'Dr. Anggota Uji',
            '198801012020010007'
        );

        foreach (['  2024 - 2026  ', ' 2025 ', '2026-2028', '  2026 - 2030'] as $idx => $periode) {
            AnggotaProfesi::create([
                'dosen_id' => $dosen->id,
                'nama_dosen' => $dosen->nama_lengkap,
                'nama_organisasi' => "Org {$idx}",
                'jenis_organisasi' => 'Profesi',
                'peran_jabatan' => 'Anggota',
                'periode_keanggotaan' => $periode,
                'instansi_profesi' => 'APTIKOM',
                'status' => 'Draft',
            ]);
        }

        $rangeData = DashboardRekognisiChartService::getChartDataForRange($dosenUser, 2024, 2026);
        $this->assertSame([2024, 2025, 2026], $rangeData['years']);
        $this->assertSame([1, 1, 2], $rangeData['series']['anggotaProfesiByYear']);
        $this->assertSame(4, $rangeData['totals']['anggotaProfesiByYear']);
    }
}
