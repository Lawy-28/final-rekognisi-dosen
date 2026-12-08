<?php

namespace App\Http\Controllers;

use App\Exports\DataKepegawaianExport;
use App\Models\DataKepegawaian;
use App\Models\Dosen;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class DataKepegawaianController extends Controller
{
    /**
     * Halaman utama Data Kepegawaian:
     * - Admin: melihat dan mengelola data kepegawaian seluruh dosen terdaftar.
     * - Dosen / PJ / Tendik: hanya melihat dan mengedit data kepegawaian miliknya sendiri (1 baris).
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $dosenList = Dosen::with('dataKepegawaian')
                ->orderByRaw('LOWER(nama_lengkap) ASC')
                ->get();

            $totalDosen = $dosenList->count();
            $totalLengkap = $dosenList->filter(
                fn (Dosen $d) => $d->dataKepegawaian && $d->dataKepegawaian->isComplete($d)
            )->count();
            $totalBelumLengkap = $totalDosen - $totalLengkap;

            SecurityAuditService::logKepegawaianAccess($request, $user, 'VIEW_ALL');

            return view('dashboard.kepegawaian.admin', [
                'dosenList' => $dosenList,
                'totalDosen' => $totalDosen,
                'totalLengkap' => $totalLengkap,
                'totalBelumLengkap' => $totalBelumLengkap,
            ]);
        }

        // Dosen, Penanggung Jawab, dan Tendik: HANYA data dirinya sendiri
        $dosen = $user->dosen?->fresh();
        $kepegawaian = $dosen ? DataKepegawaian::where('dosen_id', $dosen->id)->first() : null;

        SecurityAuditService::logKepegawaianAccess($request, $user, 'VIEW_SELF', $dosen?->id);

        return view('dashboard.kepegawaian.self', [
            'dosen' => $dosen,
            'kepegawaian' => $kepegawaian,
        ]);
    }

    /**
     * Simpan / perbarui data kepegawaian milik sendiri (Dosen / PJ / Tendik).
     * ID dosen selalu diambil dari Auth::user()->dosen, bukan dari input request.
     */
    public function updateSelf(Request $request)
    {
        $user = Auth::user();
        $dosen = $user->dosen;

        if (!$dosen) {
            $msg = 'Profil dosen Anda belum tersedia. Silakan lengkapi profil atau hubungi Admin.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $existing = DataKepegawaian::where('dosen_id', $dosen->id)->first();
        $validated = $this->validateKepegawaian($request, $existing);

        $kepegawaian = $this->persistKepegawaian($request, $dosen, $existing, $validated, $user->id);

        SecurityAuditService::logKepegawaianAccess($request, $user, 'UPDATE_SELF', $dosen->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data kepegawaian Anda berhasil disimpan.',
                'data' => $this->serializeRow($dosen->fresh('dataKepegawaian')),
            ]);
        }

        return redirect()
            ->route('kepegawaian.index')
            ->with('success', 'Data kepegawaian Anda berhasil disimpan.');
    }

    /**
     * Pencarian & filter AJAX khusus Admin.
     */
    public function searchAdmin(Request $request)
    {
        $keyword = trim((string) $request->query('keyword', ''));
        $status = trim((string) $request->query('status', 'semua'));

        $query = Dosen::with('dataKepegawaian')
            ->orderByRaw('LOWER(nama_lengkap) ASC');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('no_telepon', 'like', "%{$keyword}%")
                    ->orWhereHas('dataKepegawaian', function ($sub) use ($keyword) {
                        $sub->where('tempat_lahir', 'like', "%{$keyword}%")
                            ->orWhere('alamat_rumah', 'like', "%{$keyword}%")
                            ->orWhere('nomor_serdos', 'like', "%{$keyword}%")
                            ->orWhere('jfa_jabatan', 'like', "%{$keyword}%")
                            ->orWhere('keterangan', 'like', "%{$keyword}%")
                            ->orWhere('bukti_nama_asli', 'like', "%{$keyword}%");
                    });
            });
        }

        $rows = $query->get();

        if ($status === 'lengkap') {
            $rows = $rows->filter(fn (Dosen $d) => $d->dataKepegawaian && $d->dataKepegawaian->isComplete($d))->values();
        } elseif ($status === 'belum_lengkap') {
            $rows = $rows->filter(fn (Dosen $d) => !$d->dataKepegawaian || !$d->dataKepegawaian->isComplete($d))->values();
        }

        return response()->json(
            $rows->map(fn (Dosen $d) => $this->serializeRow($d))->values()
        );
    }

    /**
     * Ambil detail 1 dosen untuk form edit modal Admin (khusus Admin).
     */
    public function showAdmin(Request $request, Dosen $dosen)
    {
        $dosen->load('dataKepegawaian');

        return response()->json($this->serializeRow($dosen));
    }

    /**
     * Simpan / perbarui data kepegawaian dosen tertentu oleh Admin.
     */
    public function updateAdmin(Request $request, Dosen $dosen)
    {
        $user = Auth::user();
        $existing = DataKepegawaian::where('dosen_id', $dosen->id)->first();
        $validated = $this->validateKepegawaian($request, $existing);

        $this->persistKepegawaian($request, $dosen, $existing, $validated, $user->id);

        SecurityAuditService::logKepegawaianAccess($request, $user, 'UPDATE_BY_ADMIN', $dosen->id);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data kepegawaian ' . $dosen->nama_lengkap . ' berhasil disimpan.',
                'data' => $this->serializeRow($dosen->fresh('dataKepegawaian')),
            ]);
        }

        return redirect()
            ->route('kepegawaian.index')
            ->with('success', 'Data kepegawaian ' . $dosen->nama_lengkap . ' berhasil disimpan.');
    }

    /**
     * Unduh / tampilkan file bukti kepegawaian (disimpan di disk privat, bukan public).
     * Hanya boleh diakses oleh Admin atau pemilik data dosen itu sendiri.
     */
    public function downloadBukti(Request $request, Dosen $dosen)
    {
        $user = Auth::user();
        $isOwner = $user->dosen && (int) $user->dosen->id === (int) $dosen->id;

        if ($user->role !== 'admin' && !$isOwner) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'owner:' . $dosen->id]);
            abort(403, 'Anda tidak memiliki hak akses untuk membuka dokumen kepegawaian dosen lain.');
        }

        $kepegawaian = $dosen->dataKepegawaian;
        if (!$kepegawaian || empty($kepegawaian->bukti_path) || !Storage::disk('local')->exists($kepegawaian->bukti_path)) {
            abort(404, 'File bukti kepegawaian tidak ditemukan.');
        }

        SecurityAuditService::logKepegawaianAccess($request, $user, 'DOWNLOAD_BUKTI', $dosen->id);

        $fileName = $kepegawaian->bukti_nama_asli ?: basename($kepegawaian->bukti_path);
        $fullPath = Storage::disk('local')->path($kepegawaian->bukti_path);
        $detectedMime = Storage::disk('local')->mimeType($kepegawaian->bukti_path) ?: $kepegawaian->bukti_mime;

        if ($request->boolean('inline') && strtolower((string) $detectedMime) === 'application/pdf') {
            return response()->file($fullPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk('local')->download($kepegawaian->bukti_path, $fileName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Hapus dokumen bukti kepegawaian (khusus pemilik atau Admin).
     */
    public function deleteBukti(Request $request, Dosen $dosen)
    {
        $user = Auth::user();
        $isOwner = $user->dosen && (int) $user->dosen->id === (int) $dosen->id;

        if ($user->role !== 'admin' && !$isOwner) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'owner:' . $dosen->id]);
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk menghapus dokumen kepegawaian dosen lain.'], 403);
        }

        $kepegawaian = $dosen->dataKepegawaian;
        if (!$kepegawaian || empty($kepegawaian->bukti_path)) {
            return response()->json(['message' => 'Dokumen bukti kepegawaian tidak ditemukan.'], 404);
        }

        $oldPath = $kepegawaian->bukti_path;

        DB::transaction(function () use ($kepegawaian, $user) {
            $kepegawaian->bukti_path = null;
            $kepegawaian->bukti_nama_asli = null;
            $kepegawaian->bukti_mime = null;
            $kepegawaian->bukti_size = null;
            $kepegawaian->updated_by = $user->id;
            $kepegawaian->save();
        });

        // Hapus file fisik setelah commit dengan validasi direktori pemilik
        $normalizedPath = ltrim(str_replace('\\', '/', (string) $oldPath), '/');
        $expectedPrefix = "private/kepegawaian/dosen-{$dosen->id}/";
        if (str_contains($normalizedPath, '..') || !str_starts_with($normalizedPath, $expectedPrefix)) {
            \Illuminate\Support\Facades\Log::warning('Penghapusan file bukti kepegawaian dilewati karena path tidak sesuai direktori dosen.', [
                'dosen_id' => $dosen->id,
                'bukti_path' => $oldPath,
            ]);
        } else {
            try {
                $disk = Storage::disk('local');
                if ($disk->exists($normalizedPath) && !$disk->delete($normalizedPath)) {
                    \Illuminate\Support\Facades\Log::warning('Gagal menghapus file fisik bukti kepegawaian.', [
                        'dosen_id' => $dosen->id,
                        'bukti_path' => $normalizedPath,
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Exception saat menghapus file fisik bukti kepegawaian: ' . $e->getMessage(), [
                    'dosen_id' => $dosen->id,
                    'bukti_path' => $normalizedPath,
                ]);
            }
        }

        SecurityAuditService::logKepegawaianAccess($request, $user, 'DELETE_BUKTI', $dosen->id);

        return response()->json([
            'message' => 'Dokumen bukti kepegawaian berhasil dihapus.',
            'data' => $this->serializeRow($dosen->fresh('dataKepegawaian')),
        ]);
    }

    /**
     * Tampilkan pas foto khusus Data Kepegawaian (privat: hanya pemilik atau Admin).
     */
    public function showFoto(Request $request, Dosen $dosen)
    {
        $user = Auth::user();
        $isOwner = $user->dosen && (int) $user->dosen->id === (int) $dosen->id;

        if ($user->role !== 'admin' && !$isOwner) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'owner:' . $dosen->id]);
            abort(403, 'Anda tidak memiliki hak akses untuk melihat foto kepegawaian dosen lain.');
        }

        $kepegawaian = $dosen->dataKepegawaian;
        if (!$kepegawaian || empty($kepegawaian->foto_path) || !Storage::disk('local')->exists($kepegawaian->foto_path)) {
            abort(404, 'Foto kepegawaian tidak ditemukan.');
        }

        $fullPath = Storage::disk('local')->path($kepegawaian->foto_path);
        $detectedMime = Storage::disk('local')->mimeType($kepegawaian->foto_path) ?: ($kepegawaian->foto_mime ?: 'image/jpeg');

        return response()->file($fullPath, [
            'Content-Type' => $detectedMime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Ekspor Excel data kepegawaian seluruh dosen (khusus Admin).
     */
    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        $keyword = (string) $request->query('keyword', '');
        $status = (string) $request->query('status', 'semua');

        SecurityAuditService::logKepegawaianAccess($request, $user, 'EXPORT_EXCEL');

        return Excel::download(
            new DataKepegawaianExport($keyword, $status),
            'data_kepegawaian_dosen.xlsx'
        );
    }

    /**
     * Validasi terpusat untuk form kepegawaian (Self & Admin).
     * Hanya file bukti dokumen yang wajib; kolom lainnya bersifat opsional (tetap dicek formatnya jika diisi).
     */
    protected function validateKepegawaian(Request $request, ?DataKepegawaian $existing): array
    {
        $hasExistingBukti = $existing && $existing->hasBukti();

        return $request->validate([
            'tempat_lahir' => ['nullable', 'string', 'max:150'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'alamat_rumah' => ['nullable', 'string', 'max:1000'],
            'nik' => ['nullable', 'regex:/^\d{16}$/'],
            'no_telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,25}$/'],
            'nomor_serdos' => ['nullable', 'string', 'max:100'],
            'jfa_jabatan' => ['nullable', 'string', 'max:150'],
            'jfa_tmt' => ['nullable', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'bukti' => [
                $hasExistingBukti ? 'nullable' : 'required',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx',
                'max:10240',
            ],
            'foto_kepegawaian' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'nik.regex' => 'NIK (KTP) harus terdiri dari tepat 16 digit angka.',
            'no_telepon.regex' => 'Format No Handphone tidak valid (gunakan 8–25 digit angka).',
            'jfa_tmt.date' => 'Format TMT tidak valid.',
            'jfa_tmt.before_or_equal' => 'TMT tidak boleh melebihi hari ini.',
            'bukti.required' => 'Bukti dokumen wajib diunggah (format PDF, Word, atau Excel).',
            'bukti.file' => 'Berkas bukti tidak valid.',
            'bukti.mimes' => 'Format file bukti harus berupa PDF (.pdf), Word (.doc, .docx), atau Excel (.xls, .xlsx).',
            'bukti.max' => 'Ukuran file bukti maksimal 10 MB.',
            'foto_kepegawaian.file' => 'Berkas foto tidak valid.',
            'foto_kepegawaian.image' => 'Foto kepegawaian harus berupa gambar valid.',
            'foto_kepegawaian.mimes' => 'Format foto kepegawaian harus JPG, JPEG, PNG, atau WEBP.',
            'foto_kepegawaian.max' => 'Ukuran foto kepegawaian maksimal 2 MB.',
        ]);
    }

    /**
     * Simpan data kepegawaian + sinkronisasi no_telepon pada tabel dosen + unggah file ke disk privat.
     */
    protected function persistKepegawaian(
        Request $request,
        Dosen $dosen,
        ?DataKepegawaian $existing,
        array $validated,
        int $actorUserId
    ): DataKepegawaian {
        $oldBuktiPath = $existing?->bukti_path;
        $newBuktiPath = null;
        $buktiMeta = [];

        $oldFotoPath = $existing?->foto_path;
        $newFotoPath = null;
        $fotoMeta = [];

        if ($request->hasFile('bukti')) {
            $file = $request->file('bukti');
            $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
            $safeName = preg_replace('/[^\w\-. ()]/u', '_', $originalName) ?: ('bukti.' . $file->getClientOriginalExtension());
            $ext = strtolower($file->getClientOriginalExtension());
            $storedName = Str::uuid()->toString() . ($ext ? '.' . $ext : '');
            $directory = "private/kepegawaian/dosen-{$dosen->id}";

            $newBuktiPath = Storage::disk('local')->putFileAs($directory, $file, $storedName);

            $serverMime = $file->getMimeType() ?: 'application/octet-stream';

            $buktiMeta = [
                'bukti_path' => $newBuktiPath,
                'bukti_nama_asli' => $safeName,
                'bukti_mime' => $serverMime,
                'bukti_size' => $file->getSize(),
            ];
        }

        if ($request->hasFile('foto_kepegawaian')) {
            $fotoFile = $request->file('foto_kepegawaian');
            $origFoto = basename(str_replace('\\', '/', $fotoFile->getClientOriginalName()));
            $safeFotoName = preg_replace('/[^\w\-. ()]/u', '_', $origFoto) ?: ('foto.' . $fotoFile->getClientOriginalExtension());
            $fotoExt = strtolower($fotoFile->getClientOriginalExtension());
            $storedFotoName = 'foto_' . Str::uuid()->toString() . ($fotoExt ? '.' . $fotoExt : '');
            $directory = "private/kepegawaian/dosen-{$dosen->id}";

            $newFotoPath = Storage::disk('local')->putFileAs($directory, $fotoFile, $storedFotoName);
            $fotoServerMime = $fotoFile->getMimeType() ?: 'image/jpeg';

            $fotoMeta = [
                'foto_path' => $newFotoPath,
                'foto_nama_asli' => $safeFotoName,
                'foto_mime' => $fotoServerMime,
                'foto_size' => $fotoFile->getSize(),
            ];
        }

        try {
            $record = DB::transaction(function () use ($dosen, $validated, $buktiMeta, $fotoMeta, $actorUserId) {
                $cleanText = static function ($val): ?string {
                    if ($val === null) {
                        return null;
                    }
                    $trimmed = trim((string) $val);
                    return $trimmed !== '' ? $trimmed : null;
                };

                if (array_key_exists('no_telepon', $validated)) {
                    $dosen->no_telepon = $cleanText($validated['no_telepon']);
                    $dosen->save();
                }

                $payload = array_merge([
                    'tempat_lahir' => $cleanText($validated['tempat_lahir'] ?? null),
                    'tanggal_lahir' => $cleanText($validated['tanggal_lahir'] ?? null),
                    'alamat_rumah' => $cleanText($validated['alamat_rumah'] ?? null),
                    'nik' => $cleanText($validated['nik'] ?? null),
                    'nomor_serdos' => $cleanText($validated['nomor_serdos'] ?? null),
                    'jfa_jabatan' => $cleanText($validated['jfa_jabatan'] ?? null),
                    'jfa_tmt' => $cleanText($validated['jfa_tmt'] ?? null),
                    'keterangan' => $cleanText($validated['keterangan'] ?? null),
                    'updated_by' => $actorUserId,
                ], $buktiMeta, $fotoMeta);

                return DataKepegawaian::updateOrCreate(
                    ['dosen_id' => $dosen->id],
                    $payload
                );
            });
        } catch (\Throwable $e) {
            if ($newBuktiPath && Storage::disk('local')->exists($newBuktiPath)) {
                Storage::disk('local')->delete($newBuktiPath);
            }
            if ($newFotoPath && Storage::disk('local')->exists($newFotoPath)) {
                Storage::disk('local')->delete($newFotoPath);
            }
            throw $e;
        }

        if ($newBuktiPath && $oldBuktiPath && $oldBuktiPath !== $newBuktiPath && Storage::disk('local')->exists($oldBuktiPath)) {
            Storage::disk('local')->delete($oldBuktiPath);
        }
        if ($newFotoPath && $oldFotoPath && $oldFotoPath !== $newFotoPath && Storage::disk('local')->exists($oldFotoPath)) {
            Storage::disk('local')->delete($oldFotoPath);
        }

        return $record;
    }

    /**
     * Format baris dosen + kepegawaian untuk respons JSON (AJAX search & edit modal).
     */
    protected function serializeRow(Dosen $dosen): array
    {
        $kp = $dosen->dataKepegawaian;

        return [
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap ?: '-',
            'no_telepon' => $dosen->no_telepon ?: '',
            'tempat_lahir' => $kp?->tempat_lahir ?? '',
            'tanggal_lahir' => $kp?->tanggal_lahir?->format('Y-m-d') ?? '',
            'tempat_tanggal_lahir_display' => $kp ? $kp->formattedTempatTanggalLahir() : '-',
            'alamat_rumah' => $kp?->alamat_rumah ?? '',
            'nik' => $kp?->nik ?? '',
            'nomor_serdos' => $kp?->nomor_serdos ?? '',
            'jfa_jabatan' => $kp?->jfa_jabatan ?? '',
            'jfa_tmt' => $kp?->jfa_tmt?->format('Y-m-d') ?? '',
            'jfa_tmt_display' => $kp ? $kp->formattedTmt() : '-',
            'keterangan' => $kp?->keterangan ?? '',
            'has_bukti' => $kp ? $kp->hasBukti() : false,
            'bukti_nama_asli' => $kp?->bukti_nama_asli ?? '',
            'bukti_mime' => $kp?->bukti_mime ?? '',
            'bukti_size_display' => $kp ? $kp->formattedBuktiSize() : '',
            'bukti_download_url' => ($kp && $kp->hasBukti()) ? route('kepegawaian.bukti.download', $dosen->id) : null,
            'bukti_preview_url' => ($kp && $kp->hasBukti() && strtolower((string) $kp->bukti_mime) === 'application/pdf')
                ? route('kepegawaian.bukti.download', ['dosen' => $dosen->id, 'inline' => 1])
                : null,
            'has_foto' => $kp ? $kp->hasFoto() : false,
            'foto_nama_asli' => $kp?->foto_nama_asli ?? '',
            'foto_url' => ($kp && $kp->hasFoto())
                ? route('kepegawaian.foto.show', ['dosen' => $dosen->id, 'v' => $kp->updated_at?->timestamp ?? 1])
                : null,
            'is_complete' => $kp ? $kp->isComplete($dosen) : false,
            'missing_fields' => $kp ? $kp->missingFields($dosen) : ['Semua data kepegawaian'],
            'updated_at_display' => $kp?->updated_at?->format('d-m-Y H:i') ?? '-',
        ];
    }
}
