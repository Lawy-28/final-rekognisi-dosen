<?php

namespace App\Http\Controllers;

use App\Models\Hki;
use App\Models\Misi;
use App\Models\Visi;
use App\Models\Dosen;
use App\Models\FileHki;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use Illuminate\Http\Request;
use App\Models\FilePublikasi;
use App\Models\FileRekognisi;
use App\Models\FilePenelitian;
use App\Models\FilePengabdian;
use App\Models\RekognisiLainnya;
use App\Models\VisitingLecture;
use App\Models\Penghargaan;
use App\Models\Sertifikasi;
use App\Models\AnggotaProfesi;
use Illuminate\Support\Facades\DB;

class LandingPageController extends Controller
{
    public function viewPageLandingPage()
    {
        $visi = Visi::all();

        $misi = Misi::all();

        $years = range(2021, 2025);

        $totalPublikasi = Publikasi::count();
        $totalPenelitian = Penelitian::count();
        $totalPengabdian = Pengabdian::count();
        $totalHki = Hki::count();
        $totalRekognisi = Rekognisi::where(function ($q) {
            $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
        })->count();

        $totalPublikasiAktif = Publikasi::where('status', 'Disetujui')->count();
        $totalPenelitianiAktif = penelitian::where('status', 'Disetujui')->count();
        $totalPengabdianAktif = Pengabdian::where('status', 'Disetujui')->count();
        $totalHkiAktif = Hki::where('status', 'Disetujui')->count();
        $totalRekognisiAktif = Rekognisi::where(function ($q) {
            $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
        })->where('status', 'Disetujui')->count();

        // $publikasiByYear = Publikasi::select(DB::raw('tahun, COUNT(*) as total'))
        //     ->whereIn('tahun', $years)
        //     ->where('status', 'Disetujui')
        //     ->groupBy('tahun')
        //     ->pluck('total', 'tahun')
        //     ->toArray();

        // $penelitianByYear = Penelitian::select(DB::raw('tahun, COUNT(*) as total'))
        //     ->whereIn('tahun', $years)
        //     ->where('status', 'Disetujui')
        //     ->groupBy('tahun')
        //     ->pluck('total', 'tahun')
        //     ->toArray();

        // $pengabdianByYear = Pengabdian::select(DB::raw('tahun, COUNT(*) as total'))
        //     ->whereIn('tahun', $years)
        //     ->where('status', 'Disetujui')
        //     ->groupBy('tahun')
        //     ->pluck('total', 'tahun')
        //     ->toArray();

        // $rekognisiByYear = Rekognisi::select(DB::raw('tahun, COUNT(*) as total'))
        //     ->whereIn('tahun', $years)
        //     ->where('status', 'Disetujui')
        //     ->groupBy('tahun')
        //     ->pluck('total', 'tahun')
        //     ->toArray();

        // $hkiByYear = Hki::select(DB::raw('tahun, COUNT(*) as total'))
        //     ->whereIn('tahun', $years)
        //     ->where('status', 'Disetujui')
        //     ->groupBy('tahun')
        //     ->pluck('total', 'tahun')
        //     ->toArray();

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

        return view('landing-page.home', [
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
            'visi' => $visi,
            'misi' => $misi,
        ]);
    }

    public function viewPageRekognisi()
    {
        $rekognisi = Rekognisi::where(function ($q) {
            $q->where('kategori', 'Rekognisi')
              ->orWhereNull('kategori');
        })->get();

        return view('landing-page.rekognisi', [
            'rekognisi' => $rekognisi,
        ]);
    }

