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
    public function viewPageHome()
    {

        $years = range(2021, 2025);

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

            $totalPublikasi = $hasDosen ? Publikasi::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalPenelitian = $hasDosen ? Penelitian::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalPengabdian = $hasDosen ? Pengabdian::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalHki = $hasDosen ? Hki::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalRekognisi = $hasDosen ? Rekognisi::whereIn('dosen_id', $dosenIds)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->count() : 0;
            $totalRekognisiLainnya = $hasDosen ? RekognisiLainnya::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalVisitingLecture = $hasDosen ? VisitingLecture::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalPenghargaan = $hasDosen ? Penghargaan::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalSertifikasi = $hasDosen ? Sertifikasi::whereIn('dosen_id', $dosenIds)->count() : 0;
            $totalAnggotaProfesi = $hasDosen ? AnggotaProfesi::whereIn('dosen_id', $dosenIds)->count() : 0;

            $totalPublikasiAktif = $hasDosen ? Publikasi::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalPublikasiDitolak = $hasDosen ? Publikasi::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalPenelitianiAktif = $hasDosen ? Penelitian::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalPenelitianDitolak = $hasDosen ? Penelitian::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalPengabdianAktif = $hasDosen ? Pengabdian::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalPengabdianDitolak = $hasDosen ? Pengabdian::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalHkiAktif = $hasDosen ? Hki::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalHkiDitolak = $hasDosen ? Hki::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalRekognisiAktif = $hasDosen ? Rekognisi::whereIn('dosen_id', $dosenIds)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Disetujui')->count() : 0;
            $totalRekognisiDitolak = $hasDosen ? Rekognisi::whereIn('dosen_id', $dosenIds)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Ditolak')->count() : 0;

            $totalRekognisiLainnyaAktif = $hasDosen ? RekognisiLainnya::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalRekognisiLainnyaDitolak = $hasDosen ? RekognisiLainnya::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalVisitingLectureAktif = $hasDosen ? VisitingLecture::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalVisitingLectureDitolak = $hasDosen ? VisitingLecture::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalPenghargaanAktif = $hasDosen ? Penghargaan::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalPenghargaanDitolak = $hasDosen ? Penghargaan::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalSertifikasiAktif = $hasDosen ? Sertifikasi::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalSertifikasiDitolak = $hasDosen ? Sertifikasi::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

            $totalAnggotaProfesiAktif = $hasDosen ? AnggotaProfesi::whereIn('dosen_id', $dosenIds)->where('status', 'Disetujui')->count() : 0;
            $totalAnggotaProfesiDitolak = $hasDosen ? AnggotaProfesi::whereIn('dosen_id', $dosenIds)->where('status', 'Ditolak')->count() : 0;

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
