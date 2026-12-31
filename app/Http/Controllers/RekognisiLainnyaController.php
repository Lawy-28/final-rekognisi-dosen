<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\User;
use App\Models\Notifikasi;
use App\Models\RekognisiLainnya;
use App\Models\KomentarRekognisiLainnya;
use App\Models\KolaboratorRekognisiLainnya;
use App\Models\Rekognisi;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exports\RekognisiLainnyaExport;
use Maatwebsite\Excel\Facades\Excel;

class RekognisiLainnyaController extends Controller
{
    /* ═══════════════════════════════════════════════════════
     |  INDEX — Daftar Rekognisi Lainnya
     ═══════════════════════════════════════════════════════ */
    public function index()
    {
        $dosen = [];

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $rekognisiLainnya = RekognisiLainnya::orderByDesc('created_at')->get();
            $dosen            = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds         = Auth::user()->accessibleDosenIds();
            $rekognisiLainnya = !empty($dosenIds)
                ? RekognisiLainnya::where(function ($q) use ($dosenIds) {
                    $q->whereIn('dosen_id', $dosenIds)
                      ->orWhereIn('id', function ($sub) use ($dosenIds) {
                          $sub->select('rekognisi_lainnya_id')->from('kolaborator_rekognisi_lainnyas')->whereIn('dosen_id', $dosenIds)->where('claim_status', '!=', 'rejected');
                      });
                })->orderByDesc('created_at')->get()
                : collect();
        } else {
            $dosenId          = Auth::user()->dosen?->id;
            $rekognisiLainnya = $dosenId
                ? RekognisiLainnya::where(function ($q) use ($dosenId) {
                    $q->where('dosen_id', $dosenId)
                      ->orWhereIn('id', function ($sub) use ($dosenId) {
                          $sub->select('rekognisi_lainnya_id')->from('kolaborator_rekognisi_lainnyas')->where('dosen_id', $dosenId)->where('claim_status', '!=', 'rejected');
                      });
                })->orderByDesc('created_at')->get()
                : collect();
        }

        return view('dashboard.rekognisi lainnya-dosen.rekognisi-lainnya', [
            'rekognisiLainnya' => $rekognisiLainnya,
            'dosen'            => $dosen,
            'coreFields'       => DynamicFormService::getCoreFieldsMap('rekognisi_lainnya'),
            'customFields'     => DynamicFormService::getActiveCustomFields('rekognisi_lainnya'),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  SHOW — Detail
     ═══════════════════════════════════════════════════════ */
    public function show($id)
    {
        $rekognisiLainnya = RekognisiLainnya::with('dosen')->find($id);
        if (!$rekognisiLainnya) {
            return redirect('/home')->with('error', 'Data rekognisi sudah dihapus atau tidak lagi tersedia.');
        }

        $komentar = KomentarRekognisiLainnya::with('user:id,role')
            ->where('rekognisi_lainnya_id', $id)
            ->orderBy('created_at')
            ->get();

        $kolaborator = KolaboratorRekognisiLainnya::where('rekognisi_lainnya_id', $id)
            ->join('dosen', 'kolaborator_rekognisi_lainnyas.dosen_id', '=', 'dosen.id')
            ->select('kolaborator_rekognisi_lainnyas.*', 'dosen.nama_lengkap', 'dosen.foto_profile')
            ->get();

        $kolaboratorIds = $kolaborator->pluck('dosen_id')->all();

        if (!Auth::user()->canAccessSubmission($rekognisiLainnya->dosen_id, $kolaboratorIds)) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $dosen = Dosen::all();
        $customFields = DynamicFormService::getActiveCustomFields('rekognisi_lainnya');

        return view('dashboard.rekognisi lainnya-dosen.detail-rekognisi-lainnya', [
            'rekognisiLainnya'     => $rekognisiLainnya,
            'komentar'             => $komentar,
            'kolaborator'          => $kolaborator,
            'dosen'                => $dosen,
            'canDeleteBukti'       => $this->canDeleteBukti(Auth::user(), $rekognisiLainnya, $kolaboratorIds),
            'coreFields'           => DynamicFormService::getCoreFieldsMap('rekognisi_lainnya'),
            'customFields'         => $customFields,
            'customValues'         => DynamicFormService::getValuesForEntity($rekognisiLainnya),
            'archivedCustomValues' => DynamicFormService::getArchivedValuesForEntity($rekognisiLainnya, $customFields),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  STORE — Simpan data baru
     ═══════════════════════════════════════════════════════ */
    public function store(Request $request)
    {
        $user = Auth::user();

        $allowedTingkatCreate = ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        $messages = array_merge($this->pesanValidasiBukti(), [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]);

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'dosen_id'                => 'required|exists:dosen,id',
                'nama_dosen'              => 'nullable|string',
                'judul_rekognisi'         => 'required|string',
                'tahun_rekognisi'         => self::RULE_TAHUN_REQUIRED,
                'tingkat_rekognisi'       => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkatCreate)],
                'penyelenggara_rekognisi' => 'nullable|string|max:255',
                'bukti_rekognisi'         => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $messages);
            $dosen     = Dosen::findOrFail($request->dosen_id);
            $dosenId   = $dosen->id;
            $namaDosen = $dosen->nama_lengkap;

        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'judul_rekognisi'         => 'required|string',
                'tahun_rekognisi'         => self::RULE_TAHUN_REQUIRED,
                'tingkat_rekognisi'       => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkatCreate)],
                'penyelenggara_rekognisi' => 'nullable|string|max:255',
                'bukti_rekognisi'         => self::RULE_FILE_BUKTI_OPTIONAL,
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

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'rekognisi_lainnya', null, false);

