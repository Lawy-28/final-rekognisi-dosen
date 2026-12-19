<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminPanduanTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, bool $canSuperAdmin = false, ?string $nip = null): User
    {
        $user = User::create([
            'email' => $email,
            'password' => Hash::make('password123'),
            'auth_provider' => 'local',
        ]);
        $user->role = $role;
        $user->can_access_super_admin = $canSuperAdmin;
        $user->save();

        if ($role === 'admin') {
            Admin::create([
                'user_id' => $user->id,
                'nama_lengkap' => $canSuperAdmin ? 'Super Admin Uji' : 'Admin Biasa Uji',
                'foto_profile' => 'storage/images/profiles/profile.jpeg',
            ]);
        } else {
            Dosen::create([
                'user_id' => $user->id,
                'nama_lengkap' => ucfirst($role) . ' Uji',
                'nip' => $nip ?? '9990000001',
                'fakultas' => 'Fakultas Teknologi Informasi',
                'prodi' => 'Prodi Teknik Informatika',
                'foto_profile' => 'storage/images/profiles/profile.jpeg',
            ]);
        }

        return $user;
    }

    public function test_halaman_panduan_super_admin_dan_menu_sidebar_hanya_tersedia_pada_mode_super_admin(): void
    {
        $superAdmin = $this->makeUser('admin', 'sa.panduan@example.test', true);

        // 1. Dalam mode Super Admin: halaman /super-admin/panduan dapat dibuka & sidebar menampilkan menu Panduan aktif
        $resp = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.panduan.index'));

        $resp->assertStatus(200);
        $html = $resp->getContent();

        $this->assertStringContainsString('Panduan Super Admin', $html);
        $this->assertStringContainsString('Pelajari cara menggunakan fitur dan mengelola konfigurasi sistem melalui Mode Super Admin.', $html);
        $this->assertStringContainsString('Panduan Penggunaan Super Admin', $html);
        $this->assertStringContainsString('Lihat Panduan', $html);
        $this->assertStringContainsString('id="saSidebarPanduanLink"', $html);

        // Pastikan menu Panduan terpisah oleh divider & judul kelompok "Informasi & Bantuan" setelah Form Builder
        $posFormBuilder = strpos($html, 'id="saAddDynamicCategoryLink"');
        $posDivider = strpos($html, 'class="sa-sidebar-section-divider"');
        $posGroupLabel = strpos($html, 'Informasi &amp; Bantuan');
        $posPanduan = strpos($html, 'id="saSidebarPanduanLink"');
        $this->assertNotFalse($posFormBuilder);
        $this->assertNotFalse($posDivider);
        $this->assertNotFalse($posGroupLabel);
        $this->assertNotFalse($posPanduan);
        $this->assertGreaterThan($posFormBuilder, $posDivider, 'Garis pemisah harus berada setelah Form Builder.');
        $this->assertGreaterThan($posDivider, $posGroupLabel, 'Judul Informasi & Bantuan harus berada setelah garis pemisah.');
        $this->assertGreaterThan($posGroupLabel, $posPanduan, 'Menu Panduan harus berada di bawah judul Informasi & Bantuan.');

        // Pastikan komponen tutorial interaktif Super Admin dimuat dengan state terpisah
        $this->assertStringContainsString('sa_guided_tutorial_state_v1', $html);
        $this->assertStringContainsString('window.SuperAdminTutorial', $html);
        // Pastikan tutorial operasional tidak dimuat di mode Super Admin
        $this->assertStringNotContainsString('window.GuidedTutorial =', $html);
    }

    public function test_informasi_panduan_dan_tutorial_interaktif_super_admin_konsisten_dan_lengkap(): void
    {
        $superAdmin = $this->makeUser('admin', 'sa.konten@example.test', true);

        $resp = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.panduan.index'));

        $resp->assertStatus(200);
        $html = $resp->getContent();

        // Pop-up pilihan memiliki kedua opsi (kiri: Informasi Panduan, kanan: Panduan Pengguna Interaktif)
        $this->assertStringContainsString('id="saPanduanChooserModal"', $html);
        $this->assertStringContainsString('id="btnSaPilihInformasiPanduan"', $html);
        $this->assertStringContainsString('Buka Informasi Panduan', $html);
        $this->assertStringContainsString('id="btnSaPilihPanduanPengguna"', $html);
        $this->assertStringContainsString('Pilih Tutorial Interaktif', $html);

        // Ekstrak JSON langkah Informasi Panduan Super Admin dan pastikan konsisten dengan badge & indikator
        $matched = preg_match('/const saPanduanSteps = (\[.*?\]);/s', $html, $m);
        $this->assertSame(1, $matched);
        $steps = json_decode($m[1], true);
        $this->assertIsArray($steps);
        $this->assertCount(8, $steps);

        $this->assertStringContainsString('8 Langkah', $html);
        $this->assertStringContainsString('Langkah 1 dari 8', $html);

        foreach ($steps as $idx => $step) {
            $this->assertStringStartsWith('Langkah ' . ($idx + 1) . ' dari 8 • ', $step['badge']);
            $this->assertCount(4, $step['items']);
        }

        // Materi utama Super Admin tercakup akurat
        $stepsText = json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        foreach ([
            'Mengenal Mode Super Admin',
            'Dashboard Super Admin',
            'Manajemen Sidebar',
            'Konfigurasi UI',
            'Warna Background',
            'Form Builder',
            'Jenis Rekognisi Dinamis',
            'Kembali ke Mode Admin',
        ] as $keyword) {
            $this->assertStringContainsString($keyword, $stepsText);
        }

        // Seluruh 6 Tutorial Interaktif Super Admin (total 37 langkah) tersedia & badge konsisten dengan definisi JS
        $this->assertStringContainsString('sapc-tour-list', $html);

        $expectedTours = [
            'sa-dashboard-nav' => 6,
            'sa-sidebar-menus' => 6,
            'sa-ui-settings' => 7,
            'sa-background-color' => 4,
            'sa-form-builder' => 8,
            'sa-dynamic-categories' => 6,
        ];

        $totalInteractiveSteps = 0;
        foreach ($expectedTours as $tourId => $expectedCount) {
            $this->assertStringContainsString("data-sa-tour-card=\"{$tourId}\"", $html);
            $this->assertStringContainsString("mulaiSaTutorialInteraktif('{$tourId}')", $html);
            $this->assertStringContainsString("'{$tourId}'", $html);
            $this->assertStringContainsString("{$expectedCount} Langkah", $html);

            // Hitung jumlah objek langkah (pathMatch:) pada blok JS masing-masing tour
            $pattern = "/'" . preg_quote($tourId, '/') . "':\s*\{.*?steps:\s*\[(.*?)\]\s*\}/s";
            $this->assertSame(1, preg_match($pattern, $html, $tourMatch), "Definisi JS untuk tour {$tourId} harus tersedia.");
            $stepCount = preg_match_all('/pathMatch:/', $tourMatch[1]);
            $this->assertSame($expectedCount, $stepCount, "Jumlah langkah JS untuk {$tourId} harus cocok dengan badge ({$expectedCount} Langkah).");
            $totalInteractiveSteps += $stepCount;
        }
        $this->assertSame(37, $totalInteractiveSteps, 'Total langkah seluruh 6 tutorial interaktif harus 37 langkah.');

        // Kontrol navigasi Informasi Panduan lengkap
        $this->assertStringContainsString('id="btnSaSkipPanduan"', $html);
        $this->assertStringContainsString('id="btnSaPrevPanduan"', $html);
        $this->assertStringContainsString('id="btnSaNextPanduan"', $html);
    }

    public function test_hak_akses_ditolak_untuk_guest_role_operasional_dan_admin_mode_biasa(): void
    {
        $superAdmin = $this->makeUser('admin', 'sa.auth@example.test', true);
        $regularAdmin = $this->makeUser('admin', 'admin.biasa@example.test', false);
        $dosen = $this->makeUser('dosen', 'dosen.sa@example.test', false, '9990000011');
        $tendik = $this->makeUser('tendik', 'tendik.sa@example.test', false, '9990000012');
        $pj = $this->makeUser('penanggung_jawab', 'pj.sa@example.test', false, '9990000013');

        // 1. Guest diarahkan ke login
        $this->get(route('super-admin.panduan.index'))->assertRedirect(route('login'));

        // 2. Dosen, Tendik, PJ, Admin biasa ditolak (403)
        foreach ([$dosen, $tendik, $pj, $regularAdmin] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('super-admin.panduan.index'))
                ->assertStatus(403);
        }

        // 3. Admin berizin Super Admin namun sedang berada di Mode Admin biasa ditolak mengakses /super-admin/panduan
        $respAdminMode = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'admin'])
            ->get(route('super-admin.panduan.index'));
        $this->assertNotEquals(200, $respAdminMode->getStatusCode());

        // 4. Sidebar pada Mode Admin biasa, Dosen, Tendik, dan PJ TIDAK menampilkan menu Panduan Super Admin maupun engine tutorial SA
        foreach ([$regularAdmin, $dosen, $tendik, $pj] as $operationalUser) {
            $sdResp = $this->actingAs($operationalUser)->get(route('sumber.daya'));
            $sdResp->assertStatus(200);
            $sdResp->assertDontSee('id="saSidebarPanduanLink"', false);
            $sdResp->assertDontSee('sa_guided_tutorial_state_v1', false);
        }
    }

    public function test_regresi_engine_tutorial_interaktif_scroll_viewport_cleanup_dan_target_halaman_super_admin(): void
    {
        $superAdmin = $this->makeUser('admin', 'sa.regresi@example.test', true);

        // 1. Pastikan engine tutorial memuat mekanisme scroll tracking, visualViewport, ResizeObserver, rAF settle, dan cleanup navigasi manual
        $panduanHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.panduan.index'))
            ->assertStatus(200)
            ->getContent();

        foreach ([
            "window.addEventListener('scroll', onGlobalScrollOrResize",
            "window.addEventListener('scrollend', onGlobalScrollOrResize",
            'window.visualViewport.addEventListener',
            'new ResizeObserver',
            'startSettleLoop',
            'onSidebarManualClick',
            'expectingNavigation',
            'detachDynamicListeners',
        ] as $mechanism) {
            $this->assertStringContainsString($mechanism, $panduanHtml);
        }

        // 2. Pastikan seluruh halaman target dari 6 tutorial (37 langkah) dapat diakses 200 & memuat seluruh elemen target yang disorot
        $targetPages = [
            route('super-admin.dashboard') => [
                'id="separator-sidebar"',
                'sa-command-bar',
                'sa-btn-return-admin',
                'aria-label="Ringkasan Konfigurasi Sistem"',
                'aria-label="Distribusi Formulir per Kategori"',
                'aria-label="Status Konfigurasi Tampilan Dashboard"',
                'aria-label="Modul Konfigurasi Sistem"',
                'id="saSidebarPanduanLink"',
            ],
            route('super-admin.sidebar-menus.index') => [
                'aria-label="Statistik Menu Sidebar"',
                'openCreateModal(null)',
                'sa-menu-table',
                'sa-governance-note',
            ],
            route('super-admin.ui-settings.index') => [
                'aria-label="Pratinjau Tampilan Dashboard"',
                'aria-label="Visibilitas Fitur dan Komponen"',
                'id="cardsPerPageInput"',
                'aria-label="Konfigurasi Widget Dashboard"',
                'sa-cards-table',
                'aria-label="Konten dan Label Halaman"',
                'sa-save-bar',
                'sa-reset-box',
            ],
            route('super-admin.background-color.index') => [
                'sa-color-stack',
                'sa-color-card',
                'sa-preset-grid',
                'id="bgHexInput"',
                'id="bgColorPicker"',
                'sa-btn-primary',
                'sa-btn-default',
            ],
            route('super-admin.form-builder.publikasi') => [
                'aria-label="Ringkasan Kategori Formulir"',
                'aria-label="Pratinjau Formulir"',
                'aria-label="Pengelolaan Section Formulir"',
                'aria-label="Daftar Field Formulir"',
                'sa-field-table',
                'sa-cat-stats',
            ],
            route('super-admin.form-builder.categories.index') => [
                'aria-label="Daftar Jenis Rekognisi Dinamis Aktif"',
                'id="btnOpenCreateCategoryModal"',
                'aria-label="10 Kategori Rekognisi Bawaan"',
                'id="saAddDynamicCategoryLink"',
            ],
        ];

        foreach ($targetPages as $url => $expectedMarkers) {
            $pageHtml = $this->actingAs($superAdmin)
                ->withSession(['active_mode' => 'super_admin'])
                ->get($url)
                ->assertStatus(200)
                ->getContent();

            foreach ($expectedMarkers as $marker) {
                $this->assertStringContainsString($marker, $pageHtml, "Halaman {$url} harus memuat target '{$marker}'");
            }
        }
    }

    public function test_selector_highlight_form_builder_langkah_7_dan_kategori_dinamis_langkah_3_4_pada_semua_kondisi_data(): void
    {
        $superAdmin = $this->makeUser('admin', 'sa.selector@example.test', true);

        // 1. Verifikasi definisi selector baru pada Panduan Form Builder (langkah 7) dan Jenis Rekognisi Dinamis (langkah 3 & 4)
        $panduanHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.panduan.index'))
            ->assertStatus(200)
            ->getContent();

        // Form Builder langkah 7 menargetkan wrapper tombol aksi (td:last-child > div), bukan seluruh sel td
        $this->assertStringContainsString(
            'section[aria-label="Daftar Field Formulir"] .sa-field-table tbody td:last-child > div:has(.sa-act-danger), section[aria-label="Daftar Field Formulir"] .sa-field-table tbody td:last-child > div:has(.sa-act-amber), section[aria-label="Daftar Field Formulir"] .sa-field-table tbody td:last-child > div:has(.sa-act-emerald), section[aria-label="Daftar Field Formulir"] .sa-field-table tbody tr:first-of-type td:last-child > div',
            $panduanHtml
        );
        $this->assertStringNotContainsString(
            'tbody tr:first-of-type td:last-child, section[aria-label="Daftar Field Formulir"]',
            $panduanHtml
        );

        // Jenis Rekognisi Dinamis langkah 3: tabel kategori aktif -> fallback ke tombol + Tambah Jenis Rekognisi (bukan seluruh panel)
        $this->assertStringContainsString(
            "selector: 'section[aria-label=\"Daftar Jenis Rekognisi Dinamis Aktif\"] table, #btnOpenCreateCategoryModal'",
            $panduanHtml
        );

        // Jenis Rekognisi Dinamis langkah 4: panel Arsip -> tombol Arsipkan -> header halaman arsip (bukan panel Aktif / sama dengan langkah 3)
        $this->assertStringContainsString(
            "selector: 'section[aria-label=\"Arsip Jenis Rekognisi Dinamis\"], section[aria-label=\"Daftar Jenis Rekognisi Dinamis Aktif\"] .sa-act-amber, main .max-w-7xl > div.flex.items-center.justify-between > div.min-w-0'",
            $panduanHtml
        );
        $this->assertStringNotContainsString(
            "section[aria-label=\"Arsip Jenis Rekognisi Dinamis\"], section[aria-label=\"Daftar Jenis Rekognisi Dinamis Aktif\"]'",
            $panduanHtml
        );

        // 2. Form Builder kondisi default (field inti + field opsional) dan saat custom field tersedia
        $fbDefaultHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('sa-act-btn sa-act-neutral', $fbDefaultHtml);
        $this->assertStringContainsString('sa-act-btn sa-act-amber', $fbDefaultHtml);

        $definition = \App\Models\FormDefinition::where('slug', 'publikasi')->firstOrFail();
        $section = $definition->sections()->first();
        \App\Models\FormField::create([
            'form_definition_id' => $definition->id,
            'form_section_id' => $section?->id,
            'field_key' => 'custom_uji_tutorial',
            'label' => 'Catatan Uji Tutorial',
            'field_type' => 'text',
            'sort_order' => 99,
            'is_core' => false,
            'is_locked_required' => false,
            'is_required' => false,
            'is_visible' => true,
            'is_active' => true,
            'show_in_table' => false,
        ]);

        $fbCustomHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('sa-act-btn sa-act-danger', $fbCustomHtml);

        // 3. Jenis Rekognisi Dinamis kondisi kosong (belum ada kategori aktif maupun arsip)
        $catEmptyHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.categories.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('id="btnOpenCreateCategoryModal"', $catEmptyHtml);
        $this->assertStringContainsString('dan arsip jenis rekognisi tambahan', $catEmptyHtml);
        $this->assertStringNotContainsString('<section class="sa-panel" style="border-color: #FDE68A;" aria-label="Arsip Jenis Rekognisi Dinamis">', $catEmptyHtml);
        $this->assertStringNotContainsString('<table style="width: 100%; border-collapse: collapse; font-size: 13px;">', $catEmptyHtml);

        // 4. Jenis Rekognisi Dinamis saat kategori aktif tersedia
        $activeCat = \App\Models\FormDefinition::create([
            'category' => 'reviewer-uji-tutorial',
            'slug' => 'reviewer-uji-tutorial',
            'name' => 'Reviewer Uji Tutorial',
            'description' => 'Kategori uji aktif',
            'is_system' => false,
            'is_active' => true,
            'icon' => 'document-badge',
            'accent_color' => '#006A71',
            'sort_order' => 11,
            'show_in_dropdown' => true,
            'schema_version' => 1,
        ]);

        $catActiveHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.categories.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('<table style="width: 100%; border-collapse: collapse; font-size: 13px;">', $catActiveHtml);
        $this->assertStringContainsString('Kelola Form', $catActiveHtml);
        $this->assertStringContainsString('Arsipkan', $catActiveHtml);
        $this->assertStringNotContainsString('<section class="sa-panel" style="border-color: #FDE68A;" aria-label="Arsip Jenis Rekognisi Dinamis">', $catActiveHtml);

        // 5. Jenis Rekognisi Dinamis saat kategori arsip tersedia
        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->patch(route('super-admin.form-builder.categories.archive', ['formDefinition' => $activeCat]))
            ->assertRedirect();

        $catArchivedHtml = $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.categories.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('<section class="sa-panel" style="border-color: #FDE68A;" aria-label="Arsip Jenis Rekognisi Dinamis">', $catArchivedHtml);
        $this->assertStringContainsString('Lihat Form', $catArchivedHtml);
        $this->assertStringContainsString('Aktifkan Kembali', $catArchivedHtml);
    }
}
