<x-header></x-header>
<x-super-admin-theme />

<style>
    /* Dynamic Form Builder — Deep Navy, Indigo & Amber Identity */
    .sa-fb-wrap {
        width: 100%;
    }

    /* Category Selector Bar */
    .sa-cat-panel {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-top: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .sa-cat-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 12px;
    }

    .sa-cat-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin: 0;
    }

    .sa-cat-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .sa-cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #CBD5E1;
        background-color: #F8FAFC;
        color: #334155;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .sa-cat-pill:hover {
        background-color: #EDF5F3;
        border-color: #B8D8CF;
        color: #164E4A;
    }

    .sa-cat-pill.is-active {
        background-color: #164E4A;
        border-color: #164E4A;
        color: #ffffff;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(22, 78, 74, 0.24);
    }

    .sa-cat-badge {
        padding: 1px 7px;
        font-size: 10.5px;
        font-weight: 700;
        border-radius: 9999px;
        background-color: #E2E8F0;
        color: #475569;
    }

    .sa-cat-pill.is-active .sa-cat-badge {
        background-color: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* Compact Inline Stats Row inside Category Selector */
    .sa-cat-stats {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 20px;
        margin-top: 12px;
        padding-top: 11px;
        border-top: 1px solid #F1F5F9;
        font-size: 12px;
        color: #64748B;
    }

    .sa-cat-stat-item {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .sa-cat-stat-item strong {
        color: #164E4A;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .sa-cat-stat-item strong.is-emerald { color: #059669; }
    .sa-cat-stat-item strong.is-amber { color: #D97706; }

    /* Live Draft Highlight in Top Preview */
    .sa-preview-field-draft {
        padding: 8px 10px;
        margin: -8px -10px;
        border-radius: 9px;
        background-color: #EDF5F3;
        border: 1px dashed #26736B;
    }

    /* Panel Container */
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
        padding: 16px 22px;
        border-bottom: 1px solid #e2e8f0;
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
        font-size: 12px;
        color: #64748b;
        margin: 2px 0 0 0;
    }

    /* Top Form Preview Panel (Collapsible, Pine Green Frame) */
    .sa-preview-panel {
        background-color: #ffffff;
        border: 1px solid #B8D8CF;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(22, 78, 74, 0.06);
        margin-top: 20px;
        overflow: hidden;
    }

    .sa-preview-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px 16px;
        padding: 13px 20px;
        background-color: #164E4A;
        color: #FFFFFF;
        border-bottom: 2px solid rgba(214, 163, 84, 0.45);
    }

    .sa-preview-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 2px 9px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 700;
        background-color: rgba(216, 234, 229, 0.16);
        color: #D8EAE5;
        border: 1px solid rgba(216, 234, 229, 0.3);
    }

    .sa-preview-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 28px;
        min-width: 136px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid rgba(216, 234, 229, 0.3);
        background-color: rgba(255, 255, 255, 0.09);
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .sa-preview-toggle:hover {
        background-color: #26736B;
        border-color: rgba(216, 234, 229, 0.5);
        color: #ffffff;
    }

    .sa-preview-scroll {
        padding: 18px 20px;
        background-color: #F8FAFC;
        max-height: 400px;
        overflow-y: auto;
    }

    .sa-preview-section-title {
        margin: 0;
        font-size: 13.5px;
        font-weight: 700;
        color: #164E4A;
    }

    /* Buttons */
    .sa-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 15px;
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

    .sa-btn-outline-indigo {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 9px;
        border: 1px solid #B8D8CF;
        background-color: #EDF5F3;
        color: #164E4A;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .sa-btn-outline-indigo:hover {
        background-color: #26736B;
        border-color: #26736B;
        color: #ffffff;
    }

    /* Section Cards */
    .sa-section-card {
        padding: 14px 16px;
        border-radius: 11px;
        border: 1px solid #E2E8F0;
        background-color: #F8FAFC;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .sa-section-card:hover {
        border-color: #B8D8CF;
        background-color: #ffffff;
    }

    /* Fields Table */
    .sa-field-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 860px;
    }

    .sa-field-table thead tr {
        background-color: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
    }

    .sa-field-table th {
        padding: 11px 16px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        text-align: left;
        white-space: nowrap;
    }

    .sa-field-table th.is-right { text-align: right; }

    .sa-field-table tbody tr {
        border-bottom: 1px solid #F1F5F9;
        transition: background-color 0.12s ease;
    }

    .sa-field-table tbody tr:hover {
        background-color: #F8FAFC;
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

    /* Tags & Status */
    .sa-tag {
        display: inline-flex;
        align-items: center;
        padding: 1px 8px;
        font-size: 10.5px;
        font-weight: 700;
        border-radius: 9999px;
        white-space: nowrap;
    }

    .sa-tag-core { background-color: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; }
    .sa-tag-custom { background-color: #D8EAE5; color: #164E4A; border: 1px solid #B8D8CF; }
    .sa-tag-req { background-color: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
    .sa-tag-opt { background-color: #F1F5F9; color: #64748B; }
    .sa-tag-type { background-color: #F1F5F9; color: #334155; border-radius: 7px; padding: 2px 8px; font-size: 11px; font-weight: 600; }

    .sa-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 9px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .sa-status-pill::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 9999px;
    }

    .sa-status-pill.is-active { background-color: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
    .sa-status-pill.is-active::before { background-color: #10B981; }
    .sa-status-pill.is-hidden { background-color: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; }
    .sa-status-pill.is-hidden::before { background-color: #D97706; }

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

    .sa-act-neutral { background-color: #ffffff; color: #334155; border: 1px solid #CBD5E1; }
    .sa-act-neutral:hover { background-color: #F1F5F9; border-color: #94A3B8; color: #0F172A; }
    .sa-act-amber { background-color: #FFFBEB; color: #B45309; border: 1px solid #FCD34D; }
    .sa-act-amber:hover { background-color: #FEF3C7; border-color: #D97706; }
    .sa-act-emerald { background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7; }
    .sa-act-emerald:hover { background-color: #D1FAE5; border-color: #059669; }
    .sa-act-danger { background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FCA5A5; }
    .sa-act-danger:hover { background-color: #DC2626; border-color: #DC2626; color: #ffffff; }

    /* Modal Styling */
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
        max-width: 580px;
        max-height: 92vh;
        overflow-y: auto;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.25);
    }

    .sa-modal-header {
        padding: 17px 22px;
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
        margin-bottom: 5px;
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

    .sa-input:hover { border-color: #94A3B8; }
    .sa-input:focus {
        outline: none;
        border-color: #26736B;
        box-shadow: 0 0 0 3px rgba(38, 115, 107, 0.14);
    }

    /* Live Field Preview Box inside Modal */
    .sa-live-field-preview {
        margin-bottom: 16px;
        padding: 13px 15px;
        border-radius: 11px;
        background-color: #F8FAFC;
        border: 1px dashed #B8D8CF;
    }

    .sa-live-field-preview-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #164E4A;
        margin-bottom: 8px;
    }

    /* Modern Switch */
    .sa-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 8px;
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
        width: 36px;
        height: 20px;
        border-radius: 9999px;
        background-color: #CBD5E1;
        transition: background-color 0.18s ease;
        flex-shrink: 0;
    }

    .sa-switch-track::after {
        content: "";
        position: absolute;
        top: 2px;
        left: 2px;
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
        transform: translateX(16px);
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <div class="sa-fb-wrap">
            <!-- 1. Header Halaman & Informasi Kategori -->
            <x-navbar :title="'Dynamic Form Builder — ' . $activeCategoryMeta['label']" :description="$activeCategoryMeta['description']" />

            <x-super-admin-feedback />

            <!-- 2. Pemilihan Kategori Rekognisi (10 Kategori) + Ringkasan Metrik Inline -->
            <section class="sa-cat-panel" aria-label="Pilih Kategori Formulir">
                <div class="sa-cat-header">
                    <p class="sa-cat-title">Pilih Kategori Formulir (10 Kategori Rekognisi)</p>
                    <span style="font-size: 11.5px; color: #26736B; font-weight: 600;">Aktif: {{ $activeCategoryMeta['label'] }}</span>
                </div>
                <div class="sa-cat-list">
                    @foreach ($categories as $catSlug => $catMeta)
                        @php
                            $isCurrent = $catSlug === $activeSlug;
                            $catUrl = $catSlug === 'publikasi'
                                ? route('super-admin.form-builder.publikasi')
                                : route('super-admin.form-builder.category', ['category' => $catSlug]);
                            $catCount = $countsBySlug[$catSlug] ?? 0;
                        @endphp
                        <a href="{{ $catUrl }}" class="sa-cat-pill {{ $isCurrent ? 'is-active' : '' }}">
                            <span>{{ $catMeta['label'] }}</span>
                            <span class="sa-cat-badge">{{ $catCount }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="sa-cat-stats" aria-label="Ringkasan Field Kategori">
                    <span class="sa-cat-stat-item">Total Field Aktif: <strong>{{ $stats['total_fields'] }}</strong></span>
                    <span class="sa-cat-stat-item">Field Inti Sistem: <strong>{{ $stats['core_fields'] }}</strong></span>
                    <span class="sa-cat-stat-item">Custom Field: <strong class="is-emerald">{{ $stats['custom_fields'] }}</strong></span>
                    <span class="sa-cat-stat-item">Field Diarsipkan: <strong class="{{ $stats['archived_fields'] > 0 ? 'is-amber' : '' }}">{{ $stats['archived_fields'] }}</strong></span>
                </div>
            </section>

            <!-- 3. PRATINJAU FORMULIR REKOGNISI (TEPAT SETELAH PEMILIHAN KATEGORI, SEBELUM EDITOR) -->
            <section class="sa-preview-panel" x-data="{ previewOpen: true }" aria-label="Pratinjau Formulir">
                <div class="sa-preview-header">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <h2 style="margin: 0; font-size: 15px; font-weight: 700; color: #F8FAFC;">
                                Pratinjau Formulir {{ $activeCategoryMeta['label'] }}
                            </h2>
                            <span class="sa-preview-badge">Simulasi Aktif</span>
                        </div>
                        <p style="margin: 3px 0 0 0; font-size: 12px; color: #D8EAE5;">
                            Menampilkan susunan field berdasarkan konfigurasi aktif secara real-time (read-only).
                        </p>
                    </div>
                    <button type="button" @click="previewOpen = !previewOpen" class="sa-preview-toggle">
                        <span x-text="previewOpen ? 'Sembunyikan Preview' : 'Tampilkan Preview'">Sembunyikan Preview</span>
                        <svg style="width: 12px; height: 12px; flex-shrink: 0; transition: transform 0.15s;" :style="previewOpen ? 'transform: rotate(180deg);' : ''" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </div>

                <div id="saTopPreviewContainer" x-show="previewOpen" x-transition class="sa-preview-scroll space-y-5">
                    @foreach ($previewGroups as $group)
                        <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 11px; padding: 14px 16px;">
                            @if ($group['section'])
                                <div style="margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #F1F5F9;">
                                    <h3 class="sa-preview-section-title">{{ $group['section']->title }}</h3>
                                    @if ($group['section']->description)
                                        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #64748B;">{{ $group['section']->description }}</p>
                                    @endif
                                </div>
                            @endif
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($group['fields'] as $pField)
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 600; color: #1E293B; margin-bottom: 5px;">
                                            {{ $pField->label }}
                                            @if ($pField->is_required)
                                                <span style="color: #DC2626;">*</span>
                                            @else
                                                <span style="font-weight: 400; color: #64748B;">(Opsional)</span>
                                            @endif
                                        </label>
                                        @if ($pField->field_type === 'textarea')
                                            <textarea disabled rows="2" placeholder="{{ $pField->placeholder ?? '' }}"
                                                style="width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #F8FAFC; font-size: 12px; color: #475569;"></textarea>
                                        @elseif ($pField->field_type === 'select')
                                            <select disabled style="width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #F8FAFC; font-size: 12px; color: #475569;">
                                                <option>{{ $pField->placeholder ?: '-- Pilih ' . $pField->label . ' --' }}</option>
                                                @foreach (($pField->options ?? []) as $opt)
                                                    <option>{{ $opt }}</option>
                                                @endforeach
                                            </select>
                                        @elseif (in_array($pField->field_type, ['radio', 'checkbox'], true))
                                            <div style="display: flex; flex-wrap: wrap; gap: 10px; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #F8FAFC; font-size: 12px; color: #334155;">
                                                @foreach (($pField->options ?? []) as $opt)
                                                    <label style="display: inline-flex; align-items: center; gap: 5px;">
                                                        <input type="{{ $pField->field_type }}" disabled style="accent-color: #26736B;">
                                                        <span>{{ $opt }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @else
                                            <input type="{{ $pField->field_type }}" disabled placeholder="{{ $pField->placeholder ?? '' }}"
                                                style="width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #F8FAFC; font-size: 12px; color: #475569;">
                                        @endif
                                        @if (!empty($pField->help_text))
                                            <p style="margin: 3px 0 0 0; font-size: 11px; color: #64748B;">{{ $pField->help_text }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- 3. Area Pengelolaan Section Formulir -->
            <section class="sa-panel" aria-label="Pengelolaan Section Formulir">
                <div class="sa-panel-header">
                    <div class="sa-section-head">
                        <span class="sa-section-num">01</span>
                        <div>
                            <h2 class="sa-panel-title">Bagian / Section Formulir</h2>
                            <p class="sa-panel-desc">Kelompokkan field ke dalam section agar formulir rapi dan mudah diisi oleh dosen.</p>
                        </div>
                    </div>
                    <button type="button" onclick="openSectionModal()" class="sa-btn-outline-indigo">
                        <span>+ Tambah Section</span>
                    </button>
                </div>

                <div style="padding: 18px 22px;">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @foreach ($sections as $section)
                            <div class="sa-section-card">
                                <div style="min-width: 0;">
                                    <div style="font-size: 13.5px; font-weight: 700; color: #0F172A;">
                                        {{ $section->sort_order }}. {{ $section->title }}
                                    </div>
                                    <div style="font-size: 11.5px; color: #64748B; margin-top: 3px;">{{ $section->description ?: 'Tanpa deskripsi' }}</div>
                                    <div style="margin-top: 8px;">
                                        <span class="sa-status-pill {{ $section->is_active ? 'is-active' : 'is-hidden' }}">
                                            {{ $section->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                </div>
                                <button type="button" onclick='openEditSectionModal(@json($section))' class="sa-act-btn sa-act-neutral">
                                    Edit
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- 4. Area Daftar & Pengaturan Field Formulir -->
            <section class="sa-panel" aria-label="Daftar Field Formulir">
                <div class="sa-panel-header">
                    <div class="sa-section-head">
                        <span class="sa-section-num">02</span>
                        <div>
                            <h2 class="sa-panel-title">Daftar Field Formulir {{ $activeCategoryMeta['label'] }}</h2>
                            <p class="sa-panel-desc">
                                Field inti wajib sistem dilindungi dari penghapusan dan penonaktifan agar proses operasional tetap aman.
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="openCreateFieldModal()" class="sa-btn-primary">
                        <span>+ Tambah Custom Field</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="sa-field-table">
                        <thead>
                            <tr>
                                <th>Urutan</th>
                                <th>Label &amp; Key</th>
                                <th>Tipe Input</th>
                                <th>Section</th>
                                <th>Aturan &amp; Status</th>
                                <th class="is-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: 13px;">
                            @foreach ($fields as $idx => $field)
                                <tr style="background-color: {{ $field->is_active && $field->is_visible ? '#ffffff' : '#FAFAFA' }};">
                                    <td style="padding: 12px 16px; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 5px;">
                                            <span class="sa-order-badge">{{ $field->sort_order }}</span>
                                            <form method="POST" action="{{ route('super-admin.form-builder.fields.reorder', ['category' => $activeSlug]) }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="field_id" value="{{ $field->id }}">
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" {{ $idx === 0 ? 'disabled' : '' }} class="sa-order-btn">▲</button>
                                            </form>
                                            <form method="POST" action="{{ route('super-admin.form-builder.fields.reorder', ['category' => $activeSlug]) }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="field_id" value="{{ $field->id }}">
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" {{ $idx === $fields->count() - 1 ? 'disabled' : '' }} class="sa-order-btn">▼</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <span style="font-weight: 700; color: #0F172A;">{{ $field->label }}</span>
                                            @if ($field->is_core)
                                                <span class="sa-tag sa-tag-core">Inti</span>
                                            @else
                                                <span class="sa-tag sa-tag-custom">Custom</span>
                                            @endif
                                        </div>
                                        <div style="font-size: 11px; color: #64748B; margin-top: 2px;">
                                            Key: <code style="color: #26736B;">{{ $field->field_key }}</code>
                                        </div>
                                        @if (!empty($field->placeholder))
                                            <div style="font-size: 11px; color: #94A3B8;">Placeholder: {{ $field->placeholder }}</div>
                                        @endif
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <span class="sa-tag-type">
                                            {{ $supportedTypes[$field->field_type] ?? $field->field_type }}
                                        </span>
                                        @if (!empty($field->options))
                                            <div style="font-size: 11px; color: #64748B; margin-top: 4px;">
                                                Opsi: {{ implode(', ', $field->options) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 12px 16px; font-size: 12.5px; color: #334155;">
                                        {{ $field->section?->title ?? 'Tanpa Section' }}
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                                            <span class="sa-tag {{ $field->is_required ? 'sa-tag-req' : 'sa-tag-opt' }}">
                                                {{ $field->is_required ? 'Wajib' : 'Opsional' }}
                                            </span>
                                            <span class="sa-status-pill {{ $field->is_active && $field->is_visible ? 'is-active' : 'is-hidden' }}">
                                                {{ $field->is_active && $field->is_visible ? 'Tampil' : 'Disembunyikan' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <button type="button" onclick='openEditFieldModal(@json($field))' class="sa-act-btn sa-act-neutral">
                                                Edit
                                            </button>

                                            @if (!($field->is_core && $field->is_locked_required))
                                                <form method="POST" action="{{ route('super-admin.form-builder.fields.toggle', ['category' => $activeSlug, 'formField' => $field]) }}" style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="sa-act-btn {{ $field->is_active ? 'sa-act-amber' : 'sa-act-emerald' }}">
                                                        {{ $field->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endif

                                            @if (!$field->is_core)
                                                <form method="POST" action="{{ route('super-admin.form-builder.fields.archive', ['category' => $activeSlug, 'formField' => $field]) }}"
                                                    data-sa-confirm="Arsipkan custom field {{ $field->label }}? Field tidak akan tampil pada formulir baru, namun nilai data lama tetap dipertahankan di database."
                                                    data-sa-confirm-title="Arsipkan Custom Field"
                                                    data-sa-confirm-variant="warning"
                                                    data-sa-confirm-ok="Ya, Arsipkan"
                                                    style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="sa-act-btn sa-act-danger">
                                                        Arsipkan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 5. Arsip Custom Field (Soft Deleted) -->
            @if ($archivedFields->isNotEmpty())
                <section class="sa-panel" style="border-color: #FDE68A;" aria-label="Arsip Custom Field">
                    <div class="sa-panel-header" style="background-color: #FFFBEB; border-bottom-color: #FDE68A;">
                        <div class="sa-section-head">
                            <span class="sa-section-num" style="background-color: #D97706; color: #ffffff;">03</span>
                            <div>
                                <h2 class="sa-panel-title" style="color: #92400E;">Arsip Custom Field</h2>
                                <p class="sa-panel-desc" style="color: #78350F;">
                                    Field yang diarsipkan tidak muncul di formulir baru, namun nilai lama yang pernah tersimpan tetap aman di database.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div style="padding: 16px 22px;" class="space-y-2">
                        @foreach ($archivedFields as $arch)
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 14px; border-radius: 10px; background: #F8FAFC; border: 1px solid #E2E8F0;">
                                <div>
                                    <span style="font-size: 13px; font-weight: 700; color: #0F172A;">{{ $arch->label }}</span>
                                    <span style="margin-left: 8px; font-size: 11.5px; color: #64748B;">(<code>{{ $arch->field_key }}</code> &mdash; {{ $arch->field_type }})</span>
                                </div>
                                <form method="POST" action="{{ route('super-admin.form-builder.fields.restore', ['category' => $activeSlug, 'id' => $arch->id]) }}" style="margin: 0;">
                                    @csrf
                                    <button type="submit" class="sa-btn-outline-indigo" style="padding: 6px 12px; font-size: 12px;">
                                        Pulihkan
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

    </main>

    <!-- Modal Tambah / Edit Field (Dilengkapi Live Field Preview Real-Time) -->
    <div id="fieldModal" class="sa-modal-backdrop" onclick="if (event.target === this) closeFieldModal();">
        <div class="sa-modal-card">
            <div class="sa-modal-header">
                <h3 id="fieldModalTitle">Tambah Custom Field</h3>
                <button type="button" onclick="closeFieldModal()" class="sa-modal-close" aria-label="Tutup modal">&times;</button>
            </div>

            <form id="fieldForm" method="POST" action="{{ route('super-admin.form-builder.publikasi.fields.store') }}" style="padding: 20px 22px;">
                @csrf
                <input type="hidden" name="_method" id="fieldFormMethod" value="POST">

                <!-- Real-Time Live Preview Field yang Sedang Diedit -->
                <div class="sa-live-field-preview" aria-live="polite">
                    <div class="sa-live-field-preview-tag">Pratinjau Langsung (Real-Time)</div>
                    <div id="fLivePreviewContainer"></div>
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="fLabel" class="sa-field-label">Label Field <span style="color: #DC2626;">*</span></label>
                    <input type="text" name="label" id="fLabel" required maxlength="120"
                        placeholder="Contoh: Indeks Jurnal (SINTA / Scopus)"
                        oninput="updateLiveFieldPreview()" class="sa-input">
                </div>

                <div id="fKeyWrapper" style="margin-bottom: 12px;">
                    <label for="fKey" class="sa-field-label">Field Key (Opsional, snake_case)</label>
                    <input type="text" name="field_key" id="fKey" maxlength="60"
                        placeholder="Contoh: indeks_jurnal (kosongkan agar dibuat otomatis)" class="sa-input">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label for="fType" class="sa-field-label">Tipe Input <span style="color: #DC2626;">*</span></label>
                        <select name="field_type" id="fType" onchange="toggleOptionsBox(); updateLiveFieldPreview();" class="sa-input">
                            @foreach ($supportedTypes as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fSection" class="sa-field-label">Section</label>
                        <select name="form_section_id" id="fSection" onchange="updateLiveFieldPreview()" class="sa-input">
                            <option value="">-- Tanpa Section --</option>
                            @foreach ($sections as $sec)
                                <option value="{{ $sec->id }}">{{ $sec->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="fOptionsBox" style="display: none; margin-bottom: 12px;">
                    <label for="fOptions" class="sa-field-label">Opsi Pilihan (pisahkan dengan baris baru atau koma) <span style="color: #DC2626;">*</span></label>
                    <textarea name="options_text" id="fOptions" rows="3"
                        placeholder="Scopus Q1&#10;Scopus Q2&#10;SINTA 1&#10;SINTA 2"
                        oninput="updateLiveFieldPreview()" class="sa-input"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label for="fPlaceholder" class="sa-field-label">Placeholder</label>
                        <input type="text" name="placeholder" id="fPlaceholder" maxlength="255"
                            placeholder="Teks petunjuk di dalam input"
                            oninput="updateLiveFieldPreview()" class="sa-input">
                    </div>
                    <div>
                        <label for="fSortOrder" class="sa-field-label">Urutan</label>
                        <input type="number" name="sort_order" id="fSortOrder" min="0" max="999" value="{{ ($fields->max('sort_order') ?? 0) + 1 }}" class="sa-input">
                    </div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label for="fHelpText" class="sa-field-label">Teks Bantuan (Opsional)</label>
                    <input type="text" name="help_text" id="fHelpText" maxlength="255"
                        placeholder="Keterangan singkat di bawah field"
                        oninput="updateLiveFieldPreview()" class="sa-input">
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 18px; padding: 12px 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                    <label class="sa-switch">
                        <input type="hidden" name="is_required" value="0">
                        <input type="checkbox" name="is_required" id="fRequired" value="1" onchange="updateLiveFieldPreview()">
                        <span class="sa-switch-track"></span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #334155;">Wajib Diisi</span>
                    </label>
                    <label class="sa-switch">
                        <input type="hidden" name="is_visible" value="0">
                        <input type="checkbox" name="is_visible" id="fVisible" value="1" checked onchange="updateLiveFieldPreview()">
                        <span class="sa-switch-track"></span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #334155;">Tampilkan di Form</span>
                    </label>
                    <label class="sa-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="fActive" value="1" checked onchange="updateLiveFieldPreview()">
                        <span class="sa-switch-track"></span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #334155;">Aktif</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #E2E8F0;">
                    <button type="button" onclick="closeFieldModal()"
                        style="padding: 9px 16px; border-radius: 9px; border: 1px solid #CBD5E1; background: #ffffff; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">Batal</button>
                    <button type="submit" class="sa-btn-primary">Simpan Field</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah / Edit Section -->
    <div id="sectionModal" class="sa-modal-backdrop" onclick="if (event.target === this) closeSectionModal();">
        <div class="sa-modal-card" style="max-width: 460px;">
            <div class="sa-modal-header">
                <h3 id="sectionModalTitle">Tambah Section</h3>
                <button type="button" onclick="closeSectionModal()" class="sa-modal-close" aria-label="Tutup modal">&times;</button>
            </div>
            <form id="sectionForm" method="POST" action="{{ route('super-admin.form-builder.publikasi.sections.store') }}" style="padding: 20px 22px;">
                @csrf
                <input type="hidden" name="_method" id="sectionFormMethod" value="POST">
                <div style="margin-bottom: 12px;">
                    <label for="sTitle" class="sa-field-label">Judul Section <span style="color: #DC2626;">*</span></label>
                    <input type="text" name="title" id="sTitle" required maxlength="120" class="sa-input">
                </div>
                <div style="margin-bottom: 12px;">
                    <label for="sDesc" class="sa-field-label">Deskripsi</label>
                    <input type="text" name="description" id="sDesc" maxlength="255" class="sa-input">
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                    <div>
                        <label for="sOrder" class="sa-field-label">Urutan</label>
                        <input type="number" name="sort_order" id="sOrder" min="0" max="999" value="{{ ($sections->max('sort_order') ?? 0) + 1 }}"
                            class="sa-input" style="width: 96px;">
                    </div>
                    <label class="sa-switch" style="margin-top: 18px;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="sActive" value="1" checked>
                        <span class="sa-switch-track"></span>
                        <span style="font-size: 13px; font-weight: 600; color: #334155;">Aktif</span>
                    </label>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #E2E8F0;">
                    <button type="button" onclick="closeSectionModal()"
                        style="padding: 9px 15px; border-radius: 9px; border: 1px solid #CBD5E1; background: #ffffff; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">Batal</button>
                    <button type="submit" class="sa-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @php
        $previewSectionsJson = $sections->map(function ($s) {
            return [
                'id' => $s->id,
                'title' => $s->title,
                'description' => $s->description,
                'sort_order' => $s->sort_order,
                'is_active' => (bool) $s->is_active,
            ];
        })->values();

        $previewFieldsJson = $fields->map(function ($f) {
            return [
                'id' => $f->id,
                'form_section_id' => $f->form_section_id,
                'label' => $f->label,
                'field_type' => $f->field_type,
                'placeholder' => $f->placeholder,
                'help_text' => $f->help_text,
                'options' => $f->options ?? [],
                'sort_order' => $f->sort_order,
                'is_required' => (bool) $f->is_required,
                'is_visible' => (bool) $f->is_visible,
                'is_active' => (bool) $f->is_active,
            ];
        })->values();
    @endphp

    <script>
        const optionTypes = @json($optionBasedTypes);
        const activeCategoryLabel = @json($activeCategoryMeta['label']);
        const storeFieldUrl = "{{ route('super-admin.form-builder.fields.store', ['category' => $activeSlug]) }}";
        const updateFieldBaseUrl = "{{ url('/super-admin/form-builder/' . $activeSlug . '/fields') }}";
        const storeSectionUrl = "{{ route('super-admin.form-builder.sections.store', ['category' => $activeSlug]) }}";
        const updateSectionBaseUrl = "{{ url('/super-admin/form-builder/' . $activeSlug . '/sections') }}";

        const initialSectionsData = @json($previewSectionsJson);
        const initialFieldsData = @json($previewFieldsJson);
        let editingFieldId = null;

        function toggleOptionsBox() {
            const t = document.getElementById('fType').value;
            document.getElementById('fOptionsBox').style.display = optionTypes.includes(t) ? 'block' : 'none';
        }

        function buildPreviewFieldElement(fieldObj, isDraft) {
            const wrapper = document.createElement('div');
            if (isDraft) {
                wrapper.className = 'sa-preview-field-draft';
            }

            const labelText = (fieldObj.label || '').trim() || 'Nama Label Field';
            const type = fieldObj.field_type || 'text';
            const placeholder = (fieldObj.placeholder || '').trim();
            const helpText = (fieldObj.help_text || '').trim();
            const isRequired = Boolean(fieldObj.is_required);
            const options = Array.isArray(fieldObj.options) && fieldObj.options.length > 0
                ? fieldObj.options
                : ['Opsi 1', 'Opsi 2'];

            const labelEl = document.createElement('label');
            labelEl.style.cssText = 'display:block;font-size:12px;font-weight:600;color:#1E293B;margin-bottom:5px;';
            labelEl.textContent = labelText + ' ';

            const badge = document.createElement('span');
            if (isRequired) {
                badge.style.color = '#DC2626';
                badge.textContent = '*';
            } else {
                badge.style.cssText = 'font-weight:400;color:#64748B;';
                badge.textContent = '(Opsional)';
            }
            labelEl.appendChild(badge);
            wrapper.appendChild(labelEl);

            if (type === 'textarea') {
                const ta = document.createElement('textarea');
                ta.disabled = true;
                ta.rows = 2;
                ta.placeholder = placeholder || '';
                ta.style.cssText = 'width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:12px;color:#475569;';
                wrapper.appendChild(ta);
            } else if (type === 'select') {
                const sel = document.createElement('select');
                sel.disabled = true;
                sel.style.cssText = 'width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:12px;color:#475569;';
                const defOpt = document.createElement('option');
                defOpt.textContent = placeholder || ('-- Pilih ' + labelText + ' --');
                sel.appendChild(defOpt);
                options.forEach(o => {
                    const optEl = document.createElement('option');
                    optEl.textContent = o;
                    sel.appendChild(optEl);
                });
                wrapper.appendChild(sel);
            } else if (type === 'radio' || type === 'checkbox') {
                const box = document.createElement('div');
                box.style.cssText = 'display:flex;flex-wrap:wrap;gap:10px;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:12px;color:#334155;';
                options.forEach(o => {
                    const itemLabel = document.createElement('label');
                    itemLabel.style.cssText = 'display:inline-flex;align-items:center;gap:5px;';
                    const inp = document.createElement('input');
                    inp.type = type;
                    inp.disabled = true;
                    inp.style.accentColor = '#26736B';
                    const txt = document.createElement('span');
                    txt.textContent = o;
                    itemLabel.appendChild(inp);
                    itemLabel.appendChild(txt);
                    box.appendChild(itemLabel);
                });
                wrapper.appendChild(box);
            } else {
                const inp = document.createElement('input');
                inp.type = ['number', 'date', 'url', 'email'].includes(type) ? type : 'text';
                inp.disabled = true;
                inp.placeholder = placeholder || '';
                inp.style.cssText = 'width:100%;padding:8px 10px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:12px;color:#475569;';
                wrapper.appendChild(inp);
            }

            if (helpText) {
                const helpEl = document.createElement('p');
                helpEl.style.cssText = 'margin:3px 0 0 0;font-size:11px;color:#64748B;';
                helpEl.textContent = helpText;
                wrapper.appendChild(helpEl);
            }

            return wrapper;
        }

        function renderTopFormPreview(draftField) {
            const topContainer = document.getElementById('saTopPreviewContainer');
            if (!topContainer) return;

            let workingFields = initialFieldsData.map(f => Object.assign({}, f));
            if (draftField) {
                if (draftField.id !== null) {
                    const idx = workingFields.findIndex(f => Number(f.id) === Number(draftField.id));
                    if (idx !== -1) {
                        workingFields[idx] = Object.assign({}, workingFields[idx], draftField, { __isDraft: true });
                    }
                } else {
                    workingFields.push(Object.assign({}, draftField, { __isDraft: true }));
                }
            }

            const visibleFields = workingFields
                .filter(f => f.is_active && f.is_visible)
                .sort((a, b) => (Number(a.sort_order) - Number(b.sort_order)) || (Number(a.id || 999999) - Number(b.id || 999999)));

            const activeSections = initialSectionsData
                .filter(s => s.is_active)
                .sort((a, b) => Number(a.sort_order) - Number(b.sort_order));

            const groups = [];
            activeSections.forEach(sec => {
                const secFields = visibleFields.filter(f => Number(f.form_section_id) === Number(sec.id));
                if (secFields.length > 0) {
                    groups.push({ section: sec, fields: secFields });
                }
            });

            const ungrouped = visibleFields.filter(f => !f.form_section_id || !activeSections.some(s => Number(s.id) === Number(f.form_section_id)));
            if (ungrouped.length > 0) {
                groups.push({ section: null, fields: ungrouped });
            }

            topContainer.innerHTML = '';

            groups.forEach(group => {
                const card = document.createElement('div');
                card.style.cssText = 'background:#ffffff;border:1px solid #E2E8F0;border-radius:11px;padding:14px 16px;';

                if (group.section) {
                    const head = document.createElement('div');
                    head.style.cssText = 'margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #F1F5F9;';
                    const h3 = document.createElement('h3');
                    h3.className = 'sa-preview-section-title';
                    h3.textContent = group.section.title;
                    head.appendChild(h3);
                    if (group.section.description) {
                        const p = document.createElement('p');
                        p.style.cssText = 'margin:2px 0 0 0;font-size:11.5px;color:#64748B;';
                        p.textContent = group.section.description;
                        head.appendChild(p);
                    }
                    card.appendChild(head);
                }

                const grid = document.createElement('div');
                grid.className = 'grid grid-cols-1 md:grid-cols-2 gap-4';
                group.fields.forEach(f => {
                    grid.appendChild(buildPreviewFieldElement(f, Boolean(f.__isDraft)));
                });

                card.appendChild(grid);
                topContainer.appendChild(card);
            });
        }

        function updateLiveFieldPreview() {
            const container = document.getElementById('fLivePreviewContainer');
            if (!container) return;

            const rawOptions = (document.getElementById('fOptions').value || '')
                .split(/[\r\n,]+/)
                .map(s => s.trim())
                .filter(Boolean);

            const draftField = {
                id: editingFieldId,
                form_section_id: document.getElementById('fSection').value ? Number(document.getElementById('fSection').value) : null,
                label: document.getElementById('fLabel').value || '',
                field_type: document.getElementById('fType').value || 'text',
                placeholder: document.getElementById('fPlaceholder').value || '',
                help_text: document.getElementById('fHelpText').value || '',
                options: rawOptions,
                sort_order: Number(document.getElementById('fSortOrder').value || 999),
                is_required: document.getElementById('fRequired').checked,
                is_visible: document.getElementById('fVisible').checked,
                is_active: document.getElementById('fActive').checked,
            };

            container.innerHTML = '';
            container.appendChild(buildPreviewFieldElement(draftField, false));
            renderTopFormPreview(draftField);
        }

        function openCreateFieldModal() {
            editingFieldId = null;
            document.getElementById('fieldModalTitle').textContent = 'Tambah Custom Field ' + activeCategoryLabel;
            document.getElementById('fieldForm').action = storeFieldUrl;
            document.getElementById('fieldFormMethod').value = 'POST';
            document.getElementById('fKeyWrapper').style.display = 'block';
            document.getElementById('fLabel').value = '';
            document.getElementById('fKey').value = '';
            document.getElementById('fType').value = 'text';
            document.getElementById('fType').disabled = false;
            document.getElementById('fSection').value = '';
            document.getElementById('fOptions').value = '';
            document.getElementById('fPlaceholder').value = '';
            document.getElementById('fHelpText').value = '';
            document.getElementById('fSortOrder').value = {{ ($fields->max('sort_order') ?? 0) + 1 }};
            document.getElementById('fRequired').checked = false;
            document.getElementById('fVisible').checked = true;
            document.getElementById('fActive').checked = true;
            toggleOptionsBox();
            updateLiveFieldPreview();
            document.getElementById('fieldModal').style.display = 'flex';
        }

        function openEditFieldModal(field) {
            editingFieldId = field.id;
            document.getElementById('fieldModalTitle').textContent = field.is_core ? 'Edit Field Inti: ' + field.label : 'Edit Custom Field: ' + field.label;
            document.getElementById('fieldForm').action = updateFieldBaseUrl + '/' + field.id;
            document.getElementById('fieldFormMethod').value = 'PUT';
            document.getElementById('fKeyWrapper').style.display = 'none';
            document.getElementById('fLabel').value = field.label || '';
            document.getElementById('fType').value = field.field_type || 'text';
            document.getElementById('fSection').value = field.form_section_id ? String(field.form_section_id) : '';
            document.getElementById('fOptions').value = Array.isArray(field.options) ? field.options.join('\n') : '';
            document.getElementById('fPlaceholder').value = field.placeholder || '';
            document.getElementById('fHelpText').value = field.help_text || '';
            document.getElementById('fSortOrder').value = field.sort_order ?? 1;
            document.getElementById('fRequired').checked = Boolean(field.is_required);
            document.getElementById('fVisible').checked = Boolean(field.is_visible);
            document.getElementById('fActive').checked = Boolean(field.is_active);
            toggleOptionsBox();
            updateLiveFieldPreview();
            document.getElementById('fieldModal').style.display = 'flex';
        }

        function closeFieldModal() {
            editingFieldId = null;
            document.getElementById('fieldModal').style.display = 'none';
            renderTopFormPreview(null);
        }

        function openSectionModal() {
            document.getElementById('sectionModalTitle').textContent = 'Tambah Section';
            document.getElementById('sectionForm').action = storeSectionUrl;
            document.getElementById('sectionFormMethod').value = 'POST';
            document.getElementById('sTitle').value = '';
            document.getElementById('sDesc').value = '';
            document.getElementById('sOrder').value = {{ ($sections->max('sort_order') ?? 0) + 1 }};
            document.getElementById('sActive').checked = true;
            document.getElementById('sectionModal').style.display = 'flex';
        }

        function openEditSectionModal(sec) {
            document.getElementById('sectionModalTitle').textContent = 'Edit Section';
            document.getElementById('sectionForm').action = updateSectionBaseUrl + '/' + sec.id;
            document.getElementById('sectionFormMethod').value = 'PUT';
            document.getElementById('sTitle').value = sec.title || '';
            document.getElementById('sDesc').value = sec.description || '';
            document.getElementById('sOrder').value = sec.sort_order ?? 1;
            document.getElementById('sActive').checked = Boolean(sec.is_active);
            document.getElementById('sectionModal').style.display = 'flex';
        }

        function closeSectionModal() {
            document.getElementById('sectionModal').style.display = 'none';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            const fm = document.getElementById('fieldModal');
            const sm = document.getElementById('sectionModal');
            if (fm && fm.style.display === 'flex') closeFieldModal();
            if (sm && sm.style.display === 'flex') closeSectionModal();
        });
    </script>

</body>
</html>
