<?php

namespace App\Services;

use App\Models\FeedbackReport;
use App\Models\FeedbackReportPhoto;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FeedbackReportService
{
    public const PRIVATE_DISK = 'local';
    public const STORAGE_DIR = 'feedback-reports';
    public const MAX_PHOTOS = 5;
    public const MAX_PHOTO_SIZE_BYTES = 5242880; // 5 MB
    public const MAX_CHARACTERS = 500;
    public const MAX_IMAGE_WIDTH = 8000;
    public const MAX_IMAGE_HEIGHT = 8000;
    public const MAX_IMAGE_PIXELS = 40000000;

    /**
     * Format gambar raster aman yang diizinkan (menolak SVG, GIF, PDF, DOC, XLS, ZIP, video, dll.).
     *
     * @var array<string, array{mimes: array<int, string>, image_type: int}>
     */
    public const ALLOWED_IMAGE_FORMATS = [
        'png' => [
            'mimes' => ['image/png'],
            'image_type' => IMAGETYPE_PNG,
        ],
        'jpg' => [
            'mimes' => ['image/jpeg'],
            'image_type' => IMAGETYPE_JPEG,
        ],
        'jpeg' => [
            'mimes' => ['image/jpeg'],
            'image_type' => IMAGETYPE_JPEG,
        ],
        'webp' => [
            'mimes' => ['image/webp'],
            'image_type' => IMAGETYPE_WEBP,
        ],
    ];

    /**
     * Normalisasi baris baru (\r\n dan \r menjadi \n) agar konsisten dengan textarea browser.
     */
    public static function normalizeLineEndings(?string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", (string) $text);
    }

    /**
     * Hitung jumlah karakter visual (Unicode grapheme cluster, UAX #29) secara konsisten dengan
     * frontend (`Intl.Segmenter('id', { granularity: 'grapheme' })`):
     * huruf, angka, simbol, spasi, baris baru, dan satu emoji (termasuk emoji gabungan) = 1 karakter.
     */
    public static function countCharacters(?string $text): int
    {
        $normalized = self::normalizeLineEndings($text);
        if ($normalized === '') {
            return 0;
        }

        if (function_exists('grapheme_strlen')) {
            $graphemeCount = grapheme_strlen($normalized);
            if (is_int($graphemeCount)) {
                return $graphemeCount;
            }
        }

        return mb_strlen($normalized, 'UTF-8');
    }

    /**
     * Cek apakah pengguna boleh mengirim laporan/saran (hanya 4 role operasional, bukan Super Admin).
     */
    public static function canSubmit(?User $user): bool
    {
        if (! $user || $user->isInSuperAdminMode()) {
            return false;
        }

        return in_array($user->role, ['admin', 'dosen', 'penanggung_jawab', 'tendik'], true);
    }

    /**
     * Cek apakah pengguna boleh melihat daftar, detail, dan foto laporan (HANYA Admin FTI operasional).
     */
    public static function canManageReports(?User $user): bool
    {
        if (! $user || $user->isInSuperAdminMode()) {
            return false;
        }

        return $user->role === 'admin';
    }

    /**
     * Validasi dan simpan laporan beserta maksimal 5 foto ke private storage dalam transaksi DB.
     *
     * @param  array<int, UploadedFile>  $photos
     *
     * @throws ValidationException
     */
    public function createReport(User $user, string $description, array $photos = [], ?string $pageUrl = null): FeedbackReport
    {
        $normalizedDescription = self::normalizeLineEndings($description);
        $charCount = self::countCharacters($normalizedDescription);

        if (trim($normalizedDescription) === '' || $charCount <= 0) {
            throw ValidationException::withMessages([
                'description' => 'Silakan tulis deskripsi masalah atau saran terlebih dahulu.',
            ]);
        }

        if ($charCount > self::MAX_CHARACTERS) {
            throw ValidationException::withMessages([
                'description' => 'Deskripsi melebihi batas maksimal ' . self::MAX_CHARACTERS . ' karakter (saat ini ' . $charCount . ' karakter).',
            ]);
        }

        $photoList = array_values(array_filter($photos, fn ($item) => $item !== null));
        if (count($photoList) > self::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'Maksimal ' . self::MAX_PHOTOS . ' foto dalam satu laporan.',
            ]);
        }

        $validatedPhotos = [];
        foreach ($photoList as $idx => $file) {
            if (! $file instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'photos.' . $idx => 'Berkas foto tidak valid.',
                ]);
            }

            $validatedPhotos[] = [
                'file' => $file,
                'meta' => $this->validateUploadedPhoto($file, $idx),
            ];
        }

        $reporterName = $this->resolveReporterDisplayName($user);
        $safePageUrl = $this->sanitizePageUrl($pageUrl);
        $storedPaths = [];

        try {
            $report = DB::transaction(function () use (
                $user,
                $reporterName,
                $normalizedDescription,
                $charCount,
                $safePageUrl,
                $validatedPhotos,
                &$storedPaths
            ): FeedbackReport {
                $report = FeedbackReport::create([
                    'user_id' => $user->id,
                    'reporter_name' => $reporterName,
                    'reporter_role' => $user->role,
                    'description' => $normalizedDescription,
                    'word_count' => $charCount,
                    'page_url' => $safePageUrl,
                ]);

                $dir = self::STORAGE_DIR . '/' . $report->id;

                foreach ($validatedPhotos as $idx => $entry) {
                    /** @var UploadedFile $uploaded */
                    $uploaded = $entry['file'];
                    $meta = $entry['meta'];

                    $uuidName = Str::uuid()->toString() . '.' . $meta['extension'];
                    $stored = Storage::disk(self::PRIVATE_DISK)->putFileAs($dir, $uploaded, $uuidName);

                    if ($stored === false) {
                        throw ValidationException::withMessages([
                            'photos.' . $idx => 'Gagal menyimpan foto ke penyimpanan privat.',
                        ]);
                    }

                    $relativePath = $dir . '/' . $uuidName;
                    $storedPaths[] = $relativePath;

                    FeedbackReportPhoto::create([
                        'feedback_report_id' => $report->id,
                        'original_name' => $meta['display_name'],
                        'file_path' => $relativePath,
                        'disk' => self::PRIVATE_DISK,
                        'mime_type' => $meta['mime_type'],
                        'size' => $meta['size'],
                        'sort_order' => $idx + 1,
                    ]);
                }

                return $report->load('photos');
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $orphanPath) {
                if (self::isSafeStoredPhotoLocation(self::PRIVATE_DISK, $orphanPath)) {
                    try {
                        Storage::disk(self::PRIVATE_DISK)->delete($orphanPath);
                    } catch (\Throwable $cleanupError) {
                        Log::warning('Gagal membersihkan file yatim laporan saat rollback transaksi.', [
                            'file_path' => $orphanPath,
                            'error' => $cleanupError->getMessage(),
                        ]);
                    }
                }
            }

            throw $e;
        }

        // Kirim notifikasi ke seluruh akun Admin FTI operasional SETELAH transaksi DB berhasil commit
        $this->notifyAdminsNewReport($report, $user);

        return $report;
    }

    /**
     * Hapus laporan secara permanen beserta seluruh foto terkait & notifikasinya.
     * Snapshot foto diambil sebelum penghapusan DB, lalu file fisik dibersihkan HANYA setelah DB::commit().
     */
    public function deleteReport(FeedbackReport $report): void
    {
        $photosToClean = [];

        DB::transaction(function () use ($report, &$photosToClean): void {
            $photosToClean = $report->photos()
                ->get(['id', 'feedback_report_id', 'disk', 'file_path'])
                ->all();

            Notifikasi::where('url', 'laporan-saran/' . $report->id)->delete();

            // Hindari event deleting menghapus file fisik sebelum DB::commit() berhasil
            FeedbackReport::withoutEvents(function () use ($report): void {
                $report->delete();
            });
        });

        if (! empty($photosToClean)) {
            self::cleanupPhotoSnapshots($photosToClean);
        }
    }

    /**
     * Kirim notifikasi laporan baru ke seluruh akun Admin FTI operasional (termasuk yang memiliki izin Super Admin)
     * ketika pelapor adalah Dosen, Penanggung Jawab, atau Tendik.
     */
    private function notifyAdminsNewReport(FeedbackReport $report, User $sender): void
    {
        if (! in_array($sender->role, ['dosen', 'penanggung_jawab', 'tendik'], true)) {
            return;
        }

        try {
            $adminIds = User::query()
                ->where('role', 'admin')
                ->where('id', '!=', $sender->id)
                ->pluck('id')
                ->unique()
                ->values();

            if ($adminIds->isEmpty()) {
                return;
            }

            $senderProfil = $sender->getTableDatabase();
            $senderPhoto = (string) ($senderProfil?->foto_profile ?? '');
            $summary = Str::limit(preg_replace('/\s+/u', ' ', trim($report->description)) ?? '', 100);
            $now = now();
            $targetUrl = 'laporan-saran/' . $report->id;

            $rows = [];
            foreach ($adminIds as $adminId) {
                $rows[] = [
                    'user_id' => (int) $adminId,
                    'nama_pengirim' => $report->reporter_name,
                    'profile_pengirim' => $senderPhoto,
                    'komentar' => 'Laporan & Saran baru: ' . $summary,
                    'status' => 'unread',
                    'url' => $targetUrl,
                    'created_at' => $now,
                ];
            }

            Notifikasi::insert($rows);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi laporan baru ke Admin FTI.', [
                'report_id' => $report->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Validasi ketat lokasi file foto tersimpan (hanya disk 'local' dan prefix 'feedback-reports/' tanpa traversal).
     */
    public static function isSafeStoredPhotoLocation(?string $disk, ?string $filePath): bool
    {
        if ($disk !== self::PRIVATE_DISK) {
            return false;
        }

        $path = trim((string) $filePath);
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }

        return str_starts_with($path, self::STORAGE_DIR . '/');
    }

    /**
     * Ambil snapshot metadata foto laporan milik suatu user SEBELUM penghapusan akun (DB cascade).
     * Aman dipanggil meskipun tabel feedback_reports belum dimigrasi.
     *
     * @return array<int, FeedbackReportPhoto>
     */
    public static function collectPhotoSnapshotsForUser(int|string|null $userId): array
    {
        if ($userId === null || ! is_numeric($userId)) {
            return [];
        }

        if (! Schema::hasTable('feedback_reports') || ! Schema::hasTable('feedback_report_photos')) {
            return [];
        }

        return FeedbackReportPhoto::query()
            ->whereIn('feedback_report_id', FeedbackReport::query()->select('id')->where('user_id', (int) $userId))
            ->get(['id', 'feedback_report_id', 'disk', 'file_path'])
            ->all();
    }

    /**
     * Bersihkan sekumpulan snapshot foto laporan secara aman SETELAH transaksi penghapusan akun berhasil commit.
     *
     * @param  array<int, FeedbackReportPhoto>  $photos
     */
    public static function cleanupPhotoSnapshots(array $photos): int
    {
        $deletedCount = 0;
        foreach ($photos as $photo) {
            if ($photo instanceof FeedbackReportPhoto && self::deleteStoredPhotoFile($photo)) {
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    /**
     * Hapus file fisik foto secara aman pada disk privat dengan validasi prefix & error handling.
     * Catatan: operasi mass delete melalui query builder atau DB cascade tidak memicu event Eloquent.
     */
    public static function deleteStoredPhotoFile(FeedbackReportPhoto $photo): bool
    {
        if (! self::isSafeStoredPhotoLocation($photo->disk, $photo->file_path)) {
            Log::warning('Penghapusan file foto laporan dilewati karena disk atau path tidak valid.', [
                'photo_id' => $photo->id,
                'disk' => $photo->disk,
            ]);

            return false;
        }

        try {
            return Storage::disk(self::PRIVATE_DISK)->delete($photo->file_path);
        } catch (\Throwable $e) {
            Log::warning('Gagal menghapus file fisik foto laporan dari private storage.', [
                'photo_id' => $photo->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Validasi ketat foto: ekstensi, ukuran <= 5 MB, MIME aktual (finfo), magic bytes, dan struktur gambar (getimagesize).
     *
     * @return array{extension: string, mime_type: string, size: int, display_name: string}
     *
     * @throws ValidationException
     */
    private function validateUploadedPhoto(UploadedFile $file, int $index): array
    {
        $fieldKey = 'photos.' . $index;
        $formatMsg = 'Format foto tidak didukung. Hanya diperbolehkan PNG, JPG, JPEG, atau WEBP.';
        $sizeMsg = 'Ukuran setiap foto maksimal 5 MB.';

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $fieldKey => 'Berkas foto tidak valid atau gagal diunggah.',
            ]);
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! array_key_exists($ext, self::ALLOWED_IMAGE_FORMATS)) {
            throw ValidationException::withMessages([$fieldKey => $formatMsg]);
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            throw ValidationException::withMessages([$fieldKey => 'Berkas foto kosong atau rusak.']);
        }

        if ($size > self::MAX_PHOTO_SIZE_BYTES) {
            throw ValidationException::withMessages([$fieldKey => $sizeMsg]);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([$fieldKey => 'Berkas foto tidak dapat dibaca.']);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) ($finfo->file($realPath) ?: ''));

        $spec = self::ALLOWED_IMAGE_FORMATS[$ext];
        if (! in_array($detectedMime, $spec['mimes'], true)) {
            throw ValidationException::withMessages([$fieldKey => 'Isi file tidak sesuai dengan format gambar yang diizinkan.']);
        }

        $head = @file_get_contents($realPath, false, null, 0, 12);
        if (! is_string($head) || strlen($head) < 4 || ! $this->matchesImageSignature($ext, $head)) {
            throw ValidationException::withMessages([$fieldKey => 'Signature berkas gambar tidak valid atau file menyamar sebagai gambar.']);
        }

        $imageInfo = @getimagesize($realPath);
        if (
            ! is_array($imageInfo)
            || empty($imageInfo[0])
            || empty($imageInfo[1])
            || ($imageInfo[2] ?? null) !== $spec['image_type']
        ) {
            throw ValidationException::withMessages([$fieldKey => 'Struktur berkas gambar tidak valid atau rusak.']);
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        if (
            $width <= 0
            || $height <= 0
            || $width > self::MAX_IMAGE_WIDTH
            || $height > self::MAX_IMAGE_HEIGHT
            || ($width * $height) > self::MAX_IMAGE_PIXELS
        ) {
            throw ValidationException::withMessages([
                $fieldKey => 'Dimensi foto terlalu besar. Maksimal ' . self::MAX_IMAGE_WIDTH . ' × ' . self::MAX_IMAGE_HEIGHT . ' piksel (maksimal 40 juta piksel).',
            ]);
        }

        return [
            'extension' => $ext === 'jpeg' ? 'jpg' : $ext,
            'mime_type' => $spec['mimes'][0],
            'size' => $size,
            'display_name' => $this->sanitizeDisplayFilename($file->getClientOriginalName(), $ext, $index + 1),
        ];
    }

    private function matchesImageSignature(string $ext, string $head): bool
    {
        if ($ext === 'png') {
            return str_starts_with($head, "\x89PNG\r\n\x1A\n");
        }

        if ($ext === 'jpg' || $ext === 'jpeg') {
            return str_starts_with($head, "\xFF\xD8\xFF");
        }

        if ($ext === 'webp') {
            return strlen($head) >= 12
                && substr($head, 0, 4) === 'RIFF'
                && substr($head, 8, 4) === 'WEBP';
        }

        return false;
    }

    private function sanitizeDisplayFilename(string $originalName, string $ext, int $number): string
    {
        $base = pathinfo(basename($originalName), PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9._\-\s]/', '', $base) ?? '';
        $base = trim(preg_replace('/\s+/', ' ', $base) ?? '');
        if ($base === '') {
            $base = 'lampiran-foto-' . $number;
        }
        $base = Str::limit($base, 160, '');

        return $base . '.' . $ext;
    }

    private function resolveReporterDisplayName(User $user): string
    {
        $raw = trim((string) $user->displayName());
        if ($user->role === 'admin' && preg_match('/^admin\s+yarsi$/i', $raw)) {
            return 'Admin FTI';
        }

        return $raw !== '' ? $raw : 'Pengguna';
    }

    private function sanitizePageUrl(?string $pageUrl): ?string
    {
        $clean = trim((string) $pageUrl);
        if ($clean === '') {
            return null;
        }

        // Hanya izinkan path relatif internal atau URL http/https yang valid
        if (str_starts_with($clean, '/')) {
            return Str::limit($clean, 500, '');
        }

        if (preg_match('/^https?:\/\//i', $clean)) {
            $parsedPath = parse_url($clean, PHP_URL_PATH);
            $parsedQuery = parse_url($clean, PHP_URL_QUERY);
            if (is_string($parsedPath) && $parsedPath !== '') {
                $pathOnly = $parsedPath . ($parsedQuery ? '?' . $parsedQuery : '');

                return Str::limit($pathOnly, 500, '');
            }
        }

        return null;
    }
}
