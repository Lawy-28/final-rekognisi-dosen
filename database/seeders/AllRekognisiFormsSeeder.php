<?php

namespace Database\Seeders;

use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Services\DynamicFormService;
use Illuminate\Database\Seeder;

class AllRekognisiFormsSeeder extends Seeder
{
    /**
     * Seed definisi, section, dan field inti untuk seluruh 9 kategori Rekognisi lainnya secara idempoten.
     * Tidak menimpa konfigurasi Publikasi maupun field yang sudah diubah oleh Super Admin.
     */
    public function run(): void
    {
        $schemas = self::categorySchemas();

        foreach ($schemas as $slug => $schema) {
            $definition = FormDefinition::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $schema['name'],
                    'category' => $slug,
                    'description' => $schema['description'],
                    'is_active' => true,
                ]
            );

            $sectionUtama = FormSection::firstOrCreate(
                [
                    'form_definition_id' => $definition->id,
                    'slug' => 'informasi-utama',
                ],
                [
                    'title' => $schema['section_title'],
                    'description' => $schema['section_description'],
                    'sort_order' => 1,
                    'is_active' => true,
                ]
            );

            FormSection::firstOrCreate(
                [
                    'form_definition_id' => $definition->id,
                    'slug' => 'informasi-tambahan',
                ],
                [
                    'title' => 'Informasi Tambahan',
                    'description' => 'Field pelengkap yang dapat ditambahkan secara dinamis oleh Super Admin.',
                    'sort_order' => 2,
                    'is_active' => true,
                ]
            );

            foreach ($schema['fields'] as $idx => $item) {
                $field = FormField::withTrashed()->firstOrNew([
                    'form_definition_id' => $definition->id,
                    'field_key' => $item['field_key'],
                ]);

                if (!$field->exists) {
                    $field->form_section_id = $sectionUtama->id;
                    $field->label = $item['label'];
                    $field->field_type = $item['field_type'];
                    $field->placeholder = $item['placeholder'] ?? null;
                    $field->options = $item['options'] ?? null;
                    $field->sort_order = $idx + 1;
                    $field->is_required = (bool) $item['is_required'];
                    $field->is_visible = true;
                    $field->is_active = true;
                }

                $field->is_core = true;
                $field->core_column = $item['field_key'];
                $field->is_locked_required = (bool) $item['is_locked_required'];
                $field->deleted_at = null;
                $field->save();
            }

