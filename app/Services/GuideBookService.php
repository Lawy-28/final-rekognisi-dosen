<?php

namespace App\Services;

use App\Models\GuideBookDocument;
use App\Models\GuideBookSection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class GuideBookService
{
    public const CACHE_PREFIX = 'guide_book_role_v1_';
    public const PRIVATE_DISK = 'local';
    public const STORAGE_DIR = 'guide-books';
    public const MAX_DOCUMENT_SIZE_BYTES = 5242880; // 5 MB
    public const MAX_DOCUMENT_SIZE_KB = 5120;

    /**
     * Role operasional yang Buku Panduannya dikelola Super Admin.
     *
     * @var array<string, string>
     */
    public const ALLOWED_ROLES = [
        'dosen' => 'Dosen',
        'admin' => 'Admin FTI',
        'penanggung_jawab' => 'Penanggung Jawab',
        'tendik' => 'Tendik',
    ];

    /**
     * Whitelist ikon SVG yang didukung oleh pembaca Buku Panduan.
     *
     * @var array<string, string>
     */
    public const ALLOWED_ICONS = [
        'academic' => 'Akademik',
        'chart' => 'Grafik / Statistik',
        'shield' => 'Keamanan / Verifikasi',
        'table' => 'Tabel / Rekap',
        'user' => 'Pengguna',
        'user-circle' => 'Profil',
        'users' => 'Daftar Pengguna',
        'user-group' => 'Kolaborasi',
        'briefcase' => 'Kepegawaian',
        'sparkles' => 'Kategori / Fitur',
        'collection' => 'Koleksi / Kategori',
        'plus-circle' => 'Tambah Data',
        'edit' => 'Edit / Ubah',
        'globe' => 'Tingkat / Global',
        'search' => 'Pencarian',
        'upload' => 'Unggah',
        'download' => 'Unduh',
        'paperclip' => 'Lampiran / Bukti',
        'eye' => 'Lihat / Pratinjau',
        'trash' => 'Hapus',
        'clipboard' => 'Formulir / Draft',
        'check-badge' => 'Persetujuan',
        'check-circle' => 'Selesai / Sukses',
        'exclamation' => 'Peringatan / Penolakan',
        'chat' => 'Komentar',
        'bell' => 'Notifikasi',
        'refresh' => 'Ajukan Ulang / Sinkron',
        'folder' => 'Sumber Daya',
        'document-report' => 'Laporan / Ekspor',
        'lock' => 'Kunci / Hak Akses',
        'key' => 'Kunci / Role',
        'building' => 'Institusi / Visi Misi',
        'cog' => 'Pengaturan Sistem',
        'adjustments' => 'Konfigurasi',
        'book' => 'Buku Panduan',
        'device' => 'Multi-Perangkat',
    ];

    public const ALLOWED_DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx'];

    public static function isValidRole(string $role): bool
    {
        return array_key_exists($role, self::ALLOWED_ROLES);
    }

    public static function normalizeRole(?string $role): string
    {
        $r = trim((string) $role);

        return self::isValidRole($r) ? $r : 'dosen';
    }

    public static function forgetCache(string $role): void
    {
        Cache::forget(self::CACHE_PREFIX . $role);
    }

    /**
     * Cek apakah teks mengandung payload HTML/script berbahaya.
     */
    public static function containsUnsafeMarkup(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return preg_match('/<\s*\/?\s*(script|iframe|object|embed|svg|style|img|link|meta|form|input|body|html)\b|javascript\s*:|vbscript\s*:|on[a-z]+\s*=|<\?php/i', $value) === 1;
    }

    /**
     * Ambil payload Buku Panduan siap pakai untuk role pengguna di halaman Sumber Daya
     * (database-driven dengan fallback konten bawaan jika database belum memiliki bab untuk role tsb).
     *
     * @return array{
     *     role: string,
     *     role_label: string,
     *     steps: array<int, array<string, mixed>>,
     *     total_steps: int,
     *     card_desc: string,
     *     is_custom: bool,
     *     document: array<string, mixed>|null
     * }
     */
    public function getForUserRole(string $role): array
    {
        $normalizedRole = self::normalizeRole($role);

        return Cache::remember(self::CACHE_PREFIX . $normalizedRole, now()->addMinutes(30), function () use ($normalizedRole): array {
            $hasTables = Schema::hasTable('guide_book_sections') && Schema::hasTable('guide_book_documents');

            $dbSections = $hasTables
                ? GuideBookSection::forRole($normalizedRole)->ordered()->get()
                : collect();

            $isCustom = $dbSections->isNotEmpty();

            if ($isCustom) {
                $activeRows = $dbSections->where('is_active', true)->values();
                $rawSteps = $activeRows->map(fn (GuideBookSection $sec): array => [
                    'tag' => (string) $sec->tag,
                    'title' => (string) $sec->title,
                    'description' => (string) $sec->description,
                    'icon' => array_key_exists($sec->icon, self::ALLOWED_ICONS) ? (string) $sec->icon : 'book',
                    'items' => $this->normalizeItemsForDisplay($sec->items),
                ])->all();
            } else {
                $defaultRoleData = self::defaultDataByRole()[$normalizedRole] ?? self::defaultDataByRole()['dosen'];
                $rawSteps = $defaultRoleData['steps'];
            }

            $totalSteps = count($rawSteps);
            $formattedSteps = [];
            foreach ($rawSteps as $idx => $s) {
                $formattedSteps[] = [
                    'badge' => 'Langkah ' . ($idx + 1) . ' dari ' . $totalSteps . ' • ' . $s['tag'],
                    'tag' => $s['tag'],
                    'title' => $s['title'],
                    'description' => $s['description'],
                    'icon' => $s['icon'],
                    'items' => $s['items'],
                ];
            }

            $defaultCardDesc = self::defaultDataByRole()[$normalizedRole]['card_desc']
                ?? "Ringkasan {$totalSteps} langkah panduan penggunaan website Rekognisi Dosen.";
            $cardDesc = $isCustom
                ? "Ringkasan {$totalSteps} bab Buku Panduan penggunaan website untuk peran " . self::ALLOWED_ROLES[$normalizedRole] . '.'
                : $defaultCardDesc;

            $document = $hasTables
                ? GuideBookDocument::where('target_role', $normalizedRole)->first()
                : null;

            return [
                'role' => $normalizedRole,
                'role_label' => self::ALLOWED_ROLES[$normalizedRole],
                'steps' => $formattedSteps,
                'total_steps' => $totalSteps,
                'card_desc' => $cardDesc,
                'is_custom' => $isCustom,
                'document' => $document ? $this->formatDocumentForUi($document) : null,
            ];
        });
    }

    /**
     * Pastikan role sudah memiliki baris di database agar Super Admin dapat mengedit/mengurutkan/menonaktifkan bab bawaan.
     *
     * @return Collection<int, GuideBookSection>
     */
    public function getSectionsForManagement(string $role, ?int $actorId = null): Collection
    {
        $normalizedRole = self::normalizeRole($role);

        $existing = GuideBookSection::forRole($normalizedRole)->ordered()->get();
        if ($existing->isNotEmpty()) {
            return $existing;
        }

        $this->seedDefaultSectionsForRole($normalizedRole, $actorId);

        return GuideBookSection::forRole($normalizedRole)->ordered()->get();
    }

    public function getDocumentForRole(string $role): ?GuideBookDocument
    {
        return GuideBookDocument::where('target_role', self::normalizeRole($role))->first();
    }

    public function createSection(string $role, array $data, int $actorId): GuideBookSection
    {
        $normalizedRole = self::normalizeRole($role);
        $this->ensureRoleSeededIfEmpty($normalizedRole, $actorId);

        $section = DB::transaction(function () use ($normalizedRole, $data, $actorId): GuideBookSection {
            $maxOrder = (int) GuideBookSection::forRole($normalizedRole)->max('sort_order');

            return GuideBookSection::create([
                'target_role' => $normalizedRole,
                'tag' => trim((string) $data['tag']),
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
                'icon' => $this->sanitizeIcon($data['icon'] ?? 'book'),
                'items' => $this->normalizeItemsForStorage($data['items'] ?? []),
                'sort_order' => $maxOrder + 1,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                'updated_by' => $actorId,
            ]);
        });

        self::forgetCache($normalizedRole);

        return $section;
    }

    public function updateSection(GuideBookSection $section, array $data, int $actorId): GuideBookSection
    {
        DB::transaction(function () use ($section, $data, $actorId): void {
            $section->update([
                'tag' => trim((string) $data['tag']),
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
                'icon' => $this->sanitizeIcon($data['icon'] ?? $section->icon),
                'items' => $this->normalizeItemsForStorage($data['items'] ?? []),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $section->is_active,
                'updated_by' => $actorId,
            ]);
        });

        self::forgetCache($section->target_role);

        return $section->fresh();
    }

    public function deleteSection(GuideBookSection $section): void
    {
        $role = $section->target_role;

        DB::transaction(function () use ($section, $role): void {
            $section->delete();
            $this->resequenceRoleSections($role);
        });

        self::forgetCache($role);
    }

    public function toggleSection(GuideBookSection $section, int $actorId): GuideBookSection
    {
        DB::transaction(function () use ($section, $actorId): void {
            $section->is_active = ! $section->is_active;
            $section->updated_by = $actorId;
            $section->save();
        });

        self::forgetCache($section->target_role);

        return $section->fresh();
    }

    public function moveSection(GuideBookSection $section, string $direction, int $actorId): bool
    {
        $role = $section->target_role;
        $moved = false;

        DB::transaction(function () use ($section, $direction, $role, $actorId, &$moved): void {
            $ordered = GuideBookSection::forRole($role)->ordered()->lockForUpdate()->get()->values();
            $currentIndex = $ordered->search(fn (GuideBookSection $s) => $s->id === $section->id);

            if ($currentIndex === false) {
                return;
            }

            $swapIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if ($swapIndex < 0 || $swapIndex >= $ordered->count()) {
                return;
            }

            $arr = $ordered->all();
            [$arr[$currentIndex], $arr[$swapIndex]] = [$arr[$swapIndex], $arr[$currentIndex]];

            foreach ($arr as $idx => $item) {
                $item->sort_order = $idx + 1;
                $item->updated_by = $actorId;
                $item->save();
            }

            $moved = true;
        });

        self::forgetCache($role);

        return $moved;
    }

    /**
     * Kembalikan bab Buku Panduan suatu role ke konten bawaan sistem.
     * Tidak menghapus dokumen role tersebut maupun role lain.
     */
    public function resetRoleToDefault(string $role, int $actorId): void
    {
        $normalizedRole = self::normalizeRole($role);

        DB::transaction(function () use ($normalizedRole, $actorId): void {
            GuideBookSection::forRole($normalizedRole)->delete();
            $this->seedDefaultSectionsForRole($normalizedRole, $actorId);
        });

        self::forgetCache($normalizedRole);
    }

    /**
     * Unggah atau ganti dokumen resmi Buku Panduan untuk suatu role (private storage, UUID, validasi isi).
     *
     * @throws ValidationException
     */
    public function uploadDocument(string $role, UploadedFile $file, ?string $title, int $actorId): GuideBookDocument
    {
        $normalizedRole = self::normalizeRole($role);
        $validated = $this->validateUploadedDocument($file);

        $uuidFilename = Str::uuid()->toString() . '.' . $validated['extension'];
        $relativePath = self::STORAGE_DIR . '/' . $normalizedRole . '/' . $uuidFilename;

        $displayTitle = trim((string) $title);
        if ($displayTitle === '') {
            $displayTitle = 'Buku Panduan ' . self::ALLOWED_ROLES[$normalizedRole];
        }

        $safeDisplayFilename = $this->sanitizeDisplayFilename(
            $file->getClientOriginalName(),
            $validated['extension'],
            $normalizedRole
        );

        // Simpan file baru ke private storage SEBELUM transaksi DB
        $stored = Storage::disk(self::PRIVATE_DISK)->putFileAs(
            self::STORAGE_DIR . '/' . $normalizedRole,
            $file,
            $uuidFilename
        );

        if ($stored === false) {
            throw ValidationException::withMessages([
                'document_file' => 'Gagal menyimpan dokumen ke penyimpanan privat.',
            ]);
        }

        $oldPath = null;
        $oldDisk = self::PRIVATE_DISK;

        try {
            $doc = DB::transaction(function () use (
                $normalizedRole,
                $displayTitle,
                $safeDisplayFilename,
                $relativePath,
                $validated,
                $actorId,
                &$oldPath,
                &$oldDisk
            ): GuideBookDocument {
                $existing = GuideBookDocument::where('target_role', $normalizedRole)->lockForUpdate()->first();
                if ($existing) {
                    $oldPath = $existing->file_path;
                    $oldDisk = $existing->disk ?: self::PRIVATE_DISK;

                    $existing->update([
                        'title' => $displayTitle,
                        'nama_file' => $safeDisplayFilename,
                        'file_path' => $relativePath,
                        'disk' => self::PRIVATE_DISK,
                        'mime_type' => $validated['mime_type'],
                        'size' => $validated['size'],
                        'uploaded_by' => $actorId,
                    ]);

                    return $existing->fresh();
                }

                return GuideBookDocument::create([
                    'target_role' => $normalizedRole,
                    'title' => $displayTitle,
                    'nama_file' => $safeDisplayFilename,
                    'file_path' => $relativePath,
                    'disk' => self::PRIVATE_DISK,
                    'mime_type' => $validated['mime_type'],
                    'size' => $validated['size'],
                    'uploaded_by' => $actorId,
                ]);
            });
        } catch (\Throwable $e) {
            // Cleanup file yatim bila transaksi DB gagal
            Storage::disk(self::PRIVATE_DISK)->delete($relativePath);
            throw $e;
        }

        // Hapus file lama HANYA setelah transaksi DB berhasil commit
        if ($oldPath && $oldPath !== $relativePath) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        self::forgetCache($normalizedRole);

        return $doc;
    }

    public function deleteDocument(string $role): bool
    {
        $normalizedRole = self::normalizeRole($role);
        $oldPath = null;
        $oldDisk = self::PRIVATE_DISK;

        $deleted = DB::transaction(function () use ($normalizedRole, &$oldPath, &$oldDisk): bool {
            $existing = GuideBookDocument::where('target_role', $normalizedRole)->lockForUpdate()->first();
            if (! $existing) {
                return false;
            }

            $oldPath = $existing->file_path;
            $oldDisk = $existing->disk ?: self::PRIVATE_DISK;
            $existing->delete();

            return true;
        });

        if ($deleted && $oldPath) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        self::forgetCache($normalizedRole);

        return $deleted;
    }

    public function canDownloadDocument(?User $user, string $role): bool
    {
        if (! $user || ! self::isValidRole($role)) {
            return false;
        }

        if ($user->isInSuperAdminMode()) {
            return true;
        }

        return $user->role === $role;
    }

    /**
     * Format metadata dokumen yang aman untuk UI (tanpa file_path atau disk internal).
     *
     * @return array<string, mixed>
     */
    public function formatDocumentForUi(GuideBookDocument $doc): array
    {
        $ext = strtolower(pathinfo((string) $doc->nama_file, PATHINFO_EXTENSION));
        $isPreviewable = $ext === 'pdf';

        return [
            'id' => (int) $doc->id,
            'target_role' => (string) $doc->target_role,
            'title' => (string) $doc->title,
            'nama_file' => (string) $doc->nama_file,
            'extension' => $ext !== '' ? strtoupper($ext) : 'DOC',
            'is_previewable' => $isPreviewable,
            'size' => (int) $doc->size,
            'size_formatted' => $this->formatFileSize((int) $doc->size),
            'updated_at' => $doc->updated_at?->format('d M Y H:i'),
            'preview_url' => $isPreviewable ? route('guide-book.document.preview', ['role' => $doc->target_role]) : null,
            'download_url' => route('guide-book.document.download', ['role' => $doc->target_role]),
        ];
    }

    /**
     * Validasi ketat dokumen Buku Panduan: ekstensi, ukuran <= 5 MB, MIME aktual (finfo),
     * magic bytes, dan struktur OOXML (ZipArchive) untuk DOCX.
     *
     * @return array{extension: string, mime_type: string, size: int}
     *
     * @throws ValidationException
     */
    private function validateUploadedDocument(UploadedFile $file): array
    {
        $formatMsg = 'Format dokumen tidak didukung. Hanya diperbolehkan PDF, DOC, atau DOCX.';
        $sizeMsg = 'Ukuran dokumen maksimal 5 MB.';

        if (! $file->isValid()) {
            throw ValidationException::withMessages(['document_file' => 'Berkas dokumen tidak valid atau gagal diunggah.']);
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, self::ALLOWED_DOCUMENT_EXTENSIONS, true)) {
            throw ValidationException::withMessages(['document_file' => $formatMsg]);
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            throw ValidationException::withMessages(['document_file' => 'Berkas dokumen kosong atau rusak.']);
        }

        if ($size > self::MAX_DOCUMENT_SIZE_BYTES) {
            throw ValidationException::withMessages(['document_file' => $sizeMsg]);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages(['document_file' => 'Berkas dokumen tidak dapat dibaca.']);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) ($finfo->file($realPath) ?: ''));

        $head = @file_get_contents($realPath, false, null, 0, 16);
        if ($head === false || strlen($head) < 4) {
            throw ValidationException::withMessages(['document_file' => 'Isi dokumen tidak valid.']);
        }

        if ($ext === 'pdf') {
            $allowedPdfMimes = ['application/pdf', 'application/x-pdf'];
            if (! str_starts_with($head, '%PDF-') || ! in_array($detectedMime, $allowedPdfMimes, true)) {
                throw ValidationException::withMessages(['document_file' => 'Isi file tidak sesuai dengan format PDF yang valid.']);
            }

            return ['extension' => 'pdf', 'mime_type' => 'application/pdf', 'size' => $size];
        }

        if ($ext === 'doc') {
            $ole2Magic = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
            $allowedDocMimes = [
                'application/msword',
                'application/vnd.ms-office',
                'application/octet-stream',
                'application/cdfv2',
                'application/x-ole-storage',
            ];
            if (! str_starts_with($head, $ole2Magic) || ! in_array($detectedMime, $allowedDocMimes, true)) {
                throw ValidationException::withMessages(['document_file' => 'Isi file tidak sesuai dengan format DOC (Microsoft Word) yang valid.']);
            }

            return ['extension' => 'doc', 'mime_type' => 'application/msword', 'size' => $size];
        }

        // DOCX: harus ZIP magic bytes + memiliki [Content_Types].xml dan word/document.xml
        $zipMagic = "PK\x03\x04";
        $allowedDocxMimes = [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ];
        if (! str_starts_with($head, $zipMagic) || ! in_array($detectedMime, $allowedDocxMimes, true)) {
            throw ValidationException::withMessages(['document_file' => 'Isi file tidak sesuai dengan format DOCX yang valid.']);
        }

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($realPath) !== true) {
                throw ValidationException::withMessages(['document_file' => 'Berkas DOCX rusak atau tidak dapat dibuka.']);
            }
            $hasContentTypes = $zip->locateName('[Content_Types].xml') !== false;
            $hasWordDocument = $zip->locateName('word/document.xml') !== false;
            $zip->close();

            if (! $hasContentTypes || ! $hasWordDocument) {
                throw ValidationException::withMessages(['document_file' => 'Isi arsip tidak merupakan dokumen DOCX yang valid.']);
            }
        } else {
            $rawZip = @file_get_contents($realPath);
            if ($rawZip === false || ! str_contains($rawZip, '[Content_Types].xml') || ! str_contains($rawZip, 'word/document.xml')) {
                throw ValidationException::withMessages(['document_file' => 'Isi arsip tidak merupakan dokumen DOCX yang valid.']);
            }
        }

        return [
            'extension' => 'docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'size' => $size,
        ];
    }

    private function sanitizeDisplayFilename(string $originalName, string $ext, string $role): string
    {
        $base = pathinfo(basename($originalName), PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9._\-\s]/', '', $base) ?? '';
        $base = trim(preg_replace('/\s+/', ' ', $base) ?? '');
        if ($base === '') {
            $base = 'Buku-Panduan-' . $role;
        }
        $base = Str::limit($base, 180, '');

        return $base . '.' . $ext;
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    private function sanitizeIcon(?string $icon): string
    {
        $iconKey = trim((string) $icon);

        return array_key_exists($iconKey, self::ALLOWED_ICONS) ? $iconKey : 'book';
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{icon: string, title: string, desc: string}>
     */
    private function normalizeItemsForStorage(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $desc = trim((string) ($item['desc'] ?? ''));
            if ($title === '' && $desc === '') {
                continue;
            }

            $normalized[] = [
                'icon' => $this->sanitizeIcon($item['icon'] ?? 'book'),
                'title' => $title,
                'desc' => $desc,
            ];
        }

        return $normalized;
    }

    /**
     * @param  mixed  $items
     * @return array<int, array{icon: string, title: string, desc: string}>
     */
    private function normalizeItemsForDisplay(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return $this->normalizeItemsForStorage($items);
    }

    private function ensureRoleSeededIfEmpty(string $role, ?int $actorId = null): void
    {
        if (! GuideBookSection::forRole($role)->exists()) {
            $this->seedDefaultSectionsForRole($role, $actorId);
        }
    }

    private function seedDefaultSectionsForRole(string $role, ?int $actorId = null): void
    {
        $defaults = self::defaultDataByRole()[$role]['steps'] ?? [];
        foreach ($defaults as $idx => $step) {
            GuideBookSection::create([
                'target_role' => $role,
                'tag' => $step['tag'],
                'title' => $step['title'],
                'description' => $step['description'],
                'icon' => $this->sanitizeIcon($step['icon'] ?? 'book'),
                'items' => $this->normalizeItemsForStorage($step['items'] ?? []),
                'sort_order' => $idx + 1,
                'is_active' => true,
                'updated_by' => $actorId,
            ]);
        }
    }

    private function resequenceRoleSections(string $role): void
    {
        $rows = GuideBookSection::forRole($role)->ordered()->get();
        foreach ($rows as $idx => $row) {
            if ((int) $row->sort_order !== $idx + 1) {
                $row->sort_order = $idx + 1;
                $row->save();
            }
        }
    }

    /**
     * Konten bawaan Buku Panduan per role (fallback otomatis jika database kosong & acuan Reset Default).
     *
     * @return array<string, array{card_desc: string, steps: array<int, array<string, mixed>>}>
     */
    public static function defaultDataByRole(): array
    {
        return [
            'admin' => [
                'card_desc' => 'Ringkasan 8 langkah pengelolaan dosen & role, data kepegawaian, 10+ kategori rekognisi, verifikasi lintas prodi, sumber daya, hingga ekspor laporan.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen (Admin)',
                        'description' => 'Panduan ringkas pengelolaan sistem rekognisi, data dosen, verifikasi lintas program studi, dan pelaporan capaian.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'chart', 'title' => 'Dashboard & Statistik Level', 'desc' => 'Pantau grafik statistik 10+ kategori rekognisi, filter Jenis, Level, dan Tahun, serta tabel persentase capaian.'],
                            ['icon' => 'users', 'title' => 'Kontrol Penuh Operasional', 'desc' => 'Kelola data master dosen, penetapan role pengguna, data kepegawaian, serta pengajuan lintas prodi.'],
                            ['icon' => 'shield', 'title' => 'Verifikasi & Arsip Terpadu', 'desc' => 'Periksa bukti pendukung, setujui atau tolak pengajuan dengan alasan penolakan, dan kelola dokumen resmi.'],
                            ['icon' => 'table', 'title' => 'Ekspor Laporan Excel', 'desc' => 'Unduh rekap data dosen, rekognisi per kategori, detail persentase level, dan kepegawaian (.xlsx).'],
                        ],
                    ],
                    [
                        'tag' => 'Dosen & Role',
                        'title' => 'Kelola Data Dosen, Role, & Visi Misi',
                        'description' => 'Atur data master dosen, penetapan kewenangan role pengguna, serta informasi Visi Misi pada sidebar.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'users', 'title' => 'Menu Dosen', 'desc' => 'Tambah, ubah, cari, hapus, dan ekspor data master dosen termasuk NIP, fakultas, prodi, dan kontak.'],
                            ['icon' => 'key', 'title' => 'Penetapan Role Pengguna', 'desc' => 'Atur atau ubah role akun dosen menjadi Dosen, Penanggung Jawab (PJ), atau Tenaga Kependidikan (Tendik).'],
                            ['icon' => 'building', 'title' => 'Menu Visi Misi', 'desc' => 'Tambahkan, perbarui, atau hapus poin Visi dan Misi fakultas yang tampil pada halaman publik.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Sistem', 'desc' => 'Pantau lonceng notifikasi di navbar untuk setiap pengajuan baru yang menunggu pemeriksaan.'],
                        ],
                    ],
                    [
                        'tag' => 'Kepegawaian',
                        'title' => 'Pengelolaan Data Kepegawaian Dosen',
                        'description' => 'Pantau kelengkapan administrasi dan kelola berkas kepegawaian seluruh dosen secara terpusat.',
                        'icon' => 'briefcase',
                        'items' => [
                            ['icon' => 'clipboard', 'title' => 'Pantau Status Kelengkapan', 'desc' => 'Filter daftar dosen berdasarkan status Lengkap atau Belum Lengkap serta pencarian cepat data kepegawaian.'],
                            ['icon' => 'edit', 'title' => 'Lihat & Perbarui Data', 'desc' => 'Buka detail kepegawaian dosen untuk memperbarui informasi kepegawaian, nomor serdos, JFA, dan keterangan.'],
                            ['icon' => 'paperclip', 'title' => 'Dokumen & Pas Foto', 'desc' => 'Unggah, unduh, atau hapus dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto khusus kepegawaian.'],
                            ['icon' => 'document-report', 'title' => 'Ekspor Excel Kepegawaian', 'desc' => 'Cetak rekap data kepegawaian seluruh dosen ke format Excel (.xlsx) langsung dari halaman Data Kepegawaian.'],
                        ],
                    ],
                    [
                        'tag' => 'Rekognisi & Bukti',
                        'title' => 'Kelola 10+ Kategori Rekognisi & Bukti',
                        'description' => 'Catat dan kelola seluruh kategori rekognisi dosen beserta berkas bukti pendukung dan kolaborator.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Akses Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, serta kategori dinamis.'],
                            ['icon' => 'globe', 'title' => 'Tingkat & Filter Data', 'desc' => 'Tentukan tingkat Wilayah/Regional, Nasional, atau Internasional dan gunakan filter status, tahun, serta tingkat.'],
                            ['icon' => 'upload', 'title' => 'Unggah, Unduh, & Hapus Bukti', 'desc' => 'Format bukti rekognisi: PDF, JPG, JPEG, atau PNG (maks. 5 MB), lengkap dengan isi Nama File otomatis & ukuran file (KB/MB).'],
                            ['icon' => 'user-group', 'title' => 'Kolaborator & Status Klaim', 'desc' => 'Tambahkan rekan dosen sebagai kolaborator dan pantau status klaim kolaborasi pada halaman Detail.'],
                        ],
                    ],
                    [
                        'tag' => 'Verifikasi',
                        'title' => 'Verifikasi Pengajuan, Komentar, & Penolakan',
                        'description' => 'Lakukan verifikasi pengajuan lintas prodi dengan catatan masukan dan alasan penolakan yang transparan.',
                        'icon' => 'check-badge',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Periksa Halaman Detail', 'desc' => 'Buka detail pengajuan berstatus Diajukan untuk meninjau rincian data, custom field, dan berkas bukti.'],
                            ['icon' => 'check-circle', 'title' => 'Setujui Rekognisi', 'desc' => 'Klik Setujui Rekognisi untuk mengubah status menjadi Disetujui dan mengirim notifikasi otomatis ke dosen.'],
                            ['icon' => 'exclamation', 'title' => 'Tolak dengan Alasan Wajib', 'desc' => 'Saat menolak pengajuan, isi kolom Alasan Penolakan pada pop-up; alasan otomatis tampil ber-badge merah di panel Komentar.'],
                            ['icon' => 'chat', 'title' => 'Komentar Masukan', 'desc' => 'Tambahkan komentar biasa kapan saja untuk berdiskusi atau memberi catatan perbaikan tanpa mengubah status.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya',
                        'title' => 'Kelola Dokumen & Template Sumber Daya',
                        'description' => 'Sediakan template surat tugas, pedoman, dan berkas resmi fakultas yang dapat diakses seluruh pengguna.',
                        'icon' => 'folder',
                        'items' => [
                            ['icon' => 'upload', 'title' => 'Unggah Sumber Daya', 'desc' => 'Unggah dokumen berformat PDF, DOC, DOCX, JPG, JPEG, PNG, atau WEBP (maks. 5 MB) melalui tombol Unggah Sumber Daya.'],
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Langsung', 'desc' => 'Klik Preview pada kartu dokumen untuk meninjau file PDF, Word (DOCX), dan gambar langsung di modal.'],
                            ['icon' => 'download', 'title' => 'Unduh & Hapus Dokumen', 'desc' => 'Unduh berkas kapan saja atau hapus dokumen yang sudah tidak berlaku dengan konfirmasi keamanan.'],
                            ['icon' => 'search', 'title' => 'Pencarian Cepat', 'desc' => 'Gunakan kolom Cari Sumber Daya untuk menyaring dokumen berdasarkan nama file secara cepat.'],
                        ],
                    ],
                    [
                        'tag' => 'Ekspor & Sistem',
                        'title' => 'Ekspor Laporan & Mode Super Admin',
                        'description' => 'Manfaatkan fitur ekspor menyeluruh dan pengaturan tampilan sistem khusus bagi Admin berwenang.',
                        'icon' => 'cog',
                        'items' => [
                            ['icon' => 'document-report', 'title' => 'Ekspor Excel Lengkap', 'desc' => 'Ekspor data per kategori rekognisi, rekap Rekognisi Dosen, serta tabel detail level persentase dari Dashboard.'],
                            ['icon' => 'adjustments', 'title' => 'Mode Super Admin (Jika Berwenang)', 'desc' => 'Akun Admin dengan izin Super Admin dapat beralih mode untuk mengatur Sidebar Dinamis, Pengaturan UI, dan Warna Background.'],
                            ['icon' => 'collection', 'title' => 'Form Builder & Kategori Dinamis', 'desc' => 'Melalui Mode Super Admin, atur custom field form dan kelola kategori rekognisi dinamis sesuai kebutuhan fakultas.'],
                            ['icon' => 'lock', 'title' => 'Isolasi Mode & Keamanan Sesi', 'desc' => 'Mode Super Admin terisolasi dari operasional harian; sistem juga menerapkan batas satu sesi aktif per akun.'],
                        ],
                    ],
                    [
                        'tag' => 'Selesai',
                        'title' => 'Siap Mengelola Website Rekognisi Dosen',
                        'description' => 'Seluruh fitur utama untuk peran Admin telah dirangkum dan siap digunakan untuk operasional harian.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'clipboard', 'title' => 'Alur Verifikasi Terstruktur', 'desc' => 'Draft → Diajukan → Disetujui / Ditolak (dengan Alasan Penolakan) memastikan data tervalidasi rapi.'],
                            ['icon' => 'book', 'title' => 'Buka Panduan Kapan Saja', 'desc' => 'Anda dapat kembali membuka Informasi Panduan maupun Panduan Pengguna Interaktif melalui menu Sumber Daya.'],
                            ['icon' => 'device', 'title' => 'Akses Multi-Perangkat', 'desc' => 'Antarmuka responsif dapat digunakan dengan nyaman melalui desktop, laptop, maupun perangkat mobile.'],
                            ['icon' => 'check-circle', 'title' => 'Mulai Sekarang', 'desc' => 'Klik tombol Selesai di bawah untuk menutup panduan dan mulai mengelola data sistem.'],
                        ],
                    ],
                ],
            ],
            'penanggung_jawab' => [
                'card_desc' => 'Ringkasan 8 langkah peran Penanggung Jawab: dashboard prodi, profil & kepegawaian, rekognisi pribadi, verifikasi prodi, komentar, sumber daya, hingga ekspor.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen (Penanggung Jawab)',
                        'description' => 'Panduan ringkas tugas verifikasi pengajuan dosen pada program studi kewenangan Anda sekaligus pengelolaan portofolio pribadi.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'shield', 'title' => 'Peran Ganda Verifikator & Dosen', 'desc' => 'Anda dapat memverifikasi pengajuan dosen dalam program studi Anda sekaligus mencatat rekognisi milik sendiri.'],
                            ['icon' => 'chart', 'title' => 'Dashboard & Statistik Level', 'desc' => 'Pantau grafik 10+ jenis rekognisi, filter Jenis, Level, dan Tahun, serta tabel persentase capaian.'],
                            ['icon' => 'users', 'title' => 'Pemantauan Daftar Dosen', 'desc' => 'Lihat daftar dan detail dosen untuk memantau progres pengajuan rekognisi pada prodi Anda.'],
                            ['icon' => 'table', 'title' => 'Siap Pelaporan & Ekspor', 'desc' => 'Ekspor rekap data rekognisi dan detail persentase level ke Excel (.xlsx) untuk kebutuhan prodi.'],
                        ],
                    ],
                    [
                        'tag' => 'Profil & Kepegawaian',
                        'title' => 'Profil Akun & Data Kepegawaian Pribadi',
                        'description' => 'Pastikan profil akun dan kelengkapan data kepegawaian pribadi Anda selalu mutakhir.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'user-circle', 'title' => 'Profil & Avatar Picker', 'desc' => 'Klik avatar di pojok kanan atas untuk membuka Profil, ubah nomor telepon, dan pilih/unggah foto (JPG, PNG, WEBP; tersimpan hingga 6 foto terakhir).'],
                            ['icon' => 'briefcase', 'title' => 'Data Kepegawaian Sendiri', 'desc' => 'Buka menu Data Kepegawaian untuk melengkapi data kepegawaian pribadi Anda secara mandiri.'],
                            ['icon' => 'paperclip', 'title' => 'Bukti & Pas Foto Kepegawaian', 'desc' => 'Unggah dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto khusus kepegawaian yang terpisah dari avatar profil.'],
                            ['icon' => 'lock', 'title' => 'Keamanan Data Master', 'desc' => 'Nama lengkap, NIP, fakultas, prodi, dan role dijaga oleh sistem dan hanya dapat diubah oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Rekognisi Pribadi',
                        'title' => 'Mengelola Rekognisi Milik Sendiri',
                        'description' => 'Catat capaian akademik pribadi Anda pada seluruh kategori rekognisi yang tersedia.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Akses Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, serta kategori dinamis.'],
                            ['icon' => 'globe', 'title' => 'Tentukan Tingkat Capaian', 'desc' => 'Pilih tingkat Wilayah/Regional, Nasional, atau Internasional saat menambah maupun mengubah data.'],
                            ['icon' => 'clipboard', 'title' => 'Simpan Draft & Ajukan', 'desc' => 'Data baru tersimpan sebagai Draft; setelah lengkap, klik Ajukan Rekognisi pada halaman Detail agar berstatus Diajukan.'],
                            ['icon' => 'user-group', 'title' => 'Kolaborator & Klaim', 'desc' => 'Tambahkan rekan dosen sebagai kolaborator atau klaim/tolak undangan kolaborasi melalui banner di halaman Detail.'],
                        ],
                    ],
                    [
                        'tag' => 'Bukti Pendukung',
                        'title' => 'Unggah, Periksa, & Kelola Bukti Pendukung',
                        'description' => 'Kelengkapan dokumen bukti memastikan keabsahan data sebelum pengajuan disetujui.',
                        'icon' => 'upload',
                        'items' => [
                            ['icon' => 'paperclip', 'title' => 'Format & Batas Ukuran', 'desc' => 'Unggah bukti dalam format PDF, JPG, JPEG, atau PNG (maks. 5 MB per file); unggah bukti bersifat opsional saat tambah data.'],
                            ['icon' => 'edit', 'title' => 'Isi Nama File Otomatis', 'desc' => 'Saat memilih atau drag-and-drop file, kolom Nama File otomatis terisi tanpa ekstensi dan tetap dapat diedit manual.'],
                            ['icon' => 'eye', 'title' => 'Ukuran File & Unduh', 'desc' => 'Setiap kartu bukti menampilkan ukuran file (KB/MB), nama lengkap lewat tooltip, serta tombol Unduh untuk pemeriksaan berkas.'],
                            ['icon' => 'trash', 'title' => 'Hapus Bukti dengan Konfirmasi', 'desc' => 'Gunakan ikon hapus merah pada kartu bukti jika perlu mengganti berkas; penghapusan bukti tidak menghapus data rekognisi utama.'],
                        ],
                    ],
                    [
                        'tag' => 'Verifikasi Prodi',
                        'title' => 'Verifikasi Pengajuan Dosen Satu Prodi',
                        'description' => 'Tinjau dan berikan keputusan verifikasi pada pengajuan rekognisi dosen dalam program studi Anda.',
                        'icon' => 'check-badge',
                        'items' => [
                            ['icon' => 'shield', 'title' => 'Cakupan Program Studi', 'desc' => 'Anda berwenang memeriksa dan memverifikasi pengajuan dosen yang berada pada program studi kewenangan Anda.'],
                            ['icon' => 'check-circle', 'title' => 'Setujui Pengajuan', 'desc' => 'Jika data dan bukti sudah sesuai, klik Setujui pada halaman Detail agar status berubah menjadi Disetujui.'],
                            ['icon' => 'exclamation', 'title' => 'Tolak dengan Alasan Wajib', 'desc' => 'Saat menekan Tolak, pop-up mewajibkan pengisian Alasan Penolakan agar dosen mengetahui bagian yang perlu diperbaiki.'],
                            ['icon' => 'refresh', 'title' => 'Pantau Pengajuan Ulang', 'desc' => 'Pengajuan berstatus Ditolak dapat diperbaiki dan diajukan kembali oleh dosen untuk diverifikasi ulang.'],
                        ],
                    ],
                    [
                        'tag' => 'Komentar & Notifikasi',
                        'title' => 'Komentar Verifikasi & Notifikasi',
                        'description' => 'Berikan masukan terarah melalui panel Komentar dan pantau pengajuan masuk secara real-time.',
                        'icon' => 'chat',
                        'items' => [
                            ['icon' => 'chat', 'title' => 'Komentar Masukan Biasa', 'desc' => 'Gunakan tombol tambah pada panel Komentar untuk menulis catatan atau saran perbaikan tanpa mengubah status rekognisi.'],
                            ['icon' => 'exclamation', 'title' => 'Badge Alasan Penolakan', 'desc' => 'Alasan penolakan otomatis tersimpan di panel Komentar dengan penanda khusus "Alasan Penolakan" agar mudah dikenali dosen.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Pengajuan Baru', 'desc' => 'Ikon lonceng di navbar memberi tahu setiap pengajuan baru dari dosen prodi Anda dan undangan kolaborasi.'],
                            ['icon' => 'search', 'title' => 'Pencarian & Filter Cepat', 'desc' => 'Saring daftar pengajuan berdasarkan status (Draft, Diajukan, Disetujui, Ditolak), tahun, tingkat, atau kata kunci.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya',
                        'title' => 'Dokumen & Template Sumber Daya',
                        'description' => 'Akses pedoman, template surat tugas, dan berkas resmi fakultas langsung dari menu Sumber Daya.',
                        'icon' => 'folder',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Langsung', 'desc' => 'Klik Preview pada kartu dokumen untuk membaca file PDF, Word (DOCX), atau gambar tanpa harus mengunduh dulu.'],
                            ['icon' => 'download', 'title' => 'Unduh Template Resmi', 'desc' => 'Unduh template surat tugas dan format dokumen resmi yang telah disediakan oleh Admin fakultas.'],
                            ['icon' => 'search', 'title' => 'Cari Dokumen Sumber Daya', 'desc' => 'Ketik nama berkas pada kolom Cari Sumber Daya untuk menemukan dokumen yang dibutuhkan dengan cepat.'],
                            ['icon' => 'lock', 'title' => 'Hak Akses Lihat & Unduh', 'desc' => 'Penanggung Jawab dapat melihat, meninjau, dan mengunduh dokumen; pengunggahan dan penghapusan dikelola oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Laporan & Selesai',
                        'title' => 'Ekspor Laporan & Siap Digunakan',
                        'description' => 'Unduh rekap capaian untuk pelaporan prodi dan mulai jalankan tugas verifikasi Anda.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'document-report', 'title' => 'Ekspor ke Excel (.xlsx)', 'desc' => 'Gunakan tombol ekspor pada menu Rekognisi maupun tabel detail level Dashboard untuk mencetak laporan Excel.'],
                            ['icon' => 'book', 'title' => 'Akses Panduan Kapan Saja', 'desc' => 'Buka kembali Informasi Panduan atau Panduan Pengguna Interaktif melalui tombol Lihat Panduan di Sumber Daya.'],
                            ['icon' => 'device', 'title' => 'Responsif di Semua Perangkat', 'desc' => 'Lakukan peninjauan dan verifikasi dengan nyaman melalui komputer kantor, laptop, maupun ponsel.'],
                            ['icon' => 'check-circle', 'title' => 'Siap Memverifikasi!', 'desc' => 'Klik Selesai di bawah untuk menutup panduan dan mulai memantau pengajuan prodi Anda.'],
                        ],
                    ],
                ],
            ],
            'tendik' => [
                'card_desc' => 'Ringkasan 7 langkah peran Tendik: dashboard, profil & kepegawaian, input & pengajuan atas nama dosen, bukti & kolaborasi, sumber daya, hingga ekspor.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen (Tendik)',
                        'description' => 'Panduan ringkas pendampingan input, pembaruan draft, pengajuan, dan rekapitulasi data rekognisi atas nama dosen.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'users', 'title' => 'Pendampingan Input Data Dosen', 'desc' => 'Tendik dapat membantu mencatat, melengkapi bukti, mengedit draft, mengajukan, dan menghapus data rekognisi atas nama dosen.'],
                            ['icon' => 'chart', 'title' => 'Dashboard & Statistik Level', 'desc' => 'Pantau grafik capaian 10+ jenis rekognisi dengan filter Jenis, Level, dan Tahun serta tabel persentase level.'],
                            ['icon' => 'eye', 'title' => 'Daftar Dosen (Mode Lihat)', 'desc' => 'Akses menu Dosen untuk melihat daftar dan detail profil dosen secara read-only tanpa mengubah data master.'],
                            ['icon' => 'table', 'title' => 'Siap Pelaporan Excel', 'desc' => 'Unduh rekap data rekognisi dan detail persentase level ke format Excel (.xlsx) untuk administrasi fakultas.'],
                        ],
                    ],
                    [
                        'tag' => 'Profil & Kepegawaian',
                        'title' => 'Profil Akun & Data Kepegawaian Pribadi',
                        'description' => 'Kelola informasi profil pribadi serta lengkapi data kepegawaian milik Anda sendiri.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'user-circle', 'title' => 'Profil & Avatar Picker', 'desc' => 'Klik avatar di pojok kanan atas untuk membuka Profil, ubah nomor telepon, dan unggah/pilih foto profil (JPG, PNG, WEBP; 6 foto terakhir).'],
                            ['icon' => 'briefcase', 'title' => 'Data Kepegawaian Sendiri', 'desc' => 'Akses menu Data Kepegawaian untuk melihat dan memperbarui data kepegawaian milik Anda sendiri.'],
                            ['icon' => 'paperclip', 'title' => 'Bukti & Pas Foto Kepegawaian', 'desc' => 'Unggah dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto khusus kepegawaian Anda.'],
                            ['icon' => 'lock', 'title' => 'Batas Akses Data Master', 'desc' => 'Penambahan, pengubahan, dan penghapusan data master dosen serta menu Visi Misi hanya dapat dilakukan oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Input Data Dosen',
                        'title' => 'Menambahkan Rekognisi Atas Nama Dosen',
                        'description' => 'Catat berbagai capaian akademik dosen melalui menu Rekognisi Dosen dan Rekognisi Lainnya.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'user', 'title' => 'Pilih Dosen Target', 'desc' => 'Saat membuka form Tambah data, pilih nama dosen yang bersangkutan agar rekognisi tercatat tepat pada portofolionya.'],
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Tersedia Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, dan kategori dinamis.'],
                            ['icon' => 'globe', 'title' => 'Tingkat & Rincian Kegiatan', 'desc' => 'Lengkapi judul/bentuk kegiatan, tahun, penyelenggara, serta tingkat capaian (Wilayah/Regional, Nasional, atau Internasional).'],
                            ['icon' => 'search', 'title' => 'Pencarian & Filter Lintas Dosen', 'desc' => 'Gunakan pencarian dan filter status, tahun, serta tingkat untuk menemukan data dosen dengan cepat.'],
                        ],
                    ],
                    [
                        'tag' => 'Draft & Pengajuan',
                        'title' => 'Mengelola Draft, Pengajuan, & Penghapusan',
                        'description' => 'Pahami alur status data yang dapat diedit, diajukan, dan dihapus oleh Tendik.',
                        'icon' => 'clipboard',
                        'items' => [
                            ['icon' => 'edit', 'title' => 'Edit Status Draft & Ditolak', 'desc' => 'Data berstatus Draft atau Ditolak dapat diperbaiki kembali melalui tombol Edit pada halaman Detail.'],
                            ['icon' => 'refresh', 'title' => 'Ajukan Atas Nama Dosen', 'desc' => 'Setelah data dan bukti lengkap, klik Ajukan Rekognisi untuk mengubah status dari Draft menjadi Diajukan.'],
                            ['icon' => 'trash', 'title' => 'Hapus Data Rekognisi', 'desc' => 'Tendik dapat menghapus data rekognisi yang keliru atau duplikat sesuai kewenangan pengelolaan data.'],
                            ['icon' => 'shield', 'title' => 'Batas Kewenangan Verifikasi', 'desc' => 'Persetujuan (Disetujui) dan penolakan (Ditolak) pengajuan hanya dilakukan oleh Admin atau Penanggung Jawab prodi.'],
                        ],
                    ],
                    [
                        'tag' => 'Bukti & Kolaborasi',
                        'title' => 'Bukti Pendukung, Kolaborator, & Komentar',
                        'description' => 'Lengkapi berkas bukti pendukung, atur daftar kolaborator, dan pantau catatan perbaikan verifikator.',
                        'icon' => 'upload',
                        'items' => [
                            ['icon' => 'paperclip', 'title' => 'Unggah & Kelola Bukti', 'desc' => 'Unggah, unduh, atau hapus file bukti berformat PDF, JPG, JPEG, atau PNG (maks. 5 MB); Nama File terisi otomatis tanpa ekstensi.'],
                            ['icon' => 'user-group', 'title' => 'Kolaborator Dosen', 'desc' => 'Tambahkan rekan dosen sebagai kolaborator pada halaman Detail dan pantau status klaim kolaborasinya.'],
                            ['icon' => 'chat', 'title' => 'Pantau Komentar & Alasan Penolakan', 'desc' => 'Jika pengajuan ditolak, lihat badge "Alasan Penolakan" di panel Komentar sebagai acuan perbaikan data sebelum diajukan ulang.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Sistem', 'desc' => 'Pantau ikon lonceng di navbar untuk mengetahui pembaruan terkait pengajuan atau kolaborasi.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya',
                        'title' => 'Akses Dokumen & Template Sumber Daya',
                        'description' => 'Tinjau dan unduh berkas template resmi fakultas pada halaman Sumber Daya.',
                        'icon' => 'folder',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Langsung', 'desc' => 'Klik tombol Preview pada kartu dokumen untuk melihat isi PDF, Word (DOCX), dan gambar langsung di layar.'],
                            ['icon' => 'download', 'title' => 'Unduh Template Resmi', 'desc' => 'Unduh surat tugas, pedoman, atau template resmi fakultas untuk mendukung pemberkasan dosen.'],
                            ['icon' => 'search', 'title' => 'Pencarian Dokumen', 'desc' => 'Gunakan kolom Cari Sumber Daya untuk menyaring dokumen berdasarkan nama file.'],
                            ['icon' => 'lock', 'title' => 'Akses Lihat & Unduh', 'desc' => 'Tendik dapat melihat dan mengunduh dokumen; penambahan dan penghapusan file Sumber Daya dikelola oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Ekspor & Selesai',
                        'title' => 'Ekspor Laporan & Siap Digunakan',
                        'description' => 'Unduh rekap data untuk kebutuhan administrasi dan mulai bantu pengelolaan rekognisi dosen.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'document-report', 'title' => 'Ekspor Rekap ke Excel', 'desc' => 'Klik tombol ekspor pada menu Rekognisi maupun tabel detail level Dashboard untuk mengunduh laporan Excel (.xlsx).'],
                            ['icon' => 'book', 'title' => 'Panduan Tersedia Kapan Saja', 'desc' => 'Buka kembali Informasi Panduan atau Panduan Pengguna Interaktif melalui menu Sumber Daya kapan pun dibutuhkan.'],
                            ['icon' => 'device', 'title' => 'Akses Fleksibel', 'desc' => 'Website dapat diakses dengan rapi melalui komputer kantor, laptop, maupun perangkat mobile.'],
                            ['icon' => 'check-circle', 'title' => 'Siap Bertugas!', 'desc' => 'Klik Selesai di bawah untuk menutup panduan dan mulai mengelola data rekognisi dosen.'],
                        ],
                    ],
                ],
            ],
            'dosen' => [
                'card_desc' => 'Ringkasan 7 langkah bagi Dosen: dashboard, profil & kepegawaian, 10+ kategori rekognisi, bukti pendukung, pengajuan & alasan penolakan, kolaborasi, hingga ekspor.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen',
                        'description' => 'Panduan ringkas penggunaan sistem untuk mencatat, memantau, mengajukan, dan melaporkan capaian rekognisi serta tridharma Anda.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'chart', 'title' => 'Dashboard & Filter Statistik', 'desc' => 'Pantau grafik capaian pribadi dari 10+ jenis rekognisi lengkap dengan filter Jenis, Level, Tahun, dan kolom tahun.'],
                            ['icon' => 'collection', 'title' => 'Pusat 10+ Kategori Rekognisi', 'desc' => 'Dokumentasikan rekognisi, publikasi, HKI, penelitian, pengabdian, visiting lecture, sertifikasi, penghargaan, hingga kategori dinamis.'],
                            ['icon' => 'shield', 'title' => 'Arsip Bukti Digital', 'desc' => 'Simpan dokumen pendukung (SK, sertifikat, surat tugas) secara terstruktur dengan tampilan ukuran file yang jelas.'],
                            ['icon' => 'table', 'title' => 'Siap Pelaporan BKD & Excel', 'desc' => 'Ekspor seluruh rekapan data dan detail persentase level ke format Excel (.xlsx) untuk kebutuhan pelaporan.'],
                        ],
                    ],
                    [
                        'tag' => 'Profil & Kepegawaian',
                        'title' => 'Profil Dosen & Data Kepegawaian Pribadi',
                        'description' => 'Pastikan profil akun, foto profil, dan data kepegawaian pribadi Anda selalu terisi dengan data terbaru.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'user-circle', 'title' => 'Buka Profil & Avatar Picker', 'desc' => 'Klik foto/avatar di pojok kanan atas untuk membuka Profil, edit nomor telepon, dan unggah atau pilih ulang hingga 6 foto terakhir (JPG, PNG, WEBP).'],
                            ['icon' => 'briefcase', 'title' => 'Menu Data Kepegawaian', 'desc' => 'Lengkapi data kepegawaian pribadi Anda (tempat/tanggal lahir, alamat, serdos, JFA, keterangan) melalui menu Data Kepegawaian.'],
                            ['icon' => 'paperclip', 'title' => 'Bukti & Pas Foto Kepegawaian', 'desc' => 'Unggah dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto resmi kepegawaian yang terpisah dari avatar profil.'],
                            ['icon' => 'lock', 'title' => 'Keamanan Data Master', 'desc' => 'Nama lengkap, NIP, fakultas, prodi, dan role dikunci otomatis oleh sistem; hubungi Admin jika perlu pembaruan data master.'],
                        ],
                    ],
                    [
                        'tag' => 'Kategori Rekognisi',
                        'title' => 'Menambah Data & Memilih Kategori Rekognisi',
                        'description' => 'Catat setiap capaian akademik pada menu Rekognisi Dosen dan Rekognisi Lainnya secara terstruktur.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Pilih kategori Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, atau kategori dinamis.'],
                            ['icon' => 'plus-circle', 'title' => 'Form Tambah Data Baru', 'desc' => 'Klik tombol Tambah pada kategori yang sesuai, lalu isi rincian kegiatan, tahun pelaksanaan, dan penyelenggara.'],
                            ['icon' => 'globe', 'title' => 'Pilih Tingkat / Level', 'desc' => 'Tentukan tingkat capaian (Wilayah/Regional, Nasional, atau Internasional) agar tercatat akurat pada grafik persentase Dashboard.'],
                            ['icon' => 'search', 'title' => 'Pencarian & Filter Data', 'desc' => 'Gunakan pencarian dan filter berdasarkan status, tahun, jenis, atau tingkat untuk menelusuri riwayat kegiatan Anda.'],
                        ],
                    ],
                    [
                        'tag' => 'Bukti Pendukung',
                        'title' => 'Unggah, Unduh, & Hapus Bukti Pendukung',
                        'description' => 'Lampirkan berkas bukti pendukung yang sah pada halaman Detail untuk mempermudah proses verifikasi.',
                        'icon' => 'upload',
                        'items' => [
                            ['icon' => 'paperclip', 'title' => 'Format PDF, JPG, JPEG, PNG', 'desc' => 'Unggah bukti pendukung berformat PDF, JPG, JPEG, atau PNG dengan ukuran maksimal 5 MB per file (opsional saat tambah data).'],
                            ['icon' => 'edit', 'title' => 'Isi Nama File Otomatis', 'desc' => 'Saat memilih atau drag-and-drop file di pop-up Unggah Bukti, kolom Nama File otomatis terisi tanpa ekstensi dan bisa disesuaikan manual.'],
                            ['icon' => 'eye', 'title' => 'Ukuran File & Tooltip Nama', 'desc' => 'Setiap kartu bukti menampilkan ukuran file sebenarnya (KB/MB), nama lengkap melalui tooltip saat diarahkan kursor, dan tombol Unduh.'],
                            ['icon' => 'trash', 'title' => 'Hapus Bukti dengan Konfirmasi', 'desc' => 'Klik ikon tempat sampah merah untuk menghapus bukti yang keliru tanpa menghapus data rekognisi utamanya.'],
                        ],
                    ],
                    [
                        'tag' => 'Alur Pengajuan',
                        'title' => 'Status Draft, Pengajuan, & Alasan Penolakan',
                        'description' => 'Ikuti alur status pengajuan dari Draft hingga Disetujui serta cara menindaklanjuti pengajuan yang ditolak.',
                        'icon' => 'clipboard',
                        'items' => [
                            ['icon' => 'edit', 'title' => 'Simpan sebagai Draft', 'desc' => 'Data yang baru ditambahkan otomatis berstatus Draft sehingga Anda dapat melengkapi rincian dan bukti sebelum diajukan.'],
                            ['icon' => 'check-badge', 'title' => 'Ajukan untuk Verifikasi', 'desc' => 'Buka halaman Detail lalu klik Ajukan Rekognisi agar status berubah menjadi Diajukan dan diperiksa oleh Admin atau Penanggung Jawab prodi.'],
                            ['icon' => 'exclamation', 'title' => 'Baca Alasan Penolakan', 'desc' => 'Jika status menjadi Ditolak, buka panel Komentar pada halaman Detail untuk melihat catatan bertanda badge "Alasan Penolakan".'],
                            ['icon' => 'refresh', 'title' => 'Perbaiki & Ajukan Ulang', 'desc' => 'Lakukan perbaikan data atau bukti pada pengajuan yang ditolak, simpan perubahan, lalu ajukan kembali untuk diverifikasi.'],
                        ],
                    ],
                    [
                        'tag' => 'Kolaborasi & Notifikasi',
                        'title' => 'Kolaborator, Klaim Kolaborasi, & Notifikasi',
                        'description' => 'Kelola kerja sama kegiatan bersama rekan dosen dan pantau setiap pemberitahuan terbaru.',
                        'icon' => 'user-group',
                        'items' => [
                            ['icon' => 'user-group', 'title' => 'Tambah Kolaborator Dosen', 'desc' => 'Pada panel Kolaborasi di halaman Detail, tambahkan rekan dosen yang terlibat dalam kegiatan atau publikasi bersama.'],
                            ['icon' => 'check-circle', 'title' => 'Klaim / Tolak Kolaborasi', 'desc' => 'Jika Anda ditambahkan sebagai kolaborator, buka halaman Detail dan klik Klaim atau Tolak pada banner konfirmasi kolaborasi.'],
                            ['icon' => 'chat', 'title' => 'Panel Komentar', 'desc' => 'Pantau komentar masukan dari Admin atau Penanggung Jawab prodi secara langsung di sisi kanan halaman Detail.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Lonceng Navbar', 'desc' => 'Cek ikon lonceng di kanan atas untuk pemberitahuan persetujuan, penolakan, komentar baru, dan undangan klaim kolaborasi.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya & Laporan',
                        'title' => 'Sumber Daya, Preview Dokumen, & Ekspor Excel',
                        'description' => 'Manfaatkan dokumen resmi fakultas dan unduh rekapitulasi capaian Anda kapan saja.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Sumber Daya', 'desc' => 'Di menu Sumber Daya, klik Preview untuk meninjau file PDF, Word (DOCX), atau gambar secara langsung di modal.'],
                            ['icon' => 'download', 'title' => 'Unduh Template Resmi', 'desc' => 'Unduh template surat tugas dan format berkas resmi fakultas yang disediakan Admin untuk kelengkapan dokumen Anda.'],
                            ['icon' => 'document-report', 'title' => 'Ekspor Rekap ke Excel', 'desc' => 'Klik tombol ekspor pada menu Rekognisi maupun tabel detail level Dashboard untuk mengunduh laporan Excel (.xlsx).'],
                            ['icon' => 'check-circle', 'title' => 'Siap Digunakan!', 'desc' => 'Anda telah memahami seluruh alur utama. Klik Selesai di bawah untuk mulai mengelola portofolio rekognisi Anda.'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
