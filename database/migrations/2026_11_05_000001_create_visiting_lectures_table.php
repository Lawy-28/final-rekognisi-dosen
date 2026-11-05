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
        Schema::create('visiting_lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->onDelete('cascade');
            $table->string('nama_dosen');
            $table->text('judul_kegiatan');
            $table->string('institusi_tujuan');
            $table->string('tingkat_rekognisi')->nullable(); // Lokal / Nasional / Internasional
            $table->text('topik');
            $table->integer('tahun_kegiatan');
            $table->string('bukti_kegiatan')->nullable();   // path berkas upload bukti
            $table->string('status')->default('Draft');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visiting_lectures');
    }
};