            DynamicFormService::clearCache($slug);
        }
    }

    /**
     * Definisi field inti hasil audit 9 kategori Rekognisi.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function categorySchemas(): array
    {
        return [
            'rekognisi' => [
                'name' => 'Formulir Rekognisi Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Rekognisi (umum).',
                'section_title' => 'Informasi Utama Rekognisi',
                'section_description' => 'Data pokok rekognisi dosen.',
                'fields' => [
                    ['field_key' => 'bentuk_rekognisi', 'label' => 'Bentuk Rekognisi', 'field_type' => 'text', 'placeholder' => 'Masukkan bentuk rekognisi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun', 'label' => 'Tahun Rekognisi', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun rekognisi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'penyelenggara', 'label' => 'Penyelenggara', 'field_type' => 'text', 'placeholder' => 'Masukkan penyelenggara', 'is_required' => false, 'is_locked_required' => false],
                    ['field_key' => 'tingkat', 'label' => 'Tingkat', 'field_type' => 'select', 'placeholder' => 'Pilih tingkat rekognisi', 'options' => ['Internasional', 'Nasional', 'Wilayah'], 'is_required' => false, 'is_locked_required' => false],
                ],
            ],
            'hki' => [
                'name' => 'Formulir Hak Kekayaan Intelektual (HKI)',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir HKI Dosen.',
                'section_title' => 'Informasi Utama HKI',
                'section_description' => 'Data pokok Hak Kekayaan Intelektual dosen.',
                'fields' => [
                    ['field_key' => 'judul', 'label' => 'Judul HKI', 'field_type' => 'textarea', 'placeholder' => 'Masukkan judul HKI', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'jenis', 'label' => 'Jenis HKI', 'field_type' => 'text', 'placeholder' => 'Masukkan jenis HKI', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun', 'label' => 'Tahun HKI', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun HKI', 'is_required' => true, 'is_locked_required' => true],
                ],
            ],
            'penelitian' => [
                'name' => 'Formulir Penelitian Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Penelitian Dosen.',
                'section_title' => 'Informasi Utama Penelitian',
                'section_description' => 'Data pokok kegiatan penelitian dosen.',
                'fields' => [
                    ['field_key' => 'jabatan', 'label' => 'Jabatan dalam Penelitian', 'field_type' => 'text', 'placeholder' => 'Masukkan jabatan dalam penelitian', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'judul', 'label' => 'Judul Penelitian', 'field_type' => 'textarea', 'placeholder' => 'Masukkan judul penelitian', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun', 'label' => 'Tahun Penelitian', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun penelitian', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'besaran_dana', 'label' => 'Besaran Dana', 'field_type' => 'number', 'placeholder' => 'Masukkan besaran dana', 'is_required' => false, 'is_locked_required' => false],
                    ['field_key' => 'sumber_dana', 'label' => 'Sumber Dana', 'field_type' => 'text', 'placeholder' => 'Masukkan sumber dana', 'is_required' => false, 'is_locked_required' => false],
                ],
            ],
            'pengabdian' => [
                'name' => 'Formulir Pengabdian Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Pengabdian Dosen.',
                'section_title' => 'Informasi Utama Pengabdian',
                'section_description' => 'Data pokok kegiatan pengabdian kepada masyarakat.',
                'fields' => [
                    ['field_key' => 'jabatan', 'label' => 'Jabatan dalam Pengabdian', 'field_type' => 'text', 'placeholder' => 'Masukkan jabatan dalam pengabdian', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun', 'label' => 'Tahun Pengabdian', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun pengabdian', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'besaran_dana', 'label' => 'Besaran Dana', 'field_type' => 'number', 'placeholder' => 'Masukkan besaran dana', 'is_required' => false, 'is_locked_required' => false],
                    ['field_key' => 'sumber_dana', 'label' => 'Sumber Dana', 'field_type' => 'text', 'placeholder' => 'Masukkan sumber dana', 'is_required' => false, 'is_locked_required' => false],
                ],
            ],
            'rekognisi_lainnya' => [
                'name' => 'Formulir Rekognisi Lainnya',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Rekognisi Lainnya.',
                'section_title' => 'Informasi Utama Rekognisi Lainnya',
                'section_description' => 'Data pokok rekognisi lainnya.',
                'fields' => [
                    ['field_key' => 'judul_rekognisi', 'label' => 'Judul Rekognisi', 'field_type' => 'textarea', 'placeholder' => 'Masukkan judul rekognisi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun_rekognisi', 'label' => 'Tahun Rekognisi', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun rekognisi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tingkat_rekognisi', 'label' => 'Tingkat Rekognisi', 'field_type' => 'select', 'placeholder' => 'Pilih tingkat rekognisi', 'options' => ['Internasional', 'Nasional', 'Wilayah'], 'is_required' => false, 'is_locked_required' => false],
                    ['field_key' => 'penyelenggara_rekognisi', 'label' => 'Penyelenggara Rekognisi', 'field_type' => 'text', 'placeholder' => 'Masukkan penyelenggara rekognisi', 'is_required' => false, 'is_locked_required' => false],
                ],
            ],
            'visiting_lectures' => [
                'name' => 'Formulir Visiting Lecturer',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Visiting Lecturer.',
                'section_title' => 'Informasi Utama Visiting Lecturer',
                'section_description' => 'Data pokok kegiatan Visiting Lecturer.',
                'fields' => [
                    ['field_key' => 'judul_kegiatan', 'label' => 'Judul Kegiatan', 'field_type' => 'text', 'placeholder' => 'Masukkan judul kegiatan', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'institusi_tujuan', 'label' => 'Institusi Tujuan', 'field_type' => 'text', 'placeholder' => 'Masukkan institusi tujuan', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tingkat_rekognisi', 'label' => 'Tingkat Rekognisi', 'field_type' => 'select', 'placeholder' => 'Pilih tingkat rekognisi', 'options' => ['Internasional', 'Nasional', 'Wilayah'], 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'topik', 'label' => 'Topik', 'field_type' => 'textarea', 'placeholder' => 'Masukkan topik kegiatan', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun_kegiatan', 'label' => 'Tahun Kegiatan', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun kegiatan', 'is_required' => true, 'is_locked_required' => true],
                ],
            ],
            'penghargaan' => [
                'name' => 'Formulir Penghargaan Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Penghargaan Dosen.',
                'section_title' => 'Informasi Utama Penghargaan',
                'section_description' => 'Data pokok penghargaan yang diterima dosen.',
                'fields' => [
                    ['field_key' => 'nama_penghargaan', 'label' => 'Nama Penghargaan', 'field_type' => 'text', 'placeholder' => 'Masukkan nama penghargaan', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'jenis_penghargaan', 'label' => 'Jenis Penghargaan', 'field_type' => 'text', 'placeholder' => 'Masukkan jenis penghargaan', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'instansi_pemberi', 'label' => 'Instansi Pemberi', 'field_type' => 'text', 'placeholder' => 'Masukkan instansi pemberi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tingkat_penghargaan', 'label' => 'Tingkat Penghargaan', 'field_type' => 'select', 'placeholder' => 'Pilih tingkat penghargaan', 'options' => ['Internasional', 'Nasional', 'Wilayah'], 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun', 'label' => 'Tahun Penghargaan', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun penghargaan', 'is_required' => true, 'is_locked_required' => true],
                ],
            ],
            'sertifikasi' => [
                'name' => 'Formulir Sertifikasi Dosen',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Sertifikasi Dosen.',
                'section_title' => 'Informasi Utama Sertifikasi',
                'section_description' => 'Data pokok sertifikasi pendidik/profesi dosen.',
                'fields' => [
                    ['field_key' => 'jenis_sertifikasi', 'label' => 'Jenis Sertifikasi', 'field_type' => 'text', 'placeholder' => 'Masukkan jenis sertifikasi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'no_registrasi_pendidik', 'label' => 'No. Registrasi Pendidik', 'field_type' => 'text', 'placeholder' => 'Masukkan nomor registrasi pendidik', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'no_sk', 'label' => 'Nomor SK', 'field_type' => 'text', 'placeholder' => 'Masukkan nomor SK', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tingkat_rekognisi', 'label' => 'Tingkat Rekognisi', 'field_type' => 'select', 'placeholder' => 'Pilih Tingkat Rekognisi', 'options' => ['Internasional', 'Nasional', 'Regional', 'Lokal'], 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'tahun_sertifikasi', 'label' => 'Tahun Sertifikasi', 'field_type' => 'number', 'placeholder' => 'Masukkan tahun sertifikasi', 'is_required' => true, 'is_locked_required' => true],
                ],
            ],
            'anggota_profesi' => [
                'name' => 'Formulir Anggota Profesi',
                'description' => 'Konfigurasi struktur dan field dinamis untuk formulir Anggota Profesi.',
                'section_title' => 'Informasi Utama Anggota Profesi',
                'section_description' => 'Data pokok keanggotaan organisasi profesi dosen.',
                'fields' => [
                    ['field_key' => 'nama_organisasi', 'label' => 'Nama Organisasi', 'field_type' => 'text', 'placeholder' => 'Masukkan nama organisasi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'jenis_organisasi', 'label' => 'Jenis Organisasi', 'field_type' => 'text', 'placeholder' => 'Masukkan jenis organisasi', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'peran_jabatan', 'label' => 'Peran / Jabatan', 'field_type' => 'text', 'placeholder' => 'Masukkan peran atau jabatan', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'periode_keanggotaan', 'label' => 'Periode Keanggotaan', 'field_type' => 'text', 'placeholder' => 'Contoh: 2024 - 2026', 'is_required' => true, 'is_locked_required' => true],
                    ['field_key' => 'instansi_profesi', 'label' => 'Instansi Profesi', 'field_type' => 'text', 'placeholder' => 'Masukkan instansi profesi', 'is_required' => true, 'is_locked_required' => true],
                ],
            ],
        ];
    }
}
