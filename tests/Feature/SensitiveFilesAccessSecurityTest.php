<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensitiveFilesAccessSecurityTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Pastikan file diagnostik phpinfo.php sudah dihapus dari direktori public.
     */
    public function test_file_phpinfo_tidak_tersedia_di_direktori_public(): void
    {
        $this->assertFileDoesNotExist(public_path('phpinfo.php'));
    }

    /**
     * Pastikan public/.htaccess memuat aturan pemblokiran file tersembunyi dan ekstensi sensitif.
     */
    public function test_public_htaccess_memuat_aturan_pemblokiran_file_sensitif(): void
    {
        $htaccessPath = public_path('.htaccess');
        $this->assertFileExists($htaccessPath);

        $content = file_get_contents($htaccessPath);

        $this->assertStringContainsString('RewriteRule ^(\.|\/\.) - [F,L,NC]', $content);
        $this->assertStringContainsString('bak|backup|old|log|sql', $content);
        $this->assertStringContainsString('<FilesMatch "^\.">', $content);
        $this->assertStringContainsString('Require all denied', $content);
    }

    /**
     * Pastikan root .htaccess tersedia untuk melindungi file bila server salah mengarahkan DocumentRoot.
     */
    public function test_root_htaccess_tersedia_dan_melindungi_proyek(): void
    {
        $rootHtaccess = base_path('.htaccess');
        $this->assertFileExists($rootHtaccess);

        $content = file_get_contents($rootHtaccess);

        $this->assertStringContainsString('RewriteRule ^(\.git|\.env) - [F,L,NC]', $content);
        $this->assertStringContainsString('RewriteRule ^(app|bootstrap|config|database|resources|routes|storage/logs|tests)/ - [F,L,NC]', $content);
        $this->assertStringContainsString('RewriteRule ^$ public/ [L]', $content);
    }

    /**
     * Pastikan request HTTP terhadap berkas sensitif menghasilkan 404 (atau 403) dan tidak pernah 200.
     */
    public function test_akses_http_ke_file_sensitif_menghasilkan_status_404_atau_403(): void
    {
        $sensitiveUrls = [
            '/.env',
            '/.env.backup',
            '/.env.production',
            '/.git/config',
            '/storage/logs/laravel.log',
            '/db_rekodosen.sql',
            '/phpinfo.php',
            '/database.sql',
            '/backup.bak',
        ];

        foreach ($sensitiveUrls as $url) {
            $response = $this->get($url);
            $status = $response->status();

            // Hasil yang benar sesuai instruksi tugas: 403 atau 404, tidak boleh 200 OK
            $this->assertContains(
                $status,
                [403, 404],
                "URL {$url} seharusnya mengembalikan status 403 atau 404, namun mengembalikan status {$status}."
            );
        }
    }

    /**
     * Pastikan rute publik yang sah (seperti halaman login atau root) tetap dapat diakses normal.
     */
    public function test_rute_publik_aplikasi_tetap_dapat_diakses_normal(): void
    {
        $response = $this->get('/');
        // Rute utama umumnya mengembalikan 200 (view) atau 302 (redirect ke /login)
        $this->assertContains($response->status(), [200, 302]);

        $loginResponse = $this->get('/login');
        $this->assertContains($loginResponse->status(), [200, 302]);
    }
}
