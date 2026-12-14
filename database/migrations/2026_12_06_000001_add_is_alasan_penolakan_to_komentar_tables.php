<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KOMENTAR_TABLES = [
        'komentar_rekognisi',
        'komentar_publikasi',
        'komentar_hki',
        'komentar_penelitian',
        'komentar_pengabdian',
        'komentar_rekognisi_lainnyas',
        'komentar_visiting_lectures',
        'komentar_penghargaans',
        'komentar_sertifikasis',
        'komentar_anggota_profesis',
    ];

    public function up(): void
    {
        foreach (self::KOMENTAR_TABLES as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'is_alasan_penolakan')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->boolean('is_alasan_penolakan')->default(false);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::KOMENTAR_TABLES as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'is_alasan_penolakan')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('is_alasan_penolakan');
                });
            }
        }
    }
};
