<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Rekognisi;
use App\Models\VisitingLecture;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use App\Models\FileRekognisi;
use App\Models\KomentarRekognisi;
use Illuminate\Support\Facades\DB;
use App\Models\KolaboratorRekognisi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use App\Exports\RekognisiExport;
use App\Exports\RekognisiDosenExport;
use Maatwebsite\Excel\Facades\Excel;

class RekognisiController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    public function viewPageRekognisi()
    {
        if (Auth::user()->role === 'admin') {
            $rekognisi = Rekognisi::all();
            $dosen = Dosen::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;

            $rekognisi = $dosenId ? Rekognisi::where('dosen_id', $dosenId)
                ->orWhereIn('id', function ($query) use ($dosenId) {
                    $query->select('rekognisi_id')
                        ->from('kolaborator_rekognisi')
                        ->where('dosen_id', $dosenId);
                })
                ->get() : collect();
        }

        return view('dashboard.rekognisi-dosen.rekognisi', [
            'rekognisi' => $rekognisi,
            'dosen' => $dosen ?? []
        ]);
    }

    public function viewPageRekognisiDosen()
    {
        if (Auth::user()->role === 'admin') {
            $rekognisi = Rekognisi::all();
            $dosen = Dosen::all();
        } else {
            $dosenId = Auth::user()->dosen?->id;

            $rekognisi = $dosenId ? Rekognisi::where('dosen_id', $dosenId)
                ->orWhereIn('id', function ($query) use ($dosenId) {
                    $query->select('rekognisi_id')
                        ->from('kolaborator_rekognisi')
                        ->where('dosen_id', $dosenId);
                })
                ->get() : collect();
        }

        return view('dashboard.rekognisi-dosen.rekognisi-dosen', [
            'rekognisi' => $rekognisi,
            'dosen' => $dosen ?? []
        ]);
    }

    public function searchDataRekognisiHub(Request $request)
    {
        return $this->searchDataRekognisi($request);
    }

    public function detailDataRekognisi($id)
    {
        $rekognisi = Rekognisi::where('id', $id)->first();

        // Data sudah dihapus / tidak ada: jangan tampilkan halaman error
        if (!$rekognisi) {
            return redirect('/home')->with('error', 'Data rekognisi sudah dihapus atau tidak lagi tersedia.');
        }

        // Jika jenis rekognisi adalah Visiting Lecture, arahkan ke detail visiting lecture
        if ($rekognisi->kategori === 'Visiting Lecture') {
            $vl = VisitingLecture::where('dosen_id', $rekognisi->dosen_id)
                ->where('judul_kegiatan', $rekognisi->bentuk_rekognisi)
                ->first();
            if ($vl) {
                return redirect()->route('detail.visiting-lecture', $vl->id);
            }
        }

        // Jika jenis rekognisi adalah Rekognisi Lainnya, arahkan ke detail rekognisi lainnya
        if ($rekognisi->kategori === 'Rekognisi Lainnya') {
            $rl = \App\Models\RekognisiLainnya::where('dosen_id', $rekognisi->dosen_id)
                ->where('judul_rekognisi', $rekognisi->bentuk_rekognisi)
                ->first();
            if ($rl) {
                return redirect()->route('rekognisi-lainnya.detail', $rl->id);
            }
        }

        $fileRekognisi = FileRekognisi::where('rekognisi_id', $rekognisi->id)->get();
        $komentarRekognisi = KomentarRekognisi::where('rekognisi_id', $rekognisi->id)->get();
        $dosen = Dosen::all();
        $kolaborator = KolaboratorRekognisi::where('rekognisi_id', $rekognisi->id)->get();

        return view('dashboard.rekognisi-dosen.detail-rekognisi', [
            'rekognisi' => $rekognisi,
            'fileRekognisi' => $fileRekognisi,
            'komentarRekognisi' => $komentarRekognisi,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
        ]);
    }

    public function updateDataRekognisi(Request $request)
    {
        $request->validate([
            'bentuk_rekognisi' => 'required|string',
            'tahun' => 'required|integer',
            'penyelenggara' => 'nullable|string',
            'tingkat' => 'nullable|string',
            'status' => 'nullable|string',
        ]);

        $auth = Auth::user();

        if ($auth->role === 'dosen') {
            $dosen = $auth->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }
            $userSend = $dosen;
        } else {
            $userSend = $auth->admin;
        }

        $rekognisi = Rekognisi::find($request->id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
        $rekognisi->tahun = $request->tahun;
        $rekognisi->penyelenggara = $request->penyelenggara;
        $rekognisi->tingkat = $request->tingkat;
        if ($request->status) {
            $rekognisi->status = $request->status;
        }
        $rekognisi->update();

        $user = $rekognisi->dosen->user;

        $id = $request->id;
        if ($request->status === 'Diajukan') {
            Notifikasi::create([
                'nama_pengirim' => $userSend->nama_lengkap,
                'profile_pengirim' => $userSend->foto_profile,
                'user_id' => 2,
                'komentar' => "Data rekognisi telah diajukan untuk diperiksa.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $userSend->nama_lengkap,
                'profile_pengirim' => $userSend->foto_profile,
                'user_id' => $user->id,
                'komentar' => "Data rekognisi anda telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $userSend->nama_lengkap,
                'profile_pengirim' => $userSend->foto_profile,
                'user_id' => $user->id,
                'komentar' => "Data rekognisi anda telah disetujui cek detail rekognisi.",
                'created_at' => now(),
                'url' => 'detail-rekognisi/' . $id,
            ]);
        }
        return response()->json(['message' => 'Data Rekognisi berhasil diperbarui!'], 200);
    }

    // public function addDataRekognisi(Request $request)
    // {
    //     $request->validate([
    //         'bentuk_rekognisi' => 'required|string',
    //         'tahun' => 'required|integer',
    //         'penyelenggara' => 'nullable|string',
    //         'tingkat' => 'nullable|string',
    //     ]);

    //     $user = Auth::user();
    //     if ($user->role !== 'dosen') {
    //         return response()->json(['error' => 'Unauthorized'], 403);
    //     }
    //     $dosen = Auth::user()->dosen;

    //     if (!$dosen) {
    //         return response()->json(['error' => 'Dosen tidak ditemukan'], 404);
    //     }

    //     $rekognisi = new Rekognisi();
    //     $rekognisi->dosen_id = $dosen->id;
    //     $rekognisi->nama_dosen = $dosen->nama_lengkap;
    //     $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
    //     $rekognisi->tahun = $request->tahun;
    //     $rekognisi->penyelenggara = $request->penyelenggara;
    //     $rekognisi->tingkat = $request->tingkat;
    //     $rekognisi->status = 'Draft';
    //     $rekognisi->save();

    //     return response()->json(['message' => 'Data Rekognisi berhasil ditambahkan!'], 200);
    // }

    public function addDataRekognisi(Request $request)
    {
        $this->validasiBukti($request);
        $user = Auth::user();

        if ($user->role === 'admin') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'required|string',
                'bentuk_rekognisi' => 'required|string',
                'tahun' => 'required|integer',
                'penyelenggara' => 'nullable|string',
                'tingkat' => 'nullable|string',
            ]);

            $dosenId = $request->dosen_id;
            $namaDosen = $request->nama_dosen;
        } elseif ($user->role === 'dosen') {
            $request->validate([
                'bentuk_rekognisi' => 'required|string',
                'tahun' => 'required|integer',
                'penyelenggara' => 'nullable|string',
                'tingkat' => 'nullable|string',
            ]);

            $dosen = $user->dosen;

            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }

            $dosenId = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $rekognisi = new Rekognisi();
        $rekognisi->dosen_id = $dosenId;
        $rekognisi->nama_dosen = $namaDosen;
        $rekognisi->bentuk_rekognisi = $request->bentuk_rekognisi;
        $rekognisi->tahun = $request->tahun;
        $rekognisi->penyelenggara = $request->penyelenggara;
        $rekognisi->tingkat = $request->tingkat;
        $rekognisi->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $rekognisi->save();
        $this->simpanBukti($request, \App\Models\FileRekognisi::class, 'rekognisi_id', $rekognisi->id, 'file-rekognisi');

        return response()->json(['message' => 'Data Rekognisi berhasil ditambahkan!'], 200);
    }


    public function searchDataRekognisi(Request $request)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');

        // Jika keyword berupa nama status tab atau angka tahun
        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'])) {
            $status = $keyword;
            $keyword = null;
        } elseif (is_numeric($keyword) && strlen($keyword) === 4 && (int)$keyword >= 2000 && (int)$keyword <= 2050) {
            $tahun = $keyword;
            $keyword = null;
        }

        $user = Auth::user();
        $query = Rekognisi::query();

        if ($user->role === 'dosen') {
            $dosenId = $user->dosen?->id;
            if (!$dosenId) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('rekognisi_id')->from('kolaborator_rekognisi')->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('kategori', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('nama_dosen', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('bentuk_rekognisi', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('jenis', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('jabatan', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('penyelenggara', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('tingkat', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('status', 'LIKE', '%' . $keyword . '%');
            });
        }

        $results = $query->get();
        return response()->json($results);
    }

    public function downloadDataRekognisi()
    {
        return Excel::download(new RekognisiExport, 'data_rekognisi.xlsx');
    }

    public function downloadDataRekognisiDosen()
    {
        return Excel::download(new RekognisiDosenExport, 'data-rekognisi-dosen.xlsx');
    }

    public function deleteDataRekognisi($id)
    {
        DB::beginTransaction();
        try {
            $rekognisi = Rekognisi::find($id);
            if ($rekognisi && $rekognisi->kategori === 'Visiting Lecture') {
                $vl = VisitingLecture::where('dosen_id', $rekognisi->dosen_id)
                    ->where('judul_kegiatan', $rekognisi->bentuk_rekognisi)
                    ->first();
                if ($vl) {
                    $vl->delete();
                }
            }

            if ($rekognisi && $rekognisi->kategori === 'Rekognisi Lainnya') {
                $rl = \App\Models\RekognisiLainnya::where('dosen_id', $rekognisi->dosen_id)
                    ->where('judul_rekognisi', $rekognisi->bentuk_rekognisi)
                    ->first();
                if ($rl) {
                    $rl->delete();
                }
            }

            FileRekognisi::where('rekognisi_id', $id)->delete();
            KolaboratorRekognisi::where('rekognisi_id', $id)->delete();
            KomentarRekognisi::where('rekognisi_id', $id)->delete();
            Rekognisi::where('id', $id)->delete();
            Notifikasi::where('url', 'detail-rekognisi/' . $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data rekognisi berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function uploadFileRekognisi(Request $request)
    {
        $request->validate([
            'namaFile' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,docx,ppt,xlsx,xls,jpg,jpeg,png|max:5120',
        ], $this->pesanValidasiBukti());

        $file = $request->file('file');
        $fileSize = $file->getSize();
        $ext = $file->getClientOriginalExtension();

        $inputName = trim($request->input('namaFile', ''));
        if (empty($inputName)) {
            $fileName = $file->getClientOriginalName();
        } else {
            $inputName = preg_replace('/\.' . preg_quote($ext, '/') . '$/i', '', $inputName);
            $inputName = preg_replace('/[^\w\-. ()]/u', '_', $inputName);
            $fileName = $inputName . '.' . $ext;
        }

        $subfolder = uniqid();
        $targetDir = 'storage/file/file-rekognisi/' . $subfolder;
        $fullTargetDir = public_path($targetDir);
        if (!file_exists($fullTargetDir)) {
            mkdir($fullTargetDir, 0777, true);
        }
        $file->move($fullTargetDir, $fileName);
        $filePath = $targetDir . '/' . $fileName;
        $tipe = 'none';
        if ($file->getClientMimeType() == 'application/pdf') {
            $tipe = 'pdf';
        } else if ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $tipe = 'docx';
        } else if ($file->getClientMimeType() == 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
            $tipe = 'xlsx';
        } else if (
            $file->getClientMimeType() == 'image/jpeg' ||
            $file->getClientMimeType() == 'image/png' ||
            $file->getClientMimeType() == 'image/jpg'
        ) {
            $tipe = 'gambar';
        }

        $fileRekognisi = FileRekognisi::create([
            'rekognisi_id' => $request->rekognisi_id,
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File rekognisi berhasil diunggah.'], 200);
    }

    function deleteFileRekognisi($id)
    {
        $file_rekognisi = FileRekognisi::find($id);
        $filePath = public_path($file_rekognisi->file_path);
        if ($file_rekognisi) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_rekognisi->delete();
        }
        return response()->json(['success' => 'File rekognisi berhasil dihapus.'], 200);
    }

    public function downloadFileRekognisi($id)
    {
        $file_rekognisi = FileRekognisi::findOrFail($id);

        $filePath = public_path($file_rekognisi->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function addKomentarRekognisi(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string',
            'rekognisi_id' => 'required|string',
        ]);

        $admin = Auth::user()->admin;

        if (!$admin) {
            return response()->json(['error' => 'Admiin tidak ditemukan'], 404);
        }

        $rekognisi = Rekognisi::find($request->rekognisi_id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        $user = $rekognisi->dosen->user;
        $rekognisi_id = $request->rekognisi_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarRekognisi();
        $db_komentar->foto_profile = $admin->foto_profile;
        $db_komentar->nama_lengkap = $admin->nama_lengkap;
        $db_komentar->rekognisi_id = $rekognisi_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        $auth = Auth::user();

        if ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        Notifikasi::create([
            'nama_pengirim' => $userSend->nama_lengkap,
            'profile_pengirim' => $userSend->foto_profile,
            'user_id' => $user->id,
            'komentar' => "Rekognisi anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail rekognisi.",
            'created_at' => now(),
            'url' => 'detail-rekognisi/' . $rekognisi_id,
        ]);

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarRekognisi($id)
    {
        $deleted = KomentarRekognisi::where('id', $id)->delete();
        if ($deleted) {
            return response()->json(['success' => 'Data komentar rekognisi berhasil dihapus.'], 200);
        } else {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }
    }

    public function addKolaborasiRekognisi(Request $request)
    {
        $request->validate([
            'dosen_id' => 'required|string',
            'rekognisi_id' => 'required|string',
        ]);

        $dosen_id = $request->dosen_id;
        $rekognisi_id = $request->rekognisi_id;

        $kolaborator = new KolaboratorRekognisi();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->rekognisi_id = $rekognisi_id;
        $kolaborator->save();

        $dosen = Dosen::find($request->dosen_id);

        $rekognisi = Rekognisi::find($request->rekognisi_id);
        if (!$rekognisi) {
            return response()->json(['error' => 'Data rekognisi tidak ditemukan'], 404);
        }

        if (!$dosen) {
            return response()->json(['error' => 'Data dosen tidak ditemukan'], 404);
        }

        $user = $dosen->user;

        $auth = Auth::user();

        if ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        Notifikasi::create([
            'nama_pengirim' => $userSend->nama_lengkap,
            'profile_pengirim' => $userSend->foto_profile,
            'user_id' => $user->id,
            'komentar' => "Anda telah ditambahkan sebagai kolaborator rekognisi silahkan cek detail rekognisi.",
            'created_at' => now(),
            'url' => 'detail-rekognisi/' . $rekognisi_id,
        ]);

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiRekognisi($id)
    {
        $deleted = KolaboratorRekognisi::where('id', operator: $id)->delete();
        if ($deleted) {
            return response()->json(['success' => 'Data kolaborator rekognisi berhasil dihapus.'], 200);
        } else {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }
    }
}