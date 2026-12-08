<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use App\Models\UserAvatar;
use App\Services\UserAvatarService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class UserAvatarFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected string $tempPublicRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempPublicRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekognisi_avatar_test_' . uniqid('', true);
        mkdir($this->tempPublicRoot, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectoryRecursive($this->tempPublicRoot);
        parent::tearDown();
    }

    protected function deleteDirectoryRecursive(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteDirectoryRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    protected function createFakePngUpload(string $name = 'avatar.png'): UploadedFile
    {
        // 1x1 pixel valid PNG binary (tidak bergantung pada ekstensi GD)
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $tmpPath = tempnam(sys_get_temp_dir(), 'png_');
        file_put_contents($tmpPath, $pngBinary);

        return new UploadedFile($tmpPath, $name, 'image/png', null, true);
    }

    protected function createDosenAccount(string $email, string $nip, string $role = 'dosen'): User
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
            'nama_lengkap' => 'Dosen ' . $nip,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        return $user->fresh('dosen');
    }

    public function test_user_avatar_model_and_user_relation_support_multiple_avatars_per_user(): void
    {
        $user = $this->createDosenAccount('avatar.rel@yarsi.ac.id', '199101010001');
        $service = new UserAvatarService();

        $first = $service->storeNewAvatar($user, $this->createFakePngUpload('a1.png'), $this->tempPublicRoot);
        $second = $service->storeNewAvatar($user, $this->createFakePngUpload('a2.png'), $this->tempPublicRoot);

        $this->assertInstanceOf(UserAvatar::class, $first);
        $this->assertSame($user->id, $first->user->id);
        $this->assertCount(2, $user->avatars()->get());
        $this->assertNotSame($first->file_path, $second->file_path);
        $this->assertStringStartsWith('storage/images/profiles/u' . $user->id . '_', $first->file_path);
        $this->assertSame($second->file_path, $user->dosen->fresh()->foto_profile);
    }

    public function test_avatars_are_isolated_between_different_users(): void
    {
        $userA = $this->createDosenAccount('avatar.a@yarsi.ac.id', '199101010002', 'dosen');
        $userB = $this->createDosenAccount('avatar.b@yarsi.ac.id', '199101010003', 'penanggung_jawab');
        $service = new UserAvatarService();

        $avatarA = $service->storeNewAvatar($userA, $this->createFakePngUpload('a.png'), $this->tempPublicRoot);
        $avatarB = $service->storeNewAvatar($userB, $this->createFakePngUpload('b.png'), $this->tempPublicRoot);

        $recentA = $service->getRecentAvatars($userA, 6, $this->tempPublicRoot);
        $recentB = $service->getRecentAvatars($userB, 6, $this->tempPublicRoot);

        $this->assertCount(1, $recentA);
        $this->assertSame($avatarA->id, $recentA->first()->id);
        $this->assertCount(1, $recentB);
        $this->assertSame($avatarB->id, $recentB->first()->id);

        // User B tidak boleh memilih avatar milik User A
        $this->expectException(ModelNotFoundException::class);
        $service->selectExistingAvatar($userB, $avatarA->id, $this->tempPublicRoot);
    }

    public function test_recent_avatars_returns_max_6_by_last_used_at_and_never_deletes_older_files(): void
    {
        $user = $this->createDosenAccount('avatar.recent@yarsi.ac.id', '199101010004', 'tendik');
        $service = new UserAvatarService();
        $baseTime = Carbon::create(2026, 11, 29, 10, 0, 0);

        $created = [];
        for ($i = 1; $i <= 8; $i++) {
            $avatar = $service->storeNewAvatar($user, $this->createFakePngUpload("av{$i}.png"), $this->tempPublicRoot);
            $service->touchLastUsed($avatar, $baseTime->copy()->addMinutes($i));
            $created[$i] = $avatar->fresh();
        }

        // Semua 8 riwayat tetap tersimpan di database (tidak dipangkas)
        $this->assertSame(8, UserAvatar::forUser($user->id)->count());

        // Daftar Recent Avatars hanya mengembalikan 6 terbaru berurutan DESC (8, 7, 6, 5, 4, 3)
        $recent = $service->getRecentAvatars($user, 6, $this->tempPublicRoot);
        $this->assertCount(6, $recent);
        $this->assertSame(
            [$created[8]->id, $created[7]->id, $created[6]->id, $created[5]->id, $created[4]->id, $created[3]->id],
            $recent->pluck('id')->all()
        );

        // File fisik avatar lama (#1 dan #2 yang keluar dari 6 recent) TIDAK dihapus
        $file1FullPath = $this->tempPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $created[1]->file_path);
        $file2FullPath = $this->tempPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $created[2]->file_path);
        $this->assertFileExists($file1FullPath);
        $this->assertFileExists($file2FullPath);

        // Memilih kembali avatar lama (#1) menaikkan urutannya ke posisi #1 & sinkron ke dosen.foto_profile
        $service->selectExistingAvatar($user, $created[1]->id, $this->tempPublicRoot);
        $recentAfterSelect = $service->getRecentAvatars($user, 6, $this->tempPublicRoot);
        $this->assertSame($created[1]->id, $recentAfterSelect->first()->id);
        $this->assertSame($created[1]->file_path, $user->dosen->fresh()->foto_profile);
    }

    public function test_invalid_upload_does_not_alter_active_profile_photo_and_supports_admin_role(): void
    {
        $adminUser = User::forceCreate([
            'email' => 'avatar.admin@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $adminUser->id,
            'nama_lengkap' => 'Admin Avatar',
            'no_telepon' => '081234567890',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $service = new UserAvatarService();

        // Upload file non-gambar ditolak, foto_profile aktif tidak berubah
        $badPath = tempnam(sys_get_temp_dir(), 'txt_');
        file_put_contents($badPath, 'not an image');
        $badUpload = new UploadedFile($badPath, 'malicious.php', 'text/plain', null, true);

        try {
            $service->storeNewAvatar($adminUser, $badUpload, $this->tempPublicRoot);
            $this->fail('Seharusnya melempar InvalidArgumentException untuk file non-gambar.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Format MIME', $e->getMessage());
        }

        $this->assertSame('storage/images/profiles/profile.jpeg', $adminUser->admin->fresh()->foto_profile);
        $this->assertSame(0, UserAvatar::forUser($adminUser->id)->count());

        // Upload valid untuk Admin menyinkronkan admin.foto_profile
        $saved = $service->storeNewAvatar($adminUser, $this->createFakePngUpload('admin.png'), $this->tempPublicRoot);
        $this->assertSame($saved->file_path, $adminUser->admin->fresh()->foto_profile);
        $this->assertTrue($service->isProtectedDefaultPath('storage/images/profiles/profile.jpeg'));
        $this->assertTrue($service->isProtectedDefaultPath('assets/images/profile.jpeg'));
        $this->assertFalse($service->isProtectedDefaultPath($saved->file_path));
    }

    public function test_deleting_user_cascades_avatar_records_without_deleting_physical_files(): void
    {
        $user = $this->createDosenAccount('avatar.cascade@yarsi.ac.id', '199101010005');
        $service = new UserAvatarService();

        $avatar = $service->storeNewAvatar($user, $this->createFakePngUpload('cascade.png'), $this->tempPublicRoot);
        $physicalPath = $this->tempPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $avatar->file_path);

        $this->assertFileExists($physicalPath);
        $this->assertDatabaseHas('user_avatars', ['id' => $avatar->id, 'user_id' => $user->id]);

        // Hapus user -> baris user_avatars ikut terhapus (cascade), tetapi file fisik TIDAK dihapus otomatis
        $user->delete();

        $this->assertDatabaseMissing('user_avatars', ['id' => $avatar->id]);
        $this->assertFileExists($physicalPath);
    }

    public function test_store_new_avatar_cleans_up_new_file_on_db_rollback_without_touching_old_avatar(): void
    {
        $user = $this->createDosenAccount('avatar.rollback@yarsi.ac.id', '199101010006');
        $service = new UserAvatarService();

        // 1. Simpan avatar awal yang valid
        $oldAvatar = $service->storeNewAvatar($user, $this->createFakePngUpload('old.png'), $this->tempPublicRoot);
        $oldFullPath = $this->tempPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldAvatar->file_path);
        $profilesDir = $this->tempPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, UserAvatarService::PROFILE_DIRECTORY);

        $this->assertFileExists($oldFullPath);
        $this->assertSame(1, UserAvatar::forUser($user->id)->count());
        $this->assertSame($oldAvatar->file_path, $user->dosen->fresh()->foto_profile);

        // 2. Simulasikan kegagalan database SETELAH file baru dipindahkan ke disk
        $shouldFailCreate = true;
        UserAvatar::creating(function () use (&$shouldFailCreate) {
            if ($shouldFailCreate) {
                throw new RuntimeException('Simulated database failure during avatar insert');
            }
        });

        $caught = false;
        try {
            $service->storeNewAvatar($user, $this->createFakePngUpload('new_fail.png'), $this->tempPublicRoot);
        } catch (RuntimeException $e) {
            $caught = true;
            $this->assertStringContainsString('Simulated database failure', $e->getMessage());
        } finally {
            $shouldFailCreate = false;
        }

        $this->assertTrue($caught, 'Kegagalan database seharusnya melempar RuntimeException.');

        // 3. File baru dibersihkan, file lama tetap ada, record & foto_profile aktif tidak berubah
        $filesInDir = array_values(array_diff(scandir($profilesDir) ?: [], ['.', '..']));
        $this->assertCount(1, $filesInDir, 'File avatar baru yang gagal disimpan harus dibersihkan.');
        $this->assertFileExists($oldFullPath);
        $this->assertSame(1, UserAvatar::forUser($user->id)->count());
        $this->assertSame($oldAvatar->file_path, $user->dosen->fresh()->foto_profile);
    }

    public function test_service_rejects_user_without_writable_profile_without_creating_files_or_records(): void
    {
        $tendikNoProfile = User::forceCreate([
            'email' => 'tendik.guard@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);

        $service = new UserAvatarService();
        $profilesDir = $this->tempPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, UserAvatarService::PROFILE_DIRECTORY);

        try {
            $service->storeNewAvatar($tendikNoProfile, $this->createFakePngUpload('blocked.png'), $this->tempPublicRoot);
            $this->fail('Seharusnya menolak user tanpa profil dosen/admin di level service.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('profil', strtolower($e->getMessage()));
        }

        $this->assertSame(0, UserAvatar::forUser($tendikNoProfile->id)->count());
        if (is_dir($profilesDir)) {
            $files = array_diff(scandir($profilesDir) ?: [], ['.', '..']);
            $this->assertCount(0, $files, 'Tidak boleh ada file orphan untuk user tanpa profil.');
        } else {
            $this->assertDirectoryDoesNotExist($profilesDir);
        }
    }
}
