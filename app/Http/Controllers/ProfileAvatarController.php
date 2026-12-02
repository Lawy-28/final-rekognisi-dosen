<?php

namespace App\Http\Controllers;

use App\Models\UserAvatar;
use App\Services\SecurityAuditService;
use App\Services\UserAvatarService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

class ProfileAvatarController extends Controller
{
    public function __construct(
        protected UserAvatarService $avatarService
    ) {}

    /**
     * Mengambil maksimal 6 Recent Avatars milik pengguna yang sedang login.
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();
        $activePath = $this->avatarService->getActiveAvatarPath($user);
        $hasProfile = $this->avatarService->hasWritableProfile($user);
        $recent = $this->avatarService->getRecentAvatars($user, UserAvatarService::RECENT_LIMIT);

        return response()->json([
            'has_profile' => $hasProfile,
            'active_avatar_url' => $activePath ? asset($activePath) : null,
            'avatars' => $recent->map(fn (UserAvatar $avatar) => $this->formatAvatar($avatar, $activePath))->values(),
        ], 200);
    }

    /**
     * Mengunggah avatar baru (hasil crop dari perangkat), menyimpannya dengan nama UUID,
     * dan menyinkronkan ke kolom foto_profile aktif tanpa menghapus foto lama.
     */
    public function upload(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$this->avatarService->hasWritableProfile($user)) {
            return response()->json([
                'message' => 'Profil akun belum tersedia untuk menyimpan foto profil.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'foto' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto.required' => 'Silakan pilih file foto terlebih dahulu.',
            'foto.file' => 'Berkas foto tidak valid.',
            'foto.image' => 'File yang diunggah harus berupa gambar valid.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first('foto') ?: 'File foto tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $saved = $this->avatarService->storeNewAvatar($user, $request->file('foto'));
            $activePath = $saved->file_path;
            $recent = $this->avatarService->getRecentAvatars($user, UserAvatarService::RECENT_LIMIT);

            return response()->json([
                'message' => 'Foto profil berhasil diperbarui.',
                'avatar' => $this->formatAvatar($saved, $activePath),
                'active_avatar_url' => asset($activePath),
                'avatars' => $recent->map(fn (UserAvatar $avatar) => $this->formatAvatar($avatar, $activePath))->values(),
            ], 201);
        } catch (InvalidArgumentException $e) {
            Log::warning('Validasi upload avatar gagal: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'File foto tidak valid. Gunakan gambar JPG, JPEG, PNG, atau WEBP maksimal 2 MB.',
            ], 422);
        } catch (Throwable $e) {
            Log::error('Gagal mengunggah foto profil avatar: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat menyimpan foto profil. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Memilih kembali salah satu Recent Avatar milik pengguna yang sedang login.
     */
    public function select(Request $request, int $avatarId): JsonResponse
    {
        $user = Auth::user();

        if (!$this->avatarService->hasWritableProfile($user)) {
            return response()->json([
                'message' => 'Profil akun belum tersedia untuk mengubah foto profil.',
            ], 422);
        }

        try {
            $selected = $this->avatarService->selectExistingAvatar($user, $avatarId);
            $activePath = $selected->file_path;
            $recent = $this->avatarService->getRecentAvatars($user, UserAvatarService::RECENT_LIMIT);

            return response()->json([
                'message' => 'Avatar berhasil diterapkan.',
                'avatar' => $this->formatAvatar($selected, $activePath),
                'active_avatar_url' => asset($activePath),
                'avatars' => $recent->map(fn (UserAvatar $avatar) => $this->formatAvatar($avatar, $activePath))->values(),
            ], 200);
        } catch (InvalidArgumentException $e) {
            Log::warning('Pemilihan avatar ditolak: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'avatar_id' => $avatarId,
            ]);

            return response()->json([
                'message' => 'Avatar tidak dapat diterapkan karena file tidak tersedia.',
            ], 422);
        } catch (ModelNotFoundException $e) {
            if (UserAvatar::where('id', $avatarId)->exists()) {
                SecurityAuditService::logAccessDenied($request, $user, ['avatar_owner']);
            }

            return response()->json([
                'message' => 'Avatar tidak ditemukan.',
            ], 404);
        } catch (Throwable $e) {
            Log::error('Gagal memilih avatar profil: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'avatar_id' => $avatarId,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat menerapkan avatar. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Format data avatar yang aman untuk frontend (tanpa mengekspos path filesystem internal).
     *
     * @return array<string, mixed>
     */
    protected function formatAvatar(UserAvatar $avatar, ?string $activePath): array
    {
        return [
            'id' => $avatar->id,
            'url' => asset($avatar->file_path),
            'is_active' => $activePath !== null && $avatar->file_path === $activePath,
            'last_used_at' => $avatar->last_used_at?->toIso8601String(),
        ];
    }
}
