<?php

namespace Tests\Feature;

use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\Penghargaan;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\SumberDaya;
use App\Models\User;
use App\Models\VisitingLecture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian Output Encoding / XSS untuk modul sekunder dashboard:
 *  - Anggota Profesi
 *  - Sertifikasi
 *  - Penghargaan
 *  - Visiting Lecture
 *  - Rekognisi Lainnya
 *  - Sumber Daya
 */
class SecondaryModulesXssTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = "<script>alert('XSS')</script>";

    private function buatUserDanDosen(): array
    {
        $user = User::forceCreate([
            'email' => 'admin.modul@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => self::PAYLOAD,
            'nip' => '1987654321',
        ]);

        return [$user, $dosen];
    }

    public function test_view_modul_sekunder_tidak_memakai_template_literal_untuk_data_dinamis(): void
    {
        $tableFiles = [
            resource_path('views/dashboard/anggota-profesi-dosen/anggota-profesi.blade.php'),
            resource_path('views/dashboard/sertifikasi-dosen/sertifikasi.blade.php'),
            resource_path('views/dashboard/penghargaan-dosen/penghargaan.blade.php'),
            resource_path('views/dashboard/visiting-lecture-dosen/visiting-lecture.blade.php'),
            resource_path('views/dashboard/rekognisi lainnya-dosen/rekognisi-lainnya.blade.php'),
        ];

        foreach ($tableFiles as $file) {
            $this->assertFileExists($file);
            $isi = file_get_contents($file);
            $namaFile = basename(dirname($file)) . '/' . basename($file);

            // 1. Tidak boleh ada interpolasi data AJAX ke dalam string HTML tabel
            $this->assertDoesNotMatchRegularExpression(
                '/\$\{\s*data\[i\]/',
                $isi,
                "{$namaFile}: masih ditemukan template literal \${data[i]...}"
            );

            // 2. Tidak boleh ada onclick dengan interpolasi data dinamis mentah
            $this->assertDoesNotMatchRegularExpression(
                '/onclick="[^"]*\$\{[^}]*data\[i\]/',
                $isi,
                "{$namaFile}: masih ditemukan inline onclick dengan interpolasi \${data[i]...}"
            );

            // 3. Harus menggunakan pembuatan elemen DOM aman (.text)
            $this->assertStringContainsString(
                ".text(",
                $isi,
                "{$namaFile}: tidak ditemukan pemanggilan .text() untuk sanitasi data"
            );

            // 4. Harus menggunakan encodeURIComponent untuk sanitasi ID/URL dinamis
            $this->assertStringContainsString(
                "encodeURIComponent",
                $isi,
                "{$namaFile}: tidak ditemukan encodeURIComponent untuk sanitasi ID"
            );
        }

        // Pemeriksaan file sumber daya
        $sumberDayaFile = resource_path('views/dashboard/sumber-daya/sumber-daya.blade.php');
        $this->assertFileExists($sumberDayaFile);
        $sumberDayaIsi = file_get_contents($sumberDayaFile);

        // Tidak boleh ada template literal string HTML yang menginterpolasi nama file
        $this->assertDoesNotMatchRegularExpression(
            '/`[^`]*<[^>]*\$\{\s*file\.nama_file\s*\}/',
            $sumberDayaIsi,
            "sumber-daya: masih ditemukan interpolasi \${file.nama_file} dalam string HTML"
        );

        $this->assertStringContainsString(
            ".text(file.nama_file)",
            $sumberDayaIsi,
            "sumber-daya: nama file harus diset via .text(file.nama_file)"
        );

        $this->assertStringContainsString(
            "encodeURIComponent(file.id)",
            $sumberDayaIsi,
            "sumber-daya: ID file harus disanitasi via encodeURIComponent"
        );
    }

    public function test_search_anggota_profesi_mengirim_json_dan_merender_teks_aman(): void
    {
        [$user, $dosen] = $this->buatUserDanDosen();

        AnggotaProfesi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'nama_organisasi' => self::PAYLOAD,
            'jenis_organisasi' => 'Profesi',
            'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2020-2025',
            'instansi_profesi' => 'Organisasi',
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->getJson(route('search.anggota-profesi', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.nama_organisasi', self::PAYLOAD);
    }

    public function test_search_sertifikasi_mengirim_json_dan_merender_teks_aman(): void
    {
        [$user, $dosen] = $this->buatUserDanDosen();

        Sertifikasi::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'jenis_sertifikasi' => self::PAYLOAD,
            'no_registrasi_pendidik' => '12345',
            'no_sk' => 'SK/123/2025',
            'tahun_sertifikasi' => 2025,
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->getJson(route('search.sertifikasi', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.jenis_sertifikasi', self::PAYLOAD);
    }

    public function test_search_penghargaan_mengirim_json_dan_merender_teks_aman(): void
    {
        [$user, $dosen] = $this->buatUserDanDosen();

        Penghargaan::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'nama_penghargaan' => self::PAYLOAD,
            'jenis_penghargaan' => 'Penghargaan Riset',
            'instansi_pemberi' => 'Kemdikbud',
            'tingkat_penghargaan' => 'Nasional',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->getJson(route('search.penghargaan', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.nama_penghargaan', self::PAYLOAD);
    }

    public function test_search_visiting_lecture_mengirim_json_dan_merender_teks_aman(): void
    {
        [$user, $dosen] = $this->buatUserDanDosen();

        VisitingLecture::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'judul_kegiatan' => self::PAYLOAD,
            'institusi_tujuan' => 'Universitas Lain',
            'topik' => self::PAYLOAD,
            'tahun_kegiatan' => 2025,
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->getJson(route('search.visiting-lecture', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.topik', self::PAYLOAD);
    }

    public function test_search_rekognisi_lainnya_mengirim_json_dan_merender_teks_aman(): void
    {
        [$user, $dosen] = $this->buatUserDanDosen();

        RekognisiLainnya::create([
            'dosen_id' => $dosen->id,
            'nama_dosen' => self::PAYLOAD,
            'judul_rekognisi' => self::PAYLOAD,
            'tahun_rekognisi' => 2025,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Penyelenggara',
            'status' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->getJson(route('rekognisi-lainnya.search', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_dosen', self::PAYLOAD);
        $response->assertJsonPath('0.judul_rekognisi', self::PAYLOAD);
    }

    public function test_search_sumber_daya_mengirim_json_dan_merender_teks_aman(): void
    {
        [$user, $dosen] = $this->buatUserDanDosen();

        SumberDaya::create([
            'file_path' => 'storage/file/file-rekognisi/test.pdf',
            'nama_file' => self::PAYLOAD,
            'tipe' => 'pdf',
            'size' => 1024,
        ]);

        $response = $this->actingAs($user)->getJson(route('search.sumber.daya', ['keyword' => 'script']));
        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('0.nama_file', self::PAYLOAD);
    }
}
