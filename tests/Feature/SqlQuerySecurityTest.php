<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Rekognisi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SqlQuerySecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $dosenUser1;
    private Dosen $dosen1;
    private User $dosenUser2;
    private Dosen $dosen2;
    private Rekognisi $rekognisi1;
    private Rekognisi $rekognisi2;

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
            'nama_lengkap' => 'Prof. Dr. Irfan Tarjianto, M.Kom.',
            'nip' => '1402021001',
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
            'nama_lengkap' => 'Dr. Budi Santoso, M.Sc.',
            'nip' => '1402021002',
            'fakultas' => 'Fakultas Kedokteran',
            'prodi' => 'Kedokteran',
            'no_telepon' => '0822222222',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->rekognisi1 = Rekognisi::create([
            'dosen_id' => $this->dosen1->id,
            'nama_dosen' => $this->dosen1->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Pembicara Kunci Seminar Internasional IEEE',
            'tahun' => 2024,
            'penyelenggara' => 'IEEE Indonesia',
            'tingkat' => 'Internasional',
            'status' => 'Disetujui',
        ]);

        $this->rekognisi2 = Rekognisi::create([
            'dosen_id' => $this->dosen2->id,
            'nama_dosen' => $this->dosen2->nama_lengkap,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => 'Juri Lomba Karya Ilmiah Nasional',
            'tahun' => 2023,
            'penyelenggara' => 'Kemendikbud',
            'tingkat' => 'Nasional',
            'status' => 'Disetujui',
        ]);
    }

    /**
     * 1. Input pencarian ' OR 1=1-- dan 12345678' OR '1'='1 tidak membuat query mengembalikan seluruh data secara tidak semestinya.
     */
    public function test_pencarian_dengan_payload_sqli_or_1_equals_1_tidak_mengembalikan_seluruh_data(): void
    {
        $payloads = [
            "' OR 1=1--",
            "12345678' OR '1'='1",
        ];

        foreach ($payloads as $payload) {
            // Cari dosen dengan payload SQLi
            $responseDosen = $this->actingAs($this->admin)->getJson(route('search.dosen', ['keyword' => $payload]));
            $responseDosen->assertStatus(200);

            // Jika rentan SQLi, seluruh dosen (2 data) akan terambil karena kondisi OR 1=1
            // Karena aman dan berparameter, query mencari teks literal sehingga harus 0 hasil
            $responseDosen->assertJsonCount(0);

            // Cari rekognisi dashboard dengan payload SQLi
            $responseRekognisi = $this->actingAs($this->admin)->getJson(route('search.rekognisi', ['keyword' => $payload]));
            $responseRekognisi->assertStatus(200);
            $responseRekognisi->assertJsonCount(0);

            // Cari rekognisi public landing page dengan payload SQLi
            $responseLanding = $this->getJson(route('search.daftar.rekognisi', ['keyword' => $payload]));
            $responseLanding->assertStatus(200);
            $responseLanding->assertJsonCount(0);
        }
    }

    /**
     * 2. Input SQL Injection tidak dapat mengubah struktur query (UNION, subquery, stack query).
     */
    public function test_input_sqli_union_dan_tanda_kutip_tidak_mengubah_struktur_query(): void
    {
        $payloads = [
            "' UNION SELECT 1, 2, 3, 4, 5, 6, 7-- -",
            "'; DROP TABLE dosen; --",
            "\" OR \"a\"=\"a",
            "' OR ''='",
            "1' AND SLEEP(2) AND '1'='1",
        ];

        foreach ($payloads as $payload) {
            $response = $this->actingAs($this->admin)->getJson(route('search.dosen', ['keyword' => $payload]));
            $response->assertStatus(200);
            $response->assertJsonCount(0);

            // Pastikan data di tabel dosen tetap utuh dan tidak terhapus
            $this->assertDatabaseHas('dosen', ['id' => $this->dosen1->id]);
            $this->assertDatabaseHas('dosen', ['id' => $this->dosen2->id]);
        }
    }

    /**
     * 3. Pencarian dengan kata kunci normal tetap berfungsi dengan baik.
     */
    public function test_pencarian_dengan_kata_kunci_normal_tetap_berfungsi(): void
    {
        // Cari nama dosen 1
        $response1 = $this->actingAs($this->admin)->getJson(route('search.dosen', ['keyword' => 'Irfan']));
        $response1->assertStatus(200);
        $response1->assertJsonCount(1);
        $response1->assertJsonFragment(['nip' => '1402021001']);

        // Cari nama dosen 2
        $response2 = $this->actingAs($this->admin)->getJson(route('search.dosen', ['keyword' => 'Budi']));
        $response2->assertStatus(200);
        $response2->assertJsonCount(1);
        $response2->assertJsonFragment(['nip' => '1402021002']);

        // Cari rekognisi dengan kata kunci bentuk rekognisi
        $responseRekognisi = $this->actingAs($this->admin)->getJson(route('search.rekognisi', ['keyword' => 'IEEE']));
        $responseRekognisi->assertStatus(200);
        $responseRekognisi->assertJsonCount(1);
        $responseRekognisi->assertJsonFragment(['bentuk_rekognisi' => 'Pembicara Kunci Seminar Internasional IEEE']);
    }

    /**
     * 4. Filter status dan tahun yang disisipi karakter SQL tetap aman dan menggunakan parameter binding.
     */
    public function test_filter_status_dan_tahun_dengan_karakter_sql_tetap_aman(): void
    {
        $sqliStatus = "Disetujui' OR '1'='1";
        $sqliTahun = "2024' OR '1'='1";

        $response = $this->actingAs($this->admin)->getJson(route('search.rekognisi', [
            'status' => $sqliStatus,
            'tahun' => $sqliTahun,
        ]));

        $response->assertStatus(200);
        // Karena berparameter, status literal "Disetujui' OR '1'='1" tidak cocok dengan "Disetujui" murni
        $response->assertJsonCount(0);
    }

    /**
     * 5. Parameter ID pada route URL dengan manipulasi SQLi ditangani secara aman oleh Eloquent.
     */
    public function test_parameter_id_route_dengan_manipulasi_sqli_ditangani_aman(): void
    {
        $maliciousId = "1' OR '1'='1";

        // Akses detail dosen dengan manipulasi ID
        $response = $this->actingAs($this->admin)->get(route('detail.dosen', ['dosen_id' => $maliciousId]));
        // Harus 200 dengan view kosong atau 404, tidak boleh memunculkan SQL error 500
        $this->assertNotEquals(500, $response->getStatusCode());

        // Akses detail rekognisi dengan manipulasi ID
        $responseRekognisi = $this->actingAs($this->admin)->get(route('detail.rekognisi', ['rekognisi_id' => $maliciousId]));
        // Harus redirect 302 ke home atau 404, tidak boleh SQL error 500
        $this->assertNotEquals(500, $responseRekognisi->getStatusCode());
    }

    /**
     * 6. Parameter binding pada model User::accessibleDosenIds dan whereRaw tetap aman saat prodi disisipi karakter SQL.
     */
    public function test_whereraw_dan_parameter_binding_pada_model_user_kebal_sqli(): void
    {
        $pjUser = User::forceCreate([
            'email' => 'pj.sqli@example.test',
            'password' => Hash::make('password'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);

        $dosenPj = Dosen::create([
            'user_id' => $pjUser->id,
            'nama_lengkap' => 'Penanggung Jawab Uji',
            'nip' => '1402021009',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => "Teknik Informatika' OR '1'='1",
            'no_telepon' => '0833333333',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        // Method accessibleDosenIds memanggil whereRaw('LOWER(TRIM(prodi)) = ?', [strtolower($prodi)])
        // Jika parameter binding gagal, SQL injection akan menyebabkan syntax error atau mengembalikan semua prodi
        $accessibleIds = $pjUser->accessibleDosenIds();

        // Pastikan hanya ID dosen PJ sendiri yang dikembalikan karena prodi SQL literal tidak cocok dengan prodi dosen lain
        $this->assertIsArray($accessibleIds);
        $this->assertContains($dosenPj->id, $accessibleIds);
        $this->assertNotContains($this->dosen1->id, $accessibleIds);
        $this->assertNotContains($this->dosen2->id, $accessibleIds);
    }
}
