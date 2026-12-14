<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\SidebarMenu;
use App\Models\UiSetting;
use App\Services\UiSettingService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $sidebarSummary = $this->getSidebarSummary();
        $uiSummary = $this->getUiSettingsSummary();
        $formSummary = $this->getFormBuilderSummary();
        $formCategories = $this->getFormCategoriesOverview();
        $lastUpdatedAt = $this->resolveLastUpdatedAt([
            $sidebarSummary['last_updated_at'],
            $uiSummary['last_updated_at'],
            $formSummary['last_updated_at'],
        ]);

        return view('super-admin.dashboard', [
            'user' => $user,
            'activeMode' => $user->activeMode(),
            'currentDate' => Carbon::now()->locale('id')->translatedFormat('l, d F Y'),
            'sidebarSummary' => $sidebarSummary,
            'uiSummary' => $uiSummary,
            'formSummary' => $formSummary,
            'formCategories' => $formCategories,
            'lastUpdatedAt' => $lastUpdatedAt,
        ]);
    }

    /**
     * Ringkasan konfigurasi tabel sidebar_menus (1 query agregasi).
     *
     * @return array<string, mixed>
     */
    private function getSidebarSummary(): array
    {
        $default = [
            'total' => 0,
            'active' => 0,
            'inactive' => 0,
            'parents' => 0,
            'submenus' => 0,
            'system' => 0,
            'custom' => 0,
            'last_updated_at' => null,
        ];

        try {
            if (!Schema::hasTable('sidebar_menus')) {
                return $default;
            }

            $row = SidebarMenu::query()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
                ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive')
                ->selectRaw('SUM(CASE WHEN parent_id IS NULL THEN 1 ELSE 0 END) as parents')
                ->selectRaw('SUM(CASE WHEN parent_id IS NOT NULL THEN 1 ELSE 0 END) as submenus')
                ->selectRaw('SUM(CASE WHEN is_system = 1 THEN 1 ELSE 0 END) as system_count')
                ->selectRaw('SUM(CASE WHEN is_system = 0 THEN 1 ELSE 0 END) as custom_count')
                ->selectRaw('MAX(updated_at) as last_updated_at')
                ->first();

            if (!$row) {
                return $default;
            }

            return [
                'total' => (int) ($row->total ?? 0),
                'active' => (int) ($row->active ?? 0),
                'inactive' => (int) ($row->inactive ?? 0),
                'parents' => (int) ($row->parents ?? 0),
                'submenus' => (int) ($row->submenus ?? 0),
                'system' => (int) ($row->system_count ?? 0),
                'custom' => (int) ($row->custom_count ?? 0),
                'last_updated_at' => $row->last_updated_at ? Carbon::parse($row->last_updated_at) : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat ringkasan sidebar pada Dashboard Super Admin', [
                'error' => $e->getMessage(),
            ]);

            return $default;
        }
    }

    /**
     * Ringkasan konfigurasi tabel ui_settings & status aktif fitur dashboard dari cache UiSettingService.
     *
     * @return array<string, mixed>
     */
    private function getUiSettingsSummary(): array
    {
        $default = [
            'total' => 0,
            'active' => 0,
            'inactive' => 0,
            'groups_count' => 0,
            'dashboard_features' => [],
            'enabled_features_count' => 0,
            'total_features_count' => 0,
            'enabled_cards_count' => 0,
            'cards_per_page' => 5,
            'last_updated_at' => null,
        ];

        try {
            if (!Schema::hasTable('ui_settings')) {
                return $default;
            }

            $row = UiSetting::query()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
                ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive')
                ->selectRaw('COUNT(DISTINCT `group`) as groups_count')
                ->selectRaw('MAX(updated_at) as last_updated_at')
                ->first();

            $dashboardConfig = UiSettingService::getDashboardConfig();

            $featureToggles = [
                [
                    'label' => 'Kartu Statistik Dashboard',
                    'enabled' => (bool) ($dashboardConfig['show_stat_cards'] ?? true),
                ],
                [
                    'label' => 'Grafik Rekognisi Tahunan',
                    'enabled' => (bool) ($dashboardConfig['show_chart'] ?? true),
                ],
                [
                    'label' => 'Panel Pengajuan Ditolak',
                    'enabled' => (bool) ($dashboardConfig['show_rejected_widget'] ?? true),
                ],
                [
                    'label' => 'Persentase Level Dosen',
                    'enabled' => (bool) ($dashboardConfig['show_level_percentage_widget'] ?? true),
                ],
                [
                    'label' => 'Kustomisasi Kartu Pengguna',
                    'enabled' => (bool) ($dashboardConfig['allow_user_card_customization'] ?? true),
                ],
                [
                    'label' => 'Banner Pengumuman',
                    'enabled' => (bool) ($dashboardConfig['show_announcement'] ?? false),
                ],
            ];

            $enabledFeaturesCount = collect($featureToggles)->where('enabled', true)->count();

            return [
                'total' => (int) ($row->total ?? 0),
                'active' => (int) ($row->active ?? 0),
                'inactive' => (int) ($row->inactive ?? 0),
                'groups_count' => (int) ($row->groups_count ?? 0),
                'dashboard_features' => $featureToggles,
                'enabled_features_count' => $enabledFeaturesCount,
                'total_features_count' => count($featureToggles),
                'enabled_cards_count' => is_array($dashboardConfig['enabled_cards'] ?? null)
                    ? count($dashboardConfig['enabled_cards'])
                    : 0,
                'cards_per_page' => (int) ($dashboardConfig['cards_per_page'] ?? 5),
                'last_updated_at' => $row?->last_updated_at ? Carbon::parse($row->last_updated_at) : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat ringkasan UI settings pada Dashboard Super Admin', [
                'error' => $e->getMessage(),
            ]);

            return $default;
        }
    }

    /**
     * Ringkasan konfigurasi Dynamic Form Builder (form_definitions, form_sections, form_fields).
     * Custom fields dihitung secara eksklusif dari is_core = false.
     *
     * @return array<string, mixed>
     */
    private function getFormBuilderSummary(): array
    {
        $default = [
            'categories_total' => 0,
            'categories_active' => 0,
            'categories_inactive' => 0,
            'sections_total' => 0,
            'sections_active' => 0,
            'sections_inactive' => 0,
            'custom_fields_total' => 0,
            'custom_fields_active' => 0,
            'custom_fields_inactive' => 0,
            'custom_fields_archived' => 0,
            'core_fields_total' => 0,
            'last_updated_at' => null,
        ];

        try {
            if (
                !Schema::hasTable('form_definitions')
                || !Schema::hasTable('form_sections')
                || !Schema::hasTable('form_fields')
            ) {
                return $default;
            }

            $defRow = FormDefinition::dynamic()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN is_active = 1 AND archived_at IS NULL THEN 1 ELSE 0 END) as active')
                ->selectRaw('SUM(CASE WHEN is_active = 0 OR archived_at IS NOT NULL THEN 1 ELSE 0 END) as inactive')
                ->selectRaw('MAX(updated_at) as last_updated_at')
                ->first();

            $secRow = FormSection::query()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
                ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive')
                ->selectRaw('MAX(updated_at) as last_updated_at')
                ->first();

            $fieldRow = FormField::withTrashed()
                ->selectRaw('SUM(CASE WHEN is_core = 0 AND deleted_at IS NULL THEN 1 ELSE 0 END) as custom_total')
                ->selectRaw('SUM(CASE WHEN is_core = 0 AND deleted_at IS NULL AND is_active = 1 THEN 1 ELSE 0 END) as custom_active')
                ->selectRaw('SUM(CASE WHEN is_core = 0 AND deleted_at IS NULL AND is_active = 0 THEN 1 ELSE 0 END) as custom_inactive')
                ->selectRaw('SUM(CASE WHEN is_core = 0 AND deleted_at IS NOT NULL THEN 1 ELSE 0 END) as custom_archived')
                ->selectRaw('SUM(CASE WHEN is_core = 1 AND deleted_at IS NULL THEN 1 ELSE 0 END) as core_total')
                ->selectRaw('MAX(updated_at) as last_updated_at')
                ->first();

            $lastUpdated = $this->resolveLastUpdatedAt([
                $defRow?->last_updated_at ? Carbon::parse($defRow->last_updated_at) : null,
                $secRow?->last_updated_at ? Carbon::parse($secRow->last_updated_at) : null,
                $fieldRow?->last_updated_at ? Carbon::parse($fieldRow->last_updated_at) : null,
            ]);

            return [
                'categories_total' => (int) ($defRow->total ?? 0),
                'categories_active' => (int) ($defRow->active ?? 0),
                'categories_inactive' => (int) ($defRow->inactive ?? 0),
                'sections_total' => (int) ($secRow->total ?? 0),
                'sections_active' => (int) ($secRow->active ?? 0),
                'sections_inactive' => (int) ($secRow->inactive ?? 0),
                'custom_fields_total' => (int) ($fieldRow->custom_total ?? 0),
                'custom_fields_active' => (int) ($fieldRow->custom_active ?? 0),
                'custom_fields_inactive' => (int) ($fieldRow->custom_inactive ?? 0),
                'custom_fields_archived' => (int) ($fieldRow->custom_archived ?? 0),
                'core_fields_total' => (int) ($fieldRow->core_total ?? 0),
                'last_updated_at' => $lastUpdated,
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat ringkasan Form Builder pada Dashboard Super Admin', [
                'error' => $e->getMessage(),
            ]);

            return $default;
        }
    }

    /**
     * Daftar ringkas kategori form beserta jumlah section, core field, dan custom field (tanpa N+1).
     */
    private function getFormCategoriesOverview(): Collection
    {
        try {
            if (
                !Schema::hasTable('form_definitions')
                || !Schema::hasTable('form_sections')
                || !Schema::hasTable('form_fields')
            ) {
                return collect();
            }

            return FormDefinition::query()
                ->select(['id', 'slug', 'name', 'is_active'])
                ->withCount([
                    'sections as sections_count',
                    'fields as core_fields_count' => fn ($query) => $query->where('is_core', true),
                    'fields as custom_fields_count' => fn ($query) => $query->where('is_core', false)->where('is_active', true),
                    'fields as custom_inactive_count' => fn ($query) => $query->where('is_core', false)->where('is_active', false),
                ])
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat daftar kategori form pada Dashboard Super Admin', [
                'error' => $e->getMessage(),
            ]);

            return collect();
        }
    }

    /**
     * @param array<int, Carbon|null> $timestamps
     */
    private function resolveLastUpdatedAt(array $timestamps): ?Carbon
    {
        $valid = array_values(array_filter($timestamps, fn ($t) => $t instanceof Carbon));
        if (empty($valid)) {
            return null;
        }

        usort($valid, fn (Carbon $a, Carbon $b) => $b->getTimestamp() <=> $a->getTimestamp());

        return $valid[0];
    }
}
