<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Services\DynamicCustomFieldFileService;
use App\Services\DynamicFormService;
use App\Services\SidebarMenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    private function bumpDynamicSchemaVersion(FormDefinition $definition): void
    {
        if (!$definition->is_system) {
            $definition->bumpSchemaVersion();
        }
    }

    public function categoriesIndex(): View
    {
        $activeDynamicCategories = FormDefinition::dynamic()
            ->active()
            ->withCount(['sections', 'fields'])
            ->ordered()
            ->get();

        $archivedDynamicCategories = FormDefinition::dynamic()
            ->archived()
            ->withCount(['sections', 'fields'])
            ->ordered()
            ->get();

        $systemCategories = DynamicFormService::categories();
        $availableIcons = SidebarMenuService::availableIcons();

        return view('super-admin.form-builder.categories', [
            'activeDynamicCategories' => $activeDynamicCategories,
            'archivedDynamicCategories' => $archivedDynamicCategories,
            'systemCategories' => $systemCategories,
            'availableIcons' => $availableIcons,
            'nextSortOrder' => max(11, ((int) FormDefinition::dynamic()->max('sort_order')) + 1),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $allowedIcons = array_keys(SidebarMenuService::availableIcons());

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'icon' => ['required', 'string', Rule::in($allowedIcons)],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:11', 'max:999'],
            'show_in_dropdown' => ['nullable', 'boolean'],
        ]);

        if (
            DynamicFormService::containsUnsafeConfigText($validated['name'])
            || DynamicFormService::containsUnsafeConfigText($validated['description'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'name' => 'Nama atau deskripsi jenis rekognisi tidak boleh mengandung HTML, PHP, atau JavaScript mentah.',
            ]);
        }

        $rawSlug = trim((string) ($validated['slug'] ?? ''));
        if ($rawSlug === '') {
            $rawSlug = Str::slug($validated['name'], '-');
        } else {
            $rawSlug = strtolower($rawSlug);
        }

        if (!DynamicFormService::isValidCategorySlug($rawSlug)) {
            throw ValidationException::withMessages([
                'slug' => 'Slug tidak valid atau menggunakan nama kategori sistem yang dilindungi. Gunakan huruf kecil, angka, tanda hubung (-), atau underscore (_).',
            ]);
        }

        if (FormDefinition::where('slug', $rawSlug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => 'Slug "' . $rawSlug . '" sudah digunakan oleh kategori lain. Gunakan slug lain.',
            ]);
        }

        $definition = new FormDefinition();
        $definition->slug = $rawSlug;
        $definition->name = trim($validated['name']);
        $definition->category = $rawSlug;
        $definition->description = isset($validated['description']) && trim($validated['description']) !== ''
            ? trim($validated['description'])
            : null;
        $definition->is_active = true;
        $definition->is_system = false;
        $definition->icon = $validated['icon'];
        $definition->accent_color = strtoupper((string) (!empty($validated['accent_color']) ? $validated['accent_color'] : '#006A71'));
        $definition->sort_order = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : max(11, ((int) FormDefinition::dynamic()->max('sort_order')) + 1);
        $definition->show_in_dropdown = (bool) ($validated['show_in_dropdown'] ?? true);
        $definition->schema_version = 1;
        $definition->archived_at = null;
        $definition->save();

        DynamicFormService::clearCache($definition->slug);

        return $this->redirectToCategory($definition->slug)
            ->with('success', 'Jenis rekognisi baru "' . $definition->name . '" berhasil dibuat. Silakan tambahkan section dan field sesuai kebutuhan.');
    }

    public function updateCategory(Request $request, FormDefinition $formDefinition): RedirectResponse
    {
        if ($formDefinition->is_system) {
            abort(403, 'Kategori rekognisi bawaan sistem tidak dapat diubah melalui pengelolaan kategori dinamis.');
        }

        $allowedIcons = array_keys(SidebarMenuService::availableIcons());

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'icon' => ['required', 'string', Rule::in($allowedIcons)],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['required', 'integer', 'min:11', 'max:999'],
            'show_in_dropdown' => ['nullable', 'boolean'],
        ]);

        if (
            DynamicFormService::containsUnsafeConfigText($validated['name'])
            || DynamicFormService::containsUnsafeConfigText($validated['description'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'name' => 'Nama atau deskripsi jenis rekognisi tidak boleh mengandung HTML, PHP, atau JavaScript mentah.',
            ]);
        }

        $formDefinition->name = trim($validated['name']);
        $formDefinition->description = isset($validated['description']) && trim($validated['description']) !== ''
            ? trim($validated['description'])
            : null;
        $formDefinition->icon = $validated['icon'];
        $formDefinition->accent_color = strtoupper((string) (!empty($validated['accent_color']) ? $validated['accent_color'] : ($formDefinition->accent_color ?: '#006A71')));
        $formDefinition->sort_order = (int) $validated['sort_order'];
        $formDefinition->show_in_dropdown = (bool) ($validated['show_in_dropdown'] ?? false);
        $formDefinition->save();

        DynamicFormService::clearCache($formDefinition->slug);

        if ($request->input('redirect_to') === 'builder') {
            return $this->redirectToCategory($formDefinition->slug)
                ->with('success', 'Metadata jenis rekognisi "' . $formDefinition->name . '" berhasil diperbarui.');
        }

        return redirect()->route('super-admin.form-builder.categories.index')
            ->with('success', 'Metadata jenis rekognisi "' . $formDefinition->name . '" berhasil diperbarui.');
    }

    public function archiveCategory(Request $request, FormDefinition $formDefinition): RedirectResponse
    {
        if ($formDefinition->is_system) {
            abort(403, 'Kategori rekognisi bawaan sistem tidak dapat diarsipkan.');
        }

        $formDefinition->archive();
        DynamicFormService::clearCache($formDefinition->slug);

        if ($request->input('redirect_to') === 'builder') {
            return $this->redirectToCategory($formDefinition->slug)
                ->with('success', 'Jenis rekognisi "' . $formDefinition->name . '" berhasil diarsipkan. Seluruh konfigurasi dan data historis tetap aman.');
        }

        return redirect()->route('super-admin.form-builder.categories.index')
            ->with('success', 'Jenis rekognisi "' . $formDefinition->name . '" berhasil diarsipkan. Seluruh konfigurasi dan data historis tetap aman.');
    }

    public function reactivateCategory(Request $request, FormDefinition $formDefinition): RedirectResponse
    {
        if ($formDefinition->is_system) {
            abort(403, 'Kategori rekognisi bawaan sistem tidak dikelola melalui arsip kategori dinamis.');
        }

        $formDefinition->reactivate();
        DynamicFormService::clearCache($formDefinition->slug);

        if ($request->input('redirect_to') === 'builder') {
            return $this->redirectToCategory($formDefinition->slug)
                ->with('success', 'Jenis rekognisi "' . $formDefinition->name . '" berhasil diaktifkan kembali.');
        }

        return redirect()->route('super-admin.form-builder.categories.index')
            ->with('success', 'Jenis rekognisi "' . $formDefinition->name . '" berhasil diaktifkan kembali.');
    }

    public function reorderCategories(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:form_definitions,id'],
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $target = FormDefinition::findOrFail($validated['category_id']);
        if ($target->is_system) {
            abort(403, 'Urutan kategori bawaan sistem tidak dapat diubah melalui pengelolaan kategori dinamis.');
        }

        if ($target->isArchived()) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori yang sedang diarsipkan tidak dapat diubah urutannya. Aktifkan kembali terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($target, $validated): void {
            $siblings = FormDefinition::dynamic()
                ->active()
                ->ordered()
                ->get()
                ->values();

            foreach ($siblings as $idx => $item) {
                $item->sort_order = 11 + $idx;
                $item->save();
            }

            $currentIdx = $siblings->search(fn (FormDefinition $d) => $d->id === $target->id);
            if ($currentIdx !== false) {
                $swapIdx = $validated['direction'] === 'up' ? $currentIdx - 1 : $currentIdx + 1;
                if ($swapIdx >= 0 && $swapIdx < $siblings->count()) {
                    $swapWith = $siblings[$swapIdx];
                    $temp = $siblings[$currentIdx]->sort_order;
                    $siblings[$currentIdx]->sort_order = $swapWith->sort_order;
                    $swapWith->sort_order = $temp;
                    $siblings[$currentIdx]->save();
                    $swapWith->save();
                }
            }
        });

        DynamicFormService::clearCache($target->slug);

        return redirect()->route('super-admin.form-builder.categories.index')
            ->with('success', 'Urutan jenis rekognisi "' . $target->name . '" berhasil diperbarui.');
    }

    public function index(?string $category = 'publikasi'): View
    {
        $activeSlug = $this->resolveCategory($category);
        $definition = $this->getDefinition($activeSlug);
        if ($definition->is_system) {
            DynamicFormService::ensureSyncedCoreFields($activeSlug, $definition);
        }
        $categories = DynamicFormService::categories();
        $activeCategoryMeta = DynamicFormService::resolveCategoryMeta($activeSlug, $definition);

        $sections = FormSection::where('form_definition_id', $definition->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $fields = FormField::where('form_definition_id', $definition->id)
            ->with('section')
            ->withExists([
                'values',
                'uploadedFiles' => fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $archivedFields = FormField::onlyTrashed()
            ->where('form_definition_id', $definition->id)
            ->with('section')
            ->orderByDesc('deleted_at')
            ->get();

        $previewGroups = $definition->isArchived()
            ? $this->buildAdminPreviewGroups($sections, $fields)
            : DynamicFormService::getGroupedActiveFields($activeSlug);

        $stats = [
            'total_fields' => $fields->count(),
            'core_fields' => $fields->where('is_core', true)->count(),
            'custom_fields' => $fields->where('is_core', false)->count(),
            'archived_fields' => $archivedFields->count(),
        ];

        return view('super-admin.form-builder.publikasi', [
            'activeSlug' => $activeSlug,
            'activeCategoryMeta' => $activeCategoryMeta,
            'categories' => $categories,
            'definition' => $definition,
            'isDynamicCategory' => !$definition->is_system,
            'availableIcons' => SidebarMenuService::availableIcons(),
            'sections' => $sections,
            'fields' => $fields,
            'archivedFields' => $archivedFields,
            'previewGroups' => $previewGroups,
            'stats' => $stats,
            'supportedTypes' => DynamicFormService::supportedFieldTypesForCategory(!$definition->is_system),
            'optionBasedTypes' => DynamicFormService::optionBasedTypes(),
            'fileExtensionsList' => DynamicCustomFieldFileService::SUPPORTED_EXTENSIONS,
            'defaultFileExtensions' => DynamicCustomFieldFileService::DEFAULT_EXTENSIONS,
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

        $this->bumpDynamicSchemaVersion($definition);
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

        $this->bumpDynamicSchemaVersion($definition);
        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Section "' . $formSection->title . '" berhasil diperbarui.');
    }

    public function reorderSections(Request $request, ?string $category = 'publikasi'): RedirectResponse
    {
        $slug = $this->resolveCategory($category);
        $definition = $this->getDefinition($slug);

        $validated = $request->validate([
            'section_id' => ['required', 'integer', 'exists:form_sections,id'],
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $section = FormSection::where('form_definition_id', $definition->id)
            ->findOrFail($validated['section_id']);

        DB::transaction(function () use ($definition, $section, $validated): void {
            $siblings = FormSection::where('form_definition_id', $definition->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            foreach ($siblings as $idx => $item) {
                $item->sort_order = $idx + 1;
                $item->save();
            }

            $currentIdx = $siblings->search(fn (FormSection $s) => $s->id === $section->id);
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
        });

        $this->bumpDynamicSchemaVersion($definition);
        DynamicFormService::clearCache($slug);

        return $this->redirectToCategory($slug)
            ->with('success', 'Urutan section "' . $section->title . '" berhasil diperbarui.');
    }

    public function storeField(Request $request, ?string $category = 'publikasi'): RedirectResponse
    {
        $slug = $this->resolveCategory($category);
        $definition = $this->getDefinition($slug);
        $supportedTypes = array_keys(DynamicFormService::supportedFieldTypesForCategory(!$definition->is_system));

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
            'show_in_table' => ['nullable', 'boolean'],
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

        $options = $validated['field_type'] === 'file'
            ? DynamicCustomFieldFileService::validateAndBuildFieldConfig($request)
            : $this->parseAndValidateOptions($validated['field_type'], $validated['options_text'] ?? null);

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
        $field->show_in_table = (bool) ($validated['show_in_table'] ?? false);
        $field->is_core = false;
        $field->core_column = null;
        $field->is_locked_required = false;
        $field->save();

        $this->bumpDynamicSchemaVersion($definition);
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

        $supportedTypes = array_keys(DynamicFormService::supportedFieldTypesForCategory(!$definition->is_system));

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
            'show_in_table' => ['nullable', 'boolean'],
        ]);

        $this->assertSafeConfigStrings($validated);

        if (
            !$formField->is_core
            && $formField->field_type !== $validated['field_type']
            && $formField->hasHistoricalValues()
        ) {
            throw ValidationException::withMessages([
                'field_type' => 'Tipe field tidak dapat diubah karena sudah memiliki data historis. Arsipkan field ini dan buat field baru.',
            ]);
        }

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
            $options = $validated['field_type'] === 'file'
                ? DynamicCustomFieldFileService::validateAndBuildFieldConfig($request)
                : $this->parseAndValidateOptions($validated['field_type'], $validated['options_text'] ?? null);
            $formField->field_type = $validated['field_type'];
            $formField->options = $options;
            $formField->is_required = (bool) ($validated['is_required'] ?? false);
            $formField->is_visible = (bool) ($validated['is_visible'] ?? false);
            $formField->is_active = (bool) ($validated['is_active'] ?? false);
            $formField->show_in_table = (bool) ($validated['show_in_table'] ?? false);
        }

        $formField->save();
        $this->bumpDynamicSchemaVersion($definition);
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

        $this->bumpDynamicSchemaVersion($definition);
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

        DB::transaction(function () use ($definition, $field, $validated): void {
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
        });

        $this->bumpDynamicSchemaVersion($definition);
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

        $this->bumpDynamicSchemaVersion($definition);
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

        $this->bumpDynamicSchemaVersion($definition);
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

    /**
     * Bangun grup pratinjau khusus administrasi (termasuk untuk kategori dinamis yang sedang diarsipkan)
     * tanpa mengaktifkan kategori atau membuka jalur pengajuan baru.
     *
     * @param  Collection<int, FormSection>  $sections
     * @param  Collection<int, FormField>  $fields
     * @return array<int, array{section: ?FormSection, fields: Collection<int, FormField>}>
     */
    private function buildAdminPreviewGroups(Collection $sections, Collection $fields): array
    {
        $visibleFields = $fields
            ->filter(fn (FormField $field) => $field->is_active && $field->is_visible)
            ->values();

        $activeSections = $sections
            ->filter(fn (FormSection $section) => $section->is_active)
            ->values();

        $groups = [];
        $usedIds = [];

        foreach ($activeSections as $section) {
            $secFields = $visibleFields
                ->filter(fn (FormField $field) => (int) $field->form_section_id === (int) $section->id)
                ->values();

            if ($secFields->isNotEmpty()) {
                $groups[] = [
                    'section' => $section,
                    'fields' => $secFields,
                ];
                foreach ($secFields as $sf) {
                    $usedIds[] = $sf->id;
                }
            }
        }

        $ungrouped = $visibleFields
            ->reject(fn (FormField $field) => in_array($field->id, $usedIds, true))
            ->values();

        if ($ungrouped->isNotEmpty()) {
            $groups[] = [
                'section' => null,
                'fields' => $ungrouped,
            ];
        }

        return $groups;
    }
}
