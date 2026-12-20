<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Dosen;
use App\Models\Notifikasi;
use App\Policies\UserPolicy;
use App\Services\SidebarMenuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    protected $policies = [
        User::class => UserPolicy::class,
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);

        View::composer('components.navbar', function ($view) {
            if (Auth::check()) {
                $notifikasiQuery = Notifikasi::where('user_id', Auth::user()->id);

                // Dalam mode Super Admin, sembunyikan notifikasi Laporan & Saran tanpa mengubah status/menghapusnya
                if (Auth::user()->isInSuperAdminMode()) {
                    $notifikasiQuery->where(function ($q) {
                        $q->whereNull('url')
                            ->orWhere('url', 'not like', 'laporan-saran%');
                    });
                }

                $notifikasi = $notifikasiQuery
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get();

                if ($notifikasi->isNotEmpty()) {
                    $dosenList = Dosen::select(['id', 'user_id', 'nama_lengkap', 'foto_profile'])
                        ->with('user:id,role')
                        ->get();
                    $dosenByNama = [];
                    $appointedTendik = null;
                    $appointedPj = null;

                    foreach ($dosenList as $d) {
                        $role = $d->user?->role;
                        $key = mb_strtolower(trim((string) $d->nama_lengkap));
                        if ($key !== '') {
                            $dosenByNama[$key] = [
                                'nama_lengkap' => $d->nama_lengkap,
                                'foto_profile' => $d->foto_profile,
                                'role' => $role,
                            ];
                        }
                        if ($role === 'tendik' && !$appointedTendik) {
                            $appointedTendik = $d;
                        }
                        if ($role === 'penanggung_jawab' && !$appointedPj) {
                            $appointedPj = $d;
                        }
                    }

                    foreach ($notifikasi as $item) {
                        $rawName = trim((string) ($item->nama_pengirim ?? ''));
                        $lowerName = mb_strtolower($rawName);
                        $displayName = $rawName !== '' ? $rawName : 'Pengguna';
                        $roleBadge = null;
                        $roleType = null;

                        if (isset($dosenByNama[$lowerName])) {
                            $matched = $dosenByNama[$lowerName];
                            $displayName = $matched['nama_lengkap'];
                            if ($matched['role'] === 'tendik') {
                                $roleBadge = 'Tendik';
                                $roleType = 'tendik';
                            } elseif ($matched['role'] === 'penanggung_jawab') {
                                $roleBadge = 'Penanggung Jawab';
                                $roleType = 'penanggung_jawab';
                            }
                        } elseif (in_array($lowerName, ['tenaga kependidikan', 'tendik'], true)) {
                            if ($appointedTendik) {
                                $displayName = $appointedTendik->nama_lengkap;
                                $roleBadge = 'Tendik';
                                $roleType = 'tendik';
                                if (empty($item->profile_pengirim) && !empty($appointedTendik->foto_profile)) {
                                    $item->profile_pengirim = $appointedTendik->foto_profile;
                                }
                            } else {
                                $displayName = 'Tenaga Kependidikan';
                            }
                        } elseif ($lowerName === 'penanggung jawab') {
                            if ($appointedPj) {
                                $displayName = $appointedPj->nama_lengkap;
                                $roleBadge = 'Penanggung Jawab';
                                $roleType = 'penanggung_jawab';
                                if (empty($item->profile_pengirim) && !empty($appointedPj->foto_profile)) {
                                    $item->profile_pengirim = $appointedPj->foto_profile;
                                }
                            } else {
                                $displayName = 'Penanggung Jawab';
                            }
                        }

                        $item->sender_display_name = $displayName;
                        $item->sender_role_badge = $roleBadge;
                        $item->sender_role_type = $roleType;
                    }
                }

                $unreadCount = $notifikasi->where('status', 'unread')->count();
                $view->with([
                    'notifikasi' => $notifikasi,
                    'unreadCount' => $unreadCount,
                ]);
            }
        });

        View::composer('components.sidebar', function ($view) {
            if (Auth::check() && !Auth::user()->isInSuperAdminMode()) {
                $view->with('dynamicSidebarMenus', SidebarMenuService::getMenusForUser(Auth::user()));
            } else {
                $view->with('dynamicSidebarMenus', collect());
            }
        });
    }
}