        $buktiPath = null;
        if ($request->hasFile('bukti_rekognisi')) {
            $buktiPath = $this->simpanBukti($request->file('bukti_rekognisi'));
        }

        $data = RekognisiLainnya::create([
            'dosen_id'                => $dosenId,
            'nama_dosen'              => $namaDosen,
            'judul_rekognisi'         => $request->judul_rekognisi,
            'tahun_rekognisi'         => $request->tahun_rekognisi,
            'tingkat_rekognisi'       => $request->tingkat_rekognisi,
            'penyelenggara_rekognisi' => $request->penyelenggara_rekognisi,
            'bukti_rekognisi'         => $buktiPath,
            'status'                  => 'Draft',
            'created_by'              => $user->id,
        ]);
        DynamicFormService::saveCustomValues($data, $validatedCustom, 'rekognisi_lainnya');

        // Sinkronisasi ke tabel utama rekognisi agar tampil di Rekognisi Dosen
        Rekognisi::create([
            'dosen_id'         => $dosenId,
            'nama_dosen'       => $namaDosen,
            'bentuk_rekognisi' => $request->judul_rekognisi,
            'kategori'         => 'Rekognisi Lainnya',
            'tahun'            => $request->tahun_rekognisi,
            'penyelenggara'    => $request->penyelenggara_rekognisi,
            'tingkat'          => $request->tingkat_rekognisi,
            'status'           => 'Draft',
            'created_by'       => $user->id,
        ]);

        if ($user->role === 'tendik') {
            \App\Services\SecurityAuditService::logTendikInput($request, $user, 'Rekognisi Lainnya', $dosenId, $data->id);
        }

