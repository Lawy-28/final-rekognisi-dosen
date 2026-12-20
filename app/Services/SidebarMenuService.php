<?php

namespace App\Services;

use App\Models\SidebarMenu;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class SidebarMenuService
{
    public const CACHE_KEY = 'dynamic_sidebar_menus_v1';

    /**
     * Daftar 6 menu sistem bawaan (digunakan oleh seeder & fallback aman).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultSystemMenuDefinitions(): array
    {
        return [
            [
                'slug' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'route_name' => 'home',
                'url' => '/home',
                'active_patterns' => ['home'],
                'roles' => null,
                'sort_order' => 1,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'dosen',
                'label' => 'Dosen',
                'icon' => 'users',
                'route_name' => 'kelola.dosen',
                'url' => '/kelola-dosen',
                'active_patterns' => ['kelola.dosen', 'detail.dosen', 'kelola-dosen*', 'detail-dosen*'],
                'roles' => null,
                'sort_order' => 2,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'rekognisi-dosen',
                'label' => 'Rekognisi Dosen',
                'icon' => 'document-badge',
                'route_name' => 'rekognisi.dosen.hub',
                'url' => '/rekognisi-dosen-hub',
                'active_patterns' => [
                    'rekognisi.dosen.*',
                    'rekognisi-dosen*',
                    'detail-rekognisi*',
                    'publikasi-dosen*',
                    'detail-publikasi*',
                    'hki-dosen*',
                    'detail-hki*',
                    'penelitian-dosen*',
                    'detail-penelitian*',
                    'pengabdian-dosen*',
                    'detail-pengabdian*',
                    'penghargaan*',
                    'detail-penghargaan*',
                    'sertifikasi*',
                    'detail-sertifikasi*',
                    'anggota-profesi*',
                    'detail-anggota-profesi*',
                    'visiting-lecture*',
                    'detail-visiting-lecture*',
                    'rekognisi-dinamis*',
                    'dynamic-rekognisi.*',
                ],
                'roles' => null,
                'sort_order' => 3,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'rekognisi-lainnya',
                'label' => 'Rekognisi Lainnya',
                'icon' => 'document-text',
                'route_name' => 'rekognisi-lainnya.index',
                'url' => '/rekognisi-lainnya',
                'active_patterns' => ['rekognisi-lainnya*', 'detail-rekognisi-lainnya*'],
                'roles' => null,
                'sort_order' => 4,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'data-kepegawaian',
                'label' => 'Data Kepegawaian',
                'icon' => 'briefcase',
                'route_name' => 'kepegawaian.index',
                'url' => '/kepegawaian',
                'active_patterns' => ['kepegawaian.*', 'kepegawaian*'],
                'roles' => null,
                'sort_order' => 5,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'sumber-daya',
                'label' => 'Sumber Daya',
                'icon' => 'folder',
                'route_name' => 'sumber.daya',
                'url' => '/sumber-daya',
                'active_patterns' => ['sumber.daya', 'sumber-daya*'],
                'roles' => null,
                'sort_order' => 6,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'visi-misi',
                'label' => 'Visi Misi',
                'icon' => 'building',
                'route_name' => 'visi.misi',
                'url' => '/visi-misi',
                'active_patterns' => ['visi.misi', 'visi-misi*'],
                'roles' => ['admin'],
                'sort_order' => 7,
                'is_active' => true,
                'is_system' => true,
            ],
        ];
    }

    /**
     * Whitelist ikon aman yang boleh dipilih Super Admin (tidak menerima SVG/HTML mentah).
     *
     * @return array<string, string>
     */
    public static function availableIcons(): array
    {
        return [
            'dashboard' => 'Dashboard (Pie Chart)',
            'users' => 'Pengguna / Dosen',
            'document-badge' => 'Dokumen Rekognisi',
            'document-text' => 'Dokumen Teks',
            'folder' => 'Folder / Sumber Daya',
            'building' => 'Institusi / Visi Misi',
            'book' => 'Buku / Publikasi',
            'award' => 'Penghargaan / Sertifikasi',
            'academic-cap' => 'Akademik / Visiting Lecture',
            'briefcase' => 'Profesi / Organisasi',
            'chart-bar' => 'Grafik / Laporan',
            'clipboard' => 'Daftar / Formulir',
            'layers' => 'Kategori / Grup Menu',
            'star' => 'Bintang / Unggulan',
            'shield' => 'Keamanan / Validasi',
            'chat-bubble' => 'Laporan & Saran',
            'link' => 'Tautan Internal',
        ];
    }

    /**
     * Whitelist route internal operasional yang valid untuk tujuan menu sidebar.
     *
     * @return array<string, array{label: string, url: string, patterns: array<int, string>}>
     */
    public static function availableRoutes(): array
    {
        return [
            'home' => [
                'label' => 'Dashboard (/home)',
                'url' => '/home',
                'patterns' => ['home'],
            ],
            'kelola.dosen' => [
                'label' => 'Data Dosen (/kelola-dosen)',
                'url' => '/kelola-dosen',
                'patterns' => ['kelola.dosen', 'detail.dosen', 'kelola-dosen*', 'detail-dosen*'],
            ],
            'rekognisi.dosen.hub' => [
                'label' => 'Hub Rekognisi Dosen (/rekognisi-dosen-hub)',
                'url' => '/rekognisi-dosen-hub',
                'patterns' => [
                    'rekognisi.dosen.*',
                    'rekognisi-dosen*',
                    'detail-rekognisi*',
                    'publikasi-dosen*',
                    'detail-publikasi*',
                    'hki-dosen*',
                    'detail-hki*',
                    'penelitian-dosen*',
                    'detail-penelitian*',
                    'pengabdian-dosen*',
                    'detail-pengabdian*',
                    'penghargaan*',
                    'detail-penghargaan*',
                    'sertifikasi*',
                    'detail-sertifikasi*',
                    'anggota-profesi*',
                    'detail-anggota-profesi*',
                    'visiting-lecture*',
                    'detail-visiting-lecture*',
                    'rekognisi-dinamis*',
                    'dynamic-rekognisi.*',
                ],
            ],
            'rekognisi.dosen' => [
                'label' => 'Rekognisi (/rekognisi-dosen)',
                'url' => '/rekognisi-dosen',
                'patterns' => ['rekognisi.dosen', 'rekognisi-dosen', 'detail-rekognisi*'],
            ],
            'publikasi.dosen' => [
                'label' => 'Publikasi Dosen (/publikasi-dosen)',
                'url' => '/publikasi-dosen',
                'patterns' => ['publikasi.dosen', 'publikasi-dosen*', 'detail-publikasi*'],
            ],
            'hki.dosen' => [
                'label' => 'Hak Kekayaan Intelektual (/hki-dosen)',
                'url' => '/hki-dosen',
                'patterns' => ['hki.dosen', 'hki-dosen*', 'detail-hki*'],
            ],
            'penelitian.dosen' => [
                'label' => 'Penelitian Dosen (/penelitian-dosen)',
                'url' => '/penelitian-dosen',
                'patterns' => ['penelitian.dosen', 'penelitian-dosen*', 'detail-penelitian*'],
            ],
            'pengabdian.dosen' => [
                'label' => 'Pengabdian Dosen (/pengabdian-dosen)',
                'url' => '/pengabdian-dosen',
                'patterns' => ['pengabdian.dosen', 'pengabdian-dosen*', 'detail-pengabdian*'],
            ],
            'penghargaan.index' => [
                'label' => 'Penghargaan (/penghargaan)',
                'url' => '/penghargaan',
                'patterns' => ['penghargaan.*', 'penghargaan*', 'detail-penghargaan*'],
            ],
            'sertifikasi.index' => [
                'label' => 'Sertifikasi (/sertifikasi)',
                'url' => '/sertifikasi',
                'patterns' => ['sertifikasi.*', 'sertifikasi*', 'detail-sertifikasi*'],
            ],
            'visiting-lecture.index' => [
                'label' => 'Visiting Lecture (/visiting-lecture)',
                'url' => '/visiting-lecture',
                'patterns' => ['visiting-lecture.*', 'visiting-lecture*', 'detail-visiting-lecture*'],
            ],
            'anggota-profesi.index' => [
                'label' => 'Anggota Profesi (/anggota-profesi)',
                'url' => '/anggota-profesi',
                'patterns' => ['anggota-profesi.*', 'anggota-profesi*', 'detail-anggota-profesi*'],
            ],
            'rekognisi-lainnya.index' => [
                'label' => 'Rekognisi Lainnya (/rekognisi-lainnya)',
                'url' => '/rekognisi-lainnya',
                'patterns' => ['rekognisi-lainnya*', 'detail-rekognisi-lainnya*'],
            ],
            'sumber.daya' => [
                'label' => 'Sumber Daya (/sumber-daya)',
                'url' => '/sumber-daya',
                'patterns' => ['sumber.daya', 'sumber-daya*'],
            ],
            'visi.misi' => [
                'label' => 'Visi Misi (/visi-misi)',
                'url' => '/visi-misi',
                'patterns' => ['visi.misi', 'visi-misi*'],
            ],
            'feedback-reports.index' => [
                'label' => 'Laporan & Saran (/laporan-saran)',
                'url' => '/laporan-saran',
                'patterns' => ['feedback-reports.*', 'laporan-saran*'],
            ],
            'kepegawaian.index' => [
                'label' => 'Data Kepegawaian (/kepegawaian)',
                'url' => '/kepegawaian',
                'patterns' => ['kepegawaian.*', 'kepegawaian*'],
            ],
            'profile' => [
                'label' => 'Profil Pengguna (/profile)',
                'url' => '/profile',
                'patterns' => ['profile'],
            ],
        ];
    }

    /**
     * Daftar role operasional yang dapat diatur visibilitas menunya.
     *
     * @return array<string, string>
     */
    public static function availableRoles(): array
    {
        return [
            'admin' => 'Admin',
            'dosen' => 'Dosen',
            'penanggung_jawab' => 'Penanggung Jawab',
            'tendik' => 'Tendik',
        ];
    }

    /**
     * Periksa apakah route name valid dan berada di whitelist internal.
     */
    public static function isAllowedRouteName(?string $routeName): bool
    {
        if ($routeName === null || $routeName === '') {
            return false;
        }

        $routes = self::availableRoutes();

        return array_key_exists($routeName, $routes) && Route::has($routeName);
    }

    /**
     * Resolve metadata route internal dari whitelist berdasarkan route_name atau internal path.
     * Mengembalikan null jika tidak valid atau berupa URL eksternal/berbahaya.
     *
     * @return array{route_name: string, url: string, patterns: array<int, string>}|null
     */
    public static function resolveAllowedTarget(?string $routeName, ?string $url = null): ?array
    {
        $routes = self::availableRoutes();

        if (!empty($routeName)) {
            $routeName = trim($routeName);
            if (!array_key_exists($routeName, $routes) || !Route::has($routeName)) {
                return null;
            }

            return [
                'route_name' => $routeName,
                'url' => $routes[$routeName]['url'],
                'patterns' => $routes[$routeName]['patterns'],
            ];
        }

        if (!empty($url)) {
            $url = trim($url);
            // Tolak protokol eksternal, protocol-relative, atau skema berbahaya
            if (preg_match('/^(https?:|javascript:|data:|vbscript:|\/\/)/i', $url)) {
                return null;
            }
            if (!str_starts_with($url, '/')) {
                return null;
            }

            foreach ($routes as $name => $meta) {
                if ($meta['url'] === $url && Route::has($name)) {
                    return [
                        'route_name' => $name,
                        'url' => $meta['url'],
                        'patterns' => $meta['patterns'],
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Ambil daftar menu sidebar aktif yang sudah difilter untuk role user.
     * Menyediakan fallback aman jika pembacaan database gagal.
     */
    public static function getMenusForUser(?User $user): Collection
    {
        if (!$user) {
            return collect();
        }

        $role = $user->role;

        try {
            $allParents = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
                return SidebarMenu::query()
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->with(['activeChildren'])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            });

            $visible = $allParents
                ->filter(fn (SidebarMenu $menu) => $menu->isVisibleForRole($role))
                ->map(function (SidebarMenu $menu) use ($role) {
                    $visibleChildren = $menu->activeChildren
                        ->filter(fn (SidebarMenu $child) => $child->isVisibleForRole($role))
                        ->values();

                    $cloned = clone $menu;
                    $cloned->setRelation('activeChildren', $visibleChildren);

                    return $cloned;
                })
                ->filter(function (SidebarMenu $menu) {
                    // Jika menu grup tidak memiliki route/url dan seluruh submenunya tersembunyi, sembunyikan juga
                    if (empty($menu->route_name) && empty($menu->url) && $menu->activeChildren->isEmpty()) {
                        return false;
                    }

                    return true;
                })
                ->values();

            return self::injectAdminFeedbackMenu($visible, $role, $user->isInSuperAdminMode());
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat konfigurasi sidebar dinamis dari database, menggunakan fallback bawaan.', [
                'error' => $e->getMessage(),
            ]);

            return self::injectAdminFeedbackMenu(self::fallbackMenusForRole($role), $role, $user->isInSuperAdminMode());
        }
    }

    /**
     * Sisipkan menu sistem "Laporan & Saran" tepat di bawah "Visi Misi" khusus Admin FTI operasional
     * tanpa mengubah atau mereset data konfigurasi sidebar dinamis yang sudah ada di database.
     */
    private static function injectAdminFeedbackMenu(Collection $menus, ?string $role, bool $isSuperAdminMode): Collection
    {
        if ($role !== 'admin' || $isSuperAdminMode) {
            return $menus;
        }

        $alreadyExists = $menus->contains(function (SidebarMenu $menu): bool {
            return $menu->slug === 'laporan-saran' || $menu->route_name === 'feedback-reports.index';
        });

        if ($alreadyExists) {
            return $menus;
        }

        $feedbackMenu = new SidebarMenu();
        $feedbackMenu->forceFill([
            'slug' => 'laporan-saran',
            'label' => 'Laporan & Saran',
            'icon' => 'chat-bubble',
            'route_name' => 'feedback-reports.index',
            'url' => '/laporan-saran',
            'active_patterns' => ['feedback-reports.*', 'laporan-saran*'],
            'roles' => ['admin'],
            'sort_order' => 8,
            'is_active' => true,
            'is_system' => true,
        ]);
        $feedbackMenu->setRelation('activeChildren', collect());

        $result = collect();
        $inserted = false;

        foreach ($menus as $menu) {
            $result->push($menu);
            if (! $inserted && ($menu->slug === 'visi-misi' || $menu->route_name === 'visi.misi')) {
                $result->push($feedbackMenu);
                $inserted = true;
            }
        }

        if (! $inserted) {
            $result->push($feedbackMenu);
        }

        return $result->values();
    }

    /**
     * Fallback aman berdasarkan 6 menu sistem bawaan apabila database tidak dapat dibaca.
     */
    public static function fallbackMenusForRole(?string $role): Collection
    {
        return collect(self::defaultSystemMenuDefinitions())
            ->map(function (array $def) {
                $menu = new SidebarMenu();
                $menu->forceFill([
                    'slug' => $def['slug'],
                    'label' => $def['label'],
                    'icon' => $def['icon'],
                    'route_name' => $def['route_name'],
                    'url' => $def['url'],
                    'active_patterns' => $def['active_patterns'],
                    'roles' => $def['roles'],
                    'sort_order' => $def['sort_order'],
                    'is_active' => true,
                    'is_system' => true,
                ]);
                $menu->setRelation('activeChildren', collect());

                return $menu;
            })
            ->filter(fn (SidebarMenu $menu) => $menu->isVisibleForRole($role))
            ->values();
    }

    /**
     * Bersihkan cache menu sidebar setelah ada perubahan dari Super Admin.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
