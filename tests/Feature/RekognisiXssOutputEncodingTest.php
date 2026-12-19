<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\FileRekognisi;
use App\Models\Rekognisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Output encoding / XSS pada tampilan daftar rekognisi.
 * Karena render AJAX dilakukan di browser, test ini memeriksa:
 *  1. server mengirim data sebagai JSON (bukan HTML) dan halaman Blade meng-encode data;
 *  2. kode JS pada dua view tidak lagi memasukkan data ke HTML lewat template literal.
 */
class RekognisiXssOutputEncodingTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = "<script>alert('XSS')</script>";

    private function buatRekognisiBerbahaya(): Rekognisi
    {
        $user = User::forceCreate([
            'email' => 'dosen.xss@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => self::PAYLOAD,
            'nip' => '123456789',
        ]);

        return Rekognisi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'kategori' => 'Rekognisi',
            'bentuk_rekognisi' => self::PAYLOAD,
            'tahun' => 2025,
            'penyelenggara' => 'Penyelenggara Uji',
            'tingkat' => 'Nasional',
            'status' => 'Disetujui',
        ]);
    }

    public function test_pencarian_rekognisi_mengirim_data_sebagai_json_bukan_html(): void
    {
        $this->buatRekognisiBerbahaya();

        $response = $this->getJson(route('search.daftar.rekognisi', ['keyword' => 'script']));

        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        // Data dikirim apa adanya sebagai nilai JSON; browser yang bertugas menampilkannya sebagai teks.
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.bentuk_rekognisi', self::PAYLOAD);
    }

    public function test_halaman_publik_daftar_rekognisi_meng_encode_data_berbahaya(): void
    {
        $this->buatRekognisiBerbahaya();

        $response = $this->get(route('daftar.rekognisi'));

        $response->assertOk();
        $response->assertDontSee(self::PAYLOAD, false);
        $response->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);
    }

    public function test_view_ajax_tidak_memakai_template_literal_untuk_data_dinamis(): void
    {
        $files = [
            resource_path('views/landing-page/rekognisi.blade.php'),
            resource_path('views/dashboard/rekognisi-dosen/rekognisi.blade.php'),
        ];

        foreach ($files as $file) {
            $isi = file_get_contents($file);

            // Tidak boleh ada interpolasi data AJAX ke dalam string HTML.
            $this->assertDoesNotMatchRegularExpression('/\$\{\s*data\[i\]/', $isi, basename(dirname($file)) . ': masih ada ${data[i]...}');
            $this->assertDoesNotMatchRegularExpression('/onclick="[^"]*\$\{/', $isi, basename(dirname($file)) . ': masih ada onclick dengan interpolasi');
            // Data harus dimasukkan lewat .text().
            $this->assertStringContainsString("addCell(item.nama_dosen", $isi);
            $this->assertStringContainsString(".text(value ?? '')", $isi);
        }
    }

    public function test_detail_file_rekognisi_meng_encode_nama_file_berbahaya(): void
    {
        $rekognisi = $this->buatRekognisiBerbahaya();

        FileRekognisi::create([
            'rekognisi_id' => $rekognisi->id,
            'file_path' => 'file_rekognisi/dummy.pdf',
            'nama_file' => self::PAYLOAD . '.pdf',
            'tipe' => 'pdf',
            'size' => 2048,
        ]);

        $response = $this->get(route('detail.file.rekognisi', $rekognisi->id));

        $response->assertOk();
        // Tag script mentah tidak boleh tembus ke respons HTML
        $response->assertDontSee(self::PAYLOAD, false);
        // Harus di-encode menjadi entitas HTML
        $response->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;.pdf', false);
    }

    public function test_view_kelola_dosen_tidak_memakai_template_literal_untuk_data_dinamis(): void
    {
        $file = resource_path('views/dashboard/kelola-dosen/dosen.blade.php');
        $isi = file_get_contents($file);

        // Tidak boleh ada interpolasi data AJAX ke string HTML atau onclick
        $this->assertDoesNotMatchRegularExpression('/\$\{\s*data\[i\]/', $isi, 'dosen.blade.php: masih ada ${data[i]...}');
        $this->assertDoesNotMatchRegularExpression('/onclick="[^"]*\$\{/', $isi, 'dosen.blade.php: masih ada onclick dengan interpolasi');

        // Data harus dimasukkan secara aman lewat .text() dan addCell
        $this->assertStringContainsString("addCell(item.nama_lengkap", $isi);
        $this->assertStringContainsString(".text(value ?? '')", $isi);
    }

    /**
     * Test 2 - XSS pada Nama Dosen:
     * Memastikan nama dosen yang disuntikkan langsung di database dengan tag <script>
     * ditampilkan sebagai teks biasa (HTML-escaped) pada halaman web Blade dan JSON AJAX.
     */
    public function test_nama_dosen_berisi_tag_script_ditampilkan_sebagai_teks_biasa(): void
    {
        $admin = User::forceCreate([
            'email' => 'admin.dosen.xss@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $userDosen = User::forceCreate([
            'email' => 'dosen.script@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        // Simpan langsung di database untuk menguji output encoding (bukan validasi input)
        $dosen = Dosen::create([
            'user_id' => $userDosen->id,
            'nama_lengkap' => self::PAYLOAD,
            'nip' => '1402021999',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'no_telepon' => '081234567890',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        // 1. Uji pada halaman kelola dosen (tampilan tabel Blade)
        $responseTable = $this->actingAs($admin)->get(route('kelola.dosen'));
        $responseTable->assertOk();
        // Tag script mentah tidak boleh tembus tanpa escape
        $responseTable->assertDontSee(self::PAYLOAD, false);
        // Harus di-encode menjadi entitas HTML
        $responseTable->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);

        // 2. Uji pada halaman detail dosen (tampilan form input value)
        $responseDetail = $this->actingAs($admin)->get(route('detail.dosen', ['dosen_id' => $dosen->id]));
        $responseDetail->assertOk();
        $responseDetail->assertDontSee(self::PAYLOAD, false);
        $responseDetail->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);

        // 3. Uji pada respons pencarian AJAX dosen
        $responseSearch = $this->actingAs($admin)->getJson(route('search.dosen', ['keyword' => 'script']));
        $responseSearch->assertOk();
        $this->assertStringContainsString('application/json', $responseSearch->headers->get('Content-Type'));
        $responseSearch->assertJsonPath('0.nama_lengkap', self::PAYLOAD);
    }
}
