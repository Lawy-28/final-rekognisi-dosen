<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\User;
use App\Services\DynamicRekognisiCollaboratorService;
use App\Services\DynamicRekognisiSubmissionService;
use App\Services\DynamicRekognisiWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DynamicRekognitionWorkflowUiTest extends TestCase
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

    private function createAdmin(string $email = 'admin.wfui@yarsi.ac.id', bool $canSuperAdmin = false): User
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
            'field_key' => 'judul_wfui',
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

    private function createDraftSubmission(FormDefinition $cat, User $actor, Dosen $owner, string $title = 'Data Workflow UI'): DynamicRekognisiSubmission
    {
        return app(DynamicRekognisiSubmissionService::class)->createSubmission($cat, $actor, $owner, [
            'judul_wfui' => $title,
        ]);
    }

    public function test_workflow_ui_buttons_render_strictly_by_role_status_and_archive_state(): void
    {
        $admin = $this->createAdmin('admin.ui1@yarsi.ac.id');
        $superAdmin = $this->createAdmin('sa.ui1@yarsi.ac.id', true);
        [$pjSame] = $this->createUserWithDosen('penanggung_jawab', 'pj.ti.ui1@yarsi.ac.id', 'Dr. PJ TI', 'Teknik Informatika');
        [$pjOther] = $this->createUserWithDosen('penanggung_jawab', 'pj.pdsi.ui1@yarsi.ac.id', 'Dr. PJ PDSI', 'Perpustakaan dan Sains Informasi');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ui1@yarsi.ac.id', 'Dr. Pemilik', 'Teknik Informatika');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.ui1@yarsi.ac.id', 'Dr. Kolaborator', 'Teknik Informatika');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.ui1@yarsi.ac.id', 'Staf Tendik', 'Teknik Informatika');

        $cat = $this->createCategory('wfui-roles', 'Kategori Workflow UI');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Uji Role UI');
        app(DynamicRekognisiCollaboratorService::class)->addCollaborator($cat, $sub, $collabDosen->id, $ownerUser);

        $showUrl = route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]);

        // 1. Status DRAFT
        // Pemilik, Admin, Tendik melihat tombol Ajukan; tidak melihat Ajukan Ulang / Setujui / Tolak
        foreach ([$ownerUser, $admin, $tendikUser] as $actor) {
            $res = $this->actingAs($actor)->get($showUrl);
            $res->assertStatus(200);
            $res->assertSee('id="btnDynamicWorkflowSubmit"', false);
            $res->assertDontSee('id="btnDynamicWorkflowResubmit"', false);
            $res->assertDontSee('id="btnDynamicWorkflowApprove"', false);
            $res->assertDontSee('id="btnDynamicWorkflowRejectToggle"', false);
        }

        // Kolaborator & PJ (bukan pemilik) tidak melihat tombol mutasi workflow saat Draft
        foreach ([$collabUser, $pjSame] as $actor) {
            $res = $this->actingAs($actor)->get($showUrl);
            $res->assertStatus(200);
            $res->assertDontSee('id="dynamicWorkflowActionsCard"', false);
        }

        // PJ prodi lain ditolak (403); Super Admin mode dialihkan/ditolak dan tidak boleh mengakses detail/workflow
        $this->actingAs($pjOther)->get($showUrl)->assertStatus(403);
        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])->get($showUrl)->assertStatus(302);
        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])
            ->postJson(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);

        // 2. Status DIAJUKAN
        app(DynamicRekognisiWorkflowService::class)->submit($cat, $sub, $ownerUser);

        // Admin & PJ satu prodi melihat Setujui & Tolak
        foreach ([$admin, $pjSame] as $verifier) {
            $res = $this->actingAs($verifier)->get($showUrl);
            $res->assertStatus(200);
            $res->assertSee('id="btnDynamicWorkflowApprove"', false);
            $res->assertSee('id="btnDynamicWorkflowRejectToggle"', false);
            $res->assertSee('id="dynamicWorkflowRejectForm"', false);
            $res->assertDontSee('id="btnDynamicWorkflowSubmit"', false);
        }

        // Pemilik, Kolaborator, Tendik tidak melihat tombol aksi workflow saat Diajukan
        foreach ([$ownerUser, $collabUser, $tendikUser] as $actor) {
            $res = $this->actingAs($actor)->get($showUrl);
            $res->assertStatus(200);
            $res->assertDontSee('id="dynamicWorkflowActionsCard"', false);
        }

        // 3. Status DITOLAK
        app(DynamicRekognisiWorkflowService::class)->reject($cat, $sub, $pjSame, 'Bukti kurang lengkap.');

        // Pemilik melihat Ajukan (resubmit) tanpa Setujui; Admin FTI melihat Ajukan + Setujui (mengikuti Legacy) tanpa Tolak ulang
        $ownerDitolakRes = $this->actingAs($ownerUser)->get($showUrl);
        $ownerDitolakRes->assertStatus(200);
        $ownerDitolakRes->assertSee('id="btnDynamicWorkflowResubmit"', false);
        $ownerDitolakRes->assertDontSee('id="btnDynamicWorkflowSubmit"', false);
        $ownerDitolakRes->assertDontSee('id="btnDynamicWorkflowApprove"', false);
        $ownerDitolakRes->assertDontSee('id="btnDynamicWorkflowRejectToggle"', false);

        $adminDitolakRes = $this->actingAs($admin)->get($showUrl);
        $adminDitolakRes->assertStatus(200);
        $adminDitolakRes->assertSee('id="btnDynamicWorkflowResubmit"', false);
        $adminDitolakRes->assertSee('id="btnDynamicWorkflowApprove"', false);
        $adminDitolakRes->assertDontSee('id="btnDynamicWorkflowRejectToggle"', false);

        // Tendik & Kolaborator TIDAK melihat tombol Ajukan Ulang saat Ditolak
        // F-05: Tendik pada Ditolak melihat shortcut Ubah di action bar, tetapi tidak boleh Ajukan Ulang
        $resTendikDitolak = $this->actingAs($tendikUser)->get($showUrl);
        $resTendikDitolak->assertStatus(200);
        $resTendikDitolak->assertSee('id="btnUbahDynamicShortcut"', false);
        $resTendikDitolak->assertDontSee('id="btnDynamicWorkflowResubmit"', false);

        // Kolaborator tetap read-only tanpa action bar sama sekali
        $resCollabDitolak = $this->actingAs($collabUser)->get($showUrl);
        $resCollabDitolak->assertStatus(200);
        $resCollabDitolak->assertDontSee('id="btnDynamicWorkflowResubmit"', false);
        $resCollabDitolak->assertDontSee('id="dynamicWorkflowActionsCard"', false);

        // 4. Kategori Arsip menyembunyikan seluruh tombol workflow bahkan untuk Admin & Pemilik
        $cat->forceFill(['is_active' => false, 'archived_at' => now()])->save();
        foreach ([$admin, $ownerUser] as $actor) {
            $res = $this->actingAs($actor)->get($showUrl);
            $res->assertStatus(200);
            $res->assertDontSee('id="dynamicWorkflowActionsCard"', false);
            $res->assertSee('id="dynamicWorkflowHistoryCard"', false);
        }
    }

    public function test_workflow_json_endpoints_full_lifecycle_validation_double_submit_and_idor(): void
    {
        $admin = $this->createAdmin('admin.ui2@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ui2@yarsi.ac.id', 'Dr. Siklus');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.ui2@yarsi.ac.id', 'Staf Tendik');
        [$otherUser] = $this->createUserWithDosen('dosen', 'other.ui2@yarsi.ac.id', 'Dr. Orang Lain');

        $catA = $this->createCategory('wfui-cat-a', 'Kategori Siklus A');
        $catB = $this->createCategory('wfui-cat-b', 'Kategori Siklus B');
        $sub = $this->createDraftSubmission($catA, $ownerUser, $ownerDosen, 'Siklus Lengkap');

        $submitUrl = route('dynamic-rekognisi.submit', ['slug' => $catA->slug, 'submission' => $sub->id]);
        $approveUrl = route('dynamic-rekognisi.approve', ['slug' => $catA->slug, 'submission' => $sub->id]);
        $rejectUrl = route('dynamic-rekognisi.reject', ['slug' => $catA->slug, 'submission' => $sub->id]);

        // 1. Submit via JSON oleh pemilik berhasil
        $this->actingAs($ownerUser)
            ->postJson($submitUrl)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Diajukan',
                'is_resubmit' => false,
            ]);

        // Double-submit ditolak (422) dan tidak menambah log ganda
        $this->actingAs($ownerUser)->postJson($submitUrl)->assertStatus(422);
        $this->assertSame(
            1,
            DynamicRekognisiComment::where('submission_id', $sub->id)
                ->where('comment_type', DynamicRekognisiComment::TYPE_STATUS_SUBMITTED)
                ->count()
        );

        // 2. Reject gagal tanpa alasan & gagal jika > 2000 karakter
        $this->actingAs($admin)->postJson($rejectUrl, ['alasan_penolakan' => '   '])->assertStatus(422);
        $this->actingAs($admin)->postJson($rejectUrl, ['alasan_penolakan' => str_repeat('x', 2001)])->assertStatus(422);

        // Pengguna non-verifikator ditolak (403)
        $this->actingAs($otherUser)->postJson($rejectUrl, ['alasan_penolakan' => 'Tidak sah'])->assertStatus(403);

        // 3. Reject sukses via JSON dengan payload XSS untuk diuji escaping-nya di UI
        $xssReason = '<script>alert("xss-reject")</script> Mohon perbaiki tanggal kegiatan.';
        $this->actingAs($admin)
            ->postJson($rejectUrl, ['alasan_penolakan' => $xssReason])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Ditolak',
            ]);

        // Tendik tidak boleh resubmit saat Ditolak (403)
        $this->actingAs($tendikUser)->postJson($submitUrl)->assertStatus(403);

        // 4. Resubmit via JSON oleh pemilik berhasil & riwayat penolakan tetap utuh
        $this->actingAs($ownerUser)
            ->postJson($submitUrl)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Diajukan',
                'is_resubmit' => true,
            ]);

        // 5. Approve via JSON oleh Admin berhasil; approve kedua ditolak (422)
        $this->actingAs($admin)
            ->postJson($approveUrl)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Disetujui',
            ]);
        $this->actingAs($admin)->postJson($approveUrl)->assertStatus(422);

        // 6. Verifikasi UI menampilkan riwayat, timestamp, alasan penolakan ter-escape, tanpa tombol hapus log
        $showRes = $this->actingAs($ownerUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $catA->slug, 'submission' => $sub->id]));
        $showRes->assertStatus(200);
        $showRes->assertSee('id="dynamicWorkflowHistoryCard"', false);
        $showRes->assertSee('id="dynamicRejectionReasonsList"', false);
        $showRes->assertSee('Diajukan Ulang');
        $showRes->assertSee('Disetujui Oleh');
        $showRes->assertDontSee('<script>alert("xss-reject")</script>', false);
        $showRes->assertSee('&lt;script&gt;alert(&quot;xss-reject&quot;)&lt;/script&gt;', false);
        // Mengikuti Legacy: saat Disetujui, Pemilik tetap melihat tombol Ajukan (pengajuan ulang) dan tidak melihat tombol Setujui/Tolak
        $showRes->assertSee('id="btnDynamicWorkflowResubmit"', false);
        $showRes->assertDontSee('id="btnDynamicWorkflowApprove"', false);
        $showRes->assertDontSee('id="btnDynamicWorkflowRejectToggle"', false);
        $showRes->assertDontSee('aria-label="Hapus Komentar"', false);

        // 7. Workflow log tidak bisa dihapus via endpoint komentar
        $rejectionLog = DynamicRekognisiComment::where('submission_id', $sub->id)
            ->where('comment_type', DynamicRekognisiComment::TYPE_REJECTION_REASON)
            ->firstOrFail();
        $this->actingAs($admin)
            ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                'slug' => $catA->slug,
                'submission' => $sub->id,
                'comment' => $rejectionLog->id,
            ]))
            ->assertStatus(403);

        // 8. IDOR lintas kategori ditolak (404)
        $this->actingAs($admin)
            ->postJson(route('dynamic-rekognisi.approve', ['slug' => $catB->slug, 'submission' => $sub->id]))
            ->assertStatus(404);
    }
}
