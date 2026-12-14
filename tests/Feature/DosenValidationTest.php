<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Dosen;
use App\Services\LdapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

class DosenValidationTest extends TestCase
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

        $this->admin = User::forceCreate([
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->dosenUser1 = User::forceCreate([
            'email' => 'dosen1@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen1 = Dosen::create([
            'user_id' => $this->dosenUser1->id,
            'nama_lengkap' => 'Dosen Satu, M.Kom.',
            'nip' => '1234567890',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'no_telepon' => '0811111111',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenUser2 = User::forceCreate([
            'email' => 'dosen2@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $this->dosen2 = Dosen::create([
            'user_id' => $this->dosenUser2->id,
            'nama_lengkap' => 'Dosen Dua, Ph.D.',
            'nip' => '9876543210',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'no_telepon' => '0822222222',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    /**
     * 1. NIP yang hanya berisi angka dapat diproses jika memenuhi aturan lainnya.
     */
    public function test_nip_yang_hanya_berisi_angka_dapat_diproses(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
            'email' => 'dosen.baru@example.test',
            'password' => 'password123',
            'namaLengkap' => 'Dosen Baru, M.T.',
            'nip' => '1234567812',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('dosen', [
            'nip' => '1234567812',
            'nama_lengkap' => 'Dosen Baru, M.T.',
        ]);
    }

    /**
     * 2. NIP yang mengandung huruf ditolak.
     */
    public function test_nip_yang_mengandung_huruf_ditolak(): void
    {
        // Saat tambah dosen
        $responseAdd = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
            'email' => 'dosen.huruf@example.test',
            'password' => 'password123',
            'namaLengkap' => 'Dosen Huruf, M.T.',
            'nip' => '12345678AB',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        $responseAdd->assertStatus(422)
            ->assertJsonValidationErrors(['nip']);

        // Saat edit dosen
        $responseEdit = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
            'id' => $this->dosen1->id,
            'namaLengkap' => 'Dosen Satu, M.Kom.',
            'nip' => '12345678AB',
        ]);

        $responseEdit->assertStatus(422)
            ->assertJsonValidationErrors(['nip']);
    }

    /**
     * 3. NIP yang mengandung simbol atau payload SQL injection ditolak (HTTP 422) dan tidak mengubah data di database.
     */
    public function test_nip_yang_mengandung_simbol_atau_payload_ditolak(): void
    {
        $payloads = [
            "' OR 1=1--",
            "12345678' OR '1'='1",
        ];

        foreach ($payloads as $sqlPayload) {
            // Tambah dosen dengan payload SQL
            $responseAdd = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
                'email' => 'dosen.sqli.' . md5($sqlPayload) . '@example.test',
                'password' => 'password123',
                'namaLengkap' => 'Dosen SQLi, M.T.',
                'nip' => $sqlPayload,
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
            ]);

            $responseAdd->assertStatus(422)
                ->assertJsonValidationErrors(['nip']);

            // Edit dosen dengan payload SQL
            $responseEdit = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
                'id' => $this->dosen1->id,
                'namaLengkap' => 'Dosen Satu, M.Kom.',
                'nip' => $sqlPayload,
            ]);

            $responseEdit->assertStatus(422)
                ->assertJsonValidationErrors(['nip']);

            // Pastikan tidak ada NIP bertuliskan payload SQL di database
            $this->assertDatabaseMissing('dosen', ['nip' => $sqlPayload]);
        }

        // Pastikan data dosen yang sudah ada tetap utuh dan query tidak termanipulasi
        $this->assertDatabaseHas('dosen', [
            'id' => $this->dosen1->id,
            'nip' => '1234567890',
            'nama_lengkap' => 'Dosen Satu, M.Kom.',
        ]);
    }

    /**
     * 4. NIP yang diawali angka 0 tetap diterima.
     */
    public function test_nip_yang_diawali_angka_0_tetap_diterima(): void
    {
        $nipDenganNol = '0128391283';

        $response = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
            'email' => 'dosen.nol@example.test',
            'password' => 'password123',
            'namaLengkap' => 'Dosen Awalan Nol, M.T.',
            'nip' => $nipDenganNol,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('dosen', [
            'nip' => '0128391283',
            'nama_lengkap' => 'Dosen Awalan Nol, M.T.',
        ]);
    }

    /**
     * 5. NIP duplikat ditolak.
     */
    public function test_nip_duplikat_ditolak(): void
    {
        // NIP milik dosen1 ('1234567890') dicoba didaftarkan kembali
        $responseAdd = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
            'email' => 'dosen.duplikat@example.test',
            'password' => 'password123',
            'namaLengkap' => 'Dosen Duplikat, M.T.',
            'nip' => $this->dosen1->nip,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        $responseAdd->assertStatus(422)
            ->assertJsonValidationErrors(['nip']);

        // Dosen 2 mencoba mengganti NIP menjadi milik Dosen 1
        $responseEdit = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
            'id' => $this->dosen2->id,
            'namaLengkap' => 'Dosen Dua, Ph.D.',
            'nip' => $this->dosen1->nip,
        ]);

        $responseEdit->assertStatus(422)
            ->assertJsonValidationErrors(['nip']);
    }

    /**
     * 6. Saat edit, NIP milik dosen itu sendiri tetap dapat digunakan.
     */
    public function test_saat_edit_nip_milik_dosen_itu_sendiri_tetap_dapat_digunakan(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
            'id' => $this->dosen1->id,
            'namaLengkap' => 'Dosen Satu Diperbarui, M.Kom.',
            'nip' => $this->dosen1->nip, // NIP tidak berubah
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'nomerTelpon' => '0899999999',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('dosen', [
            'id' => $this->dosen1->id,
            'nip' => $this->dosen1->nip,
            'nama_lengkap' => 'Dosen Satu Diperbarui, M.Kom.',
        ]);
    }

    /**
     * 7. Nama dosen kosong ditolak jika wajib.
     */
    public function test_nama_dosen_kosong_ditolak(): void
    {
        // Tambah dosen tanpa nama
        $responseAdd = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
            'email' => 'dosen.noname@example.test',
            'password' => 'password123',
            'namaLengkap' => '',
            'nip' => '8888777711',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        $responseAdd->assertStatus(422)
            ->assertJsonValidationErrors(['namaLengkap']);

        // Edit dosen dengan nama kosong
        $responseEdit = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
            'id' => $this->dosen1->id,
            'namaLengkap' => '',
            'nip' => $this->dosen1->nip,
        ]);

        $responseEdit->assertStatus(422)
            ->assertJsonValidationErrors(['namaLengkap']);
    }

    /**
     * 8. Nama dosen lebih dari 255 karakter ditolak.
     */
    public function test_nama_dosen_lebih_dari_255_karakter_ditolak(): void
    {
        $longName = str_repeat('A', 256);

        // Tambah dosen
        $responseAdd = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
            'email' => 'dosen.long@example.test',
            'password' => 'password123',
            'namaLengkap' => $longName,
            'nip' => '7777888822',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        $responseAdd->assertStatus(422)
            ->assertJsonValidationErrors(['namaLengkap']);

        // Edit dosen
        $responseEdit = $this->actingAs($this->admin)->postJson(route('update.dosen'), [
            'id' => $this->dosen1->id,
            'namaLengkap' => $longName,
            'nip' => $this->dosen1->nip,
        ]);

        $responseEdit->assertStatus(422)
            ->assertJsonValidationErrors(['namaLengkap']);
    }

    /**
     * 9. Nama dengan gelar atau karakter yang wajar tetap diterima.
     */
    public function test_nama_dengan_gelar_dan_karakter_wajar_tetap_diterima(): void
    {
        $validNames = [
            'Dr. Ahmad, M.Kom.',
            "Ma'ruf Al-Attas",
            'Andreas Febrian, S.Kom., M.Kom., Ph.D.',
        ];

        foreach ($validNames as $index => $name) {
            $response = $this->actingAs($this->admin)->postJson(route('add.dosen'), [
                'email' => "dosen.valid{$index}@example.test",
                'password' => 'password123',
                'namaLengkap' => $name,
                'nip' => '55556666' . $index,
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
            ]);

            $response->assertStatus(200);
            $this->assertDatabaseHas('dosen', [
                'nama_lengkap' => $name,
                'nip' => '55556666' . $index,
            ]);
        }
    }

    /**
     * 10. Proses login LDAP yang sudah ada tetap berjalan normal.
     */
    public function test_login_ldap_tetap_berjalan_normal_dan_nama_disimpan_aman(): void
    {
        $ldapEmail = 'dosen.ldap@yarsi.ac.id';
        $ldapPass = 'KredensialLdap!2026';
        $ldapName = 'Prof. Dr. Dosen LDAP, M.Kom.';

        $this->mock(LdapService::class, function (MockInterface $mock) use ($ldapEmail, $ldapPass, $ldapName) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('authenticate')
                ->once()
                ->with($ldapEmail, $ldapPass)
                ->andReturn([
                    'username' => 'dosen.ldap',
                    'email' => $ldapEmail,
                    'name' => $ldapName,
                ]);
        });

        $response = $this->postJson(route('login.check'), [
            'email' => $ldapEmail,
            'password' => $ldapPass,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('msg', 'Login berhasil.');

        $this->assertDatabaseHas('dosen', [
            'nama_lengkap' => $ldapName,
        ]);
    }
}
