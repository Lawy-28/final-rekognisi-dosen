<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAvatar;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class UserAvatarService
{
    public const RECENT_LIMIT = 6;

    public const MAX_FILE_SIZE_BYTES = 2097152; // 2 MB

    public const PROFILE_DIRECTORY = 'storage/images/profiles';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_WEBP,
    ];

    public const DEFAULT_PROTECTED_PATHS = [
        'storage/images/profiles/profile.jpeg',
        'assets/images/profile.jpeg',
    ];

    /**
     * Menentukan model profil aktif yang menyimpan kolom foto_profile sesuai role akun.
     */
    public function resolveProfileModel(User $user): ?Model
    {
        if ($user->role === 'admin') {
            return $user->admin;
        }

        return $user->dosen;
    }

    /**
     * Memeriksa apakah akun memiliki record profil yang mendukung penyimpanan foto aktif.
     */
    public function hasWritableProfile(User $user): bool
    {
        return $this->resolveProfileModel($user) !== null;
    }

    /**
     * Memeriksa apakah file fisik avatar benar-benar ada pada direktori public.
     */
    public function avatarFileExists(?string $relativePath, ?string $basePublicPath = null): bool
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return false;
        }

        $rootPublic = $basePublicPath !== null ? rtrim($basePublicPath, DIRECTORY_SEPARATOR) : public_path();
        $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        $fullPath = $rootPublic . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);

        return is_file($fullPath);
    }

    /**
     * Mengambil path foto profil aktif saat ini jika file fisiknya ada; jika hilang mengembalikan null (fallback aman).
     */
    public function getActiveAvatarPath(User $user, ?string $basePublicPath = null): ?string
    {
        $profile = $this->resolveProfileModel($user);
        $path = $profile?->foto_profile;

        if (!is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        return $this->avatarFileExists($trimmed, $basePublicPath) ? $trimmed : null;
    }

    /**
     * Mengambil maksimal 6 avatar terbaru milik pengguna yang file fisiknya tersedia di disk,
     * berurutan last_used_at DESC, id DESC. Record dengan file hilang dilewati tanpa dihapus dari DB.
     *
     * @return Collection<int, UserAvatar>
     */
    public function getRecentAvatars(User $user, int $limit = self::RECENT_LIMIT, ?string $basePublicPath = null): Collection
    {
        $safeLimit = max(1, $limit);

        $allForUser = UserAvatar::forUser((int) $user->id)
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->get();

        $valid = $allForUser
            ->filter(fn (UserAvatar $avatar) => $this->avatarFileExists($avatar->file_path, $basePublicPath))
            ->take($safeLimit)
            ->values();

        return new Collection($valid->all());
    }

    /**
     * Memvalidasi profil + file lalu memindahkan file ke direktori profiles dengan nama UUID.
     * Digunakan oleh storeNewAvatar() dan pemanggil yang membutuhkan transaksi DB gabungan.
     *
     * @return array{relative_path: string, full_path: string}
     */
    public function moveValidatedUpload(User $user, UploadedFile $file, ?string $basePublicPath = null): array
    {
        if (!$this->hasWritableProfile($user)) {
            throw new InvalidArgumentException('Profil akun belum tersedia untuk menyimpan foto profil.');
        }

        $extension = $this->validateUploadedImage($file);

        $fileName = sprintf('u%d_%s.%s', (int) $user->id, Str::uuid()->toString(), $extension);
        $relativePath = self::PROFILE_DIRECTORY . '/' . $fileName;

        $rootPublic = $basePublicPath !== null ? rtrim($basePublicPath, DIRECTORY_SEPARATOR) : public_path();
        $destinationDir = $rootPublic . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::PROFILE_DIRECTORY);

        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        $file->move($destinationDir, $fileName);

        return [
            'relative_path' => $relativePath,
            'full_path' => $destinationDir . DIRECTORY_SEPARATOR . $fileName,
        ];
    }

    /**
     * Mencatat record UserAvatar baru dan menyinkronkan foto_profile aktif (dijalankan dalam transaksi DB).
     */
    public function recordAndSyncAvatar(User $user, string $relativePath): UserAvatar
    {
        $avatar = UserAvatar::create([
            'user_id' => $user->id,
            'file_path' => $relativePath,
            'last_used_at' => now(),
        ]);

        $this->syncActiveProfileAvatar($user, $relativePath);

        return $avatar;
    }

    /**
     * Membersihkan HANYA file baru yang gagal disimpan ke DB; tidak pernah menghapus file lama atau default.
     */
    public function cleanupFailedUpload(?string $fullPath, ?string $relativePath): void
    {
        if (
            $fullPath !== null
            && $relativePath !== null
            && is_file($fullPath)
            && !$this->isProtectedDefaultPath($relativePath)
        ) {
            @unlink($fullPath);
        }
    }

    /**
     * Menyimpan avatar baru dengan nama unik berbasis UUID, mencatat ke riwayat user_avatars,
     * dan menyinkronkan kolom foto_profile aktif secara transaksional.
     * File avatar lama tidak pernah dihapus otomatis.
     */
    public function storeNewAvatar(User $user, UploadedFile $file, ?string $basePublicPath = null): UserAvatar
    {
        $moved = $this->moveValidatedUpload($user, $file, $basePublicPath);

        try {
            return DB::transaction(function () use ($user, $moved): UserAvatar {
                return $this->recordAndSyncAvatar($user, $moved['relative_path']);
            });
        } catch (Throwable $e) {
            $this->cleanupFailedUpload($moved['full_path'], $moved['relative_path']);
            throw $e;
        }
    }

    /**
     * Memilih kembali avatar yang sudah pernah digunakan milik pengguna terkait,
     * memastikan file fisik tersedia, memperbarui last_used_at, dan menyinkronkan foto_profile aktif.
     */
    public function selectExistingAvatar(User $user, int $avatarId, ?string $basePublicPath = null): UserAvatar
    {
        if (!$this->hasWritableProfile($user)) {
            throw new InvalidArgumentException('Profil akun belum tersedia untuk mengubah foto profil.');
        }

        $avatar = UserAvatar::forUser((int) $user->id)
            ->where('id', $avatarId)
            ->firstOrFail();

        if (!$this->avatarFileExists($avatar->file_path, $basePublicPath)) {
            throw new InvalidArgumentException('File avatar tidak ditemukan di server.');
        }

        return DB::transaction(function () use ($user, $avatar): UserAvatar {
            $this->touchLastUsed($avatar);
            $this->syncActiveProfileAvatar($user, $avatar->file_path);

            return $avatar->fresh();
        });
    }

    /**
     * Memperbarui timestamp last_used_at saat avatar digunakan kembali.
     */
    public function touchLastUsed(UserAvatar $avatar, ?CarbonInterface $timestamp = null): UserAvatar
    {
        $avatar->last_used_at = $timestamp ?? now();
        $avatar->save();

        return $avatar;
    }

    /**
     * Memeriksa apakah path merupakan foto default sistem yang dilindungi.
     */
    public function isProtectedDefaultPath(?string $path): bool
    {
        if ($path === null || trim($path) === '') {
            return true;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');

        return in_array($normalized, self::DEFAULT_PROTECTED_PATHS, true);
    }

    /**
     * Menyinkronkan kolom foto_profile aktif pada tabel dosen/admin tanpa mengubah struktur lama.
     */
    public function syncActiveProfileAvatar(User $user, string $filePath): void
    {
        $profile = $this->resolveProfileModel($user);
        if ($profile) {
            $profile->foto_profile = $filePath;
            $profile->save();
        }
    }

    /**
     * Memvalidasi ukuran, MIME type, ekstensi, dan struktur biner gambar sebenarnya sebelum disimpan.
     */
    public function validateUploadedImage(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new InvalidArgumentException('Berkas foto tidak valid atau gagal diunggah.');
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_FILE_SIZE_BYTES) {
            throw new InvalidArgumentException('Ukuran foto maksimal 2 MB.');
        }

        $mime = strtolower((string) $file->getMimeType());
        if (!in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Format MIME foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.');
        }

        $realPath = $file->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;
        if ($imageInfo === false || !in_array($imageInfo[2] ?? null, self::ALLOWED_IMAGE_TYPES, true)) {
            throw new InvalidArgumentException('File yang diunggah bukan gambar valid (JPG, PNG, atau WEBP).');
        }

        $extension = match ($imageInfo[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension())),
        };

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Ekstensi file foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.');
        }

        return $extension;
    }
}
