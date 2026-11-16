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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function viewPageHome()
    {

        $years = range(2021, 2025);

        if (Auth::user()->role === 'admin') {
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
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $penelitianByYear = Penelitian::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $pengabdianByYear = Pengabdian::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $rekognisiByYear = Rekognisi::select(DB::raw('tahun, COUNT(*) as total'))
                ->where(function ($q) {
                    $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                })
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $hkiByYear = Hki::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $rekognisiLainnyaByYear = RekognisiLainnya::select(DB::raw('tahun_rekognisi as tahun, COUNT(*) as total'))
                ->whereIn('tahun_rekognisi', $years)
                ->groupBy('tahun_rekognisi')
                ->pluck('total', 'tahun')
                ->toArray();

            $visitingLectureByYear = VisitingLecture::select(DB::raw('tahun_kegiatan as tahun, COUNT(*) as total'))
                ->whereIn('tahun_kegiatan', $years)
                ->groupBy('tahun_kegiatan')
                ->pluck('total', 'tahun')
                ->toArray();

            $penghargaanByYear = Penghargaan::select(DB::raw('tahun, COUNT(*) as total'))
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray();

            $sertifikasiByYear = Sertifikasi::select(DB::raw('tahun_sertifikasi as tahun, COUNT(*) as total'))
                ->whereIn('tahun_sertifikasi', $years)
                ->groupBy('tahun_sertifikasi')
                ->pluck('total', 'tahun')
                ->toArray();

            $anggotaProfesiByYear = AnggotaProfesi::select(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4) as tahun, COUNT(*) as total'))
                ->whereIn(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4)'), $years)
                ->groupBy(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4)'))
                ->pluck('total', 'tahun')
                ->toArray();
        } else {
            $dosenId = Auth::user()->dosen?->id;

            $totalPublikasi = $dosenId ? Publikasi::where('dosen_id', $dosenId)->count() : 0;
            $totalPenelitian = $dosenId ? Penelitian::where('dosen_id', $dosenId)->count() : 0;
            $totalPengabdian = $dosenId ? Pengabdian::where('dosen_id', $dosenId)->count() : 0;
            $totalHki = $dosenId ? Hki::where('dosen_id', $dosenId)->count() : 0;
            $totalRekognisi = $dosenId ? Rekognisi::where('dosen_id', $dosenId)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->count() : 0;
            $totalRekognisiLainnya = $dosenId ? RekognisiLainnya::where('dosen_id', $dosenId)->count() : 0;
            $totalVisitingLecture = $dosenId ? VisitingLecture::where('dosen_id', $dosenId)->count() : 0;
            $totalPenghargaan = $dosenId ? Penghargaan::where('dosen_id', $dosenId)->count() : 0;
            $totalSertifikasi = $dosenId ? Sertifikasi::where('dosen_id', $dosenId)->count() : 0;
            $totalAnggotaProfesi = $dosenId ? AnggotaProfesi::where('dosen_id', $dosenId)->count() : 0;

            $totalPublikasiAktif = $dosenId ? Publikasi::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalPublikasiDitolak = $dosenId ? Publikasi::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalPenelitianiAktif = $dosenId ? Penelitian::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalPenelitianDitolak = $dosenId ? Penelitian::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalPengabdianAktif = $dosenId ? Pengabdian::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalPengabdianDitolak = $dosenId ? Pengabdian::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalHkiAktif = $dosenId ? Hki::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalHkiDitolak = $dosenId ? Hki::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalRekognisiAktif = $dosenId ? Rekognisi::where('dosen_id', $dosenId)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Disetujui')->count() : 0;
            $totalRekognisiDitolak = $dosenId ? Rekognisi::where('dosen_id', $dosenId)->where(function ($q) {
                $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
            })->where('status', 'Ditolak')->count() : 0;

            $totalRekognisiLainnyaAktif = $dosenId ? RekognisiLainnya::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalRekognisiLainnyaDitolak = $dosenId ? RekognisiLainnya::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalVisitingLectureAktif = $dosenId ? VisitingLecture::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalVisitingLectureDitolak = $dosenId ? VisitingLecture::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalPenghargaanAktif = $dosenId ? Penghargaan::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalPenghargaanDitolak = $dosenId ? Penghargaan::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalSertifikasiAktif = $dosenId ? Sertifikasi::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalSertifikasiDitolak = $dosenId ? Sertifikasi::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $totalAnggotaProfesiAktif = $dosenId ? AnggotaProfesi::where('dosen_id', $dosenId)->where('status', 'Disetujui')->count() : 0;
            $totalAnggotaProfesiDitolak = $dosenId ? AnggotaProfesi::where('dosen_id', $dosenId)->where('status', 'Ditolak')->count() : 0;

            $publikasiByYear = $dosenId ? Publikasi::select(DB::raw('tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $penelitianByYear = $dosenId ? Penelitian::select(DB::raw('tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $pengabdianByYear = $dosenId ? Pengabdian::select(DB::raw('tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $rekognisiByYear = $dosenId ? Rekognisi::select(DB::raw('tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->where(function ($q) {
                    $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
                })
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $hkiByYear = $dosenId ? Hki::select(DB::raw('tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $rekognisiLainnyaByYear = $dosenId ? RekognisiLainnya::select(DB::raw('tahun_rekognisi as tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun_rekognisi', $years)
                ->groupBy('tahun_rekognisi')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $visitingLectureByYear = $dosenId ? VisitingLecture::select(DB::raw('tahun_kegiatan as tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun_kegiatan', $years)
                ->groupBy('tahun_kegiatan')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $penghargaanByYear = $dosenId ? Penghargaan::select(DB::raw('tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun', $years)
                ->groupBy('tahun')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $sertifikasiByYear = $dosenId ? Sertifikasi::select(DB::raw('tahun_sertifikasi as tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn('tahun_sertifikasi', $years)
                ->groupBy('tahun_sertifikasi')
                ->pluck('total', 'tahun')
                ->toArray() : [];

            $anggotaProfesiByYear = $dosenId ? AnggotaProfesi::select(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4) as tahun, COUNT(*) as total'))
                ->where('dosen_id', $dosenId)
                ->whereIn(DB::raw('SUBSTRING(periode_keanggotaan, 1, 4)'), $years)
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

        $dosen = Dosen::take(3)->get();

        return view('dashboard.home.home', [
            'dosen' => $dosen,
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
}
