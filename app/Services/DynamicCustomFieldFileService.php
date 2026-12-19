<?php

namespace App\Services;

use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use ZipArchive;

/**
 * Service khusus pengelolaan Custom Field bertipe Upload Dokumen (`file`) pada Dynamic Rekognition (M2 - Opsi A).
 *
 * Terisolasi penuh dari Lampiran Bukti Umum 4B.6 (`DynamicRekognisiFileService`):
 * - Hanya mengelola record `dynamic_rekognisi_files` dengan `form_field_id IS NOT NULL`.
 * - Kuota, validasi format/ukuran/jumlah, preview, download, dan penghapusan dibatasi per submission dan per field.
 */
class DynamicCustomFieldFileService
{
    public const STORAGE_DISK = 'local';
    public const MIN_SIZE_MB = 1;
    public const MAX_SIZE_MB = 10;
    public const DEFAULT_SIZE_MB = 5;
    public const MIN_FILES = 1;
    public const MAX_FILES = 10;
    public const DEFAULT_MAX_FILES = 1;
    public const MAX_DISPLAY_NAME_LENGTH = 150;

    /**
     * 11 format dokumen yang didukung (tanpa ZIP/RAR).
     *
     * @var list<string>
     */
    public const SUPPORTED_EXTENSIONS = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'jpg',
        'jpeg',
        'png',
        'webp',
    ];

    /**
     * Format bawaan ketika Super Admin membuat field Upload Dokumen baru.
     *
     * @var list<string>
     */
    public const DEFAULT_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    /**
     * MIME yang diizinkan untuk pratinjau inline di browser (hanya PDF dan gambar).
     *
     * @var array<string, string>
     */
    public const PREVIEWABLE_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Pemetaan ekstensi -> MIME kanonik yang disimpan di database.
     *
     * @var array<string, string>
     */
    public const EXTENSION_TO_CANONICAL_MIME = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * Daftar MIME server-side (finfo) yang diterima per ekstensi sebelum verifikasi magic bytes / struktur OOXML.
     *
     * @var array<string, list<string>>
     */
    private const EXTENSION_ALLOWED_SERVER_MIMES = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/cdfv2', 'application/x-ole-storage', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/cdfv2', 'application/x-ole-storage', 'application/octet-stream'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/cdfv2', 'application/x-ole-storage', 'application/octet-stream'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
        ],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    public function __construct(
        private readonly DynamicRekognisiSubmissionService $submissionService
    ) {
    }

    /**
     * Validasi dan bangun struktur JSON konfigurasi field `file` untuk disimpan di `form_fields.options`.
     *
     * @return array{allowed_extensions: list<string>, max_size_mb: int, max_files: int}
     *
     * @throws ValidationException
     */
    public static function validateAndBuildFieldConfig(Request $request): array
    {
        $rawExts = $request->input('file_allowed_extensions', []);
        if (!is_array($rawExts)) {
            $rawExts = [];
        }

        $normalizedExts = [];
        foreach ($rawExts as $ext) {
            if (!is_string($ext)) {
                continue;
            }
            $clean = strtolower(trim($ext));
            if ($clean === '') {
                continue;
            }
            if (!in_array($clean, self::SUPPORTED_EXTENSIONS, true)) {
                throw ValidationException::withMessages([
                    'file_allowed_extensions' => 'Format file "' . $clean . '" tidak didukung.',
                ]);
            }
            if (!in_array($clean, $normalizedExts, true)) {
                $normalizedExts[] = $clean;
            }
        }

        if (empty($normalizedExts)) {
            throw ValidationException::withMessages([
                'file_allowed_extensions' => 'Pilih minimal satu format file yang diizinkan untuk field Upload Dokumen.',
            ]);
        }

        $rawMaxSize = $request->input('file_max_size_mb', self::DEFAULT_SIZE_MB);
        $rawMaxFiles = $request->input('file_max_files', self::DEFAULT_MAX_FILES);

        if (!is_numeric($rawMaxSize) || (int) $rawMaxSize != $rawMaxSize || (int) $rawMaxSize < self::MIN_SIZE_MB || (int) $rawMaxSize > self::MAX_SIZE_MB) {
            throw ValidationException::withMessages([
                'file_max_size_mb' => 'Ukuran maksimum file harus berupa bilangan bulat antara ' . self::MIN_SIZE_MB . ' sampai ' . self::MAX_SIZE_MB . ' MB.',
            ]);
        }

        if (!is_numeric($rawMaxFiles) || (int) $rawMaxFiles != $rawMaxFiles || (int) $rawMaxFiles < self::MIN_FILES || (int) $rawMaxFiles > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'file_max_files' => 'Jumlah maksimum file harus berupa bilangan bulat antara ' . self::MIN_FILES . ' sampai ' . self::MAX_FILES . ' file.',
            ]);
        }

        return [
            'allowed_extensions' => $normalizedExts,
            'max_size_mb' => (int) $rawMaxSize,
            'max_files' => (int) $rawMaxFiles,
        ];
    }

    /**
     * Ekstrak konfigurasi aman dari `form_fields.options` untuk field bertipe `file`.
     *
     * @return array{allowed_extensions: list<string>, max_size_mb: int, max_files: int}
     */
    public static function extractFieldConfig(FormField|array|null $fieldOrOptions): array
    {
        $raw = $fieldOrOptions instanceof FormField
            ? $fieldOrOptions->options
            : $fieldOrOptions;

        if (!is_array($raw)) {
            return [
                'allowed_extensions' => self::DEFAULT_EXTENSIONS,
                'max_size_mb' => self::DEFAULT_SIZE_MB,
                'max_files' => self::DEFAULT_MAX_FILES,
            ];
        }

        $exts = [];
        if (isset($raw['allowed_extensions']) && is_array($raw['allowed_extensions'])) {
            foreach ($raw['allowed_extensions'] as $ext) {
                $clean = strtolower(trim((string) $ext));
                if (in_array($clean, self::SUPPORTED_EXTENSIONS, true) && !in_array($clean, $exts, true)) {
                    $exts[] = $clean;
                }
            }
        }
        if (empty($exts)) {
            $exts = self::DEFAULT_EXTENSIONS;
        }

        $maxSize = isset($raw['max_size_mb']) && is_numeric($raw['max_size_mb'])
            ? max(self::MIN_SIZE_MB, min(self::MAX_SIZE_MB, (int) $raw['max_size_mb']))
            : self::DEFAULT_SIZE_MB;

        $maxFiles = isset($raw['max_files']) && is_numeric($raw['max_files'])
            ? max(self::MIN_FILES, min(self::MAX_FILES, (int) $raw['max_files']))
            : self::DEFAULT_MAX_FILES;

        return [
            'allowed_extensions' => $exts,
            'max_size_mb' => $maxSize,
            'max_files' => $maxFiles,
        ];
    }

    public function canViewFiles(User $user, DynamicRekognisiSubmission $submission): bool
    {
        return $this->submissionService->canViewSubmission($user, $submission);
    }

    public function canManageFiles(
        User $user,
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): bool {
        return $this->submissionService->canEditSubmission($user, $definition, $submission);
    }

    /**
     * Ambil seluruh file aktif milik Custom Field (`form_field_id IS NOT NULL`), dikelompokkan berdasarkan `form_field_id`.
     *
     * @return Collection<int, Collection<int, DynamicRekognisiFile>>
     */
    public function getActiveFilesGroupedByField(DynamicRekognisiSubmission $submission): Collection
    {
        return $submission->files()
            ->whereNotNull('form_field_id')
            ->with(['uploader.dosen', 'uploader.admin'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('form_field_id');
    }

    /**
     * Ambil satu file aktif yang terikat secara ketat pada submission DAN field tertentu (anti-IDOR).
     */
    public function resolveScopedFieldFile(
        DynamicRekognisiSubmission $submission,
        int $fieldId,
        int $fileId
    ): DynamicRekognisiFile {
        $file = $submission->files()
            ->where('form_field_id', $fieldId)
            ->whereKey($fileId)
            ->first();

        if (!$file) {
            throw new HttpException(404, 'Dokumen tidak ditemukan pada field dan pengajuan ini.');
        }

        return $file;
    }

    public function assertPhysicalFileExists(DynamicRekognisiFile $file): void
    {
        $disk = $this->resolveSafeDisk($file->disk);
        $path = trim((string) $file->file_path);

        if ($path === '' || str_contains($path, '..') || !Storage::disk($disk)->exists($path)) {
            throw new HttpException(404, 'Berkas dokumen fisik tidak ditemukan di server.');
        }
    }

    /**
     * Preview inline hanya diizinkan untuk PDF dan gambar (JPG/JPEG/PNG/WEBP).
     * Dokumen Office (DOC/DOCX/XLS/XLSX/PPT/PPTX) wajib diunduh sebagai attachment.
     */
    public function resolvePreviewableMime(DynamicRekognisiFile $file): string
    {
        $mime = strtolower(trim((string) $file->mime_type));
        if (!array_key_exists($mime, self::PREVIEWABLE_MIMES)) {
            throw new HttpException(415, 'Format dokumen Office tidak mendukung pratinjau langsung. Silakan unduh dokumen.');
        }

        return $mime;
    }

    /**
     * Format metadata aman untuk UI (tanpa mengekspos `file_path` maupun `disk` internal).
     *
     * @return array{
     *     id: int,
     *     form_field_id: int,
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
        $ext = strtoupper(pathinfo((string) $file->nama_file, PATHINFO_EXTENSION) ?: 'FILE');
        $typeLabel = match ($mime) {
            'application/pdf' => 'PDF',
            'image/jpeg' => 'JPG',
            'image/png' => 'PNG',
            'image/webp' => 'WEBP',
            'application/msword' => 'DOC',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'DOCX',
            'application/vnd.ms-excel' => 'XLS',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'XLSX',
            'application/vnd.ms-powerpoint' => 'PPT',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'PPTX',
            default => $ext,
        };

        return [
            'id' => (int) $file->id,
            'form_field_id' => (int) $file->form_field_id,
            'nama_file' => (string) $file->nama_file,
            'size_formatted' => FileSizeService::formatForRecord(
                $file->file_path,
                $file->size,
                $this->resolveSafeDisk($file->disk)
            ),
            'type_label' => $typeLabel,
            'mime_type' => $mime,
            'is_previewable' => array_key_exists($mime, self::PREVIEWABLE_MIMES),
            'uploader_name' => $file->uploader ? $file->uploader->displayName() : '-',
            'uploaded_at' => $file->created_at?->format('d M Y, H:i') ?? '-',
        ];
    }

    /**
     * Validasi seluruh field bertipe `file` untuk create maupun edit.
     * Mengembalikan payload tervalidasi yang siap disimpan secara atomik.
     *
     * @param  Collection<int, FormField>  $activeFields
     * @param  array<string, mixed>|null  $schemaSnapshot
     * @param  list<string>  $relaxedRequiredKeys
     * @return array<int, array{
     *     field: FormField,
     *     config: array{allowed_extensions: list<string>, max_size_mb: int, max_files: int},
     *     uploads: list<array{file: UploadedFile, mime: string, ext: string, size: int, nama_file: string}>,
     *     delete_ids: list<int>
     * }>
     *
     * @throws ValidationException
     */
    public function validateAllFileFields(
        Request $request,
        Collection $activeFields,
        ?DynamicRekognisiSubmission $existingSubmission = null,
        array $relaxedRequiredKeys = []
    ): array {
        $fileFields = $activeFields->filter(fn (FormField $f) => $f->field_type === 'file')->values();
        if ($fileFields->isEmpty()) {
            return [];
        }

        $existingByFieldId = $existingSubmission !== null
            ? $this->getActiveFilesGroupedByField($existingSubmission)
            : collect();

        $allDeleteInputs = $request->input('delete_custom_field_files', []);
        if (!is_array($allDeleteInputs)) {
            $allDeleteInputs = [];
        }

        $errors = [];
        $preparedByFieldId = [];

        foreach ($fileFields as $field) {
            $fieldKey = $field->field_key;
            $errorKey = 'custom_field_files.' . $fieldKey;
            $config = self::extractFieldConfig($field);

            $existingFiles = $existingByFieldId->get($field->id, collect());
            $existingIds = $existingFiles->pluck('id')->map(fn ($id) => (int) $id)->all();

            // Ambil file baru dari request
            $rawUploads = $request->file('custom_field_files.' . $fieldKey);
            $uploadedList = [];
            if ($rawUploads instanceof UploadedFile) {
                $uploadedList = [$rawUploads];
            } elseif (is_array($rawUploads)) {
                foreach ($rawUploads as $item) {
                    if ($item instanceof UploadedFile) {
                        $uploadedList[] = $item;
                    }
                }
            }

            // Ambil ID file lama yang diminta dihapus pada mode edit (hanya yang valid milik field & submission ini)
            $requestedDeleteIds = [];
            if ($existingSubmission !== null && isset($allDeleteInputs[$fieldKey]) && is_array($allDeleteInputs[$fieldKey])) {
                foreach ($allDeleteInputs[$fieldKey] as $delId) {
                    $intId = (int) $delId;
                    if (in_array($intId, $existingIds, true) && !in_array($intId, $requestedDeleteIds, true)) {
                        $requestedDeleteIds[] = $intId;
                    }
                }
            }

            // Jika max_files === 1 dan user mengunggah 1 file baru saat sudah ada file lama, perlakukan sebagai penggantian otomatis
            if (
                $existingSubmission !== null
                && $config['max_files'] === 1
                && count($uploadedList) === 1
                && count($existingIds) > 0
                && empty($requestedDeleteIds)
            ) {
                $requestedDeleteIds = $existingIds;
            }

            $remainingExistingCount = max(0, count($existingIds) - count($requestedDeleteIds));
            $totalAfterSave = $remainingExistingCount + count($uploadedList);

            // Cek kewajiban isi (required)
            $isRelaxed = $existingSubmission !== null && in_array($fieldKey, $relaxedRequiredKeys, true);
            $enforceRequired = (bool) $field->is_required && !$isRelaxed;

            if ($enforceRequired && $totalAfterSave < 1) {
                $errors[$errorKey][] = $field->label . ' wajib mengunggah minimal 1 dokumen.';
                continue;
            }

            // Cek batas jumlah file
            if ($totalAfterSave > $config['max_files']) {
                $errors[$errorKey][] = $field->label . ' maksimal ' . $config['max_files'] . ' file aktif.';
                continue;
            }

            // Validasi setiap file baru secara mendalam (ekstensi, ukuran, MIME aktual, magic bytes, OOXML)
            $validatedUploads = [];
            $maxBytes = $config['max_size_mb'] * 1024 * 1024;
            $allowedDisplay = strtoupper(implode(', ', $config['allowed_extensions']));

            foreach ($uploadedList as $uploadedFile) {
                $validationResult = $this->validateSingleUploadedFile($uploadedFile, $config, $maxBytes, $field->label, $allowedDisplay);
                if (isset($validationResult['error'])) {
                    $errors[$errorKey][] = $validationResult['error'];
                    break;
                }
                $validatedUploads[] = $validationResult['payload'];
            }

            if (!isset($errors[$errorKey])) {
                $preparedByFieldId[$field->id] = [
                    'field' => $field,
                    'config' => $config,
                    'uploads' => $validatedUploads,
                    'delete_ids' => $requestedDeleteIds,
                ];
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return $preparedByFieldId;
    }

    /**
     * Simpan file baru ke disk privat dan perbarui database secara atomik.
     * - Jika penyimpanan fisik atau transaksi DB gagal, seluruh file baru dibersihkan (0 file yatim)
     *   dan file lama TIDAK dihapus.
     *
     * @param  array<int, array{
     *     field: FormField,
     *     config: array{allowed_extensions: list<string>, max_size_mb: int, max_files: int},
     *     uploads: list<array{file: UploadedFile, mime: string, ext: string, size: int, nama_file: string}>,
     *     delete_ids: list<int>
     * }>  $preparedByFieldId
     */
    public function persistPreparedFileFields(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        array $preparedByFieldId
    ): void {
        if (empty($preparedByFieldId)) {
            return;
        }

        $storedPaths = [];
        try {
            // 1. Tulis seluruh file fisik baru terlebih dahulu sebelum memutasi DB / menghapus file lama
            foreach ($preparedByFieldId as $fieldId => &$entry) {
                $directory = 'dynamic-rekognisi/' . (int) $definition->id . '/' . (int) $submission->id . '/fields/' . (int) $fieldId;
                foreach ($entry['uploads'] as &$item) {
                    $physicalName = (string) Str::uuid() . '.' . $item['ext'];
                    $storedPath = Storage::disk(self::STORAGE_DISK)->putFileAs($directory, $item['file'], $physicalName);

                    if (!is_string($storedPath) || $storedPath === '') {
                        throw new \RuntimeException('Gagal menyimpan berkas dokumen ke penyimpanan privat.');
                    }

                    $item['file_path'] = $storedPath;
                    $storedPaths[] = $storedPath;
                }
                unset($item);
            }
            unset($entry);

            // 2. Transaksi atomik: kunci submission, validasi ulang kuota per field, simpan record baru, lalu soft-delete file lama yang diganti/dihapus
            DB::transaction(function () use ($definition, $submission, $actor, $preparedByFieldId) {
                $locked = DynamicRekognisiSubmission::query()
                    ->where('id', $submission->id)
                    ->where('form_definition_id', $definition->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                foreach ($preparedByFieldId as $fieldId => $entry) {
                    $field = $entry['field'];
                    $config = $entry['config'];
                    $deleteIds = $entry['delete_ids'];
                    $uploads = $entry['uploads'];

                    $currentCount = $locked->files()
                        ->where('form_field_id', $field->id)
                        ->count();

                    $toDeleteModels = empty($deleteIds)
                        ? collect()
                        : $locked->files()
                            ->where('form_field_id', $field->id)
                            ->whereIn('id', $deleteIds)
                            ->get();

                    $finalCount = ($currentCount - $toDeleteModels->count()) + count($uploads);
                    if ($finalCount > $config['max_files']) {
                        throw ValidationException::withMessages([
                            'custom_field_files.' . $field->field_key => [
                                $field->label . ' maksimal ' . $config['max_files'] . ' file aktif.',
                            ],
                        ]);
                    }

                    // Simpan file baru terlebih dahulu
                    foreach ($uploads as $payload) {
                        $this->storeFieldFileRecord($locked, $field, $actor, $payload);
                    }

                    // Soft-delete file lama yang diganti/dihapus hanya setelah file baru berhasil disimpan
                    foreach ($toDeleteModels as $oldFile) {
                        $oldFile->delete();
                    }
                }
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
     * Soft-delete satu file milik Custom Field tertentu dengan otorisasi & anti-IDOR.
     */
    public function deleteFieldFile(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        int $fieldId,
        int $fileId,
        User $actor,
        ?Request $request = null
    ): void {
        if (!$this->canManageFiles($actor, $definition, $submission)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['owner', 'admin', 'tendik']);
            }
            throw new HttpException(403, 'Anda tidak memiliki hak akses untuk menghapus dokumen pada pengajuan ini.');
        }

        DB::transaction(function () use ($definition, $submission, $fieldId, $fileId) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            $file = $locked->files()
                ->where('form_field_id', $fieldId)
                ->whereKey($fileId)
                ->first();

            if (!$file) {
                throw new HttpException(404, 'Dokumen tidak ditemukan pada field dan pengajuan ini.');
            }

            // L1: Cegah penghapusan file terakhir pada field dokumen wajib (kecuali dilonggarkan oleh schema_snapshot)
            $field = FormField::query()
                ->where('id', $fieldId)
                ->where('form_definition_id', $definition->id)
                ->first();

            if ($field && $field->field_type === 'file' && $field->is_required && $field->is_active && $field->is_visible) {
                $relaxedKeys = $this->submissionService->getRelaxedRequiredFieldKeysForEdit($definition, $locked);
                if (!in_array($field->field_key, $relaxedKeys, true)) {
                    $activeCount = $locked->files()
                        ->where('form_field_id', $fieldId)
                        ->count();

                    if ($activeCount <= 1) {
                        throw ValidationException::withMessages([
                            'custom_field_files.' . $field->field_key => [
                                'Dokumen terakhir pada field wajib "' . $field->label . '" tidak dapat dihapus. Gunakan halaman edit untuk mengganti dokumen.',
                            ],
                        ]);
                    }
                }
            }

            $file->delete();
        });
    }

    /**
     * L1: Pastikan seluruh field dokumen wajib yang aktif & tidak dilonggarkan oleh schema_snapshot
     * memiliki minimal 1 dokumen aktif (`form_field_id = field->id`) sebelum pengajuan dikirim (`submit`).
     *
     * @throws ValidationException
     */
    public function assertRequiredFileFieldsSatisfied(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): void {
        $requiredFileFields = $this->submissionService
            ->getActiveVisibleFields($definition)
            ->filter(fn (FormField $f) => $f->field_type === 'file' && $f->is_required)
            ->values();

        if ($requiredFileFields->isEmpty()) {
            return;
        }

        $relaxedKeys = $this->submissionService->getRelaxedRequiredFieldKeysForEdit($definition, $submission);
        $activeFileFieldIds = $submission->files()
            ->whereNotNull('form_field_id')
            ->distinct()
            ->pluck('form_field_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $errors = [];
        foreach ($requiredFileFields as $field) {
            if (in_array($field->field_key, $relaxedKeys, true)) {
                continue;
            }

            if (!in_array((int) $field->id, $activeFileFieldIds, true)) {
                $errors['custom_field_files.' . $field->field_key][] =
                    $field->label . ' wajib memiliki minimal 1 dokumen sebelum pengajuan dikirim.';
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Dipisah menjadi protected agar skenario kegagalan DB/rollback dapat diuji di automated test.
     *
     * @param  array{nama_file: string, file_path: string, mime: string, size: int}  $payload
     */
    protected function storeFieldFileRecord(
        DynamicRekognisiSubmission $submission,
        FormField $field,
        User $actor,
        array $payload
    ): DynamicRekognisiFile {
        $file = new DynamicRekognisiFile();
        $file->submission_id = $submission->id;
        $file->form_field_id = $field->id;
        $file->disk = self::STORAGE_DISK;
        $file->nama_file = $payload['nama_file'];
        $file->file_path = $payload['file_path'];
        $file->mime_type = $payload['mime'];
        $file->size = $payload['size'];
        $file->uploaded_by = $actor->id;
        $file->save();

        return $file;
    }

    /**
     * Validasi satu file: validitas upload, ukuran, ekstensi, MIME server-side, magic bytes, dan struktur OOXML.
     *
     * @param  array{allowed_extensions: list<string>, max_size_mb: int, max_files: int}  $config
     * @return array{payload?: array{file: UploadedFile, mime: string, ext: string, size: int, nama_file: string}, error?: string}
     */
    private function validateSingleUploadedFile(
        UploadedFile $uploadedFile,
        array $config,
        int $maxBytes,
        string $fieldLabel,
        string $allowedDisplay
    ): array {
        if (!$uploadedFile->isValid()) {
            return ['error' => $fieldLabel . ': berkas tidak valid atau gagal diunggah.'];
        }

        $size = (int) ($uploadedFile->getSize() ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['error' => $fieldLabel . ': ukuran berkas maksimal ' . $config['max_size_mb'] . ' MB.'];
        }

        $clientExt = strtolower(trim((string) $uploadedFile->getClientOriginalExtension()));
        if ($clientExt === '' || !in_array($clientExt, $config['allowed_extensions'], true)) {
            return ['error' => $fieldLabel . ': format berkas tidak diizinkan. Format yang diizinkan: ' . $allowedDisplay . '.'];
        }

        $realMime = strtolower(trim((string) $uploadedFile->getMimeType()));
        $allowedMimes = self::EXTENSION_ALLOWED_SERVER_MIMES[$clientExt] ?? [];
        if (!in_array($realMime, $allowedMimes, true)) {
            return ['error' => $fieldLabel . ': tipe MIME berkas tidak sesuai dengan format .' . $clientExt . '.'];
        }

        $realPath = $uploadedFile->getRealPath();
        if (!is_string($realPath) || !$this->hasValidSignatureAndStructure($realPath, $clientExt)) {
            return ['error' => $fieldLabel . ': isi atau signature berkas tidak sesuai dengan format .' . $clientExt . ' yang sah.'];
        }

        $canonicalExt = $clientExt === 'jpeg' ? 'jpeg' : $clientExt;
        $canonicalMime = self::EXTENSION_TO_CANONICAL_MIME[$clientExt];
        $safeDisplayName = $this->sanitizeDisplayName((string) $uploadedFile->getClientOriginalName(), $canonicalExt);

        return [
            'payload' => [
                'file' => $uploadedFile,
                'mime' => $canonicalMime,
                'ext' => $canonicalExt,
                'size' => $size,
                'nama_file' => $safeDisplayName,
            ],
        ];
    }

    /**
     * Verifikasi magic bytes dan (khusus DOCX/XLSX/PPTX) struktur internal OOXML melalui ZipArchive.
     */
    private function hasValidSignatureAndStructure(string $realPath, string $ext): bool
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

        return match ($ext) {
            'pdf' => str_starts_with($header, '%PDF-'),
            'jpg', 'jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            'webp' => strlen($header) >= 12
                && substr($header, 0, 4) === 'RIFF'
                && substr($header, 8, 4) === 'WEBP',
            'doc', 'xls', 'ppt' => str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")
                && $this->hasValidOle2Structure($realPath, $ext),
            'docx' => str_starts_with($header, "PK\x03\x04")
                && $this->hasValidOoxmlStructure($realPath, 'word/document.xml'),
            'xlsx' => str_starts_with($header, "PK\x03\x04")
                && $this->hasValidOoxmlStructure($realPath, 'xl/workbook.xml'),
            'pptx' => str_starts_with($header, "PK\x03\x04")
                && $this->hasValidOoxmlStructure($realPath, 'ppt/presentation.xml'),
            default => false,
        };
    }

    /**
     * L2: Verifikasi struktur internal OLE2 (Compound File Binary) berdasarkan nama stream UTF-16LE
     * agar file .xls yang diganti ekstensi menjadi .doc (atau sebaliknya) ditolak.
     */
    private function hasValidOle2Structure(string $realPath, string $ext): bool
    {
        $markers = match ($ext) {
            'doc' => [$this->toUtf16Le('WordDocument')],
            'xls' => [$this->toUtf16Le('Workbook'), $this->toUtf16Le('Book') . "\x00\x00"],
            'ppt' => [$this->toUtf16Le('PowerPoint Document')],
            default => [],
        };

        if (empty($markers)) {
            return false;
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            $overlap = '';
            $chunkSize = 65536;
            $maxOverlap = 64;

            while (!feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                if (!is_string($chunk) || $chunk === '') {
                    break;
                }

                $window = $overlap . $chunk;
                foreach ($markers as $marker) {
                    if (str_contains($window, $marker)) {
                        return true;
                    }
                }

                $overlap = strlen($window) > $maxOverlap
                    ? substr($window, -$maxOverlap)
                    : $window;
            }

            return false;
        } finally {
            fclose($handle);
        }
    }

    private function toUtf16Le(string $ascii): string
    {
        $out = '';
        $len = strlen($ascii);
        for ($i = 0; $i < $len; $i++) {
            $out .= $ascii[$i] . "\x00";
        }

        return $out;
    }

    /**
     * Pastikan arsip ZIP benar-benar dokumen OOXML (memiliki `[Content_Types].xml` dan entry inti dokumen),
     * bukan file `.zip` biasa yang diganti ekstensi menjadi `.docx`/`.xlsx`/`.pptx`.
     * Menggunakan ZipArchive sebagai jalur utama, dengan fallback parser Central Directory ZIP murni PHP
     * apabila ekstensi `ext-zip` belum aktif pada lingkungan server.
     */
    private function hasValidOoxmlStructure(string $realPath, string $requiredEntry): bool
    {
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($realPath) !== true) {
                return false;
            }

            try {
                $hasContentTypes = $zip->locateName('[Content_Types].xml') !== false;
                $hasCoreEntry = $zip->locateName($requiredEntry) !== false;

                return $hasContentTypes && $hasCoreEntry;
            } finally {
                $zip->close();
            }
        }

        $entries = $this->readZipEntryNamesFromCentralDirectory($realPath);
        if ($entries === null) {
            return false;
        }

        return in_array('[Content_Types].xml', $entries, true)
            && in_array($requiredEntry, $entries, true);
    }

    /**
     * Parser Central Directory ZIP (PK\x05\x06 + PK\x01\x02) murni PHP sebagai fallback aman saat ext-zip tidak tersedia.
     *
     * @return list<string>|null
     */
    private function readZipEntryNamesFromCentralDirectory(string $realPath): ?array
    {
        $fileSize = @filesize($realPath);
        if ($fileSize === false || $fileSize < 22) {
            return null;
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            // Cari End of Central Directory (EOCD: PK\x05\x06) pada maksimal 65KB terakhir
            $readLen = min($fileSize, 65557);
            if (fseek($handle, $fileSize - $readLen) !== 0) {
                return null;
            }
            $tail = fread($handle, $readLen);
            if (!is_string($tail)) {
                return null;
            }

            $eocdPos = strrpos($tail, "PK\x05\x06");
            if ($eocdPos === false || ($eocdPos + 22) > strlen($tail)) {
                return null;
            }

            $eocd = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($tail, $eocdPos + 4, 18));
            if (!is_array($eocd)) {
                return null;
            }

            $cdOffset = (int) $eocd['cdOffset'];
            $cdSize = (int) $eocd['cdSize'];
            $totalEntries = (int) $eocd['totalEntries'];

            if ($cdOffset < 0 || $cdSize <= 0 || ($cdOffset + $cdSize) > $fileSize || $totalEntries <= 0 || $totalEntries > 10000) {
                return null;
            }

            if (fseek($handle, $cdOffset) !== 0) {
                return null;
            }
            $cdData = fread($handle, $cdSize);
            if (!is_string($cdData) || strlen($cdData) < $cdSize) {
                return null;
            }

            $entries = [];
            $pos = 0;
            for ($i = 0; $i < $totalEntries; $i++) {
                if (($pos + 46) > $cdSize || substr($cdData, $pos, 4) !== "PK\x01\x02") {
                    return null;
                }
                $hdr = unpack('vnameLen/vextraLen/vcommentLen', substr($cdData, $pos + 28, 6));
                if (!is_array($hdr)) {
                    return null;
                }
                $nameLen = (int) $hdr['nameLen'];
                $extraLen = (int) $hdr['extraLen'];
                $commentLen = (int) $hdr['commentLen'];

                if (($pos + 46 + $nameLen + $extraLen + $commentLen) > $cdSize) {
                    return null;
                }

                $entries[] = substr($cdData, $pos + 46, $nameLen);
                $pos += 46 + $nameLen + $extraLen + $commentLen;
            }

            return $entries;
        } finally {
            fclose($handle);
        }
    }

    public function sanitizeDisplayName(string $rawName, string $canonicalExt): string
    {
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $rawName) ?? '';
        $cleaned = str_replace(['\\', '/'], '_', $cleaned);
        $cleaned = preg_replace('/\.{2,}/', '.', $cleaned) ?? '';
        $cleaned = basename($cleaned);
        $cleaned = trim($cleaned, " .\t\n\r\0\x0B");

        $base = pathinfo($cleaned, PATHINFO_FILENAME);
        $base = preg_replace('/[^\pL\pN\s\-_().,]+/u', '_', (string) $base) ?? '';
        $base = trim($base, " ._-");

        if ($base === '') {
            $base = 'dokumen-' . now()->format('Ymd-His');
        }

        $suffix = '.' . strtolower($canonicalExt);
        $maxBaseLength = max(1, self::MAX_DISPLAY_NAME_LENGTH - mb_strlen($suffix));
        if (mb_strlen($base) > $maxBaseLength) {
            $base = rtrim(mb_substr($base, 0, $maxBaseLength), " ._-");
            if ($base === '') {
                $base = 'dokumen';
            }
        }

        return $base . $suffix;
    }

    private function resolveSafeDisk(?string $disk): string
    {
        return $disk === self::STORAGE_DISK ? self::STORAGE_DISK : self::STORAGE_DISK;
    }
}
