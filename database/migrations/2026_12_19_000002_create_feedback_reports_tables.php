<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('feedback_reports')) {
            Schema::create('feedback_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('reporter_name', 255);
                $table->string('reporter_role', 50);
                $table->text('description');
                $table->unsignedSmallInteger('word_count')->default(0);
                $table->string('page_url', 500)->nullable();
                $table->timestamps();

                $table->index('created_at', 'feedback_reports_created_at_idx');
                $table->index('reporter_role', 'feedback_reports_role_idx');
            });
        }

        if (! Schema::hasTable('feedback_report_photos')) {
            Schema::create('feedback_report_photos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feedback_report_id')
                    ->constrained('feedback_reports')
                    ->cascadeOnDelete();
                $table->string('original_name', 255);
                $table->string('file_path', 500);
                $table->string('disk', 50)->default('local');
                $table->string('mime_type', 100);
                $table->unsignedBigInteger('size')->default(0);
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();

                $table->index(['feedback_report_id', 'sort_order'], 'feedback_report_photos_order_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_report_photos');
        Schema::dropIfExists('feedback_reports');
    }
};
