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
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'user_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('user_id')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::KOMENTAR_TABLES as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'user_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('user_id');
                });
            }
        }
    }
};
