<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\FeedbackReport;
use App\Models\FeedbackReportPhoto;
use App\Models\Notifikasi;
use App\Models\SidebarMenu;
use App\Models\User;
use App\Services\FeedbackReportService;
use App\Services\SidebarMenuService;
use Database\Seeders\SidebarMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerServiceReportTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email, string $name, bool $canSuperAdmin = false): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('Password#2026'),
            'role' => $role,
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);

        if ($role === 'admin') {
            Admin::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => $name,
            ]);
        } else {
            Dosen::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => $name,
            ]);
        }

        return $user;
    }

    private function validPng(string $name = 'bukti.png'): UploadedFile
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    private function validJpeg(string $name = 'bukti.jpg'): UploadedFile
    {
        $bytes = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    private function validWebp(string $name = 'bukti.webp'): UploadedFile
    {
        $bytes = base64_decode('UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==');

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    private function words(int $count): string
    {
        return implode(' ', array_fill(0, $count, 'laporan'));
    }

    public function test_all_four_operational_roles_can_submit_reports_and_super_admin_cannot(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);

        $roles = [
            ['role' => 'dosen', 'email' => 'cs.dosen@yarsi.ac.id', 'name' => 'Dr. Dosen Satu'],
            ['role' => 'admin', 'email' => 'cs.admin@yarsi.ac.id', 'name' => 'Admin Yarsi'],
            ['role' => 'penanggung_jawab', 'email' => 'cs.pj@yarsi.ac.id', 'name' => 'PJ Prodi'],
            ['role' => 'tendik', 'email' => 'cs.tendik@yarsi.ac.id', 'name' => 'Staf Tendik'],
        ];

        foreach ($roles as $spec) {
            $user = $this->createUser($spec['role'], $spec['email'], $spec['name']);

            $res = $this->actingAs($user)->postJson(route('feedback-reports.store'), [
                'description' => 'Saran perbaikan tampilan dari ' . $spec['role'],
                'photos' => [$this->validPng('foto-' . $spec['role'] . '.png')],
                'page_url' => '/home',
            ]);

            $res->assertCreated()
                ->assertJsonPath('photos_count', 1);
        }

        $this->assertSame(4, FeedbackReport::count());
        $this->assertSame(4, FeedbackReportPhoto::count());

        // Super Admin tidak boleh mengirim laporan
        $sa = $this->createUser('admin', 'cs.sa@yarsi.ac.id', 'Admin Yarsi', true);
        $this->actingAs($sa)
            ->withSession(['active_mode' => 'super_admin'])
            ->postJson(route('feedback-reports.store'), [
                'description' => 'Percobaan dari Super Admin',
            ])
            ->assertForbidden();
    }

    public function test_photo_upload_limits_allowed_formats_rejected_formats_spoofed_and_oversized_files(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);
        $dosen = $this->createUser('dosen', 'upload.dosen@yarsi.ac.id', 'Dosen Upload');

        // 1. Upload 1 foto PNG berhasil
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan dengan satu foto PNG.',
            'photos' => [$this->validPng('satu.png')],
        ])->assertCreated()->assertJsonPath('photos_count', 1);

        // 2. Upload 5 foto (PNG, JPG, JPEG, WEBP, PNG) berhasil & tersimpan di private storage
        $fiveRes = $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan dengan lima foto format diizinkan.',
            'photos' => [
                $this->validPng('f1.png'),
                $this->validJpeg('f2.jpg'),
                $this->validJpeg('f3.jpeg'),
                $this->validWebp('f4.webp'),
                $this->validPng('f5.png'),
            ],
        ]);
        $fiveRes->assertCreated()->assertJsonPath('photos_count', 5);

        $reportFive = FeedbackReport::findOrFail($fiveRes->json('report_id'));
        foreach ($reportFive->photos as $photo) {
            $this->assertSame('local', $photo->disk);
            $this->assertStringStartsWith('feedback-reports/' . $reportFive->id . '/', $photo->file_path);
            $this->assertTrue(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($photo->file_path));
        }

        // 3. Upload > 5 foto ditolak
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan dengan enam foto.',
            'photos' => [
                $this->validPng('1.png'),
                $this->validPng('2.png'),
                $this->validPng('3.png'),
                $this->validPng('4.png'),
                $this->validPng('5.png'),
                $this->validPng('6.png'),
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('photos');

        // 4. Format terlarang (PDF, DOC, DOCX, XLS, XLSX, SVG, GIF) & file palsu ditolak
        // Nonaktifkan throttle hanya pada loop validasi massal ini agar seluruh 8 format + oversized teruji
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $disallowedFiles = [
            UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"),
            UploadedFile::fake()->createWithContent('doc.doc', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1fake"),
            UploadedFile::fake()->createWithContent('doc.docx', "PK\x03\x04fake"),
            UploadedFile::fake()->createWithContent('sheet.xls', "\xD0\xCF\x11\xE0fake"),
            UploadedFile::fake()->createWithContent('sheet.xlsx', "PK\x03\x04fake"),
            UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('anim.gif', "GIF89a\x01\x00\x01\x00\x00\x00\x00;"),
            UploadedFile::fake()->createWithContent('spoofed.png', 'Ini bukan PNG asli melainkan skrip teks'),
        ];

        foreach ($disallowedFiles as $badFile) {
            $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
                'description' => 'Laporan dengan file tidak diizinkan.',
                'photos' => [$badFile],
            ])->assertStatus(422);
        }

        // 5. Ukuran foto > 5 MB ditolak
        $oversizedPng = UploadedFile::fake()->createWithContent(
            'besar.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=') . str_repeat('0', 5 * 1024 * 1024 + 1024)
        );
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan dengan foto melebihi 5 MB.',
            'photos' => [$oversizedPng],
        ])->assertStatus(422);

        // 6. Menghapus laporan menghapus seluruh foto fisik di private storage (tanpa file yatim)
        $pathsToCheck = $reportFive->photos->pluck('file_path')->all();
        $reportFive->delete();
        foreach ($pathsToCheck as $path) {
            $this->assertFalse(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($path));
        }
    }

    public function test_description_character_count_500_limit_unicode_emoji_newline_symbols_and_spaces(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $dosen = $this->createUser('dosen', 'chars.dosen@yarsi.ac.id', 'Dosen Karakter');

        // 1. Verifikasi perhitungan karakter: tanpa spasi, dengan spasi, simbol, baris baru, dan emoji
        $this->assertSame(0, FeedbackReportService::countCharacters(''));
        $this->assertSame(5, FeedbackReportService::countCharacters('abcde')); // tanpa spasi
        $this->assertSame(10, FeedbackReportService::countCharacters('halo dunia')); // dengan spasi
        $this->assertSame(13, FeedbackReportService::countCharacters('!@#$%^&*().,?')); // simbol & tanda baca
        $this->assertSame(5, FeedbackReportService::countCharacters("a\nb\r\nc")); // baris baru (\n & \r\n = 1)
        $this->assertSame(1, FeedbackReportService::countCharacters('😀')); // emoji standar = 1 grapheme
        $this->assertSame(1, FeedbackReportService::countCharacters('👍🏽')); // emoji skin tone = 1 grapheme
        $this->assertSame(1, FeedbackReportService::countCharacters('🇮🇩')); // bendera negara = 1 grapheme
        $this->assertSame(1, FeedbackReportService::countCharacters('👨‍👩‍👧‍👦')); // emoji keluarga ZWJ = 1 grapheme
        $this->assertSame(3, FeedbackReportService::countCharacters('👋😀🔥')); // 3 emoji terpisah = 3 grapheme

        // 2. Tepat 500 grapheme (kombinasi huruf, angka, spasi, simbol, baris baru, dan emoji gabungan) -> diterima
        $prefix = "Halo 123!@#\n👋👍🏽🇮🇩👨‍👩‍👧‍👦"; // 16 grapheme
        $this->assertSame(16, FeedbackReportService::countCharacters($prefix));
        $exact500 = $prefix . str_repeat('a', 500 - FeedbackReportService::countCharacters($prefix));
        $this->assertSame(500, FeedbackReportService::countCharacters($exact500));

        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => $exact500,
        ])->assertCreated()->assertJsonPath('char_count', 500);

        // 3. Tepat 500 emoji gabungan (👨‍👩‍👧‍👦 × 500 = 500 grapheme) -> diterima
        $exact500FamilyEmoji = str_repeat('👨‍👩‍👧‍👦', 500);
        $this->assertSame(500, FeedbackReportService::countCharacters($exact500FamilyEmoji));
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => $exact500FamilyEmoji,
        ])->assertCreated()->assertJsonPath('char_count', 500);

        // 4. Melebihi 500 grapheme (501 huruf & 501 emoji gabungan) -> ditolak 422
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => str_repeat('a', 501),
        ])->assertStatus(422)->assertJsonValidationErrors('description');

        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => str_repeat('👨‍👩‍👧‍👦', 501),
        ])->assertStatus(422)->assertJsonValidationErrors('description');
    }

    public function test_strict_authorization_admin_fti_only_anti_idor_and_private_photo_headers(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);

        $admin = $this->createUser('admin', 'auth.admin@yarsi.ac.id', 'Admin Yarsi');
        $superAdmin = $this->createUser('admin', 'auth.sa@yarsi.ac.id', 'Admin Yarsi', true);
        $dosen = $this->createUser('dosen', 'auth.dosen@yarsi.ac.id', 'Dr. Pelapor');
        $pj = $this->createUser('penanggung_jawab', 'auth.pj@yarsi.ac.id', 'PJ Pelapor');
        $tendik = $this->createUser('tendik', 'auth.tendik@yarsi.ac.id', 'Tendik Pelapor');

        // Buat 2 laporan dengan foto
        $r1Res = $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan pertama dari Dosen.',
            'photos' => [$this->validPng('r1.png')],
        ])->assertCreated();

        $r2Res = $this->actingAs($tendik)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan kedua dari Tendik.',
            'photos' => [$this->validJpeg('r2.jpg')],
        ])->assertCreated();

        $report1 = FeedbackReport::with('photos')->findOrFail($r1Res->json('report_id'));
        $report2 = FeedbackReport::with('photos')->findOrFail($r2Res->json('report_id'));
        $photo1 = $report1->photos->firstOrFail();
        $photo2 = $report2->photos->firstOrFail();

        // Admin FTI operasional dapat melihat daftar (kartu ringkasan live, icon-only eye & trash, modal landscape), detail, dan foto
        $this->actingAs($admin)->get(route('feedback-reports.index'))
            ->assertOk()
            ->assertSee('id="laporanSaranSummaryCards"', false)
            ->assertSee('id="statTotalReports" class="ls-stat-value">2</p>', false)
            ->assertSee('id="statReportsWithPhotos" class="ls-stat-value">2</p>', false)
            ->assertSee('id="statTotalPhotos" class="ls-stat-value">2</p>', false)
            ->assertSee('Dr. Pelapor')
            ->assertSee('Laporan pertama dari Dosen.')
            ->assertSee('admin-detail-dialog', false)
            ->assertSee('admin-detail-layout', false)
            ->assertSee('aria-label="Lihat detail laporan dari Dr. Pelapor"', false)
            ->assertSee('aria-label="Hapus permanen laporan dari Dr. Pelapor"', false);

        $this->actingAs($admin)->get(route('feedback-reports.show', $report1))
            ->assertOk()
            ->assertSee('Laporan pertama dari Dosen.')
            ->assertSee(route('feedback-reports.photo.preview', ['report' => $report1->id, 'photo' => $photo1->id]), false)
            ->assertDontSee($photo1->file_path, false);

        $this->actingAs($admin)->getJson(route('feedback-reports.show', $report1))
            ->assertOk()
            ->assertJsonPath('reporter_name', 'Dr. Pelapor')
            ->assertJsonCount(1, 'photos');

        $photoRes = $this->actingAs($admin)->get(route('feedback-reports.photo.preview', ['report' => $report1->id, 'photo' => $photo1->id]));
        $photoRes->assertOk();
        $this->assertSame('image/png', $photoRes->headers->get('Content-Type'));
        $this->assertSame('nosniff', $photoRes->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $photoRes->headers->get('Cache-Control'));

        // Anti-IDOR lintas laporan: foto milik report2 diakses lewat URL report1 -> 404
        $this->actingAs($admin)->get(route('feedback-reports.photo.preview', ['report' => $report1->id, 'photo' => $photo2->id]))
            ->assertNotFound();

        // Foto tidak tersimpan di public_path()
        $this->assertFileDoesNotExist(public_path($photo1->file_path));
        $this->assertFileDoesNotExist(public_path('storage/' . $photo1->file_path));

        // Dosen, Penanggung Jawab, Tendik ditolak 403 di seluruh endpoint baca/foto
        foreach ([$dosen, $pj, $tendik] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('feedback-reports.index'))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('feedback-reports.show', $report1))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('feedback-reports.photo.preview', ['report' => $report1->id, 'photo' => $photo1->id]))->assertForbidden();
        }

        // Super Admin tidak mendapat akses ke halaman maupun endpoint foto laporan
        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])
            ->get(route('feedback-reports.index'))
            ->assertRedirect(route('super-admin.dashboard'));

        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])
            ->getJson(route('feedback-reports.show', $report1))
            ->assertForbidden();

        $this->actingAs($superAdmin)->withSession(['active_mode' => 'super_admin'])
            ->getJson(route('feedback-reports.photo.preview', ['report' => $report1->id, 'photo' => $photo1->id]))
            ->assertForbidden();
    }

    public function test_sidebar_menu_placement_and_floating_buttons_visibility_across_roles(): void
    {
        $this->seed(SidebarMenuSeeder::class);
        SidebarMenuService::clearCache();

        $admin = $this->createUser('admin', 'ui.admin@yarsi.ac.id', 'Admin Yarsi');
        $superAdmin = $this->createUser('admin', 'ui.sa@yarsi.ac.id', 'Admin Yarsi', true);
        $dosen = $this->createUser('dosen', 'ui.dosen@yarsi.ac.id', 'Dosen UI');
        $pj = $this->createUser('penanggung_jawab', 'ui.pj@yarsi.ac.id', 'PJ UI');
        $tendik = $this->createUser('tendik', 'ui.tendik@yarsi.ac.id', 'Tendik UI');

        // 1. Sidebar Admin FTI: Laporan & Saran tampil tepat di bawah Visi Misi + floating button & modal tampil
        $adminHome = $this->actingAs($admin)->get(route('home'));
        $adminHome->assertOk();
        $adminHome->assertSee('Visi Misi');
        $adminHome->assertSee('Laporan &amp; Saran', false);
        $adminHome->assertSee('id="csFloatingDock"', false);
        $adminHome->assertSee('id="csFloatingTriggerBtn"', false);
        $adminHome->assertSee('id="csBackToTopBtn"', false);
        $adminHome->assertSee('id="csReportModal"', false);
        $adminHome->assertSee('id="csPhotoPreviewGrid"', false);
        $adminHome->assertSee('class="cs-photo-gallery"', false);
        $adminHome->assertSee('id="csAddPhotoBtn"', false);
        $adminHome->assertSee('id="csPhotoLightbox"', false);
        $adminHome->assertSee('openPhotoLightbox', false);
        $adminHome->assertSee('id="csPhotoCompressingStatus"', false);
        $adminHome->assertSee('compressPhotoIfNeeded', false);
        $adminHome->assertSee('detectTransparency', false);
        $adminHome->assertSee('id="csCharCounter"', false);
        $adminHome->assertSee('0/500 karakter');
        $adminHome->assertSee('0/5');
        $adminHome->assertSee("new Intl.Segmenter('id', { granularity: 'grapheme' })", false);
        $adminHome->assertSee('Array.from(normalized)', false);
        $adminHome->assertSee('id="yarsi-main-scrollbar-style"', false);
        $adminHome->assertSee('removePhotoAt', false);
        $adminHome->assertSee('scrollTop + viewportHeight >= scrollHeight - 24', false);

        $adminHtml = $adminHome->getContent();
        $visiPos = strpos($adminHtml, route('visi.misi'));
        $laporanPos = strpos($adminHtml, route('feedback-reports.index'));
        $this->assertNotFalse($visiPos);
        $this->assertNotFalse($laporanPos);
        $this->assertTrue($visiPos < $laporanPos, 'Menu Laporan & Saran harus tampil setelah Visi Misi.');

        // Pastikan tabel sidebar_menus tetap utuh (tidak di-reset)
        $this->assertSame(7, SidebarMenu::count());

        // 2. Role operasional lain: floating button tampil, tetapi menu Laporan & Saran TIDAK tampil di sidebar
        foreach ([$dosen, $pj, $tendik] as $opUser) {
            $opHome = $this->actingAs($opUser)->get(route('home'));
            $opHome->assertOk();
            $opHome->assertSee('id="csFloatingDock"', false);
            $opHome->assertSee('id="csFloatingTriggerBtn"', false);
            $opHome->assertDontSee('href="' . route('feedback-reports.index') . '"', false);
        }

        // 3. Mode Super Admin: floating button maupun menu Laporan & Saran TIDAK tampil
        $saDash = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));
        $saDash->assertOk();
        $saDash->assertDontSee('id="csFloatingDock"', false);
        $saDash->assertDontSee('id="csReportModal"', false);
        $saDash->assertDontSee(route('feedback-reports.index'), false);
    }

    private function validPngWithDimensions(int $width, int $height, string $name = 'dim.png'): UploadedFile
    {
        $signature = "\x89PNG\r\n\x1A\n";
        $ihdrData = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $ihdrChunk = pack('N', strlen($ihdrData)) . 'IHDR' . $ihdrData . pack('N', crc32('IHDR' . $ihdrData));
        $iendChunk = pack('N', 0) . 'IEND' . pack('N', crc32('IEND'));

        return UploadedFile::fake()->createWithContent($name, $signature . $ihdrChunk . $iendChunk);
    }

    public function test_micro_fix_m01_m02_m03_l01_l02_l03_hardening(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);

        $admin = $this->createUser('admin', 'mf.admin@yarsi.ac.id', 'Admin Yarsi');
        $dosen = $this->createUser('dosen', 'mf.dosen@yarsi.ac.id', 'Dosen MicroFix');

        // M-01: Batas 500 karakter (termasuk 1 kata panjang tanpa spasi) ditolak di Controller & Service
        $tooLongSingleWord = str_repeat('a', 501);
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => $tooLongSingleWord,
        ])->assertStatus(422)->assertJsonValidationErrors('description');

        $service = app(FeedbackReportService::class);
        $thrown = false;
        try {
            $service->createReport($dosen, $tooLongSingleWord);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $thrown = array_key_exists('description', $e->errors());
        }
        $this->assertTrue($thrown, 'FeedbackReportService harus menolak deskripsi > 500 karakter secara langsung.');

        // Modal memuat counter 0/500 karakter dan fokus keyboard buka/tutup (L-02)
        $homeRes = $this->actingAs($dosen)->get(route('home'));
        $homeRes->assertOk();
        $homeRes->assertSee('0/500 karakter');
        $homeRes->assertSee('descInput.focus()', false);
        $homeRes->assertSee('triggerBtn.focus()', false);

        // M-02: Batas dimensi gambar (> 8000 px atau total > 40.000.000 piksel) ditolak
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Uji lebar gambar melebihi 8000 piksel.',
            'photos' => [$this->validPngWithDimensions(8001, 10, 'wide.png')],
        ])->assertStatus(422)->assertJsonValidationErrors('photos.0');

        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Uji tinggi gambar melebihi 8000 piksel.',
            'photos' => [$this->validPngWithDimensions(10, 8001, 'tall.png')],
        ])->assertStatus(422)->assertJsonValidationErrors('photos.0');

        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Uji total piksel gambar melebihi 40 juta.',
            'photos' => [$this->validPngWithDimensions(7000, 7000, 'bomb.png')],
        ])->assertStatus(422)->assertJsonValidationErrors('photos.0');

        // Gambar berdimensi valid (100x100) diterima
        $validRes = $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Uji gambar berdimensi valid.',
            'photos' => [$this->validPngWithDimensions(100, 100, 'ok.png')],
        ])->assertCreated();

        $report = FeedbackReport::with('photos')->findOrFail($validRes->json('report_id'));
        $photo = $report->photos->firstOrFail();

        // M-03 & L-01: Path traversal atau disk bukan 'local' ditolak 404 pada preview & tidak pernah menghapus file di luar direktori fitur
        Storage::disk(FeedbackReportService::PRIVATE_DISK)->put('outside/important.png', 'protected');

        $tamperedTraversal = FeedbackReportPhoto::create([
            'feedback_report_id' => $report->id,
            'original_name' => 'traversal.png',
            'file_path' => 'feedback-reports/../outside/important.png',
            'disk' => 'local',
            'mime_type' => 'image/png',
            'size' => 10,
            'sort_order' => 2,
        ]);

        $tamperedDisk = FeedbackReportPhoto::create([
            'feedback_report_id' => $report->id,
            'original_name' => 'wrongdisk.png',
            'file_path' => 'feedback-reports/' . $report->id . '/fake.png',
            'disk' => 'public',
            'mime_type' => 'image/png',
            'size' => 10,
            'sort_order' => 3,
        ]);

        $this->actingAs($admin)->get(route('feedback-reports.photo.preview', ['report' => $report->id, 'photo' => $tamperedTraversal->id]))
            ->assertNotFound();
        $this->actingAs($admin)->get(route('feedback-reports.photo.preview', ['report' => $report->id, 'photo' => $tamperedDisk->id]))
            ->assertNotFound();

        $this->assertFalse(FeedbackReportService::deleteStoredPhotoFile($tamperedTraversal));
        $this->assertFalse(FeedbackReportService::deleteStoredPhotoFile($tamperedDisk));
        $this->assertTrue(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists('outside/important.png'));

        // L-03: Pengujian akses Guest (tanpa autentikasi) pada seluruh 4 endpoint
        auth()->logout();
        $this->assertGuest();

        $this->post(route('feedback-reports.store'), ['description' => 'Guest web'])
            ->assertRedirect(route('login'));
        $this->postJson(route('feedback-reports.store'), ['description' => 'Guest json'])
            ->assertUnauthorized();
        $this->get(route('feedback-reports.index'))
            ->assertRedirect(route('login'));
        $this->get(route('feedback-reports.show', $report))
            ->assertRedirect(route('login'));
        $this->getJson(route('feedback-reports.show', $report))
            ->assertUnauthorized();
        $this->get(route('feedback-reports.photo.preview', ['report' => $report->id, 'photo' => $photo->id]))
            ->assertRedirect(route('login'));
        $this->getJson(route('feedback-reports.photo.preview', ['report' => $report->id, 'photo' => $photo->id]))
            ->assertUnauthorized();
    }

    public function test_n01_deleting_dosen_cleans_feedback_photos_after_commit_respects_rollback_and_keeps_outside_files(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);

        $admin = $this->createUser('admin', 'n01.admin@yarsi.ac.id', 'Admin Yarsi');

        // 1. Dosen dengan laporan & foto + file di luar direktori fitur -> saat akun dihapus, foto fitur terhapus & file luar aman
        $dosenWithReport = $this->createUser('dosen', 'n01.dosen1@yarsi.ac.id', 'Dosen Dengan Laporan');
        $resReport = $this->actingAs($dosenWithReport)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan sebelum akun dosen dihapus.',
            'photos' => [$this->validPng('hapus-akun.png')],
        ])->assertCreated();

        $report = FeedbackReport::with('photos')->findOrFail($resReport->json('report_id'));
        $validPhoto = $report->photos->firstOrFail();
        $this->assertTrue(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($validPhoto->file_path));

        // File di luar direktori fitur + baris foto tampered
        Storage::disk(FeedbackReportService::PRIVATE_DISK)->put('outside/keep-safe.png', 'must-not-be-deleted');
        FeedbackReportPhoto::create([
            'feedback_report_id' => $report->id,
            'original_name' => 'tampered.png',
            'file_path' => 'feedback-reports/../outside/keep-safe.png',
            'disk' => 'local',
            'mime_type' => 'image/png',
            'size' => 10,
            'sort_order' => 2,
        ]);

        $this->actingAs($admin)->deleteJson(route('delete.dosen', ['dosen_id' => $dosenWithReport->id]))
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $dosenWithReport->id]);
        $this->assertDatabaseMissing('feedback_reports', ['id' => $report->id]);
        $this->assertFalse(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($validPhoto->file_path));
        $this->assertTrue(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists('outside/keep-safe.png'));

        // 2. Jika transaksi penghapusan akun gagal/rollback, file foto laporan TIDAK terhapus
        $dosenRollback = $this->createUser('dosen', 'n01.dosen2@yarsi.ac.id', 'Dosen Rollback');
        $resRollbackReport = $this->actingAs($dosenRollback)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan yang fotonya harus tetap ada saat rollback.',
            'photos' => [$this->validPng('tetap-ada.png')],
        ])->assertCreated();

        $rollbackReport = FeedbackReport::with('photos')->findOrFail($resRollbackReport->json('report_id'));
        $rollbackPhoto = $rollbackReport->photos->firstOrFail();

        $shouldFail = true;
        Dosen::deleting(function () use (&$shouldFail): void {
            if ($shouldFail) {
                throw new \RuntimeException('Simulasi kegagalan DB saat hapus dosen.');
            }
        });

        $this->actingAs($admin)->deleteJson(route('delete.dosen', ['dosen_id' => $dosenRollback->id]))
            ->assertStatus(500);

        $shouldFail = false;

        $this->assertDatabaseHas('users', ['id' => $dosenRollback->id]);
        $this->assertDatabaseHas('feedback_reports', ['id' => $rollbackReport->id]);
        $this->assertTrue(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($rollbackPhoto->file_path));

        // 3. Akun Dosen tanpa laporan tetap dapat dihapus normal
        $dosenNoReport = $this->createUser('dosen', 'n01.dosen3@yarsi.ac.id', 'Dosen Tanpa Laporan');
        $this->actingAs($admin)->deleteJson(route('delete.dosen', ['dosen_id' => $dosenNoReport->id]))
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $dosenNoReport->id]);
    }

    public function test_admin_fti_permanent_delete_cleans_db_photos_notifications_and_blocks_unauthorized(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);

        $admin = $this->createUser('admin', 'del.admin@yarsi.ac.id', 'Admin Yarsi');
        $adminWithSa = $this->createUser('admin', 'del.sa@yarsi.ac.id', 'Admin Yarsi', true);
        $dosen = $this->createUser('dosen', 'del.dosen@yarsi.ac.id', 'Dr. Pelapor Hapus');
        $pj = $this->createUser('penanggung_jawab', 'del.pj@yarsi.ac.id', 'PJ Hapus');
        $tendik = $this->createUser('tendik', 'del.tendik@yarsi.ac.id', 'Tendik Hapus');

        $res = $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Laporan yang akan dihapus permanen oleh Admin FTI.',
            'photos' => [$this->validPng('hapus1.png'), $this->validJpeg('hapus2.jpg')],
        ])->assertCreated();

        $report = FeedbackReport::with('photos')->findOrFail($res->json('report_id'));
        $photoPaths = $report->photos->pluck('file_path')->all();
        $this->assertCount(2, $photoPaths);

        // File di luar direktori fitur tidak boleh ikut terhapus
        Storage::disk(FeedbackReportService::PRIVATE_DISK)->put('outside/untouched.png', 'keep');
        FeedbackReportPhoto::create([
            'feedback_report_id' => $report->id,
            'original_name' => 'bad.png',
            'file_path' => 'feedback-reports/../outside/untouched.png',
            'disk' => 'local',
            'mime_type' => 'image/png',
            'size' => 10,
            'sort_order' => 3,
        ]);

        // Notifikasi laporan baru tercipta untuk kedua akun Admin FTI
        $this->assertSame(2, Notifikasi::where('url', 'laporan-saran/' . $report->id)->count());

        // Guest, Dosen, PJ, Tendik, dan Mode Super Admin ditolak menghapus
        auth()->logout();
        $this->deleteJson(route('feedback-reports.destroy', $report))->assertUnauthorized();
        $this->delete(route('feedback-reports.destroy', $report))->assertRedirect(route('login'));

        foreach ([$dosen, $pj, $tendik] as $unauth) {
            $this->actingAs($unauth)->deleteJson(route('feedback-reports.destroy', $report))->assertForbidden();
        }

        $this->actingAs($adminWithSa)
            ->withSession(['active_mode' => 'super_admin'])
            ->deleteJson(route('feedback-reports.destroy', $report))
            ->assertForbidden();

        // ID tidak ditemukan -> 404
        $this->actingAs($admin)->deleteJson('/laporan-saran/999999')->assertNotFound();

        // Admin FTI operasional menghapus permanen -> DB, foto privat, dan notifikasi terkait bersih
        $this->actingAs($admin)->deleteJson(route('feedback-reports.destroy', $report))
            ->assertOk();

        $this->assertDatabaseMissing('feedback_reports', ['id' => $report->id]);
        $this->assertDatabaseMissing('feedback_report_photos', ['feedback_report_id' => $report->id]);
        $this->assertSame(0, Notifikasi::where('url', 'laporan-saran/' . $report->id)->count());
        foreach ($photoPaths as $p) {
            $this->assertFalse(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists($p));
        }
        $this->assertTrue(Storage::disk(FeedbackReportService::PRIVATE_DISK)->exists('outside/untouched.png'));

        // Laporan tidak lagi muncul di halaman daftar
        $this->actingAs($admin)->get(route('feedback-reports.index'))
            ->assertOk()
            ->assertDontSee('Laporan yang akan dihapus permanen oleh Admin FTI.');
    }

    public function test_new_report_notifications_for_admin_fti_and_mode_based_filtering_with_super_admin(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $adminRegular = $this->createUser('admin', 'notif.admin@yarsi.ac.id', 'Admin FTI Biasa');
        $adminWithSa = $this->createUser('admin', 'notif.sa@yarsi.ac.id', 'Admin Yarsi', true);
        $dosen = $this->createUser('dosen', 'notif.dosen@yarsi.ac.id', 'Dr. Pengirim Dosen');
        $pj = $this->createUser('penanggung_jawab', 'notif.pj@yarsi.ac.id', 'Pengirim PJ');
        $tendik = $this->createUser('tendik', 'notif.tendik@yarsi.ac.id', 'Pengirim Tendik');

        // 1. Validasi gagal -> TIDAK membuat notifikasi
        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => '',
        ])->assertStatus(422);
        $this->assertSame(0, Notifikasi::count());

        // 2. Dosen, PJ, dan Tendik masing-masing mengirim 1 laporan -> setiap Admin FTI menerima tepat 1 notifikasi per laporan
        $senders = [
            [$dosen, 'Dr. Pengirim Dosen', 'Kendala tombol dari Dosen'],
            [$pj, 'Pengirim PJ', 'Saran tampilan dari PJ'],
            [$tendik, 'Pengirim Tendik', 'Masukan fitur dari Tendik'],
        ];

        $createdIds = [];
        foreach ($senders as [$sender, $expectedName, $desc]) {
            $res = $this->actingAs($sender)->postJson(route('feedback-reports.store'), [
                'description' => $desc,
            ])->assertCreated();

            $reportId = $res->json('report_id');
            $createdIds[] = $reportId;
            $expectedUrl = 'laporan-saran/' . $reportId;

            // Tepat 1 notifikasi untuk adminRegular & 1 untuk adminWithSa (tidak ada duplikat, URL tanpa leading slash)
            foreach ([$adminRegular, $adminWithSa] as $recipient) {
                $notifs = Notifikasi::where('user_id', $recipient->id)
                    ->where('url', $expectedUrl)
                    ->get();
                $this->assertCount(1, $notifs);
                $this->assertSame($expectedName, $notifs->first()->nama_pengirim);
                $this->assertSame('unread', $notifs->first()->status);
                $this->assertFalse(str_starts_with($notifs->first()->url, '/'));
            }
        }

        // Dosen, PJ, Tendik TIDAK menerima notifikasi laporan baru
        foreach ([$dosen, $pj, $tendik] as $nonAdmin) {
            $this->assertSame(0, Notifikasi::where('user_id', $nonAdmin->id)->count());
        }

        // 3. Tambahkan 1 notifikasi jenis lain untuk akun adminWithSa agar menguji isolasi filter mode
        Notifikasi::create([
            'user_id' => $adminWithSa->id,
            'nama_pengirim' => 'Dr. Pengirim Dosen',
            'profile_pengirim' => '',
            'komentar' => 'Notifikasi pengajuan rekognisi biasa.',
            'status' => 'unread',
            'url' => 'rekognisi-dosen',
            'created_at' => now(),
        ]);

        // 4. Mode Admin FTI: menampilkan notifikasi Laporan & Saran + unreadCount = 4 (3 laporan + 1 biasa)
        $adminModeRes = $this->actingAs($adminWithSa)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));
        $adminModeRes->assertOk();
        $adminModeRes->assertSee('Laporan &amp; Saran baru: Kendala tombol dari Dosen', false);
        $adminModeRes->assertSee('Notifikasi pengajuan rekognisi biasa.');
        $adminModeRes->assertSee('id="notifBadge"', false);
        $adminModeRes->assertSee('>4</span>', false);

        // 5. Mode Super Admin: menyembunyikan notifikasi Laporan & Saran, unreadCount = 1 (hanya notifikasi biasa)
        $saModeRes = $this->actingAs($adminWithSa)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.dashboard'));
        $saModeRes->assertOk();
        $saModeRes->assertDontSee('Laporan &amp; Saran baru: Kendala tombol dari Dosen', false);
        $saModeRes->assertSee('Notifikasi pengajuan rekognisi biasa.');
        $saModeRes->assertSee('>1</span>', false);

        // 6. Kembali ke Mode Admin FTI: notifikasi Laporan & Saran muncul kembali & status tetap 'unread' (tidak dihapus/diubah)
        $this->assertSame(
            3,
            Notifikasi::where('user_id', $adminWithSa->id)
                ->where('url', 'like', 'laporan-saran/%')
                ->where('status', 'unread')
                ->count()
        );

        $backToAdminRes = $this->actingAs($adminWithSa)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('home'));
        $backToAdminRes->assertOk();
        $backToAdminRes->assertSee('Laporan &amp; Saran baru: Kendala tombol dari Dosen', false);
        $backToAdminRes->assertSee('>4</span>', false);
    }

    public function test_multi_photo_submissions_1_to_5_near_5mb_and_friendly_php_upload_error_message(): void
    {
        Storage::fake(FeedbackReportService::PRIVATE_DISK);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $dosen = $this->createUser('dosen', 'multi.dosen@yarsi.ac.id', 'Dosen Multi Foto');

        // 1. Uji pengiriman 1, 2, 3, 4, dan 5 foto berturut-turut -> semua tersimpan lengkap
        for ($count = 1; $count <= 5; $count++) {
            $batch = [];
            for ($i = 1; $i <= $count; $i++) {
                $batch[] = $i % 2 === 0
                    ? $this->validJpeg("batch{$count}-foto{$i}.jpg")
                    : $this->validPng("batch{$count}-foto{$i}.png");
            }

            $res = $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
                'description' => "Pengiriman dengan {$count} foto bukti.",
                'photos' => $batch,
            ]);

            $res->assertCreated()->assertJsonPath('photos_count', $count);
            $savedReport = FeedbackReport::with('photos')->findOrFail($res->json('report_id'));
            $this->assertCount($count, $savedReport->photos);
        }

        // 2. Uji 4 foto berukuran besar mendekati 5 MB (~4,8 MB per foto, total ~19,2 MB)
        $pngBase = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $near5MbBytes = $pngBase . str_repeat("\0", 4800000);
        $largeBatch = [
            UploadedFile::fake()->createWithContent('besar1.png', $near5MbBytes),
            UploadedFile::fake()->createWithContent('besar2.png', $near5MbBytes),
            UploadedFile::fake()->createWithContent('besar3.png', $near5MbBytes),
            UploadedFile::fake()->createWithContent('besar4.png', $near5MbBytes),
        ];

        $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Pengiriman 4 foto berukuran mendekati 5 MB.',
            'photos' => $largeBatch,
        ])->assertCreated()->assertJsonPath('photos_count', 4);

        // 3. Simulasi PHP UPLOAD_ERR_INI_SIZE pada photos.1 -> pesan ramah Bahasa Indonesia (bukan "The photos.1 failed to upload.")
        $tmpPath = tempnam(sys_get_temp_dir(), 'cs_err_');
        file_put_contents($tmpPath, 'dummy');
        $failedSecondPhoto = new UploadedFile($tmpPath, 'foto-besar.png', 'image/png', UPLOAD_ERR_INI_SIZE, true);

        $errRes = $this->actingAs($dosen)->postJson(route('feedback-reports.store'), [
            'description' => 'Uji error upload PHP pada foto kedua.',
            'photos' => [$this->validPng('ok1.png'), $failedSecondPhoto],
        ]);

        @unlink($tmpPath);

        $errRes->assertStatus(422)
            ->assertJsonValidationErrors('photos.1');

        $msg = (string) ($errRes->json('errors')['photos.1'][0] ?? '');
        $this->assertStringContainsString('Foto ke-2 melebihi batas ukuran unggah server', $msg);
        $this->assertStringNotContainsString('The photos.1 failed to upload.', $msg);
    }
}
