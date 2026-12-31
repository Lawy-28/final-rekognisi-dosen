<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use App\Services\UiSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminBackgroundColorTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $user = User::factory()->superAdmin()->create([
            'email' => 'sa.color@yarsi.ac.id',
            'password' => Hash::make('Password123!'),
        ]);

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Super Admin Color',
            'email' => $user->email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    public function test_super_admin_dapat_mengubah_dan_mereset_warna_background_halaman(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $dosenUser = User::factory()->create(['email' => 'dosen.color@yarsi.ac.id']);
        Dosen::create([
            'user_id' => $dosenUser->id,
            'nama_lengkap' => 'Dr. Warna',
            'nip' => '198701012020011001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        // Non-Super Admin ditolak 403
        $this->actingAs($dosenUser)->get(route('super-admin.background-color.index'))->assertStatus(403);
        $this->actingAs($superAdmin)->get(route('super-admin.background-color.index'))->assertStatus(403);

        // Super Admin dapat membuka halaman Color
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.background-color.index'))
            ->assertStatus(200)
            ->assertSee('Pengaturan Warna Background')
            ->assertSee('Kembalikan Default (#F3F4F6)')
            ->assertSee('Color');

        // Input warna tidak valid (CSS injection / bukan HEX 6 digit) ditolak
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.background-color.update'), [
                'background_color' => 'red; body{display:none}',
            ])
            ->assertSessionHasErrors(['background_color']);

        // Update ke warna HEX valid (#EEF7F7) -> tampil di halaman operasional khusus body/main.bg-gray-100
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.background-color.update'), [
                'background_color' => '#eef7f7',
            ])
            ->assertRedirect(route('super-admin.background-color.index'));

        $this->assertSame('#EEF7F7', UiSettingService::getPageBackgroundColor());

        $homeResponse = $this->actingAs($dosenUser)
            ->get(route('home'));

        $homeResponse->assertStatus(200)
            ->assertSee('id="sa-custom-page-bg"', false);

        $this->assertMatchesRegularExpression(
            '/<style\s+id="sa-custom-page-bg"[^>]*>.*?body\.bg-gray-100,\s*main\.bg-gray-100\s*\{\s*background-color:\s*#EEF7F7\s*!important;\s*\}.*?<\/style>/s',
            $homeResponse->getContent()
        );

        // Reset ke Default (#F3F4F6) -> override CSS hilang
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.background-color.reset'))
            ->assertRedirect(route('super-admin.background-color.index'));

        $this->assertSame('#F3F4F6', UiSettingService::getPageBackgroundColor());

        $this->actingAs($dosenUser)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('id="sa-custom-page-bg"', false);
    }
}
