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
        Schema::create('anggota_profesis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->onDelete('cascade');
            $table->string('nama_dosen');
            $table->string('nama_organisasi');
            $table->string('jenis_organisasi');
            $table->string('peran_jabatan');
            $table->string('periode_keanggotaan');
            $table->string('instansi_profesi');
            $table->string('bukti_anggota_profesi')->nullable();
            $table->string('status')->default('Draft');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggota_profesis');
    }
};
