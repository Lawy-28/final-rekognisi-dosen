<?php

namespace Tests\Feature;

use App\Exports\RekognisiDosenExport;
use App\Models\Dosen;
use App\Models\DynamicRekognisiCollaborator;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Publikasi;
use App\Models\Rekognisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicRekognitionHubIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithDosen(
        string $role,
        string $email,
        string $nama,
        string $nip,
        string $prodi = 'Teknik Informatika',
        bool $canSuperAdmin = false
    ): array {
        $user = User::factory()->create(['email' => $email]);
        $user->role = $role;
        $user->can_access_super_admin = $canSuperAdmin;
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

    private function createDynamicCategory(string $slug, string $name): FormDefinition
    {
        $def = new FormDefinition([
            'slug' => $slug,
            'name' => $name,
            'category' => $slug,
            'description' => 'Deskripsi ' . $name,
            'accent_color' => '#006A71',
            'sort_order' => 101,
            'show_in_dropdown' => true,
        ]);
        $def->is_system = false;
        $def->is_active = true;
        $def->save();

        return $def;
    }

    private function createDynamicSubmission(
        FormDefinition $def,
        Dosen $dosen,
        User $creator,
        ?int $eventYear,
        string $status = DynamicRekognisiSubmission::STATUS_DISETUJUI,
        string $summary = 'Pengajuan Dinamis Uji'
    ): DynamicRekognisiSubmission {
        $sub = new DynamicRekognisiSubmission([
            'nama_dosen' => $dosen->nama_lengkap,
            'event_year' => $eventYear,
            'summary_title' => $summary,
        ]);
        $sub->form_definition_id = $def->id;
        $sub->dosen_id = $dosen->id;
        $sub->created_by = $creator->id;
        $sub->status = $status;
        $sub->save();

        return $sub;
    }

    public function test_hub_integrates_dynamic_and_legacy_with_role_scoping_deduplication_and_filters(): void
    {
        [$adminUser] = $this->createUserWithDosen('admin', 'admin.hub62@yarsi.ac.id', 'Admin FTI', '198001012010011061', 'Teknik Informatika', true);
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.hub62@yarsi.ac.id', 'Tendik FTI', '198101012010011062');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.hub62@yarsi.ac.id', 'Dr. PJ TI', '198201012010011063', 'Teknik Informatika');
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosena.hub62@yarsi.ac.id', 'Dr. Dosen A', '198301012010011064', 'Teknik Informatika');
        [$dosenBUser, $dosenB] = $this->createUserWithDosen('dosen', 'dosenb.hub62@yarsi.ac.id', 'Dr. Dosen B', '198401012010011065', 'Perpustakaan dan Sains Informasi');

        $lombaCat = $this->createDynamicCategory('lomba-nasional', 'Lomba');
        $archivedCat = $this->createDynamicCategory('arsip-hub', 'Arsip Hub');

        // 1. Legacy Publikasi by Dosen A (2025)
        Publikasi::create([
            'dosen_id' => $dosenA->id,
            'nama_dosen' => $dosenA->nama_lengkap,
            'judul' => 'Publikasi Legacy Hub',
            'jenis' => 'Jurnal',
            'kontributor' => 'Penulis 1',
            'penerbit' => 'YARSI Press',
            'tahun' => 2025,
            'status' => 'Disetujui',
        ]);

        // 2. Dynamic submission by Dosen A (2026, Disetujui) + Dosen A also collaborator (must NOT duplicate)
        $subA = $this->createDynamicSubmission($lombaCat, $dosenA, $dosenAUser, 2026, DynamicRekognisiSubmission::STATUS_DISETUJUI, 'Juara 1 Lomba AI');
        $selfCollab = new DynamicRekognisiCollaborator();
        $selfCollab->submission_id = $subA->id;
        $selfCollab->user_id = $dosenAUser->id;
        $selfCollab->dosen_id = $dosenA->id;
        $selfCollab->added_by = $dosenAUser->id;
        $selfCollab->save();

        // 3. Dynamic submission by Dosen B (NULL event_year, Draft) + PJ added as collaborator
        $subB = $this->createDynamicSubmission($lombaCat, $dosenB, $dosenBUser, null, DynamicRekognisiSubmission::STATUS_DRAFT, 'Lomba Tanpa Tahun');
        $pjCollab = new DynamicRekognisiCollaborator();
        $pjCollab->submission_id = $subB->id;
        $pjCollab->user_id = $pjUser->id;
        $pjCollab->dosen_id = $pjDosen->id;
        $pjCollab->added_by = $dosenBUser->id;
        $pjCollab->save();

        // 4. Archived category submission — must NOT appear in active Hub
        $this->createDynamicSubmission($archivedCat, $dosenA, $dosenAUser, 2026, DynamicRekognisiSubmission::STATUS_DISETUJUI, 'Data Arsip');
        $archivedCat->archive();

        // Verify Hub HTML page for Admin FTI shows both Legacy and Dynamic + dynamic option in filter
        $hubResp = $this->actingAs($adminUser)->get(route('rekognisi.dosen.hub'));
        $hubResp->assertStatus(200);
        $hubResp->assertSee('Lomba');
        $hubResp->assertSee('Publikasi');
        $hubResp->assertSee('option value="Lomba" data-has-level="0"', false);
        $hubResp->assertDontSee('Arsip Hub');
        // Verify safe AJAX DOM rendering (no raw template literal XSS)
        $hubResp->assertDontSee('${data[i].nama_dosen', false);

        // Verify AJAX search for Admin FTI & Tendik returns 3 total rows (1 Legacy + 2 Dynamic), no duplicates
        foreach ([$adminUser, $tendikUser] as $globalUser) {
            $json = $this->actingAs($globalUser)->getJson(route('search.rekognisi.hub'))->assertStatus(200)->json();
            $this->assertCount(3, $json);
        }

        // Verify filter by Dynamic category name ('Lomba')
        $filteredByJenis = $this->actingAs($adminUser)
            ->getJson(route('search.rekognisi.hub', ['jenis' => 'Lomba']))
            ->assertStatus(200)
            ->json();
        $this->assertCount(2, $filteredByJenis);
        $this->assertSame('dynamic', $filteredByJenis[0]['source']);
        $this->assertSame('DELETE', $filteredByJenis[0]['delete_method']);

        // Verify filter by year=2026 returns ONLY subA (NULL event_year subB is NOT fabricated as 2026)
        $filteredByYear = $this->actingAs($adminUser)
            ->getJson(route('search.rekognisi.hub', ['jenis' => 'Lomba', 'tahun' => '2026']))
            ->assertStatus(200)
            ->json();
        $this->assertCount(1, $filteredByYear);
        $this->assertSame($subA->id, $filteredByYear[0]['id']);
        $this->assertSame(2026, $filteredByYear[0]['tahun']);
        $this->assertSame('-', $filteredByYear[0]['tingkat']);

        // Verify filter by status=Draft returns ONLY subB with tahun = null
        $filteredByStatus = $this->actingAs($adminUser)
            ->getJson(route('search.rekognisi.hub', ['jenis' => 'Lomba', 'status' => 'Draft']))
            ->assertStatus(200)
            ->json();
        $this->assertCount(1, $filteredByStatus);
        $this->assertSame($subB->id, $filteredByStatus[0]['id']);
        $this->assertNull($filteredByStatus[0]['tahun']);

        // Verify keyword search on Dynamic summary_title
        $searchRes = $this->actingAs($adminUser)
            ->getJson(route('search.rekognisi.hub', ['keyword' => 'Juara 1 Lomba AI']))
            ->assertStatus(200)
            ->json();
        $this->assertCount(1, $searchRes);
        $this->assertSame($subA->id, $searchRes[0]['id']);

        // Verify Dosen A sees own Legacy + own Dynamic (2 items, NOT subB, NOT duplicated)
        $dosenAJson = $this->actingAs($dosenAUser)->getJson(route('search.rekognisi.hub'))->assertStatus(200)->json();
        $this->assertCount(2, $dosenAJson);

        // Verify Dosen B sees ONLY own subB (1 item)
        $dosenBJson = $this->actingAs($dosenBUser)->getJson(route('search.rekognisi.hub'))->assertStatus(200)->json();
        $this->assertCount(1, $dosenBJson);
        $this->assertSame($subB->id, $dosenBJson[0]['id']);

        // Verify PJ sees Dosen A's Legacy + Dosen A's Dynamic (same prodi) + subB (collaborator) = 3 items
        $pjJson = $this->actingAs($pjUser)->getJson(route('search.rekognisi.hub'))->assertStatus(200)->json();
        $this->assertCount(3, $pjJson);

        // Verify Super Admin mode is isolated (redirected to super-admin.dashboard)
        $this->actingAs($adminUser)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('rekognisi.dosen.hub'))
            ->assertRedirect(route('super-admin.dashboard'));
    }

    public function test_hub_delete_dynamic_supports_json_and_blocks_unauthorized_and_export_includes_tendik_and_sanitizes(): void
    {
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.exp62@yarsi.ac.id', 'Tendik FTI', '198101012010011072');
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosena.exp62@yarsi.ac.id', '=cmd|\' /C calc\'!A0', '198301012010011074');
        [$dosenBUser] = $this->createUserWithDosen('dosen', 'dosenb.exp62@yarsi.ac.id', 'Dr. Lain', '198401012010011075');

        $xssCat = $this->createDynamicCategory('lomba-xss', '<script>alert(1)</script>');
        $sub = $this->createDynamicSubmission($xssCat, $dosenA, $dosenAUser, null, DynamicRekognisiSubmission::STATUS_DRAFT, 'Uji XSS & Export');

        // 1. Blade HTML escapes XSS category name & dosen name
        $htmlResp = $this->actingAs($tendikUser)->get(route('rekognisi.dosen.hub'));
        $htmlResp->assertStatus(200);
        $htmlResp->assertDontSee('<script>alert(1)</script>', false);
        $htmlResp->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        // 2. Consolidated export (RekognisiDosenExport) works for Tendik, includes Dynamic, maps NULL year as '-', and neutralizes formula injection
        $this->actingAs($tendikUser);
        $export = new RekognisiDosenExport();
        $collection = $export->collection();
        $this->assertCount(1, $collection);

        $mapped = $export->map($collection->first());
        $this->assertSame("'=cmd|' /C calc'!A0", $mapped[0]);
        $this->assertSame('<script>alert(1)</script>', $mapped[1]);
        $this->assertSame('-', $mapped[2]);
        $this->assertSame('Draft', $mapped[3]);

        // 3. Unauthorized user (Dosen B) cannot DELETE Dosen A's submission via AJAX JSON
        $this->actingAs($dosenBUser)
            ->deleteJson(route('dynamic-rekognisi.destroy', ['slug' => $xssCat->slug, 'submission' => $sub->id]))
            ->assertStatus(403);
        $this->assertNotSoftDeleted('dynamic_rekognisi_submissions', ['id' => $sub->id]);

        // 4. Owner (Dosen A) can DELETE via AJAX JSON (200) and record is soft-deleted
        $this->actingAs($dosenAUser)
            ->deleteJson(route('dynamic-rekognisi.destroy', ['slug' => $xssCat->slug, 'submission' => $sub->id]))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertSoftDeleted('dynamic_rekognisi_submissions', ['id' => $sub->id]);
    }

    public function test_dynamic_index_ui_aligns_with_legacy_layout_and_preserves_dynamic_columns(): void
    {
        [$adminUser, $adminDosen] = $this->createUserWithDosen('admin', 'admin.ui62@yarsi.ac.id', 'Admin FTI', '198001012010011081');
        $cat = $this->createDynamicCategory('lomba-ui', 'Lomba');

        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'utama',
            'title' => 'Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        FormField::create([
            'form_definition_id' => $cat->id,
            'form_section_id' => $sec->id,
            'field_key' => 'nama_lomba',
            'label' => 'Nama Lomba',
            'field_type' => 'text',
            'sort_order' => 1,
            'is_required' => true,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => true,
        ]);

        $this->createDynamicSubmission($cat, $adminDosen, $adminUser, 2026, DynamicRekognisiSubmission::STATUS_DRAFT, 'Lomba UI');

        $resp = $this->actingAs($adminUser)
            ->withSession(['success' => 'Pengajuan Lomba berhasil dihapus.'])
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug]));

        $resp->assertStatus(200);
        $html = $resp->getContent();

        // 1. Back button is OUTSIDE (before) the white table card
        $posBack = strpos($html, 'id="btnKembaliKeHub"');
        $posCard = strpos($html, 'bg-white rounded-2xl shadow-lg p-6 mt-8');
        $this->assertNotFalse($posBack);
        $this->assertNotFalse($posCard);
        $this->assertLessThan($posCard, $posBack, 'Tombol Kembali harus berada di luar atas card.');

        // 2. Flash message uses explicit inline green styles (not missing emerald-* classes)
        $resp->assertSee('id="dynamicFlashSuccess"', false);
        $resp->assertSee('background-color: #ecfdf5', false);
        $resp->assertSee('Pengajuan Lomba berhasil dihapus.');

        // 3. No double plus on Add button (single SVG plus icon + clean category label without literal '+')
        $resp->assertSee('id="btnTambahDynamicSubmission"', false);
        $this->assertMatchesRegularExpression(
            '/id="btnTambahDynamicSubmission"[\s\S]*?<span>\s*Lomba\s*<\/span>/i',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="btnTambahDynamicSubmission"[\s\S]*?<\/a>/i',
            preg_replace('/id="btnTambahDynamicSubmission"[\s\S]*?<span>[^+]*<\/span>\s*<\/a>/i', '', $html) ?? ''
        );

        // 4. Dynamic table column (show_in_table) & conditional year filter preserved
        $resp->assertSee('Nama Lomba');
        $resp->assertSee('id="filterTahunDynamic"', false);
        $resp->assertSee('id="btnExportDynamicRekognisiExcel"', false);

        // 5. Legacy-style eye & trash action icons ONLY (NO Edit icon in index table Aksi column)
        $resp->assertSee('aria-label="Lihat Detail"', false);
        $resp->assertSee('aria-label="Hapus"', false);
        $resp->assertDontSee('aria-label="Edit"', false);

        // 6. Tahap 6.4 + Micro-fix A: Create modal centered via inner flex wrapper & locks body scroll
        $resp->assertSee('id="tambahDynamicRekognisiModal"', false);
        $resp->assertSee("x-effect=\"document.body.style.overflow = openCreateModal ? 'hidden' : ''\"", false);
        $resp->assertSee('display: flex; align-items: center; justify-content: center;', false);
        $resp->assertSee('id="dynamicCreateModalForm"', false);
        $resp->assertSee('enctype="multipart/form-data"', false);
        $resp->assertSee('name="dosen_id"', false);
        $resp->assertSee('name="custom_fields[nama_lomba]"', false);
        $resp->assertSee('id="btnSubmitDynamicCreateModal"', false);
        $resp->assertSee('createSubmitting', false);

        // 7. Tahap 6.4 + Micro-fix B & C: Dynamic detail parity + Collapsible Status Pengajuan (default collapsed)
        $draftSub = DynamicRekognisiSubmission::query()->where('form_definition_id', $cat->id)->firstOrFail();
        $showResp = $this->actingAs($adminUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $draftSub->id]));
        $showResp->assertStatus(200);
        $showResp->assertSee('Status Lomba');
        $showResp->assertSee('data-collapsible-status-pengajuan="true"', false);
        $showResp->assertSee('x-data="{ open: false }"', false);
        $showResp->assertSee('aria-controls="dynamicStatusPengajuanPanel"', false);
        $showResp->assertSee('id="dynamicInlineEditCard"', false);
        $showResp->assertSee('id="dynamicInlineEditForm"', false);
        $showResp->assertSee('id="btnSubmitDynamicInlineEdit"', false);
        $showResp->assertSee('editSubmitting', false);

        // Status Diajukan terkunci untuk edit saat menunggu verifikasi
        $draftSub->status = DynamicRekognisiSubmission::STATUS_DIAJUKAN;
        $draftSub->save();
        $lockedShowResp = $this->actingAs($adminUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $draftSub->id]));
        $lockedShowResp->assertStatus(200);
        $lockedShowResp->assertDontSee('id="dynamicInlineEditCard"', false);

        // 8. Micro-fix C: Legacy detail view also renders Collapsible Status Pengajuan (default collapsed)
        $legacyRek = Rekognisi::create([
            'dosen_id' => $adminDosen->id,
            'nama_dosen' => $adminDosen->nama_lengkap,
            'bentuk_rekognisi' => 'Keynote Speaker',
            'penyelenggara' => 'Universitas YARSI',
            'kategori' => 'Rekognisi',
            'tingkat' => 'Nasional',
            'tahun' => 2026,
            'status' => 'Draft',
        ]);
        $legacyDetailResp = $this->actingAs($adminUser)
            ->get(route('detail.rekognisi', ['rekognisi_id' => $legacyRek->id]));
        $legacyDetailResp->assertStatus(200);
        $legacyDetailResp->assertSee('data-collapsible-status-pengajuan="true"', false);
        $legacyDetailResp->assertSee('x-data="{ open: false }"', false);
        $legacyDetailResp->assertSee('aria-controls="legacyStatusPengajuanRekognisi"', false);
    }
}
