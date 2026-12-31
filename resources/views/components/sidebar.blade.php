<style>
    .w-56 { width: 14rem !important; }
    #separator-sidebar {
        transition: width 300ms cubic-bezier(0.4, 0, 0.2, 1);
    }
    @media (min-width: 640px) {
        .sm\:ml-56 { margin-left: 14rem !important; }
        #separator-sidebar:not(.w-56) {
            width: 4rem !important;
        }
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
    /* Desain Sidebar Operasional Modern (Putih Bersih #FFFFFF, Kontras Jelas dengan bg-gray-100, Highlight Teal) */
    #separator-sidebar {
        background-color: #FFFFFF !important;
        border-right: 1px solid #E2E8F0;
        box-shadow: 2px 0 12px rgba(15, 23, 42, 0.05);
    }
    #separator-sidebar .sa-sidebar-header {
        border-bottom: 1px solid #E2E8F0 !important;
        background-color: #FFFFFF;
    }
    #separator-sidebar .sa-sidebar-toggle {
        color: #475569;
        border: none;
        background: transparent;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    #separator-sidebar .sa-sidebar-toggle:hover {
        background-color: #F1F5F9;
        color: #006A71;
        box-shadow: none;
    }
    #separator-sidebar .nav-section-divider {
        border-top: 1px solid #E2E8F0;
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
        background-color: #E2E8F0;
        margin: 10px 10px;
    }
    #separator-sidebar .sidebar-link {
        display: flex;
        align-items: center;
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        color: #334155;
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
        color: #64748b;
        transition: color 0.15s ease;
    }
    #separator-sidebar .sidebar-link .nav-icon-wrap svg {
        width: 17px;
        height: 17px;
        color: currentColor !important;
    }
    #separator-sidebar .sidebar-link:hover {
        background-color: #F1F5F9;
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
        background-color: #d0eef0;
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
        color: #475569;
    }
    #separator-sidebar .sidebar-sub-link.sidebar-active {
        background-color: #D8F0F1;
        color: #006A71;
        font-weight: 700;
    }
    @media (prefers-reduced-motion: reduce) {
        #separator-sidebar .sidebar-submenu-chevron {
            transition: none !important;
        }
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
    #separator-sidebar.sa-sidebar-theme .sa-sidebar-section-divider {
        height: 1px;
        background-color: rgba(216, 234, 229, 0.16);
        margin: 16px 8px 4px 8px;
    }
    #separator-sidebar.sa-sidebar-theme .sa-fb-sub-rail {
        margin-top: 6px;
        margin-left: 18px;
        padding-left: 10px;
        border-left: 2px solid rgba(214, 163, 84, 0.4);
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    #separator-sidebar.sa-sidebar-theme .sa-fb-sub-link {
        display: flex;
        align-items: center;
        padding: 7px 10px;
        border-radius: 7px;
        font-size: 12.5px;
        font-weight: 500;
        color: #D8EAE5 !important;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    #separator-sidebar.sa-sidebar-theme .sa-fb-sub-link:hover {
        background-color: rgba(38, 115, 107, 0.55) !important;
        color: #FFFFFF !important;
    }
    #separator-sidebar.sa-sidebar-theme .sa-fb-sub-link.sidebar-active {
        background-color: #D8EAE5 !important;
        color: #164E4A !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(17, 61, 58, 0.22) !important;
    }
    @media (prefers-reduced-motion: reduce) {
        #separator-sidebar.sa-sidebar-theme .sa-fb-chevron {
            transition: none !important;
        }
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
    class="fixed top-0 left-0 z-40 h-screen bg-white sm:translate-x-0 overflow-hidden {{ (Auth::check() && Auth::user()->isInSuperAdminMode()) ? 'sa-sidebar-theme' : '' }}"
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
                    <a href="{{ route('super-admin.background-color.index') }}"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.background-color.*') ? 'sidebar-active' : '' }}">
                        <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                            </svg>
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Color</span>
                    </a>
                </li>
                @php
                    $isFormBuilderRoute = request()->routeIs('super-admin.form-builder.*');
                    $isCategoriesManagerRoute = request()->routeIs('super-admin.form-builder.categories.*');
                    $currentFbCategory = ($isFormBuilderRoute && !$isCategoriesManagerRoute)
                        ? (request()->routeIs('super-admin.form-builder.publikasi*') ? 'publikasi' : (string) request()->route('category', ''))
                        : '';
                    $formBuilderSubmenus = [
                        ['slug' => 'rekognisi', 'label' => 'Rekognisi Dosen', 'url' => route('super-admin.form-builder.category', ['category' => 'rekognisi'])],
                        ['slug' => 'rekognisi_lainnya', 'label' => 'Rekognisi Lainnya', 'url' => route('super-admin.form-builder.category', ['category' => 'rekognisi_lainnya'])],
                        ['slug' => 'visiting_lectures', 'label' => 'Visiting Lecture', 'url' => route('super-admin.form-builder.category', ['category' => 'visiting_lectures'])],
                        ['slug' => 'penghargaan', 'label' => 'Penghargaan', 'url' => route('super-admin.form-builder.category', ['category' => 'penghargaan'])],
                        ['slug' => 'sertifikasi', 'label' => 'Sertifikasi', 'url' => route('super-admin.form-builder.category', ['category' => 'sertifikasi'])],
                        ['slug' => 'publikasi', 'label' => 'Publikasi', 'url' => route('super-admin.form-builder.publikasi')],
                        ['slug' => 'hki', 'label' => 'HKI', 'url' => route('super-admin.form-builder.category', ['category' => 'hki'])],
                        ['slug' => 'penelitian', 'label' => 'Penelitian', 'url' => route('super-admin.form-builder.category', ['category' => 'penelitian'])],
                        ['slug' => 'pengabdian', 'label' => 'Pengabdian kepada Masyarakat', 'url' => route('super-admin.form-builder.category', ['category' => 'pengabdian'])],
                        ['slug' => 'anggota_profesi', 'label' => 'Anggota Profesi', 'url' => route('super-admin.form-builder.category', ['category' => 'anggota_profesi'])],
                    ];
                    $dynamicFormBuilderSubmenus = \App\Services\DynamicFormService::getDynamicCategories(false);
                @endphp
                <li x-data="{ fbOpen: {{ $isFormBuilderRoute ? 'true' : 'false' }} }">
                    <button type="button"
                        @click="if (!sidebarOpen) { sidebarOpen = true; fbOpen = true; } else { fbOpen = !fbOpen; }"
                        :aria-expanded="fbOpen ? 'true' : 'false'"
                        aria-controls="saFormBuilderSubmenu"
                        class="sidebar-link relative group flex items-center justify-between w-full p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ $isFormBuilderRoute ? 'sidebar-active' : '' }}"
                        style="border: none; background: transparent; cursor: pointer; text-align: left;">
                        <span class="flex items-center min-w-0">
                            <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                                <x-sidebar-icon name="clipboard" />
                            </div>
                            <span class="ms-3 truncate" x-show="sidebarOpen" x-transition>Form Builder</span>
                        </span>
                        <svg x-show="sidebarOpen"
                            class="sa-fb-chevron w-4 h-4 shrink-0 transition-transform duration-200"
                            :style="fbOpen ? 'transform: rotate(90deg);' : 'transform: rotate(0deg);'"
                            fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <ul id="saFormBuilderSubmenu" x-cloak x-show="fbOpen && sidebarOpen" x-transition class="sa-fb-sub-rail">
                        @foreach ($formBuilderSubmenus as $fbSub)
                            @php $isSubActive = $isFormBuilderRoute && $currentFbCategory === $fbSub['slug']; @endphp
                            <li>
                                <a href="{{ $fbSub['url'] }}"
                                    title="{{ $fbSub['label'] }}"
                                    class="sidebar-link sa-fb-sub-link {{ $isSubActive ? 'sidebar-active' : '' }}">
                                    <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $fbSub['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                        @foreach ($dynamicFormBuilderSubmenus as $dynSub)
                            @php $isDynSubActive = $isFormBuilderRoute && $currentFbCategory === $dynSub->slug; @endphp
                            <li>
                                <a href="{{ route('super-admin.form-builder.category', ['category' => $dynSub->slug]) }}"
                                    title="{{ $dynSub->name }} (Dinamis)"
                                    class="sidebar-link sa-fb-sub-link {{ $isDynSubActive ? 'sidebar-active' : '' }}">
                                    <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $dynSub->name }}</span>
                                </a>
                            </li>
                        @endforeach
                        <li style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed rgba(255, 255, 255, 0.22);">
                            <a href="{{ route('super-admin.form-builder.categories.index') }}"
                                id="saAddDynamicCategoryLink"
                                title="Kelola & Tambah Jenis Rekognisi Dinamis"
                                class="sidebar-link sa-fb-sub-link {{ $isCategoriesManagerRoute ? 'sidebar-active' : '' }}"
                                style="font-weight: 700;">
                                <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">+ Tambah Jenis Rekognisi</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li role="separator" aria-hidden="true" class="sa-sidebar-section-divider"></li>
                <li x-show="sidebarOpen" x-transition class="sa-sidebar-section-label">Informasi &amp; Bantuan</li>
                <li>
                    <a href="{{ route('super-admin.panduan.index') }}"
                        id="saSidebarPanduanLink"
                        title="Panduan Super Admin"
                        class="sidebar-link relative group flex items-center p-2 text-gray-900 rounded-lg font-semibold text-sm hover:bg-white hover:text-gray-900 hover:shadow-xl {{ request()->routeIs('super-admin.panduan.*') ? 'sidebar-active' : '' }}">
                        <div class="sa-sidebar-icon-box shrink-0 flex items-center justify-center w-8 h-8 bg-white rounded-lg shadow-lg group-hover:bg-[#006A71]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <span class="ms-3" x-show="sidebarOpen" x-transition>Panduan</span>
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
                    ['title' => 'Kepegawaian', 'items' => $kepegawaianMenus],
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
                            <div class="nav-collapsed-divider" x-cloak x-show="!sidebarOpen"></div>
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
                                                    data-menu-slug="{{ $menu->slug }}"
                                                    title="{{ $menu->label }}"
                                                    style="flex: 1; min-width: 0;"
                                                    class="sidebar-link group {{ $isMenuActive ? 'sidebar-active' : '' }}">
                                                    <span class="nav-icon-wrap">
                                                        <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                                    </span>
                                                    <span style="margin-left: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1;" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                                </a>
                                                <button type="button" @click="subOpen = !subOpen" x-show="sidebarOpen"
                                                    :aria-expanded="subOpen ? 'true' : 'false'"
                                                    aria-label="Toggle submenu {{ $menu->label }}"
                                                    style="padding: 6px; margin-left: 2px; border-radius: 6px; border: none; background: transparent; cursor: pointer; color: #64748b;">
                                                    <svg class="sidebar-submenu-chevron w-4 h-4 transition-transform duration-200" :style="subOpen ? 'transform: rotate(90deg);' : 'transform: rotate(0deg);'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                    </svg>
                                                </button>
                                            @else
                                                <button type="button" @click="subOpen = !subOpen"
                                                    data-menu-slug="{{ $menu->slug }}"
                                                    :aria-expanded="subOpen ? 'true' : 'false'"
                                                    title="{{ $menu->label }}"
                                                    class="sidebar-link group {{ $hasActiveChild ? 'sidebar-active' : '' }}"
                                                    style="width: 100%; justify-content: space-between; border: none; background: transparent; cursor: pointer; text-align: left;">
                                                    <span style="display: flex; align-items: center; min-width: 0;">
                                                        <span class="nav-icon-wrap">
                                                            <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                                        </span>
                                                        <span style="margin-left: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-show="sidebarOpen" x-transition>{{ $menu->label }}</span>
                                                    </span>
                                                    <svg x-show="sidebarOpen" class="sidebar-submenu-chevron w-4 h-4 transition-transform duration-200" :style="subOpen ? 'transform: rotate(90deg);' : 'transform: rotate(0deg);'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: #94a3b8; flex-shrink: 0;">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>

                                        <ul x-cloak x-show="subOpen && sidebarOpen" x-transition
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
                                            data-menu-slug="{{ $menu->slug }}"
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
