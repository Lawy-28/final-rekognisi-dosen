<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminDynamicCategoryBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $admin = User::forceCreate([
            'email' => 'sa.dynbuilder@yarsi.ac.id',
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => true,
        ]);

        return $admin;
    }

    private function actingAsSuperAdmin(User $admin)
    {
        return $this->actingAs($admin)->withSession(['active_mode' => 'super_admin']);
    }

    public function test_super_admin_can_create_edit_reorder_archive_and_reactivate_dynamic_category(): void
    {
        $sa = $this->createSuperAdmin();

        // 1. Halaman daftar jenis rekognisi dinamis dapat dibuka & menampilkan tombol tambah
        $this->actingAsSuperAdmin($sa)
            ->get(route('super-admin.form-builder.categories.index'))
            ->assertStatus(200)
            ->assertSee('+ Tambah Jenis Rekognisi', false)
            ->assertSee('10 Kategori Rekognisi Bawaan', false);

        // 2. Buat kategori dinamis pertama
        $createRes = $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => 'Reviewer Jurnal',
                'slug' => 'reviewer-jurnal',
                'description' => 'Rekognisi sebagai mitra bestari jurnal.',
                'icon' => 'award',
                'accent_color' => '#2A9D8F',
                'sort_order' => 11,
                'show_in_dropdown' => 1,
            ]);

        $createRes->assertRedirect(route('super-admin.form-builder.category', ['category' => 'reviewer-jurnal']));

        $cat1 = FormDefinition::where('slug', 'reviewer-jurnal')->firstOrFail();
        $this->assertFalse($cat1->is_system);
        $this->assertTrue($cat1->is_active);
        $this->assertNull($cat1->archived_at);
        $this->assertSame('award', $cat1->icon);
        $this->assertSame('#2A9D8F', $cat1->accent_color);
        $this->assertSame(11, $cat1->sort_order);
        $this->assertTrue($cat1->show_in_dropdown);

        // 3. Edit metadata kategori
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.categories.update', ['formDefinition' => $cat1]), [
                'name' => 'Reviewer Jurnal Internasional',
                'description' => 'Deskripsi diperbarui.',
                'icon' => 'star',
                'accent_color' => '#0284C7',
                'sort_order' => 12,
                'show_in_dropdown' => 0,
            ])
            ->assertRedirect(route('super-admin.form-builder.categories.index'));

        $cat1->refresh();
        $this->assertSame('Reviewer Jurnal Internasional', $cat1->name);
        $this->assertSame('star', $cat1->icon);
        $this->assertSame('#0284C7', $cat1->accent_color);
        $this->assertSame(12, $cat1->sort_order);
        $this->assertFalse($cat1->show_in_dropdown);

        // 4. Buat kategori kedua & uji reorder kategori dinamis
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => 'Juri Kompetisi',
                'slug' => 'juri-kompetisi',
                'icon' => 'shield',
                'sort_order' => 13,
                'show_in_dropdown' => 1,
            ])
            ->assertRedirect(route('super-admin.form-builder.category', ['category' => 'juri-kompetisi']));

        $cat2 = FormDefinition::where('slug', 'juri-kompetisi')->firstOrFail();

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.reorder'), [
                'category_id' => $cat2->id,
                'direction' => 'up',
            ])
            ->assertRedirect(route('super-admin.form-builder.categories.index'));

        $this->assertLessThan($cat1->fresh()->sort_order, $cat2->fresh()->sort_order);

        // 5. Arsipkan kategori -> tidak aktif, archived_at terisi, konfigurasi utuh
        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.archive', ['formDefinition' => $cat1]))
            ->assertRedirect(route('super-admin.form-builder.categories.index'));

        $cat1->refresh();
        $this->assertTrue($cat1->isArchived());
        $this->assertFalse($cat1->is_active);
        $this->assertFalse($cat1->canAcceptNewSubmissions());

        // 6. Aktifkan kembali kategori
        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.reactivate', ['formDefinition' => $cat1]))
            ->assertRedirect(route('super-admin.form-builder.categories.index'));

        $cat1->refresh();
        $this->assertFalse($cat1->isArchived());
        $this->assertTrue($cat1->is_active);
        $this->assertTrue($cat1->canAcceptNewSubmissions());
    }

    public function test_super_admin_can_manage_sections_fields_options_order_required_and_show_in_table_without_forced_core_fields(): void
    {
        $sa = $this->createSuperAdmin();

        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => 'Editor Buku',
                'slug' => 'editor-buku',
                'icon' => 'book',
            ]);

        $cat = FormDefinition::where('slug', 'editor-buku')->firstOrFail();

        // Tanpa field inti paksaan: awalnya 0 field
        $this->assertSame(0, $cat->fields()->count());

        // 1. Tambah 2 section & reorder section
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.sections.store', ['category' => 'editor-buku']), [
                'title' => 'Identitas Buku',
                'description' => 'Data pokok buku.',
                'sort_order' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.sections.store', ['category' => 'editor-buku']), [
                'title' => 'Detail Penerbitan',
                'sort_order' => 2,
                'is_active' => 1,
            ])->assertRedirect();

        $sec1 = FormSection::where('form_definition_id', $cat->id)->where('title', 'Identitas Buku')->firstOrFail();
        $sec2 = FormSection::where('form_definition_id', $cat->id)->where('title', 'Detail Penerbitan')->firstOrFail();

        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.sections.update', ['category' => 'editor-buku', 'formSection' => $sec1]), [
                'title' => 'Identitas Buku Utama',
                'description' => 'Updated desc',
                'sort_order' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        $this->assertSame('Identitas Buku Utama', $sec1->fresh()->title);

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.sections.reorder', ['category' => 'editor-buku']), [
                'section_id' => $sec2->id,
                'direction' => 'up',
            ])->assertRedirect();

        $this->assertLessThan($sec1->fresh()->sort_order, $sec2->fresh()->sort_order);

        // 2. Tambah field bebas (termasuk key 'judul' & 'tahun' tidak diblokir, opsi select, required/optional, show_in_table)
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.fields.store', ['category' => 'editor-buku']), [
                'label' => 'Judul Buku',
                'field_key' => 'judul',
                'field_type' => 'text',
                'form_section_id' => $sec1->id,
                'placeholder' => 'Masukkan judul buku',
                'help_text' => 'Sesuai sampul buku',
                'sort_order' => 1,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
                'show_in_table' => 1,
            ])->assertRedirect();

        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.fields.store', ['category' => 'editor-buku']), [
                'label' => 'Peran Editor',
                'field_key' => 'peran_editor',
                'field_type' => 'select',
                'form_section_id' => $sec2->id,
                'options_text' => "Ketua Editor\nAnggota Editor",
                'sort_order' => 2,
                'is_required' => 0,
                'is_visible' => 1,
                'is_active' => 1,
                'show_in_table' => 0,
            ])->assertRedirect();

        $f1 = FormField::where('form_definition_id', $cat->id)->where('field_key', 'judul')->firstOrFail();
        $f2 = FormField::where('form_definition_id', $cat->id)->where('field_key', 'peran_editor')->firstOrFail();

        $this->assertTrue($f1->is_required);
        $this->assertTrue($f1->show_in_table);
        $this->assertFalse($f2->is_required);
        $this->assertFalse($f2->show_in_table);
        $this->assertSame(['Ketua Editor', 'Anggota Editor'], $f2->options);

        // 3. Edit field + ubah show_in_table + reorder field
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'editor-buku', 'formField' => $f2]), [
                'label' => 'Peran Penyunting',
                'field_type' => 'radio',
                'form_section_id' => $sec2->id,
                'options_text' => "Ketua\nAnggota\nKontributor",
                'sort_order' => 2,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
                'show_in_table' => 1,
            ])->assertRedirect();

        $f2->refresh();
        $this->assertSame('Peran Penyunting', $f2->label);
        $this->assertSame('radio', $f2->field_type);
        $this->assertTrue($f2->is_required);
        $this->assertTrue($f2->show_in_table);
        $this->assertSame(['Ketua', 'Anggota', 'Kontributor'], $f2->options);

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.fields.reorder', ['category' => 'editor-buku']), [
                'field_id' => $f2->id,
                'direction' => 'up',
            ])->assertRedirect();

        $this->assertLessThan($f1->fresh()->sort_order, $f2->fresh()->sort_order);

        // Schema version bertambah setiap perubahan struktur kategori dinamis
        $this->assertGreaterThan(1, $cat->fresh()->schema_version);

        // Halaman Form Builder kategori dinamis dapat dibuka & menampilkan tombol arsip serta badge Kolom Tabel
        $this->actingAsSuperAdmin($sa)
            ->get(route('super-admin.form-builder.category', ['category' => 'editor-buku']))
            ->assertStatus(200)
            ->assertSee('Editor Buku', false)
            ->assertSee('Kolom Tabel', false)
            ->assertSee('Arsipkan Kategori', false);
    }

    public function test_builtin_system_categories_are_strictly_protected_from_dynamic_category_mutations(): void
    {
        $sa = $this->createSuperAdmin();
        $publikasi = FormDefinition::where('slug', 'publikasi')->firstOrFail();

        // Tidak boleh membuat kategori baru memakai slug kategori bawaan
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => 'Publikasi Palsu',
                'slug' => 'publikasi',
                'icon' => 'book',
            ])
            ->assertSessionHasErrors('slug');

        // 10 kategori bawaan ditolak 403 pada update, archive, reactivate, dan reorder
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.categories.update', ['formDefinition' => $publikasi]), [
                'name' => 'Ubah Publikasi',
                'icon' => 'book',
                'sort_order' => 11,
            ])
            ->assertStatus(403);

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.archive', ['formDefinition' => $publikasi]))
            ->assertStatus(403);

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.reactivate', ['formDefinition' => $publikasi]))
            ->assertStatus(403);

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.reorder'), [
                'category_id' => $publikasi->id,
                'direction' => 'down',
            ])
            ->assertStatus(403);
    }

    public function test_non_super_admin_roles_are_blocked_from_dynamic_category_builder_routes(): void
    {
        $dosen = User::forceCreate([
            'email' => 'dosen.block@yarsi.ac.id',
            'password' => Hash::make('TestPass123!'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $pj = User::forceCreate([
            'email' => 'pj.block@yarsi.ac.id',
            'password' => Hash::make('TestPass123!'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);

        $tendik = User::forceCreate([
            'email' => 'tendik.block@yarsi.ac.id',
            'password' => Hash::make('TestPass123!'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $regularAdmin = User::forceCreate([
            'email' => 'admin.biasa@yarsi.ac.id',
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        foreach ([$dosen, $pj, $tendik, $regularAdmin] as $user) {
            $this->actingAs($user)
                ->get(route('super-admin.form-builder.categories.index'))
                ->assertStatus(403);

            $this->actingAs($user)
                ->post(route('super-admin.form-builder.categories.store'), [
                    'name' => 'Ilegal',
                    'slug' => 'ilegal-' . $user->id,
                    'icon' => 'award',
                ])
                ->assertStatus(403);
        }
    }

    public function test_cross_category_section_and_field_manipulation_is_blocked(): void
    {
        $sa = $this->createSuperAdmin();

        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Kategori Alpha',
            'slug' => 'kategori-alpha',
            'icon' => 'award',
        ]);
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Kategori Beta',
            'slug' => 'kategori-beta',
            'icon' => 'star',
        ]);

        $alpha = FormDefinition::where('slug', 'kategori-alpha')->firstOrFail();

        $secAlpha = FormSection::create([
            'form_definition_id' => $alpha->id,
            'slug' => 'sec-alpha',
            'title' => 'Section Alpha',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $fieldAlpha = FormField::create([
            'form_definition_id' => $alpha->id,
            'form_section_id' => $secAlpha->id,
            'field_key' => 'field_alpha',
            'label' => 'Field Alpha',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        // Coba edit section Alpha lewat URL Beta -> 404
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.sections.update', ['category' => 'kategori-beta', 'formSection' => $secAlpha]), [
                'title' => 'Hijacked',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertStatus(404);

        // Coba reorder section Alpha lewat URL Beta -> 404
        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.sections.reorder', ['category' => 'kategori-beta']), [
                'section_id' => $secAlpha->id,
                'direction' => 'up',
            ])
            ->assertStatus(404);

        // Coba tautkan field baru di Beta ke section milik Alpha -> validation error form_section_id
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.fields.store', ['category' => 'kategori-beta']), [
                'label' => 'Cross Field',
                'field_key' => 'cross_field',
                'field_type' => 'text',
                'form_section_id' => $secAlpha->id,
            ])
            ->assertSessionHasErrors('form_section_id');

        // Coba edit, toggle, dan arsipkan field Alpha lewat URL Beta -> 404
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'kategori-beta', 'formField' => $fieldAlpha]), [
                'label' => 'Hijacked Field',
                'field_type' => 'text',
                'sort_order' => 1,
            ])
            ->assertStatus(404);

        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.fields.toggle', ['category' => 'kategori-beta', 'formField' => $fieldAlpha]))
            ->assertStatus(404);

        $this->actingAsSuperAdmin($sa)
            ->delete(route('super-admin.form-builder.fields.archive', ['category' => 'kategori-beta', 'formField' => $fieldAlpha]))
            ->assertStatus(404);
    }

    public function test_field_with_historical_values_blocks_type_change_via_controller_and_preserves_data_on_archive(): void
    {
        $sa = $this->createSuperAdmin();

        $dosenUser = User::factory()->create(['email' => 'hist.builder@yarsi.ac.id']);
        $dosenUser->role = 'dosen';
        $dosenUser->save();

        $dosen = Dosen::create([
            'user_id' => $dosenUser->id,
            'nama_lengkap' => 'Dr. Historis Builder',
            'nip' => '198812122020011099',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Panelis Nasional',
            'slug' => 'panelis-nasional',
            'icon' => 'award',
        ]);

        $cat = FormDefinition::where('slug', 'panelis-nasional')->firstOrFail();
        $field = FormField::create([
            'form_definition_id' => $cat->id,
            'field_key' => 'nama_acara',
            'label' => 'Nama Acara',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $dosen->nama_lengkap]);
        $submission->form_definition_id = $cat->id;
        $submission->dosen_id = $dosen->id;
        $submission->created_by = $dosenUser->id;
        $submission->save();

        $val = DynamicFieldValue::create([
            'form_field_id' => $field->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => 'Simposium Informatika 2026',
        ]);

        // 1. Coba ubah field_type dari text ke number -> ditolak validation error field_type
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.fields.update', ['category' => 'panelis-nasional', 'formField' => $field]), [
                'label' => 'Nama Acara',
                'field_type' => 'number',
                'sort_order' => 1,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('field_type');

        $this->assertSame('text', $field->fresh()->field_type);

        // 2. Arsipkan field -> nilai historis tetap utuh dan bisa dibaca
        $this->actingAsSuperAdmin($sa)
            ->delete(route('super-admin.form-builder.fields.archive', ['category' => 'panelis-nasional', 'formField' => $field]))
            ->assertRedirect();

        $this->assertSoftDeleted('form_fields', ['id' => $field->id]);
        $this->assertSame('Simposium Informatika 2026', $val->fresh()->displayValue());
    }

    public function test_archived_category_preview_and_management_stay_archived_and_block_reorder_and_new_submissions(): void
    {
        $sa = $this->createSuperAdmin();

        $dosenUser = User::factory()->create(['email' => 'arch.m1@yarsi.ac.id']);
        $dosenUser->role = 'dosen';
        $dosenUser->save();
        $dosen = Dosen::create([
            'user_id' => $dosenUser->id,
            'nama_lengkap' => 'Dr. Uji Arsip M1',
            'nip' => '198901012020011055',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Karya Inovasi',
            'slug' => 'karya-inovasi',
            'icon' => 'star',
        ]);

        $cat = FormDefinition::where('slug', 'karya-inovasi')->firstOrFail();

        // Arsipkan kategori terlebih dahulu
        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.archive', ['formDefinition' => $cat]))
            ->assertRedirect();

        $cat->refresh();
        $this->assertTrue($cat->isArchived());
        $this->assertFalse($cat->is_active);
        $originalSortOrder = $cat->sort_order;

        // M3: Reorder kategori yang diarsipkan WAJIB ditolak (bukan sukses palsu)
        $this->actingAsSuperAdmin($sa)
            ->patch(route('super-admin.form-builder.categories.reorder'), [
                'category_id' => $cat->id,
                'direction' => 'up',
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertSame($originalSortOrder, $cat->fresh()->sort_order);

        // M4 #1 & #2: Kelola section & field pada kategori arsip tanpa mengaktifkan kembali kategori
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.sections.store', ['category' => 'karya-inovasi']), [
                'title' => 'Section Arsip',
                'sort_order' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        $section = FormSection::where('form_definition_id', $cat->id)->firstOrFail();

        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.fields.store', ['category' => 'karya-inovasi']), [
                'label' => 'Nama Inovasi',
                'field_key' => 'nama_inovasi',
                'field_type' => 'text',
                'form_section_id' => $section->id,
                'is_required' => 1,
                'is_visible' => 1,
                'is_active' => 1,
            ])->assertRedirect();

        // Verifikasi kondisi DB: tetap arsip & tidak dapat menerima pengajuan baru
        $cat->refresh();
        $this->assertTrue($cat->isArchived());
        $this->assertFalse($cat->is_active);
        $this->assertFalse($cat->canAcceptNewSubmissions());
        $this->assertDatabaseHas('form_sections', ['id' => $section->id, 'title' => 'Section Arsip']);
        $this->assertDatabaseHas('form_fields', ['form_definition_id' => $cat->id, 'field_key' => 'nama_inovasi']);

        // M1: Halaman Form Builder kategori arsip menampilkan preview section/field + penanda arsip
        $this->actingAsSuperAdmin($sa)
            ->get(route('super-admin.form-builder.category', ['category' => 'karya-inovasi']))
            ->assertStatus(200)
            ->assertSee('Pratinjau Arsip — Nonaktif untuk Pengajuan', false)
            ->assertSee('Section Arsip', false)
            ->assertSee('Nama Inovasi', false);

        // Pastikan pengajuan baru pada kategori arsip tetap ditolak di Model layer
        $blocked = false;
        try {
            $sub = new DynamicRekognisiSubmission(['nama_dosen' => $dosen->nama_lengkap]);
            $sub->form_definition_id = $cat->id;
            $sub->dosen_id = $dosen->id;
            $sub->created_by = $dosenUser->id;
            $sub->save();
        } catch (\LogicException $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked);
        $this->assertSame(0, DynamicRekognisiSubmission::where('form_definition_id', $cat->id)->count());
    }

    public function test_category_security_validation_blocks_xss_invalid_icon_and_invalid_color_on_create_and_update(): void
    {
        $sa = $this->createSuperAdmin();

        // Create: XSS pada nama -> ditolak & tidak tersimpan
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => '<script>alert(1)</script>',
                'slug' => 'xss-cat',
                'icon' => 'award',
            ])
            ->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('form_definitions', ['slug' => 'xss-cat']);

        // Create: ikon di luar whitelist -> ditolak
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => 'Ikon Palsu',
                'slug' => 'ikon-palsu',
                'icon' => 'evil-svg-icon',
            ])
            ->assertSessionHasErrors('icon');
        $this->assertDatabaseMissing('form_definitions', ['slug' => 'ikon-palsu']);

        // Create: warna hex invalid -> ditolak
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.categories.store'), [
                'name' => 'Warna Palsu',
                'slug' => 'warna-palsu',
                'icon' => 'award',
                'accent_color' => 'red;background:url(x)',
            ])
            ->assertSessionHasErrors('accent_color');
        $this->assertDatabaseMissing('form_definitions', ['slug' => 'warna-palsu']);

        // Buat kategori sah lalu uji penolakan pada updateCategory
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Kategori Aman',
            'slug' => 'kategori-aman',
            'icon' => 'award',
            'accent_color' => '#006A71',
        ]);
        $cat = FormDefinition::where('slug', 'kategori-aman')->firstOrFail();

        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.categories.update', ['formDefinition' => $cat]), [
                'name' => 'Kategori Aman',
                'description' => 'javascript:alert(1)',
                'icon' => 'award',
                'accent_color' => '#006A71',
                'sort_order' => 11,
            ])
            ->assertSessionHasErrors('name');

        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.categories.update', ['formDefinition' => $cat]), [
                'name' => 'Kategori Aman',
                'icon' => 'not-in-whitelist',
                'accent_color' => 'invalid-color',
                'sort_order' => 11,
            ])
            ->assertSessionHasErrors(['icon', 'accent_color']);

        // Pastikan DB tidak berubah
        $cat->refresh();
        $this->assertSame('Kategori Aman', $cat->name);
        $this->assertSame('award', $cat->icon);
        $this->assertSame('#006A71', $cat->accent_color);
    }

    public function test_all_8_field_types_supported_and_empty_options_rejected_for_option_based_types(): void
    {
        $sa = $this->createSuperAdmin();

        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Semua Tipe Field',
            'slug' => 'semua-tipe-field',
            'icon' => 'clipboard',
        ]);
        $cat = FormDefinition::where('slug', 'semua-tipe-field')->firstOrFail();

        $scalarTypes = ['text', 'textarea', 'number', 'date', 'url'];
        foreach ($scalarTypes as $idx => $type) {
            $this->actingAsSuperAdmin($sa)
                ->post(route('super-admin.form-builder.fields.store', ['category' => 'semua-tipe-field']), [
                    'label' => 'Field ' . ucfirst($type),
                    'field_key' => 'field_' . $type,
                    'field_type' => $type,
                    'sort_order' => $idx + 1,
                    'is_required' => 0,
                    'is_visible' => 1,
                    'is_active' => 1,
                ])->assertRedirect();

            $this->assertDatabaseHas('form_fields', [
                'form_definition_id' => $cat->id,
                'field_key' => 'field_' . $type,
                'field_type' => $type,
            ]);
        }

        $optionTypes = ['select', 'radio', 'checkbox'];
        foreach ($optionTypes as $idx => $type) {
            // Opsi kosong WAJIB ditolak
            $this->actingAsSuperAdmin($sa)
                ->post(route('super-admin.form-builder.fields.store', ['category' => 'semua-tipe-field']), [
                    'label' => 'Kosong ' . ucfirst($type),
                    'field_key' => 'kosong_' . $type,
                    'field_type' => $type,
                    'options_text' => '   ',
                ])
                ->assertSessionHasErrors('options_text');
            $this->assertDatabaseMissing('form_fields', ['field_key' => 'kosong_' . $type]);

            // Opsi valid diterima & tersimpan
            $this->actingAsSuperAdmin($sa)
                ->post(route('super-admin.form-builder.fields.store', ['category' => 'semua-tipe-field']), [
                    'label' => 'Valid ' . ucfirst($type),
                    'field_key' => 'valid_' . $type,
                    'field_type' => $type,
                    'options_text' => "Opsi A\nOpsi B",
                    'sort_order' => 10 + $idx,
                ])->assertRedirect();

            $saved = FormField::where('form_definition_id', $cat->id)->where('field_key', 'valid_' . $type)->firstOrFail();
            $this->assertSame(['Opsi A', 'Opsi B'], $saved->options);
        }
    }

    public function test_cross_category_restore_field_blocked_and_edit_category_button_only_on_dynamic_builder(): void
    {
        $sa = $this->createSuperAdmin();

        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Restore Alpha',
            'slug' => 'restore-alpha',
            'icon' => 'award',
        ]);
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.form-builder.categories.store'), [
            'name' => 'Restore Beta',
            'slug' => 'restore-beta',
            'icon' => 'star',
        ]);

        $alpha = FormDefinition::where('slug', 'restore-alpha')->firstOrFail();
        $fieldAlpha = FormField::create([
            'form_definition_id' => $alpha->id,
            'field_key' => 'arsip_alpha',
            'label' => 'Arsip Alpha',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => false,
        ]);
        $fieldAlpha->delete();

        // Coba restore field arsip Alpha lewat URL Beta -> 404 & tetap soft-deleted di DB
        $this->actingAsSuperAdmin($sa)
            ->post(route('super-admin.form-builder.fields.restore', ['category' => 'restore-beta', 'id' => $fieldAlpha->id]))
            ->assertStatus(404);

        $this->assertSoftDeleted('form_fields', ['id' => $fieldAlpha->id]);

        // L1: Tombol Edit Kategori tampil di halaman builder kategori dinamis, TIDAK tampil di kategori bawaan (publikasi)
        $this->actingAsSuperAdmin($sa)
            ->get(route('super-admin.form-builder.category', ['category' => 'restore-alpha']))
            ->assertStatus(200)
            ->assertSee('id="btnEditDynamicCategoryMeta"', false)
            ->assertSee('Edit Kategori', false);

        $this->actingAsSuperAdmin($sa)
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->assertDontSee('id="btnEditDynamicCategoryMeta"', false);

        // Update metadata dengan redirect_to=builder kembali ke builder kategori tersebut
        $this->actingAsSuperAdmin($sa)
            ->put(route('super-admin.form-builder.categories.update', ['formDefinition' => $alpha]), [
                'name' => 'Restore Alpha Updated',
                'description' => 'Updated via builder',
                'icon' => 'book',
                'accent_color' => '#10B981',
                'sort_order' => 15,
                'show_in_dropdown' => 1,
                'redirect_to' => 'builder',
            ])
            ->assertRedirect(route('super-admin.form-builder.category', ['category' => 'restore-alpha']));

        $this->assertDatabaseHas('form_definitions', [
            'id' => $alpha->id,
            'name' => 'Restore Alpha Updated',
            'icon' => 'book',
            'accent_color' => '#10B981',
        ]);
    }
}
