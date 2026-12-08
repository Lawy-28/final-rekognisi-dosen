<x-header></x-header>
<x-super-admin-theme />

<style>
    /* Konfigurasi UI & Fitur — Deep Navy, Indigo & Amber Identity */
    .sa-ui-wrap {
        width: 100%;
    }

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
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px 16px;
        padding: 18px 22px;
        border-bottom: 1px solid #e2e8f0;
        background-color: #ffffff;
    }

    .sa-section-head {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .sa-section-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background-color: #164E4A;
        color: #D8EAE5;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .sa-panel-title {
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .sa-panel-desc {
        font-size: 12.5px;
        color: #64748b;
        margin: 3px 0 0 0;
        line-height: 1.45;
    }

    .sa-panel-body {
        padding: 20px 22px;
    }

    /* Live Preview Frame */
    .sa-preview-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background-color: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
    }

    .sa-preview-badge::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background-color: #D97706;
    }

    .sa-preview-frame {
        background-color: #F1F5F9;
        border: 1px solid #CBD5E1;
        border-radius: 12px;
        overflow: hidden;
    }

    .sa-preview-chrome {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 14px;
        background-color: #164E4A;
        color: #D8EAE5;
        font-size: 11px;
        font-weight: 600;
    }

    .sa-preview-dots {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .sa-preview-dots span {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background-color: rgba(214, 163, 84, 0.55);
    }

    .sa-preview-canvas {
        padding: 16px 18px;
    }

    /* Feature Toggle Cards */
    .sa-toggle-card {
        padding: 15px 16px;
        border-radius: 12px;
        border: 1px solid #E2E8F0;
        background-color: #F8FAFC;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .sa-toggle-card.is-enabled {
        background-color: #ffffff;
        border-color: #B8D8CF;
        box-shadow: 0 1px 3px rgba(22, 78, 74, 0.06);
    }

    .sa-toggle-card.is-disabled {
        background-color: #F8FAFC;
        border-color: #E2E8F0;
    }

    .sa-impact-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        font-size: 10.5px;
        font-weight: 600;
        border-radius: 6px;
        background-color: #EDF5F3;
        color: #164E4A;
        border: 1px solid #B8D8CF;
    }

    /* Modern Switch Toggle */
    .sa-switch-wrap {
        display: inline-flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 5px;
        flex-shrink: 0;
        cursor: pointer;
        user-select: none;
    }

    .sa-switch-wrap input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .sa-switch-track {
        position: relative;
        width: 44px;
        height: 24px;
        border-radius: 9999px;
        background-color: #CBD5E1;
        transition: background-color 0.18s ease;
        display: inline-block;
    }

    .sa-switch-track::after {
        content: "";
        position: absolute;
        top: 3px;
        left: 3px;
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        background-color: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.22);
        transition: transform 0.18s ease;
    }

    .sa-switch-wrap input[type="checkbox"]:checked + .sa-switch-track {
        background-color: #26736B;
    }

    .sa-switch-wrap input[type="checkbox"]:checked + .sa-switch-track::after {
        transform: translateX(20px);
    }

    .sa-switch-wrap input[type="checkbox"]:focus-visible + .sa-switch-track {
        box-shadow: 0 0 0 3px rgba(38, 115, 107, 0.24);
    }

    .sa-switch-state {
        font-size: 11px;
        font-weight: 700;
    }

    .sa-switch-state.is-on { color: #059669; }
    .sa-switch-state.is-off { color: #64748B; }

    /* Form Controls */
    .sa-field-label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #1E293B;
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

    .sa-field-hint {
        margin: 5px 0 0 0;
        font-size: 11px;
        color: #64748B;
    }

    /* Card Config Table */
    .sa-cards-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 620px;
    }

    .sa-cards-table thead tr {
        background-color: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
    }

    .sa-cards-table th {
        padding: 11px 14px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
    }

    .sa-cards-table tbody tr {
        border-bottom: 1px solid #F1F5F9;
        transition: background-color 0.12s ease;
    }

    .sa-cards-table tbody tr:hover {
        background-color: #F8FAFC;
    }

    .sa-cards-table tbody tr:last-child {
        border-bottom: none;
    }

    /* Action Bar & Reset Panel */
    .sa-save-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 20px;
        padding: 16px 22px;
        background-color: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .sa-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        border-radius: 9px;
        border: 1px solid #26736B;
        background-color: #26736B;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sa-btn-primary:hover {
        background-color: #164E4A;
        border-color: #164E4A;
        box-shadow: 0 2px 8px rgba(22, 78, 74, 0.24);
    }

    .sa-reset-box {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-top: 18px;
        padding: 16px 22px;
        background-color: #FFFBEB;
        border: 1px solid #FDE68A;
        border-left: 4px solid #D97706;
        border-radius: 12px;
    }

    .sa-btn-reset {
        padding: 8px 15px;
        border-radius: 9px;
        border: 1px solid #D97706;
        background-color: #ffffff;
        color: #B45309;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .sa-btn-reset:hover {
        background-color: #D97706;
        color: #ffffff;
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen"
        x-data="{
            previewTitle: @js(old('page_title', $dashboardConfig['page_title'])),
            previewDesc: @js(old('page_description', $dashboardConfig['page_description'])),
            previewChartTitle: @js(old('chart_title', $dashboardConfig['chart_title'])),
            previewRejectedTitle: @js(old('rejected_title', $dashboardConfig['rejected_title'])),
            previewLevelTitle: @js(old('level_stats_title', $dashboardConfig['level_stats_title'])),
            previewAnnouncement: @js(old('announcement_text', $dashboardConfig['announcement_text'])),
            showStatCards: @js((bool) $dashboardConfig['show_stat_cards']),
            showChart: @js((bool) $dashboardConfig['show_chart']),
            showRejected: @js((bool) $dashboardConfig['show_rejected_widget']),
            showLevel: @js((bool) $dashboardConfig['show_level_percentage_widget']),
            showAnnouncement: @js((bool) $dashboardConfig['show_announcement']),
            allowCustom: @js((bool) $dashboardConfig['allow_user_card_customization']),
            defaultHideRejected: @js((bool) $dashboardConfig['default_hide_rejected']),
            cardsPerPage: @js((int) $dashboardConfig['cards_per_page']),
        }">

        <div class="sa-ui-wrap">
            <x-navbar title="Konfigurasi UI & Fitur" description="Atur tampilan widget dashboard, visibilitas komponen, dan label konten halaman secara terpusat" />

            <x-super-admin-feedback />

            <!-- Live Preview Sederhana (Sebelum Disimpan) -->
            <section class="sa-panel" aria-label="Pratinjau Tampilan Dashboard">
                <div class="sa-panel-header">
                    <div>
                        <h2 class="sa-panel-title">Pratinjau Tampilan Dashboard (Live Preview)</h2>
                        <p class="sa-panel-desc">
                            Simulasi langsung perubahan sebelum Anda menekan tombol <strong>Simpan Konfigurasi</strong>.
                        </p>
                    </div>
                    <span class="sa-preview-badge">Simulasi Belum Disimpan</span>
                </div>

                <div class="sa-panel-body">
                    <div class="sa-preview-frame">
                        <div class="sa-preview-chrome">
                            <span class="sa-preview-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                            <span>Pratinjau Dashboard Operasional (/home)</span>
                        </div>
                        <div class="sa-preview-canvas">
                            <!-- Preview Header -->
                            <div style="margin-bottom: 12px;">
                                <div style="font-size: 16px; font-weight: 700; color: #0F172A;" x-text="previewTitle || 'Dashboard'"></div>
                                <div style="font-size: 12px; color: #64748B; margin-top: 1px;" x-text="previewDesc || 'Pantau dan kelola data dosen secara efisien'"></div>
                            </div>

                            <!-- Preview Banner Pengumuman -->
                            <div x-show="showAnnouncement && previewAnnouncement.trim().length > 0"
                                style="margin-bottom: 12px; padding: 10px 14px; border-radius: 9px; background-color: #D8EAE5; border: 1px solid #B8D8CF; color: #164E4A; font-size: 12px; display: flex; align-items: flex-start; gap: 8px;">
                                <svg style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                </svg>
                                <span><strong style="margin-right: 4px;">Pengumuman:</strong><span x-text="previewAnnouncement"></span></span>
                            </div>

                            <!-- Preview Stat Cards -->
                            <div x-show="showStatCards" style="margin-bottom: 12px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px; flex-wrap: wrap; gap: 6px;">
                                    <span style="font-size: 11px; font-weight: 600; color: #475569;">Kartu Statistik (maks. <span x-text="cardsPerPage"></span>/halaman)</span>
                                    <span x-show="allowCustom" style="font-size: 10.5px; padding: 2px 8px; border-radius: 9999px; background-color: #D8EAE5; color: #164E4A; border: 1px solid #B8D8CF; font-weight: 600;">Tombol Pilih Kategori Aktif</span>
                                </div>
                                <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px;">
                                    <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 10px; text-align: center; font-size: 11px; color: #0F172A; font-weight: 700;">Kartu 1</div>
                                    <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 10px; text-align: center; font-size: 11px; color: #0F172A; font-weight: 700;">Kartu 2</div>
                                    <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 10px; text-align: center; font-size: 11px; color: #0F172A; font-weight: 700;">Kartu 3</div>
                                    <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 10px; text-align: center; font-size: 11px; color: #0F172A; font-weight: 700;">Kartu 4</div>
                                    <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 10px; text-align: center; font-size: 11px; color: #0F172A; font-weight: 700;">Kartu 5</div>
                                </div>
                            </div>

                            <!-- Preview Chart & Right Panel -->
                            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px;">
                                <div x-show="showChart" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 12px;">
                                    <div style="font-size: 12px; font-weight: 700; color: #0F172A;" x-text="previewChartTitle || 'Grafik Rekognisi'"></div>
                                    <div style="font-size: 11px; color: #94A3B8; margin-top: 6px;">[Grafik Batang Tahunan]</div>
                                </div>
                                <div x-show="showRejected || showLevel" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 9px; padding: 12px;">
                                    <div x-show="showRejected" style="font-size: 12px; font-weight: 700; color: #334155;" x-text="previewRejectedTitle || 'Pengajuan Ditolak'"></div>
                                    <div x-show="showLevel" style="font-size: 11px; color: #26736B; font-weight: 600; margin-top: 4px;" x-text="'Dosen: ' + (previewLevelTitle || 'Persentase Level Rekognisi')"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Form Utama Konfigurasi UI -->
            <form method="POST" action="{{ route('super-admin.ui-settings.update') }}"
                data-sa-confirm="Simpan perubahan konfigurasi UI & Fitur? Perubahan akan langsung diterapkan pada halaman Dashboard operasional."
                data-sa-confirm-title="Simpan Konfigurasi UI"
                data-sa-confirm-variant="indigo"
                data-sa-confirm-ok="Simpan Perubahan">
                @csrf
                @method('PUT')

                <!-- Kategori 1: Visibilitas Fitur & Komponen -->
                <section class="sa-panel" aria-label="Visibilitas Fitur dan Komponen">
                    <div class="sa-panel-header">
                        <div class="sa-section-head">
                            <span class="sa-section-num">01</span>
                            <div>
                                <h2 class="sa-panel-title">Visibilitas Fitur &amp; Komponen</h2>
                                <p class="sa-panel-desc">
                                    Mengatur komponen tampilan yang ditampilkan atau disembunyikan pada Dashboard. Tidak memengaruhi hak akses backend maupun route.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="sa-panel-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @php
                                $featureToggles = [
                                    ['field' => 'show_stat_cards', 'key' => 'dashboard.show_stat_cards', 'model' => 'showStatCards'],
                                    ['field' => 'show_chart', 'key' => 'dashboard.show_chart', 'model' => 'showChart'],
                                    ['field' => 'show_rejected_widget', 'key' => 'dashboard.show_rejected_widget', 'model' => 'showRejected'],
                                    ['field' => 'show_level_percentage_widget', 'key' => 'dashboard.show_level_percentage_widget', 'model' => 'showLevel'],
                                    ['field' => 'allow_user_card_customization', 'key' => 'dashboard.allow_user_card_customization', 'model' => 'allowCustom'],
                                    ['field' => 'show_announcement', 'key' => 'dashboard.show_announcement', 'model' => 'showAnnouncement'],
                                ];
                            @endphp

                            @foreach ($featureToggles as $toggle)
                                @php
                                    $meta = $groupedSettings['feature_visibility']['items'][$toggle['key']];
                                @endphp
                                <div class="sa-toggle-card" :class="{{ $toggle['model'] }} ? 'is-enabled' : 'is-disabled'">
                                    <div style="min-width: 0;">
                                        <div style="font-size: 13.5px; font-weight: 700; color: #0F172A;">{{ $meta['label'] }}</div>
                                        <p style="margin: 4px 0 8px 0; font-size: 12px; color: #64748B; line-height: 1.45;">{{ $meta['description'] }}</p>
                                        <span class="sa-impact-tag">Dampak: {{ $meta['affected_area'] }}</span>
                                    </div>
                                    <label class="sa-switch-wrap">
                                        <input type="hidden" name="{{ $toggle['field'] }}" value="0">
                                        <input type="checkbox" name="{{ $toggle['field'] }}" value="1"
                                            x-model="{{ $toggle['model'] }}"
                                            {{ $meta['value'] ? 'checked' : '' }}>
                                        <span class="sa-switch-track"></span>
                                        <span class="sa-switch-state" :class="{{ $toggle['model'] }} ? 'is-on' : 'is-off'"
                                            x-text="{{ $toggle['model'] }} ? 'Aktif' : 'Nonaktif'"></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- Kategori 2: Konfigurasi Widget Dashboard (Kartu, Urutan, Default) -->
                <section class="sa-panel" aria-label="Konfigurasi Widget Dashboard">
                    <div class="sa-panel-header">
                        <div class="sa-section-head">
                            <span class="sa-section-num">02</span>
                            <div>
                                <h2 class="sa-panel-title">Konfigurasi Widget Dashboard</h2>
                                <p class="sa-panel-desc">
                                    Atur kartu kategori rekognisi yang tersedia, kartu terpilih default, urutan tampilan kartu, serta jumlah kartu per halaman.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="sa-panel-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                            <div style="padding: 15px 16px; border: 1px solid #E2E8F0; border-radius: 12px; background-color: #F8FAFC;">
                                <label for="cardsPerPageInput" class="sa-field-label">
                                    Jumlah Kartu per Halaman (1–10)
                                </label>
                                <input id="cardsPerPageInput" type="number" name="cards_per_page" min="1" max="10" required
                                    x-model.number="cardsPerPage"
                                    value="{{ old('cards_per_page', $dashboardConfig['cards_per_page']) }}"
                                    class="sa-input" style="width: 120px;">
                                <p class="sa-field-hint">Dampak: Dashboard — Grid Kartu Statistik</p>
                            </div>

                            <div class="sa-toggle-card" :class="defaultHideRejected ? 'is-enabled' : 'is-disabled'">
                                <div>
                                    <div style="font-size: 13.5px; font-weight: 700; color: #0F172A;">Sembunyikan Pengajuan Ditolak Secara Default</div>
                                    <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748B; line-height: 1.45;">Berlaku bagi pengguna yang belum menyimpan preferensi lokal.</p>
                                </div>
                                <label class="sa-switch-wrap">
                                    <input type="hidden" name="default_hide_rejected" value="0">
                                    <input type="checkbox" name="default_hide_rejected" value="1"
                                        x-model="defaultHideRejected"
                                        {{ $dashboardConfig['default_hide_rejected'] ? 'checked' : '' }}>
                                    <span class="sa-switch-track"></span>
                                    <span class="sa-switch-state" :class="defaultHideRejected ? 'is-on' : 'is-off'"
                                        x-text="defaultHideRejected ? 'Ya' : 'Tidak'"></span>
                                </label>
                            </div>
                        </div>

                        <div class="overflow-x-auto" style="border: 1px solid #E2E8F0; border-radius: 11px;">
                            <table class="sa-cards-table">
                                <thead>
                                    <tr>
                                        <th style="text-align: left;">Urutan</th>
                                        <th style="text-align: left;">Kartu Statistik Kategori</th>
                                        <th style="text-align: center;">Tersedia / Aktif</th>
                                        <th style="text-align: center;">Terpilih Default</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 13px;">
                                    @php
                                        $enabledCards = $dashboardConfig['enabled_cards'];
                                        $defaultSelected = $dashboardConfig['default_selected_cards'];
                                        $orderedKeys = array_values(array_unique(array_merge($enabledCards, array_keys($availableCards))));
                                    @endphp
                                    @foreach ($orderedKeys as $idx => $cardKey)
                                        @if (isset($availableCards[$cardKey]))
                                            <tr>
                                                <td style="padding: 10px 14px; width: 100px;">
                                                    <input type="number" name="card_order[{{ $cardKey }}]" min="1" max="99"
                                                        value="{{ $idx + 1 }}"
                                                        class="sa-input" style="width: 66px; padding: 6px 8px; text-align: center; font-size: 12.5px;">
                                                </td>
                                                <td style="padding: 10px 14px;">
                                                    <span style="font-weight: 600; color: #0F172A;">{{ $availableCards[$cardKey] }}</span>
                                                    <span style="margin-left: 6px; font-size: 11px; color: #64748B; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $cardKey }}</span>
                                                </td>
                                                <td style="padding: 10px 14px; text-align: center;">
                                                    <input type="checkbox" name="enabled_cards[]" value="{{ $cardKey }}"
                                                        {{ in_array($cardKey, $enabledCards, true) ? 'checked' : '' }}
                                                        style="width: 17px; height: 17px; accent-color: #26736B; cursor: pointer;">
                                                </td>
                                                <td style="padding: 10px 14px; text-align: center;">
                                                    <input type="checkbox" name="default_selected_cards[]" value="{{ $cardKey }}"
                                                        {{ in_array($cardKey, $defaultSelected, true) ? 'checked' : '' }}
                                                        style="width: 17px; height: 17px; accent-color: #26736B; cursor: pointer;">
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- Kategori 3: Konten & Label Halaman -->
                <section class="sa-panel" aria-label="Konten dan Label Halaman">
                    <div class="sa-panel-header">
                        <div class="sa-section-head">
                            <span class="sa-section-num">03</span>
                            <div>
                                <h2 class="sa-panel-title">Konten &amp; Label Halaman</h2>
                                <p class="sa-panel-desc">
                                    Ubah judul, subjudul, dan teks keterangan komponen dashboard. Hanya teks biasa yang diizinkan (HTML dan JavaScript mentah ditolak).
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="sa-panel-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="sa-field-label">
                                    Judul Halaman Dashboard <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="page_title" required maxlength="100"
                                    x-model="previewTitle"
                                    value="{{ old('page_title', $dashboardConfig['page_title']) }}"
                                    class="sa-input">
                                <p class="sa-field-hint">Dampak: Header Navbar Dashboard</p>
                            </div>

                            <div>
                                <label class="sa-field-label">
                                    Subjudul / Deskripsi Dashboard <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="page_description" required maxlength="200"
                                    x-model="previewDesc"
                                    value="{{ old('page_description', $dashboardConfig['page_description']) }}"
                                    class="sa-input">
                                <p class="sa-field-hint">Dampak: Header Navbar Dashboard</p>
                            </div>

                            <div>
                                <label class="sa-field-label">
                                    Judul Grafik Rekognisi <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="chart_title" required maxlength="100"
                                    x-model="previewChartTitle"
                                    value="{{ old('chart_title', $dashboardConfig['chart_title']) }}"
                                    class="sa-input">
                                <p class="sa-field-hint">Dampak: Panel Grafik Dashboard</p>
                            </div>

                            <div>
                                <label class="sa-field-label">
                                    Judul Panel Pengajuan Ditolak <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="rejected_title" required maxlength="100"
                                    x-model="previewRejectedTitle"
                                    value="{{ old('rejected_title', $dashboardConfig['rejected_title']) }}"
                                    class="sa-input">
                                <p class="sa-field-hint">Dampak: Panel Pengajuan Ditolak</p>
                            </div>

                            <div>
                                <label class="sa-field-label">
                                    Judul Panel Persentase Level <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="level_stats_title" required maxlength="100"
                                    x-model="previewLevelTitle"
                                    value="{{ old('level_stats_title', $dashboardConfig['level_stats_title']) }}"
                                    class="sa-input">
                                <p class="sa-field-hint">Dampak: Panel Persentase Level (Dosen)</p>
                            </div>

                            <div>
                                <label class="sa-field-label">
                                    Keterangan Panel Pengajuan Ditolak <span style="color: #DC2626;">*</span>
                                </label>
                                <textarea name="rejected_description" rows="2" required maxlength="255"
                                    class="sa-input">{{ old('rejected_description', $dashboardConfig['rejected_description']) }}</textarea>
                            </div>

                            <div class="md:col-span-2">
                                <label class="sa-field-label">
                                    Teks Banner Informasi Dashboard (Opsional)
                                </label>
                                <textarea name="announcement_text" rows="2" maxlength="400"
                                    x-model="previewAnnouncement"
                                    placeholder="Contoh: Batas akhir pelaporan rekognisi semester ganjil adalah 30 Desember."
                                    class="sa-input">{{ old('announcement_text', $dashboardConfig['announcement_text']) }}</textarea>
                                <p class="sa-field-hint">Tampil di bagian atas Dashboard jika toggle "Tampilkan Banner Informasi Dashboard" diaktifkan.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Tombol Simpan -->
                <div class="sa-save-bar">
                    <p style="margin: 0; font-size: 12.5px; color: #64748B;">
                        Total <strong style="color: #0F172A;">{{ $totalSettings }}</strong> konfigurasi terkelola secara terpusat di database (<code style="color: #26736B;">ui_settings</code>).
                    </p>
                    <button type="submit" class="sa-btn-primary">
                        <span>Simpan Konfigurasi</span>
                    </button>
                </div>
            </form>

            <!-- Form Reset ke Bawaan (Terpisah) -->
            <div class="sa-reset-box">
                <div>
                    <p style="margin: 0; font-size: 13.5px; font-weight: 700; color: #92400E;">Kembalikan ke Pengaturan Bawaan</p>
                    <p style="margin: 2px 0 0 0; font-size: 12px; color: #78350F;">Mengembalikan seluruh konfigurasi widget, visibilitas, dan label teks dashboard ke nilai default sistem.</p>
                </div>
                <form method="POST" action="{{ route('super-admin.ui-settings.reset') }}"
                    data-sa-confirm="Kembalikan seluruh konfigurasi UI (widget, visibilitas, dan label teks dashboard) ke pengaturan bawaan sistem?"
                    data-sa-confirm-title="Reset Pengaturan Bawaan"
                    data-sa-confirm-variant="warning"
                    data-sa-confirm-ok="Ya, Reset Default"
                    style="margin: 0;">
                    @csrf
                    <button type="submit" class="sa-btn-reset">
                        Reset Default
                    </button>
                </form>
            </div>
        </div>

    </main>

</body>
</html>
