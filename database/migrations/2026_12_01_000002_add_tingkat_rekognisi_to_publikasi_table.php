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
        if (!Schema::hasColumn('publikasi', 'tingkat_rekognisi')) {
            Schema::table('publikasi', function (Blueprint $table) {
                $table->string('tingkat_rekognisi')->nullable()->after('jenis');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('publikasi', 'tingkat_rekognisi')) {
            Schema::table('publikasi', function (Blueprint $table) {
                $table->dropColumn('tingkat_rekognisi');
            });
        }
    }
};
