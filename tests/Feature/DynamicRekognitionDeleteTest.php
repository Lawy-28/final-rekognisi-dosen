<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiComment;
use App\Models\DynamicRekognisiFile;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DynamicRekognitionDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithDosen(string $role, string $email, string $nama): array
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
            'nama_lengkap' => $nama,
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        return [$user, $dosen];
    }

    private function createAdminFti(string $email = 'adminfti.del@yarsi.ac.id', bool $canSuperAdmin = false): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin FTI',
            'email' => $email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    private function createDynamicCategory(string $slug, string $name, bool $archived = false): FormDefinition
    {
        $def = new FormDefinition();
        $def->forceFill([
            'slug' => $slug,
            'name' => $name,
            'category' => 'dynamic',
            'description' => 'Deskripsi ' . $name,
            'icon' => 'award',
            'accent_color' => '#006A71',
            'sort_order' => 30,
            'show_in_dropdown' => true,
            'is_system' => false,
            'is_active' => !$archived,
            'archived_at' => $archived ? now() : null,
            'schema_version' => 1,
        ]);
        $def->save();

        return $def;
    }

    private function createSubmission(FormDefinition $cat, User $creator, Dosen $owner, string $status = 'Draft', string $title = 'Judul Uji'): DynamicRekognisiSubmission
    {
        $sub = new DynamicRekognisiSubmission();
        $sub->form_definition_id = $cat->id;
        $sub->dosen_id = $owner->id;
        $sub->nama_dosen = $owner->nama_lengkap;
        $sub->status = $status;
        $sub->summary_title = $title;
        $sub->created_by = $creator->id;
        $sub->save();

        return $sub;
    }

    public function test_role_and_ownership_authorization_for_delete_and_button_visibility(): void
    {
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosen.a.del@yarsi.ac.id', 'Dr. Pemilik A');
        [$dosenBUser, $dosenB] = $this->createUserWithDosen('dosen', 'dosen.b.del@yarsi.ac.id', 'Dr. Kolaborator B');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.del@yarsi.ac.id', 'Dr. PJ TI');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.del@yarsi.ac.id', 'Staf Tendik');
        $adminFti = $this->createAdminFti('adminfti.auth.del@yarsi.ac.id', true);

        $cat = $this->createDynamicCategory('hapus-otorisasi', 'Hapus Otorisasi');

        $subA1 = $this->createSubmission($cat, $dosenAUser, $dosenA, 'Draft', 'Pengajuan A Draft');
        $subA2 = $this->createSubmission($cat, $dosenAUser, $dosenA, 'Disetujui', 'Pengajuan A Disetujui');
        $subA3 = $this->createSubmission($cat, $dosenAUser, $dosenA, 'Diajukan', 'Pengajuan A Diajukan');
        $subPj = $this->createSubmission($cat, $pjUser, $pjDosen, 'Draft', 'Pengajuan Milik PJ');

        // Jadikan Dosen B sebagai kolaborator pada subA1
        DynamicRekognisiCollaborator::forceCreate([
            'submission_id' => $subA1->id,
            'user_id' => $dosenBUser->id,
            'dosen_id' => $dosenB->id,
            'added_by' => $dosenAUser->id,
        ]);

        // 1. Pemilik (Dosen A) melihat tombol Hapus di daftar
        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug]))
            ->assertStatus(200)
            ->assertSee('Pengajuan A Draft')
            ->assertSee('Hapus');

        // 2. Kolaborator (Dosen B) melihat Detail tetapi TIDAK melihat tombol Hapus & request DELETE ditolak 403
        $this->actingAs($dosenBUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug]))
            ->assertStatus(200)
            ->assertSee('Pengajuan A Draft')
            ->assertSee('Detail')
            ->assertDontSee('name="_method" value="DELETE"', false);

        $this->actingAs($dosenBUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subA1->id]))
            ->assertStatus(403);
        $this->assertNull($subA1->fresh()->deleted_at);

        // 3. Penanggung Jawab non-pemilik ditolak 403 saat hapus milik Dosen A, namun BOLEH hapus miliknya sendiri
        $this->actingAs($pjUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subA1->id]))
            ->assertStatus(403);

        $this->actingAs($pjUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subPj->id]))
            ->assertRedirect(route('dynamic-rekognisi.index', ['slug' => $cat->slug]));
        $this->assertNotNull($subPj->fresh()->deleted_at);

        // 4. Super Admin di mode super_admin terisolasi dari operasional (redirect ke dashboard super admin)
        $this->actingAs($adminFti)
            ->withSession(['active_mode' => 'super_admin'])
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subA1->id]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->assertNull($subA1->fresh()->deleted_at);

        // 5. Dosen A boleh hapus miliknya sendiri (termasuk status Draft dan Disetujui mengikuti Legacy)
        $this->actingAs($dosenAUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subA1->id]))
            ->assertRedirect(route('dynamic-rekognisi.index', ['slug' => $cat->slug]));
        $this->assertNotNull($subA1->fresh()->deleted_at);

        // 6. Admin FTI (mode admin) & Tendik boleh menghapus submission milik Dosen lain
        $this->actingAs($adminFti)
            ->withSession(['active_mode' => 'admin'])
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subA2->id]))
            ->assertRedirect(route('dynamic-rekognisi.index', ['slug' => $cat->slug]));
        $this->assertNotNull($subA2->fresh()->deleted_at);

        $this->actingAs($tendikUser)
            ->deleteJson(route('dynamic-rekognisi.destroy', ['slug' => $cat->slug, 'submission' => $subA3->id]))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertNotNull($subA3->fresh()->deleted_at);
    }

    public function test_soft_delete_retains_historical_relations_and_files_prevents_idor_and_updates_listing_stats(): void
    {
        Storage::fake('local');
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.retensi.del@yarsi.ac.id', 'Dr. Retensi');
        [$collabUser, $collabDosen] = $this->createUserWithDosen('dosen', 'collab.retensi.del@yarsi.ac.id', 'Dr. Collab');

        $catA = $this->createDynamicCategory('cat-hapus-a', 'Kategori Hapus A');
        $catB = $this->createDynamicCategory('cat-hapus-b', 'Kategori Hapus B');

        $sec = FormSection::create([
            'form_definition_id' => $catA->id,
            'slug' => 'bagian-utama',
            'title' => 'Bagian Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $textField = FormField::create([
            'form_definition_id' => $catA->id,
            'form_section_id' => $sec->id,
            'field_key' => 'judul_kegiatan',
            'label' => 'Judul Kegiatan',
            'field_type' => 'text',
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => true,
            'sort_order' => 1,
        ]);

        $fileField = FormField::create([
            'form_definition_id' => $catA->id,
            'form_section_id' => $sec->id,
            'field_key' => 'dok_lampiran',
            'label' => 'Dokumen Lampiran',
            'field_type' => 'file',
            'options' => [
                'allowed_extensions' => ['pdf'],
                'max_size_mb' => 5,
                'max_files' => 1,
            ],
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $subA = $this->createSubmission($catA, $dosenUser, $dosen, 'Draft', 'Kegiatan Retensi Unik');

        // Isi relasi: field value, komentar + workflow log, kolaborator, file bukti 4B.6, file custom field, notifikasi
        $fieldValue = DynamicFieldValue::create([
            'form_field_id' => $textField->id,
            'entity_type' => DynamicRekognisiSubmission::class,
            'entity_id' => $subA->id,
            'value' => 'Kegiatan Retensi Unik',
        ]);

        $comment = DynamicRekognisiComment::forceCreate([
            'submission_id' => $subA->id,
            'user_id' => $dosenUser->id,
            'nama_lengkap' => $dosen->nama_lengkap,
            'komentar' => 'Komentar penting',
            'comment_type' => DynamicRekognisiComment::TYPE_COMMENT,
            'is_alasan_penolakan' => false,
        ]);

        $workflowLog = DynamicRekognisiComment::forceCreate([
            'submission_id' => $subA->id,
            'user_id' => $dosenUser->id,
            'nama_lengkap' => $dosen->nama_lengkap,
            'komentar' => 'Pengajuan diajukan untuk diverifikasi.',
            'comment_type' => DynamicRekognisiComment::TYPE_STATUS_SUBMITTED,
            'is_alasan_penolakan' => false,
        ]);

        $collab = DynamicRekognisiCollaborator::forceCreate([
            'submission_id' => $subA->id,
            'user_id' => $collabUser->id,
            'dosen_id' => $collabDosen->id,
            'added_by' => $dosenUser->id,
        ]);

        $evidencePath = 'dynamic-rekognisi/' . $catA->id . '/' . $subA->id . '/evidence.pdf';
        $customFilePath = 'dynamic-rekognisi/' . $catA->id . '/' . $subA->id . '/fields/' . $fileField->id . '/custom.pdf';
        Storage::disk('local')->put($evidencePath, '%PDF-1.4 evidence');
        Storage::disk('local')->put($customFilePath, '%PDF-1.4 custom');

        $evidenceFile = DynamicRekognisiFile::forceCreate([
            'submission_id' => $subA->id,
            'form_field_id' => null,
            'disk' => 'local',
            'nama_file' => 'evidence.pdf',
            'file_path' => $evidencePath,
            'mime_type' => 'application/pdf',
            'size' => 17,
            'uploaded_by' => $dosenUser->id,
        ]);

        $customFile = DynamicRekognisiFile::forceCreate([
            'submission_id' => $subA->id,
            'form_field_id' => $fileField->id,
            'disk' => 'local',
            'nama_file' => 'custom.pdf',
            'file_path' => $customFilePath,
            'mime_type' => 'application/pdf',
            'size' => 15,
            'uploaded_by' => $dosenUser->id,
        ]);

        Notifikasi::create([
            'user_id' => $dosenUser->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Notifikasi pengajuan',
            'url' => 'rekognisi-dinamis/' . $catA->slug . '/' . $subA->id,
        ]);

        // 1. Anti-IDOR lintas kategori: hapus subA lewat slug catB -> 404
        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $catB->slug, 'submission' => $subA->id]))
            ->assertStatus(404);
        $this->assertNull($subA->fresh()->deleted_at);

        // 2. Kategori arsip bersifat read-only -> hapus ditolak 403 & tombol Hapus tidak tampil
        $catA->archive();
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $catA->slug]))
            ->assertStatus(200)
            ->assertDontSee('name="_method" value="DELETE"', false);

        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(403);
        $catA->reactivate();

        // 3. Hapus subA pada kategori aktif -> soft delete berhasil
        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertRedirect(route('dynamic-rekognisi.index', ['slug' => $catA->slug]));

        $this->assertNotNull($subA->fresh()->deleted_at);

        // 4. Daftar & statistik status diperbarui (hilang dari listing, count Draft = 0, akses show/delete ulang = 404)
        $indexRes = $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $catA->slug]));
        $indexRes->assertStatus(200)
            ->assertDontSee('Kegiatan Retensi Unik')
            ->assertViewHas('statusCounts', fn (array $counts) => $counts['Draft'] === 0);

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(404);

        $this->actingAs($dosenUser)
            ->delete(route('dynamic-rekognisi.destroy', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(404);

        // 5. Notifikasi mati dibersihkan, sementara seluruh relasi historis & file fisik TETAP TERJAGA
        $this->assertSame(0, Notifikasi::where('url', 'rekognisi-dinamis/' . $catA->slug . '/' . $subA->id)->count());
        $this->assertDatabaseHas('dynamic_field_values', ['id' => $fieldValue->id]);
        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $comment->id]);
        $this->assertDatabaseHas('dynamic_rekognisi_comments', ['id' => $workflowLog->id]);
        $this->assertDatabaseHas('dynamic_rekognisi_collaborators', ['id' => $collab->id]);
        $this->assertDatabaseHas('dynamic_rekognisi_files', ['id' => $evidenceFile->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('dynamic_rekognisi_files', ['id' => $customFile->id, 'deleted_at' => null]);
        Storage::disk('local')->assertExists($evidencePath);
        Storage::disk('local')->assertExists($customFilePath);
    }
}
