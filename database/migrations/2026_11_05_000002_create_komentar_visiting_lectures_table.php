<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komentar_visiting_lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visiting_lecture_id')
                  ->constrained('visiting_lectures')
                  ->onDelete('cascade');
            $table->text('komentar');
            $table->string('nama_lengkap');
            $table->string('foto_profile')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komentar_visiting_lectures');
    }
};

