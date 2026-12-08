<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\KomentarRekognisiLainnya;
use App\Models\KomentarSertifikasi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommentAvatarDisplayTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $dosenUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.avatar@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Yarsi',
            'no_telepon' => '081234567890',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.avatar@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Ahmad Sabiq, M.Kom.',
            'nip' => '199101010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);
    }

    public function test_komentar_dengan_foto_tidak_ada_di_disk_menampilkan_inisial_pemberi_komentar_tanpa_alt_user(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Reviewer Jurnal',
            'penyelenggara_rekognisi' => 'APTIKOM',
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Regional',
            'status' => 'Diajukan',
        ]);

        // Komentar lama dari Admin Yarsi dengan path foto yang tidak ada di disk
        KomentarRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $rl->id,
            'nama_lengkap' => 'Admin Yarsi',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Mohon lengkapi bukti pendukung.',
        ]);

        // Login sebagai Dosen (inisial AS) — komentar dari Admin Yarsi harus tetap menampilkan AY, bukan AS
        $response = $this->actingAs($this->dosenUser)->get(route('rekognisi-lainnya.show', $rl->id));

        $response->assertStatus(200);
        $response->assertSee('Admin Yarsi');
        $response->assertSee('Mohon lengkapi bukti pendukung.');
        $response->assertSee('aria-label="Admin Yarsi"', false);
        $response->assertSee('>AY<', false);
        $response->assertDontSee('alt="User"', false);
    }

    public function test_komentar_dengan_foto_valid_menampilkan_img_dan_fallback_onerror_inisial(): void
    {
        $tempRelPath = 'storage/test_comment_avatar_' . uniqid() . '.png';
        $tempAbsPath = public_path($tempRelPath);
        if (!is_dir(dirname($tempAbsPath))) {
            mkdir(dirname($tempAbsPath), 0777, true);
        }
        file_put_contents($tempAbsPath, 'fake-png-content');

        try {
            $sertif = Sertifikasi::create([
                'dosen_id' => $this->dosen->id,
                'nama_dosen' => $this->dosen->nama_lengkap,
                'jenis_sertifikasi' => 'Sertifikasi Cloud',
                'no_registrasi_pendidik' => 'REG-AV-1',
                'no_sk' => 'SK-AV-1',
                'tingkat_rekognisi' => 'Nasional',
                'tahun_sertifikasi' => 2026,
                'status' => 'Diajukan',
            ]);

            KomentarSertifikasi::create([
                'sertifikasi_id' => $sertif->id,
                'nama_lengkap' => 'Admin Yarsi',
                'foto_profile' => $tempRelPath,
                'komentar' => 'Sudah sesuai.',
            ]);

            $response = $this->actingAs($this->dosenUser)->get(route('detail.sertifikasi', $sertif->id));
            $response->assertStatus(200);
            $response->assertSee(asset($tempRelPath), false);
            $response->assertSee('alt="Admin Yarsi"', false);
            $response->assertSee('onerror="this.style.display=\'none\'', false);
            $response->assertSee('>AY<', false);
            $response->assertDontSee('alt="User"', false);
        } finally {
            if (file_exists($tempAbsPath)) {
                unlink($tempAbsPath);
            }
        }
    }

    public function test_tambah_komentar_baru_tetap_berfungsi_dan_menampilkan_avatar_inisial(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Narasumber Workshop',
            'penyelenggara_rekognisi' => 'YARSI',
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Diajukan',
        ]);

        $postRes = $this->actingAs($this->adminUser)->postJson(route('rekognisi-lainnya.komentar.add', $rl->id), [
            'komentar' => 'Komentar verifikasi baru.',
        ]);

        $postRes->assertStatus(200);

        $detailRes = $this->actingAs($this->adminUser)->get(route('rekognisi-lainnya.show', $rl->id));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('Komentar verifikasi baru.');
        $detailRes->assertSee('aria-label="Admin Yarsi"', false);
        $detailRes->assertSee('>AY<', false);
        $detailRes->assertDontSee('alt="User"', false);
    }
}
