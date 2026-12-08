<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\UiSetting;
use App\Services\UiSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UiSettingController extends Controller
{
    public function index(): View
    {
        $definitions = UiSettingService::definitions();
        $resolved = UiSettingService::all();
        $records = UiSetting::all()->keyBy('key');

        $groupedSettings = [];
        foreach (UiSettingService::availableGroups() as $groupKey => $groupLabel) {
            $groupedSettings[$groupKey] = [
                'label' => $groupLabel,
                'items' => [],
            ];
        }

        foreach ($definitions as $key => $meta) {
            $record = $records->get($key);
            $groupedSettings[$meta['group']]['items'][$key] = [
                'key' => $key,
                'label' => $meta['label'],
                'type' => $meta['type'],
                'description' => $meta['description'],
                'affected_area' => $meta['affected_area'],
                'value' => $resolved[$key],
                'is_active' => $record ? $record->is_active : true,
                'updated_at' => $record?->updated_at,
            ];
        }

        return view('super-admin.ui-settings.index', [
            'groupedSettings' => $groupedSettings,
            'dashboardConfig' => UiSettingService::getDashboardConfig(),
            'availableCards' => UiSettingService::availableDashboardCards(),
            'totalSettings' => count($definitions),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validCardKeys = array_keys(UiSettingService::availableDashboardCards());
        $definitions = UiSettingService::definitions();

        $validated = $request->validate([
            // Dashboard widgets
            'enabled_cards' => ['nullable', 'array'],
            'enabled_cards.*' => ['string', Rule::in($validCardKeys)],
            'card_order' => ['nullable', 'array'],
            'card_order.*' => ['integer', 'min:1', 'max:99'],
            'default_selected_cards' => ['nullable', 'array'],
            'default_selected_cards.*' => ['string', Rule::in($validCardKeys)],
            'cards_per_page' => ['required', 'integer', 'min:1', 'max:10'],
            'default_hide_rejected' => ['nullable', 'boolean'],

            // Feature visibility
            'show_stat_cards' => ['nullable', 'boolean'],
            'show_chart' => ['nullable', 'boolean'],
            'show_rejected_widget' => ['nullable', 'boolean'],
            'show_level_percentage_widget' => ['nullable', 'boolean'],
            'allow_user_card_customization' => ['nullable', 'boolean'],
            'show_announcement' => ['nullable', 'boolean'],

            // Page content (plain text only, no HTML/JS)
            'page_title' => ['required', 'string', 'min:2', 'max:100'],
            'page_description' => ['required', 'string', 'min:2', 'max:200'],
            'chart_title' => ['required', 'string', 'min:2', 'max:100'],
            'rejected_title' => ['required', 'string', 'min:2', 'max:100'],
            'rejected_description' => ['required', 'string', 'min:2', 'max:255'],
            'level_stats_title' => ['required', 'string', 'min:2', 'max:100'],
            'announcement_text' => ['nullable', 'string', 'max:400'],
        ]);

        // Validasi anti HTML/JavaScript mentah pada seluruh field konten teks
        $textFields = [
            'page_title' => 'Judul Halaman Dashboard',
            'page_description' => 'Subjudul / Deskripsi Dashboard',
            'chart_title' => 'Judul Grafik Rekognisi',
            'rejected_title' => 'Judul Panel Pengajuan Ditolak',
            'rejected_description' => 'Keterangan Panel Pengajuan Ditolak',
            'level_stats_title' => 'Judul Panel Persentase Level',
            'announcement_text' => 'Teks Banner Informasi Dashboard',
        ];

        $unsafeErrors = [];
        foreach ($textFields as $field => $fieldLabel) {
            $value = $validated[$field] ?? '';
            if (UiSettingService::containsUnsafeHtmlOrJs($value)) {
                $unsafeErrors[$field] = $fieldLabel . ' tidak boleh mengandung tag HTML atau skrip JavaScript mentah.';
            }
        }

        if (!empty($unsafeErrors)) {
            throw ValidationException::withMessages($unsafeErrors);
        }

        // Susun enabled_cards berdasarkan urutan card_order (jika dikirim)
        $enabledCards = array_values(array_unique($validated['enabled_cards'] ?? []));
        $cardOrders = $validated['card_order'] ?? [];
        if (!empty($cardOrders) && !empty($enabledCards)) {
            usort($enabledCards, function (string $a, string $b) use ($cardOrders, $validCardKeys): int {
                $orderA = isset($cardOrders[$a]) ? (int) $cardOrders[$a] : (array_search($a, $validCardKeys, true) + 1);
                $orderB = isset($cardOrders[$b]) ? (int) $cardOrders[$b] : (array_search($b, $validCardKeys, true) + 1);
                if ($orderA === $orderB) {
                    return array_search($a, $validCardKeys, true) <=> array_search($b, $validCardKeys, true);
                }

                return $orderA <=> $orderB;
            });
        }

        // Pastikan default_selected_cards hanya berisi kartu yang aktif dan mengikuti urutan enabled_cards
        $requestedDefaults = array_values(array_unique($validated['default_selected_cards'] ?? []));
        $defaultSelectedCards = array_values(array_intersect($enabledCards, $requestedDefaults));
        if (empty($defaultSelectedCards) && !empty($enabledCards)) {
            $defaultSelectedCards = array_slice($enabledCards, 0, min(5, count($enabledCards)));
        }

        $payloadMap = [
            'dashboard.enabled_cards' => $enabledCards,
            'dashboard.default_selected_cards' => $defaultSelectedCards,
            'dashboard.cards_per_page' => (int) $validated['cards_per_page'],
            'dashboard.default_hide_rejected' => (bool) ($validated['default_hide_rejected'] ?? false),
            'dashboard.show_stat_cards' => (bool) ($validated['show_stat_cards'] ?? false),
            'dashboard.show_chart' => (bool) ($validated['show_chart'] ?? false),
            'dashboard.show_rejected_widget' => (bool) ($validated['show_rejected_widget'] ?? false),
            'dashboard.show_level_percentage_widget' => (bool) ($validated['show_level_percentage_widget'] ?? false),
            'dashboard.allow_user_card_customization' => (bool) ($validated['allow_user_card_customization'] ?? false),
            'dashboard.show_announcement' => (bool) ($validated['show_announcement'] ?? false),
            'dashboard.page_title' => trim($validated['page_title']),
            'dashboard.page_description' => trim($validated['page_description']),
            'dashboard.chart_title' => trim($validated['chart_title']),
            'dashboard.rejected_title' => trim($validated['rejected_title']),
            'dashboard.rejected_description' => trim($validated['rejected_description']),
            'dashboard.level_stats_title' => trim($validated['level_stats_title']),
            'dashboard.announcement_text' => trim((string) ($validated['announcement_text'] ?? '')),
        ];

        foreach ($payloadMap as $key => $value) {
            $meta = $definitions[$key];
            UiSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $meta['group'],
                    'label' => $meta['label'],
                    'value' => UiSettingService::encodeValue($value, $meta['type']),
                    'type' => $meta['type'],
                    'description' => $meta['description'],
                    'affected_area' => $meta['affected_area'],
                    'is_active' => true,
                ]
            );
        }

        UiSettingService::clearCache();

        return redirect()
            ->route('super-admin.ui-settings.index')
            ->with('success', 'Konfigurasi UI & Fitur berhasil disimpan dan langsung diterapkan pada website.');
    }

    public function resetDefaults(): RedirectResponse
    {
        foreach (UiSettingService::definitions() as $key => $meta) {
            UiSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => $meta['group'],
                    'label' => $meta['label'],
                    'value' => UiSettingService::encodeValue($meta['default'], $meta['type']),
                    'type' => $meta['type'],
                    'description' => $meta['description'],
                    'affected_area' => $meta['affected_area'],
                    'is_active' => true,
                ]
            );
        }

        UiSettingService::clearCache();

        return redirect()
            ->route('super-admin.ui-settings.index')
            ->with('success', 'Seluruh konfigurasi UI berhasil dikembalikan ke pengaturan bawaan.');
    }
}