    public function detailFileRekognisi($id)
    {
        $fileRekognisi = FileRekognisi::where('rekognisi_id', $id)->get();

        $html = '';

        if ($fileRekognisi->isEmpty()) {
            return response('Tidak ada file rekognisi yang tersedia.', 404);
        }

        foreach ($fileRekognisi as $file) {
            $tipe = '';
            if ($file->tipe === 'pdf') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                $tipe = 'PDF';
            } elseif ($file->tipe === 'docx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                $tipe = 'DOCX';
            } elseif ($file->tipe === 'xlsx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                $tipe = 'XLSX';
            } elseif ($file->tipe === 'gambar') {
                $icon = asset('storage/file_rekognisi/' . $file->nama_file);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->ukuran_file ?? $file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-rekognisi-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">

                <a href="' . route('download.file.rekognisi', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchRekognisi(Request $request)
    {
        $request->validate(rules: [
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Rekognisi::where(function ($q) {
                $q->where('kategori', 'Rekognisi')
                  ->orWhereNull('kategori');
            })
            ->where(function ($q) use ($keyword) {
                $q->where('nama_dosen', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('bentuk_rekognisi', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('penyelenggara', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('tingkat', 'LIKE', '%' . $keyword . '%');
            })
            ->get();

        return response()->json($results);
    }

    public function viewPageHki()
    {
        $hki = Hki::all();

        return view('landing-page.hki', [
            'hki' => $hki,
        ]);
    }

    public function detailFileHki($id)
    {
        $fileHki = FileHki::where('hki_id', $id)->get();

        $html = '';

        if ($fileHki->isEmpty()) {
            return response('Tidak ada file hak kekayaan intelektual yang tersedia.', 404);
        }

        foreach ($fileHki as $file) {
            $tipe = '';
            if ($file->tipe === 'pdf') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                $tipe = 'PDF';
            } elseif ($file->tipe === 'docx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                $tipe = 'DOCX';
            } elseif ($file->tipe === 'xlsx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                $tipe = 'XLSX';
            } elseif ($file->tipe === 'gambar') {
                $icon = asset('storage/file_rekognisi/' . $file->nama_file);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->ukuran_file ?? $file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-rekognisi-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">

                <a href="' . route('download.file.hki', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchHki(Request $request)
    {
        $request->validate(rules: [
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Hki::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('hak_cipta', 'LIKE', '%' . $keyword . '%')
            ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jenis', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPagePengabdian()
    {
        $pengabdian = Pengabdian::all();

        return view('landing-page.pengabdian', [
            'pengabdian' => $pengabdian,
        ]);
    }

    public function detailFilePengabdian($id)
    {
        $filePengabdian = FilePengabdian::where('pengabdian_id', $id)->get();

        $html = '';

        if ($filePengabdian->isEmpty()) {
            return response('Tidak ada file pengabdian yang tersedia.', 404);
        }

        foreach ($filePengabdian as $file) {
            $tipe = '';
            if ($file->tipe === 'pdf') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                $tipe = 'PDF';
            } elseif ($file->tipe === 'docx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                $tipe = 'DOCX';
            } elseif ($file->tipe === 'xlsx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                $tipe = 'XLSX';
            } elseif ($file->tipe === 'gambar') {
                $icon = asset('storage/file_rekognisi/' . $file->nama_file);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->ukuran_file ?? $file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-rekognisi-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">

                <a href="' . route('download.file.pengabdian', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchPengabdian(Request $request)
    {
        $request->validate(rules: [
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Pengabdian::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jabatan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
            ->orWhere('besaran_dana', 'LIKE', '%' . $keyword . '%')
            ->orWhere('sumber_dana', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPagePenelitian()
    {
        $penelitian = Penelitian::all();

        return view('landing-page.penelitian', [
            'penelitian' => $penelitian,
        ]);
    }

    public function detailFilePenelitian($id)
    {
        $filePenelitian = FilePenelitian::where('penelitian_id', $id)->get();

        $html = '';

        if ($filePenelitian->isEmpty()) {
            return response('Tidak ada file penelitian yang tersedia.', 404);
        }

        foreach ($filePenelitian as $file) {
            $tipe = '';
            if ($file->tipe === 'pdf') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                $tipe = 'PDF';
            } elseif ($file->tipe === 'docx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                $tipe = 'DOCX';
            } elseif ($file->tipe === 'xlsx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                $tipe = 'XLSX';
            } elseif ($file->tipe === 'gambar') {
                $icon = asset('storage/file_rekognisi/' . $file->nama_file);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->ukuran_file ?? $file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-rekognisi-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">

                <a href="' . route('download.file.penelitian', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    function searchPenelitian(Request $request)
    {
        $request->validate(rules: [
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Penelitian::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jabatan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
            ->orWhere('besaran_dana', 'LIKE', '%' . $keyword . '%')
            ->orWhere('sumber_dana', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPagePublikasi()
    {
        $publikasi = Publikasi::all();

        return view('landing-page.publikasi', [
            'publikasi' => $publikasi,
        ]);
    }

    public function detailFilePublikasi($id)
    {
        $filePublikasi = FilePublikasi::where('publikasi_id', $id)->get();

        $html = '';

        if ($filePublikasi->isEmpty()) {
            return response('Tidak ada file publikasi yang tersedia.', 404);
        }

        foreach ($filePublikasi as $file) {
            $tipe = '';
            if ($file->tipe === 'pdf') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                $tipe = 'PDF';
            } elseif ($file->tipe === 'docx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                $tipe = 'DOCX';
            } elseif ($file->tipe === 'xlsx') {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                $tipe = 'XLSX';
            } elseif ($file->tipe === 'gambar') {
                $icon = asset('storage/file_rekognisi/' . $file->nama_file);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->ukuran_file ?? $file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-rekognisi-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">

                <a href="' . route('download.file.publikasi', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchPublikasi(Request $request)
    {
        $request->validate(rules: [
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Publikasi::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('kontributor', 'LIKE', '%' . $keyword . '%')
            ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jenis', 'LIKE', '%' . $keyword . '%')
            ->orWhere('penerbit', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
            ->orWhere('status', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }
}
