<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Publikasi;
use App\Models\Notifikasi;
use App\Models\DynamicFieldValue;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use App\Models\FilePublikasi;
use App\Models\KomentarPublikasi;
use Illuminate\Support\Facades\DB;
use App\Models\KolaboratorPublikasi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use App\Exports\PublikasiExport;
use Maatwebsite\Excel\Facades\Excel;

class PublikasiController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    public function viewPagePublikasi()
    {
        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $publikasi = Publikasi::all();
            $dosen = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds = Auth::user()->accessibleDosenIds();
            $publikasi = !empty($dosenIds) ? Publikasi::whereIn('dosen_id', $dosenIds)
                ->orWhereIn('id', function ($query) use ($dosenIds) {
                    $query->select('publikasi_id')
                        ->from('kolaborator_publikasi')
                        ->whereIn('dosen_id', $dosenIds);
                })
                ->get() : collect();
        } else {
            $dosenId = Auth::user()->dosen?->id;
            $publikasi = $dosenId ? Publikasi::where('dosen_id', $dosenId)
                ->orWhereIn('id', function ($query) use ($dosenId) {
                    $query->select('publikasi_id')
                        ->from('kolaborator_publikasi')
                        ->where('dosen_id', $dosenId);
                })
                ->get() : collect();
        }

        return view('dashboard.publikasi-dosen.publikasi', [
            'publikasi' => $publikasi,
            'dosen' => $dosen ?? [],
            'coreFields' => DynamicFormService::getCoreFieldsMap('publikasi'),
            'customFields' => DynamicFormService::getActiveCustomFields('publikasi'),
        ]);
    }

    public function detailDataPublikasi($id)
    {
        $publikasi = Publikasi::where('id', $id)->first();

        // Data sudah dihapus / tidak ada: jangan tampilkan halaman error
        if (!$publikasi) {
            return redirect('/home')->with('error', 'Data publikasi sudah dihapus atau tidak lagi tersedia.');
        }

        $filePublikasi = FilePublikasi::where('publikasi_id', $publikasi->id)->get();
        $komentarPublikasi = KomentarPublikasi::where('publikasi_id', $publikasi->id)->get();
        $dosen = Dosen::all();
        $kolaborator = KolaboratorPublikasi::where('publikasi_id', $publikasi->id)->get();

        if (!Auth::user()->canAccessSubmission($publikasi->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('publikasi');
        $activeCustomKeys = $customFields->pluck('field_key')->all();
        $customValues = DynamicFormService::getValuesForEntity($publikasi);
        $archivedCustomValues = $customValues
            ->reject(fn ($val, $key) => in_array($key, $activeCustomKeys, true))
            ->filter(fn ($val) => $val->displayValue() !== '-')
            ->values();

        return view('dashboard.publikasi-dosen.detail-publikasi', [
            'publikasi' => $publikasi,
            'filePublikasi' => $filePublikasi,
            'komentarPublikasi' => $komentarPublikasi,
            'dosen' => $dosen,
            'kolaborator' => $kolaborator,
            'coreFields' => DynamicFormService::getCoreFieldsMap('publikasi'),
            'customFields' => $customFields,
            'customValues' => $customValues,
            'archivedCustomValues' => $archivedCustomValues,
        ]);
    }

    public function updateDataPublikasi(Request $request)
    {
        $auth = Auth::user();
        $publikasi = $request->filled('id') ? Publikasi::find($request->id) : null;

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $isLegacyWithoutTingkat = $publikasi !== null
            && ($publikasi->tingkat_rekognisi === null || trim((string) $publikasi->tingkat_rekognisi) === '');

        $coreFields = DynamicFormService::getCoreFieldsMap('publikasi');
        $cfTingkat = $coreFields['tingkat_rekognisi'] ?? null;
        $allowedTingkat = (is_array($cfTingkat?->options) && count($cfTingkat->options) > 0)
            ? $cfTingkat->options
            : ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        if ($publikasi && !empty($publikasi->tingkat_rekognisi) && !in_array($publikasi->tingkat_rekognisi, $allowedTingkat, true)) {
            $allowedTingkat[] = $publikasi->tingkat_rekognisi;
        }

        $request->validate([
            'kontributor' => 'required|string',
            'judul' => 'required|string',
            'jenis' => 'required|string',
            'tingkat_rekognisi' => [
                ($isStatusVerificationOnly || $isLegacyWithoutTingkat) ? 'nullable' : 'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::in($allowedTingkat),
            ],
            'penerbit' => 'required|string',
            'tahun' => 'required|integer',
            'link_publikasi' => 'nullable|url|max:500',
            'status' => 'nullable|string',
        ], [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
            'link_publikasi.url' => 'Format Link Publikasi tidak valid. Gunakan URL lengkap (contoh: https://...).',
        ]);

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

        if (!$publikasi) {
            return response()->json(['error' => 'Data publikasi tidak ditemukan'], 404);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission(
            $request,
            'publikasi',
            $publikasi,
            $isStatusVerificationOnly
        );

        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($publikasi->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya publikasi berstatus Draft yang dapat diajukan.'], 400);
                }
                $publikasi->status = 'Diajukan';
                $publikasi->update();
                User::notifyVerifiers(
                    $publikasi->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    "Data publikasi dengan judul \"" . $publikasi->judul . "\" telah diajukan untuk diperiksa.",
                    'detail-publikasi/' . $publikasi->id
                );
                return response()->json(['message' => 'Data Publikasi berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi publikasi.'], 403);
            }

            if (!in_array($publikasi->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $publikasi->status . ' tidak dapat diedit.'], 403);
            }

            $publikasi->kontributor       = $request->kontributor;
            $publikasi->judul             = $request->judul;
            $publikasi->tahun             = $request->tahun;
            $publikasi->jenis             = $request->jenis;
            if ($request->filled('tingkat_rekognisi')) {
                $publikasi->tingkat_rekognisi = $request->tingkat_rekognisi;
            }
            if ($request->filled('penerbit')) {
                $publikasi->penerbit = $request->penerbit;
            }
            if ($request->has('link_publikasi')) {
                $publikasi->link_publikasi = $request->filled('link_publikasi') ? trim($request->link_publikasi) : null;
            }
            $publikasi->update();
            DynamicFormService::saveCustomValues($publikasi, $validatedCustom, 'publikasi');

            return response()->json(['message' => 'Data Publikasi berhasil diperbarui!'], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($publikasi->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $publikasi->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($publikasi, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $publikasi->kontributor = $request->kontributor;
            $publikasi->judul = $request->judul;
            $publikasi->tahun = $request->tahun;
            $publikasi->jenis = $request->jenis;
            if ($request->filled('tingkat_rekognisi')) {
                $publikasi->tingkat_rekognisi = $request->tingkat_rekognisi;
            }
            $publikasi->penerbit = $request->penerbit;
            if ($request->has('link_publikasi')) {
                $publikasi->link_publikasi = $request->filled('link_publikasi') ? trim($request->link_publikasi) : null;
            }
            if ($request->status) {
                $publikasi->status = $request->status;
            }
            $publikasi->update();
            DynamicFormService::saveCustomValues($publikasi, $validatedCustom, 'publikasi');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarPublikasi::class, 'publikasi_id', $publikasi->id, $alasanPenolakan, $auth);
            }
        });

        $user = $publikasi->dosen->user;

        $id = $request->id;
        $senderFoto = $userSend?->foto_profile ?? 'storage/images/profiles/profile.jpeg';
        $senderNama = $userSend?->nama_lengkap ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Verifikator');
        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $publikasi->dosen_id,
                $senderNama,
                $senderFoto,
                "Data publikasi dengan judul \"" . $request->judul . "\" telah diajukan untuk diperiksa.",
                'detail-publikasi/' . $id
            );
        } elseif ($request->status === 'Ditolak') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data publikasi anda dengan judul \"" . $request->judul . "\" telah ditolak silahkan cek kembali.",
                'created_at' => now(),
                'url' => 'detail-publikasi/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui') {
            Notifikasi::create([
                'nama_pengirim' => $senderNama,
                'profile_pengirim' => $senderFoto,
                'user_id' => $user->id,
                'komentar' => "Data publikasi anda dengan judul \"" . $request->judul . "\" telah disetujui cek detail publikasi.",
                'created_at' => now(),
                'url' => 'detail-publikasi/' . $id,
            ]);
        }
        return response()->json(['message' => 'Data Publikasi berhasil diperbarui!'], 200);
    }

    public function addDataPublikasi(Request $request)
    {
        $this->validasiBukti($request);
        $user = Auth::user();

        $coreFields = DynamicFormService::getCoreFieldsMap('publikasi');
        $cfTingkat = $coreFields['tingkat_rekognisi'] ?? null;
        $allowedTingkat = (is_array($cfTingkat?->options) && count($cfTingkat->options) > 0)
            ? $cfTingkat->options
            : ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        $linkField = $coreFields['link_publikasi'] ?? null;
        $linkRule = ($linkField && $linkField->is_active && $linkField->is_visible && $linkField->is_required)
            ? 'required|url|max:500'
            : 'nullable|url|max:500';
        $validationMessages = [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
            'link_publikasi.url' => 'Format Link Publikasi tidak valid. Gunakan URL lengkap (contoh: https://...).',
        ];

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'dosen_id' => 'required|exists:dosen,id',
                'nama_dosen' => 'required|string',
                'kontributor' => 'required|string',
                'judul' => 'required|string',
                'jenis' => 'required|string',
                'tingkat_rekognisi' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'penerbit' => 'required|string',
                'tahun' => 'required|integer',
                'link_publikasi' => $linkRule,
                'status' => 'nullable|string',
            ], $validationMessages);

            $dosenId = $request->dosen_id;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'kontributor' => 'required|string',
                'judul' => 'required|string',
                'jenis' => 'required|string',
                'tingkat_rekognisi' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'penerbit' => 'required|string',
                'tahun' => 'required|integer',
                'link_publikasi' => $linkRule,
                'status' => 'nullable|string',
            ], $validationMessages);

            $dosen = $user->dosen;

            if (!$dosen) {
                return response()->json(['error' => 'Gagal: Profil dosen belum lengkap. Silakan lengkapi profil terlebih dahulu.'], 400);
            }

            $dosenId = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'publikasi', null, false);

        $publikasi = new Publikasi();
        $publikasi->dosen_id = $dosenId;
        $publikasi->nama_dosen = $namaDosen;
        $publikasi->kontributor = $request->kontributor;
        $publikasi->judul = $request->judul;
        $publikasi->tahun = $request->tahun;
        $publikasi->jenis = $request->jenis;
        if ($request->filled('tingkat_rekognisi')) {
            $publikasi->tingkat_rekognisi = $request->tingkat_rekognisi;
        }
        $publikasi->penerbit = $request->penerbit;
        $publikasi->link_publikasi = $request->filled('link_publikasi') ? trim($request->link_publikasi) : null;
        $publikasi->status = ($user->role === 'admin' && $request->filled('status')) ? $request->status : 'Draft';
        $publikasi->created_by = $user->id;
        $publikasi->save();
        DynamicFormService::saveCustomValues($publikasi, $validatedCustom, 'publikasi');
        $this->simpanBukti($request, \App\Models\FilePublikasi::class, 'publikasi_id', $publikasi->id, 'file-publikasi');

        return response()->json(['message' => 'Data Publikasi berhasil ditambahkan!'], 200);
    }

    public function searchDataPublikasi(Request $request)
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
        $query = Publikasi::query();

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) {
                return response()->json([]);
            }
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('publikasi_id')->from('kolaborator_publikasi')->whereIn('dosen_id', $dosenIds);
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
                      $sub->select('publikasi_id')->from('kolaborator_publikasi')->where('dosen_id', $dosenId);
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
                    ->orWhere('kontributor', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('judul', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('jenis', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('tingkat_rekognisi', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('penerbit', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('tahun', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('status', 'LIKE', '%' . $keyword . '%');
            });
        }

        return response()->json($query->get());
    }

    public function downloadDataPublikasi()
    {
        return Excel::download(new PublikasiExport, 'data_publikasi.xlsx');
    }

    public function deleteDataPublikasi($id)
    {
        $auth = Auth::user();

        try {
            DB::beginTransaction();

            $publikasi = Publikasi::find($id);
            if (!$publikasi) {
                DB::rollBack();
                return response()->json(['message' => 'Data publikasi tidak ditemukan.'], 404);
            }

            if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$publikasi->dosen_id !== (int)($auth->dosen?->id)) {
                DB::rollBack();
                return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
            }
            KolaboratorPublikasi::where('publikasi_id', $id)->delete();
            KomentarPublikasi::where('publikasi_id', $id)->delete();
            DynamicFieldValue::where('entity_type', Publikasi::class)->where('entity_id', $id)->delete();
            Publikasi::where('id', $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data publikasi berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data publikasi: ' . $e->getMessage(), [
                'publikasi_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data publikasi. Silakan coba lagi.'], 500);
        }
    }

    public function uploadFilePublikasi(Request $request)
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
        $targetDir = 'storage/file/file-publikasi/' . $subfolder;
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

        $filePublikasi = FilePublikasi::create([
            'publikasi_id' => $request->publikasi_id,
            'file_path' => $filePath,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => $fileSize,
            'uploaded_at' => now(),
        ]);

        return response()->json(['success' => 'File publikasi berhasil diunggah.'], 200);
    }

    function deleteFilePublikasi($id)
    {
        $file_publikasi = FilePublikasi::find($id);
        $filePath = public_path($file_publikasi->file_path);
        if ($file_publikasi) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $file_publikasi->delete();
        }
        return response()->json(['success' => 'File publikasi berhasil dihapus.'], 200);
    }

    public function downloadFilePublikasi($id)
    {
        $file_publikasi = FilePublikasi::findOrFail($id);

        $filePath = public_path($file_publikasi->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        } else {
            return response()->json(['error' => 'File tidak ditemukan.'], 404);
        }
    }

    public function addKomentarPublikasi(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string',
            'publikasi_id' => 'required|string',
        ]);

        $auth = Auth::user();
        $publikasi = Publikasi::find($request->publikasi_id);
        if (!$publikasi) {
            return response()->json(['error' => 'Data publikasi tidak ditemukan'], 404);
        }

        if (!$auth->canVerifyDosenId($publikasi->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $user = $publikasi->dosen?->user;
        $publikasi_id = $request->publikasi_id;
        $isi_komentar = $request->isi_komentar;

        $db_komentar = new KomentarPublikasi();
        $db_komentar->foto_profile = $senderProfile;
        $db_komentar->nama_lengkap = $senderName;
        $db_komentar->publikasi_id = $publikasi_id;
        $db_komentar->komentar = $request->isi_komentar;
        $db_komentar->save();

        if ($user) {
            Notifikasi::create([
                'nama_pengirim' => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id' => $user->id,
                'komentar' => "Publikasi anda telah mendapatkan komentar  \"" . $isi_komentar . "\" silahkan cek detail publikasi.",
                'created_at' => now(),
                'url' => 'detail-publikasi/' . $publikasi_id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarPublikasi($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarPublikasi::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $parent = Publikasi::find($komentar->publikasi_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['success' => 'Data komentar publikasi berhasil dihapus.'], 200);
    }

    public function addKolaborasiPublikasi(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id' => 'required|exists:dosen,id',
            'publikasi_id' => 'required|exists:publikasi,id',
        ]);

        $dosen_id = $request->dosen_id;
        $publikasi_id = $request->publikasi_id;

        $publikasi = Publikasi::find($request->publikasi_id);
        if (!$publikasi) {
            return response()->json(['error' => 'Data publikasi tidak ditemukan'], 404);
        }

        if ($auth->role !== 'admin' && (int) $publikasi->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $exists = KolaboratorPublikasi::where('publikasi_id', $publikasi_id)
            ->where('dosen_id', $dosen_id)
            ->exists();
        if ($exists) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 422);
        }

        $kolaborator = new KolaboratorPublikasi();
        $kolaborator->dosen_id = $dosen_id;
        $kolaborator->publikasi_id = $publikasi_id;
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
                'komentar' => "Anda telah ditambahkan sebagai kolaborator publikasi \"" . $publikasi->judul . "\" silahkan cek detail publikasi.",
                'created_at' => now(),
                'url' => 'detail-publikasi/' . $publikasi_id,
            ]);
        }

        return response()->json(['message' => 'Kolaborasi berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiPublikasi($id)
    {
        $auth = Auth::user();
        $kolaborator = KolaboratorPublikasi::find($id);
        if (!$kolaborator) {
            return response()->json(['error' => 'Data tidak ditemukan atau gagal dihapus.'], 404);
        }

        $publikasi = Publikasi::find($kolaborator->publikasi_id);
        if ($auth->role !== 'admin' && (int) ($publikasi?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kolaborator->delete();
        return response()->json(['success' => 'Data kolaborator publikasi berhasil dihapus.'], 200);
    }
}