<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\DynamicRekognisiSubmissionService;
use App\Services\DynamicRekognisiWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class DynamicRekognitionWorkflowTest extends TestCase
{
    use RefreshDatabase;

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

    private function createAdmin(string $email = 'admin.wf@yarsi.ac.id', bool $canSuperAdmin = false): User
    {
        return User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);
    }

    private function createCategoryWithTitleField(string $slug, string $name): FormDefinition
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
            'field_key' => 'judul_wf',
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

    private function createDraftSubmission(FormDefinition $cat, User $actor, Dosen $owner, string $title = 'Kegiatan Workflow'): DynamicRekognisiSubmission
    {
        return app(DynamicRekognisiSubmissionService::class)->createSubmission($cat, $actor, $owner, [
            'judul_wf' => $title,
        ]);
    }

    public function test_submit_draft_by_dosen_pj_admin_and_tendik_records_timestamp_syncs_search_and_notifies_verifiers(): void
    {
        $admin = $this->createAdmin('admin.wf1@yarsi.ac.id');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.wf1@yarsi.ac.id', 'Dr. PJ TI');
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.wf1@yarsi.ac.id', 'Dr. Dosen TI');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.wf1@yarsi.ac.id', 'Staf Tendik');

        $cat = $this->createCategoryWithTitleField('wf-submit', 'Kategori Submit');

        // 1. Dosen submit milik sendiri
        $subDosen = $this->createDraftSubmission($cat, $dosenUser, $dosen, 'Draft Dosen');
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $subDosen->id]))
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $subDosen->id]));

        $subDosen->refresh();
        $this->assertSame('Diajukan', $subDosen->status);
        $this->assertStringContainsString('Diajukan', (string) $subDosen->search_text);
        $tsDosen = $subDosen->workflowTimestamps();
        $this->assertNotNull($tsDosen['first_submitted_at']);
        $this->assertNotNull($tsDosen['last_submitted_at']);
        $this->assertNull($tsDosen['approved_at']);

        // Notifikasi terkirim ke Admin dan PJ satu Prodi dengan URL relatif tanpa leading slash
        $expectedUrl = 'rekognisi-dinamis/' . $cat->slug . '/' . $subDosen->id;
        $notifs = Notifikasi::where('url', $expectedUrl)->get();
        $this->assertTrue($notifs->pluck('user_id')->contains($admin->id));
        $this->assertTrue($notifs->pluck('user_id')->contains($pjUser->id));
        $this->assertFalse(str_starts_with($expectedUrl, '/'));

        // 2. PJ submit milik sendiri
        $subPj = $this->createDraftSubmission($cat, $pjUser, $pjDosen, 'Draft PJ');
        $this->actingAs($pjUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $subPj->id]))
            ->assertRedirect();
        $this->assertSame('Diajukan', $subPj->fresh()->status);

        // 3. Admin submit atas nama Dosen
        $subAdmin = $this->createDraftSubmission($cat, $admin, $dosen, 'Draft Admin');
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $subAdmin->id]))
            ->assertRedirect();
        $this->assertSame('Diajukan', $subAdmin->fresh()->status);

        // 4. Tendik submit Draft atas nama Dosen
        $subTendik = $this->createDraftSubmission($cat, $tendikUser, $dosen, 'Draft Tendik');
        $this->actingAs($tendikUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $subTendik->id]))
            ->assertRedirect();
        $this->assertSame('Diajukan', $subTendik->fresh()->status);
    }

    public function test_approve_and_reject_by_admin_and_authorized_pj_with_reason_timestamps_notifications_and_resubmit_history(): void
    {
        $admin = $this->createAdmin('admin.wf2@yarsi.ac.id');
        [$pjUser] = $this->createUserWithDosen('penanggung_jawab', 'pj.wf2@yarsi.ac.id', 'Dr. PJ TI');
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.wf2@yarsi.ac.id', 'Dr. Dosen TI');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.wf2@yarsi.ac.id', 'Staf Tendik');

        $cat = $this->createCategoryWithTitleField('wf-verify', 'Kategori Verifikasi');
        $sub = $this->createDraftSubmission($cat, $dosenUser, $dosen, 'Pengajuan Uji Verifikasi');

        // Submit awal
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect();

        // Alasan penolakan kosong ditolak (validation error), status tetap Diajukan
        $this->actingAs($pjUser)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => '   ',
            ])
            ->assertSessionHasErrors(['alasan_penolakan']);
        $this->assertSame('Diajukan', $sub->fresh()->status);

        // Reject oleh PJ berwenang dengan alasan valid
        $this->actingAs($pjUser)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => 'Dokumen pendukung belum lengkap.',
                // Upaya manipulasi identitas & status harus diabaikan
                'user_id' => $admin->id,
                'verified_by' => $admin->id,
                'status' => 'Disetujui',
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));

        $sub->refresh();
        $this->assertSame('Ditolak', $sub->status);
        $this->assertStringContainsString('Ditolak', (string) $sub->search_text);

        $rejComment = DynamicRekognisiComment::where('submission_id', $sub->id)
            ->where('comment_type', DynamicRekognisiComment::TYPE_REJECTION_REASON)
            ->firstOrFail();
        $this->assertTrue($rejComment->is_alasan_penolakan);
        $this->assertSame($pjUser->id, $rejComment->user_id);
        $this->assertSame('Dokumen pendukung belum lengkap.', $rejComment->komentar);

        // Notifikasi penolakan terkirim ke pemilik Dosen dengan URL tanpa leading slash
        $expectedUrl = 'rekognisi-dinamis/' . $cat->slug . '/' . $sub->id;
        $this->assertTrue(
            Notifikasi::where('user_id', $dosenUser->id)
                ->where('url', $expectedUrl)
                ->where('komentar', 'like', '%ditolak%')
                ->exists()
        );

        // Tendik DILARANG mengajukan ulang dari status Ditolak (403)
        $this->actingAs($tendikUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->assertSame('Ditolak', $sub->fresh()->status);

        // Dosen mengajukan ulang (Ditolak -> Diajukan): riwayat penolakan sebelumnya TIDAK boleh hilang!
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect();

        $sub->refresh();
        $this->assertSame('Diajukan', $sub->status);
        $tsAfterResubmit = $sub->workflowTimestamps();
        $this->assertNotNull($tsAfterResubmit['first_submitted_at']);
        $this->assertNotNull($tsAfterResubmit['resubmitted_at']);
        $this->assertCount(1, $tsAfterResubmit['rejection_history']);
        $this->assertSame('Dokumen pendukung belum lengkap.', $tsAfterResubmit['rejection_history'][0]['reason']);

        // Approve oleh Admin (Diajukan -> Disetujui)
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'verified_by' => $pjUser->id, // manipulasi harus diabaikan
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));

        $sub->refresh();
        $this->assertSame('Disetujui', $sub->status);
        $this->assertStringContainsString('Disetujui', (string) $sub->search_text);
        $tsApproved = $sub->workflowTimestamps();
        $this->assertNotNull($tsApproved['approved_at']);
        $this->assertSame($admin->id, $tsApproved['approved_by']['user_id']);
        $this->assertCount(1, $tsApproved['rejection_history']);

        $this->assertTrue(
            Notifikasi::where('user_id', $dosenUser->id)
                ->where('url', $expectedUrl)
                ->where('komentar', 'like', '%disetujui%')
                ->exists()
        );

        // Admin & PJ juga dapat resubmit Ditolak (uji Admin resubmit + PJ approve)
        $sub2 = $this->createDraftSubmission($cat, $admin, $dosen, 'Uji Admin Resubmit');
        $this->actingAs($admin)->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub2->id]))->assertRedirect();
        $this->actingAs($admin)->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub2->id]), ['alasan_penolakan' => 'Perlu revisi.'])->assertRedirect();
        $this->actingAs($admin)->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub2->id]))->assertRedirect();
        $this->actingAs($pjUser)->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub2->id]))->assertRedirect();
        $this->assertSame('Disetujui', $sub2->fresh()->status);
    }

    public function test_reject_rolls_back_status_when_storing_rejection_reason_fails(): void
    {
        $admin = $this->createAdmin('admin.wfrollback@yarsi.ac.id');
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.wfrollback@yarsi.ac.id', 'Dr. Rollback WF');
        $cat = $this->createCategoryWithTitleField('wf-rollback', 'Kategori Rollback');

        $sub = $this->createDraftSubmission($cat, $dosenUser, $dosen, 'Uji Rollback Reject');
        $sub->status = DynamicRekognisiSubmission::STATUS_DIAJUKAN;
        $sub->save();

        $failingWorkflow = new class(app(DynamicRekognisiSubmissionService::class)) extends DynamicRekognisiWorkflowService {
            protected function storeWorkflowComment(
                DynamicRekognisiSubmission $submission,
                User $actor,
                string $commentType,
                string $message,
                bool $isAlasanPenolakan
            ): DynamicRekognisiComment {
                throw new RuntimeException('Simulasi gagal simpan alasan penolakan');
            }
        };

        try {
            $failingWorkflow->reject($cat, $sub, $admin, 'Alasan valid tetapi DB gagal');
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi gagal simpan alasan penolakan', $e->getMessage());
        }

        // Status wajib rollback ke Diajukan dan 0 komentar penolakan tersimpan
        $this->assertSame('Diajukan', $sub->fresh()->status);
        $this->assertSame(0, DynamicRekognisiComment::where('submission_id', $sub->id)->count());
    }

    public function test_illegal_state_transitions_are_strictly_rejected(): void
    {
        $admin = $this->createAdmin('admin.wfillegal@yarsi.ac.id');
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.wfillegal@yarsi.ac.id', 'Dr. Illegal');
        $cat = $this->createCategoryWithTitleField('wf-illegal', 'Kategori Illegal');
        $sub = $this->createDraftSubmission($cat, $dosenUser, $dosen, 'Uji Transisi Ilegal');

        // 1. Draft tidak boleh langsung Disetujui atau Ditolak
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertSessionHasErrors(['status']);
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'Langsung tolak draft'])
            ->assertSessionHasErrors(['status']);
        $this->assertSame('Draft', $sub->fresh()->status);

        // 2. Diajukan tidak boleh diajukan ulang
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect();
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertSessionHasErrors(['status']);

        // 3. Disetujui: double-approve ditolak; mengikuti Legacy, Owner/Admin dapat mengajukan ulang (Disetujui -> Diajukan) dan Verifier dapat menolak (Disetujui -> Ditolak)
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect();
        $this->assertSame('Disetujui', $sub->fresh()->status);

        // Double-approve pada Disetujui ditolak
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertSessionHasErrors(['status']);
        $this->assertSame('Disetujui', $sub->fresh()->status);

        // Pemilik (Dosen) dapat mengajukan ulang dari Disetujui -> Diajukan (mengikuti Legacy)
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect();
        $this->assertSame('Diajukan', $sub->fresh()->status);

        // Setujui kembali lalu uji Verifier menolak dari Disetujui -> Ditolak (mengikuti Legacy)
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect();
        $this->assertSame('Disetujui', $sub->fresh()->status);

        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'Tolak setelah disetujui'])
            ->assertRedirect();
        $this->assertSame('Ditolak', $sub->fresh()->status);
    }

    public function test_authorization_cross_category_idor_archived_category_and_super_admin_isolation(): void
    {
        $superAdmin = $this->createAdmin('sa.wf@yarsi.ac.id', true);
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosena.wf@yarsi.ac.id', 'Dr. Dosen A', 'Teknik Informatika');
        [$dosenBUser] = $this->createUserWithDosen('dosen', 'dosenb.wf@yarsi.ac.id', 'Dr. Dosen B', 'Teknik Informatika');
        [$pjOtherProdi] = $this->createUserWithDosen('penanggung_jawab', 'pj.lain@yarsi.ac.id', 'Dr. PJ Luar', 'Perpustakaan dan Sains Informasi');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.wfauth@yarsi.ac.id', 'Staf Tendik');

        $catA = $this->createCategoryWithTitleField('wf-cat-a', 'Kategori A');
        $catB = $this->createCategoryWithTitleField('wf-cat-b', 'Kategori B');
        $sub = $this->createDraftSubmission($catA, $dosenAUser, $dosenA, 'Submission Terlindungi');

        // 1. Dosen lain & PJ lain tidak boleh submit milik Dosen A (403)
        $this->actingAs($dosenBUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->actingAs($pjOtherProdi)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertStatus(403);

        // Ajukan oleh pemilik
        $this->actingAs($dosenAUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertRedirect();

        // 2. Dosen, Tendik, dan PJ luar Prodi ditolak 403 saat approve & reject
        foreach ([$dosenAUser, $dosenBUser, $tendikUser, $pjOtherProdi] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->post(route('dynamic-rekognisi.approve', ['slug' => $catA->slug, 'submission' => $sub->id]))
                ->assertStatus(403);
            $this->actingAs($unauthorized)
                ->post(route('dynamic-rekognisi.reject', ['slug' => $catA->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'Coba tolak'])
                ->assertStatus(403);
        }

        // 3. Cross-category IDOR menghasilkan 404 pada submit, approve, reject
        $this->actingAs($superAdmin)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $catB->slug, 'submission' => $sub->id]))
            ->assertStatus(404);
        $this->actingAs($superAdmin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $catB->slug, 'submission' => $sub->id]))
            ->assertStatus(404);
        $this->actingAs($superAdmin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $catB->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'Cross cat'])
            ->assertStatus(404);

        // 4. Super Admin dalam mode super_admin terisolasi pada semua endpoint workflow
        $saSession = ['active_mode' => 'super_admin'];
        $this->actingAs($superAdmin)->withSession($saSession)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $catA->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'SA mode'])
            ->assertRedirect(route('super-admin.dashboard'));

        // 5. Kategori arsip menolak seluruh mutasi workflow (403) pada mode operasional Admin
        $catA->archive();
        $opSession = ['active_mode' => 'admin'];
        $this->actingAs($superAdmin)->withSession($opSession)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->actingAs($superAdmin)->withSession($opSession)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $catA->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->actingAs($superAdmin)->withSession($opSession)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $catA->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'Arsip'])
            ->assertStatus(403);
    }

    public function test_l1_workflow_log_and_rejection_reason_cannot_be_deleted_while_regular_comment_can(): void
    {
        $admin = $this->createAdmin('admin.l1del@yarsi.ac.id');
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.l1del@yarsi.ac.id', 'Dr. L1 Delete');
        $cat = $this->createCategoryWithTitleField('wf-l1-del', 'Kategori L1 Delete');
        $sub = $this->createDraftSubmission($cat, $dosenUser, $dosen, 'Uji Proteksi Log');

        // Buat seluruh jenis log workflow (submitted, rejection_reason, resubmitted, approved)
        $this->actingAs($dosenUser)->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))->assertRedirect();
        $this->actingAs($admin)->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), ['alasan_penolakan' => 'Alasan tidak boleh dihapus'])->assertRedirect();
        $this->actingAs($dosenUser)->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))->assertRedirect();
        $this->actingAs($admin)->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))->assertRedirect();

        $workflowLogs = DynamicRekognisiComment::where('submission_id', $sub->id)->get();
        $this->assertCount(4, $workflowLogs);

        foreach ($workflowLogs as $log) {
            $this->assertTrue($log->isWorkflowLog());
            try {
                $log->delete();
                $this->fail('Log workflow bertipe ' . $log->comment_type . ' seharusnya tidak boleh dihapus.');
            } catch (LogicException $e) {
                $this->assertStringContainsString('tidak boleh dihapus', $e->getMessage());
            }
        }
        $this->assertSame(4, DynamicRekognisiComment::where('submission_id', $sub->id)->count());

        // Komentar biasa (TYPE_COMMENT & is_alasan_penolakan = false) boleh dihapus dan masuk scopeDeletableRegularComments
        $regular = new DynamicRekognisiComment();
        $regular->submission_id = $sub->id;
        $regular->user_id = $admin->id;
        $regular->nama_lengkap = 'Admin';
        $regular->komentar = 'Komentar biasa yang boleh dihapus';
        $regular->comment_type = DynamicRekognisiComment::TYPE_COMMENT;
        $regular->is_alasan_penolakan = false;
        $regular->save();

        $this->assertFalse($regular->isWorkflowLog());
        $this->assertSame(1, DynamicRekognisiComment::where('submission_id', $sub->id)->deletableRegularComments()->count());
        $this->assertTrue($regular->delete());
        $this->assertSame(4, DynamicRekognisiComment::where('submission_id', $sub->id)->count());
    }

    public function test_l2_flash_message_and_l3_max_reason_inactive_category_pj_resubmit_and_ditolak_illegal_transitions(): void
    {
        $admin = $this->createAdmin('admin.l2l3@yarsi.ac.id');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.l2l3@yarsi.ac.id', 'Dr. PJ Resubmit');
        $cat = $this->createCategoryWithTitleField('wf-l2-l3', 'Kategori L2 L3');
        $sub = $this->createDraftSubmission($cat, $pjUser, $pjDosen, 'Pengajuan PJ Milik Sendiri');

        // 1. L2: Submit pertama dari Draft menghasilkan flash "berhasil diajukan untuk diverifikasi"
        $this->actingAs($pjUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertSessionHas('success', 'Pengajuan Kategori L2 L3 berhasil diajukan untuk diverifikasi.');

        // 2. L3: Alasan penolakan > 2000 karakter ditolak, tepat 2000 karakter diterima
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => str_repeat('A', 2001),
            ])
            ->assertSessionHasErrors(['alasan_penolakan']);
        $this->assertSame('Diajukan', $sub->fresh()->status);

        $exact2000 = str_repeat('B', 2000);
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => $exact2000,
            ])
            ->assertRedirect();
        $this->assertSame('Ditolak', $sub->fresh()->status);

        // 3. L3: Transisi ilegal Ditolak -> Ditolak ditolak; mengikuti Legacy, Ditolak -> Disetujui oleh verifikator diizinkan
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => 'Coba tolak ulang status Ditolak',
            ])
            ->assertSessionHasErrors(['status']);
        $this->assertSame('Ditolak', $sub->fresh()->status);

        // 4. L2 & L3: PJ melakukan resubmit atas pengajuan miliknya berstatus Ditolak -> flash "diajukan ulang" & riwayat penolakan terjaga
        $this->actingAs($pjUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertSessionHas('success', 'Pengajuan Kategori L2 L3 berhasil diajukan ulang untuk diverifikasi.');

        $sub->refresh();
        $this->assertSame('Diajukan', $sub->status);
        $ts = $sub->workflowTimestamps();
        $this->assertNotNull($ts['resubmitted_at']);
        $this->assertCount(1, $ts['rejection_history']);
        $this->assertSame($exact2000, $ts['rejection_history'][0]['reason']);

        // 5. L3: Kategori nonaktif tanpa archived_at (is_active = false, archived_at = null) menolak seluruh aksi workflow (403)
        $cat->is_active = false;
        $cat->archived_at = null;
        $cat->save();

        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => 'Kategori nonaktif',
            ])
            ->assertStatus(403);
    }
}
