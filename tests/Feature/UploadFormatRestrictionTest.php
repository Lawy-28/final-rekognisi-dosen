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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadFormatRestrictionTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $pjUser;
    private User $dosenUser;
    private User $tendikUser;
    private Dosen $dosen;

    /** @var array<int, string> */
    private array $cleanupPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.fmt@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'nama_lengkap' => 'Admin Format',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->pjUser = User::forceCreate([
            'email' => 'pj.fmt@example.test',
            'password' => Hash::make('password123'),
            'role' => 'penanggung_jawab',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->pjUser->id,
            'nama_lengkap' => 'PJ Format',
            'nip' => '3333333301',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.fmt@example.test',
            'password' => Hash::make('password123'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);
        $this->dosen = Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dosen Format',
            'nip' => '3333333302',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);

        $this->tendikUser = User::forceCreate([
            'email' => 'tendik.fmt@example.test',
            'password' => Hash::make('password123'),
            'role' => 'tendik',
            'auth_provider' => 'local',
        ]);
        Dosen::create([
            'user_id' => $this->tendikUser->id,
            'nama_lengkap' => 'Tendik Format',
            'nip' => '3333333303',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'foto_profile' => 'storage/images/profiles/profile.jpeg',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanupPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->cleanupPaths = [];

        parent::tearDown();
    }

    private function makeRealTempUpload(string $originalName, string $clientMime, string $content): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'rekognisi_test_');
        file_put_contents($tmpPath, $content);
        $this->cleanupPaths[] = $tmpPath;

        return new UploadedFile($tmpPath, $originalName, $clientMime, null, true);
    }

    private function makeValidPdf(string $name = 'dokumen.pdf', int $bytes = 2048): UploadedFile
    {
        $header = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        $padLen = max(0, $bytes - strlen($header));
        return $this->makeRealTempUpload($name, 'application/pdf', $header . str_repeat('0', $padLen));
    }

    private function makeValidPng(string $name = 'gambar.png'): UploadedFile
    {
        // Valid 1x1 PNG binary (tanpa ketergantungan ekstensi GD)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        return $this->makeRealTempUpload($name, 'image/png', $pngBytes);
    }

    private function makeValidJpg(string $name = 'foto.jpg'): UploadedFile
    {
        // Valid 1x1 JPEG binary (tanpa ketergantungan ekstensi GD)
        $jpgBytes = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==');
        return $this->makeRealTempUpload($name, 'image/jpeg', $jpgBytes);
    }

    private function makeSpoofedPdf(string $name = 'palsu.pdf'): UploadedFile
    {
        return $this->makeRealTempUpload($name, 'application/pdf', '<?php echo "bukan pdf asli"; ?>');
    }

    private function makeValidWebp(string $name = 'banner.webp'): UploadedFile
    {
        // Valid minimal 1x1 VP8L WEBP binary
        $webpBytes = base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=');
        return $this->makeRealTempUpload($name, 'image/webp', $webpBytes);
    }

    private function makeValidDocx(string $name = 'template.docx'): UploadedFile
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Dokumen Uji</w:t></w:r></w:p></w:body></w:document>';
        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>',
            'word/document.xml' => $xml,
        ];
        $localData = '';
        $centralDir = '';
        $count = 0;
        foreach ($entries as $entryName => $content) {
            $uncompLen = strlen($content);
            $crc = crc32($content);
            $compressed = function_exists('gzdeflate') ? gzdeflate($content) : $content;
            $method = function_exists('gzdeflate') ? 8 : 0;
            $compLen = strlen($compressed);
            $nameLen = strlen($entryName);
            $offset = strlen($localData);
            $localData .= "PK\x03\x04" . pack('vvvvvVVVvv', 20, 0, $method, 0, 0, $crc, $compLen, $uncompLen, $nameLen, 0) . $entryName . $compressed;
            $centralDir .= "PK\x01\x02" . pack('vvvvvvVVVvvvvvVV', 20, 20, 0, $method, 0, 0, $crc, $compLen, $uncompLen, $nameLen, 0, 0, 0, 0, 0, $offset) . $entryName;
            $count++;
        }
        $zipBytes = $localData . $centralDir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, $count, $count, strlen($centralDir), strlen($localData), 0);

        return $this->makeRealTempUpload($name, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', $zipBytes);
    }

    private function makeValidDoc(string $name = 'template.doc'): UploadedFile
    {
        // Minimal valid OLE2 Compound Document signature header
        $oleBytes = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 504);
        return $this->makeRealTempUpload($name, 'application/msword', $oleBytes);
    }

    /**
     * Uji Sumber Daya: terima PDF/DOC/DOCX/JPG/JPEG/PNG/WEBP maks 5 MB; tolak XLS/XLSX/PPT/PPTX/TXT/HTML/SVG/spoofed/>5MB.
     */
    public function test_sumber_daya_hanya_menerima_pdf_jpg_jpeg_png_maks_5mb_dan_menolak_format_lain(): void
    {
        // Format valid diterima (PDF, DOC, DOCX, JPG, JPEG, PNG, WEBP) + tepat 5 MB
        $validFiles = [
            'SD-PDF' => $this->makeValidPdf('valid.pdf', 4096),
            'SD-DOC' => $this->makeValidDoc('valid.doc'),
            'SD-DOCX' => $this->makeValidDocx('valid.docx'),
            'SD-JPG' => $this->makeValidJpg('valid.jpg'),
            'SD-JPEG' => $this->makeValidJpg('valid.jpeg'),
            'SD-PNG' => $this->makeValidPng('valid.png'),
            'SD-WEBP' => $this->makeValidWebp('valid.webp'),
            'SD-5MB' => $this->makeValidPdf('exact5mb.pdf', 5 * 1024 * 1024),
        ];

        foreach ($validFiles as $label => $file) {
            $res = $this->actingAs($this->adminUser)->postJson(route('upload.sumber.daya'), [
                'namaFile' => $label,
                'file' => $file,
            ])->assertStatus(200);

            $rec = SumberDaya::where('nama_file', 'like', $label . '%')->firstOrFail();
            $res->assertJsonPath('nama_file', $rec->nama_file)
                ->assertJsonPath('success', 'File "' . $rec->nama_file . '" berhasil diunggah!');
            $this->cleanupPaths[] = public_path($rec->file_path);
        }

        $countBefore = SumberDaya::count();

        // Format terlarang + ekstensi palsu ditolak 422 dengan pesan tepat
        $invalidFiles = [
            UploadedFile::fake()->create('data.xls', 10, 'application/vnd.ms-excel'),
            UploadedFile::fake()->create('data.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            UploadedFile::fake()->create('slide.ppt', 10, 'application/vnd.ms-powerpoint'),
            UploadedFile::fake()->create('slide.pptx', 10, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
            UploadedFile::fake()->createWithContent('catatan.txt', 'hello plain text'),
            UploadedFile::fake()->createWithContent('halaman.html', '<html><script>alert(1)</script></html>'),
            UploadedFile::fake()->createWithContent('vektor.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            $this->makeSpoofedPdf('palsu.pdf'),
            $this->makeRealTempUpload('palsu.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '<?php echo "fake docx"; ?>'),
        ];

        foreach ($invalidFiles as $badFile) {
            $this->actingAs($this->adminUser)->postJson(route('upload.sumber.daya'), [
                'namaFile' => 'Ditolak-' . $badFile->getClientOriginalName(),
                'file' => $badFile,
            ])->assertStatus(422)
                ->assertJsonPath('errors.file.0', 'Format file tidak didukung. Gunakan PDF, DOC, DOCX, JPG, JPEG, PNG, atau WEBP.');
        }

        // Tidak memilih file ditolak 422 dengan pesan tepat
        $this->actingAs($this->adminUser)->postJson(route('upload.sumber.daya'), [
            'namaFile' => 'Tanpa-File',
        ])->assertStatus(422)
            ->assertJsonPath('errors.file.0', 'Silakan pilih file yang ingin diunggah.');

        // Melebihi 5 MB ditolak 422 dengan pesan tepat
        $oversized = $this->makeValidPdf('terlalu_besar.pdf', (5 * 1024 * 1024) + 1024);
        $this->actingAs($this->adminUser)->postJson(route('upload.sumber.daya'), [
            'namaFile' => 'Ditolak-Over5MB',
            'file' => $oversized,
        ])->assertStatus(422)
            ->assertJsonPath('errors.file.0', 'Ukuran file maksimal 5 MB.');

        // Tidak ada metadata/record tambahan yang tersimpan saat validasi gagal
        $this->assertSame($countBefore, SumberDaya::count());

        // Non-admin tetap ditolak 403 saat mengunggah Sumber Daya (hak akses role tidak berubah)
        foreach ([$this->dosenUser, $this->tendikUser, $this->pjUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->postJson(route('upload.sumber.daya'), [
                'namaFile' => 'Akses-Ditolak',
                'file' => $this->makeValidPdf('valid.pdf'),
            ])->assertStatus(403);
        }
    }

    /**
     * Uji seluruh 10 jenis rekognisi pada halaman Detail (uploadFile* & update Rekognisi Lainnya):
     * terima PDF/JPG/JPEG/PNG, tolak XLS/XLSX/DOCX/PPT/spoofed/>5MB.
     */
    public function test_semua_10_jenis_rekognisi_menyeragamkan_format_pdf_jpg_jpeg_png_maks_5mb(): void
    {
        Storage::fake('public');

        $rek = Rekognisi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'kategori' => 'Rekognisi', 'bentuk_rekognisi' => 'Keynote', 'tahun' => 2026, 'penyelenggara' => 'IEEE', 'tingkat' => 'Internasional', 'status' => 'Draft']);
        $vl = VisitingLecture::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'judul_kegiatan' => 'VL', 'institusi_tujuan' => 'NTU', 'tingkat_rekognisi' => 'Internasional', 'topik' => 'AI', 'tahun_kegiatan' => 2026, 'status' => 'Draft']);
        $sert = Sertifikasi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'jenis_sertifikasi' => 'AWS', 'no_registrasi_pendidik' => 'R1', 'no_sk' => 'SK1', 'tingkat_rekognisi' => 'Internasional', 'tahun_sertifikasi' => 2026, 'status' => 'Draft']);
        $ap = AnggotaProfesi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'nama_organisasi' => 'ACM', 'jenis_organisasi' => 'Internasional', 'peran_jabatan' => 'Anggota', 'periode_keanggotaan' => '2026', 'instansi_profesi' => 'ACM', 'status' => 'Draft']);
        $pub = Publikasi::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'kontributor' => 'Penulis 1', 'judul' => 'Paper', 'tahun' => 2026, 'jenis' => 'Jurnal', 'tingkat_rekognisi' => 'Internasional', 'penerbit' => 'IEEE', 'status' => 'Draft']);
        $hki = Hki::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'judul' => 'HKI', 'jenis' => 'Hak Cipta', 'hak_cipta' => 'HC-1', 'tahun' => 2026, 'status' => 'Draft']);
        $pen = Penelitian::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'jabatan' => 'Ketua', 'judul' => 'Riset', 'tahun' => 2026, 'besaran_dana' => 1000000, 'sumber_dana' => 'Internal', 'status' => 'Draft']);
        $abdi = Pengabdian::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'jabatan' => 'Ketua', 'tahun' => 2026, 'besaran_dana' => 1000000, 'sumber_dana' => 'Internal', 'status' => 'Draft']);
        $award = Penghargaan::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'nama_penghargaan' => 'Award', 'jenis_penghargaan' => 'Akademik', 'instansi_pemberi' => 'YARSI', 'tingkat_penghargaan' => 'Nasional', 'tahun' => 2026, 'status' => 'Draft']);
        $lainnya = RekognisiLainnya::create(['dosen_id' => $this->dosen->id, 'nama_dosen' => $this->dosen->nama_lengkap, 'judul_rekognisi' => 'Juri', 'tahun_rekognisi' => 2026, 'tingkat_rekognisi' => 'Nasional', 'penyelenggara_rekognisi' => 'Kemendikbud', 'status' => 'Draft']);

        $detailUploadEndpoints = [
            ['rekognisi', route('upload.file.rekognisi'), ['rekognisi_id' => $rek->id, 'namaFile' => 'Bukti'], 'file', FileRekognisi::class, 'rekognisi_id', $rek->id],
            ['visiting_lecture', route('upload.file.visiting-lecture'), ['visiting_lecture_id' => $vl->id, 'namaFile' => 'Bukti'], 'file', FileVisitingLecture::class, 'visiting_lecture_id', $vl->id],
            ['sertifikasi', route('upload.file.sertifikasi'), ['sertifikasi_id' => $sert->id, 'namaFile' => 'Bukti'], 'file', FileSertifikasi::class, 'sertifikasi_id', $sert->id],
            ['anggota_profesi', route('upload.file.anggota-profesi'), ['anggota_profesi_id' => $ap->id, 'namaFile' => 'Bukti'], 'file', FileAnggotaProfesi::class, 'anggota_profesi_id', $ap->id],
            ['publikasi', route('upload.file.publikasi'), ['publikasi_id' => $pub->id, 'namaFile' => 'Bukti'], 'file', FilePublikasi::class, 'publikasi_id', $pub->id],
            ['hki', route('upload.file.hki'), ['hki_id' => $hki->id, 'namaFile' => 'Bukti'], 'file', FileHki::class, 'hki_id', $hki->id],
            ['penelitian', route('upload.file.penelitian'), ['penelitian_id' => $pen->id, 'namaFile' => 'Bukti'], 'file', FilePenelitian::class, 'penelitian_id', $pen->id],
            ['pengabdian', route('upload.file.pengabdian'), ['pengabdian_id' => $abdi->id, 'namaFile' => 'Bukti'], 'file', FilePengabdian::class, 'pengabdian_id', $abdi->id],
            ['penghargaan', route('upload.file.penghargaan'), ['penghargaan_id' => $award->id, 'namaFile' => 'Bukti'], 'file', FilePenghargaan::class, 'penghargaan_id', $award->id],
        ];

        foreach ($detailUploadEndpoints as [$name, $url, $basePayload, $fileKey, $fileModel, $fk, $parentId]) {
            // 1. Tolak XLSX, DOCX, PPTX, spoofed PDF
            foreach ([
                UploadedFile::fake()->create('sheet.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
                UploadedFile::fake()->create('doc.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
                UploadedFile::fake()->create('slide.pptx', 10, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
                $this->makeSpoofedPdf('fake.pdf'),
            ] as $bad) {
                $this->actingAs($this->dosenUser)
                    ->postJson($url, array_merge($basePayload, [$fileKey => $bad]))
                    ->assertStatus(422)
                    ->assertJsonPath("errors.{$fileKey}.0", 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.');
            }

            // 2. Tolak > 5 MB
            $this->actingAs($this->dosenUser)
                ->postJson($url, array_merge($basePayload, [$fileKey => $this->makeValidPdf('over.pdf', (5 * 1024 * 1024) + 1024)]))
                ->assertStatus(422)
                ->assertJsonPath("errors.{$fileKey}.0", 'Ukuran file maksimal 5 MB.');

            // Tidak ada record tersimpan saat gagal
            $this->assertSame(0, $fileModel::where($fk, $parentId)->count(), "File {$name} tidak boleh tersimpan jika gagal");

            // 3. Terima PDF & PNG valid
            $this->actingAs($this->dosenUser)
                ->postJson($url, array_merge($basePayload, [$fileKey => $this->makeValidPdf('sah.pdf')]))
                ->assertStatus(200);
            $this->actingAs($this->dosenUser)
                ->postJson($url, array_merge($basePayload, [$fileKey => $this->makeValidPng('sah.png')]))
                ->assertStatus(200);

            $saved = $fileModel::where($fk, $parentId)->get();
            $this->assertCount(2, $saved, "File valid {$name} harus tersimpan");
            foreach ($saved as $f) {
                $this->cleanupPaths[] = public_path($f->file_path);
            }
        }

        // 10. Rekognisi Lainnya (update dengan bukti_rekognisi)
        $rlPayload = [
            'judul_rekognisi' => 'Juri',
            'tahun_rekognisi' => 2026,
            'tingkat_rekognisi' => 'Nasional',
            'penyelenggara_rekognisi' => 'Kemendikbud',
            'status' => 'Draft',
        ];
        $this->actingAs($this->dosenUser)
            ->postJson('/rekognisi-lainnya/' . $lainnya->id . '/update', array_merge($rlPayload, [
                'bukti_rekognisi' => UploadedFile::fake()->create('sheet.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            ]))
            ->assertStatus(422)
            ->assertJsonPath('errors.bukti_rekognisi.0', 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.');

        $this->actingAs($this->dosenUser)
            ->postJson('/rekognisi-lainnya/' . $lainnya->id . '/update', array_merge($rlPayload, [
                'bukti_rekognisi' => $this->makeValidPdf('sah_lainnya.pdf'),
            ]))
            ->assertStatus(200);

        // Uji juga Form Tambah opsional (tanpa bukti) tetap berhasil & dengan XLSX ditolak
        $this->actingAs($this->dosenUser)->postJson(route('add.sertifikasi'), [
            'jenis_sertifikasi' => 'Sertifikasi Opsional',
            'no_registrasi_pendidik' => 'REG-OPT',
            'no_sk' => 'SK-OPT',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2026,
        ])->assertStatus(200);

        $this->actingAs($this->dosenUser)->postJson(route('add.sertifikasi'), [
            'jenis_sertifikasi' => 'Sertifikasi Excel',
            'no_registrasi_pendidik' => 'REG-XLS',
            'no_sk' => 'SK-XLS',
            'tingkat_rekognisi' => 'Nasional',
            'tahun_sertifikasi' => 2026,
            'bukti' => UploadedFile::fake()->create('rekap.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ])->assertStatus(422)
            ->assertJsonPath('errors.bukti.0', 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.');
    }
}
