<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komentar_rekognisi_lainnyas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekognisi_lainnya_id')
                  ->constrained('rekognisi_lainnyas')
                  ->onDelete('cascade');
            $table->text('komentar');
            $table->string('nama_lengkap');
            $table->string('foto_profile')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komentar_rekognisi_lainnyas');
    }
};

