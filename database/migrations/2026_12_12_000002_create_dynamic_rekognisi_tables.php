<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dynamic_rekognisi_submissions')) {
            Schema::create('dynamic_rekognisi_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_definition_id')
                    ->constrained('form_definitions')
                    ->restrictOnDelete();
                $table->foreignId('dosen_id')
                    ->constrained('dosen')
                    ->restrictOnDelete();
                $table->string('nama_dosen', 255);
                $table->string('status', 30)->default('Draft');
                $table->unsignedSmallInteger('event_year')->nullable();
                $table->string('summary_title', 255)->nullable();
                $table->text('search_text')->nullable();
                $table->unsignedInteger('schema_version')->default(1);
                $table->json('schema_snapshot')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['form_definition_id', 'event_year', 'status'], 'dyn_sub_def_year_status_idx');
                $table->index(['form_definition_id', 'status', 'created_at'], 'dyn_sub_def_status_created_idx');
                $table->index(['dosen_id', 'status'], 'dyn_sub_dosen_status_idx');
                $table->index('status', 'dyn_sub_status_idx');
                $table->index('event_year', 'dyn_sub_event_year_idx');

                if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                    $table->fullText('search_text', 'dyn_sub_search_fulltext');
                }
            });
        }

        if (!Schema::hasTable('dynamic_rekognisi_files')) {
            Schema::create('dynamic_rekognisi_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')
                    ->constrained('dynamic_rekognisi_submissions')
                    ->restrictOnDelete();
                $table->foreignId('form_field_id')
                    ->nullable()
                    ->constrained('form_fields')
                    ->nullOnDelete();
                $table->string('disk', 30)->default('local');
                $table->string('nama_file', 255);
                $table->string('file_path', 255);
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('size')->nullable();
                $table->foreignId('uploaded_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['submission_id', 'form_field_id'], 'dyn_files_sub_field_idx');
            });
        }

        if (!Schema::hasTable('dynamic_rekognisi_collaborators')) {
            Schema::create('dynamic_rekognisi_collaborators', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')
                    ->constrained('dynamic_rekognisi_submissions')
                    ->restrictOnDelete();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->restrictOnDelete();
                $table->foreignId('dosen_id')
                    ->nullable()
                    ->constrained('dosen')
                    ->nullOnDelete();
                $table->foreignId('added_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(['submission_id', 'user_id'], 'dyn_collab_sub_user_unique');
                $table->index('dosen_id', 'dyn_collab_dosen_idx');
                $table->index('user_id', 'dyn_collab_user_idx');
            });
        }

        if (!Schema::hasTable('dynamic_rekognisi_comments')) {
            Schema::create('dynamic_rekognisi_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')
                    ->constrained('dynamic_rekognisi_submissions')
                    ->restrictOnDelete();
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('nama_lengkap', 255);
                $table->string('foto_profile', 255)->nullable();
                $table->text('komentar');
                $table->string('comment_type', 30)->default('comment');
                $table->boolean('is_alasan_penolakan')->default(false);
                $table->timestamps();

                $table->index(['submission_id', 'created_at'], 'dyn_comments_sub_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dynamic_rekognisi_comments');
        Schema::dropIfExists('dynamic_rekognisi_collaborators');
        Schema::dropIfExists('dynamic_rekognisi_files');
        Schema::dropIfExists('dynamic_rekognisi_submissions');
    }
};
