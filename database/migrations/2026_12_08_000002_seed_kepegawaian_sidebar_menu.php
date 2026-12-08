<?php

use App\Services\SidebarMenuService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sidebar_menus')) {
            return;
        }

        $exists = DB::table('sidebar_menus')->where('slug', 'data-kepegawaian')->exists();
        if (!$exists) {
            $now = now();
            DB::table('sidebar_menus')->insert([
                'slug' => 'data-kepegawaian',
                'label' => 'Data Kepegawaian',
                'icon' => 'briefcase',
                'parent_id' => null,
                'route_name' => 'kepegawaian.index',
                'url' => '/kepegawaian',
                'active_patterns' => json_encode(['kepegawaian.*', 'kepegawaian*']),
                'roles' => null,
                'sort_order' => 7,
                'is_active' => true,
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Cache::forget(SidebarMenuService::CACHE_KEY);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sidebar_menus')) {
            DB::table('sidebar_menus')->where('slug', 'data-kepegawaian')->delete();
        }

        Cache::forget(SidebarMenuService::CACHE_KEY);
    }
};
