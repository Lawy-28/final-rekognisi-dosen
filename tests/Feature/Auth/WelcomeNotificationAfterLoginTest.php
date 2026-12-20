<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WelcomeNotificationAfterLoginTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithProfile(string $role, string $email, string $fullName, ?string $fotoProfile = null, bool $canSuperAdmin = false): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('Password#2026'),
            'role' => $role,
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);

        if ($role === 'admin') {
            Admin::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => $fullName,
                'foto_profile' => $fotoProfile,
            ]);
        } else {
            Dosen::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => $fullName,
                'foto_profile' => $fotoProfile,
            ]);
        }

        return $user;
    }

    private function performLogin(string $email, string $password = 'Password#2026'): \Illuminate\Testing\TestResponse
    {
        $res = $this->postJson(route('login.check'), [
            'email' => $email,
            'password' => $password,
        ]);

        $sessionCookieName = config('session.cookie');
        $cookie = $res->getCookie($sessionCookieName, false);
        if ($cookie !== null) {
            $this->withUnencryptedCookie($sessionCookieName, (string) $cookie->getValue());
        }

        return $res;
    }

    public function test_welcome_toast_appears_once_after_login_for_all_roles_and_not_on_refresh_or_navigation(): void
    {
        $cases = [
            ['role' => 'dosen', 'email' => 'dosen.welcome@yarsi.ac.id', 'name' => 'Prof. Dr. Budi Santoso, S.Kom., M.Kom.', 'expected' => 'Prof. Dr. Budi Santoso, S.Kom., M.Kom.', 'roleLabel' => 'Dosen', 'initials' => 'BS'],
            ['role' => 'admin', 'email' => 'admin.welcome@yarsi.ac.id', 'name' => 'Admin Yarsi', 'expected' => 'Admin FTI', 'roleLabel' => 'Admin FTI', 'initials' => 'AF'],
            ['role' => 'penanggung_jawab', 'email' => 'pj.welcome@yarsi.ac.id', 'name' => 'Siti Rahma, M.T.', 'expected' => 'Siti Rahma, M.T.', 'roleLabel' => 'Penanggung Jawab', 'initials' => 'SR'],
            ['role' => 'tendik', 'email' => 'tendik.welcome@yarsi.ac.id', 'name' => 'Andi Wijaya', 'expected' => 'Andi Wijaya', 'roleLabel' => 'Tendik', 'initials' => 'AW'],
        ];

        foreach ($cases as $case) {
            $user = $this->createUserWithProfile(
                $case['role'],
                $case['email'],
                $case['name'],
                'storage/images/profiles/tidak-ada.jpeg'
            );

            // 1. Login berhasil -> set flash khusus welcome_login_toast, bukan session('success')
            $loginRes = $this->performLogin($case['email']);
            $loginRes->assertOk();
            $this->assertAuthenticatedAs($user);
            $this->assertTrue((bool) session('welcome_login_toast'));
            $this->assertNull(session('success'));

            // 2. Request pertama setelah login (Dashboard) -> toast tampil dengan nama, role, & inisial fallback
            $firstHomeRes = $this->get(route('home'));
            $firstHomeRes->assertOk();
            $firstHomeRes->assertSee('id="welcomeLoginToast"', false);
            $firstHomeRes->assertSee('Selamat Datang, ' . $case['expected'] . '! 👋');
            $firstHomeRes->assertSee('id="welcomeToastRole"', false);
            $firstHomeRes->assertSee($case['roleLabel']);
            $firstHomeRes->assertSee('Senang melihat Anda kembali.');
            $firstHomeRes->assertSee('id="welcomeToastAvatarInitials"', false);
            $firstHomeRes->assertSee($case['initials']);
            $firstHomeRes->assertDontSee('id="welcomeToastAvatarImg"', false);
            $firstHomeRes->assertDontSee('welcomeToastCloseBtn', false);
            $firstHomeRes->assertDontSee('border-left: 4px solid #006A71', false);
            $firstHomeRes->assertSee('width: fit-content;', false);
            $firstHomeRes->assertSee('max-width: min(560px, calc(100vw - 32px));', false);
            $firstHomeRes->assertSee('window.setTimeout(dismissWelcomeToast, 3000);', false);
            $firstHomeRes->assertDontSee('window.setTimeout(dismissWelcomeToast, 4500);', false);

            // 3. Refresh halaman Dashboard -> toast TIDAK muncul lagi
            $refreshRes = $this->get(route('home'));
            $refreshRes->assertOk();
            $refreshRes->assertDontSee('id="welcomeLoginToast"', false);

            // 4. Berpindah ke halaman lain (Sumber Daya) -> toast TIDAK muncul lagi
            $navRes = $this->get(route('sumber.daya'));
            $navRes->assertOk();
            $navRes->assertDontSee('id="welcomeLoginToast"', false);

            // Logout sebelum menguji role berikutnya
            $this->post(route('logout'));
            $this->assertGuest();
        }
    }

    public function test_failed_login_does_not_trigger_welcome_toast(): void
    {
        $this->createUserWithProfile('dosen', 'gagal.welcome@yarsi.ac.id', 'Dosen Gagal');

        $failRes = $this->postJson(route('login.check'), [
            'email' => 'gagal.welcome@yarsi.ac.id',
            'password' => 'PasswordSalah',
        ]);

        $failRes->assertStatus(422);
        $this->assertGuest();
        $this->assertNull(session('welcome_login_toast'));
    }

    public function test_welcome_toast_renders_profile_photo_when_available_and_initials_when_missing(): void
    {
        // Kasus 1: Foto profil valid tersedia di public_path()
        $this->createUserWithProfile(
            'dosen',
            'foto.welcome@yarsi.ac.id',
            'Rina Kusuma',
            'assets/images/hero.png'
        );

        $this->performLogin('foto.welcome@yarsi.ac.id')->assertOk();

        $resPhoto = $this->get(route('home'));
        $resPhoto->assertOk();
        $resPhoto->assertSee('id="welcomeLoginToast"', false);
        $resPhoto->assertSee('id="welcomeToastAvatarImg"', false);
        $resPhoto->assertSee('assets/images/hero.png', false);
        $resPhoto->assertSee('Selamat Datang, Rina Kusuma! 👋');

        $this->post(route('logout'));

        // Kasus 2: Foto profil kosong -> fallback inisial
        $this->createUserWithProfile(
            'dosen',
            'tanpafoto.welcome@yarsi.ac.id',
            'Dedi Pratama',
            null
        );

        $this->performLogin('tanpafoto.welcome@yarsi.ac.id')->assertOk();

        $resNoPhoto = $this->get(route('home'));
        $resNoPhoto->assertOk();
        $resNoPhoto->assertSee('id="welcomeLoginToast"', false);
        $resNoPhoto->assertDontSee('id="welcomeToastAvatarImg"', false);
        $resNoPhoto->assertSee('id="welcomeToastAvatarInitials"', false);
        $resNoPhoto->assertSee('DP');
        $resNoPhoto->assertSee('Selamat Datang, Dedi Pratama! 👋');
    }

    public function test_super_admin_greeting_follows_active_mode_and_active_session_without_flash_shows_no_toast(): void
    {
        $sa = $this->createUserWithProfile(
            'admin',
            'sa.welcome@yarsi.ac.id',
            'Admin Yarsi',
            null,
            true
        );

        // 1. Sesi aktif biasa (tanpa flash login baru) -> tidak memunculkan toast
        $activeSessionRes = $this->actingAs($sa)->get(route('home'));
        $activeSessionRes->assertOk();
        $activeSessionRes->assertDontSee('id="welcomeLoginToast"', false);

        // 2. Login baru akun Super Admin -> mulai pada mode Admin FTI dan tampil sekali
        $this->performLogin('sa.welcome@yarsi.ac.id')->assertOk();

        $afterLoginRes = $this->get(route('home'));
        $afterLoginRes->assertOk();
        $afterLoginRes->assertSee('id="welcomeLoginToast"', false);
        $afterLoginRes->assertSee('Selamat Datang, Admin FTI! 👋');

        // 3. Berpindah ke mode Super Admin (bukan login baru) -> toast tidak muncul ulang
        $this->post(route('account.switch-mode'), ['mode' => 'super_admin'])
            ->assertRedirect(route('super-admin.dashboard'));
        $saDashNoFlash = $this->get(route('super-admin.dashboard'));
        $saDashNoFlash->assertOk();
        $saDashNoFlash->assertDontSee('id="welcomeLoginToast"', false);

        // 4. Ketika flash welcome_login_toast aktif dalam mode Super Admin -> sapaan menyesuaikan "Super Admin"
        $saDashWithFlash = $this->withSession([
            'active_mode' => 'super_admin',
            'welcome_login_toast' => true,
        ])->get(route('super-admin.dashboard'));
        $saDashWithFlash->assertOk();
        $saDashWithFlash->assertSee('id="welcomeLoginToast"', false);
        $saDashWithFlash->assertSee('Selamat Datang, Super Admin! 👋');
        $saDashWithFlash->assertSee('id="welcomeToastRole"', false);
        $saDashWithFlash->assertSee('SA');
        $saDashWithFlash->assertDontSee('welcomeToastCloseBtn', false);

        // Refresh dashboard Super Admin -> tidak muncul lagi
        $saDashRefresh = $this->get(route('super-admin.dashboard'));
        $saDashRefresh->assertOk();
        $saDashRefresh->assertDontSee('id="welcomeLoginToast"', false);
    }
}
