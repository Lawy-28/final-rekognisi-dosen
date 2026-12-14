<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\KolaboratorRekognisiLainnya;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RekognisiLainnyaDeleteBuktiTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dosenOwnerUser;
    private Dosen $dosenOwner;
    private User $dosenCollabUser;
    private Dosen $dosenCollab;
    private User $dosenOtherUser;
    private Dosen $dosenOther;
    private User $tendikUser;
    private User $pjSameProdiUser;
    private User $pjOtherProdiUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.rlhapus@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin RL',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenOwnerUser = User::forceCreate([
            'email' => 'dosen.owner@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenOwner = Dosen::create([
            'user_id' => $this->dosenOwnerUser->id,
            'nama_lengkap' => 'Dosen Pemilik',
            'nip' => '5550000001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenCollabUser = User::forceCreate([
            'email' => 'dosen.collab@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenCollab = Dosen::create([
            'user_id' => $this->dosenCollabUser->id,
            'nama_lengkap' => 'Dosen Kolaborator',
            'nip' => '5550000005',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenOtherUser = User::forceCreate([
            'email' => 'dosen.other@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenOther = Dosen::create([
            'user_id' => $this->dosenOtherUser->id,
            'nama_lengkap' => 'Dosen Lain',
            'nip' => '5550000002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.rlhapus@example.test',
            'password' => Hash::make('password123'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Tendik RL',
            'nip' => '5550000003',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjSameProdiUser = User::forceCreate([
            'email' => 'pj.same@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjSameProdiUser->id,
            'nama_lengkap' => 'PJ Satu Prodi',
            'nip' => '5550000004',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjOtherProdiUser = User::forceCreate([
            'email' => 'pj.other@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjOtherProdiUser->id,
            'nama_lengkap' => 'PJ Prodi Lain',
            'nip' => '5550000006',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Perpustakaan dan Sains Informasi',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    private function createItemWithBukti(Dosen $dosen, string $status = 'Draft', string $filename = 'bukti_sertifikat.pdf'): RekognisiLainnya
    {
        $path = 'bukti_rekognisi_lainnya/' . uniqid() . '/' . $filename;
        Storage::disk('public')->put($path, "%PDF-1.4\n" . str_repeat('A', 2048));

        $item = RekognisiLainnya::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'judul_rekognisi' => 'Juri Lomba ' . uniqid(),
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemendikbud',
            'bukti_rekognisi' => $path,
            'status' => $status,
            'created_by' => $dosen->user_id,
        ]);

        Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => $dosen->nama_lengkap,
            'bentuk_rekognisi' => $item->judul_rekognisi,
            'kategori' => 'Rekognisi Lainnya',
            'tahun' => 2026,
            'penyelenggara' => 'Kemendikbud',
            'tingkat' => 'Nasional',
            'status' => $status,
            'created_by' => $dosen->user_id,
        ]);

        return $item;
    }

    public function test_ikon_hapus_tampil_konsisten_di_semua_status_untuk_role_berhak_dan_popup_konfirmasi_tersedia(): void
    {
        Storage::fake('public');

        foreach (['Draft', 'Diajukan', 'Ditolak', 'Disetujui'] as $status) {
            $item = $this->createItemWithBukti(
                $this->dosenOwner,
                $status,
                'Nama_File_Sangat_Panjang_Untuk_Uji_Ellipsis_Dan_Tooltip_Rekognisi_Lainnya_2026.pdf'
            );

            // Admin, Tendik, Dosen pemilik, dan PJ satu prodi semua melihat ikon hapus di sebelah kiri unduh pada seluruh status
            foreach ([$this->adminUser, $this->tendikUser, $this->dosenOwnerUser, $this->pjSameProdiUser] as $user) {
                $resp = $this->actingAs($user)->get(route('rekognisi-lainnya.show', $item->id));
                $resp->assertStatus(200);
                $html = $resp->getContent();

                $this->assertStringContainsString("onclick=\"hapusBuktiRekognisiLainnya('{$item->id}')\"", $html);
                $this->assertStringContainsString("konfirmasiHapus('Apakah Anda yakin ingin menghapus file bukti ini?')", $html);
                $this->assertStringContainsString('text-[#EF4444] group-hover:text-[#DC2626]', $html);
                $this->assertStringContainsString('text-overflow: ellipsis', $html);
                $this->assertStringContainsString('title="Nama_File_Sangat_Panjang_Untuk_Uji_Ellipsis_Dan_Tooltip_Rekognisi_Lainnya_2026.pdf"', $html);
                $this->assertStringContainsString('KB', $html);

                $posHapus = strpos($html, "onclick=\"hapusBuktiRekognisiLainnya('{$item->id}')\"");
                $posDownload = strpos($html, asset('storage/' . $item->bukti_rekognisi));
                $this->assertNotFalse($posHapus);
                $this->assertNotFalse($posDownload);
                $this->assertLessThan($posDownload, $posHapus, "Ikon hapus harus di kiri unduh ({$user->role}, {$status})");
            }

            // Dosen lain (bukan pemilik & bukan kolaborator) dan PJ prodi lain ditolak mengakses halaman detail (403)
            $this->actingAs($this->dosenOtherUser)
                ->get(route('rekognisi-lainnya.show', $item->id))
                ->assertStatus(403);

            $this->actingAs($this->pjOtherProdiUser)
                ->get(route('rekognisi-lainnya.show', $item->id))
                ->assertStatus(403);
        }
    }

    public function test_hapus_bukti_menghapus_file_terpilih_saja_dan_tidak_menghapus_data_rekognisi_utama_atau_bukti_lain(): void
    {
        Storage::fake('public');

        $target = $this->createItemWithBukti($this->dosenOwner, 'Diajukan', 'target.pdf');
        $other = $this->createItemWithBukti($this->dosenOwner, 'Draft', 'lainnya.pdf');
        $targetPath = $target->bukti_rekognisi;
        $otherPath = $other->bukti_rekognisi;

        // Hapus bukti target (termasuk saat status Diajukan) sebagai Dosen pemilik
        $this->actingAs($this->dosenOwnerUser)
            ->deleteJson(route('rekognisi-lainnya.bukti.delete', $target->id))
            ->assertStatus(200)
            ->assertJsonPath('message', 'Bukti rekognisi berhasil dihapus!');

        // File fisik target terhapus & kolom bukti_rekognisi menjadi null
        Storage::disk('public')->assertMissing($targetPath);
        $target->refresh();
        $this->assertNull($target->bukti_rekognisi);

        // Data RekognisiLainnya utama & sinkronisasi Rekognisi tetap ada
        $this->assertDatabaseHas('rekognisi_lainnyas', ['id' => $target->id, 'judul_rekognisi' => $target->judul_rekognisi]);
        $this->assertDatabaseHas('rekognisi', ['bentuk_rekognisi' => $target->judul_rekognisi, 'kategori' => 'Rekognisi Lainnya']);

        // File bukti milik rekognisi lain tidak ikut terhapus
        Storage::disk('public')->assertExists($otherPath);
        $other->refresh();
        $this->assertSame($otherPath, $other->bukti_rekognisi);

        // Halaman Detail diperbarui
        $this->actingAs($this->dosenOwnerUser)
            ->get(route('rekognisi-lainnya.show', $target->id))
            ->assertStatus(200)
            ->assertSee('Anda belum mengunggah bukti rekognisi.')
            ->assertDontSee('target.pdf');

        // Unggah ulang bukti valid tetap berfungsi setelah penghapusan
        $tmpPdf = tempnam(sys_get_temp_dir(), 'rl_reupload_');
        file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n" . str_repeat('0', 2048));
        $newPdf = new UploadedFile($tmpPdf, 'bukti_baru.pdf', 'application/pdf', null, true);

        $this->actingAs($this->dosenOwnerUser)->postJson(route('rekognisi-lainnya.update', $target->id), [
            'judul_rekognisi' => $target->judul_rekognisi,
            'tahun_rekognisi' => $target->tahun_rekognisi,
            'tingkat_rekognisi' => $target->tingkat_rekognisi,
            'penyelenggara_rekognisi' => $target->penyelenggara_rekognisi,
            'status' => 'Draft',
            'bukti_rekognisi' => $newPdf,
        ])->assertStatus(200);

        @unlink($tmpPdf);

        $target->refresh();
        $this->assertNotNull($target->bukti_rekognisi);
        Storage::disk('public')->assertExists($target->bukti_rekognisi);
    }

    public function test_hak_akses_direct_request_hapus_bukti_untuk_seluruh_role_dan_semua_status(): void
    {
        Storage::fake('public');

        $statuses = ['Draft', 'Diajukan', 'Ditolak', 'Disetujui'];

        // 1. Role berhak: Admin, Tendik, Dosen pemilik, PJ satu prodi dapat menghapus pada semua 4 status
        foreach ([$this->adminUser, $this->tendikUser, $this->dosenOwnerUser, $this->pjSameProdiUser] as $authorizedUser) {
            foreach ($statuses as $status) {
                $item = $this->createItemWithBukti($this->dosenOwner, $status);
                $path = $item->bukti_rekognisi;

                $this->actingAs($authorizedUser)
                    ->deleteJson(route('rekognisi-lainnya.bukti.delete', $item->id))
                    ->assertStatus(200);

                Storage::disk('public')->assertMissing($path);
                $this->assertNull($item->fresh()->bukti_rekognisi);
            }
        }

        // 2. Dosen kolaborator dapat menghapus bukti pengajuan tempat ia berkolaborasi
        $collabItem = $this->createItemWithBukti($this->dosenOwner, 'Diajukan');
        KolaboratorRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $collabItem->id,
            'dosen_id' => $this->dosenCollab->id,
        ]);
        $collabPath = $collabItem->bukti_rekognisi;
        $this->actingAs($this->dosenCollabUser)
            ->deleteJson(route('rekognisi-lainnya.bukti.delete', $collabItem->id))
            ->assertStatus(200);
        Storage::disk('public')->assertMissing($collabPath);

        // 3. Role TIDAK berhak via direct request (Dosen lain & PJ prodi lain) ditolak 403 pada semua 4 status
        foreach ($statuses as $status) {
            $item = $this->createItemWithBukti($this->dosenOwner, $status);
            $path = $item->bukti_rekognisi;

            $this->actingAs($this->dosenOtherUser)
                ->deleteJson(route('rekognisi-lainnya.bukti.delete', $item->id))
                ->assertStatus(403);
            Storage::disk('public')->assertExists($path);
            $this->assertSame($path, $item->fresh()->bukti_rekognisi);

            $this->actingAs($this->pjOtherProdiUser)
                ->deleteJson(route('rekognisi-lainnya.bukti.delete', $item->id))
                ->assertStatus(403);
            Storage::disk('public')->assertExists($path);
            $this->assertSame($path, $item->fresh()->bukti_rekognisi);
        }
    }
}
