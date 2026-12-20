<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guide_book_sections')) {
            Schema::create('guide_book_sections', function (Blueprint $table) {
                $table->id();
                $table->string('target_role', 30)->index();
                $table->string('tag', 80);
                $table->string('title', 180);
                $table->text('description');
                $table->string('icon', 40)->default('book');
                $table->json('items');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['target_role', 'sort_order'], 'guide_book_sections_role_order_idx');
            });
        }

        if (! Schema::hasTable('guide_book_documents')) {
            Schema::create('guide_book_documents', function (Blueprint $table) {
                $table->id();
                $table->string('target_role', 30)->unique();
                $table->string('title', 180);
                $table->string('nama_file', 255);
                $table->string('file_path', 500);
                $table->string('disk', 40)->default('local');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_book_documents');
        Schema::dropIfExists('guide_book_sections');
    }
};
