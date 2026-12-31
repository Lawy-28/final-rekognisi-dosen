<x-header></x-header>
@if ($isSuperAdminMode)
    <x-super-admin-theme />
@endif

<style>
    .notif-page {
        --np-primary: {{ $isSuperAdminMode ? '#164E4A' : '#006A71' }};
        --np-primary-hover: {{ $isSuperAdminMode ? '#113D3A' : '#00555B' }};
        --np-accent: {{ $isSuperAdminMode ? '#26736B' : '#48A6A7' }};
        --np-soft: {{ $isSuperAdminMode ? '#EDF5F3' : '#E6F4F4' }};
        --np-soft-border: {{ $isSuperAdminMode ? '#B8D8CF' : '#BFE3E4' }};
        --np-unread-bg: {{ $isSuperAdminMode ? '#F2F8F6' : '#F0FAFA' }};
    }

    .notif-page .np-shell {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }

    .notif-page .np-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px 16px;
        padding: 16px 20px;
        border-bottom: 1px solid #e2e8f0;
        background-color: #fafcfd;
    }

    .notif-page .np-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .notif-page .np-filter-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border-radius: 9999px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .notif-page .np-filter-pill:hover {
        background-color: var(--np-soft);
        border-color: var(--np-soft-border);
        color: var(--np-primary);
    }

    .notif-page .np-filter-pill.is-active {
        background-color: var(--np-primary);
        border-color: var(--np-primary);
        color: #ffffff;
    }

    .notif-page .np-filter-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 20px;
        padding: 0 6px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background-color: #f1f5f9;
        color: #334155;
    }

    .notif-page .np-filter-pill.is-active .np-filter-count {
        background-color: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    .notif-page .np-mark-all-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        color: var(--np-primary);
        background-color: var(--np-soft);
        border: 1px solid var(--np-soft-border);
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }

    .notif-page .np-mark-all-btn:hover:not(:disabled) {
        background-color: var(--np-primary);
        border-color: var(--np-primary);
        color: #ffffff;
    }

    .notif-page .np-mark-all-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .notif-page .np-grid {
        display: grid;
        grid-template-columns: minmax(300px, 40%) minmax(0, 60%);
        min-height: 560px;
    }

    .notif-page .np-list-col {
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        min-width: 0;
        background-color: #ffffff;
    }

    .notif-page .np-list-scroll {
        flex: 1;
        overflow-y: auto;
        max-height: 660px;
    }

    .notif-page .np-item {
        width: 100%;
        text-align: left;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
        border: none;
        border-bottom: 1px solid #f1f5f9;
        border-left: 3px solid transparent;
        background-color: #ffffff;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        text-decoration: none;
    }

    .notif-page .np-item:hover {
        background-color: #f8fafc;
    }

    .notif-page .np-item.is-unread {
        background-color: var(--np-unread-bg);
        border-left-color: var(--np-accent);
    }

    .notif-page .np-item.is-unread:hover {
        background-color: var(--np-soft);
    }

    .notif-page .np-item.is-selected {
        background-color: var(--np-soft);
        border-left-color: var(--np-primary);
    }

    .notif-page .np-avatar {
        width: 42px;
        height: 42px;
        min-width: 42px;
        border-radius: 9999px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .notif-page .np-avatar-initials {
        width: 42px;
        height: 42px;
        min-width: 42px;
        border-radius: 9999px;
        background-color: #cbd5e1;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.03em;
        flex-shrink: 0;
        user-select: none;
    }

    .notif-page .np-avatar-system {
        width: 42px;
        height: 42px;
        min-width: 42px;
        border-radius: 9999px;
        background-color: var(--np-soft);
        border: 1px solid var(--np-soft-border);
        color: var(--np-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .notif-page .np-unread-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background-color: var(--np-primary);
        flex-shrink: 0;
        margin-top: 6px;
    }

    .notif-page .np-item-preview {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }

    .notif-page .np-detail-col {
        display: flex;
        flex-direction: column;
        min-width: 0;
        background-color: #fbfcfd;
        padding: 24px 28px;
    }

    .notif-page .np-detail-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 14px -8px rgba(15, 23, 42, 0.08);
    }

    .notif-page .np-detail-avatar {
        width: 56px;
        height: 56px;
        min-width: 56px;
        border-radius: 9999px;
        object-fit: cover;
        border: 2px solid var(--np-soft-border);
        flex-shrink: 0;
    }

    .notif-page .np-detail-initials {
        width: 56px;
        height: 56px;
        min-width: 56px;
        border-radius: 9999px;
        background-color: #cbd5e1;
        color: #475569;
        border: 2px solid var(--np-soft-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        font-weight: 700;
        letter-spacing: 0.04em;
        flex-shrink: 0;
        user-select: none;
    }

    .notif-page .np-detail-system {
        width: 56px;
        height: 56px;
        min-width: 56px;
        border-radius: 9999px;
        background-color: var(--np-soft);
        border: 2px solid var(--np-soft-border);
        color: var(--np-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .notif-page .np-type-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .notif-page .np-type-approved { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .notif-page .np-type-rejected { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .notif-page .np-type-collaboration { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .notif-page .np-type-comment { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .notif-page .np-type-submitted { background-color: var(--np-soft); color: var(--np-primary); border: 1px solid var(--np-soft-border); }
    .notif-page .np-type-feedback { background-color: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
    .notif-page .np-type-general { background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    .notif-page .np-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: #ffffff;
        background-color: var(--np-primary);
        border: 1px solid var(--np-primary);
        text-decoration: none;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }

    .notif-page .np-cta-btn:hover {
        background-color: var(--np-primary-hover);
        color: #ffffff;
    }

    .notif-page .np-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        text-decoration: none;
        margin-bottom: 14px;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .notif-page .np-back-btn:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    .notif-page .np-pagination {
        padding: 12px 16px;
        border-top: 1px solid #e2e8f0;
        background-color: #fafcfd;
    }

    @media (max-width: 1023.98px) {
        .notif-page .np-grid {
            grid-template-columns: 1fr;
            min-height: 440px;
        }
        .notif-page .np-list-col {
            border-right: none;
        }
        .notif-page .np-detail-col {
            padding: 18px;
        }
        .notif-page .np-shell[data-mobile-view="list"] .np-detail-col {
            display: none;
        }
        .notif-page .np-shell[data-mobile-view="detail"] .np-list-col {
            display: none;
        }
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">
    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="notif-page transition-all duration-300 p-4 sm:p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Notifikasi"
            description="Pantau riwayat pemberitahuan pengajuan, verifikasi, komentar, dan kolaborasi Anda" />

        {{-- Tombol Kembali ke Halaman Sebelumnya --}}
        <div class="mb-4">
            <a href="{{ $backUrl }}" id="notifPageBackBtn"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-[#006A71] bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm hover:bg-gray-50 transition duration-200">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali
            </a>
        </div>

        <div id="notifPageShell" class="np-shell"
            data-mobile-view="{{ $selectedDetail ? 'detail' : 'list' }}"
            data-index-url="{{ route($routePrefix . '.index') }}"
            data-read-all-url="{{ route($routePrefix . '.read-all') }}"
            data-active-filter="{{ $activeFilter }}">

            <!-- Toolbar Filter & Aksi -->
            <div class="np-toolbar">
                <div class="np-filters" role="tablist" aria-label="Filter status notifikasi">
                    <a href="{{ route($routePrefix . '.index', ['filter' => 'all']) }}"
                        class="np-filter-pill {{ $activeFilter === 'all' ? 'is-active' : '' }}"
                        data-filter-tab="all">
                        <span>Semua</span>
                        <span class="np-filter-count" id="npCountTotal">{{ $counts['total'] }}</span>
                    </a>
                    <a href="{{ route($routePrefix . '.index', ['filter' => 'unread']) }}"
                        class="np-filter-pill {{ $activeFilter === 'unread' ? 'is-active' : '' }}"
                        data-filter-tab="unread">
                        <span>Belum Dibaca</span>
                        <span class="np-filter-count" id="npCountUnread">{{ $counts['unread'] }}</span>
                    </a>
                    <a href="{{ route($routePrefix . '.index', ['filter' => 'read']) }}"
                        class="np-filter-pill {{ $activeFilter === 'read' ? 'is-active' : '' }}"
                        data-filter-tab="read">
                        <span>Sudah Dibaca</span>
                        <span class="np-filter-count" id="npCountRead">{{ $counts['read'] }}</span>
                    </a>
                </div>

                <button type="button" id="npMarkAllReadBtn" class="np-mark-all-btn"
                    {{ $counts['unread'] === 0 ? 'disabled' : '' }}>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Tandai Semua Sudah Dibaca</span>
                </button>
            </div>

            <!-- Master-Detail Two Panel -->
            <div class="np-grid">
                <!-- Panel Kiri: Daftar Notifikasi -->
                <section class="np-list-col" aria-label="Daftar Notifikasi">
                    <div class="np-list-scroll" id="npListContainer">
                        @forelse ($notifications as $item)
                            @php
                                $isSelected = $selectedDetail && (int) $selectedDetail['id'] === (int) $item->id;
                                $isUnread = $item->status === 'unread';
                                $showUrl = route($routePrefix . '.show', ['id' => $item->id])
                                    . ($activeFilter !== 'all' ? '?filter=' . urlencode($activeFilter) : '');
                                $itemCreated = $item->created_at ? \Carbon\Carbon::parse($item->created_at) : null;
                            @endphp
                            <a href="{{ $showUrl }}"
                                class="np-item {{ $isUnread ? 'is-unread' : '' }} {{ $isSelected ? 'is-selected' : '' }}"
                                data-notif-id="{{ $item->id }}"
                                data-show-url="{{ route($routePrefix . '.show', ['id' => $item->id]) }}">

                                @if ($item->is_system_sender)
                                    <div class="np-avatar-system" aria-hidden="true">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M17.133 12.632v-1.8a5.406 5.406 0 0 0-4.154-5.262.955.955 0 0 0 .021-.106V3.1a1 1 0 0 0-2 0v2.364a.955.955 0 0 0 .021.106 5.406 5.406 0 0 0-4.154 5.262v1.8C6.867 15.018 5 15.614 5 16.807 5 17.4 5 18 5.538 18h12.924C19 18 19 17.4 19 16.807c0-1.193-1.867-1.789-1.867-4.175ZM8.823 19a3.453 3.453 0 0 0 6.354 0H8.823Z" />
                                        </svg>
                                    </div>
                                @elseif ($item->has_sender_photo)
                                    <img src="{{ $item->sender_photo_url }}" alt="{{ $item->sender_display_name }}" class="np-avatar">
                                @else
                                    <div class="np-avatar-initials">{{ $item->sender_initials }}</div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <p class="text-sm {{ $isUnread ? 'font-bold text-gray-900' : 'font-semibold text-gray-800' }} truncate"
                                                style="margin: 0;">
                                                {{ $item->sender_display_name }}
                                            </p>
                                            @if (!empty($item->sender_role_badge))
                                                @if (($item->sender_role_type ?? '') === 'penanggung_jawab')
                                                    <span style="display: inline-flex; align-items: center; padding: 1px 7px; border-radius: 9999px; font-size: 10px; font-weight: 600; background-color: #E6F4F4; color: #006A71; border: 1px solid #48A6A7; white-space: nowrap;">
                                                        {{ $item->sender_role_badge }}
                                                    </span>
                                                @elseif (($item->sender_role_type ?? '') === 'tendik')
                                                    <span style="display: inline-flex; align-items: center; padding: 1px 7px; border-radius: 9999px; font-size: 10px; font-weight: 600; background-color: #FEF3C7; color: #92400E; border: 1px solid #F59E0B; white-space: nowrap;">
                                                        {{ $item->sender_role_badge }}
                                                    </span>
                                                @elseif (($item->sender_role_type ?? '') === 'admin')
                                                    <span style="display: inline-flex; align-items: center; padding: 1px 7px; border-radius: 9999px; font-size: 10px; font-weight: 600; background-color: #E2E8F0; color: #334155; border: 1px solid #CBD5E1; white-space: nowrap;">
                                                        {{ $item->sender_role_badge }}
                                                    </span>
                                                @endif
                                            @endif
                                        </div>
                                        @if ($isUnread)
                                            <span class="np-unread-dot" title="Belum dibaca"></span>
                                        @endif
                                    </div>

                                    <p class="np-item-preview text-xs text-gray-600 mt-1" style="margin-bottom: 0; line-height: 1.45;">
                                        {{ $item->komentar }}
                                    </p>

                                    <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
                                        <span class="np-type-badge np-type-{{ $item->type_key }}">
                                            {{ $item->type_label }}
                                        </span>
                                        <span class="text-xs text-gray-500 whitespace-nowrap">
                                            {{ $itemCreated ? $itemCreated->format('d-m-Y • H:i') : '-' }}
                                        </span>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="flex flex-col items-center justify-center text-center px-6 py-16">
                                <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-4"
                                    style="background-color: var(--np-soft); color: var(--np-primary); border: 1px solid var(--np-soft-border);">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                    </svg>
                                </div>
                                <p class="text-sm font-semibold text-gray-800" style="margin: 0 0 4px 0;">
                                    @if ($activeFilter === 'unread')
                                        Tidak ada notifikasi belum dibaca
                                    @elseif ($activeFilter === 'read')
                                        Belum ada notifikasi yang sudah dibaca
                                    @else
                                        Belum ada notifikasi
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500 max-w-xs" style="margin: 0; line-height: 1.5;">
                                    @if ($activeFilter === 'unread')
                                        Seluruh notifikasi Anda sudah dibaca. Anda tetap dapat melihat riwayatnya pada tab Semua atau Sudah Dibaca.
                                    @else
                                        Pemberitahuan terkait pengajuan, verifikasi, komentar, dan kolaborasi akan muncul di sini secara otomatis.
                                    @endif
                                </p>
                            </div>
                        @endforelse
                    </div>

                    @if ($notifications->hasPages())
                        <div class="np-pagination">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                </section>

                <!-- Panel Kanan: Detail Notifikasi -->
                <section class="np-detail-col" aria-label="Detail Notifikasi">
                    <div id="npDetailBackWrap" class="{{ $selectedDetail ? '' : 'hidden' }}">
                        <a href="{{ route($routePrefix . '.index', $activeFilter !== 'all' ? ['filter' => $activeFilter] : []) }}"
                            id="npBackToListBtn" class="np-back-btn">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                            <span>Kembali ke Daftar Notifikasi</span>
                        </a>
                    </div>

                    <!-- State Kosong Detail -->
                    <div id="npDetailEmpty"
                        class="{{ $selectedDetail ? 'hidden' : 'flex' }} flex-1 flex-col items-center justify-center text-center py-14 px-6">
                        <div class="w-16 h-16 rounded-2xl flex items-center justify-center mb-4"
                            style="background-color: var(--np-soft); color: var(--np-primary); border: 1px solid var(--np-soft-border);">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 9v.906a2.25 2.25 0 01-1.183 1.981l-6.478 3.488M2.25 9v.906a2.25 2.25 0 001.183 1.981l6.478 3.488m8.839 2.51l-4.66-2.51m0 0l-1.023-.55a2.25 2.25 0 00-2.134 0l-1.022.55m0 0l-4.661 2.51m16.5 1.615a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V8.844a2.25 2.25 0 011.183-1.98l7.5-4.04a2.25 2.25 0 012.134 0l7.5 4.04a2.25 2.25 0 011.183 1.98V19.5z" />
                            </svg>
                        </div>
                        <h2 class="text-base font-semibold text-gray-800" style="margin: 0 0 6px 0;">
                            Detail Notifikasi
                        </h2>
                        <p class="text-sm text-gray-500 max-w-sm" style="margin: 0; line-height: 1.55;">
                            Pilih salah satu notifikasi dari daftar di samping untuk membaca pesan lengkap dan membuka detail rekognisi terkait.
                        </p>
                    </div>

                    <!-- State Detail Aktif -->
                    <div id="npDetailContent" class="{{ $selectedDetail ? '' : 'hidden' }}">
                        <div class="np-detail-card">
                            <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-gray-200">
                                <div class="flex items-center gap-4 min-w-0 flex-1">
                                    <div id="npDetailAvatarWrap">
                                        @if ($selectedDetail)
                                            @if ($selectedDetail['is_system_sender'])
                                                <div class="np-detail-system" aria-hidden="true">
                                                    <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M17.133 12.632v-1.8a5.406 5.406 0 0 0-4.154-5.262.955.955 0 0 0 .021-.106V3.1a1 1 0 0 0-2 0v2.364a.955.955 0 0 0 .021.106 5.406 5.406 0 0 0-4.154 5.262v1.8C6.867 15.018 5 15.614 5 16.807 5 17.4 5 18 5.538 18h12.924C19 18 19 17.4 19 16.807c0-1.193-1.867-1.789-1.867-4.175ZM8.823 19a3.453 3.453 0 0 0 6.354 0H8.823Z" />
                                                    </svg>
                                                </div>
                                            @elseif ($selectedDetail['has_sender_photo'])
                                                <img src="{{ $selectedDetail['sender_photo_url'] }}" alt="{{ $selectedDetail['sender_display_name'] }}" class="np-detail-avatar">
                                            @else
                                                <div class="np-detail-initials">{{ $selectedDetail['sender_initials'] }}</div>
                                            @endif
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 id="npDetailSenderName" class="text-base sm:text-lg font-bold text-gray-900 break-words" style="margin: 0;">
                                                {{ $selectedDetail['sender_display_name'] ?? '' }}
                                            </h2>
                                            <span id="npDetailRoleBadge"
                                                class="{{ !empty($selectedDetail['sender_role_badge']) ? '' : 'hidden' }}"
                                                style="display: {{ !empty($selectedDetail['sender_role_badge']) ? 'inline-flex' : 'none' }}; align-items: center; padding: 2px 9px; border-radius: 9999px; font-size: 11px; font-weight: 600; background-color: #E6F4F4; color: #006A71; border: 1px solid #48A6A7; white-space: nowrap;">
                                                {{ $selectedDetail['sender_role_badge'] ?? '' }}
                                            </span>
                                        </div>
                                        <p id="npDetailDate" class="text-xs sm:text-sm text-gray-500 mt-1" style="margin-bottom: 0;">
                                            {{ $selectedDetail['date_full'] ?? '' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <span id="npDetailTypeBadge"
                                        class="np-type-badge np-type-{{ $selectedDetail['type_key'] ?? 'general' }}">
                                        {{ $selectedDetail['type_label'] ?? 'Notifikasi Sistem' }}
                                    </span>
                                    <span id="npDetailStatusBadge"
                                        style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; white-space: nowrap;">
                                        {{ ($selectedDetail['status'] ?? 'read') === 'unread' ? 'Belum Dibaca' : 'Sudah Dibaca' }}
                                    </span>
                                </div>
                            </div>

                            <div class="py-6">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-2">
                                    Isi Pesan Notifikasi
                                </p>
                                <div class="rounded-xl p-4 sm:p-5 border border-gray-200 bg-gray-50">
                                    <p id="npDetailMessage" class="text-sm sm:text-[15px] text-gray-800 whitespace-pre-line break-words"
                                        style="margin: 0; line-height: 1.7;">{{ $selectedDetail['komentar'] ?? '' }}</p>
                                </div>
                            </div>

                            <div id="npDetailActionArea" class="pt-4 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3">
                                @if ($selectedDetail && $selectedDetail['target']['can_open'])
                                    <a href="{{ $selectedDetail['target']['url'] }}" id="npDetailTargetLink" class="np-cta-btn">
                                        <span>{{ $selectedDetail['target']['button_label'] }}</span>
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                @elseif ($selectedDetail && !empty($selectedDetail['target']['unavailable_reason']))
                                    <div class="flex items-start gap-2.5 px-4 py-3 rounded-xl text-xs sm:text-sm w-full"
                                        style="background-color: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                        </svg>
                                        <span>{{ $selectedDetail['target']['unavailable_reason'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script>
        (function () {
            const shell = document.getElementById('notifPageShell');
            if (!shell) return;

            const csrfToken = "{{ csrf_token() }}";
            const readAllUrl = shell.dataset.readAllUrl;
            const indexUrl = shell.dataset.indexUrl;
            const activeFilter = shell.dataset.activeFilter || 'all';

            const countTotalEl = document.getElementById('npCountTotal');
            const countUnreadEl = document.getElementById('npCountUnread');
            const countReadEl = document.getElementById('npCountRead');
            const markAllBtn = document.getElementById('npMarkAllReadBtn');
            const detailBackWrap = document.getElementById('npDetailBackWrap');
            const backBtn = document.getElementById('npBackToListBtn');
            const detailEmpty = document.getElementById('npDetailEmpty');
            const detailContent = document.getElementById('npDetailContent');
            const detailAvatarWrap = document.getElementById('npDetailAvatarWrap');
            const detailSenderName = document.getElementById('npDetailSenderName');
            const detailRoleBadge = document.getElementById('npDetailRoleBadge');
            const detailDate = document.getElementById('npDetailDate');
            const detailTypeBadge = document.getElementById('npDetailTypeBadge');
            const detailStatusBadge = document.getElementById('npDetailStatusBadge');
            const detailMessage = document.getElementById('npDetailMessage');
            const detailActionArea = document.getElementById('npDetailActionArea');

            function syncCounts(counts) {
                if (!counts) return;
                if (countTotalEl) countTotalEl.textContent = String(counts.total);
                if (countUnreadEl) countUnreadEl.textContent = String(counts.unread);
                if (countReadEl) countReadEl.textContent = String(counts.read);
                if (markAllBtn) markAllBtn.disabled = Number(counts.unread) === 0;

                const navBadge = document.getElementById('notifBadge');
                if (navBadge) navBadge.textContent = String(counts.unread);

                if (Number(counts.unread) === 0) {
                    const navMarkBtn = document.getElementById('markAllReadBtn');
                    if (navMarkBtn) navMarkBtn.style.display = 'none';
                    const navMarkFooter = document.getElementById('markAllReadFooter');
                    if (navMarkFooter) navMarkFooter.style.display = 'none';
                }
            }

            function renderDetailAvatar(n) {
                detailAvatarWrap.textContent = '';
                if (n.is_system_sender) {
                    const wrap = document.createElement('div');
                    wrap.className = 'np-detail-system';
                    wrap.setAttribute('aria-hidden', 'true');
                    wrap.innerHTML = '<svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.133 12.632v-1.8a5.406 5.406 0 0 0-4.154-5.262.955.955 0 0 0 .021-.106V3.1a1 1 0 0 0-2 0v2.364a.955.955 0 0 0 .021.106 5.406 5.406 0 0 0-4.154 5.262v1.8C6.867 15.018 5 15.614 5 16.807 5 17.4 5 18 5.538 18h12.924C19 18 19 17.4 19 16.807c0-1.193-1.867-1.789-1.867-4.175ZM8.823 19a3.453 3.453 0 0 0 6.354 0H8.823Z" /></svg>';
                    detailAvatarWrap.appendChild(wrap);
                } else if (n.has_sender_photo && n.sender_photo_url) {
                    const img = document.createElement('img');
                    img.className = 'np-detail-avatar';
                    img.src = n.sender_photo_url;
                    img.alt = n.sender_display_name || 'Pengguna';
                    detailAvatarWrap.appendChild(img);
                } else {
                    const div = document.createElement('div');
                    div.className = 'np-detail-initials';
                    div.textContent = n.sender_initials || 'PG';
                    detailAvatarWrap.appendChild(div);
                }
            }

            function renderDetailAction(target) {
                detailActionArea.textContent = '';
                if (!target) return;

                if (target.can_open && target.url) {
                    const a = document.createElement('a');
                    a.className = 'np-cta-btn';
                    a.id = 'npDetailTargetLink';
                    a.href = target.url;
                    const span = document.createElement('span');
                    span.textContent = target.button_label || 'Lihat Detail Rekognisi';
                    a.appendChild(span);
                    a.insertAdjacentHTML('beforeend', '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>');
                    detailActionArea.appendChild(a);
                } else if (target.unavailable_reason) {
                    const box = document.createElement('div');
                    box.className = 'flex items-start gap-2.5 px-4 py-3 rounded-xl text-xs sm:text-sm w-full';
                    box.style.backgroundColor = '#fffbeb';
                    box.style.color = '#92400e';
                    box.style.border = '1px solid #fde68a';
                    box.insertAdjacentHTML('beforeend', '<svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>');
                    const span = document.createElement('span');
                    span.textContent = target.unavailable_reason;
                    box.appendChild(span);
                    detailActionArea.appendChild(box);
                }
            }

            function renderDetail(n) {
                renderDetailAvatar(n);
                detailSenderName.textContent = n.sender_display_name || 'Pengguna';

                if (n.sender_role_badge) {
                    detailRoleBadge.textContent = n.sender_role_badge;
                    detailRoleBadge.style.display = 'inline-flex';
                    detailRoleBadge.classList.remove('hidden');
                } else {
                    detailRoleBadge.style.display = 'none';
                    detailRoleBadge.classList.add('hidden');
                }

                detailDate.textContent = n.date_full || '-';
                detailTypeBadge.className = 'np-type-badge np-type-' + (n.type_key || 'general');
                detailTypeBadge.textContent = n.type_label || 'Notifikasi Sistem';
                detailStatusBadge.textContent = n.status === 'unread' ? 'Belum Dibaca' : 'Sudah Dibaca';
                detailMessage.textContent = n.komentar || '';
                renderDetailAction(n.target);

                detailEmpty.classList.add('hidden');
                detailEmpty.classList.remove('flex');
                detailContent.classList.remove('hidden');
                detailBackWrap.classList.remove('hidden');
                shell.setAttribute('data-mobile-view', 'detail');
            }

            document.querySelectorAll('.np-item[data-notif-id]').forEach(function (itemEl) {
                itemEl.addEventListener('click', function (e) {
                    e.preventDefault();
                    const showUrl = itemEl.getAttribute('data-show-url');
                    const href = itemEl.getAttribute('href');
                    if (!showUrl) return;

                    document.querySelectorAll('.np-item.is-selected').forEach(function (el) {
                        el.classList.remove('is-selected');
                    });
                    itemEl.classList.add('is-selected');

                    fetch(showUrl, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    })
                    .then(function (res) {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then(function (data) {
                        if (data && data.notification) {
                            itemEl.classList.remove('is-unread');
                            const dot = itemEl.querySelector('.np-unread-dot');
                            if (dot) dot.remove();

                            renderDetail(data.notification);
                            syncCounts(data.counts);

                            if (window.history && window.history.replaceState && href) {
                                window.history.replaceState({ notifId: data.notification.id }, '', href);
                            }
                        }
                    })
                    .catch(function () {
                        if (href) window.location.href = href;
                    });
                });
            });

            if (backBtn) {
                backBtn.addEventListener('click', function (e) {
                    if (window.innerWidth < 1024) {
                        e.preventDefault();
                        shell.setAttribute('data-mobile-view', 'list');
                        if (window.history && window.history.replaceState) {
                            const backHref = activeFilter !== 'all'
                                ? indexUrl + '?filter=' + encodeURIComponent(activeFilter)
                                : indexUrl;
                            window.history.replaceState({}, '', backHref);
                        }
                    }
                });
            }

            if (markAllBtn) {
                markAllBtn.addEventListener('click', function () {
                    if (markAllBtn.disabled) return;
                    markAllBtn.disabled = true;

                    fetch(readAllUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({})
                    })
                    .then(function (res) {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then(function (data) {
                        document.querySelectorAll('.np-item.is-unread').forEach(function (el) {
                            el.classList.remove('is-unread');
                            const dot = el.querySelector('.np-unread-dot');
                            if (dot) dot.remove();
                        });
                        document.querySelectorAll('#notifDropdown li.notif-item').forEach(function (li) {
                            li.classList.add('bg-gray-100');
                        });
                        if (detailStatusBadge && !detailContent.classList.contains('hidden')) {
                            detailStatusBadge.textContent = 'Sudah Dibaca';
                        }
                        if (data && data.counts) {
                            syncCounts(data.counts);
                        }
                        if (activeFilter === 'unread') {
                            window.location.reload();
                        }
                    })
                    .catch(function () {
                        markAllBtn.disabled = false;
                    });
                });
            }
        })();
    </script>
</body>

</html>
