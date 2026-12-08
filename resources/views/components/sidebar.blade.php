<style>
    .w-56 { width: 14rem !important; }
    @media (min-width: 640px) {
        .sm\:ml-56 { margin-left: 14rem !important; }
    }
    @media (max-width: 639.98px) {
        #separator-sidebar:not(.w-56) {
            width: 0 !important;
        }
    }

    /* Scrollbar sidebar halus */
    #separator-sidebar .sidebar-scroll::-webkit-scrollbar {
        width: 5px;
    }
    #separator-sidebar .sidebar-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    #separator-sidebar .sidebar-scroll::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 9999px;
    }
</style>

@if (!Auth::check() || !Auth::user()->isInSuperAdminMode())
<style id="operational-sidebar-theme">
    /* Desain Sidebar Operasional Modern (Bersih, Pemisah Seksi, Highlight Lembut) */
    #separator-sidebar {
        background-color: #ffffff !important;
        border-right: 1px solid #e2e8f0;
        box-shadow: 2px 0 12px rgba(15, 23, 42, 0.04);
    }
    #separator-sidebar .sa-sidebar-header {
        border-bottom: 1px solid #f1f5f9 !important;
        background-color: #ffffff;
    }
    #separator-sidebar .sa-sidebar-toggle {
        color: #475569;
        border: none;
        background: transparent;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    #separator-sidebar .sa-sidebar-toggle:hover {
        background-color: #f1f5f9;
        color: #006A71;
        box-shadow: none;
    }
    #separator-sidebar .nav-section-divider {
        border-top: 1px solid #e2e8f0;
        margin: 10px 10px 6px 10px;
    }
    #separator-sidebar .nav-section-title {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #006A71;
        padding: 8px 12px 4px 12px;
        user-select: none;
    }
    #separator-sidebar .nav-collapsed-divider {
        height: 1px;
        background-color: #e2e8f0;
        margin: 10px 10px;
    }
    #separator-sidebar .sidebar-link {
        display: flex;
        align-items: center;
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        color: #475569;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    #separator-sidebar .sidebar-link .nav-icon-wrap {
        width: 22px;
        height: 22px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: #94a3b8;
        transition: color 0.15s ease;
    }
    #separator-sidebar .sidebar-link .nav-icon-wrap svg {
        width: 17px;
        height: 17px;
        color: currentColor !important;
    }
    #separator-sidebar .sidebar-link:hover {
        background-color: #f1f5f9;
        color: #006A71;
    }
    #separator-sidebar .sidebar-link:hover .nav-icon-wrap {
        color: #006A71;
    }
    #separator-sidebar .sidebar-link.sidebar-active {
        background-color: #E0F4F5;
        color: #006A71;
        font-weight: 700;
    }
    #separator-sidebar .sidebar-link.sidebar-active:hover {
        background-color: #d2eff0;
        color: #00585e;
    }
    #separator-sidebar .sidebar-link.sidebar-active .nav-icon-wrap {
        color: #006A71;
    }
    #separator-sidebar .sidebar-sub-rail {
        margin-top: 4px;
        margin-left: 22px;
        padding-left: 12px;
        border-left: 2px solid #9ACBD0;
        list-style: none;
    }
    #separator-sidebar .sidebar-sub-link {
        padding: 7px 10px;
        font-size: 12.5px;
        font-weight: 500;
        color: #64748b;
    }
    #separator-sidebar .sidebar-sub-link.sidebar-active {
        background-color: #E0F4F5;
        color: #006A71;
        font-weight: 700;
    }
</style>
@endif

