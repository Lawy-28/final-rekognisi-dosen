<?php

namespace Database\Seeders;

use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Services\DynamicFormService;
use Illuminate\Database\Seeder;

class PublikasiFormSeeder extends Seeder
{
    /**
     * Seed definisi, section, dan field inti bawaan Formulir Publikasi secara idempoten.
     */
    public function run(): void
    {
        $definition = FormDefinition::firstOrCreate(
            ['slug' => 'publikasi'],
            [
                'name' => 'Formulir Publikasi Dosen',
                'category' => 'publikasi',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir pengisian Publikasi Dosen.',
                'is_active' => true,
            ]
        );

        $sectionUtama = FormSection::firstOrCreate(
            [
                'form_definition_id' => $definition->id,
                'slug' => 'informasi-utama',
            ],
            [
                'title' => 'Informasi Utama Publikasi',
                'description' => 'Data pokok publikasi ilmiah dosen.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $sectionTambahan = FormSection::firstOrCreate(
            [
                'form_definition_id' => $definition->id,
                'slug' => 'informasi-tambahan',
            ],
            [
                'title' => 'Informasi Tambahan',
                'description' => 'Tautan publikasi dan informasi pelengkap lainnya.',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $coreFields = [
            [
                'form_section_id' => $sectionUtama->id,
                'field_key' => 'kontributor',
                'label' => 'Kontributor Publikasi',
                'field_type' => 'text',
                'placeholder' => 'Masukkan kontributor dalam publikasi',
                'sort_order' => 1,
                'is_required' => true,
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtama->id,
                'field_key' => 'judul',
                'label' => 'Judul Publikasi',
                'field_type' => 'textarea',
                'placeholder' => 'Masukkan judul publikasi',
                'sort_order' => 2,
                'is_required' => true,
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtama->id,
                'field_key' => 'jenis',
                'label' => 'Jenis Publikasi',
                'field_type' => 'text',
                'placeholder' => 'Masukkan jenis publikasi',
                'sort_order' => 3,
                'is_required' => true,
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtama->id,
                'field_key' => 'tingkat_rekognisi',
                'label' => 'Tingkat Rekognisi',
                'field_type' => 'select',
                'placeholder' => 'Pilih Tingkat Rekognisi',
                'options' => ['Internasional', 'Nasional', 'Regional', 'Lokal'],
                'sort_order' => 4,
                'is_required' => true,
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtama->id,
                'field_key' => 'penerbit',
                'label' => 'Penerbit',
                'field_type' => 'textarea',
                'placeholder' => 'Masukkan penerbit dari publikasi',
                'sort_order' => 5,
                'is_required' => true,
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionUtama->id,
                'field_key' => 'tahun',
                'label' => 'Tahun Publikasi',
                'field_type' => 'number',
                'placeholder' => 'Masukkan tahun publikasi',
                'sort_order' => 6,
                'is_required' => true,
                'is_locked_required' => true,
            ],
            [
                'form_section_id' => $sectionTambahan->id,
                'field_key' => 'link_publikasi',
                'label' => 'Link Publikasi',
                'field_type' => 'url',
                'placeholder' => 'https://contoh-jurnal.ac.id/artikel-publikasi',
                'sort_order' => 7,
                'is_required' => false,
                'is_locked_required' => false,
            ],
        ];

        foreach ($coreFields as $item) {
            $field = FormField::withTrashed()->firstOrNew([
                'form_definition_id' => $definition->id,
                'field_key' => $item['field_key'],
            ]);

            if (!$field->exists) {
                $field->form_section_id = $item['form_section_id'];
                $field->label = $item['label'];
                $field->field_type = $item['field_type'];
                $field->placeholder = $item['placeholder'];
                $field->options = $item['options'] ?? null;
                $field->sort_order = $item['sort_order'];
                $field->is_required = $item['is_required'];
                $field->is_visible = true;
                $field->is_active = true;
            }

            $field->is_core = true;
            $field->core_column = $item['field_key'];
            $field->is_locked_required = $item['is_locked_required'];
            $field->deleted_at = null;
            $field->save();
        }

        DynamicFormService::clearCache('publikasi');
    }
}
