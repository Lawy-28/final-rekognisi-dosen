<x-header></x-header>
<x-super-admin-theme />

<style>
    .sa-panduan-card {
        width: 340px;
        min-width: 300px;
        max-width: 100%;
        min-height: 276px;
        border-radius: 20px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 16px rgba(22, 78, 74, 0.08);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }
    .sa-panduan-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px -6px rgba(22, 78, 74, 0.18);
        border-color: #26736B;
    }
    .sa-panduan-banner {
        position: relative;
        height: 132px;
        width: 100%;
        padding: 16px 18px;
        background: linear-gradient(135deg, #164E4A 0%, #26736B 100%);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        overflow: hidden;
    }
    .sa-panduan-banner::before {
        content: "";
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background-color: #D6A354;
    }
    .sa-panduan-badge {
        position: absolute;
        top: 10px;
        right: 12px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.06em;
        padding: 3px 9px;
        border-radius: 9999px;
        background-color: rgba(214, 163, 84, 0.22);
        color: #FDE68A;
        border: 1px solid rgba(214, 163, 84, 0.45);
    }
    .sa-panduan-banner-copy h4 {
        margin: 0 0 4px;
        font-size: 0.9rem;
        font-weight: 700;
        color: #FFFFFF;
        line-height: 1.35;
    }
    .sa-panduan-banner-copy p {
        margin: 0;
        font-size: 0.72rem;
        color: #D8EAE5;
        line-height: 1.4;
    }
    .sa-panduan-art {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(216, 234, 229, 0.28);
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .sa-panduan-content {
        flex: 1;
        padding: 18px 20px 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
    }
    .sa-panduan-title {
        margin: 0 0 5px;
        font-size: 1rem;
        font-weight: 700;
        color: #0F172A;
    }
    .sa-panduan-desc {
        margin: 0;
        font-size: 0.8rem;
        color: #64748B;
        line-height: 1.5;
    }
    .sa-panduan-btn {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 11px;
        border: none;
        background: linear-gradient(135deg, #26736B 0%, #164E4A 100%);
        color: #FFFFFF;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(22, 78, 74, 0.25);
        transition: filter 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
    }
    .sa-panduan-btn:hover {
        filter: brightness(1.06);
        box-shadow: 0 6px 16px rgba(22, 78, 74, 0.34);
    }

    /* Chooser Modal (selaras dengan modal Pilihan Panduan Sumber Daya + aksen Super Admin) */
    .sapc-backdrop {
        background-color: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(4px);
    }
    .sapc-dialog {
        width: 100%;
        max-width: 46rem;
        background: #FFFFFF;
        border-radius: 20px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 24px 54px -12px rgba(15, 23, 42, 0.32);
        overflow: hidden;
    }
    .sapc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 20px 24px;
        background: linear-gradient(135deg, #F0F7F6 0%, #FFFFFF 100%);
        border-bottom: 1px solid #E2E8F0;
    }
    .sapc-header-title {
        margin: 0;
        font-family: 'Montserrat', sans-serif;
        font-size: 1.125rem;
        font-weight: 700;
        color: #164E4A;
    }
    .sapc-header-sub {
        margin: 3px 0 0;
        font-size: 0.82rem;
        color: #64748B;
    }
    .sapc-close-btn {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        color: #64748B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .sapc-close-btn:hover {
        background: #F1F5F9;
        color: #0F172A;
    }
    .sapc-body {
        padding: 22px 24px 24px;
    }
    .sapc-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 640px) {
        .sapc-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .sapc-choice-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        text-align: left;
        padding: 18px 20px;
        border-radius: 16px;
        border: 1.5px solid #E2E8F0;
        background: #FFFFFF;
        cursor: pointer;
        transition: all 0.2s ease;
        min-height: 205px;
    }
    .sapc-choice-card:hover {
        border-color: #26736B;
        background: #F8FCFB;
        box-shadow: 0 8px 20px -6px rgba(22, 78, 74, 0.16);
        transform: translateY(-2px);
    }
    .sapc-choice-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .sapc-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .sapc-icon-box.is-teal {
        background-color: #E6F4F1;
        color: #164E4A;
        border: 1px solid #BFE0D9;
    }
    .sapc-icon-box.is-coral {
        background-color: #FEF2F2;
        color: #DC2626;
        border: 1px solid #FECACA;
    }
    .sapc-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 9999px;
    }
    .sapc-pill.is-teal {
        background-color: #E6F4F1;
        color: #164E4A;
    }
    .sapc-pill.is-coral {
        background-color: #FEE2E2;
        color: #B91C1C;
    }
    .sapc-choice-title {
        margin: 0 0 6px;
        font-family: 'Montserrat', sans-serif;
        font-size: 0.96rem;
        font-weight: 700;
        color: #0F172A;
    }
    .sapc-choice-desc {
        margin: 0 0 16px;
        font-size: 0.8rem;
        color: #64748B;
        line-height: 1.5;
    }
    .sapc-choice-cta {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        font-weight: 700;
        color: #164E4A;
    }
    .sapc-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 14px;
        padding: 6px 12px;
        border-radius: 9px;
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
    }
    .sapc-back-btn:hover {
        background: #E2E8F0;
        color: #0F172A;
    }
    .sapc-tour-card {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 15px 18px;
        border-radius: 14px;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .sapc-tour-card:hover {
        border-color: #26736B;
        box-shadow: 0 4px 12px rgba(22, 78, 74, 0.1);
    }
    .sapc-tour-left {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        flex: 1;
        min-width: 220px;
    }
    .sapc-tour-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 4px;
    }
    .sapc-tour-title {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0F172A;
    }
    .sapc-tour-desc {
        margin: 0;
        font-size: 0.78rem;
        color: #64748B;
        line-height: 1.45;
    }
    .sapc-start-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: none;
        background: linear-gradient(135deg, #26736B 0%, #164E4A 100%);
        color: #FFFFFF;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        flex-shrink: 0;
    }
    .sapc-start-btn:hover {
        filter: brightness(1.06);
    }
    .sapc-tour-list {
        max-height: min(62vh, 520px);
        overflow-y: auto;
        padding-right: 4px;
    }
    .sapc-tour-list::-webkit-scrollbar {
        width: 6px;
    }
    .sapc-tour-list::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 9999px;
    }
    .sapc-tour-list::-webkit-scrollbar-track {
        background: transparent;
    }

    /* Grid responsif item Informasi Panduan Super Admin */
    .sa-panduan-items-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    @media (max-width: 640px) {
        .sa-panduan-items-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">
    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Panduan Super Admin"
            description="Pelajari cara menggunakan fitur dan mengelola konfigurasi sistem melalui Mode Super Admin." />

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-6 sm:p-8 mt-6">
            <div class="flex flex-wrap items-start gap-6">
                <!-- Card Panduan Penggunaan Super Admin -->
                <div id="cardPanduanSuperAdmin" class="sa-panduan-card">
                    <div class="sa-panduan-banner">
                        <span class="sa-panduan-badge">SUPER ADMIN</span>
                        <div class="sa-panduan-banner-copy">
                            <h4>Kelola Konfigurasi Sistem Secara Terpusat &amp; Aman</h4>
                            <p>Mode Super Admin • Website Rekognisi Dosen</p>
                        </div>
                        <div class="sa-panduan-art">
                            <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                    </div>
                    <div class="sa-panduan-content">
                        <div>
                            <h3 class="sa-panduan-title">Panduan Penggunaan Super Admin</h3>
                            <p class="sa-panduan-desc">
                                Pelajari fungsi, alur penggunaan, dan dampak konfigurasi Dashboard, Manajemen Sidebar, Konfigurasi UI, Color, Form Builder, dan Jenis Rekognisi Dinamis.
                            </p>
                        </div>
                        <button type="button" id="btnSaLihatPanduan" onclick="openSaPanduanChooserModal()" class="sa-panduan-btn">
                            <svg style="width: 16px; height: 16px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span>Lihat Panduan</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Panel Kelola Buku Panduan Pengguna (Terpisah dari Panduan Interaktif) --}}
            @include('super-admin.panduan.partials.guide-book-manager')
        </div>
    </main>

    <!-- Pop-up Pemilihan Jenis Panduan Super Admin -->
    <div id="saPanduanChooserModal" tabindex="-1" aria-hidden="true"
        class="sapc-backdrop hidden fixed inset-0 z-50 justify-center items-center w-full h-full p-3 sm:p-6 overflow-y-auto"
        onclick="if (event.target === this) closeSaPanduanChooserModal();">
        <div class="sapc-dialog my-auto">
            <div class="sapc-header">
                <div>
                    <h3 id="saPanduanChooserTitle" class="sapc-header-title">Panduan Penggunaan Super Admin</h3>
                    <p id="saPanduanChooserSubtitle" class="sapc-header-sub">Pilih jenis panduan yang ingin Anda buka.</p>
                </div>
                <button type="button" id="btnCloseSaPanduanChooser" onclick="closeSaPanduanChooserModal()" aria-label="Tutup modal" class="sapc-close-btn">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Tampilan 1: Dua Pilihan Utama -->
            <div id="saPanduanChooserMainView" class="sapc-body">
                <div class="sapc-grid">
                    <!-- Pilihan 1: Informasi Panduan Super Admin -->
                    <button type="button" id="btnSaPilihInformasiPanduan" onclick="pilihSaInformasiPanduan()" class="sapc-choice-card">
                        <div>
                            <div class="sapc-choice-top">
                                <span class="sapc-icon-box is-teal">
                                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                </span>
                                <span class="sapc-pill is-teal">{{ $panduanTotalSteps }} Langkah</span>
                            </div>
                            <h4 class="sapc-choice-title">Informasi Panduan</h4>
                            <p class="sapc-choice-desc">
                                {{ $panduanCardDesc }}
                            </p>
                        </div>
                        <span class="sapc-choice-cta">
                            <span>Buka Informasi Panduan</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </span>
                    </button>

                    <!-- Pilihan 2: Panduan Pengguna (Tutorial Interaktif Super Admin) -->
                    <button type="button" id="btnSaPilihPanduanPengguna" onclick="showSaPanduanTutorialList()" class="sapc-choice-card">
                        <div>
                            <div class="sapc-choice-top">
                                <span class="sapc-icon-box is-coral">
                                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
                                    </svg>
                                </span>
                                <span class="sapc-pill is-coral">Interaktif</span>
                            </div>
                            <h4 class="sapc-choice-title">Panduan Pengguna</h4>
                            <p class="sapc-choice-desc">
                                Tutorial interaktif langsung pada halaman-halaman Super Admin dengan sorotan elemen dan petunjuk langkah demi langkah tanpa mengubah konfigurasi.
                            </p>
                        </div>
                        <span class="sapc-choice-cta">
                            <span>Pilih Tutorial Interaktif</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </span>
                    </button>
                </div>
            </div>

            <!-- Tampilan 2: Daftar Tutorial Interaktif Super Admin -->
            <div id="saPanduanTutorialListView" class="hidden sapc-body">
                <div>
                    <button type="button" onclick="backToSaPanduanChooserMain()" class="sapc-back-btn">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Kembali ke Pilihan Panduan</span>
                    </button>
                </div>

                <div class="sapc-tour-list space-y-3">
                    @foreach ($interactiveTours as $tour)
                        @php
                            $tourIcon = $tour['icon'] ?? 'document';
                        @endphp
                        <div class="sapc-tour-card" data-sa-tour-card="{{ $tour['id'] }}">
                            <div class="sapc-tour-left">
                                <span class="sapc-icon-box is-teal">
                                    @switch($tourIcon)
                                        @case('shield')
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                            @break
                                        @case('layers')
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" />
                                            </svg>
                                            @break
                                        @case('adjustments')
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                            </svg>
                                            @break
                                        @case('swatch')
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                                            </svg>
                                            @break
                                        @case('clipboard')
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                            </svg>
                                            @break
                                        @case('sparkles')
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                                            </svg>
                                            @break
                                        @default
                                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                    @endswitch
                                </span>
                                <div>
                                    <div class="sapc-tour-title-row">
                                        <span class="sapc-tour-title">{{ $tour['title'] }}</span>
                                        <span class="sapc-pill is-teal">{{ $tour['badge'] }}</span>
                                    </div>
                                    <p class="sapc-tour-desc">{{ $tour['desc'] }}</p>
                                </div>
                            </div>
                            <button type="button"
                                onclick="mulaiSaTutorialInteraktif('{{ $tour['id'] }}')"
                                class="sapc-start-btn">
                                <span>Mulai Panduan</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Informasi Panduan Super Admin -->
    <div id="saInformasiPanduanModal" tabindex="-1" aria-hidden="true"
        style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px);"
        class="hidden fixed inset-0 z-50 justify-center items-center w-full h-full p-3 sm:p-6 overflow-y-auto">
        <div style="max-width: 52rem;" class="relative w-full max-w-4xl my-auto">
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col border border-gray-100">
                <div id="saPanduanContentArea" style="min-height: 440px;" class="bg-white p-6 sm:p-7 flex flex-col justify-between"></div>

                <div class="bg-[#F8FAFC] border-t border-gray-200/80 px-6 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <div id="saPanduanDots" class="flex items-center gap-1.5 flex-wrap"></div>
                        <span id="saPanduanStepIndicator" class="text-xs font-semibold text-gray-600 ml-2">
                            Langkah 1 dari {{ $panduanTotalSteps }}
                        </span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; margin-left: auto;">
                        <button type="button" id="btnSaSkipPanduan" onclick="closeSaInformasiPanduanModal()"
                            style="display: inline-flex; align-items: center; justify-content: center; background-color: transparent; border: none; color: #64748B; font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; padding: 9px 16px; border-radius: 12px; cursor: pointer; transition: all 0.15s ease;"
                            onmouseover="this.style.color='#0F172A'; this.style.backgroundColor='#E2E8F0';"
                            onmouseout="this.style.color='#64748B'; this.style.backgroundColor='transparent';">
                            Lewati
                        </button>

                        <button type="button" id="btnSaPrevPanduan" onclick="prevSaPanduanStep()"
                            style="display: none; align-items: center; gap: 7px; background-color: #FFFFFF; border: 1.5px solid #CBD5E1; color: #334155; font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; padding: 9px 18px; border-radius: 12px; cursor: pointer; transition: all 0.15s ease;">
                            <svg style="width: 15px; height: 15px; display: block;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            <span>Sebelumnya</span>
                        </button>

                        <button type="button" id="btnSaNextPanduan" onclick="nextSaPanduanStep()"
                            style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: linear-gradient(135deg, #26736B 0%, #164E4A 100%); border: none; color: #FFFFFF; font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; padding: 9.5px 22px; border-radius: 12px; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 3px 10px rgba(22, 78, 74, 0.28);">
                            <span id="btnSaNextPanduanText">Selanjutnya</span>
                            <svg id="btnSaNextPanduanIcon" style="width: 15px; height: 15px; display: block;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const saPanduanIconPaths = {
            'shield': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>',
            'key': '<path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>',
            'refresh': '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>',
            'lock': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>',
            'cog': '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'chart': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
            'table': '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
            'clipboard': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
            'eye': '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>',
            'arrow-left': '<path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>',
            'layers': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>',
            'plus-circle': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>',
            'edit': '<path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>',
            'users': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
            'adjustments': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>',
            'collection': '<path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>',
            'document-text': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
            'swatch': '<path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>',
            'archive': '<path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>',
            'sparkles': '<path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>',
            'globe': '<path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
            'book': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
            'check-circle': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>'
        };

        function getSaPanduanIconSvg(name, sizePx) {
            const path = saPanduanIconPaths[name] || saPanduanIconPaths['book'];
            return `<svg style="width: ${sizePx}px; height: ${sizePx}px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${path}</svg>`;
        }

        const saPanduanSteps = @json($panduanSteps);
        let currentSaPanduanStep = 0;

        function openSaPanduanChooserModal() {
            const modal = document.getElementById('saPanduanChooserModal');
            if (!modal) return;
            backToSaPanduanChooserMain();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeSaPanduanChooserModal() {
            const modal = document.getElementById('saPanduanChooserModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function showSaPanduanTutorialList() {
            document.getElementById('saPanduanChooserMainView')?.classList.add('hidden');
            document.getElementById('saPanduanTutorialListView')?.classList.remove('hidden');
            const titleEl = document.getElementById('saPanduanChooserTitle');
            const subEl = document.getElementById('saPanduanChooserSubtitle');
            if (titleEl) titleEl.textContent = 'Tutorial Interaktif Super Admin';
            if (subEl) subEl.textContent = 'Pilih tutorial di bawah untuk memulai sorotan langkah demi langkah.';
        }

        function backToSaPanduanChooserMain() {
            document.getElementById('saPanduanChooserMainView')?.classList.remove('hidden');
            document.getElementById('saPanduanTutorialListView')?.classList.add('hidden');
            const titleEl = document.getElementById('saPanduanChooserTitle');
            const subEl = document.getElementById('saPanduanChooserSubtitle');
            if (titleEl) titleEl.textContent = 'Panduan Penggunaan Super Admin';
            if (subEl) subEl.textContent = 'Pilih jenis panduan yang ingin Anda buka.';
        }

        function pilihSaInformasiPanduan() {
            closeSaPanduanChooserModal();
            openSaInformasiPanduanModal();
        }

        function mulaiSaTutorialInteraktif(tourId) {
            closeSaPanduanChooserModal();
            if (window.SuperAdminTutorial && typeof window.SuperAdminTutorial.start === 'function') {
                window.SuperAdminTutorial.start(tourId);
            }
        }

        function renderSaPanduanStep(index) {
            currentSaPanduanStep = Math.max(0, Math.min(index, saPanduanSteps.length - 1));
            const step = saPanduanSteps[currentSaPanduanStep];

            const contentHtml = `
                <div style="width: 100%; display: flex; flex-direction: column; justify-content: space-between; height: 100%;">
                    <div style="display: flex; align-items: flex-start; gap: 18px; padding: 18px 20px; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 16px; margin-bottom: 18px; min-height: 106px;">
                        <div style="width: 54px; height: 54px; min-width: 54px; min-height: 54px; background: linear-gradient(135deg, #26736B 0%, #164E4A 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; box-shadow: 0 4px 12px rgba(22, 78, 74, 0.25); flex-shrink: 0;">
                            ${getSaPanduanIconSvg(step.icon, 28)}
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <span style="display: inline-block; background-color: #E6F4F1; color: #164E4A; font-weight: 600; font-size: 11px; padding: 3px 11px; border-radius: 9999px; margin-bottom: 6px; border: 1px solid rgba(22, 78, 74, 0.2); font-family: 'Inter', sans-serif;">
                                ${step.badge}
                            </span>
                            <h3 style="font-family: 'Montserrat', sans-serif; font-size: 19px; font-weight: 700; color: #0F172A; margin: 0 0 5px 0; line-height: 1.3;">
                                ${step.title}
                            </h3>
                            <p style="font-family: 'Inter', sans-serif; font-size: 13px; color: #64748B; margin: 0; line-height: 1.5;">
                                ${step.description}
                            </p>
                        </div>
                    </div>

                    <div class="sa-panduan-items-grid">
                        ${step.items.map(item => `
                            <div style="display: flex; flex-direction: row; align-items: flex-start; gap: 14px; padding: 16px 18px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03); min-height: 88px; transition: all 0.2s ease;"
                                onmouseover="this.style.borderColor='#26736B'; this.style.backgroundColor='#F8FCFB'; this.style.boxShadow='0 4px 12px rgba(22,78,74,0.12)'; this.style.transform='translateY(-2px)';"
                                onmouseout="this.style.borderColor='#E2E8F0'; this.style.backgroundColor='#FFFFFF'; this.style.boxShadow='0 1px 3px rgba(0, 0, 0, 0.03)'; this.style.transform='translateY(0)';">
                                <div style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; background-color: #E6F4F1; border: 1px solid #BFE0D9; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #164E4A; flex-shrink: 0; margin-top: 2px;">
                                    ${getSaPanduanIconSvg(item.icon, 20)}
                                </div>
                                <div style="flex: 1; min-width: 0; display: flex; flex-direction: column;">
                                    <h4 style="font-family: 'Montserrat', sans-serif; font-size: 14px; font-weight: 700; color: #1E293B; margin: 0 0 4px 0; line-height: 1.35;">
                                        ${item.title}
                                    </h4>
                                    <p style="font-family: 'Inter', sans-serif; font-size: 12px; color: #64748B; margin: 0; line-height: 1.5;">
                                        ${item.desc}
                                    </p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;

            $('#saPanduanContentArea').html(contentHtml);
            $('#saPanduanStepIndicator').text(`Langkah ${currentSaPanduanStep + 1} dari ${saPanduanSteps.length}`);

            let dotsHtml = '';
            for (let i = 0; i < saPanduanSteps.length; i++) {
                if (i === currentSaPanduanStep) {
                    dotsHtml += `<button type="button" onclick="goToSaPanduanStep(${i})" title="Langkah ${i + 1}" style="width: 28px; height: 28px; min-width: 28px; border-radius: 9999px; background: linear-gradient(135deg, #26736B 0%, #164E4A 100%); color: #FFFFFF; font-family: 'Inter', sans-serif; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(22, 78, 74, 0.35); border: 2px solid #FFFFFF; outline: 2px solid #164E4A; cursor: pointer;">${i + 1}</button>`;
                } else if (i < currentSaPanduanStep) {
                    dotsHtml += `<button type="button" onclick="goToSaPanduanStep(${i})" title="Langkah ${i + 1}" style="width: 24px; height: 24px; min-width: 24px; border-radius: 9999px; background-color: #E6F4F1; color: #164E4A; font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #9ACBD0; cursor: pointer;">${i + 1}</button>`;
                } else {
                    dotsHtml += `<button type="button" onclick="goToSaPanduanStep(${i})" title="Langkah ${i + 1}" style="width: 24px; height: 24px; min-width: 24px; border-radius: 9999px; background-color: #F1F5F9; color: #94A3B8; font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #E2E8F0; cursor: pointer;">${i + 1}</button>`;
                }
                if (i < saPanduanSteps.length - 1) {
                    const lineColor = i < currentSaPanduanStep ? '#26736B' : '#E2E8F0';
                    dotsHtml += `<span style="width: 8px; height: 2px; background-color: ${lineColor}; border-radius: 2px; display: inline-block;"></span>`;
                }
            }
            $('#saPanduanDots').html(dotsHtml);

            $('#btnSaPrevPanduan').css('display', currentSaPanduanStep > 0 ? 'inline-flex' : 'none');
            $('#btnSaSkipPanduan').css('display', currentSaPanduanStep === saPanduanSteps.length - 1 ? 'none' : 'inline-flex');

            if (currentSaPanduanStep === saPanduanSteps.length - 1) {
                $('#btnSaNextPanduanText').text('Selesai');
                $('#btnSaNextPanduanIcon').hide().empty();
                $('#btnSaNextPanduan').css({ 'background': '#164E4A', 'padding': '9.5px 28px', 'font-weight': '700' });
            } else {
                $('#btnSaNextPanduanText').text('Selanjutnya');
                $('#btnSaNextPanduanIcon').show().html('<path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>');
                $('#btnSaNextPanduan').css({ 'background': 'linear-gradient(135deg, #26736B 0%, #164E4A 100%)', 'padding': '9.5px 22px', 'font-weight': '600' });
            }
        }

        function openSaInformasiPanduanModal() {
            const modal = document.getElementById('saInformasiPanduanModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            renderSaPanduanStep(0);
        }

        function closeSaInformasiPanduanModal() {
            const modal = document.getElementById('saInformasiPanduanModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function nextSaPanduanStep() {
            if (currentSaPanduanStep < saPanduanSteps.length - 1) {
                renderSaPanduanStep(currentSaPanduanStep + 1);
            } else {
                closeSaInformasiPanduanModal();
            }
        }

        function prevSaPanduanStep() {
            if (currentSaPanduanStep > 0) {
                renderSaPanduanStep(currentSaPanduanStep - 1);
            }
        }

        function goToSaPanduanStep(idx) {
            renderSaPanduanStep(idx);
        }
    </script>
</body>
</html>
