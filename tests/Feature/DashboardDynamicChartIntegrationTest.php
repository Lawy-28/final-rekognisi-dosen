<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\Publikasi;
use App\Models\User;
use App\Services\DashboardRekognisiChartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardDynamicChartIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithDosen(string $role, string $email, string $nama, string $nip, string $prodi = 'Teknik Informatika'): array
    {
        $user = User::factory()->create([
            'email' => $email,
        ]);
        $user->role = $role;
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'nip' => $nip,
            'prodi' => $prodi,
            'fakultas' => 'Fakultas Teknologi Informasi',
        ]);

        return [$user, $dosen];
    }

    private function createDynamicCategory(string $slug, string $name, bool $active = true, bool $archived = false, string $color = '#D97706'): FormDefinition
    {
        $def = new FormDefinition([
            'slug' => $slug,
            'name' => $name,
            'category' => $slug,
            'accent_color' => $color,
            'sort_order' => 101,
        ]);
        $def->is_system = false;
        $def->is_active = $active;
        $def->archived_at = $archived ? now() : null;
        $def->save();

        return $def;
    }

    private function createDynamicSubmission(FormDefinition $def, Dosen $dosen, User $creator, ?int $eventYear, string $status = DynamicRekognisiSubmission::STATUS_DISETUJUI): DynamicRekognisiSubmission
    {
        $sub = new DynamicRekognisiSubmission([
            'nama_dosen' => $dosen->nama_lengkap,
            'event_year' => $eventYear,
        ]);
        $sub->form_definition_id = $def->id;
        $sub->dosen_id = $dosen->id;
        $sub->created_by = $creator->id;
        $sub->status = $status;
        $sub->save();

        return $sub;
    }

    public function test_active_dynamic_category_integrates_into_dashboard_chart_with_role_scoping_and_deduplication(): void
    {
        [$admin] = $this->createUserWithDosen('admin', 'admin.dynchart@yarsi.ac.id', 'Admin FTI', '198001012010011001');
        [$tendik] = $this->createUserWithDosen('tendik', 'tendik.dynchart@yarsi.ac.id', 'Tendik FTI', '198101012010011002');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.dynchart@yarsi.ac.id', 'Dr. PJ', '198201012010011003', 'Teknik Informatika');
        [$binaanUser, $binaanDosen] = $this->createUserWithDosen('dosen', 'binaan.dynchart@yarsi.ac.id', 'Dr. Binaan', '198301012010011004', 'Teknik Informatika');
        [$otherUser, $otherDosen] = $this->createUserWithDosen('dosen', 'other.dynchart@yarsi.ac.id', 'Dr. Lain', '198401012010011005', 'Perpustakaan dan Sains Informasi');

        $activeCat = $this->createDynamicCategory('reviewer-jurnal', 'Reviewer Jurnal', true, false, '#D97706');
        $archivedCat = $this->createDynamicCategory('arsip-lama', 'Kategori Arsip', true, false, '#991B1B');
        $inactiveCat = $this->createDynamicCategory('nonaktif-uji', 'Kategori Nonaktif', true, false, '#475569');

        // 1. PJ's own submission (2025, Draft)
        $this->createDynamicSubmission($activeCat, $pjDosen, $pjUser, 2025, DynamicRekognisiSubmission::STATUS_DRAFT);

        // 2. Binaan's submission (2025, Disetujui) + PJ also added as collaborator (must NOT double-count!)
        $binaanSub = $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $collabPj = new DynamicRekognisiCollaborator();
        $collabPj->submission_id = $binaanSub->id;
        $collabPj->user_id = $pjUser->id;
        $collabPj->dosen_id = $pjDosen->id;
        $collabPj->added_by = $binaanUser->id;
        $collabPj->save();

        // 3. Other dosen's submission (2026, Diajukan) + binaan added as collaborator
        $otherSub = $this->createDynamicSubmission($activeCat, $otherDosen, $otherUser, 2026, DynamicRekognisiSubmission::STATUS_DIAJUKAN);
        $collabBinaan = new DynamicRekognisiCollaborator();
        $collabBinaan->submission_id = $otherSub->id;
        $collabBinaan->user_id = $binaanUser->id;
        $collabBinaan->dosen_id = $binaanDosen->id;
        $collabBinaan->added_by = $otherUser->id;
        $collabBinaan->save();

        // 4. Submission without event_year (NULL) — must NOT be counted
        $this->createDynamicSubmission($activeCat, $pjDosen, $pjUser, null, DynamicRekognisiSubmission::STATUS_DISETUJUI);

        // 5. Soft-deleted submission — must NOT be counted
        $deletedSub = $this->createDynamicSubmission($activeCat, $pjDosen, $pjUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $deletedSub->delete();

        // 6. Historical submissions in categories that are subsequently archived / deactivated — must NOT appear in active chart series
        $this->createDynamicSubmission($archivedCat, $pjDosen, $pjUser, 2025);
        $this->createDynamicSubmission($inactiveCat, $pjDosen, $pjUser, 2025);
        $archivedCat->archive();
        $inactiveCat->is_active = false;
        $inactiveCat->save();

        // 7. Legacy record to verify 10 Legacy categories remain unaffected
        Publikasi::create([
            'dosen_id' => $pjDosen->id,
            'nama_dosen' => $pjDosen->nama_lengkap,
            'judul' => 'Publikasi Legacy Tetap Utuh',
            'jenis' => 'Jurnal',
            'kontributor' => 'Penulis Pertama',
            'penerbit' => 'YARSI Press',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // Verify Admin FTI & Tendik see all 3 valid submissions (2 in 2025, 1 in 2026) and only the 1 active category
        foreach ([$admin, $tendik] as $globalUser) {
            $series = DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($globalUser);
            $this->assertCount(1, $series);
            $this->assertSame('reviewer-jurnal', $series[0]['slug']);
            $this->assertSame('Reviewer Jurnal', $series[0]['name']);
            $this->assertSame('#D97706', $series[0]['color']);
            $this->assertSame([2025 => 2, 2026 => 1], $series[0]['byYear']);
        }

        // Verify PJ sees own (2025) + binaan (2025, deduplicated!) + otherSub where binaan is collaborator (2026) = 2 in 2025, 1 in 2026
        $pjSeries = DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($pjUser);
        $this->assertCount(1, $pjSeries);
        $this->assertSame([2025 => 2, 2026 => 1], $pjSeries[0]['byYear']);

        // Verify Binaan sees own (2025) + otherSub where binaan is collaborator (2026), NOT PJ's own (2025)
        $binaanSeries = DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($binaanUser);
        $this->assertCount(1, $binaanSeries);
        $this->assertSame([2025 => 1, 2026 => 1], $binaanSeries[0]['byYear']);

        // Verify Other Dosen sees ONLY own (2026)
        $otherSeries = DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($otherUser);
        $this->assertCount(1, $otherSeries);
        $this->assertSame([2026 => 1], $otherSeries[0]['byYear']);

        // Verify Legacy 10-category service remains 100% untouched
        $legacyByYear = DashboardRekognisiChartService::getAllByYearForUser($admin);
        $this->assertCount(10, $legacyByYear);
        $this->assertSame([2025 => 1], $legacyByYear['publikasiByYear']);

        // Verify Dashboard HTTP view renders the dynamic category in chart & legend (index 10)
        $response = $this->actingAs($admin)->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('Reviewer Jurnal');
        $response->assertSee('id="legend-btn-10"', false);
        $response->assertDontSee('Kategori Arsip');
        $response->assertDontSee('Kategori Nonaktif');
    }

    public function test_dynamic_category_stat_cards_integrate_with_role_scoping_null_year_empty_category_and_legacy_parity(): void
    {
        [$admin] = $this->createUserWithDosen('admin', 'admin.dyncard@yarsi.ac.id', 'Admin FTI', '198001012010012001');
        [$tendik] = $this->createUserWithDosen('tendik', 'tendik.dyncard@yarsi.ac.id', 'Tendik FTI', '198101012010012002');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.dyncard@yarsi.ac.id', 'Dr. PJ Card', '198201012010012003', 'Teknik Informatika');
        [$binaanUser, $binaanDosen] = $this->createUserWithDosen('dosen', 'binaan.dyncard@yarsi.ac.id', 'Dr. Binaan Card', '198301012010012004', 'Teknik Informatika');
        [$otherUser, $otherDosen] = $this->createUserWithDosen('dosen', 'other.dyncard@yarsi.ac.id', 'Dr. Lain Card', '198401012010012005', 'Perpustakaan dan Sains Informasi');

        $activeCat = $this->createDynamicCategory('lomba-karya', 'Lomba Karya <script>alert(1)</script>', true, false, '#006A71');
        $emptyCat = $this->createDynamicCategory('mentor-kosong', 'Mentor Kosong', true, false, '#006A71');
        $archivedCat = $this->createDynamicCategory('arsip-card', 'Arsip Card', true, false, '#991B1B');
        $inactiveCat = $this->createDynamicCategory('nonaktif-card', 'Nonaktif Card', true, false, '#475569');

        // 1. Disetujui milik binaan (tanpa event_year -> tetap harus dihitung!) + binaan juga dijadikan kolaborator (tidak boleh dobel!)
        $subNullYear = $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, null, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $selfCollab = new DynamicRekognisiCollaborator();
        $selfCollab->submission_id = $subNullYear->id;
        $selfCollab->user_id = $binaanUser->id;
        $selfCollab->dosen_id = $binaanDosen->id;
        $selfCollab->added_by = $binaanUser->id;
        $selfCollab->save();

        // 2. Disetujui milik otherDosen (2025) + binaan sebagai kolaborator
        $otherApproved = $this->createDynamicSubmission($activeCat, $otherDosen, $otherUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $collabBinaan = new DynamicRekognisiCollaborator();
        $collabBinaan->submission_id = $otherApproved->id;
        $collabBinaan->user_id = $binaanUser->id;
        $collabBinaan->dosen_id = $binaanDosen->id;
        $collabBinaan->added_by = $otherUser->id;
        $collabBinaan->save();

        // 3. Ditolak milik pjDosen (2025)
        $this->createDynamicSubmission($activeCat, $pjDosen, $pjUser, 2025, DynamicRekognisiSubmission::STATUS_DITOLAK);

        // 4. Draft milik admin/pj (tidak boleh masuk Disetujui maupun Ditolak)
        $this->createDynamicSubmission($activeCat, $pjDosen, $pjUser, 2025, DynamicRekognisiSubmission::STATUS_DRAFT);

        // 5. Soft-deleted Disetujui (tidak boleh dihitung)
        $deletedApproved = $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $deletedApproved->delete();

        // 6. Arsip & nonaktif
        $this->createDynamicSubmission($archivedCat, $pjDosen, $pjUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $this->createDynamicSubmission($inactiveCat, $pjDosen, $pjUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $archivedCat->archive();
        $inactiveCat->is_active = false;
        $inactiveCat->save();

        // Admin & Tendik: global -> activeCat (Disetujui=2, Ditolak=1), emptyCat (Disetujui=0, Ditolak=0)
        foreach ([$admin, $tendik] as $globalUser) {
            $cards = DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($globalUser);
            $this->assertCount(2, $cards);
            $bySlug = collect($cards)->keyBy('slug');

            $this->assertSame(2, $bySlug['lomba-karya']['count']);
            $this->assertSame(1, $bySlug['lomba-karya']['rejected_count']);
            $this->assertSame('dynamic_lomba-karya', $bySlug['lomba-karya']['key']);
            $this->assertSame(route('dynamic-rekognisi.index', ['slug' => 'lomba-karya']), $bySlug['lomba-karya']['href']);

            $this->assertSame(0, $bySlug['mentor-kosong']['count']);
            $this->assertSame(0, $bySlug['mentor-kosong']['rejected_count']);
            $this->assertFalse($bySlug->has('arsip-card'));
            $this->assertFalse($bySlug->has('nonaktif-card'));
        }

        // PJ (TI): melihat binaan (Disetujui=1 null year) + otherApproved via binaan collab (Disetujui=1) + own Ditolak=1
        $pjCards = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($pjUser))->keyBy('slug');
        $this->assertSame(2, $pjCards['lomba-karya']['count']);
        $this->assertSame(1, $pjCards['lomba-karya']['rejected_count']);

        // Dosen binaan: melihat own null-year (deduplicated=1) + otherApproved collab (1) = 2 Disetujui, 0 Ditolak
        $binaanCards = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($binaanUser))->keyBy('slug');
        $this->assertSame(2, $binaanCards['lomba-karya']['count']);
        $this->assertSame(0, $binaanCards['lomba-karya']['rejected_count']);

        // Other dosen: hanya own Disetujui = 1, Ditolak = 0
        $otherCards = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($otherUser))->keyBy('slug');
        $this->assertSame(1, $otherCards['lomba-karya']['count']);
        $this->assertSame(0, $otherCards['lomba-karya']['rejected_count']);

        // Render Dashboard HTML: kartu Dynamic tampil, XSS di-escape, Legacy kartu tetap ada, arsip/nonaktif tidak tampil
        $res = $this->actingAs($admin)->get(route('home'));
        $res->assertOk();
        $res->assertSee('Lomba Karya &lt;script&gt;alert(1)&lt;/script&gt; Disetujui', false);
        $res->assertDontSee('<script>alert(1)</script>', false);
        $res->assertSee('Mentor Kosong Disetujui');
        $res->assertSee('Rekognisi Dosen Disetujui');
        $res->assertSee('Anggota Profesi Disetujui');
        $res->assertSee("isCardVisible('dynamic_lomba-karya')", false);
        $res->assertSee("isCardVisible('dynamic_mentor-kosong')", false);
        $res->assertDontSee('Arsip Card');
        $res->assertDontSee('Nonaktif Card');
    }

    public function test_dynamic_category_chart_and_card_colors_are_deterministic_distinct_and_preserve_legacy_colors(): void
    {
        [$admin] = $this->createUserWithDosen('admin', 'admin.dyncolor@yarsi.ac.id', 'Admin FTI', '198001012010013001');

        // 1. Dua kategori memakai default lama #006A71 (tabrakan Anggota Profesi), 1 kategori memakai accent valid unik, 1 kategori bertabrakan dengan accent unik tersebut
        $catDefaultA = $this->createDynamicCategory('kompetisi-nasional', 'Kompetisi Nasional', true, false, '#006A71');
        $catDefaultB = $this->createDynamicCategory('juri-hackathon', 'Juri Hackathon', true, false, '#006A71');
        $catCustomUnique = $this->createDynamicCategory('narasumber-khusus', 'Narasumber Khusus', true, false, '#1D4ED8');
        $catCustomCollide = $this->createDynamicCategory('editor-khusus', 'Editor Khusus', true, false, '#1D4ED8');

        $legacyColorsUpper = array_map('strtoupper', DashboardRekognisiChartService::LEGACY_CATEGORY_COLORS);

        $seriesBefore = collect(DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($admin))->keyBy('slug');
        $cardsBefore = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($admin))->keyBy('slug');

        // Fallback tidak boleh #006A71 dan tidak boleh sama dengan 10 warna Legacy
        foreach ($seriesBefore as $slug => $item) {
            $hex = strtoupper($item['color']);
            $this->assertNotSame('#006A71', $hex);
            $this->assertNotContains($hex, $legacyColorsUpper);
            // Konsistensi warna grafik === warna kartu
            $this->assertSame($hex, strtoupper($cardsBefore[$slug]['color']));
        }

        // Accent valid & unik (#1D4ED8) dipertahankan pada kategori pertama; kategori kedua yang bertabrakan mendapat warna alternatif berbeda
        $this->assertSame('#1D4ED8', strtoupper($seriesBefore['narasumber-khusus']['color']));
        $this->assertNotSame('#1D4ED8', strtoupper($seriesBefore['editor-khusus']['color']));

        // Keempat kategori memperoleh 4 warna yang seluruhnya berbeda
        $allColorsBefore = $seriesBefore->pluck('color')->map(fn ($c) => strtoupper($c))->values()->all();
        $this->assertCount(4, array_unique($allColorsBefore));

        // Stabilitas saat reload
        $seriesReload = collect(DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($admin))->keyBy('slug');
        foreach ($seriesBefore as $slug => $item) {
            $this->assertSame($item['color'], $seriesReload[$slug]['color']);
        }

        // Stabilitas saat sort_order dibalik
        $catDefaultA->sort_order = 500;
        $catDefaultA->save();
        $catDefaultB->sort_order = 1;
        $catDefaultB->save();
        $seriesReordered = collect(DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($admin))->keyBy('slug');
        foreach ($seriesBefore as $slug => $item) {
            $this->assertSame($item['color'], $seriesReordered[$slug]['color']);
        }

        // Penambahan kategori baru TIDAK mengubah warna kategori lama
        $this->createDynamicCategory('kategori-baru-extra', 'Kategori Baru Extra', true, false, '#006A71');
        $seriesAfterAdd = collect(DashboardRekognisiChartService::getDynamicCategoriesByYearForUser($admin))->keyBy('slug');
        foreach ($seriesBefore as $slug => $item) {
            $this->assertSame($item['color'], $seriesAfterAdd[$slug]['color']);
        }
        $this->assertCount(5, array_unique($seriesAfterAdd->pluck('color')->map(fn ($c) => strtoupper($c))->values()->all()));

        // Render Dashboard HTML: 10 warna Legacy tetap identik & warna Dynamic konsisten antara grafik (rgba), legenda, dan kartu
        $res = $this->actingAs($admin)->get(route('home'));
        $res->assertOk();
        $html = $res->getContent();
        foreach (DashboardRekognisiChartService::LEGACY_CATEGORY_COLORS as $legacyHex) {
            $this->assertStringContainsString($legacyHex, $html);
        }
        $this->assertStringContainsString(strtoupper($seriesAfterAdd['kompetisi-nasional']['color']), $html);
    }

    public function test_rejected_widget_integrates_legacy_and_dynamic_with_accurate_percent_badge_role_scope_and_xss_safety(): void
    {
        [$admin] = $this->createUserWithDosen('admin', 'admin.rej@yarsi.ac.id', 'Admin FTI', '198001012010014001');
        [$tendik] = $this->createUserWithDosen('tendik', 'tendik.rej@yarsi.ac.id', 'Tendik FTI', '198101012010014002');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.rej@yarsi.ac.id', 'Dr. PJ Rej', '198201012010014003', 'Teknik Informatika');
        [$binaanUser, $binaanDosen] = $this->createUserWithDosen('dosen', 'binaan.rej@yarsi.ac.id', 'Dr. Binaan Rej', '198301012010014004', 'Teknik Informatika');
        [$otherUser, $otherDosen] = $this->createUserWithDosen('dosen', 'other.rej@yarsi.ac.id', 'Dr. Lain Rej', '198401012010014005', 'Perpustakaan dan Sains Informasi');

        $activeCat = $this->createDynamicCategory('lomba-ditolak', 'Lomba <b>Ditolak</b>', true, false, '#006A71');
        $emptyCat = $this->createDynamicCategory('kategori-kosong-rej', 'Kategori Kosong Rej', true, false, '#006A71');
        $archivedCat = $this->createDynamicCategory('arsip-rej', 'Arsip Rej', true, false, '#991B1B');
        $inactiveCat = $this->createDynamicCategory('nonaktif-rej', 'Nonaktif Rej', true, false, '#475569');

        // 1 Legacy Publikasi Ditolak (milik binaan)
        Publikasi::create([
            'dosen_id' => $binaanDosen->id,
            'nama_dosen' => $binaanDosen->nama_lengkap,
            'judul' => 'Publikasi Ditolak Legacy',
            'jenis' => 'Jurnal',
            'kontributor' => 'Penulis Pertama',
            'penerbit' => 'YARSI Press',
            'tahun' => 2025,
            'status' => 'Ditolak',
        ]);

        // 4 Dynamic submissions di activeCat untuk binaan: 1 Draft, 1 Diajukan, 1 Disetujui, 1 Ditolak (tanpa event_year!)
        // + binaan sebagai kolaborator pada submission Ditolak miliknya sendiri (tidak boleh dobel!)
        $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DRAFT);
        $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DIAJUKAN);
        $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DISETUJUI);
        $binaanRejected = $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, null, DynamicRekognisiSubmission::STATUS_DITOLAK);
        $selfCollab = new DynamicRekognisiCollaborator();
        $selfCollab->submission_id = $binaanRejected->id;
        $selfCollab->user_id = $binaanUser->id;
        $selfCollab->dosen_id = $binaanDosen->id;
        $selfCollab->added_by = $binaanUser->id;
        $selfCollab->save();

        // 1 Dynamic Ditolak milik otherDosen (2025)
        $this->createDynamicSubmission($activeCat, $otherDosen, $otherUser, 2025, DynamicRekognisiSubmission::STATUS_DITOLAK);

        // 1 Dynamic Ditolak soft-deleted (tidak boleh dihitung)
        $deletedRej = $this->createDynamicSubmission($activeCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DITOLAK);
        $deletedRej->delete();

        // Arsip & nonaktif (tidak boleh muncul)
        $this->createDynamicSubmission($archivedCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DITOLAK);
        $this->createDynamicSubmission($inactiveCat, $binaanDosen, $binaanUser, 2025, DynamicRekognisiSubmission::STATUS_DITOLAK);
        $archivedCat->archive();
        $inactiveCat->is_active = false;
        $inactiveCat->save();

        // Admin & Tendik: global -> activeCat total_count=5, rejected_count=2, rejected_percent=40.0; emptyCat total=0, rejected=0, percent=0.0
        foreach ([$admin, $tendik] as $globalUser) {
            $cards = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($globalUser))->keyBy('slug');
            $this->assertSame(5, $cards['lomba-ditolak']['total_count']);
            $this->assertSame(2, $cards['lomba-ditolak']['rejected_count']);
            $this->assertEqualsWithDelta(40.0, $cards['lomba-ditolak']['rejected_percent'], 0.01);

            $this->assertSame(0, $cards['kategori-kosong-rej']['total_count']);
            $this->assertSame(0, $cards['kategori-kosong-rej']['rejected_count']);
            $this->assertEqualsWithDelta(0.0, $cards['kategori-kosong-rej']['rejected_percent'], 0.01);
        }

        // Dosen binaan: total_count=4 (dedup!), rejected_count=1, rejected_percent=25.0
        $binaanCards = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($binaanUser))->keyBy('slug');
        $this->assertSame(4, $binaanCards['lomba-ditolak']['total_count']);
        $this->assertSame(1, $binaanCards['lomba-ditolak']['rejected_count']);
        $this->assertEqualsWithDelta(25.0, $binaanCards['lomba-ditolak']['rejected_percent'], 0.01);

        // PJ (TI): melihat binaan (4 total, 1 ditolak), tidak melihat otherDosen (prodi lain)
        $pjCards = collect(DashboardRekognisiChartService::getDynamicCategoryCardStatsForUser($pjUser))->keyBy('slug');
        $this->assertSame(4, $pjCards['lomba-ditolak']['total_count']);
        $this->assertSame(1, $pjCards['lomba-ditolak']['rejected_count']);
        $this->assertEqualsWithDelta(25.0, $pjCards['lomba-ditolak']['rejected_percent'], 0.01);

        // Render HTML Admin: total badge = 1 (Legacy Publikasi) + 2 (Dynamic) = 3; XSS escaped; link benar; arsip/nonaktif absen
        $resAdmin = $this->actingAs($admin)->get(route('home'));
        $resAdmin->assertOk();
        $html = $resAdmin->getContent();
        $resAdmin->assertSee('data-rejected-category-key="dynamic_lomba-ditolak"', false);
        $resAdmin->assertSee('data-rejected-category-key="dynamic_kategori-kosong-rej"', false);
        $resAdmin->assertSee('Lomba &lt;b&gt;Ditolak&lt;/b&gt;', false);
        $resAdmin->assertDontSee('Lomba <b>Ditolak</b>', false);
        $resAdmin->assertSee('href="' . route('dynamic-rekognisi.index', ['slug' => 'lomba-ditolak']) . '"', false);
        $resAdmin->assertDontSee('Arsip Rej');
        $resAdmin->assertDontSee('Nonaktif Rej');
        $resAdmin->assertSee('width: 40%', false);
        // Badge total = 3 pada kedua lokasi (header widget & tombol tampilkan kembali)
        $this->assertGreaterThanOrEqual(2, preg_match_all('/<span\b[^>]*>\s*3\s*<\/span>/s', $html));
    }

    public function test_rejected_widget_pagination_scales_dynamically_for_10_11_15_and_16_categories(): void
    {
        [$admin] = $this->createUserWithDosen('admin', 'admin.rejpage@yarsi.ac.id', 'Admin FTI', '198001012010015001');
        $normalizeWs = fn (string $content): string => preg_replace('/\s+/', ' ', $content) ?? $content;

        // 0 kategori Dynamic -> 10 kategori Legacy, 2 halaman
        $res10 = $this->actingAs($admin)->get(route('home'));
        $res10->assertOk();
        $html10 = $normalizeWs($res10->getContent());
        $this->assertStringContainsString('Menampilkan 1–5 dari 10', $html10);
        $res10->assertSee('>1/2<', false);
        $res10->assertSee('if (ditolakPage < 1) ditolakPage++', false);

        // +1 kategori Dynamic -> 11 kategori, 3 halaman
        $this->createDynamicCategory('dyn-page-1', 'Dyn Page 1', true, false, '#006A71');
        $res11 = $this->actingAs($admin)->get(route('home'));
        $res11->assertOk();
        $html11 = $normalizeWs($res11->getContent());
        $this->assertStringContainsString('Menampilkan 1–5 dari 11', $html11);
        $res11->assertSee('>1/3<', false);
        $res11->assertSee('if (ditolakPage < 2) ditolakPage++', false);
        $res11->assertSee('data-rejected-category-key="dynamic_dyn-page-1"', false);

        // +4 lagi -> 15 kategori, tetap 3 halaman
        for ($i = 2; $i <= 5; $i++) {
            $this->createDynamicCategory("dyn-page-{$i}", "Dyn Page {$i}", true, false, '#006A71');
        }
        $res15 = $this->actingAs($admin)->get(route('home'));
        $res15->assertOk();
        $html15 = $normalizeWs($res15->getContent());
        $this->assertStringContainsString('Menampilkan 1–5 dari 15', $html15);
        $res15->assertSee('>1/3<', false);
        $res15->assertSee('if (ditolakPage < 2) ditolakPage++', false);

        // +1 lagi -> 16 kategori, 4 halaman
        $this->createDynamicCategory('dyn-page-6', 'Dyn Page 6', true, false, '#006A71');
        $res16 = $this->actingAs($admin)->get(route('home'));
        $res16->assertOk();
        $html16 = $normalizeWs($res16->getContent());
        $this->assertStringContainsString('Menampilkan 1–5 dari 16', $html16);
        $res16->assertSee('>1/4<', false);
        $res16->assertSee('if (ditolakPage < 3) ditolakPage++', false);
        $res16->assertSee('data-rejected-category-key="dynamic_dyn-page-6"', false);
    }
}
