<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NavigationSmoothnessOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $user = new User();
        $user->id = 2;
        $user->email = 'superadmin.nav@yarsi.ac.id';
        $user->password = Hash::make('TestPass123!');
        $user->role = 'admin';
        $user->auth_provider = 'local';
        $user->can_access_super_admin = true;
        $user->save();

        Admin::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Admin FTI',
            'email' => $user->email,
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'telepon' => '081234567890',
        ]);

        return $user;
    }

    private function createDosen(string $email = 'dosen.nav@yarsi.ac.id'): User
    {
        $user = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 'dosen',
            'auth_provider' => 'local',
            'can_access_super_admin' => false,
        ]);

        Dosen::forceCreate([
            'user_id' => $user->id,
            'nama_lengkap' => 'Dr. Navigasi Halus',
            'nip' => (string) random_int(1000000000, 9999999999),
            'fakultas' => 'Fakultas Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
        ]);

        return $user;
    }

    public function test_p0_navbar_view_composer_queries_notifikasi_once_per_request_and_renders_accurate_badge(): void
    {
        $dosen = $this->createDosen();

        Notifikasi::create([
            'user_id' => $dosen->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Notifikasi uji P0 unread',
            'status' => 'unread',
            'url' => 'dashboard',
        ]);

        Notifikasi::create([
            'user_id' => $dosen->id,
            'nama_pengirim' => 'Admin FTI',
            'profile_pengirim' => 'storage/images/profiles/profile.jpeg',
            'komentar' => 'Notifikasi uji P0 read',
            'status' => 'read',
            'url' => 'dashboard',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($dosen)->get(route('home'));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertStatus(200)
            ->assertSee('Notifikasi uji P0 unread')
            ->assertSee('Notifikasi uji P0 read');

        $notifikasiQueries = array_values(array_filter(
            $queries,
            fn (array $q) => str_contains(strtolower($q['query']), 'from "notifikasi"')
                || str_contains(strtolower($q['query']), 'from `notifikasi`')
        ));

        // Hanya 1 query notifikasi (hanya untuk components.navbar, tidak berulang per partial dan tanpa query count terpisah)
        $this->assertCount(1, $notifikasiQueries);
    }

    public function test_p0_chart_js_loads_conditionally_and_p1_sidebar_preload_guard_is_present(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $dosen = $this->createDosen('dosen.chart.nav@yarsi.ac.id');

        // 1. Dashboard & Landing Page MEMUAT Chart.js + P1 preload + P2 fade-in & reduced-motion
        $this->actingAs($dosen)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('https://cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('flowbite.min.js" defer', false)
            ->assertSee('jquery.min.js"></script>', false)
            ->assertSee('sidebar-preload-style', false)
            ->assertSee('[x-cloak]', false)
            ->assertSee('yarsiMainFadeIn', false)
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSee('transition: width 300ms cubic-bezier(0.4, 0, 0.2, 1);', false);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('https://cdn.jsdelivr.net/npm/chart.js', false);

        // 2. Halaman non-grafik (Publikasi & Form Builder) TIDAK memuat Chart.js
        $this->actingAs($dosen)
            ->get(route('publikasi.dosen'))
            ->assertStatus(200)
            ->assertDontSee('https://cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('sidebar-preload-style', false);

        $this->actingAs($superAdmin)
            ->withSession(['active_mode' => 'super_admin'])
            ->get(route('super-admin.form-builder.publikasi'))
            ->assertStatus(200)
            ->assertDontSee('https://cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('sidebar-preload-style', false);
    }

    public function test_closed_sidebar_state_persists_without_premature_preload_release_across_pages(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $dosen = $this->createDosen('dosen.sidebar.closed@yarsi.ac.id');

        $pages = [
            $this->actingAs($dosen)->get(route('home')),
            $this->actingAs($dosen)->get(route('publikasi.dosen')),
            $this->actingAs($superAdmin)
                ->withSession(['active_mode' => 'super_admin'])
                ->get(route('super-admin.form-builder.publikasi')),
        ];

        foreach ($pages as $response) {
            $response->assertStatus(200)
                ->assertSee("document.addEventListener('alpine:initialized', releaseSidebarPreload", false)
                ->assertSee('html.sidebar-init-collapsed #separator-sidebar [x-show="sidebarOpen"]', false)
                ->assertSee("localStorage.getItem('sidebarOpen') !== 'false'", false)
                ->assertSee(":class=\"sidebarOpen ? 'w-56' : 'w-0 md:w-16'\"", false)
                ->assertSee('#separator-sidebar:not(.w-56)', false)
                ->assertSee('width: 4rem !important;', false)
                ->assertDontSee('sm:w-16', false)
                ->assertDontSee('transition-[width]', false);
        }
    }
}
