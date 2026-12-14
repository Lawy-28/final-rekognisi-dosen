<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class FormField extends Model
{
    use SoftDeletes;

    protected $table = 'form_fields';

    /**
     * is_core, core_column, dan is_locked_required sengaja tidak dimasukkan ke $fillable
     * agar tidak dapat dimanipulasi melalui mass-assignment.
     */
    protected $fillable = [
        'form_definition_id',
        'form_section_id',
        'field_key',
        'label',
        'field_type',
        'placeholder',
        'help_text',
        'options',
        'sort_order',
        'is_required',
        'is_visible',
        'is_active',
        'show_in_table',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'sort_order' => 'integer',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'is_active' => 'boolean',
            'show_in_table' => 'boolean',
            'is_core' => 'boolean',
            'is_locked_required' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Perlindungan data historis: cegah perubahan tipe field jika sudah memiliki nilai tersimpan.
        static::updating(function (self $field): void {
            if ($field->isDirty('field_type') && $field->hasHistoricalValues()) {
                throw new LogicException(
                    'Tipe field tidak dapat diubah karena sudah memiliki data historis. Arsipkan field ini dan buat field baru.'
                );
            }
        });

        // Perlindungan data historis: cegah penghapusan permanen (forceDelete) jika sudah memiliki nilai.
        static::forceDeleting(function (self $field): void {
            if ($field->hasHistoricalValues()) {
                throw new LogicException(
                    'Field yang sudah memiliki data historis tidak dapat dihapus permanen. Gunakan arsip (soft delete).'
                );
            }
        });
    }

    public function hasHistoricalValues(): bool
    {
        return $this->values()->exists()
            || $this->uploadedFiles()->withTrashed()->exists();
    }

    public function formDefinition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'form_section_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(DynamicFieldValue::class, 'form_field_id');
    }

    public function uploadedFiles(): HasMany
    {
        return $this->hasMany(DynamicRekognisiFile::class, 'form_field_id');
    }
}
