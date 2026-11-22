<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables related to Rekognisi that can be created by Tendik.
     */
    protected array $tables = [
        'rekognisi',
        'rekognisi_lainnyas',
        'publikasi',
        'publikasis',
        'hki',
        'hkis',
        'penelitian',
        'penelitians',
        'pengabdian',
        'pengabdians',
        'visiting_lectures',
        'penghargaans',
        'sertifikasis',
        'anggota_profesis',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'created_by')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('created_by')->nullable()->index();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'created_by')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('created_by');
                });
            }
        }
    }
};
