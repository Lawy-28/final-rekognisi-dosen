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
    /* Pastikan teks menu sidebar aktif tetap terbaca (gelap) saat di-hover ke background putih */
    #separator-sidebar .sidebar-link.sidebar-active {
        background-color: #48A6A7;
        color: #ffffff;
    }
    #separator-sidebar .sidebar-link.sidebar-active:hover {
        background-color: #ffffff;
        color: #111827;
    }
</style>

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
    class="fixed top-0 left-0 z-40 h-screen transition-all duration-300 bg-gray-100 sm:translate-x-0 overflow-hidden {{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? 'sa-sidebar-theme' : '' }}"
    aria-label="Sidebar">

    <!-- Tombol toggle sidebar -->
    <div
        class="sa-sidebar-header flex items-center justify-between px-3 py-4 border-b border-gray-400 border-opacity-100">
        <a href="{{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? route('super-admin.dashboard') : '#' }}" class="flex items-center">
            <!-- Tulisan ini hanya tampil saat sidebar terbuka -->
            <span class="sa-sidebar-brand self-center text-lg font-bold whitespace-nowrap text-[#006A71] px-1" x-show="sidebarOpen"
                x-transition>{{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? 'Super Admin' : 'Rekognisi Dosen' }}</span>
        </a>
        <div class="flex justify-end py-2">
            <button @click="sidebarOpen = !sidebarOpen; if (window.innerWidth >= 640) localStorage.setItem('sidebarOpen', sidebarOpen)" class="sa-sidebar-toggle p-2 rounded-lg hover:bg-white hover:shadow-xl">
                <svg class="w-6 h-6 text-gray-900 hover:text-[#006A71]" fill="none" stroke="currentColor"
                    stroke-width="2" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m6 10 1.99994 1.9999-1.99994 2M11 5v14m-7 0h16c.5523 0 1-.4477 1-1V6c0-.55228-.4477-1-1-1H4c-.55228 0-1 .44772-1 1v12c0 .5523.44772 1 1 1Z" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Menu sidebar -->
    <div class="h-full px-2 py-4 overflow-y-auto" style="padding-bottom: 5rem;">
        <ul class="space-y-4 font-medium pb-4" @click="if (window.innerWidth < 640 && $event.target.closest('.sidebar-link')) { sidebarOpen = false; }">
            @if (Auth::user()->isInSuperAdminMode())
                <!-- Navigasi khusus mode Super Admin (terisolasi dari operasional Admin) -->
                <li x-show="sidebarOpen" x-transition class="sa-sidebar-section-label">Konfigurasi Sistem</li>
                <li>
                    <a href="{{ route('super-admin.dashboard') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.dashboard') ? 'sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900' : '' }}">
                        <div
                            class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="shield" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('super-admin.sidebar-menus.index') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.sidebar-menus.*') ? 'sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900' : '' }}">
                        <div
                            class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="layers" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Manajemen Sidebar</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('super-admin.ui-settings.index') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.ui-settings.*') ? 'sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900' : '' }}">
                        <div
                            class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="chart-bar" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Konfigurasi UI</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('super-admin.form-builder.publikasi') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.form-builder.*') ? 'sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900' : '' }}">
                        <div
                            class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <x-sidebar-icon name="clipboard" />
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Form Builder</span>
                    </a>
                </li>
            @else
                @php
                    $sidebarItems = isset($dynamicSidebarMenus) && $dynamicSidebarMenus->isNotEmpty()
                        ? $dynamicSidebarMenus
                        : \App\Services\SidebarMenuService::getMenusForUser(Auth::user());
                @endphp

                @foreach ($sidebarItems as $menu)
                    @php
                        $children = $menu->activeChildren ?? collect();
                        $hasChildren = $children->isNotEmpty();
                        $isMenuActive = $menu->isCurrentlyActive();
                        $hasActiveChild = $hasChildren && $children->contains(fn ($c) => $c->isCurrentlyActive());
                        $href = $menu->resolveHref();
                    @endphp

                    @if ($hasChildren)
                        <li x-data="{ subOpen: {{ ($isMenuActive || $hasActiveChild) ? 'true' : 'false' }} }">
                            <div class="flex items-center">
                                @if ($href !== '#')
                                    <a href="{{ $href }}"
                                        class="sidebar-link flex-1 flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl group {{ $isMenuActive ? 'sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900' : '' }}">
                                        <div
                                            class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                                            <x-sidebar-icon :name="$menu->icon" />
                                        </div>
                                        <span class="ms-3 flex-1 text-left" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                    </a>
                                    <button type="button" @click="subOpen = !subOpen" x-show="sidebarOpen"
                                        aria-label="Toggle submenu {{ $menu->label }}"
                                        style="padding: 6px; margin-left: 2px; border-radius: 8px; border: none; background: transparent; cursor: pointer; color: #475569;">
                                        <svg class="w-4 h-4 transition-transform duration-200" :style="subOpen ? 'transform: rotate(180deg);' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                @else
                                    <button type="button" @click="subOpen = !subOpen"
                                        class="w-full flex items-center justify-between p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl group {{ $hasActiveChild ? 'bg-white shadow' : '' }}"
                                        style="border: none; cursor: pointer;">
                                        <span class="flex items-center">
                                            <div
                                                class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                                                <x-sidebar-icon :name="$menu->icon" />
                                            </div>
                                            <span class="ms-3 text-left" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                        </span>
                                        <svg x-show="sidebarOpen" class="w-4 h-4 text-gray-600 transition-transform duration-200" :style="subOpen ? 'transform: rotate(180deg);' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            <ul x-show="subOpen && sidebarOpen" x-transition
                                style="margin-top: 6px; margin-left: 14px; padding-left: 10px; border-left: 2px solid #CBD5E1; list-style: none;"
                                class="space-y-2">
                                @foreach ($children as $child)
                                    @php
                                        $childActive = $child->isCurrentlyActive();
                                    @endphp
                                    <li>
                                        <a href="{{ $child->resolveHref() }}"
                                            class="sidebar-link flex items-center p-2 text-gray-800 rounded-lg font-medium text-xs hover:bg-white hover:text-gray-900 hover:shadow group {{ $childActive ? 'sidebar-active bg-[#48A6A7] text-white shadow hover:text-gray-900' : '' }}">
                                            <div
                                                class="shrink-0 flex items-center justify-center w-6 h-6 bg-white rounded-md shadow group-hover:bg-[#006A71]">
                                                <x-sidebar-icon :name="$child->icon" class="w-3.5 h-3.5 text-[#006A71] transition duration-75 group-hover:text-white" />
                                            </div>
                                            <span class="ms-2.5">{{ $child->label }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li>
                            <a href="{{ $href }}"
                                class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ $isMenuActive ? 'sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900' : '' }}">
                                <div
                                    class="shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                                    <x-sidebar-icon :name="$menu->icon" />
                                </div>
                                <span class="ms-3" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            @endif
        </ul>
    </div>
</aside>

<script>
    $(document).ready(function() {
        $(".sidebar-link").on("click", function() {
            $(".sidebar-link").removeClass("sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900");
            $(this).addClass("sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900");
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
                $(this).addClass("sidebar-active bg-[#48A6A7] text-white shadow-xl hover:text-gray-900");
            }
        });

        // Monitor Sesi Aktif (Single Session Limit):
        // Otomatis disconnect jika akun login di browser atau perangkat lain.
        let sessionDisconnected = false;
        function checkSessionStatus() {
            if (window._isLoggingOut || sessionDisconnected || document.hidden) return;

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
        }

        let sessionCheckTimer = setInterval(checkSessionStatus, 15000);
        document.addEventListener("visibilitychange", function() {
            if (!document.hidden) {
                checkSessionStatus();
            }
        });
    });
</script>
