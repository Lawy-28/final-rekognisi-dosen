<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogoutNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_renders_modern_1s_auto_redirect_logout_notification(): void
    {
        $user = User::forceCreate([
            'email' => 'uji.logout.ui@yarsi.ac.id',
            'password' => Hash::make('Password#2026'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $response = $this->actingAs($user)->get(route('home'));
        $response->assertStatus(200);

        // Judul & pesan baru
        $response->assertSee('Logout Berhasil!', false);
        $response->assertSee('Anda telah berhasil keluar dari sistem. Sampai jumpa kembali!', false);

        // Tanpa notifikasi logout lama & tanpa tombol konfirmasi
        $response->assertDontSee('text: "Anda berhasil logout!"', false);
        $response->assertSee('showConfirmButton: false', false);

        // Timer tepat 1000 ms & progress bar aktif
        $response->assertSee('timer: 1000', false);
        $response->assertSee('timerProgressBar: true', false);

        // Styling harmonis & redirect tunggal ke Landing Page (bukan halaman login)
        $response->assertSee('logout-success-swal-popup', false);
        $response->assertSee('logout-success-swal-progress', false);
        $response->assertSee('window._logoutInProgress', false);
        $response->assertSee('window.location.replace(landingPageUrl)', false);
        $response->assertSee('const landingPageUrl = "' . route('landing.page') . '"', false);
        $response->assertDontSee('window.location.replace(loginUrl)', false);
    }

    public function test_logout_invalidates_session_regenerates_csrf_and_blocks_protected_pages(): void
    {
        $user = User::forceCreate([
            'email' => 'uji.logout.sec@yarsi.ac.id',
            'password' => Hash::make('Password#2026'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        // Login terlebih dahulu agar session aktif
        $this->postJson(route('login.check'), [
            'email' => 'uji.logout.sec@yarsi.ac.id',
            'password' => 'Password#2026',
        ])->assertStatus(200);

        $this->assertAuthenticatedAs($user);
        $sessionIdBefore = session()->getId();
        $csrfBefore = session()->token();

        // Jalankan POST /logout menggunakan sesi aktif yang sama -> arahkan ke Landing Page
        $logoutResponse = $this->withCookie(config('session.cookie'), $sessionIdBefore)
            ->post(route('logout'));
        $logoutResponse->assertRedirect(route('landing.page'));

        // Session berakhir, ID sesi & CSRF token berubah
        $this->assertGuest();
        $this->assertNotSame($sessionIdBefore, session()->getId());
        $this->assertNotSame($csrfBefore, session()->token());

        // Landing Page dapat diakses tanpa autentikasi & tanpa error setelah invalidasi session
        $this->get(route('landing.page'))->assertStatus(200);

        // Halaman terproteksi (/home) tidak dapat diakses lagi tanpa login ulang
        $this->get(route('home'))->assertRedirect(route('login'));
    }
}