        return response()->json(['message' => 'Data Rekognisi Lainnya berhasil ditambahkan!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPDATE — Ubah data & status
     ═══════════════════════════════════════════════════════ */
    public function update(Request $request, $id)
    {
        $data   = RekognisiLainnya::findOrFail($id);
        $auth   = Auth::user();

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $isLegacyWithoutTingkat = $data->tingkat_rekognisi === null || trim((string) $data->tingkat_rekognisi) === '';

        $allowedTingkat = ['Internasional', 'Nasional', 'Regional', 'Lokal', 'Wilayah'];
        if (!empty($data->tingkat_rekognisi) && !in_array($data->tingkat_rekognisi, $allowedTingkat, true)) {
            $allowedTingkat[] = $data->tingkat_rekognisi;
        }

        $request->validate([
            'judul_rekognisi'         => 'required|string',
            'tahun_rekognisi'         => self::RULE_TAHUN_REQUIRED,
            'tingkat_rekognisi'       => [
                ($isStatusVerificationOnly || $isLegacyWithoutTingkat) ? 'nullable' : 'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::in($allowedTingkat),
            ],
            'penyelenggara_rekognisi' => 'nullable|string|max:255',
            'status'                  => 'required|string',
            'bukti_rekognisi'         => self::RULE_FILE_BUKTI_OPTIONAL,
        ], array_merge($this->pesanValidasiBukti(), [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]));

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'rekognisi_lainnya', $data, $isStatusVerificationOnly);

        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($data->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya data dengan status draft yang dapat diajukan.'], 400);
                }
                $data->update(['status' => 'Diajukan']);
                Rekognisi::where('kategori', 'Rekognisi Lainnya')
                    ->where('dosen_id', $data->dosen_id)
                    ->where('bentuk_rekognisi', $data->judul_rekognisi)
                    ->update(['status' => 'Diajukan']);
                User::notifyVerifiers(
                    $data->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    'Data rekognisi lainnya telah diajukan untuk diperiksa.',
                    'rekognisi-lainnya/' . $data->id
                );
                return response()->json(['message' => 'Data rekognisi lainnya telah diajukan!', 'data' => $data], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi data rekognisi lainnya.'], 403);
            }

            if (!in_array($data->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $data->status . ' tidak dapat diedit.'], 403);
            }

            $oldJudul = $data->judul_rekognisi;
            $fields = [
                'judul_rekognisi'         => $request->judul_rekognisi,
                'tahun_rekognisi'         => $request->tahun_rekognisi,
                'tingkat_rekognisi'       => $request->tingkat_rekognisi,
                'penyelenggara_rekognisi' => $request->penyelenggara_rekognisi,
            ];

            if ($request->hasFile('bukti_rekognisi')) {
                if ($data->bukti_rekognisi && Storage::disk('public')->exists($data->bukti_rekognisi)) {
                    Storage::disk('public')->delete($data->bukti_rekognisi);
                }
                $fields['bukti_rekognisi'] = $this->simpanBukti($request->file('bukti_rekognisi'));
            }

            $data->update($fields);
            DynamicFormService::saveCustomValues($data, $validatedCustom, 'rekognisi_lainnya');

            Rekognisi::where('kategori', 'Rekognisi Lainnya')
                ->where('dosen_id', $data->dosen_id)
                ->where(function ($q) use ($oldJudul, $request) {
                    $q->where('bentuk_rekognisi', $oldJudul)
                      ->orWhere('bentuk_rekognisi', $request->judul_rekognisi);
                })
                ->update([
                    'bentuk_rekognisi' => $request->judul_rekognisi,
                    'tahun'            => $request->tahun_rekognisi,
                    'penyelenggara'    => $request->penyelenggara_rekognisi,
                    'tingkat'          => $request->tingkat_rekognisi,
                ]);

            return response()->json(['message' => 'Data rekognisi lainnya berhasil diperbarui!', 'data' => $data], 200);
        }

