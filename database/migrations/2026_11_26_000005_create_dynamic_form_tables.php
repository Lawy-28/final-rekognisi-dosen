<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('form_definitions')) {
            Schema::create('form_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80)->unique();
                $table->string('name', 150);
                $table->string('category', 80)->index();
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('form_sections')) {
            Schema::create('form_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_definition_id')
                    ->constrained('form_definitions')
                    ->cascadeOnDelete();
                $table->string('slug', 100);
                $table->string('title', 120);
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['form_definition_id', 'slug'], 'form_sections_def_slug_unique');
            });
        }

        if (!Schema::hasTable('form_fields')) {
            Schema::create('form_fields', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_definition_id')
                    ->constrained('form_definitions')
                    ->cascadeOnDelete();
                $table->foreignId('form_section_id')
                    ->nullable()
                    ->constrained('form_sections')
                    ->nullOnDelete();
                $table->string('field_key', 80);
                $table->string('label', 120);
                $table->string('field_type', 30)->default('text');
                $table->string('placeholder', 255)->nullable();
                $table->string('help_text', 255)->nullable();
                $table->json('options')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_required')->default(false);
                $table->boolean('is_visible')->default(true);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_core')->default(false);
                $table->string('core_column', 80)->nullable();
                $table->boolean('is_locked_required')->default(false);
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['form_definition_id', 'field_key'], 'form_fields_def_key_unique');
                $table->index(['form_definition_id', 'is_active', 'is_visible', 'sort_order'], 'form_fields_lookup_idx');
            });
        }

        if (!Schema::hasTable('dynamic_field_values')) {
            Schema::create('dynamic_field_values', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_field_id')
                    ->constrained('form_fields')
                    ->cascadeOnDelete();
                $table->string('entity_type', 150);
                $table->unsignedBigInteger('entity_id');
                $table->text('value')->nullable();
                $table->timestamps();

                $table->unique(['form_field_id', 'entity_type', 'entity_id'], 'dyn_field_val_unique');
                $table->index(['entity_type', 'entity_id'], 'dyn_field_val_entity_idx');
            });
        }

        // Seed definisi, section, dan field inti bawaan Publikasi secara idempoten
        $now = now();
        $defId = DB::table('form_definitions')->where('slug', 'publikasi')->value('id');
        if (!$defId) {
            $defId = DB::table('form_definitions')->insertGetId([
                'slug' => 'publikasi',
                'name' => 'Formulir Publikasi Dosen',
                'category' => 'publikasi',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir pengisian Publikasi Dosen.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sectionUtamaId = DB::table('form_sections')
            ->where('form_definition_id', $defId)
            ->where('slug', 'informasi-utama')
            ->value('id');
        if (!$sectionUtamaId) {
            $sectionUtamaId = DB::table('form_sections')->insertGetId([
                'form_definition_id' => $defId,
                'slug' => 'informasi-utama',
                'title' => 'Informasi Utama Publikasi',
                'description' => 'Data pokok publikasi ilmiah dosen.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sectionTambahanId = DB::table('form_sections')
            ->where('form_definition_id', $defId)
            ->where('slug', 'informasi-tambahan')
            ->value('id');
        if (!$sectionTambahanId) {
            $sectionTambahanId = DB::table('form_sections')->insertGetId([
                'form_definition_id' => $defId,
                'slug' => 'informasi-tambahan',
                'title' => 'Informasi Tambahan',
                'description' => 'Tautan publikasi dan informasi pelengkap lainnya.',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $coreFields = [
            [
                'form_section_id' => $sectionUtamaId,
                'field_key' => 'kontributor',
                'label' => 'Kontributor Publikasi',
                'field_type' => 'text',
                'placeholder' => 'Masukkan kontributor dalam publikasi',
                'sort_order' => 1,
                'is_required' => true,
                'is_visible' => true,
                'is_active' => true,
                'is_core' => true,
                'core_column' => 'kontributor',
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtamaId,
                'field_key' => 'judul',
                'label' => 'Judul Publikasi',
                'field_type' => 'textarea',
                'placeholder' => 'Masukkan judul publikasi',
                'sort_order' => 2,
                'is_required' => true,
                'is_visible' => true,
                'is_active' => true,
                'is_core' => true,
                'core_column' => 'judul',
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtamaId,
                'field_key' => 'jenis',
                'label' => 'Jenis Publikasi',
                'field_type' => 'text',
                'placeholder' => 'Masukkan jenis publikasi',
                'sort_order' => 3,
                'is_required' => true,
                'is_visible' => true,
                'is_active' => true,
                'is_core' => true,
                'core_column' => 'jenis',
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtamaId,
                'field_key' => 'penerbit',
                'label' => 'Penerbit',
                'field_type' => 'textarea',
                'placeholder' => 'Masukkan penerbit dari publikasi',
                'sort_order' => 4,
                'is_required' => true,
                'is_visible' => true,
                'is_active' => true,
                'is_core' => true,
                'core_column' => 'penerbit',
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtamaId,
                'field_key' => 'tahun',
                'label' => 'Tahun Publikasi',
                'field_type' => 'number',
                'placeholder' => 'Masukkan tahun publikasi',
                'sort_order' => 5,
                'is_required' => true,
                'is_visible' => true,
                'is_active' => true,
                'is_core' => true,
                'core_column' => 'tahun',
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionTambahanId,
                'field_key' => 'link_publikasi',
                'label' => 'Link Publikasi',
                'field_type' => 'url',
                'placeholder' => 'https://contoh-jurnal.ac.id/artikel-publikasi',
                'sort_order' => 6,
                'is_required' => false,
                'is_visible' => true,
                'is_active' => true,
                'is_core' => true,
                'core_column' => 'link_publikasi',
                'is_locked_required' => false,
            ],
        ];

        foreach ($coreFields as $field) {
            $exists = DB::table('form_fields')
                ->where('form_definition_id', $defId)
                ->where('field_key', $field['field_key'])
                ->exists();

            if (!$exists) {
                DB::table('form_fields')->insert(array_merge($field, [
                    'form_definition_id' => $defId,
                    'help_text' => null,
                    'options' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dynamic_field_values');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('form_sections');
        Schema::dropIfExists('form_definitions');
    }
};
