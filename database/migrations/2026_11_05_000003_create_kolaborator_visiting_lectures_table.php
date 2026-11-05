<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kolaborator_visiting_lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visiting_lecture_id')
                  ->constrained('visiting_lectures')
                  ->onDelete('cascade');
            $table->foreignId('dosen_id')
                  ->constrained('dosen')
                  ->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kolaborator_visiting_lectures');
    }
};

