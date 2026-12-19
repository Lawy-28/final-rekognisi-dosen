<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\DynamicRekognisiCollaboratorService;
use App\Services\DynamicRekognisiCommentService;
use App\Services\DynamicRekognisiSubmissionService;
use App\Services\DynamicRekognisiWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DynamicRekognitionCommentsAndCollaborationTest extends TestCase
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

    private function createAdmin(string $email = 'admin.4b3@yarsi.ac.id', bool $canSuperAdmin = false): User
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
            'field_key' => 'judul_4b3',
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

    private function createDraftSubmission(FormDefinition $cat, User $actor, Dosen $owner, string $title = 'Kegiatan 4B.3'): DynamicRekognisiSubmission
    {
        return app(DynamicRekognisiSubmissionService::class)->createSubmission($cat, $actor, $owner, [
            'judul_4b3' => $title,
        ]);
    }

    public function test_authorized_verifiers_can_add_and_delete_regular_comments_and_notify_owner_without_polluting_workflow(): void
    {
        $admin = $this->createAdmin('admin.c1@yarsi.ac.id');
        [$pjSame, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.ti.c1@yarsi.ac.id', 'Dr. PJ TI', 'Teknik Informatika');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.c1@yarsi.ac.id', 'Dr. Pemilik', 'Teknik Informatika');

        $cat = $this->createCategoryWithTitleField('cat-comment-1', 'Kategori Komentar');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Artikel Dinamis');

        $tsBefore = $sub->workflowTimestamps();

        // Admin menambah komentar (form redirect)
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'komentar' => '   Mohon lengkapi bukti kegiatan.   ',
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));

        $commentAdmin = DynamicRekognisiComment::where('submission_id', $sub->id)->firstOrFail();
        $this->assertSame('Mohon lengkapi bukti kegiatan.', $commentAdmin->komentar);
        $this->assertSame(DynamicRekognisiComment::TYPE_COMMENT, $commentAdmin->comment_type);
        $this->assertFalse($commentAdmin->is_alasan_penolakan);
        $this->assertSame($admin->id, $commentAdmin->user_id);

        // Status dan workflowTimestamps tidak tercemar
        $sub->refresh();
        $this->assertSame(DynamicRekognisiSubmission::STATUS_DRAFT, $sub->status);
        $this->assertSame($tsBefore, $sub->workflowTimestamps());

        // Notifikasi terkirim ke pemilik dengan URL relatif tanpa leading slash
        $expectedUrl = 'rekognisi-dinamis/' . $cat->slug . '/' . $sub->id;
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $ownerUser->id,
            'url' => $expectedUrl,
        ]);
        $this->assertFalse(str_starts_with($expectedUrl, '/'));

        // PJ satu prodi menambah komentar via JSON
        $resPj = $this->actingAs($pjSame)
            ->postJson(route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'komentar' => 'Catatan dari PJ Prodi TI.',
            ]);
        $resPj->assertStatus(200);
        $pjCommentId = (int) $resPj->json('comment_id');

        // Halaman detail memuat komentar biasa secara aman
        $showRes = $this->actingAs($ownerUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));
        $showRes->assertStatus(200);
        $showRes->assertViewHas('comments', fn ($comments) => $comments->count() === 2);

        // PJ satu prodi menghapus komentar biasa
        $this->actingAs($pjSame)
            ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'comment' => $pjCommentId,
            ]))
            ->assertStatus(200);

        $this->assertDatabaseMissing('dynamic_rekognisi_comments', ['id' => $pjCommentId]);
        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $commentAdmin->id]);

        // PJ mengomentari pengajuan miliknya sendiri -> tidak mengirim self-notification
        $subPj = $this->createDraftSubmission($cat, $pjSame, $pjDosen, 'Pengajuan Milik PJ');
        $notifCountBefore = Notifikasi::where('user_id', $pjSame->id)->count();
        $this->actingAs($pjSame)
            ->postJson(route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $subPj->id]), [
                'komentar' => 'Catatan pribadi verifikator.',
            ])
            ->assertStatus(200);
        $this->assertSame($notifCountBefore, Notifikasi::where('user_id', $pjSame->id)->count());
    }

    public function test_unauthorized_roles_cannot_add_or_delete_comments(): void
    {
        $admin = $this->createAdmin('admin.c2@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.c2@yarsi.ac.id', 'Dr. Pemilik', 'Teknik Informatika');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.c2@yarsi.ac.id', 'Dr. Kolaborator', 'Teknik Informatika');
        [$otherDosenUser] = $this->createUserWithDosen('dosen', 'other.c2@yarsi.ac.id', 'Dr. Lain', 'Teknik Informatika');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.c2@yarsi.ac.id', 'Staf Tendik', 'Teknik Informatika');
        [$pjOtherProdi] = $this->createUserWithDosen('penanggung_jawab', 'pj.pdsi.c2@yarsi.ac.id', 'Dr. PJ PDSI', 'Perpustakaan dan Sains Informasi');

        $cat = $this->createCategoryWithTitleField('cat-comment-2', 'Kategori Komentar Auth');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Data Auth');

        app(DynamicRekognisiCollaboratorService::class)->addCollaborator($cat, $sub, $collabDosen->id, $ownerUser);
        $comment = app(DynamicRekognisiCommentService::class)->addComment($cat, $sub, $admin, 'Komentar Admin');

        $unauthorizedUsers = [$ownerUser, $collabUser, $otherDosenUser, $tendikUser, $pjOtherProdi];
        foreach ($unauthorizedUsers as $actor) {
            $this->actingAs($actor)
                ->postJson(route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                    'komentar' => 'Coba tambah komentar.',
                ])
                ->assertStatus(403);

            $this->actingAs($actor)
                ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                    'slug' => $cat->slug,
                    'submission' => $sub->id,
                    'comment' => $comment->id,
                ]))
                ->assertStatus(403);
        }

        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $comment->id]);
    }

    public function test_comment_validation_and_mass_assignment_manipulation_are_enforced(): void
    {
        $admin = $this->createAdmin('admin.c3@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.c3@yarsi.ac.id', 'Dr. Validasi');

        $cat = $this->createCategoryWithTitleField('cat-comment-3', 'Kategori Validasi Komentar');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Data Validasi');
        $url = route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $sub->id]);

        // Kosong & hanya spasi ditolak (422)
        $this->actingAs($admin)->postJson($url, ['komentar' => ''])->assertStatus(422);
        $this->actingAs($admin)->postJson($url, ['komentar' => '     '])->assertStatus(422);

        // Lebih dari 2000 karakter ditolak (422), tepat 2000 karakter diterima (200)
        $this->actingAs($admin)->postJson($url, ['komentar' => str_repeat('a', 2001)])->assertStatus(422);
        $this->actingAs($admin)->postJson($url, ['komentar' => str_repeat('é', 2000)])->assertStatus(200);

        // Manipulasi user_id, submission_id, comment_type, is_alasan_penolakan ditolak (403)
        $this->actingAs($admin)->postJson($url, [
            'komentar' => 'Coba spoof user_id',
            'user_id' => $ownerUser->id,
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson($url, [
            'komentar' => 'Coba spoof submission_id',
            'submission_id' => 999999,
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson($url, [
            'komentar' => 'Coba spoof comment_type',
            'comment_type' => DynamicRekognisiComment::TYPE_STATUS_APPROVED,
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson($url, [
            'komentar' => 'Coba spoof rejection flag',
            'is_alasan_penolakan' => true,
        ])->assertStatus(403);
    }

    public function test_workflow_logs_rejection_reasons_and_cross_submission_comments_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin('admin.c4@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.c4@yarsi.ac.id', 'Dr. Proteksi');

        $catA = $this->createCategoryWithTitleField('cat-comment-a', 'Kategori A');
        $catB = $this->createCategoryWithTitleField('cat-comment-b', 'Kategori B');

        $sub1 = $this->createDraftSubmission($catA, $ownerUser, $ownerDosen, 'Submission 1');
        $sub2 = $this->createDraftSubmission($catA, $ownerUser, $ownerDosen, 'Submission 2');

        $workflow = app(DynamicRekognisiWorkflowService::class);
        $workflow->submit($catA, $sub1, $ownerUser);
        $workflow->reject($catA, $sub1, $admin, 'Dokumen pendukung kurang jelas.');

        $submitLog = DynamicRekognisiComment::where('submission_id', $sub1->id)
            ->where('comment_type', DynamicRekognisiComment::TYPE_STATUS_SUBMITTED)
            ->firstOrFail();
        $rejectionLog = DynamicRekognisiComment::where('submission_id', $sub1->id)
            ->where('comment_type', DynamicRekognisiComment::TYPE_REJECTION_REASON)
            ->firstOrFail();

        // Log workflow dan alasan penolakan tidak boleh dihapus (403)
        $this->actingAs($admin)
            ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                'slug' => $catA->slug,
                'submission' => $sub1->id,
                'comment' => $submitLog->id,
            ]))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                'slug' => $catA->slug,
                'submission' => $sub1->id,
                'comment' => $rejectionLog->id,
            ]))
            ->assertStatus(403);

        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $submitLog->id]);
        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $rejectionLog->id]);

        // Komentar milik sub2 tidak dapat dihapus melalui URL sub1 (IDOR -> 404)
        $commentSub2 = app(DynamicRekognisiCommentService::class)->addComment($catA, $sub2, $admin, 'Komentar Sub 2');
        $this->actingAs($admin)
            ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                'slug' => $catA->slug,
                'submission' => $sub1->id,
                'comment' => $commentSub2->id,
            ]))
            ->assertStatus(404);
        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $commentSub2->id]);

        // Akses lintas kategori (catB dengan sub2 milik catA -> 404)
        $this->actingAs($admin)
            ->postJson(route('dynamic-rekognisi.comments.store', ['slug' => $catB->slug, 'submission' => $sub2->id]), [
                'komentar' => 'Lintas kategori',
            ])
            ->assertStatus(404);
    }

    public function test_collaborator_management_follows_legacy_rules_grants_read_only_access_and_blocks_escalation(): void
    {
        $admin = $this->createAdmin('admin.col1@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.col1@yarsi.ac.id', 'Dr. Pemilik');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.col1@yarsi.ac.id', 'Dr. Kolaborator');
        [$otherUser, $otherDosen] = $this->createUserWithDosen('dosen', 'other.col1@yarsi.ac.id', 'Dr. Lain');
        [$pjUser] = $this->createUserWithDosen('penanggung_jawab', 'pj.col1@yarsi.ac.id', 'Dr. PJ');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.col1@yarsi.ac.id', 'Staf Tendik');

        $cat = $this->createCategoryWithTitleField('cat-collab-1', 'Kategori Kolaborasi');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Penelitian Kolaboratif');

        // Sebelum ditambahkan, collabUser tidak dapat melihat detail (403)
        $this->actingAs($collabUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);

        // PJ non-pemilik, Tendik, dan Dosen lain ditolak menambah kolaborator (403)
        foreach ([$pjUser, $tendikUser, $otherUser] as $actor) {
            $this->actingAs($actor)
                ->postJson(route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                    'dosen_id' => $collabDosen->id,
                ])
                ->assertStatus(403);
        }

        // Pemilik menambahkan kolaborator -> berhasil (200) & kirim notifikasi
        $addRes = $this->actingAs($ownerUser)
            ->postJson(route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'dosen_id' => $collabDosen->id,
            ]);
        $addRes->assertStatus(200);
        $collaboratorId = (int) $addRes->json('collaborator_id');

        $this->assertDatabaseHas('dynamic_rekognisi_collaborators', [
            'id' => $collaboratorId,
            'submission_id' => $sub->id,
            'user_id' => $collabUser->id,
            'dosen_id' => $collabDosen->id,
            'added_by' => $ownerUser->id,
        ]);

        $expectedUrl = 'rekognisi-dinamis/' . $cat->slug . '/' . $sub->id;
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $collabUser->id,
            'url' => $expectedUrl,
        ]);

        // Kolaborator kini dapat melihat detail & listing, tetapi TIDAK boleh edit/submit/approve/reject/kelola kolaborator
        $this->actingAs($collabUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(200)
            ->assertViewHas('collaborators', fn ($list) => $list->count() === 1);

        $this->actingAs($collabUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);

        $this->actingAs($collabUser)
            ->post(route('dynamic-rekognisi.submit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);

        $this->actingAs($collabUser)
            ->post(route('dynamic-rekognisi.approve', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);

        $this->actingAs($collabUser)
            ->post(route('dynamic-rekognisi.reject', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'alasan_penolakan' => 'Coba tolak',
            ])
            ->assertStatus(403);

        $this->actingAs($collabUser)
            ->postJson(route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'dosen_id' => $otherDosen->id,
            ])
            ->assertStatus(403);

        // Admin juga berwenang menghapus & menambah kolaborator
        $this->actingAs($admin)
            ->deleteJson(route('dynamic-rekognisi.collaborators.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'collaborator' => $collaboratorId,
            ]))
            ->assertStatus(200);

        $this->assertDatabaseMissing('dynamic_rekognisi_collaborators', ['id' => $collaboratorId]);
    }

    public function test_collaborator_validation_blocks_self_duplicate_invalid_dosen_idor_and_mass_assignment(): void
    {
        $admin = $this->createAdmin('admin.col2@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.col2@yarsi.ac.id', 'Dr. Pemilik 2');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.col2@yarsi.ac.id', 'Dr. Kolaborator 2');

        $cat = $this->createCategoryWithTitleField('cat-collab-2', 'Kategori Validasi Kolaborator');
        $sub1 = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Sub 1');
        $sub2 = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Sub 2');

        $url1 = route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $sub1->id]);

        // Self-collaboration ditolak (422)
        $this->actingAs($ownerUser)->postJson($url1, ['dosen_id' => $ownerDosen->id])->assertStatus(422);

        // Dosen tidak ada ditolak (422)
        $this->actingAs($ownerUser)->postJson($url1, ['dosen_id' => 999999])->assertStatus(422);

        // Dosen tanpa akun user valid ditolak (ValidationException -> 422)
        $serviceWithOrphanDosen = new class extends DynamicRekognisiCollaboratorService {
            protected function resolveTargetDosen(int $targetDosenId): ?Dosen
            {
                $dosen = new Dosen();
                $dosen->id = $targetDosenId;
                $dosen->setRelation('user', null);

                return $dosen;
            }
        };
        try {
            $serviceWithOrphanDosen->addCollaborator($cat, $sub1, 888888, $ownerUser);
            $this->fail('Dosen tanpa akun user valid seharusnya ditolak dengan ValidationException.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('dosen_id', $e->errors());
        }

        // Tambah pertama berhasil (200), duplikasi ditolak (422)
        $this->actingAs($ownerUser)->postJson($url1, ['dosen_id' => $collabDosen->id])->assertStatus(200);
        $this->actingAs($ownerUser)->postJson($url1, ['dosen_id' => $collabDosen->id])->assertStatus(422);
        $this->assertSame(1, DynamicRekognisiCollaborator::where('submission_id', $sub1->id)->count());

        // Manipulasi submission_id, user_id, added_by ditolak (403)
        $this->actingAs($admin)->postJson($url1, [
            'dosen_id' => $collabDosen->id,
            'submission_id' => $sub2->id,
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson($url1, [
            'dosen_id' => $collabDosen->id,
            'user_id' => $ownerUser->id,
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson($url1, [
            'dosen_id' => $collabDosen->id,
            'added_by' => $ownerUser->id,
        ])->assertStatus(403);

        // IDOR: hapus kolaborator milik sub1 melalui URL sub2 ditolak (404)
        $collabOnSub1 = DynamicRekognisiCollaborator::where('submission_id', $sub1->id)->firstOrFail();
        $this->actingAs($ownerUser)
            ->deleteJson(route('dynamic-rekognisi.collaborators.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub2->id,
                'collaborator' => $collabOnSub1->id,
            ]))
            ->assertStatus(404);
        $this->assertDatabaseHas('dynamic_rekognisi_collaborators', ['id' => $collabOnSub1->id]);
    }

    public function test_archived_or_inactive_category_blocks_comment_and_collaborator_mutations(): void
    {
        $admin = $this->createAdmin('admin.arch@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.arch@yarsi.ac.id', 'Dr. Arsip');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.arch@yarsi.ac.id', 'Dr. Kolab Arsip');

        $cat = $this->createCategoryWithTitleField('cat-archived-4b3', 'Kategori Arsip 4B3');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Data Arsip');

        $existingComment = app(DynamicRekognisiCommentService::class)->addComment($cat, $sub, $admin, 'Komentar Sebelum Arsip');
        $existingCollab = app(DynamicRekognisiCollaboratorService::class)->addCollaborator($cat, $sub, $collabDosen->id, $ownerUser);

        // Arsipkan kategori
        $cat->forceFill(['is_active' => false, 'archived_at' => now()])->save();

        // Akses baca tetap tersedia (200)
        $this->actingAs($collabUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(200);

        // Semua mutasi komentar & kolaborator ditolak (403)
        $this->actingAs($admin)
            ->postJson(route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'komentar' => 'Komentar saat arsip',
            ])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->deleteJson(route('dynamic-rekognisi.comments.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'comment' => $existingComment->id,
            ]))
            ->assertStatus(403);

        $this->actingAs($ownerUser)
            ->postJson(route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'dosen_id' => $collabDosen->id,
            ])
            ->assertStatus(403);

        $this->actingAs($ownerUser)
            ->deleteJson(route('dynamic-rekognisi.collaborators.destroy', [
                'slug' => $cat->slug,
                'submission' => $sub->id,
                'collaborator' => $existingCollab->id,
            ]))
            ->assertStatus(403);
    }

    public function test_notifications_are_not_sent_when_comment_or_collaborator_transaction_rolls_back(): void
    {
        $admin = $this->createAdmin('admin.rb@yarsi.ac.id');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.rb@yarsi.ac.id', 'Dr. Rollback');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.rb@yarsi.ac.id', 'Dr. Kolab Rollback');

        $cat = $this->createCategoryWithTitleField('cat-rollback-4b3', 'Kategori Rollback 4B3');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Data Rollback');

        $failingCommentService = new class extends DynamicRekognisiCommentService {
            protected function storeRegularCommentRecord(
                DynamicRekognisiSubmission $submission,
                User $actor,
                string $trimmedComment
            ): DynamicRekognisiComment {
                parent::storeRegularCommentRecord($submission, $actor, $trimmedComment);
                throw new RuntimeException('Simulasi gagal simpan komentar.');
            }
        };

        try {
            $failingCommentService->addComment($cat, $sub, $admin, 'Komentar rollback');
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(0, DynamicRekognisiComment::where('submission_id', $sub->id)->count());
        $this->assertSame(0, Notifikasi::where('user_id', $ownerUser->id)->count());

        $failingCollabService = new class extends DynamicRekognisiCollaboratorService {
            protected function storeCollaboratorRecord(
                DynamicRekognisiSubmission $submission,
                Dosen $targetDosen,
                User $actor
            ): DynamicRekognisiCollaborator {
                parent::storeCollaboratorRecord($submission, $targetDosen, $actor);
                throw new RuntimeException('Simulasi gagal simpan kolaborator.');
            }
        };

        try {
            $failingCollabService->addCollaborator($cat, $sub, $collabDosen->id, $ownerUser);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(0, DynamicRekognisiCollaborator::where('submission_id', $sub->id)->count());
        $this->assertSame(0, Notifikasi::where('user_id', $collabUser->id)->count());
    }

    public function test_detail_ui_renders_comments_and_collaborators_with_xss_escaping_and_role_based_controls(): void
    {
        $admin = $this->createAdmin('admin.ui4b4@yarsi.ac.id');
        [$pjSame, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.ui4b4@yarsi.ac.id', 'Dr. PJ UI', 'Teknik Informatika');
        [$ownerUser, $ownerDosen] = $this->createUserWithDosen('dosen', 'owner.ui4b4@yarsi.ac.id', 'Dr. Pemilik UI', 'Teknik Informatika');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.ui4b4@yarsi.ac.id', 'Dr. Kolaborator UI', 'Teknik Informatika');
        [$candidateUser, $candidateDosen] = $this->createUserWithDosen('dosen', 'cand.ui4b4@yarsi.ac.id', 'Dr. Kandidat UI', 'Teknik Informatika');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.ui4b4@yarsi.ac.id', 'Staf Tendik UI', 'Teknik Informatika');

        $cat = $this->createCategoryWithTitleField('cat-ui-4b4', 'Kategori UI 4B4');
        $sub = $this->createDraftSubmission($cat, $ownerUser, $ownerDosen, 'Data UI 4B4');

        // Tambah komentar berisi payload XSS + workflow log (alasan penolakan) untuk memastikan pemisahan UI
        $xssComment = app(DynamicRekognisiCommentService::class)->addComment(
            $cat,
            $sub,
            $admin,
            '<script>alert("xss-komentar")</script> Catatan aman.'
        );
        app(DynamicRekognisiWorkflowService::class)->submit($cat, $sub, $ownerUser);
        app(DynamicRekognisiWorkflowService::class)->reject($cat, $sub, $admin, 'Alasan penolakan sistem');
        $collabRecord = app(DynamicRekognisiCollaboratorService::class)->addCollaborator($cat, $sub, $collabDosen->id, $ownerUser);

        $rejectionLog = DynamicRekognisiComment::where('submission_id', $sub->id)
            ->where('comment_type', DynamicRekognisiComment::TYPE_REJECTION_REASON)
            ->firstOrFail();

        $showUrl = route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]);

        // 1. Admin operasional: melihat form komentar, tombol hapus komentar biasa, form kolaborator, tombol hapus kolaborator, XSS ter-escape
        $adminRes = $this->actingAs($admin)->get($showUrl);
        $adminRes->assertStatus(200);
        $adminRes->assertSee('id="dynamicCommentForm"', false);
        $adminRes->assertSee('aria-label="Hapus Komentar"', false);
        $adminRes->assertSee('deleteDynamicComment(' . $xssComment->id . ')', false);
        $adminRes->assertDontSee('<script>alert("xss-komentar")</script>', false);
        $adminRes->assertSee('&lt;script&gt;alert(&quot;xss-komentar&quot;)&lt;/script&gt;', false);
        // Log workflow/penolakan tidak masuk koleksi komentar biasa & tidak pernah mendapat tombol hapus
        $adminRes->assertViewHas('comments', fn ($comments) => $comments->count() === 1);
        $adminRes->assertDontSee('deleteDynamicComment(' . $rejectionLog->id . ')', false);
        $adminRes->assertSee('id="dynamicCollaboratorForm"', false);
        $adminRes->assertSee('Dr. Kolaborator UI');
        $adminRes->assertSee('deleteDynamicCollaborator(' . $collabRecord->id . ')', false);
        // Dropdown kolaborator mengecualikan pemilik & kolaborator yang sudah ada, tetapi menampilkan kandidat lain
        $adminRes->assertSee('<option value="' . $candidateDosen->id . '">Dr. Kandidat UI</option>', false);
        $adminRes->assertDontSee('<option value="' . $ownerDosen->id . '">', false);
        $adminRes->assertDontSee('<option value="' . $collabDosen->id . '">', false);

        // 2. PJ satu prodi (bukan pemilik): melihat kontrol komentar, TIDAK melihat kontrol kelola kolaborator
        $pjRes = $this->actingAs($pjSame)->get($showUrl);
        $pjRes->assertStatus(200);
        $pjRes->assertSee('id="dynamicCommentForm"', false);
        $pjRes->assertSee('aria-label="Hapus Komentar"', false);
        $pjRes->assertDontSee('id="dynamicCollaboratorForm"', false);
        $pjRes->assertDontSee('aria-label="Hapus Kolaborator"', false);

        // 3. Pemilik submission: TIDAK melihat form/hapus komentar, MELIHAT kontrol kelola kolaborator
        $ownerRes = $this->actingAs($ownerUser)->get($showUrl);
        $ownerRes->assertStatus(200);
        $ownerRes->assertDontSee('id="dynamicCommentForm"', false);
        $ownerRes->assertDontSee('aria-label="Hapus Komentar"', false);
        $ownerRes->assertSee('id="dynamicCollaboratorForm"', false);
        $ownerRes->assertSee('aria-label="Hapus Kolaborator"', false);

        // 4. Kolaborator & Tendik: hanya baca (TIDAK melihat form/tombol mutasi komentar maupun kolaborator)
        foreach ([$collabUser, $tendikUser] as $readOnlyActor) {
            $res = $this->actingAs($readOnlyActor)->get($showUrl);
            $res->assertStatus(200);
            $res->assertSee('Catatan aman.');
            $res->assertSee('Dr. Kolaborator UI');
            $res->assertDontSee('id="dynamicCommentForm"', false);
            $res->assertDontSee('aria-label="Hapus Komentar"', false);
            $res->assertDontSee('id="dynamicCollaboratorForm"', false);
            $res->assertDontSee('aria-label="Hapus Kolaborator"', false);
        }

        // 5. Kategori arsip: seluruh tombol & form mutasi disembunyikan bahkan untuk Admin
        $cat->forceFill(['is_active' => false, 'archived_at' => now()])->save();
        $archivedAdminRes = $this->actingAs($admin)->get($showUrl);
        $archivedAdminRes->assertStatus(200);
        $archivedAdminRes->assertSee('Catatan aman.');
        $archivedAdminRes->assertSee('Dr. Kolaborator UI');
        $archivedAdminRes->assertDontSee('id="dynamicCommentForm"', false);
        $archivedAdminRes->assertDontSee('aria-label="Hapus Komentar"', false);
        $archivedAdminRes->assertDontSee('id="dynamicCollaboratorForm"', false);
        $archivedAdminRes->assertDontSee('aria-label="Hapus Kolaborator"', false);
    }

    public function test_super_admin_mode_is_blocked_and_pj_owner_can_manage_own_submission_collaborators(): void
    {
        $superAdmin = $this->createAdmin('superadmin.4b4@yarsi.ac.id', true);
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.own.4b4@yarsi.ac.id', 'Dr. PJ Pemilik', 'Teknik Informatika');
        [$candidateUser, $candidateDosen] = $this->createUserWithDosen('dosen', 'cand.pj.4b4@yarsi.ac.id', 'Dr. Rekan PJ', 'Teknik Informatika');

        $cat = $this->createCategoryWithTitleField('cat-pj-sa-4b4', 'Kategori PJ & SA');
        $subPj = $this->createDraftSubmission($cat, $pjUser, $pjDosen, 'Pengajuan Milik PJ');

        // PJ sebagai pemilik submission sendiri dapat menambah & menghapus kolaborator (sesuai legacy)
        $addRes = $this->actingAs($pjUser)
            ->postJson(route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $subPj->id]), [
                'dosen_id' => $candidateDosen->id,
            ]);
        $addRes->assertStatus(200);
        $collabId = (int) $addRes->json('collaborator_id');

        $this->actingAs($pjUser)
            ->deleteJson(route('dynamic-rekognisi.collaborators.destroy', [
                'slug' => $cat->slug,
                'submission' => $subPj->id,
                'collaborator' => $collabId,
            ]))
            ->assertStatus(200);

        // Mode Super Admin tetap terisolasi dan ditolak (403) pada endpoint komentar & kolaborator
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->postJson(route('dynamic-rekognisi.comments.store', ['slug' => $cat->slug, 'submission' => $subPj->id]), [
                'komentar' => 'Coba dari mode super admin',
            ])
            ->assertStatus(403);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->postJson(route('dynamic-rekognisi.collaborators.store', ['slug' => $cat->slug, 'submission' => $subPj->id]), [
                'dosen_id' => $candidateDosen->id,
            ])
            ->assertStatus(403);
    }
}
