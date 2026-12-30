<?php

namespace App\Http\Controllers;

use App\Exports\DosenExport;
use App\Models\User;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Services\SecurityAuditService;
use App\Services\UserAvatarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

class DosenController extends Controller
{
    public function viewManageDosen()
    {
        // Gate::authorize('viewPage', User::class);

        $dosen = Dosen::with('user')->get();
        return view('dashboard.kelola-dosen.dosen', compact('dosen'));
    }

    public function detailDataDosen($id, Dosen $dosen)
    {
        // Gate::authorize('viewPage', User::class);

        $dosen = Dosen::with('user')->where('id', $id)->first();
        return view('dashboard.kelola-dosen.detail-dosen', ['dosen' => $dosen]);
    }

    public function updateDataDosen(Request $request)
    {
        $user = Auth::user();

        $id = $request->id;
        $dosen = Dosen::where('id', $id)->first();

        if (!$dosen) {
            return response()->json(['message' => 'Data dosen tidak ditemukan!'], 404);
        }

        // Hak akses: Admin boleh mengedit siapa saja, Dosen / PJ / Tendik hanya boleh mengedit profil miliknya sendiri
        if ($user->role !== 'admin' && (int) ($user->dosen?->id) !== (int) $dosen->id) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'dosen']);
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah data profil ini.'], 403);
        }

        // Dukung baik namaLengkap maupun nama_lengkap
        if (!$request->has('namaLengkap') && $request->has('nama_lengkap')) {
            $request->merge(['namaLengkap' => $request->input('nama_lengkap')]);
        }

        $rules = [
            'namaLengkap' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL\s.,\'\-]+$/u',
            ],
            'nip' => [
                'nullable',
                'string',
                'regex:/^[0-9]+$/',
                'min:8',
                'max:25',
                Rule::unique('dosen', 'nip')->ignore($dosen->id),
            ],
            'foto' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];

        // Validasi role khusus Admin (S-04): tolak nilai di luar allowlist dengan 422
        if ($user->role === 'admin' && $request->has('role') && $request->input('role') !== null && $request->input('role') !== '') {
            $rules['role'] = ['string', Rule::in(['dosen', 'penanggung_jawab', 'tendik'])];
        }

        $validator = Validator::make($request->all(), $rules, [
            'namaLengkap.required' => 'Nama lengkap wajib diisi.',
            'namaLengkap.string' => 'Nama lengkap harus berupa teks.',
            'namaLengkap.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'namaLengkap.regex' => 'Format nama lengkap tidak valid. Hanya boleh mengandung huruf, spasi, titik, koma, tanda hubung, dan apostrof.',
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'nip.min' => 'NIP minimal 8 angka.',
            'nip.max' => 'NIP maksimal 25 angka.',
            'nip.unique' => 'NIP tersebut telah terdaftar.',
            'foto.file' => 'Berkas foto tidak valid.',
            'foto.image' => 'File yang diunggah harus berupa gambar valid.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'role.in' => 'Role tidak valid. Pilihan yang diperbolehkan hanya Dosen, Penanggung Jawab, atau Tendik.',
        ]);

        if ($validator->fails()) {
            if ($validator->errors()->has('email')) {
                return response()->json(['message' => 'Email sudah digunakan!'], 422);
            }
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $avatarService = app(UserAvatarService::class);
        $movedAvatar = null;

        if ($request->hasFile('foto')) {
            try {
                if ($dosen->user) {
                    $movedAvatar = $avatarService->moveValidatedUpload($dosen->user, $request->file('foto'));
                } else {
                    $extension = $avatarService->validateUploadedImage($request->file('foto'));
                    $imageName = sprintf('d%d_%s.%s', (int) $dosen->id, Str::uuid()->toString(), $extension);
                    $destinationDir = public_path(UserAvatarService::PROFILE_DIRECTORY);
                    if (!is_dir($destinationDir)) {
                        mkdir($destinationDir, 0755, true);
                    }
                    $request->file('foto')->move($destinationDir, $imageName);
                    $movedAvatar = [
                        'relative_path' => UserAvatarService::PROFILE_DIRECTORY . '/' . $imageName,
                        'full_path' => $destinationDir . DIRECTORY_SEPARATOR . $imageName,
                    ];
                }
            } catch (InvalidArgumentException $e) {
                \Illuminate\Support\Facades\Log::warning('Validasi avatar gagal pada updateDataDosen: ' . $e->getMessage(), [
                    'dosen_id' => $dosen->id,
                ]);
                $safeMessage = 'File foto tidak valid. Gunakan gambar JPG, JPEG, PNG, atau WEBP maksimal 2 MB.';

                return response()->json([
                    'message' => $safeMessage,
                    'errors' => ['foto' => [$safeMessage]],
                ], 422);
            }
        }

        try {
            DB::transaction(function () use ($request, $user, $dosen, $avatarService, $movedAvatar): void {
                if ($movedAvatar !== null) {
                    if ($dosen->user) {
                        $avatarService->recordAndSyncAvatar($dosen->user, $movedAvatar['relative_path']);
                    }
                    $dosen->foto_profile = $movedAvatar['relative_path'];
                }

                // NIP hanya boleh diubah Admin
                if ($user->role === 'admin' && $request->nip !== null) {
                    $dosen->nip = $request->nip;
                }

                $dosen->nama_lengkap = $request->namaLengkap;
                $dosen->fakultas = $request->fakultas;
                $dosen->prodi = $request->prodi;
                $dosen->no_telepon = $request->nomerTelpon;

                $dosen->save();

                // Admin dapat mengubah peran dosen menjadi Penanggung Jawab ('penanggung_jawab'), Tendik ('tendik'), atau kembali ke 'dosen'
                if ($user->role === 'admin' && $request->filled('role') && in_array($request->role, ['dosen', 'penanggung_jawab', 'tendik'], true)) {
                    if ($dosen->user) {
                        $oldRole = $dosen->user->role;
                        if ($oldRole !== $request->role) {
                            $dosen->user->role = $request->role;
                            $dosen->user->save();
                            SecurityAuditService::logRoleChange($request, $user, $dosen->user, $oldRole, $request->role);
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            if ($movedAvatar !== null) {
                $avatarService->cleanupFailedUpload($movedAvatar['full_path'], $movedAvatar['relative_path']);
            }

            \Illuminate\Support\Facades\Log::error('Gagal memperbarui data profil dosen: ' . $e->getMessage(), [
                'dosen_id' => $dosen->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json(['message' => 'Terjadi kesalahan saat menyimpan data profil. Silakan coba lagi.'], 500);
        }

        return response()->json(['msg' => 'Data profil berhasil diubah.'], 200);

    }

    public function deleteFotoDosen(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'admin' && (int) ($user->dosen?->id) !== (int) $request->id) {
            SecurityAuditService::logAccessDenied($request, $user, ['admin', 'dosen']);
            return response()->json(['message' => 'Anda tidak memiliki hak akses untuk menghapus foto profil ini.'], 403);
        }

        if ($user->role === 'admin' && $request->boolean('is_self_profile')) {
            $profil = $user->admin;
        } else {
            $profil = Dosen::where('id', $request->id)->first();
        }

        if (!$profil) {
            return response()->json(['message' => 'Data profil tidak ditemukan!'], 404);
        }

        // Jangan menghapus file fisik avatar lama maupun foto default agar riwayat Recent Avatars
        // dan snapshot foto pada notifikasi/komentar tetap aman.
        $profil->foto_profile = '';
        $profil->save();

        return response()->json(['msg' => 'Foto profil berhasil dihapus.'], 200);
    }

    public function addDataDosen(Request $request)
    {
        // Dukung baik namaLengkap maupun nama_lengkap
        if (!$request->has('namaLengkap') && $request->has('nama_lengkap')) {
            $request->merge(['namaLengkap' => $request->input('nama_lengkap')]);
        }

        $request->validate([
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'namaLengkap' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL\s.,\'\-]+$/u',
            ],
            'nip' => [
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'min:8',
                'max:25',
                'unique:dosen,nip',
            ],
            'fakultas' => 'required',
            'prodi' => 'required',
            'no_telepon' => 'nullable|string',
            'foto_profile' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'namaLengkap.required' => 'Nama lengkap wajib diisi.',
            'namaLengkap.string' => 'Nama lengkap harus berupa teks.',
            'namaLengkap.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'namaLengkap.regex' => 'Format nama lengkap tidak valid. Hanya boleh mengandung huruf, spasi, titik, koma, tanda hubung, dan apostrof.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'nip.min' => 'NIP minimal 8 angka.',
            'nip.max' => 'NIP maksimal 25 angka.',
            'nip.unique' => 'NIP tersebut telah terdaftar.',
        ]);

        $user = new User();
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->role = 'dosen';
        $user->save();

        Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $request->namaLengkap,
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
            'nip' => $request->nip,
            'fakultas' => $request->fakultas,
            'prodi' => $request->prodi,
            'no_telepon' => $request->nomerTelepon ?? $request->no_telepon,
        ]);

        return response()->json(['message' => 'Registrasi berhasil.'], 200);
    }

    public function searchDataDosen(Request $request)
    {
        $keyword = $request->get('keyword');

        $query = Dosen::with('user:id,role');

        if ($keyword !== null && trim($keyword) !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('nip', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('fakultas', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('prodi', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('no_telepon', 'LIKE', '%' . $keyword . '%');
            });
        }

        return response()->json($query->get());
    }

    public function downloadDataDosen(Request $request)
    {
        $sort = $request->query('sort', 'az');
        if (!in_array($sort, ['az', 'za', 'default'], true)) {
            $sort = 'az';
        }

        return Excel::download(new DosenExport($sort), 'data_dosen.xlsx');
    }

    public function deleteDataDosen($id)
    {
        $dosenId = null;
        $buktiPath = null;
        $fotoPath = null;
        $feedbackPhotosToClean = [];

        try {
            DB::beginTransaction();

            // Prioritaskan pencocokan user_id terlebih dahulu agar tidak ambigu dengan dosen.id milik pengguna lain (F-02)
            $dosen = Dosen::with('dataKepegawaian')->where('user_id', $id)->first()
                ?? Dosen::with('dataKepegawaian')->where('id', $id)->first();
            $userId = $dosen?->user_id ?? $id;
            $dosenId = $dosen?->id;
            $buktiPath = $dosen?->dataKepegawaian?->bukti_path;
            $fotoPath = $dosen?->dataKepegawaian?->foto_path;

            // N-01: Ambil metadata foto Customer Service sebelum DB cascade agar dapat dibersihkan setelah commit
            $feedbackPhotosToClean = \App\Services\FeedbackReportService::collectPhotoSnapshotsForUser($userId);

            if ($dosen) {
                $dosen->delete();
            } else {
                Dosen::where('user_id', $id)->delete();
            }

            User::where('id', $userId)->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menghapus data dosen: ' . $e->getMessage(), [
                'user_id' => $id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json(['message' => 'Terjadi kesalahan saat menghapus data dosen. Silakan coba lagi.'], 500);
        }

        // F-01 & F-02: Pembersihan file bukti & foto kepegawaian terpisah setelah DB::commit(), dengan validasi direktori & logging warning
        $pathsToClean = array_values(array_filter([$buktiPath, $fotoPath]));
        if ($dosenId !== null && !empty($pathsToClean)) {
            $expectedPrefix = "private/kepegawaian/dosen-{$dosenId}/";
            foreach ($pathsToClean as $rawPath) {
                $normalizedPath = ltrim(str_replace('\\', '/', (string) $rawPath), '/');

                if (str_contains($normalizedPath, '..') || !str_starts_with($normalizedPath, $expectedPrefix)) {
                    \Illuminate\Support\Facades\Log::warning('Penghapusan file bukti kepegawaian dilewati karena path tidak sesuai direktori dosen.', [
                        'dosen_id' => $dosenId,
                        'bukti_path' => $rawPath,
                    ]);
                    continue;
                }

                try {
                    $disk = \Illuminate\Support\Facades\Storage::disk('local');
                    if ($disk->exists($normalizedPath)) {
                        $deleted = $disk->delete($normalizedPath);
                        if (!$deleted) {
                            \Illuminate\Support\Facades\Log::warning('Gagal menghapus file fisik bukti kepegawaian setelah data dosen dihapus.', [
                                'dosen_id' => $dosenId,
                                'bukti_path' => $normalizedPath,
                            ]);
                        }
                    }
                } catch (\Throwable $fileException) {
                    \Illuminate\Support\Facades\Log::warning('Exception saat menghapus file fisik bukti kepegawaian setelah data dosen dihapus: ' . $fileException->getMessage(), [
                        'dosen_id' => $dosenId,
                        'bukti_path' => $normalizedPath,
                    ]);
                }
            }
        }

        // N-01: Bersihkan file foto laporan Customer Service milik user SETELAH DB::commit()
        if (!empty($feedbackPhotosToClean)) {
            \App\Services\FeedbackReportService::cleanupPhotoSnapshots($feedbackPhotosToClean);
        }

        return response()->json(['message' => 'Data dosen berhasil dihapus.'], 200);
    }

    public function readNotifikasi(Request $request)
    {
        $request->validate([
            'id' => 'required|string',
        ]);

        $notifikasi = Notifikasi::find($request->id);
        if (!$notifikasi) {
            return response()->json(['error' => 'Notifikasi tidak ditemukan'], 404);
        }

        if ((int) $notifikasi->user_id !== (int) Auth::id()) {
            \App\Services\SecurityAuditService::logAccessDenied($request, Auth::user(), ['owner']);
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengubah notifikasi ini.'], 403);
        }

        $notifikasi->status = "read";
        $notifikasi->update();

        return response()->json(['message' => 'Notifikasi telah dibaca!'], 200);
    }

    public function readAllNotifikasi()
    {
        Notifikasi::where('user_id', Auth::id())
            ->where('status', 'unread')
            ->update(['status' => 'read']);

        return response()->json(['message' => 'Semua notifikasi telah ditandai sudah dibaca!'], 200);
    }

}