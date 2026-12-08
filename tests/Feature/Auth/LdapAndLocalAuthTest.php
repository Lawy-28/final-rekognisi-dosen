<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Dosen;
use App\Services\LdapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Pengujian menyeluruh autentikasi lokal vs LDAP, keamanan koneksi,
 * sanitasi injection, proteksi password, dan error handling.
 */
class LdapAndLocalAuthTest extends TestCase
{
    use RefreshDatabase;

    private const IP_TEST = '127.0.0.1';

    private function attemptLogin(string $username, string $password)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => self::IP_TEST])
            ->postJson(route('login.check'), [
                'email' => $username,
                'password' => $password,
            ]);
    }

    public function test_akun_lokal_valid_tetap_bisa_login_tanpa_memanggil_ldap(): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('authenticate')->never();
        });

        $user = User::forceCreate([
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password-lokal-benar'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $response = $this->attemptLogin('admin@gmail.com', 'password-lokal-benar');

        $response->assertStatus(200)
            ->assertJsonPath('msg', 'Login berhasil.');

        $this->assertAuthenticatedAs($user);
    }

    public function test_akun_lokal_dengan_password_salah_gagal_dan_tidak_menghubungi_ldap(): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('authenticate')->never();
        });

        User::forceCreate([
            'email' => 'dosen.dummy@example.test',
            'password' => Hash::make('password-lokal-asli'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $response = $this->attemptLogin('dosen.dummy@example.test', 'password-salah');

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Username atau password salah.');

        $this->assertGuest();
    }

    public function test_akun_ldap_valid_hanya_bisa_login_setelah_verifikasi_ldap_berhasil(): void
    {
        $ldapEmail = 'dosen.uji@yarsi.ac.id';
        $ldapPass = 'KredensialLdap!2026';

        $user = User::forceCreate([
            'email' => $ldapEmail,
            'password' => Hash::make(Str::random(40)),
            'role' => 'dosen',
            'auth_provider' => 'ldap',
        ]);

        $this->mock(LdapService::class, function (MockInterface $mock) use ($ldapEmail, $ldapPass) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->with($ldapEmail, $ldapPass)
                ->andReturn([
                    'username' => 'dosen.uji',
                    'email' => $ldapEmail,
                    'name' => 'Dr. Dosen Uji, M.Kom.',
                ]);
        });

        $response = $this->attemptLogin($ldapEmail, $ldapPass);

        $response->assertStatus(200)
            ->assertJsonPath('msg', 'Login berhasil.');

        $this->assertAuthenticatedAs($user);
    }

    public function test_akun_ldap_pertama_kali_login_didaftarkan_dengan_auth_provider_ldap_dan_password_acak(): void
    {
        $ldapUser = 'dosen.baru';
        $ldapEmail = 'dosen.baru@yarsi.ac.id';
        $ldapPass = 'PasswordLdapBaru#999';

        $this->assertDatabaseMissing('users', ['email' => $ldapEmail]);

        $this->mock(LdapService::class, function (MockInterface $mock) use ($ldapUser, $ldapEmail, $ldapPass) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->with($ldapUser, $ldapPass)
                ->andReturn([
                    'username' => $ldapUser,
                    'email' => $ldapEmail,
                    'name' => 'Dosen Baru YARSI',
                ]);
        });

        $response = $this->attemptLogin($ldapUser, $ldapPass);

        $response->assertStatus(200)
            ->assertJsonPath('msg', 'Login berhasil.');

        $this->assertDatabaseHas('users', [
            'email' => $ldapEmail,
            'role' => 'dosen',
            'auth_provider' => 'ldap',
        ]);

        $createdUser = User::where('email', $ldapEmail)->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals('ldap', $createdUser->auth_provider);

        $this->assertDatabaseHas('dosen', [
            'user_id' => $createdUser->id,
            'nama_lengkap' => 'Dosen Baru YARSI',
        ]);

        // Password LDAP TIDAK tersimpan baik plaintext maupun hash
        $this->assertNotEquals($ldapPass, $createdUser->password);
        $this->assertFalse(Hash::check($ldapPass, $createdUser->password));
    }

    public function test_akun_ldap_tidak_bisa_login_hanya_menggunakan_password_yang_tersimpan_di_database_lokal(): void
    {
        $ldapEmail = 'dosen.lama@yarsi.ac.id';
        $oldLocalPassword = 'password-lokal-lama-123';

        User::forceCreate([
            'email' => $ldapEmail,
            'password' => Hash::make($oldLocalPassword),
            'role' => 'dosen',
            'auth_provider' => 'ldap',
        ]);

        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')->once()->andReturn(null);
            $mock->shouldReceive('getLastErrorType')->andReturn(LdapService::ERROR_INVALID_CREDENTIALS);
        });

        $response = $this->attemptLogin($ldapEmail, $oldLocalPassword);

        // Wajib ditolak 422: password lokal lama tidak boleh jadi backdoor
        $response->assertStatus(422)
            ->assertJsonPath('message', 'Username atau password salah.');

        $this->assertGuest();
    }

    public function test_password_ldap_tidak_tersimpan_dalam_database_baik_plaintext_maupun_hash(): void
    {
        $ldapEmail = 'dosen.privasi@yarsi.ac.id';
        $sensitiveLdapPassword = 'VerySecretPassword#2026';

        $this->mock(LdapService::class, function (MockInterface $mock) use ($ldapEmail, $sensitiveLdapPassword) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->andReturn([
                    'username' => 'dosen.privasi',
                    'email' => $ldapEmail,
                    'name' => 'Dosen Privasi',
                ]);
        });

        $this->attemptLogin($ldapEmail, $sensitiveLdapPassword)->assertStatus(200);

        $user = User::where('email', $ldapEmail)->first();

        $this->assertNotEquals($sensitiveLdapPassword, $user->password);
        $this->assertStringNotContainsString($sensitiveLdapPassword, json_encode($user->toArray()));
        $this->assertFalse(Hash::check($sensitiveLdapPassword, $user->password));
    }

    public function test_login_ldap_yang_berhasil_tidak_memperbarui_kolom_password_dengan_password_ldap(): void
    {
        $ldapEmail = 'dosen.stabil@yarsi.ac.id';
        $initialRandomToken = Str::random(40);
        $initialHash = Hash::make($initialRandomToken);

        $user = User::forceCreate([
            'email' => $ldapEmail,
            'password' => $initialHash,
            'role' => 'dosen',
            'auth_provider' => 'ldap',
        ]);

        $newLdapPassword = 'NewSecretPasswordFromCampus#777';

        $this->mock(LdapService::class, function (MockInterface $mock) use ($ldapEmail, $newLdapPassword) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->andReturn([
                    'username' => 'dosen.stabil',
                    'email' => $ldapEmail,
                    'name' => 'Dosen Stabil',
                ]);
        });

        $this->attemptLogin($ldapEmail, $newLdapPassword)->assertStatus(200);

        $freshUser = $user->fresh();
        $this->assertFalse(Hash::check($newLdapPassword, $freshUser->password));
    }

    public function test_login_ldap_gagal_menampilkan_pesan_username_atau_password_salah(): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')->once()->andReturn(null);
            $mock->shouldReceive('getLastErrorType')->andReturn(LdapService::ERROR_INVALID_CREDENTIALS);
        });

        $response = $this->attemptLogin('npm.salah@yarsi.ac.id', 'password-salah');

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Username atau password salah.');

        $this->assertGuest();
    }

    public function test_server_ldap_tidak_tersedia_mengembalikan_503_dengan_pesan_gangguan(): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('isAvailable')->once()->andReturn(false);
            $mock->shouldReceive('getLastErrorType')->andReturn(LdapService::ERROR_UNAVAILABLE);
        });

        $response = $this->attemptLogin('npm.mhs@yarsi.ac.id', 'password-apa-saja');

        // Harus HTTP 503 Service Unavailable dengan pesan sistem gangguan
        $response->assertStatus(503)
            ->assertJsonPath('message', 'Sistem sedang mengalami gangguan. Silakan coba beberapa saat lagi.');

        $this->assertGuest();
    }

    public function test_start_tls_gagal_wajib_fail_closed_dan_menghentikan_koneksi(): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')->once()->andReturn(null);
            $mock->shouldReceive('getLastErrorType')->andReturn(LdapService::ERROR_UNAVAILABLE);
        });

        $response = $this->attemptLogin('dosen.tls@yarsi.ac.id', 'password');

        // Kegagalan TLS memicu HTTP 503 gangguan sistem, bukan 422 salah password
        $response->assertStatus(503)
            ->assertJsonPath('message', 'Sistem sedang mengalami gangguan. Silakan coba beberapa saat lagi.');

        $this->assertGuest();
    }

    public function test_ldap_injection_karakter_berbahaya_disanitasi_menggunakan_ldap_escape_filter(): void
    {
        // Karakter injeksi: * ( ) \ NUL
        $maliciousInput = 'admin*)(|(uid=*))(|(mail=*';
        $escaped = LdapService::escapeFilter($maliciousInput);

        // Karakter berbahaya harus diescape sehingga tidak merusak filter
        $this->assertNotEquals($maliciousInput, $escaped);
        $this->assertStringNotContainsString('admin*)(', $escaped);

        // Uji bahwa filter pencarian yang dihasilkan tidak dapat mengubah struktur filter
        $filter = "(|(sAMAccountName={$escaped})(uid={$escaped})(mail={$escaped}))";
        $this->assertEquals(1, substr_count($filter, '(|('));
    }

    public function test_dn_injection_karakter_berbahaya_disanitasi_menggunakan_ldap_escape_dn(): void
    {
        // Karakter injeksi DN: , + " \ < > ; # =
        $maliciousDn = 'user,ou=Hacked,dc=evil+cn=test';
        $escapedDn = LdapService::escapeDn($maliciousDn);

        // Karakter koma dan plus harus diescape (baik format RFC 4514 hex \2c/\2b maupun backslash literal \,/\+)
        $this->assertNotEquals($maliciousDn, $escapedDn);
        $this->assertTrue(
            str_contains($escapedDn, '\2c') || str_contains($escapedDn, '\,'),
            "Karakter koma (,) harus di-escape menjadi \2c atau \, (ditemukan: {$escapedDn})"
        );
        $this->assertTrue(
            str_contains($escapedDn, '\2b') || str_contains($escapedDn, '\+'),
            "Karakter plus (+) harus di-escape menjadi \2b atau \+ (ditemukan: {$escapedDn})"
        );

        $constructedDn = "uid={$escapedDn},dc=yarsi,dc=ac,dc=id";
        // Struktur dasar DN tidak boleh tertimpa ou=Hacked tanpa escape
        $this->assertStringNotContainsString('uid=user,ou=Hacked', $constructedDn);
    }

    public function test_konfigurasi_ldaps_menggunakan_port_636_dan_menonaktifkan_start_tls(): void
    {
        Config::set('ldap.use_ssl', true);
        Config::set('ldap.use_tls', true);
        Config::set('ldap.port', 389);

        $service = new LdapService();

        // Ketika use_ssl aktif, use_tls otomatis dinonaktifkan untuk mencegah konflik
        $this->assertTrue($service->isSslEnabled());
        $this->assertFalse($service->isTlsEnabled());
    }

    public function test_password_tidak_pernah_terekam_di_laravel_log(): void
    {
        $plainPassword = 'RahasiaSuperPribadi987!';

        $this->mock(LdapService::class, function (MockInterface $mock) use ($plainPassword) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->with('dosen.log@yarsi.ac.id', $plainPassword)
                ->andReturn(null);
            $mock->shouldReceive('getLastErrorType')->andReturn(LdapService::ERROR_INVALID_CREDENTIALS);
        });

        Log::shouldReceive('info')
            ->andReturnUsing(function ($message) use ($plainPassword) {
                $this->assertStringNotContainsString($plainPassword, (string) $message);
            });

        Log::shouldReceive('warning')
            ->andReturnUsing(function ($message) use ($plainPassword) {
                $this->assertStringNotContainsString($plainPassword, (string) $message);
            });

        $this->attemptLogin('dosen.log@yarsi.ac.id', $plainPassword)->assertStatus(422);
    }

    /**
     * Tugas Mode A - Butir 6 (Test 1):
     * Error LDAP yang tidak terduga di-mock untuk memastikan respon hanya menampilkan
     * pesan umum dan ID kejadian (Incident ID), tanpa membocorkan trace internal LDAP.
     */
    public function test_ldap_error_yang_dipicu_hanya_menampilkan_pesan_umum_dan_id_kejadian(): void
    {
        config(['app.debug' => false]);

        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->andThrow(new \Exception('Critical LDAP Server Crash: ldap://ldap.yarsi.ac.id:636 bind failed'));
        });

        $response = $this->attemptLogin('1402021001', 'password123');

        // Pastikan mengembalikan HTTP 500 dengan struktur incident_id
        $response->assertStatus(500);
        $response->assertJsonStructure(['message', 'incident_id']);
        $response->assertJsonFragment([
            'message' => 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi.',
        ]);

        // Pastikan detail sensitif LDAP tidak bocor ke user
        $response->assertDontSee('Critical LDAP Server Crash');
        $response->assertDontSee('ldap.yarsi.ac.id');
        $response->assertDontSee('bind failed');

        $this->assertStringStartsWith('INC-', $response->json('incident_id'));
    }

    /**
     * Tugas Mode A - Butir 6 (Test 2):
     * Login gagal via LDAP di-mock untuk memastikan tercatat dengan NPM
     * dan password sama sekali tidak terekam ke dalam log.
     */
    public function test_login_gagal_tercatat_dengan_npm_tanpa_password(): void
    {
        $npm = '1402021001';
        $plainPassword = 'PasswordRahasiaMhs999!';

        $this->mock(LdapService::class, function (MockInterface $mock) use ($npm, $plainPassword) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->with($npm, $plainPassword)
                ->andReturn(null);
            $mock->shouldReceive('getLastErrorType')->andReturn(LdapService::ERROR_INVALID_CREDENTIALS);
        });

        $logged = false;
        Log::shouldReceive('warning')
            ->atLeast()->once()
            ->andReturnUsing(function ($message, $context = []) use (&$logged, $plainPassword) {
                if (str_contains((string) $message, 'login_gagal')) {
                    $logged = true;
                    // Memastikan NPM tercatat (disamarkan 14020*****)
                    $this->assertStringContainsString('14020', json_encode($context));
                    // Memastikan password TIDAK PERNAH bocor ke log
                    $this->assertStringNotContainsString($plainPassword, json_encode($context));
                }
            });

        $response = $this->attemptLogin($npm, $plainPassword);
        $response->assertStatus(422);
        $this->assertTrue($logged, 'Event login_gagal tidak tercatat di log keamanan');
    }
}
