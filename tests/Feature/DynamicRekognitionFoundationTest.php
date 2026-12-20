<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Rekognisi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class DynamicRekognitionFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function createTestDosen(string $email, string $name, string $nip): array
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role = 'dosen';
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $name,
            'nip' => $nip,
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        return [$user, $dosen];
    }

    private function createDynamicCategory(string $slug = 'reviewer-jurnal'): FormDefinition
    {
        return FormDefinition::create([
            'slug' => $slug,
            'name' => 'Reviewer Jurnal',
            'category' => $slug,
            'description' => 'Rekognisi sebagai mitra bestari jurnal.',
            'icon' => 'award',
            'accent_color' => '#2A9D8F',
            'display_meta' => ['badge_style' => 'soft'],
            'sort_order' => 11,
            'show_in_dropdown' => true,
        ]);
    }

    public function test_migrations_support_clean_rollback_and_re_migrate(): void
    {
        $this->assertTrue(Schema::hasTable('dynamic_rekognisi_submissions'));
        $this->assertTrue(Schema::hasTable('dynamic_rekognisi_files'));
        $this->assertTrue(Schema::hasTable('dynamic_rekognisi_collaborators'));
        $this->assertTrue(Schema::hasTable('dynamic_rekognisi_comments'));
        $this->assertTrue(Schema::hasColumns('form_definitions', [
            'is_system',
            'icon',
            'accent_color',
            'display_meta',
            'sort_order',
            'show_in_dropdown',
            'schema_version',
            'archived_at',
        ]));
        $this->assertTrue(Schema::hasColumn('form_fields', 'show_in_table'));

        Artisan::call('migrate:rollback', [
            '--path' => [
                'database/migrations/2026_12_12_000001_extend_form_definitions_and_fields_for_dynamic_categories.php',
                'database/migrations/2026_12_12_000002_create_dynamic_rekognisi_tables.php',
            ],
        ]);

        $this->assertFalse(Schema::hasTable('dynamic_rekognisi_submissions'));
        $this->assertFalse(Schema::hasTable('dynamic_rekognisi_files'));
        $this->assertFalse(Schema::hasTable('dynamic_rekognisi_collaborators'));
        $this->assertFalse(Schema::hasTable('dynamic_rekognisi_comments'));
        $this->assertFalse(Schema::hasColumn('form_definitions', 'archived_at'));
        $this->assertFalse(Schema::hasColumn('form_fields', 'show_in_table'));

        Artisan::call('migrate');

        $this->assertTrue(Schema::hasTable('dynamic_rekognisi_submissions'));
        $this->assertTrue(Schema::hasColumn('form_definitions', 'archived_at'));
        $this->assertTrue(Schema::hasColumn('form_fields', 'show_in_table'));
    }

    public function test_ten_builtin_categories_are_marked_system_and_separate_from_dynamic_categories(): void
    {
        $systemSlugs = FormDefinition::system()->ordered()->pluck('slug')->all();

        $this->assertCount(10, $systemSlugs);
        $this->assertSame([
            'rekognisi',
            'rekognisi_lainnya',
            'visiting_lectures',
            'penghargaan',
            'sertifikasi',
            'publikasi',
            'hki',
            'penelitian',
            'pengabdian',
            'anggota_profesi',
        ], $systemSlugs);

        $dynamic = $this->createDynamicCategory()->fresh();
        $this->assertFalse($dynamic->is_system);
        $this->assertSame(1, $dynamic->schema_version);
        $this->assertSame([$dynamic->slug], FormDefinition::dynamic()->pluck('slug')->all());
    }

    public function test_model_relations_dynamic_values_optional_required_and_nullable_event_year(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('owner.dyn@yarsi.ac.id', 'Dr. Pemilik Dinamis', '198801012020011001');
        [$collabUser, $collabDosen] = $this->createTestDosen('collab.dyn@yarsi.ac.id', 'Dr. Kolaborator Dinamis', '198902022020011002');

        $definition = $this->createDynamicCategory('narasi-bebas');

        $section = FormSection::create([
            'form_definition_id' => $definition->id,
            'slug' => 'bagian-utama',
            'title' => 'Bagian Utama',
            'description' => 'Section tanpa field judul/tahun/tingkat paksaan.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $requiredField = FormField::create([
            'form_definition_id' => $definition->id,
            'form_section_id' => $section->id,
            'field_key' => 'nama_mitra',
            'label' => 'Nama Mitra',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => true,
        ]);

        $optionalCheckboxField = FormField::create([
            'form_definition_id' => $definition->id,
            'form_section_id' => $section->id,
            'field_key' => 'cakupan_peran',
            'label' => 'Cakupan Peran',
            'field_type' => 'checkbox',
            'options' => ['Reviewer', 'Editor', 'Panelis'],
            'sort_order' => 2,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => false,
        ]);

        // Pengajuan tanpa field tahun/tanggal -> event_year HARUS tetap NULL (tidak diisi created_at->year)
        $submission = new DynamicRekognisiSubmission([
            'nama_dosen' => $ownerDosen->nama_lengkap,
            'event_year' => null,
            'summary_title' => 'IEEE Access',
        ]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->status = DynamicRekognisiSubmission::STATUS_DRAFT;
        $submission->search_text = 'Dr. Pemilik Dinamis IEEE Access Reviewer Editor';
        $submission->save();

        DynamicFieldValue::create([
            'form_field_id' => $requiredField->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => 'IEEE Access',
        ]);

        DynamicFieldValue::create([
            'form_field_id' => $optionalCheckboxField->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => json_encode(['Reviewer', 'Editor']),
        ]);

        $file = new DynamicRekognisiFile([
            'nama_file' => 'surat-tugas.pdf',
            'file_path' => 'dynamic-rekognisi/1/surat-tugas.pdf',
            'mime_type' => 'application/pdf',
            'size' => 102400,
        ]);
        $file->submission_id = $submission->id;
        $file->form_field_id = null;
        $file->uploaded_by = $ownerUser->id;
        $file->save();

        $collab = new DynamicRekognisiCollaborator();
        $collab->submission_id = $submission->id;
        $collab->user_id = $collabUser->id;
        $collab->dosen_id = $collabDosen->id;
        $collab->added_by = $ownerUser->id;
        $collab->save();

        $comment = new DynamicRekognisiComment([
            'nama_lengkap' => 'Penanggung Jawab TI',
            'komentar' => 'Mohon lengkapi bukti surat tugas.',
        ]);
        $comment->submission_id = $submission->id;
        $comment->user_id = $ownerUser->id;
        $comment->comment_type = DynamicRekognisiComment::TYPE_REJECTION_REASON;
        $comment->is_alasan_penolakan = true;
        $comment->save();

        $fresh = DynamicRekognisiSubmission::with([
            'formDefinition.sections.fields',
            'dosen',
            'creator',
            'fieldValues.field',
            'files.uploader',
            'collaborators.user',
            'collaboratorUsers',
            'collaboratorDosens',
            'comments.user',
        ])->findOrFail($submission->id);

        $this->assertNull($fresh->event_year);
        $this->assertFalse($definition->hasTemporalField());
        $this->assertSame($definition->id, $fresh->formDefinition->id);
        $this->assertSame($ownerDosen->id, $fresh->dosen->id);
        $this->assertSame($ownerUser->id, $fresh->creator->id);
        $this->assertCount(2, $fresh->fieldValues);
        $this->assertSame('Reviewer, Editor', $fresh->fieldValues->firstWhere('form_field_id', $optionalCheckboxField->id)->displayValue());
        $this->assertCount(1, $fresh->files);
        $this->assertSame('local', $fresh->files->first()->disk);
        $this->assertSame($ownerUser->id, $fresh->files->first()->uploader->id);
        $this->assertCount(1, $fresh->collaborators);
        $this->assertSame([$collabDosen->id], $fresh->collaboratorDosenIds());
        $this->assertTrue($collabUser->canAccessSubmission($fresh->dosen_id, $fresh->collaboratorDosenIds()));
        $this->assertCount(1, $fresh->comments);
        $this->assertTrue($fresh->comments->first()->is_alasan_penolakan);
        $this->assertSame(DynamicRekognisiComment::TYPE_REJECTION_REASON, $fresh->comments->first()->comment_type);

        // Pastikan tidak mencemari tabel rekognisi lama
        $this->assertSame(0, Rekognisi::count());
    }

    public function test_schema_version_snapshot_and_historical_field_protection(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('hist.dyn@yarsi.ac.id', 'Dr. Historis', '198703032020011003');
        $definition = $this->createDynamicCategory('juri-kompetisi');

        $section = FormSection::create([
            'form_definition_id' => $definition->id,
            'slug' => 'detail-kegiatan',
            'title' => 'Detail Kegiatan',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $field = FormField::create([
            'form_definition_id' => $definition->id,
            'form_section_id' => $section->id,
            'field_key' => 'nama_lomba',
            'label' => 'Nama Lomba Awal',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $submission = new DynamicRekognisiSubmission([
            'nama_dosen' => $ownerDosen->nama_lengkap,
            'event_year' => 2026,
        ]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->captureSchemaSnapshot($definition);
        $submission->save();

        DynamicFieldValue::create([
            'form_field_id' => $field->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => 'GEMASTIK 2026',
        ]);

        $this->assertSame(1, $submission->schema_version);
        $this->assertSame('Nama Lomba Awal', $submission->schema_snapshot['fields'][0]['label']);

        // 1. Ubah label diperbolehkan & bump schema_version tidak mengubah snapshot pengajuan lama
        $field->label = 'Nama Kompetisi Baru';
        $field->save();
        $this->assertSame(2, $definition->bumpSchemaVersion());

        $submission->refresh();
        $this->assertSame(1, $submission->schema_version);
        $this->assertSame('Nama Lomba Awal', $submission->schema_snapshot['fields'][0]['label']);

        // 2. Ubah field_type pada field yang sudah punya data historis WAJIB ditolak
        $this->expectException(LogicException::class);
        $field->field_type = 'number';
        $field->save();
    }

    public function test_field_with_historical_values_blocks_force_delete_but_preserves_data_on_soft_delete(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('softdel.dyn@yarsi.ac.id', 'Dr. Arsip Field', '198604042020011004');
        $definition = $this->createDynamicCategory('pembicara-tamu');

        $field = FormField::create([
            'form_definition_id' => $definition->id,
            'field_key' => 'instansi',
            'label' => 'Instansi Pengundang',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->save();

        $val = DynamicFieldValue::create([
            'form_field_id' => $field->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => 'Universitas YARSI',
        ]);

        // Soft delete field menjaga data historis tetap terbaca via withTrashed()
        $field->delete();
        $val->refresh();
        $this->assertSame('Universitas YARSI', $val->displayValue());
        $this->assertNotNull($val->field);
        $this->assertTrue($val->field->trashed());

        // Force delete field yang sudah punya nilai historis WAJIB ditolak
        $this->expectException(LogicException::class);
        $field->forceDelete();
    }

    public function test_collaborator_uniqueness_constraint_prevents_duplicate_user_on_same_submission(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('dup.owner@yarsi.ac.id', 'Dr. Owner', '198505052020011005');
        [$collabUser, $collabDosen] = $this->createTestDosen('dup.collab@yarsi.ac.id', 'Dr. Collab', '198505062020011006');
        $definition = $this->createDynamicCategory('asesor-akreditasi');

        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->save();

        $first = new DynamicRekognisiCollaborator();
        $first->submission_id = $submission->id;
        $first->user_id = $collabUser->id;
        $first->dosen_id = $collabDosen->id;
        $first->added_by = $ownerUser->id;
        $first->save();

        $this->expectException(QueryException::class);

        $duplicate = new DynamicRekognisiCollaborator();
        $duplicate->submission_id = $submission->id;
        $duplicate->user_id = $collabUser->id;
        $duplicate->dosen_id = $collabDosen->id;
        $duplicate->added_by = $ownerUser->id;
        $duplicate->save();
    }

    public function test_mass_assignment_protects_sensitive_metadata_fields(): void
    {
        $definition = new FormDefinition([
            'slug' => 'mass-test',
            'name' => 'Mass Test',
            'category' => 'mass-test',
            'is_active' => false,
            'is_system' => true,
            'schema_version' => 99,
            'archived_at' => now(),
        ]);

        $this->assertNull($definition->is_active);
        $this->assertFalse((bool) $definition->is_system);
        $this->assertNull($definition->schema_version);
        $this->assertNull($definition->archived_at);

        $submission = new DynamicRekognisiSubmission([
            'nama_dosen' => 'Dr. Uji',
            'form_definition_id' => 999,
            'dosen_id' => 888,
            'status' => DynamicRekognisiSubmission::STATUS_DISETUJUI,
            'created_by' => 777,
            'schema_version' => 55,
            'schema_snapshot' => ['forged' => true],
            'search_text' => 'forged search text',
        ]);

        $this->assertNull($submission->form_definition_id);
        $this->assertNull($submission->dosen_id);
        $this->assertSame(DynamicRekognisiSubmission::STATUS_DRAFT, $submission->status);
        $this->assertNull($submission->created_by);
        $this->assertSame(1, $submission->schema_version);
        $this->assertNull($submission->schema_snapshot);
        $this->assertNull($submission->search_text);

        $comment = new DynamicRekognisiComment([
            'nama_lengkap' => 'Dosen Uji',
            'komentar' => 'Catatan biasa',
            'submission_id' => 123,
            'user_id' => 456,
            'comment_type' => DynamicRekognisiComment::TYPE_REJECTION_REASON,
            'is_alasan_penolakan' => true,
        ]);

        $this->assertNull($comment->submission_id);
        $this->assertNull($comment->user_id);
        $this->assertSame(DynamicRekognisiComment::TYPE_COMMENT, $comment->comment_type);
        $this->assertFalse($comment->is_alasan_penolakan);
    }

    public function test_archiving_and_reactivating_dynamic_category_preserves_all_historical_data_and_blocks_hard_delete(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('arch.dyn@yarsi.ac.id', 'Dr. Arsip Kategori', '198406062020011007');
        $definition = $this->createDynamicCategory('editor-buku');

        $section = FormSection::create([
            'form_definition_id' => $definition->id,
            'slug' => 'utama',
            'title' => 'Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $field = FormField::create([
            'form_definition_id' => $definition->id,
            'form_section_id' => $section->id,
            'field_key' => 'penerbit',
            'label' => 'Penerbit',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->captureSchemaSnapshot($definition);
        $submission->save();

        DynamicFieldValue::create([
            'form_field_id' => $field->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => 'YARSI Press',
        ]);

        // Arsipkan kategori
        $definition->archive();
        $definition->refresh();

        $this->assertTrue($definition->isArchived());
        $this->assertFalse($definition->is_active);
        $this->assertFalse($definition->canAcceptNewSubmissions());
        $this->assertFalse(FormDefinition::visibleInDropdown()->where('id', $definition->id)->exists());
        $this->assertTrue(FormDefinition::archived()->where('id', $definition->id)->exists());

        // Seluruh konfigurasi & data historis tetap utuh
        $this->assertSame(1, $definition->sections()->count());
        $this->assertSame(1, $definition->fields()->count());
        $this->assertSame(1, $definition->submissions()->count());
        $this->assertSame('YARSI Press', $submission->fieldValues()->first()->displayValue());

        // Aktifkan kembali
        $definition->reactivate();
        $definition->refresh();

        $this->assertFalse($definition->isArchived());
        $this->assertTrue($definition->is_active);
        $this->assertTrue($definition->canAcceptNewSubmissions());
        $this->assertTrue(FormDefinition::visibleInDropdown()->where('id', $definition->id)->exists());

        // Hard delete kategori dinamis WAJIB ditolak
        $this->expectException(LogicException::class);
        $definition->delete();
    }

    public function test_failed_force_delete_due_to_restrict_fk_preserves_dynamic_field_values_and_valid_force_delete_cleans_up(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('fk.dyn@yarsi.ac.id', 'Dr. FK Aman', '198307072020011008');
        $definition = $this->createDynamicCategory('mentor-industri');

        $field = FormField::create([
            'form_definition_id' => $definition->id,
            'field_key' => 'perusahaan',
            'label' => 'Nama Perusahaan',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->save();

        DynamicFieldValue::create([
            'form_field_id' => $field->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $submission->id,
            'value' => 'PT Teknologi YARSI',
        ]);

        $comment = new DynamicRekognisiComment([
            'nama_lengkap' => 'Admin TI',
            'komentar' => 'Catatan review',
        ]);
        $comment->submission_id = $submission->id;
        $comment->user_id = $ownerUser->id;
        $comment->save();

        // forceDelete gagal karena FK restrictOnDelete pada dynamic_rekognisi_comments
        $threwFkError = false;
        try {
            $submission->forceDelete();
        } catch (QueryException $e) {
            $threwFkError = true;
        }

        $this->assertTrue($threwFkError, 'forceDelete harus gagal oleh FK restrictOnDelete saat masih ada komentar.');
        // Nilai historis di dynamic_field_values WAJIB tetap utuh!
        $this->assertSame(
            1,
            DynamicFieldValue::where('entity_type', DynamicRekognisiSubmission::class)
                ->where('entity_id', $submission->id)
                ->count()
        );

        // Setelah relasi anak dihapus eksplisit, barulah forceDelete berhasil & membersihkan dynamic_field_values
        $comment->delete();
        $submission->forceDelete();

        $this->assertSame(
            0,
            DynamicFieldValue::where('entity_type', DynamicRekognisiSubmission::class)
                ->where('entity_id', $submission->id)
                ->count()
        );
    }

    public function test_system_categories_are_also_protected_from_hard_delete_and_archive_invariant_enforced(): void
    {
        $publikasi = FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $this->assertTrue($publikasi->is_system);

        $blocked = false;
        try {
            $publikasi->delete();
        } catch (LogicException $e) {
            $blocked = true;
        }

        $this->assertTrue($blocked, 'Kategori bawaan (is_system=true) wajib terlindungi dari delete().');
        $this->assertNotNull(FormDefinition::where('slug', 'publikasi')->first());

        // Invarian arsip: tidak boleh is_active = true saat archived_at != null
        $dynamic = $this->createDynamicCategory('invarian-arsip');
        $dynamic->archive();

        $this->expectException(LogicException::class);
        $dynamic->is_active = true;
        $dynamic->save();
    }

    public function test_schema_snapshot_auto_captured_on_create_and_protected_from_overwrite_on_edit(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('snap.dyn@yarsi.ac.id', 'Dr. Snapshot Auto', '198208082020011009');
        $definition = $this->createDynamicCategory('kurator-pameran');
        $definition->bumpSchemaVersion(); // versi menjadi 2

        $section = FormSection::create([
            'form_definition_id' => $definition->id,
            'slug' => 'info-pameran',
            'title' => 'Info Pameran',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        FormField::create([
            'form_definition_id' => $definition->id,
            'form_section_id' => $section->id,
            'field_key' => 'nama_pameran',
            'label' => 'Nama Pameran',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);

        // Tanpa memanggil captureSchemaSnapshot() manual, hook creating harus membuatnya otomatis
        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->save();

        $submission->refresh();
        $this->assertSame(2, $submission->schema_version);
        $this->assertIsArray($submission->schema_snapshot);
        $this->assertSame('Nama Pameran', $submission->schema_snapshot['fields'][0]['label']);

        // Edit atribut lain tetap berjalan tanpa mengubah snapshot historis
        $submission->summary_title = 'Pameran Riset TI';
        $submission->save();
        $this->assertSame('Nama Pameran', $submission->fresh()->schema_snapshot['fields'][0]['label']);

        // Memanggil captureSchemaSnapshot() ulang tidak menimpa snapshot yang sudah ada
        $definition->bumpSchemaVersion();
        $submission->captureSchemaSnapshot($definition);
        $this->assertSame(2, $submission->schema_version);

        // Percobaan menimpa schema_snapshot secara langsung saat update wajib ditolak
        $this->expectException(LogicException::class);
        $submission->schema_snapshot = ['tampered' => true];
        $submission->save();
    }

    public function test_new_submissions_blocked_for_inactive_or_archived_categories_while_historical_data_remains_readable(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('guard.dyn@yarsi.ac.id', 'Dr. Guard Arsip', '198109092020011010');
        $definition = $this->createDynamicCategory('konsultan-ti');

        // Saat aktif -> diizinkan
        $historical = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $historical->form_definition_id = $definition->id;
        $historical->dosen_id = $ownerDosen->id;
        $historical->created_by = $ownerUser->id;
        $historical->save();

        // Nonaktifkan (tanpa archived_at) -> pengajuan baru ditolak
        $definition->is_active = false;
        $definition->save();

        $blockedInactive = false;
        try {
            $sub1 = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
            $sub1->form_definition_id = $definition->id;
            $sub1->dosen_id = $ownerDosen->id;
            $sub1->created_by = $ownerUser->id;
            $sub1->save();
        } catch (LogicException $e) {
            $blockedInactive = true;
        }
        $this->assertTrue($blockedInactive);

        // Arsipkan -> pengajuan baru ditolak, tetapi pengajuan historis tetap dapat dibaca utuh
        $definition->archive();

        $blockedArchived = false;
        try {
            $sub2 = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
            $sub2->form_definition_id = $definition->id;
            $sub2->dosen_id = $ownerDosen->id;
            $sub2->created_by = $ownerUser->id;
            $sub2->save();
        } catch (LogicException $e) {
            $blockedArchived = true;
        }
        $this->assertTrue($blockedArchived);

        $readHistorical = DynamicRekognisiSubmission::with('formDefinition')->findOrFail($historical->id);
        $this->assertSame($historical->id, $readHistorical->id);
        $this->assertTrue($readHistorical->formDefinition->isArchived());
    }

    public function test_collaborator_consistency_for_dosen_non_dosen_and_mismatched_profiles(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('col.owner@yarsi.ac.id', 'Dr. Owner Col', '198010102020011011');
        [$dosenUser, $dosenProfile] = $this->createTestDosen('col.dosen@yarsi.ac.id', 'Dr. Dosen Col', '198010112020011012');
        [, $otherDosen] = $this->createTestDosen('col.other@yarsi.ac.id', 'Dr. Dosen Lain', '198010122020011013');

        $nonDosenUser = User::factory()->create(['email' => 'col.nondosen@yarsi.ac.id']);
        $nonDosenUser->role = 'tendik';
        $nonDosenUser->save();

        $definition = $this->createDynamicCategory('narasumber-workshop');
        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->save();

        // 1. User dengan profil Dosen (walau dosen_id tidak diisi, otomatis sinkron ke profil user tsb)
        $colDosen = new DynamicRekognisiCollaborator();
        $colDosen->submission_id = $submission->id;
        $colDosen->user_id = $dosenUser->id;
        $colDosen->added_by = $ownerUser->id;
        $colDosen->save();

        $this->assertSame($dosenProfile->id, $colDosen->fresh()->dosen_id);

        // 2. User tanpa profil Dosen -> dosen_id tetap null, tidak mengarang dosen lain
        $colNonDosen = new DynamicRekognisiCollaborator();
        $colNonDosen->submission_id = $submission->id;
        $colNonDosen->user_id = $nonDosenUser->id;
        $colNonDosen->added_by = $ownerUser->id;
        $colNonDosen->save();

        $this->assertNull($colNonDosen->fresh()->dosen_id);
        $this->assertSame([$dosenProfile->id], $submission->collaboratorDosenIds());

        // 3. User tanpa profil Dosen tetapi dipaksa diberi dosen_id -> ditolak
        $rejectedNonDosenMismatch = false;
        try {
            $bad1 = new DynamicRekognisiCollaborator();
            $bad1->submission_id = $submission->id;
            $bad1->user_id = $nonDosenUser->id;
            $bad1->dosen_id = $otherDosen->id;
            $bad1->save();
        } catch (LogicException $e) {
            $rejectedNonDosenMismatch = true;
        }
        $this->assertTrue($rejectedNonDosenMismatch);

        // 4. User dengan profil Dosen tetapi diberi dosen_id milik dosen lain -> ditolak
        $rejectedDosenMismatch = false;
        try {
            $bad2 = new DynamicRekognisiCollaborator();
            $bad2->submission_id = $submission->id;
            $bad2->user_id = $dosenUser->id;
            $bad2->dosen_id = $otherDosen->id;
            $bad2->save();
        } catch (LogicException $e) {
            $rejectedDosenMismatch = true;
        }
        $this->assertTrue($rejectedDosenMismatch);
    }

    public function test_child_models_can_read_soft_deleted_parent_submission_via_with_trashed(): void
    {
        [$ownerUser, $ownerDosen] = $this->createTestDosen('trash.owner@yarsi.ac.id', 'Dr. SoftDelete', '197911112020011014');
        [$collabUser] = $this->createTestDosen('trash.collab@yarsi.ac.id', 'Dr. SoftCollab', '197911122020011015');
        $definition = $this->createDynamicCategory('moderator-seminar');

        $submission = new DynamicRekognisiSubmission(['nama_dosen' => $ownerDosen->nama_lengkap]);
        $submission->form_definition_id = $definition->id;
        $submission->dosen_id = $ownerDosen->id;
        $submission->created_by = $ownerUser->id;
        $submission->save();

        $file = new DynamicRekognisiFile([
            'nama_file' => 'sertifikat.pdf',
            'file_path' => 'dynamic-rekognisi/99/sertifikat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 5000,
        ]);
        $file->submission_id = $submission->id;
        $file->uploaded_by = $ownerUser->id;
        $file->save();

        $collab = new DynamicRekognisiCollaborator();
        $collab->submission_id = $submission->id;
        $collab->user_id = $collabUser->id;
        $collab->added_by = $ownerUser->id;
        $collab->save();

        $comment = new DynamicRekognisiComment([
            'nama_lengkap' => 'Verifikator TI',
            'komentar' => 'Komentar historis',
        ]);
        $comment->submission_id = $submission->id;
        $comment->user_id = $ownerUser->id;
        $comment->save();

        // Soft delete parent submission
        $submission->delete();
        $this->assertTrue($submission->fresh()->trashed());

        // Seluruh relasi anak tetap dapat membaca parent submission historis via withTrashed()
        $this->assertSame($submission->id, $file->fresh()->submission?->id);
        $this->assertSame($submission->id, $collab->fresh()->submission?->id);
        $this->assertSame($submission->id, $comment->fresh()->submission?->id);
    }

    public function test_dynamic_category_extension_migration_index_is_idempotent(): void
    {
        $this->assertTrue(Schema::hasIndex('form_definitions', 'form_defs_sys_active_arch_order_idx'));

        $migration = require database_path('migrations/2026_12_12_000001_extend_form_definitions_and_fields_for_dynamic_categories.php');

        // Re-running up() when columns & composite index already exist must not throw duplicate index error
        $migration->up();

        $this->assertTrue(Schema::hasIndex('form_definitions', 'form_defs_sys_active_arch_order_idx'));
    }
}
