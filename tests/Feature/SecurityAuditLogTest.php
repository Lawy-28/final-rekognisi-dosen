<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SecurityAuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $dosenUser;
    protected Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.keamanan@yarsi.ac.id',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => '1402021001@yarsi.ac.id',
            'password' => Hash::make('DosenPass123!'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nip' => '1402021001',
            'nama_lengkap' => 'Dr. Bintang, S.Kom., M.Kom.',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);
    }

    /**
     * Uji penyamaran identifier (NPM / NIP / Email) untuk privasi audit log.
     */
    public function test_penyamaran_npm_dan_nip_berhasil_menutupi_digit_sensitif(): void
    {
        // NPM Mahasiswa (10 digit): 5 digit pertama terlihat, 5 digit disamarkan bintang
        $maskedNpm = SecurityAuditService::maskIdentifier('1402021001');
        $this->assertEquals('14020*****', $maskedNpm);

        // NIP Dosen (18 digit)
        $maskedNip = SecurityAuditService::maskIdentifier('198501012010121001');
        $this->assertEquals('19850*************', $maskedNip);

        // Email Institusi
        $maskedEmail = SecurityAuditService::maskIdentifier('bintang@yarsi.ac.id');
        $this->assertStringContainsString('@yarsi.ac.id', $maskedEmail);
        $this->assertStringContainsString('***', $maskedEmail);
        $this->assertStringNotContainsString('bintang@', $maskedEmail);
    }

    /**
     * Uji event keamanan: login_berhasil dicatat ke log dengan identifier disamarkan.
     */
    public function test_event_login_berhasil_tercatat_di_log_keamanan(): void
    {
        $logged = false;
        Log::shouldReceive('info')
            ->atLeast()->once()
            ->andReturnUsing(function ($message, $context = []) use (&$logged) {
                if (is_string($message) && str_contains($message, 'SECURITY_AUDIT: login_berhasil')) {
                    $logged = true;
                    $this->assertEquals('LOGIN', $context['action'] ?? null);
                    $this->assertEquals('SUCCESS', $context['status'] ?? null);
                    $this->assertEquals('dosen', $context['role'] ?? null);
                    // Pastikan identifier disamarkan
                    $this->assertStringContainsString('*', $context['identifier'] ?? '');
                }
            });

        $response = $this->postJson('/login-check', [
            'email' => '1402021001@yarsi.ac.id',
            'password' => 'DosenPass123!',
        ]);

        $response->assertStatus(200);
        $this->assertTrue($logged, 'Event login_berhasil tidak ditemukan di Log::info');
    }

    /**
     * Uji event keamanan: login_gagal dicatat ke log dengan identifier disamarkan dan password TIDAK bocor.
     */
    public function test_event_login_gagal_tercatat_di_log_keamanan_tanpa_membocorkan_password(): void
    {
        $logged = false;
        $wrongPass = 'RahasiaPasswordSalah999!';

        Log::shouldReceive('warning')
            ->atLeast()->once()
            ->andReturnUsing(function ($message, $context = []) use (&$logged, $wrongPass) {
                if (is_string($message) && str_contains($message, 'SECURITY_AUDIT: login_gagal')) {
                    $logged = true;
                    $this->assertEquals('LOGIN', $context['action'] ?? null);
                    $this->assertEquals('FAILED', $context['status'] ?? null);
                    $this->assertEquals('invalid_credentials', $context['reason'] ?? null);
                    // Pastikan password tidak pernah dicatat ke log
                    $this->assertStringNotContainsString($wrongPass, json_encode($context));
                }
            });

        $response = $this->postJson('/login-check', [
            'email' => '1402021001',
            'password' => $wrongPass,
        ]);

        $response->assertStatus(422);
        $this->assertTrue($logged, 'Event login_gagal tidak ditemukan di Log::warning');
    }

    /**
     * Uji event keamanan: logout dicatat ke log.
     */
    public function test_event_logout_tercatat_di_log_keamanan(): void
    {
        $logged = false;
        Log::shouldReceive('info')
            ->atLeast()->once()
            ->andReturnUsing(function ($message, $context = []) use (&$logged) {
                if (is_string($message) && str_contains($message, 'SECURITY_AUDIT: logout')) {
                    $logged = true;
                    $this->assertEquals('LOGOUT', $context['action'] ?? null);
                    $this->assertEquals('SUCCESS', $context['status'] ?? null);
                }
            });

        $response = $this->actingAs($this->dosenUser)->post('/logout');
        $response->assertRedirect(route('landing.page'));
        $this->assertTrue($logged, 'Event logout tidak ditemukan di Log::info');
    }

    /**
     * Uji event keamanan: akses_ditolak (403) dicatat ke log saat dosen mencoba akses fitur admin.
     */
    public function test_event_akses_ditolak_403_tercatat_di_log_keamanan(): void
    {
        $logged = false;
        Log::shouldReceive('warning')
            ->atLeast()->once()
            ->andReturnUsing(function ($message, $context = []) use (&$logged) {
                if (is_string($message) && str_contains($message, 'SECURITY_AUDIT: akses_ditolak')) {
                    $logged = true;
                    $this->assertEquals('ACCESS_DENIED', $context['action'] ?? null);
                    $this->assertEquals(403, $context['status'] ?? null);
                    $this->assertEquals('dosen', $context['current_role'] ?? null);
                }
            });

        // Dosen mengakses rute khusus admin (visi-misi)
        $response = $this->actingAs($this->dosenUser)->get('/visi-misi');
        $response->assertStatus(403);
        $this->assertTrue($logged, 'Event akses_ditolak tidak ditemukan di Log::warning');
    }

    /**
     * Uji event keamanan: perubahan_peran dicatat saat admin mengubah role dosen.
     */
    public function test_event_perubahan_peran_tercatat_di_log_keamanan(): void
    {
        $logged = false;
        Log::shouldReceive('info')
            ->atLeast()->once()
            ->andReturnUsing(function ($message, $context = []) use (&$logged) {
                if (is_string($message) && str_contains($message, 'SECURITY_AUDIT: perubahan_peran')) {
                    $logged = true;
                    $this->assertEquals('ROLE_CHANGE', $context['action'] ?? null);
                    $this->assertEquals('dosen', $context['old_role'] ?? null);
                    $this->assertEquals('penanggung_jawab', $context['new_role'] ?? null);
                }
            });

        $response = $this->actingAs($this->adminUser)->postJson(route('update.dosen'), [
            'id' => $this->dosen->id,
            'namaLengkap' => 'Dr. Bintang, S.Kom., M.Kom.',
            'nip' => '1402021001',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'nomerTelpon' => '08123456789',
            'role' => 'penanggung_jawab',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('penanggung_jawab', $this->dosenUser->fresh()->role);
        $this->assertTrue($logged, 'Event perubahan_peran tidak ditemukan di Log::info');
    }

    /**
     * Uji Penanganan Error Terpusat: Menampilkan pesan umum dan ID Kejadian (Incident ID), tanpa stack trace.
     */
    public function test_penanganan_error_terpusat_menampilkan_pesan_umum_dan_id_kejadian(): void
    {
        config(['app.debug' => false]);

        $response = $this->get('/test-500-error');

        $response->assertStatus(500);
        $response->assertSee('ID Kejadian (Incident ID)');
        $response->assertSee('INC-');
        $response->assertSee('Terjadi kesalahan internal pada sistem.');

        // Pastikan TIDAK ADA stack trace atau pesan exception sensitif yang bocor
        $response->assertDontSee('Simulasi unhandled server error');
        $response->assertDontSee('routes/web.php');
        $response->assertDontSee('Stack trace');
    }

    /**
     * Uji Penanganan Error Terpusat untuk Request AJAX/JSON: mengembalikan incident_id dan HTTP 500.
     */
    public function test_penanganan_error_terpusat_format_json_mengembalikan_incident_id(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/test-500-error');

        $response->assertStatus(500);
        $response->assertJsonStructure([
            'message',
            'incident_id',
        ]);
        $response->assertJsonFragment([
            'message' => 'Terjadi kesalahan internal pada sistem. Silakan coba beberapa saat lagi.',
        ]);

        $data = $response->json();
        $this->assertStringStartsWith('INC-', $data['incident_id']);
    }
}
