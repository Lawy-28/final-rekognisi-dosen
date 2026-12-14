<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;

class SidebarMenu extends Model
{
    protected $table = 'sidebar_menus';

    /**
     * Kolom is_system sengaja tidak dimasukkan ke $fillable agar tidak bisa dimanipulasi via mass-assignment.
     */
    protected $fillable = [
        'parent_id',
        'slug',
        'label',
        'icon',
        'route_name',
        'url',
        'active_patterns',
        'roles',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'active_patterns' => 'array',
            'roles' => 'array',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeChildren(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Periksa apakah menu boleh terlihat untuk role tertentu.
     * Jika roles null atau kosong, menu terlihat untuk semua role operasional.
     */
    public function isVisibleForRole(?string $role): bool
    {
        if (empty($this->roles)) {
            return true;
        }

        if ($role === null || $role === '') {
            return false;
        }

        return in_array($role, $this->roles, true);
    }

    /**
     * Hasilkan URL internal yang aman untuk ditampilkan pada href.
     */
    public function resolveHref(): string
    {
        if (!empty($this->route_name) && Route::has($this->route_name)) {
            try {
                return route($this->route_name);
            } catch (\Throwable $e) {
                // Fallback ke url internal jika route memerlukan parameter
            }
        }

        if (!empty($this->url) && str_starts_with($this->url, '/') && !str_starts_with($this->url, '//')) {
            return $this->url;
        }

        return '#';
    }

    /**
     * Tentukan apakah menu sedang aktif berdasarkan route atau path request saat ini.
     */
    public function isCurrentlyActive(): bool
    {
        $patterns = is_array($this->active_patterns) ? $this->active_patterns : [];

        // Gabungkan pola default dari route_name bawaan secara aman agar route baru
        // (seperti rekognisi-dinamis*) tetap dikenali pada database dengan JSON active_patterns lama.
        if (!empty($this->route_name)) {
            $availableRoutes = \App\Services\SidebarMenuService::availableRoutes();
            if (isset($availableRoutes[$this->route_name]['patterns']) && is_array($availableRoutes[$this->route_name]['patterns'])) {
                $patterns = array_values(array_unique(array_merge(
                    $patterns,
                    $availableRoutes[$this->route_name]['patterns']
                )));
            }
        }

        foreach ($patterns as $pattern) {
            if (!is_string($pattern) || $pattern === '') {
                continue;
            }

            if (request()->routeIs($pattern) || request()->is(ltrim($pattern, '/'))) {
                return true;
            }
        }

        if (!empty($this->route_name) && request()->routeIs($this->route_name)) {
            return true;
        }

        if (!empty($this->url) && $this->url !== '#') {
            $trimmed = ltrim($this->url, '/');
            if ($trimmed !== '' && request()->is($trimmed)) {
                return true;
            }
        }

        return false;
    }
}
