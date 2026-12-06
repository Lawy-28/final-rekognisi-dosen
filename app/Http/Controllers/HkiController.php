<?php

namespace App\Http\Controllers;

use App\Models\Hki;
use App\Services\DynamicFormService;
use App\Models\User;
use App\Models\Dosen;
use App\Models\FileHki;
use App\Models\Notifikasi;
use App\Models\KomentarHki;
use Illuminate\Http\Request;
use App\Models\KolaboratorHki;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use App\Exports\HkiExport;
use Maatwebsite\Excel\Facades\Excel;

class HkiController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    public function viewPageHki()
    {
        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $hki = Hki::all();
            $dosen = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            $hki = !empty($dosenIds) ? Hki::whereIn('dosen_id', $dosenIds)
                ->orWhereIn('id', function ($query) use ($dosenIds) {
                    $query->select('hki_id')
                        ->from('kolaborator_hki')
                        ->whereIn('dosen_id', $dosenIds);
                })
                ->get() : collect();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $hki = $dosenId ? Hki::where('dosen_id', $dosenId)
                ->orWhereIn('id', function ($query) use ($dosenId) {
                    $query->select('hki_id')
                        ->from('kolaborator_hki')
                        ->where('dosen_id', $dosenId);
                })
                ->get() : collect();
        }

        return view('dashboard.hki-dosen.hki', [
            'hki' => $hki,
            'dosen' => $dosen ?? [],
            'coreFields' => DynamicFormService::getCoreFieldsMap('hki'),
            'customFields' => DynamicFormService::getActiveCustomFields('hki'),
        ]);
    }

    public function detailDataHki($id)
    {
        $hki = Hki::where('id', $id)->first();
        if (!$hki) {
            return redirect('/home')->with('error', 'Data HKI sudah dihapus atau tidak lagi tersedia.');
        }
        $fileHki = FileHki::where('hki_id', $hki->id)->get();
        $komentarHki = KomentarHki::where('hki_id', $hki->id)->get();
        $dosen = Dosen::all();
        $kolaborator = KolaboratorHki::where('hki_id', $hki->id)->get();

        if (!Auth::user()->canAccessSubmission($hki->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('hki');

        return view('dashboard.hki-dosen.detail-hki', [
            'hki' => $hki,
            'fileHki' => $fileHki,
            'komentarHki' => $komentarHki,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
            'coreFields' => DynamicFormService::getCoreFieldsMap('hki'),
            'customFields' => $customFields,
            'customValues' => DynamicFormService::getValuesForEntity($hki),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($hki, $customFields),
        ]);
    }

    public function updateDataHki(Request $request)
    {
        $request->validate([
            'judul' => 'required|string',
            'jenis' => 'required|string',
            'tahun' => 'required|integer',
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

        $hki = Hki::find($request->id);
        if (!$hki) {
            return response()->json(['error' => 'Data hki tidak ditemukan'], 404);
        }

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'hki', $hki, $isStatusVerificationOnly);

        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($hki->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya HKI berstatus Draft yang dapat diajukan.'], 400);
                }
                $hki->status = 'Diajukan';
                $hki->update();
                User::notifyVerifiers(
                    $hki->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data hki dengan judul \"" . $hki->judul . "\" telah diajukan untuk diperiksa.",
                    'detail-hki/' . $hki->id
                );
                return response()->json(['message' => 'Data Hki berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi HKI.'], 403);
            }

            if (!in_array($hki->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $hki->status . ' tidak dapat diedit.'], 403);
            }

            $hki->judul = $request->judul;
            $hki->jenis = $request->jenis;
            $hki->tahun = $request->tahun;
            if ($request->filled('hak_cipta')) {
                $hki->hak_cipta = $request->hak_cipta;
            }
            if ($request->filled('no_registrasi')) {
                $hki->no_registrasi = $request->no_registrasi;
            }
            if ($request->filled('no_aplikasi')) {
                $hki->no_aplikasi = $request->no_aplikasi;
            }
            $hki->update();
            DynamicFormService::saveCustomValues($hki, $validatedCustom, 'hki');

            return response()->json(['message' => 'Data Hki berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($hki->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $hki->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($hki, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $hki->judul = $request->judul;
            $hki->jenis = $request->jenis;
            $hki->tahun = $request->tahun;
            if ($request->status) {
                $hki->status = $request->status;
            }
            $hki->update();
            DynamicFormService::saveCustomValues($hki, $validatedCustom, 'hki');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarHki::class, 'hki_id', $hki->id, $alasanPenolakan, $auth);
            }
        });

        $user = $hki->dosen->user;

        $id = $request->id;
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $hki->dosen_id,
                $senderNama,
                $senderFoto,
                "Data hki dengan judul \"" . $request->judul . "\" telah diajukan untuk diperiksa.",
                'detail-hki/' . $id
            );
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data hki anda dengan judul \"" . $request->judul . "\" telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-hki/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data hki anda dengan judul \"" . $request->judul . "\" telah disetujui cek detail hki.",
                'created_at' => now(),
                'url' => 'detail-hki/' . $id,
            ]);
        }
        return response()->json(['message' => 'Data Hki berhasil diperbarui!'], 200);
    }

    public function addDataHki(Request $request)
    {
        $this->validasiBukti($request);
        $user = Auth::user();

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'required|string',
                'judul' => 'required|string',
                'jenis' => 'required|string',
                'tahun' => 'required|integer',
                'status' => 'nullable|string',
            ]);

            $dosenId = $request->dosen_id;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'judul' => 'required|string',
                'jenis' => 'required|string',
                'tahun' => 'required|integer',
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

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'hki', null, false);

        $hki = new Hki();
        $hki->dosen_id = $dosenId;
        $hki->nama_dosen = $namaDosen;
        $hki->hak_cipta = $namaDosen;
        $hki->judul = $request->judul;
        $hki->tahun = $request->tahun;
        $hki->jenis = $request->jenis;
        $hki->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $hki->created_by = $user->id;
        $hki->save();
        DynamicFormService::saveCustomValues($hki, $validatedCustom, 'hki');
        $this->simpanBukti($request, \App\Models\FileHki::class, 'hki_id', $hki->id, 'file-hki');

        return response()->json(['message' => 'Data Hki berhasil ditambahkan!'], 200);
    }

    public function searchDataHki(Request $request)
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
        $query = Hki::query();

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('hki_id')->from('kolaborator_hki')->whereIn('dosen_id', $dosenIds);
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
                      $sub->select('hki_id')->from('kolaborator_hki')->where('dosen_id', $dosenId);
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
                    ->orWhere('hak_cipta', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('jenis', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('status', 'LIKE', '%' . $keyword . '%');
            });
        }

        return response()->json($query->get());
    }

    public function downloadDataHki()
    {

        return Excel::download(new HkiExport, 'data_hki.xlsx');
    }

    public function deleteDataHki($id)
    {
        $auth = Auth::user();

        $hki = Hki::find($id);
        if (!$hki) {
            return response()->json(['message' => 'Data HKI tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$hki->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();
            Notifikasi::where('url', 'detail-hki/' . $id)->delete();
            KolaboratorHki::where('hki_id', $id)->delete();
            KomentarHki::where('hki_id', $id)->delete();
            Hki::where('id', $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data hki berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data HKI: ' . $e->getMessage(), [
                'hki_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data HKI. Silakan coba lagi.'], 500);
        }
    }

    public function uploadFileHki(Request $request)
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
        $targetDir = 'storage/file/file-hki/' . $subfolder;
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

        $fileHki = FileHki::create([
            'hki_id' => $request->hki_id,
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File hki berhasil diunggah.'], 200);
    }
    function deleteFileHki($id)
    {
        $file_hki = FileHki::find($id);
        $filePath = public_path($file_hki->file_path);
        if ($file_hki) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_hki->delete();
        }
        return response()->json(['success' => 'File hki berhasil dihapus.'], 200);
    }

    public function downloadFileHki($id)
    {
        $file_hki = FileHki::findOrFail($id);

        $filePath = public_path($file_hki->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function addKomentarHki(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string',
            'hki_id' => 'required|string',
        ]);

        $auth = Auth::user();
        $hki = Hki::find($request->hki_id);
        if (!$hki) {
            return response()->json(['error' => 'Data hki tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($hki->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $user = $hki->dosen?->user;
        $hki_id = $request->hki_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarHki();
        $db_komentar->foto_profile = $senderProfile;
        $db_komentar->nama_lengkap = $senderName;
        $db_komentar->hki_id = $hki_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Hki anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail hki.",
                'created_at' => now(),
                'url' => 'detail-hki/' . $hki_id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarHki($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarHki::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $parent = Hki::find($komentar->hki_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['success' => 'Data komentar hki berhasil dihapus.'], 200);
    }

    public function addKolaborasiHki(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id' => 'required|exists:dosen,id',
            'hki_id' => 'required|exists:hki,id',
        ]);

        $dosen_id = $request->dosen_id;
        $hki_id = $request->hki_id;

        $hki = Hki::find($request->hki_id);
        if (!$hki) {
            return response()->json(['error' => 'Data hki tidak ditemukan'], 404);
        }

        if ($auth->role !== 'admin' && (int) $hki->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorHki::where('hki_id', $hki_id)
            ->where('dosen_id', $dosen_id)
            ->exists();
        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = new KolaboratorHki();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->hki_id = $hki_id;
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
                'komentar' => "Anda telah ditambahkan sebagai kolaborator hki \"" . $hki->judul . "\" silahkan cek detail hki.",
                'created_at' => now(),
                'url' => 'detail-hki/' . $hki_id,
            ]);
        }

        return response()->json(['message' => 'Kolaborasi berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiHki($id)
    {
        $auth = Auth::user();
        $kolaborator = KolaboratorHki::find($id);
        if (!$kolaborator) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $hki = Hki::find($kolaborator->hki_id);
        if ($auth->role !== 'admin' && (int) ($hki?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kolaborator->delete();
        return response()->json(['success' => 'Data kolaborator hki berhasil dihapus.'], 200);
    }
}