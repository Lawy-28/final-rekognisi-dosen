<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\KolaboratorRekognisiLainnya;
use App\Models\Notifikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RekognisiLainnyaUploadBuktiTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dosenOwnerUser;
    private Dosen $dosenOwner;
    private User $dosenCollabUser;
    private Dosen $dosenCollab;
    private User $dosenOtherUser;
    private User $tendikUser;
    private User $pjSameProdiUser;
    private User $pjOtherProdiUser;

    /** @var array<int, string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.rlup@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Upload RL',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenOwnerUser = User::forceCreate([
            'email' => 'dosen.upowner@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenOwner = Dosen::create([
            'user_id' => $this->dosenOwnerUser->id,
            'nama_lengkap' => 'Dosen Pemilik RL',
            'nip' => '6660000001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenCollabUser = User::forceCreate([
            'email' => 'dosen.upcollab@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosenCollab = Dosen::create([
            'user_id' => $this->dosenCollabUser->id,
            'nama_lengkap' => 'Dosen Kolaborator RL',
            'nip' => '6660000002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenOtherUser = User::forceCreate([
            'email' => 'dosen.upother@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->dosenOtherUser->id,
            'nama_lengkap' => 'Dosen Lain RL',
            'nip' => '6660000003',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.rlup@example.test',
            'password' => Hash::make('password123'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Tendik Upload RL',
            'nip' => '6660000004',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjSameProdiUser = User::forceCreate([
            'email' => 'pj.upsame@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjSameProdiUser->id,
            'nama_lengkap' => 'PJ Satu Prodi RL',
            'nip' => '6660000005',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjOtherProdiUser = User::forceCreate([
            'email' => 'pj.upother@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjOtherProdiUser->id,
            'nama_lengkap' => 'PJ Prodi Lain RL',
            'nip' => '6660000006',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Perpustakaan dan Sains Informasi',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
        $this->tmpFiles = [];
        parent::tearDown();
    }

    private function makeRealFile(string $name, string $mime, string $content): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rl_upload_test_');
        file_put_contents($tmp, $content);
        $this->tmpFiles[] = $tmp;

        return new UploadedFile($tmp, $name, $mime, null, true);
    }

    private function makeValidPdf(string $name = 'bukti.pdf', int $bytes = 4096): UploadedFile
    {
        $header = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        return $this->makeRealFile($name, 'application/pdf', $header . str_repeat('0', max(0, $bytes - strlen($header))));
    }

    private function makeValidPng(string $name = 'bukti.png'): UploadedFile
    {
        return $this->makeRealFile(
            $name,
            'image/png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
        );
    }

    private function makeValidJpg(string $name = 'bukti.jpg'): UploadedFile
    {
        return $this->makeRealFile(
            $name,
            'image/jpeg',
            base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==')
        );
    }

    private function createItem(string $status = 'Draft'): RekognisiLainnya
    {
        $judul = 'Keynote Simposium ' . uniqid();
        $item = RekognisiLainnya::create([
            'dosen_id' => $this->dosenOwner->id,
            'nama_dosen' => $this->dosenOwner->nama_lengkap,
            'judul_rekognisi' => $judul,
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemendikbud',
            'bukti_rekognisi' => null,
            'status' => $status,
            'created_by' => $this->dosenOwnerUser->id,
        ]);

        Rekognisi::create([
            'dosen_id' => $this->dosenOwner->id,
            'nama_dosen' => $this->dosenOwner->nama_lengkap,
            'bentuk_rekognisi' => $judul,
            'kategori' => 'Rekognisi Lainnya',
            'tahun' => 2026,
            'penyelenggara' => 'Kemendikbud',
            'tingkat' => 'Nasional',
            'status' => $status,
            'created_by' => $this->dosenOwnerUser->id,
        ]);

        return $item;
    }

    public function test_unggah_bukti_berhasil_di_semua_status_untuk_role_berhak_tanpa_mengubah_status_atau_memicu_pengajuan(): void
    {
        Storage::fake('public');

        $statuses = ['Draft', 'Diajukan', 'Ditolak', 'Disetujui'];

        foreach ([$this->adminUser, $this->tendikUser, $this->dosenOwnerUser, $this->pjSameProdiUser] as $user) {
            foreach ($statuses as $status) {
                $item = $this->createItem($status);
                $notifBefore = Notifikasi::count();

                $this->actingAs($user)
                    ->postJson(route('rekognisi-lainnya.bukti.upload', $item->id), [
                        'bukti_rekognisi' => $this->makeValidPdf("bukti_{$user->role}_{$status}.pdf"),
                    ])
                    ->assertStatus(200)
                    ->assertJsonPath('message', 'Bukti rekognisi berhasil diunggah!');

                $item->refresh();
                $this->assertNotNull($item->bukti_rekognisi);
                Storage::disk('public')->assertExists($item->bukti_rekognisi);

                // Status & data utama tidak berubah, tidak memicu notifikasi pengajuan ulang
                $this->assertSame($status, $item->status);
                $this->assertSame($notifBefore, Notifikasi::count());
            }
        }

        // Dosen kolaborator juga dapat mengunggah bukti (termasuk pada status Diajukan)
        $collabItem = $this->createItem('Diajukan');
        KolaboratorRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $collabItem->id,
            'dosen_id' => $this->dosenCollab->id,
        ]);

        $this->actingAs($this->dosenCollabUser)
            ->postJson(route('rekognisi-lainnya.bukti.upload', $collabItem->id), [
                'bukti_rekognisi' => $this->makeValidPng('kolaborator.png'),
            ])
            ->assertStatus(200);

        $collabItem->refresh();
        $this->assertSame('Diajukan', $collabItem->status);
        Storage::disk('public')->assertExists($collabItem->bukti_rekognisi);
    }

    public function test_pengguna_tidak_berhak_ditolak_403_via_direct_request_dan_validasi_pengajuan_tendik_tetap_aktif(): void
    {
        Storage::fake('public');

        foreach (['Draft', 'Diajukan', 'Ditolak', 'Disetujui'] as $status) {
            $item = $this->createItem($status);

            // Dosen lain ditolak 403
            $this->actingAs($this->dosenOtherUser)
                ->postJson(route('rekognisi-lainnya.bukti.upload', $item->id), [
                    'bukti_rekognisi' => $this->makeValidPdf('ilegal.pdf'),
                ])
                ->assertStatus(403);
            $this->assertNull($item->fresh()->bukti_rekognisi);

            // PJ prodi lain ditolak 403
            $this->actingAs($this->pjOtherProdiUser)
                ->postJson(route('rekognisi-lainnya.bukti.upload', $item->id), [
                    'bukti_rekognisi' => $this->makeValidPdf('ilegal_pj.pdf'),
                ])
                ->assertStatus(403);
            $this->assertNull($item->fresh()->bukti_rekognisi);
        }

        // Validasi status Draft pada pengajuan rekognisi yang sebenarnya (endpoint update) tetap utuh
        $diajukan = $this->createItem('Diajukan');
        $this->actingAs($this->tendikUser)
            ->postJson(route('rekognisi-lainnya.update', $diajukan->id), [
                'judul_rekognisi' => $diajukan->judul_rekognisi,
                'tahun_rekognisi' => $diajukan->tahun_rekognisi,
                'tingkat_rekognisi' => $diajukan->tingkat_rekognisi,
                'penyelenggara_rekognisi' => $diajukan->penyelenggara_rekognisi,
                'status' => 'Diajukan',
            ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Hanya data dengan status draft yang dapat diajukan.');
    }

    public function test_format_pdf_jpg_jpeg_png_maks_5mb_dan_view_detail_menggunakan_endpoint_bukti_terpisah(): void
    {
        Storage::fake('public');

        $item = $this->createItem('Diajukan');

        // Detail view memanggil endpoint terpisah /rekognisi-lainnya/{id}/bukti
        $this->actingAs($this->tendikUser)
            ->get(route('rekognisi-lainnya.show', $item->id))
            ->assertStatus(200)
            ->assertSee('/rekognisi-lainnya/${id}/bukti', false);

        // Tolak format terlarang & ekstensi palsu
        foreach ([
            UploadedFile::fake()->create('rekap.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            UploadedFile::fake()->create('dok.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            UploadedFile::fake()->create('slide.pptx', 10, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
            $this->makeRealFile('palsu.pdf', 'application/pdf', '<?php echo "spoof"; ?>'),
        ] as $bad) {
            $this->actingAs($this->tendikUser)
                ->postJson(route('rekognisi-lainnya.bukti.upload', $item->id), ['bukti_rekognisi' => $bad])
                ->assertStatus(422)
                ->assertJsonPath('errors.bukti_rekognisi.0', 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.');
        }

        // Tolak > 5 MB
        $this->actingAs($this->tendikUser)
            ->postJson(route('rekognisi-lainnya.bukti.upload', $item->id), [
                'bukti_rekognisi' => $this->makeValidPdf('besar.pdf', (5 * 1024 * 1024) + 1024),
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.bukti_rekognisi.0', 'Ukuran file maksimal 5 MB.');

        $this->assertNull($item->fresh()->bukti_rekognisi);

        // Terima JPG, JPEG, PNG, dan PDF valid (dan mengganti bukti lama dengan bersih)
        foreach ([
            $this->makeValidJpg('foto.jpg'),
            $this->makeValidJpg('foto.jpeg'),
            $this->makeValidPng('gambar.png'),
            $this->makeValidPdf('Dokumen_Bukti_Valid_Rekognisi_Lainnya_2026.pdf', 8192),
        ] as $valid) {
            $prevPath = $item->fresh()->bukti_rekognisi;

            $this->actingAs($this->tendikUser)
                ->postJson(route('rekognisi-lainnya.bukti.upload', $item->id), ['bukti_rekognisi' => $valid])
                ->assertStatus(200);

            $newPath = $item->fresh()->bukti_rekognisi;
            Storage::disk('public')->assertExists($newPath);
            if ($prevPath) {
                Storage::disk('public')->assertMissing($prevPath);
            }
        }

        // Halaman detail menampilkan bukti terbaru + ukuran + tombol hapus + download
        $this->actingAs($this->tendikUser)
            ->get(route('rekognisi-lainnya.show', $item->id))
            ->assertStatus(200)
            ->assertSee('Dokumen_Bukti_Valid_Rekognisi_Lainnya_2026.pdf')
            ->assertSee('KB')
            ->assertSee("hapusBuktiRekognisiLainnya('{$item->id}')", false);
    }
}
