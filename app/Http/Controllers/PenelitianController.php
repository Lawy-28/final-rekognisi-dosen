<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Models\Penelitian;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use App\Models\FilePenelitian;
use App\Models\KomentarPenelitian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use App\Models\KolaboratorPenelitian;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use App\Exports\PenelitianExport;
use Maatwebsite\Excel\Facades\Excel;

class PenelitianController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    public function viewPagePenelitian()
    {
        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $penelitian = Penelitian::all();
            $dosen = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            $penelitian = !empty($dosenIds) ? Penelitian::whereIn('dosen_id', $dosenIds)
                ->orWhereIn('id', function ($query) use ($dosenIds) {
                    $query->select('penelitian_id')
                        ->from('kolaborator_penelitian')
                        ->whereIn('dosen_id', $dosenIds);
                })
                ->get() : collect();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $penelitian = $dosenId ? Penelitian::where('dosen_id', $dosenId)
                ->orWhereIn('id', function ($query) use ($dosenId) {
                    $query->select('penelitian_id')
                        ->from('kolaborator_penelitian')
                        ->where('dosen_id', $dosenId);
                })
                ->get() : collect();
        }
        return view('dashboard.penelitian-dosen.penelitian', [
            'penelitian' => $penelitian,
            'dosen' => $dosen ?? [],
            'coreFields' => DynamicFormService::getCoreFieldsMap('penelitian'),
            'customFields' => DynamicFormService::getActiveCustomFields('penelitian'),
        ]);
    }

    public function detailDataPenelitian($id)
    {
        $penelitian = Penelitian::where('id', $id)->first();
        if (!$penelitian) {
            return redirect('/home')->with('error', 'Data penelitian sudah dihapus atau tidak lagi tersedia.');
        }
        $filePenelitian = FilePenelitian::where('penelitian_id', $penelitian->id)->get();
        $komentarPenelitian = KomentarPenelitian::where('penelitian_id', $penelitian->id)->get();
        $dosen = Dosen::all();
        $kolaborator = KolaboratorPenelitian::where('penelitian_id', $penelitian->id)->get();

        if (!Auth::user()->canAccessSubmission($penelitian->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('penelitian');

        return view('dashboard.penelitian-dosen.detail-penelitian', [
            'penelitian' => $penelitian,
            'filePenelitian' => $filePenelitian,
            'komentarPenelitian' => $komentarPenelitian,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
            'coreFields' => DynamicFormService::getCoreFieldsMap('penelitian'),
            'customFields' => $customFields,
            'customValues' => DynamicFormService::getValuesForEntity($penelitian),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($penelitian, $customFields),
        ]);
    }

    public function updateDataPenelitian(Request $request)
    {
        $request->validate([
            'jabatan' => 'required|string',
            'judul' => 'required|string',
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

        $penelitian = Penelitian::find($request->id);
        if (!$penelitian) {
            return response()->json(['error' => 'Data penelitian tidak ditemukan'], 404);
        }

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'penelitian', $penelitian, $isStatusVerificationOnly);

        // Pembatasan hak akses role Tendik: Tendik hanya boleh mengajukan (status Draft -> Diajukan), tidak boleh mengedit data atau verifikasi
        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($penelitian->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya penelitian berstatus Draft yang dapat diajukan.'], 400);
                }
                $penelitian->status = 'Diajukan';
                $penelitian->update();
                User::notifyVerifiers(
                    $penelitian->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data penelitian dengan judul \"" . $penelitian->judul . "\" telah diajukan untuk diperiksa.",
                    'detail-penelitian/' . $penelitian->id
                );
                return response()->json(['message' => 'Data Penelitian berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi penelitian.'], 403);
            }

            if (!in_array($penelitian->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $penelitian->status . ' tidak dapat diedit.'], 403);
            }

            $penelitian->jabatan      = $request->jabatan;
            $penelitian->judul        = $request->judul;
            $penelitian->tahun        = $request->tahun;
            $penelitian->besaran_dana = $request->besaran_dana;
            $penelitian->sumber_dana  = $request->sumber_dana;
            $penelitian->update();
            DynamicFormService::saveCustomValues($penelitian, $validatedCustom, 'penelitian');

            return response()->json(['message' => 'Data Penelitian berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($penelitian->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $penelitian->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($penelitian, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $penelitian->jabatan = $request->jabatan;
            $penelitian->judul = $request->judul;
            $penelitian->tahun = $request->tahun;
            $penelitian->besaran_dana = $request->besaran_dana;
            $penelitian->sumber_dana = $request->sumber_dana;
            if ($request->status) {
                $penelitian->status = $request->status;
            }
            $penelitian->update();
            DynamicFormService::saveCustomValues($penelitian, $validatedCustom, 'penelitian');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarPenelitian::class, 'penelitian_id', $penelitian->id, $alasanPenolakan, $auth);
            }
        });

        $user = $penelitian->dosen->user;

        $id = $request->id;
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $penelitian->dosen_id,
                $senderNama,
                $senderFoto,
                "Data penelitian dengan judul \"" . $request->judul . "\" telah diajukan untuk diperiksa.",
                'detail-penelitian/' . $id
            );
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data penelitian anda dengan judul \"" . $request->judul . "\" telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-penelitian/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data penelitian anda dengan judul \"" . $request->judul . "\" telah disetujui cek detail penelitian.",
                'created_at' => now(),
                'url' => 'detail-penelitian/' . $id,
            ]);
        }
        return response()->json(['message' => 'Data Penelitian berhasil diperbarui!'], 200);
    }

    public function addDataPenelitian(Request $request)
    {
        $this->validasiBukti($request);
        $user = Auth::user();

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'required|string',
                'jabatan' => 'required|string',
                'judul' => 'required|string',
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
                'judul' => 'required|string',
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

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'penelitian', null, false);

        $penelitian = new Penelitian();
        $penelitian->dosen_id = $dosenId;
        $penelitian->nama_dosen = $namaDosen;
        $penelitian->jabatan = $request->jabatan;
        $penelitian->judul = $request->judul;
        $penelitian->tahun = $request->tahun;
        $penelitian->besaran_dana = $request->dana ?? $request->besaran_dana;
        $penelitian->sumber_dana = $request->sumber ?? $request->sumber_dana;
        $penelitian->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $penelitian->created_by = $user->id;
        $penelitian->save();
        DynamicFormService::saveCustomValues($penelitian, $validatedCustom, 'penelitian');
        $this->simpanBukti($request, \App\Models\FilePenelitian::class, 'penelitian_id', $penelitian->id, 'file-penelitian');

        return response()->json(['message' => 'Data Penelitian berhasil ditambahkan!'], 200);
    }

    public function searchDataPenelitian(Request $request)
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
        $query = Penelitian::query();

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('penelitian_id')->from('kolaborator_penelitian')->whereIn('dosen_id', $dosenIds);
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
                      $sub->select('penelitian_id')->from('kolaborator_penelitian')->where('dosen_id', $dosenId);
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
                    ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('besaran_dana', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('sumber_dana', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('status', 'LIKE', '%' . $keyword . '%');
            });
        }

        return response()->json($query->get());
    }

    public function downloadDataPenelitian()
    {
        return Excel::download(new PenelitianExport, 'data_penelitan.xlsx');
    }

    public function deleteDataPenelitian($id)
    {
        $auth = Auth::user();

        $penelitian = Penelitian::find($id);
        if (!$penelitian) {
            return response()->json(['message' => 'Data penelitian tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$penelitian->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();
            Notifikasi::where('url', 'detail-penelitian/' . $id)->delete();
            KolaboratorPenelitian::where('penelitian_id', $id)->delete();
            KomentarPenelitian::where('penelitian_id', $id)->delete();
            Penelitian::where('id', $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data penelitian berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data penelitian: ' . $e->getMessage(), [
                'penelitian_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data penelitian. Silakan coba lagi.'], 500);
        }
    }

    public function uploadFilePenelitian(Request $request)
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
        $targetDir = 'storage/file/file-penelitian/' . $subfolder;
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

        $filePenelitian = FilePenelitian::create([
            'penelitian_id' => $request->penelitian_id,
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File penelitian berhasil diunggah.'], 200);
    }

    function deleteFilePenelitian($id)
    {
        $file_penelitian = FilePenelitian::find($id);
        $filePath = public_path($file_penelitian->file_path);
        if ($file_penelitian) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_penelitian->delete();
        }
        return response()->json(['success' => 'File penelitian berhasil dihapus.'], 200);
    }

    public function downloadFilePenelitian($id)
    {
        $file_penelitian = FilePenelitian::findOrFail($id);

        $filePath = public_path($file_penelitian->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function addKomentarPenelitian(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string',
            'penelitian_id' => 'required|string',
        ]);

        $auth = Auth::user();
        $penelitian = Penelitian::find($request->penelitian_id);
        if (!$penelitian) {
            return response()->json(['error' => 'Data penelitian tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($penelitian->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $user = $penelitian->dosen?->user;
        $penelitian_id = $request->penelitian_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarPenelitian();
        $db_komentar->foto_profile = $senderProfile;
        $db_komentar->nama_lengkap = $senderName;
        $db_komentar->penelitian_id = $penelitian_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Penelitian anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail penelitian.",
                'created_at' => now(),
                'url' => 'detail-penelitian/' . $penelitian_id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarPenelitian($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarPenelitian::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $parent = Penelitian::find($komentar->penelitian_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['success' => 'Data komentar penelitian berhasil dihapus.'], 200);
    }

    public function addKolaborasiPenelitian(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id' => 'required|exists:dosen,id',
            'penelitian_id' => 'required|exists:penelitian,id',
        ]);

        $dosen_id = $request->dosen_id;
        $penelitian_id = $request->penelitian_id;

        $penelitian = Penelitian::find($request->penelitian_id);
        if (!$penelitian) {
            return response()->json(['error' => 'Data penelitian tidak ditemukan'], 404);
        }

        if ($auth->role !== 'admin' && (int) $penelitian->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorPenelitian::where('penelitian_id', $penelitian_id)
            ->where('dosen_id', $dosen_id)
            ->exists();
        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = new KolaboratorPenelitian();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->penelitian_id = $penelitian_id;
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
                'komentar' => "Anda telah ditambahkan sebagai kolaborator penelitian \"" . $penelitian->judul . "\" silahkan cek detail penelitian.",
                'created_at' => now(),
                'url' => 'detail-penelitian/' . $penelitian_id,
            ]);
        }

        return response()->json(['message' => 'Kolaborasi berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiPenelitian($id)
    {
        $auth = Auth::user();
        $kolaborator = KolaboratorPenelitian::find($id);
        if (!$kolaborator) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $penelitian = Penelitian::find($kolaborator->penelitian_id);
        if ($auth->role !== 'admin' && (int) ($penelitian?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kolaborator->delete();
        return response()->json(['success' => 'Data kolaborator penelitian berhasil dihapus.'], 200);
    }
}
