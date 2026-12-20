<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\GuideBookDocument;
use App\Models\GuideBookSection;
use App\Models\User;
use App\Services\GuideBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SuperAdminGuideBookManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdminUser(): User
    {
        return User::forceCreate([
            'email' => 'sa.guide-' . uniqid() . '@yarsi.ac.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'can_access_super_admin' => true,
        ]);
    }

    private function createOperationalUser(string $role): User
    {
        $user = User::forceCreate([
            'email' => "{$role}.guide-" . uniqid() . '@yarsi.ac.id',
            'password' => bcrypt('password'),
            'role' => $role,
            'can_access_super_admin' => false,
        ]);

        if (in_array($role, ['dosen', 'penanggung_jawab'], true)) {
            Dosen::create([
                'user_id' => $user->id,
                'nama_lengkap' => 'Dosen ' . $role,
                'program_studi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknologi Informasi',
            ]);
        }

        return $user;
    }

    private function actingAsSuperAdmin(User $sa): self
    {
        return $this->actingAs($sa)->withSession(['active_mode' => 'super_admin']);
    }

    private function createValidPdfUpload(string $name = 'panduan.pdf'): UploadedFile
    {
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $pdfBytes);
    }

    private function createValidDocUpload(string $name = 'panduan.doc'): UploadedFile
    {
        $ole2Header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\x00", 512);

        return UploadedFile::fake()->createWithContent($name, $ole2Header);
    }

    private function createValidDocxUpload(string $name = 'panduan.docx'): UploadedFile
    {
        $entries = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Panduan</w:t></w:r></w:p></w:body></w:document>',
        ];

        $data = '';
        $centralDir = '';
        $offset = 0;

        foreach ($entries as $entryName => $entryContent) {
            $crc = crc32($entryContent);
            $len = strlen($entryContent);
            $nameLen = strlen($entryName);

            $localHeader = "\x50\x4b\x03\x04\x14\x00\x00\x00\x00\x00\x00\x00\x00\x00"
                . pack('V', $crc) . pack('V', $len) . pack('V', $len)
                . pack('v', $nameLen) . pack('v', 0) . $entryName . $entryContent;
            $data .= $localHeader;

            $centralDir .= "\x50\x4b\x01\x02\x00\x00\x14\x00\x00\x00\x00\x00\x00\x00\x00\x00"
                . pack('V', $crc) . pack('V', $len) . pack('V', $len)
                . pack('v', $nameLen) . pack('v', 0) . pack('v', 0) . pack('v', 0) . pack('v', 0)
                . pack('V', 0) . pack('V', $offset) . $entryName;

            $offset += strlen($localHeader);
        }

        $eocd = "\x50\x4b\x05\x06\x00\x00\x00\x00"
            . pack('v', count($entries)) . pack('v', count($entries))
            . pack('V', strlen($centralDir)) . pack('V', $offset) . pack('v', 0);

        return UploadedFile::fake()->createWithContent($name, $data . $centralDir . $eocd);
    }

    public function test_fallback_default_content_works_when_database_empty_and_interactive_tours_intact(): void
    {
        $dosen = $this->createOperationalUser('dosen');
        $admin = $this->createOperationalUser('admin');

        $this->assertSame(0, GuideBookSection::count());

        // Dosen mendapat 7 bab bawaan di /sumber-daya + Panduan Interaktif utuh
        $resDosen = $this->actingAs($dosen)->get(route('sumber.daya'));
        $resDosen->assertOk();
        $resDosen->assertSee('Selamat Datang di Web Rekognisi Dosen');
        $resDosen->assertSee('Langkah 1 dari 7');
        $resDosen->assertSee('Panduan Interaktif', false);

        // Admin mendapat 8 bab bawaan di /sumber-daya
        $resAdmin = $this->actingAs($admin)->get(route('sumber.daya'));
        $resAdmin->assertOk();
        $resAdmin->assertSee('Selamat Datang di Web Rekognisi Dosen (Admin)');
        $resAdmin->assertSee('Langkah 1 dari 8');
    }

    public function test_operational_roles_cannot_access_super_admin_guide_book_management(): void
    {
        $saInAdminMode = $this->createSuperAdminUser();
        $dosen = $this->createOperationalUser('dosen');
        $pj = $this->createOperationalUser('penanggung_jawab');
        $tendik = $this->createOperationalUser('tendik');

        $payload = [
            'target_role' => 'dosen',
            'tag' => 'Coba',
            'title' => 'Tidak Boleh',
            'description' => 'Harus ditolak',
            'icon' => 'book',
            'items' => [['icon' => 'book', 'title' => 'Sub', 'desc' => 'Desc']],
        ];

        foreach ([$saInAdminMode, $dosen, $pj, $tendik] as $actor) {
            $res = $this->actingAs($actor)->post(route('super-admin.panduan.sections.store'), $payload);
            $this->assertTrue(in_array($res->getStatusCode(), [302, 403], true));
        }

        $this->assertSame(0, GuideBookSection::count());
    }

    public function test_super_admin_full_crud_reorder_toggle_xss_protection_and_live_sumber_daya_sync(): void
    {
        $sa = $this->createSuperAdminUser();
        $dosen = $this->createOperationalUser('dosen');
        $tendik = $this->createOperationalUser('tendik');

        // 1. Buka halaman Panduan Super Admin -> tetap menampilkan Panduan Mode Super Admin & Interactive Tours + Editor Buku Panduan
        $resIndex = $this->actingAsSuperAdmin($sa)->get(route('super-admin.panduan.index', ['role' => 'dosen']));
        $resIndex->assertOk();
        $resIndex->assertSee('Panduan Penggunaan Super Admin');
        $resIndex->assertSee('Panduan Manajemen Sidebar');
        $resIndex->assertSee('Editor Buku Panduan (Dosen)');

        // 2. Tambah bab baru untuk role dosen
        $storeRes = $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.sections.store'), [
            'target_role' => 'dosen',
            'tag' => 'Bab Khusus',
            'title' => 'Panduan Baru Khusus Dosen',
            'description' => 'Deskripsi bab khusus baru untuk dosen TI.',
            'icon' => 'sparkles',
            'is_active' => 1,
            'items' => [
                ['icon' => 'book', 'title' => 'Subpoin Pertama', 'desc' => 'Penjelasan subpoin pertama.'],
                ['icon' => 'check-circle', 'title' => 'Subpoin Kedua', 'desc' => 'Penjelasan subpoin kedua.'],
            ],
        ]);
        $storeRes->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $created = GuideBookSection::forRole('dosen')->where('title', 'Panduan Baru Khusus Dosen')->firstOrFail();
        $this->assertSame(8, $created->sort_order);

        // 3. Langsung tampil di /sumber-daya milik Dosen, tetapi TIDAK bocor ke Tendik
        $this->actingAs($dosen)->get(route('sumber.daya'))
            ->assertOk()
            ->assertSee('Panduan Baru Khusus Dosen')
            ->assertSee('Subpoin Pertama');

        $this->actingAs($tendik)->get(route('sumber.daya'))
            ->assertOk()
            ->assertDontSee('Panduan Baru Khusus Dosen');

        // 4. Edit bab & subpoin
        $this->actingAsSuperAdmin($sa)->put(route('super-admin.panduan.sections.update', $created), [
            'tag' => 'Bab Revisi',
            'title' => 'Panduan Dosen Revisi Final',
            'description' => 'Deskripsi revisi.',
            'icon' => 'shield',
            'is_active' => 1,
            'items' => [
                ['icon' => 'shield', 'title' => 'Subpoin Revisi', 'desc' => 'Isi revisi.'],
            ],
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $this->actingAs($dosen)->get(route('sumber.daya'))
            ->assertOk()
            ->assertSee('Panduan Dosen Revisi Final');

        // 5. Reorder naik (up)
        $orderBefore = $created->fresh()->sort_order;
        $this->actingAsSuperAdmin($sa)->patch(route('super-admin.panduan.sections.move', $created), [
            'direction' => 'up',
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));
        $this->assertSame($orderBefore - 1, $created->fresh()->sort_order);

        // 6. Toggle nonaktif -> hilang dari /sumber-daya Dosen
        $this->actingAsSuperAdmin($sa)->patch(route('super-admin.panduan.sections.toggle', $created))
            ->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));
        $this->assertFalse($created->fresh()->is_active);
        $this->actingAs($dosen)->get(route('sumber.daya'))
            ->assertOk()
            ->assertDontSee('Panduan Dosen Revisi Final');

        // 7. Reject XSS markup & invalid icon
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.sections.store'), [
            'target_role' => 'dosen',
            'tag' => 'XSS',
            'title' => '<script>alert(1)</script>',
            'description' => 'Desc aman',
            'icon' => 'invalid-icon-xyz',
            'items' => [['icon' => 'book', 'title' => 'Sub', 'desc' => 'Desc']],
        ])->assertSessionHasErrors(['title', 'icon']);

        // 8. Hapus bab
        $this->actingAsSuperAdmin($sa)->delete(route('super-admin.panduan.sections.destroy', $created))
            ->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));
        $this->assertDatabaseMissing('guide_book_sections', ['id' => $created->id]);
    }

    public function test_document_upload_pdf_doc_docx_validation_replace_delete_and_role_authorized_download(): void
    {
        Storage::fake(GuideBookService::PRIVATE_DISK);

        $sa = $this->createSuperAdminUser();
        $dosen = $this->createOperationalUser('dosen');
        $admin = $this->createOperationalUser('admin');

        // 1. Upload PDF valid untuk role dosen
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_title' => 'Buku Panduan Resmi Dosen',
            'document_file' => $this->createValidPdfUpload('buku-panduan-dosen.pdf'),
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $docPdf = GuideBookDocument::where('target_role', 'dosen')->firstOrFail();
        $firstPath = $docPdf->file_path;
        $this->assertTrue(Storage::disk(GuideBookService::PRIVATE_DISK)->exists($firstPath));
        $this->assertStringStartsWith('guide-books/dosen/', $firstPath);

        // Dosen dapat mengunduh dokumen Dosen, tetapi path internal tidak tampil di halaman
        $resDosenPage = $this->actingAs($dosen)->get(route('sumber.daya'));
        $resDosenPage->assertOk();
        $resDosenPage->assertSee('btnDownloadGuideBookDocument', false);
        $resDosenPage->assertDontSee($firstPath, false);

        $dlDosen = $this->actingAs($dosen)->get(route('guide-book.document.download', ['role' => 'dosen']));
        $dlDosen->assertOk();
        $this->assertSame('nosniff', $dlDosen->headers->get('X-Content-Type-Options'));

        // Admin operasional TIDAK boleh mengunduh dokumen role dosen (403)
        $this->actingAs($admin)->get(route('guide-book.document.download', ['role' => 'dosen']))
            ->assertForbidden();

        // Super Admin boleh mengunduh dokumen role mana saja lewat route Super Admin
        $this->actingAsSuperAdmin($sa)->get(route('super-admin.panduan.document.download', ['role' => 'dosen']))
            ->assertOk();

        // 2. Ganti dokumen dosen dengan DOC valid -> file PDF lama terhapus (tidak ada orphan)
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_title' => 'Buku Panduan Dosen v2 DOC',
            'document_file' => $this->createValidDocUpload('panduan-v2.doc'),
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $docDoc = GuideBookDocument::where('target_role', 'dosen')->firstOrFail();
        $secondPath = $docDoc->file_path;
        $this->assertNotSame($firstPath, $secondPath);
        $this->assertFalse(Storage::disk(GuideBookService::PRIVATE_DISK)->exists($firstPath));
        $this->assertTrue(Storage::disk(GuideBookService::PRIVATE_DISK)->exists($secondPath));

        // 3. Upload DOCX valid untuk role admin
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'admin',
            'document_title' => 'Buku Panduan Admin DOCX',
            'document_file' => $this->createValidDocxUpload('panduan-admin.docx'),
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'admin']));

        $docAdmin = GuideBookDocument::where('target_role', 'admin')->firstOrFail();
        $this->assertTrue(Storage::disk(GuideBookService::PRIVATE_DISK)->exists($docAdmin->file_path));

        // 4. Tolak format selain PDF/DOC/DOCX (mis. JPG, TXT)
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_file' => UploadedFile::fake()->createWithContent('gambar.jpg', "\xFF\xD8\xFF\xE0fakejpg"),
        ])->assertSessionHasErrors('document_file');

        // 5. Tolak file spoofed (ekstensi .pdf tetapi isi teks biasa)
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_file' => UploadedFile::fake()->createWithContent('palsu.pdf', 'Ini bukan PDF asli'),
        ])->assertSessionHasErrors('document_file');

        // 6. Tolak ukuran > 5 MB
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_file' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('document_file');

        // 7. Reset Default untuk role dosen TIDAK menghapus dokumen role dosen maupun role admin
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.reset'), [
            'target_role' => 'dosen',
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $this->assertDatabaseHas('guide_book_documents', ['target_role' => 'dosen']);
        $this->assertDatabaseHas('guide_book_documents', ['target_role' => 'admin']);
        $this->assertSame(7, GuideBookSection::forRole('dosen')->count());

        // 8. Hapus dokumen dosen -> record & file fisik terhapus, dokumen admin tetap utuh
        $this->actingAsSuperAdmin($sa)->delete(route('super-admin.panduan.document.destroy'), [
            'target_role' => 'dosen',
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $this->assertDatabaseMissing('guide_book_documents', ['target_role' => 'dosen']);
        $this->assertFalse(Storage::disk(GuideBookService::PRIVATE_DISK)->exists($secondPath));
        $this->assertDatabaseHas('guide_book_documents', ['target_role' => 'admin']);
    }

    public function test_document_preview_pdf_vs_doc_docx_custom_delete_modal_and_unauthorized_preview_blocked(): void
    {
        Storage::fake(GuideBookService::PRIVATE_DISK);

        $sa = $this->createSuperAdminUser();
        $dosen = $this->createOperationalUser('dosen');
        $admin = $this->createOperationalUser('admin');

        // 1. Upload PDF untuk role dosen
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_title' => 'Panduan PDF Dosen',
            'document_file' => $this->createValidPdfUpload('panduan-preview-dosen.pdf'),
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        // UI Super Admin memuat tombol Preview, Download, Modal Preview PDF (iframe), dan Modal Konfirmasi Hapus Kustom (tanpa window.confirm)
        $resPdfUi = $this->actingAsSuperAdmin($sa)->get(route('super-admin.panduan.index', ['role' => 'dosen']));
        $resPdfUi->assertOk();
        $resPdfUi->assertSee('id="btnSaPreviewGuideDoc"', false);
        $resPdfUi->assertSee('id="btnSaDownloadGuideDoc"', false);
        $resPdfUi->assertSee('id="saPreviewGuideDocModal"', false);
        $resPdfUi->assertSee('id="saGuideDocPdfFrame"', false);
        $resPdfUi->assertSee('id="saDeleteGuideDocModal"', false);
        $resPdfUi->assertSee('Hapus Dokumen Buku Panduan?');
        $resPdfUi->assertSee('panduan-preview-dosen.pdf');
        $resPdfUi->assertSee('id="btnCancelDeleteGuideDoc"', false);
        $resPdfUi->assertSee('id="btnConfirmDeleteGuideDoc"', false);
        $resPdfUi->assertDontSee("return confirm('Hapus dokumen Buku Panduan", false);

        // Endpoint Preview PDF untuk Super Admin mengembalikan inline PDF (tidak auto-download)
        $saPreviewPdf = $this->actingAsSuperAdmin($sa)->get(route('super-admin.panduan.document.preview', ['role' => 'dosen']));
        $saPreviewPdf->assertOk();
        $this->assertSame('application/pdf', $saPreviewPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline;', (string) $saPreviewPdf->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $saPreviewPdf->headers->get('X-Content-Type-Options'));

        // Endpoint Preview PDF untuk Dosen (role sesuai) berhasil inline; untuk Admin operasional (lintas role) ditolak 403
        $dosenPreviewPdf = $this->actingAs($dosen)->get(route('guide-book.document.preview', ['role' => 'dosen']));
        $dosenPreviewPdf->assertOk();
        $this->assertStringStartsWith('inline;', (string) $dosenPreviewPdf->headers->get('Content-Disposition'));

        $this->actingAs($admin)->get(route('guide-book.document.preview', ['role' => 'dosen']))
            ->assertForbidden();

        // 2. Upload DOCX untuk role admin -> UI menampilkan info non-previewable + tombol Download; endpoint preview menolak 415 (tidak auto-download)
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'admin',
            'document_title' => 'Panduan DOCX Admin',
            'document_file' => $this->createValidDocxUpload('panduan-admin-preview.docx'),
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'admin']));

        $resDocxUi = $this->actingAsSuperAdmin($sa)->get(route('super-admin.panduan.index', ['role' => 'admin']));
        $resDocxUi->assertOk();
        $resDocxUi->assertSee('id="saGuideDocNonPreviewableNotice"', false);
        $resDocxUi->assertDontSee('id="saGuideDocPdfFrame"', false);
        $resDocxUi->assertSee('Pratinjau Langsung Tidak Tersedia untuk Format DOCX');
        $resDocxUi->assertSee('Download Dokumen (DOCX)');

        $this->actingAsSuperAdmin($sa)->get(route('super-admin.panduan.document.preview', ['role' => 'admin']))
            ->assertStatus(415);

        // 3. Konfirmasi hapus dokumen melalui endpoint destroy menghapus file & mengirim flash notifikasi sukses
        $delRes = $this->actingAsSuperAdmin($sa)->delete(route('super-admin.panduan.document.destroy'), [
            'target_role' => 'dosen',
        ]);
        $delRes->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));
        $delRes->assertSessionHas('success', 'Dokumen Buku Panduan berhasil dihapus.');
        $this->assertDatabaseMissing('guide_book_documents', ['target_role' => 'dosen']);
    }

    public function test_all_operational_roles_can_preview_and_download_only_own_document_with_aligned_navigation(): void
    {
        Storage::fake(GuideBookService::PRIVATE_DISK);

        $sa = $this->createSuperAdminUser();
        $usersByRole = [
            'dosen' => $this->createOperationalUser('dosen'),
            'admin' => $this->createOperationalUser('admin'),
            'penanggung_jawab' => $this->createOperationalUser('penanggung_jawab'),
            'tendik' => $this->createOperationalUser('tendik'),
        ];

        // 1. Sebelum dokumen diunggah -> halaman Sumber Daya menampilkan status kosong yang informatif
        $emptyDosenRes = $this->actingAs($usersByRole['dosen'])->get(route('sumber.daya'));
        $emptyDosenRes->assertOk();
        $emptyDosenRes->assertSee('id="panduanNavigationBar"', false);
        $emptyDosenRes->assertSee('id="guideBookDocumentEmptyState"', false);
        $emptyDosenRes->assertSee('Dokumen Buku Panduan belum tersedia.');
        $emptyDosenRes->assertDontSee('id="btnDownloadGuideBookDocument"', false);
        $emptyDosenRes->assertDontSee('id="btnPreviewGuideBookDocument"', false);
        $emptyDosenRes->assertDontSee('id="guideBookDocPreviewModal"', false);

        // 2. Super Admin mengunggah dokumen spesifik untuk keempat role (PDF, PDF, DOC, DOCX)
        $uploads = [
            'dosen' => ['title' => 'Panduan Dosen PDF', 'file' => $this->createValidPdfUpload('panduan-dosen-terbaru.pdf'), 'ext' => 'PDF', 'previewable' => true],
            'admin' => ['title' => 'Panduan Admin FTI PDF', 'file' => $this->createValidPdfUpload('panduan-admin-fti.pdf'), 'ext' => 'PDF', 'previewable' => true],
            'penanggung_jawab' => ['title' => 'Panduan PJ DOC', 'file' => $this->createValidDocUpload('panduan-pj.doc'), 'ext' => 'DOC', 'previewable' => false],
            'tendik' => ['title' => 'Panduan Tendik DOCX', 'file' => $this->createValidDocxUpload('panduan-tendik.docx'), 'ext' => 'DOCX', 'previewable' => false],
        ];

        foreach ($uploads as $role => $spec) {
            $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
                'target_role' => $role,
                'document_title' => $spec['title'],
                'document_file' => $spec['file'],
            ])->assertRedirect(route('super-admin.panduan.index', ['role' => $role]));
        }

        // 3. Verifikasi setiap role di halaman Sumber Daya, posisi tombol Download di kiri bawah sejajar navigasi,
        //    preview PDF inline vs DOC/DOCX non-previewable, download, serta blokir lintas role (403)
        foreach ($usersByRole as $ownRole => $user) {
            $spec = $uploads[$ownRole];
            $ownDoc = GuideBookDocument::where('target_role', $ownRole)->firstOrFail();

            $pageRes = $this->actingAs($user)->get(route('sumber.daya'));
            $pageRes->assertOk();
            $pageRes->assertSee('id="panduanNavigationBar"', false);
            $pageRes->assertSee('id="btnDownloadGuideBookDocument"', false);
            $pageRes->assertSee('id="btnPreviewGuideBookDocument"', false);
            $pageRes->assertSee('id="guideBookDocPreviewModal"', false);
            $pageRes->assertSee($spec['title']);
            $pageRes->assertSee(route('guide-book.document.download', ['role' => $ownRole]), false);
            $pageRes->assertDontSee($ownDoc->file_path, false);

            // Pastikan tombol Download berada di kiri sebelum tombol navigasi Lewati / Sebelumnya / Selanjutnya
            $html = $pageRes->getContent();
            $navBarPos = strpos($html, 'id="panduanNavigationBar"');
            $downloadPos = strpos($html, 'id="btnDownloadGuideBookDocument"');
            $previewPos = strpos($html, 'id="btnPreviewGuideBookDocument"');
            $skipPos = strpos($html, 'id="btnSkipPanduan"');
            $prevPos = strpos($html, 'id="btnPrevPanduan"');
            $nextPos = strpos($html, 'id="btnNextPanduan"');

            $this->assertNotFalse($navBarPos);
            $this->assertNotFalse($downloadPos);
            $this->assertNotFalse($previewPos);
            $this->assertNotFalse($skipPos);
            $this->assertNotFalse($prevPos);
            $this->assertNotFalse($nextPos);
            $this->assertTrue($navBarPos < $downloadPos && $downloadPos < $previewPos && $previewPos < $skipPos && $skipPos < $prevPos && $prevPos < $nextPos);

            if ($spec['previewable']) {
                $pageRes->assertSee('id="guideBookDocPdfFrame"', false);
                $pageRes->assertSee(route('guide-book.document.preview', ['role' => $ownRole]), false);
                $pageRes->assertDontSee('id="guideBookDocNonPreviewableNotice"', false);

                $previewRes = $this->actingAs($user)->get(route('guide-book.document.preview', ['role' => $ownRole]));
                $previewRes->assertOk();
                $this->assertSame('application/pdf', $previewRes->headers->get('Content-Type'));
                $this->assertStringStartsWith('inline;', (string) $previewRes->headers->get('Content-Disposition'));
                $this->assertSame('nosniff', $previewRes->headers->get('X-Content-Type-Options'));
            } else {
                $pageRes->assertSee('id="guideBookDocNonPreviewableNotice"', false);
                $pageRes->assertSee('Pratinjau Langsung Tidak Tersedia untuk Format ' . $spec['ext']);
                $pageRes->assertDontSee('id="guideBookDocPdfFrame"', false);

                $this->actingAs($user)->get(route('guide-book.document.preview', ['role' => $ownRole]))
                    ->assertStatus(415);
            }

            // Download dokumen milik sendiri berhasil
            $downloadRes = $this->actingAs($user)->get(route('guide-book.document.download', ['role' => $ownRole]));
            $downloadRes->assertOk();
            $this->assertSame('nosniff', $downloadRes->headers->get('X-Content-Type-Options'));

            // Isolasi ketat: role tidak boleh melihat atau mengakses preview/download role lain
            foreach (array_keys($usersByRole) as $otherRole) {
                if ($otherRole === $ownRole) {
                    continue;
                }

                $pageRes->assertDontSee($uploads[$otherRole]['title']);
                $this->actingAs($user)->get(route('guide-book.document.preview', ['role' => $otherRole]))
                    ->assertForbidden();
                $this->actingAs($user)->get(route('guide-book.document.download', ['role' => $otherRole]))
                    ->assertForbidden();
            }
        }

        // 4. Ketika Super Admin mengganti dokumen Dosen, halaman Sumber Daya langsung memuat versi terbaru
        $this->actingAsSuperAdmin($sa)->post(route('super-admin.panduan.document.upload'), [
            'target_role' => 'dosen',
            'document_title' => 'Panduan Dosen Revisi Final',
            'document_file' => $this->createValidPdfUpload('panduan-dosen-revisi-final.pdf'),
        ])->assertRedirect(route('super-admin.panduan.index', ['role' => 'dosen']));

        $updatedDosenRes = $this->actingAs($usersByRole['dosen'])->get(route('sumber.daya'));
        $updatedDosenRes->assertOk();
        $updatedDosenRes->assertSee('Panduan Dosen Revisi Final');
        $updatedDosenRes->assertSee('panduan-dosen-revisi-final.pdf');
        $updatedDosenRes->assertDontSee('panduan-dosen-terbaru.pdf');
    }
}
