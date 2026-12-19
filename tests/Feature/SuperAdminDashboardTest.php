<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\SidebarMenu;
use App\Models\UiSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createPrimarySuperAdminUser(): User
    {
        $user = new User();
        $user->id = 2;
        $user->email = 'admin@gmail.com';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'admin';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = true;
        $user->save();

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin Utama YARSI',
            'email' => 'admin@gmail.com',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    public function test_dashboard_displays_accurate_database_metrics_and_excludes_core_fields_from_custom_count(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        // Bersihkan seed default dari migrasi agar hitungan dapat diverifikasi 100% deterministik
        FormField::withTrashed()->forceDelete();
        FormSection::query()->delete();
        FormDefinition::query()->delete();
        SidebarMenu::query()->delete();
        UiSetting::query()->delete();

        // Seed sidebar menus: 2 active (1 parent, 1 submenu) + 1 inactive parent = 3 total
        $parentMenu = SidebarMenu::create([
            'slug' => 'menu-utama-1',
            'label' => 'Menu Utama 1',
            'icon' => 'home',
            'url' => '/home',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        SidebarMenu::create([
            'parent_id' => $parentMenu->id,
            'slug' => 'submenu-1',
            'label' => 'Submenu 1',
            'icon' => 'document',
            'url' => '/publikasi-dosen',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        SidebarMenu::create([
            'slug' => 'menu-nonaktif',
            'label' => 'Menu Nonaktif',
            'icon' => 'layers',
            'url' => '/hki-dosen',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        // Seed UI settings: 2 active + 1 inactive = 3 total across 2 groups
        UiSetting::create([
            'key' => 'dashboard.show_chart',
            'group' => 'feature_visibility',
            'label' => 'Tampilkan Grafik',
            'value' => '1',
            'type' => 'boolean',
            'is_active' => true,
        ]);
        UiSetting::create([
            'key' => 'dashboard.cards_per_page',
            'group' => 'dashboard_widgets',
            'label' => 'Kartu per Halaman',
            'value' => '5',
            'type' => 'integer',
            'is_active' => true,
        ]);
        UiSetting::create([
            'key' => 'dashboard.show_announcement',
            'group' => 'feature_visibility',
            'label' => 'Banner Pengumuman',
            'value' => '0',
            'type' => 'boolean',
            'is_active' => false,
        ]);

        // Seed 2 Kategori Bawaan Sistem (HARUS dikecualikan dari statistik kategori custom)
        $defPublikasi = new FormDefinition();
        $defPublikasi->forceFill([
            'slug' => 'publikasi',
            'name' => 'Publikasi',
            'category' => 'publikasi',
            'is_system' => true,
            'is_active' => true,
            'archived_at' => null,
        ]);
        $defPublikasi->save();

        $defHki = new FormDefinition();
        $defHki->forceFill([
            'slug' => 'hki',
            'name' => 'HKI',
            'category' => 'hki',
            'is_system' => true,
            'is_active' => true,
            'archived_at' => null,
        ]);
        $defHki->save();

        // Seed 3 Kategori Custom Super Admin: 1 aktif, 1 nonaktif, 1 arsip
        $customActiveCat = new FormDefinition();
        $customActiveCat->forceFill([
            'slug' => 'custom-aktif',
            'name' => 'Kategori Custom Aktif',
            'category' => 'dynamic',
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
        ]);
        $customActiveCat->save();

        $customInactiveCat = new FormDefinition();
        $customInactiveCat->forceFill([
            'slug' => 'custom-nonaktif',
            'name' => 'Kategori Custom Nonaktif',
            'category' => 'dynamic',
            'is_system' => false,
            'is_active' => false,
            'archived_at' => null,
        ]);
        $customInactiveCat->save();

        $customArchivedCat = new FormDefinition();
        $customArchivedCat->forceFill([
            'slug' => 'custom-arsip',
            'name' => 'Kategori Custom Arsip',
            'category' => 'dynamic',
            'is_system' => false,
            'is_active' => false,
            'archived_at' => now(),
        ]);
        $customArchivedCat->save();

        $sec1 = FormSection::create([
            'form_definition_id' => $defPublikasi->id,
            'slug' => 'informasi-utama',
            'title' => 'Informasi Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        FormSection::create([
            'form_definition_id' => $defHki->id,
            'slug' => 'informasi-hki',
            'title' => 'Informasi HKI',
            'sort_order' => 1,
            'is_active' => false,
        ]);

        // 2 Core fields (HARUS tidak dihitung dalam Custom Fields)
        $core1 = new FormField([
            'form_definition_id' => $defPublikasi->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'judul',
            'label' => 'Judul',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);
        $core1->is_core = true;
        $core1->save();

        $core2 = new FormField([
            'form_definition_id' => $defPublikasi->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'tahun',
            'label' => 'Tahun',
            'field_type' => 'number',
            'sort_order' => 2,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);
        $core2->is_core = true;
        $core2->save();

        // 1 Custom field aktif
        $customActive = new FormField([
            'form_definition_id' => $defPublikasi->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'nomor_doi',
            'label' => 'Nomor DOI',
            'field_type' => 'text',
            'sort_order' => 3,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);
        $customActive->is_core = false;
        $customActive->save();

        // 1 Custom field nonaktif
        $customInactive = new FormField([
            'form_definition_id' => $defPublikasi->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'indeks_jurnal',
            'label' => 'Indeks Jurnal',
            'field_type' => 'text',
            'sort_order' => 4,
            'is_required' => false,
            'is_visible' => false,
            'is_active' => false,
        ]);
        $customInactive->is_core = false;
        $customInactive->save();

        // 1 Custom field diarsipkan (soft deleted)
        $customArchived = new FormField([
            'form_definition_id' => $defPublikasi->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'catatan_lama',
            'label' => 'Catatan Lama',
            'field_type' => 'textarea',
            'sort_order' => 5,
            'is_required' => false,
            'is_visible' => false,
            'is_active' => false,
        ]);
        $customArchived->is_core = false;
        $customArchived->save();
        $customArchived->delete();

        $response = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('sidebarSummary', function (array $summary) {
            return $summary['total'] === 3
                && $summary['active'] === 2
                && $summary['inactive'] === 1
                && $summary['parents'] === 2
                && $summary['submenus'] === 1;
        });
        $response->assertViewHas('uiSummary', function (array $summary) {
            return $summary['total'] === 3
                && $summary['active'] === 2
                && $summary['inactive'] === 1
                && $summary['groups_count'] === 2;
        });
        $response->assertViewHas('formSummary', function (array $summary) {
            return $summary['categories_total'] === 3
                && $summary['categories_active'] === 1
                && $summary['categories_inactive'] === 2
                && $summary['sections_total'] === 2
                && $summary['sections_active'] === 1
                && $summary['core_fields_total'] === 2
                && $summary['custom_fields_total'] === 2
                && $summary['custom_fields_active'] === 1
                && $summary['custom_fields_inactive'] === 1
                && $summary['custom_fields_archived'] === 1;
        });

        // Pastikan Quick Actions mengarah ke route eksisting yang tepat
        $response->assertSee('Dashboard Super Admin');
        $response->assertSee('Kembali ke Mode Admin');
        $response->assertSee(route('super-admin.sidebar-menus.index'), false);
        $response->assertSee(route('super-admin.ui-settings.index'), false);
        $response->assertSee(route('super-admin.form-builder.publikasi'), false);
        $response->assertSee(route('super-admin.form-builder.category', ['category' => 'hki']), false);
    }

    public function test_dashboard_handles_completely_empty_configuration_tables_gracefully(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        FormField::withTrashed()->forceDelete();
        FormSection::query()->delete();
        FormDefinition::query()->delete();
        SidebarMenu::query()->delete();
        UiSetting::query()->delete();

        $response = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Super Admin');
        $response->assertSee('Belum ada definisi formulir kategori yang tersimpan di database.');
        $response->assertViewHas('sidebarSummary', fn (array $s) => $s['total'] === 0);
        $response->assertViewHas('formSummary', fn (array $f) => $f['categories_total'] === 0 && $f['custom_fields_total'] === 0);
        $response->assertViewHas('uiSummary', fn (array $u) => $u['total'] === 0);
    }

    public function test_dashboard_excludes_system_categories_and_tracks_custom_category_status_changes_automatically(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        FormField::withTrashed()->forceDelete();
        FormSection::query()->delete();
        FormDefinition::query()->delete();

        // 1. Hanya 10 kategori bawaan sistem (is_system = true) -> statistik kategori custom wajib 0
        for ($i = 1; $i <= 10; $i++) {
            $sys = new FormDefinition();
            $sys->forceFill([
                'slug' => 'sys-cat-' . $i,
                'name' => 'Kategori Bawaan ' . $i,
                'category' => 'system',
                'is_system' => true,
                'is_active' => true,
                'archived_at' => null,
            ]);
            $sys->save();
        }

        $resSystemOnly = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $resSystemOnly->assertStatus(200);
        $resSystemOnly->assertViewHas('formSummary', function (array $summary) {
            return $summary['categories_total'] === 0
                && $summary['categories_active'] === 0
                && $summary['categories_inactive'] === 0;
        });

        // 2. Tambah 1 kategori custom aktif -> total 1, aktif 1
        $custom = new FormDefinition();
        $custom->forceFill([
            'slug' => 'custom-uji-m1',
            'name' => 'Custom Uji M1',
            'category' => 'dynamic',
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
        ]);
        $custom->save();

        $resAfterAdd = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $resAfterAdd->assertStatus(200);
        $resAfterAdd->assertViewHas('formSummary', function (array $summary) {
            return $summary['categories_total'] === 1
                && $summary['categories_active'] === 1
                && $summary['categories_inactive'] === 0;
        });

        // 3. Arsipkan kategori custom -> tetap masuk total (1), keluar dari aktif (0), masuk inactive (1)
        $custom->archive();

        $resAfterArchive = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $resAfterArchive->assertStatus(200);
        $resAfterArchive->assertViewHas('formSummary', function (array $summary) {
            return $summary['categories_total'] === 1
                && $summary['categories_active'] === 0
                && $summary['categories_inactive'] === 1;
        });

        // 4. Aktifkan kembali kategori custom -> total 1, aktif 1
        $custom->reactivate();

        $resAfterReactivate = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $resAfterReactivate->assertStatus(200);
        $resAfterReactivate->assertViewHas('formSummary', function (array $summary) {
            return $summary['categories_total'] === 1
                && $summary['categories_active'] === 1
                && $summary['categories_inactive'] === 0;
        });
    }

    public function test_naming_consistency_displays_super_admin_greeting_and_admin_fti_instead_of_legacy_admin_yarsi(): void
    {
        $admin = $this->createPrimarySuperAdminUser();
        $admin->admin()->update(['nama_lengkap' => 'Admin Yarsi']);

        // 1. Mode Super Admin: sapaan dan profil menampilkan Super Admin, afiliasi tetap Universitas YARSI, tidak ada "Admin Yarsi"
        $saResponse = $this->actingAs($admin->fresh())
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));

        $saResponse->assertStatus(200)
            ->assertSee('Selamat datang, Super Admin')
            ->assertSee('Universitas YARSI')
            ->assertDontSee('Admin Yarsi');

        // 2. Mode Admin: dropdown profil menormalisasi label lama "Admin Yarsi" menjadi "Admin FTI", afiliasi tetap Universitas YARSI
        $adminResponse = $this->actingAs($admin->fresh())
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $adminResponse->assertStatus(200)
            ->assertSee('Admin FTI')
            ->assertSee('Universitas YARSI')
            ->assertDontSee('Admin Yarsi');
    }
}
