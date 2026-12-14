<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\User;
use App\Services\DynamicRekognisiCollaboratorService;
use App\Services\DynamicRekognisiFileService;
use App\Services\DynamicRekognisiSubmissionService;
use App\Services\DynamicRekognisiWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DynamicRekognitionEvidenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createUserWithDosen(string $role, string $email, string $namaDosen, string $prodi = 'Teknik Informatika'): array
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => $role,
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        $dosen = Dosen::forceCreate([
            'user_id' => $user->id,
            'nama_lengkap' => $namaDosen,
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => $prodi,
        ]);

        return [$user, $dosen];
    }

    private function createAdmin(string $email = 'admin.ev@yarsi.ac.id', bool $canSuperAdmin = false): User
    {
        return User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);
    }

    private function createCategory(string $slug, string $name): FormDefinition
    {
        $def = new FormDefinition();
        $def->forceFill([
            'slug' => $slug,
            'name' => $name,
            'category' => 'dynamic',
            'description' => 'Deskripsi ' . $name,
            'icon' => 'award',
            'accent_color' => '#006A71',
            'sort_order' => 11,
            'show_in_dropdown' => true,
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
            'schema_version' => 1,
        ]);
        $def->save();

        FormField::create([
            'form_definition_id' => $def->id,
            'form_section_id' => null,
            'field_key' => 'judul_ev',
            'label' => 'Judul Kegiatan',
            'field_type' => 'text',
            'is_core' => false,
            'is_locked_required' => false,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => true,
            'sort_order' => 1,
        ]);

        return $def;
    }

    private function createDraftSubmission(FormDefinition $cat, User $actor, Dosen $owner, string $title = 'Bukti Kegiatan'): DynamicRekognisiSubmission
    {
        return app(DynamicRekognisiSubmissionService::class)->createSubmission($cat, $actor, $owner, [
            'judul_ev' => $title,
        ]);
    }

    private function makeValidPdf(string $name = 'sertifikat.pdf'): UploadedFile
    {
        $pdfContent = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $pdfContent);
    }

    public function test_upload_valid_pdf_jpg_png_multiple_files_uses_private_uuid_path_and_sanitizes_display_name(): void
    {
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ev1@yarsi.ac.id', 'Dr. Pemilik Ev');
        $cat = $this->createCategory('ev-upload', 'Kategori Bukti');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Uji Upload');

        $storeUrl = route('dynamic-rekognisi.files.store', ['slug' => $cat->slug, 'submission' => $sub->id]);

        $pdf = $this->makeValidPdf('../../<script>alert(1)</script>sertifikat.pdf');
        $jpg = UploadedFile::fake()->image('foto-kegiatan.jpg', 100, 100);
        $png = UploadedFile::fake()->image('lampiran.png', 100, 100);

        $res = $this->actingAs($ownerUser)->postJson($storeUrl, [
            'files' => [$pdf, $jpg, $png],
        ]);

        $res->assertStatus(200)
            ->assertJson(['success' => true]);

        $records = DynamicRekognisiFile::where('submission_id', $sub->id)->orderBy('id')->get();
        $this->assertCount(3, $records);

        foreach ($records as $record) {
            $this->assertSame('local', $record->disk);
            $this->assertSame($ownerUser->id, $record->uploaded_by);
            $this->assertStringStartsWith('dynamic-rekognisi/' . $cat->id . '/' . $sub->id . '/', $record->file_path);
            $this->assertDoesNotMatchRegularExpression('/\.\.|script|sertifikat/i', $record->file_path);
            Storage::disk('local')->assertExists($record->file_path);
        }

        // Pastikan nama file tersanitasi dan HTML show tidak membocorkan file_path atau XSS
        $pdfRecord = $records->first();
        $this->assertStringNotContainsString('..', $pdfRecord->nama_file);
        $this->assertStringNotContainsString('/', $pdfRecord->nama_file);

        $showRes = $this->actingAs($ownerUser)->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));
        $showRes->assertStatus(200);
        $showRes->assertSee('id="dynamicEvidenceCard"', false);
        $showRes->assertDontSee('<script>alert(1)</script>', false);
        $showRes->assertDontSee($pdfRecord->file_path, false);
    }

    public function test_upload_rejects_oversize_invalid_mime_spoofed_extension_mass_assignment_and_over_10_files(): void
    {
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ev2@yarsi.ac.id', 'Dr. Validasi Ev');
        $cat = $this->createCategory('ev-validate', 'Kategori Validasi Bukti');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Uji Validasi');
        $storeUrl = route('dynamic-rekognisi.files.store', ['slug' => $cat->slug, 'submission' => $sub->id]);

        // 1. Ukuran > 5 MB ditolak (422)
        $oversize = UploadedFile::fake()->create('terlalu-besar.pdf', 5200, 'application/pdf');
        $this->actingAs($ownerUser)->postJson($storeUrl, ['files' => [$oversize]])->assertStatus(422);

        // 2. MIME tidak valid (.txt) ditolak (422)
        $txt = UploadedFile::fake()->createWithContent('catatan.txt', 'plain text content');
        $this->actingAs($ownerUser)->postJson($storeUrl, ['files' => [$txt]])->assertStatus(422);

        // 3. Ekstensi palsu (script PHP dinamai .pdf) ditolak (422)
        $spoofed = UploadedFile::fake()->createWithContent('evil.pdf', "<?php echo 'hacked'; ?>");
        $this->actingAs($ownerUser)->postJson($storeUrl, ['files' => [$spoofed]])->assertStatus(422);

        // 4. Manipulasi atribut internal ditolak (403)
        foreach (['disk' => 'public', 'file_path' => 'hack/a.pdf', 'submission_id' => 999, 'uploaded_by' => 999, 'form_field_id' => 1] as $key => $val) {
            $this->actingAs($ownerUser)->postJson($storeUrl, [
                'files' => [$this->makeValidPdf()],
                $key => $val,
            ])->assertStatus(403);
        }

        $this->assertSame(0, DynamicRekognisiFile::where('submission_id', $sub->id)->count());

        // 5. Batas maksimal 10 file aktif per submission
        $batchTen = [];
        for ($i = 1; $i <= 10; $i++) {
            $batchTen[] = $this->makeValidPdf("bukti-{$i}.pdf");
        }
        $this->actingAs($ownerUser)->postJson($storeUrl, ['files' => $batchTen])->assertStatus(200);
        $this->assertSame(10, DynamicRekognisiFile::where('submission_id', $sub->id)->count());

        // File ke-11 ditolak (422) & tidak meninggalkan file yatim
        $filesBefore = count(Storage::disk('local')->allFiles());
        $this->actingAs($ownerUser)->postJson($storeUrl, ['files' => [$this->makeValidPdf('ke-11.pdf')]])->assertStatus(422);
        $this->assertSame(10, DynamicRekognisiFile::where('submission_id', $sub->id)->count());
        $this->assertSame($filesBefore, count(Storage::disk('local')->allFiles()));
    }

    public function test_upload_rollback_cleans_up_physical_files_when_database_save_fails(): void
    {
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ev3@yarsi.ac.id', 'Dr. Rollback Ev');
        $cat = $this->createCategory('ev-rollback', 'Kategori Rollback Bukti');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Uji Rollback');

        $failingService = new class (app(DynamicRekognisiSubmissionService::class)) extends DynamicRekognisiFileService {
            protected function storeFileRecord(
                DynamicRekognisiSubmission $submission,
                User $actor,
                array $payload
            ): DynamicRekognisiFile {
                parent::storeFileRecord($submission, $actor, $payload);
                throw new RuntimeException('Simulasi gagal simpan metadata file.');
            }
        };

        try {
            $failingService->uploadFiles($cat, $sub, [$this->makeValidPdf('rollback.pdf')], $ownerUser);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(0, DynamicRekognisiFile::where('submission_id', $sub->id)->count());
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_preview_download_delete_authorization_collaborator_readonly_soft_delete_and_anti_idor(): void
    {
        $admin = $this->createAdmin('admin.ev4@yarsi.ac.id');
        $superAdmin = $this->createAdmin('sa.ev4@yarsi.ac.id', true);
        [$pjSame] = $this->createUserWithDosen('penanggung_jawab', 'pj.ti.ev4@yarsi.ac.id', 'Dr. PJ TI', 'Teknik Informatika');
        [$pjOther] = $this->createUserWithDosen('penanggung_jawab', 'pj.pdsi.ev4@yarsi.ac.id', 'Dr. PJ PDSI', 'Perpustakaan dan Sains Informasi');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ev4@yarsi.ac.id', 'Dr. Pemilik', 'Teknik Informatika');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.ev4@yarsi.ac.id', 'Dr. Kolaborator', 'Teknik Informatika');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.ev4@yarsi.ac.id', 'Staf Tendik', 'Teknik Informatika');

        $catA = $this->createCategory('ev-auth-a', 'Kategori Bukti A');
        $catB = $this->createCategory('ev-auth-b', 'Kategori Bukti B');
        $sub1 = $this->createDraftSubmission($catA, $ownerUser, $ownerDosen, 'Submission 1');
        $sub2 = $this->createDraftSubmission($catA, $ownerUser, $ownerDosen, 'Submission 2');

        app(DynamicRekognisiCollaboratorService::class)->addCollaborator($catA, $sub1, $collabDosen->id, $ownerUser);

        $fileService = app(DynamicRekognisiFileService::class);
        $uploaded = $fileService->uploadFiles($catA, $sub1, [$this->makeValidPdf('bukti-sub1.pdf')], $ownerUser);
        $file1 = $uploaded[0];

        $previewUrl = route('dynamic-rekognisi.files.preview', ['slug' => $catA->slug, 'submission' => $sub1->id, 'file' => $file1->id]);
        $downloadUrl = route('dynamic-rekognisi.files.download', ['slug' => $catA->slug, 'submission' => $sub1->id, 'file' => $file1->id]);
        $storeUrl = route('dynamic-rekognisi.files.store', ['slug' => $catA->slug, 'submission' => $sub1->id]);
        $destroyUrl = route('dynamic-rekognisi.files.destroy', ['slug' => $catA->slug, 'submission' => $sub1->id, 'file' => $file1->id]);

        // 1. Pemilik, Admin, PJ satu prodi, Tendik, dan Kolaborator dapat preview & download dengan header keamanan
        foreach ([$ownerUser, $admin, $pjSame, $tendikUser, $collabUser] as $viewer) {
            $pRes = $this->actingAs($viewer)->get($previewUrl);
            $pRes->assertStatus(200);
            $pRes->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('inline', (string) $pRes->headers->get('Content-Disposition'));

            $dRes = $this->actingAs($viewer)->get($downloadUrl);
            $dRes->assertStatus(200);
            $dRes->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('attachment', (string) $dRes->headers->get('Content-Disposition'));
        }

        // 2. PJ prodi lain & Super Admin mode ditolak (403)
        $this->actingAs($pjOther)->get($previewUrl)->assertStatus(403);
        $this->actingAs($pjOther)->get($downloadUrl)->assertStatus(403);
        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])->getJson($previewUrl)->assertStatus(403);
        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])->postJson($storeUrl, ['files' => [$this->makeValidPdf()]])->assertStatus(403);

        // 3. Kolaborator & PJ non-pemilik bersifat read-only (tidak boleh upload / delete)
        foreach ([$collabUser, $pjSame] as $readOnlyActor) {
            $this->actingAs($readOnlyActor)->postJson($storeUrl, ['files' => [$this->makeValidPdf()]])->assertStatus(403);
            $this->actingAs($readOnlyActor)->deleteJson($destroyUrl)->assertStatus(403);

            $showRes = $this->actingAs($readOnlyActor)->get(route('dynamic-rekognisi.show', ['slug' => $catA->slug, 'submission' => $sub1->id]));
            $showRes->assertStatus(200);
            $showRes->assertDontSee('id="dynamicEvidenceUploadForm"', false);
            $showRes->assertDontSee('aria-label="Hapus Bukti"', false);
        }

        // 4. IDOR lintas submission & lintas kategori menghasilkan 404
        $this->actingAs($ownerUser)->get(route('dynamic-rekognisi.files.preview', ['slug' => $catA->slug, 'submission' => $sub2->id, 'file' => $file1->id]))->assertStatus(404);
        $this->actingAs($ownerUser)->deleteJson(route('dynamic-rekognisi.files.destroy', ['slug' => $catA->slug, 'submission' => $sub2->id, 'file' => $file1->id]))->assertStatus(404);
        $this->actingAs($admin)->get(route('dynamic-rekognisi.files.download', ['slug' => $catB->slug, 'submission' => $sub1->id, 'file' => $file1->id]))->assertStatus(404);

        // 5. Status Diajukan mengunci upload/delete (mengikuti canEditSubmission)
        app(DynamicRekognisiWorkflowService::class)->submit($catA, $sub1, $ownerUser);
        $this->actingAs($ownerUser)->postJson($storeUrl, ['files' => [$this->makeValidPdf()]])->assertStatus(403);
        $this->actingAs($ownerUser)->deleteJson($destroyUrl)->assertStatus(403);
        $this->actingAs($tendikUser)->deleteJson($destroyUrl)->assertStatus(403);

        // Kembalikan ke Ditolak agar pemilik dapat mengelola bukti kembali
        app(DynamicRekognisiWorkflowService::class)->reject($catA, $sub1, $admin, 'Lengkapi lampiran.');

        // 6. Kategori Arsip menolak upload & delete tetapi tetap izinkan preview/download historis
        $catA->forceFill(['is_active' => false, 'archived_at' => now()])->save();
        $this->actingAs($collabUser)->get($previewUrl)->assertStatus(200);
        $this->actingAs($admin)->postJson($storeUrl, ['files' => [$this->makeValidPdf()]])->assertStatus(403);
        $this->actingAs($ownerUser)->deleteJson($destroyUrl)->assertStatus(403);
        $catA->forceFill(['is_active' => true, 'archived_at' => null])->save();

        // 7. Soft-delete berhasil: record di-soft-delete, file fisik tetap ada, endpoint preview/download mengembalikan 404
        $this->actingAs($ownerUser)->deleteJson($destroyUrl)->assertStatus(200);
        $this->assertSoftDeleted('dynamic_rekognisi_files', ['id' => $file1->id]);
        Storage::disk('local')->assertExists($file1->file_path);
        $this->actingAs($ownerUser)->get($previewUrl)->assertStatus(404);
        $this->actingAs($ownerUser)->get($downloadUrl)->assertStatus(404);

        // 8. File fisik hilang menghasilkan 404 bersih tanpa membocorkan path internal
        $uploaded2 = $fileService->uploadFiles($catA, $sub1, [$this->makeValidPdf('hilang.pdf')], $ownerUser);
        $file2 = $uploaded2[0];
        Storage::disk('local')->delete($file2->file_path);

        $missingRes = $this->actingAs($ownerUser)->getJson(route('dynamic-rekognisi.files.download', [
            'slug' => $catA->slug,
            'submission' => $sub1->id,
            'file' => $file2->id,
        ]));
        $missingRes->assertStatus(404);
        $this->assertStringNotContainsString($file2->file_path, (string) $missingRes->getContent());
    }
}
