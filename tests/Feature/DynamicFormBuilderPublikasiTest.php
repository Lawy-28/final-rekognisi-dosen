<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\FilePublikasi;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Publikasi;
use App\Models\User;
use App\Services\DynamicFormService;
use Database\Seeders\PublikasiFormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DynamicFormBuilderPublikasiTest extends TestCase
{
    use RefreshDatabase;

    private function createPrimarySuperAdmin(): User
    {
        $user = new User();
        $user->id = 2;
        $user->email = 'admin@gmail.com';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'admin';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = true;
        $user->save();

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin Utama YARSI',
            'email' => 'admin@gmail.com',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    private function createUserWithRole(string $email, string $role): array
    {
        $user = new User();
        $user->email = $email;
        $user->password = Hash::make('TestPass123!');
        $user->role = $role;
        $user->auth_provider = 'local';
        $user->can_access_super_admin = false;
        $user->save();

        $profile = null;
        if ($role === 'admin') {
            $profile = Admin::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Admin Biasa',
                'email' => $email,
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
                'telepon' => '081234567891',
            ]);
        } else {
            $profile = Dosen::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Dosen ' . ucfirst($role),
                'nip' => (string) random_int(1000000000, 9999999999),
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
                'telepon' => '081234567892',
            ]);
        }

        return [$user, $profile];
    }

    public function test_seeder_is_idempotent_and_loads_publikasi_core_fields(): void
    {
        $this->seed(PublikasiFormSeeder::class);
        $this->seed(PublikasiFormSeeder::class);

        $pubDef = \App\Models\FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $this->assertSame(7, FormField::where('form_definition_id', $pubDef->id)->count());
        $this->assertSame(7, FormField::where('form_definition_id', $pubDef->id)->where('is_core', true)->count());
        $this->assertTrue(FormField::where('form_definition_id', $pubDef->id)->where('field_key', 'tingkat_rekognisi')->where('is_core', true)->exists());
        $this->assertTrue(FormField::where('form_definition_id', $pubDef->id)->where('field_key', 'link_publikasi')->where('is_core', true)->exists());
    }

    public function test_super_admin_can_open_form_builder_while_admin_and_dosen_are_blocked(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        [$otherAdmin] = $this->createUserWithRole('admin.fb@gmail.com', 'admin');
        [$dosen] = $this->createUserWithRole('dosen.fb@yarsi.ac.id', 'dosen');

        // Super Admin di mode super_admin: 200
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->assertSee('Dynamic Form Builder')
            ->assertSee('Kontributor Publikasi')
            ->assertSee('Pratinjau Formulir Publikasi');

        // Super Admin di mode admin: 403
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(403);

        // Super Admin tidak boleh akses halaman operasional Admin saat di mode super_admin
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('publikasi.dosen'))
            ->assertRedirect(route('super-admin.dashboard'));

        // Admin biasa & Dosen: 403
        $this->actingAs($otherAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(403);

        $this->actingAs($dosen)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(403);
    }

    public function test_super_admin_can_add_edit_reorder_and_section_custom_fields(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();

        // Tambah section baru
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.sections.store'), [
                'title' => 'Indeksasi & Sitasi',
                'description' => 'Data indeks jurnal dan sitasi.',
                'sort_order' => 3,
                'is_active' => 1,
            ])
            ->assertRedirect(route('super-admin.form-builder.publikasi'));

        $section = FormSection::where('title', 'Indeksasi & Sitasi')->firstOrFail();

        // Tambah custom field select
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => 'Indeks Jurnal',
                'field_key' => 'indeks_jurnal',
                'field_type' => 'select',
                'form_section_id' => $section->id,
                'placeholder' => 'Pilih indeksasi',
                'options_text' => "Scopus Q1\nScopus Q2\nSINTA 1\nSINTA 2",
                'sort_order' => 7,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('super-admin.form-builder.publikasi'));

        $field = FormField::where('field_key', 'indeks_jurnal')->firstOrFail();
        $this->assertFalse($field->is_core);
        $this->assertSame(['Scopus Q1', 'Scopus Q2', 'SINTA 1', 'SINTA 2'], $field->options);

        // Edit label & placeholder custom field
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.publikasi.fields.update', $field), [
                'label' => 'Kategori Indeks Jurnal',
                'field_type' => 'select',
                'form_section_id' => $section->id,
                'placeholder' => 'Pilih kategori indeks',
                'options_text' => "Scopus Q1\nSINTA 1",
                'sort_order' => 7,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('super-admin.form-builder.publikasi'));

        $this->assertSame('Kategori Indeks Jurnal', $field->fresh()->label);

        // Reorder field naik 1 posisi
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.form-builder.publikasi.fields.reorder'), [
                'field_id' => $field->id,
                'direction' => 'up',
            ])
            ->assertRedirect(route('super-admin.form-builder.publikasi'));

        $this->assertSame(6, $field->fresh()->sort_order);
    }

    public function test_core_locked_fields_cannot_be_archived_or_disabled(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        $tahunField = FormField::where('field_key', 'tahun')->firstOrFail();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->delete(route('super-admin.form-builder.publikasi.fields.archive', $tahunField))
            ->assertStatus(403);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.form-builder.publikasi.fields.toggle', $tahunField))
            ->assertStatus(403);

        $this->assertTrue($tahunField->fresh()->is_active);
        $this->assertNull($tahunField->fresh()->deleted_at);
    }

    public function test_required_custom_field_is_validated_saved_updated_and_displayed_in_detail(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        [$dosenUser, $dosen] = $this->createUserWithRole('dosen.pub@yarsi.ac.id', 'dosen');

        // Tambah custom field required (select) & opsional (checkbox)
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => 'Indeks Jurnal',
                'field_key' => 'indeks_jurnal',
                'field_type' => 'select',
                'options_text' => "Scopus Q1\nSINTA 1",
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => 'Skema Pendanaan',
                'field_key' => 'skema_pendanaan',
                'field_type' => 'checkbox',
                'options_text' => "Internal YARSI\nHibah Kemdikbud",
                'is_required' => 0,
                'is_visible' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        // Gagal 422 jika required custom field tidak diisi saat tambah publikasi
        $this->actingAs($dosenUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis Utama',
                'judul' => 'Riset AI Medis',
                'jenis' => 'Jurnal Internasional',
                'tingkat_rekognisi' => 'Internasional',
                'penerbit' => 'IEEE',
                'tahun' => 2025,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('custom_fields.indeks_jurnal');

        // Berhasil tambah publikasi + custom fields + upload bukti PDF
        $fakePdf = UploadedFile::fake()->create('bukti_artikel.pdf', 100, 'application/pdf');
        $this->actingAs($dosenUser)
            ->post(route('add.publikasi'), [
                'kontributor' => 'Penulis Utama',
                'judul' => 'Riset AI Medis',
                'jenis' => 'Jurnal Internasional',
                'tingkat_rekognisi' => 'Internasional',
                'penerbit' => 'IEEE',
                'tahun' => 2025,
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'indeks_jurnal' => 'Scopus Q1',
                    'skema_pendanaan' => ['Internal YARSI', 'Hibah Kemdikbud'],
                ],
                'bukti' => $fakePdf,
            ])
            ->assertStatus(200);

        $publikasi = Publikasi::where('judul', 'Riset AI Medis')->firstOrFail();
        $uploadedRecord = FilePublikasi::where('publikasi_id', $publikasi->id)->first();
        $this->assertNotNull($uploadedRecord);
        if ($uploadedRecord && !empty($uploadedRecord->file_path) && file_exists(public_path($uploadedRecord->file_path))) {
            @unlink(public_path($uploadedRecord->file_path));
            @rmdir(dirname(public_path($uploadedRecord->file_path)));
        }

        // Nilai custom field muncul di halaman detail
        $this->actingAs($dosenUser)
            ->get(route('detail.publikasi', $publikasi->id))
            ->assertStatus(200)
            ->assertSee('Indeks Jurnal')
            ->assertSee('Scopus Q1')
            ->assertSee('Internal YARSI');

        // Perbarui nilai custom field
        $this->actingAs($dosenUser)
            ->postJson(route('update.publikasi'), [
                'id' => $publikasi->id,
                'kontributor' => 'Penulis Utama',
                'judul' => 'Riset AI Medis Revisi',
                'jenis' => 'Jurnal Internasional',
                'tingkat_rekognisi' => 'Internasional',
                'penerbit' => 'IEEE',
                'tahun' => 2025,
                'status' => 'Draft',
                'custom_fields_present' => 1,
                'custom_fields' => [
                    'indeks_jurnal' => 'SINTA 1',
                    'skema_pendanaan' => ['Hibah Kemdikbud'],
                ],
            ])
            ->assertStatus(200);

        $values = DynamicFormService::getValuesForEntity($publikasi);
        $this->assertSame('SINTA 1', $values['indeks_jurnal']->displayValue());
        $this->assertSame('Hibah Kemdikbud', $values['skema_pendanaan']->displayValue());

        // Arsipkan custom field indeks_jurnal -> nilai historis tetap bertahan dan tampil di detail
        $indeksField = FormField::where('field_key', 'indeks_jurnal')->firstOrFail();
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->delete(route('super-admin.form-builder.publikasi.fields.archive', $indeksField))
            ->assertRedirect();

        $this->assertSoftDeleted('form_fields', ['id' => $indeksField->id]);
        $this->assertDatabaseHas('dynamic_field_values', [
            'form_field_id' => $indeksField->id,
            'entity_id' => $publikasi->id,
            'value' => 'SINTA 1',
        ]);

        $this->actingAs($dosenUser)
            ->get(route('detail.publikasi', $publikasi->id))
            ->assertStatus(200)
            ->assertSee('Data Historis (Field Arsip)')
            ->assertSee('SINTA 1');
    }

    public function test_legacy_publikasi_remains_editable_even_after_new_required_custom_field_added(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        [$dosenUser, $dosen] = $this->createUserWithRole('dosen.legacy@yarsi.ac.id', 'dosen');

        // Buat data publikasi lama (1 hari yang lalu) sebelum custom field ada
        $legacy = new Publikasi();
        $legacy->dosen_id = $dosen->id;
        $legacy->nama_dosen = $dosen->nama_lengkap;
        $legacy->kontributor = 'Penulis Tunggal';
        $legacy->judul = 'Publikasi Lama 2023';
        $legacy->jenis = 'Jurnal Nasional';
        $legacy->penerbit = 'Universitas YARSI';
        $legacy->tahun = 2023;
        $legacy->status = 'Draft';
        $legacy->created_at = now()->subDay();
        $legacy->updated_at = now()->subDay();
        $legacy->save();

        // Super Admin menambahkan custom field required baru hari ini
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => 'Nomor DOI Wajib',
                'field_key' => 'nomor_doi_wajib',
                'field_type' => 'text',
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        // Data lama tetap dapat dibuka & diedit tanpa terblokir oleh field required baru
        $this->actingAs($dosenUser)
            ->get(route('detail.publikasi', $legacy->id))
            ->assertStatus(200)
            ->assertSee('Publikasi Lama 2023');

        $this->actingAs($dosenUser)
            ->postJson(route('update.publikasi'), [
                'id' => $legacy->id,
                'kontributor' => 'Penulis Tunggal',
                'judul' => 'Publikasi Lama 2023 Diperbarui',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'Universitas YARSI',
                'tahun' => 2023,
                'status' => 'Draft',
            ])
            ->assertStatus(200);

        $this->assertSame('Publikasi Lama 2023 Diperbarui', $legacy->fresh()->judul);
    }

    public function test_form_works_without_custom_fields_and_blocks_dangerous_config_inputs(): void
    {
        $superAdmin = $this->createPrimarySuperAdmin();
        [$dosenUser] = $this->createUserWithRole('dosen.plain@yarsi.ac.id', 'dosen');

        // Form lama tetap berfungsi tanpa custom field
        $this->actingAs($dosenUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis Pertama',
                'judul' => 'Publikasi Standar Tanpa Custom Field',
                'jenis' => 'Konferensi Nasional',
                'tingkat_rekognisi' => 'Nasional',
                'penerbit' => 'APTIKOM',
                'tahun' => 2024,
            ])
            ->assertStatus(200);

        // Konfigurasi berbahaya (XSS / PHP / reserved key / invalid type) ditolak backend
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => '<script>alert(1)</script>',
                'field_key' => 'xss_field',
                'field_type' => 'text',
            ])
            ->assertSessionHasErrors('label');

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => 'Field Sistem Palsu',
                'field_key' => 'dosen_id',
                'field_type' => 'text',
            ])
            ->assertSessionHasErrors('field_key');

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.publikasi.fields.store'), [
                'label' => 'Tipe Tidak Valid',
                'field_key' => 'invalid_type_field',
                'field_type' => 'raw_html',
            ])
            ->assertSessionHasErrors('field_type');
    }

    public function test_tingkat_rekognisi_required_on_create_and_non_legacy_update_while_preserving_legacy_and_verification(): void
    {
        $admin = $this->createPrimarySuperAdmin();
        [$dosenUser, $dosen] = $this->createUserWithRole('dosen.tingkat@yarsi.ac.id', 'dosen');

        // 1. Data baru tanpa tingkat_rekognisi tetap ditolak 422
        $this->actingAs($dosenUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis Pertama',
                'judul' => 'Publikasi Baru Tanpa Tingkat',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'YARSI',
                'tahun' => 2025,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tingkat_rekognisi');

        // 2. Data baru dengan tingkat_rekognisi terisi berhasil 200
        $this->actingAs($dosenUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis Pertama',
                'judul' => 'Publikasi Baru Lengkap',
                'jenis' => 'Jurnal Nasional',
                'tingkat_rekognisi' => 'Nasional',
                'penerbit' => 'YARSI',
                'tahun' => 2025,
            ])
            ->assertStatus(200);

        $filledPub = Publikasi::where('judul', 'Publikasi Baru Lengkap')->firstOrFail();

        // 3. Record yang sudah punya tingkat_rekognisi tetap wajib mengirim tingkat_rekognisi saat update biasa
        $this->actingAs($dosenUser)
            ->postJson(route('update.publikasi'), [
                'id' => $filledPub->id,
                'kontributor' => 'Penulis Pertama',
                'judul' => 'Publikasi Baru Lengkap Edit',
                'jenis' => 'Jurnal Nasional',
                'penerbit' => 'YARSI',
                'tahun' => 2025,
                'status' => 'Draft',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tingkat_rekognisi');

        // 4. Data lama (tingkat_rekognisi = null) bisa diverifikasi Disetujui / Ditolak tanpa mengubah field lain
        $legacyApprove = Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'kontributor' => 'Penulis Tunggal',
            'judul' => 'Legacy Untuk Disetujui',
            'jenis' => 'Jurnal Nasional',
            'penerbit' => 'YARSI',
            'tahun' => 2022,
            'status' => 'Diajukan',
        ]);

        $this->actingAs($admin)
            ->postJson(route('update.publikasi'), [
                'id' => $legacyApprove->id,
                'kontributor' => $legacyApprove->kontributor,
                'judul' => $legacyApprove->judul,
                'jenis' => $legacyApprove->jenis,
                'penerbit' => $legacyApprove->penerbit,
                'tahun' => $legacyApprove->tahun,
                'status' => 'Disetujui',
            ])
            ->assertStatus(200);
        $this->assertSame('Disetujui', $legacyApprove->fresh()->status);

        $legacyReject = Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'kontributor' => 'Penulis Tunggal',
            'judul' => 'Legacy Untuk Ditolak',
            'jenis' => 'Jurnal Nasional',
            'penerbit' => 'YARSI',
            'tahun' => 2022,
            'status' => 'Diajukan',
        ]);

        $this->actingAs($admin)
            ->postJson(route('update.publikasi'), [
                'id' => $legacyReject->id,
                'kontributor' => $legacyReject->kontributor,
                'judul' => $legacyReject->judul,
                'jenis' => $legacyReject->jenis,
                'penerbit' => $legacyReject->penerbit,
                'tahun' => $legacyReject->tahun,
                'status' => 'Ditolak',
                'alasan_penolakan' => 'Bukti dokumen belum lengkap.',
            ])
            ->assertStatus(200);
        $this->assertSame('Ditolak', $legacyReject->fresh()->status);

        // 5. ensureSyncedCoreFields() berulang kali tetap idempoten & tidak membuat duplikasi
        DynamicFormService::ensureSyncedCoreFields('publikasi');
        DynamicFormService::ensureSyncedCoreFields('publikasi');
        $pubDef = \App\Models\FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $this->assertSame(1, FormField::where('form_definition_id', $pubDef->id)->where('field_key', 'tingkat_rekognisi')->count());
        $this->assertSame(1, FormField::where('form_definition_id', $pubDef->id)->where('field_key', 'link_publikasi')->count());
    }

    public function test_super_admin_can_update_core_select_tingkat_rekognisi_options_for_publikasi_and_sertifikasi(): void
    {
        $this->seed(PublikasiFormSeeder::class);
        $superAdmin = $this->createPrimarySuperAdmin();
        [$dosenUser, $dosen] = $this->createUserWithRole('dosen.dynopt@yarsi.ac.id', 'dosen');

        // 1. Publikasi: ambil core field tingkat_rekognisi & ubah opsi lewat Form Builder
        $pubDef = \App\Models\FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $pubTingkat = FormField::where('form_definition_id', $pubDef->id)
            ->where('field_key', 'tingkat_rekognisi')
            ->firstOrFail();

        // Opsi kosong ditolak (validation error, bukan sukses palsu)
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'publikasi', 'formField' => $pubTingkat]), [
                'label' => 'Tingkat Rekognisi',
                'field_type' => 'select',
                'form_section_id' => $pubTingkat->form_section_id,
                'options_text' => "   \n  ",
                'sort_order' => $pubTingkat->sort_order,
                'is_required' => 0,
                'is_visible' => 0,
                'is_active' => 0,
            ])
            ->assertSessionHasErrors('options_text');

        // Opsi berbahaya (HTML/JS) ditolak
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'publikasi', 'formField' => $pubTingkat]), [
                'label' => 'Tingkat Rekognisi',
                'field_type' => 'select',
                'form_section_id' => $pubTingkat->form_section_id,
                'options_text' => "<script>alert(1)</script>\nNasional",
                'sort_order' => $pubTingkat->sort_order,
            ])
            ->assertSessionHasErrors('options_text');

        // Opsi valid tersimpan, tetapi is_locked_required tetap terkunci (required/visible/active = true)
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'publikasi', 'formField' => $pubTingkat]), [
                'label' => 'Tingkat Rekognisi Publikasi',
                'field_type' => 'select',
                'form_section_id' => $pubTingkat->form_section_id,
                'options_text' => "Internasional\nASEAN\nNasional",
                'sort_order' => $pubTingkat->sort_order,
                'is_required' => 0,
                'is_visible' => 0,
                'is_active' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $pubTingkat->refresh();
        $this->assertSame(['Internasional', 'ASEAN', 'Nasional'], $pubTingkat->options);
        $this->assertTrue($pubTingkat->is_core);
        $this->assertTrue($pubTingkat->is_required);
        $this->assertTrue($pubTingkat->is_visible);
        $this->assertTrue($pubTingkat->is_active);

        // Opsi baru muncul di Form Builder & form Publikasi, dan diterima backend
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->assertSee('ASEAN');

        $this->actingAs($dosenUser)
            ->get('/publikasi-dosen')
            ->assertStatus(200)
            ->assertSee('ASEAN');

        $this->actingAs($dosenUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis 1',
                'judul' => 'Artikel Opsi Dinamis ASEAN',
                'jenis' => 'Jurnal Internasional',
                'tingkat_rekognisi' => 'ASEAN',
                'penerbit' => 'YARSI',
                'tahun' => 2025,
            ])
            ->assertStatus(200);

        // Opsi lama yang sudah dihapus ('Lokal') ditolak untuk data baru, tetapi data legacy 'Lokal' tetap dapat diedit
        $this->actingAs($dosenUser)
            ->postJson(route('add.publikasi'), [
                'kontributor' => 'Penulis 1',
                'judul' => 'Artikel Opsi Dihapus',
                'jenis' => 'Jurnal Nasional',
                'tingkat_rekognisi' => 'Lokal',
                'penerbit' => 'YARSI',
                'tahun' => 2025,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tingkat_rekognisi');

        $legacyOldOption = Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'kontributor' => 'Penulis 1',
            'judul' => 'Legacy Opsi Lokal',
            'jenis' => 'Jurnal Nasional',
            'tingkat_rekognisi' => 'Lokal',
            'penerbit' => 'YARSI',
            'tahun' => 2022,
            'status' => 'Draft',
        ]);

        $this->actingAs($dosenUser)
            ->postJson(route('update.publikasi'), [
                'id' => $legacyOldOption->id,
                'kontributor' => 'Penulis 1',
                'judul' => 'Legacy Opsi Lokal Revisi',
                'jenis' => 'Jurnal Nasional',
                'tingkat_rekognisi' => 'Lokal',
                'penerbit' => 'YARSI',
                'tahun' => 2022,
                'status' => 'Draft',
            ])
            ->assertStatus(200);

        // 2. Core field non-select ('judul') tidak terdampak (options tetap null)
        $judulField = FormField::where('form_definition_id', $pubDef->id)
            ->where('field_key', 'judul')
            ->firstOrFail();
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'publikasi', 'formField' => $judulField]), [
                'label' => 'Judul Artikel Publikasi',
                'field_type' => 'textarea',
                'form_section_id' => $judulField->form_section_id,
                'options_text' => "Abaian\nSaja",
                'sort_order' => $judulField->sort_order,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($judulField->fresh()->options);

        // 3. Sertifikasi: Super Admin mengubah opsi tingkat_rekognisi -> langsung digunakan oleh form & backend Sertifikasi
        $this->seed(\Database\Seeders\AllRekognisiFormsSeeder::class);
        $sertDef = \App\Models\FormDefinition::where('slug', 'sertifikasi')->firstOrFail();
        $sertTingkat = FormField::where('form_definition_id', $sertDef->id)
            ->where('field_key', 'tingkat_rekognisi')
            ->firstOrFail();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'sertifikasi', 'formField' => $sertTingkat]), [
                'label' => 'Tingkat Sertifikasi',
                'field_type' => 'select',
                'form_section_id' => $sertTingkat->form_section_id,
                'options_text' => "Global\nNasional",
                'sort_order' => $sertTingkat->sort_order,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(['Global', 'Nasional'], $sertTingkat->fresh()->options);

        $this->actingAs($dosenUser)
            ->postJson(route('add.sertifikasi'), [
                'jenis_sertifikasi' => 'AWS Solutions Architect',
                'no_registrasi_pendidik' => 'REG-GLOB-01',
                'no_sk' => 'SK-GLOB-01',
                'tingkat_rekognisi' => 'Global',
                'tahun_sertifikasi' => 2025,
            ])
            ->assertStatus(200);
    }
}
