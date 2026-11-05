<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('rekognisi') && !Schema::hasColumn('rekognisi', 'kategori')) {
            Schema::table('rekognisi', function (Blueprint $table) {
                $table->string('kategori')->nullable()->after('nama_dosen');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rekognisi') && Schema::hasColumn('rekognisi', 'kategori')) {
            Schema::table('rekognisi', function (Blueprint $table) {
                $table->dropColumn('kategori');
            });
        }
    }
};

