<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Pengujian keamanan DOM-based XSS pada fitur Preview File Upload di halaman detail.
 * Memeriksa:
 *  1. Tidak ada file.name, file.type, atau file.size yang diinterpolasi ke template literal innerHTML.
 *  2. Data file lokal diset melalui textContent sehingga payload HTML seperti <img src=x onerror=alert(1)>.pdf
 *     hanya diperlakukan sebagai teks biasa dan tidak dapat dieksekusi.
 */
class FileUploadPreviewXssTest extends TestCase
{
    private function getDetailViewFiles(): array
    {
        return [
            resource_path('views/dashboard/publikasi-dosen/detail-publikasi.blade.php'),
            resource_path('views/dashboard/penelitian-dosen/detail-penelitian.blade.php'),
            resource_path('views/dashboard/hki-dosen/detail-hki.blade.php'),
            resource_path('views/dashboard/pengabdian-dosen/detail-pengabdian.blade.php'),
            resource_path('views/dashboard/rekognisi-dosen/detail-rekognisi.blade.php'),
            resource_path('views/dashboard/sumber-daya/sumber-daya.blade.php'),
            resource_path('views/dashboard/anggota-profesi-dosen/detail-anggota-profesi.blade.php'),
            resource_path('views/dashboard/penghargaan-dosen/detail-penghargaan.blade.php'),
            resource_path('views/dashboard/sertifikasi-dosen/detail-sertifikasi.blade.php'),
            resource_path('views/dashboard/visiting-lecture-dosen/detail-visiting-lecture.blade.php'),
        ];
    }

    public function test_seluruh_preview_upload_tidak_memakai_template_literal_untuk_file_name(): void
    {
        $files = $this->getDetailViewFiles();

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $content = file_get_contents($file);
            $basename = basename(dirname($file)) . '/' . basename($file);

            // 1. Tidak boleh ada template literal ${file.name}
            $this->assertDoesNotMatchRegularExpression(
                '/\$\{\s*file\.name\s*\}/',
                $content,
                "{$basename}: masih terdapat interpolasi \${file.name} ke dalam HTML"
            );

            // 2. Wajib menggunakan .textContent untuk file.name
            $this->assertMatchesRegularExpression(
                '/\.textContent\s*=\s*file\.name/',
                $content,
                "{$basename}: wajib memasukkan file.name menggunakan .textContent"
            );
        }
    }

    public function test_seluruh_preview_upload_tidak_memasukkan_file_type_dan_size_langsung_ke_innerhtml(): void
    {
        $files = $this->getDetailViewFiles();

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $basename = basename(dirname($file)) . '/' . basename($file);

            // Jika file menangani type/size, tidak boleh ada di template literal innerHTML
            // melainkan harus melalui textContent
            if (str_contains($content, 'file.type')) {
                $this->assertDoesNotMatchRegularExpression(
                    '/<[^>]*\$\{\s*file\.type[^}]*\}[^>]*>/',
                    $content,
                    "{$basename}: file.type dimasukkan langsung ke tag HTML"
                );
            }

            if (str_contains($content, 'file.size')) {
                $this->assertDoesNotMatchRegularExpression(
                    '/<[^>]*\$\{\s*file\.size[^}]*\}[^>]*>/',
                    $content,
                    "{$basename}: file.size dimasukkan langsung ke tag HTML"
                );
            }
        }
    }

    public function test_simulasi_payload_xss_pada_nama_file_menghasilkan_teks_bukan_elemen(): void
    {
        $maliciousFilename = "<img src=x onerror=alert(1)>.pdf";

        // Simulasi logika DOM di sisi klien:
        // Ketika teks dimasukkan lewat textContent pada elemen DOM:
        $doc = new \DOMDocument();
        $p = $doc->createElement('p');
        $p->textContent = $maliciousFilename;
        $doc->appendChild($p);

        // Render HTML yang dihasilkan
        $renderedHtml = $doc->saveHTML();

        // Tag <img> tidak boleh dirender sebagai node HTML aktif
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $renderedHtml);
        // Karakter harus di-encode sebagai entity teks
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;.pdf', $renderedHtml);
        $this->assertEquals($maliciousFilename, $p->textContent);
    }
}
