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
        Schema::create('rekognisi_lainnyas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->onDelete('cascade');
            $table->string('nama_dosen');
            $table->text('judul_rekognisi');
            $table->integer('tahun_rekognisi');
            $table->string('tingkat_rekognisi')->nullable();
            $table->string('penyelenggara_rekognisi')->nullable();
            $table->string('bukti_rekognisi')->nullable();   // path file upload
            $table->string('status')->default('Draft');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekognisi_lainnyas');
    }
};

