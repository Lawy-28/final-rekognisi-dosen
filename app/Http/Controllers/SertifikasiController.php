<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\User;
use App\Models\Notifikasi;
use App\Models\Sertifikasi;
use App\Models\FileSertifikasi;
use App\Models\KomentarSertifikasi;
use App\Models\KolaboratorSertifikasi;
use App\Models\Rekognisi;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exports\SertifikasiExport;
use Maatwebsite\Excel\Facades\Excel;

class SertifikasiController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    /* ═══════════════════════════════════════════════════════
     |  INDEX — Daftar Sertifikasi
     ═══════════════════════════════════════════════════════ */
    public function index()
    {
        $dosen = [];

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $sertifikasi = Sertifikasi::orderByDesc('created_at')->get();
            $dosen       = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds    = Auth::user()->accessibleDosenIds();
            $sertifikasi = !empty($dosenIds)
                ? Sertifikasi::whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($query) use ($dosenIds) {
                        $query->select('sertifikasi_id')
                            ->from('kolaborator_sertifikasis')
                            ->whereIn('dosen_id', $dosenIds);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        } else {
            $dosenId     = Auth::user()->dosen?->id;
            $sertifikasi = $dosenId
                ? Sertifikasi::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('sertifikasi_id')
                            ->from('kolaborator_sertifikasis')
                            ->where('dosen_id', $dosenId);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        }

        return view('dashboard.sertifikasi-dosen.sertifikasi', [
            'sertifikasi'  => $sertifikasi,
            'dosen'        => $dosen,
            'coreFields'   => DynamicFormService::getCoreFieldsMap('sertifikasi'),
            'customFields' => DynamicFormService::getActiveCustomFields('sertifikasi'),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  DETAIL — Detail Sertifikasi
     ═══════════════════════════════════════════════════════ */
    public function detailDataSertifikasi($id)
    {
        $sertifikasi = Sertifikasi::where('id', $id)->first();

        if (!$sertifikasi) {
            return redirect('/home')->with('error', 'Data sertifikasi sudah dihapus atau tidak lagi tersedia.');
        }

        $fileSertifikasi     = FileSertifikasi::where('sertifikasi_id', $sertifikasi->id)->get();
        $komentarSertifikasi = KomentarSertifikasi::where('sertifikasi_id', $sertifikasi->id)->get();
        $kolaborator         = KolaboratorSertifikasi::with('dosen')->where('sertifikasi_id', $sertifikasi->id)->get();
        $dosen               = Dosen::all();

        if (!Auth::user()->canAccessSubmission($sertifikasi->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('sertifikasi');

        return view('dashboard.sertifikasi-dosen.detail-sertifikasi', [
            'sertifikasi'          => $sertifikasi,
            'fileSertifikasi'      => $fileSertifikasi,
            'komentarSertifikasi'  => $komentarSertifikasi,
            'kolaborator'          => $kolaborator,
            'dosen'                => $dosen,
            'coreFields'           => DynamicFormService::getCoreFieldsMap('sertifikasi'),
            'customFields'         => $customFields,
            'customValues'         => DynamicFormService::getValuesForEntity($sertifikasi),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($sertifikasi, $customFields),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  STORE — Simpan data baru
     ═══════════════════════════════════════════════════════ */
    public function addDataSertifikasi(Request $request)
    {
        $user = Auth::user();

        $coreFields = DynamicFormService::getCoreFieldsMap('sertifikasi');
        $cfTingkat = $coreFields['tingkat_rekognisi'] ?? null;
        $allowedTingkat = (is_array($cfTingkat?->options) && count($cfTingkat->options) > 0)
            ? $cfTingkat->options
            : ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        $messages = array_merge($this->pesanValidasiBukti(), [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]);

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'id_dosen'               => 'required|exists:dosen,id',
                'nama_dosen'             => 'required|string',
                'jenis_sertifikasi'      => 'required|string|max:255',
                'no_registrasi_pendidik' => 'required|string|max:255',
                'no_sk'                  => 'required|string|max:255',
                'tingkat_rekognisi'      => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'tahun_sertifikasi'      => 'required|integer|min:2000|max:2030',
                'bukti'                  => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_sertifikasi'      => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $messages);
            $dosenId   = $request->id_dosen;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'jenis_sertifikasi'      => 'required|string|max:255',
                'no_registrasi_pendidik' => 'required|string|max:255',
                'no_sk'                  => 'required|string|max:255',
                'tingkat_rekognisi'      => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'tahun_sertifikasi'      => 'required|integer|min:2000|max:2030',
                'bukti'                  => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_sertifikasi'      => self::RULE_FILE_BUKTI_OPTIONAL,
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

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'sertifikasi', null, false);

        $data = Sertifikasi::create([
            'dosen_id'               => $dosenId,
            'nama_dosen'             => $namaDosen,
            'jenis_sertifikasi'      => $request->jenis_sertifikasi,
            'no_registrasi_pendidik' => $request->no_registrasi_pendidik,
            'no_sk'                  => $request->no_sk,
            'tingkat_rekognisi'      => $request->tingkat_rekognisi,
            'tahun_sertifikasi'      => $request->tahun_sertifikasi,
            'status'                 => 'Draft',
            'created_by'             => $user->id,
        ]);
        DynamicFormService::saveCustomValues($data, $validatedCustom, 'sertifikasi');

        // Sinkronisasi ke tabel utama rekognisi
        Rekognisi::create([
            'dosen_id'         => $dosenId,
            'nama_dosen'       => $namaDosen,
            'bentuk_rekognisi' => $request->jenis_sertifikasi . ' - ' . $request->no_sk,
            'kategori'         => 'Sertifikasi',
            'tahun'            => $request->tahun_sertifikasi,
            'penyelenggara'    => 'No. Reg: ' . $request->no_registrasi_pendidik,
            'tingkat'          => $request->tingkat_rekognisi,
            'status'           => 'Draft',
            'created_by'       => $user->id,
        ]);

        // Simpan file bukti jika ada yang dilampirkan pada modal tambah
        $fileBukti = $request->file('bukti') ?? $request->file('bukti_sertifikasi');
        if ($fileBukti) {
            $this->simpanBerkasKeTabelFile($data->id, $fileBukti, $fileBukti->getClientOriginalName());
        }

        return response()->json(['message' => 'Data Sertifikasi berhasil ditambahkan!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPDATE — Ubah data & status
     ═══════════════════════════════════════════════════════ */
    public function updateDataSertifikasi(Request $request)
    {
        $auth = Auth::user();
        $sertifikasi = $request->filled('id') ? Sertifikasi::find($request->id) : null;

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $isLegacyWithoutTingkat = $sertifikasi !== null
            && ($sertifikasi->tingkat_rekognisi === null || trim((string) $sertifikasi->tingkat_rekognisi) === '');

        $coreFields = DynamicFormService::getCoreFieldsMap('sertifikasi');
        $cfTingkat = $coreFields['tingkat_rekognisi'] ?? null;
        $allowedTingkat = (is_array($cfTingkat?->options) && count($cfTingkat->options) > 0)
            ? $cfTingkat->options
            : ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        if ($sertifikasi && !empty($sertifikasi->tingkat_rekognisi) && !in_array($sertifikasi->tingkat_rekognisi, $allowedTingkat, true)) {
            $allowedTingkat[] = $sertifikasi->tingkat_rekognisi;
        }

        $request->validate([
            'id'                     => 'required|exists:sertifikasis,id',
            'jenis_sertifikasi'      => 'required|string|max:255',
            'no_registrasi_pendidik' => 'required|string|max:255',
            'no_sk'                  => 'required|string|max:255',
            'tingkat_rekognisi'      => [
                ($isStatusVerificationOnly || $isLegacyWithoutTingkat) ? 'nullable' : 'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::in($allowedTingkat),
            ],
            'tahun_sertifikasi'      => 'required|integer|min:2000|max:2030',
            'status'                 => 'nullable|string',
        ], [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]);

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

        if (!$sertifikasi) {
            return response()->json(['error' => 'Data sertifikasi tidak ditemukan'], 404);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'sertifikasi', $sertifikasi, $isStatusVerificationOnly);

        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($sertifikasi->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya sertifikasi berstatus Draft yang dapat diajukan.'], 400);
                }
                $sertifikasi->status = 'Diajukan';
                $sertifikasi->save();
                Rekognisi::where('kategori', 'Sertifikasi')
                    ->where('dosen_id', $sertifikasi->dosen_id)
                    ->update(['status' => 'Diajukan']);
                User::notifyVerifiers(
                    $sertifikasi->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data sertifikasi telah diajukan untuk diperiksa.",
                    'detail-sertifikasi/' . $sertifikasi->id
                );
                return response()->json(['message' => 'Data Sertifikasi berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi sertifikasi.'], 403);
            }

            if (!in_array($sertifikasi->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $sertifikasi->status . ' tidak dapat diedit.'], 403);
            }

            $oldBentuk = $sertifikasi->jenis_sertifikasi . ' - ' . $sertifikasi->no_sk;

            $sertifikasi->jenis_sertifikasi      = $request->jenis_sertifikasi;
            $sertifikasi->no_registrasi_pendidik = $request->no_registrasi_pendidik;
            $sertifikasi->no_sk                  = $request->no_sk;
            if ($request->filled('tingkat_rekognisi')) {
                $sertifikasi->tingkat_rekognisi  = $request->tingkat_rekognisi;
            }
            $sertifikasi->tahun_sertifikasi      = $request->tahun_sertifikasi;
            $sertifikasi->save();
            DynamicFormService::saveCustomValues($sertifikasi, $validatedCustom, 'sertifikasi');

            $newBentuk = $request->jenis_sertifikasi . ' - ' . $request->no_sk;
            $rekognisiUpdateData = [
                'bentuk_rekognisi' => $newBentuk,
                'tahun'            => $request->tahun_sertifikasi,
            ];
            if (!empty($sertifikasi->tingkat_rekognisi)) {
                $rekognisiUpdateData['tingkat'] = $sertifikasi->tingkat_rekognisi;
            }
            Rekognisi::where('kategori', 'Sertifikasi')
                ->where('dosen_id', $sertifikasi->dosen_id)
                ->where(function ($q) use ($oldBentuk, $newBentuk) {
                    $q->where('bentuk_rekognisi', $oldBentuk)
                      ->orWhere('bentuk_rekognisi', $newBentuk);
                })
                ->update($rekognisiUpdateData);

            return response()->json(['message' => 'Data Sertifikasi berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($sertifikasi->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $sertifikasi->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        $oldBentuk = $sertifikasi->jenis_sertifikasi . ' - ' . $sertifikasi->no_sk;

        \Illuminate\Support\Facades\DB::transaction(function () use ($sertifikasi, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $sertifikasi->jenis_sertifikasi      = $request->jenis_sertifikasi;
            $sertifikasi->no_registrasi_pendidik = $request->no_registrasi_pendidik;
            $sertifikasi->no_sk                  = $request->no_sk;
            if ($request->filled('tingkat_rekognisi')) {
                $sertifikasi->tingkat_rekognisi  = $request->tingkat_rekognisi;
            }
            $sertifikasi->tahun_sertifikasi      = $request->tahun_sertifikasi;

            if ($request->filled('status')) {
                $sertifikasi->status = $request->status;
            }
            $sertifikasi->save();
            DynamicFormService::saveCustomValues($sertifikasi, $validatedCustom, 'sertifikasi');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarSertifikasi::class, 'sertifikasi_id', $sertifikasi->id, $alasanPenolakan, $auth);
            }
        });

        // Notifikasi ke user terkait
        $dosenUser  = $sertifikasi->dosen?->user;
        $id         = $request->id;
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';

        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $sertifikasi->dosen_id,
                $senderNama,
                $senderFoto,
                "Data sertifikasi telah diajukan untuk diperiksa.",
                'detail-sertifikasi/' . $id
            );
        } elseif ($request->status === 'Ditolak' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id'          => $dosenUser->id,
                'komentar'         => "Data sertifikasi anda telah ditolak silahkan cek detail sertifikasi.",
                'created_at'       => now(),
                'url'              => 'detail-sertifikasi/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id'          => $dosenUser->id,
                'komentar'         => "Data sertifikasi anda telah disetujui cek detail sertifikasi.",
                'created_at'       => now(),
                'url'              => 'detail-sertifikasi/' . $id,
            ]);
        }

        // Sinkronisasi pembaruan ke tabel utama rekognisi
        $newBentuk = $sertifikasi->jenis_sertifikasi . ' - ' . $sertifikasi->no_sk;
        $rekognisiSyncData = [
            'bentuk_rekognisi' => $newBentuk,
            'tahun'            => $sertifikasi->tahun_sertifikasi,
            'penyelenggara'    => 'No. Reg: ' . $sertifikasi->no_registrasi_pendidik,
            'status'           => $sertifikasi->status,
        ];
        if (!empty($sertifikasi->tingkat_rekognisi)) {
            $rekognisiSyncData['tingkat'] = $sertifikasi->tingkat_rekognisi;
        }
        Rekognisi::where('kategori', 'Sertifikasi')
            ->where('dosen_id', $sertifikasi->dosen_id)
            ->where(function ($q) use ($oldBentuk, $newBentuk) {
                $q->where('bentuk_rekognisi', $oldBentuk)
                  ->orWhere('bentuk_rekognisi', $newBentuk);
            })
            ->update($rekognisiSyncData);

        return response()->json(['message' => 'Data sertifikasi berhasil diubah!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  FILE — Upload / Download / Delete
     ═══════════════════════════════════════════════════════ */
    public function uploadFileSertifikasi(Request $request)
    {
        $targetId = $request->id ?? $request->sertifikasi_id;
        $request->merge(['id' => $targetId]);

        $request->validate([
            'id'   => 'required|exists:sertifikasis,id',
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
        $targetDir     = 'storage/file/file-sertifikasi/' . $subfolder;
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

        $fileRecord = FileSertifikasi::create([
            'sertifikasi_id' => $request->id,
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

    public function downloadFileSertifikasi($id)
    {
        $file = FileSertifikasi::findOrFail($id);
        $p    = public_path($file->file_path);

        if (!file_exists($p)) {
            return response()->json(['error' => 'File tidak ditemukan di server.'], 404);
        }

        return response()->download($p, $file->nama_file);
    }

    public function deleteFileSertifikasi($id)
    {
        $file = FileSertifikasi::find($id);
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
    public function deleteDataSertifikasi($id)
    {
        $auth = Auth::user();

        $st = Sertifikasi::find($id);
        if (!$st) {
            return response()->json(['message' => 'Data sertifikasi tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$st->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();

            $files = FileSertifikasi::where('sertifikasi_id', $id)->get();
            foreach ($files as $f) {
                $p = public_path($f->file_path);
                if (file_exists($p)) {
                    unlink($p);
                }
                $f->delete();
            }

            KolaboratorSertifikasi::where('sertifikasi_id', $id)->delete();
            KomentarSertifikasi::where('sertifikasi_id', $id)->delete();

            // Hapus sinkronisasi dari tabel utama rekognisi
            if ($st) {
                Rekognisi::where('kategori', 'Sertifikasi')
                    ->where('dosen_id', $st->dosen_id)
                    ->where('bentuk_rekognisi', $st->jenis_sertifikasi . ' - ' . $st->no_sk)
                    ->delete();
            }

            Sertifikasi::where('id', $id)->delete();
            Notifikasi::where('url', 'detail-sertifikasi/' . $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data sertifikasi berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data sertifikasi: ' . $e->getMessage(), [
                'sertifikasi_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data sertifikasi. Silakan coba lagi.'], 500);
        }
    }

    /* ═══════════════════════════════════════════════════════
     |  KOMENTAR
     ═══════════════════════════════════════════════════════ */
    public function addKomentarSertifikasi(Request $request)
    {
        $request->validate([
            'isi_komentar'   => 'required|string',
            'sertifikasi_id' => 'required|exists:sertifikasis,id',
        ]);

        $auth = Auth::user();
        $sertifikasi = Sertifikasi::find($request->sertifikasi_id);
        if (!$sertifikasi) {
            return response()->json(['error' => 'Data sertifikasi tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($sertifikasi->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        KomentarSertifikasi::create([
            'sertifikasi_id' => $sertifikasi->id,
            'foto_profile'   => $senderProfile,
            'nama_lengkap'   => $senderName,
            'komentar'       => $request->isi_komentar,
        ]);

        $targetUserId = in_array($auth->role, ['admin', 'penanggung_jawab'], true)
            ? $sertifikasi->dosen?->user?->id
            : 2; // admin user_id

        if ($targetUserId) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $targetUserId,
                'komentar'         => 'Sertifikasi mendapatkan komentar baru: "' . Str::limit($request->isi_komentar, 50) . '"',
                'created_at'       => now(),
                'url'              => 'detail-sertifikasi/' . $sertifikasi->id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarSertifikasi($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarSertifikasi::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Komentar tidak ditemukan.'], 404);
        }

        $parent = Sertifikasi::find($komentar->sertifikasi_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['message' => 'Komentar berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  KOLABORATOR
     ═══════════════════════════════════════════════════════ */
    public function addKolaborasiSertifikasi(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id'       => 'required|exists:dosen,id',
            'sertifikasi_id' => 'required|exists:sertifikasis,id',
        ]);

        $sertifikasi = Sertifikasi::find($request->sertifikasi_id);
        if (!$sertifikasi) {
            return response()->json(['error' => 'Data sertifikasi tidak ditemukan.'], 404);
        }

        if ($auth->role !== 'admin' && (int) $sertifikasi->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorSertifikasi::where('sertifikasi_id', $request->sertifikasi_id)
            ->where('dosen_id', $request->dosen_id)
            ->first();

        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = KolaboratorSertifikasi::create([
            'sertifikasi_id' => $request->sertifikasi_id,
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
                'komentar'         => 'Anda ditambahkan sebagai kolaborator pada sertifikasi: ' . $sertifikasi->jenis_sertifikasi,
                'created_at'       => now(),
                'url'              => 'detail-sertifikasi/' . $sertifikasi->id,
            ]);
        }

        return response()->json(['message' => 'Kolaborator berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiSertifikasi($id)
    {
        $auth = Auth::user();
        $kol = KolaboratorSertifikasi::find($id);
        if (!$kol) {
            return response()->json(['error' => 'Kolaborator tidak ditemukan.'], 404);
        }

        $sertifikasi = Sertifikasi::find($kol->sertifikasi_id);
        if ($auth->role !== 'admin' && (int) ($sertifikasi?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kol->delete();
        return response()->json(['message' => 'Kolaborator berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  SEARCH & FILTER
     ═══════════════════════════════════════════════════════ */
    public function searchDataSertifikasi(Request $request)
    {
        $keyword = $request->keyword;
        $status  = $request->status;
        $tahun   = $request->tahun;
        $user    = Auth::user();

        $query = Sertifikasi::query();

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) return response()->json([]);
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('sertifikasi_id')
                          ->from('kolaborator_sertifikasis')
                          ->whereIn('dosen_id', $dosenIds);
                  });
            });
        } elseif ($user->role !== 'admin') {
            $dosenId = $user->dosen?->id;
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('sertifikasi_id')
                          ->from('kolaborator_sertifikasis')
                          ->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun_sertifikasi', $tahun);
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen',             'like', "%{$keyword}%")
                  ->orWhere('jenis_sertifikasi',      'like', "%{$keyword}%")
                  ->orWhere('no_registrasi_pendidik', 'like', "%{$keyword}%")
                  ->orWhere('no_sk',                  'like', "%{$keyword}%")
                  ->orWhere('tingkat_rekognisi',      'like', "%{$keyword}%")
                  ->orWhere('tahun_sertifikasi',      'like', "%{$keyword}%")
                  ->orWhere('status',                 'like', "%{$keyword}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    /* ═══════════════════════════════════════════════════════
     |  EXPORT EXCEL
     ═══════════════════════════════════════════════════════ */
    public function downloadDataSertifikasi()
    {
        return Excel::download(new SertifikasiExport, 'data-sertifikasi.xlsx');
    }

    /* ═══════════════════════════════════════════════════════
     |  HELPER UNGGAH BERKAS BUKTI
     ═══════════════════════════════════════════════════════ */
    private function simpanBerkasKeTabelFile($sertifikasiId, $file, $inputName): FileSertifikasi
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
        $targetDir     = 'storage/file/file-sertifikasi/' . $subfolder;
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

        return FileSertifikasi::create([
            'sertifikasi_id' => $sertifikasiId,
            'file_path'      => $filePath,
            'nama_file'      => $fileName,
            'tipe'           => $tipe,
            'size'           => (string)$fileSize,
        ]);
    }
}
