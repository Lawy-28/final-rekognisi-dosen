<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Initial User Passwords for Seeder
    |--------------------------------------------------------------------------
    |
    | Password untuk akun lokal yang dibuat saat seeding awal (UserSeeder).
    | Setiap akun wajib memiliki environment variable password terpisah
    | tanpa fallback hardcoded untuk mencegah penggunaan password default.
    |
    */
    'passwords' => [
        'admin@gmail.com'              => env('SEEDER_ADMIN_PASSWORD'),
        'andreas.febrian@yarsi.ac.id'  => env('SEEDER_DOSEN_ANDREAS_PASSWORD'),
        'herika.hayurani@yarsi.ac.id'  => env('SEEDER_DOSEN_HERIKA_PASSWORD'),
        'mubarik.ahmad@yarsi.ac.id'    => env('SEEDER_DOSEN_MUBARIK_PASSWORD'),
        'elan.suherlan@yarsi.ac.id'    => env('SEEDER_DOSEN_ELAN_PASSWORD'),
        'chandra.prasetyo@yarsi.ac.id' => env('SEEDER_DOSEN_CHANDRA_PASSWORD'),
        'ummi.azizah@yarsi.ac.id'      => env('SEEDER_DOSEN_UMMI_PASSWORD'),
        'ahmad.sabiq@yarsi.ac.id'      => env('SEEDER_DOSEN_SABIQ_PASSWORD'),
        'enggar@gmail.com'             => env('SEEDER_DOSEN_ENGGAR_PASSWORD'),
        'haikal@gmail.com'             => env('SEEDER_DOSEN_HAIKAL_PASSWORD'),
        'pj@gmail.com'                 => env('SEEDER_PJ_PASSWORD'),
        'tendik@gmail.com'             => env('SEEDER_TENDIK_PASSWORD'),
    ],
];
