<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UiSetting extends Model
{
    protected $table = 'ui_settings';

    protected $fillable = [
        'key',
        'group',
        'label',
        'value',
        'type',
        'description',
        'affected_area',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Konversi nilai mentah dari database sesuai tipe konfigurasi.
     */
    public function typedValue(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'json' => is_string($this->value) ? (json_decode($this->value, true) ?? []) : [],
            default => (string) ($this->value ?? ''),
        };
    }
}
