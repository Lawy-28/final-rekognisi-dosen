<?php

use Database\Seeders\AllRekognisiFormsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Seed 9 form definition & core fields kategori Rekognisi lainnya secara idempoten.
     */
    public function up(): void
    {
        (new AllRekognisiFormsSeeder())->run();
    }

    /**
     * Non-destruktif: tidak menghapus konfigurasi yang mungkin sudah diubah Super Admin.
     */
    public function down(): void
    {
        // Sengaja dibiarkan non-destruktif agar data konfigurasi & nilai custom field tetap aman.
    }
};