@if (Auth::check() && Auth::user()->isInSuperAdminMode())
<style id="super-admin-sidebar-theme">
    #separator-sidebar.sa-sidebar-theme {
        background-color: #164E4A !important;
        border-right: 1px solid rgba(214, 163, 84, 0.25);
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-header {
        border-bottom-color: rgba(216, 234, 229, 0.16) !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-brand {
        color: #FFFFFF !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-toggle {
        color: #D8EAE5 !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-toggle:hover {
        background-color: rgba(255, 255, 255, 0.1) !important;
        color: #FFFFFF !important;
        box-shadow: none !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-toggle svg {
        color: currentColor !important;
    }
    #separator-sidebar.sa-sidebar-theme .sidebar-link {
        color: #D8EAE5 !important;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    #separator-sidebar.sa-sidebar-theme .sidebar-link:hover {
        background-color: rgba(38, 115, 107, 0.55) !important;
        color: #FFFFFF !important;
        box-shadow: none !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-icon-box {
        background-color: rgba(255, 255, 255, 0.08) !important;
        color: #D8EAE5 !important;
        box-shadow: none !important;
        border: 1px solid rgba(216, 234, 229, 0.16);
    }
    #separator-sidebar.sa-sidebar-theme .sidebar-link:hover .sa-sidebar-icon-box {
        background-color: rgba(255, 255, 255, 0.16) !important;
        color: #FFFFFF !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-icon-box svg {
        color: currentColor !important;
    }
    #separator-sidebar.sa-sidebar-theme .sidebar-link.sidebar-active {
        background-color: #D8EAE5 !important;
        color: #164E4A !important;
        box-shadow: 0 2px 8px rgba(17, 61, 58, 0.25) !important;
    }
    #separator-sidebar.sa-sidebar-theme .sidebar-link.sidebar-active:hover {
        background-color: #C7E0D9 !important;
        color: #164E4A !important;
    }
    #separator-sidebar.sa-sidebar-theme .sidebar-link.sidebar-active .sa-sidebar-icon-box {
        background-color: #26736B !important;
        border-color: #26736B !important;
        color: #FFFFFF !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-section-label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #D6A354;
        padding: 0 10px;
        margin-bottom: 6px;
    }
</style>
@endif

<!-- Tombol hamburger hanya untuk mobile -->
<button aria-controls="separator-sidebar"
    type="button"
    class="inline-flex items-center p-2 mt-2 ms-3 text-sm text-gray-700 rounded-lg sm:hidden focus:outline-none focus:ring-2 focus:ring-gray-200"
    @click="sidebarOpen = !sidebarOpen; if (window.innerWidth >= 640) localStorage.setItem('sidebarOpen', sidebarOpen)">
    <span class="sr-only">Open sidebar</span>
    <svg class="w-8 h-8" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
        <path clip-rule="evenodd" fill-rule="evenodd"
            d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 10.5a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10z">
        </path>
    </svg>
</button>

