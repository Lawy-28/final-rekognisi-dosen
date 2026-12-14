<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminAccountSwitchingTest extends TestCase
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

    private function createUserWithRole(string $email, string $role, bool $canAccessSuperAdmin = false): User
    {
        $user = new User();
        $user->email = $email;
        $user->password = Hash::make('TestPass123!');
        $user->role = $role;
        $user->auth_provider = 'local';
        $user->can_access_super_admin = $canAccessSuperAdmin;
        $user->save();

        if ($role === 'admin') {
            Admin::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Admin Lain',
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
     * Skenario 1: Akun Admin ID 2 login dan masuk ke mode Admin secara default.
     */
    public function test_scenario_1_admin_id_2_logs_in_and_defaults_to_admin_mode(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $loginResponse = $this->postJson(route('login.check'), [
            'email' => 'admin@gmail.com',
            'password' => 'TestPass123!',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJson(['msg' => 'Login berhasil.']);

        $this->assertAuthenticatedAs($admin);
        $this->assertSame('admin', session('active_mode'));
        $this->assertFalse($admin->fresh()->isInSuperAdminMode());

        $sessionId = session()->getId();
        $this->assertSame($sessionId, Cache::get('active_session_user_' . $admin->id));

        $homeResponse = $this->withCookie(config('session.cookie'), $sessionId)
            ->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Pilih Mode Akses');
        $homeResponse->assertSee('Super Admin');
        $homeResponse->assertSee('Universitas YARSI');
    }

    /**
     * Skenario 2: Akun Admin ID 2 berpindah ke mode Super Admin.
     */
    public function test_scenario_2_admin_id_2_can_switch_to_super_admin_mode(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $response = $this->actingAs($admin)
            ->withSession(['active_mode' => 'admin'])
            ->post(route('account.switch-mode'), ['mode' => 'super_admin']);

        $response->assertRedirect(route('super-admin.dashboard'));
        $this->assertSame('super_admin', session('active_mode'));
        $this->assertSame('admin', $admin->fresh()->role);

        $dashboardResponse = $this->get(route('super-admin.dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Dashboard Super Admin');
        $dashboardResponse->assertSee('Kembali ke Mode Admin');
    }

    /**
     * Skenario 3: Akun Admin ID 2 berpindah kembali ke mode Admin.
     */
    public function test_scenario_3_admin_id_2_can_switch_back_to_admin_mode(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $response = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('account.switch-mode'), ['mode' => 'admin']);

        $response->assertRedirect(route('home'));
        $this->assertSame('admin', session('active_mode'));
        $this->assertSame('admin', $admin->fresh()->role);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
    }

    /**
     * Skenario 4: Perpindahan mode tidak memutus sesi login & kompatibel dengan SingleSessionMiddleware.
     */
    public function test_scenario_4_mode_switch_preserves_login_session_and_single_session_cache(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        // Login normal untuk menghasilkan session ID dan mengisi cache SingleSessionMiddleware
        $this->postJson(route('login.check'), [
            'email' => 'admin@gmail.com',
            'password' => 'TestPass123!',
        ])->assertStatus(200);

        $sessionIdAfterLogin = session()->getId();
        $this->assertSame($sessionIdAfterLogin, Cache::get('active_session_user_' . $admin->id));

        // Switch ke Super Admin menggunakan cookie sesi yang sama (simulasi browser nyata)
        $this->withCookie(config('session.cookie'), $sessionIdAfterLogin)
            ->post(route('account.switch-mode'), ['mode' => 'super_admin'])
            ->assertRedirect(route('super-admin.dashboard'));

        $this->assertTrue(Auth::check());
        $this->assertSame($admin->id, Auth::id());
        $this->assertSame($sessionIdAfterLogin, session()->getId());
        $this->assertSame($sessionIdAfterLogin, Cache::get('active_session_user_' . $admin->id));

        // Pastikan request lanjutan ke Dashboard Super Admin tidak ditendang SingleSessionMiddleware
        $this->withCookie(config('session.cookie'), $sessionIdAfterLogin)
            ->get(route('super-admin.dashboard'))
            ->assertStatus(200);

        // Switch kembali ke Admin menggunakan cookie sesi yang sama
        $this->withCookie(config('session.cookie'), $sessionIdAfterLogin)
            ->post(route('account.switch-mode'), ['mode' => 'admin'])
            ->assertRedirect(route('home'));

        $this->assertTrue(Auth::check());
        $this->assertSame($admin->id, Auth::id());
        $this->assertSame($sessionIdAfterLogin, session()->getId());

        $this->withCookie(config('session.cookie'), $sessionIdAfterLogin)
            ->get(route('home'))
            ->assertStatus(200);
    }

    /**
     * Skenario 5: Akun Admin lain tidak melihat dan tidak dapat mengakses mode Super Admin.
     */
    public function test_scenario_5_other_admin_cannot_see_or_access_super_admin_mode(): void
    {
        $otherAdmin = $this->createUserWithRole('admin2@gmail.com', 'admin', false);

        $homeResponse = $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));

        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('Pilih Mode Akses');
        $homeResponse->assertDontSee(route('account.switch-mode'));

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->post(route('account.switch-mode'), ['mode' => 'super_admin'])
            ->assertStatus(403);

        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'))
            ->assertStatus(403);
    }

    /**
     * Skenario 6: Akun dosen, tendik, dan penanggung_jawab tidak dapat mengakses mode Super Admin.
     */
    public function test_scenario_6_non_admin_roles_cannot_access_super_admin_mode(): void
    {
        foreach (['dosen', 'tendik', 'penanggung_jawab'] as $role) {
            $user = $this->createUserWithRole($role . '@yarsi.ac.id', $role, false);

            $this->actingAs($user)
                ->withSession(['active_mode' => 'admin'])
                ->post(route('account.switch-mode'), ['mode' => 'super_admin'])
                ->assertStatus(403);

            $this->actingAs($user)
                ->withSession(['active_mode' => 'super_admin'])
                ->get(route('super-admin.dashboard'))
                ->assertStatus(403);
        }
    }

    /**
     * Skenario 7: Saat berada di mode Super Admin, akses langsung ke halaman operasional Admin diarahkan ke Dashboard Super Admin.
     */
    public function test_scenario_7_super_admin_mode_isolates_operational_admin_pages(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $operationalPaths = [
            '/home',
            '/kelola-dosen',
            '/rekognisi-dosen-hub',
            '/visi-misi',
        ];

        foreach ($operationalPaths as $path) {
            $this->actingAs($admin)
                ->withSession(['active_mode' => 'super_admin'])
                ->get($path)
                ->assertRedirect(route('super-admin.dashboard'));
        }

        // Request AJAX/JSON ditolak dengan 403 JSON
        $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->getJson('/home')
            ->assertStatus(403)
            ->assertJsonStructure(['message', 'redirect']);
    }

    /**
     * Skenario 8: Saat berada di mode Admin, akses langsung ke halaman Super Admin ditolak (403).
     */
    public function test_scenario_8_admin_mode_blocks_direct_access_to_super_admin_dashboard(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        $this->actingAs($admin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.dashboard'))
            ->assertStatus(403);
    }

    /**
     * Skenario 9: Login, logout, dan SingleSessionMiddleware tetap berjalan normal.
     */
    public function test_scenario_9_login_logout_and_single_session_middleware_work_normally(): void
    {
        $admin = $this->createPrimarySuperAdminUser();

        // Login
        $this->postJson(route('login.check'), [
            'email' => 'admin@gmail.com',
            'password' => 'TestPass123!',
        ])->assertStatus(200);

        $this->assertTrue(Auth::check());

        // Simulasikan login di perangkat lain (cache session ID berubah)
        Cache::put('active_session_user_' . $admin->id, 'other-device-session-id', now()->addHours(8));

        $kickedResponse = $this->get(route('home'));
        $kickedResponse->assertRedirect(route('login'));
        $this->assertFalse(Auth::check());

        // Login ulang lalu Logout normal
        $this->postJson(route('login.check'), [
            'email' => 'admin@gmail.com',
            'password' => 'TestPass123!',
        ])->assertStatus(200);

        $this->assertTrue(Auth::check());

        $this->post(route('logout'))
            ->assertRedirect();

        $this->assertFalse(Auth::check());
    }

    /**
     * Skenario 10 (tambahan keamanan): Mass-assignment tidak dapat menyetel can_access_super_admin.
     */
    public function test_can_access_super_admin_is_not_mass_assignable(): void
    {
        $user = User::create([
            'email' => 'massassign@gmail.com',
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => true,
        ]);

        $this->assertFalse((bool) $user->fresh()->can_access_super_admin);
        $this->assertFalse($user->fresh()->canAccessSuperAdmin());
    }
}
