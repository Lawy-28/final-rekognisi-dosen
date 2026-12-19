<?php

namespace App\Services;

use App\Models\DynamicFieldValue;
use App\Models\FormDefinition;
use App\Models\FormField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DynamicFormService
{
    public const CACHE_KEY_PREFIX = 'dynamic_form_schema_v1_';

    /**
     * Daftar resmi 10 kategori Rekognisi yang didukung oleh Dynamic Form Builder.
     *
     * @return array<string, array{label: string, name: string, description: string, model: class-string, core_keys: array<int, string>}>
     */
    public static function categories(): array
    {
        return [
            'rekognisi' => [
                'label' => 'Rekognisi',
                'name' => 'Formulir Rekognisi Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Rekognisi (umum).',
                'model' => \App\Models\Rekognisi::class,
                'core_keys' => ['bentuk_rekognisi', 'tahun', 'penyelenggara', 'tingkat'],
            ],
            'publikasi' => [
                'label' => 'Publikasi',
                'name' => 'Formulir Publikasi Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir pengisian Publikasi Dosen.',
                'model' => \App\Models\Publikasi::class,
                'core_keys' => ['kontributor', 'judul', 'jenis', 'tingkat_rekognisi', 'penerbit', 'tahun', 'link_publikasi'],
            ],
            'hki' => [
                'label' => 'HKI',
                'name' => 'Formulir Hak Kekayaan Intelektual (HKI)',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir HKI Dosen.',
                'model' => \App\Models\Hki::class,
                'core_keys' => ['judul', 'jenis', 'tahun', 'hak_cipta'],
            ],
            'penelitian' => [
                'label' => 'Penelitian',
                'name' => 'Formulir Penelitian Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Penelitian Dosen.',
                'model' => \App\Models\Penelitian::class,
                'core_keys' => ['jabatan', 'judul', 'tahun', 'besaran_dana', 'sumber_dana', 'dana', 'sumber'],
            ],
            'pengabdian' => [
                'label' => 'Pengabdian',
                'name' => 'Formulir Pengabdian Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Pengabdian Dosen.',
                'model' => \App\Models\Pengabdian::class,
                'core_keys' => ['jabatan', 'tahun', 'besaran_dana', 'sumber_dana', 'dana', 'sumber'],
            ],
            'rekognisi_lainnya' => [
                'label' => 'Rekognisi Lainnya',
                'name' => 'Formulir Rekognisi Lainnya',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Rekognisi Lainnya.',
                'model' => \App\Models\RekognisiLainnya::class,
                'core_keys' => ['judul_rekognisi', 'tahun_rekognisi', 'tingkat_rekognisi', 'penyelenggara_rekognisi', 'bukti_rekognisi'],
            ],
            'visiting_lectures' => [
                'label' => 'Visiting Lecturer',
                'name' => 'Formulir Visiting Lecturer',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Visiting Lecturer.',
                'model' => \App\Models\VisitingLecture::class,
                'core_keys' => ['judul_kegiatan', 'institusi_tujuan', 'tingkat_rekognisi', 'topik', 'tahun_kegiatan', 'bukti_kegiatan'],
            ],
            'penghargaan' => [
                'label' => 'Penghargaan',
                'name' => 'Formulir Penghargaan Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Penghargaan Dosen.',
                'model' => \App\Models\Penghargaan::class,
                'core_keys' => ['nama_penghargaan', 'jenis_penghargaan', 'instansi_pemberi', 'tingkat_penghargaan', 'tahun', 'bukti_penghargaan'],
            ],
            'sertifikasi' => [
                'label' => 'Sertifikasi',
                'name' => 'Formulir Sertifikasi Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Sertifikasi Dosen.',
                'model' => \App\Models\Sertifikasi::class,
                'core_keys' => ['jenis_sertifikasi', 'no_registrasi_pendidik', 'no_sk', 'tingkat_rekognisi', 'tahun_sertifikasi', 'bukti_sertifikasi'],
            ],
            'anggota_profesi' => [
                'label' => 'Anggota Profesi',
                'name' => 'Formulir Anggota Profesi',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Anggota Profesi.',
                'model' => \App\Models\AnggotaProfesi::class,
                'core_keys' => ['nama_organisasi', 'jenis_organisasi', 'peran_jabatan', 'periode_keanggotaan', 'instansi_profesi', 'bukti_anggota_profesi'],
            ],
        ];
    }

    public static function isSupportedCategory(string $slug): bool
    {
        if (array_key_exists($slug, self::categories())) {
            return true;
        }

        try {
            return FormDefinition::dynamic()->where('slug', $slug)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Slug terlarang untuk kategori dinamis agar tidak bentrok dengan 10 kategori bawaan maupun route.
     *
     * @return list<string>
     */
    public static function reservedCategorySlugs(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::categories()),
            [
                'categories',
                'category',
                'create',
                'store',
                'edit',
                'update',
                'delete',
                'archive',
                'archived',
                'reactivate',
                'restore',
                'reorder',
                'sections',
                'fields',
                'export',
                'dynamic',
                'all',
                'system',
            ]
        )));
    }

    /**
     * Validasi format slug kategori dinamis (huruf kecil, angka, strip, underscore).
     */
    public static function isValidCategorySlug(string $slug): bool
    {
        if (!preg_match('/^[a-z][a-z0-9_-]{1,60}$/', $slug)) {
            return false;
        }

        return !in_array($slug, self::reservedCategorySlugs(), true);
    }

    /**
     * Ambil daftar kategori dinamis buatan Super Admin.
     *
     * @return Collection<int, FormDefinition>
     */
    public static function getDynamicCategories(bool $includeArchived = false): Collection
    {
        try {
            $query = FormDefinition::dynamic()->ordered();
            if (!$includeArchived) {
                $query->active();
            }

            return $query->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Ambil kategori dinamis yang aktif, tidak diarsipkan, dan diizinkan tampil
     * pada dropdown internal "+ Rekognisi Dosen", terurut sesuai sort_order.
     *
     * @return Collection<int, FormDefinition>
     */
    public static function getDropdownDynamicCategories(): Collection
    {
        try {
            return FormDefinition::dynamic()
                ->visibleInDropdown()
                ->ordered()
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Resolusi metadata tampilan kategori (baik 10 kategori sistem maupun kategori dinamis).
     *
     * @return array<string, mixed>|null
     */
    public static function resolveCategoryMeta(string $slug, ?FormDefinition $definition = null): ?array
    {
        $systemCategories = self::categories();
        if (isset($systemCategories[$slug])) {
            return array_merge($systemCategories[$slug], [
                'is_system' => true,
                'icon' => $definition?->icon ?? 'document-badge',
                'accent_color' => $definition?->accent_color ?? '#006A71',
                'is_archived' => false,
                'schema_version' => (int) ($definition?->schema_version ?? 1),
            ]);
        }

        $def = $definition ?? FormDefinition::dynamic()->where('slug', $slug)->first();
        if (!$def) {
            return null;
        }

        return [
            'label' => $def->name,
            'name' => $def->name,
            'description' => $def->description ?: 'Konfigurasi struktur section dan field untuk jenis rekognisi dinamis.',
            'model' => \App\Models\DynamicRekognisiSubmission::class,
            'core_keys' => [],
            'is_system' => false,
            'icon' => $def->icon ?? 'document-badge',
            'accent_color' => $def->accent_color ?? '#006A71',
            'sort_order' => (int) ($def->sort_order ?? 100),
            'is_active' => (bool) $def->is_active,
            'is_archived' => $def->isArchived(),
            'show_in_dropdown' => (bool) $def->show_in_dropdown,
            'schema_version' => (int) ($def->schema_version ?? 1),
        ];
    }

    /**
     * Whitelist tipe field yang didukung penuh oleh renderer, validator, dan penyimpanan.
     *
     * @return array<string, string>
     */
    public static function supportedFieldTypes(): array
    {
        return [
            'text' => 'Text (Satu Baris)',
            'textarea' => 'Textarea (Paragraf)',
            'number' => 'Number (Angka)',
            'year' => 'Tahun',
            'date' => 'Date (Tanggal)',
            'select' => 'Select (Dropdown)',
            'radio' => 'Radio (Pilihan Tunggal)',
            'checkbox' => 'Checkbox (Pilihan Ganda)',
            'url' => 'URL (Tautan)',
        ];
    }

    /**
     * Daftar tipe field berdasarkan jenis kategori.
     * M2 (Opsi A): Tipe `file` (Upload Dokumen) hanya tersedia untuk kategori custom Dynamic Rekognition (`is_system = false`).
     *
     * @return array<string, string>
     */
    public static function supportedFieldTypesForCategory(bool $isDynamicCategory = false): array
    {
        $types = self::supportedFieldTypes();

        if ($isDynamicCategory) {
            $types['file'] = 'Upload Dokumen';
        }

        return $types;
    }

    /**
     * Tipe field yang wajib memiliki daftar opsi pilihan.
     *
     * @return array<int, string>
     */
    public static function optionBasedTypes(): array
    {
        return ['select', 'radio', 'checkbox'];
    }

    /**
     * Key terlarang untuk custom field agar tidak bentrok dengan kolom sistem atau atribut internal.
     *
     * @return array<int, string>
     */
    public static function reservedFieldKeys(?string $slug = null): array
    {
        $base = [
            'id',
            'dosen_id',
            'id_dosen',
            'nama_dosen',
            'status',
            'created_by',
            'created_at',
            'updated_at',
            'deleted_at',
            '_token',
            '_method',
            'bukti',
            'custom_fields',
            'custom_fields_present',
        ];

        $categories = self::categories();
        if ($slug !== null) {
            if (isset($categories[$slug])) {
                return array_values(array_unique(array_merge($base, $categories[$slug]['core_keys'])));
            }

            // Kategori dinamis: hanya lindungi kolom metadata internal submission,
            // TIDAK memaksakan atau memblokir field form seperti judul/tahun/tingkat.
            return array_values(array_unique(array_merge($base, [
                'form_definition_id',
                'event_year',
                'summary_title',
                'search_text',
                'schema_version',
                'schema_snapshot',
            ])));
        }

        // Default (kompatibel dengan Unit Test Phase 4A): sertakan core keys publikasi
        return array_values(array_unique(array_merge($base, $categories['publikasi']['core_keys'])));
    }

    /**
     * Validasi format key field yang aman (snake_case huruf kecil, angka, underscore).
     */
    public static function isValidCustomFieldKey(string $key, ?string $slug = null): bool
    {
        if (!preg_match('/^[a-z][a-z0-9_]{1,60}$/', $key)) {
            return false;
        }

        return !in_array($key, self::reservedFieldKeys($slug), true);
    }

    /**
     * Deteksi payload berbahaya (tag HTML, JavaScript, PHP, atau pola injeksi) pada konfigurasi form.
     */
    public static function containsUnsafeConfigText(?string $text): bool
    {
        if ($text === null || $text === '') {
            return false;
        }

        if (preg_match('/<\s*\/?\s*[a-zA-Z?][^>]*>/', $text)) {
            return true;
        }

        if (preg_match('/(<\?php|javascript\s*:|vbscript\s*:|data\s*:\s*text\/html|on\w+\s*=)/i', $text)) {
            return true;
        }

        return false;
    }

    /**
     * Sinkronisasi idempoten core field baru (non-destruktif, tanpa migration)
     * agar Super Admin Form Builder dan formulir kategori selalu mengenali
     * dropdown tingkat_rekognisi pada Publikasi dan Sertifikasi serta link_publikasi pada Publikasi.
     *
     * Strategi optimasi & keamanan:
     * - Deduplikasi per-request via Request attributes (aman untuk PHP-FPM, PHPUnit, dan Octane;
     *   tidak memakai static state lintas request maupun cache panjang yang bisa menyembunyikan field hilang).
     * - Satu query ringan `whereIn('field_key', ...)` pada kondisi steady-state (0 query FormSection & 0 write).
     * - Penanganan race condition per item menggunakan unique constraint DB tanpa warning palsu.
     */
    public static function ensureSyncedCoreFields(string $slug, ?FormDefinition $definition = null): void
    {
        if (!in_array($slug, ['publikasi', 'sertifikasi'], true)) {
            return;
        }

        $request = null;
        $requestAttrKey = 'dynamic_form_core_synced_' . $slug;
        if (app()->bound('request')) {
            $boundRequest = request();
            if ($boundRequest instanceof Request) {
                if ($boundRequest->attributes->get($requestAttrKey, false) === true) {
                    return;
                }
                $request = $boundRequest;
            }
        }

        try {
            $definition = $definition ?? FormDefinition::where('slug', $slug)->first();
            if (!$definition) {
                return;
            }

            $targetKeys = $slug === 'publikasi'
                ? ['tingkat_rekognisi', 'link_publikasi']
                : ['tingkat_rekognisi'];

            $existingKeys = FormField::withTrashed()
                ->where('form_definition_id', $definition->id)
                ->whereIn('field_key', $targetKeys)
                ->pluck('field_key')
                ->all();

            $missingKeys = array_values(array_diff($targetKeys, $existingKeys));
            if (empty($missingKeys)) {
                if ($request !== null) {
                    $request->attributes->set($requestAttrKey, true);
                }

                return;
            }

            $defaultSection = \App\Models\FormSection::where('form_definition_id', $definition->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            $requiredSync = [];
            if (in_array('tingkat_rekognisi', $missingKeys, true)) {
                $requiredSync[] = [
                    'field_key' => 'tingkat_rekognisi',
                    'label' => 'Tingkat Rekognisi',
                    'field_type' => 'select',
                    'placeholder' => 'Pilih Tingkat Rekognisi',
                    'options' => ['Internasional', 'Nasional', 'Regional', 'Lokal'],
                    'sort_order' => 4,
                    'is_required' => true,
                    'is_locked_required' => true,
                    'section_id' => $defaultSection?->id,
                ];
            }

            if ($slug === 'publikasi' && in_array('link_publikasi', $missingKeys, true)) {
                $sectionTambahan = \App\Models\FormSection::where('form_definition_id', $definition->id)
                    ->where('slug', 'informasi-tambahan')
                    ->first();

                $requiredSync[] = [
                    'field_key' => 'link_publikasi',
                    'label' => 'Link Publikasi',
                    'field_type' => 'url',
                    'placeholder' => 'https://contoh-jurnal.ac.id/artikel-publikasi',
                    'options' => null,
                    'sort_order' => 7,
                    'is_required' => false,
                    'is_locked_required' => false,
                    'section_id' => $sectionTambahan?->id ?? $defaultSection?->id,
                ];
            }

            $createdAny = false;
            foreach ($requiredSync as $item) {
                try {
                    $field = new FormField();
                    $field->form_definition_id = $definition->id;
                    $field->form_section_id = $item['section_id'];
                    $field->field_key = $item['field_key'];
                    $field->label = $item['label'];
                    $field->field_type = $item['field_type'];
                    $field->placeholder = $item['placeholder'];
                    $field->options = $item['options'];
                    $field->sort_order = $item['sort_order'];
                    $field->is_required = $item['is_required'];
                    $field->is_visible = true;
                    $field->is_active = true;
                    $field->is_core = true;
                    $field->core_column = $item['field_key'];
                    $field->is_locked_required = $item['is_locked_required'];
                    $field->save();
                    $createdAny = true;
                } catch (\Throwable $itemError) {
                    if (self::isConcurrentDuplicateFieldError($itemError, $definition->id, $item['field_key'])) {
                        continue;
                    }

                    Log::warning('Gagal menyinkronkan core field tambahan secara idempoten.', [
                        'slug' => $slug,
                        'field_key' => $item['field_key'],
                        'error' => $itemError->getMessage(),
                    ]);
                }
            }

            if ($createdAny) {
                self::clearCache($slug);
            }

            if ($request !== null) {
                $request->attributes->set($requestAttrKey, true);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menyinkronkan core field tambahan secara idempoten.', [
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Deteksi apakah kegagalan insert berasal dari race condition unique constraint
     * (field sudah dibuat secara bersamaan oleh request lain).
     */
    private static function isConcurrentDuplicateFieldError(\Throwable $e, int $definitionId, string $fieldKey): bool
    {
        if ($e instanceof UniqueConstraintViolationException) {
            return true;
        }

        if ($e instanceof QueryException) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            if ($sqlState === '23000' || in_array($driverCode, [1062, 19], true)) {
                return true;
            }
        }

        return FormField::withTrashed()
            ->where('form_definition_id', $definitionId)
            ->where('field_key', $fieldKey)
            ->exists();
    }

    /**
     * Ambil definisi form beserta section & field aktifnya (dengan cache).
     */
    public static function getFormDefinition(string $slug = 'publikasi'): ?FormDefinition
    {
        try {
            return Cache::remember(self::CACHE_KEY_PREFIX . $slug, now()->addMinutes(10), function () use ($slug) {
                self::ensureSyncedCoreFields($slug);

                return FormDefinition::query()
                    ->where('slug', $slug)
                    ->where('is_active', true)
                    ->whereNull('archived_at')
                    ->with([
                        'sections' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
                        'fields' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
                    ])
                    ->first();
            });
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat definisi form dinamis, menggunakan fallback bawaan.', [
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Ambil daftar field aktif & terlihat yang sudah dikelompokkan berdasarkan section.
     *
     * @return array<int, array{section: ?\App\Models\FormSection, fields: Collection}>
     */
    public static function getGroupedActiveFields(string $slug = 'publikasi'): array
    {
        $definition = self::getFormDefinition($slug);
        if (!$definition) {
            return [];
        }

        $visibleFields = $definition->fields
            ->filter(fn (FormField $f) => $f->is_active && $f->is_visible)
            ->values();

        $groups = [];
        $usedIds = [];

        foreach ($definition->sections as $section) {
            $sectionFields = $visibleFields
                ->where('form_section_id', $section->id)
                ->sortBy(['sort_order', 'id'])
                ->values();

            if ($sectionFields->isNotEmpty()) {
                $groups[] = [
                    'section' => $section,
                    'fields' => $sectionFields,
                ];
                foreach ($sectionFields as $sf) {
                    $usedIds[] = $sf->id;
                }
            }
        }

        $unsectioned = $visibleFields
            ->reject(fn (FormField $f) => in_array($f->id, $usedIds, true))
            ->sortBy(['sort_order', 'id'])
            ->values();

        if ($unsectioned->isNotEmpty()) {
            $groups[] = [
                'section' => null,
                'fields' => $unsectioned,
            ];
        }

        return $groups;
    }

    /**
     * Peta konfigurasi field inti berdasarkan nama kolom (`kontributor`, `judul`, dst.).
     *
     * @return array<string, FormField>
     */
    public static function getCoreFieldsMap(string $slug = 'publikasi'): array
    {
        $definition = self::getFormDefinition($slug);
        if (!$definition) {
            return [];
        }

        $map = [];
        foreach ($definition->fields as $field) {
            if ($field->is_core && !empty($field->core_column)) {
                $map[$field->core_column] = $field;
            }
        }

        return $map;
    }

    /**
     * Ambil seluruh custom field (non-core) yang aktif dan terlihat pada form.
     */
    public static function getActiveCustomFields(string $slug = 'publikasi'): Collection
    {
        $definition = self::getFormDefinition($slug);
        if (!$definition) {
            return collect();
        }

        return $definition->fields
            ->filter(fn (FormField $f) => !$f->is_core && $f->is_active && $f->is_visible)
            ->sortBy(['sort_order', 'id'])
            ->values();
    }

    /**
     * Validasi nilai custom field yang dikirim pada request tambah/edit Publikasi.
     *
     * @return array<string, mixed> Peta [field_key => normalized_value]
     *
     * @throws ValidationException
     */
    public static function validateCustomSubmission(
        Request $request,
        string $slug = 'publikasi',
        ?Model $existingEntity = null,
        bool $isStatusVerificationOnly = false
    ): array {
        $customFields = self::getActiveCustomFields($slug);
        if ($customFields->isEmpty()) {
            return [];
        }

        $input = $request->input('custom_fields', []);
        if (!is_array($input)) {
            $input = [];
        }

        $existingValuesByFieldId = [];
        if ($existingEntity !== null) {
            $existingValuesByFieldId = DynamicFieldValue::where('entity_type', get_class($existingEntity))
                ->where('entity_id', $existingEntity->getKey())
                ->pluck('value', 'form_field_id')
                ->toArray();
        }

        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($customFields as $field) {
            $attrKey = 'custom_fields.' . $field->field_key;
            $attributes[$attrKey] = $field->label;

            // Tentukan apakah field wajib pada request ini (kompatibel dengan data lama)
            $enforceRequired = $field->is_required && !$isStatusVerificationOnly;
            if ($enforceRequired && $existingEntity !== null) {
                $hasExistingValue = array_key_exists($field->id, $existingValuesByFieldId)
                    && $existingValuesByFieldId[$field->id] !== null
                    && trim((string) $existingValuesByFieldId[$field->id]) !== '';

                // Jika field baru ditambahkan setelah record lama dibuat dan record lama belum punya nilai,
                // jangan blokir edit data lama.
                $createdAfterRecord = $existingEntity->created_at
                    && $field->created_at
                    && $field->created_at->gt($existingEntity->created_at);

                if ($createdAfterRecord && !$hasExistingValue) {
                    $enforceRequired = false;
                }
            }

            $fieldRules = [$enforceRequired ? 'required' : 'nullable'];
            $options = is_array($field->options) ? array_values($field->options) : [];

            switch ($field->field_type) {
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'year':
                    $fieldRules[] = 'integer';
                    $fieldRules[] = 'digits:4';
                    $rawStored = $existingValuesByFieldId[$field->id] ?? null;
                    $submittedYear = isset($input[$field->field_key]) && (is_string($input[$field->field_key]) || is_numeric($input[$field->field_key]))
                        ? trim((string) $input[$field->field_key])
                        : '';
                    $isUnchangedHistoricalYear = $existingEntity !== null
                        && $rawStored !== null
                        && trim((string) $rawStored) !== ''
                        && $submittedYear === trim((string) $rawStored);

                    if (!$isUnchangedHistoricalYear) {
                        $fieldRules[] = 'min:2000';
                        $fieldRules[] = 'max:2099';
                        $messages[$attrKey . '.min'] = $field->label . ' harus berada pada rentang tahun 2000 sampai 2099.';
                        $messages[$attrKey . '.max'] = $field->label . ' harus berada pada rentang tahun 2000 sampai 2099.';
                    }
                    $messages[$attrKey . '.integer'] = $field->label . ' harus berupa tahun 4 digit angka (2000–2099).';
                    $messages[$attrKey . '.digits'] = $field->label . ' harus berupa tahun 4 digit angka (2000–2099).';
                    break;
                case 'date':
                    $fieldRules[] = 'date';
                    break;
                case 'url':
                    $fieldRules[] = 'url';
                    $fieldRules[] = 'max:500';
                    $fieldRules[] = 'regex:/^https?:\/\//i';
                    $messages[$attrKey . '.regex'] = $field->label . ' harus diawali dengan http:// atau https://.';
                    break;
                case 'select':
                case 'radio':
                    $fieldRules[] = 'string';
                    if (!empty($options)) {
                        $fieldRules[] = Rule::in($options);
                    }
                    break;
                case 'checkbox':
                    $fieldRules[] = 'array';
                    if (!empty($options)) {
                        $rules[$attrKey . '.*'] = ['string', Rule::in($options)];
                    }
                    break;
                case 'textarea':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:2000';
                    break;
                default: // text
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:255';
                    break;
            }

            $rules[$attrKey] = $fieldRules;
        }

        $validator = Validator::make(['custom_fields' => $input], $rules, $messages, $attributes);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $normalized = [];
        foreach ($customFields as $field) {
            if (!array_key_exists($field->field_key, $input)) {
                if ($field->field_type === 'checkbox' && $request->has('custom_fields_present')) {
                    $normalized[$field->field_key] = [];
                }
                continue;
            }

            $val = $input[$field->field_key];
            if ($field->field_type === 'checkbox') {
                $normalized[$field->field_key] = is_array($val) ? array_values($val) : [];
            } else {
                $trimmed = is_string($val) ? trim($val) : $val;
                $normalized[$field->field_key] = ($trimmed === '' || $trimmed === null) ? null : (string) $trimmed;
            }
        }

        return $normalized;
    }

    /**
     * Simpan atau perbarui nilai custom field ke tabel `dynamic_field_values`.
     *
     * @param  array<string, mixed>  $normalizedValues
     */
    public static function saveCustomValues(Model $entity, array $normalizedValues, string $slug = 'publikasi'): void
    {
        if (empty($normalizedValues)) {
            return;
        }

        $customFields = self::getActiveCustomFields($slug)->keyBy('field_key');

        foreach ($normalizedValues as $fieldKey => $value) {
            $field = $customFields->get($fieldKey);
            if (!$field) {
                continue;
            }

            $storedValue = $field->field_type === 'checkbox'
                ? json_encode(is_array($value) ? array_values($value) : [])
                : ($value === null ? null : (string) $value);

            DynamicFieldValue::updateOrCreate(
                [
                    'form_field_id' => $field->id,
                    'entity_type' => get_class($entity),
                    'entity_id' => $entity->getKey(),
                ],
                [
                    'value' => $storedValue,
                ]
            );
        }
    }

    /**
     * Ambil seluruh nilai custom field tersimpan untuk suatu entitas (termasuk field yang diarsipkan).
     *
     * @return Collection<string, DynamicFieldValue>
     */
    public static function getValuesForEntity(Model $entity): Collection
    {
        return DynamicFieldValue::query()
            ->where('entity_type', get_class($entity))
            ->where('entity_id', $entity->getKey())
            ->with(['field'])
            ->get()
            ->filter(fn (DynamicFieldValue $v) => $v->field !== null)
            ->keyBy(fn (DynamicFieldValue $v) => $v->field->field_key);
    }

    /**
     * Ambil nilai historis untuk field yang sudah diarsipkan/nonaktif tetapi masih memiliki nilai.
     */
    public static function getArchivedValuesForEntity(Model $entity, Collection $activeCustomFields): Collection
    {
        $activeCustomKeys = $activeCustomFields->pluck('field_key')->all();

        return self::getValuesForEntity($entity)
            ->reject(fn ($val, $key) => in_array($key, $activeCustomKeys, true))
            ->filter(fn ($val) => $val->displayValue() !== '-')
            ->values();
    }

    /**
     * Hapus nilai custom field saat record entitas dihapus.
     */
    public static function deleteValuesForEntity(string $entityClass, int|string $entityId): void
    {
        DynamicFieldValue::where('entity_type', $entityClass)
            ->where('entity_id', (int) $entityId)
            ->delete();
    }

    /**
     * Bersihkan cache definisi form.
     */
    public static function clearCache(string $slug = 'publikasi'): void
    {
        Cache::forget(self::CACHE_KEY_PREFIX . $slug);
    }
}
