<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuideBookSection extends Model
{
    protected $table = 'guide_book_sections';

    protected $fillable = [
        'target_role',
        'tag',
        'title',
        'description',
        'icon',
        'items',
        'sort_order',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'items' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeForRole(Builder $query, string $role): Builder
    {
        return $query->where('target_role', $role);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
