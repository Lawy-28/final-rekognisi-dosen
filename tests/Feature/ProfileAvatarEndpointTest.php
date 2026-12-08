<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use App\Models\UserAvatar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class ProfileAvatarEndpointTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    protected array $createdPublicFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdPublicFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    protected function trackPublicFile(string $relativePath): string
    {
        $fullPath = public_path($relativePath);
        $this->createdPublicFiles[] = $fullPath;

        return $fullPath;
    }

    protected function createTrackedDummyPng(string $relativePath): string
    {
        $fullPath = $this->trackPublicFile($relativePath);
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        file_put_contents($fullPath, $png);

        return $fullPath;
    }

    protected function makeValidPngUpload(string $filename = 'avatar.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $tmp = tempnam(sys_get_temp_dir(), 'av_png_');
        file_put_contents($tmp, $png);

        return new UploadedFile($tmp, $filename, 'image/png', null, true);
    }

    protected function makeValidJpgUpload(string $filename = 'avatar.jpg'): UploadedFile
    {
        // Minimal valid 1x1 JPEG binary (tanpa ketergantungan ekstensi GD)
        $jpg = base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='
        );
        $tmp = tempnam(sys_get_temp_dir(), 'av_jpg_');
        file_put_contents($tmp, $jpg);

        return new UploadedFile($tmp, $filename, 'image/jpeg', null, true);
    }

    protected function makeValidWebpUpload(string $filename = 'avatar.webp'): UploadedFile
    {
        // Minimal valid 1x1 lossless WebP binary (VP8L)
        $webp = base64_decode(
            'UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA='
        );
        $tmp = tempnam(sys_get_temp_dir(), 'av_webp_');
        file_put_contents($tmp, $webp);

        return new UploadedFile($tmp, $filename, 'image/webp', null, true);
    }

    protected function createDosenUser(string $email, string $nip, string $role = 'dosen'): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'auth_provider' => 'local',
        ]);

        Dosen::create([
            'user_id' => $user->id,
            'nip' => $nip,
            'nama_lengkap' => 'Dr. Dosen Uji, M.Kom.',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        return $user->fresh('dosen');
    }

    public function test_unauthenticated_users_are_rejected_from_all_avatar_endpoints(): void
    {
        $this->getJson(route('profile.avatars.index'))->assertStatus(401);
        $this->postJson(route('profile.avatars.upload'))->assertStatus(401);
        $this->postJson(route('profile.avatars.select', ['avatarId' => 1]))->assertStatus(401);
    }

    public function test_user_can_fetch_max_6_recent_avatars_and_cannot_see_others(): void
    {
        $userA = $this->createDosenUser('ep.a@yarsi.ac.id', '199201010001');
        $userB = $this->createDosenUser('ep.b@yarsi.ac.id', '199201010002', 'penanggung_jawab');
        $base = Carbon::create(2026, 11, 29, 12, 0, 0);

        $aAvatars = [];
        for ($i = 1; $i <= 8; $i++) {
            $relPath = "storage/images/profiles/u{$userA->id}_dummy_{$i}.png";
            $this->createTrackedDummyPng($relPath);
            $aAvatars[$i] = UserAvatar::create([
                'user_id' => $userA->id,
                'file_path' => $relPath,
                'last_used_at' => $base->copy()->addMinutes($i),
            ]);
        }
        $userA->dosen->update(['foto_profile' => $aAvatars[8]->file_path]);

        $bRelPath = "storage/images/profiles/u{$userB->id}_other.png";
        $this->createTrackedDummyPng($bRelPath);
        $bAvatar = UserAvatar::create([
            'user_id' => $userB->id,
            'file_path' => $bRelPath,
            'last_used_at' => $base->copy()->addMinutes(99),
        ]);

        $respA = $this->actingAs($userA)->getJson(route('profile.avatars.index'));
        $respA->assertStatus(200);
        $respA->assertJsonPath('has_profile', true);

        $avatarsA = $respA->json('avatars');
        $this->assertCount(6, $avatarsA);
        $this->assertSame(
            [$aAvatars[8]->id, $aAvatars[7]->id, $aAvatars[6]->id, $aAvatars[5]->id, $aAvatars[4]->id, $aAvatars[3]->id],
            array_column($avatarsA, 'id')
        );
        $this->assertTrue($avatarsA[0]['is_active']);
        $this->assertFalse($avatarsA[1]['is_active']);
        // Pastikan tidak mengekspos path filesystem internal
        $this->assertArrayNotHasKey('file_path', $avatarsA[0]);
        $this->assertNotContains($bAvatar->id, array_column($avatarsA, 'id'));
    }

    public function test_upload_supports_jpg_png_webp_and_preserves_old_and_default_files(): void
    {
        $user = $this->createDosenUser('ep.upload@yarsi.ac.id', '199201010003');

        // 1. Upload PNG
        $resPng = $this->actingAs($user)->postJson(route('profile.avatars.upload'), [
            'foto' => $this->makeValidPngUpload('first.png'),
        ]);
        $resPng->assertStatus(201);
        $pngAvatar = UserAvatar::findOrFail($resPng->json('avatar.id'));
        $pngFull = $this->trackPublicFile($pngAvatar->file_path);
        $this->assertFileExists($pngFull);
        $this->assertSame($pngAvatar->file_path, $user->dosen->fresh()->foto_profile);

        // 2. Upload JPG
        $resJpg = $this->actingAs($user)->postJson(route('profile.avatars.upload'), [
            'foto' => $this->makeValidJpgUpload('second.jpg'),
        ]);
        $resJpg->assertStatus(201);
        $jpgAvatar = UserAvatar::findOrFail($resJpg->json('avatar.id'));
        $jpgFull = $this->trackPublicFile($jpgAvatar->file_path);
        $this->assertFileExists($jpgFull);
        // Foto lama (PNG) TIDAK dihapus!
        $this->assertFileExists($pngFull);
        $this->assertSame($jpgAvatar->file_path, $user->dosen->fresh()->foto_profile);

        // 3. Upload WEBP
        $resWebp = $this->actingAs($user)->postJson(route('profile.avatars.upload'), [
            'foto' => $this->makeValidWebpUpload('third.webp'),
        ]);
        $resWebp->assertStatus(201);
        $webpAvatar = UserAvatar::findOrFail($resWebp->json('avatar.id'));
        $webpFull = $this->trackPublicFile($webpAvatar->file_path);
        $this->assertFileExists($webpFull);
        $this->assertFileExists($pngFull);
        $this->assertFileExists($jpgFull);
        $this->assertSame($webpAvatar->file_path, $user->dosen->fresh()->foto_profile);
    }

    public function test_upload_rejects_spoofed_extension_invalid_mime_and_oversized_file_without_changing_active_avatar(): void
    {
        $user = $this->createDosenUser('ep.sec@yarsi.ac.id', '199201010004');
        $originalFoto = $user->dosen->foto_profile;

        // 1. Ekstensi palsu (.jpg tapi isinya skrip teks/PHP)
        $spoofTmp = tempnam(sys_get_temp_dir(), 'spoof_');
        file_put_contents($spoofTmp, '<?php echo "hacked"; ?>');
        $spoofFile = new UploadedFile($spoofTmp, 'fake.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)
            ->postJson(route('profile.avatars.upload'), ['foto' => $spoofFile])
            ->assertStatus(422);

        $this->assertSame($originalFoto, $user->dosen->fresh()->foto_profile);
        $this->assertSame(0, UserAvatar::forUser($user->id)->count());

        // 2. File melebihi 2 MB (2.2 MB)
        $bigTmp = tempnam(sys_get_temp_dir(), 'big_');
        $pngHeader = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        file_put_contents($bigTmp, $pngHeader . str_repeat('A', 2250 * 1024));
        $bigFile = new UploadedFile($bigTmp, 'huge.png', 'image/png', null, true);

        $this->actingAs($user)
            ->postJson(route('profile.avatars.upload'), ['foto' => $bigFile])
            ->assertStatus(422);

        $this->assertSame($originalFoto, $user->dosen->fresh()->foto_profile);
        $this->assertSame(0, UserAvatar::forUser($user->id)->count());
    }

    public function test_user_can_select_own_recent_avatar_updates_last_used_at_and_blocks_other_users(): void
    {
        $userA = $this->createDosenUser('ep.sel.a@yarsi.ac.id', '199201010005');
        $userB = $this->createDosenUser('ep.sel.b@yarsi.ac.id', '199201010006');

        $olderTime = Carbon::create(2026, 11, 20, 8, 0, 0);
        $newerTime = Carbon::create(2026, 11, 28, 8, 0, 0);

        $av1Path = "storage/images/profiles/u{$userA->id}_sel_1.png";
        $av2Path = "storage/images/profiles/u{$userA->id}_sel_2.png";
        $this->createTrackedDummyPng($av1Path);
        $this->createTrackedDummyPng($av2Path);

        $av1 = UserAvatar::create([
            'user_id' => $userA->id,
            'file_path' => $av1Path,
            'last_used_at' => $olderTime,
        ]);
        $av2 = UserAvatar::create([
            'user_id' => $userA->id,
            'file_path' => $av2Path,
            'last_used_at' => $newerTime,
        ]);
        $userA->dosen->update(['foto_profile' => $av2->file_path]);

        // User B ditolak (404) saat mencoba memilih avatar milik User A
        $this->actingAs($userB)
            ->postJson(route('profile.avatars.select', ['avatarId' => $av1->id]))
            ->assertStatus(404);
        $this->assertSame('storage/images/profiles/profile.jpeg', $userB->dosen->fresh()->foto_profile);

        // User A memilih kembali av1 -> last_used_at diperbarui, av1 jadi aktif & urutan #1
        $res = $this->actingAs($userA)
            ->postJson(route('profile.avatars.select', ['avatarId' => $av1->id]));
        $res->assertStatus(200);
        $res->assertJsonPath('avatar.id', $av1->id);
        $res->assertJsonPath('avatar.is_active', true);
        $res->assertJsonPath('avatars.0.id', $av1->id);

        $this->assertTrue($av1->fresh()->last_used_at->greaterThan($newerTime));
        $this->assertSame($av1->file_path, $userA->dosen->fresh()->foto_profile);
    }

    public function test_account_without_profile_record_is_handled_safely_and_admin_syncs_admin_table(): void
    {
        // Tendik tanpa baris di tabel dosen
        $tendikNoProfile = User::forceCreate([
            'email' => 'tendik.noprofile@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $this->actingAs($tendikNoProfile)
            ->getJson(route('profile.avatars.index'))
            ->assertStatus(200)
            ->assertJsonPath('has_profile', false)
            ->assertJsonPath('avatars', []);

        $this->actingAs($tendikNoProfile)
            ->postJson(route('profile.avatars.upload'), ['foto' => $this->makeValidPngUpload('t.png')])
            ->assertStatus(422);

        $tendikDummyPath = "storage/images/profiles/u{$tendikNoProfile->id}_noprofile.png";
        $this->createTrackedDummyPng($tendikDummyPath);
        $tendikDummyAvatar = UserAvatar::create([
            'user_id' => $tendikNoProfile->id,
            'file_path' => $tendikDummyPath,
            'last_used_at' => now(),
        ]);

        $this->actingAs($tendikNoProfile)
            ->postJson(route('profile.avatars.select', ['avatarId' => $tendikDummyAvatar->id]))
            ->assertStatus(422);

        // Admin menyinkronkan ke tabel admin.foto_profile
        $adminUser = User::forceCreate([
            'email' => 'admin.av@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $adminUser->id,
            'nama_lengkap' => 'Admin Ep',
            'no_telepon' => '081234567890',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $resAdmin = $this->actingAs($adminUser)
            ->postJson(route('profile.avatars.upload'), ['foto' => $this->makeValidPngUpload('adm.png')]);
        $resAdmin->assertStatus(201);
        $adminAvatar = UserAvatar::findOrFail($resAdmin->json('avatar.id'));
        $this->trackPublicFile($adminAvatar->file_path);

        $this->assertSame($adminAvatar->file_path, $adminUser->admin->fresh()->foto_profile);
    }

    public function test_legacy_update_dosen_and_delete_foto_validate_images_and_never_delete_files(): void
    {
        $user = $this->createDosenUser('ep.legacy@yarsi.ac.id', '199201010007');
        $dosen = $user->dosen;

        // 1. Legacy update-dosen menolak file palsu (validasi baru!)
        $badTmp = tempnam(sys_get_temp_dir(), 'legacy_bad_');
        file_put_contents($badTmp, 'not-an-image');
        $badFile = new UploadedFile($badTmp, 'bad.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)->postJson(route('update.dosen'), [
            'id' => $dosen->id,
            'namaLengkap' => $dosen->nama_lengkap,
            'fakultas' => $dosen->fakultas,
            'prodi' => $dosen->prodi,
            'nomerTelpon' => '08123456789',
            'foto' => $badFile,
        ])->assertStatus(422);
        $this->assertSame('storage/images/profiles/profile.jpeg', $dosen->fresh()->foto_profile);

        // 2. Legacy update-dosen menerima gambar valid, mencatat ke user_avatars, dan tidak menghapus foto lama
        $this->actingAs($user)->postJson(route('update.dosen'), [
            'id' => $dosen->id,
            'namaLengkap' => $dosen->nama_lengkap,
            'fakultas' => $dosen->fakultas,
            'prodi' => $dosen->prodi,
            'nomerTelpon' => '08123456789',
            'foto' => $this->makeValidPngUpload('legacy1.png'),
        ])->assertStatus(200);

        $firstPath = $dosen->fresh()->foto_profile;
        $firstFull = $this->trackPublicFile($firstPath);
        $this->assertFileExists($firstFull);
        $this->assertSame(1, UserAvatar::forUser($user->id)->count());

        // 3. Legacy delete-foto-dosen mengosongkan kolom foto_profile tetapi TIDAK menghapus file fisik
        $this->actingAs($user)->postJson(route('delete.foto.dosen'), [
            'id' => $dosen->id,
            'is_self_profile' => true,
        ])->assertStatus(200);

        $this->assertSame('', $dosen->fresh()->foto_profile);
        $this->assertFileExists($firstFull);
    }

    public function test_missing_physical_avatar_files_are_skipped_safely_without_deleting_db_records(): void
    {
        $user = $this->createDosenUser('ep.missing@yarsi.ac.id', '199201010008');
        $base = Carbon::create(2026, 11, 29, 14, 0, 0);

        $avatars = [];
        $fullPaths = [];
        for ($i = 1; $i <= 7; $i++) {
            $relPath = "storage/images/profiles/u{$user->id}_miss_{$i}.png";
            $fullPaths[$i] = $this->createTrackedDummyPng($relPath);
            $avatars[$i] = UserAvatar::create([
                'user_id' => $user->id,
                'file_path' => $relPath,
                'last_used_at' => $base->copy()->addMinutes($i),
            ]);
        }

        // Jadikan avatar #7 aktif, lalu hapus HANYA file fisik #7 untuk mensimulasikan file hilang
        $user->dosen->update(['foto_profile' => $avatars[7]->file_path]);
        @unlink($fullPaths[7]);
        $this->assertFileDoesNotExist($fullPaths[7]);

        // GET /profile/avatars harus melewatkan #7, mengembalikan 6 file valid (#6..#1), dan fallback active_avatar_url = null
        $resp = $this->actingAs($user)->getJson(route('profile.avatars.index'));
        $resp->assertStatus(200);
        $resp->assertJsonPath('active_avatar_url', null);

        $returnedIds = array_column($resp->json('avatars'), 'id');
        $this->assertCount(6, $returnedIds);
        $this->assertSame(
            [$avatars[6]->id, $avatars[5]->id, $avatars[4]->id, $avatars[3]->id, $avatars[2]->id, $avatars[1]->id],
            $returnedIds
        );

        // Record #7 di database TIDAK dihapus otomatis, dan file avatar lain (#1..#6) tetap utuh
        $this->assertDatabaseHas('user_avatars', ['id' => $avatars[7]->id]);
        for ($i = 1; $i <= 6; $i++) {
            $this->assertFileExists($fullPaths[$i]);
        }

        // Memilih avatar yang file fisiknya hilang ditolak bersih dengan 422
        $this->actingAs($user)
            ->postJson(route('profile.avatars.select', ['avatarId' => $avatars[7]->id]))
            ->assertStatus(422);
        $this->assertDatabaseHas('user_avatars', ['id' => $avatars[7]->id]);
    }

    public function test_legacy_update_dosen_rolls_back_avatar_and_cleans_up_new_file_when_profile_save_fails(): void
    {
        $user = $this->createDosenUser('ep.atomic@yarsi.ac.id', '199201010009');
        $dosen = $user->dosen;

        // 1. Upload avatar awal yang valid
        $initRes = $this->actingAs($user)->postJson(route('profile.avatars.upload'), [
            'foto' => $this->makeValidPngUpload('init.png'),
        ]);
        $initRes->assertStatus(201);
        $oldAvatar = UserAvatar::findOrFail($initRes->json('avatar.id'));
        $oldFullPath = $this->trackPublicFile($oldAvatar->file_path);

        $profilesDir = public_path('storage/images/profiles');
        $filesBefore = array_values(array_diff(scandir($profilesDir) ?: [], ['.', '..']));

        // 2. Simulasikan kegagalan saat menyimpan model Dosen setelah file baru dipindahkan
        $shouldFailDosenUpdate = true;
        Dosen::updating(function () use (&$shouldFailDosenUpdate) {
            if ($shouldFailDosenUpdate) {
                throw new RuntimeException('Simulated dosen save failure');
            }
        });

        try {
            $resp = $this->actingAs($user)->postJson(route('update.dosen'), [
                'id' => $dosen->id,
                'namaLengkap' => 'Dr. Dosen Gagal Simpan, M.Kom.',
                'fakultas' => $dosen->fakultas,
                'prodi' => $dosen->prodi,
                'nomerTelpon' => '08123456789',
                'foto' => $this->makeValidPngUpload('should_rollback.png'),
            ]);
            $resp->assertStatus(500);
        } finally {
            $shouldFailDosenUpdate = false;
        }

        // 3. Pastikan file baru dibersihkan, file lama utuh, record baru di-rollback, dan foto_profile aktif tidak berubah
        $filesAfter = array_values(array_diff(scandir($profilesDir) ?: [], ['.', '..']));
        $this->assertSame($filesBefore, $filesAfter, 'File avatar baru harus dibersihkan jika updateDataDosen gagal.');
        $this->assertFileExists($oldFullPath);
        $this->assertSame(1, UserAvatar::forUser($user->id)->count());
        $this->assertSame($oldAvatar->file_path, $dosen->fresh()->foto_profile);
        $this->assertSame('Dr. Dosen Uji, M.Kom.', $dosen->fresh()->nama_lengkap);
    }

    public function test_profile_page_renders_avatar_picker_modal_and_keeps_legacy_profile_controls(): void
    {
        $user = $this->createDosenUser('ep.view@yarsi.ac.id', '199201010010');

        $resp = $this->actingAs($user)->get(route('profile'));
        $resp->assertStatus(200);

        // Elemen UI baru Avatar Picker & Crop Editor 1:1 (dipicu lewat #fileLabel yang sudah ada, tanpa tombol baru)
        $resp->assertSee('id="avatarPickerModal"', false);
        $resp->assertDontSee('id="btnOpenAvatarPicker"', false);
        $resp->assertSee('openAvatarPickerModal', false);
        $resp->assertSee('id="apCropCanvas"', false);
        $resp->assertSee('id="apZoomSlider"', false);
        $resp->assertSee('id="apBtnReset"', false);
        $resp->assertSee('id="apBtnCancelCrop"', false);
        $resp->assertSee('id="apBtnApply"', false);
        $resp->assertSee('Ubah Foto Profil', false);
        $resp->assertSee('Recent Avatars', false);

        // Elemen profil lama tetap dipertahankan
        $resp->assertSee('id="avatarPreview"', false);
        $resp->assertSee('id="foto"', false);
        $resp->assertSee('id="btnHapusFoto"', false);
        $resp->assertSee('Edit Dosen', false);
    }
}
