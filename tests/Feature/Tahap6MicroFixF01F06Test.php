<?php

namespace Tests\Feature;

use App\Exports\RekognisiDosenExport;
use App\Models\Dosen;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Rekognisi;
use App\Models\User;
use App\Services\DynamicRekognisiSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Tahap6MicroFixF01F06Test extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, ?string $email = null): User
    {
        $suffix = uniqid();

        return User::forceCreate([
            'email' => $email ?? "{$role}-{$suffix}@yarsi.ac.id",
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    private function createDosenUser(string $nama = 'Dosen Uji'): array
    {
        $user = $this->createUser('dosen');
        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'program_studi' => 'Teknik Informatika',
            'fakultas' => 'Teknologi Informasi',
            'status_kepegawaian' => 'Aktif',
        ]);

        return [$user, $dosen];
    }

    private function createDynamicCategory(string $name, string $slug, bool $showInDropdown = true, bool $isActive = true, bool $archived = false): array
    {
        $def = FormDefinition::forceCreate([
            'category' => $slug,
            'name' => $name,
            'slug' => $slug,
            'description' => 'Deskripsi ' . $name,
            'icon' => 'fa-solid fa-star',
            'is_system' => false,
            'is_active' => $isActive,
            'archived_at' => $archived ? now() : null,
            'show_in_dropdown' => $showInDropdown,
            'sort_order' => 10,
            'schema_version' => 1,
        ]);

        $section = FormSection::create([
            'form_definition_id' => $def->id,
            'title' => 'Informasi Utama',
            'slug' => 'informasi-utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return [$def, $section];
    }

    public function test_f02_hub_export_filters_jenis_tingkat_combinations_and_empty(): void
    {
        $admin = $this->createUser('admin');
        [, $dosen] = $this->createDosenUser('Dr. Export F02');

        Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Keynote Speaker A',
            'tahun' => 2025,
            'penyelenggara' => 'IEEE',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'bentuk_rekognisi' => 'Panelis Wilayah B',
            'tahun' => 2024,
            'penyelenggara' => 'LLDIKTI',
            'tingkat' => 'Wilayah',
            'status' => 'Draft',
        ]);

        [$dynDef, $sec] = $this->createDynamicCategory('Lomba Inovasi', 'lomba-inovasi');
        $titleField = FormField::create([
            'form_definition_id' => $dynDef->id,
            'form_section_id' => $sec->id,
            'field_key' => 'judul',
            'label' => 'Judul',
            'field_type' => 'text',
            'is_required' => true,
            'is_active' => true,
            'show_in_table' => true,
            'sort_order' => 1,
        ]);

        DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $dynDef->id,
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'created_by' => $admin->id,
            'status' => DynamicRekognisiSubmission::STATUS_DISETUJUI,
            'summary_title' => 'Juara 1 AI',
            'event_year' => 2025,
            'schema_version' => 1,
            'schema_snapshot' => $dynDef->buildSchemaSnapshot(),
        ]);

        $this->actingAs($admin);

        // 1. Filter kosong -> semua 3 baris muncul
        $this->app->instance('request', Request::create('/download-rekognisi-hub', 'GET', []));
        $all = (new RekognisiDosenExport())->collection();
        $this->assertCount(3, $all);

        // 2. Filter jenis Legacy -> hanya 2 baris Rekognisi
        $this->app->instance('request', Request::create('/download-rekognisi-hub', 'GET', ['jenis' => 'Rekognisi']));
        $legacyOnly = (new RekognisiDosenExport())->collection();
        $this->assertCount(2, $legacyOnly);
        $this->assertTrue($legacyOnly->every(fn ($r) => $r->kategori === 'Rekognisi'));

        // 3. Filter jenis Dynamic -> hanya 1 baris Lomba Inovasi
        $this->app->instance('request', Request::create('/download-rekognisi-hub', 'GET', ['jenis' => 'Lomba Inovasi']));
        $dynamicOnly = (new RekognisiDosenExport())->collection();
        $this->assertCount(1, $dynamicOnly);
        $this->assertSame('Lomba Inovasi', $dynamicOnly->first()->kategori);

        // 4. Filter tingkat Internasional -> hanya Legacy Internasional (Dynamic tanpa tingkat TIDAK ikut)
        $this->app->instance('request', Request::create('/download-rekognisi-hub', 'GET', ['tingkat' => 'Internasional']));
        $intlOnly = (new RekognisiDosenExport())->collection();
        $this->assertCount(1, $intlOnly);
        $this->assertSame('Keynote Speaker A', $intlOnly->first()->bentuk_rekognisi);

        // 5. Filter tingkat Regional -> mencakup Wilayah Legacy, tidak mencakup Dynamic
        $this->app->instance('request', Request::create('/download-rekognisi-hub', 'GET', ['tingkat' => 'Regional']));
        $regionalOnly = (new RekognisiDosenExport())->collection();
        $this->assertCount(1, $regionalOnly);
        $this->assertSame('Panelis Wilayah B', $regionalOnly->first()->bentuk_rekognisi);

        // 6. Kombinasi jenis + tingkat + status + tahun
        $this->app->instance('request', Request::create('/download-rekognisi-hub', 'GET', [
            'jenis' => 'Rekognisi',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
            'tahun' => '2025',
        ]));
        $combo = (new RekognisiDosenExport())->collection();
        $this->assertCount(1, $combo);
        $this->assertSame('Keynote Speaker A', $combo->first()->bentuk_rekognisi);

        // 7. Pastikan Hub view memuat sync untuk filterJenisRekognisiHub & filterLevelRekognisiHub
        $hubRes = $this->get(route('rekognisi.dosen.hub'));
        $hubRes->assertOk();
        $hubRes->assertSee('filterJenisRekognisiHub', false);
        $hubRes->assertSee('filterLevelRekognisiHub', false);
        $hubRes->assertSee("url.searchParams.set('jenis', jenis)", false);
        $hubRes->assertSee("url.searchParams.set('tingkat', tingkat)", false);
    }

    public function test_f03_post_snapshot_file_field_renders_on_readonly_detail_and_enforces_auth(): void
    {
        Storage::fake('local');

        [$owner, $ownerDosen] = $this->createDosenUser('Dosen Pemilik F03');
        [$otherDosenUser] = $this->createDosenUser('Dosen Lain F03');

        [$def, $sec] = $this->createDynamicCategory('Penghargaan Khusus', 'penghargaan-khusus');
        FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'judul',
            'label' => 'Judul',
            'field_type' => 'text',
            'is_required' => true,
            'is_active' => true,
            'show_in_table' => true,
            'sort_order' => 1,
        ]);

        // Submission dibuat SEBELUM field file ditambahkan
        $submission = DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $def->id,
            'dosen_id' => $ownerDosen->id,
            'nama_dosen' => $ownerDosen->nama_lengkap,
            'created_by' => $owner->id,
            'status' => DynamicRekognisiSubmission::STATUS_DRAFT,
            'summary_title' => 'Pengajuan Lama',
            'schema_version' => 1,
            'schema_snapshot' => $def->buildSchemaSnapshot(),
        ]);

        // Tambahkan 2 field file baru SETELAH submission dibuat
        $newFileFieldWithUpload = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'sertifikat_tambahan',
            'label' => 'Sertifikat Tambahan',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf'],
                'max_size_mb' => 5,
                'max_files' => 2,
            ],
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $newFileFieldEmpty = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dokumen_kosong',
            'label' => 'Dokumen Kosong',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf'],
                'max_size_mb' => 5,
                'max_files' => 1,
            ],
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        // Unggah 1 file ke field baru + 1 file general evidence (form_field_id = null)
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        Storage::disk('local')->put('dynamic-rekognisi/field/cert-f03.pdf', $pdfBytes);
        Storage::disk('local')->put('dynamic-rekognisi/evidence/ev-f03.pdf', $pdfBytes);

        DynamicRekognisiFile::forceCreate([
            'submission_id' => $submission->id,
            'form_field_id' => $newFileFieldWithUpload->id,
            'nama_file' => 'sertifikat-f03.pdf',
            'file_path' => 'dynamic-rekognisi/field/cert-f03.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size' => strlen($pdfBytes),
            'uploaded_by' => $owner->id,
        ]);

        DynamicRekognisiFile::forceCreate([
            'submission_id' => $submission->id,
            'form_field_id' => null,
            'nama_file' => 'bukti-umum-f03.pdf',
            'file_path' => 'dynamic-rekognisi/evidence/ev-f03.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size' => strlen($pdfBytes),
            'uploaded_by' => $owner->id,
        ]);

        // Pemilik membuka detail: field file baru dengan file tampil, field kosong tidak tampil sebagai extra item
        $service = app(DynamicRekognisiSubmissionService::class);
        $detail = $service->buildDetailStructureFromSnapshot($submission->fresh(), $def->fresh());
        $allItems = collect($detail['groups'])->flatMap(fn ($g) => $g['items']);

        $uploadedItem = $allItems->firstWhere('field_key', 'sertifikat_tambahan');
        $this->assertNotNull($uploadedItem);
        $this->assertSame('file', $uploadedItem['field_type']);
        $this->assertCount(1, $uploadedItem['files']);
        $this->assertSame('sertifikat-f03.pdf', $uploadedItem['files'][0]['nama_file']);

        // Field baru tanpa file tidak dimasukkan ke extra items
        $this->assertNull($allItems->firstWhere('field_key', 'dokumen_kosong'));

        // Render halaman detail untuk pemilik
        $res = $this->actingAs($owner)->get(route('dynamic-rekognisi.show', [$def->slug, $submission->id]));
        $res->assertOk();
        $res->assertSee('Sertifikat Tambahan');
        $res->assertSee('sertifikat-f03.pdf');

        // Dosen lain tidak berwenang tetap ditolak 403
        $this->actingAs($otherDosenUser)
            ->get(route('dynamic-rekognisi.show', [$def->slug, $submission->id]))
            ->assertForbidden();
    }

    public function test_f04_edit_old_input_preserves_cleared_text_unchecked_checkbox_and_delete_file_checks(): void
    {
        Storage::fake('local');

        [$owner, $ownerDosen] = $this->createDosenUser('Dosen Edit F04');
        [$def, $sec] = $this->createDynamicCategory('Karya F04', 'karya-f04');

        $reqField = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'judul_wajib',
            'label' => 'Judul Wajib',
            'field_type' => 'text',
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $optText = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'catatan_opsional',
            'label' => 'Catatan Opsional',
            'field_type' => 'text',
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $optCheck = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'tag_pilihan',
            'label' => 'Tag Pilihan',
            'field_type' => 'checkbox',
            'options' => ['AI', 'Cloud'],
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $fileField = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'lampiran_f04',
            'label' => 'Lampiran F04',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf'],
                'max_size_mb' => 5,
                'max_files' => 2,
            ],
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 4,
        ]);

        $submission = DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $def->id,
            'dosen_id' => $ownerDosen->id,
            'nama_dosen' => $ownerDosen->nama_lengkap,
            'created_by' => $owner->id,
            'status' => DynamicRekognisiSubmission::STATUS_DRAFT,
            'summary_title' => 'Judul Awal',
            'schema_version' => 1,
            'schema_snapshot' => $def->buildSchemaSnapshot(),
        ]);

        $submission->fieldValues()->create([
            'form_field_id' => $reqField->id,
            'field_key' => 'judul_wajib',
            'value' => 'Judul Awal',
        ]);
        $submission->fieldValues()->create([
            'form_field_id' => $optText->id,
            'field_key' => 'catatan_opsional',
            'value' => 'Catatan Lama Yang Harus Bisa Dikosongkan',
        ]);
        $submission->fieldValues()->create([
            'form_field_id' => $optCheck->id,
            'field_key' => 'tag_pilihan',
            'value' => json_encode(['AI']),
        ]);

        $pdfBytes = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        Storage::disk('local')->put('dynamic-rekognisi/field/f04.pdf', $pdfBytes);
        $fileRecord = DynamicRekognisiFile::forceCreate([
            'submission_id' => $submission->id,
            'form_field_id' => $fileField->id,
            'nama_file' => 'dokumen-f04.pdf',
            'file_path' => 'dynamic-rekognisi/field/f04.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size' => strlen($pdfBytes),
            'uploaded_by' => $owner->id,
        ]);

        // 1. Tanpa old input: GET edit menampilkan nilai tersimpan
        $getEdit = $this->actingAs($owner)->get(route('dynamic-rekognisi.edit', [$def->slug, $submission->id]));
        $getEdit->assertOk();
        $getEdit->assertSee('value="Catatan Lama Yang Harus Bisa Dikosongkan"', false);

        // 2. Submit PUT yang gagal validasi (judul_wajib dikosongkan), sementara catatan_opsional dikosongkan,
        //    tag_pilihan seluruhnya di-uncheck, dan delete_custom_field_files dicentang.
        $putRes = $this->actingAs($owner)
            ->from(route('dynamic-rekognisi.edit', [$def->slug, $submission->id]))
            ->put(route('dynamic-rekognisi.update', [$def->slug, $submission->id]), [
                'custom_fields' => [
                    'judul_wajib' => '',
                    'catatan_opsional' => '',
                ],
                'delete_custom_field_files' => [
                    'lampiran_f04' => [$fileRecord->id],
                ],
            ]);

        $putRes->assertRedirect(route('dynamic-rekognisi.edit', [$def->slug, $submission->id]));
        $putRes->assertSessionHasErrors('custom_fields.judul_wajib');

        $afterFail = $this->actingAs($owner)->get(route('dynamic-rekognisi.edit', [$def->slug, $submission->id]));
        $afterFail->assertOk();
        // Catatan opsional tidak boleh kembali ke nilai lama
        $afterFail->assertDontSee('value="Catatan Lama Yang Harus Bisa Dikosongkan"', false);
        // Checkbox delete_custom_field_files tetap tercentang
        $afterFail->assertSee('name="delete_custom_field_files[lampiran_f04][]" value="' . $fileRecord->id . '"', false);
        $this->assertMatchesRegularExpression(
            '/name="delete_custom_field_files\[lampiran_f04\]\[\]" value="' . $fileRecord->id . '"\s+checked/s',
            $afterFail->getContent()
        );
    }

    public function test_f05_tendik_shortcut_ubah_renders_on_draft_and_ditolak_and_blocks_resubmit(): void
    {
        $tendik = $this->createUser('tendik');
        [, $dosen] = $this->createDosenUser('Dosen Tendik F05');
        [$def, $sec] = $this->createDynamicCategory('Seminar F05', 'seminar-f05');

        FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec->id,
            'field_key' => 'judul',
            'label' => 'Judul',
            'field_type' => 'text',
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $makeSub = function (string $status) use ($def, $dosen, $tendik) {
            return DynamicRekognisiSubmission::forceCreate([
                'form_definition_id' => $def->id,
                'dosen_id' => $dosen->id,
                'nama_dosen' => $dosen->nama_lengkap,
                'created_by' => $tendik->id,
                'status' => $status,
                'summary_title' => 'Sub ' . $status,
                'schema_version' => 1,
                'schema_snapshot' => $def->buildSchemaSnapshot(),
            ]);
        };

        $draft = $makeSub(DynamicRekognisiSubmission::STATUS_DRAFT);
        $ditolak = $makeSub(DynamicRekognisiSubmission::STATUS_DITOLAK);
        $diajukan = $makeSub(DynamicRekognisiSubmission::STATUS_DIAJUKAN);
        $disetujui = $makeSub(DynamicRekognisiSubmission::STATUS_DISETUJUI);

        // Draft: Edit + Ubah shortcut + Ajukan
        $resDraft = $this->actingAs($tendik)->get(route('dynamic-rekognisi.show', [$def->slug, $draft->id]));
        $resDraft->assertOk();
        $resDraft->assertSee('id="btnUbahDynamicShortcut"', false);
        $resDraft->assertSee('id="btnDynamicWorkflowSubmit"', false);

        // Ditolak: Edit + Ubah shortcut (disabled), TANPA Ajukan/Ajukan Ulang
        $resDitolak = $this->actingAs($tendik)->get(route('dynamic-rekognisi.show', [$def->slug, $ditolak->id]));
        $resDitolak->assertOk();
        $resDitolak->assertSee('id="btnUbahDynamicShortcut"', false);
        $resDitolak->assertDontSee('id="btnDynamicWorkflowSubmit"', false);
        $resDitolak->assertDontSee('id="btnDynamicWorkflowResubmit"', false);

        // Backend tetap menolak Tendik mengajukan ulang Ditolak (403)
        $this->actingAs($tendik)
            ->postJson(route('dynamic-rekognisi.submit', [$def->slug, $ditolak->id]))
            ->assertForbidden();

        // Diajukan: tanpa Ubah shortcut & tanpa Ajukan
        $resDiajukan = $this->actingAs($tendik)->get(route('dynamic-rekognisi.show', [$def->slug, $diajukan->id]));
        $resDiajukan->assertOk();
        $resDiajukan->assertDontSee('id="btnUbahDynamicShortcut"', false);
        $resDiajukan->assertDontSee('id="btnDynamicWorkflowSubmit"', false);

        // Disetujui: tanpa Ubah shortcut & tanpa Ajukan
        $resDisetujui = $this->actingAs($tendik)->get(route('dynamic-rekognisi.show', [$def->slug, $disetujui->id]));
        $resDisetujui->assertOk();
        $resDisetujui->assertDontSee('id="btnUbahDynamicShortcut"', false);
        $resDisetujui->assertDontSee('id="btnDynamicWorkflowSubmit"', false);
    }

    public function test_f06_hub_filter_includes_hidden_dropdown_active_category_with_submissions_and_excludes_archived(): void
    {
        $admin = $this->createUser('admin');
        [, $dosen] = $this->createDosenUser('Dosen Hub F06');

        [$visibleCat] = $this->createDynamicCategory('Kategori Tampil', 'kategori-tampil', true, true, false);
        [$hiddenActiveCat] = $this->createDynamicCategory('Kategori Tersembunyi Aktif', 'kategori-tersembunyi-aktif', false, true, false);
        [$archivedCat] = $this->createDynamicCategory('Kategori Arsip F06', 'kategori-arsip-f06', false, true, false);

        DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $hiddenActiveCat->id,
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'created_by' => $admin->id,
            'status' => DynamicRekognisiSubmission::STATUS_DISETUJUI,
            'summary_title' => 'Data Kategori Tersembunyi',
            'event_year' => 2025,
            'schema_version' => 1,
            'schema_snapshot' => $hiddenActiveCat->buildSchemaSnapshot(),
        ]);

        DynamicRekognisiSubmission::forceCreate([
            'form_definition_id' => $archivedCat->id,
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'created_by' => $admin->id,
            'status' => DynamicRekognisiSubmission::STATUS_DISETUJUI,
            'summary_title' => 'Data Kategori Arsip',
            'event_year' => 2025,
            'schema_version' => 1,
            'schema_snapshot' => $archivedCat->buildSchemaSnapshot(),
        ]);

        $archivedCat->forceFill(['is_active' => false, 'archived_at' => now()])->save();

        $res = $this->actingAs($admin)->get(route('rekognisi.dosen.hub'));
        $res->assertOk();
        $html = $res->getContent();

        // Filter Jenis Rekognisi Hub memuat Kategori Tampil & Kategori Tersembunyi Aktif (tepat 1 kali), tanpa Kategori Arsip
        $this->assertSame(1, substr_count($html, '<option value="Kategori Tampil" data-has-level="0">Kategori Tampil</option>'));
        $this->assertSame(1, substr_count($html, '<option value="Kategori Tersembunyi Aktif" data-has-level="0">Kategori Tersembunyi Aktif</option>'));
        $this->assertStringNotContainsString('Kategori Arsip F06', $html);

        // Dropdown tambah (+ Rekognisi Dosen) tetap hanya memuat kategori dengan show_in_dropdown = true
        $this->assertStringContainsString('href="' . route('dynamic-rekognisi.index', $visibleCat->slug) . '"', $html);
        $this->assertStringNotContainsString('href="' . route('dynamic-rekognisi.index', $hiddenActiveCat->slug) . '"', $html);
    }
}
