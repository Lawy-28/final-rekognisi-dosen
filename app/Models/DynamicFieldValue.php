<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DynamicFieldValue extends Model
{
    protected $table = 'dynamic_field_values';

    protected $fillable = [
        'form_field_id',
        'entity_type',
        'entity_id',
        'value',
    ];

    public function field(): BelongsTo
    {
        return $this->belongsTo(FormField::class, 'form_field_id')->withTrashed();
    }

    public function entity(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'entity_type', 'entity_id');
    }

    /**
     * Format nilai untuk ditampilkan di antarmuka (mendukung checkbox JSON array).
     */
    public function displayValue(): string
    {
        if ($this->value === null || trim((string) $this->value) === '') {
            return '-';
        }

        $fieldType = $this->field?->field_type;
        if ($fieldType === 'checkbox') {
            $decoded = json_decode((string) $this->value, true);
            if (is_array($decoded)) {
                return count($decoded) > 0 ? implode(', ', $decoded) : '-';
            }
        }

        return (string) $this->value;
    }

    /**
     * Kembalikan nilai array (untuk field checkbox) atau string (untuk field scalar).
     */
    public function parsedValue(): mixed
    {
        if ($this->field?->field_type === 'checkbox') {
            $decoded = json_decode((string) ($this->value ?? '[]'), true);
            return is_array($decoded) ? $decoded : [];
        }

        return $this->value ?? '';
    }
}
