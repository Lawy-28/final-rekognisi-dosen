<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class FormDefinition extends Model
{
    protected $table = 'form_definitions';

    /**
     * is_active, is_system, schema_version, dan archived_at sengaja tidak dimasukkan ke $fillable
     * agar hanya diubah melalui method terkontrol (archive, reactivate, bumpSchemaVersion).
     */
    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'icon',
        'accent_color',
        'display_meta',
        'sort_order',
        'show_in_dropdown',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'display_meta' => 'array',
            'sort_order' => 'integer',
            'show_in_dropdown' => 'boolean',
            'schema_version' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Jaga konsistensi state arsip: kategori yang memiliki archived_at wajib is_active = false.
        static::saving(function (self $definition): void {
            if ($definition->archived_at !== null && $definition->is_active) {
                throw new LogicException(
                    'Kategori yang sedang diarsipkan tidak boleh berstatus aktif. Gunakan reactivate().'
                );
            }
        });

        // Seluruh kategori (10 kategori bawaan maupun kategori dinamis) tidak boleh dihapus permanen.
        static::deleting(function (self $definition): void {
            throw new LogicException(
                'Kategori rekognisi tidak boleh dihapus permanen. Gunakan mekanisme arsip.'
            );
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(FormSection::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(DynamicRekognisiSubmission::class, 'form_definition_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopeDynamic(Builder $query): Builder
    {
        return $query->where('is_system', false);
    }

    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('is_system', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeVisibleInDropdown(Builder $query): Builder
    {
        return $query->active()->where('show_in_dropdown', true);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function canAcceptNewSubmissions(): bool
    {
        return (bool) $this->is_active && !$this->isArchived();
    }

    public function archive(): bool
    {
        $this->is_active = false;
        $this->archived_at = now();

        return $this->save();
    }

    public function reactivate(): bool
    {
        $this->is_active = true;
        $this->archived_at = null;

        return $this->save();
    }

    public function bumpSchemaVersion(): int
    {
        $this->schema_version = max(1, (int) $this->schema_version) + 1;
        $this->save();

        return $this->schema_version;
    }

    public function hasTemporalField(): bool
    {
        return $this->fields()
            ->where('is_active', true)
            ->where('is_visible', true)
            ->whereIn('field_type', ['year', 'date'])
            ->exists();
    }

    /**
     * Bangun snapshot struktur form saat ini agar pengajuan historis tetap terbaca
     * meskipun konfigurasi section/field berubah di masa depan.
     *
     * @return array<string, mixed>
     */
    public function buildSchemaSnapshot(): array
    {
        $sections = $this->sections()
            ->where('is_active', true)
            ->get();

        $fields = $this->fields()
            ->where('is_active', true)
            ->get();

        return [
            'schema_version' => (int) ($this->schema_version ?: 1),
            'category_slug' => $this->slug,
            'category_name' => $this->name,
            'captured_at' => now()->toIso8601String(),
            'sections' => $sections->map(fn (FormSection $section) => [
                'id' => $section->id,
                'slug' => $section->slug,
                'title' => $section->title,
                'description' => $section->description,
                'sort_order' => (int) $section->sort_order,
            ])->values()->all(),
            'fields' => $fields->map(fn (FormField $field) => [
                'id' => $field->id,
                'form_section_id' => $field->form_section_id,
                'field_key' => $field->field_key,
                'label' => $field->label,
                'field_type' => $field->field_type,
                'placeholder' => $field->placeholder,
                'help_text' => $field->help_text,
                'options' => $field->options,
                'is_required' => (bool) $field->is_required,
                'is_visible' => (bool) $field->is_visible,
                'show_in_table' => (bool) $field->show_in_table,
                'sort_order' => (int) $field->sort_order,
            ])->values()->all(),
        ];
    }
}
