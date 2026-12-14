<?php

namespace App\Services;

use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DynamicRekognisiFileService
{
    public const STORAGE_DISK = 'local';
    public const MAX_FILES_PER_SUBMISSION = 10;
    public const MAX_FILE_SIZE_KB = 5120;
    public const MAX_FILE_SIZE_BYTES = 5242880; // 5 MB
    public const MAX_DISPLAY_NAME_LENGTH = 150;

    /**
     * Whitelist MIME aktual (server-side finfo) -> ekstensi kanonik aman.
     *
     * @var array<string, string>
     */
    public const ALLOWED_MIME_TO_EXTENSION = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private readonly DynamicRekognisiSubmissionService $submissionService
    ) {
    }

    /**
     * Hak melihat, preview, dan download evidence mengikuti canViewSubmission() (termasuk kolaborator read-only).
     */
    public function canViewFiles(User $user, DynamicRekognisiSubmission $submission): bool
    {
        return $this->submissionService->canViewSubmission($user, $submission);
    }

    /**
     * Hak upload dan soft-delete evidence mengikuti canEditSubmission() (termasuk blokir arsip, kolaborator, PJ non-pemilik, status Diajukan/Disetujui).
     */
    public function canManageFiles(
        User $user,
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): bool {
        return $this->submissionService->canEditSubmission($user, $definition, $submission);
    }

    /**
     * Ambil daftar evidence aktif (tidak termasuk soft-deleted) beserta relasi uploader tanpa N+1.
     *
     * @return Collection<int, DynamicRekognisiFile>
     */
    public function getActiveFiles(DynamicRekognisiSubmission $submission): Collection
    {
        return $submission->files()
            ->whereNull('form_field_id')
            ->with(['uploader.dosen', 'uploader.admin'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Ambil satu file aktif yang benar-benar terikat pada submission ini (proteksi anti-IDOR & soft-delete).
     * Khusus Lampiran Bukti Umum 4B.6 (`form_field_id IS NULL`).
     */
    public function resolveScopedFile(DynamicRekognisiSubmission $submission, int $fileId): DynamicRekognisiFile
    {
        $file = $submission->files()
            ->whereNull('form_field_id')
            ->whereKey($fileId)
            ->first();

        if (!$file) {
            throw new HttpException(404, 'Berkas bukti tidak ditemukan pada pengajuan ini.');
        }

        return $file;
    }

    /**
     * Pastikan berkas fisik tersedia pada disk privat tanpa membocorkan path internal server.
     */
    public function assertPhysicalFileExists(DynamicRekognisiFile $file): void
    {
        $disk = $this->resolveSafeDisk($file->disk);
        $path = trim((string) $file->file_path);

        if ($path === '' || str_contains($path, '..') || !Storage::disk($disk)->exists($path)) {
            throw new HttpException(404, 'Berkas bukti fisik tidak ditemukan di server.');
        }
    }

    /**
     * Ambil MIME tervalidasi dari metadata server untuk preview inline.
     */
    public function resolvePreviewableMime(DynamicRekognisiFile $file): string
    {
        $mime = strtolower(trim((string) $file->mime_type));
        if (!array_key_exists($mime, self::ALLOWED_MIME_TO_EXTENSION)) {
            throw new HttpException(415, 'Format berkas ini tidak mendukung pratinjau langsung.');
        }

        return $mime;
    }

    /**
     * Kembalikan metadata aman untuk tampilan UI (tanpa file_path fisik maupun disk internal).
     *
     * @return array{
     *     id: int,
     *     nama_file: string,
     *     size_formatted: string,
     *     type_label: string,
     *     mime_type: string,
     *     is_previewable: bool,
     *     uploader_name: string,
     *     uploaded_at: string
     * }
     */
    public function formatFileForUi(DynamicRekognisiFile $file): array
    {
        $mime = strtolower(trim((string) $file->mime_type));
        $typeLabel = match ($mime) {
            'application/pdf' => 'PDF',
            'image/jpeg' => 'JPG',
            'image/png' => 'PNG',
            default => strtoupper(pathinfo((string) $file->nama_file, PATHINFO_EXTENSION) ?: 'FILE'),
        };

        return [
            'id' => (int) $file->id,
            'nama_file' => (string) $file->nama_file,
            'size_formatted' => FileSizeService::formatForRecord(
                $file->file_path,
                $file->size,
                $this->resolveSafeDisk($file->disk)
            ),
            'type_label' => $typeLabel,
            'mime_type' => $mime,
            'is_previewable' => array_key_exists($mime, self::ALLOWED_MIME_TO_EXTENSION),
            'uploader_name' => $file->uploader ? $file->uploader->displayName() : '-',
            'uploaded_at' => $file->created_at?->format('d M Y, H:i') ?? '-',
        ];
    }

    /**
     * Unggah satu atau lebih file evidence ke disk privat ('local') secara transaksional.
     * Jika transaksi DB gagal atau melebihi batas 10 file, seluruh file fisik baru dibersihkan (0 file yatim).
     *
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @return array<int, DynamicRekognisiFile>
     */
    public function uploadFiles(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        array $uploadedFiles,
        User $actor,
        ?string $customDisplayName = null,
        ?Request $request = null
    ): array {
        if (!$this->canManageFiles($actor, $definition, $submission)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['owner', 'admin', 'tendik']);
            }
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk mengunggah bukti pada pengajuan ini.');
        }

        if (empty($uploadedFiles)) {
            throw ValidationException::withMessages([
                'files' => ['Minimal satu berkas bukti wajib dipilih.'],
            ]);
        }

        if (count($uploadedFiles) > self::MAX_FILES_PER_SUBMISSION) {
            throw ValidationException::withMessages([
                'files' => ['Maksimal ' . self::MAX_FILES_PER_SUBMISSION . ' berkas bukti aktif per pengajuan.'],
            ]);
        }

        $preparedPayloads = [];
        foreach ($uploadedFiles as $index => $uploadedFile) {
            if (!$uploadedFile instanceof UploadedFile || !$uploadedFile->isValid()) {
                throw ValidationException::withMessages([
                    'files' => ['Berkas bukti tidak valid atau gagal diunggah.'],
                ]);
            }

            $size = (int) ($uploadedFile->getSize() ?? 0);
            if ($size <= 0 || $size > self::MAX_FILE_SIZE_BYTES) {
                throw ValidationException::withMessages([
                    'files' => ['Ukuran berkas bukti maksimal 5 MB.'],
                ]);
            }

            // Periksa MIME aktual dari file sementara di server (bukan header/ekstensi klien).
            $realMime = strtolower(trim((string) $uploadedFile->getMimeType()));
            if (!array_key_exists($realMime, self::ALLOWED_MIME_TO_EXTENSION)) {
                throw ValidationException::withMessages([
                    'files' => ['Format berkas tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG yang valid.'],
                ]);
            }

            // Defense-in-depth: verifikasi magic bytes isi file aktual agar file palsu (mis. script PHP dinamai .pdf) selalu ditolak.
            $realPath = $uploadedFile->getRealPath();
            if (!is_string($realPath) || !$this->hasValidMagicBytes($realPath, $realMime)) {
                throw ValidationException::withMessages([
                    'files' => ['Isi berkas tidak sesuai dengan format PDF, JPG, JPEG, atau PNG yang sah.'],
                ]);
            }

            $canonicalExt = self::ALLOWED_MIME_TO_EXTENSION[$realMime];
            $rawLabel = (count($uploadedFiles) === 1 && is_string($customDisplayName) && trim($customDisplayName) !== '')
                ? $customDisplayName
                : (string) $uploadedFile->getClientOriginalName();

            $safeDisplayName = $this->sanitizeDisplayName($rawLabel, $canonicalExt);

            $preparedPayloads[] = [
                'file' => $uploadedFile,
                'mime' => $realMime,
                'ext' => $canonicalExt,
                'size' => $size,
                'nama_file' => $safeDisplayName,
                'index' => $index,
            ];
        }

        $storedPaths = [];
        try {
            $directory = 'dynamic-rekognisi/' . (int) $definition->id . '/' . (int) $submission->id;
            foreach ($preparedPayloads as &$item) {
                $physicalName = (string) Str::uuid() . '.' . $item['ext'];
                $storedPath = Storage::disk(self::STORAGE_DISK)->putFileAs($directory, $item['file'], $physicalName);

                if (!is_string($storedPath) || $storedPath === '') {
                    throw new \RuntimeException('Gagal menyimpan berkas bukti ke penyimpanan privat.');
                }

                $item['file_path'] = $storedPath;
                $storedPaths[] = $storedPath;
            }
            unset($item);

            return DB::transaction(function () use ($definition, $submission, $preparedPayloads, $actor) {
                $locked = DynamicRekognisiSubmission::query()
                    ->where('id', $submission->id)
                    ->where('form_definition_id', $definition->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $currentActiveCount = $locked->files()->whereNull('form_field_id')->count();
                if (($currentActiveCount + count($preparedPayloads)) > self::MAX_FILES_PER_SUBMISSION) {
                    throw ValidationException::withMessages([
                        'files' => [
                            'Jumlah berkas bukti melebihi batas maksimal ' . self::MAX_FILES_PER_SUBMISSION . ' file aktif per pengajuan.',
                        ],
                    ]);
                }

                $created = [];
                foreach ($preparedPayloads as $payload) {
                    $created[] = $this->storeFileRecord($locked, $actor, $payload);
                }

                return $created;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $orphanPath) {
                try {
                    if (Storage::disk(self::STORAGE_DISK)->exists($orphanPath)) {
                        Storage::disk(self::STORAGE_DISK)->delete($orphanPath);
                    }
                } catch (\Throwable) {
                    // Jangan menutupi exception asli
                }
            }

            throw $e;
        }
    }

    /**
     * Soft-delete satu file evidence secara aman (tanpa mass delete & mempertahankan file fisik untuk retensi).
     */
    public function deleteFile(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        int $fileId,
        User $actor,
        ?Request $request = null
    ): void {
        if (!$this->canManageFiles($actor, $definition, $submission)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['owner', 'admin', 'tendik']);
            }
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk menghapus bukti pada pengajuan ini.');
        }

        DB::transaction(function () use ($definition, $submission, $fileId) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            $file = $locked->files()
                ->whereNull('form_field_id')
                ->whereKey($fileId)
                ->first();

            if (!$file) {
                throw new HttpException(404, 'Berkas bukti tidak ditemukan pada pengajuan ini.');
            }

            // Single-model soft delete; file fisik dipertahankan sesuai kebijakan retensi 4B.6.
            $file->delete();
        });
    }

    /**
     * Sanitasi nama tampilan (maks 150 karakter, bebas path separator & karakter kontrol).
     */
    public function sanitizeDisplayName(string $rawName, string $canonicalExt): string
    {
        // Hapus karakter kontrol ASCII dan path separator
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $rawName) ?? '';
        $cleaned = str_replace(['\\', '/'], '_', $cleaned);
        $cleaned = preg_replace('/\.{2,}/', '.', $cleaned) ?? '';
        $cleaned = basename($cleaned);
        $cleaned = trim($cleaned, " .\t\n\r\0\x0B");

        // Lepaskan ekstensi lama bila ada agar ekstensi tampilan konsisten dengan ekstensi kanonik
        $base = pathinfo($cleaned, PATHINFO_FILENAME);
        $base = preg_replace('/[^\pL\pN\s\-_().,]+/u', '_', (string) $base) ?? '';
        $base = trim($base, " ._-");

        if ($base === '') {
            $base = 'bukti-' . now()->format('Ymd-His');
        }

        $suffix = '.' . strtolower($canonicalExt);
        $maxBaseLength = max(1, self::MAX_DISPLAY_NAME_LENGTH - mb_strlen($suffix));
        if (mb_strlen($base) > $maxBaseLength) {
            $base = rtrim(mb_substr($base, 0, $maxBaseLength), " ._-");
            if ($base === '') {
                $base = 'bukti';
            }
        }

        return $base . $suffix;
    }

    /**
     * Dipisah menjadi protected agar rollback transaksi upload dapat diuji langsung pada feature test.
     *
     * @param  array{nama_file: string, file_path: string, mime: string, size: int}  $payload
     */
    protected function storeFileRecord(
        DynamicRekognisiSubmission $submission,
        User $actor,
        array $payload
    ): DynamicRekognisiFile {
        $file = new DynamicRekognisiFile();
        $file->submission_id = $submission->id;
        $file->form_field_id = null;
        $file->disk = self::STORAGE_DISK;
        $file->nama_file = $payload['nama_file'];
        $file->file_path = $payload['file_path'];
        $file->mime_type = $payload['mime'];
        $file->size = $payload['size'];
        $file->uploaded_by = $actor->id;
        $file->save();

        return $file;
    }

    private function hasValidMagicBytes(string $realPath, string $expectedMime): bool
    {
        if (!is_file($realPath) || !is_readable($realPath)) {
            return false;
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            $header = fread($handle, 16);
        } finally {
            fclose($handle);
        }

        if (!is_string($header) || $header === '') {
            return false;
        }

        return match ($expectedMime) {
            'application/pdf' => str_starts_with($header, '%PDF-'),
            'image/jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            default => false,
        };
    }

    private function resolveSafeDisk(?string $disk): string
    {
        return $disk === self::STORAGE_DISK ? self::STORAGE_DISK : self::STORAGE_DISK;
    }
}
