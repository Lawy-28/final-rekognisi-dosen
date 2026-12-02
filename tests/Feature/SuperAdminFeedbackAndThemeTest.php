<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminFeedbackAndThemeTest extends TestCase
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

    public function test_super_admin_pages_render_isolated_theme_sidebar_and_feedback_without_native_confirm(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $routes = [
            route('super-admin.dashboard'),
            route('super-admin.sidebar-menus.index'),
            route('super-admin.ui-settings.index'),
            route('super-admin.form-builder.publikasi'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($admin)
                ->withSession(['active_mode' => 'super_admin'])
                ->get($url);

            $response->assertStatus(200);
            $response->assertSee('super-admin-design-system', false);
            $response->assertSee('super-admin-sidebar-theme', false);
            $response->assertSee('sa-sidebar-theme', false);
            $response->assertSee('saResultBackdrop', false);
            $response->assertSee('saConfirmBackdrop', false);
            $response->assertDontSee('return confirm(', false);
        }
    }

    public function test_operational_admin_page_does_not_receive_super_admin_theme_or_feedback(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $response = $this->actingAs($admin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $response->assertStatus(200);
        $response->assertDontSee('super-admin-design-system', false);
        $response->assertDontSee('super-admin-sidebar-theme', false);
        $response->assertDontSee('sa-sidebar-theme', false);
        $response->assertDontSee('saResultBackdrop', false);
        $response->assertDontSee('saConfirmBackdrop', false);
    }

    public function test_success_feedback_renders_in_centered_result_dialog(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $response = $this->actingAs($admin)
            ->withSession([
                'active_mode' => 'super_admin',
                'success' => 'Konfigurasi UI berhasil disimpan.',
            ])
            ->get(route('super-admin.ui-settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Perubahan Berhasil Disimpan');
        $response->assertSee('Konfigurasi UI berhasil disimpan.');
        $response->assertSee('"autoClose":true', false);
    }

    public function test_error_feedback_renders_in_centered_result_dialog_without_auto_close(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $response = $this->actingAs($admin)
            ->withSession([
                'active_mode' => 'super_admin',
                'error' => 'Gagal memproses perubahan menu sidebar.',
            ])
            ->get(route('super-admin.sidebar-menus.index'));

        $response->assertStatus(200);
        $response->assertSee('Gagal Memproses Permintaan');
        $response->assertSee('Gagal memproses perubahan menu sidebar.');
        $response->assertSee('"autoClose":false', false);
    }

    public function test_validation_feedback_preserves_laravel_errors_and_old_input(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $postResponse = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->from(route('super-admin.ui-settings.index'))
            ->put(route('super-admin.ui-settings.update'), [
                'cards_per_page' => 99, // invalid: max 10
                'page_title' => '<script>alert(1)</script>', // invalid: unsafe HTML/JS
                'page_description' => 'Deskripsi valid tetap tersimpan',
                'chart_title' => 'Grafik Rekognisi',
                'rejected_title' => 'Pengajuan Ditolak',
                'rejected_description' => 'Keterangan ditolak',
                'level_stats_title' => 'Persentase Level',
            ]);

        $postResponse->assertRedirect(route('super-admin.ui-settings.index'));
        $postResponse->assertSessionHasErrors(['cards_per_page']);

        $followResponse = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.ui-settings.index'));

        $followResponse->assertStatus(200);
        $followResponse->assertSee('Periksa Kembali Input Anda');
        $followResponse->assertSee('sa-inline-validation', false);
        $followResponse->assertSee('Deskripsi valid tetap tersimpan');
    }

    public function test_confirmation_modal_attributes_exist_on_critical_actions(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $uiResponse = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.ui-settings.index'));

        $uiResponse->assertStatus(200);
        $uiResponse->assertSee('data-sa-confirm-title="Simpan Konfigurasi UI"', false);
        $uiResponse->assertSee('data-sa-confirm-title="Reset Pengaturan Bawaan"', false);
        $uiResponse->assertSee('targetForm.requestSubmit', false);
        $uiResponse->assertSee('event.submitter', false);
    }
}
