<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class FileSizeService
{
    public const BYTES_PER_KB = 1024;
    public const BYTES_PER_MB = 1048576; // 1024 * 1024
    public const UNAVAILABLE_LABEL = 'Ukuran tidak tersedia';

    /**
     * Ambil ukuran file sebenarnya (dalam byte) dari penyimpanan menggunakan Storage Laravel
     * atau path publik aplikasi. Mengembalikan null jika berkas tidak ditemukan atau tidak dapat diakses.
     */
    public static function resolveBytes(?string $relativePath, mixed $storedSize = null, ?string $disk = null): ?int
    {
        $path = is_string($relativePath) ? trim($relativePath) : '';

        if ($path === '') {
            return null;
        }

        // 1. Jika disk Storage Laravel ditentukan secara eksplisit (mis. 'public' untuk Rekognisi Lainnya)
        if ($disk !== null && $disk !== '') {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    $size = Storage::disk($disk)->size($path);
                    return is_int($size) && $size >= 0 ? $size : null;
                }
            } catch (\Throwable) {
                return null;
            }

            return null;
        }

        // 2. Cek melalui Laravel Storage disk 'public' jika path berawalan 'storage/'
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($normalized, 'storage/')) {
            $publicDiskPath = substr($normalized, strlen('storage/'));
            try {
                if ($publicDiskPath !== '' && Storage::disk('public')->exists($publicDiskPath)) {
                    $size = Storage::disk('public')->size($publicDiskPath);
                    return is_int($size) && $size >= 0 ? $size : null;
                }
            } catch (\Throwable) {
                // Lanjutkan pengecekan ke public_path
            }
        }

        // 3. Cek berkas fisik pada public_path (lokasi penyimpanan utama Sumber Daya & File* rekognisi)
        try {
            $fullPublicPath = public_path($normalized);
            if (is_file($fullPublicPath) && is_readable($fullPublicPath)) {
                $size = @filesize($fullPublicPath);
                if ($size !== false && $size >= 0) {
                    return (int) $size;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        // 4. Fallback cek pada disk default Storage Laravel
        try {
            if (Storage::exists($normalized)) {
                $size = Storage::size($normalized);
                return is_int($size) && $size >= 0 ? $size : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Format ukuran byte menjadi satuan KB (< 1 MB) atau MB (>= 1 MB) maksimal 2 angka desimal.
     * Jika null atau tidak valid, mengembalikan 'Ukuran tidak tersedia'.
     */
    public static function formatBytes(?int $bytes): string
    {
        if ($bytes === null || $bytes < 0) {
            return self::UNAVAILABLE_LABEL;
        }

        if ($bytes >= self::BYTES_PER_MB) {
            return number_format($bytes / self::BYTES_PER_MB, 2, '.', '') . ' MB';
        }

        return number_format($bytes / self::BYTES_PER_KB, 2, '.', '') . ' KB';
    }

    /**
     * Resolusi dan format ukuran berkas langsung dari path penyimpanan & metadata.
     */
    public static function formatForRecord(?string $relativePath, mixed $storedSize = null, ?string $disk = null): string
    {
        return self::formatBytes(self::resolveBytes($relativePath, $storedSize, $disk));
    }
}
