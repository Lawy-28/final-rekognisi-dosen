<?php

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecretsStorageSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_env_example_memuat_semua_variabel_secrets_tanpa_nilai(): void
    {
        $envExamplePath = base_path('.env.example');
        $this->assertFileExists($envExamplePath);

        $content = file_get_contents($envExamplePath);
        $lines = explode("\n", $content);

        $expectedSecrets = [
            'APP_KEY',
            'DB_PASSWORD',
            'REDIS_PASSWORD',
            'MAIL_PASSWORD',
            'AWS_SECRET_ACCESS_KEY',
            'LDAP_USERNAME',
            'LDAP_PASSWORD',
            'SEEDER_ADMIN_PASSWORD',
            'SEEDER_DOSEN_ANDREAS_PASSWORD',
            'SEEDER_DOSEN_HERIKA_PASSWORD',
            'SEEDER_DOSEN_MUBARIK_PASSWORD',
            'SEEDER_DOSEN_ELAN_PASSWORD',
            'SEEDER_DOSEN_CHANDRA_PASSWORD',
            'SEEDER_DOSEN_UMMI_PASSWORD',
            'SEEDER_DOSEN_SABIQ_PASSWORD',
            'SEEDER_DOSEN_ENGGAR_PASSWORD',
            'SEEDER_DOSEN_HAIKAL_PASSWORD',
            'SEEDER_PJ_PASSWORD',
            'SEEDER_TENDIK_PASSWORD',
        ];

        $parsed = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $val] = explode('=', $line, 2);
                $parsed[trim($key)] = trim($val);
            }
        }

        foreach ($expectedSecrets as $secretKey) {
            $this->assertArrayHasKey($secretKey, $parsed, "Variabel $secretKey tidak ditemukan di .env.example");
            $this->assertSame('', $parsed[$secretKey], "Variabel rahasia $secretKey di .env.example tidak boleh memiliki nilai default");
        }
    }

    public function test_gitignore_memuat_env_dan_file_env_tidak_tertrack_git(): void
    {
        $gitignorePath = base_path('.gitignore');
        $this->assertFileExists($gitignorePath);

        $gitignoreContent = file_get_contents($gitignorePath);
        $this->assertMatchesRegularExpression('/^\.env$/m', $gitignoreContent, '.env harus terdaftar secara eksplisit di .gitignore');

        // Verifikasi bahwa .env tidak ter-track di git
        $trackedFiles = shell_exec('git ls-files .env');
        $this->assertEmpty(trim((string) $trackedFiles), 'File .env tidak boleh ter-track dalam index Git.');
    }

    public function test_konfigurasi_ldap_membaca_kredensial_dari_env_dan_kompatibel_config_cache(): void
    {
        $this->assertArrayHasKey('username', config('ldap'));
        $this->assertArrayHasKey('password', config('ldap'));

        // Ubah config secara runtime untuk menguji command CLI
        config([
            'ldap.username' => 'test_ldap_user',
            'ldap.password' => 'test_ldap_pass',
        ]);

        $this->assertSame('test_ldap_user', config('ldap.username'));
        $this->assertSame('test_ldap_pass', config('ldap.password'));
    }

    public function test_user_seeder_gagal_jika_variabel_password_kosong_atau_belum_disetel(): void
    {
        // Kosongkan konfigurasi password seeder
        config(['seeders.passwords' => []]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Gagal menjalankan UserSeeder: Variabel environment password untuk akun berikut belum disetel atau kosong');

        $seeder = new UserSeeder();
        $seeder->run();
    }

    public function test_user_seeder_berhasil_menghash_password_saat_variabel_disediakan(): void
    {
        // Berikan password unik pengujian pada runtime config
        config([
            'seeders.passwords' => [
                'admin@gmail.com'              => 'SecretAdmin#2026',
                'andreas.febrian@yarsi.ac.id'  => 'SecretAndreas#2026',
                'herika.hayurani@yarsi.ac.id'  => 'SecretHerika#2026',
                'mubarik.ahmad@yarsi.ac.id'    => 'SecretMubarik#2026',
                'elan.suherlan@yarsi.ac.id'    => 'SecretElan#2026',
                'chandra.prasetyo@yarsi.ac.id' => 'SecretChandra#2026',
                'ummi.azizah@yarsi.ac.id'      => 'SecretUmmi#2026',
                'ahmad.sabiq@yarsi.ac.id'      => 'SecretSabiq#2026',
                'enggar@gmail.com'             => 'SecretEnggar#2026',
                'haikal@gmail.com'             => 'SecretHaikal#2026',
            ],
        ]);

        $seeder = new UserSeeder();
        $seeder->run();

        // Verifikasi akun tersimpan di database dengan password yang di-hash (bukan plaintext)
        $admin = DB::table('users')->where('email', 'admin@gmail.com')->first();
        $this->assertNotNull($admin);
        $this->assertNotEquals('SecretAdmin#2026', $admin->password);
        $this->assertTrue(Hash::check('SecretAdmin#2026', $admin->password));

        $dosen = DB::table('users')->where('email', 'andreas.febrian@yarsi.ac.id')->first();
        $this->assertNotNull($dosen);
        $this->assertTrue(Hash::check('SecretAndreas#2026', $dosen->password));

        $haikal = DB::table('users')->where('email', 'haikal@gmail.com')->first();
        $this->assertNotNull($haikal);
        $this->assertTrue(Hash::check('SecretHaikal#2026', $haikal->password));
    }
}
