<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\KolaboratorRekognisi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CollaboratorAvatarAndFunctionTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $ownerUser;
    private User $collabUser;
    private User $tendikUser;
    private Dosen $ownerDosen;
    private Dosen $collabDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.kol@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Yarsi',
            'no_telepon' => '081234567890',
        ]);

        $this->ownerUser = User::forceCreate([
            'email' => 'herika.kol@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->ownerDosen = Dosen::create([
            'user_id' => $this->ownerUser->id,
            'nama_lengkap' => 'Herika Hayurani, M.Kom.',
            'nip' => '198601010001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
        ]);

        $this->collabUser = User::forceCreate([
            'email' => 'sabiq.kol@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->collabDosen = Dosen::create([
            'user_id' => $this->collabUser->id,
            'nama_lengkap' => 'Ahmad Sabiq, M.Kom.',
            'nip' => '198701010002',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg', // tidak ada di disk
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.kol@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
    }

    public function test_kolaborator_tanpa_foto_valid_menampilkan_avatar_inisial_dosen_kolaborator_dan_mencegah_duplikasi(): void
    {
        $rek = Rekognisi::create([
            'dosen_id' => $this->ownerDosen->id,
            'nama_dosen' => $this->ownerDosen->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Keynote Speaker',
            'penyelenggara' => 'YARSI',
            'tingkat' => 'Regional',
            'tahun' => 2026,
            'status' => 'Diajukan',
        ]);

        // Pemilik (Dosen) menambahkan Ahmad Sabiq sebagai kolaborator
        $addRes = $this->actingAs($this->ownerUser)->postJson(route('add.kolaborasi.rekognisi'), [
            'dosen_id' => (string) $this->collabDosen->id,
            'rekognisi_id' => (string) $rek->id,
        ]);
        $addRes->assertStatus(200);

        // Duplikasi kolaborator harus ditolak (422)
        $dupRes = $this->actingAs($this->ownerUser)->postJson(route('add.kolaborasi.rekognisi'), [
            'dosen_id' => (string) $this->collabDosen->id,
            'rekognisi_id' => (string) $rek->id,
        ]);
        $dupRes->assertStatus(422);
        $this->assertSame(1, KolaboratorRekognisi::where('rekognisi_id', $rek->id)->count());

        // Admin membuka Detail Rekognisi -> avatar kolaborator menampilkan AS (Ahmad Sabiq), bukan AY (Admin) dan bukan alt="User"
        $page = $this->actingAs($this->adminUser)->get(route('detail.rekognisi', $rek->id));
        $page->assertStatus(200);
        $page->assertSee('Ahmad Sabiq, M.Kom.');
        $page->assertSee('aria-label="Ahmad Sabiq, M.Kom."', false);
        $page->assertSee('>AS<', false);
        $page->assertDontSee('alt="User"', false);

        // Tendik tidak punya izin menambah/menghapus kolaborator (403)
        $this->actingAs($this->tendikUser)->postJson(route('add.kolaborasi.rekognisi'), [
            'dosen_id' => (string) $this->collabDosen->id,
            'rekognisi_id' => (string) $rek->id,
        ])->assertStatus(403);

        // Hapus kolaborator oleh Admin berhasil
        $kol = KolaboratorRekognisi::where('rekognisi_id', $rek->id)->firstOrFail();
        $this->actingAs($this->adminUser)->deleteJson(route('delete.kolaborasi.rekognisi', $kol->id))->assertStatus(200);
        $this->assertDatabaseMissing('kolaborator_rekognisi', ['id' => $kol->id]);
    }

    public function test_kolaborator_dengan_foto_valid_menampilkan_img_dan_fallback_onerror_pada_rekognisi_lainnya(): void
    {
        $tempRelPath = 'storage/test_collab_avatar_' . uniqid() . '.png';
        $tempAbsPath = public_path($tempRelPath);
        if (!is_dir(dirname($tempAbsPath))) {
            mkdir(dirname($tempAbsPath), 0777, true);
        }
        file_put_contents($tempAbsPath, 'fake-png');

        try {
            $this->collabDosen->update(['foto_profile' => $tempRelPath]);

            $rl = RekognisiLainnya::create([
                'dosen_id' => $this->ownerDosen->id,
                'nama_dosen' => $this->ownerDosen->nama_lengkap,
                'judul_rekognisi' => 'Editor Jurnal',
                'penyelenggara_rekognisi' => 'APTIKOM',
                'tahun_rekognisi' => 2026,
                'tingkat_rekognisi' => 'Nasional',
                'status' => 'Draft',
            ]);

            $this->actingAs($this->adminUser)->postJson(route('rekognisi-lainnya.kolaborasi.add', $rl->id), [
                'dosen_id' => $this->collabDosen->id,
            ])->assertStatus(200);

            $page = $this->actingAs($this->ownerUser)->get(route('rekognisi-lainnya.show', $rl->id));
            $page->assertStatus(200);
            $page->assertSee(asset($tempRelPath), false);
            $page->assertSee('alt="Ahmad Sabiq, M.Kom."', false);
            $page->assertSee('onerror="this.style.display=\'none\'', false);
            $page->assertSee('>AS<', false);
            $page->assertDontSee('alt="User"', false);
        } finally {
            if (file_exists($tempAbsPath)) {
                unlink($tempAbsPath);
            }
        }
    }
}
