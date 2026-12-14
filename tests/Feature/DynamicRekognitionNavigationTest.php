<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\FormDefinition;
use App\Models\FormField;
use App\Models\FormSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DynamicRekognitionNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email, bool $canSuperAdmin = false, bool $withDosen = false): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => $role,
            'auth_provider' => 'local',
            'can_access_super_admin' => $canSuperAdmin,
        ]);

        if ($withDosen) {
            Dosen::forceCreate([
                'user_id' => $user->id,
                'nama_lengkap' => 'Dr. ' . ucfirst(str_replace('_', ' ', $role)),
                'nip' => (string) random_int(1000000000, 9999999999),
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Teknik Informatika',
            ]);
        }

        return $user;
    }

    private function createDynamicCategory(array $overrides = []): FormDefinition
    {
        $definition = new FormDefinition();
        $definition->forceFill(array_merge([
            'slug' => 'kategori-dinamis-' . random_int(100, 999),
            'name' => 'Kategori Dinamis',
            'category' => 'dynamic',
            'description' => 'Deskripsi kategori dinamis',
            'icon' => 'award',
            'accent_color' => '#2A9D8F',
            'sort_order' => 11,
            'show_in_dropdown' => true,
            'is_system' => false,
            'is_active' => true,
            'archived_at' => null,
            'schema_version' => 1,
        ], $overrides));
        $definition->save();

        return $definition;
    }

    public function test_dropdown_displays_active_visible_dynamic_categories_ordered_and_excludes_archived_inactive_hidden_and_duplicates(): void
    {
        $dosen = $this->createUserWithRole('dosen', 'dosen.nav1@yarsi.ac.id', false, true);

        // Kategori aktif & tampil di dropdown dengan urutan sengaja dibalik untuk uji sort_order
        $catSecond = $this->createDynamicCategory([
            'slug' => 'juri-kompetisi',
            'name' => 'Juri Kompetisi Nasional',
            'description' => 'Penjurian lomba tingkat nasional',
            'icon' => 'star',
            'accent_color' => '#D97706',
            'sort_order' => 20,
            'show_in_dropdown' => true,
        ]);

        $catFirst = $this->createDynamicCategory([
            'slug' => 'reviewer-jurnal',
            'name' => 'Reviewer Jurnal Bereputasi',
            'description' => 'Mitra bestari jurnal terakreditasi',
            'icon' => 'award',
            'accent_color' => '#0284C7',
            'sort_order' => 12,
            'show_in_dropdown' => true,
        ]);

        // Kategori arsip -> tidak boleh muncul
        $catArchived = $this->createDynamicCategory([
            'slug' => 'kategori-arsip',
            'name' => 'Kategori Sudah Diarsipkan',
            'sort_order' => 13,
            'show_in_dropdown' => true,
        ]);
        $catArchived->archive();

        // Kategori nonaktif (tanpa archived_at) -> tidak boleh muncul
        $catInactive = $this->createDynamicCategory([
            'slug' => 'kategori-nonaktif',
            'name' => 'Kategori Nonaktif',
            'sort_order' => 14,
            'show_in_dropdown' => true,
            'is_active' => false,
        ]);

        // Kategori aktif namun show_in_dropdown = false -> tidak boleh muncul
        $catHidden = $this->createDynamicCategory([
            'slug' => 'kategori-tersembunyi',
            'name' => 'Kategori Tersembunyi Dropdown',
            'sort_order' => 15,
            'show_in_dropdown' => false,
        ]);

        $response = $this->actingAs($dosen)->get(route('rekognisi.dosen.hub'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Kategori aktif & show_in_dropdown = true muncul
        $response->assertSee($catFirst->name);
        $response->assertSee($catSecond->name);
        $response->assertSee(route('dynamic-rekognisi.index', ['slug' => $catFirst->slug]), false);
        $response->assertSee(route('dynamic-rekognisi.index', ['slug' => $catSecond->slug]), false);

        // 2, 3, 4. Arsip, nonaktif, dan show_in_dropdown = false tidak muncul
        $response->assertDontSee($catArchived->name);
        $response->assertDontSee($catInactive->name);
        $response->assertDontSee($catHidden->name);
        $response->assertDontSee('data-dynamic-category="' . $catArchived->slug . '"', false);
        $response->assertDontSee('data-dynamic-category="' . $catInactive->slug . '"', false);
        $response->assertDontSee('data-dynamic-category="' . $catHidden->slug . '"', false);

        // 5. Urutan mengikuti sort_order (12 sebelum 20)
        $posFirst = strpos($html, 'data-dynamic-category="' . $catFirst->slug . '"');
        $posSecond = strpos($html, 'data-dynamic-category="' . $catSecond->slug . '"');
        $this->assertNotFalse($posFirst);
        $this->assertNotFalse($posSecond);
        $this->assertLessThan($posSecond, $posFirst, 'Urutan kategori dinamis di dropdown wajib mengikuti sort_order.');

        // 6. Sepuluh kategori bawaan tetap tersedia (9 di dropdown Hub + Rekognisi Lainnya di sidebar)
        $legacyRoutesInDropdown = [
            route('rekognisi.dosen'),
            route('publikasi.dosen'),
            route('hki.dosen'),
            route('penelitian.dosen'),
            route('pengabdian.dosen'),
            route('visiting-lecture.index'),
            route('penghargaan.index'),
            route('sertifikasi.index'),
            route('anggota-profesi.index'),
        ];
        foreach ($legacyRoutesInDropdown as $legacyUrl) {
            $response->assertSee($legacyUrl, false);
        }
        // Kategori ke-10 (Rekognisi Lainnya) tetap tersedia di navigasi sidebar
        $response->assertSee('Rekognisi Lainnya');
        $response->assertSee('/rekognisi-lainnya', false);

        // 7. Tidak ada duplikasi kategori dinamis maupun kategori bawaan di dropdown
        $this->assertSame(1, substr_count($html, 'data-dynamic-category="' . $catFirst->slug . '"'));
        $this->assertSame(1, substr_count($html, 'data-dynamic-category="' . $catSecond->slug . '"'));
        $this->assertSame(0, substr_count($html, 'data-dynamic-category="publikasi"'));
        $this->assertSame(0, substr_count($html, 'data-dynamic-category="rekognisi"'));
    }

    public function test_all_authorized_operational_roles_see_and_can_access_dynamic_category_dedicated_route(): void
    {
        $category = $this->createDynamicCategory([
            'slug' => 'narasumber-seminar',
            'name' => 'Narasumber Seminar',
            'description' => 'Kegiatan narasumber seminar akademik',
            'icon' => 'academic-cap',
            'accent_color' => '#006A71',
            'sort_order' => 11,
        ]);

        $section = FormSection::create([
            'form_definition_id' => $category->id,
            'slug' => 'info-utama',
            'title' => 'Informasi Utama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        FormField::create([
            'form_definition_id' => $category->id,
            'form_section_id' => $section->id,
            'field_key' => 'nama_acara',
            'label' => 'Nama Acara',
            'field_type' => 'text',
            'is_core' => false,
            'is_locked' => false,
            'is_required' => true,
            'is_visible' => true,
            'show_in_table' => true,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $roles = [
            $this->createUserWithRole('admin', 'admin.nav@yarsi.ac.id', false, false),
            $this->createUserWithRole('dosen', 'dosen.nav@yarsi.ac.id', false, true),
            $this->createUserWithRole('penanggung_jawab', 'pj.nav@yarsi.ac.id', false, true),
            $this->createUserWithRole('tendik', 'tendik.nav@yarsi.ac.id', false, true),
        ];

        $dedicatedUrl = route('dynamic-rekognisi.index', ['slug' => $category->slug]);
        $this->assertStringContainsString('/rekognisi-dinamis/narasumber-seminar', $dedicatedUrl);

        foreach ($roles as $user) {
            // Dropdown Hub menampilkan kategori dinamis dengan route khusus
            $this->actingAs($user)
                ->get(route('rekognisi.dosen.hub'))
                ->assertStatus(200)
                ->assertSee($category->name)
                ->assertSee($dedicatedUrl, false);

            // Akses ke route khusus kategori dinamis menampilkan halaman daftar dinamis (bukan error 500, bukan halaman legacy)
            $this->actingAs($user)
                ->get($dedicatedUrl)
                ->assertStatus(200)
                ->assertSee($category->name)
                ->assertSee('+ Tambah Rekognisi')
                ->assertSee(route('rekognisi.dosen.hub'), false);
        }
    }

    public function test_unauthorized_roles_guest_super_admin_mode_and_legacy_slugs_are_protected(): void
    {
        $category = $this->createDynamicCategory([
            'slug' => 'editorial-board',
            'name' => 'Editorial Board',
            'sort_order' => 11,
        ]);

        $dedicatedUrl = route('dynamic-rekognisi.index', ['slug' => $category->slug]);

        // 1. Guest diarahkan ke login
        $this->get($dedicatedUrl)->assertRedirect(route('login'));

        // 2. Role tanpa permission tidak melihat kategori dinamis di dropdown dan ditolak 403 pada URL langsung
        $unauthorized = $this->createUserWithRole('dosen', 'observer.nav@yarsi.ac.id', false, false);
        $unauthorized->role = 'guest_observer';
        $this->actingAs($unauthorized)
            ->get(route('rekognisi.dosen.hub'))
            ->assertStatus(200)
            ->assertDontSee($category->name)
            ->assertDontSee('data-dynamic-category="' . $category->slug . '"', false);

        $this->actingAs($unauthorized)
            ->get($dedicatedUrl)
            ->assertStatus(403);

        // 3. Admin dalam mode Super Admin tetap terisolasi (dialihkan ke dashboard Super Admin)
        $superAdmin = $this->createUserWithRole('admin', 'sa.nav@yarsi.ac.id', true, false);
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get($dedicatedUrl)
            ->assertRedirect(route('super-admin.dashboard'));

        // 4. Slug kategori legacy (misal publikasi) tidak dilayani oleh route dinamis -> 404
        $dosen = $this->createUserWithRole('dosen', 'dosen.legacycheck@yarsi.ac.id', false, true);
        $this->actingAs($dosen)
            ->get('/rekognisi-dinamis/publikasi')
            ->assertStatus(404);

        // 5. Slug tidak dikenal -> 404
        $this->actingAs($dosen)
            ->get('/rekognisi-dinamis/tidak-ada-kategori')
            ->assertStatus(404);
    }

    public function test_archived_and_inactive_categories_blocked_from_direct_url_and_reappear_after_reactivate(): void
    {
        $dosen = $this->createUserWithRole('dosen', 'dosen.archivecheck@yarsi.ac.id', false, true);

        $category = $this->createDynamicCategory([
            'slug' => 'pembicara-undangan-khusus',
            'name' => 'Pembicara Undangan Khusus',
            'sort_order' => 11,
            'show_in_dropdown' => true,
        ]);

        $dedicatedUrl = route('dynamic-rekognisi.index', ['slug' => $category->slug]);

        // Awalnya aktif: tampil di dropdown & dapat diakses
        $this->actingAs($dosen)->get(route('rekognisi.dosen.hub'))->assertStatus(200)->assertSee($category->name);
        $this->actingAs($dosen)->get($dedicatedUrl)->assertStatus(200)->assertSee($category->name);

        // Arsipkan kategori -> hilang dari dropdown, listing tetap read-only (M2), dan create/store ditolak 403
        $category->archive();

        $this->actingAs($dosen)
            ->get(route('rekognisi.dosen.hub'))
            ->assertStatus(200)
            ->assertDontSee($category->name);

        $this->actingAs($dosen)
            ->get($dedicatedUrl)
            ->assertStatus(200)
            ->assertDontSee('id="btnTambahDynamicSubmission"', false);

        $this->actingAs($dosen)
            ->get(route('dynamic-rekognisi.create', ['slug' => $category->slug]))
            ->assertStatus(403);

        // Aktifkan kembali -> muncul kembali di dropdown & dapat diakses lagi untuk pengajuan baru
        $category->reactivate();

        $this->actingAs($dosen)
            ->get(route('rekognisi.dosen.hub'))
            ->assertStatus(200)
            ->assertSee($category->name)
            ->assertSee($dedicatedUrl, false);

        $this->actingAs($dosen)
            ->get($dedicatedUrl)
            ->assertStatus(200)
            ->assertSee($category->name)
            ->assertSee('+ Tambah Rekognisi');

        $this->actingAs($dosen)
            ->get(route('dynamic-rekognisi.create', ['slug' => $category->slug]))
            ->assertStatus(200);

        // Nonaktifkan tanpa arsip -> hilang dari dropdown & create ditolak 403
        $category->is_active = false;
        $category->save();

        $this->actingAs($dosen)
            ->get(route('rekognisi.dosen.hub'))
            ->assertStatus(200)
            ->assertDontSee($category->name);

        $this->actingAs($dosen)
            ->get(route('dynamic-rekognisi.create', ['slug' => $category->slug]))
            ->assertStatus(403);
    }

    public function test_public_navbar_removes_rekognisi_dropdown_while_preserving_public_pages_and_internal_dropdown(): void
    {
        // Landing page publik tetap dapat diakses (200) dan tidak memuat dropdown Rekognisi di navbar
        $landing = $this->get(route('landing.page'));
        $landing->assertStatus(200);
        $landing->assertDontSee('id="dropdown-menu"', false);
        $landing->assertDontSee('id="mobile-dropdown"', false);
        $landing->assertDontSee('toggleDropdown()', false);
        $landing->assertDontSee('toggleMobileDropdown()', false);

        // Tautan navigasi publik inti & grafik publik tetap tersedia
        $landing->assertSee('Beranda');
        $landing->assertSee('Tentang');
        $landing->assertSee('Visi-Misi');
        $landing->assertSee('Fitur');
        $landing->assertSee('Statistik');
        $landing->assertSee('/login', false);
        $landing->assertSee('Grafik Rekognisi', false);

        // Halaman publik daftar rekognisi tetap bisa diakses tanpa login (tidak dihapus)
        $this->get(route('daftar.rekognisi'))->assertStatus(200)->assertDontSee('id="dropdown-menu"', false);
        $this->get(route('publikasi'))->assertStatus(200)->assertDontSee('id="dropdown-menu"', false);

        // Dropdown internal setelah login tetap tersedia
        $dosen = $this->createUserWithRole('dosen', 'dosen.pubcheck@yarsi.ac.id', false, true);
        $this->actingAs($dosen)
            ->get(route('rekognisi.dosen.hub'))
            ->assertStatus(200)
            ->assertSee('id="dropdownBtn"', false)
            ->assertSee('id="dropdownJenisList"', false);
    }
}
