<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\SidebarMenu;
use App\Models\User;
use Database\Seeders\SidebarMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DynamicSidebarManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createPrimarySuperAdmin(): User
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

    private function createUserWithRole(string $email, string $role): User
    {
        $user = new User();
        $user->email = $email;
        $user->password = Hash::make('TestPass123!');
        $user->role = $role;
        $user->auth_provider = 'local';
        $user->can_access_super_admin = false;
        $user->save();

        if ($role === 'admin') {
            Admin::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Admin Operasional',
                'email' => $email,
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
                'telepon' => '081234567891',
            ]);
        } else {
            Dosen::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Pengguna ' . ucfirst($role),
                'nip' => (string) random_int(1000000000, 9999999999),
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
                'telepon' => '081234567892',
            ]);
        }

        return $user;
    }

    /**
     * Skenario 1: Menu bawaan berhasil dimuat (6 menu sistem).
     */
    public function test_1_default_system_menus_are_loaded(): void
    {
        $this->assertSame(7, SidebarMenu::count());
        $this->assertSame(
            ['Dashboard', 'Dosen', 'Rekognisi Dosen', 'Rekognisi Lainnya', 'Sumber Daya', 'Visi Misi', 'Data Kepegawaian'],
            SidebarMenu::orderBy('sort_order')->pluck('label')->toArray()
        );
        $this->assertSame(7, SidebarMenu::where('is_system', true)->count());
    }

    /**
     * Skenario 2: Seeder tidak menghasilkan menu duplikat.
     */
    public function test_2_seeder_is_idempotent_and_does_not_create_duplicates(): void
    {
        $this->seed(SidebarMenuSeeder::class);
        $this->seed(SidebarMenuSeeder::class);
        $this->seed(SidebarMenuSeeder::class);

        $this->assertSame(7, SidebarMenu::count());
        $this->assertSame(7, SidebarMenu::where('is_system', true)->count());
    }

    /**
     * Skenario 3: Super Admin dapat menambahkan menu baru.
     */
    public function test_3_super_admin_can_create_menu(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'Publikasi Cepat',
                'icon' => 'book',
                'route_name' => 'publikasi.dosen',
                'sort_order' => 7,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('super-admin.sidebar-menus.index'));
        $this->assertDatabaseHas('sidebar_menus', [
            'label' => 'Publikasi Cepat',
            'icon' => 'book',
            'route_name' => 'publikasi.dosen',
            'url' => '/publikasi-dosen',
            'is_active' => true,
            'is_system' => false,
        ]);
    }

    /**
     * Skenario 4: Super Admin dapat mengedit menu.
     */
    public function test_4_super_admin_can_edit_menu(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $menu = SidebarMenu::where('slug', 'sumber-daya')->firstOrFail();

        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.sidebar-menus.update', $menu), [
                'label' => 'Repositori Sumber Daya',
                'icon' => 'clipboard',
                'route_name' => 'sumber.daya',
                'sort_order' => 5,
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('super-admin.sidebar-menus.index'));
        $this->assertDatabaseHas('sidebar_menus', [
            'id' => $menu->id,
            'label' => 'Repositori Sumber Daya',
            'icon' => 'clipboard',
        ]);
    }

    /**
     * Skenario 5: Super Admin dapat mengubah urutan menu.
     */
    public function test_5_super_admin_can_reorder_menus(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $dosenMenu = SidebarMenu::where('slug', 'dosen')->firstOrFail();
        $dashboardMenu = SidebarMenu::where('slug', 'dashboard')->firstOrFail();

        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.sidebar-menus.reorder'), [
                'menu_id' => $dosenMenu->id,
                'direction' => 'up',
            ]);

        $response->assertRedirect(route('super-admin.sidebar-menus.index'));
        $this->assertSame(1, $dosenMenu->fresh()->sort_order);
        $this->assertSame(2, $dashboardMenu->fresh()->sort_order);
    }

    /**
     * Skenario 6: Super Admin dapat menyembunyikan dan menampilkan menu.
     */
    public function test_6_super_admin_can_hide_and_show_menu(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $menu = SidebarMenu::where('slug', 'sumber-daya')->firstOrFail();
        $this->assertTrue($menu->is_active);

        // Sembunyikan
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.sidebar-menus.toggle', $menu))
            ->assertRedirect(route('super-admin.sidebar-menus.index'));

        $this->assertFalse($menu->fresh()->is_active);

        // Tampilkan kembali
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.sidebar-menus.toggle', $menu))
            ->assertRedirect(route('super-admin.sidebar-menus.index'));

        $this->assertTrue($menu->fresh()->is_active);
    }

    /**
     * Skenario 7 & 8: Super Admin dapat menambahkan, mengedit, dan menghapus submenu.
     */
    public function test_7_and_8_super_admin_can_create_edit_and_delete_submenu(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $parent = SidebarMenu::where('slug', 'rekognisi-dosen')->firstOrFail();

        // Tambah submenu
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'Publikasi Ilmiah',
                'icon' => 'book',
                'parent_id' => $parent->id,
                'route_name' => 'publikasi.dosen',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('super-admin.sidebar-menus.index'));

        $submenu = SidebarMenu::where('parent_id', $parent->id)
            ->where('label', 'Publikasi Ilmiah')
            ->firstOrFail();

        // Edit submenu
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.sidebar-menus.update', $submenu), [
                'label' => 'Publikasi & Jurnal',
                'icon' => 'award',
                'parent_id' => $parent->id,
                'route_name' => 'publikasi.dosen',
                'sort_order' => 2,
                'is_active' => 1,
            ])
            ->assertRedirect(route('super-admin.sidebar-menus.index'));

        $this->assertDatabaseHas('sidebar_menus', [
            'id' => $submenu->id,
            'label' => 'Publikasi & Jurnal',
            'icon' => 'award',
            'parent_id' => $parent->id,
        ]);

        // Pastikan submenu tampil pada sidebar saat mode Admin
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Publikasi &amp; Jurnal', false);

        // Hapus submenu
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->delete(route('super-admin.sidebar-menus.destroy', $submenu))
            ->assertRedirect(route('super-admin.sidebar-menus.index'));

        $this->assertDatabaseMissing('sidebar_menus', ['id' => $submenu->id]);
    }

    /**
     * Skenario 9: Menu yang disembunyikan tidak muncul pada sidebar.
     */
    public function test_9_hidden_menu_does_not_appear_in_sidebar(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $sumberDaya = SidebarMenu::where('slug', 'sumber-daya')->firstOrFail();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.sidebar-menus.toggle', $sumberDaya))
            ->assertRedirect();

        $homeResponse = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('Sumber Daya');
        $homeResponse->assertSee('Dashboard');
    }

    /**
     * Skenario 10: Menu hanya muncul untuk role yang diizinkan.
     */
    public function test_10_menu_only_appears_for_allowed_roles(): void
    {
        $admin = $this->createPrimarySuperAdmin();
        $dosen = $this->createUserWithRole('dosen.sidebar@yarsi.ac.id', 'dosen');

        // Visi Misi bawaan hanya untuk role admin
        $this->actingAs($admin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Visi Misi');

        $this->actingAs($dosen)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Visi Misi');

        // Buat menu khusus dosen
        $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'Menu Khusus Dosen',
                'icon' => 'academic-cap',
                'route_name' => 'publikasi.dosen',
                'roles' => ['dosen'],
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($dosen)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Menu Khusus Dosen');

        $this->actingAs($admin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Menu Khusus Dosen');
    }

    /**
     * Skenario 11: Admin biasa tidak dapat mengakses halaman pengaturan sidebar.
     */
    public function test_11_regular_admin_cannot_access_sidebar_management(): void
    {
        $otherAdmin = $this->createUserWithRole('admin.biasa@gmail.com', 'admin');

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.sidebar-menus.index'))
            ->assertStatus(403);

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'Hack Menu',
                'icon' => 'book',
                'route_name' => 'home',
            ])
            ->assertStatus(403);
    }

    /**
     * Skenario 12: Dosen, Tendik, dan Penanggung Jawab tidak dapat mengakses halaman pengaturan sidebar.
     */
    public function test_12_dosen_tendik_and_pj_cannot_access_sidebar_management(): void
    {
        foreach (['dosen', 'tendik', 'penanggung_jawab'] as $role) {
            $user = $this->createUserWithRole($role . '.sb@yarsi.ac.id', $role);

            $this->actingAs($user)
                ->withSession(['active_mode' => 'super_admin'])
                ->get(route('super-admin.sidebar-menus.index'))
                ->assertStatus(403);

            $this->actingAs($user)
                ->withSession(['active_mode' => 'super_admin'])
                ->post(route('super-admin.sidebar-menus.store'), [
                    'label' => 'Unauthorized',
                    'icon' => 'book',
                    'route_name' => 'home',
                ])
                ->assertStatus(403);
        }
    }

    /**
     * Skenario 13: Pengguna tidak dapat menghapus menu sistem yang dilindungi.
     */
    public function test_13_system_menus_cannot_be_deleted(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $systemMenu = SidebarMenu::where('slug', 'dashboard')->firstOrFail();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->delete(route('super-admin.sidebar-menus.destroy', $systemMenu))
            ->assertStatus(403);

        $this->assertDatabaseHas('sidebar_menus', [
            'id' => $systemMenu->id,
            'slug' => 'dashboard',
            'is_system' => true,
        ]);
    }

    /**
     * Skenario 14: Route tidak valid, URL eksternal, dan ikon mentah ditolak.
     */
    public function test_14_invalid_routes_external_urls_and_raw_svg_icons_are_rejected(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        // Route tidak terdaftar
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'Route Palsu',
                'icon' => 'book',
                'route_name' => 'route.tidak.ada',
            ])
            ->assertSessionHasErrors('route_name');

        // URL eksternal berbahaya
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'Link Eksternal',
                'icon' => 'link',
                'url' => 'https://evil.example.com/phishing',
            ])
            ->assertSessionHasErrors('route_name');

        // Javascript URI
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'XSS Link',
                'icon' => 'link',
                'url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('route_name');

        // Input SVG mentah pada ikon
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.sidebar-menus.store'), [
                'label' => 'SVG Mentah',
                'icon' => '<svg onload="alert(1)"></svg>',
                'route_name' => 'home',
            ])
            ->assertSessionHasErrors('icon');

        $this->assertSame(7, SidebarMenu::count());
    }

    /**
     * Skenario 15: Hak akses route operasional tetap aman meskipun menu disembunyikan.
     */
    public function test_15_operational_route_authorization_remains_enforced_when_menu_hidden(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $dosen = $this->createUserWithRole('dosen.auth@yarsi.ac.id', 'dosen');
        $visiMisi = SidebarMenu::where('slug', 'visi-misi')->firstOrFail();

        // Sembunyikan Visi Misi dari sidebar
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.sidebar-menus.toggle', $visiMisi))
            ->assertRedirect();

        // Admin tetap bisa mengakses /visi-misi langsung (hak akses tidak dicabut)
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('visi.misi'))
            ->assertStatus(200);

        // Dosen tetap ditolak 403 pada /visi-misi (hak akses tetap terlindungi middleware)
        $this->actingAs($dosen)
            ->get(route('visi.misi'))
            ->assertStatus(403);
    }

    /**
     * Skenario 16: Mode Isolation dan Account Switching Phase 1 tetap berjalan dengan halaman baru.
     */
    public function test_16_phase_1_mode_isolation_works_with_sidebar_management(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        // Dalam mode Admin, tidak boleh akses halaman manajemen sidebar
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.sidebar-menus.index'))
            ->assertStatus(403);

        // Dalam mode Super Admin, sidebar hanya menampilkan menu Super Admin (bukan menu operasional Admin)
        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.sidebar-menus.index'));

        $response->assertStatus(200);
        $response->assertSee('Manajemen Sidebar');
        $response->assertSee('Super Admin');
    }
}
