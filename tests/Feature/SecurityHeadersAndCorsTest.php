<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersAndCorsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pastikan seluruh security headers esensial diterapkan pada respons HTTP.
     */
    public function test_security_headers_diterapkan_pada_respons_http(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // 1. X-Content-Type-Options: nosniff
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        // 2. X-Frame-Options: SAMEORIGIN
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        // 3. Referrer-Policy: strict-origin-when-cross-origin
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * Pastikan tidak ada header duplikat pada respons.
     */
    public function test_security_headers_tidak_duplikat(): void
    {
        $response = $this->get('/login');
        $headers = $response->headers;

        // Ambil array nilai untuk setiap header
        $contentTypeOptions = (array) $headers->all('X-Content-Type-Options');
        $frameOptions = (array) $headers->all('X-Frame-Options');
        $referrerPolicy = (array) $headers->all('Referrer-Policy');

        $this->assertCount(1, $contentTypeOptions, 'X-Content-Type-Options tidak boleh terduplikasi.');
        $this->assertCount(1, $frameOptions, 'X-Frame-Options tidak boleh terduplikasi.');
        $this->assertCount(1, $referrerPolicy, 'Referrer-Policy tidak boleh terduplikasi.');
    }

    /**
     * Pastikan konfigurasi CORS tidak menggunakan wildcard (*) pada allowed_origins.
     */
    public function test_konfigurasi_cors_tidak_menggunakan_wildcard_pada_allowed_origins(): void
    {
        $corsConfig = config('cors');
        $this->assertIsArray($corsConfig);

        $allowedOrigins = $corsConfig['allowed_origins'] ?? [];
        $this->assertNotContains(
            '*',
            $allowedOrigins,
            'CORS allowed_origins tidak boleh mengizinkan wildcard (*).'
        );

        $this->assertFalse(
            $corsConfig['supports_credentials'] ?? false,
            'supports_credentials seharusnya false untuk aplikasi monolitik same-origin.'
        );
    }

    /**
     * Pastikan permintaan lintas domain dari origin yang tidak dikenal tidak diizinkan oleh CORS.
     */
    public function test_request_lintas_origin_tidak_dikenal_ditolak_cors(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://unauthorized-external-site.com',
        ])->get('/login');

        // Respons tidak boleh memberikan header Access-Control-Allow-Origin untuk origin berbahaya
        $allowOrigin = $response->headers->get('Access-Control-Allow-Origin');
        $this->assertNotEquals('https://unauthorized-external-site.com', $allowOrigin);
        $this->assertNotEquals('*', $allowOrigin);
    }

    /**
     * Pastikan rute publik dan halaman login tetap dapat diakses dengan baik.
     */
    public function test_halaman_login_dan_aset_tetap_dapat_diakses(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Login');
    }
}
