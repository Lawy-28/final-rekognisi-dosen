<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi ini mengatur pembatasan akses lintas origin (CORS).
    | Berdasarkan arsitektur proyek Website Rekognisi Dosen:
    | - Aplikasi menggunakan arsitektur monolitik (Blade Templates & Vite).
    | - Frontend dan backend berada pada origin yang sama (same-origin).
    | - Tidak terdapat aplikasi frontend terpisah (SPA) atau origin pihak ketiga
    |   yang diizinkan mengakses data secara lintas domain.
    |
    | Oleh karena itu:
    | - 'allowed_origins' dibatasi secara ketat hanya pada origin resmi aplikasi.
    | - Karakter wildcard (*) TIDAK digunakan untuk 'allowed_origins'.
    | - 'supports_credentials' disetel false untuk mencegah kebocoran sesi/kuki lintas origin.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('APP_URL', 'https://final-rekognisi-dosen.test'),
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
