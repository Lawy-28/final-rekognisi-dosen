<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Pengujian Penanganan Pesan Error dan Pencegahan Information Leakage.
 * Memeriksa:
 *  1. Controller tidak mengembalikan $e->getMessage() mentah kepada pengguna.
 *  2. Respons kegagalan mengembalikan pesan ramah pengguna tanpa detail SQL/path file.
 *  3. Detail exception dicatat ke Log::error.
 *  4. File .env.example menetapkan APP_DEBUG=false secara default.
 *  5. Validasi input mengembalikan pesan ramah tanpa stack trace.
 */
class ErrorMessageSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::forceCreate([
            'email' => 'admin.test@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
    }

    public function test_tidak_ada_controller_yang_mengembalikan_exception_message_mentah_ke_pengguna(): void
    {
        $controllerFiles = glob(app_path('Http/Controllers/*.php'));
        $this->assertNotEmpty($controllerFiles);

        foreach ($controllerFiles as $file) {
            $content = file_get_contents($file);
            $fileName = basename($file);

            // Memastikan tidak ada pengembalian $e->getMessage() langsung ke response JSON
            $this->assertDoesNotMatchRegularExpression(
                '/response\(\)->json\(\[[^\]]*\$e->getMessage\(\)/',
                $content,
                "{$fileName}: Masih mengembalikan \$e->getMessage() langsung kepada pengguna!"
            );

            // Memastikan jika ada blok catch (\Exception $e), terdapat logging menggunakan Log::error
            if (preg_match('/catch\s*\(\\\?Exception\s+\$e\)/', $content)) {
                $this->assertStringContainsString(
                    'Log::error',
                    $content,
                    "{$fileName}: Memiliki blok catch tapi tidak mencatat ke Log::error!"
                );
            }
        }
    }

    public function test_delete_dosen_dengan_simulasi_exception_tidak_membocorkan_sql(): void
    {
        $admin = $this->buatAdmin();
        Log::spy();

        DB::shouldReceive('beginTransaction')->andThrow(new \Exception('SQLSTATE[HY000]: General error: database disk image is malformed at /var/www/secret/path.php'));
        DB::shouldReceive('rollBack')->andReturnNull();

        $response = $this->actingAs($admin)->deleteJson(route('delete.dosen', ['dosen_id' => 9999]));

        $response->assertStatus(500);
        $content = $response->getContent();

        // Pastikan tidak membocorkan detail internal
        $this->assertStringNotContainsString('SQLSTATE', $content);
        $this->assertStringNotContainsString('database disk image', $content);
        $this->assertStringNotContainsString('/var/www/secret', $content);

        // Pastikan pesan yang ditampilkan adalah pesan umum yang ramah
        $response->assertJson([
            'message' => 'Terjadi kesalahan saat menghapus data dosen. Silakan coba lagi.'
        ]);

        // Pastikan exception dicatat di Log
        Log::shouldHaveReceived('error')->atLeast()->once();
    }

    public function test_delete_rekognisi_dengan_simulasi_exception_tidak_membocorkan_sql(): void
    {
        $admin = $this->buatAdmin();
        Log::spy();

        DB::shouldReceive('beginTransaction')->andThrow(new \Exception('SQLSTATE[42S02]: Base table or view not found in C:\secret\app\Models\Rekognisi.php line 42'));
        DB::shouldReceive('rollBack')->andReturnNull();

        $response = $this->actingAs($admin)->deleteJson(route('delete.rekognisi', ['rekognisi_id' => 9999]));

        $response->assertStatus(500);
        $content = $response->getContent();

        // Pastikan tidak membocorkan detail internal
        $this->assertStringNotContainsString('SQLSTATE', $content);
        $this->assertStringNotContainsString('C:\secret', $content);
        $this->assertStringNotContainsString('Base table or view not found', $content);

        // Pastikan pesan yang ditampilkan ramah
        $response->assertJson([
            'message' => 'Terjadi kesalahan saat menghapus data rekognisi. Silakan coba lagi.'
        ]);

        // Pastikan exception dicatat di Log
        Log::shouldHaveReceived('error')->atLeast()->once();
    }

    public function test_delete_publikasi_dengan_simulasi_exception_tidak_membocorkan_sql(): void
    {
        $admin = $this->buatAdmin();
        Log::spy();

        DB::shouldReceive('beginTransaction')->andThrow(new \Exception('SQLSTATE[23000]: Integrity constraint violation in /app/Http/Controllers/PublikasiController.php'));
        DB::shouldReceive('rollBack')->andReturnNull();

        $response = $this->actingAs($admin)->getJson(route('delete.publikasi', ['publikasi_id' => 9999]));

        $response->assertStatus(500);
        $content = $response->getContent();

        $this->assertStringNotContainsString('SQLSTATE', $content);
        $this->assertStringNotContainsString('Integrity constraint', $content);
        $this->assertStringNotContainsString('PublikasiController.php', $content);

        $response->assertJson([
            'message' => 'Terjadi kesalahan saat menghapus data publikasi. Silakan coba lagi.'
        ]);

        Log::shouldHaveReceived('error')->atLeast()->once();
    }

    public function test_env_example_menggunakan_app_debug_false_dan_production(): void
    {
        $envExamplePath = base_path('.env.example');
        $this->assertFileExists($envExamplePath);

        $envExample = file_get_contents($envExamplePath);

        $this->assertMatchesRegularExpression(
            '/^APP_DEBUG=false/m',
            $envExample,
            '.env.example harus menetapkan APP_DEBUG=false secara default untuk keamanan produksi.'
        );

        $this->assertMatchesRegularExpression(
            '/^APP_ENV=production/m',
            $envExample,
            '.env.example harus menetapkan APP_ENV=production secara default.'
        );
    }

    public function test_validasi_file_bukti_mengembalikan_pesan_ramah_tanpa_stack_trace(): void
    {
        $admin = $this->buatAdmin();

        $response = $this->actingAs($admin)->postJson(route('upload.file.rekognisi'), [
            'namaFile' => '',
            'file' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['namaFile', 'file']);

        $content = $response->getContent();
        $this->assertStringNotContainsString('Stack trace', $content);
        $this->assertStringNotContainsString('Exception', $content);
    }
}