<!-- Sidebar -->
<aside id="separator-sidebar"
    x-init="if (window.innerWidth < 640) { sidebarOpen = false; }"
    :class="sidebarOpen ? 'w-56' : 'w-0 md:w-16'"
    class="fixed top-0 left-0 z-40 h-screen transition-all duration-300 bg-white sm:translate-x-0 overflow-hidden {{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? 'sa-sidebar-theme' : '' }}"
    aria-label="Sidebar">

    <!-- Header & tombol toggle sidebar -->
    <div class="sa-sidebar-header flex items-center justify-between px-3 py-3.5 border-b border-gray-200" style="height: 64px;">
        <a href="{{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? route('super-admin.dashboard') : route('home') }}" class="flex items-center" style="text-decoration: none;">
            <span class="sa-sidebar-brand self-center text-lg font-bold whitespace-nowrap text-[#006A71] px-1" x-show="sidebarOpen"
                x-transition>{{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? 'Super Admin' : 'Rekognisi Dosen' }}</span>
        </a>
        <div class="flex justify-end">
            <button @click="sidebarOpen = !sidebarOpen; if (window.innerWidth >= 640) localStorage.setItem('sidebarOpen', sidebarOpen)"
                class="sa-sidebar-toggle p-2 rounded-lg"
                title="Buka/Tutup Sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Menu sidebar -->
    <div class="sidebar-scroll px-2.5 py-3 overflow-y-auto"
        style="height: calc(100vh - 64px); display: flex; flex-direction: column;">
        @if (Auth::user()->isInSuperAdminMode())
            <ul class="space-y-3 font-medium pb-4" @click="if (window.innerWidth < 640 && $event.target.closest('.sidebar-link')) { sidebarOpen = false; }">
                <!-- Navigasi khusus mode Super Admin (terisolasi dari operasional Admin) -->
                <li x-show="sidebarOpen" x-transition class="sa-sidebar-section-label">Konfigurasi Sistem</li>
                <li>
                    <a href="{{ route('super-admin.dashboard') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.dashboard') ? 'sidebar-active' : '' }}">
                        <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="shield" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('super-admin.sidebar-menus.index') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.sidebar-menus.*') ? 'sidebar-active' : '' }}">
                        <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="layers" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Manajemen Sidebar</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('super-admin.ui-settings.index') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.ui-settings.*') ? 'sidebar-active' : '' }}">
                        <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="chart-bar" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Konfigurasi UI</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('super-admin.form-builder.publikasi') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.form-builder.*') ? 'sidebar-active' : '' }}">
                        <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="clipboard" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Form Builder</span>
                    </a>
                </li>
            </ul>
        @else
            @php
                $sidebarItems = isset($dynamicSidebarMenus) && $dynamicSidebarMenus->isNotEmpty()
                    ? $dynamicSidebarMenus
                    : \App\Services\SidebarMenuService::getMenusForUser(Auth::user());

                $mainSlugs = ['dashboard', 'dosen'];
                $rekognisiSlugs = ['rekognisi-dosen', 'rekognisi-lainnya'];
                $rekognisiRoutes = [
                    'rekognisi.dosen.hub', 'rekognisi.dosen', 'rekognisi-lainnya.index',
                    'publikasi.dosen', 'hki.dosen', 'penelitian.dosen', 'pengabdian.dosen',
                    'penghargaan.index', 'sertifikasi.index', 'visiting-lecture.index', 'anggota-profesi.index',
                ];
                $kepegawaianSlugs = ['data-kepegawaian'];

                $mainMenus = collect();
                $rekognisiMenus = collect();
                $otherMenus = collect();
                $kepegawaianMenus = collect();

                foreach ($sidebarItems as $item) {
                    $slug = (string) ($item->slug ?? '');
                    $routeName = (string) ($item->route_name ?? '');

                    if (in_array($slug, $kepegawaianSlugs, true) || $routeName === 'kepegawaian.index') {
                        $kepegawaianMenus->push($item);
                    } elseif (in_array($slug, $mainSlugs, true)) {
                        $mainMenus->push($item);
                    } elseif (in_array($slug, $rekognisiSlugs, true) || in_array($routeName, $rekognisiRoutes, true)) {
                        $rekognisiMenus->push($item);
                    } else {
                        $otherMenus->push($item);
                    }
                }

                $topSections = array_values(array_filter([
                    ['title' => 'Navigasi Utama', 'items' => $mainMenus],
                    ['title' => 'Rekognisi', 'items' => $rekognisiMenus],
                    ['title' => 'Informasi & Lainnya', 'items' => $otherMenus],
                ], fn (array $sec) => $sec['items']->isNotEmpty()));
            @endphp

            <div style="display: flex; flex-direction: column; flex: 1 1 auto;"
                @click="if (window.innerWidth < 640 && $event.target.closest('.sidebar-link')) { sidebarOpen = false; }">

                <!-- Seksi Navigasi Atas -->
                <div>
                    @foreach ($topSections as $secIndex => $section)
                        @if ($secIndex > 0)
                            <div class="nav-section-divider" x-show="sidebarOpen"></div>
                            <div class="nav-collapsed-divider" x-show="!sidebarOpen"></div>
                        @endif

                        <div class="nav-section-title" x-show="sidebarOpen" x-transition>
                            {{ $section['title'] }}
                        </div>

                        <ul style="list-style: none; padding: 0; margin: 0 0 4px 0; display: flex; flex-direction: column; gap: 3px;">
                            @foreach ($section['items'] as $menu)
                                @php
                                    $children = $menu->activeChildren ?? collect();
                                    $hasChildren = $children->isNotEmpty();
                                    $isMenuActive = $menu->isCurrentlyActive();
                                    $hasActiveChild = $hasChildren && $children->contains(fn ($c) => $c->isCurrentlyActive());
                                    $href = $menu->resolveHref();
                                @endphp

                                @if ($hasChildren)
                                    <li x-data="{ subOpen: {{ ($isMenuActive || $hasActiveChild) ? 'true' : 'false' }} }">
                                        <div style="display: flex; align-items: center;">
                                            @if ($href !== '#')
                                                <a href="{{ $href }}"
                                                    title="{{ $menu->label }}"
                                                    style="flex: 1; min-width: 0;"
                                                    class="sidebar-link group {{ $isMenuActive ? 'sidebar-active' : '' }}">
                                                    <span class="nav-icon-wrap">
                                                        <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                                    </span>
                                                    <span style="margin-left: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1;" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                                </a>
                                                <button type="button" @click="subOpen = !subOpen" x-show="sidebarOpen"
                                                    aria-label="Toggle submenu {{ $menu->label }}"
                                                    style="padding: 6px; margin-left: 2px; border-radius: 6px; border: none; background: transparent; cursor: pointer; color: #64748b;">
                                                    <svg class="w-4 h-4 transition-transform duration-200" :style="subOpen ? 'transform: rotate(180deg);' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>
                                            @else
                                                <button type="button" @click="subOpen = !subOpen"
                                                    title="{{ $menu->label }}"
                                                    class="sidebar-link group {{ $hasActiveChild ? 'sidebar-active' : '' }}"
                                                    style="width: 100%; justify-content: space-between; border: none; background: transparent; cursor: pointer; text-align: left;">
                                                    <span style="display: flex; align-items: center; min-width: 0;">
                                                        <span class="nav-icon-wrap">
                                                            <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                                        </span>
                                                        <span style="margin-left: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                                    </span>
                                                    <svg x-show="sidebarOpen" class="w-4 h-4 transition-transform duration-200" :style="subOpen ? 'transform: rotate(180deg);' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: #94a3b8; flex-shrink: 0;">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>

                                        <ul x-show="subOpen && sidebarOpen" x-transition
                                            class="sidebar-sub-rail"
                                            style="display: flex; flex-direction: column; gap: 2px;">
                                            @foreach ($children as $child)
                                                @php
                                                    $childActive = $child->isCurrentlyActive();
                                                @endphp
                                                <li>
                                                    <a href="{{ $child->resolveHref() }}"
                                                        class="sidebar-link sidebar-sub-link group {{ $childActive ? 'sidebar-active' : '' }}">
                                                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $child->label }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @else
                                    <li>
                                        <a href="{{ $href }}"
                                            title="{{ $menu->label }}"
                                            class="sidebar-link group {{ $isMenuActive ? 'sidebar-active' : '' }}">
                                            <span class="nav-icon-wrap">
                                                <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                            </span>
                                            <span style="margin-left: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    @endforeach
                </div>

                <!-- Seksi Paling Bawah: Kepegawaian (terpisah tegas dengan garis pemisah) -->
                @if ($kepegawaianMenus->isNotEmpty())
                    <div style="margin-top: auto; padding-top: 10px; padding-bottom: 12px;">
                        <div class="nav-section-divider" x-show="sidebarOpen" style="margin-top: 0;"></div>
                        <div class="nav-collapsed-divider" x-show="!sidebarOpen" style="margin-top: 0;"></div>

                        <div class="nav-section-title" x-show="sidebarOpen" x-transition>
                            Kepegawaian
                        </div>

                        <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 3px;">
                            @foreach ($kepegawaianMenus as $menu)
                                @php
                                    $isMenuActive = $menu->isCurrentlyActive();
                                    $href = $menu->resolveHref();
                                @endphp
                                <li>
                                    <a href="{{ $href }}"
                                        title="{{ $menu->label }}"
                                        class="sidebar-link group {{ $isMenuActive ? 'sidebar-active' : '' }}">
                                        <span class="nav-icon-wrap">
                                            <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                        </span>
                                        <span style="margin-left: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </div>
