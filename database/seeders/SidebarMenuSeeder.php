<?php

namespace Database\Seeders;

use App\Models\SidebarMenu;
use App\Services\SidebarMenuService;
use Illuminate\Database\Seeder;

class SidebarMenuSeeder extends Seeder
{
    /**
     * Seed 6 menu sistem bawaan secara idempoten (tidak membuat duplikat).
     */
    public function run(): void
    {
        $defaults = SidebarMenuService::defaultSystemMenuDefinitions();

        foreach ($defaults as $definition) {
            $menu = SidebarMenu::firstOrNew(['slug' => $definition['slug']]);

            if (!$menu->exists) {
                $menu->parent_id = null;
                $menu->label = $definition['label'];
                $menu->icon = $definition['icon'];
                $menu->route_name = $definition['route_name'];
                $menu->url = $definition['url'];
                $menu->active_patterns = $definition['active_patterns'];
                $menu->roles = $definition['roles'];
                $menu->sort_order = $definition['sort_order'];
                $menu->is_active = true;
            }

            // Pastikan penanda menu sistem selalu terjaga
            $menu->is_system = true;
            $menu->save();
        }

        SidebarMenuService::clearCache();
    }
}
