<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\SecurityAuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DynamicRekognisiSubmissionService
{
    /**
     * Ambil daftar field aktif & terlihat yang dikelompokkan berdasarkan section
     * untuk form tambah/edit kategori dinamis (L2: multi-section).
     *
     * @return array<int, array{section: ?\App\Models\FormSection, fields: Collection<int, FormField>}>
     */
    public function getGroupedFormFields(FormDefinition $definition): array
    {
        if ($definition->canAcceptNewSubmissions()) {
            return DynamicFormService::getGroupedActiveFields($definition->slug);
        }

        return [];
    }

    /**
     * Ambil daftar field aktif & terlihat (flat, terurut deterministik).
     *
     * @return Collection<int, FormField>
     */
    public function getActiveVisibleFields(FormDefinition $definition): Collection
    {
        return $definition->fields()
            ->where('is_active', true)
            ->where('is_visible', true)
            ->where('is_core', false)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Ambil kolom tabel dinamis yang bertanda show_in_table = true secara deterministik.
     * Bekerja baik untuk kategori aktif maupun kategori arsip (M2).
     *
     * @return Collection<int, FormField>
     */
    public function getTableColumns(FormDefinition $definition): Collection
    {
        return $definition->fields()
            ->where('is_core', false)
            ->where('show_in_table', true)
            ->where('is_active', true)
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tentukan apakah kategori memiliki sumber tahun yang valid (L1 & L2):
     * - true jika kategori memiliki field bertipe `date` aktif & terlihat, atau
     * - true jika terdapat submission dalam cakupan akses pengguna (`$scopedBaseQuery`) dengan `event_year` non-null.
     */
    public function hasValidYearSource(FormDefinition $definition, ?Builder $scopedBaseQuery = null): bool
    {
        if ($definition->hasTemporalField()) {
            return true;
        }

        if ($scopedBaseQuery !== null) {
            return (clone $scopedBaseQuery)
                ->whereNotNull('event_year')
                ->exists();
        }

        return DynamicRekognisiSubmission::where('form_definition_id', $definition->id)
            ->whereNotNull('event_year')
            ->exists();
    }

    /**
     * Terapkan cakupan akses listing berdasarkan role (mengikuti aturan sistem lama).
     */
    public function scopeAccessibleSubmissions(Builder $query, User $user): Builder
    {
        if (in_array($user->role, ['admin', 'tendik'], true)) {
            return $query;
        }

        if ($user->role === 'penanggung_jawab') {
            $dosenIds = $user->accessibleDosenIds();
            if (empty($dosenIds)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $q) use ($dosenIds, $user) {
                $q->whereIn('dosen_id', $dosenIds)
                    ->orWhereHas('collaborators', function (Builder $sub) use ($dosenIds, $user) {
                        $sub->where('claim_status', '!=', KolaboratorClaimService::STATUS_REJECTED)
                            ->where(function (Builder $inner) use ($dosenIds, $user) {
                                $inner->whereIn('dosen_id', $dosenIds)
                                    ->orWhere('user_id', $user->id);
                            });
                    });
            });
        }

        // Role dosen: hanya milik sendiri atau kolaborator (kecuali yang sudah ditolak)
        $dosenId = $user->dosen?->id;
        if (!$dosenId) {
            return $query->whereHas('collaborators', function (Builder $sub) use ($user) {
                $sub->where('claim_status', '!=', KolaboratorClaimService::STATUS_REJECTED)
                    ->where('user_id', $user->id);
            });
        }

        return $query->where(function (Builder $q) use ($dosenId, $user) {
            $q->where('dosen_id', $dosenId)
                ->orWhereHas('collaborators', function (Builder $sub) use ($dosenId, $user) {
                    $sub->where('claim_status', '!=', KolaboratorClaimService::STATUS_REJECTED)
                        ->where(function (Builder $inner) use ($dosenId, $user) {
                            $inner->where('dosen_id', $dosenId)
                                ->orWhere('user_id', $user->id);
                        });
                });
        });
    }

    /**
     * Periksa apakah pengguna berwenang melihat detail submission.
     */
    public function canViewSubmission(User $user, DynamicRekognisiSubmission $submission): bool
    {
        if (!$user->canAccessDynamicRekognisi()) {
            return false;
        }

        if ($user->canAccessSubmission($submission->dosen_id, $submission->collaboratorDosenIds())) {
            return true;
        }

        return $submission->collaborators()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Periksa apakah pengguna berwenang mengedit konten submission pada Tahap 4A.
     * - Kategori arsip/nonaktif bersifat read-only.
     * - Status Diajukan dan Disetujui tidak boleh diubah melalui endpoint edit Tahap 4A.
     * - Dosen dan Penanggung Jawab hanya boleh mengedit submission miliknya sendiri.
     */
    public function canEditSubmission(User $user, FormDefinition $definition, DynamicRekognisiSubmission $submission): bool
    {
        if (!$user->canAccessDynamicRekognisi()) {
            return false;
        }

        if (!$definition->canAcceptNewSubmissions()) {
            return false;
        }

        if ($submission->status === DynamicRekognisiSubmission::STATUS_DIAJUKAN) {
            return false;
        }

        if ($user->role === 'tendik') {
            return in_array($submission->status, [
                DynamicRekognisiSubmission::STATUS_DRAFT,
                DynamicRekognisiSubmission::STATUS_DITOLAK,
            ], true);
        }

        if ($user->role === 'admin') {
            return true;
        }

        $myDosenId = $user->dosen?->id;

        return $myDosenId !== null && (int) $myDosenId === (int) $submission->dosen_id;
    }

    /**
     * Periksa apakah pengguna berwenang menghapus submission Dynamic Rekognition.
     * Mengikuti aturan otorisasi sistem Legacy:
     * - Admin FTI & Tendik berhak menghapus seluruh submission pada kategori aktif.
     * - Dosen & Penanggung Jawab hanya berhak menghapus submission miliknya sendiri (kolaborator & PJ non-pemilik ditolak).
     * - Kategori arsip/nonaktif bersifat read-only.
     */
    public function canDeleteSubmission(User $user, FormDefinition $definition, DynamicRekognisiSubmission $submission): bool
    {
        if (!$user->canAccessDynamicRekognisi()) {
            return false;
        }

        if (!$definition->canAcceptNewSubmissions()) {
            return false;
        }

        if (in_array($user->role, ['admin', 'tendik'], true)) {
            return true;
        }

        $myDosenId = $user->dosen?->id;

        return $myDosenId !== null && (int) $myDosenId === (int) $submission->dosen_id;
    }

    /**
     * Soft-delete submission Dynamic Rekognition secara aman dan transaksional.
     * Menggunakan SoftDeletes agar seluruh relasi historis (komentar/workflow log, kolaborator,
     * dynamic_field_values, bukti umum 4B.6, dan dokumen custom field beserta file fisiknya) tetap terjaga.
     */
    public function deleteSubmission(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission,
        User $actor,
        ?Request $request = null
    ): void {
        if (!$this->canDeleteSubmission($actor, $definition, $submission)) {
            if ($request) {
                SecurityAuditService::logAccessDenied($request, $actor, ['owner', 'admin', 'tendik']);
            }
            throw new HttpException(403, 'Anda tidak memiliki izin untuk menghapus pengajuan ini.');
        }

        DB::transaction(function () use ($definition, $submission) {
            $locked = DynamicRekognisiSubmission::query()
                ->where('id', $submission->id)
                ->where('form_definition_id', $definition->id)
                ->lockForUpdate()
                ->firstOrFail();

            Notifikasi::where('url', 'rekognisi-dinamis/' . $definition->slug . '/' . $locked->id)->delete();

            // Soft delete single-model: tidak menghapus permanen relasi historis maupun file fisik di private storage.
            $locked->delete();
        });
    }

    /**
     * Validasi input form untuk pengajuan BARU (ketat mengikuti konfigurasi aktif Super Admin).
     * Tidak melemahkan validasi create demi data lama.
     *
     * @return array<string, mixed> Peta [field_key => normalized_value]
     *
     * @throws ValidationException
     */
    public function validateForCreate(Request $request, FormDefinition $definition): array
    {
        $activeFields = $this->getActiveVisibleFields($definition);

        return $this->validateFields($request, $activeFields, null, null);
    }

    /**
     * Validasi input form untuk EDIT submission lama berbasis schema_snapshot (M1).
     *
     * Aturan M1:
     * 1. Field yang dahulu opsional (di snapshot) lalu diubah menjadi wajib tidak memblokir edit bila kosong.
     * 2. Field baru yang ditambahkan setelah submission dibuat dan kini wajib tidak memblokir edit bila kosong.
     * 3. Opsi historis (select/radio/checkbox) yang sudah tersimpan tetap diizinkan walau dihapus dari opsi aktif.
     * 4. Nilai baru yang tidak termasuk opsi aktif maupun nilai historis tetap ditolak.
     *
     * @return array<string, mixed> Peta [field_key => normalized_value]
     *
     * @throws ValidationException
     */
    public function validateForUpdate(
        Request $request,
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): array {
        $activeFields = $this->getActiveVisibleFields($definition);

        return $this->validateFields($request, $activeFields, $submission, $submission->schema_snapshot);
    }

    /**
     * Simpan submission baru beserta seluruh field values dan metadata terhitung secara atomik (M3).
     *
     * @param  array<string, mixed>  $normalizedValues
     */
    public function createSubmission(
        FormDefinition $definition,
        User $actor,
        Dosen $ownerDosen,
        array $normalizedValues
    ): DynamicRekognisiSubmission {
        if (!$definition->canAcceptNewSubmissions()) {
            throw new LogicException(
                'Kategori rekognisi sedang diarsipkan atau nonaktif dan tidak dapat menerima pengajuan baru.'
            );
        }

        $activeFields = $this->getActiveVisibleFields($definition)->keyBy('field_key');

        return DB::transaction(function () use ($definition, $actor, $ownerDosen, $activeFields, $normalizedValues) {
            $submission = new DynamicRekognisiSubmission();
            $submission->form_definition_id = $definition->id;
            $submission->dosen_id = $ownerDosen->id;
            $submission->nama_dosen = $ownerDosen->nama_lengkap;
            $submission->status = DynamicRekognisiSubmission::STATUS_DRAFT;
            $submission->created_by = $actor->id;
            $submission->save();

            $this->persistFieldValues($submission, $activeFields, $normalizedValues);
            $this->syncComputedMetadata($submission, $definition);

            return $submission->fresh(['dosen', 'formDefinition', 'fieldValues.field']);
        });
    }

    /**
     * Perbarui nilai field aktif pada submission lama secara atomik tanpa mengubah
     * schema_snapshot, pemilik, kategori, status, maupun nilai field arsip (M1 & M3).
     *
     * @param  array<string, mixed>  $normalizedValues
     */
    public function updateSubmission(
        DynamicRekognisiSubmission $submission,
        FormDefinition $definition,
        array $normalizedValues
    ): DynamicRekognisiSubmission {
        $activeFields = $this->getActiveVisibleFields($definition)->keyBy('field_key');

        return DB::transaction(function () use ($submission, $definition, $activeFields, $normalizedValues) {
            $this->persistFieldValues($submission, $activeFields, $normalizedValues);
            $this->syncComputedMetadata($submission, $definition);

            return $submission->fresh(['dosen', 'formDefinition', 'fieldValues.field']);
        });
    }

    /**
     * Simpan seluruh nilai field ke `dynamic_field_values`.
     * Dipisah ke method protected agar dapat diuji rollback transaksinya (M3).
     *
     * @param  Collection<string, FormField>  $activeFieldsByKey
     * @param  array<string, mixed>  $normalizedValues
     */
    protected function persistFieldValues(
        DynamicRekognisiSubmission $submission,
        Collection $activeFieldsByKey,
        array $normalizedValues
    ): void {
        foreach ($normalizedValues as $fieldKey => $value) {
            $field = $activeFieldsByKey->get($fieldKey);
            if (!$field || $field->field_type === 'file') {
                continue;
            }

            $storedValue = $field->field_type === 'checkbox'
                ? json_encode(is_array($value) ? array_values($value) : [])
                : ($value === null ? null : (string) $value);

            DynamicFieldValue::updateOrCreate(
                [
                    'form_field_id' => $field->id,
                    'entity_type' => DynamicRekognisiSubmission::class,
                    'entity_id' => $submission->id,
                ],
                [
                    'value' => $storedValue,
                ]
            );
        }
    }

    /**
     * Hitung ulang metadata opsional: `summary_title`, `event_year`, dan `search_text` (M3 & L1).
     *
     * Aturan deterministik:
     * - `summary_title`: nilai non-kosong pertama dari field aktif bertanda `show_in_table = true`
     *   (diurutkan `sort_order`, `id`). Jika tidak ada, bernilai `null`.
     * - `event_year`: tahun 4 digit (2000–2099) dari field bertipe `date` valid pertama
     *   (prioritas `sort_order`, `id`). Tidak pernah mengambil dari `created_at`. Jika tidak ada, `null`.
     * - `search_text`: gabungan ternormalisasi dari `nama_dosen`, `status`, `event_year`,
     *   dan seluruh nilai field tersimpan (termasuk field arsip).
     */
    public function syncComputedMetadata(DynamicRekognisiSubmission $submission, FormDefinition $definition): void
    {
        $storedValues = DynamicFieldValue::query()
            ->where('entity_type', DynamicRekognisiSubmission::class)
            ->where('entity_id', $submission->id)
            ->with(['field'])
            ->get();

        $valuesByFieldId = $storedValues->keyBy('form_field_id');

        // 1. summary_title (opsional, deterministik dari field aktif & terlihat bertanda show_in_table = true — L1)
        $summaryTitle = null;
        $tableFields = $definition->fields()
            ->where('is_core', false)
            ->where('show_in_table', true)
            ->where('is_active', true)
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($tableFields as $field) {
            $valModel = $valuesByFieldId->get($field->id);
            if (!$valModel) {
                continue;
            }
            $display = trim($valModel->displayValue());
            if ($display !== '' && $display !== '-') {
                $summaryTitle = Str::limit($display, 250, '...');
                break;
            }
        }

        // 2. event_year (opsional, hanya dari field temporal aktif & terlihat bertipe `year` atau `date` valid rentang 2000–2099, prioritas sort_order lalu id)
        $eventYear = null;
        $temporalFields = $definition->fields()
            ->where('is_core', false)
            ->where('is_active', true)
            ->where('is_visible', true)
            ->whereIn('field_type', ['year', 'date'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($temporalFields as $temporalField) {
            $valModel = $valuesByFieldId->get($temporalField->id);
            if (!$valModel || $valModel->value === null || trim((string) $valModel->value) === '') {
                continue;
            }

            $rawStr = trim((string) $valModel->value);
            if ($temporalField->field_type === 'year') {
                if (preg_match('/^\d{4}$/', $rawStr) === 1) {
                    $year = (int) $rawStr;
                    if ($year >= 2000 && $year <= 2099) {
                        $eventYear = $year;
                        break;
                    }
                }
                continue;
            }

            try {
                $parsedDate = Carbon::parse($rawStr);
                $year = (int) $parsedDate->year;
                if ($year >= 2000 && $year <= 2099) {
                    $eventYear = $year;
                    break;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        // 3. search_text (nama_dosen + status + event_year + seluruh nilai field tersimpan termasuk arsip)
        $parts = array_filter([
            $submission->nama_dosen,
            $submission->status,
            $eventYear !== null ? (string) $eventYear : null,
        ], fn ($item) => $item !== null && trim((string) $item) !== '');

        foreach ($storedValues as $valModel) {
            $display = trim($valModel->displayValue());
            if ($display !== '' && $display !== '-') {
                $parts[] = $display;
            }
        }

        $normalizedSearch = preg_replace('/\s+/u', ' ', trim(implode(' ', $parts))) ?? '';

        $submission->summary_title = $summaryTitle;
        $submission->event_year = $eventYear;
        $submission->search_text = $normalizedSearch !== '' ? Str::limit($normalizedSearch, 60000, '') : null;
        $submission->save();
    }

    /**
     * Bangun struktur section & field untuk halaman DETAIL berdasarkan `schema_snapshot` historis (M2 & L2).
     * Menjamin field arsip, opsi lama yang dihapus, maupun nilai tambahan hasil edit tetap tampil.
     *
     * @return array{
     *     groups: array<int, array{title: string, description: ?string, items: array<int, array<string, mixed>>}>,
     *     archived_items: array<int, array<string, mixed>>
     * }
     */
    public function buildDetailStructureFromSnapshot(DynamicRekognisiSubmission $submission): array
    {
        $storedValues = DynamicFieldValue::query()
            ->where('entity_type', DynamicRekognisiSubmission::class)
            ->where('entity_id', $submission->id)
            ->with(['field'])
            ->get();

        $valuesByFieldId = $storedValues->keyBy('form_field_id');
        $valuesByKey = $storedValues
            ->filter(fn (DynamicFieldValue $v) => $v->field !== null)
            ->keyBy(fn (DynamicFieldValue $v) => $v->field->field_key);

        $currentFieldsById = FormField::withTrashed()
            ->where('form_definition_id', $submission->form_definition_id)
            ->get()
            ->keyBy('id');

        $fieldFilesGrouped = $submission->files()
            ->whereNotNull('form_field_id')
            ->with(['uploader.dosen', 'uploader.admin'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('form_field_id');

        $customFieldFileService = app(DynamicCustomFieldFileService::class);

        $snapshot = is_array($submission->schema_snapshot) ? $submission->schema_snapshot : [];
        $snapSections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $snapFields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $renderedValueIds = [];
        $groups = [];
        $renderedFieldIds = [];
        $archivedItems = [];

        $makeItem = function (array $snapField) use ($valuesByFieldId, $valuesByKey, $currentFieldsById, $fieldFilesGrouped, $customFieldFileService, &$renderedValueIds, &$renderedFieldIds, &$archivedItems): array {
            $fieldId = isset($snapField['id']) ? (int) $snapField['id'] : null;
            if ($fieldId !== null) {
                $renderedFieldIds[] = $fieldId;
            }
            $fieldKey = (string) ($snapField['field_key'] ?? '');
            $fieldType = (string) ($snapField['field_type'] ?? 'text');

            $valModel = ($fieldId !== null ? $valuesByFieldId->get($fieldId) : null)
                ?? ($fieldKey !== '' ? $valuesByKey->get($fieldKey) : null);

            if ($valModel) {
                $renderedValueIds[] = $valModel->id;
            }

            $currentField = $fieldId !== null ? $currentFieldsById->get($fieldId) : null;
            $isArchived = $currentField === null || $currentField->trashed() || !$currentField->is_active;

            $uploadedFieldFiles = [];
            if ($fieldType === 'file' && $fieldId !== null) {
                $uploadedFieldFiles = $fieldFilesGrouped->get($fieldId, collect())
                    ->map(fn ($fileModel) => $customFieldFileService->formatFileForUi($fileModel))
                    ->values()
                    ->all();
            }

            $displayValue = $fieldType === 'file'
                ? (!empty($uploadedFieldFiles) ? count($uploadedFieldFiles) . ' dokumen terunggah' : '-')
                : ($valModel ? $valModel->displayValue() : '-');
            $rawValue = $valModel ? $valModel->parsedValue() : null;

            $isHistoricalOption = false;
            if (in_array($fieldType, DynamicFormService::optionBasedTypes(), true) && $currentField && $displayValue !== '-') {
                $activeOptions = is_array($currentField->options) ? $currentField->options : [];
                if ($fieldType === 'checkbox' && is_array($rawValue)) {
                    foreach ($rawValue as $opt) {
                        if (!in_array((string) $opt, $activeOptions, true)) {
                            $isHistoricalOption = true;
                            break;
                        }
                    }
                } elseif (is_string($rawValue) && $rawValue !== '' && !in_array($rawValue, $activeOptions, true)) {
                    $isHistoricalOption = true;
                }
            }

            $item = [
                'field_id' => $fieldId,
                'label' => (string) ($snapField['label'] ?? $currentField?->label ?? $fieldKey),
                'field_key' => $fieldKey,
                'field_type' => $fieldType,
                'display_value' => $displayValue,
                'raw_value' => $rawValue,
                'files' => $uploadedFieldFiles,
                'is_required' => (bool) ($snapField['is_required'] ?? false),
                'is_archived' => $isArchived,
                'is_historical_option' => $isHistoricalOption,
            ];

            if ($isArchived && $displayValue !== '-') {
                $archivedItems[] = $item;
            }

            return $item;
        };

        if (!empty($snapFields)) {
            $usedSnapFieldKeys = [];

            usort($snapSections, fn ($a, $b) => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));
            usort($snapFields, fn ($a, $b) => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));

            foreach ($snapSections as $sec) {
                $secId = isset($sec['id']) ? (int) $sec['id'] : null;
                $items = [];
                foreach ($snapFields as $idx => $sf) {
                    if (isset($sf['form_section_id']) && (int) $sf['form_section_id'] === $secId) {
                        $items[] = $makeItem($sf);
                        $usedSnapFieldKeys[$idx] = true;
                    }
                }

                if (!empty($items)) {
                    $groups[] = [
                        'title' => (string) ($sec['title'] ?? 'Informasi'),
                        'description' => isset($sec['description']) ? (string) $sec['description'] : null,
                        'items' => $items,
                    ];
                }
            }

            $unsectionedItems = [];
            foreach ($snapFields as $idx => $sf) {
                if (!isset($usedSnapFieldKeys[$idx])) {
                    $unsectionedItems[] = $makeItem($sf);
                }
            }

            if (!empty($unsectionedItems)) {
                $groups[] = [
                    'title' => empty($groups) ? 'Informasi Pengajuan' : 'Informasi Lainnya',
                    'description' => null,
                    'items' => $unsectionedItems,
                ];
            }
        }

        // Sertakan nilai yang disimpan belakangan (mis. field baru ditambahkan setelah snapshot awal)
        $extraItems = [];
        foreach ($storedValues as $valModel) {
            if (in_array($valModel->id, $renderedValueIds, true)) {
                continue;
            }
            $field = $valModel->field;
            if (!$field) {
                continue;
            }
            $displayValue = $valModel->displayValue();
            if ($displayValue === '-') {
                continue;
            }

            $isArchived = $field->trashed() || !$field->is_active;
            $item = [
                'label' => $field->label,
                'field_key' => $field->field_key,
                'field_type' => $field->field_type,
                'display_value' => $displayValue,
                'raw_value' => $valModel->parsedValue(),
                'is_required' => (bool) $field->is_required,
                'is_archived' => $isArchived,
                'is_historical_option' => false,
            ];

            $extraItems[] = $item;
            if ($isArchived) {
                $archivedItems[] = $item;
            }
        }

        // F-03: Sertakan field tipe file yang ditambahkan setelah snapshot awal bila memiliki file terkait
        foreach ($fieldFilesGrouped as $fieldIdKey => $filesCollection) {
            $fieldId = (int) $fieldIdKey;
            if ($fieldId <= 0 || in_array($fieldId, $renderedFieldIds, true) || $filesCollection->isEmpty()) {
                continue;
            }

            $field = $currentFieldsById->get($fieldId);
            if (!$field || $field->field_type !== 'file') {
                continue;
            }

            $uploadedFieldFiles = $filesCollection
                ->map(fn ($fileModel) => $customFieldFileService->formatFileForUi($fileModel))
                ->values()
                ->all();

            if (empty($uploadedFieldFiles)) {
                continue;
            }

            $isArchived = $field->trashed() || !$field->is_active;
            $item = [
                'field_id' => $fieldId,
                'label' => $field->label,
                'field_key' => $field->field_key,
                'field_type' => 'file',
                'display_value' => count($uploadedFieldFiles) . ' dokumen terunggah',
                'raw_value' => null,
                'files' => $uploadedFieldFiles,
                'is_required' => (bool) $field->is_required,
                'is_archived' => $isArchived,
                'is_historical_option' => false,
            ];

            $extraItems[] = $item;
            if ($isArchived) {
                $archivedItems[] = $item;
            }
        }

        if (!empty($extraItems)) {
            $groups[] = [
                'title' => empty($groups) ? 'Informasi Pengajuan' : 'Field Tambahan',
                'description' => null,
                'items' => $extraItems,
            ];
        }

        return [
            'groups' => $groups,
            'archived_items' => $archivedItems,
        ];
    }

    /**
     * Mesin validasi internal untuk create & update berbasis schema_snapshot (M1).
     *
     * @param  Collection<int, FormField>  $activeFields
     * @param  array<string, mixed>|null  $schemaSnapshot
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateFields(
        Request $request,
        Collection $activeFields,
        ?DynamicRekognisiSubmission $existingSubmission,
        ?array $schemaSnapshot
    ): array {
        if ($activeFields->isEmpty()) {
            return [];
        }

        $input = $request->input('custom_fields', []);
        if (!is_array($input)) {
            $input = [];
        }

        $existingValuesByFieldId = [];
        if ($existingSubmission !== null) {
            $existingValuesByFieldId = DynamicFieldValue::query()
                ->where('entity_type', DynamicRekognisiSubmission::class)
                ->where('entity_id', $existingSubmission->id)
                ->pluck('value', 'form_field_id')
                ->toArray();
        }

        $snapshotIndex = $this->indexSnapshotFields($schemaSnapshot);

        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($activeFields as $field) {
            if ($field->field_type === 'file') {
                // Validasi field tipe Upload Dokumen ditangani secara khusus oleh DynamicCustomFieldFileService (M2 - Opsi A).
                continue;
            }

            $attrKey = 'custom_fields.' . $field->field_key;
            $attributes[$attrKey] = $field->label;

            $rawStored = $existingValuesByFieldId[$field->id] ?? null;
            $hasExistingValue = $this->hasNonEmptyStoredValue($field, $rawStored);

            $enforceRequired = (bool) $field->is_required
                && !$this->isFieldRequiredRelaxedForSubmission($field, $existingSubmission, $hasExistingValue, $snapshotIndex);

            $fieldRules = [$enforceRequired ? 'required' : 'nullable'];
            $activeOptions = is_array($field->options) ? array_values($field->options) : [];
            $historicalOptions = $existingSubmission !== null
                ? $this->extractHistoricalOptions($field, $rawStored)
                : [];
            $allowedOptions = array_values(array_unique(array_merge($activeOptions, $historicalOptions)));

            switch ($field->field_type) {
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'year':
                    $fieldRules[] = 'integer';
                    $fieldRules[] = 'digits:4';
                    $submittedYear = isset($input[$field->field_key]) && (is_string($input[$field->field_key]) || is_numeric($input[$field->field_key]))
                        ? trim((string) $input[$field->field_key])
                        : '';
                    $isUnchangedHistoricalYear = $existingSubmission !== null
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
                    // M1: Validasi rentang 2000-01-01 s.d. 2099-12-31 untuk semua nilai baru/diubah;
                    // nilai tanggal historis lama di luar rentang tetap diizinkan bila tidak diubah saat edit.
                    $submittedDate = isset($input[$field->field_key]) && is_string($input[$field->field_key])
                        ? trim($input[$field->field_key])
                        : '';
                    $isUnchangedHistoricalDate = $existingSubmission !== null
                        && $rawStored !== null
                        && trim((string) $rawStored) !== ''
                        && $submittedDate === trim((string) $rawStored);

                    if (!$isUnchangedHistoricalDate) {
                        $fieldRules[] = 'after_or_equal:2000-01-01';
                        $fieldRules[] = 'before_or_equal:2099-12-31';
                        $messages[$attrKey . '.after_or_equal'] = $field->label . ' harus berada pada rentang tahun 2000 sampai 2099.';
                        $messages[$attrKey . '.before_or_equal'] = $field->label . ' harus berada pada rentang tahun 2000 sampai 2099.';
                    }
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
                    if (!empty($allowedOptions)) {
                        $fieldRules[] = Rule::in($allowedOptions);
                    }
                    break;
                case 'checkbox':
                    $fieldRules[] = 'array';
                    if (!empty($allowedOptions)) {
                        $rules[$attrKey . '.*'] = ['string', Rule::in($allowedOptions)];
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
        foreach ($activeFields as $field) {
            if ($field->field_type === 'file') {
                continue;
            }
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

    private function hasNonEmptyStoredValue(FormField $field, mixed $rawStored): bool
    {
        if ($rawStored === null) {
            return false;
        }

        if ($field->field_type === 'checkbox') {
            $decoded = json_decode((string) $rawStored, true);
            return is_array($decoded) && count($decoded) > 0;
        }

        return trim((string) $rawStored) !== '';
    }

    /**
     * Ekstrak nilai opsi historis yang sedang tersimpan pada submission agar tidak ditolak saat edit (M1).
     *
     * @return list<string>
     */
    private function extractHistoricalOptions(FormField $field, mixed $rawStored): array
    {
        if ($rawStored === null || !in_array($field->field_type, DynamicFormService::optionBasedTypes(), true)) {
            return [];
        }

        if ($field->field_type === 'checkbox') {
            $decoded = json_decode((string) $rawStored, true);
            if (!is_array($decoded)) {
                return [];
            }

            return array_values(array_filter(array_map('strval', $decoded), fn (string $v) => $v !== ''));
        }

        $str = trim((string) $rawStored);

        return $str !== '' ? [$str] : [];
    }

    /**
     * Daftar field_key yang pada mode edit dilonggarkan dari kewajiban isi (M1 & L4)
     * karena pada schema_snapshot submission lama field tersebut belum ada atau dulunya opsional
     * dan saat ini belum memiliki nilai tersimpan.
     *
     * @return list<string>
     */
    public function getRelaxedRequiredFieldKeysForEdit(
        FormDefinition $definition,
        DynamicRekognisiSubmission $submission
    ): array {
        $activeFields = $this->getActiveVisibleFields($definition);
        if ($activeFields->isEmpty()) {
            return [];
        }

        $existingValuesByFieldId = DynamicFieldValue::query()
            ->where('entity_type', DynamicRekognisiSubmission::class)
            ->where('entity_id', $submission->id)
            ->pluck('value', 'form_field_id')
            ->toArray();

        $snapshotIndex = $this->indexSnapshotFields($submission->schema_snapshot);

        $existingFileFieldIds = $submission->files()
            ->whereNotNull('form_field_id')
            ->distinct()
            ->pluck('form_field_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $relaxedKeys = [];
        foreach ($activeFields as $field) {
            $rawStored = $existingValuesByFieldId[$field->id] ?? null;
            $hasExistingValue = $field->field_type === 'file'
                ? in_array((int) $field->id, $existingFileFieldIds, true)
                : $this->hasNonEmptyStoredValue($field, $rawStored);

            if ($this->isFieldRequiredRelaxedForSubmission($field, $submission, $hasExistingValue, $snapshotIndex)) {
                $relaxedKeys[] = $field->field_key;
            }
        }

        return $relaxedKeys;
    }

    /**
     * Indeks field dalam schema_snapshot berdasarkan id dan field_key (I3: helper bersama).
     *
     * @param  array<string, mixed>|null  $schemaSnapshot
     * @return array{by_id: array<int, array<string, mixed>>, by_key: array<string, array<string, mixed>>}
     */
    private function indexSnapshotFields(?array $schemaSnapshot): array
    {
        $byId = [];
        $byKey = [];

        if (is_array($schemaSnapshot) && is_array($schemaSnapshot['fields'] ?? null)) {
            foreach ($schemaSnapshot['fields'] as $sf) {
                if (!is_array($sf)) {
                    continue;
                }
                if (isset($sf['id'])) {
                    $byId[(int) $sf['id']] = $sf;
                }
                if (!empty($sf['field_key'])) {
                    $byKey[(string) $sf['field_key']] = $sf;
                }
            }
        }

        return [
            'by_id' => $byId,
            'by_key' => $byKey,
        ];
    }

    /**
     * Tentukan apakah kewajiban isi sebuah field dilonggarkan pada edit submission lama (I3: single source of truth).
     *
     * @param  array{by_id: array<int, array<string, mixed>>, by_key: array<string, array<string, mixed>>}  $snapshotIndex
     */
    private function isFieldRequiredRelaxedForSubmission(
        FormField $field,
        ?DynamicRekognisiSubmission $submission,
        bool $hasExistingValue,
        array $snapshotIndex
    ): bool {
        if (!$field->is_required || $submission === null || $hasExistingValue) {
            return false;
        }

        $byId = $snapshotIndex['by_id'];
        $byKey = $snapshotIndex['by_key'];

        if (!empty($byId) || !empty($byKey)) {
            $snapField = $byId[$field->id] ?? $byKey[$field->field_key] ?? null;

            return $snapField === null || empty($snapField['is_required']);
        }

        return (bool) (
            $submission->created_at
            && $field->created_at
            && $field->created_at->gt($submission->created_at)
        );
    }
}
