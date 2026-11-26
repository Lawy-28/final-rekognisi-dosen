<x-header></x-header>

<style>
    /* Super Admin Dashboard — Enterprise, Clean, YARSI Teal Identity */
    .sa-container {
        width: 100%;
    }

    /* Compact Header Bar */
    .sa-context-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px 20px;
        padding: 14px 20px;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .sa-context-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 12px;
        font-size: 13px;
        color: #475569;
    }

    .sa-context-greeting {
        font-weight: 600;
        color: #0f172a;
    }

    .sa-context-divider {
        color: #cbd5e1;
        user-select: none;
    }

    .sa-context-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .sa-btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 13px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .sa-btn-secondary:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .sa-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #ffffff;
        background-color: #006A71;
        border: 1px solid #006A71;
        border-radius: 9px;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .sa-btn-primary:hover {
        background-color: #005359;
    }

    /* Unified 4-Metric Overview Strip (anti repetitive colorful cards) */
    .sa-kpi-strip {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-top: 20px;
        overflow: hidden;
    }

    @media (min-width: 640px) {
        .sa-kpi-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 1024px) {
        .sa-kpi-strip {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }

    .sa-kpi-cell {
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
    }

    .sa-kpi-cell:last-child {
        border-bottom: none;
    }

    @media (min-width: 640px) {
        .sa-kpi-cell {
            border-right: 1px solid #f1f5f9;
        }
        .sa-kpi-cell:nth-child(2n) {
            border-right: none;
        }
        .sa-kpi-cell:nth-last-child(-n+2) {
            border-bottom: none;
        }
    }

    @media (min-width: 1024px) {
        .sa-kpi-cell {
            border-bottom: none;
            border-right: 1px solid #e2e8f0;
        }
        .sa-kpi-cell:nth-child(2n) {
            border-right: 1px solid #e2e8f0;
        }
        .sa-kpi-cell:last-child {
            border-right: none;
        }
    }

    .sa-kpi-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        letter-spacing: 0.02em;
        margin: 0;
    }

    .sa-kpi-value-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
    }

    .sa-kpi-value {
        font-size: 26px;
        font-weight: 700;
        line-height: 1.15;
        color: #0f172a;
        margin: 0;
    }

    .sa-kpi-unit {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
    }

    .sa-kpi-sub {
        font-size: 12px;
        color: #64748b;
        margin: 0;
        line-height: 1.4;
    }

    /* Asymmetric Main Grid: 8 cols primary + 4 cols secondary */
    .sa-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 20px;
        margin-top: 20px;
        align-items: start;
    }

    @media (min-width: 1024px) {
        .sa-main-grid {
            grid-template-columns: minmax(0, 1.85fr) minmax(0, 1fr);
        }
    }

    .sa-panel {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .sa-panel-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px 16px;
        padding: 16px 22px;
        border-bottom: 1px solid #f1f5f9;
    }

    .sa-panel-header > .sa-inline-link {
        flex-shrink: 0;
        margin-top: 2px;
    }

    .sa-panel-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .sa-panel-desc {
        font-size: 12px;
        color: #64748b;
        margin: 2px 0 0 0;
    }

    /* Management Module List */
    .sa-module-item {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px 20px;
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
    }

    .sa-module-item:last-child {
        border-bottom: none;
    }

    .sa-module-info {
        flex: 1 1 280px;
        min-width: 0;
    }

    .sa-module-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 4px;
    }

    .sa-module-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background-color: #f1f5f9;
        color: #006A71;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-module-name {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .sa-module-desc {
        font-size: 12.5px;
        color: #64748b;
        margin: 0 0 8px 42px;
        line-height: 1.45;
    }

    .sa-module-metrics {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 16px;
        margin-left: 42px;
        font-size: 12px;
        color: #475569;
    }

    .sa-module-metrics strong {
        color: #0f172a;
        font-weight: 600;
    }

    .sa-module-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #006A71;
        background-color: #f0f9f9;
        border: 1px solid rgba(0, 106, 113, 0.22);
        border-radius: 8px;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .sa-module-link:hover {
        background-color: #006A71;
        color: #ffffff;
    }

    /* Compact Category Table */
    .sa-table-wrap {
        overflow-x: auto;
    }

    .sa-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .sa-table th {
        text-align: left;
        padding: 10px 16px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .sa-table td {
        padding: 11px 16px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .sa-table tr:last-child td {
        border-bottom: none;
    }

    .sa-table td.num,
    .sa-table th.num {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .sa-status-dot {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 500;
        white-space: nowrap;
    }

    .sa-status-dot::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 9999px;
        display: inline-block;
        flex-shrink: 0;
    }

    .sa-status-dot.active {
        color: #065f46;
    }

    .sa-status-dot.active::before {
        background-color: #10b981;
    }

    .sa-status-dot.inactive {
        color: #64748b;
    }

    .sa-status-dot.inactive::before {
        background-color: #cbd5e1;
    }

    .sa-inline-link {
        font-size: 12px;
        font-weight: 600;
        color: #006A71;
        text-decoration: none;
    }

    .sa-inline-link:hover {
        text-decoration: underline;
    }

    /* Right Column Lists */
    .sa-feature-list {
        list-style: none;
        margin: 0;
        padding: 6px 22px 14px 22px;
    }

    .sa-feature-list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #334155;
    }

    .sa-feature-list li:last-child {
        border-bottom: none;
    }

    .sa-quick-list {
        display: flex;
        flex-direction: column;
        padding: 12px 16px;
        gap: 6px;
    }

    .sa-quick-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 9px;
        text-decoration: none;
        color: #1e293b;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid transparent;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .sa-quick-item:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #006A71;
    }

    .sa-quick-sub {
        display: block;
        font-size: 11.5px;
        font-weight: 400;
        color: #64748b;
        margin-top: 1px;
    }

    .sa-note-box {
        padding: 14px 18px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 12px;
        line-height: 1.55;
        color: #475569;
    }

    .sa-stack {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    @media (max-width: 639.98px) {
        .sa-module-desc,
        .sa-module-metrics {
            margin-left: 0;
        }
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <div class="sa-container">
            <x-navbar title="Dashboard Super Admin" description="Kelola konfigurasi tampilan, struktur formulir, dan navigasi sistem secara terpusat" />

            <!-- A. Compact Contextual Header Bar -->
            <section class="sa-context-bar" aria-label="Ringkasan Sesi Super Admin">
                <div class="sa-context-meta">
                    <span class="sa-context-greeting">Selamat datang, {{ $user->displayName() }}</span>
                    <span class="sa-context-divider" aria-hidden="true">|</span>
                    <span>{{ $currentDate }}</span>
                    @if ($lastUpdatedAt)
                        <span class="sa-context-divider" aria-hidden="true">|</span>
                        <span>Pembaruan konfigurasi terakhir: {{ $lastUpdatedAt->locale('id')->diffForHumans() }}</span>
                    @endif
                </div>

                <div class="sa-context-actions">
                    <a href="{{ route('super-admin.form-builder.publikasi') }}" class="sa-btn-primary">
                        <span>Buka Form Builder</span>
                    </a>
                    <form method="POST" action="{{ route('account.switch-mode') }}" style="margin: 0;">
                        @csrf
                        <input type="hidden" name="mode" value="admin">
                        <button type="submit" class="sa-btn-secondary">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Kembali ke Mode Admin</span>
                        </button>
                    </form>
                </div>
            </section>

            <!-- B. System Configuration Overview Strip -->
            <section class="sa-kpi-strip" aria-label="Ringkasan Konfigurasi Sistem">
                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Menu Sidebar</p>
                    <div class="sa-kpi-value-row">
                        <p class="sa-kpi-value">{{ $sidebarSummary['total'] }}</p>
                        <span class="sa-kpi-unit">item</span>
                    </div>
                    <p class="sa-kpi-sub">
                        {{ $sidebarSummary['active'] }} aktif &middot; {{ $sidebarSummary['inactive'] }} nonaktif
                    </p>
                </div>

                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Kategori Form</p>
                    <div class="sa-kpi-value-row">
                        <p class="sa-kpi-value">{{ $formSummary['categories_total'] }}</p>
                        <span class="sa-kpi-unit">kategori</span>
                    </div>
                    <p class="sa-kpi-sub">
                        {{ $formSummary['categories_active'] }} aktif &middot; {{ $formSummary['sections_active'] }} section aktif
                    </p>
                </div>

                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Custom Fields</p>
                    <div class="sa-kpi-value-row">
                        <p class="sa-kpi-value">{{ $formSummary['custom_fields_total'] }}</p>
                        <span class="sa-kpi-unit">field tambahan</span>
                    </div>
                    <p class="sa-kpi-sub">
                        {{ $formSummary['custom_fields_active'] }} aktif &middot; {{ $formSummary['custom_fields_inactive'] }} nonaktif &middot; {{ $formSummary['custom_fields_archived'] }} arsip
                    </p>
                </div>

                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">UI Settings</p>
                    <div class="sa-kpi-value-row">
                        <p class="sa-kpi-value">{{ $uiSummary['total'] }}</p>
                        <span class="sa-kpi-unit">pengaturan</span>
                    </div>
                    <p class="sa-kpi-sub">
                        {{ $uiSummary['active'] }} aktif &middot; {{ $uiSummary['inactive'] }} nonaktif
                    </p>
                </div>
            </section>

            <!-- Main Two-Column Content -->
            <div class="sa-main-grid">
                <!-- Left Column: Management Overview + 10-Category Form Distribution -->
                <div class="sa-stack">
                    <!-- C. Management Overview (3 Core Modules) -->
                    <section class="sa-panel" aria-label="Modul Manajemen Sistem">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Modul Konfigurasi</h2>
                                <p class="sa-panel-desc">Ringkasan struktur dan kondisi masing-masing modul yang dikelola Super Admin.</p>
                            </div>
                        </div>

                        <!-- 1. Dynamic Sidebar -->
                        <div class="sa-module-item">
                            <div class="sa-module-info">
                                <div class="sa-module-head">
                                    <span class="sa-module-icon" aria-hidden="true">
                                        <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                                        </svg>
                                    </span>
                                    <h3 class="sa-module-name">Dynamic Sidebar</h3>
                                </div>
                                <p class="sa-module-desc">
                                    Struktur navigasi utama, submenu, ikon, urutan tampil, dan visibilitas berdasarkan peran pengguna.
                                </p>
                                <div class="sa-module-metrics">
                                    <span>Menu utama: <strong>{{ $sidebarSummary['parents'] }}</strong></span>
                                    <span>Submenu: <strong>{{ $sidebarSummary['submenus'] }}</strong></span>
                                    <span>Bawaan: <strong>{{ $sidebarSummary['system'] }}</strong></span>
                                    <span>Kustom: <strong>{{ $sidebarSummary['custom'] }}</strong></span>
                                </div>
                            </div>
                            <a href="{{ route('super-admin.sidebar-menus.index') }}" class="sa-module-link">
                                <span>Kelola Sidebar</span>
                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>

                        <!-- 2. UI & Feature Settings -->
                        <div class="sa-module-item">
                            <div class="sa-module-info">
                                <div class="sa-module-head">
                                    <span class="sa-module-icon" aria-hidden="true">
                                        <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                        </svg>
                                    </span>
                                    <h3 class="sa-module-name">UI &amp; Feature Settings</h3>
                                </div>
                                <p class="sa-module-desc">
                                    Pengaturan widget dashboard operasional, visibilitas fitur, teks halaman, serta banner pengumuman.
                                </p>
                                <div class="sa-module-metrics">
                                    <span>Grup pengaturan: <strong>{{ $uiSummary['groups_count'] }}</strong></span>
                                    <span>Fitur dashboard aktif: <strong>{{ $uiSummary['enabled_features_count'] }}/{{ $uiSummary['total_features_count'] }}</strong></span>
                                    <span>Kartu kategori aktif: <strong>{{ $uiSummary['enabled_cards_count'] }}</strong></span>
                                </div>
                            </div>
                            <a href="{{ route('super-admin.ui-settings.index') }}" class="sa-module-link">
                                <span>UI Settings</span>
                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>

                        <!-- 3. Dynamic Form Builder -->
                        <div class="sa-module-item">
                            <div class="sa-module-info">
                                <div class="sa-module-head">
                                    <span class="sa-module-icon" aria-hidden="true">
                                        <svg style="width: 17px; height: 17px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </span>
                                    <h3 class="sa-module-name">Dynamic Form Builder</h3>
                                </div>
                                <p class="sa-module-desc">
                                    Pengelolaan section, label field inti, dan field kustom tambahan untuk seluruh formulir kategori rekognisi.
                                </p>
                                <div class="sa-module-metrics">
                                    <span>Total section: <strong>{{ $formSummary['sections_total'] }}</strong></span>
                                    <span>Core fields: <strong>{{ $formSummary['core_fields_total'] }}</strong></span>
                                    <span>Custom aktif: <strong>{{ $formSummary['custom_fields_active'] }}</strong></span>
                                    <span>Arsip: <strong>{{ $formSummary['custom_fields_archived'] }}</strong></span>
                                </div>
                            </div>
                            <a href="{{ route('super-admin.form-builder.publikasi') }}" class="sa-module-link">
                                <span>Form Builder</span>
                                <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </section>

                    <!-- Ringkasan Distribusi Form per Kategori (Sumber Data Nyata) -->
                    <section class="sa-panel" aria-label="Distribusi Formulir per Kategori">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Konfigurasi Formulir per Kategori</h2>
                                <p class="sa-panel-desc">Status section, field inti, dan field tambahan pada setiap kategori rekognisi.</p>
                            </div>
                            <a href="{{ route('super-admin.form-builder.publikasi') }}" class="sa-inline-link">Kelola Semua</a>
                        </div>

                        @if ($formCategories->isEmpty())
                            <div style="padding: 28px 22px; text-align: center; font-size: 13px; color: #64748b;">
                                Belum ada definisi formulir kategori yang tersimpan di database.
                            </div>
                        @else
                            <div class="sa-table-wrap">
                                <table class="sa-table">
                                    <thead>
                                        <tr>
                                            <th>Kategori</th>
                                            <th class="num">Section</th>
                                            <th class="num">Core Fields</th>
                                            <th class="num">Custom Aktif</th>
                                            <th>Status</th>
                                            <th class="num">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($formCategories as $category)
                                            @php
                                                $categoryUrl = $category->slug === 'publikasi'
                                                    ? route('super-admin.form-builder.publikasi')
                                                    : route('super-admin.form-builder.category', ['category' => $category->slug]);
                                            @endphp
                                            <tr>
                                                <td style="font-weight: 600; color: #0f172a;">{{ $category->name }}</td>
                                                <td class="num">{{ $category->sections_count }}</td>
                                                <td class="num">{{ $category->core_fields_count }}</td>
                                                <td class="num">{{ $category->custom_fields_count }}</td>
                                                <td>
                                                    <span class="sa-status-dot {{ $category->is_active ? 'active' : 'inactive' }}">
                                                        {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>
                                                <td class="num">
                                                    <a href="{{ $categoryUrl }}" class="sa-inline-link">Atur</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                </div>

                <!-- Right Column: Live UI Configuration Summary + Quick Actions + Mode Scope -->
                <div class="sa-stack">
                    <!-- Ringkasan Status Fitur Dashboard (dari UiSettingService) -->
                    <section class="sa-panel" aria-label="Status Konfigurasi Tampilan Dashboard">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Status Fitur Dashboard</h2>
                                <p class="sa-panel-desc">Kondisi komponen tampilan yang aktif pada halaman operasional.</p>
                            </div>
                            <a href="{{ route('super-admin.ui-settings.index') }}" class="sa-inline-link">Ubah</a>
                        </div>

                        @if (empty($uiSummary['dashboard_features']))
                            <div style="padding: 20px 22px; font-size: 13px; color: #64748b;">
                                Konfigurasi UI belum tersedia.
                            </div>
                        @else
                            <ul class="sa-feature-list">
                                @foreach ($uiSummary['dashboard_features'] as $feature)
                                    <li>
                                        <span>{{ $feature['label'] }}</span>
                                        <span class="sa-status-dot {{ $feature['enabled'] ? 'active' : 'inactive' }}">
                                            {{ $feature['enabled'] ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </li>
                                @endforeach
                                <li>
                                    <span>Batas Kartu per Halaman</span>
                                    <span style="font-weight: 600; color: #0f172a;">{{ $uiSummary['cards_per_page'] }} kartu</span>
                                </li>
                            </ul>
                        @endif
                    </section>

                    <!-- E. Quick Actions -->
                    <section class="sa-panel" aria-label="Akses Cepat Konfigurasi">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Akses Cepat</h2>
                                <p class="sa-panel-desc">Navigasi langsung ke modul pengaturan utama.</p>
                            </div>
                        </div>

                        <div class="sa-quick-list">
                            <a href="{{ route('super-admin.sidebar-menus.index') }}" class="sa-quick-item">
                                <span>
                                    Kelola Sidebar
                                    <span class="sa-quick-sub">Urutan, submenu, dan visibilitas menu</span>
                                </span>
                                <svg style="width: 15px; height: 15px; color: #94a3b8; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>

                            <a href="{{ route('super-admin.ui-settings.index') }}" class="sa-quick-item">
                                <span>
                                    UI Settings
                                    <span class="sa-quick-sub">Widget dashboard, label, dan pengumuman</span>
                                </span>
                                <svg style="width: 15px; height: 15px; color: #94a3b8; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>

                            <a href="{{ route('super-admin.form-builder.publikasi') }}" class="sa-quick-item">
                                <span>
                                    Form Builder
                                    <span class="sa-quick-sub">Struktur section &amp; field 10 kategori rekognisi</span>
                                </span>
                                <svg style="width: 15px; height: 15px; color: #94a3b8; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </section>

                    <!-- Scope & Isolation Note -->
                    <div class="sa-note-box">
                        <strong style="color: #0f172a;">Batasan Mode Super Admin:</strong>
                        Halaman ini hanya menampilkan data konfigurasi sistem. Untuk memantau data dosen, pengajuan, atau verifikasi rekognisi, beralih ke mode <strong>Admin</strong> melalui tombol di atas atau menu profil.
                    </div>
                </div>
            </div>
        </div>

    </main>

</body>
</html>
