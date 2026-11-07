<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('komentar_anggota_profesis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_profesi_id')->constrained('anggota_profesis')->onDelete('cascade');
            $table->string('foto_profile')->nullable();
            $table->string('nama_lengkap');
            $table->text('komentar');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('komentar_anggota_profesis');
    }
};
