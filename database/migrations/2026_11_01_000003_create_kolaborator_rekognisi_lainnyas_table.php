<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kolaborator_rekognisi_lainnyas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekognisi_lainnya_id')
                  ->constrained('rekognisi_lainnyas')
                  ->onDelete('cascade');
            $table->foreignId('dosen_id')
                  ->constrained('dosen')
                  ->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kolaborator_rekognisi_lainnyas');
    }
};

