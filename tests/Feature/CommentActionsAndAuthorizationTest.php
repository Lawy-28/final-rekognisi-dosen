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

class CommentActionsAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $pjSameProdi;
    private User $pjOtherProdi;
    private User $dosenUser;
    private User $tendikUser;
    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.cmt@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Yarsi',
            'no_telepon' => '081234567890',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.cmt@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Ahmad Sabiq, M.Kom.',
            'nip' => '199201010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->pjSameProdi = User::forceCreate([
            'email' => 'pj.ti@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjSameProdi->id,
            'nama_lengkap' => 'PJ Teknik Informatika',
            'nip' => '198001010010',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->pjOtherProdi = User::forceCreate([
            'email' => 'pj.pdsi@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjOtherProdi->id,
            'nama_lengkap' => 'PJ PDSI',
            'nip' => '198001010011',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Perpustakaan dan Sains Informasi',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.cmt@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
    }

    public function test_ikon_centang_terpisah_dari_tombol_hapus_dan_hanya_tampil_untuk_verifikator(): void
    {
        $rl = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Juri Lomba',
            'penyelenggara_rekognisi' => 'YARSI',
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'status' => 'Diajukan',
        ]);

        $km = KomentarRekognisiLainnya::create([
            'rekognisi_lainnya_id' => $rl->id,
            'nama_lengkap' => 'Admin Yarsi',
            'komentar' => 'Catatan revisi.',
        ]);

        // Admin melihat indikator centang (span tanpa onclick) dan tombol sampah terpisah (button dengan onclick)
        $adminPage = $this->actingAs($this->adminUser)->get(route('rekognisi-lainnya.show', $rl->id));
        $adminPage->assertStatus(200);
        $adminPage->assertSee('<span aria-label="Status Komentar"', false);
        $adminPage->assertSee('aria-label="Hapus Komentar"', false);
        $adminPage->assertSee("onclick=\"hapusKomentarRekognisiLainnya('{$km->id}')\"", false);
        $adminPage->assertSee('aria-label="Admin Yarsi"', false); // Avatar tetap terjaga

        // PJ prodi yang sama juga melihat keduanya
        $pjPage = $this->actingAs($this->pjSameProdi)->get(route('rekognisi-lainnya.show', $rl->id));
        $pjPage->assertStatus(200);
        $pjPage->assertSee('aria-label="Status Komentar"', false);
        $pjPage->assertSee('aria-label="Hapus Komentar"', false);

        // Dosen & Tendik tidak melihat tombol hapus komentar
        $dosenPage = $this->actingAs($this->dosenUser)->get(route('rekognisi-lainnya.show', $rl->id));
        $dosenPage->assertStatus(200);
        $dosenPage->assertDontSee('aria-label="Hapus Komentar"', false);

        $tendikPage = $this->actingAs($this->tendikUser)->get(route('rekognisi-lainnya.show', $rl->id));
        $tendikPage->assertStatus(200);
        $tendikPage->assertDontSee('aria-label="Hapus Komentar"', false);
    }

    public function test_otorisasi_backend_hapus_komentar_dan_hanya_menghapus_komentar_terpilih(): void
    {
        $sertif = Sertifikasi::create([
            'dosen_id' => $this->dosen->id,
            'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'Sertifikasi Keamanan',
            'no_registrasi_pendidik' => 'REG-CMT-1',
            'no_sk' => 'SK-CMT-1',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2026,
            'status' => 'Diajukan',
        ]);

        $km1 = KomentarSertifikasi::create([
            'sertifikasi_id' => $sertif->id,
            'nama_lengkap' => 'Admin Yarsi',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Komentar pertama.',
        ]);

        $km2 = KomentarSertifikasi::create([
            'sertifikasi_id' => $sertif->id,
            'nama_lengkap' => 'Admin Yarsi',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Komentar kedua tetap ada.',
        ]);

        // Dosen, Tendik, dan PJ prodi lain DITOLAK (403) saat akses langsung ke endpoint hapus komentar
        $this->actingAs($this->dosenUser)
            ->getJson(route('delete.komentar.sertifikasi', $km1->id))
            ->assertStatus(403);

        $this->actingAs($this->tendikUser)
            ->getJson(route('delete.komentar.sertifikasi', $km1->id))
            ->assertStatus(403);

        $this->actingAs($this->pjOtherProdi)
            ->getJson(route('delete.komentar.sertifikasi', $km1->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('komentar_sertifikasis', ['id' => $km1->id]);
        $this->assertDatabaseHas('komentar_sertifikasis', ['id' => $km2->id]);

        // PJ prodi yang sama BERHASIL menghapus km1 saja; km2 tetap utuh
        $this->actingAs($this->pjSameProdi)
            ->getJson(route('delete.komentar.sertifikasi', $km1->id))
            ->assertStatus(200);

        $this->assertDatabaseMissing('komentar_sertifikasis', ['id' => $km1->id]);
        $this->assertDatabaseHas('komentar_sertifikasis', ['id' => $km2->id]);
    }
}
