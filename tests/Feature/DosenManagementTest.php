<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Dosen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DosenManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $dosenUser1;
    private Dosen $dosen1;
    private User $dosenUser2;
    private Dosen $dosen2;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat akun admin lokal
        $this->admin = User::forceCreate([
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        // Buat akun dosen 1
        $this->dosenUser1 = User::forceCreate([
            'email' => 'dosen1@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen1 = Dosen::create([
            'user_id' => $this->dosenUser1->id,
            'nama_lengkap' => 'Dosen Satu, M.Kom.',
            'nip' => '111222333',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'no_telepon' => '0811111111',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        // Buat akun dosen 2
        $this->dosenUser2 = User::forceCreate([
            'email' => 'dosen2@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen2 = Dosen::create([
            'user_id' => $this->dosenUser2->id,
            'nama_lengkap' => 'Dosen Dua, Ph.D.',
            'nip' => '444555666',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'no_telepon' => '0822222222',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    public function test_relasi_antara_user_dan_dosen_berjalan_dengan_baik(): void
    {
        $this->assertInstanceOf(Dosen::class, $this->dosenUser1->dosen);
        $this->assertEquals($this->dosen1->id, $this->dosenUser1->dosen->id);

        $this->assertInstanceOf(User::class, $this->dosen1->user);
        $this->assertEquals($this->dosenUser1->id, $this->dosen1->user->id);
    }

    public function test_admin_dapat_melihat_daftar_dosen(): void
    {
        $response = $this->actingAs($this->admin)->get(route('kelola.dosen'));

        $response->assertStatus(200);
        $response->assertSee('Dosen Satu, M.Kom.');
        $response->assertSee('Dosen Dua, Ph.D.');
    }

    public function test_admin_dapat_melihat_detail_dosen(): void
    {
        $response = $this->actingAs($this->admin)->get(route('detail.dosen', ['dosen_id' => $this->dosen1->id]));

        $response->assertStatus(200);
        $response->assertSee('Dosen Satu, M.Kom.');
        $response->assertSee('111222333');
    }

    public function test_admin_dapat_mengubah_data_dosen(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
            'id' => $this->dosen1->id,
            'namaLengkap' => 'Dosen Satu Diperbarui, M.Kom.',
            'nip' => '11122233399',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'nomerTelpon' => '0899999999',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('dosen', [
            'id' => $this->dosen1->id,
            'nama_lengkap' => 'Dosen Satu Diperbarui, M.Kom.',
            'nip' => '11122233399',
        ]);
    }

    public function test_dosen_hanya_dapat_mengubah_profil_miliknya_sendiri(): void
    {
        // Dosen 1 mencoba mengubah profil Dosen 2 -> Ditolak 403
        $response = $this->actingAs($this->dosenUser1)->postJson(route('update.dosen'), [
            'id' => $this->dosen2->id,
            'namaLengkap' => 'Usaha Modifikasi Ilegal',
        ]);

        $response->assertStatus(403);

        // Dosen 1 mengubah profilnya sendiri -> Diterima 200
        $responseSelf = $this->actingAs($this->dosenUser1)->postJson(route('update.dosen'), [
            'id' => $this->dosen1->id,
            'namaLengkap' => 'Dosen Satu Mandiri, M.Kom.',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'nomerTelpon' => '0812345678',
        ]);

        $responseSelf->assertStatus(200);
        $this->assertDatabaseHas('dosen', [
            'id' => $this->dosen1->id,
            'nama_lengkap' => 'Dosen Satu Mandiri, M.Kom.',
        ]);
    }

    public function test_admin_dapat_menghapus_data_dosen(): void
    {
        $dosenId = $this->dosen2->id;
        $userId = $this->dosenUser2->id;

        $response = $this->actingAs($this->admin)->delete(route('delete.dosen', ['dosen_id' => $userId]));

        $response->assertStatus(200);
        $this->assertDatabaseMissing('dosen', ['id' => $dosenId]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_pengguna_terautentikasi_dapat_mengakses_rekognisi_hub(): void
    {
        $response = $this->actingAs($this->admin)->get(route('rekognisi.dosen.hub'));
        $response->assertStatus(200);

        $responseDosen = $this->actingAs($this->dosenUser1)->get(route('rekognisi.dosen.hub'));
        $responseDosen->assertStatus(200);
    }
}

