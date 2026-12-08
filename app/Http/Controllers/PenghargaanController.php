<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\User;
use App\Models\Notifikasi;
use App\Models\Penghargaan;
use App\Models\FilePenghargaan;
use App\Models\KomentarPenghargaan;
use App\Models\KolaboratorPenghargaan;
use App\Models\Rekognisi;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exports\PenghargaanExport;
use Maatwebsite\Excel\Facades\Excel;

class PenghargaanController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    /* ═══════════════════════════════════════════════════════
     |  INDEX — Daftar Penghargaan
     ═══════════════════════════════════════════════════════ */
    public function index()
    {
        $dosen = [];

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $penghargaan = Penghargaan::orderByDesc('created_at')->get();
            $dosen       = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds    = Auth::user()->accessibleDosenIds();
            $penghargaan = !empty($dosenIds)
                ? Penghargaan::whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($query) use ($dosenIds) {
                        $query->select('penghargaan_id')
                            ->from('kolaborator_penghargaans')
                            ->whereIn('dosen_id', $dosenIds);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        } else {
            $dosenId     = Auth::user()->dosen?->id;
            $penghargaan = $dosenId
                ? Penghargaan::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('penghargaan_id')
                            ->from('kolaborator_penghargaans')
                            ->where('dosen_id', $dosenId);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        }

        return view('dashboard.penghargaan-dosen.penghargaan', [
            'penghargaan'  => $penghargaan,
            'dosen'        => $dosen,
            'coreFields'   => DynamicFormService::getCoreFieldsMap('penghargaan'),
            'customFields' => DynamicFormService::getActiveCustomFields('penghargaan'),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  DETAIL — Detail Penghargaan
     ═══════════════════════════════════════════════════════ */
    public function detailDataPenghargaan($id)
    {
        $penghargaan = Penghargaan::where('id', $id)->first();

        if (!$penghargaan) {
            return redirect('/home')->with('error', 'Data penghargaan sudah dihapus atau tidak lagi tersedia.');
        }

        $filePenghargaan     = FilePenghargaan::where('penghargaan_id', $penghargaan->id)->get();
        $komentarPenghargaan = KomentarPenghargaan::where('penghargaan_id', $penghargaan->id)->get();
        $kolaborator         = KolaboratorPenghargaan::with('dosen')->where('penghargaan_id', $penghargaan->id)->get();
        $dosen               = Dosen::all();

        if (!Auth::user()->canAccessSubmission($penghargaan->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('penghargaan');

        return view('dashboard.penghargaan-dosen.detail-penghargaan', [
            'penghargaan'          => $penghargaan,
            'filePenghargaan'      => $filePenghargaan,
            'komentarPenghargaan'  => $komentarPenghargaan,
            'kolaborator'          => $kolaborator,
            'dosen'                => $dosen,
            'coreFields'           => DynamicFormService::getCoreFieldsMap('penghargaan'),
            'customFields'         => $customFields,
            'customValues'         => DynamicFormService::getValuesForEntity($penghargaan),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($penghargaan, $customFields),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  STORE — Simpan data baru
     ═══════════════════════════════════════════════════════ */
    public function addDataPenghargaan(Request $request)
    {
        $user = Auth::user();

        $allowedTingkat = ['Internasional', 'Nasional', 'Wilayah', 'Regional', 'Lokal'];
        $messages = array_merge($this->pesanValidasiBukti(), [
            'tingkat_penghargaan.required' => 'Tingkat penghargaan wajib dipilih.',
            'tingkat_penghargaan.in' => 'Pilihan tingkat penghargaan tidak valid.',
        ]);

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'id_dosen'            => 'required|exists:dosen,id',
                'nama_dosen'          => 'required|string',
                'nama_penghargaan'    => 'required|string',
                'jenis_penghargaan'   => 'required|string|max:255',
                'instansi_pemberi'    => 'required|string|max:255',
                'tingkat_penghargaan' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'tahun'               => 'required|integer|min:2000|max:2030',
                'bukti'               => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_penghargaan'   => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $messages);
            $dosenId   = $request->id_dosen;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'nama_penghargaan'    => 'required|string',
                'jenis_penghargaan'   => 'required|string|max:255',
                'instansi_pemberi'    => 'required|string|max:255',
                'tingkat_penghargaan' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'tahun'               => 'required|integer|min:2000|max:2030',
                'bukti'               => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_penghargaan'   => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $messages);
            $dosen = $user->dosen;
            if (!$dosen) {
                return response()->json(['error' => 'Profil dosen belum lengkap.'], 400);
            }
            $dosenId   = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'penghargaan', null, false);

        $data = Penghargaan::create([
            'dosen_id'            => $dosenId,
            'nama_dosen'          => $namaDosen,
            'nama_penghargaan'    => $request->nama_penghargaan,
            'jenis_penghargaan'   => $request->jenis_penghargaan,
            'instansi_pemberi'    => $request->instansi_pemberi,
            'tingkat_penghargaan' => $request->tingkat_penghargaan,
            'tahun'               => $request->tahun,
            'status'              => 'Draft',
            'created_by'          => $user->id,
        ]);
        DynamicFormService::saveCustomValues($data, $validatedCustom, 'penghargaan');

        // Sinkronisasi ke tabel utama rekognisi agar tampil di Rekognisi Dosen
        Rekognisi::create([
            'dosen_id'         => $dosenId,
            'nama_dosen'       => $namaDosen,
            'bentuk_rekognisi' => $request->nama_penghargaan,
            'kategori'         => 'Penghargaan',
            'tahun'            => $request->tahun,
            'penyelenggara'    => $request->instansi_pemberi,
            'tingkat'          => $request->tingkat_penghargaan,
            'status'           => 'Draft',
            'created_by'       => $user->id,
        ]);

        // Simpan file bukti jika ada yang dilampirkan pada modal tambah
        $fileBukti = $request->file('bukti') ?? $request->file('bukti_penghargaan');
        if ($fileBukti) {
            $this->simpanBerkasKeTabelFile($data->id, $fileBukti, $fileBukti->getClientOriginalName());
        }

        return response()->json(['message' => 'Data Penghargaan berhasil ditambahkan!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPDATE — Ubah data & status
     ═══════════════════════════════════════════════════════ */
    public function updateDataPenghargaan(Request $request)
    {
        $existing = $request->filled('id') ? Penghargaan::find($request->id) : null;
        $allowedTingkat = ['Internasional', 'Nasional', 'Wilayah', 'Regional', 'Lokal'];
        if ($existing && !empty($existing->tingkat_penghargaan) && !in_array($existing->tingkat_penghargaan, $allowedTingkat, true)) {
            $allowedTingkat[] = $existing->tingkat_penghargaan;
        }

        $request->validate([
            'id'                  => 'required|exists:penghargaans,id',
            'nama_penghargaan'    => 'required|string',
            'jenis_penghargaan'   => 'required|string|max:255',
            'instansi_pemberi'    => 'required|string|max:255',
            'tingkat_penghargaan' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
            'tahun'               => 'required|integer|min:2000|max:2030',
            'status'              => 'nullable|string',
        ], [
            'tingkat_penghargaan.required' => 'Tingkat penghargaan wajib dipilih.',
            'tingkat_penghargaan.in' => 'Pilihan tingkat penghargaan tidak valid.',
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

        $penghargaan = Penghargaan::find($request->id);
        if (!$penghargaan) {
            return response()->json(['error' => 'Data penghargaan tidak ditemukan'], 404);
        }

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'penghargaan', $penghargaan, $isStatusVerificationOnly);

        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($penghargaan->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya penghargaan berstatus Draft yang dapat diajukan.'], 400);
                }
                $penghargaan->status = 'Diajukan';
                $penghargaan->save();
                Rekognisi::where('kategori', 'Penghargaan')
                    ->where('dosen_id', $penghargaan->dosen_id)
                    ->where('bentuk_rekognisi', $penghargaan->nama_penghargaan)
                    ->update(['status' => 'Diajukan']);
                User::notifyVerifiers(
                    $penghargaan->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data penghargaan telah diajukan untuk diperiksa.",
                    'detail-penghargaan/' . $penghargaan->id
                );
                return response()->json(['message' => 'Data Penghargaan berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi penghargaan.'], 403);
            }

            if (!in_array($penghargaan->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $penghargaan->status . ' tidak dapat diedit.'], 403);
            }

            $oldNamaPenghargaan = $penghargaan->nama_penghargaan;

            $penghargaan->nama_penghargaan    = $request->nama_penghargaan;
            $penghargaan->jenis_penghargaan   = $request->jenis_penghargaan;
            $penghargaan->instansi_pemberi    = $request->instansi_pemberi;
            $penghargaan->tingkat_penghargaan = $request->tingkat_penghargaan;
            $penghargaan->tahun               = $request->tahun;
            $penghargaan->save();
            DynamicFormService::saveCustomValues($penghargaan, $validatedCustom, 'penghargaan');

            Rekognisi::where('kategori', 'Penghargaan')
                ->where('dosen_id', $penghargaan->dosen_id)
                ->where(function ($q) use ($oldNamaPenghargaan, $request) {
                    $q->where('bentuk_rekognisi', $oldNamaPenghargaan)
                      ->orWhere('bentuk_rekognisi', $request->nama_penghargaan);
                })
                ->update([
                    'bentuk_rekognisi' => $request->nama_penghargaan,
                    'tahun'            => $request->tahun,
                    'penyelenggara'    => $request->instansi_pemberi,
                    'tingkat'          => $request->tingkat_penghargaan,
                ]);

            return response()->json(['message' => 'Data Penghargaan berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($penghargaan->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $penghargaan->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        $oldNamaPenghargaan = $penghargaan->nama_penghargaan;

        \Illuminate\Support\Facades\DB::transaction(function () use ($penghargaan, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $penghargaan->nama_penghargaan    = $request->nama_penghargaan;
            $penghargaan->jenis_penghargaan   = $request->jenis_penghargaan;
            $penghargaan->instansi_pemberi    = $request->instansi_pemberi;
            $penghargaan->tingkat_penghargaan = $request->tingkat_penghargaan;
            $penghargaan->tahun               = $request->tahun;

            if ($request->filled('status')) {
                $penghargaan->status = $request->status;
            }
            $penghargaan->save();
            DynamicFormService::saveCustomValues($penghargaan, $validatedCustom, 'penghargaan');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarPenghargaan::class, 'penghargaan_id', $penghargaan->id, $alasanPenolakan, $auth);
            }
        });

        // Notifikasi ke user terkait
        $dosenUser  = $penghargaan->dosen?->user;
        $id         = $request->id;
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';

        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $penghargaan->dosen_id,
                $senderNama,
                $senderFoto,
                "Data penghargaan telah diajukan untuk diperiksa.",
                'detail-penghargaan/' . $id
            );
        } elseif ($request->status === 'Ditolak' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id'          => $dosenUser->id,
                'komentar'         => "Data penghargaan anda telah ditolak silahkan cek detail penghargaan.",
                'created_at'       => now(),
                'url'              => 'detail-penghargaan/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id'          => $dosenUser->id,
                'komentar'         => "Data penghargaan anda telah disetujui cek detail penghargaan.",
                'created_at'       => now(),
                'url'              => 'detail-penghargaan/' . $id,
            ]);
        }

        // Sinkronisasi pembaruan ke tabel utama rekognisi
        Rekognisi::where('kategori', 'Penghargaan')
            ->where('dosen_id', $penghargaan->dosen_id)
            ->where('bentuk_rekognisi', $oldNamaPenghargaan)
            ->update([
                'bentuk_rekognisi' => $penghargaan->nama_penghargaan,
                'tahun'            => $penghargaan->tahun,
                'penyelenggara'    => $penghargaan->instansi_pemberi,
                'tingkat'          => $penghargaan->tingkat_penghargaan,
                'status'           => $penghargaan->status,
            ]);

        return response()->json(['message' => 'Data penghargaan berhasil diubah!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  FILE — Upload / Download / Delete
     ═══════════════════════════════════════════════════════ */
    public function uploadFilePenghargaan(Request $request)
    {
        $targetId = $request->id ?? $request->penghargaan_id;
        $request->merge(['id' => $targetId]);

        $request->validate([
            'id'   => 'required|exists:penghargaans,id',
            'file' => self::RULE_FILE_BUKTI_REQUIRED,
            'nama' => 'nullable|string|max:255',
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
        $targetDir     = 'storage/file/file-penghargaan/' . $subfolder;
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

        $fileRecord = FilePenghargaan::create([
            'penghargaan_id' => $request->id,
            'file_path'      => $filePath,
            'nama_file'      => $fileName,
            'tipe'           => $tipe,
            'size'           => (string)$fileSize,
        ]);

        return response()->json([
            'message' => 'File berhasil diunggah!',
            'file'    => $fileRecord,
        ], 200);
    }

    public function downloadFilePenghargaan($id)
    {
        $file = FilePenghargaan::findOrFail($id);
        $p    = public_path($file->file_path);

        if (!file_exists($p)) {
            return response()->json(['error' => 'File tidak ditemukan di server.'], 404);
        }

        return response()->download($p, $file->nama_file);
    }

    public function deleteFilePenghargaan($id)
    {
        $file = FilePenghargaan::find($id);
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
    public function deleteDataPenghargaan($id)
    {
        $auth = Auth::user();

        $ph = Penghargaan::find($id);
        if (!$ph) {
            return response()->json(['message' => 'Data penghargaan tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$ph->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();

            $files = FilePenghargaan::where('penghargaan_id', $id)->get();
            foreach ($files as $f) {
                $p = public_path($f->file_path);
                if (file_exists($p)) {
                    unlink($p);
                }
                $f->delete();
            }

            KolaboratorPenghargaan::where('penghargaan_id', $id)->delete();
            KomentarPenghargaan::where('penghargaan_id', $id)->delete();

            // Hapus sinkronisasi dari tabel utama rekognisi
            if ($ph) {
                Rekognisi::where('kategori', 'Penghargaan')
                    ->where('dosen_id', $ph->dosen_id)
                    ->where('bentuk_rekognisi', $ph->nama_penghargaan)
                    ->delete();
            }

            Penghargaan::where('id', $id)->delete();
            Notifikasi::where('url', 'detail-penghargaan/' . $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data penghargaan berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data penghargaan: ' . $e->getMessage(), [
                'penghargaan_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data penghargaan. Silakan coba lagi.'], 500);
        }
    }

    /* ═══════════════════════════════════════════════════════
     |  KOMENTAR
     ═══════════════════════════════════════════════════════ */
    public function addKomentarPenghargaan(Request $request)
    {
        $request->validate([
            'isi_komentar'   => 'required|string',
            'penghargaan_id' => 'required|exists:penghargaans,id',
        ]);

        $auth = Auth::user();
        $penghargaan = Penghargaan::find($request->penghargaan_id);
        if (!$penghargaan) {
            return response()->json(['error' => 'Data penghargaan tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($penghargaan->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        KomentarPenghargaan::create([
            'penghargaan_id' => $penghargaan->id,
            'foto_profile'   => $senderProfile,
            'nama_lengkap'   => $senderName,
            'komentar'       => $request->isi_komentar,
        ]);

        $targetUserId = in_array($auth->role, ['admin', 'penanggung_jawab'], true)
            ? $penghargaan->dosen?->user?->id
            : 2; // admin user_id

        if ($targetUserId) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $targetUserId,
                'komentar'         => 'Penghargaan mendapatkan komentar baru: "' . Str::limit($request->isi_komentar, 50) . '"',
                'created_at'       => now(),
                'url'              => 'detail-penghargaan/' . $penghargaan->id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarPenghargaan($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarPenghargaan::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Komentar tidak ditemukan.'], 404);
        }

        $parent = Penghargaan::find($komentar->penghargaan_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['message' => 'Komentar berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  KOLABORATOR
     ═══════════════════════════════════════════════════════ */
    public function addKolaborasiPenghargaan(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id'       => 'required|exists:dosen,id',
            'penghargaan_id' => 'required|exists:penghargaans,id',
        ]);

        $penghargaan = Penghargaan::find($request->penghargaan_id);
        if (!$penghargaan) {
            return response()->json(['error' => 'Data penghargaan tidak ditemukan.'], 404);
        }

        if ($auth->role !== 'admin' && (int) $penghargaan->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorPenghargaan::where('penghargaan_id', $request->penghargaan_id)
            ->where('dosen_id', $request->dosen_id)
            ->first();

        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = KolaboratorPenghargaan::create([
            'penghargaan_id' => $request->penghargaan_id,
            'dosen_id'       => $request->dosen_id,
        ]);

        $dosen       = Dosen::find($request->dosen_id);
        $senderName  = $auth->displayName();
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        if ($dosen && $dosen->user) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosen->user->id,
                'komentar'         => 'Anda ditambahkan sebagai kolaborator pada penghargaan: ' . $penghargaan->nama_penghargaan,
                'created_at'       => now(),
                'url'              => 'detail-penghargaan/' . $penghargaan->id,
            ]);
        }

        return response()->json(['message' => 'Kolaborator berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiPenghargaan($id)
    {
        $auth = Auth::user();
        $kol = KolaboratorPenghargaan::find($id);
        if (!$kol) {
            return response()->json(['error' => 'Kolaborator tidak ditemukan.'], 404);
        }

        $penghargaan = Penghargaan::find($kol->penghargaan_id);
        if ($auth->role !== 'admin' && (int) ($penghargaan?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kol->delete();
        return response()->json(['message' => 'Kolaborator berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  SEARCH & FILTER
     ═══════════════════════════════════════════════════════ */
    public function searchDataPenghargaan(Request $request)
    {
        $keyword = $request->keyword;
        $status  = $request->status;
        $tahun   = $request->tahun;
        $tingkat = trim((string) ($request->get('tingkat') ?? $request->get('level') ?? ''));
        $user    = Auth::user();

        $query = Penghargaan::query();

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) return response()->json([]);
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('penghargaan_id')
                          ->from('kolaborator_penghargaans')
                          ->whereIn('dosen_id', $dosenIds);
                  });
            });
        } elseif (!in_array($user->role, ['admin', 'tendik'], true)) {
            $dosenId = $user->dosen?->id;
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('penghargaan_id')
                          ->from('kolaborator_penghargaans')
                          ->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        if ($tingkat !== '' && strcasecmp($tingkat, 'Semua') !== 0) {
            $lowerTingkat = strtolower($tingkat);
            if (in_array($lowerTingkat, ['regional', 'wilayah'], true)) {
                $query->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(tingkat_penghargaan))'), ['regional', 'wilayah']);
            } else {
                $query->whereRaw('LOWER(TRIM(tingkat_penghargaan)) = ?', [$lowerTingkat]);
            }
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen',          'like', "%{$keyword}%")
                  ->orWhere('nama_penghargaan',    'like', "%{$keyword}%")
                  ->orWhere('jenis_penghargaan',   'like', "%{$keyword}%")
                  ->orWhere('instansi_pemberi',    'like', "%{$keyword}%")
                  ->orWhere('tingkat_penghargaan', 'like', "%{$keyword}%")
                  ->orWhere('tahun',               'like', "%{$keyword}%")
                  ->orWhere('status',              'like', "%{$keyword}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    /* ═══════════════════════════════════════════════════════
     |  EXPORT EXCEL
     ═══════════════════════════════════════════════════════ */
    public function downloadDataPenghargaan()
    {
        return Excel::download(new PenghargaanExport, 'data-penghargaan.xlsx');
    }

    /* ═══════════════════════════════════════════════════════
     |  HELPER UNGGAH BERKAS BUKTI
     ═══════════════════════════════════════════════════════ */
    private function simpanBerkasKeTabelFile($penghargaanId, $file, $inputName): FilePenghargaan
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
        $targetDir     = 'storage/file/file-penghargaan/' . $subfolder;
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

        return FilePenghargaan::create([
            'penghargaan_id' => $penghargaanId,
            'file_path'      => $filePath,
            'nama_file'      => $fileName,
            'tipe'           => $tipe,
            'size'           => (string)$fileSize,
        ]);
    }
}
