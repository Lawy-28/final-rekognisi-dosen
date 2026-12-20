<x-header></x-header>

<style>
    .admin-detail-dialog {
        width: min(94vw, 960px);
        max-height: 85vh;
        background: #FFFFFF;
        border-radius: 20px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 24px 54px -12px rgba(15, 23, 42, 0.28);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .admin-detail-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.05fr) minmax(0, 1.15fr);
        gap: 22px;
        padding: 22px 24px;
        overflow: hidden;
        min-height: 0;
        flex: 1 1 auto;
    }

    .admin-detail-left {
        display: flex;
        flex-direction: column;
        gap: 16px;
        overflow-y: auto;
        max-height: calc(85vh - 114px);
        padding-right: 4px;
        min-width: 0;
    }

    .admin-detail-right {
        display: flex;
        flex-direction: column;
        min-height: 0;
        min-width: 0;
        max-height: calc(85vh - 114px);
        border-left: 1px solid #F1F5F9;
        padding-left: 20px;
    }

    .admin-detail-photo-scroll {
        overflow-y: auto;
        flex: 1 1 auto;
        padding-right: 4px;
    }

    .admin-detail-photo-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .admin-detail-photo-grid.is-single {
        grid-template-columns: minmax(0, 1fr);
    }

    .admin-detail-photo-tile {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        padding: 0;
        cursor: pointer;
    }

    .admin-detail-photo-grid.is-single .admin-detail-photo-tile {
        aspect-ratio: 16 / 10;
    }

    .admin-detail-photo-tile img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.2s ease;
    }

    .admin-detail-photo-grid.is-single .admin-detail-photo-tile img {
        object-fit: contain;
    }

    .admin-detail-photo-tile:hover img {
        transform: scale(1.03);
    }

    .admin-detail-photo-badge {
        position: absolute;
        right: 8px;
        bottom: 8px;
        width: 28px;
        height: 28px;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.65);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    @media (max-width: 768px) {
        .admin-detail-dialog {
            width: 94vw;
            max-height: 88vh;
            border-radius: 16px;
        }
        .admin-detail-layout {
            display: flex;
            flex-direction: column;
            gap: 18px;
            padding: 16px;
            overflow-y: auto;
        }
        .admin-detail-left,
        .admin-detail-right {
            overflow-y: visible;
            max-height: none;
            padding-right: 0;
            padding-left: 0;
            border-left: none;
        }
        .admin-detail-right {
            border-top: 1px solid #F1F5F9;
            padding-top: 16px;
        }
        .admin-detail-photo-scroll {
            overflow-y: visible;
            padding-right: 0;
        }
    }

    /* Modern Clean Dashboard UI — Laporan & Saran */
    .ls-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin-top: 22px;
    }

    .ls-stat-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 18px 20px;
        box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.06);
        display: flex;
        align-items: center;
        gap: 16px;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .ls-stat-card:hover {
        border-color: #9ACBD0;
        box-shadow: 0 8px 22px -6px rgba(0, 106, 113, 0.12);
    }

    .ls-stat-icon {
        width: 48px;
        height: 48px;
        min-width: 48px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ls-stat-icon.is-teal {
        background: #E6F4F4;
        color: #006A71;
    }

    .ls-stat-icon.is-cyan {
        background: #ECFEFF;
        color: #0E7490;
    }

    .ls-stat-icon.is-slate {
        background: #F1F5F9;
        color: #334155;
    }

    .ls-stat-label {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: #64748B;
        letter-spacing: 0.01em;
    }

    .ls-stat-value {
        margin: 2px 0 0;
        font-size: 26px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.2;
    }

    .ls-stat-caption {
        margin: 2px 0 0;
        font-size: 11.5px;
        color: #94A3B8;
    }

    .ls-main-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-top: 3px solid #48A6A7;
        border-radius: 20px;
        box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.08);
        padding: 22px 24px 24px;
        margin-top: 20px;
    }

    .ls-card-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 16px;
        margin-bottom: 18px;
        border-bottom: 1px solid #F1F5F9;
    }

    .ls-card-title-group {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .ls-card-title-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: #E6F4F4;
        color: #006A71;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ls-card-title {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.3;
    }

    .ls-card-subtitle {
        margin: 2px 0 0;
        font-size: 12.5px;
        color: #64748B;
    }

    .ls-count-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 13px;
        border-radius: 9999px;
        background: #F0F9FA;
        border: 1px solid #CCEAEA;
        color: #006A71;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .ls-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
    }

    .ls-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
        text-align: left;
        color: #334155;
    }

    .ls-table thead th {
        background: #F8FAFC;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        padding: 13px 16px;
        border-bottom: 1px solid #E2E8F0;
        white-space: nowrap;
    }

    .ls-table tbody tr {
        border-bottom: 1px solid #F1F5F9;
        transition: background-color 0.15s ease;
    }

    .ls-table tbody tr:last-child {
        border-bottom: none;
    }

    .ls-table tbody tr:hover {
        background-color: #F7FCFC;
    }

    .ls-table tbody td {
        padding: 15px 16px;
        vertical-align: top;
    }

    .ls-table thead th.ls-action-col,
    .ls-table tbody td.ls-action-col {
        text-align: center;
        padding-left: 16px;
        padding-right: 36px;
        white-space: nowrap;
        width: 1%;
    }

    .ls-action-group {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .ls-reporter-cell {
        display: flex;
        align-items: flex-start;
        gap: 11px;
    }

    .ls-reporter-avatar {
        width: 36px;
        height: 36px;
        min-width: 36px;
        border-radius: 9999px;
        background: #E6F4F4;
        color: #006A71;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ls-photo-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .ls-photo-pill.has-photos {
        background: #E6F4F4;
        color: #006A71;
    }

    .ls-photo-pill.no-photos {
        background: #F1F5F9;
        color: #64748B;
    }

    .ls-empty-state {
        padding: 44px 24px;
        text-align: center;
        border-radius: 16px;
        border: 1.5px dashed #CBD5E1;
        background: linear-gradient(180deg, #F8FCFC 0%, #FFFFFF 100%);
    }

    .ls-empty-icon-outer {
        width: 72px;
        height: 72px;
        margin: 0 auto 14px;
        border-radius: 9999px;
        background: #F0F9FA;
        border: 1px solid #D4EEEE;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .ls-empty-icon-inner {
        width: 50px;
        height: 50px;
        border-radius: 9999px;
        background: #E0F4F5;
        color: #006A71;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @media (max-width: 900px) {
        .ls-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .ls-table thead th.ls-action-col,
        .ls-table tbody td.ls-action-col {
            padding-right: 28px;
        }
    }

    @media (max-width: 640px) {
        .ls-stats-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
        .ls-main-card {
            padding: 16px;
            border-radius: 16px;
        }
        .ls-table thead th.ls-action-col,
        .ls-table tbody td.ls-action-col {
            padding-right: 20px;
        }
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">
    <x-sidebar></x-sidebar>

    @php
        $totalReportsCount = (int) $reports->total();
        $reportsWithPhotosCount = \App\Models\FeedbackReport::has('photos')->count();
        $totalPhotosCount = \App\Models\FeedbackReportPhoto::count();
    @endphp

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'" class="transition-all duration-300 p-6 sm:p-8 bg-gray-100 min-h-screen">
        <x-navbar title="Laporan & Saran" description="Daftar masukan dan laporan kendala dari pengguna Website Rekognisi Dosen." />

        <!-- Ringkasan Laporan (Data Aktual Database) -->
        <section id="laporanSaranSummaryCards" class="ls-stats-grid" aria-label="Ringkasan Laporan dan Saran">
            <div class="ls-stat-card">
                <div class="ls-stat-icon is-teal" aria-hidden="true">
                    <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8.96 8.96 0 013 12c0-4.97 4.03-9 9-9s9 4.03 9 9-4.03 9-9 9a8.96 8.96 0 01-4.3-1.1L4 20z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="ls-stat-label">Total Laporan Masuk</p>
                    <p id="statTotalReports" class="ls-stat-value">{{ $totalReportsCount }}</p>
                    <p class="ls-stat-caption">Seluruh laporan &amp; saran tercatat</p>
                </div>
            </div>

            <div class="ls-stat-card">
                <div class="ls-stat-icon is-cyan" aria-hidden="true">
                    <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="ls-stat-label">Laporan dengan Foto Bukti</p>
                    <p id="statReportsWithPhotos" class="ls-stat-value">{{ $reportsWithPhotosCount }}</p>
                    <p class="ls-stat-caption">Dilengkapi lampiran visual</p>
                </div>
            </div>

            <div class="ls-stat-card">
                <div class="ls-stat-icon is-slate" aria-hidden="true">
                    <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="ls-stat-label">Total Foto Bukti</p>
                    <p id="statTotalPhotos" class="ls-stat-value">{{ $totalPhotosCount }}</p>
                    <p class="ls-stat-caption">Tersimpan aman di penyimpanan privat</p>
                </div>
            </div>
        </section>

        <!-- Card Utama Daftar Laporan -->
        <div class="ls-main-card">
            <div class="ls-card-header">
                <div class="ls-card-title-group">
                    <div class="ls-card-title-icon" aria-hidden="true">
                        <svg style="width: 19px; height: 19px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="ls-card-title">Daftar Laporan Masuk</h2>
                        <p class="ls-card-subtitle">Pantau laporan bug dan saran dari Dosen, Penanggung Jawab, dan Tendik.</p>
                    </div>
                </div>
                <span class="ls-count-pill">
                    <span>Total {{ $totalReportsCount }} laporan tercatat</span>
                </span>
            </div>

            @if ($reports->isEmpty())
                <div id="laporanSaranEmptyState" class="ls-empty-state">
                    <div class="ls-empty-icon-outer" aria-hidden="true">
                        <div class="ls-empty-icon-inner">
                            <svg style="width: 26px; height: 26px;" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8.96 8.96 0 013 12c0-4.97 4.03-9 9-9s9 4.03 9 9-4.03 9-9 9a8.96 8.96 0 01-4.3-1.1L4 20z" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-base font-bold text-gray-800">Belum Ada Laporan &amp; Saran</h3>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1.5 max-w-md mx-auto leading-relaxed">
                        Laporan bug atau saran yang dikirim pengguna melalui tombol Customer Service akan muncul di halaman ini.
                    </p>
                </div>
            @else
                <div class="ls-table-wrap">
                    <table class="ls-table">
                        <thead>
                            <tr>
                                <th scope="col">Pelapor</th>
                                <th scope="col">Tanggal &amp; Waktu</th>
                                <th scope="col">Ringkasan Deskripsi</th>
                                <th scope="col" style="text-align: center;">Foto</th>
                                <th scope="col" class="ls-action-col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reports as $report)
                                <tr>
                                    <td>
                                        <div class="ls-reporter-cell">
                                            <span class="ls-reporter-avatar" aria-hidden="true">
                                                {{ \App\Models\User::initialsFromName($report->reporter_name) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-gray-900 leading-snug">{{ $report->reporter_name }}</div>
                                                <span class="inline-flex items-center mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E6F4F4] text-[#006A71]">
                                                    {{ $report->reporterRoleLabel() }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap text-xs text-gray-600">
                                        {{ $report->created_at?->format('d M Y, H:i') ?? '-' }}
                                    </td>
                                    <td class="max-w-md">
                                        <p class="text-gray-700 leading-relaxed break-words" style="margin: 0;">
                                            {{ \Illuminate\Support\Str::limit($report->description, 150) }}
                                        </p>
                                    </td>
                                    <td style="text-align: center;" class="whitespace-nowrap">
                                        <span class="ls-photo-pill {{ $report->photos_count > 0 ? 'has-photos' : 'no-photos' }}">
                                            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>{{ $report->photos_count }} foto</span>
                                        </span>
                                    </td>
                                    <td class="ls-action-col">
                                        <div class="ls-action-group">
                                            <button type="button"
                                                onclick="openAdminReportDetail('{{ route('feedback-reports.show', $report) }}')"
                                                title="Lihat Detail"
                                                aria-label="Lihat detail laporan dari {{ $report->reporter_name }}"
                                                class="relative group inline-flex items-center justify-center w-9 h-9 rounded-lg hover:bg-[#E6F4F4] transition cursor-pointer">
                                                <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#006A71] transition" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                                </svg>
                                                <span class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 hidden group-hover:block bg-white border border-gray-200 shadow-lg text-gray-700 text-xs font-medium rounded-lg py-1.5 px-2.5 whitespace-nowrap z-10">
                                                    Lihat Detail
                                                </span>
                                            </button>
                                            <button type="button"
                                                onclick="confirmDeleteFeedbackReport('{{ route('feedback-reports.destroy', $report) }}', {{ \Illuminate\Support\Js::from($report->reporter_name) }})"
                                                title="Hapus Permanen"
                                                aria-label="Hapus permanen laporan dari {{ $report->reporter_name }}"
                                                class="relative group inline-flex items-center justify-center w-9 h-9 rounded-lg hover:bg-red-50 transition cursor-pointer">
                                                <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd" />
                                                </svg>
                                                <span class="pointer-events-none absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 hidden group-hover:block bg-white border border-gray-200 shadow-lg text-gray-700 text-xs font-medium rounded-lg py-1.5 px-2.5 whitespace-nowrap z-10">
                                                    Hapus
                                                </span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($reports->hasPages())
                    <div class="mt-6">
                        {{ $reports->links() }}
                    </div>
                @endif
            @endif
        </div>
    </main>

    <!-- Modal Detail Laporan (Layout Landscape 2 Kolom Desktop, Vertikal Mobile) -->
    <div id="adminReportDetailModal"
        onclick="if (event.target === this) closeAdminReportDetail();"
        style="background-color: rgba(15, 23, 42, 0.58); backdrop-filter: blur(4px); z-index: 60;"
        class="hidden fixed inset-0 justify-center items-center w-full h-full p-4 overflow-y-auto"
        role="dialog" aria-modal="true" aria-labelledby="adminDetailTitle">
        <div class="admin-detail-dialog" onclick="event.stopPropagation()">
            <div class="px-6 py-4 bg-[#F0F9FA] border-b border-gray-200 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 id="adminDetailTitle" class="text-base font-bold text-[#006A71]">Detail Laporan &amp; Saran</h3>
                    <p id="adminDetailMeta" class="text-xs text-gray-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeAdminReportDetail()"
                    class="w-8 h-8 rounded-full border border-gray-200 bg-white text-gray-500 hover:bg-gray-100 hover:text-gray-900 inline-flex items-center justify-center cursor-pointer"
                    aria-label="Tutup detail laporan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="adminDetailBody" class="admin-detail-layout"></div>
        </div>
    </div>

    <!-- Modal Lightbox Preview Foto Besar -->
    <div id="adminPhotoLightboxModal"
        onclick="if (event.target === this) closeAdminPhotoLightbox();"
        style="background-color: rgba(15, 23, 42, 0.82); backdrop-filter: blur(4px); z-index: 75;"
        class="hidden fixed inset-0 justify-center items-center w-full h-full p-4"
        role="dialog" aria-modal="true" aria-labelledby="adminLightboxCaption">
        <div class="relative max-w-4xl w-full flex flex-col items-center gap-3" onclick="event.stopPropagation()">
            <div class="w-full flex items-center justify-between text-white px-2">
                <p id="adminLightboxCaption" class="text-sm font-semibold truncate"></p>
                <button type="button" onclick="closeAdminPhotoLightbox()"
                    class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white inline-flex items-center justify-center cursor-pointer"
                    aria-label="Tutup preview foto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <img id="adminLightboxImg" src="about:blank" alt="Preview Foto Laporan"
                class="max-h-[76vh] max-w-full rounded-xl shadow-2xl bg-white object-contain" />
            <div id="adminLightboxNav" class="flex items-center gap-3">
                <button type="button" id="adminLightboxPrev" onclick="stepAdminLightbox(-1)"
                    class="px-4 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer">
                    Sebelumnya
                </button>
                <span id="adminLightboxCounter" class="text-xs text-white/80 font-medium"></span>
                <button type="button" id="adminLightboxNext" onclick="stepAdminLightbox(1)"
                    class="px-4 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer">
                    Selanjutnya
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentLightboxPhotos = [];
        let currentLightboxIndex = 0;

        function openAdminReportDetail(url) {
            const modal = document.getElementById('adminReportDetailModal');
            const meta = document.getElementById('adminDetailMeta');
            const body = document.getElementById('adminDetailBody');
            if (!modal || !body) return;

            meta.textContent = 'Memuat detail...';
            body.innerHTML = '<div style="grid-column: 1 / -1;" class="text-sm text-gray-500 text-center py-12">Memuat detail laporan...</div>';
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('Gagal memuat detail.');
                    return res.json();
                })
                .then(function (data) {
                    meta.textContent = data.created_at_formatted || '-';
                    body.innerHTML = '';

                    // Area Kiri: Informasi Pelapor, Tanggal, & Deskripsi Lengkap
                    const leftCol = document.createElement('div');
                    leftCol.className = 'admin-detail-left';

                    const infoBox = document.createElement('div');
                    infoBox.className = 'flex flex-wrap items-center justify-between gap-2 p-3.5 rounded-xl bg-gray-50 border border-gray-200';

                    const nameWrap = document.createElement('div');
                    const nameEl = document.createElement('p');
                    nameEl.className = 'text-sm font-bold text-gray-900';
                    nameEl.textContent = data.reporter_name || '-';
                    nameWrap.appendChild(nameEl);

                    const roleBadge = document.createElement('span');
                    roleBadge.className = 'inline-flex items-center mt-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#E6F4F4] text-[#006A71]';
                    roleBadge.textContent = data.reporter_role_label || '-';
                    nameWrap.appendChild(roleBadge);
                    infoBox.appendChild(nameWrap);

                    const metaRight = document.createElement('div');
                    metaRight.className = 'text-right';
                    const dateEl = document.createElement('p');
                    dateEl.className = 'text-xs text-gray-600 font-medium';
                    dateEl.textContent = data.created_at_formatted || '-';
                    metaRight.appendChild(dateEl);

                    const charEl = document.createElement('p');
                    charEl.className = 'text-xs text-gray-400 mt-0.5';
                    charEl.textContent = (data.char_count || 0) + ' karakter';
                    metaRight.appendChild(charEl);
                    infoBox.appendChild(metaRight);
                    leftCol.appendChild(infoBox);

                    const descSection = document.createElement('div');
                    const descHeading = document.createElement('h4');
                    descHeading.className = 'text-xs font-bold uppercase tracking-wider text-gray-500 mb-2';
                    descHeading.textContent = 'Deskripsi Masalah / Saran';
                    descSection.appendChild(descHeading);

                    const descText = document.createElement('p');
                    descText.className = 'text-sm text-gray-800 whitespace-pre-line leading-relaxed break-words bg-white p-4 rounded-xl border border-gray-200';
                    descText.textContent = data.description || '';
                    descSection.appendChild(descText);
                    leftCol.appendChild(descSection);

                    // Area Kanan: Galeri Foto Bukti (scrollable mandiri)
                    const rightCol = document.createElement('div');
                    rightCol.className = 'admin-detail-right';

                    const photos = Array.isArray(data.photos) ? data.photos : [];
                    currentLightboxPhotos = photos;

                    const photoHeading = document.createElement('h4');
                    photoHeading.className = 'text-xs font-bold uppercase tracking-wider text-gray-500 mb-3 shrink-0';
                    photoHeading.textContent = 'Foto Bukti (' + photos.length + ')';
                    rightCol.appendChild(photoHeading);

                    const photoScroll = document.createElement('div');
                    photoScroll.className = 'admin-detail-photo-scroll';

                    if (photos.length === 0) {
                        const emptyPhoto = document.createElement('div');
                        emptyPhoto.className = 'py-10 px-4 text-center rounded-xl border border-dashed border-gray-200 bg-gray-50 text-xs text-gray-500';
                        emptyPhoto.textContent = 'Tidak ada foto bukti yang dilampirkan.';
                        photoScroll.appendChild(emptyPhoto);
                    } else {
                        const grid = document.createElement('div');
                        grid.className = 'admin-detail-photo-grid' + (photos.length === 1 ? ' is-single' : '');

                        photos.forEach(function (photo, idx) {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'admin-detail-photo-tile focus:outline-none focus:ring-2 focus:ring-[#48A6A7]';
                            btn.title = 'Perbesar ' + (photo.original_name || 'foto bukti');
                            btn.setAttribute('aria-label', 'Perbesar foto ' + (photo.original_name || (idx + 1)));
                            btn.addEventListener('click', function () {
                                openAdminPhotoLightbox(idx);
                            });

                            const img = document.createElement('img');
                            img.src = photo.preview_url;
                            img.alt = photo.original_name || 'Foto bukti';
                            img.loading = 'lazy';
                            btn.appendChild(img);

                            const badge = document.createElement('span');
                            badge.className = 'admin-detail-photo-badge';
                            badge.setAttribute('aria-hidden', 'true');
                            badge.innerHTML = '<svg style="width: 14px; height: 14px;" fill="currentColor" viewBox="0 0 20 20"><path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" /></svg>';
                            btn.appendChild(badge);

                            grid.appendChild(btn);
                        });
                        photoScroll.appendChild(grid);
                    }

                    rightCol.appendChild(photoScroll);

                    body.appendChild(leftCol);
                    body.appendChild(rightCol);
                })
                .catch(function () {
                    body.innerHTML = '<div style="grid-column: 1 / -1;" class="text-sm text-red-600 text-center py-12">Gagal memuat detail laporan.</div>';
                });
        }

        function closeAdminReportDetail() {
            const modal = document.getElementById('adminReportDetailModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openAdminPhotoLightbox(index) {
            if (!currentLightboxPhotos.length) return;
            currentLightboxIndex = Math.max(0, Math.min(index, currentLightboxPhotos.length - 1));
            renderAdminLightbox();

            const modal = document.getElementById('adminPhotoLightboxModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function renderAdminLightbox() {
            const photo = currentLightboxPhotos[currentLightboxIndex];
            if (!photo) return;

            document.getElementById('adminLightboxImg').src = photo.preview_url;
            document.getElementById('adminLightboxCaption').textContent = (photo.original_name || 'Foto') + (photo.size_formatted ? ' (' + photo.size_formatted + ')' : '');
            document.getElementById('adminLightboxCounter').textContent = (currentLightboxIndex + 1) + ' / ' + currentLightboxPhotos.length;

            const nav = document.getElementById('adminLightboxNav');
            nav.style.display = currentLightboxPhotos.length > 1 ? 'flex' : 'none';
        }

        function stepAdminLightbox(delta) {
            if (currentLightboxPhotos.length <= 1) return;
            currentLightboxIndex = (currentLightboxIndex + delta + currentLightboxPhotos.length) % currentLightboxPhotos.length;
            renderAdminLightbox();
        }

        function closeAdminPhotoLightbox() {
            const modal = document.getElementById('adminPhotoLightboxModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('adminLightboxImg').src = 'about:blank';
        }

        function confirmDeleteFeedbackReport(deleteUrl, reporterName) {
            Swal.fire({
                title: 'Hapus Laporan Permanen?',
                text: 'Laporan dari ' + (reporterName || 'pengguna') + ' beserta seluruh foto terkait akan dihapus secara permanen dan tidak dapat dipulihkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Ya, Hapus Permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (result) {
                if (!result.isConfirmed) return;

                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                    .then(function (res) {
                        return res.json().then(function (data) {
                            return { ok: res.ok, data: data };
                        }).catch(function () {
                            return { ok: res.ok, data: {} };
                        });
                    })
                    .then(function (result) {
                        if (result.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Dihapus',
                                text: (result.data && result.data.message) ? result.data.message : 'Laporan berhasil dihapus permanen.',
                                confirmButtonColor: '#006A71',
                            }).then(function () {
                                window.location.reload();
                            });
                            return;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menghapus',
                            text: (result.data && result.data.message) ? result.data.message : 'Gagal menghapus laporan. Silakan coba lagi.',
                            confirmButtonColor: '#006A71',
                        });
                    })
                    .catch(function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menghapus',
                            text: 'Terjadi kesalahan jaringan saat menghapus laporan.',
                            confirmButtonColor: '#006A71',
                        });
                    });
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const lightbox = document.getElementById('adminPhotoLightboxModal');
                if (lightbox && !lightbox.classList.contains('hidden')) {
                    closeAdminPhotoLightbox();
                    return;
                }
                const detail = document.getElementById('adminReportDetailModal');
                if (detail && !detail.classList.contains('hidden')) {
                    closeAdminReportDetail();
                }
            }
        });
    </script>
</body>

</html>
