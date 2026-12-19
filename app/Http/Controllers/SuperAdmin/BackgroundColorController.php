<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\UiSetting;
use App\Services\UiSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BackgroundColorController extends Controller
{
    public function index(): View
    {
        $currentColor = UiSettingService::getPageBackgroundColor();
        $defaultColor = UiSettingService::DEFAULT_PAGE_BG_COLOR;

        return view('super-admin.background-color.index', [
            'currentColor' => $currentColor,
            'defaultColor' => $defaultColor,
            'isDefault' => strcasecmp($currentColor, $defaultColor) === 0,
            'presets' => UiSettingService::pageBackgroundPresets(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'background_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'background_color.required' => 'Warna background wajib dipilih.',
            'background_color.regex' => 'Format warna harus berupa kode HEX valid, contoh: #F3F4F6.',
        ]);

        $hex = strtoupper(trim($validated['background_color']));

        UiSetting::updateOrCreate(
            ['key' => UiSettingService::PAGE_BG_SETTING_KEY],
            [
                'group' => 'page_content',
                'label' => 'Warna Background Halaman',
                'type' => 'string',
                'value' => $hex,
                'description' => 'Mengatur warna latar belakang utama halaman operasional (tidak mengubah sidebar maupun kartu/box konten).',
                'is_active' => true,
            ]
        );

        UiSettingService::clearCache();

        return redirect()
            ->route('super-admin.background-color.index')
            ->with('success', "Warna background halaman berhasil diperbarui menjadi {$hex}.");
    }

    public function reset(): RedirectResponse
    {
        $defaultHex = UiSettingService::DEFAULT_PAGE_BG_COLOR;

        UiSetting::updateOrCreate(
            ['key' => UiSettingService::PAGE_BG_SETTING_KEY],
            [
                'group' => 'page_content',
                'label' => 'Warna Background Halaman',
                'type' => 'string',
                'value' => $defaultHex,
                'description' => 'Mengatur warna latar belakang utama halaman operasional (tidak mengubah sidebar maupun kartu/box konten).',
                'is_active' => true,
            ]
        );

        UiSettingService::clearCache();

        return redirect()
            ->route('super-admin.background-color.index')
            ->with('success', "Warna background halaman dikembalikan ke Default ({$defaultHex}).");
    }
}
