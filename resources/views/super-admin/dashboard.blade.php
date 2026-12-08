<x-header></x-header>
<x-super-admin-theme />

<style>
    /* Super Admin Dashboard — Enterprise Deep Navy, Indigo & Amber Identity */
    .sa-container {
        width: 100%;
    }

    /* Distinctive Pine Green Command Header (Compact, non-banner) */
    .sa-command-bar {
        position: relative;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px 20px;
        padding: 18px 22px 18px 24px;
        background-color: #164E4A;
        border: 1px solid #1E5E59;
        border-radius: 14px;
        box-shadow: 0 4px 14px -4px rgba(22, 78, 74, 0.22);
        overflow: hidden;
    }

    .sa-command-bar::before {
        content: "";
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background-color: #D6A354;
    }

    .sa-command-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #D8EAE5;
        margin: 0 0 4px 0;
    }

    .sa-command-eyebrow::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background-color: #D6A354;
        display: inline-block;
    }

    .sa-command-greeting {
        font-size: 16px;
        font-weight: 700;
        color: #FFFFFF;
        margin: 0;
        line-height: 1.3;
    }

    .sa-command-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 12px;
        margin-top: 4px;
        font-size: 12.5px;
        color: #D8EAE5;
    }

    .sa-command-divider {
        color: rgba(216, 234, 229, 0.42);
        user-select: none;
    }

    .sa-btn-return-admin {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #FFFFFF;
        background-color: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(216, 234, 229, 0.3);
        border-radius: 9px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .sa-btn-return-admin:hover {
        background-color: #26736B;
        border-color: rgba(216, 234, 229, 0.5);
        color: #FFFFFF;
    }

    /* Unified 4-Metric Overview Strip */
    .sa-kpi-strip {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        margin-top: 18px;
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
        gap: 6px;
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
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin: 0;
    }

    .sa-kpi-value-row {
        display: flex;
        align-items: baseline;
        gap: 7px;
    }

    .sa-kpi-value {
        font-size: 26px;
        font-weight: 700;
        line-height: 1.15;
        color: #0f172a;
        margin: 0;
        font-variant-numeric: tabular-nums;
    }

    .sa-kpi-value.is-indigo {
        color: #26736B;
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

    .sa-text-amber {
        color: #B45309;
        font-weight: 600;
    }

    /* Asymmetric Main Grid: Primary Workspace + Live Status Sidebar */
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

    .sa-stack {
        display: flex;
        flex-direction: column;
        gap: 20px;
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

    .sa-panel-header > .sa-inline-link,
    .sa-panel-header > .sa-header-pill {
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

    .sa-header-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 9999px;
        background-color: #D8EAE5;
        color: #164E4A;
        border: 1px solid #B8D8CF;
    }

    /* Management Module List (Primary Navigation — Zero Redundancy) */
    .sa-module-item {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px 20px;
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }

    .sa-module-item:hover {
        background-color: #F8FAFC;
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
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background-color: #D8EAE5;
        color: #164E4A;
        border: 1px solid #B8D8CF;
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
        margin: 0 0 8px 44px;
        line-height: 1.45;
    }

    .sa-module-metrics {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 16px;
        margin-left: 44px;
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
        gap: 6px;
        padding: 8px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #164E4A;
        background-color: #EDF5F3;
        border: 1px solid #B8D8CF;
        border-radius: 9px;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .sa-module-link:hover {
        background-color: #26736B;
        border-color: #26736B;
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
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        background-color: #F8FAFC;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .sa-table td {
        padding: 11px 16px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .sa-table tbody tr:hover td {
        background-color: #F8FAFC;
    }

    .sa-table tr:last-child td {
        border-bottom: none;
    }

    .sa-table td.num,
    .sa-table th.num {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .sa-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        padding: 1px 7px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 700;
        background-color: #D8EAE5;
        color: #164E4A;
    }

    .sa-status-dot {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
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
        color: #26736B;
        text-decoration: none;
    }

    .sa-inline-link:hover {
        color: #164E4A;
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

    /* System Governance Note (Muted Bronze Accent) */
    .sa-governance-note {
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

    /* Formula Info Card & Large Modal (Pine & Heritage) */
    .sa-formula-body {
        padding: 16px 22px 20px;
    }

    .sa-formula-summary {
        font-size: 12.5px;
        line-height: 1.6;
        color: #475569;
        margin: 0 0 14px 0;
    }

    .sa-formula-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 10px 16px;
        font-size: 13px;
        font-weight: 600;
        color: #ffffff;
        background-color: #164E4A;
        border: 1px solid #164E4A;
        border-radius: 10px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
    }

    .sa-formula-btn:hover {
        background-color: #26736B;
        border-color: #26736B;
    }

    .sa-formula-backdrop {
        position: fixed;
        inset: 0;
        z-index: 60;
        background-color: rgba(15, 23, 42, 0.58);
        backdrop-filter: blur(2px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .sa-formula-dialog {
        width: 100%;
        max-width: 720px;
        max-height: 88vh;
        background-color: #ffffff;
        border-radius: 16px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.28);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .sa-formula-dialog-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        padding: 20px 26px;
        background: linear-gradient(135deg, #164E4A 0%, #1F655E 100%);
        color: #ffffff;
        flex-shrink: 0;
    }

    .sa-formula-dialog-body {
        padding: 22px 26px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 18px;
        font-size: 13px;
        color: #334155;
        line-height: 1.6;
    }

    .sa-formula-section {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        background-color: #ffffff;
    }

    .sa-formula-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13.5px;
        font-weight: 700;
        color: #164E4A;
        margin: 0 0 10px 0;
    }

    .sa-formula-step-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        background-color: #D8EAE5;
        color: #164E4A;
        font-size: 11.5px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .sa-formula-equation {
        padding: 14px 18px;
        border-radius: 10px;
        background-color: #EDF5F3;
        border: 1px solid #B8D8CF;
        color: #164E4A;
        font-size: 13.5px;
        font-weight: 700;
        text-align: center;
        margin: 8px 0 10px 0;
    }

    .sa-formula-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    @media (max-width: 639.98px) {
        .sa-formula-grid-2 {
            grid-template-columns: 1fr;
        }
    }

    .sa-formula-box {
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        font-size: 12.5px;
    }

    .sa-formula-dialog-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 26px;
        border-top: 1px solid #e2e8f0;
        background-color: #f8fafc;
        flex-shrink: 0;
    }

    /* Navigation Cards on Main Formula Popup (1 Vertical Column) */
    .sa-formula-nav-list {
        display: flex;
        flex-direction: column;
        gap: 11px;
    }

    .sa-formula-nav-card {
        width: 100%;
        text-align: left;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 13px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, background-color 0.18s ease;
    }

    .sa-formula-nav-card:hover,
    .sa-formula-nav-card:focus-visible {
        transform: translateY(-2px);
        border-color: #1F655E;
        background-color: #F7FBFA;
        box-shadow: 0 10px 22px -8px rgba(22, 78, 74, 0.22);
        outline: none;
    }

    .sa-formula-nav-head {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        flex: 1;
        min-width: 0;
    }

    .sa-formula-nav-title {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.35;
    }

    .sa-formula-nav-card:hover .sa-formula-nav-title {
        color: #164E4A;
    }

    .sa-formula-nav-summary {
        margin: 3px 0 0 0;
        font-size: 12.5px;
        color: #475569;
        line-height: 1.48;
    }

    .sa-formula-nav-cta {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #164E4A;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Large Landscape Detail Popup */
    .sa-formula-detail-backdrop {
        position: fixed;
        inset: 0;
        z-index: 70;
        background-color: rgba(15, 23, 42, 0.66);
        backdrop-filter: blur(3px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .sa-formula-detail-dialog {
        width: 88vw;
        max-width: 1280px;
        height: 84vh;
        max-height: 86vh;
        background-color: #ffffff;
        border-radius: 18px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 28px 60px -12px rgba(15, 23, 42, 0.36);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .sa-formula-detail-body {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 32px 40px 36px;
        font-size: 14px;
        color: #334155;
        line-height: 1.75;
    }

    .sa-formula-detail-section {
        display: flex;
        flex-direction: column;
        gap: 22px;
    }

    .sa-formula-detail-body .sa-formula-box {
        padding: 18px 22px;
        border-radius: 12px;
    }

    .sa-formula-detail-body .sa-formula-grid-2 {
        gap: 18px;
    }

    .sa-formula-detail-table-wrap {
        overflow-x: auto;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        background-color: #ffffff;
    }

    .sa-formula-detail-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
        text-align: left;
        min-width: 620px;
    }

    .sa-formula-detail-table th,
    .sa-formula-detail-table td {
        padding: 12px 16px;
        vertical-align: middle;
    }

    .sa-formula-custom-note {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        margin-top: 4px;
        padding: 14px 16px;
        border-radius: 12px;
        background-color: #F3FAF8;
        border: 1px solid #C5DDD6;
        color: #1E4D49;
        font-size: 12.5px;
        line-height: 1.6;
    }

    @media (max-width: 768px) {
        .sa-formula-nav-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        .sa-formula-detail-dialog {
            width: 95vw;
            height: 88vh;
            max-height: 90vh;
            border-radius: 14px;
        }

        .sa-formula-detail-body {
            padding: 20px 20px 24px;
            font-size: 13px;
        }

        .sa-formula-detail-body .sa-formula-box {
            padding: 14px 16px;
        }

        .sa-formula-detail-table th,
        .sa-formula-detail-table td {
            padding: 10px 12px;
        }
    }

    @media (max-width: 639.98px) {
        .sa-module-desc,
        .sa-module-metrics {
            margin-left: 0;
        }
    }
</style>

<body class="bg-gray-100"
      x-data="{
          sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false',
          formulaModalOpen: false,
          activeFormulaSection: null,
          closeFormulaAll() {
              this.activeFormulaSection = null;
              this.formulaModalOpen = false;
          },
          handleFormulaEscape() {
              if (this.activeFormulaSection !== null) {
                  this.activeFormulaSection = null;
              } else if (this.formulaModalOpen) {
                  this.formulaModalOpen = false;
              }
          }
      }"
      x-effect="document.body.style.overflow = (formulaModalOpen || activeFormulaSection !== null) ? 'hidden' : ''"
      @keydown.escape.window="handleFormulaEscape()">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <div class="sa-container">
            <x-navbar title="Dashboard Super Admin" description="Kelola konfigurasi tampilan, struktur formulir, dan navigasi sistem secara terpusat" />
            <x-super-admin-feedback />

            <!-- A. Distinctive Deep Navy Command Header -->
            <section class="sa-command-bar" aria-label="Ringkasan Sesi Super Admin">
                <div>
                    <p class="sa-command-eyebrow">Konfigurasi Sistem &middot; Super Admin</p>
                    <h2 class="sa-command-greeting">Selamat datang, {{ $user->displayName() }}</h2>
                    <div class="sa-command-meta">
                        <span>{{ $currentDate }}</span>
                        @if ($lastUpdatedAt)
                            <span class="sa-command-divider" aria-hidden="true">|</span>
                            <span>Pembaruan konfigurasi terakhir: {{ $lastUpdatedAt->locale('id')->diffForHumans() }}</span>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('account.switch-mode') }}" style="margin: 0;">
                    @csrf
                    <input type="hidden" name="mode" value="admin">
                    <button type="submit" class="sa-btn-return-admin">
                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Kembali ke Mode Admin</span>
                    </button>
                </form>
            </section>

            <!-- B. Unified 4-Metric Configuration Strip -->
            <section class="sa-kpi-strip" aria-label="Ringkasan Konfigurasi Sistem">
                <div class="sa-kpi-cell">
                    <p class="sa-kpi-label">Menu Sidebar</p>
                    <div class="sa-kpi-value-row">
                        <p class="sa-kpi-value">{{ $sidebarSummary['total'] }}</p>
                        <span class="sa-kpi-unit">item</span>
                    </div>
                    <p class="sa-kpi-sub">
                        {{ $sidebarSummary['active'] }} aktif &middot;
                        <span class="{{ $sidebarSummary['inactive'] > 0 ? 'sa-text-amber' : '' }}">{{ $sidebarSummary['inactive'] }} nonaktif</span>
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
                        <p class="sa-kpi-value is-indigo">{{ $formSummary['custom_fields_total'] }}</p>
                        <span class="sa-kpi-unit">field tambahan</span>
                    </div>
                    <p class="sa-kpi-sub">
                        {{ $formSummary['custom_fields_active'] }} aktif &middot; {{ $formSummary['custom_fields_inactive'] }} nonaktif &middot;
                        <span class="{{ $formSummary['custom_fields_archived'] > 0 ? 'sa-text-amber' : '' }}">{{ $formSummary['custom_fields_archived'] }} arsip</span>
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

            <!-- Main Two-Column Asymmetric Layout -->
            <div class="sa-main-grid">
                <!-- Left Column: 10-Category Form Distribution (Priority) + Module Hub -->
                <div class="sa-stack">
                    <!-- Ringkasan Distribusi Form per Kategori (Prioritas Utama) -->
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
                                                <td class="num">
                                                    @if ($category->custom_fields_count > 0)
                                                        <span class="sa-count-pill">{{ $category->custom_fields_count }}</span>
                                                    @else
                                                        <span style="color: #94a3b8;">0</span>
                                                    @endif
                                                </td>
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

                    <!-- C. Modul Konfigurasi Sistem -->
                    <section class="sa-panel" aria-label="Modul Konfigurasi Sistem">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Modul Konfigurasi Sistem</h2>
                                <p class="sa-panel-desc">Akses pengelolaan dan ringkasan struktur untuk seluruh modul Super Admin.</p>
                            </div>
                            <span class="sa-header-pill">3 Modul Aktif</span>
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
                                    <h3 class="sa-module-name">Manajemen Sidebar</h3>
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
                                    <h3 class="sa-module-name">Konfigurasi UI &amp; Fitur</h3>
                                </div>
                                <p class="sa-module-desc">
                                    Pengaturan widget dashboard operasional, visibilitas fitur, teks halaman, serta banner pengumuman.
                                </p>
                                <div class="sa-module-metrics">
                                    <span>Grup pengaturan: <strong>{{ $uiSummary['groups_count'] }}</strong></span>
                                    <span>Fitur aktif: <strong>{{ $uiSummary['enabled_features_count'] }}/{{ $uiSummary['total_features_count'] }}</strong></span>
                                    <span>Kartu aktif: <strong>{{ $uiSummary['enabled_cards_count'] }}</strong></span>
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
                </div>

                <!-- Right Column: Live UI Status + System Integrity Summary + Governance Note -->
                <div class="sa-stack">
                    <!-- Ringkasan Status Fitur Dashboard (dari UiSettingService) -->
                    <section class="sa-panel" aria-label="Status Konfigurasi Tampilan Dashboard">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Status Fitur Dashboard</h2>
                                <p class="sa-panel-desc">Kondisi komponen tampilan aktif pada halaman operasional.</p>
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
                                    <span>Kartu Kategori Aktif</span>
                                    <span style="font-weight: 700; color: #0f172a;">{{ $uiSummary['enabled_cards_count'] }} kategori</span>
                                </li>
                                <li>
                                    <span>Batas Kartu per Halaman</span>
                                    <span style="font-weight: 700; color: #0f172a;">{{ $uiSummary['cards_per_page'] }} kartu</span>
                                </li>
                            </ul>
                        @endif
                    </section>

                    <!-- Ringkasan Integritas & Perlindungan Sistem (Data Nyata DB) -->
                    <section class="sa-panel" aria-label="Ringkasan Perlindungan Konfigurasi">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Perlindungan Konfigurasi</h2>
                                <p class="sa-panel-desc">Elemen sistem yang dilindungi agar operasional tetap stabil.</p>
                            </div>
                        </div>

                        <ul class="sa-feature-list">
                            <li>
                                <span>Menu Sidebar Bawaan</span>
                                <span style="font-weight: 700; color: #0f172a;">{{ $sidebarSummary['system'] }} dilindungi</span>
                            </li>
                            <li>
                                <span>Field Inti Formulir</span>
                                <span style="font-weight: 700; color: #0f172a;">{{ $formSummary['core_fields_total'] }} field</span>
                            </li>
                            <li>
                                <span>Custom Field di Arsip</span>
                                <span style="font-weight: 700; color: {{ $formSummary['custom_fields_archived'] > 0 ? '#B45309' : '#0f172a' }};">
                                    {{ $formSummary['custom_fields_archived'] }} arsip
                                </span>
                            </li>
                        </ul>
                    </section>

                    <!-- Card Metodologi & Rumus Persentase Dashboard Dosen -->
                    <section class="sa-panel" aria-label="Panduan Perhitungan Persentase">
                        <div class="sa-panel-header">
                            <div>
                                <h2 class="sa-panel-title">Panduan Perhitungan Persentase</h2>
                                <p class="sa-panel-desc">Acuan rumus grafik dan tabel tingkat rekognisi pada Dashboard Dosen.</p>
                            </div>
                            <span class="sa-header-pill">6 Jenis &bull; 4 Level</span>
                        </div>

                        <div class="sa-formula-body">
                            <p class="sa-formula-summary">
                                Persentase tingkat rekognisi pada Dashboard Dosen dihitung otomatis hanya dari data berstatus <strong>Disetujui</strong> pada <strong>6 jenis rekognisi yang memiliki field level</strong>, menggunakan pembulatan <strong>Largest Remainder Method</strong> agar total distribusi selalu tepat <strong>100%</strong>.
                            </p>
                            <button type="button"
                                    id="btnOpenFormulaModal"
                                    @click="formulaModalOpen = true"
                                    class="sa-formula-btn">
                                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                <span>Rumus Persentase</span>
                            </button>
                        </div>
                    </section>

                    <!-- Scope & Isolation Governance Note -->
                    <div class="sa-governance-note">
                        <strong>Batasan Mode Super Admin:</strong>
                        Area ini hanya mengelola konfigurasi sistem dan terisolasi dari data operasional. Gunakan tombol <strong>Kembali ke Mode Admin</strong> di atas atau dropdown profil untuk kembali mengelola data dosen dan verifikasi rekognisi.
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Modal Pop-up Utama: Navigasi 5 Card Vertikal + Catatan Level Custom -->
    <div id="modalRumusPersentase"
         x-show="formulaModalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalRumusPersentaseTitle"
         class="sa-formula-backdrop">
        <div class="sa-formula-dialog">
            <!-- Modal Header (tanpa tombol X ganda di pojok kanan atas) -->
            <div class="sa-formula-dialog-head">
                <div>
                    <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #B8D8CF;">
                        Dokumentasi Statistik Dashboard Dosen
                    </p>
                    <h3 id="modalRumusPersentaseTitle" style="margin: 0; font-size: 18px; font-weight: 700; color: #ffffff;">
                        Rumus Perhitungan Grafik &amp; Tabel Persentase Tingkat Rekognisi
                    </h3>
                    <p style="margin: 4px 0 0 0; font-size: 12.5px; color: #D8EAE5;">
                        Pilih salah satu bagian di bawah untuk membaca penjelasan lengkapnya. Sumber logika: <code style="background: rgba(255,255,255,0.14); padding: 1px 6px; border-radius: 5px; font-size: 12px;">RekognisiLevelStatisticsService</code>
                    </p>
                </div>
            </div>

            <!-- Modal Body: 5 Vertical Navigation Cards + Separate Catatan Level Custom -->
            <div class="sa-formula-dialog-body" style="gap: 14px;">
                <div class="sa-formula-nav-list">
                    <!-- Card 1 -->
                    <button type="button" id="btnFormulaCard1" class="sa-formula-nav-card" @click="activeFormulaSection = 1">
                        <div class="sa-formula-nav-head">
                            <span class="sa-formula-step-badge" style="flex-shrink: 0;">1</span>
                            <div>
                                <h4 class="sa-formula-nav-title">Cakupan Data &amp; Kriteria Perhitungan</h4>
                                <p class="sa-formula-nav-summary">Pemetaan 10 jenis rekognisi (6 berlevel vs 4 tanpa level) serta syarat status Disetujui dan level valid.</p>
                            </div>
                        </div>
                        <span class="sa-formula-nav-cta">
                            <span>Detail</span>
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </button>

                    <!-- Card 2 -->
                    <button type="button" id="btnFormulaCard2" class="sa-formula-nav-card" @click="activeFormulaSection = 2">
                        <div class="sa-formula-nav-head">
                            <span class="sa-formula-step-badge" style="flex-shrink: 0;">2</span>
                            <div>
                                <h4 class="sa-formula-nav-title">Rumus &amp; Pengelompokan Level</h4>
                                <p class="sa-formula-nav-summary">Rumus persentase distribusi, normalisasi Regional/Wilayah, urutan 4 level standar, makna 100%, dan contoh 10 data.</p>
                            </div>
                        </div>
                        <span class="sa-formula-nav-cta">
                            <span>Detail</span>
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </button>

                    <!-- Card 3 -->
                    <button type="button" id="btnFormulaCard3" class="sa-formula-nav-card" @click="activeFormulaSection = 3">
                        <div class="sa-formula-nav-head">
                            <span class="sa-formula-step-badge" style="flex-shrink: 0;">3</span>
                            <div>
                                <h4 class="sa-formula-nav-title">Metode Pembulatan &amp; Aturan Tie-Break</h4>
                                <p class="sa-formula-nav-summary">Langkah pembulatan Largest Remainder Method (satuan 0,1%) dan 3 urutan prioritas tie-break aktual.</p>
                            </div>
                        </div>
                        <span class="sa-formula-nav-cta">
                            <span>Detail</span>
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </button>

                    <!-- Card 4 -->
                    <button type="button" id="btnFormulaCard4" class="sa-formula-nav-card" @click="activeFormulaSection = 4">
                        <div class="sa-formula-nav-head">
                            <span class="sa-formula-step-badge" style="flex-shrink: 0;">4</span>
                            <div>
                                <h4 class="sa-formula-nav-title">Grafik, Tabel Detail, Pencarian, Pengurutan, &amp; Ekspor Excel</h4>
                                <p class="sa-formula-nav-summary">Agregasi grafik 4 level, rincian Level &times; 6 Jenis, filter pencarian tanpa hitung ulang, dan sinkronisasi Excel.</p>
                            </div>
                        </div>
                        <span class="sa-formula-nav-cta">
                            <span>Detail</span>
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </button>

                    <!-- Card 5 -->
                    <button type="button" id="btnFormulaCard5" class="sa-formula-nav-card" @click="activeFormulaSection = 5">
                        <div class="sa-formula-nav-head">
                            <span class="sa-formula-step-badge" style="flex-shrink: 0;">5</span>
                            <div>
                                <h4 class="sa-formula-nav-title">Contoh Simulasi Pembulatan</h4>
                                <p class="sa-formula-nav-summary">Simulasi lengkap 17 data valid pada 16 kombinasi baris: unit eksak, floor, remainder, dan total tepat 100%.</p>
                            </div>
                        </div>
                        <span class="sa-formula-nav-cta">
                            <span>Detail</span>
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </button>
                </div>

                <!-- Kotak Informasi Terpisah: Catatan Level Custom (di bawah card 5, bukan card navigasi) -->
                <div id="catatanLevelCustom" class="sa-formula-custom-note">
                    <svg style="width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <strong style="display: block; margin-bottom: 3px; color: #164E4A;">Catatan Level Custom:</strong>
                        <span>Statistik tingkat rekognisi saat ini hanya menghitung empat tingkatan standar, yaitu Internasional, Nasional, Regional/Wilayah, dan Lokal. Penambahan opsi level melalui Dynamic Form Builder tidak otomatis menambahkan kategori perhitungan statistik. Opsi di luar tingkatan standar tersebut saat ini tidak dimasukkan dalam perhitungan statistik.</span>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="sa-formula-dialog-foot">
                <span style="font-size: 12px; color: #64748b;">
                    Tekan <strong>Esc</strong> atau klik <strong>Tutup</strong> untuk menutup.
                </span>
                <button type="button"
                        id="btnCloseFormulaMain"
                        @click="closeFormulaAll()"
                        style="padding: 8px 20px; font-size: 13px; font-weight: 600; color: #ffffff; background-color: #164E4A; border: 1px solid #164E4A; border-radius: 9px; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Pop-up Detail Landscape (Menampilkan Hanya Bagian yang Dipilih, tanpa tutup klik overlay) -->
    <div id="modalRumusDetail"
         x-show="formulaModalOpen && activeFormulaSection !== null"
         x-cloak
         x-transition.opacity.duration.150ms
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalRumusDetailTitle"
         class="sa-formula-detail-backdrop">
        <div class="sa-formula-detail-dialog">
            <!-- Detail Header (tanpa tombol Kembali / X di header) -->
            <div class="sa-formula-dialog-head">
                <div style="display: flex; align-items: flex-start; gap: 14px; min-width: 0;">
                    <span class="sa-formula-step-badge"
                          style="background-color: rgba(255,255,255,0.2); color: #ffffff; border: 1px solid rgba(255,255,255,0.35); width: 34px; height: 34px; font-size: 14px; flex-shrink: 0; margin-top: 2px;"
                          x-text="activeFormulaSection"></span>
                    <div style="min-width: 0;">
                        <p style="margin: 0 0 3px 0; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #B8D8CF;">
                            Detail Dokumentasi Rumus &bull; Bagian <span x-text="activeFormulaSection"></span> dari 5
                        </p>
                        <h3 id="modalRumusDetailTitle" style="margin: 0; font-size: 19px; font-weight: 700; color: #ffffff; line-height: 1.3;">
                            <span x-show="activeFormulaSection === 1">Cakupan Data &amp; Kriteria Perhitungan</span>
                            <span x-show="activeFormulaSection === 2">Rumus &amp; Pengelompokan Level</span>
                            <span x-show="activeFormulaSection === 3">Metode Pembulatan &amp; Aturan Tie-Break</span>
                            <span x-show="activeFormulaSection === 4">Grafik, Tabel Detail, Pencarian, Pengurutan, &amp; Ekspor Excel</span>
                            <span x-show="activeFormulaSection === 5">Contoh Simulasi Pembulatan (17 Data Valid, 16 Kombinasi Baris)</span>
                        </h3>
                    </div>
                </div>
            </div>

            <!-- Detail Body -->
            <div class="sa-formula-detail-body">
                <!-- BAGIAN 1: Cakupan Data & Kriteria Perhitungan -->
                <div x-show="activeFormulaSection === 1" class="sa-formula-detail-section">
                    <p style="margin: 0;">
                        Statistik tingkat rekognisi bertujuan menampilkan <strong>distribusi proporsi capaian rekognisi dosen berdasarkan tingkat (level)</strong>. Yang dihitung <strong>bukan semua jenis rekognisi</strong>, melainkan hanya data dari <strong>6 jenis rekognisi yang memiliki field level valid</strong> dan berstatus <strong>Disetujui</strong> milik dosen yang sedang login.
                    </p>

                    <div class="sa-formula-detail-table-wrap">
                        <table class="sa-formula-detail-table">
                            <thead>
                                <tr style="background-color: #EDF5F3; border-bottom: 1px solid #B8D8CF; color: #164E4A;">
                                    <th>Jenis Rekognisi</th>
                                    <th>Field Level (Kolom DB)</th>
                                    <th style="text-align: center;">Memiliki Level?</th>
                                    <th style="text-align: center;">Masuk Statistik?</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="font-weight: 600; color: #0F172A;">Rekognisi</td>
                                    <td><code>tingkat</code> <span style="color: #64748B;">(khusus <code>kategori = 'Rekognisi'</code> / <code>null</code>)</span></td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 600;">Ya</td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 700;">Ya</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="font-weight: 600; color: #0F172A;">Rekognisi Lainnya</td>
                                    <td><code>tingkat_rekognisi</code></td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 600;">Ya</td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 700;">Ya</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="font-weight: 600; color: #0F172A;">Visiting Lecture</td>
                                    <td><code>tingkat_rekognisi</code></td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 600;">Ya</td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 700;">Ya</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="font-weight: 600; color: #0F172A;">Penghargaan</td>
                                    <td><code>tingkat_penghargaan</code></td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 600;">Ya</td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 700;">Ya</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="font-weight: 600; color: #0F172A;">Sertifikasi</td>
                                    <td><code>tingkat_rekognisi</code></td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 600;">Ya</td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 700;">Ya</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #e2e8f0;">
                                    <td style="font-weight: 600; color: #0F172A;">Publikasi</td>
                                    <td><code>tingkat_rekognisi</code></td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 600;">Ya</td>
                                    <td style="text-align: center; color: #164E4A; font-weight: 700;">Ya</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9; background-color: #F8FAFC;">
                                    <td style="color: #475569;">Hak Kekayaan Intelektual (HKI)</td>
                                    <td style="color: #94A3B8;">&mdash;</td>
                                    <td style="text-align: center; color: #64748B;">Tidak</td>
                                    <td style="text-align: center; color: #92400E;">Tidak</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9; background-color: #F8FAFC;">
                                    <td style="color: #475569;">Penelitian</td>
                                    <td style="color: #94A3B8;">&mdash;</td>
                                    <td style="text-align: center; color: #64748B;">Tidak</td>
                                    <td style="text-align: center; color: #92400E;">Tidak</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9; background-color: #F8FAFC;">
                                    <td style="color: #475569;">Pengabdian kepada Masyarakat</td>
                                    <td style="color: #94A3B8;">&mdash;</td>
                                    <td style="text-align: center; color: #64748B;">Tidak</td>
                                    <td style="text-align: center; color: #92400E;">Tidak</td>
                                </tr>
                                <tr style="background-color: #F8FAFC;">
                                    <td style="color: #475569;">Anggota Profesi</td>
                                    <td style="color: #94A3B8;">&mdash; <span style="font-size: 12px;">(tidak memakai level di statistik)</span></td>
                                    <td style="text-align: center; color: #64748B;">Tidak</td>
                                    <td style="text-align: center; color: #92400E;">Tidak</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="sa-formula-grid-2">
                        <div class="sa-formula-box" style="background-color: #EDF5F3; border-color: #B8D8CF;">
                            <div style="font-weight: 700; color: #164E4A; margin-bottom: 10px;">Syarat Data Masuk Perhitungan</div>
                            <ul style="margin: 0; padding-left: 20px; color: #1e293b; display: flex; flex-direction: column; gap: 6px;">
                                <li>Milik dosen yang sedang login (<code>dosen_id</code>).</li>
                                <li>Berstatus <strong>Disetujui</strong>.</li>
                                <li>Berasal dari salah satu <strong>6 jenis berlevel</strong> di atas.</li>
                                <li>Nilai level tidak kosong/<code>null</code> dan termasuk 4 level valid.</li>
                            </ul>
                        </div>
                        <div class="sa-formula-box" style="background-color: #FFFBEB; border-color: #FDE68A;">
                            <div style="font-weight: 700; color: #92400E; margin-bottom: 10px;">Dikecualikan (Tidak Masuk Pembilang/Penyebut)</div>
                            <ul style="margin: 0; padding-left: 20px; color: #475569; display: flex; flex-direction: column; gap: 6px;">
                                <li>Status <strong>Draft</strong>, <strong>Diajukan</strong>, atau <strong>Ditolak</strong>.</li>
                                <li>4 jenis tanpa field level: <strong>HKI, Penelitian, Pengabdian, Anggota Profesi</strong>.</li>
                                <li>Data dengan level kosong (<code>null</code>/spasi) atau nilai level tidak dikenali sistem.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: Rumus & Pengelompokan Level -->
                <div x-show="activeFormulaSection === 2" class="sa-formula-detail-section">
                    <div class="sa-formula-equation" style="font-size: 14.5px; padding: 16px 22px; margin: 0;">
                        Persentase Level = ( Jumlah Data Valid pada Level Tersebut &divide; Total Seluruh Data Valid Berlevel ) &times; 100%
                    </div>

                    <div class="sa-formula-box" style="background-color: #EDF5F3; border-color: #B8D8CF;">
                        <div style="font-weight: 700; color: #164E4A; margin-bottom: 10px;">Normalisasi &amp; Urutan 4 Level Standar</div>
                        <p style="margin: 0; color: #1e293b;">
                            Pencocokan nilai level bersifat tidak membedakan huruf besar/kecil (<em>case-insensitive</em>) dan spasi pinggir dibersihkan (<code>trim</code>). Nilai <code>Regional</code> (Rekognisi, Rekognisi Lainnya, Visiting Lecture, Sertifikasi, Publikasi) dan <code>Wilayah</code> (Penghargaan) dinormalisasi menjadi satu kelompok <strong>Regional / Wilayah</strong>. Nilai di luar 4 level valid tidak dihitung.
                        </p>
                        <p style="margin: 12px 0 0 0; color: #164E4A; font-weight: 600;">
                            Urutan standar: 1. Internasional &rarr; 2. Nasional &rarr; 3. Regional / Wilayah &rarr; 4. Lokal
                        </p>
                    </div>

                    <div class="sa-formula-box" style="background-color: #F0FDF9; border-color: #B8D8CF;">
                        <div style="font-weight: 700; color: #164E4A; margin-bottom: 10px;">Makna Angka Persentase &amp; Total 100%</div>
                        <p style="margin: 0; color: #334155;">
                            Total <strong>100%</strong> menyatakan <strong>distribusi proporsi seluruh data rekognisi valid milik dosen</strong> (setiap 1 data berbobot sama). Angka ini <strong>bukan</strong> nilai pencapaian target IKU, <strong>bukan</strong> skor kualitas atau bobot rekognisi, dan <strong>bukan</strong> persentase terhadap seluruh jenis rekognisi yang tersimpan di database.
                        </p>
                        <ul style="margin: 12px 0 0 0; padding-left: 20px; color: #475569; display: flex; flex-direction: column; gap: 8px;">
                            <li><strong>Contoh 10 data valid:</strong> Internasional 2 data (<strong>20%</strong>), Nasional 3 data (<strong>30%</strong>), Regional / Wilayah 4 data (<strong>40%</strong>), Lokal 1 data (<strong>10%</strong>) &rarr; Total <strong>100%</strong>.</li>
                            <li><strong>Kondisi 0 data valid:</strong> Seluruh persentase bernilai <strong>0%</strong> dan Dashboard menampilkan kondisi kosong (<em>empty state</em>).</li>
                            <li><strong>Format tampilan:</strong> Hingga <strong>1 angka di belakang koma</strong> (contoh: <code>23.5%</code>), sedangkan angka bulat otomatis dirapikan tanpa <code>.0</code> (contoh: <code>20%</code>, <code>100%</code>).</li>
                        </ul>
                    </div>
                </div>

                <!-- BAGIAN 3: Metode Pembulatan & Aturan Tie-Break -->
                <div x-show="activeFormulaSection === 3" class="sa-formula-detail-section">
                    <p style="margin: 0;">
                        Pembulatan desimal biasa berisiko menghasilkan total <code>99,9%</code> atau <code>100,1%</code>. Untuk menjamin total selalu tepat <strong>100,0%</strong> saat ada data valid, fungsi <code>calculatePercentages()</code> menggunakan <strong>Largest Remainder Method</strong> (metode sisa terbesar):
                    </p>

                    <div class="sa-formula-box">
                        <div style="font-weight: 700; color: #164E4A; margin-bottom: 12px;">Tahapan Perhitungan Largest Remainder Method</div>
                        <ol style="margin: 0; padding-left: 22px; display: flex; flex-direction: column; gap: 10px;">
                            <li>Hitung proporsi asli setiap kelompok: <code>Jumlah Data &divide; Total</code>.</li>
                            <li>Konversi ke satuan <strong>0,1%</strong> dengan mengalikan <code>1.000</code> (sehingga target total tepat <strong>1.000 unit = 100,0%</strong>).</li>
                            <li>Bulatkan ke bawah menggunakan <code>floor</code> untuk memperoleh nilai dasar dalam satuan 0,1%.</li>
                            <li>Hitung sisa pecahan (<em>remainder</em> = nilai eksak &minus; nilai <code>floor</code>) untuk setiap kelompok.</li>
                            <li>Hitung sisa unit yang diperlukan agar mencapai 1.000 unit (<code>1.000 &minus; total floor</code>).</li>
                            <li>Bagikan tambahan <code>+0,1%</code> (+1 unit) satu per satu kepada kelompok berjumlah <strong>&gt; 0</strong> dengan nilai <strong>remainder terbesar</strong>.</li>
                        </ol>
                    </div>

                    <div class="sa-formula-box" style="background-color: #EDF5F3; border-color: #B8D8CF;">
                        <div style="font-weight: 700; color: #164E4A; margin-bottom: 12px;">Aturan Prioritas Saat Remainder Sama (Tie-Break)</div>
                        <ol style="margin: 0; padding-left: 22px; display: flex; flex-direction: column; gap: 8px; color: #1e293b;">
                            <li><strong>Prioritas 1:</strong> Kelompok dengan <strong>jumlah data lebih besar</strong> mendapatkan prioritas tambahan <code>+0,1%</code>.</li>
                            <li><strong>Prioritas 2:</strong> Jika jumlah data juga sama, mengikuti <strong>urutan standar level</strong>: <em>Internasional &rarr; Nasional &rarr; Regional / Wilayah &rarr; Lokal</em>.</li>
                            <li><strong>Prioritas 3 (khusus Tabel Detail):</strong> Mengikuti <strong>urutan 6 jenis rekognisi</strong> pada sistem: <em>Rekognisi &rarr; Rekognisi Lainnya &rarr; Visiting Lecture &rarr; Penghargaan &rarr; Sertifikasi &rarr; Publikasi</em>.</li>
                        </ol>
                    </div>
                </div>

                <!-- BAGIAN 4: Grafik, Tabel Detail, Pencarian, Pengurutan, & Ekspor Excel -->
                <div x-show="activeFormulaSection === 4" class="sa-formula-detail-section">
                    <div class="sa-formula-grid-2">
                        <div class="sa-formula-box">
                            <div style="font-weight: 700; color: #164E4A; margin-bottom: 10px;">Grafik &amp; Ringkasan 4 Level</div>
                            <ul style="margin: 0; padding-left: 20px; color: #475569; display: flex; flex-direction: column; gap: 8px;">
                                <li>Mengambil data dari <code>RekognisiLevelStatisticsService::getForDosen()</code>.</li>
                                <li>Mengagregasi seluruh data valid dari 6 jenis berlevel ke <strong>4 level standar</strong>.</li>
                                <li>Jumlah jenis rekognisi bisa lebih dari 4, tetapi pengelompokan grafik tetap mengikuti 4 level valid.</li>
                                <li>Data tanpa level atau selain status Disetujui tidak muncul pada grafik maupun ringkasan.</li>
                            </ul>
                        </div>
                        <div class="sa-formula-box">
                            <div style="font-weight: 700; color: #164E4A; margin-bottom: 10px;">Tabel Detail (Level &times; Jenis)</div>
                            <ul style="margin: 0; padding-left: 20px; color: #475569; display: flex; flex-direction: column; gap: 8px;">
                                <li>Mengambil data dari <code>RekognisiLevelStatisticsService::getDetailBreakdownForDosen()</code>.</li>
                                <li>Memecah data per kombinasi <strong>Level &times; 6 Jenis Berlevel</strong>.</li>
                                <li>Menggunakan <strong>penyebut total data valid yang sama</strong> dengan grafik 4 level.</li>
                                <li>Hanya menampilkan kombinasi yang memiliki jumlah data <strong>&gt; 0</strong>; 4 jenis tanpa level tidak masuk ke tabel ini.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="sa-formula-box" style="background-color: #F8FAFC;">
                        <div style="font-weight: 700; color: #164E4A; margin-bottom: 10px;">Pencarian, Pengurutan, &amp; Ekspor Excel</div>
                        <ul style="margin: 0; padding-left: 20px; color: #334155; display: flex; flex-direction: column; gap: 10px;">
                            <li><strong>Pencarian Tabel:</strong> Hanya memfilter baris yang cocok tanpa menghitung ulang persentase (penyebut tetap total seluruh data valid milik dosen, bukan total hasil pencarian). <em>Contoh:</em> jika hasil pencarian hanya menampilkan 2 baris (20% dan 10%), baris Total hasil pencarian menunjukkan <strong>30%</strong>, bukan 100%.</li>
                            <li><strong>Pengurutan Tabel:</strong> Mengubah urutan tampilan baris (<em>Default</em>, <em>Terbanyak</em>, atau <em>Terkecil</em>) tanpa memengaruhi agregasi grafik 4 level maupun persentase tiap baris.</li>
                            <li><strong>Ekspor Excel:</strong> Diproses oleh <code>HomeController::exportDetailLevelRekognisi()</code> dari sumber <code>getDetailBreakdownForDosen()</code>, mengikuti filter <code>keyword</code> dan urutan <code>sort</code> aktif, dengan jumlah serta persentase identik dengan tabel (hanya status Disetujui dan level valid).</li>
                        </ul>
                    </div>
                </div>

                <!-- BAGIAN 5: Contoh Simulasi Pembulatan -->
                <div x-show="activeFormulaSection === 5" class="sa-formula-detail-section">
                    <p style="margin: 0;">
                        Misalkan seorang dosen memiliki <strong>17 data Disetujui</strong> yang tersebar pada <strong>16 kombinasi (Level &times; Jenis)</strong>: 15 baris masing-masing berjumlah <strong>1 data</strong> (persentase eksak <code>5,8824%</code>) dan 1 baris berjumlah <strong>2 data</strong> (persentase eksak <code>11,7647%</code>).
                    </p>

                    <div class="sa-formula-detail-table-wrap">
                        <table class="sa-formula-detail-table">
                            <thead>
                                <tr style="background-color: #EDF5F3; border-bottom: 1px solid #B8D8CF; color: #164E4A;">
                                    <th>Kelompok Baris</th>
                                    <th style="text-align: right;">Jumlah</th>
                                    <th style="text-align: right;">Unit Eksak (0,1%)</th>
                                    <th style="text-align: right;">Floor</th>
                                    <th style="text-align: right;">Remainder</th>
                                    <th style="text-align: right;">Hasil Akhir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td>13 baris berjumlah 1 (urutan awal sesuai tie-break)</td>
                                    <td style="text-align: right;">1</td>
                                    <td style="text-align: right;">58,824</td>
                                    <td style="text-align: right;">58 (5,8%)</td>
                                    <td style="text-align: right;">0,824</td>
                                    <td style="text-align: right; font-weight: 700; color: #164E4A;">5,9% (+0,1%)</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td>2 baris berjumlah 1 (urutan akhir setelah 13 unit habis)</td>
                                    <td style="text-align: right;">1</td>
                                    <td style="text-align: right;">58,824</td>
                                    <td style="text-align: right;">58 (5,8%)</td>
                                    <td style="text-align: right;">0,824</td>
                                    <td style="text-align: right; font-weight: 700; color: #164E4A;">5,8%</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td>1 baris berjumlah 2 (remainder lebih kecil)</td>
                                    <td style="text-align: right;">2</td>
                                    <td style="text-align: right;">117,647</td>
                                    <td style="text-align: right;">117 (11,7%)</td>
                                    <td style="text-align: right;">0,647</td>
                                    <td style="text-align: right; font-weight: 700; color: #164E4A;">11,7%</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr style="background-color: #f8fafc; border-top: 1px solid #cbd5e1; font-weight: 700;">
                                    <td>Total (16 kombinasi baris)</td>
                                    <td style="text-align: right;">17</td>
                                    <td style="text-align: right;">1.000</td>
                                    <td style="text-align: right;">987 (98,7%)</td>
                                    <td style="text-align: right;">+13 unit (+1,3%)</td>
                                    <td style="text-align: right; color: #164E4A;">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="sa-formula-box" style="background-color: #EDF5F3; border-color: #B8D8CF;">
                        <div style="font-weight: 700; color: #164E4A; margin-bottom: 6px;">Alasan Pembagian +0,1%</div>
                        <p style="margin: 0; color: #1e293b;">
                            Total <code>floor</code> adalah 987 unit (kurang 13 unit dari 1.000). Ke-15 baris berjumlah 1 memiliki <em>remainder</em> lebih besar (<code>0,824</code> &gt; <code>0,647</code>). Karena <em>remainder</em> dan jumlah datanya sama, aturan <em>tie-break</em> memberikan tambahan <code>+0,1%</code> kepada 13 baris paling awal sesuai urutan standar (Level &times; 6 Jenis), sehingga total akhir tepat <code>(13 &times; 5,9%) + (2 &times; 5,8%) + 11,7% = 100%</code>.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Detail Footer (hanya 1 tombol Kembali ke Daftar) -->
            <div class="sa-formula-dialog-foot">
                <span style="font-size: 12.5px; color: #64748b;">
                    Tekan <strong>Esc</strong> atau klik <strong>Kembali ke Daftar</strong> untuk kembali ke daftar bagian.
                </span>
                <button type="button"
                        id="btnBackFormulaDetailBottom"
                        @click="activeFormulaSection = null"
                        style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; font-size: 13px; font-weight: 600; color: #ffffff; background-color: #164E4A; border: 1px solid #164E4A; border-radius: 9px; cursor: pointer;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Kembali ke Daftar</span>
                </button>
            </div>
        </div>
    </div>

</body>
</html>
