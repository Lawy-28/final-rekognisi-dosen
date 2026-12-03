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
use App\Models\FilePenghargaan;
use App\Models\FileSertifikasi;
use App\Models\FileVisitingLecture;
use App\Models\FileAnggotaProfesi;
use App\Models\RekognisiLainnya;
use App\Models\VisitingLecture;
use App\Models\Penghargaan;
use App\Models\Sertifikasi;
use App\Models\AnggotaProfesi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LandingPageController extends Controller
{
    public const VISI_MISI_CACHE_KEY = 'landing_page_visi_misi';

    /**
     * Hitung total dan status Disetujui dalam satu query agregasi kondisional
     * (kompatibel dengan MySQL dan SQLite).
     *
     * @return array{total: int, aktif: int}
     */
    private function countTotalAndAktif($query): array
    {
        $row = $query->selectRaw(
            'COUNT(*) as total, ' .
            "COALESCE(SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END), 0) as aktif"
        )->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'aktif' => (int) ($row->aktif ?? 0),
        ];
    }

    public function viewPageLandingPage()
    {
        $visiMisi = Cache::remember(self::VISI_MISI_CACHE_KEY, now()->addMinutes(10), function () {
            return [
                'visi' => Visi::all(),
                'misi' => Misi::all(),
            ];
        });

        $visi = $visiMisi['visi'];
        $misi = $visiMisi['misi'];

        $years = range(2021, 2025);

        $publikasiSummary = $this->countTotalAndAktif(Publikasi::query());
        $penelitianSummary = $this->countTotalAndAktif(Penelitian::query());
        $pengabdianSummary = $this->countTotalAndAktif(Pengabdian::query());
        $hkiSummary = $this->countTotalAndAktif(Hki::query());
        $rekognisiSummary = $this->countTotalAndAktif(Rekognisi::where(function ($q) {
            $q->where('kategori', 'Rekognisi')->orWhereNull('kategori');
        }));
        $penghargaanSummary = $this->countTotalAndAktif(Penghargaan::query());
        $sertifikasiSummary = $this->countTotalAndAktif(Sertifikasi::query());
        $visitingLectureSummary = $this->countTotalAndAktif(VisitingLecture::query());
        $anggotaProfesiSummary = $this->countTotalAndAktif(AnggotaProfesi::query());
        $rekognisiLainnyaSummary = $this->countTotalAndAktif(RekognisiLainnya::query());

        $totalPublikasi = $publikasiSummary['total'];
        $totalPenelitian = $penelitianSummary['total'];
        $totalPengabdian = $pengabdianSummary['total'];
        $totalHki = $hkiSummary['total'];
        $totalRekognisi = $rekognisiSummary['total'];
        $totalPenghargaan = $penghargaanSummary['total'];
        $totalSertifikasi = $sertifikasiSummary['total'];
        $totalVisitingLecture = $visitingLectureSummary['total'];
        $totalAnggotaProfesi = $anggotaProfesiSummary['total'];
        $totalRekognisiLainnya = $rekognisiLainnyaSummary['total'];

        $totalPublikasiAktif = $publikasiSummary['aktif'];
        $totalPenelitianiAktif = $penelitianSummary['aktif'];
        $totalPengabdianAktif = $pengabdianSummary['aktif'];
        $totalHkiAktif = $hkiSummary['aktif'];
        $totalRekognisiAktif = $rekognisiSummary['aktif'];
        $totalPenghargaanAktif = $penghargaanSummary['aktif'];
        $totalSertifikasiAktif = $sertifikasiSummary['aktif'];
        $totalVisitingLectureAktif = $visitingLectureSummary['aktif'];
        $totalAnggotaProfesiAktif = $anggotaProfesiSummary['aktif'];
        $totalRekognisiLainnyaAktif = $rekognisiLainnyaSummary['aktif'];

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

        return view('landing-page.home', [
            'totalPublikasi' => $totalPublikasi,
            'totalPenelitian' => $totalPenelitian,
            'totalPengabdian' => $totalPengabdian,
            'totalHki' => $totalHki,
            'totalRekognisi' => $totalRekognisi,
            'totalPenghargaan' => $totalPenghargaan,
            'totalSertifikasi' => $totalSertifikasi,
            'totalVisitingLecture' => $totalVisitingLecture,
            'totalAnggotaProfesi' => $totalAnggotaProfesi,
            'totalRekognisiLainnya' => $totalRekognisiLainnya,
            'totalPublikasiAktif' => $totalPublikasiAktif,
            'totalPenelitianiAktif' => $totalPenelitianiAktif,
            'totalHkiAktif' => $totalHkiAktif,
            'totalPengabdianAktif' => $totalPengabdianAktif,
            'totalRekognisiAktif' => $totalRekognisiAktif,
            'totalPenghargaanAktif' => $totalPenghargaanAktif,
            'totalSertifikasiAktif' => $totalSertifikasiAktif,
            'totalVisitingLectureAktif' => $totalVisitingLectureAktif,
            'totalAnggotaProfesiAktif' => $totalAnggotaProfesiAktif,
            'totalRekognisiLainnyaAktif' => $totalRekognisiLainnyaAktif,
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

    public function viewPagePenghargaan()
    {
        $penghargaan = Penghargaan::all();

        return view('landing-page.penghargaan', [
            'penghargaan' => $penghargaan,
        ]);
    }

    public function detailFilePenghargaan($id)
    {
        $filePenghargaan = FilePenghargaan::where('penghargaan_id', $id)->get();

        if ($filePenghargaan->isEmpty()) {
            return response('Tidak ada file penghargaan yang tersedia.', 404);
        }

        $html = '';
        foreach ($filePenghargaan as $file) {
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
                $icon = asset($file->file_path);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-penghargaan-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">
                <a href="' . route('download.file.penghargaan', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchPenghargaan(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Penghargaan::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('nama_penghargaan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jenis_penghargaan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('instansi_pemberi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tingkat_penghargaan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPageSertifikasi()
    {
        $sertifikasi = Sertifikasi::all();

        return view('landing-page.sertifikasi', [
            'sertifikasi' => $sertifikasi,
        ]);
    }

    public function detailFileSertifikasi($id)
    {
        $fileSertifikasi = FileSertifikasi::where('sertifikasi_id', $id)->get();

        if ($fileSertifikasi->isEmpty()) {
            return response('Tidak ada file sertifikasi yang tersedia.', 404);
        }

        $html = '';
        foreach ($fileSertifikasi as $file) {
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
                $icon = asset($file->file_path);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-sertifikasi-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">
                <a href="' . route('download.file.sertifikasi', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchSertifikasi(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = Sertifikasi::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jenis_sertifikasi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('no_registrasi_pendidik', 'LIKE', '%' . $keyword . '%')
            ->orWhere('no_sk', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun_sertifikasi', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPageVisitingLecture()
    {
        $visitingLecture = VisitingLecture::all();

        return view('landing-page.visiting-lecture', [
            'visitingLecture' => $visitingLecture,
        ]);
    }

    public function detailFileVisitingLecture($id)
    {
        $fileVisiting = FileVisitingLecture::where('visiting_lecture_id', $id)->get();

        if ($fileVisiting->isEmpty()) {
            return response('Tidak ada file visiting lecture yang tersedia.', 404);
        }

        $html = '';
        foreach ($fileVisiting as $file) {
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
                $icon = asset($file->file_path);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-visiting-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">
                <a href="' . route('download.file.visiting-lecture', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchVisitingLecture(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = VisitingLecture::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('judul_kegiatan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('institusi_tujuan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tingkat_rekognisi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('topik', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun_kegiatan', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPageAnggotaProfesi()
    {
        $anggotaProfesi = AnggotaProfesi::all();

        return view('landing-page.anggota-profesi', [
            'anggotaProfesi' => $anggotaProfesi,
        ]);
    }

    public function detailFileAnggotaProfesi($id)
    {
        $fileAnggota = FileAnggotaProfesi::where('anggota_profesi_id', $id)->get();

        if ($fileAnggota->isEmpty()) {
            return response('Tidak ada file anggota profesi yang tersedia.', 404);
        }

        $html = '';
        foreach ($fileAnggota as $file) {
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
                $icon = asset($file->file_path);
                $tipe = 'Gambar';
            } else {
                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                $tipe = 'File';
            }

            $fileSize = (float) ($file->size ?? 0);
            $sizeKb = number_format($fileSize / 1024, 2);
            $safeId = (int) $file->id;
            $safeNamaFile = e($file->nama_file);
            $safeTipe = e($tipe);
            $safeIcon = e($icon);

            $html .= '
        <div id="file-anggota-' . $safeId . '" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">
                <a href="' . route('download.file.anggota-profesi', $safeId) . '" class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';
        }

        return response($html);
    }

    public function searchAnggotaProfesi(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = AnggotaProfesi::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('nama_organisasi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('jenis_organisasi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('peran_jabatan', 'LIKE', '%' . $keyword . '%')
            ->orWhere('instansi_profesi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('periode_keanggotaan', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }

    public function viewPageRekognisiLainnya()
    {
        $rekognisiLainnya = RekognisiLainnya::all();

        return view('landing-page.rekognisi-lainnya', [
            'rekognisiLainnya' => $rekognisiLainnya,
        ]);
    }

    public function detailFileRekognisiLainnya($id)
    {
        $data = RekognisiLainnya::find($id);

        if (!$data || !$data->bukti_rekognisi) {
            return response('Tidak ada file rekognisi lainnya yang tersedia.', 404);
        }

        $filePath = storage_path('app/public/' . $data->bukti_rekognisi);
        $fileName = basename($data->bukti_rekognisi);
        $ext = strtolower(pathinfo($data->bukti_rekognisi, PATHINFO_EXTENSION));

        $tipe = 'File';
        $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
        if ($ext === 'pdf') {
            $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
            $tipe = 'PDF';
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png'])) {
            $icon = asset('storage/' . $data->bukti_rekognisi);
            $tipe = 'Gambar';
        }

        $sizeKb = is_file($filePath) ? number_format(filesize($filePath) / 1024, 2) : '0';
        $safeNamaFile = e($fileName);
        $safeTipe = e($tipe);
        $safeIcon = e($icon);
        $safeUrl = e(asset('storage/' . $data->bukti_rekognisi));

        $html = '
        <div class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100">
            <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                <img src="' . $safeIcon . '" alt="File Icon" class="w-12 h-12 object-contain">
            </div>
            <div class="flex flex-col items-start w-full">
                <h3 class="text-sm text-gray-800 mb-4 text-start break-words">' . $safeNamaFile . '</h3>
                <p class="text-sm text-gray-600">Type: ' . $safeTipe . '</p>
                <p class="text-sm text-gray-600 mb-4">Size: ' . $sizeKb . ' KB</p>
            </div>
            <div class="flex gap-4">
                <a href="' . $safeUrl . '" target="_blank" download class="relative group flex items-center justify-center w-10 h-10">
                    <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                    </svg>
                </a>
            </div>
        </div>';

        return response($html);
    }

    public function searchRekognisiLainnya(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string',
        ]);

        $keyword = $request->get('keyword');

        $results = RekognisiLainnya::where('nama_dosen', 'LIKE', '%' . $keyword . '%')
            ->orWhere('judul_rekognisi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tahun_rekognisi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('tingkat_rekognisi', 'LIKE', '%' . $keyword . '%')
            ->orWhere('penyelenggara_rekognisi', 'LIKE', '%' . $keyword . '%')
            ->get();

        return response()->json($results);
    }
}
