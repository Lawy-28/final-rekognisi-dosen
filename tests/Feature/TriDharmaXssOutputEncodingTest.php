<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Hki;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian Output Encoding / XSS untuk modul Publikasi, Penelitian, HKI, dan Pengabdian.
 * Memeriksa:
 *  1. View AJAX (landing page & dashboard) tidak menyisipkan data mentah lewat template literal atau inline onclick.
 *  2. Seluruh data dinamis dimasukkan menggunakan .text() dan encodeURIComponent().
 *  3. Endpoint pencarian mengembalikan JSON yang aman untuk konsumsi browser.
 *  4. Tampilan awal Blade meng-encode data sebelum dirender ke HTML.
 */
class TriDharmaXssOutputEncodingTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = "<script>alert('XSS')</script>";

    private function buatUserDanDosen(): Dosen
    {
        $user = User::forceCreate([
            'email' => 'dosen.tridharma@example.test',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        return Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => self::PAYLOAD,
            'nip' => '1987654321',
        ]);
    }

    public function test_view_ajax_tri_dharma_tidak_memakai_template_literal_untuk_data_dinamis(): void
    {
        $files = [
            // Landing Page
            resource_path('views/landing-page/publikasi.blade.php'),
            resource_path('views/landing-page/penelitian.blade.php'),
            resource_path('views/landing-page/hki.blade.php'),
            resource_path('views/landing-page/pengabdian.blade.php'),

            // Dashboard
            resource_path('views/dashboard/publikasi-dosen/publikasi.blade.php'),
            resource_path('views/dashboard/penelitian-dosen/penelitian.blade.php'),
            resource_path('views/dashboard/hki-dosen/hki.blade.php'),
            resource_path('views/dashboard/pengabdian-dosen/pengabdian.blade.php'),
        ];

        foreach ($files as $file) {
            $isi = file_get_contents($file);
            $namaFile = basename(dirname($file)) . '/' . basename($file);

            // 1. Tidak boleh ada interpolasi data AJAX ke dalam string HTML tabel
            $this->assertDoesNotMatchRegularExpression(
                '/\$\{\s*data\[i\]/',
                $isi,
                "{$namaFile}: masih ditemukan template literal \${data[i]...}"
            );

            // 2. Tidak boleh ada onclick dengan interpolasi data
            $this->assertDoesNotMatchRegularExpression(
                '/onclick="[^"]*\$\{/',
                $isi,
                "{$namaFile}: masih ditemukan inline onclick dengan interpolasi \${"
            );

            // 3. Harus menggunakan pembuatan elemen DOM aman (.text)
            $this->assertStringContainsString(
                ".text(",
                $isi,
                "{$namaFile}: tidak ditemukan pemanggilan .text() untuk sanitasi data"
            );

            // 4. Harus menggunakan encodeURIComponent untuk ID
            $this->assertStringContainsString(
                "encodeURIComponent",
                $isi,
                "{$namaFile}: tidak ditemukan encodeURIComponent untuk sanitasi ID"
            );
        }
    }

    public function test_search_publikasi_mengirim_json_dan_merender_teks_aman(): void
    {
        $dosen = $this->buatUserDanDosen();
        Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'kontributor' => 'Penulis Utama',
            'tahun' => 2025,
            'judul' => self::PAYLOAD,
            'jenis' => 'Jurnal Internasional',
            'penerbit' => 'IEEE',
            'status' => 'Disetujui',
        ]);

        $response = $this->getJson(route('search.daftar.publikasi', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.judul', self::PAYLOAD);
    }

    public function test_search_penelitian_mengirim_json_dan_merender_teks_aman(): void
    {
        $dosen = $this->buatUserDanDosen();
        Penelitian::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'jabatan' => 'Ketua Peneliti',
            'judul' => self::PAYLOAD,
            'tahun' => 2025,
            'besaran_dana' => 50000000,
            'sumber_dana' => 'Internal',
            'status' => 'Disetujui',
        ]);

        $response = $this->getJson(route('search.daftar.penelitian', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.judul', self::PAYLOAD);
    }

    public function test_search_hki_mengirim_json_dan_merender_teks_aman(): void
    {
        $dosen = $this->buatUserDanDosen();
        Hki::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'hak_cipta' => self::PAYLOAD,
            'tahun' => 2025,
            'judul' => self::PAYLOAD,
            'jenis' => 'Hak Cipta',
            'status' => 'Disetujui',
        ]);

        $response = $this->getJson(route('search.daftar.hki', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.judul', self::PAYLOAD);
    }

    public function test_search_pengabdian_mengirim_json_dan_merender_teks_aman(): void
    {
        $dosen = $this->buatUserDanDosen();
        Pengabdian::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'jabatan' => 'Ketua Pengabdi',
            'tahun' => 2025,
            'besaran_dana' => 25000000,
            'sumber_dana' => 'Hibah',
            'status' => 'Disetujui',
        ]);

        $response = $this->getJson(route('search.daftar.pengabdian', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
    }

    public function test_halaman_publik_tri_dharma_meng_encode_data_berbahaya(): void
    {
        $dosen = $this->buatUserDanDosen();
        Publikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'kontributor' => 'Penulis',
            'tahun' => 2025,
            'judul' => self::PAYLOAD,
            'jenis' => 'Jurnal',
            'penerbit' => 'Penerbit',
            'status' => 'Disetujui',
        ]);

        $response = $this->get(route('publikasi'));
        $response->assertOk();
        $response->assertDontSee(self::PAYLOAD, false);
        $response->assertSee('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', false);
    }
}
