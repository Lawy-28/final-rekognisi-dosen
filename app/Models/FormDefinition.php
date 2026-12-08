<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormDefinition extends Model
{
    protected $table = 'form_definitions';

    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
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
}
