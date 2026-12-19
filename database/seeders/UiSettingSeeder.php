<?php

namespace Database\Seeders;

use App\Models\UiSetting;
use App\Services\UiSettingService;
use Illuminate\Database\Seeder;

class UiSettingSeeder extends Seeder
{
    /**
     * Seed konfigurasi UI bawaan secara idempoten (tidak membuat duplikasi).
     */
    public function run(): void
    {
        foreach (UiSettingService::definitions() as $key => $meta) {
            $setting = UiSetting::firstOrNew(['key' => $key]);

            if (!$setting->exists) {
                $setting->group = $meta['group'];
                $setting->label = $meta['label'];
                $setting->value = UiSettingService::encodeValue($meta['default'], $meta['type']);
                $setting->type = $meta['type'];
                $setting->description = $meta['description'];
                $setting->affected_area = $meta['affected_area'];
                $setting->is_active = true;
                $setting->save();
            }
        }

        UiSettingService::clearCache();
    }
}
