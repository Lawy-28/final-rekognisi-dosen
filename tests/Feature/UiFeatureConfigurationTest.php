<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\UiSetting;
use App\Models\User;
use App\Services\UiSettingService;
use Database\Seeders\UiSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiFeatureConfigurationTest extends TestCase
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
                'nama_lengkap' => 'Admin Biasa',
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

    private function validUpdatePayload(array $overrides = []): array
    {
        return array_merge([
            'enabled_cards' => ['rekognisi', 'publikasi', 'hki', 'penelitian', 'pengabdian'],
            'default_selected_cards' => ['rekognisi', 'publikasi', 'hki'],
            'cards_per_page' => 5,
            'default_hide_rejected' => 0,
            'show_stat_cards' => 1,
            'show_chart' => 1,
            'show_rejected_widget' => 1,
            'show_level_percentage_widget' => 1,
            'allow_user_card_customization' => 1,
            'show_announcement' => 0,
            'page_title' => 'Dashboard Rekognisi',
            'page_description' => 'Pantau capaian rekognisi dosen secara terpusat',
            'chart_title' => 'Grafik Rekognisi Tahunan',
            'rejected_title' => 'Pengajuan Ditolak',
            'rejected_description' => 'Ringkasan pengajuan yang memerlukan perbaikan.',
            'level_stats_title' => 'Persentase Level Rekognisi',
            'announcement_text' => '',
        ], $overrides);
    }

    /**
     * Skenario 1: Seeder konfigurasi UI tidak membuat duplikasi.
     */
    public function test_1_ui_setting_seeder_is_idempotent_without_duplicates(): void
    {
        $expectedCount = count(UiSettingService::definitions());

        $this->seed(UiSettingSeeder::class);
        $this->seed(UiSettingSeeder::class);
        $this->seed(UiSettingSeeder::class);

        $this->assertSame($expectedCount, UiSetting::count());
    }

    /**
     * Skenario 2: Super Admin dapat melihat halaman konfigurasi UI.
     */
    public function test_2_super_admin_can_view_ui_settings_page(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.ui-settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Konfigurasi UI');
        $response->assertSee('Pratinjau Tampilan Dashboard');
        $response->assertSee('Visibilitas Fitur');
    }

    /**
     * Skenario 3: Admin biasa tidak dapat mengakses halaman konfigurasi UI.
     */
    public function test_3_regular_admin_cannot_access_ui_settings(): void
    {
        $otherAdmin = $this->createUserWithRole('admin.ui@gmail.com', 'admin');

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.ui-settings.index'))
            ->assertStatus(403);

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload())
            ->assertStatus(403);

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.ui-settings.reset'))
            ->assertStatus(403);
    }

    /**
     * Skenario 4: Dosen, Tendik, dan Penanggung Jawab tidak dapat mengakses konfigurasi UI.
     */
    public function test_4_non_admin_roles_cannot_access_ui_settings(): void
    {
        foreach (['dosen', 'tendik', 'penanggung_jawab'] as $role) {
            $user = $this->createUserWithRole($role . '.ui@yarsi.ac.id', $role);

            $this->actingAs($user)
                ->withSession(['active_mode' => 'super_admin'])
                ->get(route('super-admin.ui-settings.index'))
                ->assertStatus(403);

            $this->actingAs($user)
                ->withSession(['active_mode' => 'super_admin'])
                ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload())
                ->assertStatus(403);
        }
    }

    /**
     * Skenario 5 & 6: Super Admin dapat mengubah konfigurasi dan tersimpan di database.
     */
    public function test_5_and_6_super_admin_can_update_settings_and_persisted_in_database(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload([
                'page_title' => 'Dashboard Akademik YARSI',
                'page_description' => 'Monitoring rekognisi dosen terpadu',
                'show_announcement' => 1,
                'announcement_text' => 'Periode pelaporan dibuka sampai akhir bulan.',
                'cards_per_page' => 4,
            ]));

        $response->assertRedirect(route('super-admin.ui-settings.index'));

        $this->assertDatabaseHas('ui_settings', [
            'key' => 'dashboard.page_title',
            'value' => 'Dashboard Akademik YARSI',
        ]);
        $this->assertDatabaseHas('ui_settings', [
            'key' => 'dashboard.show_announcement',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('ui_settings', [
            'key' => 'dashboard.cards_per_page',
            'value' => '4',
        ]);

        // Pastikan perubahan tampil di Dashboard Admin
        $home = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $home->assertStatus(200);
        $home->assertSee('Dashboard Akademik YARSI');
        $home->assertSee('Periode pelaporan dibuka sampai akhir bulan.');
    }

    /**
     * Skenario 7 & 8: Widget yang dinonaktifkan tidak ditampilkan; widget yang aktif tetap ditampilkan.
     */
    public function test_7_and_8_disabled_widgets_are_hidden_while_active_widgets_remain_visible(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        // Nonaktifkan grafik & pengajuan ditolak, aktifkan hanya kartu publikasi & hki
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload([
                'enabled_cards' => ['publikasi', 'hki'],
                'default_selected_cards' => ['publikasi', 'hki'],
                'show_stat_cards' => 1,
                'show_chart' => 0,
                'show_rejected_widget' => 0,
            ]))
            ->assertRedirect(route('super-admin.ui-settings.index'));

        $home = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $home->assertStatus(200);
        $home->assertSee('Publikasi Dosen Disetujui');
        $home->assertSee('HKI Dosen Disetujui');
        $home->assertDontSee('Rekognisi Dosen Disetujui');
        $home->assertDontSee('id="rekognisiChart"', false);
        $home->assertDontSee('id="cardPengajuanDitolak"', false);
    }

    /**
     * Skenario 9: Urutan widget diterapkan dengan benar pada Dashboard.
     */
    public function test_9_widget_card_order_is_applied_correctly(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload([
                'enabled_cards' => ['rekognisi', 'publikasi', 'hki'],
                'card_order' => [
                    'hki' => 1,
                    'publikasi' => 2,
                    'rekognisi' => 3,
                ],
                'default_selected_cards' => ['hki', 'publikasi', 'rekognisi'],
            ]))
            ->assertRedirect(route('super-admin.ui-settings.index'));

        $home = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $home->assertStatus(200);
        $home->assertSeeInOrder([
            'HKI Dosen Disetujui',
            'Publikasi Dosen Disetujui',
            'Rekognisi Dosen Disetujui',
        ]);
    }

    /**
     * Skenario 10: Default value digunakan ketika konfigurasi belum tersedia di database.
     */
    public function test_10_default_values_are_used_when_settings_are_missing(): void
    {
        UiSetting::query()->delete();
        UiSettingService::clearCache();

        $config = UiSettingService::getDashboardConfig();

        $this->assertSame('Dashboard', $config['page_title']);
        $this->assertTrue($config['show_stat_cards']);
        $this->assertTrue($config['show_chart']);
        $this->assertTrue($config['show_rejected_widget']);
        $this->assertSame(5, $config['cards_per_page']);
        $this->assertCount(10, $config['enabled_cards']);
    }

    /**
     * Skenario 11: Input HTML dan JavaScript mentah ditolak di backend.
     */
    public function test_11_raw_html_and_javascript_input_is_rejected(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload([
                'page_title' => '<script>alert("xss")</script>',
                'announcement_text' => '<img src=x onerror=alert(1)>',
                'chart_title' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['page_title', 'announcement_text', 'chart_title']);

        $this->assertSame('Dashboard', UiSettingService::get('dashboard.page_title'));
    }

    /**
     * Skenario 12: Konfigurasi UI tidak dapat digunakan untuk mengubah hak akses.
     */
    public function test_12_ui_configuration_cannot_change_role_or_route_authorization(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $dosen = $this->createUserWithRole('dosen.sec@yarsi.ac.id', 'dosen');

        // Kirim field tambahan role/can_access_super_admin yang tidak diizinkan
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), array_merge($this->validUpdatePayload([
                'show_stat_cards' => 0,
            ]), [
                'role' => 'super_admin',
                'can_access_super_admin' => true,
            ]))
            ->assertRedirect();

        $this->assertSame('admin', $superAdmin->fresh()->role);
        $this->assertSame('dosen', $dosen->fresh()->role);

        // Route operasional tetap dilindungi middleware role
        $this->actingAs($dosen)->get(route('visi.misi'))->assertStatus(403);
        $this->actingAs($superAdmin)->withSession(['active_mode' => 'admin'])->get(route('visi.misi'))->assertStatus(200);
    }

    /**
     * Skenario 13: Cache diperbarui setelah konfigurasi disimpan.
     */
    public function test_13_cache_is_invalidated_and_updated_after_saving_settings(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        // Isi cache awal
        $this->assertSame('Dashboard', UiSettingService::get('dashboard.page_title'));
        $this->assertTrue(Cache::has(UiSettingService::CACHE_KEY));

        // Simpan konfigurasi baru
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.ui-settings.update'), $this->validUpdatePayload([
                'page_title' => 'Dashboard Versi Baru',
            ]))
            ->assertRedirect();

        // Nilai baru langsung terbaca (tidak stale dari cache lama)
        $this->assertSame('Dashboard Versi Baru', UiSettingService::get('dashboard.page_title'));
    }

    /**
     * Skenario 14: Mode Isolation Phase 1 tetap berjalan untuk halaman Konfigurasi UI.
     */
    public function test_14_phase_1_mode_isolation_blocks_ui_settings_in_admin_mode(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.ui-settings.index'))
            ->assertStatus(403);
    }
}
