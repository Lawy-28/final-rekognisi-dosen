<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\User;
use App\Models\Notifikasi;
use App\Models\VisitingLecture;
use App\Models\FileVisitingLecture;
use App\Models\KomentarVisitingLecture;
use App\Models\KolaboratorVisitingLecture;
use App\Models\Rekognisi;
use App\Services\DynamicFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exports\VisitingLectureExport;
use Maatwebsite\Excel\Facades\Excel;

class VisitingLectureController extends Controller
{
    use \App\Http\Controllers\Concerns\MenyimpanBukti;

    /* ═══════════════════════════════════════════════════════
     |  INDEX — Daftar Visiting Lecture
     ═══════════════════════════════════════════════════════ */
    public function index()
    {
        $dosen = [];

        if (in_array(Auth::user()->role, ['admin', 'tendik'], true)) {
            $visitingLecture = VisitingLecture::orderByDesc('created_at')->get();
            $dosen           = Dosen::all();
        } elseif (Auth::user()->role === 'penanggung_jawab') {
            $dosenIds        = Auth::user()->accessibleDosenIds();
            $visitingLecture = !empty($dosenIds)
                ? VisitingLecture::whereIn('dosen_id', $dosenIds)
                    ->orWhereIn('id', function ($query) use ($dosenIds) {
                        $query->select('visiting_lecture_id')
                            ->from('kolaborator_visiting_lectures')
                            ->whereIn('dosen_id', $dosenIds);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        } else {
            $dosenId         = Auth::user()->dosen?->id;
            $visitingLecture = $dosenId
                ? VisitingLecture::where('dosen_id', $dosenId)
                    ->orWhereIn('id', function ($query) use ($dosenId) {
                        $query->select('visiting_lecture_id')
                            ->from('kolaborator_visiting_lectures')
                            ->where('dosen_id', $dosenId);
                    })
                    ->orderByDesc('created_at')
                    ->get()
                : collect();
        }

        return view('dashboard.visiting-lecture-dosen.visiting-lecture', [
            'visitingLecture' => $visitingLecture,
            'dosen'           => $dosen,
            'coreFields'      => DynamicFormService::getCoreFieldsMap('visiting_lectures'),
            'customFields'    => DynamicFormService::getActiveCustomFields('visiting_lectures'),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  DETAIL — Detail Visiting Lecture
     ═══════════════════════════════════════════════════════ */
    public function detailDataVisitingLecture($id)
    {
        $visitingLecture = VisitingLecture::where('id', $id)->first();

        if (!$visitingLecture) {
            return redirect('/home')->with('error', 'Data visiting lecture sudah dihapus atau tidak lagi tersedia.');
        }

        $fileVisitingLecture     = FileVisitingLecture::where('visiting_lecture_id', $visitingLecture->id)->get();
        $komentarVisitingLecture = KomentarVisitingLecture::where('visiting_lecture_id', $visitingLecture->id)->get();
        $kolaborator             = KolaboratorVisitingLecture::with('dosen')->where('visiting_lecture_id', $visitingLecture->id)->get();
        $dosen                   = Dosen::all();

        if (!Auth::user()->canAccessSubmission($visitingLecture->dosen_id, $kolaborator->pluck('dosen_id')->all())) {
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses pengajuan dari program studi lain.');
        }

        $customFields = DynamicFormService::getActiveCustomFields('visiting_lectures');

        return view('dashboard.visiting-lecture-dosen.detail-visiting-lecture', [
            'visitingLecture'         => $visitingLecture,
            'fileVisitingLecture'     => $fileVisitingLecture,
            'komentarVisitingLecture' => $komentarVisitingLecture,
            'kolaborator'             => $kolaborator,
            'dosen'                   => $dosen,
            'coreFields'              => DynamicFormService::getCoreFieldsMap('visiting_lectures'),
            'customFields'            => $customFields,
            'customValues'            => DynamicFormService::getValuesForEntity($visitingLecture),
            'archivedCustomValues'    => DynamicFormService::getArchivedValuesForEntity($visitingLecture, $customFields),
        ]);
    }

    /* ═══════════════════════════════════════════════════════
     |  STORE — Simpan data baru
     ═══════════════════════════════════════════════════════ */
    public function addDataVisitingLecture(Request $request)
    {
        $user = Auth::user();

        $allowedTingkat = ['Internasional', 'Nasional', 'Regional', 'Lokal'];
        $messages = array_merge($this->pesanValidasiBukti(), [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]);

        if ($user->role === 'admin' || $user->role === 'tendik') {
            $request->validate([
                'id_dosen'          => 'required|exists:dosen,id',
                'nama_dosen'        => 'required|string',
                'judul_kegiatan'    => 'required|string',
                'institusi_tujuan'  => 'required|string|max:255',
                'tingkat_rekognisi' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'topik'             => 'required|string',
                'tahun_kegiatan'    => 'required|integer|min:2000|max:2030',
                'bukti'             => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_kegiatan'    => self::RULE_FILE_BUKTI_OPTIONAL,
            ], $messages);
            $dosenId   = $request->id_dosen;
            $namaDosen = $request->nama_dosen;
        } elseif (in_array($user->role, ['dosen', 'penanggung_jawab'], true)) {
            $request->validate([
                'judul_kegiatan'    => 'required|string',
                'institusi_tujuan'  => 'required|string|max:255',
                'tingkat_rekognisi' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
                'topik'             => 'required|string',
                'tahun_kegiatan'    => 'required|integer|min:2000|max:2030',
                'bukti'             => self::RULE_FILE_BUKTI_OPTIONAL,
                'bukti_kegiatan'    => self::RULE_FILE_BUKTI_OPTIONAL,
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

        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'visiting_lectures', null, false);

        $data = VisitingLecture::create([
            'dosen_id'          => $dosenId,
            'nama_dosen'        => $namaDosen,
            'judul_kegiatan'    => $request->judul_kegiatan,
            'institusi_tujuan'  => $request->institusi_tujuan,
            'tingkat_rekognisi' => $request->tingkat_rekognisi,
            'topik'             => $request->topik,
            'tahun_kegiatan'    => $request->tahun_kegiatan,
            'status'            => 'Draft',
            'created_by'        => $user->id,
        ]);
        DynamicFormService::saveCustomValues($data, $validatedCustom, 'visiting_lectures');

        // Sinkronisasi ke tabel rekognisi agar tampil di tabel rekapitulasi Rekognisi Dosen
        Rekognisi::create([
            'dosen_id'         => $dosenId,
            'nama_dosen'       => $namaDosen,
            'bentuk_rekognisi' => $request->judul_kegiatan,
            'kategori'         => 'Visiting Lecture',
            'tahun'            => $request->tahun_kegiatan,
            'penyelenggara'    => $request->institusi_tujuan,
            'tingkat'          => $request->tingkat_rekognisi,
            'status'           => 'Draft',
            'created_by'       => $user->id,
        ]);

        // Simpan file bukti jika ada yang dilampirkan pada modal tambah
        $fileBukti = $request->file('bukti') ?? $request->file('bukti_kegiatan');
        if ($fileBukti) {
            $this->simpanBerkasKeTabelFile($data->id, $fileBukti, $fileBukti->getClientOriginalName());
        }

        return response()->json(['message' => 'Data Visiting Lecture berhasil ditambahkan!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  UPDATE — Ubah data & status
     ═══════════════════════════════════════════════════════ */
    public function updateDataVisitingLecture(Request $request)
    {
        $existing = $request->filled('id') ? VisitingLecture::find($request->id) : null;
        $allowedTingkat = ['Internasional', 'Nasional', 'Regional', 'Lokal', 'Wilayah'];
        if ($existing && !empty($existing->tingkat_rekognisi) && !in_array($existing->tingkat_rekognisi, $allowedTingkat, true)) {
            $allowedTingkat[] = $existing->tingkat_rekognisi;
        }

        $request->validate([
            'id'                => 'required|exists:visiting_lectures,id',
            'judul_kegiatan'    => 'required|string',
            'institusi_tujuan'  => 'required|string|max:255',
            'tingkat_rekognisi' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::in($allowedTingkat)],
            'topik'             => 'required|string',
            'tahun_kegiatan'    => 'required|integer|min:2000|max:2030',
            'status'            => 'required|string',
        ], [
            'tingkat_rekognisi.required' => 'Tingkat rekognisi wajib dipilih.',
            'tingkat_rekognisi.in' => 'Pilihan tingkat rekognisi tidak valid.',
        ]);

        $id   = $request->id;
        $data = VisitingLecture::findOrFail($id);
        $auth = Auth::user();

        $isStatusVerificationOnly = in_array($request->status, ['Disetujui', 'Ditolak'], true)
            || ($auth->role === 'tendik' && $request->status === 'Diajukan');
        $validatedCustom = DynamicFormService::validateCustomSubmission($request, 'visiting_lectures', $data, $isStatusVerificationOnly);

        // Pembatasan hak akses role Tendik: Tendik hanya boleh mengajukan (status Draft -> Diajukan), tidak boleh mengedit data atau verifikasi
        if ($auth->role === 'tendik') {
            if ($request->status === 'Diajukan') {
                if ($data->status !== 'Draft') {
                    return response()->json(['message' => 'Hanya visiting lecture berstatus Draft yang dapat diajukan.'], 400);
                }
                $data->update(['status' => 'Diajukan']);
                Rekognisi::where('kategori', 'Visiting Lecture')
                    ->where('dosen_id', $data->dosen_id)
                    ->where(function ($q) use ($data) {
                        $q->where('bentuk_rekognisi', $data->judul_kegiatan);
                    })
                    ->update(['status' => 'Diajukan']);
                User::notifyVerifiers(
                    $data->dosen_id,
                    Auth::user()->displayName(),
                    Auth::user()->dosen?->foto_profile ?? 'storage/images/profiles/profile.jpeg',
                    'Data visiting lecture telah diajukan untuk diperiksa.',
                    'detail-visiting-lecture/' . $id
                );
                return response()->json(['message' => 'Data visiting lecture berhasil diperbarui!'], 200);
            }

            if (in_array($request->status, ['Disetujui', 'Ditolak'], true)) {
                \App\Services\SecurityAuditService::logAccessDenied($request, $auth, ['admin', 'penanggung_jawab']);
                return response()->json(['message' => 'Tendik tidak memiliki izin untuk memverifikasi visiting lecture.'], 403);
            }

            if (!in_array($data->status, ['Draft', 'Ditolak'], true)) {
                return response()->json(['message' => 'Pengajuan dengan status ' . $data->status . ' tidak dapat diedit.'], 403);
            }

            $oldJudul = $data->judul_kegiatan;

            $data->update([
                'judul_kegiatan'    => $request->judul_kegiatan,
                'institusi_tujuan'  => $request->institusi_tujuan,
                'tingkat_rekognisi' => $request->tingkat_rekognisi,
                'topik'             => $request->topik,
                'tahun_kegiatan'    => $request->tahun_kegiatan,
            ]);
            DynamicFormService::saveCustomValues($data, $validatedCustom, 'visiting_lectures');

            Rekognisi::where('kategori', 'Visiting Lecture')
                ->where('dosen_id', $data->dosen_id)
                ->where(function ($q) use ($oldJudul, $request) {
                    $q->where('bentuk_rekognisi', $oldJudul)
                      ->orWhere('bentuk_rekognisi', $request->judul_kegiatan);
                })
                ->update([
                    'bentuk_rekognisi' => $request->judul_kegiatan,
                    'tahun'            => $request->tahun_kegiatan,
                    'penyelenggara'    => $request->institusi_tujuan,
                    'tingkat'          => $request->tingkat_rekognisi,
                ]);

            return response()->json(['message' => 'Data visiting lecture berhasil diperbarui!'], 200);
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

        $oldJudul = $data->judul_kegiatan;

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $request, $validatedCustom, $alasanPenolakan, $auth) {
            $data->update([
                'judul_kegiatan'    => $request->judul_kegiatan,
                'institusi_tujuan'  => $request->institusi_tujuan,
                'tingkat_rekognisi' => $request->tingkat_rekognisi,
                'topik'             => $request->topik,
                'tahun_kegiatan'    => $request->tahun_kegiatan,
                'status'            => $request->status,
            ]);
            DynamicFormService::saveCustomValues($data, $validatedCustom, 'visiting_lectures');

            if ($alasanPenolakan !== null) {
                $this->simpanKomentarAlasanPenolakan(KomentarVisitingLecture::class, 'visiting_lecture_id', $data->id, $alasanPenolakan, $auth);
            }
        });

        // Sinkronisasi update ke tabel rekognisi
        Rekognisi::where('kategori', 'Visiting Lecture')
            ->where('dosen_id', $data->dosen_id)
            ->where(function ($q) use ($oldJudul, $request) {
                $q->where('bentuk_rekognisi', $oldJudul)
                  ->orWhere('bentuk_rekognisi', $request->judul_kegiatan);
            })
            ->update([
                'bentuk_rekognisi' => $request->judul_kegiatan,
                'tahun'            => $request->tahun_kegiatan,
                'penyelenggara'    => $request->institusi_tujuan,
                'tingkat'          => $request->tingkat_rekognisi,
                'status'           => $request->status,
            ]);

        // ── Notifikasi Status ──
        $auth          = Auth::user();
        $senderName    = $auth->displayName();
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        $dosenUser = $data->dosen?->user;

        if ($request->status === 'Diajukan') {
            User::notifyVerifiers(
                $data->dosen_id,
                $senderName,
                $senderProfile,
                'Data visiting lecture telah diajukan untuk diperiksa.',
                'detail-visiting-lecture/' . $id
            );
        } elseif ($request->status === 'Ditolak' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosenUser->id,
                'komentar'         => 'Data visiting lecture anda telah ditolak silahkan cek kembali.',
                'created_at'       => now(),
                'url'              => 'detail-visiting-lecture/' . $id,
            ]);
        } elseif ($request->status === 'Disetujui' && $dosenUser) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosenUser->id,
                'komentar'         => 'Data visiting lecture anda telah disetujui cek detail visiting lecture.',
                'created_at'       => now(),
                'url'              => 'detail-visiting-lecture/' . $id,
            ]);
        }

        return response()->json(['message' => 'Data visiting lecture berhasil diubah!', 'data' => $data], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  FILE BUKTI (Unggah, Unduh, Hapus)
     ═══════════════════════════════════════════════════════ */
    public function uploadFileVisitingLecture(Request $request)
    {
        $request->validate([
            'namaFile'            => 'required|string|max:255',
            'visiting_lecture_id' => 'required|exists:visiting_lectures,id',
            'file'                => self::RULE_FILE_BUKTI_REQUIRED,
        ], $this->pesanValidasiBukti());

        $file      = $request->file('file');
        $inputName = trim($request->input('namaFile', ''));

        $this->simpanBerkasKeTabelFile($request->visiting_lecture_id, $file, $inputName);

        return response()->json(['success' => 'Bukti visiting lecture berhasil diunggah.'], 200);
    }

    public function downloadFileVisitingLecture($id)
    {
        $fileModel = FileVisitingLecture::findOrFail($id);
        $filePath  = public_path($fileModel->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, basename($filePath));
        }

        return response()->json(['error' => 'File tidak ditemukan.'], 404);
    }

    public function deleteFileVisitingLecture($id)
    {
        $fileModel = FileVisitingLecture::find($id);
        if ($fileModel) {
            $filePath = public_path($fileModel->file_path);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $fileModel->delete();
        }

        return response()->json(['success' => 'Bukti visiting lecture berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  DESTROY — Hapus Seluruh Data Visiting Lecture
     ═══════════════════════════════════════════════════════ */
    public function deleteDataVisitingLecture($id)
    {
        $auth = Auth::user();

        $vl = VisitingLecture::find($id);
        if (!$vl) {
            return response()->json(['message' => 'Data visiting lecture tidak ditemukan.'], 404);
        }

        if (!in_array($auth->role, ['admin', 'tendik'], true) && (int)$vl->dosen_id !== (int)($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus data ini.'], 403);
        }

        try {
            DB::beginTransaction();

            $files = FileVisitingLecture::where('visiting_lecture_id', $id)->get();
            foreach ($files as $f) {
                $p = public_path($f->file_path);
                if (file_exists($p)) {
                    unlink($p);
                }
                $f->delete();
            }

            KolaboratorVisitingLecture::where('visiting_lecture_id', $id)->delete();
            KomentarVisitingLecture::where('visiting_lecture_id', $id)->delete();

            // Hapus sinkronisasi dari tabel rekognisi
            if ($vl) {
                Rekognisi::where('kategori', 'Visiting Lecture')
                    ->where('dosen_id', $vl->dosen_id)
                    ->where('bentuk_rekognisi', $vl->judul_kegiatan)
                    ->delete();
            }

            VisitingLecture::where('id', $id)->delete();
            Notifikasi::where('url', 'detail-visiting-lecture/' . $id)->delete();

            DB::commit();
            return response()->json(['message' => 'Data visiting lecture berhasil dihapus.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data visiting lecture: ' . $e->getMessage(), [
                'visiting_lecture_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data visiting lecture. Silakan coba lagi.'], 500);
        }
    }

    /* ═══════════════════════════════════════════════════════
     |  KOMENTAR
     ═══════════════════════════════════════════════════════ */
    public function addKomentarVisitingLecture(Request $request)
    {
        $request->validate([
            'isi_komentar'        => 'required|string',
            'visiting_lecture_id' => 'required|exists:visiting_lectures,id',
        ]);

        $auth = Auth::user();
        $visiting = VisitingLecture::find($request->visiting_lecture_id);
        if (!$visiting) {
            return response()->json(['error' => 'Data visiting lecture tidak ditemukan.'], 404);
        }

        if (!$auth->canVerifyDosenId($visiting->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk memverifikasi pengajuan dari program studi ini.'], 403);
        }

        $senderName = ($auth->role === 'admin' ? $auth->admin?->nama_lengkap : $auth->dosen?->nama_lengkap) ?? ($auth->role === 'penanggung_jawab' ? 'Penanggung Jawab' : ($auth->name ?? 'Verifikator'));
        $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

        KomentarVisitingLecture::create([
            'visiting_lecture_id' => $request->visiting_lecture_id,
            'komentar'            => $request->isi_komentar,
            'nama_lengkap'        => $senderName,
            'foto_profile'        => $senderProfile,
        ]);

        if ($visiting->dosen?->user) {
            $targetUserId = in_array($auth->role, ['admin', 'penanggung_jawab'], true)
                ? $visiting->dosen->user->id
                : (User::where('role', 'admin')->first()?->id ?? 2);

            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $targetUserId,
                'komentar'         => 'Visiting lecture anda telah mendapatkan komentar: "' . Str::limit($request->isi_komentar, 50) . '"',
                'created_at'       => now(),
                'url'              => 'detail-visiting-lecture/' . $request->visiting_lecture_id,
            ]);
        }

        return response()->json(['message' => 'Komentar berhasil ditambahkan!'], 200);
    }

    public function deleteKomentarVisitingLecture($id)
    {
        $auth = Auth::user();
        if (!$auth || !$auth->isVerifier()) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.'], 403);
        }

        $komentar = KomentarVisitingLecture::find($id);
        if (!$komentar) {
            return response()->json(['error' => 'Data tidak ditemukan.'], 404);
        }

        $parent = VisitingLecture::find($komentar->visiting_lecture_id);
        if ($parent && !$auth->canVerifyDosenId($parent->dosen_id)) {
            return response()->json(['message' => 'Anda tidak memiliki kewenangan untuk menghapus komentar dari program studi ini.'], 403);
        }

        $komentar->delete();
        return response()->json(['success' => 'Komentar berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  KOLABORASI
     ═══════════════════════════════════════════════════════ */
    public function addKolaborasiVisitingLecture(Request $request)
    {
        $auth = Auth::user();

        $request->validate([
            'dosen_id'            => 'required|exists:dosen,id',
            'visiting_lecture_id' => 'required|exists:visiting_lectures,id',
        ]);

        $visitingLecture = VisitingLecture::find($request->visiting_lecture_id);
        if (!$visitingLecture) {
            return response()->json(['error' => 'Data visiting lecture tidak ditemukan.'], 404);
        }

        if ($auth->role !== 'admin' && (int) $visitingLecture->dosen_id !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menambah kolaborasi pada pengajuan ini.'], 403);
        }

        $sudahAda = KolaboratorVisitingLecture::where('visiting_lecture_id', $request->visiting_lecture_id)
            ->where('dosen_id', $request->dosen_id)
            ->exists();

        if ($sudahAda) {
            return response()->json(['error' => 'Dosen sudah menjadi kolaborator.'], 409);
        }

        KolaboratorVisitingLecture::create([
            'visiting_lecture_id' => $request->visiting_lecture_id,
            'dosen_id'            => $request->dosen_id,
        ]);

        $dosenTarget = Dosen::find($request->dosen_id);
        if ($dosenTarget && $dosenTarget->user) {
            $senderName = $auth->displayName();
            $senderProfile = ($auth->role === 'admin' ? $auth->admin?->foto_profile : $auth->dosen?->foto_profile) ?? 'storage/images/profiles/profile.jpeg';

            Notifikasi::create([
                'nama_pengirim'    => $senderName,
                'profile_pengirim' => $senderProfile,
                'user_id'          => $dosenTarget->user->id,
                'komentar'         => 'Anda telah ditambahkan sebagai kolaborator visiting lecture.',
                'created_at'       => now(),
                'url'              => 'detail-visiting-lecture/' . $request->visiting_lecture_id,
            ]);
        }

        return response()->json(['message' => 'Kolaborator berhasil ditambahkan!'], 200);
    }

    public function deleteKolaborasiVisitingLecture($id)
    {
        $auth = Auth::user();
        $kol = KolaboratorVisitingLecture::find($id);
        if (!$kol) {
            return response()->json(['error' => 'Data tidak ditemukan.'], 404);
        }

        $visitingLecture = VisitingLecture::find($kol->visiting_lecture_id);
        if ($auth->role !== 'admin' && (int) ($visitingLecture?->dosen_id) !== (int) ($auth->dosen?->id)) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus kolaborasi pada pengajuan ini.'], 403);
        }

        $kol->delete();
        return response()->json(['success' => 'Kolaborator berhasil dihapus.'], 200);
    }

    /* ═══════════════════════════════════════════════════════
     |  SEARCH
     ═══════════════════════════════════════════════════════ */
    public function searchDataVisitingLecture(Request $request)
    {
        $keyword = $request->get('keyword');
        $status  = $request->get('status');
        $tahun   = $request->get('tahun');
        $tingkat = trim((string) ($request->get('tingkat') ?? $request->get('level') ?? ''));
        $user    = Auth::user();
        $query   = VisitingLecture::query();

        if (in_array($keyword, ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'])) {
            $status  = $keyword;
            $keyword = null;
        } elseif (is_numeric($keyword) && strlen($keyword) === 4 && (int)$keyword >= 2000 && (int)$keyword <= 2050) {
            $tahun   = $keyword;
            $keyword = null;
        }

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) return response()->json([]);
            $query->where(function ($q) use ($dosenIds) {
                $q->whereIn('dosen_id', $dosenIds)
                  ->orWhereIn('id', function ($sub) use ($dosenIds) {
                      $sub->select('visiting_lecture_id')->from('kolaborator_visiting_lectures')->whereIn('dosen_id', $dosenIds);
                  });
            });
        } elseif (!in_array($user->role, ['admin', 'tendik'], true)) {
            $dosenId = $user->dosen?->id;
            if (!$dosenId) return response()->json([]);
            $query->where(function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereIn('id', function ($sub) use ($dosenId) {
                      $sub->select('visiting_lecture_id')->from('kolaborator_visiting_lectures')->where('dosen_id', $dosenId);
                  });
            });
        }

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($tahun) {
            $query->where('tahun_kegiatan', $tahun);
        }

        if ($tingkat !== '' && strcasecmp($tingkat, 'Semua') !== 0) {
            $lowerTingkat = strtolower($tingkat);
            if (in_array($lowerTingkat, ['regional', 'wilayah'], true)) {
                $query->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(tingkat_rekognisi))'), ['regional', 'wilayah']);
            } else {
                $query->whereRaw('LOWER(TRIM(tingkat_rekognisi)) = ?', [$lowerTingkat]);
            }
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_dosen',         'like', "%{$keyword}%")
                  ->orWhere('judul_kegiatan',    'like', "%{$keyword}%")
                  ->orWhere('institusi_tujuan',  'like', "%{$keyword}%")
                  ->orWhere('tingkat_rekognisi', 'like', "%{$keyword}%")
                  ->orWhere('topik',             'like', "%{$keyword}%")
                  ->orWhere('tahun_kegiatan',    'like', "%{$keyword}%")
                  ->orWhere('status',            'like', "%{$keyword}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->get());
    }

    /* ═══════════════════════════════════════════════════════
     |  EXPORT EXCEL
     ═══════════════════════════════════════════════════════ */
    public function downloadDataVisitingLecture()
    {
        return Excel::download(new VisitingLectureExport, 'data-visiting-lecture.xlsx');
    }

    /* ═══════════════════════════════════════════════════════
     |  HELPER UNGGAH BERKAS BUKTI
     ═══════════════════════════════════════════════════════ */
    private function simpanBerkasKeTabelFile($visitingLectureId, $file, $inputName): FileVisitingLecture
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
        $targetDir     = 'storage/file/file-visiting-lecture/' . $subfolder;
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

        return FileVisitingLecture::create([
            'visiting_lecture_id' => $visitingLectureId,
            'file_path'           => $filePath,
            'nama_file'           => $fileName,
            'tipe'                => $tipe,
            'size'                => (string)$fileSize,
        ]);
    }
}
