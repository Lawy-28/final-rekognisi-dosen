<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'sort_order' => 'integer',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'is_active' => 'boolean',
            'is_core' => 'boolean',
            'is_locked_required' => 'boolean',
        ];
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
}
