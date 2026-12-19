<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('data_kepegawaian')) {
            return;
        }

        Schema::table('data_kepegawaian', function (Blueprint $table) {
            if (!Schema::hasColumn('data_kepegawaian', 'foto_path')) {
                $table->string('foto_path', 255)->nullable()->after('bukti_size');
            }
            if (!Schema::hasColumn('data_kepegawaian', 'foto_nama_asli')) {
                $table->string('foto_nama_asli', 255)->nullable()->after('foto_path');
            }
            if (!Schema::hasColumn('data_kepegawaian', 'foto_mime')) {
                $table->string('foto_mime', 150)->nullable()->after('foto_nama_asli');
            }
            if (!Schema::hasColumn('data_kepegawaian', 'foto_size')) {
                $table->unsignedBigInteger('foto_size')->nullable()->after('foto_mime');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('data_kepegawaian')) {
            return;
        }

        Schema::table('data_kepegawaian', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['foto_path', 'foto_nama_asli', 'foto_mime', 'foto_size'],
                fn (string $col) => Schema::hasColumn('data_kepegawaian', $col)
            ));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
