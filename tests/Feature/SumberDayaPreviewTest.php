<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\SumberDaya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SumberDayaPreviewTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $createdFiles = [];

    private User $dosenUser;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::forceCreate([
            'email' => 'admin.preview@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'auth_provider' => 'local',
        ]);

        $this->dosenUser = User::forceCreate([
            'email' => 'dosen.preview@yarsi.ac.id',
            'password' => Hash::make('password'),
            'role' => 'dosen',
            'auth_provider' => 'local',
        ]);

        Dosen::create([
            'user_id' => $this->dosenUser->id,
            'nama_lengkap' => 'Dr. Preview Tester',
            'nip' => '1402029999',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Prodi Teknik Informatika',
            'no_telepon' => '08123456789',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdFiles = [];

        parent::tearDown();
    }

    private function createPhysicalSumberDaya(string $fileName, string $binaryContent, string $tipe): SumberDaya
    {
        $dir = public_path('storage/file/file-rekognisi');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fullPath = $dir . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($fullPath, $binaryContent);
        $this->createdFiles[] = $fullPath;

        return SumberDaya::create([
            'file_path' => 'storage/file/file-rekognisi/' . $fileName,
            'nama_file' => $fileName,
            'tipe' => $tipe,
            'size' => strlen($binaryContent),
            'uploaded_at' => now(),
        ]);
    }

    private function buildMinimalDocxBytes(string $documentXml): string
    {
        // Buat arsip ZIP valid dalam pure PHP (kompatibel meski ext-zip tidak aktif)
        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>',
            'word/document.xml' => $documentXml,
        ];

        $localData = '';
        $centralDir = '';
        $count = 0;

        foreach ($entries as $name => $content) {
            $uncompLen = strlen($content);
            $crc = crc32($content);
            $compressed = function_exists('gzdeflate') ? gzdeflate($content) : $content;
            $method = function_exists('gzdeflate') ? 8 : 0;
            $compLen = strlen($compressed);
            $nameLen = strlen($name);
            $offset = strlen($localData);

            $localData .= "PK\x03\x04"
                . pack('vvvvvVVVvv', 20, 0, $method, 0, 0, $crc, $compLen, $uncompLen, $nameLen, 0)
                . $name
                . $compressed;

            $centralDir .= "PK\x01\x02"
                . pack('vvvvvvVVVvvvvvVV', 20, 20, 0, $method, 0, 0, $crc, $compLen, $uncompLen, $nameLen, 0, 0, 0, 0, 0, $offset)
                . $name;

            $count++;
        }

        $eocd = "PK\x05\x06" . pack('vvvvVVv', 0, 0, $count, $count, strlen($centralDir), strlen($localData), 0);

        return $localData . $centralDir . $eocd;
    }

    public function test_guest_cannot_access_preview_endpoints(): void
    {
        $pdf = $this->createPhysicalSumberDaya('guest-test.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF", 'pdf');

        $this->get(route('preview.sumber.daya', $pdf->id))->assertRedirect();
        $this->get(route('preview.sumber.daya.file', $pdf->id))->assertRedirect();
    }

    public function test_pdf_preview_returns_inline_headers_without_forcing_download(): void
    {
        $pdf = $this->createPhysicalSumberDaya('panduan-test.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF", 'pdf');

        $this->actingAs($this->dosenUser)
            ->getJson(route('preview.sumber.daya', $pdf->id))
            ->assertStatus(200)
            ->assertJsonPath('mode', 'pdf')
            ->assertJsonPath('nama_file', 'panduan-test.pdf')
            ->assertJsonPath('inline_url', route('preview.sumber.daya.file', $pdf->id));

        $stream = $this->actingAs($this->dosenUser)
            ->get(route('preview.sumber.daya.file', $pdf->id));

        $stream->assertStatus(200);
        $stream->assertHeader('Content-Type', 'application/pdf');
        $stream->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline;', (string) $stream->headers->get('Content-Disposition'));
    }

    public function test_image_preview_returns_inline_headers_for_safe_raster_image(): void
    {
        // 1x1 transparent PNG
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $img = $this->createPhysicalSumberDaya('poster-test.png', $pngBytes, 'gambar');

        $this->actingAs($this->dosenUser)
            ->getJson(route('preview.sumber.daya', $img->id))
            ->assertStatus(200)
            ->assertJsonPath('mode', 'image')
            ->assertJsonPath('inline_url', route('preview.sumber.daya.file', $img->id));

        $stream = $this->actingAs($this->dosenUser)
            ->get(route('preview.sumber.daya.file', $img->id));

        $stream->assertStatus(200);
        $stream->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith('inline;', (string) $stream->headers->get('Content-Disposition'));
    }

    public function test_docx_preview_renders_sanitized_html_locally_and_escapes_script_tags(): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>Surat Tugas Resmi</w:t></w:r></w:p>'
            . '<w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Isi &lt;script&gt;alert(1)&lt;/script&gt;</w:t></w:r></w:p>'
            . '<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Kolom A</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
            . '</w:body></w:document>';

        $docx = $this->createPhysicalSumberDaya('template-surat.docx', $this->buildMinimalDocxBytes($xml), 'docx');

        $res = $this->actingAs($this->dosenUser)
            ->getJson(route('preview.sumber.daya', $docx->id))
            ->assertStatus(200)
            ->assertJsonPath('mode', 'docx');

        $html = (string) $res->json('html');
        $this->assertStringContainsString('Surat Tugas Resmi', $html);
        $this->assertStringContainsString('<strong>', $html);
        $this->assertStringContainsString('Kolom A', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        // Stream inline endpoint tidak melayani docx langsung
        $this->actingAs($this->dosenUser)
            ->get(route('preview.sumber.daya.file', $docx->id))
            ->assertStatus(415);
    }

    public function test_legacy_doc_and_dangerous_html_or_svg_files_use_safe_fallback_and_block_inline_stream(): void
    {
        $doc = $this->createPhysicalSumberDaya('surat-lama.doc', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1legacy-word", 'none');
        $svg = $this->createPhysicalSumberDaya('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'none');
        $html = $this->createPhysicalSumberDaya('page.html', '<html><body><script>alert(1)</script></body></html>', 'none');

        foreach ([$doc, $svg, $html] as $record) {
            $this->actingAs($this->dosenUser)
                ->getJson(route('preview.sumber.daya', $record->id))
                ->assertStatus(200)
                ->assertJsonPath('mode', 'unsupported')
                ->assertJsonPath('download_url', route('download.sumber.daya', $record->id));

            $this->actingAs($this->dosenUser)
                ->get(route('preview.sumber.daya.file', $record->id))
                ->assertStatus(415);
        }
    }

    public function test_path_traversal_outside_public_directory_is_blocked(): void
    {
        $unsafe = SumberDaya::create([
            'file_path' => '../composer.json',
            'nama_file' => 'composer.json',
            'tipe' => 'none',
            'size' => 100,
            'uploaded_at' => now(),
        ]);

        $this->actingAs($this->dosenUser)
            ->getJson(route('preview.sumber.daya', $unsafe->id))
            ->assertStatus(404);

        $this->actingAs($this->dosenUser)
            ->get(route('preview.sumber.daya.file', $unsafe->id))
            ->assertStatus(404);
    }

    public function test_sumber_daya_page_renders_preview_modal_and_preserves_download_and_delete(): void
    {
        $pdf = $this->createPhysicalSumberDaya('dokumen-uji.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF", 'pdf');

        $this->actingAs($this->adminUser)
            ->get(route('sumber.daya'))
            ->assertStatus(200)
            ->assertSee('previewSumberDayaModal')
            ->assertSee('openPreviewSumberDaya')
            ->assertSee('dokumen-uji.pdf')
            ->assertSee('Unggah Sumber Daya')
            ->assertDontSee('Unggah Sumber Daya SumberDaya');

        // Download tetap berjalan dengan attachment
        $download = $this->actingAs($this->dosenUser)
            ->get(route('download.sumber.daya', $pdf->id));
        $download->assertStatus(200);
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));

        // Delete tetap berjalan untuk admin dan mengembalikan nama file spesifik
        $this->actingAs($this->adminUser)
            ->delete(route('delete.sumber.daya', $pdf->id))
            ->assertStatus(200)
            ->assertJsonPath('nama_file', 'dokumen-uji.pdf')
            ->assertJsonPath('success', 'File "dokumen-uji.pdf" berhasil dihapus!');
        $this->assertNull(SumberDaya::find($pdf->id));

        // Hapus file yang sudah tidak ada mengembalikan 404 dengan pesan error
        $this->actingAs($this->adminUser)
            ->delete(route('delete.sumber.daya', $pdf->id))
            ->assertStatus(404)
            ->assertJsonPath('error', 'File tidak ditemukan atau telah dihapus.');
    }

    public function test_image_card_uses_preview_thumbnail_url_and_no_broken_file_icon_alt(): void
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $img = $this->createPhysicalSumberDaya('kartu-gambar.png', $pngBytes, 'gambar');

        $this->actingAs($this->dosenUser)
            ->get(route('sumber.daya'))
            ->assertStatus(200)
            ->assertSee(route('preview.sumber.daya.file', $img->id))
            ->assertDontSee('storage/file_rekognisi/')
            ->assertDontSee('alt="File Icon"', false);
    }
}
