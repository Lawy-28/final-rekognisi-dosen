<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\LdapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Pengujian rate limiting login.
 * LdapService selalu di-mock: tidak ada koneksi ke server LDAP kampus.
 * Semua username/password di sini adalah data uji fiktif.
 */
class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_USER = 'npm.uji.fiktif';
    private const WRONG_PASSWORD = 'password-uji-salah';
    private const IP_A = '10.0.0.1';
    private const IP_B = '10.0.0.2';

    private function attemptLogin(string $username, string $password, string $ip)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson(route('login.check'), [
                'email' => $username,
                'password' => $password,
            ]);
    }

    /** Mock LDAP yang selalu gagal dan menghitung berapa kali dipanggil. */
    private function mockLdapFailing(int $expectedCalls): void
    {
        $this->mock(LdapService::class, function (MockInterface $mock) use ($expectedCalls) {
            $mock->shouldReceive('isAvailable')
                ->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->times($expectedCalls)
                ->andReturn(null);
            $mock->shouldReceive('getLastErrorType')
                ->andReturn(LdapService::ERROR_INVALID_CREDENTIALS);
        });
    }

    public function test_lima_percobaan_gagal_masih_diproses_oleh_alur_autentikasi(): void
    {
        $this->mockLdapFailing(5);

        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)
                ->assertStatus(422)
                ->assertJsonPath('message', 'Username atau password salah.');
        }
    }

    public function test_percobaan_keenam_ditolak_429_tanpa_memanggil_ldap(): void
    {
        // times(5): jika percobaan ke-6 memanggil LDAP, Mockery menggagalkan test.
        $this->mockLdapFailing(5);

        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }

        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Terlalu banyak percobaan login. Silakan coba lagi dalam beberapa menit.');
    }

    public function test_percobaan_keenam_ditolak_walau_password_benar(): void
    {
        // Akun lokal hanya diverifikasi via database lokal; LDAP tidak pernah dipanggil.
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('authenticate')->never();
        });

        User::forceCreate([
            'email' => 'admin.uji@example.test',
            'password' => 'password-uji-benar',
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin('admin.uji@example.test', self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }

        $this->attemptLogin('admin.uji@example.test', 'password-uji-benar', self::IP_A)->assertStatus(429);
        $this->assertGuest();
    }

    public function test_setelah_tiga_menit_pengguna_bisa_mencoba_lagi(): void
    {
        // 5 gagal + 1 ditolak (tidak memanggil LDAP) + 1 setelah 3 menit = 6 panggilan
        $this->mockLdapFailing(6);

        // Bekukan waktu agar durasi eksekusi request tidak ikut menghabiskan jendela 3 menit
        $this->freezeTime();

        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }
        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(429);

        // Masih di dalam jendela 3 menit -> tetap ditolak
        $this->travel(179)->seconds();
        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(429);

        // Lewat 3 menit -> diproses lagi oleh alur autentikasi
        $this->travel(2)->seconds();
        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
    }

    public function test_kombinasi_username_dan_ip_berbeda_punya_penghitung_sendiri(): void
    {
        // 5 (user A, IP A) + 1 (user A, IP B) + 1 (user B, IP A) = 7 panggilan LDAP
        $this->mockLdapFailing(7);

        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }
        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(429);

        // Username sama, IP berbeda -> masih diproses
        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_B)->assertStatus(422);

        // IP sama, username berbeda -> masih diproses
        $this->attemptLogin('npm.lain.fiktif', self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
    }

    public function test_username_dengan_dan_tanpa_domain_kampus_dihitung_sama(): void
    {
        $this->mockLdapFailing(5);

        for ($i = 1; $i <= 3; $i++) {
            $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }
        for ($i = 1; $i <= 2; $i++) {
            $this->attemptLogin(strtoupper(self::TEST_USER) . '@yarsi.ac.id', self::WRONG_PASSWORD, self::IP_A)
                ->assertStatus(422);
        }

        $this->attemptLogin(self::TEST_USER, self::WRONG_PASSWORD, self::IP_A)->assertStatus(429);
    }

    public function test_login_berhasil_menghapus_penghitung_kegagalan(): void
    {
        // Akun lokal: verifikasi lokal saja, tidak memanggil LDAP
        $this->mock(LdapService::class, function (MockInterface $mock) {
            $mock->shouldReceive('authenticate')->never();
        });

        User::forceCreate([
            'email' => 'admin.uji@example.test',
            'password' => 'password-uji-benar',
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $this->attemptLogin('admin.uji@example.test', self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }

        $this->attemptLogin('admin.uji@example.test', 'password-uji-benar', self::IP_A)->assertStatus(200);
        $this->assertAuthenticated();
        $this->post(route('logout'));

        // Penghitung sudah direset: 5 kegagalan baru masih diproses, ke-6 baru 429
        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin('admin.uji@example.test', self::WRONG_PASSWORD, self::IP_A)->assertStatus(422);
        }
        $this->attemptLogin('admin.uji@example.test', self::WRONG_PASSWORD, self::IP_A)->assertStatus(429);
    }
}
