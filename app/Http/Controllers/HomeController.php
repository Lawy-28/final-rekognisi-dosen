<?php

namespace App\Http\Controllers;

use App\Models\Hki;
use App\Models\User;
use App\Models\Dosen;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\RekognisiLainnya;
use App\Models\VisitingLecture;
use App\Models\Penghargaan;
use App\Models\Sertifikasi;
use App\Models\AnggotaProfesi;
use App\Exports\RekognisiLevelDetailExport;
use App\Services\RekognisiLevelStatisticsService;
use App\Services\UiSettingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class HomeController extends Controller
{
    /**
     * Peta definisi 10 modul rekognisi pada dashboard beserta nama kolom tahun
     * dan kunci variabel view yang diharapkan oleh template Blade.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function dashboardModuleDefinitions(): array
    {
        return [
            [
                'model' => Publikasi::class,
                'year_column' => 'tahun',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => 'totalPublikasi',
                'active_key' => 'totalPublikasiAktif',
                'rejected_key' => 'totalPublikasiDitolak',
                'rejected_pct_key' => 'persenPublikasiDitolak',
                'by_year_key' => 'publikasiByYear',
            ],
            [
                'model' => Penelitian::class,
                'year_column' => 'tahun',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => 'totalPenelitian',
                'active_key' => 'totalPenelitianiAktif',
                'rejected_key' => 'totalPenelitianDitolak',
                'rejected_pct_key' => 'persenPenelitianDitolak',
                'by_year_key' => 'penelitianByYear',
            ],
            [
                'model' => Pengabdian::class,
                'year_column' => 'tahun',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => 'totalPengabdian',
                'active_key' => 'totalPengabdianAktif',
                'rejected_key' => 'totalPengabdianDitolak',
                'rejected_pct_key' => 'persenPengabdianDitolak',
                'by_year_key' => 'pengabdianByYear',
            ],
            [
                'model' => Hki::class,
                'year_column' => 'tahun',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => 'totalHki',
                'active_key' => 'totalHkiAktif',
                'rejected_key' => 'totalHkiDitolak',
                'rejected_pct_key' => 'persenHkiDitolak',
                'by_year_key' => 'hkiByYear',
            ],
            [
                'model' => Rekognisi::class,
                'year_column' => 'tahun',
                'is_year_expression' => false,
                'only_rekognisi' => true,
                'total_key' => 'totalRekognisi',
                'active_key' => 'totalRekognisiAktif',
                'rejected_key' => 'totalRekognisiDitolak',
                'rejected_pct_key' => 'persenRekognisiDitolak',
                'by_year_key' => 'rekognisiByYear',
            ],
            [
                'model' => RekognisiLainnya::class,
                'year_column' => 'tahun_rekognisi',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => null,
                'active_key' => 'totalRekognisiLainnyaAktif',
                'rejected_key' => 'totalRekognisiLainnyaDitolak',
                'rejected_pct_key' => 'persenRekognisiLainnyaDitolak',
                'by_year_key' => 'rekognisiLainnyaByYear',
            ],
            [
                'model' => VisitingLecture::class,
                'year_column' => 'tahun_kegiatan',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => null,
                'active_key' => 'totalVisitingLectureAktif',
                'rejected_key' => 'totalVisitingLectureDitolak',
                'rejected_pct_key' => 'persenVisitingLectureDitolak',
                'by_year_key' => 'visitingLectureByYear',
            ],
            [
                'model' => Penghargaan::class,
                'year_column' => 'tahun',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => null,
                'active_key' => 'totalPenghargaanAktif',
                'rejected_key' => 'totalPenghargaanDitolak',
                'rejected_pct_key' => 'persenPenghargaanDitolak',
                'by_year_key' => 'penghargaanByYear',
            ],
            [
                'model' => Sertifikasi::class,
                'year_column' => 'tahun_sertifikasi',
                'is_year_expression' => false,
                'only_rekognisi' => false,
                'total_key' => null,
                'active_key' => 'totalSertifikasiAktif',
                'rejected_key' => 'totalSertifikasiDitolak',
                'rejected_pct_key' => 'persenSertifikasiDitolak',
                'by_year_key' => 'sertifikasiByYear',
            ],
            [
                'model' => AnggotaProfesi::class,
                'year_column' => 'periode_keanggotaan',
                'is_year_expression' => true,
                'only_rekognisi' => false,
                'total_key' => null,
                'active_key' => 'totalAnggotaProfesiAktif',
                'rejected_key' => 'totalAnggotaProfesiDitolak',
                'rejected_pct_key' => 'persenAnggotaProfesiDitolak',
                'by_year_key' => 'anggotaProfesiByYear',
            ],
        ];
    }

    /**
     * Tentukan cakupan dosen_id yang dapat dilihat oleh pengguna pada dashboard.
     * Mengembalikan null untuk akses global (admin/tendik) atau array ID untuk dosen/PJ.
     *
     * @return array<int, int>|null
     */
    protected function resolveDashboardDosenScope(User $user): ?array
    {
        if (in_array($user->role, ['admin', 'tendik'], true)) {
            return null;
        }

        if ($user->role === 'penanggung_jawab') {
            return $user->accessibleDosenIds();
        }

        return $user->dosen ? [$user->dosen->id] : [];
    }

    /**
     * Hitung persentase pengajuan ditolak terhadap total pengajuan secara aman.
     */
    protected function calculateRejectionPercentage(int $rejectedCount, int $totalCount): float
    {
        return $totalCount > 0 ? ($rejectedCount / $totalCount) * 100 : 0.0;
    }

    /**
     * Bangun base query modul rekognisi yang sudah menerapkan filter cakupan dosen & kategori.
     */
    protected function buildScopedModuleQuery(array $def, ?array $dosenIds): Builder
    {
        /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
        $modelClass = $def['model'];
        $query = $modelClass::query();

        if ($dosenIds !== null) {
            $query->whereIn('dosen_id', $dosenIds);
        }

        if (!empty($def['only_rekognisi'])) {
            $query->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            });
        }

        return $query;
    }

    /**
     * Hitung seluruh statistik ringkasan (total, disetujui, ditolak, persentase, tren tahunan)
     * untuk satu modul rekognisi secara seragam.
     *
     * @return array<string, mixed>
     */
    protected function collectModuleStats(array $def, ?array $dosenIds): array
    {
        $hasNoDosenScope = $dosenIds !== null && empty($dosenIds);

        if ($hasNoDosenScope) {
            $total = 0;
            $active = 0;
            $rejected = 0;
            $byYear = [];
        } else {
            $total = (clone $this->buildScopedModuleQuery($def, $dosenIds))->count();
            $active = (clone $this->buildScopedModuleQuery($def, $dosenIds))
                ->where('status', 'Disetujui')
                ->count();
            $rejected = (clone $this->buildScopedModuleQuery($def, $dosenIds))
                ->where('status', 'Ditolak')
                ->count();

            $yearColumn = $def['year_column'];
            $yearQuery = $this->buildScopedModuleQuery($def, $dosenIds)
                ->whereNotNull($yearColumn);

            if (!empty($def['is_year_expression'])) {
                $yearExpr = "SUBSTRING({$yearColumn}, 1, 4)";
                $byYear = $yearQuery
                    ->select(DB::raw("{$yearExpr} as tahun, COUNT(*) as total"))
                    ->groupBy(DB::raw($yearExpr))
                    ->pluck('total', 'tahun')
                    ->toArray();
            } else {
                $byYear = $yearQuery
                    ->select(DB::raw("{$yearColumn} as tahun, COUNT(*) as total"))
                    ->groupBy($yearColumn)
                    ->pluck('total', 'tahun')
                    ->toArray();
            }
        }

        $stats = [
            $def['active_key'] => $active,
            $def['rejected_key'] => $rejected,
            $def['rejected_pct_key'] => $this->calculateRejectionPercentage($rejected, $total),
            $def['by_year_key'] => $byYear,
        ];

        if (!empty($def['total_key'])) {
            $stats[$def['total_key']] = $total;
        }

        return $stats;
    }

    /**
     * Terapkan pengurutan dan penyaringan kata kunci pada baris rincian level rekognisi.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function sortAndFilterDetailRows(array $rows, string $keyword, string $sort, string $namaDosen): array
    {
        if ($sort === 'desc') {
            usort($rows, fn (array $a, array $b): int => ((int) ($b['count'] ?? 0)) <=> ((int) ($a['count'] ?? 0)));
        } elseif ($sort === 'asc') {
            usort($rows, fn (array $a, array $b): int => ((int) ($a['count'] ?? 0)) <=> ((int) ($b['count'] ?? 0)));
        }

        if ($keyword === '') {
            return $rows;
        }

        $needle = mb_strtolower($keyword);

        return array_values(array_filter($rows, function (array $row) use ($needle, $namaDosen): bool {
            $haystack = mb_strtolower(
                $namaDosen . ' ' . ($row['jenis_label'] ?? '') . ' ' . ($row['level_label'] ?? '')
            );

            return str_contains($haystack, $needle);
        }));
    }

    public function viewPageHome()
    {
        $user = Auth::user();
        $years = range(2021, 2025);
        $dosenScope = $this->resolveDashboardDosenScope($user);

        $moduleStatsPayload = [];
        foreach ($this->dashboardModuleDefinitions() as $def) {
            $moduleStatsPayload = array_merge(
                $moduleStatsPayload,
                $this->collectModuleStats($def, $dosenScope)
            );
        }

        $dosenQuery = Dosen::query();
        if ($user->role === 'penanggung_jawab') {
            $pjDosenIds = $user->accessibleDosenIds();
            if (!empty($pjDosenIds)) {
                $dosenQuery->whereIn('id', $pjDosenIds);
            }
        }
        $dosen = $dosenQuery->take(3)->get();

        // PBI D-05: Grafik persentase level rekognisi khusus role dosen (status Disetujui)
        $rekognisiLevelStats = $user->role === 'dosen'
            ? RekognisiLevelStatisticsService::getForDosen($user->dosen?->id)
            : null;
        $rekognisiLevelDetail = $user->role === 'dosen'
            ? RekognisiLevelStatisticsService::getDetailBreakdownForDosen($user->dosen?->id)
            : null;

        return view('dashboard.home.home', array_merge([
            'uiConfig' => UiSettingService::getDashboardConfig(),
            'dosen' => $dosen,
            'rekognisiLevelStats' => $rekognisiLevelStats,
            'rekognisiLevelDetail' => $rekognisiLevelDetail,
            'years' => $years,
        ], $moduleStatsPayload));
    }

    public function exportDetailLevelRekognisi(Request $request)
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'dosen') {
            abort(403, 'Ekspor detail persentase level rekognisi hanya tersedia untuk dosen.');
        }

        $dosen = $user->dosen;
        $namaDosen = $dosen?->nama_lengkap ?? '-';
        $detail = RekognisiLevelStatisticsService::getDetailBreakdownForDosen($dosen?->id);
        $keyword = trim((string) $request->query('keyword', ''));
        $sort = (string) $request->query('sort', 'default');

        $rows = $this->sortAndFilterDetailRows($detail['rows'], $keyword, $sort, $namaDosen);

        $totalCount = array_sum(array_column($rows, 'count'));
        $totalPercentage = $keyword === ''
            ? (float) $detail['total_percentage']
            : round(array_sum(array_column($rows, 'percentage')), 1);

        return Excel::download(
            new RekognisiLevelDetailExport($namaDosen, $rows, $totalCount, $totalPercentage, $keyword),
            'detail-persentase-level-rekognisi.xlsx'
        );
    }
}
