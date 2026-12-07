<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Services\DynamicFormService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FormBuilderController extends Controller
{
    private function resolveCategory(?string $category): string
    {
        $slug = $category ?: 'publikasi';
        if (!DynamicFormService::isSupportedCategory($slug)) {
            abort(404, 'Kategori formulir tidak ditemukan.');
        }

        return $slug;
    }

    private function getDefinition(string $slug): FormDefinition
    {
        return FormDefinition::where('slug', $slug)->firstOrFail();
    }

    private function redirectToCategory(string $slug): RedirectResponse
    {
        if ($slug === 'publikasi') {
            return redirect()->route('super-admin.form-builder.publikasi');
        }

        return redirect()->route('super-admin.form-builder.category', ['category' => $slug]);
    }

    public function index(?string $category = 'publikasi'): View
    {
        $activeSlug = $this->resolveCategory($category);
        $definition = $this->getDefinition($activeSlug);
        DynamicFormService::ensureSyncedCoreFields($activeSlug, $definition);
        $categories = DynamicFormService::categories();

        // Hitung jumlah field aktif per kategori untuk badge navigasi
        $countsBySlug = FormDefinition::query()
            ->withCount(['fields' => fn ($q) => $q->whereNull('deleted_at')])
            ->get()
            ->pluck('fields_count', 'slug')
            ->toArray();

        $sections = FormSection::where('form_definition_id', $definition->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $fields = FormField::where('form_definition_id', $definition->id)
            ->with('section')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $archivedFields = FormField::onlyTrashed()
            ->where('form_definition_id', $definition->id)
            ->with('section')
            ->orderByDesc('deleted_at')
            ->get();

        $previewGroups = DynamicFormService::getGroupedActiveFields($activeSlug);

        $stats = [
            'total_fields' => $fields->count(),
            'core_fields' => $fields->where('is_core', true)->count(),
            'custom_fields' => $fields->where('is_core', false)->count(),
            'archived_fields' => $archivedFields->count(),
        ];

        return view('super-admin.form-builder.publikasi', [
            'activeSlug' => $activeSlug,
            'activeCategoryMeta' => $categories[$activeSlug],
            'categories' => $categories,
            'countsBySlug' => $countsBySlug,
            'definition' => $definition,
            'sections' => $sections,
            'fields' => $fields,
            'archivedFields' => $archivedFields,
            'previewGroups' => $previewGroups,
            'stats' => $stats,
            'supportedTypes' => DynamicFormService::supportedFieldTypes(),
            'optionBasedTypes' => DynamicFormService::optionBasedTypes(),
        ]);
    }

    public function storeSection(Request $request, ?string $category = 'publikasi'): RedirectResponse
    {
        $slug = $this->resolveCategory($category);
        $definition = $this->getDefinition($slug);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (
            DynamicFormService::containsUnsafeConfigText($validated['title'])
            || DynamicFormService::containsUnsafeConfigText($validated['description'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'title' => 'Nama atau deskripsi section tidak boleh mengandung HTML, PHP, atau JavaScript mentah.',
            ]);
        }

        $baseSlug = Str::slug($validated['title']) ?: 'section';
        $sectionSlug = $baseSlug;
        $counter = 2;
        while (FormSection::where('form_definition_id', $definition->id)->where('slug', $sectionSlug)->exists()) {
            $sectionSlug = $baseSlug . '-' . $counter;
            $counter++;
        }

        FormSection::create([
            'form_definition_id' => $definition->id,
            'slug' => $sectionSlug,
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'sort_order' => isset($validated['sort_order'])
                ? (int) $validated['sort_order']
                : ((int) FormSection::where('form_definition_id', $definition->id)->max('sort_order') + 1),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Section formulir "' . trim($validated['title']) . '" berhasil ditambahkan.');
    }

    public function updateSection(Request $request): RedirectResponse
    {
        $slug = $this->resolveCategory($request->route('category'));
        $sectionParam = $request->route('formSection');
        $formSection = $sectionParam instanceof FormSection
            ? $sectionParam
            : FormSection::findOrFail((int) $sectionParam);

        $definition = $this->getDefinition($slug);
        if ((int) $formSection->form_definition_id !== (int) $definition->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (
            DynamicFormService::containsUnsafeConfigText($validated['title'])
            || DynamicFormService::containsUnsafeConfigText($validated['description'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'title' => 'Nama atau deskripsi section tidak boleh mengandung HTML, PHP, atau JavaScript mentah.',
            ]);
        }

        $formSection->title = trim($validated['title']);
        $formSection->description = isset($validated['description']) ? trim($validated['description']) : null;
        $formSection->sort_order = (int) $validated['sort_order'];
        $formSection->is_active = (bool) ($validated['is_active'] ?? false);
        $formSection->save();

        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Section "' . $formSection->title . '" berhasil diperbarui.');
    }

    public function storeField(Request $request, ?string $category = 'publikasi'): RedirectResponse
    {
        $slug = $this->resolveCategory($category);
        $definition = $this->getDefinition($slug);
        $supportedTypes = array_keys(DynamicFormService::supportedFieldTypes());

        $validated = $request->validate([
            'label' => ['required', 'string', 'min:2', 'max:120'],
            'field_key' => ['nullable', 'string', 'max:60'],
            'field_type' => ['required', 'string', Rule::in($supportedTypes)],
            'form_section_id' => [
                'nullable',
                'integer',
                Rule::exists('form_sections', 'id')->where('form_definition_id', $definition->id),
            ],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'help_text' => ['nullable', 'string', 'max:255'],
            'options_text' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_required' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->assertSafeConfigStrings($validated);

        $rawKey = trim((string) ($validated['field_key'] ?? ''));
        if ($rawKey === '') {
            $rawKey = Str::snake(Str::ascii($validated['label']));
            $rawKey = preg_replace('/[^a-z0-9_]/', '_', strtolower($rawKey));
            $rawKey = preg_replace('/_+/', '_', trim($rawKey, '_'));
            if ($rawKey === '' || !preg_match('/^[a-z]/', $rawKey)) {
                $rawKey = 'custom_' . $rawKey;
            }
        } else {
            $rawKey = strtolower($rawKey);
        }

        if (!DynamicFormService::isValidCustomFieldKey($rawKey, $slug)) {
            throw ValidationException::withMessages([
                'field_key' => 'Field key tidak valid atau menggunakan nama kolom sistem yang dilindungi. Gunakan huruf kecil, angka, dan underscore.',
            ]);
        }

        $existsKey = FormField::withTrashed()
            ->where('form_definition_id', $definition->id)
            ->where('field_key', $rawKey)
            ->exists();

        if ($existsKey) {
            throw ValidationException::withMessages([
                'field_key' => 'Field key "' . $rawKey . '" sudah digunakan pada kategori ini (termasuk di arsip). Gunakan key lain.',
            ]);
        }

        $options = $this->parseAndValidateOptions($validated['field_type'], $validated['options_text'] ?? null);

        $field = new FormField();
        $field->form_definition_id = $definition->id;
        $field->form_section_id = $validated['form_section_id'] ?? null;
        $field->field_key = $rawKey;
        $field->label = trim($validated['label']);
        $field->field_type = $validated['field_type'];
        $field->placeholder = isset($validated['placeholder']) && trim($validated['placeholder']) !== ''
            ? trim($validated['placeholder'])
            : null;
        $field->help_text = isset($validated['help_text']) && trim($validated['help_text']) !== ''
            ? trim($validated['help_text'])
            : null;
        $field->options = $options;
        $field->sort_order = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : ((int) FormField::where('form_definition_id', $definition->id)->max('sort_order') + 1);
        $field->is_required = (bool) ($validated['is_required'] ?? false);
        $field->is_visible = (bool) ($validated['is_visible'] ?? true);
        $field->is_active = (bool) ($validated['is_active'] ?? true);
        $field->is_core = false;
        $field->core_column = null;
        $field->is_locked_required = false;
        $field->save();

        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Custom field "' . $field->label . '" berhasil ditambahkan.');
    }

    public function updateField(Request $request): RedirectResponse
    {
        $slug = $this->resolveCategory($request->route('category'));
        $fieldParam = $request->route('formField');
        $formField = $fieldParam instanceof FormField
            ? $fieldParam
            : FormField::findOrFail((int) $fieldParam);

        $definition = $this->getDefinition($slug);
        if ((int) $formField->form_definition_id !== (int) $definition->id) {
            abort(404);
        }

        $supportedTypes = array_keys(DynamicFormService::supportedFieldTypes());

        $validated = $request->validate([
            'label' => ['required', 'string', 'min:2', 'max:120'],
            'field_type' => ['required', 'string', Rule::in($supportedTypes)],
            'form_section_id' => [
                'nullable',
                'integer',
                Rule::exists('form_sections', 'id')->where('form_definition_id', $definition->id),
            ],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'help_text' => ['nullable', 'string', 'max:255'],
            'options_text' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_required' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->assertSafeConfigStrings($validated);

        $formField->label = trim($validated['label']);
        $formField->form_section_id = $validated['form_section_id'] ?? null;
        $formField->placeholder = isset($validated['placeholder']) && trim($validated['placeholder']) !== ''
            ? trim($validated['placeholder'])
            : null;
        $formField->help_text = isset($validated['help_text']) && trim($validated['help_text']) !== ''
            ? trim($validated['help_text'])
            : null;
        $formField->sort_order = (int) $validated['sort_order'];

        if ($formField->is_core) {
            if (in_array($formField->field_type, DynamicFormService::optionBasedTypes(), true)) {
                $formField->options = $this->parseAndValidateOptions($formField->field_type, $validated['options_text'] ?? null);
            }
            if ($formField->is_locked_required) {
                $formField->is_required = true;
                $formField->is_visible = true;
                $formField->is_active = true;
            } else {
                $formField->is_required = (bool) ($validated['is_required'] ?? false);
                $formField->is_visible = (bool) ($validated['is_visible'] ?? false);
                $formField->is_active = (bool) ($validated['is_active'] ?? false);
            }
        } else {
            $options = $this->parseAndValidateOptions($validated['field_type'], $validated['options_text'] ?? null);
            $formField->field_type = $validated['field_type'];
            $formField->options = $options;
            $formField->is_required = (bool) ($validated['is_required'] ?? false);
            $formField->is_visible = (bool) ($validated['is_visible'] ?? false);
            $formField->is_active = (bool) ($validated['is_active'] ?? false);
        }

        $formField->save();
        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Konfigurasi field "' . $formField->label . '" berhasil diperbarui.');
    }

    public function toggleField(Request $request): RedirectResponse
    {
        $slug = $this->resolveCategory($request->route('category'));
        $fieldParam = $request->route('formField');
        $formField = $fieldParam instanceof FormField
            ? $fieldParam
            : FormField::findOrFail((int) $fieldParam);

        $definition = $this->getDefinition($slug);
        if ((int) $formField->form_definition_id !== (int) $definition->id) {
            abort(404);
        }

        if ($formField->is_core && $formField->is_locked_required) {
            abort(403, 'Field inti wajib sistem tidak dapat dinonaktifkan.');
        }

        $formField->is_active = !$formField->is_active;
        $formField->save();

        DynamicFormService::clearCache($slug);

        $statusLabel = $formField->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->redirectToCategory($slug)
            ->with('success', 'Field "' . $formField->label . '" berhasil ' . $statusLabel . '.');
    }

    public function reorderFields(Request $request, ?string $category = 'publikasi'): RedirectResponse
    {
        $slug = $this->resolveCategory($category);
        $definition = $this->getDefinition($slug);

        $validated = $request->validate([
            'field_id' => ['required', 'integer', 'exists:form_fields,id'],
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $field = FormField::where('form_definition_id', $definition->id)
            ->findOrFail($validated['field_id']);

        $siblings = FormField::where('form_definition_id', $definition->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        foreach ($siblings as $idx => $item) {
            $item->sort_order = $idx + 1;
            $item->save();
        }

        $currentIdx = $siblings->search(fn (FormField $f) => $f->id === $field->id);
        if ($currentIdx !== false) {
            $swapIdx = $validated['direction'] === 'up' ? $currentIdx - 1 : $currentIdx + 1;
            if ($swapIdx >= 0 && $swapIdx < $siblings->count()) {
                $target = $siblings[$swapIdx];
                $temp = $siblings[$currentIdx]->sort_order;
                $siblings[$currentIdx]->sort_order = $target->sort_order;
                $target->sort_order = $temp;
                $siblings[$currentIdx]->save();
                $target->save();
            }
        }

        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Urutan field "' . $field->label . '" berhasil diperbarui.');
    }

    public function archiveField(Request $request): RedirectResponse
    {
        $slug = $this->resolveCategory($request->route('category'));
        $fieldParam = $request->route('formField');
        $formField = $fieldParam instanceof FormField
            ? $fieldParam
            : FormField::findOrFail((int) $fieldParam);

        $definition = $this->getDefinition($slug);
        if ((int) $formField->form_definition_id !== (int) $definition->id) {
            abort(404);
        }

        if ($formField->is_core) {
            abort(403, 'Field inti sistem tidak dapat dihapus atau diarsipkan.');
        }

        $label = $formField->label;
        $formField->is_active = false;
        $formField->save();
        $formField->delete();

        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Custom field "' . $label . '" berhasil diarsipkan. Nilai data lama tetap dipertahankan.');
    }

    public function restoreField(Request $request): RedirectResponse
    {
        $slug = $this->resolveCategory($request->route('category'));
        $fieldId = (int) $request->route('id');

        $definition = $this->getDefinition($slug);
        $field = FormField::onlyTrashed()
            ->where('form_definition_id', $definition->id)
            ->findOrFail($fieldId);

        $field->restore();
        $field->is_active = true;
        $field->save();

        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Custom field "' . $field->label . '" berhasil dipulihkan dari arsip.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertSafeConfigStrings(array $validated): void
    {
        $checks = [
            'label' => 'Label field',
            'placeholder' => 'Placeholder',
            'help_text' => 'Teks bantuan',
            'options_text' => 'Opsi pilihan',
        ];

        $errors = [];
        foreach ($checks as $key => $name) {
            if (DynamicFormService::containsUnsafeConfigText($validated[$key] ?? null)) {
                $errors[$key] = $name . ' tidak boleh mengandung HTML, PHP, atau JavaScript mentah.';
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array<int, string>|null
     */
    private function parseAndValidateOptions(string $fieldType, ?string $optionsText): ?array
    {
        if (!in_array($fieldType, DynamicFormService::optionBasedTypes(), true)) {
            return null;
        }

        $lines = preg_split('/[\r\n,]+/', (string) ($optionsText ?? ''));
        $options = array_values(array_unique(array_filter(
            array_map(fn ($v) => trim((string) $v), $lines ?: []),
            fn ($v) => $v !== ''
        )));

        if (count($options) < 1) {
            throw ValidationException::withMessages([
                'options_text' => 'Field bertipe ' . $fieldType . ' wajib memiliki minimal 1 opsi pilihan.',
            ]);
        }

        return $options;
    }
}
