<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\SidebarMenu;
use App\Models\User;
use App\Services\LdapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class AutoInteractiveTutorialTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithProfile(
        string $role,
        string $email,
        string $fullName,
        ?string $tutorialStatus = null,
        bool $canSuperAdmin = false,
        string $nip = ''
    ): User {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('Password#2026'),
            'role' => $role,
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
            'interactive_tutorial_status' => $tutorialStatus,
            'interactive_tutorial_completed_at' => $tutorialStatus !== null ? now() : null,
        ]);

        if ($role === 'admin') {
            Admin::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => $fullName,
                'foto_profile' => '',
            ]);
        } else {
            Dosen::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => $fullName,
                'nip' => $nip !== '' ? $nip : (string) random_int(10000000, 99999999),
                'fakultas' => 'FTI',
                'prodi' => 'Teknik Informatika',
                'foto_profile' => '',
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

    public function test_new_dosen_tendik_and_pj_start_6_stage_onboarding_only_on_home_with_server_marker(): void
    {
        $roles = [
            ['role' => 'dosen', 'email' => 'dosen.baru@yarsi.ac.id', 'name' => 'Dr. Dosen Baru'],
            ['role' => 'tendik', 'email' => 'tendik.baru@yarsi.ac.id', 'name' => 'Staf Tendik Baru'],
            ['role' => 'penanggung_jawab', 'email' => 'pj.baru@yarsi.ac.id', 'name' => 'PJ Prodi Baru'],
        ];

        foreach ($roles as $case) {
            $user = $this->createUserWithProfile($case['role'], $case['email'], $case['name'], null);

            $this->assertNull($user->interactive_tutorial_status);
            $this->assertNull($user->interactive_tutorial_completed_at);

            $loginRes = $this->performLogin($case['email']);
            $loginRes->assertOk();
            $this->assertTrue((bool) session('auto_interactive_tutorial_pending'));
            $this->assertNull(session(User::ONBOARDING_SESSION_MARKER));
            $this->assertNull(session('welcome_login_toast'));

            // Mengunjungi halaman lain (/sumber-daya) tidak mengonsumsi trigger dan tidak menyetel marker onboarding
            $sumberDayaRes = $this->get(route('sumber.daya'));
            $sumberDayaRes->assertOk();
            $sumberDayaRes->assertSee('const SHOULD_AUTO_START = false;', false);
            $this->assertTrue((bool) session('auto_interactive_tutorial_pending'));
            $this->assertNull(session(User::ONBOARDING_SESSION_MARKER));

            // Membuka /home pertama kali memicu onboarding dari Welcome (startOnboarding) + menyetel session marker
            $homeFirstRes = $this->get(route('home'));
            $homeFirstRes->assertOk();
            $homeFirstRes->assertSee('const SHOULD_AUTO_START = true;', false);
            $homeFirstRes->assertSee('const HAS_ONBOARDING_SESSION = true;', false);
            $homeFirstRes->assertSee('startOnboarding();', false);
            $homeFirstRes->assertSee('const USER_DISPLAY_NAME = ' . json_encode($case['name']) . ';', false);
            $homeFirstRes->assertSee('const CURRENT_USER_ID = ' . $user->id . ';', false);
            $homeFirstRes->assertDontSee('id="welcomeLoginToast"', false);
            $this->assertFalse((bool) session('auto_interactive_tutorial_pending'));
            $this->assertSame($user->id, (int) session(User::ONBOARDING_SESSION_MARKER));

            // Refresh /home tidak memicu ulang SHOULD_AUTO_START
            $homeRefreshRes = $this->get(route('home'));
            $homeRefreshRes->assertOk();
            $homeRefreshRes->assertSee('const SHOULD_AUTO_START = false;', false);

            // Logout membersihkan session marker
            $this->post(route('logout'));
            $this->assertNull(session(User::ONBOARDING_SESSION_MARKER));
        }
    }

    public function test_new_ldap_provisioned_dosen_starts_with_null_status_and_gets_onboarding(): void
    {
        $mockLdap = Mockery::mock(LdapService::class);
        $mockLdap->shouldReceive('isAvailable')->andReturn(true);
        $mockLdap->shouldReceive('authenticate')
            ->with('dosen.ldap.baru', 'LdapPass#2026')
            ->andReturn([
                'email' => 'dosen.ldap.baru@yarsi.ac.id',
                'name' => 'Dr. LDAP Baru',
                'username' => 'dosen.ldap.baru',
            ]);
        $this->app->instance(LdapService::class, $mockLdap);

        $loginRes = $this->performLogin('dosen.ldap.baru', 'LdapPass#2026');
        $loginRes->assertOk();

        $created = User::where('email', 'dosen.ldap.baru@yarsi.ac.id')->first();
        $this->assertNotNull($created);
        $this->assertSame('ldap', $created->auth_provider);
        $this->assertSame('dosen', $created->role);
        $this->assertNull($created->interactive_tutorial_status);
        $this->assertTrue((bool) session('auto_interactive_tutorial_pending'));

        $homeRes = $this->get(route('home'));
        $homeRes->assertOk();
        $homeRes->assertSee('const SHOULD_AUTO_START = true;', false);
        $homeRes->assertSee('const HAS_ONBOARDING_SESSION = true;', false);
    }

    public function test_existing_account_does_not_auto_start_and_manual_tutorial_cannot_change_onboarding_status(): void
    {
        $oldDosen = $this->createUserWithProfile('dosen', 'dosen.lama@yarsi.ac.id', 'Dr. Dosen Lama', 'completed');

        $this->performLogin($oldDosen->email)->assertOk();
        $this->assertFalse((bool) session('auto_interactive_tutorial_pending'));

        $homeRes = $this->get(route('home'));
        $homeRes->assertOk();
        $homeRes->assertSee('const SHOULD_AUTO_START = false;', false);
        $homeRes->assertSee('const HAS_ONBOARDING_SESSION = false;', false);

        // Tutorial manual melalui Sumber Daya tetap tersedia
        $sumberDayaRes = $this->get(route('sumber.daya'));
        $sumberDayaRes->assertOk();
        $sumberDayaRes->assertSee("mulaiTutorialInteraktif('pengisian-rekognisi')", false);

        // Tanpa session marker onboarding (mode manual), upaya mengubah status ke skipped ditolak 403
        $this->post(route('logout'));
        $this->actingAs($oldDosen)->postJson(route('interactive-tutorial.status'), [
            'status' => 'skipped',
            'tour_id' => 'pengisian-rekognisi',
        ])->assertStatus(403);
        $this->assertSame('completed', $oldDosen->fresh()->interactive_tutorial_status);

        // Akun baru yang menjalankan tutorial manual (tanpa marker onboarding) juga tidak boleh mengubah status null
        $newDosenManual = $this->createUserWithProfile('dosen', 'dosen.manual@yarsi.ac.id', 'Dosen Manual', null);
        $this->actingAs($newDosenManual)->postJson(route('interactive-tutorial.status'), [
            'status' => 'completed',
            'tour_id' => 'pengisian-rekognisi',
        ])->assertStatus(403);
        $this->assertNull($newDosenManual->fresh()->interactive_tutorial_status);
    }

    public function test_status_completed_and_skipped_persist_only_within_valid_onboarding_session(): void
    {
        // 1. Selesai onboarding -> completed
        $dosenComplete = $this->createUserWithProfile('dosen', 'dosen.complete@yarsi.ac.id', 'Dosen Complete', null);

        $completeRes = $this->actingAs($dosenComplete)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $dosenComplete->id])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'completed',
                'tour_id' => 'pengisian-rekognisi',
            ]);
        $completeRes->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'completed',
            ]);

        $dosenComplete->refresh();
        $this->assertSame('completed', $dosenComplete->interactive_tutorial_status);
        $this->assertNotNull($dosenComplete->interactive_tutorial_completed_at);
        $this->assertNull(session(User::ONBOARDING_SESSION_MARKER));

        // Login berikutnya tidak lagi auto-start (termasuk lintas browser tanpa session lama)
        $this->post(route('logout'));
        $this->performLogin($dosenComplete->email)->assertOk();
        $this->assertFalse((bool) session('auto_interactive_tutorial_pending'));
        $this->get(route('home'))->assertSee('const SHOULD_AUTO_START = false;', false);
        $this->get(route('sumber.daya'))->assertSee("mulaiTutorialInteraktif('pengisian-rekognisi')", false);
        $this->post(route('logout'));

        // 2. Skip onboarding -> skipped
        $tendikSkip = $this->createUserWithProfile('tendik', 'tendik.skip@yarsi.ac.id', 'Tendik Skip', null);

        $skipRes = $this->actingAs($tendikSkip)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $tendikSkip->id])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'skipped',
                'tour_id' => 'onboarding',
            ]);
        $skipRes->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'skipped',
            ]);

        $tendikSkip->refresh();
        $this->assertSame('skipped', $tendikSkip->interactive_tutorial_status);
        $this->assertNotNull($tendikSkip->interactive_tutorial_completed_at);

        // Login berikutnya juga tidak lagi auto-start
        $this->post(route('logout'));
        $this->performLogin($tendikSkip->email)->assertOk();
        $this->assertFalse((bool) session('auto_interactive_tutorial_pending'));
        $this->get(route('home'))
            ->assertSee('const SHOULD_AUTO_START = false;', false)
            // Verifikasi elemen konfirmasi skip, 6 tahap, isolasi userId, dan guard double-instance pada JS
            ->assertSee('openSkipConfirmModal', false)
            ->assertSee('Lewati seluruh panduan pengenalan?', false)
            ->assertSee('Selamat Datang!', false)
            ->assertSee('Saatnya Mencoba!', false)
            ->assertSee('Tutorial Selesai!', false)
            ->assertSee('Number(parsed.userId) !== Number(CURRENT_USER_ID)', false)
            ->assertSee('if (state && state.active) return;', false);
    }

    public function test_deleted_and_recreated_dosen_with_same_email_and_nip_gets_new_id_and_onboarding_again(): void
    {
        $admin = $this->createUserWithProfile('admin', 'admin.recreate@yarsi.ac.id', 'Admin FTI', 'completed');

        $this->actingAs($admin)->postJson(route('add.dosen'), [
            'email' => 'recreate.dosen@yarsi.ac.id',
            'password' => 'Password#2026',
            'namaLengkap' => 'Dr. Recreate Test',
            'nip' => '199012312026011001',
            'fakultas' => 'FTI',
            'prodi' => 'Teknik Informatika',
        ])->assertOk();

        $oldUser = User::where('email', 'recreate.dosen@yarsi.ac.id')->firstOrFail();
        $oldUserId = $oldUser->id;
        $this->assertNull($oldUser->interactive_tutorial_status);

        $oldUser->markInteractiveTutorialStatus(User::INTERACTIVE_TUTORIAL_STATUS_COMPLETED);
        $this->assertSame('completed', $oldUser->fresh()->interactive_tutorial_status);

        $this->actingAs($admin)->deleteJson(route('delete.dosen', ['dosen_id' => $oldUserId]))->assertOk();
        $this->assertNull(User::find($oldUserId));

        $this->actingAs($admin)->postJson(route('add.dosen'), [
            'email' => 'recreate.dosen@yarsi.ac.id',
            'password' => 'Password#2026',
            'namaLengkap' => 'Dr. Recreate Test',
            'nip' => '199012312026011001',
            'fakultas' => 'FTI',
            'prodi' => 'Teknik Informatika',
        ])->assertOk();

        $newUser = User::where('email', 'recreate.dosen@yarsi.ac.id')->firstOrFail();
        $this->assertNotSame($oldUserId, $newUser->id);
        $this->assertNull($newUser->interactive_tutorial_status);
        $this->assertNull($newUser->interactive_tutorial_completed_at);

        $this->post(route('logout'));
        $this->performLogin('recreate.dosen@yarsi.ac.id', 'Password#2026')->assertOk();
        $this->assertTrue((bool) session('auto_interactive_tutorial_pending'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('const SHOULD_AUTO_START = true;', false)
            ->assertSee('const HAS_ONBOARDING_SESSION = true;', false)
            ->assertSee('const CURRENT_USER_ID = ' . $newUser->id . ';', false);
    }

    public function test_role_isolation_admin_fti_and_super_admin_do_not_auto_start_and_cannot_save_onboarding_status(): void
    {
        $admin = $this->createUserWithProfile('admin', 'admin.fti@yarsi.ac.id', 'Admin FTI', null, true);

        // Admin FTI operasional tidak mendapat auto-start
        $this->performLogin($admin->email)->assertOk();
        $this->assertFalse((bool) session('auto_interactive_tutorial_pending'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('const SHOULD_AUTO_START = false;', false);

        // Admin FTI tetap dapat menjalankan tutorial manual melalui Sumber Daya
        $this->get(route('sumber.daya'))
            ->assertOk()
            ->assertSee("mulaiTutorialInteraktif('pengisian-rekognisi')", false);

        // Admin FTI tidak bisa menyimpan status onboarding meski mencoba menyisipkan marker
        $this->post(route('logout'));
        $this->actingAs($admin)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $admin->id])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'completed',
            ])->assertStatus(403);

        // Mode Super Admin terisolasi: endpoint ditolak 403 & guided-tutorial operasional tidak dirender
        $this->actingAs($admin)
            ->withSession([
                'active_mode' => 'super_admin',
                User::ONBOARDING_SESSION_MARKER => $admin->id,
            ])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'completed',
            ])->assertStatus(403);

        $saDashboard = $this->actingAs($admin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));
        $saDashboard->assertOk();
        $saDashboard->assertDontSee('startOnboarding', false);
        $saDashboard->assertDontSee('id="welcomeLoginToast"', false);
    }

    public function test_security_anti_idor_session_marker_mismatch_validation_and_guest_rejection(): void
    {
        // Guest ditolak
        $this->postJson(route('interactive-tutorial.status'), [
            'status' => 'completed',
        ])->assertStatus(401);

        $dosenA = $this->createUserWithProfile('dosen', 'dosen.a@yarsi.ac.id', 'Dosen A', null);
        $dosenB = $this->createUserWithProfile('dosen', 'dosen.b@yarsi.ac.id', 'Dosen B', null);

        // Session marker milik user lain (Dosen B) ditolak 403 saat dipakai Dosen A
        $this->actingAs($dosenA)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $dosenB->id])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'completed',
            ])->assertStatus(403);

        // Status selain completed/skipped ditolak 422
        $this->actingAs($dosenA)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $dosenA->id])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'pending',
            ])->assertStatus(422);

        $this->actingAs($dosenA)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $dosenA->id])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'completed',
                'tour_id' => 'unknown-tour',
            ])->assertStatus(422);

        // Anti-IDOR: mengirim user_id milik Dosen B tetap hanya memperbarui Dosen A
        $this->actingAs($dosenA)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $dosenA->id])
            ->postJson(route('interactive-tutorial.status'), [
                'user_id' => $dosenB->id,
                'status' => 'completed',
            ])->assertOk();

        $this->assertSame('completed', $dosenA->fresh()->interactive_tutorial_status);
        $this->assertNull($dosenB->fresh()->interactive_tutorial_status);
        $this->assertNull($dosenB->fresh()->interactive_tutorial_completed_at);
    }

    public function test_dashboard_and_sidebar_onboarding_targets_adapt_per_role(): void
    {
        // Pastikan menu 'dosen' pada sidebar mengikuti konfigurasi role aktual (admin, penanggung_jawab, tendik)
        SidebarMenu::where('slug', 'dosen')->update(['roles' => ['admin', 'penanggung_jawab', 'tendik']]);

        $dosen = $this->createUserWithProfile('dosen', 'dosen.dash@yarsi.ac.id', 'Dosen Dash', 'completed');
        $tendik = $this->createUserWithProfile('tendik', 'tendik.dash@yarsi.ac.id', 'Tendik Dash', 'completed');
        $pj = $this->createUserWithProfile('penanggung_jawab', 'pj.dash@yarsi.ac.id', 'PJ Dash', 'completed');

        // Dosen: memiliki Persentase Level Rekognisi + tombol mata, tidak melihat menu sidebar 'dosen', 'visi-misi', 'laporan-saran'
        $dosenHome = $this->actingAs($dosen)->get(route('home'));
        $dosenHome->assertOk();
        $dosenHome->assertSee('id="cardsContainer"', false);
        $dosenHome->assertSee('id="cardPersentaseLevelRekognisi"', false);
        $dosenHome->assertSee('id="btnShowPengajuanDitolak"', false);
        $dosenHome->assertSee('data-menu-slug="dashboard"', false);
        $dosenHome->assertSee('data-menu-slug="rekognisi-dosen"', false);
        $dosenHome->assertSee('data-menu-slug="sumber-daya"', false);
        $dosenHome->assertDontSee('data-menu-slug="dosen"', false);
        $dosenHome->assertDontSee('data-menu-slug="visi-misi"', false);
        $dosenHome->assertDontSee('data-menu-slug="laporan-saran"', false);

        // Tendik & PJ: memiliki Pengajuan Ditolak (bukan Persentase Level Rekognisi), melihat menu 'dosen', tidak melihat 'visi-misi'/'laporan-saran'
        foreach ([$tendik, $pj] as $roleUser) {
            $res = $this->actingAs($roleUser)->get(route('home'));
            $res->assertOk();
            $res->assertSee('id="cardsContainer"', false);
            $res->assertSee('id="cardPengajuanDitolak"', false);
            $res->assertDontSee('id="cardPersentaseLevelRekognisi"', false);
            $res->assertSee('data-menu-slug="dashboard"', false);
            $res->assertSee('data-menu-slug="dosen"', false);
            $res->assertSee('data-menu-slug="rekognisi-dosen"', false);
            $res->assertSee('data-menu-slug="sumber-daya"', false);
            $res->assertDontSee('data-menu-slug="visi-misi"', false);
            $res->assertDontSee('data-menu-slug="laporan-saran"', false);
        }
    }

    public function test_welcome_toast_removed_while_bell_notifications_customer_service_and_login_swal_remain(): void
    {
        $dosen = $this->createUserWithProfile('dosen', 'dosen.toastcheck@yarsi.ac.id', 'Dosen Toast Check', 'completed');

        $loginPage = $this->get(route('login'));
        $loginPage->assertOk();
        $loginPage->assertSee('Login Berhasil!', false);

        $this->performLogin($dosen->email)->assertOk();
        $this->assertNull(session('welcome_login_toast'));

        $homeRes = $this->get(route('home'));
        $homeRes->assertOk();
        $homeRes->assertDontSee('id="welcomeLoginToast"', false);
        $homeRes->assertDontSee('Senang melihat Anda kembali.', false);
        $homeRes->assertSee('id="csFloatingTriggerBtn"', false);
        $homeRes->assertSee('notifikasi', false);
    }

    public function test_fail_closed_when_migration_columns_missing_and_clean_backfill_on_migrate(): void
    {
        $migrationPath = 'database/migrations/2026_12_31_000001_add_interactive_tutorial_status_to_users_table.php';

        // Rollback migration -> kolom tidak tersedia -> sistem wajib fail-closed (tidak auto-start, tidak HTTP 500)
        Artisan::call('migrate:rollback', ['--path' => [$migrationPath]]);
        User::resetInteractiveTutorialSchemaCache();

        $this->assertFalse(Schema::hasColumn('users', 'interactive_tutorial_status'));
        $this->assertFalse(Schema::hasColumn('users', 'interactive_tutorial_completed_at'));

        $existingId = DB::table('users')->insertGetId([
            'email' => 'existing.before.migration@yarsi.ac.id',
            'password' => Hash::make('Password#2026'),
            'role' => 'dosen',
            'auth_provider' => 'local',
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(5),
        ]);

        $userBeforeMigrate = User::findOrFail($existingId);
        $this->assertFalse($userBeforeMigrate->needsAutoInteractiveTutorial());

        // Endpoint status mengembalikan 503 terkendali (bukan 500 SQL error)
        $this->actingAs($userBeforeMigrate)
            ->withSession([User::ONBOARDING_SESSION_MARKER => $existingId])
            ->postJson(route('interactive-tutorial.status'), [
                'status' => 'skipped',
            ])->assertStatus(503)
            ->assertJson([
                'success' => false,
                'code' => 'schema_unavailable',
            ]);

        // Jalankan migration -> akun lama otomatis ditandai completed
        Artisan::call('migrate', ['--path' => [$migrationPath]]);
        User::resetInteractiveTutorialSchemaCache();

        $this->assertTrue(Schema::hasColumn('users', 'interactive_tutorial_status'));
        $this->assertTrue(Schema::hasColumn('users', 'interactive_tutorial_completed_at'));

        $existingRow = DB::table('users')->where('id', $existingId)->first();
        $this->assertSame('completed', $existingRow->interactive_tutorial_status);
        $this->assertNotNull($existingRow->interactive_tutorial_completed_at);

        // Akun baru setelah migration tetap null
        $afterUser = $this->createUserWithProfile('dosen', 'after.migration@yarsi.ac.id', 'Dosen Baru', null);
        $this->assertNull($afterUser->interactive_tutorial_status);
        $this->assertNull($afterUser->interactive_tutorial_completed_at);
    }
}