        if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
            if (!$auth->canVerifyDosenId($data->dosen_id)) {
                return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
            }
        } elseif ($auth->role !== 'admin' && (int) ($auth->dosen?->id) !== (int) $data->dosen_id) {
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.'], 403);
        }

        $alasanPenolakan = null;
        if ($request->status === 'Ditolak') {
            $alasanPenolakan = $this->validasiAlasanPenolakan($request);
        }

        $oldJudul = $data->judul_rekognisi;
        $fields = [
            'judul_rekognisi'         => $request->judul_rekognisi,
            'tahun_rekognisi'         => $request->tahun_rekognisi,
            'tingkat_rekognisi'       => $request->tingkat_rekognisi,
            'penyelenggara_rekognisi' => $request->penyelenggara_rekognisi,
            'status'                  => $request->status,
        ];

        if ($request->hasFile('bukti_rekognisi')) {
            if ($data->bukti_rekognisi && Storage::disk('public')->exists($data->bukti_rekognisi)) {
                Storage::disk('public')->delete($data->bukti_rekognisi);
            }
            $fields['bukti_rekognisi'] = $this->simpanBukti($request->file('bukti_rekognisi'));
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $fields, $validatedCustom, $alasanPenolakan, $auth) {
            $data->update($fields);
            DynamicFormService::saveCustomValues($data, $validatedCustom, 'rekognisi_lainnya');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarRekognisiLainnya::class, 'rekognisi_lainnya_id', $data->id, $alasanPenolakan, $auth);
            }
        });

        // Sinkronisasi update ke tabel utama rekognisi
        Rekognisi::where('kategori', 'Rekognisi Lainnya')
            ->where('dosen_id', $data->dosen_id)
            ->where(function ($q) use ($oldJudul, $request) {
                $q->where('bentuk_rekognisi', $oldJudul)
                  ->orWhere('bentuk_rekognisi', $request->judul_rekognisi);
            })
            ->update([
                'bentuk_rekognisi' => $request->judul_rekognisi,
                'tahun'            => $request->tahun_rekognisi,
                'penyelenggara'    => $request->penyelenggara_rekognisi,
                'tingkat'          => $request->tingkat_rekognisi,
                'status'           => $request->status,
            ]);

        // ── Kirim Notifikasi Status ──
        $auth          = Auth::user();
        $senderName    = $auth->displayName();
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $dosenUser = $data->dosen?->user;

        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $data->dosen_id,
                $senderName,
                $senderProfile,
                'Data rekognisi lainnya telah diajukan untuk diperiksa.',
                'rekognisi-lainnya/' . $id
            );
        } elseif ($request->status === 'Ditolak' && $dosenUser) {
            // Notifikasi ke Dosen bahwa rekognisi ditolak
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosenUser->id,
                'komentar'         => 'Data rekognisi lainnya anda telah ditolak silahkan cek kembali.',
                'created_at'       => now(),
                'url'              => 'rekognisi-lainnya/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui' && $dosenUser) {
            // Notifikasi ke Dosen bahwa rekognisi disetujui
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosenUser->id,
                'komentar'         => 'Data rekognisi lainnya anda telah disetujui cek detail rekognisi lainnya.',
                'created_at'       => now(),
                'url'              => 'rekognisi-lainnya/' . $id,
            ]);
        }

        return response()->json(['message' => 'Data berhasil diubah!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPLOAD BUKTI — Unggah file bukti tanpa mengubah status/data utama
     ═══════════════════════════════════════════════════════ */
    public function uploadBukti(Request $request, $id)
    {
        $auth = Auth::user();
        $data = RekognisiLainnya::find($id);

        if (!$data) {
            return response()->json(['message' => 'Data rekognisi lainnya tidak ditemukan.'], 404);
        }

        if (!$this->canDeleteBukti($auth, $data)) {
            \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['owner', 'collaborator', 'admin', 'tendik', 'penanggung_jawab_prodi']);
            return response()->json(['message' => 'Anda tidak memiliki izin untuk mengunggah bukti rekognisi ini.'], 403);
        }

        $request->validate([
            'bukti_rekognisi' => self::RULE_FILE_BUKTI_REQUIRED,
        ], $this->pesanValidasiBukti());

        $oldPath = $data->bukti_rekognisi;
        $newPath = $this->simpanBukti($request->file('bukti_rekognisi'));

        DB::beginTransaction();
        try {
            $data->bukti_rekognisi = $newPath;
            $data->save();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($newPath && Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }
            Log::error('Gagal menyimpan metadata bukti rekognisi lainnya: ' . $e->getMessage(), [
                'rekognisi_lainnya_id' => $id,
                'user_id' => $auth?->id,
            ]);

            return response()->json(['message' => 'Terjadi kesalahan saat mengunggah bukti rekognisi.'], 500);
        }

        if ($oldPath && $oldPath !== $newPath) {
            try {
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal menghapus file bukti lama rekognisi lainnya: ' . $e->getMessage(), [
                    'rekognisi_lainnya_id' => $id,
                    'file_path' => $oldPath,
                    'user_id' => $auth?->id,
                ]);
            }
        }

        return response()->json([
            'message' => 'Bukti rekognisi berhasil diunggah!',
            'bukti_rekognisi' => $newPath,
        ], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  DELETE BUKTI — Hapus file bukti tanpa menghapus data utama
     ═══════════════════════════════════════════════════════ */
    private function canDeleteBukti(User $auth, RekognisiLainnya $data, ?array $kolaboratorIds = null): bool
    {
        if ($kolaboratorIds === null) {
            $kolaboratorIds = KolaboratorRekognisiLainnya::where('rekognisi_lainnya_id', $data->id)
                ->pluck('dosen_id')
                ->all();
        }

        return $auth->canAccessSubmission($data->dosen_id, $kolaboratorIds);
    }

    public function deleteBukti($id)
    {
        $auth = Auth::user();
        $data = RekognisiLainnya::find($id);

        if (!$data) {
            return response()->json(['message' => 'Data rekognisi lainnya tidak ditemukan.'], 404);
        }

        if (!$this->canDeleteBukti($auth, $data)) {
            \App\Services\SecurityAuditService::logAccessDenied(request(), $auth, ['owner', 'collaborator', 'admin', 'tendik', 'penanggung_jawab_prodi']);
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus bukti rekognisi ini.'], 403);
        }

        $buktiPath = $data->bukti_rekognisi;
        if (!$buktiPath) {
            return response()->json(['message' => 'Bukti rekognisi tidak ditemukan.'], 404);
        }

        DB::beginTransaction();
        try {
            $data->bukti_rekognisi = null;
            $data->save();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menghapus metadata bukti rekognisi lainnya: ' . $e->getMessage(), [
                'rekognisi_lainnya_id' => $id,
                'user_id' => $auth?->id,
            ]);

            return response()->json(['message' => 'Terjadi kesalahan saat menghapus bukti rekognisi.'], 500);
        }

        try {
            if (Storage::disk('public')->exists($buktiPath)) {
                Storage::disk('public')->delete($buktiPath);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menghapus file fisik bukti rekognisi lainnya: ' . $e->getMessage(), [
                'rekognisi_lainnya_id' => $id,
                'file_path' => $buktiPath,
                'user_id' => $auth?->id,
            ]);
        }

        return response()->json(['message' => 'Bukti rekognisi berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  DESTROY — Hapus data
     ═══════════════════════════════════════════════════════ */
    public function destroy($id)
    {
        $auth = Auth::user();
        $data = RekognisiLainnya::findOrFail($id);

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$data->dosen_id !== (int)($auth->dosen?->id)) {
            \App\Services\SecurityAuditService::logAccessDenied(request(), $auth, ['owner']);
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data rekognisi ini.'], 403);
        }

        $buktiPath = $data->bukti_rekognisi;

        DB::beginTransaction();
        try {
            // Hapus notifikasi terkait
            Notifikasi::where('url', 'rekognisi-lainnya/' . $id)->delete();

            // Hapus sinkronisasi dari tabel utama rekognisi
            Rekognisi::where('kategori', 'Rekognisi Lainnya')
                ->where('dosen_id', $data->dosen_id)
                ->where('bentuk_rekognisi', $data->judul_rekognisi)
                ->delete();

            $data->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menghapus data Rekognisi Lainnya: ' . $e->getMessage(), [
                'rekognisi_lainnya_id' => $id,
            ]);
            return response()->json(['message' => 'Gagal menghapus data rekognisi. Silakan coba lagi.'], 500);
        }

        if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
            if (!Storage::disk('public')->delete($buktiPath)) {
                Log::warning('Data Rekognisi Lainnya terhapus, namun file bukti gagal dihapus dari storage.', [
                    'rekognisi_lainnya_id' => $id,
                    'bukti_path' => $buktiPath,
                ]);
            }
        }

        return response()->json(['message' => 'Data berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  SEARCH
     ═══════════════════════════════════════════════════════ */
    public function search(Request $request)
    {
        $keyword = $request->keyword;
        $status  = $request->status;
        $tahun   = $request->tahun;
        $tingkat = trim((string) ($request->get('tingkat') ?? $request->get('level') ?? ''));
        $user    = Auth::user();
        $query   = RekognisiLainnya::query();

        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak']) && empty($status)) {
            $status  = $keyword;
            $keyword = null;
        } elseif (\App\Support\YearOptions::isYearKeyword($keyword) && empty($tahun)) {
            $tahun   = $keyword;
            $keyword = null;
        }

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) return response()->json([]);
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('rekognisi_lainnya_id')->from('kolaborator_rekognisi_lainnyas')->whereIn('dosen_id', $dosenIds)->where('claim_status', '!=', 'rejected');
                  });
            });
        } elseif (!in_array($user->role, ['admin', 'tendik'], true)) {
            $dosenId = $user->dosen?->id;
            if (!$dosenId) return response()->json([]);
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('rekognisi_lainnya_id')->from('kolaborator_rekognisi_lainnyas')->where('dosen_id', $dosenId)->where('claim_status', '!=', 'rejected');
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun_rekognisi', $tahun);
        }

        if ($tingkat !== '' && strcasecmp($tingkat, 'Semua') !== 0) {
            $lowerTingkat = strtolower($tingkat);
            if (in_array($lowerTingkat, ['regional', 'wilayah'], true)) {
                $query->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(tingkat_rekognisi))'), ['regional', 'wilayah']);
            } else {
                $query->whereRaw('LOWER(TRIM(tingkat_rekognisi)) = ?', [$lowerTingkat]);
            }
        }

        if ($keyword !== null && trim($keyword) !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen',              'like', "%{$keyword}%")
                  ->orWhere('judul_rekognisi',        'like', "%{$keyword}%")
                  ->orWhere('tingkat_rekognisi',      'like', "%{$keyword}%")
                  ->orWhere('penyelenggara_rekognisi','like', "%{$keyword}%")
                  ->orWhere('tahun_rekognisi',        'like', "%{$keyword}%")
                  ->orWhere('status',                 'like', "%{$keyword}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    /* ═══════════════════════════════════════════════════════
     |  KOMENTAR
     ═══════════════════════════════════════════════════════ */
    public function addKomentar(Request $request, $id)
    {
        $request->validate(['komentar' => 'required|string']);

        $user      = Auth::user();
        $rekognisi = RekognisiLainnya::with('dosen.user')->findOrFail($id);

        if (!$user->canVerifyDosenId($rekognisi->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName    = $user->displayName();
        $senderProfile = ($user->role === 'admin' ? $user->admin?->foto_profile : $user->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        KomentarRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $id,
            'user_id'              => $user->id,
            'komentar'             => $request->komentar,
            'nama_lengkap'         => $senderName,
            'foto_profile'         => $senderProfile,
        ]);

        // Notifikasi komentar
        if ($rekognisi->dosen?->user) {
            $targetUserId = in_array($user->role, ['admin', 'penanggung_jawab'], true)
                ? $rekognisi->dosen->user->id
                : (User::where('role', 'admin')->first()?->id ?? 2);

            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $targetUserId,
                'komentar'         => 'Rekognisi lainnya Anda mendapatkan komentar: "' . Str::limit($request->komentar, 50) . '"',
                'created_at'       => now(),
                'url'              => 'rekognisi-lainnya/' . $id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentar($komentarId)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarRekognisiLainnya::findOrFail($komentarId);
        $parent = RekognisiLainnya::find($komentar->rekognisi_lainnya_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();

        return response()->json(['message' => 'Komentar berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  KOLABORASI
     ═══════════════════════════════════════════════════════ */
    public function addKolaborasi(Request $request, $id)
    {
        $auth = Auth::user();
        $rekognisiLainnya = RekognisiLainnya::findOrFail($id);

        if ($auth->role !== 'admin' && (int) $rekognisiLainnya->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $request->validate(['dosen_id' => 'required|exists:dosen,id']);

        // Cegah duplikat
        $sudahAda = KolaboratorRekognisiLainnya::where('rekognisi_lainnya_id', $id)
            ->where('dosen_id', $request->dosen_id)
            ->exists();

        if ($sudahAda) {
            return response()->json(['message' => 'Dosen sudah menjadi kolaborator.'], 409);
        }

        KolaboratorRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $id,
            'dosen_id'             => $request->dosen_id,
            'claim_status'         => \App\Services\KolaboratorClaimService::STATUS_PENDING,
        ]);

        $dosenTarget = Dosen::find($request->dosen_id);
        if ($dosenTarget) {
            \App\Services\KolaboratorClaimService::notifyInvited($auth, $dosenTarget, 'rekognisi_lainnya', $rekognisiLainnya);
        }

        return response()->json(['message' => 'Kolaborator berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasi($kolaborasiId)
    {
        $auth = Auth::user();
        $kol = KolaboratorRekognisiLainnya::findOrFail($kolaborasiId);
        $rekognisiLainnya = RekognisiLainnya::find($kol->rekognisi_lainnya_id);

        if ($auth->role !== 'admin' && (int) ($rekognisiLainnya?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kol->delete();

        return response()->json(['message' => 'Kolaborator berhasil dihapus!'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  EXPORT EXCEL
     ═══════════════════════════════════════════════════════ */
    public function exportExcel()
    {
        return Excel::download(new RekognisiLainnyaExport, 'data-rekognisi-lainnya.xlsx');
    }

    /**
     * Simpan file bukti dengan nama asli. Dimasukkan ke subfolder unik
     * agar file dengan nama sama dari pengguna lain tidak saling menimpa.
     */
    private function simpanBukti(\Illuminate\Http\UploadedFile $file): string
    {
        $nama = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $nama = preg_replace('/[^\w\-. ()]/u', '_', $nama);

        return $file->storeAs('bukti_rekognisi_lainnya/' . uniqid(), $nama, 'public');
    }
}
