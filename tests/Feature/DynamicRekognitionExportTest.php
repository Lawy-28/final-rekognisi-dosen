<?php

namespace Tests\Feature;

use App\Exports\DynamicRekognisiExport;
use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class DynamicRekognitionExportTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithDosen(string $role, string $email, string $nama, string $nip, string $prodi = 'Teknik Informatika', bool $canSuperAdmin = false): array
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role = $role;
        $user->can_access_super_admin = $canSuperAdmin;
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'prodi' => $prodi,
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        return [$user, $dosen];
    }

    private function createFullDynamicCategory(): array
    {
        $def = new FormDefinition([
            'slug' => 'juri-kompetisi',
            'name' => 'Juri Kompetisi',
            'category' => 'juri-kompetisi',
            'accent_color' => '#006A71',
            'sort_order' => 101,
        ]);
        $def->is_system = false;
        $def->is_active = true;
        $def->save();

        $sec1 = FormSection::create([
            'form_definition_id' => $def->id,
            'slug' => 'umum',
            'title' => 'Informasi Umum',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $sec2 = FormSection::create([
            'form_definition_id' => $def->id,
            'slug' => 'dokumen',
            'title' => 'Dokumen & Detail',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $fJudul = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'nama_kegiatan',
            'label' => 'Nama Kegiatan',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $fTahun = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'tahun_kegiatan',
            'label' => 'Tahun Kegiatan',
            'field_type' => 'year',
            'sort_order' => 2,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $fTanggal = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec1->id,
            'field_key' => 'tanggal_pelaksanaan',
            'label' => 'Tanggal Pelaksanaan',
            'field_type' => 'date',
            'sort_order' => 3,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $fPeserta = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec2->id,
            'field_key' => 'jumlah_peserta',
            'label' => 'Jumlah Peserta',
            'field_type' => 'number',
            'sort_order' => 1,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $fCakupan = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec2->id,
            'field_key' => 'cakupan',
            'label' => 'Cakupan',
            'field_type' => 'checkbox',
            'options' => ['Nasional', 'Internasional'],
            'sort_order' => 2,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        $fDokumen = FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec2->id,
            'field_key' => 'sk_juri',
            'label' => 'SK Juri',
            'field_type' => 'file',
            'options' => ['allowed_extensions' => ['pdf'], 'max_size_mb' => 5, 'max_files' => 3],
            'sort_order' => 3,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
        ]);

        return [$def, compact('fJudul', 'fTahun', 'fTanggal', 'fPeserta', 'fCakupan', 'fDokumen')];
    }

    public function test_export_maps_dynamic_columns_types_safe_filenames_and_neutralizes_formula_injection(): void
    {
        [$adminUser, $adminDosen] = $this->createUserWithDosen('admin', 'admin.exp@yarsi.ac.id', 'Admin FTI', '198001012010011011');
        [$def, $fields] = $this->createFullDynamicCategory();

        $sub = new DynamicRekognisiSubmission([
            'nama_dosen' => '=cmd|\' /C calc\'!A0',
            'event_year' => 2026,
            'summary_title' => 'Kompetisi AI Nasional',
        ]);
        $sub->form_definition_id = $def->id;
        $sub->dosen_id = $adminDosen->id;
        $sub->created_by = $adminUser->id;
        $sub->status = DynamicRekognisiSubmission::STATUS_DISETUJUI;
        $sub->save();

        DynamicFieldValue::create([
            'form_field_id' => $fields['fJudul']->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $sub->id,
            'value' => '+HYPERLINK("https://evil.test","Klik")',
        ]);
        DynamicFieldValue::create([
            'form_field_id' => $fields['fTahun']->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $sub->id,
            'value' => '2026',
        ]);
        DynamicFieldValue::create([
            'form_field_id' => $fields['fTanggal']->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $sub->id,
            'value' => '2026-06-15',
        ]);
        DynamicFieldValue::create([
            'form_field_id' => $fields['fPeserta']->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $sub->id,
            'value' => '120',
        ]);
        DynamicFieldValue::create([
            'form_field_id' => $fields['fCakupan']->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $sub->id,
            'value' => json_encode(['Nasional', 'Internasional']),
        ]);

        // Field-bound document file (active)
        $fieldFile = new DynamicRekognisiFile([
            'nama_file' => 'sk-juri-2026.pdf',
            'file_path' => 'dynamic-rekognisi/private/secret-folder/uuid-sk-juri.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10240,
        ]);
        $fieldFile->submission_id = $sub->id;
        $fieldFile->form_field_id = $fields['fDokumen']->id;
        $fieldFile->uploaded_by = $adminUser->id;
        $fieldFile->save();

        // Soft-deleted file must NOT appear in export
        $deletedFile = new DynamicRekognisiFile([
            'nama_file' => 'terhapus.pdf',
            'file_path' => 'dynamic-rekognisi/private/secret-folder/terhapus.pdf',
            'mime_type' => 'application/pdf',
            'size' => 512,
        ]);
        $deletedFile->submission_id = $sub->id;
        $deletedFile->form_field_id = $fields['fDokumen']->id;
        $deletedFile->uploaded_by = $adminUser->id;
        $deletedFile->save();
        $deletedFile->delete();

        // General evidence file (form_field_id = NULL)
        $generalFile = new DynamicRekognisiFile([
            'nama_file' => 'foto-kegiatan.png',
            'file_path' => 'dynamic-rekognisi/general/secret-uuid/foto.png',
            'mime_type' => 'image/png',
            'size' => 2048,
        ]);
        $generalFile->submission_id = $sub->id;
        $generalFile->uploaded_by = $adminUser->id;
        $generalFile->save();

        $export = new DynamicRekognisiExport(
            $def,
            DynamicRekognisiSubmission::query()->where('form_definition_id', $def->id)
        );

        $this->assertInstanceOf(WithCustomChunkSize::class, $export);
        $this->assertNotInstanceOf(WithChunkReading::class, $export);
        $this->assertSame(200, $export->chunkSize());

        $this->assertSame([
            'No',
            'Nama Dosen',
            'Nama Kegiatan',
            'Tahun Kegiatan',
            'Tanggal Pelaksanaan',
            'Jumlah Peserta',
            'Cakupan',
            'SK Juri',
            'Tahun',
            'Status',
            'Lampiran Bukti Umum',
        ], $export->headings());

        $rows = $export->query()->get();
        $this->assertCount(1, $rows);

        $mapped = $export->map($rows->first());

        $this->assertSame(1, $mapped[0]);
        $this->assertSame("'=cmd|' /C calc'!A0", $mapped[1]);
        $this->assertSame("'+HYPERLINK(\"https://evil.test\",\"Klik\")", $mapped[2]);
        $this->assertSame(2026, $mapped[3]);
        $this->assertSame('2026-06-15', $mapped[4]);
        $this->assertSame(120, $mapped[5]);
        $this->assertSame('Nasional, Internasional', $mapped[6]);
        $this->assertSame('sk-juri-2026.pdf', $mapped[7]);
        $this->assertSame(2026, $mapped[8]);
        $this->assertSame('Disetujui', $mapped[9]);
        $this->assertSame('foto-kegiatan.png', $mapped[10]);

        // Ensure internal storage paths and soft-deleted filenames NEVER leak
        $serialized = json_encode($mapped);
        $this->assertStringNotContainsString('secret-folder', (string) $serialized);
        $this->assertStringNotContainsString('secret-uuid', (string) $serialized);
        $this->assertStringNotContainsString('terhapus.pdf', (string) $serialized);
    }

    public function test_export_endpoint_enforces_role_scoping_filters_and_blocks_super_admin_mode(): void
    {
        Carbon::setTestNow('2026-12-14 07:30:00');
        $expectedFilename = 'rekognisi-dinamis-juri-kompetisi-20261214-073000.xlsx';
        Excel::fake();

        [$adminUser] = $this->createUserWithDosen('admin', 'admin.scope@yarsi.ac.id', 'Admin FTI', '198001012010011021', 'Teknik Informatika', true);
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.scope@yarsi.ac.id', 'Tendik FTI', '198101012010011022');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.scope@yarsi.ac.id', 'Dr. PJ TI', '198201012010011023', 'Teknik Informatika');
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosena.scope@yarsi.ac.id', 'Dr. Dosen A', '198301012010011024', 'Teknik Informatika');
        [$dosenBUser, $dosenB] = $this->createUserWithDosen('dosen', 'dosenb.scope@yarsi.ac.id', 'Dr. Dosen B', '198401012010011025', 'Perpustakaan dan Sains Informasi');

        [$def] = $this->createFullDynamicCategory();

        $subA = new DynamicRekognisiSubmission([
            'nama_dosen' => $dosenA->nama_lengkap,
            'event_year' => 2026,
            'summary_title' => 'Juri Hackathon TI',
        ]);
        $subA->form_definition_id = $def->id;
        $subA->dosen_id = $dosenA->id;
        $subA->created_by = $dosenAUser->id;
        $subA->status = DynamicRekognisiSubmission::STATUS_DISETUJUI;
        $subA->save();

        $subB = new DynamicRekognisiSubmission([
            'nama_dosen' => $dosenB->nama_lengkap,
            'event_year' => 2025,
            'summary_title' => 'Juri Lomba Perpustakaan',
        ]);
        $subB->form_definition_id = $def->id;
        $subB->dosen_id = $dosenB->id;
        $subB->created_by = $dosenBUser->id;
        $subB->status = DynamicRekognisiSubmission::STATUS_DRAFT;
        $subB->save();

        // 1. Guest redirected to login
        $this->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertRedirect(route('login'));

        // 2. Super Admin mode blocked (redirected away from operational export to Super Admin dashboard)
        $this->actingAs($adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertRedirect(route('super-admin.dashboard'));

        // 3. Legacy slug blocked (404) in operational mode
        $this->actingAs($adminUser)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('dynamic-rekognisi.export', ['slug' => 'publikasi']))
            ->assertStatus(404);

        // 4. Admin FTI exports all 2 rows
        $this->actingAs($adminUser)
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertStatus(200);

        Excel::assertDownloaded($expectedFilename, function (DynamicRekognisiExport $export) {
            return $export->query()->count() === 2;
        });

        // 5. Admin FTI with status=Disetujui filter exports only 1 row
        Excel::fake();
        $this->actingAs($adminUser)
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug, 'status' => 'Disetujui']))
            ->assertStatus(200);

        Excel::assertDownloaded($expectedFilename, function (DynamicRekognisiExport $export) use ($subA) {
            $ids = $export->query()->pluck('id')->all();
            return $ids === [$subA->id];
        });

        // 6. Tendik exports all 2 rows (global read scope)
        Excel::fake();
        $this->actingAs($tendikUser)
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertStatus(200);

        Excel::assertDownloaded($expectedFilename, function (DynamicRekognisiExport $export) {
            return $export->query()->count() === 2;
        });

        // 7. Penanggung Jawab (Teknik Informatika) exports ONLY subA, NOT subB (different prodi)
        Excel::fake();
        $this->actingAs($pjUser)
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertStatus(200);

        Excel::assertDownloaded($expectedFilename, function (DynamicRekognisiExport $export) use ($subA) {
            $ids = $export->query()->pluck('id')->all();
            return $ids === [$subA->id];
        });

        // 8. Dosen A exports ONLY own subA; after being added as collaborator on subB, exports both
        Excel::fake();
        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertStatus(200);

        Excel::assertDownloaded($expectedFilename, function (DynamicRekognisiExport $export) use ($subA) {
            return $export->query()->pluck('id')->all() === [$subA->id];
        });

        $collab = new DynamicRekognisiCollaborator();
        $collab->submission_id = $subB->id;
        $collab->user_id = $dosenAUser->id;
        $collab->dosen_id = $dosenA->id;
        $collab->added_by = $dosenBUser->id;
        $collab->save();

        Excel::fake();
        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.export', ['slug' => $def->slug]))
            ->assertStatus(200);

        Excel::assertDownloaded($expectedFilename, function (DynamicRekognisiExport $export) {
            return $export->query()->count() === 2;
        });

        // 9. Index page renders Export Excel button preserving active filter query string
        $this->actingAs($adminUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $def->slug, 'status' => 'Disetujui']))
            ->assertStatus(200)
            ->assertSee('id="btnExportDynamicRekognisiExcel"', false)
            ->assertSee('rekognisi-dinamis/juri-kompetisi/export?status=Disetujui', false);

        Carbon::setTestNow();
    }
}
