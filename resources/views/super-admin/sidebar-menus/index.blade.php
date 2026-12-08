<x-header></x-header>
<x-super-admin-theme />

<style>
    /* Manajemen Sidebar — Deep Navy, Indigo & Amber Identity */
    .sa-page-wrap {
        width: 100%;
    }

    /* Unified 4-Metric Strip */
    .sa-kpi-strip {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-top: 16px;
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
        padding: 16px 22px;
        border-bottom: 1px solid #f1f5f9;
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
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin: 0;
    }

    .sa-kpi-val {
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        margin: 4px 0 0 0;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .sa-kpi-val.is-indigo { color: #164E4A; }
    .sa-kpi-val.is-emerald { color: #059669; }
    .sa-kpi-val.is-amber { color: #D97706; }

    /* Main Panel */
    .sa-panel {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-top: 20px;
        overflow: hidden;
    }

    .sa-panel-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px 16px;
        padding: 18px 22px;
        border-bottom: 1px solid #e2e8f0;
    }

    .sa-panel-title {
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .sa-panel-desc {
        font-size: 12.5px;
        color: #64748b;
        margin: 3px 0 0 0;
    }

    .sa-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 9px;
        border: 1px solid #26736B;
        background-color: #26736B;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sa-btn-primary:hover {
        background-color: #164E4A;
        border-color: #164E4A;
        box-shadow: 0 2px 8px rgba(22, 78, 74, 0.24);
    }

    .sa-btn-primary:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(38, 115, 107, 0.24);
    }

    /* Table Styling */
    .sa-menu-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 860px;
    }

    .sa-menu-table thead tr {
        background-color: #F8FAFC;
        border-bottom: 1px solid #e2e8f0;
    }

    .sa-menu-table th {
        padding: 11px 16px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        text-align: left;
        white-space: nowrap;
    }

    .sa-menu-table th.is-right {
        text-align: right;
    }

    .sa-row-parent {
        background-color: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        transition: background-color 0.12s ease;
    }

    .sa-row-parent:hover {
        background-color: #F8FAFC;
    }

    .sa-row-parent.is-inactive {
        background-color: #FAFAFA;
    }

    .sa-row-parent.is-inactive .sa-menu-label-text {
        color: #64748B;
    }

    .sa-row-child {
        background-color: #F8FAFC;
        border-bottom: 1px solid #eef2f6;
        transition: background-color 0.12s ease;
    }

    .sa-row-child:hover {
        background-color: #F1F5F9;
    }

    .sa-row-child td:first-child {
        border-left: 3px solid #B8D8CF;
    }

    .sa-order-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 7px;
        background-color: #F1F5F9;
        border: 1px solid #E2E8F0;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        font-variant-numeric: tabular-nums;
    }

    .sa-order-badge.is-child {
        width: 22px;
        height: 22px;
        font-size: 11px;
        background-color: #ffffff;
    }

    .sa-order-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        border: 1px solid #CBD5E1;
        background-color: #ffffff;
        color: #475569;
        font-size: 10px;
        cursor: pointer;
        transition: background-color 0.12s ease, border-color 0.12s ease, color 0.12s ease;
    }

    .sa-order-btn:hover:not(:disabled) {
        background-color: #D8EAE5;
        border-color: #B8D8CF;
        color: #164E4A;
    }

    .sa-order-btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }

    .sa-icon-tile {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background-color: #D8EAE5;
        border: 1px solid #B8D8CF;
        color: #164E4A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sa-icon-tile.is-child {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        background-color: #ffffff;
        border: 1px solid #E2E8F0;
        color: #26736B;
    }

    .sa-icon-tile svg {
        color: currentColor !important;
    }

    /* Badges & Status */
    .sa-tag {
        display: inline-flex;
        align-items: center;
        padding: 1px 8px;
        font-size: 10.5px;
        font-weight: 700;
        border-radius: 9999px;
        white-space: nowrap;
    }

    .sa-tag-system { background-color: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; }
    .sa-tag-custom { background-color: #D8EAE5; color: #164E4A; border: 1px solid #B8D8CF; }
    .sa-tag-subcount { background-color: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
    .sa-tag-submenu { background-color: #D8EAE5; color: #164E4A; }
    .sa-tag-role { background-color: #F1F5F9; color: #334155; font-size: 11px; padding: 2px 8px; }
    .sa-tag-role-specific { background-color: #EDF5F3; color: #164E4A; border: 1px solid #B8D8CF; font-size: 11px; padding: 2px 8px; }

    .sa-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .sa-status-pill::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 9999px;
    }

    .sa-status-pill.is-active {
        background-color: #ECFDF5;
        color: #065F46;
        border: 1px solid #A7F3D0;
    }

    .sa-status-pill.is-active::before {
        background-color: #10B981;
    }

    .sa-status-pill.is-hidden {
        background-color: #FFFBEB;
        color: #92400E;
        border: 1px solid #FDE68A;
    }

    .sa-status-pill.is-hidden::before {
        background-color: #D97706;
    }

    /* Row Action Buttons */
    .sa-act-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 10px;
        border-radius: 7px;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        white-space: nowrap;
    }

    .sa-act-indigo {
        background-color: #EDF5F3;
        color: #164E4A;
        border: 1px solid #B8D8CF;
    }
    .sa-act-indigo:hover {
        background-color: #26736B;
        border-color: #26736B;
        color: #ffffff;
    }

    .sa-act-neutral {
        background-color: #ffffff;
        color: #334155;
        border: 1px solid #CBD5E1;
    }
    .sa-act-neutral:hover {
        background-color: #F1F5F9;
        border-color: #94A3B8;
        color: #0F172A;
    }

    .sa-act-amber {
        background-color: #FFFBEB;
        color: #B45309;
        border: 1px solid #FCD34D;
    }
    .sa-act-amber:hover {
        background-color: #FEF3C7;
        border-color: #D97706;
    }

    .sa-act-emerald {
        background-color: #ECFDF5;
        color: #047857;
        border: 1px solid #6EE7B7;
    }
    .sa-act-emerald:hover {
        background-color: #D1FAE5;
        border-color: #059669;
    }

    .sa-act-danger {
        background-color: #FEF2F2;
        color: #B91C1C;
        border: 1px solid #FCA5A5;
    }
    .sa-act-danger:hover {
        background-color: #DC2626;
        border-color: #DC2626;
        color: #ffffff;
    }

    /* Governance Note */
    .sa-governance-note {
        margin-top: 18px;
        padding: 14px 18px;
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-left: 4px solid #D6A354;
        border-radius: 12px;
        font-size: 12px;
        line-height: 1.55;
        color: #475569;
    }

    .sa-governance-note strong {
        color: #164E4A;
    }

    /* Modal Form Controls */
    .sa-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 60;
        background-color: rgba(15, 23, 42, 0.52);
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .sa-modal-card {
        background-color: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        width: 100%;
        max-width: 540px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.25);
    }

    .sa-modal-header {
        padding: 18px 22px;
        background-color: #164E4A;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(214, 163, 84, 0.3);
    }

    .sa-modal-header h3 {
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: #F8FAFC;
    }

    .sa-modal-close {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: none;
        background: rgba(255, 255, 255, 0.08);
        color: #CBD5E1;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .sa-modal-close:hover {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    .sa-field-label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }

    .sa-input {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid #CBD5E1;
        border-radius: 9px;
        font-size: 13px;
        color: #0F172A;
        background-color: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sa-input:hover {
        border-color: #94A3B8;
    }

    .sa-input:focus {
        outline: none;
        border-color: #26736B;
        box-shadow: 0 0 0 3px rgba(38, 115, 107, 0.14);
    }

    /* Modern Switch Toggle */
    .sa-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        user-select: none;
    }

    .sa-switch input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .sa-switch-track {
        position: relative;
        width: 40px;
        height: 22px;
        border-radius: 9999px;
        background-color: #CBD5E1;
        transition: background-color 0.18s ease;
        flex-shrink: 0;
    }

    .sa-switch-track::after {
        content: "";
        position: absolute;
        top: 3px;
        left: 3px;
        width: 16px;
        height: 16px;
        border-radius: 9999px;
        background-color: #ffffff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.2);
        transition: transform 0.18s ease;
    }

    .sa-switch input[type="checkbox"]:checked + .sa-switch-track {
        background-color: #26736B;
    }

    .sa-switch input[type="checkbox"]:checked + .sa-switch-track::after {
        transform: translateX(18px);
    }

    .sa-switch input[type="checkbox"]:focus-visible + .sa-switch-track {
        box-shadow: 0 0 0 3px rgba(38, 115, 107, 0.22);
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <div class="sa-page-wrap">
            <x-navbar title="Manajemen Sidebar" description="Atur menu utama, submenu, ikon, urutan, dan visibilitas navigasi website secara dinamis" />

            <x-super-admin-feedback />

            <!-- Ringkasan Statistik -->
            <section class="sa-kpi-strip" aria-label="Statistik Menu Sidebar">
                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Menu Utama</p>
                    <p class="sa-kpi-val is-indigo">{{ $stats['total_parents'] }}</p>
                </div>
                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Total Submenu</p>
                    <p class="sa-kpi-val">{{ $stats['total_submenus'] }}</p>
                </div>
                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Menu Aktif</p>
                    <p class="sa-kpi-val is-emerald">{{ $stats['total_active'] }}</p>
                </div>
                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Menu Disembunyikan</p>
                    <p class="sa-kpi-val is-amber">{{ $stats['total_hidden'] }}</p>
                </div>
            </section>

            <!-- Toolbar & Tabel Daftar Menu -->
            <section class="sa-panel" aria-label="Daftar Menu Sidebar Operasional">
                <div class="sa-panel-header">
                    <div>
                        <h2 class="sa-panel-title">Daftar Menu Sidebar Operasional</h2>
                        <p class="sa-panel-desc">
                            Menu sistem bawaan dilindungi dari penghapusan, namun tetap dapat diubah label, ikon, urutan, atau disembunyikan.
                        </p>
                    </div>
                    <button type="button" onclick="openCreateModal(null)" class="sa-btn-primary">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Menu</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="sa-menu-table">
                        <thead>
                            <tr>
                                <th>Urutan</th>
                                <th>Menu &amp; Ikon</th>
                                <th>Tujuan Route / URL</th>
                                <th>Target Role</th>
                                <th>Status</th>
                                <th class="is-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: 13px;">
                            @forelse ($parentMenus as $index => $menu)
                                <!-- Baris Menu Utama -->
                                <tr class="sa-row-parent {{ $menu->is_active ? '' : 'is-inactive' }}">
                                    <td style="padding: 13px 16px; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 5px;">
                                            <span class="sa-order-badge">{{ $menu->sort_order }}</span>
                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" title="Geser ke atas" {{ $index === 0 ? 'disabled' : '' }} class="sa-order-btn">▲</button>
                                            </form>
                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" title="Geser ke bawah" {{ $index === $parentMenus->count() - 1 ? 'disabled' : '' }} class="sa-order-btn">▼</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td style="padding: 13px 16px;">
                                        <div style="display: flex; align-items: center; gap: 11px;">
                                            <div class="sa-icon-tile">
                                                <x-sidebar-icon :name="$menu->icon" class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                    <span class="sa-menu-label-text" style="font-weight: 700; color: #0F172A;">{{ $menu->label }}</span>
                                                    @if ($menu->is_system)
                                                        <span class="sa-tag sa-tag-system">Sistem</span>
                                                    @else
                                                        <span class="sa-tag sa-tag-custom">Kustom</span>
                                                    @endif
                                                    @if ($menu->children->isNotEmpty())
                                                        <span class="sa-tag sa-tag-subcount">{{ $menu->children->count() }} Submenu</span>
                                                    @endif
                                                </div>
                                                <span style="font-size: 11px; color: #64748B;">Ikon: {{ $availableIcons[$menu->icon] ?? $menu->icon }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="padding: 13px 16px;">
                                        @if ($menu->route_name)
                                            <div style="font-weight: 600; color: #0F172A; font-size: 12.5px;">{{ $menu->route_name }}</div>
                                            <div style="font-size: 11px; color: #64748B; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $menu->url }}</div>
                                        @else
                                            <span style="font-size: 12px; color: #64748B; font-style: italic;">Grup Submenu (tanpa route langsung)</span>
                                        @endif
                                    </td>
                                    <td style="padding: 13px 16px;">
                                        @if (empty($menu->roles))
                                            <span class="sa-tag sa-tag-role">Semua Role</span>
                                        @else
                                            <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                                @foreach ($menu->roles as $roleKey)
                                                    <span class="sa-tag sa-tag-role-specific">
                                                        {{ $availableRoles[$roleKey] ?? $roleKey }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 13px 16px;">
                                        @if ($menu->is_active)
                                            <span class="sa-status-pill is-active">Aktif</span>
                                        @else
                                            <span class="sa-status-pill is-hidden">Disembunyikan</span>
                                        @endif
                                    </td>
                                    <td style="padding: 13px 16px; text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <button type="button" onclick="openCreateModal({{ $menu->id }})"
                                                title="Tambah Submenu" class="sa-act-btn sa-act-indigo">
                                                + Submenu
                                            </button>

                                            <button type="button" onclick='openEditModal(@json($menu))'
                                                class="sa-act-btn sa-act-neutral">
                                                Edit
                                            </button>

                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.toggle', $menu) }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="sa-act-btn {{ $menu->is_active ? 'sa-act-amber' : 'sa-act-emerald' }}">
                                                    {{ $menu->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                                </button>
                                            </form>

                                            @if (!$menu->is_system)
                                                <form method="POST" action="{{ route('super-admin.sidebar-menus.destroy', $menu) }}"
                                                    data-sa-confirm="Hapus menu {{ $menu->label }} beserta seluruh submenunya? Tindakan ini tidak dapat dibatalkan."
                                                    data-sa-confirm-title="Hapus Menu Sidebar"
                                                    data-sa-confirm-variant="danger"
                                                    data-sa-confirm-ok="Ya, Hapus"
                                                    style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="sa-act-btn sa-act-danger">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris Submenu (jika ada) -->
                                @foreach ($menu->children as $childIdx => $child)
                                    <tr class="sa-row-child">
                                        <td style="padding: 10px 16px 10px 26px; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 5px;">
                                                <span style="color: #26736B; font-weight: 700; font-size: 13px;">↳</span>
                                                <span class="sa-order-badge is-child">{{ $child->sort_order }}</span>
                                                <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="menu_id" value="{{ $child->id }}">
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" {{ $childIdx === 0 ? 'disabled' : '' }} class="sa-order-btn" style="width: 22px; height: 22px;">▲</button>
                                                </form>
                                                <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="menu_id" value="{{ $child->id }}">
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" {{ $childIdx === $menu->children->count() - 1 ? 'disabled' : '' }} class="sa-order-btn" style="width: 22px; height: 22px;">▼</button>
                                                </form>
                                            </div>
                                        </td>
                                        <td style="padding: 10px 16px 10px 36px;">
                                            <div style="display: flex; align-items: center; gap: 9px;">
                                                <div class="sa-icon-tile is-child">
                                                    <x-sidebar-icon :name="$child->icon" class="w-3.5 h-3.5" />
                                                </div>
                                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                    <span style="font-weight: 600; color: #334155;">{{ $child->label }}</span>
                                                    <span class="sa-tag sa-tag-submenu">Submenu</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="padding: 10px 16px;">
                                            <div style="font-weight: 600; color: #334155; font-size: 12.5px;">{{ $child->route_name }}</div>
                                            <div style="font-size: 11px; color: #64748B; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $child->url }}</div>
                                        </td>
                                        <td style="padding: 10px 16px;">
                                            @if (empty($child->roles))
                                                <span class="sa-tag sa-tag-role">Semua Role</span>
                                            @else
                                                <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                                    @foreach ($child->roles as $roleKey)
                                                        <span class="sa-tag sa-tag-role-specific">
                                                            {{ $availableRoles[$roleKey] ?? $roleKey }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 10px 16px;">
                                            @if ($child->is_active)
                                                <span class="sa-status-pill is-active">Aktif</span>
                                            @else
                                                <span class="sa-status-pill is-hidden">Disembunyikan</span>
                                            @endif
                                        </td>
                                        <td style="padding: 10px 16px; text-align: right; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                <button type="button" onclick='openEditModal(@json($child))'
                                                    class="sa-act-btn sa-act-neutral">
                                                    Edit
                                                </button>

                                                <form method="POST" action="{{ route('super-admin.sidebar-menus.toggle', $child) }}" style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="sa-act-btn {{ $child->is_active ? 'sa-act-amber' : 'sa-act-emerald' }}">
                                                        {{ $child->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('super-admin.sidebar-menus.destroy', $child) }}"
                                                    data-sa-confirm="Hapus submenu {{ $child->label }}? Tindakan ini tidak dapat dibatalkan."
                                                    data-sa-confirm-title="Hapus Submenu"
                                                    data-sa-confirm-variant="danger"
                                                    data-sa-confirm-ok="Ya, Hapus"
                                                    style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="sa-act-btn sa-act-danger">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="6" style="padding: 28px; text-align: center; color: #64748B;">
                                        Belum ada menu sidebar yang terdaftar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Catatan Keamanan -->
            <div class="sa-governance-note">
                <strong>Catatan Keamanan:</strong> Menyembunyikan menu pada sidebar hanya mengubah tampilan navigasi dan tidak mencabut atau memberikan hak akses route. Seluruh endpoint operasional tetap dilindungi oleh middleware autentikasi dan otorisasi backend.
            </div>
        </div>

    </main>

    <!-- Modal Tambah / Edit Menu Sidebar -->
    <div id="sidebarMenuModal" class="sa-modal-backdrop" onclick="if (event.target === this) closeMenuModal();">
        <div class="sa-modal-card">
            <div class="sa-modal-header">
                <h3 id="modalTitle">Tambah Menu Sidebar</h3>
                <button type="button" onclick="closeMenuModal()" class="sa-modal-close" aria-label="Tutup modal">&times;</button>
            </div>

            <form id="sidebarMenuForm" method="POST" action="{{ route('super-admin.sidebar-menus.store') }}" style="padding: 20px 22px;">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div style="margin-bottom: 14px;">
                    <label for="fieldLabel" class="sa-field-label">
                        Nama Menu <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="text" name="label" id="fieldLabel" required maxlength="100"
                        placeholder="Contoh: Publikasi Dosen" class="sa-input">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <label for="fieldIcon" class="sa-field-label">
                            Ikon (Whitelist Aman) <span style="color: #DC2626;">*</span>
                        </label>
                        <select name="icon" id="fieldIcon" required class="sa-input">
                            @foreach ($availableIcons as $iconKey => $iconLabel)
                                <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fieldSortOrder" class="sa-field-label">
                            Urutan Tampilan
                        </label>
                        <input type="number" name="sort_order" id="fieldSortOrder" min="0" max="9999" value="1" class="sa-input">
                    </div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label for="fieldParentId" class="sa-field-label">
                        Induk Menu (Opsional — pilih jika ingin membuat Submenu)
                    </label>
                    <select name="parent_id" id="fieldParentId" class="sa-input">
                        <option value="">-- Menu Utama (Tingkat Atas) --</option>
                        @foreach ($parentMenus as $parentOption)
                            <option value="{{ $parentOption->id }}">{{ $parentOption->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom: 14px;">
                    <label for="fieldRouteName" class="sa-field-label">
                        Tujuan Route Internal
                    </label>
                    <select name="route_name" id="fieldRouteName" class="sa-input">
                        <option value="">-- Tanpa Route (Khusus Grup Submenu) --</option>
                        @foreach ($availableRoutes as $routeKey => $routeMeta)
                            <option value="{{ $routeKey }}">{{ $routeMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <p style="margin: 5px 0 0 0; font-size: 11px; color: #64748B;">
                        Hanya route internal aplikasi yang terdaftar pada whitelist keamanan yang dapat dipilih.
                    </p>
                </div>

                <div style="margin-bottom: 16px;">
                    <label class="sa-field-label">
                        Visibilitas Role (Kosongkan agar tampil untuk semua role operasional)
                    </label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 12px 14px; border: 1px solid #E2E8F0; border-radius: 10px; background-color: #F8FAFC;">
                        @foreach ($availableRoles as $roleKey => $roleLabel)
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer;">
                                <input type="checkbox" name="roles[]" value="{{ $roleKey }}" class="role-checkbox" style="width: 15px; height: 15px; accent-color: #26736B; cursor: pointer;">
                                <span>{{ $roleLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="margin-bottom: 18px; padding: 12px 14px; border-radius: 10px; background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                    <label class="sa-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="fieldIsActive" value="1" checked>
                        <span class="sa-switch-track"></span>
                        <span style="font-size: 13px; font-weight: 600; color: #1E293B;">Aktifkan dan tampilkan menu pada sidebar</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #E2E8F0;">
                    <button type="button" onclick="closeMenuModal()"
                        style="padding: 9px 16px; border-radius: 9px; border: 1px solid #CBD5E1; background: #ffffff; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit" id="modalSubmitBtn" class="sa-btn-primary">
                        Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const storeUrl = "{{ route('super-admin.sidebar-menus.store') }}";
        const updateBaseUrl = "{{ url('/super-admin/sidebar-menus') }}";

        function openCreateModal(parentId) {
            const modal = document.getElementById('sidebarMenuModal');
            const form = document.getElementById('sidebarMenuForm');

            document.getElementById('modalTitle').textContent = parentId ? 'Tambah Submenu Sidebar' : 'Tambah Menu Sidebar';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan Menu';
            form.action = storeUrl;
            document.getElementById('formMethod').value = 'POST';

            document.getElementById('fieldLabel').value = '';
            document.getElementById('fieldIcon').value = 'document-text';
            document.getElementById('fieldSortOrder').value = {{ ($parentMenus->max('sort_order') ?? 0) + 1 }};
            document.getElementById('fieldParentId').value = parentId ? String(parentId) : '';
            document.getElementById('fieldParentId').disabled = false;
            document.getElementById('fieldRouteName').value = '';
            if (window.YarsiAnimatedSelect) window.YarsiAnimatedSelect.syncAll();
            document.getElementById('fieldIsActive').checked = true;

            document.querySelectorAll('.role-checkbox').forEach(cb => cb.checked = false);

            modal.style.display = 'flex';
        }

        function openEditModal(menu) {
            const modal = document.getElementById('sidebarMenuModal');
            const form = document.getElementById('sidebarMenuForm');

            document.getElementById('modalTitle').textContent = menu.parent_id ? 'Edit Submenu Sidebar' : 'Edit Menu Sidebar';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan Perubahan';
            form.action = updateBaseUrl + '/' + menu.id;
            document.getElementById('formMethod').value = 'PUT';

            document.getElementById('fieldLabel').value = menu.label || '';
            document.getElementById('fieldIcon').value = menu.icon || 'document-text';
            document.getElementById('fieldSortOrder').value = menu.sort_order ?? 1;
            document.getElementById('fieldParentId').value = menu.parent_id ? String(menu.parent_id) : '';
            document.getElementById('fieldRouteName').value = menu.route_name || '';
            if (window.YarsiAnimatedSelect) window.YarsiAnimatedSelect.syncAll();
            document.getElementById('fieldIsActive').checked = Boolean(menu.is_active);

            const roles = Array.isArray(menu.roles) ? menu.roles : [];
            document.querySelectorAll('.role-checkbox').forEach(cb => {
                cb.checked = roles.includes(cb.value);
            });

            modal.style.display = 'flex';
        }

        function closeMenuModal() {
            document.getElementById('sidebarMenuModal').style.display = 'none';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                const modal = document.getElementById('sidebarMenuModal');
                if (modal && modal.style.display === 'flex') {
                    closeMenuModal();
                }
            }
        });
    </script>

</body>
</html>
