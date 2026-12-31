<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginSuccessNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_modern_1s_auto_redirect_notification_without_masuk_button(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);

        // Judul dan pesan baru
        $response->assertSee('Login Berhasil!', false);
        $response->assertSee('Selamat datang kembali. Anda berhasil masuk ke sistem.', false);

        // Tombol "Masuk" lama sudah dihapus dan showConfirmButton: false aktif
        $response->assertDontSee('confirmButtonText: "Masuk"', false);
        $response->assertSee('showConfirmButton: false', false);

        // Timer tepat 3000 ms dan progress bar aktif
        $response->assertSee('timer: 1000', false);
        $response->assertSee('timerProgressBar: true', false);

        // Styling modern & redirect tunggal yang aman ke route('home')
        $response->assertSee('login-success-swal-popup', false);
        $response->assertSee('login-success-swal-progress', false);
        $response->assertSee('let hasRedirected = false;', false);
        $response->assertSee(route('home'), false);

        // Mekanisme error login gagal (inline alert) & pesan error tetap dipertahankan
        $response->assertSee('id="loginErrorAlert"', false);
        $response->assertSee('showLoginError(', false);
        $response->assertSee('Username atau password salah.', false);
    }

    public function test_login_success_and_failure_behavior_remain_intact(): void
    {
        $user = User::forceCreate([
            'email' => 'uji.notif@yarsi.ac.id',
            'password' => Hash::make('Password#2026'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        // Login gagal -> 422, tidak terautentikasi
        $failRes = $this->postJson(route('login.check'), [
            'email' => 'uji.notif@yarsi.ac.id',
            'password' => 'SalahPassword',
        ]);
        $failRes->assertStatus(422)
            ->assertJsonPath('message', 'Username atau password salah.');
        $this->assertGuest();

        // Login berhasil -> 200, sesi terautentikasi
        $okRes = $this->postJson(route('login.check'), [
            'email' => 'uji.notif@yarsi.ac.id',
            'password' => 'Password#2026',
        ]);
        $okRes->assertStatus(200)
            ->assertJsonPath('msg', 'Login berhasil.');
        $this->assertAuthenticatedAs($user);
    }
}
