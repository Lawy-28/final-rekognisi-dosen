<?php

namespace App\Http\Controllers;

use App\Models\Hki;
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
use App\Services\DashboardRekognisiChartService;
use App\Services\RekognisiLevelStatisticsService;
use App\Services\UiSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class HomeController extends Controller
{
    public function viewPageHome(Request $request)
    {
        $reqStart = $request->filled('tahun_awal') && is_numeric($request->query('tahun_awal'))
            ? (int) $request->query('tahun_awal')
            : null;
        $reqEnd = $request->filled('tahun_akhir') && is_numeric($request->query('tahun_akhir'))
            ? (int) $request->query('tahun_akhir')
            : null;

        $years = DashboardRekognisiChartService::resolveYears($reqStart, $reqEnd);

        $chartByYear = DashboardRekognisiChartService::getAllByYearForUser(Auth::user());
        $dynamicChartSeries = DashboardRekognisiChartService::getDynamicCategoriesByYearForUser(Auth::user());
        $dynamicCategoryCards = DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser(Auth::user());
        $publikasiByYear = $chartByYear['publikasiByYear'];
        $penelitianByYear = $chartByYear['penelitianByYear'];
        $pengabdianByYear = $chartByYear['pengabdianByYear'];
        $rekognisiByYear = $chartByYear['rekognisiByYear'];
        $hkiByYear = $chartByYear['hkiByYear'];
        $rekognisiLainnyaByYear = $chartByYear['rekognisiLainnyaByYear'];
        $visitingLectureByYear = $chartByYear['visitingLectureByYear'];
        $penghargaanByYear = $chartByYear['penghargaanByYear'];
        $sertifikasiByYear = $chartByYear['sertifikasiByYear'];
        $anggotaProfesiByYear = $chartByYear['anggotaProfesiByYear'];

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $totalPublikasi = Publikasi::count();
            $totalPenelitian = Penelitian::count();
            $totalPengabdian = Pengabdian::count();
            $totalHki = Hki::count();
            $totalRekognisi = Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->count();
            $totalRekognisiLainnya = RekognisiLainnya::count();
            $totalVisitingLecture = VisitingLecture::count();
            $totalPenghargaan = Penghargaan::count();
            $totalSertifikasi = Sertifikasi::count();
            $totalAnggotaProfesi = AnggotaProfesi::count();

            $totalPublikasiAktif = Publikasi::where('status', 'Disetujui')->count();
            $totalPublikasiDitolak = Publikasi::where('status', 'Ditolak')->count();

            $totalPenelitianiAktif = Penelitian::where('status', 'Disetujui')->count();
            $totalPenelitianDitolak = Penelitian::where('status', 'Ditolak')->count();

            $totalPengabdianAktif = Pengabdian::where('status', 'Disetujui')->count();
            $totalPengabdianDitolak = Pengabdian::where('status', 'Ditolak')->count();

            $totalHkiAktif = Hki::where('status', 'Disetujui')->count();
            $totalHkiDitolak = Hki::where('status', 'Ditolak')->count();

            $totalRekognisiAktif = Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Disetujui')->count();
            $totalRekognisiDitolak = Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Ditolak')->count();

            $totalRekognisiLainnyaAktif = RekognisiLainnya::where('status', 'Disetujui')->count();
            $totalRekognisiLainnyaDitolak = RekognisiLainnya::where('status', 'Ditolak')->count();

            $totalVisitingLectureAktif = VisitingLecture::where('status', 'Disetujui')->count();
            $totalVisitingLectureDitolak = VisitingLecture::where('status', 'Ditolak')->count();

            $totalPenghargaanAktif = Penghargaan::where('status', 'Disetujui')->count();
            $totalPenghargaanDitolak = Penghargaan::where('status', 'Ditolak')->count();

            $totalSertifikasiAktif = Sertifikasi::where('status', 'Disetujui')->count();
            $totalSertifikasiDitolak = Sertifikasi::where('status', 'Ditolak')->count();

            $totalAnggotaProfesiAktif = AnggotaProfesi::where('status', 'Disetujui')->count();
            $totalAnggotaProfesiDitolak = AnggotaProfesi::where('status', 'Ditolak')->count();
        } else {
            $user = Auth::user();
            $dosenIds = $user->role === 'penanggung_jawab'
                ? $user->accessibleDosenIds()
                : ($user->dosen ? [$user->dosen->id] : []);
            $hasDosen = !empty($dosenIds);

            $scope = function ($query, string $collabTable, string $collabFk) use ($dosenIds) {
                return $query->where(function ($q) use ($dosenIds, $collabTable, $collabFk) {
                    $q->whereIn('dosen_id', $dosenIds)
                        ->orWhereIn('id', function ($sub) use ($dosenIds, $collabTable, $collabFk) {
                            $sub->select($collabFk)
                                ->from($collabTable)
                                ->whereIn('dosen_id', $dosenIds)
                                ->where('claim_status', \App\Services\KolaboratorClaimService::STATUS_CLAIMED);
                        });
                });
            };

            $totalPublikasi = $hasDosen ? $scope(Publikasi::query(), 'kolaborator_publikasi', 'publikasi_id')->count() : 0;
            $totalPenelitian = $hasDosen ? $scope(Penelitian::query(), 'kolaborator_penelitian', 'penelitian_id')->count() : 0;
            $totalPengabdian = $hasDosen ? $scope(Pengabdian::query(), 'kolaborator_pengabdian', 'pengabdian_id')->count() : 0;
            $totalHki = $hasDosen ? $scope(Hki::query(), 'kolaborator_hki', 'hki_id')->count() : 0;
            $totalRekognisi = $hasDosen ? $scope(Rekognisi::query()->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            }), 'kolaborator_rekognisi', 'rekognisi_id')->count() : 0;
            $totalRekognisiLainnya = $hasDosen ? $scope(RekognisiLainnya::query(), 'kolaborator_rekognisi_lainnyas', 'rekognisi_lainnya_id')->count() : 0;
            $totalVisitingLecture = $hasDosen ? $scope(VisitingLecture::query(), 'kolaborator_visiting_lectures', 'visiting_lecture_id')->count() : 0;
            $totalPenghargaan = $hasDosen ? $scope(Penghargaan::query(), 'kolaborator_penghargaans', 'penghargaan_id')->count() : 0;
            $totalSertifikasi = $hasDosen ? $scope(Sertifikasi::query(), 'kolaborator_sertifikasis', 'sertifikasi_id')->count() : 0;
            $totalAnggotaProfesi = $hasDosen ? $scope(AnggotaProfesi::query(), 'kolaborator_anggota_profesis', 'anggota_profesi_id')->count() : 0;

            $totalPublikasiAktif = $hasDosen ? $scope(Publikasi::where('status', 'Disetujui'), 'kolaborator_publikasi', 'publikasi_id')->count() : 0;
            $totalPublikasiDitolak = $hasDosen ? $scope(Publikasi::where('status', 'Ditolak'), 'kolaborator_publikasi', 'publikasi_id')->count() : 0;

            $totalPenelitianiAktif = $hasDosen ? $scope(Penelitian::where('status', 'Disetujui'), 'kolaborator_penelitian', 'penelitian_id')->count() : 0;
            $totalPenelitianDitolak = $hasDosen ? $scope(Penelitian::where('status', 'Ditolak'), 'kolaborator_penelitian', 'penelitian_id')->count() : 0;

            $totalPengabdianAktif = $hasDosen ? $scope(Pengabdian::where('status', 'Disetujui'), 'kolaborator_pengabdian', 'pengabdian_id')->count() : 0;
            $totalPengabdianDitolak = $hasDosen ? $scope(Pengabdian::where('status', 'Ditolak'), 'kolaborator_pengabdian', 'pengabdian_id')->count() : 0;

            $totalHkiAktif = $hasDosen ? $scope(Hki::where('status', 'Disetujui'), 'kolaborator_hki', 'hki_id')->count() : 0;
            $totalHkiDitolak = $hasDosen ? $scope(Hki::where('status', 'Ditolak'), 'kolaborator_hki', 'hki_id')->count() : 0;

            $totalRekognisiAktif = $hasDosen ? $scope(Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Disetujui'), 'kolaborator_rekognisi', 'rekognisi_id')->count() : 0;
            $totalRekognisiDitolak = $hasDosen ? $scope(Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Ditolak'), 'kolaborator_rekognisi', 'rekognisi_id')->count() : 0;

            $totalRekognisiLainnyaAktif = $hasDosen ? $scope(RekognisiLainnya::where('status', 'Disetujui'), 'kolaborator_rekognisi_lainnyas', 'rekognisi_lainnya_id')->count() : 0;
            $totalRekognisiLainnyaDitolak = $hasDosen ? $scope(RekognisiLainnya::where('status', 'Ditolak'), 'kolaborator_rekognisi_lainnyas', 'rekognisi_lainnya_id')->count() : 0;

            $totalVisitingLectureAktif = $hasDosen ? $scope(VisitingLecture::where('status', 'Disetujui'), 'kolaborator_visiting_lectures', 'visiting_lecture_id')->count() : 0;
            $totalVisitingLectureDitolak = $hasDosen ? $scope(VisitingLecture::where('status', 'Ditolak'), 'kolaborator_visiting_lectures', 'visiting_lecture_id')->count() : 0;

            $totalPenghargaanAktif = $hasDosen ? $scope(Penghargaan::where('status', 'Disetujui'), 'kolaborator_penghargaans', 'penghargaan_id')->count() : 0;
            $totalPenghargaanDitolak = $hasDosen ? $scope(Penghargaan::where('status', 'Ditolak'), 'kolaborator_penghargaans', 'penghargaan_id')->count() : 0;

            $totalSertifikasiAktif = $hasDosen ? $scope(Sertifikasi::where('status', 'Disetujui'), 'kolaborator_sertifikasis', 'sertifikasi_id')->count() : 0;
            $totalSertifikasiDitolak = $hasDosen ? $scope(Sertifikasi::where('status', 'Ditolak'), 'kolaborator_sertifikasis', 'sertifikasi_id')->count() : 0;

            $totalAnggotaProfesiAktif = $hasDosen ? $scope(AnggotaProfesi::where('status', 'Disetujui'), 'kolaborator_anggota_profesis', 'anggota_profesi_id')->count() : 0;
            $totalAnggotaProfesiDitolak = $hasDosen ? $scope(AnggotaProfesi::where('status', 'Ditolak'), 'kolaborator_anggota_profesis', 'anggota_profesi_id')->count() : 0;
        }

        $persenPublikasiDitolak = $totalPublikasi > 0 ? ($totalPublikasiDitolak / $totalPublikasi) * 100 : 0;
        $persenPenelitianDitolak = $totalPenelitian > 0 ? ($totalPenelitianDitolak / $totalPenelitian) * 100 : 0;
        $persenPengabdianDitolak = $totalPengabdian > 0 ? ($totalPengabdianDitolak / $totalPengabdian) * 100 : 0;
        $persenHkiDitolak = $totalHki > 0 ? ($totalHkiDitolak / $totalHki) * 100 : 0;
        $persenRekognisiDitolak = $totalRekognisi > 0 ? ($totalRekognisiDitolak / $totalRekognisi) * 100 : 0;
        $persenRekognisiLainnyaDitolak = $totalRekognisiLainnya > 0 ? ($totalRekognisiLainnyaDitolak / $totalRekognisiLainnya) * 100 : 0;
        $persenVisitingLectureDitolak = $totalVisitingLecture > 0 ? ($totalVisitingLectureDitolak / $totalVisitingLecture) * 100 : 0;
        $persenPenghargaanDitolak = $totalPenghargaan > 0 ? ($totalPenghargaanDitolak / $totalPenghargaan) * 100 : 0;
        $persenSertifikasiDitolak = $totalSertifikasi > 0 ? ($totalSertifikasiDitolak / $totalSertifikasi) * 100 : 0;
        $persenAnggotaProfesiDitolak = $totalAnggotaProfesi > 0 ? ($totalAnggotaProfesiDitolak / $totalAnggotaProfesi) * 100 : 0;

        $dosenQuery = Dosen::query();
        if (Auth::user()->role === 'penanggung_jawab') {
            $user = Auth::user();
            $dosenIds = $user->accessibleDosenIds();
            if (!empty($dosenIds)) {
                $dosenQuery->whereIn('id', $dosenIds);
            }
        }
        $dosen = $dosenQuery->take(3)->get();

        // PBI D-05: Grafik persentase level rekognisi khusus role dosen (status Disetujui)
        $rekognisiLevelStats = Auth::user()->role === 'dosen'
            ? RekognisiLevelStatisticsService::getForDosen(Auth::user()->dosen?->id)
            : null;
        $rekognisiLevelDetail = Auth::user()->role === 'dosen'
            ? RekognisiLevelStatisticsService::getDetailBreakdownForDosen(Auth::user()->dosen?->id)
            : null;

        return view('dashboard.home.home', [
            'uiConfig' => UiSettingService::getDashboardConfig(),
            'dosen' => $dosen,
            'rekognisiLevelStats' => $rekognisiLevelStats,
            'rekognisiLevelDetail' => $rekognisiLevelDetail,
            'totalPublikasi' => $totalPublikasi,
            'totalPenelitian' => $totalPenelitian,
            'totalPengabdian' => $totalPengabdian,
            'totalHki' => $totalHki,
            'totalRekognisi' => $totalRekognisi,
            'totalPublikasiAktif' => $totalPublikasiAktif,
            'totalPenelitianiAktif' => $totalPenelitianiAktif,
            'totalHkiAktif' => $totalHkiAktif,
            'totalPengabdianAktif' => $totalPengabdianAktif,
            'totalRekognisiAktif' => $totalRekognisiAktif,
            'totalPublikasiDitolak' => $totalPublikasiDitolak,
            'totalPenelitianDitolak' => $totalPenelitianDitolak,
            'totalHkiDitolak' => $totalHkiDitolak,
            'totalPengabdianDitolak' => $totalPengabdianDitolak,
            'totalRekognisiDitolak' => $totalRekognisiDitolak,
            'totalRekognisiLainnyaAktif' => $totalRekognisiLainnyaAktif,
            'totalRekognisiLainnyaDitolak' => $totalRekognisiLainnyaDitolak,
            'totalVisitingLectureAktif' => $totalVisitingLectureAktif,
            'totalVisitingLectureDitolak' => $totalVisitingLectureDitolak,
            'totalPenghargaanAktif' => $totalPenghargaanAktif,
            'totalPenghargaanDitolak' => $totalPenghargaanDitolak,
            'totalSertifikasiAktif' => $totalSertifikasiAktif,
            'totalSertifikasiDitolak' => $totalSertifikasiDitolak,
            'totalAnggotaProfesiAktif' => $totalAnggotaProfesiAktif,
            'totalAnggotaProfesiDitolak' => $totalAnggotaProfesiDitolak,
            'persenPublikasiDitolak' => $persenPublikasiDitolak,
            'persenPenelitianDitolak' => $persenPenelitianDitolak,
            'persenPengabdianDitolak' => $persenPengabdianDitolak,
            'persenRekognisiDitolak' => $persenRekognisiDitolak,
            'persenHkiDitolak' => $persenHkiDitolak,
            'persenRekognisiLainnyaDitolak' => $persenRekognisiLainnyaDitolak,
            'persenVisitingLectureDitolak' => $persenVisitingLectureDitolak,
            'persenPenghargaanDitolak' => $persenPenghargaanDitolak,
            'persenSertifikasiDitolak' => $persenSertifikasiDitolak,
            'persenAnggotaProfesiDitolak' => $persenAnggotaProfesiDitolak,
            'years' => $years,
            'publikasiByYear' => $publikasiByYear,
            'penelitianByYear' => $penelitianByYear,
            'pengabdianByYear' => $pengabdianByYear,
            'hkiByYear' => $hkiByYear,
            'rekognisiByYear' => $rekognisiByYear,
            'rekognisiLainnyaByYear' => $rekognisiLainnyaByYear,
            'visitingLectureByYear' => $visitingLectureByYear,
            'penghargaanByYear' => $penghargaanByYear,
            'sertifikasiByYear' => $sertifikasiByYear,
            'anggotaProfesiByYear' => $anggotaProfesiByYear,
            'dynamicChartSeries' => $dynamicChartSeries,
            'dynamicCategoryCards' => $dynamicCategoryCards,
        ]);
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
        $jenis = trim((string) $request->query('jenis', ''));
        $level = trim((string) $request->query('level', ''));
        $tahun = trim((string) $request->query('tahun', ''));
        $sort = (string) $request->query('sort', 'default');

        $rows = $detail['rows'];
        if ($sort === 'desc') {
            usort($rows, fn (array $a, array $b): int => ((int) ($b['count'] ?? 0)) <=> ((int) ($a['count'] ?? 0)));
        } elseif ($sort === 'asc') {
            usort($rows, fn (array $a, array $b): int => ((int) ($a['count'] ?? 0)) <=> ((int) ($b['count'] ?? 0)));
        }

        if ($jenis !== '') {
            $jenisNeedle = mb_strtolower($jenis);
            $rows = array_values(array_filter($rows, function (array $row) use ($jenisNeedle): bool {
                return mb_strtolower((string) ($row['jenis_key'] ?? '')) === $jenisNeedle
                    || mb_strtolower((string) ($row['jenis_label'] ?? '')) === $jenisNeedle;
            }));
        }

        if ($level !== '') {
            $normalizedLevel = RekognisiLevelStatisticsService::normalizeLevel($level) ?? mb_strtolower($level);
            $rows = array_values(array_filter($rows, function (array $row) use ($normalizedLevel): bool {
                return mb_strtolower((string) ($row['level_key'] ?? '')) === $normalizedLevel;
            }));
        }

        if ($tahun !== '') {
            $rows = array_values(array_filter($rows, function (array $row) use ($tahun): bool {
                return (string) ($row['tahun'] ?? '') === $tahun;
            }));
        }

        if ($keyword !== '') {
            $needle = mb_strtolower($keyword);
            $rows = array_values(array_filter($rows, function (array $row) use ($needle, $namaDosen): bool {
                $haystack = mb_strtolower(
                    $namaDosen . ' ' . ($row['jenis_label'] ?? '') . ' ' . ($row['level_label'] ?? '') . ' ' . ($row['tahun'] ?? '')
                );
                return str_contains($haystack, $needle);
            }));
        }

        $hasAnyFilter = $keyword !== '' || $jenis !== '' || $level !== '' || $tahun !== '';
        $totalCount = array_sum(array_column($rows, 'count'));

        if ($hasAnyFilter && $totalCount > 0) {
            $rowCounts = [];
            foreach ($rows as $idx => $r) {
                $rowCounts['r_' . $idx] = (int) ($r['count'] ?? 0);
            }
            $recalculated = RekognisiLevelStatisticsService::calculatePercentages($rowCounts);
            foreach ($rows as $idx => &$r) {
                $pct = $recalculated['r_' . $idx] ?? 0.0;
                $r['percentage'] = $pct;
                $r['percentage_formatted'] = RekognisiLevelStatisticsService::formatPercentage($pct);
            }
            unset($r);
        }

        $totalPercentage = !$hasAnyFilter
            ? (float) $detail['total_percentage']
            : ($totalCount > 0 ? 100.0 : 0.0);

        $jenisLabels = [
            'rekognisi' => 'Rekognisi',
            'rekognisi_lainnya' => 'Rekognisi Lainnya',
            'visiting_lecture' => 'Visiting Lecture',
            'penghargaan' => 'Penghargaan',
            'sertifikasi' => 'Sertifikasi',
            'publikasi' => 'Publikasi',
        ];
        $jenisLabel = $jenis !== '' ? ($jenisLabels[mb_strtolower($jenis)] ?? $jenis) : '';
        $levelKey = $level !== '' ? (RekognisiLevelStatisticsService::normalizeLevel($level) ?? mb_strtolower($level)) : '';
        $levelLabel = $levelKey !== '' ? (RekognisiLevelStatisticsService::LEVEL_DEFINITIONS[$levelKey]['label'] ?? $level) : '';

        return Excel::download(
            new RekognisiLevelDetailExport($namaDosen, $rows, $totalCount, $totalPercentage, $keyword, $jenisLabel, $levelLabel, $tahun),
            'detail-persentase-level-rekognisi.xlsx'
        );
    }
}
