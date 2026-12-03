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
use App\Services\RekognisiLevelStatisticsService;
use App\Services\UiSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class HomeController extends Controller
{
    /**
     * Hitung total, status Disetujui, dan status Ditolak dalam satu query agregasi kondisional
     * (kompatibel dengan MySQL dan SQLite).
     *
     * @return array{total: int, aktif: int, ditolak: int}
     */
    private function countStatusSummary($query): array
    {
        $row = $query->selectRaw(
            'COUNT(*) as total, ' .
            "COALESCE(SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END), 0) as aktif, " .
            "COALESCE(SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END), 0) as ditolak"
        )->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'aktif' => (int) ($row->aktif ?? 0),
            'ditolak' => (int) ($row->ditolak ?? 0),
        ];
    }

    public function viewPageHome()
    {

        $years = range(2021, 2025);

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $publikasiSummary = $this->countStatusSummary(Publikasi::query());
            $penelitianSummary = $this->countStatusSummary(Penelitian::query());
            $pengabdianSummary = $this->countStatusSummary(Pengabdian::query());
            $hkiSummary = $this->countStatusSummary(Hki::query());
            $rekognisiSummary = $this->countStatusSummary(Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            }));
            $rekognisiLainnyaSummary = $this->countStatusSummary(RekognisiLainnya::query());
            $visitingLectureSummary = $this->countStatusSummary(VisitingLecture::query());
            $penghargaanSummary = $this->countStatusSummary(Penghargaan::query());
            $sertifikasiSummary = $this->countStatusSummary(Sertifikasi::query());
            $anggotaProfesiSummary = $this->countStatusSummary(AnggotaProfesi::query());

            $totalPublikasi = $publikasiSummary['total'];
            $totalPenelitian = $penelitianSummary['total'];
            $totalPengabdian = $pengabdianSummary['total'];
            $totalHki = $hkiSummary['total'];
            $totalRekognisi = $rekognisiSummary['total'];
            $totalRekognisiLainnya = $rekognisiLainnyaSummary['total'];
            $totalVisitingLecture = $visitingLectureSummary['total'];
            $totalPenghargaan = $penghargaanSummary['total'];
            $totalSertifikasi = $sertifikasiSummary['total'];
            $totalAnggotaProfesi = $anggotaProfesiSummary['total'];

            $totalPublikasiAktif = $publikasiSummary['aktif'];
            $totalPublikasiDitolak = $publikasiSummary['ditolak'];

            $totalPenelitianiAktif = $penelitianSummary['aktif'];
            $totalPenelitianDitolak = $penelitianSummary['ditolak'];

            $totalPengabdianAktif = $pengabdianSummary['aktif'];
            $totalPengabdianDitolak = $pengabdianSummary['ditolak'];

            $totalHkiAktif = $hkiSummary['aktif'];
            $totalHkiDitolak = $hkiSummary['ditolak'];

            $totalRekognisiAktif = $rekognisiSummary['aktif'];
            $totalRekognisiDitolak = $rekognisiSummary['ditolak'];

            $totalRekognisiLainnyaAktif = $rekognisiLainnyaSummary['aktif'];
            $totalRekognisiLainnyaDitolak = $rekognisiLainnyaSummary['ditolak'];

            $totalVisitingLectureAktif = $visitingLectureSummary['aktif'];
            $totalVisitingLectureDitolak = $visitingLectureSummary['ditolak'];

            $totalPenghargaanAktif = $penghargaanSummary['aktif'];
            $totalPenghargaanDitolak = $penghargaanSummary['ditolak'];

            $totalSertifikasiAktif = $sertifikasiSummary['aktif'];
            $totalSertifikasiDitolak = $sertifikasiSummary['ditolak'];

            $totalAnggotaProfesiAktif = $anggotaProfesiSummary['aktif'];
            $totalAnggotaProfesiDitolak = $anggotaProfesiSummary['ditolak'];

            $publikasiByYear = Publikasi::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $penelitianByYear = Penelitian::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $pengabdianByYear = Pengabdian::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $rekognisiByYear = Rekognisi::select(DB::raw('tahun, COUNT(*) as total'))
                ->where(function ($q) {
                    $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                })
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $hkiByYear = Hki::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $rekognisiLainnyaByYear = RekognisiLainnya::select(DB::raw('tahun_rekognisi as tahun, COUNT(*) as total'))
                ->whereNotNull('tahun_rekognisi')
                ->groupBy('tahun_rekognisi')
                ->pluck('total', 'tahun')
                ->toArray();

            $visitingLectureByYear = VisitingLecture::select(DB::raw('tahun_kegiatan as tahun, COUNT(*) as total'))
                ->whereNotNull('tahun_kegiatan')
                ->groupBy('tahun_kegiatan')
                ->pluck('total', 'tahun')
                ->toArray();

            $penghargaanByYear = Penghargaan::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $sertifikasiByYear = Sertifikasi::select(DB::raw('tahun_sertifikasi as tahun, COUNT(*) as total'))
                ->whereNotNull('tahun_sertifikasi')
                ->groupBy('tahun_sertifikasi')
                ->pluck('total', 'tahun')
                ->toArray();

            $anggotaProfesiByYear = AnggotaProfesi::select(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4) as tahun, COUNT(*) as total'))
                ->whereNotNull('periode_keanggotaan')
                ->groupBy(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4)'))
                ->pluck('total', 'tahun')
                ->toArray();
        } else {
            $user = Auth::user();
            $dosenIds = $user->role === 'penanggung_jawab'
                ? $user->accessibleDosenIds()
                : ($user->dosen ? [$user->dosen->id] : []);
            $hasDosen = !empty($dosenIds);

            $emptySummary = ['total' => 0, 'aktif' => 0, 'ditolak' => 0];

            $publikasiSummary = $hasDosen ? $this->countStatusSummary(Publikasi::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $penelitianSummary = $hasDosen ? $this->countStatusSummary(Penelitian::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $pengabdianSummary = $hasDosen ? $this->countStatusSummary(Pengabdian::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $hkiSummary = $hasDosen ? $this->countStatusSummary(Hki::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $rekognisiSummary = $hasDosen ? $this->countStatusSummary(Rekognisi::whereIn('dosen_id', $dosenIds)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })) : $emptySummary;
            $rekognisiLainnyaSummary = $hasDosen ? $this->countStatusSummary(RekognisiLainnya::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $visitingLectureSummary = $hasDosen ? $this->countStatusSummary(VisitingLecture::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $penghargaanSummary = $hasDosen ? $this->countStatusSummary(Penghargaan::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $sertifikasiSummary = $hasDosen ? $this->countStatusSummary(Sertifikasi::whereIn('dosen_id', $dosenIds)) : $emptySummary;
            $anggotaProfesiSummary = $hasDosen ? $this->countStatusSummary(AnggotaProfesi::whereIn('dosen_id', $dosenIds)) : $emptySummary;

            $totalPublikasi = $publikasiSummary['total'];
            $totalPenelitian = $penelitianSummary['total'];
            $totalPengabdian = $pengabdianSummary['total'];
            $totalHki = $hkiSummary['total'];
            $totalRekognisi = $rekognisiSummary['total'];
            $totalRekognisiLainnya = $rekognisiLainnyaSummary['total'];
            $totalVisitingLecture = $visitingLectureSummary['total'];
            $totalPenghargaan = $penghargaanSummary['total'];
            $totalSertifikasi = $sertifikasiSummary['total'];
            $totalAnggotaProfesi = $anggotaProfesiSummary['total'];

            $totalPublikasiAktif = $publikasiSummary['aktif'];
            $totalPublikasiDitolak = $publikasiSummary['ditolak'];

            $totalPenelitianiAktif = $penelitianSummary['aktif'];
            $totalPenelitianDitolak = $penelitianSummary['ditolak'];

            $totalPengabdianAktif = $pengabdianSummary['aktif'];
            $totalPengabdianDitolak = $pengabdianSummary['ditolak'];

            $totalHkiAktif = $hkiSummary['aktif'];
            $totalHkiDitolak = $hkiSummary['ditolak'];

            $totalRekognisiAktif = $rekognisiSummary['aktif'];
            $totalRekognisiDitolak = $rekognisiSummary['ditolak'];

            $totalRekognisiLainnyaAktif = $rekognisiLainnyaSummary['aktif'];
            $totalRekognisiLainnyaDitolak = $rekognisiLainnyaSummary['ditolak'];

            $totalVisitingLectureAktif = $visitingLectureSummary['aktif'];
            $totalVisitingLectureDitolak = $visitingLectureSummary['ditolak'];

            $totalPenghargaanAktif = $penghargaanSummary['aktif'];
            $totalPenghargaanDitolak = $penghargaanSummary['ditolak'];

            $totalSertifikasiAktif = $sertifikasiSummary['aktif'];
            $totalSertifikasiDitolak = $sertifikasiSummary['ditolak'];

            $totalAnggotaProfesiAktif = $anggotaProfesiSummary['aktif'];
            $totalAnggotaProfesiDitolak = $anggotaProfesiSummary['ditolak'];

            $publikasiByYear = $hasDosen ? Publikasi::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $penelitianByYear = $hasDosen ? Penelitian::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $pengabdianByYear = $hasDosen ? Pengabdian::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $rekognisiByYear = $hasDosen ? Rekognisi::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->where(function ($q) {
                    $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                })
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $hkiByYear = $hasDosen ? Hki::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $rekognisiLainnyaByYear = $hasDosen ? RekognisiLainnya::select(DB::raw('tahun_rekognisi as tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun_rekognisi')
                ->groupBy('tahun_rekognisi')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $visitingLectureByYear = $hasDosen ? VisitingLecture::select(DB::raw('tahun_kegiatan as tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun_kegiatan')
                ->groupBy('tahun_kegiatan')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $penghargaanByYear = $hasDosen ? Penghargaan::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun')
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $sertifikasiByYear = $hasDosen ? Sertifikasi::select(DB::raw('tahun_sertifikasi as tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('tahun_sertifikasi')
                ->groupBy('tahun_sertifikasi')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $anggotaProfesiByYear = $hasDosen ? AnggotaProfesi::select(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4) as tahun, COUNT(*) as total'))
                ->whereIn('dosen_id', $dosenIds)
                ->whereNotNull('periode_keanggotaan')
                ->groupBy(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4)'))
                ->pluck('total', 'tahun')
                ->toArray() : [];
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
        $rekognisiLevelDashboard = Auth::user()->role === 'dosen'
            ? RekognisiLevelStatisticsService::getDashboardDataForDosen(Auth::user()->dosen?->id)
            : null;
        $rekognisiLevelStats = $rekognisiLevelDashboard['stats'] ?? null;
        $rekognisiLevelDetail = $rekognisiLevelDashboard['detail'] ?? null;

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
        $sort = (string) $request->query('sort', 'default');

        $rows = $detail['rows'];
        if ($sort === 'desc') {
            usort($rows, fn (array $a, array $b): int => ((int) ($b['count'] ?? 0)) <=> ((int) ($a['count'] ?? 0)));
        } elseif ($sort === 'asc') {
            usort($rows, fn (array $a, array $b): int => ((int) ($a['count'] ?? 0)) <=> ((int) ($b['count'] ?? 0)));
        }

        if ($keyword !== '') {
            $needle = mb_strtolower($keyword);
            $rows = array_values(array_filter($rows, function (array $row) use ($needle, $namaDosen): bool {
                $haystack = mb_strtolower(
                    $namaDosen . ' ' . ($row['jenis_label'] ?? '') . ' ' . ($row['level_label'] ?? '')
                );
                return str_contains($haystack, $needle);
            }));
        }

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
