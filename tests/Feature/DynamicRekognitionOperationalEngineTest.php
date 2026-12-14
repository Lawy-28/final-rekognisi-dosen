<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DynamicFieldValue;
use App\Models\DynamicRekognisiSubmission;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\Rekognisi;
use App\Models\SidebarMenu;
use App\Models\User;
use App\Services\DynamicRekognisiSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DynamicRekognitionOperationalEngineTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithDosen(string $role, string $email, string $namaDosen, string $prodi = 'Teknik Informatika'): array
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => $role,
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        $dosen = Dosen::forceCreate([
            'user_id' => $user->id,
            'nama_lengkap' => $namaDosen,
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => $prodi,
        ]);

        return [$user, $dosen];
    }

    private function createAdmin(string $email = 'admin.ops4a@yarsi.ac.id', bool $canSuperAdmin = false): User
    {
        return User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'admin',
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);
    }

    private function createDynamicCategory(string $slug, string $name, array $overrides = []): FormDefinition
    {
        $def = new FormDefinition();
        $def->forceFill(array_merge([
            'slug' => $slug,
            'name' => $name,
            'category' => 'dynamic',
            'description' => 'Deskripsi ' . $name,
            'icon' => 'award',
            'accent_color' => '#006A71',
            'sort_order' => 11,
            'show_in_dropdown' => true,
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
            'schema_version' => 1,
        ], $overrides));
        $def->save();

        return $def;
    }

    private function createField(FormDefinition $def, ?FormSection $sec, array $attrs): FormField
    {
        return FormField::create(array_merge([
            'form_definition_id' => $def->id,
            'form_section_id' => $sec?->id,
            'field_key' => 'field_' . random_int(100, 999),
            'label' => 'Field Test',
            'field_type' => 'text',
            'placeholder' => null,
            'help_text' => null,
            'options' => null,
            'is_core' => false,
            'is_locked_required' => false,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => false,
            'sort_order' => 1,
        ], $attrs));
    }

    public function test_create_and_store_all_8_field_types_multi_section_and_isolated_from_legacy_tables(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.8types@yarsi.ac.id', 'Dr. Budi Santoso');
        $cat = $this->createDynamicCategory('reviewer-jurnal', 'Reviewer Jurnal');

        $sec1 = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'bagian-utama',
            'title' => 'Bagian Utama',
            'description' => 'Informasi dasar review',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $sec2 = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'bagian-lanjutan',
            'title' => 'Bagian Lanjutan',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->createField($cat, $sec1, ['field_key' => 'nama_jurnal', 'label' => 'Nama Jurnal', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true, 'sort_order' => 1]);
        $this->createField($cat, $sec1, ['field_key' => 'ringkasan', 'label' => 'Ringkasan', 'field_type' => 'textarea', 'is_required' => false, 'sort_order' => 2]);
        $this->createField($cat, $sec1, ['field_key' => 'jumlah_artikel', 'label' => 'Jumlah Artikel', 'field_type' => 'number', 'is_required' => true, 'sort_order' => 3]);
        $this->createField($cat, $sec1, ['field_key' => 'tanggal_review', 'label' => 'Tanggal Review', 'field_type' => 'date', 'is_required' => true, 'sort_order' => 4]);
        $this->createField($cat, $sec2, ['field_key' => 'indeksasi', 'label' => 'Indeksasi', 'field_type' => 'select', 'options' => ['Scopus', 'SINTA 1', 'SINTA 2'], 'is_required' => true, 'show_in_table' => true, 'sort_order' => 5]);
        $this->createField($cat, $sec2, ['field_key' => 'peran', 'label' => 'Peran', 'field_type' => 'radio', 'options' => ['Reviewer Utama', 'Reviewer Tamu'], 'is_required' => true, 'sort_order' => 6]);
        $this->createField($cat, $sec2, ['field_key' => 'topik', 'label' => 'Topik', 'field_type' => 'checkbox', 'options' => ['AI', 'Security', 'IoT'], 'is_required' => false, 'sort_order' => 7]);
        $this->createField($cat, $sec2, ['field_key' => 'tautan_bukti', 'label' => 'Tautan Bukti', 'field_type' => 'url', 'is_required' => false, 'sort_order' => 8]);

        // Form menampilkan kedua section sesuai urutan
        $createRes = $this->actingAs($dosenUser)->get(route('dynamic-rekognisi.create', ['slug' => $cat->slug]));
        $createRes->assertStatus(200)
            ->assertSee('Bagian Utama')
            ->assertSee('Bagian Lanjutan')
            ->assertSee('Nama Jurnal')
            ->assertSee('Tautan Bukti');

        $html = $createRes->getContent();
        $this->assertLessThan(strpos($html, 'Bagian Lanjutan'), strpos($html, 'Bagian Utama'));

        // Validasi required menolak field wajib kosong
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => [],
            ])
            ->assertSessionHasErrors(['custom_fields.nama_jurnal', 'custom_fields.jumlah_artikel', 'custom_fields.tanggal_review', 'custom_fields.indeksasi', 'custom_fields.peran']);

        // Simpan seluruh 8 tipe field (field optional boleh kosong atau diisi)
        $storeRes = $this->actingAs($dosenUser)->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
            'custom_fields_present' => '1',
            'custom_fields' => [
                'nama_jurnal' => 'IEEE Access',
                'ringkasan' => 'Review mendalam naskah keamanan siber.',
                'jumlah_artikel' => '3',
                'tanggal_review' => '2026-08-15',
                'indeksasi' => 'Scopus',
                'peran' => 'Reviewer Utama',
                'topik' => ['AI', 'Security'],
                'tautan_bukti' => 'https://ieeexplore.ieee.org/document/12345',
            ],
        ]);

        $submission = DynamicRekognisiSubmission::firstOrFail();
        $storeRes->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $submission->id]));

        // Verifikasi status selalu Draft, metadata terhitung deterministik, dan TIDAK masuk tabel legacy rekognisi
        $this->assertSame('Draft', $submission->status);
        $this->assertSame($dosen->id, $submission->dosen_id);
        $this->assertSame($dosenUser->id, $submission->created_by);
        $this->assertSame('IEEE Access', $submission->summary_title);
        $this->assertSame(2026, $submission->event_year);
        $this->assertStringContainsString('IEEE Access', (string) $submission->search_text);
        $this->assertStringContainsString('Scopus', (string) $submission->search_text);
        $this->assertNotNull($submission->schema_snapshot);
        $this->assertSame(8, DynamicFieldValue::where('entity_id', $submission->id)->count());
        $this->assertSame(0, Rekognisi::count(), 'Kategori dinamis dilarang menulis ke tabel rekognisi legacy.');
    }

    public function test_transaction_rolls_back_completely_when_field_persistence_fails(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.tx@yarsi.ac.id', 'Dr. Rollback Test');
        $cat = $this->createDynamicCategory('uji-transaksi', 'Uji Transaksi');
        $this->createField($cat, null, ['field_key' => 'catatan', 'label' => 'Catatan', 'field_type' => 'text']);

        $failingService = new class extends DynamicRekognisiSubmissionService {
            protected function persistFieldValues(
                DynamicRekognisiSubmission $submission,
                Collection $activeFieldsByKey,
                array $normalizedValues
            ): void {
                throw new RuntimeException('Simulasi kegagalan simpan field value');
            }
        };

        try {
            $failingService->createSubmission($cat, $dosenUser, $dosen, ['catatan' => 'Nilai Uji']);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan simpan field value', $e->getMessage());
        }

        // Pastikan parent submission ikut ter-rollback (tidak ada partial write)
        $this->assertSame(0, DynamicRekognisiSubmission::withTrashed()->count());
        $this->assertSame(0, DynamicFieldValue::count());
    }

    public function test_edit_honors_schema_snapshot_for_required_changes_new_fields_removed_options_and_archived_values(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.snap@yarsi.ac.id', 'Dr. Snapshot');
        $cat = $this->createDynamicCategory('panelis-forum', 'Panelis Forum');
        $sec = FormSection::create([
            'form_definition_id' => $cat->id,
            'slug' => 'umum',
            'title' => 'Informasi Umum',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Awalnya: fOptional = opsional, fSelect punya opsi ['Lama', 'Baru'], fArchived akan diarsipkan nanti
        $fTitle = $this->createField($cat, $sec, ['field_key' => 'kegiatan', 'label' => 'Kegiatan', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true, 'sort_order' => 1]);
        $fOptional = $this->createField($cat, $sec, ['field_key' => 'catatan_opsional', 'label' => 'Catatan Opsional', 'field_type' => 'text', 'is_required' => false, 'sort_order' => 2]);
        $fSelect = $this->createField($cat, $sec, ['field_key' => 'skala', 'label' => 'Skala', 'field_type' => 'select', 'options' => ['Skala Lama', 'Skala Baru'], 'is_required' => true, 'sort_order' => 3]);
        $fArchived = $this->createField($cat, $sec, ['field_key' => 'kode_lama', 'label' => 'Kode Lama', 'field_type' => 'text', 'is_required' => false, 'sort_order' => 4]);

        // Buat submission awal dengan catatan_opsional kosong, skala = 'Skala Lama', kode_lama = 'KL-01'
        $service = app(DynamicRekognisiSubmissionService::class);
        $submission = $service->createSubmission($cat, $dosenUser, $dosen, [
            'kegiatan' => 'Forum Awal',
            'catatan_opsional' => null,
            'skala' => 'Skala Lama',
            'kode_lama' => 'KL-01',
        ]);
        $originalSnapshot = $submission->schema_snapshot;

        // Super Admin mengubah konfigurasi SETELAH submission dibuat:
        // 1) fOptional diubah jadi WAJIB
        $fOptional->is_required = true;
        $fOptional->save();
        // 2) Field BARU ditambahkan dengan is_required = true
        $this->createField($cat, $sec, ['field_key' => 'field_wajib_baru', 'label' => 'Field Wajib Baru', 'field_type' => 'text', 'is_required' => true, 'sort_order' => 5]);
        // 3) Opsi 'Skala Lama' dihapus dari fSelect
        $fSelect->options = ['Skala Baru', 'Skala Ekstra'];
        $fSelect->save();
        // 4) fArchived diarsipkan (soft delete)
        $fArchived->delete();

        // Nilai opsi BARU yang tidak ada di opsi aktif maupun historis HARUS tetap ditolak
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'kegiatan' => 'Forum Diperbarui',
                    'catatan_opsional' => '',
                    'skala' => 'Opsi Ilegal',
                    'field_wajib_baru' => '',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.skala']);

        // Edit submission lama: catatan_opsional tetap kosong, field_wajib_baru tetap kosong, skala tetap 'Skala Lama' -> HARUS DITERIMA
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $submission->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'kegiatan' => 'Forum Diperbarui',
                    'catatan_opsional' => '',
                    'skala' => 'Skala Lama',
                    'field_wajib_baru' => '',
                ],
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $submission->id]));

        $submission->refresh();
        // Schema snapshot TIDAK berubah
        $this->assertSame($originalSnapshot, $submission->schema_snapshot);
        $this->assertSame('Forum Diperbarui', $submission->summary_title);

        // Nilai field arsip TIDAK terhapus
        $archivedVal = DynamicFieldValue::where('entity_id', $submission->id)
            ->where('form_field_id', $fArchived->id)
            ->first();
        $this->assertNotNull($archivedVal);
        $this->assertSame('KL-01', $archivedVal->value);

        // Detail menampilkan nilai historis & label opsi historis + field arsip
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $submission->id]))
            ->assertStatus(200)
            ->assertSee('Forum Diperbarui')
            ->assertSee('Skala Lama')
            ->assertSee('Opsi Historis')
            ->assertSee('KL-01')
            ->assertSee('Field Arsip');
    }

    public function test_listing_filter_search_pagination_fallback_and_archived_category_readonly_access(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.list@yarsi.ac.id', 'Dr. Daftar');
        $cat = $this->createDynamicCategory('mentor-startup', 'Mentor Startup');
        // Sengaja tidak ada show_in_table = true dan tidak ada field date -> uji fallback summary_title & tanpa kolom Tahun
        $this->createField($cat, null, ['field_key' => 'nama_startup', 'label' => 'Nama Startup', 'field_type' => 'text', 'show_in_table' => false]);

        $service = app(DynamicRekognisiSubmissionService::class);
        $first = null;
        for ($i = 1; $i <= 12; $i++) {
            $sub = $service->createSubmission($cat, $dosenUser, $dosen, [
                'nama_startup' => 'Startup Nusantara ' . $i,
            ]);
            if ($i === 1) {
                $sub->status = DynamicRekognisiSubmission::STATUS_DISETUJUI;
                $sub->save();
                $service->syncComputedMetadata($sub, $cat);
                $first = $sub;
            }
        }

        // Listing aktif: tanpa kolom Tahun, pagination bekerja (10 per halaman), fallback Ringkasan tampil
        $page1 = $this->actingAs($dosenUser)->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug]));
        $page1->assertStatus(200)
            ->assertSee('+ Tambah Rekognisi')
            ->assertSee('Ringkasan')
            ->assertDontSee('Semua Tahun');

        $page2 = $this->actingAs($dosenUser)->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug, 'page' => 2]));
        $page2->assertStatus(200)
            ->assertSee('Pengajuan #' . $first->id);

        // Filter status Disetujui hanya menampilkan 1 record
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug, 'status' => 'Disetujui']))
            ->assertStatus(200)
            ->assertSee('Pengajuan #' . $first->id);

        // Pencarian keyword pada search_text bekerja
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug, 'search' => 'Nusantara 12']))
            ->assertStatus(200)
            ->assertSee('Dr. Daftar');

        // Arsipkan kategori -> listing & detail historis TETAP bisa dibuka (M2), tombol tambah & edit disembunyikan, create/store/update ditolak 403
        $cat->archive();

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug]))
            ->assertStatus(200)
            ->assertSee('Kategori Arsip / Nonaktif')
            ->assertDontSee('id="btnTambahDynamicSubmission"', false);

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $first->id]))
            ->assertStatus(200)
            ->assertSee('Startup Nusantara 1')
            ->assertDontSee('Edit Pengajuan');

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.create', ['slug' => $cat->slug]))
            ->assertStatus(403);

        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), ['custom_fields_present' => '1'])
            ->assertStatus(403);
    }

    public function test_security_idor_cross_category_mass_assignment_status_manipulation_xss_and_sidebar_l3(): void
    {
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosena.sec@yarsi.ac.id', 'Dr. Alpha');
        [$dosenBUser, $dosenB] = $this->createUserWithDosen('dosen', 'dosenb.sec@yarsi.ac.id', 'Dr. Beta');
        [$pjUser, $pjDosen] = $this->createUserWithDosen('penanggung_jawab', 'pj.sec@yarsi.ac.id', 'Dr. PJ TI');
        $admin = $this->createAdmin();

        $catA = $this->createDynamicCategory('cat-alpha', 'Kategori Alpha');
        $catB = $this->createDynamicCategory('cat-beta', 'Kategori Beta');
        $this->createField($catA, null, ['field_key' => 'judul_kegiatan', 'label' => 'Judul Kegiatan', 'field_type' => 'text', 'show_in_table' => true]);

        // 1. Manipulasi status pada store ditolak 403
        $this->actingAs($dosenAUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $catA->slug]), [
                'status' => 'Disetujui',
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_kegiatan' => 'Coba Bypass Status'],
            ])
            ->assertStatus(403);

        // 2. Manipulasi dosen_id, created_by, form_definition_id oleh Dosen diabaikan & XSS di-escape
        $xssPayload = '<script>alert("xss")</script> Aman';
        $this->actingAs($dosenAUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $catA->slug]), [
                'dosen_id' => $dosenB->id,
                'created_by' => $admin->id,
                'form_definition_id' => $catB->id,
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_kegiatan' => $xssPayload],
            ])
            ->assertRedirect();

        $subA = DynamicRekognisiSubmission::firstOrFail();
        $this->assertSame($dosenA->id, $subA->dosen_id, 'Dosen tidak boleh memanipulasi dosen_id.');
        $this->assertSame($dosenAUser->id, $subA->created_by, 'created_by tidak boleh dimanipulasi.');
        $this->assertSame($catA->id, $subA->form_definition_id, 'form_definition_id tidak boleh dimanipulasi.');
        $this->assertSame('Draft', $subA->status);

        // XSS tidak dieksekusi mentah pada detail maupun listing
        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        // 3. IDOR lintas submission: Dosen B ditolak 403 melihat & mengedit submission Dosen A
        $this->actingAs($dosenBUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(403);
        $this->actingAs($dosenBUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(403);
        $this->actingAs($dosenBUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $catA->slug, 'submission' => $subA->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_kegiatan' => 'Dibajak'],
            ])
            ->assertStatus(403);

        // 4. PJ boleh melihat submission Dosen satu Prodi, tetapi DILARANG mengedit konten milik Dosen lain
        $this->actingAs($pjUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(200);
        $this->actingAs($pjUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(403);

        // 5. IDOR lintas kategori: submission milik catA diakses lewat slug catB -> 404
        $this->actingAs($admin)
            ->get(route('dynamic-rekognisi.show', ['slug' => $catB->slug, 'submission' => $subA->id]))
            ->assertStatus(404);

        // 6. Manipulasi status pada update ditolak 403
        $this->actingAs($dosenAUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $catA->slug, 'submission' => $subA->id]), [
                'status' => 'Disetujui',
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_kegiatan' => 'Ubah'],
            ])
            ->assertStatus(403);

        // 7. Submission berstatus Diajukan/Disetujui terkunci dari endpoint edit Tahap 4A
        $subA->status = DynamicRekognisiSubmission::STATUS_DIAJUKAN;
        $subA->save();
        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $catA->slug, 'submission' => $subA->id]))
            ->assertStatus(403);
        $this->actingAs($admin)
            ->put(route('dynamic-rekognisi.update', ['slug' => $catA->slug, 'submission' => $subA->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_kegiatan' => 'Coba Edit Diajukan'],
            ])
            ->assertStatus(403);

        // 8. L3: SidebarMenu::isCurrentlyActive() mengenali /rekognisi-dinamis/{slug} walau JSON DB lama tidak memuat pola baru
        $legacySidebarRow = SidebarMenu::where('slug', 'rekognisi-dosen')->first();
        if ($legacySidebarRow) {
            $legacySidebarRow->active_patterns = ['rekognisi-dosen*']; // Simulasi DB lama tanpa rekognisi-dinamis*
            $legacySidebarRow->save();
            \App\Services\SidebarMenuService::clearCache();

            $this->actingAs($dosenAUser)
                ->get(route('dynamic-rekognisi.index', ['slug' => $catA->slug]))
                ->assertStatus(200);
            $this->assertTrue($legacySidebarRow->fresh()->isCurrentlyActive());
        }
    }

    public function test_m1_date_range_validation_and_historical_out_of_range_date_preservation(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.m1date@yarsi.ac.id', 'Dr. Tanggal');
        $cat = $this->createDynamicCategory('uji-tanggal', 'Uji Tanggal');
        $fJudul = $this->createField($cat, null, ['field_key' => 'nama_kegiatan', 'label' => 'Nama Kegiatan', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true, 'sort_order' => 1]);
        $fDate = $this->createField($cat, null, ['field_key' => 'tanggal_kegiatan', 'label' => 'Tanggal Kegiatan', 'field_type' => 'date', 'is_required' => true, 'sort_order' => 2]);

        // 1. Create dengan tanggal sebelum 2000 ditolak
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_kegiatan' => 'Kegiatan 1999',
                    'tanggal_kegiatan' => '1999-12-31',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tanggal_kegiatan']);

        // 2. Create dengan tanggal setelah 2099 ditolak
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_kegiatan' => 'Kegiatan 2100',
                    'tanggal_kegiatan' => '2100-01-01',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tanggal_kegiatan']);

        // 3. Create dengan tanggal valid (2000-01-01 s.d. 2099-12-31) berhasil & event_year terisi
        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_kegiatan' => 'Kegiatan Valid 2026',
                    'tanggal_kegiatan' => '2026-05-20',
                ],
            ])
            ->assertRedirect();

        $sub = DynamicRekognisiSubmission::firstOrFail();
        $this->assertSame(2026, $sub->event_year);

        // 4. Edit nilai tanggal ke luar rentang (1998 atau 2105) ditolak
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_kegiatan' => 'Kegiatan Valid 2026',
                    'tanggal_kegiatan' => '1998-06-15',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tanggal_kegiatan']);

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_kegiatan' => 'Kegiatan Valid 2026',
                    'tanggal_kegiatan' => '2105-06-15',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tanggal_kegiatan']);

        // 5. Simulasi data historis dengan tanggal di luar rentang (1995-03-10): edit tetap berhasil jika tanggal tidak diubah
        DynamicFieldValue::where('entity_id', $sub->id)
            ->where('form_field_id', $fDate->id)
            ->update(['value' => '1995-03-10']);

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'nama_kegiatan' => 'Kegiatan Historis Diperbarui',
                    'tanggal_kegiatan' => '1995-03-10',
                ],
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));

        $sub->refresh();
        $this->assertSame('Kegiatan Historis Diperbarui', $sub->summary_title);
        // event_year tetap null (tidak pernah mengambil tahun dari created_at)
        $this->assertNull($sub->event_year);
    }

    public function test_l1_summary_title_ignores_inactive_or_hidden_table_fields_and_l4_relaxed_required_label(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.l1l4@yarsi.ac.id', 'Dr. Summary');
        $cat = $this->createDynamicCategory('uji-summary', 'Uji Summary');

        $fHidden = $this->createField($cat, null, ['field_key' => 'field_sembunyi', 'label' => 'Field Sembunyi', 'field_type' => 'text', 'show_in_table' => true, 'is_active' => true, 'is_visible' => true, 'sort_order' => 1]);
        $fActive = $this->createField($cat, null, ['field_key' => 'field_utama', 'label' => 'Field Utama', 'field_type' => 'text', 'show_in_table' => true, 'is_active' => true, 'is_visible' => true, 'sort_order' => 2]);
        $fOptional = $this->createField($cat, null, ['field_key' => 'catatan_lama', 'label' => 'Catatan Lama', 'field_type' => 'text', 'is_required' => false, 'sort_order' => 3]);

        $service = app(DynamicRekognisiSubmissionService::class);
        $sub = $service->createSubmission($cat, $dosenUser, $dosen, [
            'field_sembunyi' => 'Nilai Tersembunyi',
            'field_utama' => 'Nilai Utama Aktif',
            'catatan_lama' => null,
        ]);
        $this->assertSame('Nilai Tersembunyi', $sub->summary_title);

        // Nonaktifkan/sembunyikan field pertama, lalu syncComputedMetadata -> summary_title beralih ke field aktif & terlihat
        $fHidden->is_visible = false;
        $fHidden->save();
        $service->syncComputedMetadata($sub, $cat);
        $this->assertSame('Nilai Utama Aktif', $sub->fresh()->summary_title);

        // Nonaktifkan field kedua juga -> summary_title kembali null
        $fActive->is_active = false;
        $fActive->save();
        $service->syncComputedMetadata($sub, $cat);
        $this->assertNull($sub->fresh()->summary_title);

        // L4: Ubah catatan_lama jadi wajib -> pada form edit data lama tampil label "(Opsional untuk data lama)"
        $fOptional->is_required = true;
        $fOptional->save();
        \App\Services\DynamicFormService::clearCache($cat->slug);

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(200)
            ->assertSee('(Opsional untuk data lama)');
    }

    public function test_l3_admin_and_tendik_create_with_dosen_id_and_tendik_edit_status_rules(): void
    {
        $admin = $this->createAdmin('admin.l3@yarsi.ac.id');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.l3@yarsi.ac.id', 'Staf Tendik');
        [, $targetDosen] = $this->createUserWithDosen('dosen', 'target.l3@yarsi.ac.id', 'Dr. Target Dosen');

        $cat = $this->createDynamicCategory('uji-role-ops', 'Uji Role Operasional');
        $this->createField($cat, null, ['field_key' => 'judul_ops', 'label' => 'Judul Ops', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true]);

        // 1. Admin membuat submission atas nama targetDosen
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'dosen_id' => $targetDosen->id,
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_ops' => 'Input oleh Admin'],
            ])
            ->assertRedirect();

        $adminSub = DynamicRekognisiSubmission::latest('id')->firstOrFail();
        $this->assertSame($targetDosen->id, $adminSub->dosen_id);
        $this->assertSame($admin->id, $adminSub->created_by);
        $this->assertSame('Draft', $adminSub->status);

        // 2. Tendik membuat submission atas nama targetDosen
        $this->actingAs($tendikUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $cat->slug]), [
                'dosen_id' => $targetDosen->id,
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_ops' => 'Input oleh Tendik'],
            ])
            ->assertRedirect();

        $tendikSub = DynamicRekognisiSubmission::latest('id')->firstOrFail();
        $this->assertSame($targetDosen->id, $tendikSub->dosen_id);
        $this->assertSame($tendikUser->id, $tendikSub->created_by);

        // 3. Tendik dapat mengedit submission Draft
        $this->actingAs($tendikUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $tendikSub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_ops' => 'Tendik Edit Draft'],
            ])
            ->assertRedirect();
        $this->assertSame('Tendik Edit Draft', $tendikSub->fresh()->summary_title);

        // 4. Tendik dapat mengedit submission Ditolak
        $tendikSub->status = DynamicRekognisiSubmission::STATUS_DITOLAK;
        $tendikSub->save();
        $this->actingAs($tendikUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $tendikSub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_ops' => 'Tendik Edit Ditolak'],
            ])
            ->assertRedirect();
        $this->assertSame('Tendik Edit Ditolak', $tendikSub->fresh()->summary_title);

        // 5. Tendik TIDAK dapat mengedit submission Disetujui (403)
        $tendikSub->status = DynamicRekognisiSubmission::STATUS_DISETUJUI;
        $tendikSub->save();
        $this->actingAs($tendikUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $cat->slug, 'submission' => $tendikSub->id]))
            ->assertStatus(403);
        $this->actingAs($tendikUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $tendikSub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_ops' => 'Tendik Coba Edit Disetujui'],
            ])
            ->assertStatus(403);
    }

    public function test_l3_historical_options_for_radio_and_checkbox_and_l2_scoped_year_filter(): void
    {
        [$dosenAUser, $dosenA] = $this->createUserWithDosen('dosen', 'dosena.l3@yarsi.ac.id', 'Dr. Tahun A');
        [$dosenBUser, $dosenB] = $this->createUserWithDosen('dosen', 'dosenb.l3@yarsi.ac.id', 'Dr. Tahun B');

        $cat = $this->createDynamicCategory('uji-radio-cb-year', 'Uji Radio Checkbox Tahun');
        $fRadio = $this->createField($cat, null, ['field_key' => 'tingkat_radio', 'label' => 'Tingkat Radio', 'field_type' => 'radio', 'options' => ['Radio Lama', 'Radio Baru'], 'is_required' => true, 'sort_order' => 1]);
        $fCheck = $this->createField($cat, null, ['field_key' => 'tag_checkbox', 'label' => 'Tag Checkbox', 'field_type' => 'checkbox', 'options' => ['Tag Lama', 'Tag Baru'], 'is_required' => false, 'sort_order' => 2]);
        $fDate = $this->createField($cat, null, ['field_key' => 'tgl_acara', 'label' => 'Tanggal Acara', 'field_type' => 'date', 'is_required' => false, 'sort_order' => 3]);
        $fLabel = $this->createField($cat, null, ['field_key' => 'judul_acara', 'label' => 'Judul Acara', 'field_type' => 'text', 'show_in_table' => true, 'sort_order' => 4]);

        $service = app(DynamicRekognisiSubmissionService::class);
        $sub2026 = $service->createSubmission($cat, $dosenAUser, $dosenA, [
            'tingkat_radio' => 'Radio Lama',
            'tag_checkbox' => ['Tag Lama', 'Tag Baru'],
            'tgl_acara' => '2026-07-10',
            'judul_acara' => 'Acara Tahun 2026',
        ]);
        $sub2024 = $service->createSubmission($cat, $dosenAUser, $dosenA, [
            'tingkat_radio' => 'Radio Baru',
            'tag_checkbox' => ['Tag Baru'],
            'tgl_acara' => '2024-03-15',
            'judul_acara' => 'Acara Tahun 2024',
        ]);
        $subDosenB = $service->createSubmission($cat, $dosenBUser, $dosenB, [
            'tingkat_radio' => 'Radio Baru',
            'tag_checkbox' => ['Tag Baru'],
            'tgl_acara' => '2026-09-01',
            'judul_acara' => 'Acara Rahasia Dosen B',
        ]);

        // 1. Filter ?tahun=2026 hanya menampilkan submission 2026 milik dosenA (tidak 2024, tidak milik dosenB)
        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug, 'tahun' => '2026']))
            ->assertStatus(200)
            ->assertSee('Acara Tahun 2026')
            ->assertDontSee('Acara Tahun 2024')
            ->assertDontSee('Acara Rahasia Dosen B');

        // 2. Hapus opsi 'Radio Lama' dan 'Tag Lama' dari konfigurasi aktif
        $fRadio->options = ['Radio Baru', 'Radio Ekstra'];
        $fRadio->save();
        $fCheck->options = ['Tag Baru', 'Tag Ekstra'];
        $fCheck->save();

        // Opsi ilegal baru pada radio dan checkbox ditolak
        $this->actingAs($dosenAUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub2026->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'tingkat_radio' => 'Radio Ilegal',
                    'tag_checkbox' => ['Tag Ilegal'],
                    'tgl_acara' => '2026-07-10',
                    'judul_acara' => 'Acara Tahun 2026',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tingkat_radio', 'custom_fields.tag_checkbox.0']);

        // Opsi historis radio & checkbox tetap diterima saat edit
        $this->actingAs($dosenAUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub2026->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'tingkat_radio' => 'Radio Lama',
                    'tag_checkbox' => ['Tag Lama', 'Tag Ekstra'],
                    'tgl_acara' => '2026-07-10',
                    'judul_acara' => 'Acara 2026 Diperbarui',
                ],
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub2026->id]));

        $this->actingAs($dosenAUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub2026->id]))
            ->assertStatus(200)
            ->assertSee('Radio Lama')
            ->assertSee('Tag Lama, Tag Ekstra')
            ->assertSee('Opsi Historis');

        // 3. L2: Jika field date dinonaktifkan & Dosen C tidak punya submission ber-event_year, filter Semua Tahun tidak muncul bagi Dosen C
        $fDate->is_active = false;
        $fDate->save();
        [$dosenCUser] = $this->createUserWithDosen('dosen', 'dosenc.l2@yarsi.ac.id', 'Dr. Tanpa Tahun');

        $this->actingAs($dosenCUser)
            ->get(route('dynamic-rekognisi.index', ['slug' => $cat->slug]))
            ->assertStatus(200)
            ->assertDontSee('Semua Tahun');
    }

    public function test_l3_super_admin_isolated_and_hidden_dropdown_category_accessible_across_all_endpoints(): void
    {
        $superAdmin = $this->createAdmin('sa.l3@yarsi.ac.id', true);
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.hidden4a@yarsi.ac.id', 'Dr. Hidden Cat');

        $hiddenCat = $this->createDynamicCategory('cat-hidden-url', 'Kategori Tersembunyi URL', [
            'show_in_dropdown' => false,
        ]);
        $this->createField($hiddenCat, null, ['field_key' => 'judul_hidden', 'label' => 'Judul Hidden', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true]);

        // 1. Kategori aktif dengan show_in_dropdown = false tetap bisa create, store, show, edit, update via URL langsung
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.create', ['slug' => $hiddenCat->slug]))
            ->assertStatus(200);

        $this->actingAs($dosenUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $hiddenCat->slug]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_hidden' => 'Data Kategori Hidden'],
            ])
            ->assertRedirect();

        $sub = DynamicRekognisiSubmission::firstOrFail();

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.show', ['slug' => $hiddenCat->slug, 'submission' => $sub->id]))
            ->assertStatus(200)
            ->assertSee('Data Kategori Hidden');

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $hiddenCat->slug, 'submission' => $sub->id]))
            ->assertStatus(200);

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $hiddenCat->slug, 'submission' => $sub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_hidden' => 'Data Kategori Hidden Update'],
            ])
            ->assertRedirect();

        $this->assertSame('Data Kategori Hidden Update', $sub->fresh()->summary_title);

        // 2. Super Admin dalam mode super_admin tetap terisolasi dari seluruh endpoint operasional 4A
        $saSession = ['active_mode' => 'super_admin'];
        $this->actingAs($superAdmin)->withSession($saSession)
            ->get(route('dynamic-rekognisi.index', ['slug' => $hiddenCat->slug]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->get(route('dynamic-rekognisi.create', ['slug' => $hiddenCat->slug]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->post(route('dynamic-rekognisi.store', ['slug' => $hiddenCat->slug]), ['custom_fields_present' => '1'])
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->get(route('dynamic-rekognisi.show', ['slug' => $hiddenCat->slug, 'submission' => $sub->id]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $hiddenCat->slug, 'submission' => $sub->id]))
            ->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($superAdmin)->withSession($saSession)
            ->put(route('dynamic-rekognisi.update', ['slug' => $hiddenCat->slug, 'submission' => $sub->id]), ['custom_fields_present' => '1'])
            ->assertRedirect(route('super-admin.dashboard'));
    }

    public function test_n1_date_html_bounds_omitted_only_on_edit_with_out_of_range_historical_date(): void
    {
        [$dosenUser, $dosen] = $this->createUserWithDosen('dosen', 'dosen.n1@yarsi.ac.id', 'Dr. N1 Date');
        $cat = $this->createDynamicCategory('uji-n1-date', 'Uji N1 Tanggal');
        $this->createField($cat, null, ['field_key' => 'judul_n1', 'label' => 'Judul N1', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true, 'sort_order' => 1]);
        $fDate = $this->createField($cat, null, ['field_key' => 'tgl_n1', 'label' => 'Tanggal N1', 'field_type' => 'date', 'is_required' => true, 'sort_order' => 2]);

        // 1. Mode create selalu memasang batas HTML min="2000-01-01" max="2099-12-31"
        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.create', ['slug' => $cat->slug]))
            ->assertStatus(200)
            ->assertSee('min="2000-01-01" max="2099-12-31"', false);

        // 2. Mode edit dengan tanggal tersimpan di dalam rentang (2026-05-20) tetap memasang min/max
        $service = app(DynamicRekognisiSubmissionService::class);
        $sub = $service->createSubmission($cat, $dosenUser, $dosen, [
            'judul_n1' => 'Data Dalam Rentang',
            'tgl_n1' => '2026-05-20',
        ]);

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(200)
            ->assertSee('min="2000-01-01" max="2099-12-31"', false);

        // 3. Mode edit dengan tanggal historis di luar rentang (1995-03-10) tidak memasang min/max HTML
        DynamicFieldValue::where('entity_id', $sub->id)
            ->where('form_field_id', $fDate->id)
            ->update(['value' => '1995-03-10']);

        $this->actingAs($dosenUser)
            ->get(route('dynamic-rekognisi.edit', ['slug' => $cat->slug, 'submission' => $sub->id]))
            ->assertStatus(200)
            ->assertSee('value="1995-03-10"', false)
            ->assertDontSee('min="2000-01-01" max="2099-12-31"', false);

        // 4. Simpan ulang dengan tanggal historis tidak berubah berhasil, sedangkan mengubah ke 1994-01-01 tetap ditolak backend
        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'judul_n1' => 'Data Historis Tersimpan',
                    'tgl_n1' => '1995-03-10',
                ],
            ])
            ->assertRedirect(route('dynamic-rekognisi.show', ['slug' => $cat->slug, 'submission' => $sub->id]));

        $this->assertSame('Data Historis Tersimpan', $sub->fresh()->summary_title);

        $this->actingAs($dosenUser)
            ->put(route('dynamic-rekognisi.update', ['slug' => $cat->slug, 'submission' => $sub->id]), [
                'custom_fields_present' => '1',
                'custom_fields' => [
                    'judul_n1' => 'Data Historis Ubah Tanggal',
                    'tgl_n1' => '1994-01-01',
                ],
            ])
            ->assertSessionHasErrors(['custom_fields.tgl_n1']);
    }

    public function test_i2_admin_and_tendik_cannot_manipulate_created_by_form_definition_id_or_status_on_store(): void
    {
        $admin = $this->createAdmin('admin.i2@yarsi.ac.id');
        [$tendikUser] = $this->createUserWithDosen('tendik', 'tendik.i2@yarsi.ac.id', 'Staf Tendik I2');
        [$otherUser, $targetDosen] = $this->createUserWithDosen('dosen', 'target.i2@yarsi.ac.id', 'Dr. Target I2');

        $catTarget = $this->createDynamicCategory('cat-i2-target', 'Kategori I2 Target');
        $catOther = $this->createDynamicCategory('cat-i2-other', 'Kategori I2 Lain');
        $this->createField($catTarget, null, ['field_key' => 'judul_i2', 'label' => 'Judul I2', 'field_type' => 'text', 'is_required' => true, 'show_in_table' => true]);

        // --- A. Pengujian Admin operasional ---
        // Manipulasi status ditolak 403
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.store', ['slug' => $catTarget->slug]), [
                'dosen_id' => $targetDosen->id,
                'status' => 'Disetujui',
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_i2' => 'Admin Status Bypass'],
            ])
            ->assertStatus(403);
        $this->assertSame(0, DynamicRekognisiSubmission::count());

        // Manipulasi created_by & form_definition_id diabaikan server
        $this->actingAs($admin)
            ->post(route('dynamic-rekognisi.store', ['slug' => $catTarget->slug]), [
                'dosen_id' => $targetDosen->id,
                'created_by' => $otherUser->id,
                'form_definition_id' => $catOther->id,
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_i2' => 'Admin Store Valid'],
            ])
            ->assertRedirect();

        $adminSub = DynamicRekognisiSubmission::latest('id')->firstOrFail();
        $this->assertSame($admin->id, $adminSub->created_by);
        $this->assertSame($catTarget->id, $adminSub->form_definition_id);
        $this->assertSame($targetDosen->id, $adminSub->dosen_id);
        $this->assertSame('Draft', $adminSub->status);
        $this->assertSame(0, DynamicRekognisiSubmission::where('form_definition_id', $catOther->id)->count());

        // --- B. Pengujian Tendik ---
        // Manipulasi status ditolak 403
        $this->actingAs($tendikUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $catTarget->slug]), [
                'dosen_id' => $targetDosen->id,
                'status' => 'Disetujui',
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_i2' => 'Tendik Status Bypass'],
            ])
            ->assertStatus(403);
        $this->assertSame(1, DynamicRekognisiSubmission::count());

        // Manipulasi created_by & form_definition_id diabaikan server
        $this->actingAs($tendikUser)
            ->post(route('dynamic-rekognisi.store', ['slug' => $catTarget->slug]), [
                'dosen_id' => $targetDosen->id,
                'created_by' => $admin->id,
                'form_definition_id' => $catOther->id,
                'custom_fields_present' => '1',
                'custom_fields' => ['judul_i2' => 'Tendik Store Valid'],
            ])
            ->assertRedirect();

        $tendikSub = DynamicRekognisiSubmission::latest('id')->firstOrFail();
        $this->assertSame($tendikUser->id, $tendikSub->created_by);
        $this->assertSame($catTarget->id, $tendikSub->form_definition_id);
        $this->assertSame($targetDosen->id, $tendikSub->dosen_id);
        $this->assertSame('Draft', $tendikSub->status);
        $this->assertSame(0, DynamicRekognisiSubmission::where('form_definition_id', $catOther->id)->count());
    }
}
