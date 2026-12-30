<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\FileAnggotaProfesi;
use App\Models\FileHki;
use App\Models\FilePenelitian;
use App\Models\FilePengabdian;
use App\Models\FilePenghargaan;
use App\Models\FilePublikasi;
use App\Models\FileRekognisi;
use App\Models\FileSertifikasi;
use App\Models\FileVisitingLecture;
use App\Models\Hki;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\Penghargaan;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\SumberDaya;
use App\Models\User;
use App\Models\VisitingLecture;
use App\Services\FileSizeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileSizeDisplayTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $pjUser;
    private User $dosenUser;
    private User $tendikUser;
    private Dosen $dosen;

    /** @var array<int, string> */
    private array $createdAbsolutePaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.c02@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin C02',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjUser = User::forceCreate([
            'email' => 'pj.c02@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjUser->id,
            'nama_lengkap' => 'PJ C02',
            'nip' => '2222222201',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.c02@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dosen C02',
            'nip' => '2222222202',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.c02@example.test',
            'password' => Hash::make('password123'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Tendik C02',
            'nip' => '2222222203',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdAbsolutePaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdAbsolutePaths = [];

        parent::tearDown();
    }

    private function createTempPublicFile(string $relativePath, int $byteLength): string
    {
        $fullPath = public_path($relativePath);
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($fullPath, str_repeat('A', $byteLength));
        $this->createdAbsolutePaths[] = $fullPath;

        return $relativePath;
    }

    public function test_konversi_batas_kb_mb_nol_byte_dan_tidak_tersedia(): void
    {
        $this->assertSame('0.00 KB', FileSizeService::formatBytes(0));
        $this->assertSame('384.09 KB', FileSizeService::formatBytes(393308));
        $this->assertSame('1024.00 KB', FileSizeService::formatBytes(1048575));
        $this->assertSame('1.00 MB', FileSizeService::formatBytes(1048576));
        $this->assertSame('1.50 MB', FileSizeService::formatBytes(1572864));
        $this->assertSame('2.45 MB', FileSizeService::formatBytes(2569011));
        $this->assertSame('Ukuran tidak tersedia', FileSizeService::formatBytes(null));
        $this->assertSame('Ukuran tidak tersedia', FileSizeService::formatBytes(-10));
    }

    public function test_sumber_daya_unggah_kb_mb_beberapa_file_refresh_login_ulang_unduh_dan_hapus(): void
    {
        // 1. Unggah file KB (384.09 KB = 393308 byte) & file MB (1.50 MB = 1572864 byte) dengan isi nyata
        $kbFile = UploadedFile::fake()->createWithContent('dokumen_kb.pdf', '%PDF-1.4' . str_repeat('A', 393300));
        $mbFile = UploadedFile::fake()->createWithContent('dokumen_mb.pdf', '%PDF-1.4' . str_repeat('B', 1572856));

        $expectedKbLabel = FileSizeService::formatBytes($kbFile->getSize());
        $expectedMbLabel = FileSizeService::formatBytes($mbFile->getSize());

        $this->assertStringEndsWith(' KB', $expectedKbLabel);
        $this->assertStringEndsWith(' MB', $expectedMbLabel);

        $this->actingAs($this->adminUser)->postJson(route('upload.sumber.daya'), [
            'namaFile' => 'Panduan-KB-C02',
            'file' => $kbFile,
        ])->assertStatus(200);

        $this->actingAs($this->adminUser)->postJson(route('upload.sumber.daya'), [
            'namaFile' => 'Panduan-MB-C02',
            'file' => $mbFile,
        ])->assertStatus(200);

        $recKb = SumberDaya::where('nama_file', 'like', 'Panduan-KB-C02%')->firstOrFail();
        $recMb = SumberDaya::where('nama_file', 'like', 'Panduan-MB-C02%')->firstOrFail();

        $this->createdAbsolutePaths[] = public_path($recKb->file_path);
        $this->createdAbsolutePaths[] = public_path($recMb->file_path);

        // Konsisten sebelum & sesudah unggah, tampil terpisah untuk masing-masing file
        $page = $this->actingAs($this->adminUser)->get(route('sumber.daya'));
        $page->assertStatus(200);
        $page->assertSee('PDF • ' . $expectedKbLabel);
        $page->assertSee('PDF • ' . $expectedMbLabel);
        $page->assertDontSee('PDF • 0.00 KB');

        // Pencarian AJAX mengembalikan formatted_size yang akurat
        $search = $this->actingAs($this->adminUser)->getJson(route('search.sumber.daya', ['keyword' => 'Panduan-MB-C02']));
        $search->assertStatus(200)
            ->assertJsonFragment(['formatted_size' => $expectedMbLabel]);

        // Refresh & login ulang sebagai seluruh role (Dosen, Tendik, PJ)
        foreach ([$this->dosenUser, $this->tendikUser, $this->pjUser] as $roleUser) {
            Auth::logout();
            $rolePage = $this->actingAs($roleUser)->get(route('sumber.daya'));
            $rolePage->assertStatus(200);
            $rolePage->assertSee('PDF • ' . $expectedKbLabel);
            $rolePage->assertSee('PDF • ' . $expectedMbLabel);
        }

        // Fitur unduh & hapus tetap berjalan
        $this->actingAs($this->dosenUser)->get(route('download.sumber.daya', $recKb->id))->assertStatus(200);
        $this->actingAs($this->adminUser)->delete(route('delete.sumber.daya', $recKb->id))->assertStatus(200);
        $this->assertDatabaseMissing('sumber_daya', ['id' => $recKb->id]);
        $this->assertFileDoesNotExist(public_path($recKb->file_path));
    }

    public function test_sumber_daya_file_lama_metadata_kosong_nol_byte_dan_file_hilang(): void
    {
        // 1. File lama ada di disk, metadata size di DB kosong ('') -> tampil ukuran sebenarnya
        $oldRelPath = $this->createTempPublicFile('storage/file/file-rekognisi/c02_old_file_' . uniqid() . '.pdf', 393308);
        $oldRec = SumberDaya::create([
            'file_path' => $oldRelPath,
            'nama_file' => 'File-Lama-C02.pdf',
            'tipe' => 'pdf',
            'size' => '',
        ]);

        // 2. File benar-benar 0 byte di disk -> boleh tampil 0.00 KB
        $zeroRelPath = $this->createTempPublicFile('storage/file/file-rekognisi/c02_zero_file_' . uniqid() . '.pdf', 0);
        SumberDaya::create([
            'file_path' => $zeroRelPath,
            'nama_file' => 'File-Nol-Byte-C02.pdf',
            'tipe' => 'pdf',
            'size' => 0,
        ]);

        // 3. File tidak ditemukan di disk & metadata kosong -> tampil 'Ukuran tidak tersedia', tidak error & tidak terhapus
        $missingRec = SumberDaya::create([
            'file_path' => 'storage/file/file-rekognisi/tidak_ada_' . uniqid() . '.pdf',
            'nama_file' => 'File-Hilang-C02.pdf',
            'tipe' => 'pdf',
            'size' => '',
        ]);

        $page = $this->actingAs($this->dosenUser)->get(route('sumber.daya'));
        $page->assertStatus(200);
        $page->assertSee('PDF • 384.09 KB');
        $page->assertSee('PDF • 0.00 KB');
        $page->assertSee('PDF • Ukuran tidak tersedia');

        // Data file lama & file hilang tidak dihapus otomatis
        $this->assertDatabaseHas('sumber_daya', ['id' => $oldRec->id]);
        $this->assertDatabaseHas('sumber_daya', ['id' => $missingRec->id]);
    }

    public function test_ukuran_file_kb_mb_dan_tidak_tersedia_pada_seluruh_10_jenis_rekognisi(): void
    {
        Storage::fake('public');

        $kbPath = $this->createTempPublicFile('storage/file/file-rekognisi/c02_rek_kb_' . uniqid() . '.pdf', 393308); // 384.09 KB
        $mbPath = $this->createTempPublicFile('storage/file/file-rekognisi/c02_rek_mb_' . uniqid() . '.pdf', 1572864); // 1.50 MB
        $missingPath = 'storage/file/file-rekognisi/c02_missing_' . uniqid() . '.pdf';

        // 1. Rekognisi
        $rekognisi = Rekognisi::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'kategori' => 'Rekognisi', 'bentuk_rekognisi' => 'Keynote', 'tahun' => 2026,
            'penyelenggara' => 'IEEE', 'tingkat' => 'Internasional', 'status' => 'Draft',
        ]);
        FileRekognisi::create(['rekognisi_id' => $rekognisi->id, 'file_path' => $kbPath, 'nama_file' => 'kb.pdf', 'tipe' => 'pdf', 'size' => 393308]);
        FileRekognisi::create(['rekognisi_id' => $rekognisi->id, 'file_path' => $mbPath, 'nama_file' => 'mb.pdf', 'tipe' => 'pdf', 'size' => 1572864]);
        FileRekognisi::create(['rekognisi_id' => $rekognisi->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 2. Visiting Lecture
        $vl = VisitingLecture::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_kegiatan' => 'VL AI', 'institusi_tujuan' => 'NTU', 'tingkat_rekognisi' => 'Internasional',
            'topik' => 'ML', 'tahun_kegiatan' => 2026, 'status' => 'Draft',
        ]);
        FileVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'file_path' => $kbPath, 'nama_file' => 'kb.pdf', 'tipe' => 'pdf', 'size' => 393308]);
        FileVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 3. Sertifikasi
        $sert = Sertifikasi::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'jenis_sertifikasi' => 'AWS', 'no_registrasi_pendidik' => 'R1', 'no_sk' => 'SK1',
            'tingkat_rekognisi' => 'Internasional', 'tahun_sertifikasi' => 2026, 'status' => 'Draft',
        ]);
        FileSertifikasi::create(['sertifikasi_id' => $sert->id, 'file_path' => $mbPath, 'nama_file' => 'mb.pdf', 'tipe' => 'pdf', 'size' => 1572864]);
        FileSertifikasi::create(['sertifikasi_id' => $sert->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 4. Anggota Profesi
        $ap = AnggotaProfesi::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_organisasi' => 'ACM', 'jenis_organisasi' => 'Internasional', 'peran_jabatan' => 'Anggota',
            'periode_keanggotaan' => '2026', 'instansi_profesi' => 'ACM', 'status' => 'Draft',
        ]);
        FileAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'file_path' => $kbPath, 'nama_file' => 'kb.pdf', 'tipe' => 'pdf', 'size' => 393308]);
        FileAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 5. Publikasi
        $pub = Publikasi::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'kontributor' => 'Penulis 1', 'judul' => 'AI Paper', 'tahun' => 2026, 'jenis' => 'Jurnal',
            'tingkat_rekognisi' => 'Internasional', 'penerbit' => 'IEEE', 'status' => 'Draft',
        ]);
        FilePublikasi::create(['publikasi_id' => $pub->id, 'file_path' => $mbPath, 'nama_file' => 'mb.pdf', 'tipe' => 'pdf', 'size' => 1572864]);
        FilePublikasi::create(['publikasi_id' => $pub->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 6. HKI
        $hki = Hki::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'judul' => 'HKI App', 'jenis' => 'Hak Cipta', 'hak_cipta' => 'HC-1', 'tahun' => 2026, 'status' => 'Draft',
        ]);
        FileHki::create(['hki_id' => $hki->id, 'file_path' => $kbPath, 'nama_file' => 'kb.pdf', 'tipe' => 'pdf', 'size' => 393308]);
        FileHki::create(['hki_id' => $hki->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 7. Penelitian
        $pen = Penelitian::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua', 'judul' => 'Riset Web', 'tahun' => 2026, 'besaran_dana' => 1000000,
            'sumber_dana' => 'Internal', 'status' => 'Draft',
        ]);
        FilePenelitian::create(['penelitian_id' => $pen->id, 'file_path' => $mbPath, 'nama_file' => 'mb.pdf', 'tipe' => 'pdf', 'size' => 1572864]);
        FilePenelitian::create(['penelitian_id' => $pen->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 8. Pengabdian
        $abdi = Pengabdian::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'jabatan' => 'Ketua', 'tahun' => 2026, 'besaran_dana' => 1000000,
            'sumber_dana' => 'Internal', 'status' => 'Draft',
        ]);
        FilePengabdian::create(['pengabdian_id' => $abdi->id, 'file_path' => $kbPath, 'nama_file' => 'kb.pdf', 'tipe' => 'pdf', 'size' => 393308]);
        FilePengabdian::create(['pengabdian_id' => $abdi->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 9. Penghargaan
        $award = Penghargaan::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'nama_penghargaan' => 'Award', 'jenis_penghargaan' => 'Akademik', 'instansi_pemberi' => 'YARSI',
            'tingkat_penghargaan' => 'Nasional', 'tahun' => 2026, 'status' => 'Draft',
        ]);
        FilePenghargaan::create(['penghargaan_id' => $award->id, 'file_path' => $mbPath, 'nama_file' => 'mb.pdf', 'tipe' => 'pdf', 'size' => 1572864]);
        FilePenghargaan::create(['penghargaan_id' => $award->id, 'file_path' => $missingPath, 'nama_file' => 'missing.pdf', 'tipe' => 'pdf', 'size' => 0]);

        // 10. Rekognisi Lainnya (menggunakan Storage::disk('public'))
        Storage::disk('public')->put('bukti-rekognisi-lainnya/c02_lainnya.pdf', str_repeat('B', 1572864));
        $lainnyaOk = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Juri', 'tahun_rekognisi' => 2026, 'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemendikbud', 'bukti_rekognisi' => 'bukti-rekognisi-lainnya/c02_lainnya.pdf', 'status' => 'Draft',
        ]);
        $lainnyaMissing = RekognisiLainnya::create([
            'dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap,
            'judul_rekognisi' => 'Juri Hilang', 'tahun_rekognisi' => 2026, 'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemendikbud', 'bukti_rekognisi' => 'bukti-rekognisi-lainnya/missing.pdf', 'status' => 'Draft',
        ]);

        $checks = [
            ['/detail-rekognisi/' . $rekognisi->id, ['Size: 384.09 KB', 'Size: 1.50 MB', 'Size: Ukuran tidak tersedia']],
            ['/detail-visiting-lecture/' . $vl->id, ['Size: 384.09 KB', 'Size: Ukuran tidak tersedia']],
            ['/detail-sertifikasi/' . $sert->id, ['Size: 1.50 MB', 'Size: Ukuran tidak tersedia']],
            ['/detail-anggota-profesi/' . $ap->id, ['Size: 384.09 KB', 'Size: Ukuran tidak tersedia']],
            ['/detail-publikasi/' . $pub->id, ['Size: 1.50 MB', 'Size: Ukuran tidak tersedia']],
            ['/detail-hki/' . $hki->id, ['Size: 384.09 KB', 'Size: Ukuran tidak tersedia']],
            ['/detail-penelitian/' . $pen->id, ['Size: 1.50 MB', 'Size: Ukuran tidak tersedia']],
            ['/detail-pengabdian/' . $abdi->id, ['Size: 384.09 KB', 'Size: Ukuran tidak tersedia']],
            ['/detail-penghargaan/' . $award->id, ['Size: 1.50 MB', 'Size: Ukuran tidak tersedia']],
            ['/rekognisi-lainnya/' . $lainnyaOk->id, ['Size: 1.50 MB']],
            ['/rekognisi-lainnya/' . $lainnyaMissing->id, ['Size: Ukuran tidak tersedia']],
        ];

        foreach ($checks as [$url, $expectedTexts]) {
            $res = $this->actingAs($this->dosenUser)->get($url);
            $res->assertStatus(200);
            foreach ($expectedTexts as $text) {
                $res->assertSee($text);
            }
            $res->assertDontSee('Size: 0.00 KB');
            $res->assertDontSee('Size: - KB');
        }
    }

    public function test_file_lama_format_excel_tetap_dapat_diakses_tanpa_error(): void
    {
        $xlsxPath = $this->createTempPublicFile('storage/file/file-rekognisi/c02_legacy_' . uniqid() . '.xlsx', 51200);

        $legacy = SumberDaya::create([
            'file_path' => $xlsxPath,
            'nama_file' => 'Rekap-Lama.xlsx',
            'tipe' => 'xlsx',
            'size' => 51200,
        ]);

        foreach ([$this->adminUser, $this->dosenUser, $this->tendikUser, $this->pjUser] as $user) {
            $page = $this->actingAs($user)->get(route('sumber.daya'));
            $page->assertStatus(200);
            $page->assertSee('Rekap-Lama.xlsx');
            $page->assertSee('XLSX • 50.00 KB');
        }

        // File lama tetap dapat diunduh
        $this->actingAs($this->dosenUser)->get(route('download.sumber.daya', $legacy->id))->assertStatus(200);
    }

    public function test_nama_file_panjang_menggunakan_ellipsis_dan_tooltip_di_semua_10_jenis_rekognisi(): void
    {
        Storage::fake('public');

        $longName = 'Tugas_Horus_Persiapan_Sprint_Planning_Sprint3_Nama_Sangat_Panjang_Sekali.xlsx';
        $longPath = $this->createTempPublicFile('storage/file/file-rekognisi/' . uniqid() . '_' . $longName, 40960);

        $rek = Rekognisi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'kategori' => 'Rekognisi', 'bentuk_rekognisi' => 'Keynote', 'tahun' => 2026, 'penyelenggara' => 'IEEE', 'tingkat' => 'Internasional', 'status' => 'Draft']);
        FileRekognisi::create(['rekognisi_id' => $rek->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $vl = VisitingLecture::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'judul_kegiatan' => 'VL', 'institusi_tujuan' => 'NTU', 'tingkat_rekognisi' => 'Internasional', 'topik' => 'AI', 'tahun_kegiatan' => 2026, 'status' => 'Draft']);
        FileVisitingLecture::create(['visiting_lecture_id' => $vl->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $sert = Sertifikasi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'jenis_sertifikasi' => 'AWS', 'no_registrasi_pendidik' => 'R1', 'no_sk' => 'SK1', 'tingkat_rekognisi' => 'Internasional', 'tahun_sertifikasi' => 2026, 'status' => 'Draft']);
        FileSertifikasi::create(['sertifikasi_id' => $sert->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $ap = AnggotaProfesi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'nama_organisasi' => 'ACM', 'jenis_organisasi' => 'Internasional', 'peran_jabatan' => 'Anggota', 'periode_keanggotaan' => '2026', 'instansi_profesi' => 'ACM', 'status' => 'Draft']);
        FileAnggotaProfesi::create(['anggota_profesi_id' => $ap->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $pub = Publikasi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'kontributor' => 'Penulis 1', 'judul' => 'Paper', 'tahun' => 2026, 'jenis' => 'Jurnal', 'tingkat_rekognisi' => 'Internasional', 'penerbit' => 'IEEE', 'status' => 'Draft']);
        FilePublikasi::create(['publikasi_id' => $pub->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $hki = Hki::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'judul' => 'HKI', 'jenis' => 'Hak Cipta', 'hak_cipta' => 'HC-1', 'tahun' => 2026, 'status' => 'Draft']);
        FileHki::create(['hki_id' => $hki->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $pen = Penelitian::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'jabatan' => 'Ketua', 'judul' => 'Riset', 'tahun' => 2026, 'besaran_dana' => 1000000, 'sumber_dana' => 'Internal', 'status' => 'Draft']);
        FilePenelitian::create(['penelitian_id' => $pen->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $abdi = Pengabdian::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'jabatan' => 'Ketua', 'tahun' => 2026, 'besaran_dana' => 1000000, 'sumber_dana' => 'Internal', 'status' => 'Draft']);
        FilePengabdian::create(['pengabdian_id' => $abdi->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $award = Penghargaan::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'nama_penghargaan' => 'Award', 'jenis_penghargaan' => 'Akademik', 'instansi_pemberi' => 'YARSI', 'tingkat_penghargaan' => 'Nasional', 'tahun' => 2026, 'status' => 'Draft']);
        FilePenghargaan::create(['penghargaan_id' => $award->id, 'file_path' => $longPath, 'nama_file' => $longName, 'tipe' => 'xlsx', 'size' => 40960]);

        $longPdfName = 'Bukti_Rekognisi_Lainnya_Nama_File_Yang_Sangat_Panjang_Sekali.pdf';
        Storage::disk('public')->put('bukti-rekognisi-lainnya/' . $longPdfName, str_repeat('P', 40960));
        $lainnya = RekognisiLainnya::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'judul_rekognisi' => 'Juri', 'tahun_rekognisi' => 2026, 'tingkat_rekognisi' => 'Nasional', 'penyelenggara_rekognisi' => 'Kemendikbud', 'bukti_rekognisi' => 'bukti-rekognisi-lainnya/' . $longPdfName, 'status' => 'Draft']);

        $urls = [
            ['/detail-rekognisi/' . $rek->id, $longName],
            ['/detail-visiting-lecture/' . $vl->id, $longName],
            ['/detail-sertifikasi/' . $sert->id, $longName],
            ['/detail-anggota-profesi/' . $ap->id, $longName],
            ['/detail-publikasi/' . $pub->id, $longName],
            ['/detail-hki/' . $hki->id, $longName],
            ['/detail-penelitian/' . $pen->id, $longName],
            ['/detail-pengabdian/' . $abdi->id, $longName],
            ['/detail-penghargaan/' . $award->id, $longName],
            ['/rekognisi-lainnya/' . $lainnya->id, $longPdfName],
        ];

        foreach ($urls as [$url, $expectedTitle]) {
            $res = $this->actingAs($this->adminUser)->get($url);
            $res->assertStatus(200);
            $res->assertSee('text-overflow: ellipsis', false);
            $res->assertSee('title="' . $expectedTitle . '"', false);
            $res->assertSee('Size: 40.00 KB');
        }
    }
}
