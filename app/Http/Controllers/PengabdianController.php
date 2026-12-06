<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Models\Pengabdian;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use App\Models\FilePengabdian;
use App\Models\KomentarPengabdian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use App\Models\KolaboratorPengabdian;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use App\Exports\PengabdianExport;
use Maatwebsite\Excel\Facades\Excel;

class PengabdianController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    public function viewPagePengabdian()
    {
        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $pengabdian = Pengabdian::all();
            $dosen = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            $pengabdian = !empty($dosenIds) ? Pengabdian::whereIn('dosen_id', $dosenIds)
                ->orWhereIn('id', function ($query) use ($dosenIds) {
                    $query->select('pengabdian_id')
                        ->from('kolaborator_pengabdian')
                        ->whereIn('dosen_id', $dosenIds);
                })
                ->get() : collect();
        } else {
            $dosenId = Auth::user()->dosen?->id;

            $pengabdian = $dosenId ? Pengabdian::where('dosen_id', $dosenId)
                ->orWhereIn('id', function ($query) use ($dosenId) {
                    $query->select('pengabdian_id')
                        ->from('kolaborator_pengabdian')
                        ->where('dosen_id', $dosenId);
                })
                ->get() : collect();
        }

        return view('dashboard.pengabdian-dosen.pengabdian', [
            'pengabdian' => $pengabdian,
            'dosen' => $dosen ?? [],
            'coreFields' => DynamicFormService::getCoreFieldsMap('pengabdian'),
            'customFields' => DynamicFormService::getActiveCustomFields('pengabdian'),
        ]);
    }

    public function detailDataPengabdian($id)
    {
        $pengabdian = Pengabdian::where('id', $id)->first();
        if (!$pengabdian) {
            return redirect('/home')->with('error', 'Data pengabdian sudah dihapus atau tidak lagi tersedia.');
        }
        $filePengabdian = FilePengabdian::where('pengabdian_id', $pengabdian->id)->get();
        $komentarPengabdian = KomentarPengabdian::where('pengabdian_id', $pengabdian->id)->get();
        $dosen = Dosen::all();
        $kolaborator = KolaboratorPengabdian::where('pengabdian_id', $pengabdian->id)->get();

        if (!Auth::user()->canAccessSubmission($pengabdian->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('pengabdian');

        return view('dashboard.pengabdian-dosen.detail-pengabdian', [
            'pengabdian' => $pengabdian,
            'filePengabdian' => $filePengabdian,
            'komentarPengabdian' => $komentarPengabdian,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
            'coreFields' => DynamicFormService::getCoreFieldsMap('pengabdian'),
            'customFields' => $customFields,
            'customValues' => DynamicFormService::getValuesForEntity($pengabdian),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($pengabdian, $customFields),
        ]);
    }

    public function updateDataPengabdian(Request $request)
    {
        $request->validate([
            'jabatan' => 'required|string',
            'tahun' => 'required|integer',
            'besaran_dana' => 'nullable|numeric',
            'sumber_dana' => 'nullable|string',
            'status' => 'nullable|string',
        ]);

        $auth = Auth::user();

        if ($auth->role === 'dosen') {
            $dosen = $auth->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }
            $userSend = $dosen;
        } elseif ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        $pengabdian = Pengabdian::find($request->id);
        if (!$pengabdian) {
            return response()->json(['error' => 'Data pengabdian tidak ditemukan'], 404);
        }

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'pengabdian', $pengabdian, $isStatusVerificationOnly);

        // Pembatasan hak akses role Tendik: Tendik hanya boleh mengajukan (status Draft -> Diajukan), tidak boleh mengedit data atau verifikasi
        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($pengabdian->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya pengabdian berstatus Draft yang dapat diajukan.'], 400);
                }
                $pengabdian->status = 'Diajukan';
                $pengabdian->update();
                User::notifyVerifiers(
                    $pengabdian->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data pengabdian telah diajukan untuk diperiksa.",
                    'detail-pengabdian/' . $pengabdian->id
                );
                return response()->json(['message' => 'Data Pengabdian berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi pengabdian.'], 403);
            }

            if (!in_array($pengabdian->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $pengabdian->status . ' tidak dapat diedit.'], 403);
            }

            $pengabdian->jabatan      = $request->jabatan;
            $pengabdian->tahun        = $request->tahun;
            $pengabdian->besaran_dana = $request->besaran_dana;
            $pengabdian->sumber_dana  = $request->sumber_dana;
            if ($request->filled('judul')) {
                $pengabdian->judul = $request->judul;
            }
            $pengabdian->update();
            DynamicFormService::saveCustomValues($pengabdian, $validatedCustom, 'pengabdian');

            return response()->json(['message' => 'Data Pengabdian berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($pengabdian->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $pengabdian->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($pengabdian, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $pengabdian->jabatan = $request->jabatan;
            $pengabdian->tahun = $request->tahun;
            $pengabdian->besaran_dana = $request->besaran_dana;
            $pengabdian->sumber_dana = $request->sumber_dana;
            if ($request->status) {
                $pengabdian->status = $request->status;
            }
            $pengabdian->update();
            DynamicFormService::saveCustomValues($pengabdian, $validatedCustom, 'pengabdian');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarPengabdian::class, 'pengabdian_id', $pengabdian->id, $alasanPenolakan, $auth);
            }
        });

        $user = $pengabdian->dosen->user;

        $id = $request->id;
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $pengabdian->dosen_id,
                $senderNama,
                $senderFoto,
                "Data pengabdian telah diajukan untuk diperiksa.",
                'detail-pengabdian/' . $id
            );
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data pengabdian anda telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-pengabdian/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data pengabdian anda telah disetujui cek detail pengabdian.",
                'created_at' => now(),
                'url' => 'detail-pengabdian/' . $id,
            ]);
        }
        return response()->json(['message' => 'Data Pengabdian berhasil diperbarui!'], 200);
    }

    public function addDataPengabdian(Request $request)
    {
        $this->validasiBukti($request);
        $user = Auth::user();

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'required|string',
                'jabatan' => 'required|string',
                'tahun' => 'required|integer',
                'besaran_dana' => 'nullable|numeric',
                'sumber_dana' => 'nullable|string',
                'status' => 'nullable|string',
            ]);

            $dosenId = $request->dosen_id;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'jabatan' => 'required|string',
                'tahun' => 'required|integer',
                'besaran_dana' => 'nullable|numeric',
                'sumber_dana' => 'nullable|string',
                'status' => 'nullable|string',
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

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'pengabdian', null, false);

        $pengabdian = new Pengabdian();
        $pengabdian->dosen_id = $dosenId;
        $pengabdian->nama_dosen = $namaDosen;
        $pengabdian->jabatan = $request->jabatan;
        $pengabdian->tahun = $request->tahun;
        $pengabdian->besaran_dana = $request->dana ?? $request->besaran_dana;
        $pengabdian->sumber_dana = $request->sumber ?? $request->sumber_dana;
        $pengabdian->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $pengabdian->created_by = $user->id;
        $pengabdian->save();
        DynamicFormService::saveCustomValues($pengabdian, $validatedCustom, 'pengabdian');
        $this->simpanBukti($request, \App\Models\FilePengabdian::class, 'pengabdian_id', $pengabdian->id, 'file-pengabdian');

        return response()->json(['message' => 'Data Pengabdian berhasil ditambahkan!'], 200);
    }

    public function searchDataPengabdian(Request $request)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');

        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak']) && empty($status)) {
            $status  = $keyword;
            $keyword = null;
        } elseif (is_numeric($keyword) && strlen($keyword) === 4 && (int)$keyword >= 2000 && (int)$keyword <= 2050 && empty($tahun)) {
            $tahun   = $keyword;
            $keyword = null;
        }

        $user = Auth::user();
        $query = Pengabdian::query();

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('pengabdian_id')->from('kolaborator_pengabdian')->whereIn('dosen_id', $dosenIds);
                  });
            });
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $dosenId = $user->dosen?->id;
            if (!$dosenId) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('pengabdian_id')->from('kolaborator_pengabdian')->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('jabatan', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('besaran_dana', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('sumber_dana', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('status', 'LIKE', '%' . $keyword . '%');
            });
        }

        return response()->json($query->get());
    }

    public function downloadDataPengabdian()
    {
        return Excel::download(new PengabdianExport, 'data_pengabdian.xlsx');
    }

    public function deleteDataPengabdian($id)
    {
        $auth = Auth::user();

        $pengabdian = Pengabdian::find($id);
        if (!$pengabdian) {
            return response()->json(['message' => 'Data pengabdian tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$pengabdian->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();
            Notifikasi::where('url', 'detail-pengabdian/' . $id)->delete();
            KolaboratorPengabdian::where('pengabdian_id', $id)->delete();
            KomentarPengabdian::where('pengabdian_id', $id)->delete();
            Pengabdian::where('id', $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data pengabdian berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data pengabdian: ' . $e->getMessage(), [
                'pengabdian_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data pengabdian. Silakan coba lagi.'], 500);
        }
    }

    public function uploadFilePengabdian(Request $request)
    {
        $request->validate([
            'namaFile' => 'required|string|max:255',
            'file' => self::RULE_FILE_BUKTI_REQUIRED,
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
        $targetDir = 'storage/file/file-pengabdian/' . $subfolder;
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

        $filePengabdian = FilePengabdian::create([
            'pengabdian_id' => $request->pengabdian_id,
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File pengabdian berhasil diunggah.'], 200);
    }

    function deleteFilePengabdian($id)
    {
        $file_pengabdian = FilePengabdian::find($id);
        $filePath = public_path($file_pengabdian->file_path);
        if ($file_pengabdian) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_pengabdian->delete();
        }
        return response()->json(['success' => 'File pengabdian berhasil dihapus.'], 200);
    }

    public function downloadFilePengabdian($id)
    {
        $file_pengabdian = FilePengabdian::findOrFail($id);

        $filePath = public_path($file_pengabdian->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function addKomentarPengabdian(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string',
            'pengabdian_id' => 'required|string',
        ]);

        $auth = Auth::user();
        $pengabdian = Pengabdian::find($request->pengabdian_id);
        if (!$pengabdian) {
            return response()->json(['error' => 'Data pengabdian tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($pengabdian->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $user = $pengabdian->dosen?->user;
        $pengabdian_id = $request->pengabdian_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarPengabdian();
        $db_komentar->foto_profile = $senderProfile;
        $db_komentar->nama_lengkap = $senderName;
        $db_komentar->pengabdian_id = $pengabdian_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Pengabdian anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail pengabdian.",
                'created_at' => now(),
                'url' => 'detail-pengabdian/' . $pengabdian_id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarPengabdian($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarPengabdian::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $parent = Pengabdian::find($komentar->pengabdian_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['success' => 'Data komentar pengabdian berhasil dihapus.'], 200);
    }

    public function addKolaborasiPengabdian(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id' => 'required|exists:dosen,id',
            'pengabdian_id' => 'required|exists:pengabdian,id',
        ]);

        $dosen_id = $request->dosen_id;
        $pengabdian_id = $request->pengabdian_id;

        $pengabdian = Pengabdian::find($request->pengabdian_id);
        if (!$pengabdian) {
            return response()->json(['error' => 'Data pengabdian tidak ditemukan'], 404);
        }

        if ($auth->role !== 'admin' && (int) $pengabdian->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorPengabdian::where('pengabdian_id', $pengabdian_id)
            ->where('dosen_id', $dosen_id)
            ->exists();
        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = new KolaboratorPengabdian();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->pengabdian_id = $pengabdian_id;
        $kolaborator->save();

        $dosen = Dosen::find($request->dosen_id);
        if (!$dosen) {
            return response()->json(['error' => 'Data dosen tidak ditemukan'], 404);
        }

        $user = $dosen->user;
        $senderName = $auth->displayName();
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Anda telah ditambahkan sebagai kolaborator pengabdian silahkan cek detail pengabdian.",
                'created_at' => now(),
                'url' => 'detail-pengabdian/' . $pengabdian_id,
            ]);
        }

        return response()->json(['message' => 'Kolaborasi berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiPengabdian($id)
    {
        $auth = Auth::user();
        $kolaborator = KolaboratorPengabdian::find($id);
        if (!$kolaborator) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $pengabdian = Pengabdian::find($kolaborator->pengabdian_id);
        if ($auth->role !== 'admin' && (int) ($pengabdian?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kolaborator->delete();
        return response()->json(['success' => 'Data kolaborator pengabdian berhasil dihapus.'], 200);
    }
}
