<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\User;
use App\Models\Notifikasi;
use App\Models\AnggotaProfesi;
use App\Models\FileAnggotaProfesi;
use App\Models\KomentarAnggotaProfesi;
use App\Models\KolaboratorAnggotaProfesi;
use App\Models\Rekognisi;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exports\AnggotaProfesiExport;
use Maatwebsite\Excel\Facades\Excel;

class AnggotaProfesiController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    /* ═══════════════════════════════════════════════════════
     |  INDEX — Daftar Anggota Profesi
     ═══════════════════════════════════════════════════════ */
    public function index()
    {
        $dosen = [];

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $anggotaProfesi = AnggotaProfesi::orderByDesc('created_at')->get();
            $dosen          = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds       = Auth::user()->accessibleDosenIds();
            $anggotaProfesi = !empty($dosenIds)
                ? AnggotaProfesi::whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($query) use ($dosenIds) {
                        $query->select('anggota_profesi_id')
                            ->from('kolaborator_anggota_profesis')
                            ->whereIn('dosen_id', $dosenIds);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        } else {
            $dosenId        = Auth::user()->dosen?->id;
            $anggotaProfesi = $dosenId
                ? AnggotaProfesi::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('anggota_profesi_id')
                            ->from('kolaborator_anggota_profesis')
                            ->where('dosen_id', $dosenId);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        }

        return view('dashboard.anggota-profesi-dosen.anggota-profesi', [
            'anggotaProfesi' => $anggotaProfesi,
            'dosen'          => $dosen,
            'coreFields'     => DynamicFormService::getCoreFieldsMap('anggota_profesi'),
            'customFields'   => DynamicFormService::getActiveCustomFields('anggota_profesi'),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  DETAIL — Detail Anggota Profesi
     ═══════════════════════════════════════════════════════ */
    public function detailDataAnggotaProfesi($id)
    {
        $anggotaProfesi = AnggotaProfesi::where('id', $id)->first();

        if (!$anggotaProfesi) {
            return redirect('/home')->with('error', 'Data anggota profesi sudah dihapus atau tidak lagi tersedia.');
        }

        $fileAnggotaProfesi     = FileAnggotaProfesi::where('anggota_profesi_id', $anggotaProfesi->id)->get();
        $komentarAnggotaProfesi = KomentarAnggotaProfesi::where('anggota_profesi_id', $anggotaProfesi->id)->get();
        $kolaborator            = KolaboratorAnggotaProfesi::with('dosen')->where('anggota_profesi_id', $anggotaProfesi->id)->get();
        $dosen                  = Dosen::all();

        if (!Auth::user()->canAccessSubmission($anggotaProfesi->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('anggota_profesi');

        return view('dashboard.anggota-profesi-dosen.detail-anggota-profesi', [
            'anggotaProfesi'         => $anggotaProfesi,
            'fileAnggotaProfesi'     => $fileAnggotaProfesi,
            'komentarAnggotaProfesi' => $komentarAnggotaProfesi,
            'kolaborator'            => $kolaborator,
            'dosen'                  => $dosen,
            'coreFields'             => DynamicFormService::getCoreFieldsMap('anggota_profesi'),
            'customFields'           => $customFields,
            'customValues'           => DynamicFormService::getValuesForEntity($anggotaProfesi),
            'archivedCustomValues'   => DynamicFormService::getArchivedValuesForEntity($anggotaProfesi, $customFields),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  STORE — Simpan data baru
     ═══════════════════════════════════════════════════════ */
    public function addDataAnggotaProfesi(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'id_dosen'            => 'required|exists:dosen,id',
                'nama_dosen'          => 'required|string',
                'nama_organisasi'     => 'required|string|max:255',
                'jenis_organisasi'    => 'required|string|max:255',
                'peran_jabatan'       => 'required|string|max:255',
                'periode_keanggotaan' => ['required', 'string', 'max:255', $this->periodeKeanggotaanRule()],
                'instansi_profesi'    => 'required|string|max:255',
                'bukti'               => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_anggota_profesi' => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $this->pesanValidasiBukti());
            $dosenId   = $request->id_dosen;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'nama_organisasi'     => 'required|string|max:255',
                'jenis_organisasi'    => 'required|string|max:255',
                'peran_jabatan'       => 'required|string|max:255',
                'periode_keanggotaan' => ['required', 'string', 'max:255', $this->periodeKeanggotaanRule()],
                'instansi_profesi'    => 'required|string|max:255',
                'bukti'               => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_anggota_profesi' => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $this->pesanValidasiBukti());
            $dosen = $user->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Profil dosen belum lengkap.'], 400);
            }
            $dosenId   = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'anggota_profesi', null, false);

        $data = AnggotaProfesi::create([
            'dosen_id'            => $dosenId,
            'nama_dosen'          => $namaDosen,
            'nama_organisasi'     => $request->nama_organisasi,
            'jenis_organisasi'    => $request->jenis_organisasi,
            'peran_jabatan'       => $request->peran_jabatan,
            'periode_keanggotaan' => $request->periode_keanggotaan,
            'instansi_profesi'    => $request->instansi_profesi,
            'status'              => 'Draft',
            'created_by'          => $user->id,
        ]);
        DynamicFormService::saveCustomValues($data, $validatedCustom, 'anggota_profesi');

        // Ekstrak tahun dari periode jika memungkinkan
        $tahun = date('Y');
        if (preg_match('/(\d{4})/', $request->periode_keanggotaan, $matches)) {
            $tahun = (int) $matches[1];
        }

        // Sinkronisasi ke tabel utama rekognisi
        Rekognisi::create([
            'dosen_id'         => $dosenId,
            'nama_dosen'       => $namaDosen,
            'bentuk_rekognisi' => $request->nama_organisasi . ' - ' . $request->peran_jabatan,
            'kategori'         => 'Anggota Profesi',
            'tahun'            => $tahun,
            'penyelenggara'    => $request->instansi_profesi,
            'tingkat'          => $request->jenis_organisasi,
            'status'           => 'Draft',
            'created_by'       => $user->id,
        ]);

        // Simpan file bukti jika ada yang dilampirkan pada modal tambah
        $fileBukti = $request->file('bukti') ?? $request->file('bukti_anggota_profesi');
        if ($fileBukti) {
            $this->simpanBerkasKeTabelFile($data->id, $fileBukti, $fileBukti->getClientOriginalName());
        }

        return response()->json(['message' => 'Data Anggota Profesi berhasil ditambahkan!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPDATE — Ubah data & status
     ═══════════════════════════════════════════════════════ */
    public function updateDataAnggotaProfesi(Request $request)
    {
        $request->validate([
            'id'                  => 'required|exists:anggota_profesis,id',
            'nama_organisasi'     => 'required|string|max:255',
            'jenis_organisasi'    => 'required|string|max:255',
            'peran_jabatan'       => 'required|string|max:255',
            'periode_keanggotaan' => ['required', 'string', 'max:255', $this->periodeKeanggotaanRule()],
            'instansi_profesi'    => 'required|string|max:255',
            'status'              => 'nullable|string',
        ]);

        $auth = Auth::user();

        if ($auth->role === 'dosen') {
            $dosen = $auth->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Profil dosen belum lengkap.'], 400);
            }
            $userSend = $dosen;
        } elseif ($auth->role === 'admin') {
            $userSend = $auth->admin;
        } else {
            $userSend = $auth->dosen;
        }

        $anggotaProfesi = AnggotaProfesi::find($request->id);
        if (!$anggotaProfesi) {
            return response()->json(['error' => 'Data anggota profesi tidak ditemukan'], 404);
        }

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'anggota_profesi', $anggotaProfesi, $isStatusVerificationOnly);

        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($anggotaProfesi->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya anggota profesi berstatus Draft yang dapat diajukan.'], 400);
                }
                $anggotaProfesi->status = 'Diajukan';
                $anggotaProfesi->save();
                Rekognisi::where('kategori', 'Anggota Profesi')
                    ->where('dosen_id', $anggotaProfesi->dosen_id)
                    ->update(['status' => 'Diajukan']);
                User::notifyVerifiers(
                    $anggotaProfesi->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data anggota profesi telah diajukan untuk diperiksa.",
                    'detail-anggota-profesi/' . $anggotaProfesi->id
                );
                return response()->json(['message' => 'Data Anggota Profesi berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi anggota profesi.'], 403);
            }

            if (!in_array($anggotaProfesi->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $anggotaProfesi->status . ' tidak dapat diedit.'], 403);
            }

            $oldBentuk = $anggotaProfesi->nama_organisasi . ' - ' . $anggotaProfesi->peran_jabatan;

            $anggotaProfesi->nama_organisasi     = $request->nama_organisasi;
            $anggotaProfesi->jenis_organisasi    = $request->jenis_organisasi;
            $anggotaProfesi->peran_jabatan       = $request->peran_jabatan;
            $anggotaProfesi->periode_keanggotaan = $request->periode_keanggotaan;
            $anggotaProfesi->instansi_profesi    = $request->instansi_profesi;
            $anggotaProfesi->save();
            DynamicFormService::saveCustomValues($anggotaProfesi, $validatedCustom, 'anggota_profesi');

            $newBentuk = $request->nama_organisasi . ' - ' . $request->peran_jabatan;
            Rekognisi::where('kategori', 'Anggota Profesi')
                ->where('dosen_id', $anggotaProfesi->dosen_id)
                ->where(function ($q) use ($oldBentuk, $newBentuk) {
                    $q->where('bentuk_rekognisi', $oldBentuk)
                      ->orWhere('bentuk_rekognisi', $newBentuk);
                })
                ->update([
                    'bentuk_rekognisi' => $newBentuk,
                    'penyelenggara'    => $request->instansi_profesi,
                ]);

            return response()->json(['message' => 'Data Anggota Profesi berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($anggotaProfesi->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $anggotaProfesi->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        $oldBentuk = $anggotaProfesi->nama_organisasi . ' - ' . $anggotaProfesi->peran_jabatan;

        \Illuminate\Support\Facades\DB::transaction(function () use ($anggotaProfesi, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $anggotaProfesi->nama_organisasi     = $request->nama_organisasi;
            $anggotaProfesi->jenis_organisasi    = $request->jenis_organisasi;
            $anggotaProfesi->peran_jabatan       = $request->peran_jabatan;
            $anggotaProfesi->periode_keanggotaan = $request->periode_keanggotaan;
            $anggotaProfesi->instansi_profesi    = $request->instansi_profesi;

            if ($request->filled('status')) {
                $anggotaProfesi->status = $request->status;
            }
            $anggotaProfesi->save();
            DynamicFormService::saveCustomValues($anggotaProfesi, $validatedCustom, 'anggota_profesi');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarAnggotaProfesi::class, 'anggota_profesi_id', $anggotaProfesi->id, $alasanPenolakan, $auth);
            }
        });

        // Notifikasi ke user terkait
        $dosenUser  = $anggotaProfesi->dosen?->user;
        $id         = $request->id;
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';

        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $anggotaProfesi->dosen_id,
                $senderNama,
                $senderFoto,
                "Data anggota profesi telah diajukan untuk diperiksa.",
                'detail-anggota-profesi/' . $id
            );
        } elseif ($request->status === 'Ditolak' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id'          => $dosenUser->id,
                'komentar'         => "Data anggota profesi anda telah ditolak silahkan cek detail anggota profesi.",
                'created_at'       => now(),
                'url'              => 'detail-anggota-profesi/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id'          => $dosenUser->id,
                'komentar'         => "Data anggota profesi anda telah disetujui cek detail anggota profesi.",
                'created_at'       => now(),
                'url'              => 'detail-anggota-profesi/' . $id,
            ]);
        }

        $tahun = date('Y');
        if (preg_match('/(\d{4})/', $anggotaProfesi->periode_keanggotaan, $matches)) {
            $tahun = (int) $matches[1];
        }

        // Sinkronisasi pembaruan ke tabel utama rekognisi
        Rekognisi::where('kategori', 'Anggota Profesi')
            ->where('dosen_id', $anggotaProfesi->dosen_id)
            ->where('bentuk_rekognisi', $oldBentuk)
            ->update([
                'bentuk_rekognisi' => $anggotaProfesi->nama_organisasi . ' - ' . $anggotaProfesi->peran_jabatan,
                'tahun'            => $tahun,
                'penyelenggara'    => $anggotaProfesi->instansi_profesi,
                'tingkat'          => $anggotaProfesi->jenis_organisasi,
                'status'           => $anggotaProfesi->status,
            ]);

        return response()->json(['message' => 'Data anggota profesi berhasil diubah!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  FILE — Upload / Download / Delete
     ═══════════════════════════════════════════════════════ */
    public function uploadFileAnggotaProfesi(Request $request)
    {
        $targetId = $request->id ?? $request->anggota_profesi_id;
        $request->merge(['id' => $targetId]);

        $request->validate([
            'id'       => 'required|exists:anggota_profesis,id',
            'file'     => self::RULE_FILE_BUKTI_REQUIRED,
            'nama'     => 'nullable|string|max:255',
            'namaFile' => 'nullable|string|max:255',
        ], $this->pesanValidasiBukti());

        $file     = $request->file('file');
        $fileSize = $file->getSize();
        $ext      = $file->getClientOriginalExtension();

        $namaInput = $request->nama ?? $request->namaFile;
        if (!empty($namaInput)) {
            $inputName = $namaInput;
            $inputName = preg_replace('/\.' . preg_quote($ext, '/') . '$/i', '', $inputName);
            $inputName = preg_replace('/[^\w\-. ()]/u', '_', $inputName);
            $fileName  = $inputName . '.' . $ext;
        } else {
            $fileName = $file->getClientOriginalName();
        }

        $subfolder     = uniqid();
        $targetDir     = 'storage/file/file-anggota-profesi/' . $subfolder;
        $fullTargetDir = public_path($targetDir);
        if (!file_exists($fullTargetDir)) {
            mkdir($fullTargetDir, 0777, true);
        }
        $file->move($fullTargetDir, $fileName);
        $filePath = $targetDir . '/' . $fileName;

        $mime = $file->getClientMimeType();
        $tipe = 'none';
        if ($mime == 'application/pdf') {
            $tipe = 'pdf';
        } elseif ($mime == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $tipe = 'docx';
        } elseif ($mime == 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
            $tipe = 'xlsx';
        } elseif (in_array($mime, ['image/jpeg', 'image/png', 'image/jpg'])) {
            $tipe = 'gambar';
        }

        $fileRecord = FileAnggotaProfesi::create([
            'anggota_profesi_id' => $request->id,
            'file_path'          => $filePath,
            'nama_file'          => $fileName,
            'tipe'               => $tipe,
            'size'               => (string)$fileSize,
        ]);

        return response()->json([
            'message' => 'File berhasil diunggah!',
            'file'    => $fileRecord,
        ], 200);
    }

    public function downloadFileAnggotaProfesi($id)
    {
        $file = FileAnggotaProfesi::findOrFail($id);
        $p    = public_path($file->file_path);

        if (!file_exists($p)) {
            return response()->json(['error' => 'File tidak ditemukan di server.'], 404);
        }

        return response()->download($p, $file->nama_file);
    }

    public function deleteFileAnggotaProfesi($id)
    {
        $file = FileAnggotaProfesi::find($id);
        if (!$file) {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }

        $p = public_path($file->file_path);
        if (file_exists($p)) {
            unlink($p);
        }
        $file->delete();

        return response()->json(['message' => 'File berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  DESTROY — Hapus data
     ═══════════════════════════════════════════════════════ */
    public function deleteDataAnggotaProfesi($id)
    {
        $auth = Auth::user();

        $ap = AnggotaProfesi::find($id);
        if (!$ap) {
            return response()->json(['message' => 'Data anggota profesi tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$ap->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();

            $files = FileAnggotaProfesi::where('anggota_profesi_id', $id)->get();
            foreach ($files as $f) {
                $p = public_path($f->file_path);
                if (file_exists($p)) {
                    unlink($p);
                }
                $f->delete();
            }

            KolaboratorAnggotaProfesi::where('anggota_profesi_id', $id)->delete();
            KomentarAnggotaProfesi::where('anggota_profesi_id', $id)->delete();

            // Hapus sinkronisasi dari tabel utama rekognisi
            if ($ap) {
                Rekognisi::where('kategori', 'Anggota Profesi')
                    ->where('dosen_id', $ap->dosen_id)
                    ->where('bentuk_rekognisi', $ap->nama_organisasi . ' - ' . $ap->peran_jabatan)
                    ->delete();
            }

            AnggotaProfesi::where('id', $id)->delete();
            Notifikasi::where('url', 'detail-anggota-profesi/' . $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data anggota profesi berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data anggota profesi: ' . $e->getMessage(), [
                'anggota_profesi_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data anggota profesi. Silakan coba lagi.'], 500);
        }
    }

    /* ═══════════════════════════════════════════════════════
     |  KOMENTAR
     ═══════════════════════════════════════════════════════ */
    public function addKomentarAnggotaProfesi(Request $request)
    {
        $request->validate([
            'isi_komentar'       => 'required|string',
            'anggota_profesi_id' => 'required|exists:anggota_profesis,id',
        ]);

        $auth = Auth::user();
        $anggotaProfesi = AnggotaProfesi::find($request->anggota_profesi_id);
        if (!$anggotaProfesi) {
            return response()->json(['error' => 'Data anggota profesi tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($anggotaProfesi->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        KomentarAnggotaProfesi::create([
            'anggota_profesi_id' => $anggotaProfesi->id,
            'foto_profile'       => $senderProfile,
            'nama_lengkap'       => $senderName,
            'komentar'           => $request->isi_komentar,
        ]);

        $targetUserId = in_array($auth->role, ['admin', 'penanggung_jawab'], true)
            ? $anggotaProfesi->dosen?->user?->id
            : 2; // admin user_id

        if ($targetUserId) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $targetUserId,
                'komentar'         => 'Anggota Profesi mendapatkan komentar baru: "' . Str::limit($request->isi_komentar, 50) . '"',
                'created_at'       => now(),
                'url'              => 'detail-anggota-profesi/' . $anggotaProfesi->id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarAnggotaProfesi($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarAnggotaProfesi::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Komentar tidak ditemukan.'], 404);
        }

        $parent = AnggotaProfesi::find($komentar->anggota_profesi_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['message' => 'Komentar berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  KOLABORATOR
     ═══════════════════════════════════════════════════════ */
    public function addKolaborasiAnggotaProfesi(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id'           => 'required|exists:dosen,id',
            'anggota_profesi_id' => 'required|exists:anggota_profesis,id',
        ]);

        $anggotaProfesi = AnggotaProfesi::find($request->anggota_profesi_id);
        if (!$anggotaProfesi) {
            return response()->json(['error' => 'Data anggota profesi tidak ditemukan.'], 404);
        }

        if ($auth->role !== 'admin' && (int) $anggotaProfesi->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorAnggotaProfesi::where('anggota_profesi_id', $request->anggota_profesi_id)
            ->where('dosen_id', $request->dosen_id)
            ->first();

        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = KolaboratorAnggotaProfesi::create([
            'anggota_profesi_id' => $request->anggota_profesi_id,
            'dosen_id'           => $request->dosen_id,
        ]);

        $dosen          = Dosen::find($request->dosen_id);
        $senderName     = $auth->displayName();
        $senderProfile  = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        if ($dosen && $dosen->user) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosen->user->id,
                'komentar'         => 'Anda ditambahkan sebagai kolaborator pada anggota profesi: ' . $anggotaProfesi->nama_organisasi,
                'created_at'       => now(),
                'url'              => 'detail-anggota-profesi/' . $anggotaProfesi->id,
            ]);
        }

        return response()->json(['message' => 'Kolaborator berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiAnggotaProfesi($id)
    {
        $auth = Auth::user();
        $kol = KolaboratorAnggotaProfesi::find($id);
        if (!$kol) {
            return response()->json(['error' => 'Kolaborator tidak ditemukan.'], 404);
        }

        $anggotaProfesi = AnggotaProfesi::find($kol->anggota_profesi_id);
        if ($auth->role !== 'admin' && (int) ($anggotaProfesi?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kol->delete();
        return response()->json(['message' => 'Kolaborator berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  SEARCH & FILTER
     ═══════════════════════════════════════════════════════ */
    public function searchDataAnggotaProfesi(Request $request)
    {
        $keyword = $request->keyword;
        $status  = $request->status;
        $tahun   = $request->tahun;

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $query = AnggotaProfesi::query();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            if (empty($dosenIds)) return response()->json([]);
            $query = AnggotaProfesi::where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sq) use ($dosenIds) {
                      $sq->select('anggota_profesi_id')
                         ->from('kolaborator_anggota_profesis')
                         ->whereIn('dosen_id', $dosenIds);
                  });
            });
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $query   = AnggotaProfesi::where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sq) use ($dosenId) {
                      $sq->select('anggota_profesi_id')
                         ->from('kolaborator_anggota_profesis')
                         ->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('periode_keanggotaan', 'like', "%{$tahun}%");
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen',          'like', "%{$keyword}%")
                  ->orWhere('nama_organisasi',     'like', "%{$keyword}%")
                  ->orWhere('jenis_organisasi',    'like', "%{$keyword}%")
                  ->orWhere('peran_jabatan',       'like', "%{$keyword}%")
                  ->orWhere('periode_keanggotaan', 'like', "%{$keyword}%")
                  ->orWhere('instansi_profesi',    'like', "%{$keyword}%")
                  ->orWhere('status',              'like', "%{$keyword}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    /* ═══════════════════════════════════════════════════════
     |  EXPORT EXCEL
     ═══════════════════════════════════════════════════════ */
    public function downloadDataAnggotaProfesi()
    {
        return Excel::download(new AnggotaProfesiExport, 'data-anggota-profesi.xlsx');
    }

    /* ═══════════════════════════════════════════════════════
     |  HELPER UNGGAH BERKAS BUKTI
     ═══════════════════════════════════════════════════════ */
    private function simpanBerkasKeTabelFile($anggotaProfesiId, $file, $inputName): FileAnggotaProfesi
    {
        $fileSize = $file->getSize();
        $ext      = $file->getClientOriginalExtension();

        if (empty($inputName)) {
            $fileName = $file->getClientOriginalName();
        } else {
            $inputName = preg_replace('/\.' . preg_quote($ext, '/') . '$/i', '', $inputName);
            $inputName = preg_replace('/[^\w\-. ()]/u', '_', $inputName);
            $fileName  = $inputName . '.' . $ext;
        }

        $subfolder     = uniqid();
        $targetDir     = 'storage/file/file-anggota-profesi/' . $subfolder;
        $fullTargetDir = public_path($targetDir);
        if (!file_exists($fullTargetDir)) {
            mkdir($fullTargetDir, 0777, true);
        }
        $file->move($fullTargetDir, $fileName);
        $filePath = $targetDir . '/' . $fileName;

        $mime = $file->getClientMimeType();
        $tipe = 'none';
        if ($mime == 'application/pdf') {
            $tipe = 'pdf';
        } elseif ($mime == 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            $tipe = 'docx';
        } elseif ($mime == 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
            $tipe = 'xlsx';
        } elseif (in_array($mime, ['image/jpeg', 'image/png', 'image/jpg'])) {
            $tipe = 'gambar';
        }

        return FileAnggotaProfesi::create([
            'anggota_profesi_id' => $anggotaProfesiId,
            'file_path'          => $filePath,
            'nama_file'          => $fileName,
            'tipe'               => $tipe,
            'size'               => (string)$fileSize,
        ]);
    }
}