</aside>

<script>
    $(document).ready(function() {
        $(".sidebar-link").on("click", function() {
            $(".sidebar-link").removeClass("sidebar-active");
            $(this).addClass("sidebar-active");
        });

        let currentUrl = window.location.pathname;
        $(".sidebar-link").each(function() {
            let linkHref = $(this).attr("href");
            if (!linkHref || linkHref === "#") return;
            let linkPath = linkHref;
            try {
                linkPath = new URL(linkHref, window.location.origin).pathname;
            } catch (e) {}
            // Exact match, OR prefix match for sub-pages (avoid matching '/' or '/home' against everything)
            let isExact = linkPath === currentUrl;
            let isPrefix = linkPath !== '/' && linkPath !== '/home' && currentUrl.startsWith(linkPath + '/');
            if (isExact || isPrefix) {
                $(this).addClass("sidebar-active");
            }
        });

        // Monitor Sesi Aktif (Single Session Limit):
        // Otomatis disconnect jika akun login di browser atau perangkat lain.
        let sessionDisconnected = false;
        let sessionCheckTimer = setInterval(function() {
            if (window._isLoggingOut || sessionDisconnected) return;

            $.ajax({
                url: "{{ route('session.status') }}",
                type: "GET",
                cache: false,
                error: function(xhr) {
                    if (window._isLoggingOut || sessionDisconnected) return;
                    if (xhr.status === 401) {
                        sessionDisconnected = true;
                        clearInterval(sessionCheckTimer);
                        let msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : "Sesi Anda telah berakhir karena akun ini login di perangkat atau browser lain.";

                        Swal.fire({
                            icon: "warning",
                            title: "Sesi Berakhir",
                            text: msg,
                            confirmButtonText: "Login Kembali",
                            confirmButtonColor: "#48A6A7",
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                        }).then(function() {
                            window.location.href = "{{ route('login') }}";
                        });
                    }
                }
            });
        }, 4000);
    });
</script>
