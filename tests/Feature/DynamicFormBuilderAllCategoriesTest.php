<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AnggotaProfesi;
use App\Models\Dosen;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\Hki;
use App\Models\Penelitian;
use App\Models\Pengabdian;
use App\Models\Penghargaan;
use App\Models\Rekognisi;
use App\Models\RekognisiLainnya;
use App\Models\Sertifikasi;
use App\Models\User;
use App\Models\VisitingLecture;
use App\Services\DynamicFormService;
use Database\Seeders\AllRekognisiFormsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DynamicFormBuilderAllCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $user = new User();
        $user->id = 2;
        $user->email = 'admin@gmail.com';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'admin';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = true;
        $user->save();

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin Utama YARSI',
            'email' => 'admin@gmail.com',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    private function createDosen(): array
    {
        $user = new User();
        $user->email = 'dosen.multi@yarsi.ac.id';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'dosen';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = false;
        $user->save();

        $dosen = Dosen::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Dr. Multi Kategori',
            'nip' => '199001012020011001',
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567899',
        ]);

        return [$user, $dosen];
    }

    /**
     * 1. Seluruh 10 kategori ter-seed tanpa duplikasi saat dijalankan berulang kali.
     */
    public function test_all_10_categories_seeded_idempotently_without_duplicates(): void
    {
        $this->seed(AllRekognisiFormsSeeder::class);
        $this->seed(AllRekognisiFormsSeeder::class);

        $this->assertSame(10, FormDefinition::count());
        foreach (array_keys(DynamicFormService::categories()) as $slug) {
            $this->assertTrue(FormDefinition::where('slug', $slug)->exists(), "Missing definition for {$slug}");
        }
    }

    /**
     * 2. Super Admin dapat membuka halaman Form Builder untuk seluruh 10 kategori,
     *    sedangkan Dosen & mode Admin ditolak (403).
     */
    public function test_super_admin_can_navigate_all_10_categories_in_single_form_builder(): void
    {
        $superAdmin = $this->createSuperAdmin();
        [$dosenUser] = $this->createDosen();

        foreach (DynamicFormService::categories() as $slug => $meta) {
            $url = $slug === 'publikasi'
                ? route('super-admin.form-builder.publikasi')
                : route('super-admin.form-builder.category', ['category' => $slug]);

            $this->actingAs($superAdmin)
                ->withSession(['active_mode' => 'super_admin'])
                ->get($url)
                ->assertStatus(200)
                ->assertSee($meta['label']);

            $this->actingAs($dosenUser)
                ->withSession(['active_mode' => 'super_admin'])
                ->get($url)
                ->assertStatus(403);
        }
    }

    /**
     * 3. Isolasi antar kategori: custom field di HKI tidak muncul di Penelitian maupun Publikasi.
     */
    public function test_custom_fields_are_strictly_isolated_between_categories(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->post(route('super-admin.form-builder.fields.store', ['category' => 'hki']), [
                'label' => 'Nomor Sertifikat HKI Khusus',
                'field_key' => 'no_sertif_hki_khusus',
                'field_type' => 'text',
                'is_required' => 0,
                'is_visible' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertTrue(DynamicFormService::getActiveCustomFields('hki')->contains('field_key', 'no_sertif_hki_khusus'));
        $this->assertFalse(DynamicFormService::getActiveCustomFields('penelitian')->contains('field_key', 'no_sertif_hki_khusus'));
        $this->assertFalse(DynamicFormService::getActiveCustomFields('publikasi')->contains('field_key', 'no_sertif_hki_khusus'));
    }

    /**
     * 4. End-to-end test untuk seluruh 9 kategori baru:
     *    - Tambah custom field required di Super Admin
     *    - Validasi required (422) saat tambah
     *    - Simpan data baru beserta nilai custom field
     *    - Nilai custom field tampil di halaman detail
     *    - Perbarui nilai custom field
     *    - Arsipkan custom field & pastikan nilai historis tetap tampil di detail
     */
    public function test_end_to_end_dynamic_form_integration_for_all_9_remaining_categories(): void
    {
        $superAdmin = $this->createSuperAdmin();
        [$dosenUser, $dosen] = $this->createDosen();

        $cases = [
            'rekognisi' => [
                'model' => Rekognisi::class,
                'add_route' => 'add.rekognisi',
                'update_route' => 'update.rekognisi',
                'detail_route' => 'detail.rekognisi',
                'payload' => ['bentuk_rekognisi' => 'Pembicara Internasional', 'tahun' => 2025, 'penyelenggara' => 'IEEE', 'tingkat' => 'Internasional'],
            ],
            'hki' => [
                'model' => Hki::class,
                'add_route' => 'add.hki',
                'update_route' => 'update.hki',
                'detail_route' => 'detail.hki',
                'payload' => ['judul' => 'Sistem Deteksi Dini', 'jenis' => 'Hak Cipta', 'tahun' => 2025],
            ],
            'penelitian' => [
                'model' => Penelitian::class,
                'add_route' => 'add.penelitian',
                'update_route' => 'update.penelitian',
                'detail_route' => 'detail.penelitian',
                'payload' => ['jabatan' => 'Ketua', 'judul' => 'Riset Deep Learning', 'tahun' => 2025, 'dana' => 50000000, 'sumber' => 'DRTPM', 'besaran_dana' => 50000000, 'sumber_dana' => 'DRTPM'],
            ],
            'pengabdian' => [
                'model' => Pengabdian::class,
                'add_route' => 'add.pengabdian',
                'update_route' => 'update.pengabdian',
                'detail_route' => 'detail.pengabdian',
                'payload' => ['jabatan' => 'Ketua Pelaksana', 'tahun' => 2025, 'dana' => 15000000, 'sumber' => 'Internal YARSI', 'besaran_dana' => 15000000, 'sumber_dana' => 'Internal YARSI'],
            ],
            'rekognisi_lainnya' => [
                'model' => RekognisiLainnya::class,
                'add_route' => 'rekognisi-lainnya.store',
                'update_route' => 'rekognisi-lainnya.update',
                'detail_route' => 'rekognisi-lainnya.show',
                'update_uses_route_id' => true,
                'payload' => ['judul_rekognisi' => 'Juri Hackathon Nasional', 'tahun_rekognisi' => 2025, 'tingkat_rekognisi' => 'Nasional', 'penyelenggara_rekognisi' => 'Kominfo'],
            ],
            'visiting_lectures' => [
                'model' => VisitingLecture::class,
                'add_route' => 'add.visiting-lecture',
                'update_route' => 'update.visiting-lecture',
                'detail_route' => 'detail.visiting-lecture',
                'payload' => ['judul_kegiatan' => 'Kuliah Tamu AI', 'institusi_tujuan' => 'NTU Singapore', 'tingkat_rekognisi' => 'Internasional', 'topik' => 'Generative AI', 'tahun_kegiatan' => 2025],
            ],
            'penghargaan' => [
                'model' => Penghargaan::class,
                'add_route' => 'add.penghargaan',
                'update_route' => 'update.penghargaan',
                'detail_route' => 'detail.penghargaan',
                'payload' => ['nama_penghargaan' => 'Dosen Berprestasi', 'jenis_penghargaan' => 'Akademik', 'instansi_pemberi' => 'Kemdikbud', 'tingkat_penghargaan' => 'Nasional', 'tahun' => 2025],
            ],
            'sertifikasi' => [
                'model' => Sertifikasi::class,
                'add_route' => 'add.sertifikasi',
                'update_route' => 'update.sertifikasi',
                'detail_route' => 'detail.sertifikasi',
                'payload' => ['jenis_sertifikasi' => 'Serdos', 'no_registrasi_pendidik' => 'REG-9988', 'no_sk' => 'SK-2025-01', 'tingkat_rekognisi' => 'Nasional', 'tahun_sertifikasi' => 2025],
            ],
            'anggota_profesi' => [
                'model' => AnggotaProfesi::class,
                'add_route' => 'add.anggota-profesi',
                'update_route' => 'update.anggota-profesi',
                'detail_route' => 'detail.anggota-profesi',
                'payload' => ['nama_organisasi' => 'APTIKOM', 'jenis_organisasi' => 'Nasional', 'peran_jabatan' => 'Anggota Aktif', 'periode_keanggotaan' => '2024 - 2026', 'instansi_profesi' => 'APTIKOM Pusat'],
            ],
        ];

        foreach ($cases as $slug => $cfg) {
            $fieldKey = 'catatan_' . $slug;
            $fieldLabel = 'Catatan Khusus ' . $slug;

            // 1. Super Admin menambahkan custom field required pada kategori ini
            $this->actingAs($superAdmin)
                ->withSession(['active_mode' => 'super_admin'])
                ->post(route('super-admin.form-builder.fields.store', ['category' => $slug]), [
                    'label' => $fieldLabel,
                    'field_key' => $fieldKey,
                    'field_type' => 'text',
                    'is_required' => 1,
                    'is_visible' => 1,
                    'is_active' => 1,
                ])
                ->assertRedirect();

            // 2. Tanpa mengisi required custom field -> ditolak 422
            $this->actingAs($dosenUser)
                ->postJson(route($cfg['add_route']), $cfg['payload'])
                ->assertStatus(422)
                ->assertJsonValidationErrors('custom_fields.' . $fieldKey);

            // 3. Isi custom field -> berhasil 200
            $createPayload = array_merge($cfg['payload'], [
                'custom_fields_present' => 1,
                'custom_fields' => [$fieldKey => 'Nilai Awal ' . $slug],
            ]);
            $this->actingAs($dosenUser)
                ->postJson(route($cfg['add_route']), $createPayload)
                ->assertStatus(200);

            $modelClass = $cfg['model'];
            $record = $modelClass::orderByDesc('id')->firstOrFail();

            // 4. Nilai custom field tampil pada halaman detail
            $this->actingAs($dosenUser)
                ->get(route($cfg['detail_route'], $record->id))
                ->assertStatus(200)
                ->assertSee($fieldLabel)
                ->assertSee('Nilai Awal ' . $slug);

            // 5. Update nilai custom field
            $updatePayload = array_merge($cfg['payload'], [
                'id' => $record->id,
                'status' => 'Draft',
                'custom_fields_present' => 1,
                'custom_fields' => [$fieldKey => 'Nilai Revisi ' . $slug],
            ]);
            $updateUrl = !empty($cfg['update_uses_route_id'])
                ? route($cfg['update_route'], $record->id)
                : route($cfg['update_route']);

            $this->actingAs($dosenUser)
                ->postJson($updateUrl, $updatePayload)
                ->assertStatus(200);

            $storedValues = DynamicFormService::getValuesForEntity($record);
            $this->assertSame('Nilai Revisi ' . $slug, $storedValues[$fieldKey]->displayValue(), "Failed update assertion for {$slug}");

            // 6. Arsipkan custom field -> nilai historis tetap tampil di halaman detail
            $fieldModel = FormField::where('field_key', $fieldKey)->firstOrFail();
            $this->actingAs($superAdmin)
                ->withSession(['active_mode' => 'super_admin'])
                ->delete(route('super-admin.form-builder.fields.archive', ['category' => $slug, 'formField' => $fieldModel]))
                ->assertRedirect();

            $this->actingAs($dosenUser)
                ->get(route($cfg['detail_route'], $record->id))
                ->assertStatus(200)
                ->assertSee('Data Historis (Field Arsip)')
                ->assertSee('Nilai Revisi ' . $slug);
        }
    }

    /**
     * 5. Sidebar Super Admin menampilkan Form Builder sebagai menu induk dengan 10 submenu berurutan,
     *    indikator submenu aktif, animasi chevron standar (> -> v), dan halaman fokus 1 kategori.
     */
    public function test_super_admin_sidebar_renders_form_builder_parent_and_10_ordered_submenus(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $html = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.category', ['category' => 'hki']))
            ->assertStatus(200)
            ->assertDontSee('Pilih Kategori Formulir (10 Kategori Rekognisi)')
            ->getContent();

        $this->assertStringContainsString('id="saFormBuilderSubmenu"', $html);
        $this->assertStringContainsString('fbOpen: true', $html);
        $this->assertStringContainsString('sa-fb-chevron', $html);
        $this->assertStringContainsString('rotate(90deg)', $html);

        $subStart = strpos($html, 'id="saFormBuilderSubmenu"');
        $subEnd = strpos($html, '</ul>', $subStart ?: 0);
        $this->assertNotFalse($subStart);
        $this->assertNotFalse($subEnd);
        $submenuHtml = substr($html, $subStart, $subEnd - $subStart);

        $expectedOrder = [
            'Rekognisi Dosen',
            'Rekognisi Lainnya',
            'Visiting Lecture',
            'Penghargaan',
            'Sertifikasi',
            'Publikasi',
            'HKI',
            'Penelitian',
            'Pengabdian kepada Masyarakat',
            'Anggota Profesi',
        ];

        $lastPos = -1;
        foreach ($expectedOrder as $label) {
            $pos = strpos($submenuHtml, 'title="' . $label . '"');
            $this->assertNotFalse($pos, "Submenu '{$label}' tidak ditemukan di sidebar Form Builder.");
            $this->assertGreaterThan($lastPos, $pos, "Urutan submenu '{$label}' tidak sesuai.");
            $lastPos = $pos;
        }

        // Hanya submenu HKI yang aktif
        $this->assertSame(1, substr_count($submenuHtml, 'sa-fb-sub-link sidebar-active'));
        $this->assertStringContainsString('title="HKI"', $submenuHtml);
    }
}
