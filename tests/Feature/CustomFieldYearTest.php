<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Publikasi;
use App\Models\User;
use App\Services\DynamicFormService;
use Database\Seeders\PublikasiFormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomFieldYearTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $user = new User();
        $user->id = 2;
        $user->email = 'superadmin.m3@yarsi.ac.id';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'admin';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = true;
        $user->save();

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin FTI Utama',
            'email' => $user->email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    private function createDosen(string $email = 'dosen.m3@yarsi.ac.id', string $nama = 'Dr. Ahmad YARSI'): array
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'dosen',
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        $dosen = Dosen::forceCreate([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        return [$user, $dosen];
    }

    private function createAdminFti(string $email = 'adminfti.m3@yarsi.ac.id'): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin FTI Verifikator',
            'email' => $email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567892',
        ]);

        return $user;
    }

    private function createDynamicCategory(string $slug, string $name): FormDefinition
    {
        $def = new FormDefinition();
        $def->forceFill([
            'slug' => $slug,
            'name' => $name,
            'category' => 'dynamic',
            'description' => 'Kategori dinamis ' . $name,
            'icon' => 'award',
            'accent_color' => '#006A71',
            'sort_order' => 20,
            'show_in_dropdown' => true,
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
            'schema_version' => 1,
        ]);
        $def->save();

        return $def;
    }

    public function test_supported_field_types_includes_year_alongside_all_existing_types(): void
    {
        $types = DynamicFormService::supportedFieldTypes();

        $this->assertArrayHasKey('year', $types);
        $this->assertSame('Tahun', $types['year']);
        $this->assertArrayHasKey('date', $types);
        $this->assertSame('Date (Tanggal)', $types['date']);

        foreach (['text', 'textarea', 'number', 'date', 'year', 'select', 'radio', 'checkbox', 'url'] as $expected) {
            $this->assertArrayHasKey($expected, $types);
        }
        $this->assertCount(9, $types);
    }

    public function test_super_admin_can_create_and_edit_year_field_in_legacy_and_dynamic_builder_without_affecting_m1_stats(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->seed(PublikasiFormSeeder::class);

        $publikasiDef = FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $legacySection = FormSection::where('form_definition_id', $publikasiDef->id)->firstOrFail();

        // Tambah custom field Tahun pada kategori legacy Publikasi
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'category' => 'publikasi',
                'form_section_id' => $legacySection->id,
                'label' => 'Tahun Akreditasi Jurnal',
                'field_type' => 'year',
                'placeholder' => '2026',
                'help_text' => 'Masukkan tahun 4 digit.',
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
                'sort_order' => 15,
            ])
            ->assertRedirect(route('super-admin.form-builder.publikasi'));

        $legacyYearField = FormField::where('form_definition_id', $publikasiDef->id)
            ->where('label', 'Tahun Akreditasi Jurnal')
            ->firstOrFail();

        $this->assertSame('year', $legacyYearField->field_type);
        $this->assertTrue($legacyYearField->is_required);

        // Edit field Tahun: field_type tetap 'year'
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.publikasi.fields.update', $legacyYearField->id), [
                'category' => 'publikasi',
                'form_section_id' => $legacySection->id,
                'label' => 'Tahun Akreditasi SINTA',
                'field_type' => 'year',
                'placeholder' => '2026',
                'help_text' => 'Tahun 2000 sampai 2099.',
                'is_required' => 0,
                'is_visible' => 1,
                'is_active' => 1,
                'sort_order' => 16,
            ])
            ->assertRedirect(route('super-admin.form-builder.publikasi'));

        $legacyYearField->refresh();
        $this->assertSame('year', $legacyYearField->field_type);
        $this->assertSame('Tahun Akreditasi SINTA', $legacyYearField->label);
        $this->assertFalse($legacyYearField->is_required);

        // Pastikan halaman Form Builder menampilkan opsi Tahun dan pratinjau input number 2000-2099
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->assertSee('Tahun Akreditasi SINTA')
            ->assertSee('min="2000"', false)
            ->assertSee('max="2099"', false);

        // Pastikan M1 statistik kategori custom di Dashboard Super Admin tetap 0
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'))
            ->assertStatus(200)
            ->assertViewHas('formSummary', function (array $summary) {
                return $summary['categories_total'] === 0 && $summary['categories_active'] === 0;
            });

        // Tambah custom field Tahun pada kategori Dynamic Form Builder
        $dynamicCat = $this->createDynamicCategory('reviewer-seminar', 'Reviewer Seminar');
        $dynamicSec = FormSection::create([
            'form_definition_id' => $dynamicCat->id,
            'slug' => 'informasi-utama',
            'title' => 'Informasi Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.fields.store', ['category' => $dynamicCat->slug]), [
                'form_section_id' => $dynamicSec->id,
                'label' => 'Tahun Pelaksanaan',
                'field_type' => 'year',
                'placeholder' => '2026',
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
                'show_in_table' => 1,
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $dynamicYearField = FormField::where('form_definition_id', $dynamicCat->id)
            ->where('label', 'Tahun Pelaksanaan')
            ->firstOrFail();

        $this->assertSame('year', $dynamicYearField->field_type);
        $this->assertTrue($dynamicCat->fresh()->hasTemporalField());
    }

    public function test_legacy_service_validates_stores_and_preserves_date_regression(): void
    {
        $this->seed(PublikasiFormSeeder::class);
        $publikasiDef = FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $section = FormSection::where('form_definition_id', $publikasiDef->id)->firstOrFail();

        $yearRequired = FormField::create([
            'form_definition_id' => $publikasiDef->id,
            'form_section_id' => $section->id,
            'field_key' => 'tahun_wajib',
            'label' => 'Tahun Wajib',
            'field_type' => 'year',
            'is_core' => false,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 20,
        ]);

        $yearOptional = FormField::create([
            'form_definition_id' => $publikasiDef->id,
            'form_section_id' => $section->id,
            'field_key' => 'tahun_opsional',
            'label' => 'Tahun Opsional',
            'field_type' => 'year',
            'is_core' => false,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 21,
        ]);

        $dateField = FormField::create([
            'form_definition_id' => $publikasiDef->id,
            'form_section_id' => $section->id,
            'field_key' => 'tanggal_regresi',
            'label' => 'Tanggal Regresi',
            'field_type' => 'date',
            'is_core' => false,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 22,
        ]);

        DynamicFormService::clearCache('publikasi');

        // 1. Field wajib kosong harus ditolak
        $emptyRejected = false;
        try {
            $req = Request::create('/test', 'POST', [
                'custom_fields' => ['tahun_wajib' => ''],
            ]);
            DynamicFormService::validateCustomSubmission($req, 'publikasi');
        } catch (ValidationException $e) {
            $emptyRejected = isset($e->errors()['custom_fields.tahun_wajib']);
        }
        $this->assertTrue($emptyRejected, 'Field Tahun wajib kosong harus ditolak.');

        // 2. Semua nilai tahun tidak valid harus ditolak
        foreach (['1999', '2100', 'abcd', '2026-01-01', '202', '20260', '2026.5'] as $invalidYear) {
            $rejected = false;
            try {
                $req = Request::create('/test', 'POST', [
                    'custom_fields' => ['tahun_wajib' => $invalidYear],
                ]);
                DynamicFormService::validateCustomSubmission($req, 'publikasi');
            } catch (ValidationException $e) {
                $rejected = isset($e->errors()['custom_fields.tahun_wajib']);
            }
            $this->assertTrue($rejected, "Nilai tahun invalid '{$invalidYear}' seharusnya ditolak pada legacy service.");
        }

        // 3. Batas valid 2000, 2026, 2099 diterima, opsional kosong diterima, date tetap valid
        foreach (['2000', '2026', '2099'] as $validYear) {
            $req = Request::create('/test', 'POST', [
                'custom_fields' => [
                    'tahun_wajib' => $validYear,
                    'tahun_opsional' => '',
                    'tanggal_regresi' => '2026-06-15',
                ],
            ]);
            $normalized = DynamicFormService::validateCustomSubmission($req, 'publikasi');

            $this->assertSame($validYear, $normalized['tahun_wajib']);
            $this->assertNull($normalized['tahun_opsional']);
            $this->assertSame('2026-06-15', $normalized['tanggal_regresi']);
        }

        // 4. Simpan ke model Publikasi dan verifikasi nilai tersimpan sebagai tahun 4 digit
        [$dosenUser, $dosen] = $this->createDosen('dosen.pub.store@yarsi.ac.id', 'Dr. Publikasi Year');
        $publikasi = Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'judul' => 'Analisis Keamanan Aplikasi FTI',
            'kontributor' => 'Dr. Publikasi Year',
            'jenis' => 'Jurnal Internasional',
            'penerbit' => 'IEEE',
            'tahun' => 2026,
            'tingkat_rekognisi' => 'Internasional',
            'status' => 'Draft',
        ]);

        $req = Request::create('/test', 'POST', [
            'custom_fields' => [
                'tahun_wajib' => '2026',
                'tahun_opsional' => '2025',
                'tanggal_regresi' => '2026-06-15',
            ],
        ]);
        $normalized = DynamicFormService::validateCustomSubmission($req, 'publikasi');
        DynamicFormService::saveCustomValues($publikasi, $normalized, 'publikasi');

        $storedWajib = DynamicFieldValue::where('entity_type', Publikasi::class)
            ->where('entity_id', $publikasi->id)
            ->where('form_field_id', $yearRequired->id)
            ->value('value');
        $storedOpsional = DynamicFieldValue::where('entity_type', Publikasi::class)
            ->where('entity_id', $publikasi->id)
            ->where('form_field_id', $yearOptional->id)
            ->value('value');
        $storedDate = DynamicFieldValue::where('entity_type', Publikasi::class)
            ->where('entity_id', $publikasi->id)
            ->where('form_field_id', $dateField->id)
            ->value('value');

        $this->assertSame('2026', $storedWajib);
        $this->assertSame('2025', $storedOpsional);
        $this->assertSame('2026-06-15', $storedDate);
    }

    public function test_dynamic_rekognition_year_field_full_lifecycle_validation_filter_and_resubmit(): void
    {
        [$dosenUser, $dosen] = $this->createDosen('dosen.dyn.year@yarsi.ac.id', 'Dr. Dinamis Year');
        $adminFti = $this->createAdminFti('adminfti.dyn.year@yarsi.ac.id');

        $cat = $this->createDynamicCategory('asessor-banpt', 'Asesor Akreditasi');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'data-asesor',
            'title' => 'Data Asesor',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'nama_institusi',
            'label' => 'Nama Institusi',
            'field_type' => 'text',
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => true,
            'sort_order' => 1,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_penugasan',
            'label' => 'Tahun Penugasan',
            'field_type' => 'year',
            'placeholder' => '2026',
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => true,
            'sort_order' => 2,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_berakhir',
            'label' => 'Tahun Berakhir',
            'field_type' => 'year',
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tanggal_sk',
            'label' => 'Tanggal SK',
            'field_type' => 'date',
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 4,
        ]);

        // 1. Form create merender input number 2000-2099 untuk year dan type="date" untuk date
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.create', ['slug' => $cat->slug]))
            ->assertStatus(200)
            ->assertSee('Tahun Penugasan')
            ->assertSee('type="number"', false)
            ->assertSee('min="2000"', false)
            ->assertSee('max="2099"', false)
            ->assertSee('type="date"', false);

        // 2. Field wajib kosong ditolak
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_institusi' => 'Universitas YARSI',
                    'tahun_penugasan' => '',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tahun_penugasan']);

        // 3. Semua input tidak valid via POST langsung ditolak
        foreach (['1999', '2100', 'abcd', '2026-01-01', '202', '20260'] as $invalidYear) {
            $this->actingAs($dosenUser)
                ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                    'custom_fields_present' => '1',
                    'custom_fields' => [
                        'nama_institusi' => 'Universitas YARSI',
                        'tahun_penugasan' => $invalidYear,
                    ],
                ])
                ->assertSessionHasErrors(['custom_fields.tahun_penugasan']);
        }

        // 4. Simpan nilai valid (2026) dengan field opsional kosong dan tanggal valid
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_institusi' => 'Asesor BAN-PT Prodi TI Unik',
                    'tahun_penugasan' => '2026',
                    'tahun_berakhir' => '',
                    'tanggal_sk' => '2026-03-10',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $submission = DynamicRekognisiSubmission::where('form_definition_id', $cat->id)->firstOrFail();
        $this->assertSame(2026, $submission->event_year);

        $storedYear = DynamicFieldValue::where('entity_type', DynamicRekognisiSubmission::class)
            ->where('entity_id', $submission->id)
            ->whereHas('field', fn ($q) => $q->where('field_key', 'tahun_penugasan'))
            ->value('value');
        $this->assertSame('2026', $storedYear);

        // 5. Detail menampilkan 2026 dan tanggal 2026-03-10
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertStatus(200)
            ->assertSee('Asesor BAN-PT Prodi TI Unik')
            ->assertSee('2026')
            ->assertSee('2026-03-10');

        // 6. Filter tahun pada halaman daftar aktif dan akurat
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug, 'tahun' => '2026']))
            ->assertStatus(200)
            ->assertSee('Asesor BAN-PT Prodi TI Unik');

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug, 'tahun' => '2025']))
            ->assertStatus(200)
            ->assertDontSee('Asesor BAN-PT Prodi TI Unik');

        // 7. Edit form memuat nilai 2026 dan update ke 2028 memperbarui value + event_year
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertStatus(200)
            ->assertSee('value="2026"', false);

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_institusi' => 'Universitas YARSI',
                    'tahun_penugasan' => '2028',
                    'tahun_berakhir' => '2029',
                    'tanggal_sk' => '2026-03-10',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame(2028, $submission->event_year);

        // 8. Workflow: Ajukan -> Tolak oleh Admin FTI -> Edit -> Ajukan Ulang tetap mempertahankan nilai Tahun
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertRedirect();

        $this->actingAs($adminFti)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'alasan_penolakan' => 'Mohon sesuaikan tahun penugasan menjadi 2027.',
            ])
            ->assertRedirect();

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_institusi' => 'Universitas YARSI',
                    'tahun_penugasan' => '2027',
                    'tahun_berakhir' => '2029',
                    'tanggal_sk' => '2026-03-10',
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame('Diajukan', $submission->status);
        $this->assertSame(2027, $submission->event_year);

        $resubmittedYear = DynamicFieldValue::where('entity_type', DynamicRekognisiSubmission::class)
            ->where('entity_id', $submission->id)
            ->whereHas('field', fn ($q) => $q->where('field_key', 'tahun_penugasan'))
            ->value('value');
        $this->assertSame('2027', $resubmittedYear);
    }

    public function test_year_field_is_isolated_between_categories_and_preserves_historical_out_of_range_year_on_edit(): void
    {
        [$dosenUser, $dosen] = $this->createDosen('dosen.iso.year@yarsi.ac.id', 'Dr. Isolasi Year');

        $catA = $this->createDynamicCategory('kategori-tahun-a', 'Kategori Tahun A');
        $secA = FormSection::create([
            'form_definition_id' => $catA->id,
            'slug' => 'bagian-a',
            'title' => 'Bagian A',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $fieldYearA = FormField::create([
            'form_definition_id' => $catA->id,
            'form_section_id' => $secA->id,
            'field_key' => 'tahun_khusus_a',
            'label' => 'Tahun Khusus A',
            'field_type' => 'year',
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $catB = $this->createDynamicCategory('kategori-tanpa-tahun-b', 'Kategori Tanpa Tahun B');
        $secB = FormSection::create([
            'form_definition_id' => $catB->id,
            'slug' => 'bagian-b',
            'title' => 'Bagian B',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        FormField::create([
            'form_definition_id' => $catB->id,
            'form_section_id' => $secB->id,
            'field_key' => 'catatan_b',
            'label' => 'Catatan B',
            'field_type' => 'text',
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Kategori B tidak menampilkan Tahun Khusus A dan hasTemporalField() false
        $this->assertTrue($catA->hasTemporalField());
        $this->assertFalse($catB->hasTemporalField());

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.create', ['slug' => $catB->slug]))
            ->assertStatus(200)
            ->assertSee('Catatan B')
            ->assertDontSee('Tahun Khusus A');

        // Data historis tahun 1995 (di luar 2000-2099) tetap aman jika tidak diubah saat edit, tetapi ditolak jika diubah ke 1990
        $submission = DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $catA->id,
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'created_by' => $dosenUser->id,
            'status' => 'Draft',
            'schema_version' => 1,
            'schema_snapshot' => [
                'sections' => [[
                    'id' => $secA->id,
                    'title' => 'Bagian A',
                    'fields' => [[
                        'id' => $fieldYearA->id,
                        'field_key' => 'tahun_khusus_a',
                        'label' => 'Tahun Khusus A',
                        'field_type' => 'year',
                        'is_required' => true,
                        'is_visible' => true,
                        'is_active' => true,
                        'options' => null,
                    ]],
                ]],
            ],
        ]);

        DynamicFieldValue::create([
            'form_field_id' => $fieldYearA->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => '1995',
        ]);

        // Edit dengan nilai tetap 1995 -> diterima
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $catA->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'tahun_khusus_a' => '1995',
                ],
            ])
            ->assertSessionHasNoErrors();

        // Edit dengan nilai baru di luar rentang (1990) -> ditolak
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $catA->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'tahun_khusus_a' => '1990',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tahun_khusus_a']);
    }

    public function test_l1_legacy_preserves_unchanged_historical_year_and_rejects_changed_out_of_range_year(): void
    {
        $this->seed(PublikasiFormSeeder::class);
        [$dosenUser, $dosen] = $this->createDosen('dosen.l1.legacy@yarsi.ac.id', 'Dr. Legacy Historis');

        $publikasiDef = FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $section = FormSection::where('form_definition_id', $publikasiDef->id)->firstOrFail();

        $yearField = FormField::create([
            'form_definition_id' => $publikasiDef->id,
            'form_section_id' => $section->id,
            'field_key' => 'tahun_historis_legacy',
            'label' => 'Tahun Historis Legacy',
            'field_type' => 'year',
            'is_core' => false,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 25,
        ]);

        DynamicFormService::clearCache('publikasi');

        // 1. Input baru 1995 (di luar 2000–2099) tetap ditolak pada create ($existingEntity = null)
        $rejectedOnCreate = false;
        try {
            $createReq = Request::create('/legacy-create', 'POST', [
                'custom_fields' => ['tahun_historis_legacy' => '1995'],
            ]);
            DynamicFormService::validateCustomSubmission($createReq, 'publikasi', null);
        } catch (ValidationException $e) {
            $rejectedOnCreate = isset($e->errors()['custom_fields.tahun_historis_legacy']);
        }
        $this->assertTrue($rejectedOnCreate);

        // Buat record Publikasi dengan nilai historis 1995 tersimpan di DB
        $publikasi = Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'judul' => 'Publikasi Arsip Universitas YARSI',
            'kontributor' => 'Dr. Legacy Historis',
            'jenis' => 'Jurnal Nasional',
            'penerbit' => 'YARSI Press',
            'tahun' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Draft',
        ]);

        DynamicFieldValue::create([
            'form_field_id' => $yearField->id,
            'entity_type' => Publikasi::class,
            'entity_id' => $publikasi->id,
            'value' => '1995',
        ]);

        // 2. Edit record yang sama tanpa mengubah tahun historis 1995 -> diterima
        $sameReq = Request::create('/legacy-edit', 'POST', [
            'custom_fields' => ['tahun_historis_legacy' => '1995'],
        ]);
        $normalized = DynamicFormService::validateCustomSubmission($sameReq, 'publikasi', $publikasi);
        $this->assertSame('1995', $normalized['tahun_historis_legacy']);

        // 3. Edit record yang sama dengan mengubah 1995 menjadi 1990 atau 2100 -> ditolak
        foreach (['1990', '2100', 'abcd'] as $badYear) {
            $rejectedOnEdit = false;
            try {
                $badReq = Request::create('/legacy-edit', 'POST', [
                    'custom_fields' => ['tahun_historis_legacy' => $badYear],
                ]);
                DynamicFormService::validateCustomSubmission($badReq, 'publikasi', $publikasi);
            } catch (ValidationException $e) {
                $rejectedOnEdit = isset($e->errors()['custom_fields.tahun_historis_legacy']);
            }
            $this->assertTrue($rejectedOnEdit, "Perubahan tahun historis ke '{$badYear}' harus ditolak pada jalur Legacy.");
        }

        // 4. Edit record yang sama dengan mengubah 1995 menjadi 2026 -> diterima
        $validReq = Request::create('/legacy-edit', 'POST', [
            'custom_fields' => ['tahun_historis_legacy' => '2026'],
        ]);
        $normalizedValid = DynamicFormService::validateCustomSubmission($validReq, 'publikasi', $publikasi);
        $this->assertSame('2026', $normalizedValid['tahun_historis_legacy']);
    }

    public function test_l2_event_year_ignores_inactive_hidden_and_archived_temporal_fields_and_follows_deterministic_order(): void
    {
        [$dosenUser, $dosen] = $this->createDosen('dosen.l2.temporal@yarsi.ac.id', 'Dr. Temporal L2');

        $cat = $this->createDynamicCategory('uji-event-year-l2', 'Uji Event Year L2');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'bagian-temporal',
            'title' => 'Bagian Temporal',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Field 1: inactive (sort_order = 1) -> TIDAK boleh dipakai
        $inactiveYear = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_nonaktif',
            'label' => 'Tahun Nonaktif',
            'field_type' => 'year',
            'is_required' => false,
            'is_visible' => true,
            'is_active' => false,
            'sort_order' => 1,
        ]);

        // Field 2: hidden (sort_order = 2) -> TIDAK boleh dipakai
        $hiddenYear = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_tersembunyi',
            'label' => 'Tahun Tersembunyi',
            'field_type' => 'year',
            'is_required' => false,
            'is_visible' => false,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Field 3: archived / soft-deleted (sort_order = 3) -> TIDAK boleh dipakai
        $archivedYear = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_arsip',
            'label' => 'Tahun Arsip',
            'field_type' => 'year',
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 3,
        ]);
        $archivedYear->delete();

        // Field 4: aktif & terlihat (sort_order = 4) -> sumber utama
        $activeYear1 = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_aktif_pertama',
            'label' => 'Tahun Aktif Pertama',
            'field_type' => 'year',
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 4,
        ]);

        // Field 5: aktif & terlihat (sort_order = 5) -> sumber kedua (fallback bila field 4 kosong)
        $activeYear2 = FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tahun_aktif_kedua',
            'label' => 'Tahun Aktif Kedua',
            'field_type' => 'year',
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 5,
        ]);

        $submission = DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $cat->id,
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'created_by' => $dosenUser->id,
            'status' => 'Draft',
            'schema_version' => 1,
            'schema_snapshot' => $cat->buildSchemaSnapshot(),
        ]);

        // Simpan nilai pada field inactive, hidden, archived, dan kedua field aktif
        DynamicFieldValue::create(['form_field_id' => $inactiveYear->id, 'entity_type' => DynamicRekognisiSubmission::class, 'entity_id' => $submission->id, 'value' => '2021']);
        DynamicFieldValue::create(['form_field_id' => $hiddenYear->id, 'entity_type' => DynamicRekognisiSubmission::class, 'entity_id' => $submission->id, 'value' => '2022']);
        DynamicFieldValue::create(['form_field_id' => $archivedYear->id, 'entity_type' => DynamicRekognisiSubmission::class, 'entity_id' => $submission->id, 'value' => '2023']);
        $valActive1 = DynamicFieldValue::create(['form_field_id' => $activeYear1->id, 'entity_type' => DynamicRekognisiSubmission::class, 'entity_id' => $submission->id, 'value' => '2026']);
        $valActive2 = DynamicFieldValue::create(['form_field_id' => $activeYear2->id, 'entity_type' => DynamicRekognisiSubmission::class, 'entity_id' => $submission->id, 'value' => '2028']);

        $service = app(\App\Services\DynamicRekognisiSubmissionService::class);

        // 1. Field inactive/hidden/archived diabaikan -> event_year harus 2026 (dari sort_order 4)
        $service->syncComputedMetadata($submission, $cat);
        $this->assertSame(2026, $submission->fresh()->event_year);

        // 2. Jika field aktif pertama kosong -> fallback deterministik ke field aktif kedua (2028)
        $valActive1->update(['value' => null]);
        $service->syncComputedMetadata($submission, $cat);
        $this->assertSame(2028, $submission->fresh()->event_year);

        // 3. Jika seluruh field aktif & terlihat kosong -> event_year menjadi null (tidak mengambil dari field inactive/hidden/archived)
        $valActive2->update(['value' => null]);
        $service->syncComputedMetadata($submission, $cat);
        $this->assertNull($submission->fresh()->event_year);
    }
}
