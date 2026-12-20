<x-header :with-chart="true"></x-header>

<style>
    [x-cloak] {
        display: none !important;
    }

    /* Scrollbar rapi untuk modal */
    #detailGrafikScrollAreaDashboard::-webkit-scrollbar,
    #pilihKategoriScrollArea::-webkit-scrollbar {
        width: 6px;
    }

    #detailGrafikScrollAreaDashboard::-webkit-scrollbar-track,
    #pilihKategoriScrollArea::-webkit-scrollbar-track {
        background: transparent;
    }

    #detailGrafikScrollAreaDashboard::-webkit-scrollbar-thumb,
    #pilihKategoriScrollArea::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 9999px;
    }

    #detailGrafikScrollAreaDashboard::-webkit-scrollbar-thumb:hover,
    #pilihKategoriScrollArea::-webkit-scrollbar-thumb:hover {
        background-color: #94a3b8;
    }

    /* Grid responsif untuk kartu rekognisi disetujui (tanpa scroll horizontal) */
    .dashboard-stat-grid {
        display: grid;
        gap: 1rem;
        grid-template-columns: repeat(1, minmax(0, 1fr));
    }

    @media (min-width: 640px) {
        .dashboard-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-stat-grid.cols-1 {
            grid-template-columns: minmax(0, 340px);
        }
    }

    @media (min-width: 1024px) {
        .dashboard-stat-grid.cols-1 {
            grid-template-columns: minmax(0, 340px);
        }

        .dashboard-stat-grid.cols-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-stat-grid.cols-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .dashboard-stat-grid.cols-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .dashboard-stat-grid.cols-5 {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }
    }

    .stat-card-item {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 158px;
        background: #ffffff;
        border: 1px solid #e5eff0;
        border-radius: 1rem;
        padding: 1.25rem;
        box-shadow: 0 4px 14px -2px rgba(0, 106, 113, 0.07), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        overflow: hidden;
    }

    .stat-card-item:hover {
        transform: translateY(-3px);
        border-color: #48A6A7;
        box-shadow: 0 14px 26px -8px rgba(0, 106, 113, 0.16), 0 4px 10px -4px rgba(15, 23, 42, 0.06);
    }

    .stat-card-accent {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        opacity: 0.9;
    }

    .stat-card-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #E0F4F5;
        color: #006A71;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .stat-card-item:hover .stat-card-icon {
        background-color: #006A71;
        color: #ffffff;
    }

    /* Grafik panel: 70% normal, 100% saat kartu Pengajuan Ditolak disembunyikan */
    .grafik-panel-wrap {
        width: 100%;
        transition: width 0.25s ease;
    }

    @media (min-width: 1024px) {
        .grafik-panel-wrap {
            width: 70%;
        }

        .grafik-panel-wrap.grafik-panel-full {
            width: 100%;
        }
    }

    /* Expanded Grafik Rekognisi Popup (Landscape) */
    .grafik-expand-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        padding: 0;
        color: #006A71;
        background-color: #E0F4F5;
        border: 1px solid rgba(0, 106, 113, 0.3);
        border-radius: 10px;
        cursor: pointer;
        transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
    }

    .grafik-expand-btn:hover {
        background-color: #9ACBD0;
        color: #004f55;
        border-color: rgba(0, 106, 113, 0.45);
    }

    .grafik-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background-color: rgba(15, 23, 42, 0.52);
        backdrop-filter: blur(3px);
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .grafik-modal-overlay.hidden {
        display: none !important;
    }

    .grafik-modal-overlay.is-open {
        opacity: 1;
    }

    .grafik-modal-dialog {
        width: min(90vw, 1240px);
        height: min(86vh, 840px);
        max-width: 92vw;
        max-height: 88vh;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transform: scale(0.98);
        transition: transform 0.2s ease;
    }

    .grafik-modal-overlay.is-open .grafik-modal-dialog {
        transform: scale(1);
    }

    .grafik-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 20px 24px 24px 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .grafik-expanded-chart-box {
        position: relative;
        width: 100%;
        height: clamp(270px, 43vh, 430px);
        flex-shrink: 0;
        background-color: #ffffff;
        border: 1px solid #e5eff0;
        border-radius: 16px;
        padding: 16px 18px;
    }

    .grafik-period-bar {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 14px 16px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }

    .grafik-period-controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }

    .grafik-period-field {
        display: inline-flex;
        align-items: center;
        flex: 1 1 200px;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        overflow: hidden;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .grafik-period-field:focus-within {
        border-color: #006A71;
        box-shadow: 0 0 0 3px rgba(0, 106, 113, 0.14);
    }

    .grafik-period-field.is-invalid {
        border-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
    }

    .grafik-period-label {
        padding: 9px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        background-color: #f1f5f9;
        border-right: 1px solid #e2e8f0;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .grafik-period-input {
        width: 100%;
        min-width: 72px;
        padding: 8px 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
        background-color: transparent;
        border: none;
        outline: none;
    }

    .grafik-period-apply-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 600;
        color: #ffffff;
        background-color: #006A71;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }

    .grafik-period-apply-btn:hover {
        background-color: #004f55;
    }

    .grafik-period-wrap {
        flex-shrink: 0;
    }

    .grafik-collapsible-card {
        flex-shrink: 0;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background-color: #ffffff;
        overflow: hidden;
    }

    .grafik-collapsible-trigger {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 16px;
        background-color: #ffffff;
        border: none;
        cursor: pointer;
        text-align: left;
        transition: background-color 0.15s ease;
    }

    .grafik-collapsible-trigger:hover {
        background-color: #f8fafc;
    }

    .grafik-collapsible-chevron {
        width: 18px;
        height: 18px;
        color: #006A71;
        flex-shrink: 0;
        transition: transform 0.22s ease;
    }

    .grafik-collapsible-trigger[aria-expanded="true"] .grafik-collapsible-chevron {
        transform: rotate(90deg);
    }

    .grafik-collapsible-content {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 0.24s ease;
    }

    .grafik-collapsible-content.is-open {
        grid-template-rows: 1fr;
    }

    .grafik-collapsible-inner {
        overflow: hidden;
    }

    .grafik-legend-columns {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 14px;
        padding: 4px 16px 16px 16px;
    }

    .grafik-legend-col {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .grafik-legend-item {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 14px;
        background-color: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 11px;
        cursor: pointer;
        text-align: left;
        transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
    }

    .grafik-legend-item:hover {
        background-color: #f1f5f9;
        border-color: #dbe4ee;
    }

    .grafik-legend-item.is-hidden {
        opacity: 0.65;
        background-color: #fafafa;
    }

    @media (max-width: 768px) {
        .grafik-modal-overlay {
            padding: 10px;
        }

        .grafik-modal-dialog {
            width: 95vw;
            height: 90vh;
            max-width: 95vw;
            max-height: 90vh;
            border-radius: 16px;
        }

        .grafik-modal-body {
            padding: 14px 14px 18px 14px;
        }

        .grafik-expanded-chart-box {
            height: clamp(230px, 38vh, 320px);
            padding: 12px;
        }

        .grafik-legend-columns {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .grafik-modal-overlay,
        .grafik-modal-dialog,
        .grafik-collapsible-chevron,
        .grafik-collapsible-content,
        .grafik-expand-btn,
        .grafik-legend-item {
            transition: none !important;
        }
    }

    /* Header Ringkasan Rekognisi Disetujui */
    .ringkasan-header-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .badge-kategori-count {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
        border-radius: 9999px;
        background-color: #E0F4F5;
        color: #006A71;
        border: 1px solid rgba(0, 106, 113, 0.25);
    }

    /* Tombol Pilih Kategori & Navigasi Panah (< >) */
    .ringkasan-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .card-pager-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background-color: #ffffff;
        border: 1px solid rgba(0, 106, 113, 0.3);
        border-radius: 0.75rem;
        padding: 3px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }

    .btn-card-arrow {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 0.5rem;
        color: #006A71;
        background-color: transparent;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-card-arrow:hover:not(:disabled) {
        background-color: #E0F4F5;
        color: #004f55;
    }

    .btn-card-arrow:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }

    .card-page-indicator {
        font-size: 11px;
        font-weight: 700;
        color: #006A71;
        padding: 0 4px;
        min-width: 30px;
        text-align: center;
        user-select: none;
    }

    .btn-pilih-kategori {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 0.9rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #006A71;
        background-color: #ffffff;
        border: 1px solid rgba(0, 106, 113, 0.3);
        border-radius: 0.75rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-pilih-kategori:hover {
        background-color: #E0F4F5;
        border-color: #006A71;
    }

    /* Tombol Hide (Logo Mata) di kanan atas kartu Pengajuan Ditolak */
    .btn-hide-ditolak {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 0.625rem;
        color: #64748b;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-hide-ditolak:hover {
        color: #006A71;
        background-color: #E0F4F5;
        border-color: rgba(0, 106, 113, 0.35);
    }

    /* Tombol Tampilkan Kembali Pengajuan Ditolak (Logo Mata Terbuka) */
    .btn-show-ditolak {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.375rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #9A3412;
        background-color: #FFF7ED;
        border: 1px solid #FDBA74;
        border-radius: 0.5rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-show-ditolak:hover {
        background-color: #FFEDD5;
        border-color: #F4A261;
    }
</style>

@php
    $uiConfig = $uiConfig ?? \App\Services\UiSettingService::getDashboardConfig();
    $dynamicCategoryCards = is_array($dynamicCategoryCards ?? null) ? $dynamicCategoryCards : [];
    $jsDynamicCardKeys = array_values(array_map(fn(array $c) => (string) $c['key'], $dynamicCategoryCards));
    $jsDefaultCardKeys = array_values(array_unique(array_merge(
        $uiConfig['default_selected_cards'] ?? ['rekognisi', 'publikasi', 'hki', 'penelitian', 'pengabdian'],
        $jsDynamicCardKeys
    )));
    $jsAllCardKeys = array_values(array_unique(array_merge(
        $uiConfig['enabled_cards'] ?? array_keys(\App\Services\UiSettingService::availableDashboardCards()),
        $jsDynamicCardKeys
    )));
    $jsAllowUserCardCustomization = (bool) ($uiConfig['allow_user_card_customization'] ?? true);
    $jsShowRejectedWidget = (bool) ($uiConfig['show_rejected_widget'] ?? true);
    $jsShowLevelWidget = (bool) ($uiConfig['show_level_percentage_widget'] ?? true);
    $jsCardsPerPage = (int) ($uiConfig['cards_per_page'] ?? 5);
    $jsDefaultHideRejected = (bool) ($uiConfig['default_hide_rejected'] ?? false);
    $jsIsDosenWithLevelStats = Auth::user()->role === 'dosen' && !empty($rekognisiLevelStats);
@endphp

<script>
    function dashboardWidgets() {
        const userId = @json(Auth::id());
        const storageCardsKey = `dashboard_selected_cards_${userId}`;
        const storageSeenDynamicKey = `dashboard_seen_dynamic_cards_${userId}`;
        const storageHideDitolakKey = `dashboard_hide_ditolak_${userId}`;
        const allowUserCardCustomization = @json($jsAllowUserCardCustomization);
        const showRejectedWidget = @json($jsShowRejectedWidget);
        const showLevelWidget = @json($jsShowLevelWidget);
        const configuredCardsPerPage = @json($jsCardsPerPage);
        const defaultCardKeys = @json($jsDefaultCardKeys);
        const allCardKeys = @json($jsAllCardKeys);
        const dynamicCardKeys = @json($jsDynamicCardKeys);

        let savedCards = null;
        if (allowUserCardCustomization) {
            try {
                const raw = localStorage.getItem(storageCardsKey);
                if (raw !== null) {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) {
                        savedCards = parsed.filter((key) => allCardKeys.includes(key));

                        // Kompatibilitas preferensi lama: sertakan kategori Dynamic baru yang belum pernah dilihat user
                        // tanpa mereset atau mengubah pilihan kartu Legacy/Dynamic sebelumnya
                        if (dynamicCardKeys.length > 0) {
                            let seenDynamic = [];
                            try {
                                const rawSeen = localStorage.getItem(storageSeenDynamicKey);
                                const parsedSeen = rawSeen !== null ? JSON.parse(rawSeen) : [];
                                if (Array.isArray(parsedSeen)) {
                                    seenDynamic = parsedSeen;
                                }
                            } catch (e) {
                                seenDynamic = [];
                            }

                            const unseenDynamic = dynamicCardKeys.filter((k) => !seenDynamic.includes(k));
                            if (unseenDynamic.length > 0) {
                                unseenDynamic.forEach((k) => {
                                    if (!savedCards.includes(k)) {
                                        savedCards.push(k);
                                    }
                                });
                                const nextSeen = Array.from(new Set([...seenDynamic, ...dynamicCardKeys]));
                                try {
                                    localStorage.setItem(storageCardsKey, JSON.stringify(savedCards));
                                    localStorage.setItem(storageSeenDynamicKey, JSON.stringify(nextSeen));
                                } catch (e) { }
                            }
                        }
                    }
                } else if (dynamicCardKeys.length > 0) {
                    try {
                        localStorage.setItem(storageSeenDynamicKey, JSON.stringify(dynamicCardKeys));
                    } catch (e) { }
                }
            } catch (e) {
                savedCards = null;
            }
        }

        const defaultHideDitolak = !showRejectedWidget
            || @json($jsDefaultHideRejected)
            || (@json($jsIsDosenWithLevelStats) && showLevelWidget);

        let savedHideDitolak = defaultHideDitolak;
        if (showRejectedWidget) {
            try {
                const rawHideDitolak = localStorage.getItem(storageHideDitolakKey);
                if (rawHideDitolak !== null) {
                    savedHideDitolak = rawHideDitolak === 'true';
                }
            } catch (e) {
                savedHideDitolak = defaultHideDitolak;
            }
        }

        return {
            selectedCards: savedCards !== null ? savedCards : [...defaultCardKeys],
            allCardKeys,
            defaultCardKeys,
            cardsPerPage: Math.max(1, Math.min(10, configuredCardsPerPage || 5)),
            cardPage: 0,
            modalKategoriOpen: false,
            hideDitolakCard: savedHideDitolak,
            ditolakPage: 0,

            isCardSelected(key) {
                return this.selectedCards.includes(key);
            },

            orderedSelectedCards() {
                return this.allCardKeys.filter((k) => this.selectedCards.includes(k));
            },

            totalCardPages() {
                return Math.max(1, Math.ceil(this.orderedSelectedCards().length / this.cardsPerPage));
            },

            isCardVisible(key) {
                const ordered = this.orderedSelectedCards();
                const idx = ordered.indexOf(key);
                if (idx === -1) return false;
                const start = this.cardPage * this.cardsPerPage;
                return idx >= start && idx < start + this.cardsPerPage;
            },

            prevCardPage() {
                if (this.cardPage > 0) {
                    this.cardPage--;
                }
            },

            nextCardPage() {
                if (this.cardPage < this.totalCardPages() - 1) {
                    this.cardPage++;
                }
            },

            clampCardPage() {
                const maxPage = Math.max(0, this.totalCardPages() - 1);
                if (this.cardPage > maxPage) {
                    this.cardPage = maxPage;
                }
            },

            toggleCard(key) {
                if (this.isCardSelected(key)) {
                    this.selectedCards = this.selectedCards.filter((k) => k !== key);
                } else {
                    this.selectedCards = [...this.selectedCards, key];
                }
                this.clampCardPage();
                this.saveCards();
            },

            selectAllCards() {
                this.selectedCards = [...this.allCardKeys];
                this.cardPage = 0;
                this.saveCards();
            },

            resetDefaultCards() {
                this.selectedCards = [...this.defaultCardKeys];
                this.cardPage = 0;
                this.saveCards();
            },

            clearAllCards() {
                this.selectedCards = [];
                this.cardPage = 0;
                this.saveCards();
            },

            saveCards() {
                try {
                    localStorage.setItem(storageCardsKey, JSON.stringify(this.selectedCards));
                } catch (e) { }
            },

            gridColsClass() {
                const count = this.selectedCards.length;
                if (count <= 1) return 'cols-1';
                if (count === 2) return 'cols-2';
                if (count === 3) return 'cols-3';
                if (count === 4) return 'cols-4';
                return 'cols-5';
            },

            toggleDitolakCard() {
                this.hideDitolakCard = !this.hideDitolakCard;
                try {
                    localStorage.setItem(storageHideDitolakKey, String(this.hideDitolakCard));
                } catch (e) { }
                this.$nextTick(() => {
                    setTimeout(() => {
                        if (window.rekognisiBarChart) {
                            window.rekognisiBarChart.resize();
                        }
                        if (this.hideDitolakCard && typeof window.initOrUpdateRekognisiLevelChart === 'function') {
                            window.initOrUpdateRekognisiLevelChart();
                        }
                        if (!this.hideDitolakCard && typeof window.initOrUpdateRekognisiLevelDetailChart === 'function') {
                            window.initOrUpdateRekognisiLevelDetailChart();
                        }
                    }, 180);
                });
            },
        };
    }

    function deleteDataDosen(user_id) {
        $.ajax({
            type: "DELETE",
            url: `/delete-dosen/${user_id}`,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function (response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data dosen berhasil dihapus!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.reload();
                    }
                });
            },
            error: function (xhr) {
                Swal.fire({
                    title: "Delete Failed",
                    text: xhr.responseText,
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }
</script>

@php
    $approvedCards = [
        [
            'key' => 'rekognisi',
            'label' => 'Rekognisi Dosen',
            'full_label' => 'Rekognisi Dosen Disetujui',
            'count' => $totalRekognisiAktif,
            'href' => '/rekognisi-dosen',
            'color' => '#6C5B7B',
        ],
        [
            'key' => 'publikasi',
            'label' => 'Publikasi Dosen',
            'full_label' => 'Publikasi Dosen Disetujui',
            'count' => $totalPublikasiAktif,
            'href' => '/publikasi-dosen',
            'color' => '#2A9D8F',
        ],
        [
            'key' => 'hki',
            'label' => 'HKI Dosen',
            'full_label' => 'HKI Dosen Disetujui',
            'count' => $totalHkiAktif,
            'href' => '/hki-dosen',
            'color' => '#E76F51',
        ],
        [
            'key' => 'penelitian',
            'label' => 'Penelitian Dosen',
            'full_label' => 'Penelitian Dosen Disetujui',
            'count' => $totalPenelitianiAktif,
            'href' => '/penelitian-dosen',
            'color' => '#D9A441',
        ],
        [
            'key' => 'pengabdian',
            'label' => 'Pengabdian Dosen',
            'full_label' => 'Pengabdian Dosen Disetujui',
            'count' => $totalPengabdianAktif,
            'href' => '/pengabdian-dosen',
            'color' => '#5F9AB8',
        ],
        [
            'key' => 'rekognisi_lainnya',
            'label' => 'Rekognisi Lainnya',
            'full_label' => 'Rekognisi Lainnya Disetujui',
            'count' => $totalRekognisiLainnyaAktif,
            'href' => '/rekognisi-lainnya',
            'color' => '#9D4EDD',
        ],
        [
            'key' => 'visiting_lecture',
            'label' => 'Visiting Lecture',
            'full_label' => 'Visiting Lecture Disetujui',
            'count' => $totalVisitingLectureAktif,
            'href' => '/visiting-lecture',
            'color' => '#0284C7',
        ],
        [
            'key' => 'penghargaan',
            'label' => 'Penghargaan Dosen',
            'full_label' => 'Penghargaan Dosen Disetujui',
            'count' => $totalPenghargaanAktif,
            'href' => '/penghargaan',
            'color' => '#F59E0B',
        ],
        [
            'key' => 'sertifikasi',
            'label' => 'Sertifikasi Dosen',
            'full_label' => 'Sertifikasi Dosen Disetujui',
            'count' => $totalSertifikasiAktif,
            'href' => '/sertifikasi',
            'color' => '#10B981',
        ],
        [
            'key' => 'anggota_profesi',
            'label' => 'Anggota Profesi',
            'full_label' => 'Anggota Profesi Disetujui',
            'count' => $totalAnggotaProfesiAktif,
            'href' => '/anggota-profesi',
            'color' => '#006A71',
        ],
    ];

    $uiConfig = $uiConfig ?? \App\Services\UiSettingService::getDashboardConfig();
    $enabledCardKeys = $uiConfig['enabled_cards'] ?? array_column($approvedCards, 'key');
    $approvedCardsByKey = [];
    foreach ($approvedCards as $itemCard) {
        $approvedCardsByKey[$itemCard['key']] = $itemCard;
    }
    $approvedCards = [];
    foreach ($enabledCardKeys as $cardKey) {
        if (isset($approvedCardsByKey[$cardKey])) {
            $approvedCards[] = $approvedCardsByKey[$cardKey];
        }
    }
    foreach ($dynamicCategoryCards as $dynCard) {
        $approvedCards[] = $dynCard;
    }

    $rejectedCategoryItems = [
        [
            'key' => 'rekognisi',
            'label' => 'Rekognisi',
            'count' => (int) $totalRekognisiDitolak,
            'percent' => (float) $persenRekognisiDitolak,
            'href' => '/rekognisi-dosen',
            'is_dynamic' => false,
        ],
        [
            'key' => 'publikasi',
            'label' => 'Publikasi',
            'count' => (int) $totalPublikasiDitolak,
            'percent' => (float) $persenPublikasiDitolak,
            'href' => '/publikasi',
            'is_dynamic' => false,
        ],
        [
            'key' => 'hki',
            'label' => 'Hak Kekayaan Intelektual',
            'count' => (int) $totalHkiDitolak,
            'percent' => (float) $persenHkiDitolak,
            'href' => '/hki',
            'is_dynamic' => false,
        ],
        [
            'key' => 'penelitian',
            'label' => 'Penelitian',
            'count' => (int) $totalPenelitianDitolak,
            'percent' => (float) $persenPenelitianDitolak,
            'href' => '/penelitian',
            'is_dynamic' => false,
        ],
        [
            'key' => 'pengabdian',
            'label' => 'Pengabdian',
            'count' => (int) $totalPengabdianDitolak,
            'percent' => (float) $persenPengabdianDitolak,
            'href' => '/pengabdian',
            'is_dynamic' => false,
        ],
        [
            'key' => 'rekognisi_lainnya',
            'label' => 'Rekognisi Lainnya',
            'count' => (int) $totalRekognisiLainnyaDitolak,
            'percent' => (float) $persenRekognisiLainnyaDitolak,
            'href' => '/rekognisi-lainnya',
            'is_dynamic' => false,
        ],
        [
            'key' => 'visiting_lecture',
            'label' => 'Visiting Lecture',
            'count' => (int) $totalVisitingLectureDitolak,
            'percent' => (float) $persenVisitingLectureDitolak,
            'href' => '/visiting-lecture',
            'is_dynamic' => false,
        ],
        [
            'key' => 'penghargaan',
            'label' => 'Penghargaan',
            'count' => (int) $totalPenghargaanDitolak,
            'percent' => (float) $persenPenghargaanDitolak,
            'href' => '/penghargaan',
            'is_dynamic' => false,
        ],
        [
            'key' => 'sertifikasi',
            'label' => 'Sertifikasi',
            'count' => (int) $totalSertifikasiDitolak,
            'percent' => (float) $persenSertifikasiDitolak,
            'href' => '/sertifikasi',
            'is_dynamic' => false,
        ],
        [
            'key' => 'anggota_profesi',
            'label' => 'Anggota Profesi',
            'count' => (int) $totalAnggotaProfesiDitolak,
            'percent' => (float) $persenAnggotaProfesiDitolak,
            'href' => '/anggota-profesi',
            'is_dynamic' => false,
        ],
    ];

    foreach ($dynamicCategoryCards as $dynCard) {
        $rejectedCategoryItems[] = [
            'key' => (string) $dynCard['key'],
            'label' => (string) $dynCard['label'],
            'count' => (int) ($dynCard['rejected_count'] ?? 0),
            'percent' => (float) ($dynCard['rejected_percent'] ?? 0),
            'href' => (string) ($dynCard['href'] ?? ''),
            'is_dynamic' => true,
        ];
    }

    $rejectedPages = array_chunk($rejectedCategoryItems, 5);
    $rejectedTotalItems = count($rejectedCategoryItems);
    $rejectedTotalPages = max(1, count($rejectedPages));
    $totalSemuaDitolak = array_sum(array_column($rejectedCategoryItems, 'count'));
@endphp

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <style>
        @media (min-width: 768px) {
            .dashboard-home-main.has-cs-dock {
                padding-right: 104px !important;
                padding-bottom: 104px !important;
            }
        }
        @media (max-width: 767.98px) {
            .dashboard-home-main.has-cs-dock {
                padding-bottom: 112px !important;
            }
        }
    </style>

    @php
        $hasFloatingCsDock = Auth::check() && \App\Services\FeedbackReportService::canSubmit(Auth::user());
    @endphp

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="dashboard-home-main {{ $hasFloatingCsDock ? 'has-cs-dock' : '' }} transition-all duration-300 p-8 bg-gray-100 min-h-screen" x-data="dashboardWidgets()">

        <x-navbar :title="$uiConfig['page_title']" :description="$uiConfig['page_description']" />

        @if (!empty($uiConfig['show_announcement']) && trim((string) ($uiConfig['announcement_text'] ?? '')) !== '')
            <div id="dashboardAnnouncementBanner"
                style="margin-top: 12px; margin-bottom: 16px; padding: 14px 18px; border-radius: 14px; background-color: #E6F4F4; border: 1px solid #48A6A7; color: #005359; font-size: 13px; display: flex; align-items: flex-start; gap: 10px;">
                <svg style="width: 18px; height: 18px; flex-shrink: 0; margin-top: 1px;" fill="none" stroke="currentColor"
                    stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                </svg>
                <span><strong>Pengumuman:</strong> {{ $uiConfig['announcement_text'] }}</span>
            </div>
        @endif

        <!-- Bagian Kartu Ringkasan Rekognisi Disetujui (Dapat Dipilih Tanpa Scroll Horizontal) -->
        @if (!empty($uiConfig['show_stat_cards']) && count($approvedCards) > 0)
            <section id="sectionRekognisiDisetujui" class="mt-4 mb-6">
                <div x-show="selectedCards.length > 0" x-cloak
                    class="flex flex-wrap items-center justify-end gap-3 mb-4 w-full">
                    <div class="ringkasan-header-actions ml-auto">
                        <span class="badge-kategori-count"
                            x-text="`${selectedCards.length} dari ${allCardKeys.length} kategori`">
                            5 dari 10 kategori
                        </span>

                        <!-- Tombol Panah Kiri Kanan (< >) saat kategori terpilih > 5 -->
                        <div id="cardPagerControls" class="card-pager-group" x-show="selectedCards.length > cardsPerPage"
                            x-cloak>
                            <button type="button" id="btnPrevCardPage" @click="prevCardPage()" :disabled="cardPage === 0"
                                title="Sebelumnya" aria-label="Halaman kategori sebelumnya" class="btn-card-arrow">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                            <span class="card-page-indicator" x-text="`${cardPage + 1}/${totalCardPages()}`">1/2</span>
                            <button type="button" id="btnNextCardPage" @click="nextCardPage()"
                                :disabled="cardPage >= totalCardPages() - 1" title="Berikutnya"
                                aria-label="Halaman kategori berikutnya" class="btn-card-arrow">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>

                        @if (!empty($uiConfig['allow_user_card_customization']))
                            <button type="button" id="btnPilihKategoriCard" @click="modalKategoriOpen = true"
                                class="btn-pilih-kategori">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                <span>Pilih Kategori</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Grid Kartu Terpilih (Maksimal 4 kartu per halaman) -->
                <div id="cardsContainer" class="dashboard-stat-grid" :class="gridColsClass()"
                    x-show="selectedCards.length > 0">
                    @foreach ($approvedCards as $card)
                        <a href="{{ $card['href'] }}" x-show="isCardVisible('{{ $card['key'] }}')" x-cloak
                            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100" class="stat-card-item group">
                            @if (!empty($card['is_dynamic']))
                                <div class="stat-card-accent" style="background-color: {{ $card['color'] }};"></div>
                            @endif

                            <div class="flex items-start justify-between gap-2">
                                <div class="stat-card-icon">
                                    @if ($card['key'] === 'rekognisi')
                                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                            fill="currentColor" viewBox="0 0 24 24">
                                            <path
                                                d="M6 16v-3h.375a.626.626 0 0 1 .625.626v1.749a.626.626 0 0 1-.626.625H6Zm6-2.5a.5.5 0 1 1 1 0v2a.5.5 0 0 1-1 0v-2Z" />
                                            <path fill-rule="evenodd"
                                                d="M11 7V2h7a2 2 0 0 1 2 2v5h1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-1a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2H3a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1h6a2 2 0 0 0 2-2Zm7.683 6.006 1.335-.024-.037-2-1.327.024a2.647 2.647 0 0 0-2.636 2.647v1.706a2.647 2.647 0 0 0 2.647 2.647H20v-2h-1.335a.647.647 0 0 1-.647-.647v-1.706a.647.647 0 0 1 .647-.647h.018ZM5 11a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1h1.376A2.626 2.626 0 0 0 9 15.375v-1.75A2.626 2.626 0 0 0 6.375 11H5Zm7.5 0a2.5 2.5 0 0 0-2.5 2.5v2a2.5 2.5 0 0 0 5 0v-2a2.5 2.5 0 0 0-2.5-2.5Z"
                                                clip-rule="evenodd" />
                                            <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z" />
                                        </svg>
                                    @elseif ($card['key'] === 'publikasi')
                                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                            fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z" />
                                            <path fill-rule="evenodd"
                                                d="M11 7V2h7a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9h5a2 2 0 0 0 2-2Zm4.707 5.707a1 1 0 0 0-1.414-1.414L11 14.586l-1.293-1.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    @elseif ($card['key'] === 'hki')
                                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                            fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd"
                                                d="M4 4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H4Zm10 5a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm0 3a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm0 3a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm-8-5a3 3 0 1 1 6 0 3 3 0 0 1-6 0Zm1.942 4a3 3 0 0 0-2.847 2.051l-.044.133-.004.012c-.042.126-.055.167-.042.195.006.013.02.023.038.039.032.025.08.064.146.155A1 1 0 0 0 6 17h6a1 1 0 0 0 .811-.415.713.713 0 0 1 .146-.155c.019-.016.031-.026.038-.04.014-.027 0-.068-.042-.194l-.004-.012-.044-.133A3 3 0 0 0 10.059 14H7.942Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    @elseif ($card['key'] === 'penelitian')
                                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                            fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd"
                                                d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Zm2 0V2h7a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9h5a2 2 0 0 0 2-2Zm.5 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5c.47 0 .917-.092 1.326-.26l1.967 1.967a1 1 0 0 0 1.414-1.414l-1.817-1.818A3.5 3.5 0 1 0 11.5 17Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    @elseif ($card['key'] === 'pengabdian')
                                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                            fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd"
                                                d="M6 2a2 2 0 0 0-2 2v15a3 3 0 0 0 3 3h12a1 1 0 1 0 0-2h-2v-2h2a1 1 0 0 0 1-1V4a2 2 0 0 0-2-2h-8v16h5v2H7a1 1 0 1 1 0-2h1V2H6Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    @elseif ($card['key'] === 'rekognisi_lainnya')
                                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                            fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd"
                                                d="M9 2.221V7H4.221a2 2 0 0 1 .365-.5L8.5 2.586A2 2 0 0 1 9 2.22ZM11 2v5a2 2 0 0 1-2 2H4v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2h-7ZM8 16a1 1 0 0 1 1-1h6a1 1 0 1 1 0 2H9a1 1 0 0 1-1-1Zm1-5a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2H9Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    @elseif ($card['key'] === 'visiting_lecture')
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd"
                                                d="M10 4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-3v2h1.5a.75.75 0 0 1 0 1.5h-5a.75.75 0 0 1 0-1.5H16v-2h-4a2 2 0 0 1-2-2V4zm2 .5a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-7z"
                                                clip-rule="evenodd" />
                                            <circle cx="5" cy="7" r="2.5" />
                                            <path d="M0 16.5C0 14.015 2.239 12 5 12s5 2.015 5 4.5V18H0v-1.5z" />
                                        </svg>
                                    @elseif ($card['key'] === 'penghargaan')
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path
                                                d="M12 2a6 6 0 0 0-6 6c0 1.92.9 3.63 2.31 4.73L6.2 19.86a.75.75 0 0 0 1.05.97L12 18.2l4.75 2.63a.75.75 0 0 0 1.05-.97l-2.11-7.13A5.99 5.99 0 0 0 18 8a6 6 0 0 0-6-6zm0 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z" />
                                        </svg>
                                    @elseif ($card['key'] === 'sertifikasi')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <circle cx="10" cy="8" r="4" />
                                            <path d="M4 20c0-3.3 2.7-6 6-6 1.1 0 2.2.3 3 .8" />
                                            <circle cx="17.5" cy="17.5" r="3.5" />
                                            <path d="m16 17.5 1 1 2-2" />
                                        </svg>
                                    @elseif ($card['key'] === 'anggota_profesi')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                            <path d="M12 3l8 4.5-8 4.5L4 7.5 12 3z" />
                                            <path d="M4 12l8 4.5 8-4.5" />
                                            <path d="M4 16.5L12 21l8-4.5" />
                                        </svg>
                                    @endif
                                </div>

                                <span
                                    class="inline-flex items-center gap-1 text-xs font-medium text-[#006A71] opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                    <span>Lihat</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </div>

                            <div class="mt-4">
                                <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $card['count'] }}</h3>
                                <p class="text-sm font-medium text-gray-700 leading-snug">{{ $card['full_label'] }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Kondisi Jika Tidak Ada Kategori Dipilih -->
                <div x-show="selectedCards.length === 0" x-cloak
                    class="bg-white rounded-2xl border border-dashed border-gray-300 p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3 text-center sm:text-left">
                        <div class="w-10 h-10 bg-[#E0F4F5] text-[#006A71] flex items-center justify-center shrink-0"
                            style="border-radius: 12px;">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Belum ada kategori rekognisi yang ditampilkan</p>
                            <p class="text-xs text-gray-500">Pilih jenis rekognisi yang ingin Anda pantau pada dashboard.
                            </p>
                        </div>
                    </div>
                    @if (!empty($uiConfig['allow_user_card_customization']))
                        <button type="button" @click="modalKategoriOpen = true" class="btn-pilih-kategori shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Pilih Kategori</span>
                        </button>
                    @endif
                </div>
            </section>
        @endif

        @php
            $showChartPanel = !empty($uiConfig['show_chart']);
            $showRejectedPanel = !empty($uiConfig['show_rejected_widget']);
            $hasPersentaseLevelPanel = Auth::user()->role === 'dosen' && !empty($rekognisiLevelStats) && !empty($uiConfig['show_level_percentage_widget']);
        @endphp

        <!-- Statistik Chart & Panel Pengajuan Ditolak / Persentase Level Rekognisi -->
        <div class="flex flex-col lg:flex-row gap-4 w-full">
            <!-- Grafik Rekognisi -->
            @if ($showChartPanel)
                <div @if (!$hasPersentaseLevelPanel && $showRejectedPanel)
                :class="hideDitolakCard ? 'grafik-panel-full' : ''" @endif
                    class="grafik-panel-wrap {{ (!$showRejectedPanel && !$hasPersentaseLevelPanel) ? 'grafik-panel-full' : '' }} bg-white p-6 shadow-lg rounded-2xl overflow-y-auto h-full">
                    <!-- Judul & Tombol Aksi -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-6 border-b border-gray-200 pb-2">
                        <h2 class="text-xl font-semibold text-[#006A71]">
                            {{ $uiConfig['chart_title'] }} (<span
                                id="headerTahunRange">{{ min($years) }}–{{ max($years) }}</span>)
                        </h2>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            @if (!$hasPersentaseLevelPanel && $showRejectedPanel)
                                <!-- Tombol Tampilkan Kembali Pengajuan Ditolak (Muncul saat kartu disembunyikan pada Admin/PJ) -->
                                <button type="button" id="btnShowPengajuanDitolak" x-show="hideDitolakCard" x-cloak
                                    @click="toggleDitolakCard()" title="Tampilkan kembali kartu Pengajuan Ditolak"
                                    class="btn-show-ditolak">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Tampilkan Pengajuan Ditolak</span>
                                    @if ($totalSemuaDitolak > 0)
                                        <span
                                            style="display: inline-flex; align-items: center; justify-content: center; padding: 2px 6px; font-size: 10px; font-weight: 700; border-radius: 9999px; background-color: #F4A261; color: #ffffff; line-height: 1;">
                                            {{ $totalSemuaDitolak }}
                                        </span>
                                    @endif
                                </button>
                            @endif

                            <button type="button" id="btnToggleExpandGrafik" onclick="toggleExpandGrafik()"
                                aria-expanded="false" aria-controls="detailGrafikModal"
                                aria-label="Perbesar Grafik Rekognisi" title="Perbesar Grafik Rekognisi"
                                class="grafik-expand-btn shadow-xs">
                                <svg id="iconExpandGrafik" class="w-4 h-4" fill="none" stroke="currentColor"
                                    stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
                                </svg>
                                <svg id="iconCollapseGrafik" class="w-4 h-4 hidden" fill="none" stroke="currentColor"
                                    stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Chart Container -->
                    <div class="relative h-[250px] md:h-[285px]">
                        <canvas id="rekognisiChart"></canvas>
                    </div>
                </div>

                @php
                    $dynamicChartSeries = $dynamicChartSeries ?? [];
                    $dynamicChartJsPayload = array_values(array_map(function (array $series) use ($years): array {
                        $hex = ltrim((string) ($series['color'] ?? '#006A71'), '#');
                        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
                            $hex = '006A71';
                        }
                        $r = hexdec(substr($hex, 0, 2));
                        $g = hexdec(substr($hex, 2, 2));
                        $b = hexdec(substr($hex, 4, 2));
                        $byYear = is_array($series['byYear'] ?? null) ? $series['byYear'] : [];

                        return [
                            'name' => (string) ($series['name'] ?? 'Kategori Dinamis'),
                            'color' => '#' . strtoupper($hex),
                            'rgba' => "rgba({$r}, {$g}, {$b}, 0.85)",
                            'byYear' => $byYear,
                            'count' => array_sum(array_intersect_key($byYear, array_flip($years))),
                        ];
                    }, $dynamicChartSeries));
                @endphp

                <!-- Script Chart.js -->
                <script>
                    const allRekognisiByYear = @json($rekognisiByYear);
                    const allPublikasiByYear = @json($publikasiByYear);
                    const allHkiByYear = @json($hkiByYear);
                    const allPenelitianByYear = @json($penelitianByYear);
                    const allPengabdianByYear = @json($pengabdianByYear);
                    const allRekognisiLainnyaByYear = @json($rekognisiLainnyaByYear);
                    const allVisitingLectureByYear = @json($visitingLectureByYear);
                    const allPenghargaanByYear = @json($penghargaanByYear);
                    const allSertifikasiByYear = @json($sertifikasiByYear);
                    const allAnggotaProfesiByYear = @json($anggotaProfesiByYear);
                    const dynamicChartSeries = @json($dynamicChartJsPayload);

                    let activeYears = @json($years);

                    function getDataByYear(data, yearsList) {
                        return yearsList.map(year => {
                            const rawCount = Number(data[year] ?? 0);
                            return rawCount > 0 ? rawCount : null;
                        });
                    }

                    const chartBaseTitle = @json($uiConfig['chart_title']);
                    const allYearDataSources = [
                        allRekognisiByYear,
                        allPublikasiByYear,
                        allHkiByYear,
                        allPenelitianByYear,
                        allPengabdianByYear,
                        allRekognisiLainnyaByYear,
                        allVisitingLectureByYear,
                        allPenghargaanByYear,
                        allSertifikasiByYear,
                        allAnggotaProfesiByYear,
                        ...dynamicChartSeries.map(item => item.byYear || {})
                    ];
                    const chartDatasetMeta = [
                        { label: 'Rekognisi', backgroundColor: 'rgba(108, 91, 123, 0.85)' },
                        { label: 'Publikasi', backgroundColor: 'rgba(42, 157, 143, 0.85)' },
                        { label: 'HKI', backgroundColor: 'rgba(231, 111, 81, 0.85)' },
                        { label: 'Penelitian', backgroundColor: 'rgba(233, 196, 106, 0.85)' },
                        { label: 'Pengabdian', backgroundColor: 'rgba(95, 154, 184, 0.85)' },
                        { label: 'Rekognisi Lainnya', backgroundColor: 'rgba(157, 78, 221, 0.85)' },
                        { label: 'Visiting Lecture', backgroundColor: 'rgba(2, 132, 199, 0.85)' },
                        { label: 'Penghargaan', backgroundColor: 'rgba(245, 158, 11, 0.85)' },
                        { label: 'Sertifikasi', backgroundColor: 'rgba(16, 185, 129, 0.85)' },
                        { label: 'Anggota Profesi', backgroundColor: 'rgba(0, 106, 113, 0.85)' },
                        ...dynamicChartSeries.map(item => ({ label: item.name, backgroundColor: item.rgba }))
                    ];
                    const legendCounts = [
                                {{ array_sum(array_intersect_key($rekognisiByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($publikasiByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($hkiByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($penelitianByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($pengabdianByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($rekognisiLainnyaByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($visitingLectureByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($penghargaanByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($sertifikasiByYear, array_flip($years))) }},
                                {{ array_sum(array_intersect_key($anggotaProfesiByYear, array_flip($years))) }},
                        ...dynamicChartSeries.map(item => Number(item.count || 0))
                    ];
                    // Kategori dengan data > 0 otomatis menyala (ON); data 0 otomatis mati (OFF)
                    const datasetVisibility = legendCounts.map(count => count > 0);
                    let appliedStartYear = {{ min($years) }};
                    let appliedEndYear = {{ max($years) }};
                    let isGrafikExpanded = false;
                    let isDetailKategoriOpen = false;

                    function computeSuggestedMax(datasets) {
                        let maxVal = 0;
                        datasets.forEach(ds => {
                            ds.data.forEach(v => {
                                if (typeof v === 'number' && v > maxVal) maxVal = v;
                            });
                        });
                        return Math.max(5, Math.ceil(maxVal * 1.15));
                    }

                    function buildRekognisiDatasets(yearsList, isExpanded = false) {
                        return chartDatasetMeta.map((meta, idx) => ({
                            label: meta.label,
                            data: getDataByYear(allYearDataSources[idx], yearsList),
                            backgroundColor: meta.backgroundColor,
                            borderRadius: 8,
                            barPercentage: 0.85,
                            categoryPercentage: 0.78,
                            maxBarThickness: isExpanded ? 24 : 18,
                            skipNull: true,
                            hidden: !datasetVisibility[idx]
                        }));
                    }

                    function buildRekognisiChartConfig(yearsList, isExpanded = false) {
                        const datasets = buildRekognisiDatasets(yearsList, isExpanded);
                        return {
                            type: 'bar',
                            data: {
                                labels: [...yearsList],
                                datasets: datasets
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        display: false // Legenda di atas grafik disembunyikan
                                    },
                                    tooltip: {
                                        backgroundColor: '#006A71',
                                        titleColor: '#fff',
                                        bodyColor: '#fff',
                                        borderColor: '#e5e7eb',
                                        borderWidth: 1,
                                        callbacks: {
                                            label: function (context) {
                                                const actualValue = Number(context.raw ?? 0);
                                                return `${context.dataset.label}: ${actualValue}`;
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        offset: true,
                                        ticks: {
                                            color: '#4B5563',
                                            font: {
                                                size: 13
                                            }
                                        },
                                        grid: {
                                            display: false
                                        }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        min: 0,
                                        suggestedMax: computeSuggestedMax(datasets),
                                        ticks: {
                                            precision: 0,
                                            callback: function (value) {
                                                return Number.isInteger(value) ? String(value) : '';
                                            },
                                            color: '#4B5563',
                                            font: {
                                                size: 13
                                            }
                                        },
                                        grid: {
                                            color: '#E5E7EB'
                                        }
                                    }
                                }
                            }
                        };
                    }

                    const ctx = document.getElementById('rekognisiChart').getContext('2d');
                    window.rekognisiBarChart = new Chart(ctx, buildRekognisiChartConfig(activeYears));
                    window.rekognisiBarChartExpanded = null;

                    function syncChartInstance(chartInstance) {
                        if (!chartInstance) return;
                        chartInstance.data.labels = [...activeYears];
                        allYearDataSources.forEach((src, idx) => {
                            chartInstance.data.datasets[idx].data = getDataByYear(src, activeYears);
                            chartInstance.setDatasetVisibility(idx, datasetVisibility[idx]);
                        });
                        chartInstance.options.scales.y.suggestedMax = computeSuggestedMax(chartInstance.data.datasets);
                        chartInstance.update();
                    }

                    function updateExpandButtonUI(expanded) {
                        const btn = document.getElementById('btnToggleExpandGrafik');
                        const iconExpand = document.getElementById('iconExpandGrafik');
                        const iconCollapse = document.getElementById('iconCollapseGrafik');

                        if (btn) {
                            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                            const labelText = expanded ? 'Perkecil Grafik Rekognisi' : 'Perbesar Grafik Rekognisi';
                            btn.title = labelText;
                            btn.setAttribute('aria-label', labelText);
                        }
                        if (iconExpand) iconExpand.classList.toggle('hidden', expanded);
                        if (iconCollapse) iconCollapse.classList.toggle('hidden', !expanded);
                    }

                    function toggleExpandGrafik() {
                        if (isGrafikExpanded) {
                            closeModalDetailGrafik();
                        } else {
                            openModalDetailGrafik();
                        }
                    }

                    function openModalDetailGrafik() {
                        const modal = document.getElementById('detailGrafikModal');
                        if (!modal) return;

                        // Kembalikan input periode ke periode terakhir yang benar-benar sudah diterapkan
                        const inputAwal = document.getElementById('tahunAwal');
                        const inputAkhir = document.getElementById('tahunAkhir');
                        if (inputAwal) inputAwal.value = appliedStartYear;
                        if (inputAkhir) {
                            inputAkhir.min = appliedStartYear;
                            inputAkhir.max = 2099;
                            inputAkhir.value = appliedEndYear;
                        }
                        setPeriodeValidation('');

                        isGrafikExpanded = true;
                        updateExpandButtonUI(true);

                        modal.classList.remove('hidden');
                        modal.setAttribute('aria-hidden', 'false');
                        requestAnimationFrame(() => {
                            modal.classList.add('is-open');
                            const expandedCanvas = document.getElementById('rekognisiChartExpanded');
                            if (expandedCanvas) {
                                if (!window.rekognisiBarChartExpanded) {
                                    window.rekognisiBarChartExpanded = new Chart(
                                        expandedCanvas.getContext('2d'),
                                        buildRekognisiChartConfig(activeYears, true)
                                    );
                                } else {
                                    syncChartInstance(window.rekognisiBarChartExpanded);
                                    window.rekognisiBarChartExpanded.resize();
                                }
                            }
                        });

                        // Cegah scroll background tanpa mereset posisi scroll layar
                        window.addEventListener('wheel', preventBackgroundScroll, { passive: false });
                        window.addEventListener('touchmove', preventBackgroundScroll, { passive: false });
                        window.addEventListener('keydown', preventBackgroundKeyScroll, { passive: false });
                    }

                    function closeModalDetailGrafik() {
                        const modal = document.getElementById('detailGrafikModal');
                        if (!modal) return;

                        isGrafikExpanded = false;
                        updateExpandButtonUI(false);

                        modal.classList.remove('is-open');
                        modal.classList.add('hidden');
                        modal.setAttribute('aria-hidden', 'true');

                        // Kembalikan scroll background
                        window.removeEventListener('wheel', preventBackgroundScroll);
                        window.removeEventListener('touchmove', preventBackgroundScroll);
                        window.removeEventListener('keydown', preventBackgroundKeyScroll);

                        requestAnimationFrame(() => {
                            if (window.rekognisiBarChart) {
                                window.rekognisiBarChart.resize();
                            }
                        });
                    }

                    function toggleDetailKategoriPanel() {
                        isDetailKategoriOpen = !isDetailKategoriOpen;
                        const trigger = document.getElementById('btnToggleDetailKategori');
                        const content = document.getElementById('panelDetailKategoriContent');
                        if (trigger) {
                            trigger.setAttribute('aria-expanded', isDetailKategoriOpen ? 'true' : 'false');
                        }
                        if (content) {
                            content.classList.toggle('is-open', isDetailKategoriOpen);
                        }
                    }

                    function preventBackgroundScroll(e) {
                        const scrollArea = document.getElementById('detailGrafikScrollAreaDashboard');
                        if (scrollArea && scrollArea.contains(e.target)) {
                            return; // Izinkan scroll di dalam area popup
                        }
                        e.preventDefault();
                    }

                    const keysToPrevent = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
                    function preventBackgroundKeyScroll(e) {
                        if (e.key === 'Escape') {
                            closeModalDetailGrafik();
                            return;
                        }
                        if (keysToPrevent.includes(e.key)) {
                            const scrollArea = document.getElementById('detailGrafikScrollAreaDashboard');
                            if (scrollArea && scrollArea.contains(document.activeElement)) {
                                return;
                            }
                            e.preventDefault();
                        }
                    }

                    function syncLegendItemUI(index) {
                        const isVisible = Boolean(datasetVisibility[index]);
                        const hasData = (legendCounts[index] ?? 0) > 0;

                        const textEl = document.getElementById(`legend-text-${index}`);
                        const colorEl = document.getElementById(`legend-color-${index}`);
                        const countEl = document.getElementById(`legend-count-${index}`);
                        const switchEl = document.getElementById(`legend-switch-${index}`);
                        const knobEl = document.getElementById(`legend-knob-${index}`);
                        const btnEl = document.getElementById(`legend-btn-${index}`);

                        if (btnEl) {
                            btnEl.setAttribute('aria-pressed', isVisible ? 'true' : 'false');
                            // Jika data > 0 tapi dimatikan manual oleh user, beri tanda is-hidden
                            btnEl.classList.toggle('is-hidden', hasData && !isVisible);
                        }

                        // Semua titik warna kategori tetap tampil jelas meskipun data 0
                        if (colorEl) {
                            if (hasData && !isVisible) {
                                colorEl.style.opacity = '0.35';
                                colorEl.style.filter = 'grayscale(100%)';
                            } else {
                                colorEl.style.opacity = '1';
                                colorEl.style.filter = 'none';
                            }
                        }

                        if (textEl) {
                            if (hasData && !isVisible) {
                                textEl.style.textDecoration = 'line-through';
                                textEl.style.color = '#9ca3af';
                            } else {
                                textEl.style.textDecoration = 'none';
                                textEl.style.color = '#1e293b';
                            }
                        }

                        if (countEl) {
                            countEl.style.opacity = (hasData && !isVisible) ? '0.65' : '1';
                        }

                        if (switchEl) {
                            switchEl.style.backgroundColor = isVisible ? '#006A71' : '#cbd5e1';
                        }
                        if (knobEl) {
                            knobEl.style.transform = isVisible ? 'translateX(18px)' : 'translateX(0px)';
                        }
                    }

                    function toggleDataset(index) {
                        if (index < 0 || index >= datasetVisibility.length) return;

                        const newVisible = !datasetVisibility[index];
                        datasetVisibility[index] = newVisible;

                        // Toggle dataset secara independen di kedua grafik
                        if (window.rekognisiBarChart) {
                            window.rekognisiBarChart.setDatasetVisibility(index, newVisible);
                            window.rekognisiBarChart.update();
                        }
                        if (window.rekognisiBarChartExpanded) {
                            window.rekognisiBarChartExpanded.setDatasetVisibility(index, newVisible);
                            window.rekognisiBarChartExpanded.update();
                        }

                        syncLegendItemUI(index);
                        updateModalTotal();
                    }

                    function updateModalTotal() {
                        let sumVisible = 0;
                        let visibleCategories = 0;
                        legendCounts.forEach((count, i) => {
                            if (datasetVisibility[i]) {
                                sumVisible += count;
                                visibleCategories++;
                            }
                        });
                        const totalEl = document.getElementById('modal-total-count');
                        if (totalEl) totalEl.textContent = sumVisible;

                        const activeCountEl = document.getElementById('detailKategoriActiveCount');
                        if (activeCountEl) {
                            activeCountEl.textContent = `${visibleCategories} / ${datasetVisibility.length} kategori tampil`;
                        }
                    }

                    function setPeriodeValidation(message) {
                        const msgEl = document.getElementById('periodeValidationMsg');
                        const fieldAwal = document.getElementById('fieldTahunAwal');
                        const fieldAkhir = document.getElementById('fieldTahunAkhir');
                        const hasError = Boolean(message);

                        if (msgEl) {
                            msgEl.textContent = message || '';
                            msgEl.classList.toggle('hidden', !hasError);
                        }
                        if (fieldAwal) fieldAwal.classList.toggle('is-invalid', hasError);
                        if (fieldAkhir) fieldAkhir.classList.toggle('is-invalid', hasError);
                    }

                    function handleTahunAwalChange() {
                        const inputTahunAwal = document.getElementById('tahunAwal');
                        const inputTahunAkhir = document.getElementById('tahunAkhir');
                        if (!inputTahunAwal || !inputTahunAkhir) return;

                        const rawVal = String(inputTahunAwal.value || '').trim();
                        if (rawVal.length < 4) return;

                        let start = parseInt(rawVal, 10);
                        if (isNaN(start) || start < 2000 || start > 2099) {
                            setPeriodeValidation('Tahun mulai harus berada di antara 2000 hingga 2099.');
                            return;
                        }

                        // Saran default 5 tahun (dalam batas 2000–2099) dan langsung perbarui grafik
                        let end = Math.min(2099, start + 4);

                        inputTahunAkhir.min = start;
                        inputTahunAkhir.max = 2099;
                        inputTahunAkhir.value = end;

                        setPeriodeValidation('');
                        applyYearRange(start, end);
                    }

                    function handleTahunAkhirChange() {
                        const inputTahunAwal = document.getElementById('tahunAwal');
                        const inputTahunAkhir = document.getElementById('tahunAkhir');
                        if (!inputTahunAwal || !inputTahunAkhir) return;

                        const rawVal = String(inputTahunAkhir.value || '').trim();
                        if (rawVal.length < 4) return;

                        let start = parseInt(inputTahunAwal.value, 10);
                        let end = parseInt(rawVal, 10);
                        if (isNaN(start) || isNaN(end)) return;

                        if (end < start) {
                            setPeriodeValidation(`Tahun akhir tidak boleh lebih kecil dari tahun mulai (${start}).`);
                            return;
                        }
                        if (end > 2099) {
                            inputTahunAkhir.value = 2099;
                            end = 2099;
                            setPeriodeValidation('Tahun akhir maksimal adalah 2099.');
                        } else {
                            setPeriodeValidation('');
                        }

                        applyYearRange(start, end);
                    }

                    function applyYearRange(start, end) {
                        if (start > end) {
                            setPeriodeValidation(`Tahun mulai (${start}) tidak boleh melebihi tahun akhir (${end}).`);
                            return;
                        }

                        appliedStartYear = start;
                        appliedEndYear = end;

                        const newYears = [];
                        for (let y = start; y <= end; y++) {
                            newYears.push(y);
                        }
                        activeYears = newYears;

                        // Update jumlah data di tiap kategori sesuai periode + otomatis ON bila berubah dari 0 -> >0, OFF bila 0
                        allYearDataSources.forEach((ds, i) => {
                            const prevCount = legendCounts[i] ?? 0;
                            const count = activeYears.reduce((sum, y) => sum + (ds[y] ?? 0), 0);
                            legendCounts[i] = count;

                            if (count === 0) {
                                datasetVisibility[i] = false;
                            } else if (prevCount === 0 && count > 0) {
                                datasetVisibility[i] = true;
                            }

                            const countEl = document.getElementById(`legend-count-${i}`);
                            if (countEl) countEl.textContent = count;
                            syncLegendItemUI(i);
                        });

                        syncChartInstance(window.rekognisiBarChart);
                        syncChartInstance(window.rekognisiBarChartExpanded);

                        // Update teks rentang tahun di header Dashboard & header Popup
                        const rangeStr = `${start}–${end}`;
                        const headerRangeEl = document.getElementById('headerTahunRange');
                        if (headerRangeEl) headerRangeEl.textContent = rangeStr;

                        const modalTitleEl = document.getElementById('modalGrafikTitle');
                        if (modalTitleEl) modalTitleEl.textContent = `${chartBaseTitle} (${rangeStr})`;

                        updateModalTotal();
                    }

                    document.addEventListener('DOMContentLoaded', function () {
                        const inputTahunAwal = document.getElementById('tahunAwal');
                        const inputTahunAkhir = document.getElementById('tahunAkhir');
                        if (inputTahunAwal) {
                            inputTahunAwal.addEventListener('input', handleTahunAwalChange);
                            inputTahunAwal.addEventListener('change', handleTahunAwalChange);
                            inputTahunAwal.addEventListener('blur', function () {
                                let start = parseInt(inputTahunAwal.value, 10);
                                if (isNaN(start) || start < 2000 || start > 2099) {
                                    inputTahunAwal.value = appliedStartYear;
                                    setPeriodeValidation('');
                                }
                            });
                        }
                        if (inputTahunAkhir) {
                            inputTahunAkhir.addEventListener('input', handleTahunAkhirChange);
                            inputTahunAkhir.addEventListener('change', handleTahunAkhirChange);
                            inputTahunAkhir.addEventListener('blur', function () {
                                const start = parseInt(inputTahunAwal ? inputTahunAwal.value : String(appliedStartYear), 10);
                                const end = parseInt(inputTahunAkhir.value, 10);
                                if (isNaN(end) || end < start) {
                                    inputTahunAkhir.value = start;
                                    setPeriodeValidation('');
                                    applyYearRange(start, start);
                                }
                            });
                        }

                        window.addEventListener('resize', function () {
                            if (isGrafikExpanded && window.rekognisiBarChartExpanded) {
                                window.rekognisiBarChartExpanded.resize();
                            }
                        });
                    });
                </script>
            @endif

            @if ($showRejectedPanel)
                <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full" id="cardPengajuanDitolak"
                    x-show="!hideDitolakCard" x-cloak x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
                    <!-- Review Panel -->
                    <div class="bg-white p-6 rounded-2xl shadow-lg">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <div class="flex items-center gap-2">
                                <h2 class="text-lg font-semibold text-gray-800">{{ $uiConfig['rejected_title'] }}</h2>
                                @if ($totalSemuaDitolak > 0)
                                    <span
                                        style="display: inline-flex; align-items: center; justify-content: center; padding: 2px 8px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #FFF7ED; color: #9A3412; border: 1px solid #FDBA74;">
                                        {{ $totalSemuaDitolak }}
                                    </span>
                                @endif
                            </div>

                            <!-- Tombol Hide Card dengan Logo Mata di Kanan Atas -->
                            <button type="button" id="btnHidePengajuanDitolak" @click="toggleDitolakCard()"
                                title="{{ $hasPersentaseLevelPanel ? 'Ganti ke Persentase Level Rekognisi' : 'Sembunyikan kartu Pengajuan Ditolak' }}"
                                aria-label="{{ $hasPersentaseLevelPanel ? 'Ganti ke Persentase Level Rekognisi' : 'Sembunyikan kartu Pengajuan Ditolak' }}"
                                class="btn-hide-ditolak">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>

                        {{-- Daftar Kategori Ditolak Dinamis (10 Legacy + Kategori Dynamic Aktif, 5 per halaman) --}}
                        @foreach ($rejectedPages as $pageIdx => $pageItems)
                            <div x-show="ditolakPage === {{ $pageIdx }}" @if ($pageIdx > 0) x-cloak @endif class="space-y-4">
                                @foreach ($pageItems as $rejItem)
                                    @php
                                        $rejBarWidth = $rejItem['count'] > 0
                                            ? max(5, min(100, (float) $rejItem['percent']))
                                            : 0;
                                    @endphp
                                    <div data-rejected-category-key="{{ $rejItem['key'] }}">
                                        <div class="flex justify-between text-sm">
                                            @if (!empty($rejItem['is_dynamic']) && !empty($rejItem['href']))
                                                <a href="{{ $rejItem['href'] }}"
                                                    class="hover:text-[#006A71] hover:underline transition">{{ $rejItem['label'] }}</a>
                                            @else
                                                <span>{{ $rejItem['label'] }}</span>
                                            @endif
                                            <span>{{ $rejItem['count'] }}</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                            <div class="bg-[#F4A261] h-2 rounded-full" style="width: {{ $rejBarWidth }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        {{-- Tombol Navigasi Prev / Next (5 kategori per halaman, dinamis) --}}
                        <div class="mt-4 pt-3 border-t border-gray-100"
                            style="display: flex; align-items: center; justify-content: space-between;">
                            <span id="rejectedCategoryRangeInfo" style="font-size: 11px; color: #64748b; font-weight: 500;"
                                x-text="(() => { const total = {{ $rejectedTotalItems }}; if (total <= 0) return 'Menampilkan 0–0 dari 0'; const start = (ditolakPage * 5) + 1; const end = Math.min((ditolakPage + 1) * 5, total); return `Menampilkan ${start}–${end} dari ${total}`; })()">
                                Menampilkan {{ $rejectedTotalItems > 0 ? 1 : 0 }}–{{ min(5, $rejectedTotalItems) }} dari
                                {{ $rejectedTotalItems }}
                            </span>
                            <div class="card-pager-group">
                                <button type="button" @click="if (ditolakPage > 0) ditolakPage--"
                                    :disabled="ditolakPage <= 0" title="Sebelumnya" aria-label="Kategori ditolak sebelumnya"
                                    class="btn-card-arrow">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <span id="rejectedCategoryPageIndicator" class="card-page-indicator"
                                    x-text="`${ditolakPage + 1}/{{ $rejectedTotalPages }}`">1/{{ $rejectedTotalPages }}</span>
                                <button type="button"
                                    @click="if (ditolakPage < {{ $rejectedTotalPages - 1 }}) ditolakPage++"
                                    :disabled="ditolakPage >= {{ $rejectedTotalPages - 1 }}" title="Berikutnya"
                                    aria-label="Kategori ditolak berikutnya" class="btn-card-arrow">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <p class="text-sm text-gray-600 mt-4">
                            {{ $uiConfig['rejected_description'] }}
                        </p>
                    </div>
                </div>
            @endif

            <!-- PBI D-05: Grafik Persentase Level Rekognisi (Menggantikan Panel Kanan saat Pengajuan Ditolak di-hide, Khusus Dosen) -->
            @if ($hasPersentaseLevelPanel)
                @php
                    $compactAllStatsJs = [
                        'total' => (int) ($rekognisiLevelStats['total'] ?? 0),
                        'total_percentage' => (float) ($rekognisiLevelStats['total_percentage'] ?? 0.0),
                        'levels' => array_values($rekognisiLevelStats['levels'] ?? []),
                    ];
                    $compactByYearJs = $rekognisiLevelStats['by_year'] ?? [];
                    $compactAvailableYears = array_values(array_unique(array_merge(
                        range(2000, 2031),
                        $rekognisiLevelStats['available_years'] ?? []
                    )));
                    rsort($compactAvailableYears);
                @endphp
                <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full" id="cardPersentaseLevelRekognisi"
                    x-show="{{ $showRejectedPanel ? 'hideDitolakCard' : 'true' }}" x-cloak
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100">
                    <div class="bg-white p-6 rounded-2xl shadow-lg h-full flex flex-col justify-between" @if (!$rekognisiLevelStats['is_empty']) x-data="{
                        compactYear: '',
                        allStats: @js($compactAllStatsJs),
                        byYear: @js($compactByYearJs),
                        init() {
                            this.$watch('compactYear', () => this.syncCompactChart());
                        },
                        get activeStats() {
                            if (!this.compactYear) {
                                return this.allStats;
                            }
                            if (this.byYear[this.compactYear]) {
                                return this.byYear[this.compactYear];
                            }
                            return {
                                total: 0,
                                total_percentage: 0,
                                levels: (this.allStats.levels || []).map((l) => ({
                                    ...l,
                                    count: 0,
                                    percentage: 0,
                                    percentage_formatted: '0%',
                                })),
                            };
                        },
                        compactLevelStat(key) {
                            return (this.activeStats.levels || []).find((l) => l.key === key) || { count: 0, percentage: 0, percentage_formatted: '0%' };
                        },
                        syncCompactChart() {
                            if (typeof window.initOrUpdateRekognisiLevelChart === 'function') {
                                window.initOrUpdateRekognisiLevelChart(this.activeStats.levels, this.activeStats.total);
                            }
                        }
                    }" @endif>
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-3">
                                <div>
                                    <h2 class="text-lg font-semibold text-[#006A71] leading-snug">
                                        {{ $uiConfig['level_stats_title'] }}
                                    </h2>
                                    <p class="text-[11px] text-gray-500 mt-0.5 leading-snug">
                                        Tingkat rekognisi berstatus <strong>Disetujui</strong>
                                    </p>
                                </div>
                                <!-- Tombol Kembali ke Pengajuan Ditolak -->
                                <button type="button" id="btnShowPengajuanDitolak" @click="toggleDitolakCard()"
                                    title="Tampilkan kembali Pengajuan Ditolak"
                                    aria-label="Tampilkan kembali Pengajuan Ditolak" class="btn-hide-ditolak shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>

                            @if ($rekognisiLevelStats['is_empty'])
                                <!-- Kondisi Kosong (Empty State) -->
                                <div id="rekognisiLevelEmptyState"
                                    class="flex flex-col items-center justify-center text-center py-6 px-3 bg-gray-50 rounded-xl border border-dashed border-gray-300 mt-2">
                                    <div
                                        class="w-12 h-12 rounded-full bg-[#E0F4F5] text-[#006A71] flex items-center justify-center mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-semibold text-gray-800 mb-1">
                                        Data Rekognisi Belum Tersedia
                                    </h3>
                                    <p class="text-xs text-gray-500">
                                        Belum ada data rekognisi berstatus Disetujui.
                                    </p>
                                </div>
                            @else
                                <!-- Filter Per Tahun (Panel Kompak) -->
                                @if (!empty($compactAvailableYears))
                                    <div
                                        style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px;">
                                        <label for="filterTahunPersentaseLevel"
                                            style="font-size: 11.5px; font-weight: 600; color: #475569; white-space: nowrap;">Filter
                                            Tahun</label>
                                        <select id="filterTahunPersentaseLevel" x-model="compactYear" autocomplete="off"
                                            style="height: 32px; min-width: 132px; padding: 0 10px; font-size: 12px;"
                                            class="text-gray-700 bg-white rounded-lg border-2 border-[#48A6A7] focus:outline-none focus:border-[#006A71]">
                                            <option value="">Semua Tahun</option>
                                            @foreach ($compactAvailableYears as $yr)
                                                <option value="{{ $yr }}">{{ $yr }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <!-- Doughnut Chart Kompak -->
                                <div
                                    style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 12px 0 16px 0;">
                                    <div style="position: relative; width: 170px; height: 170px;">
                                        <canvas id="rekognisiLevelChart" width="170" height="170"></canvas>
                                        <div
                                            style="pointer-events: none; position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                            <span id="compactLevelChartCenterTotal"
                                                style="font-size: 24px; font-weight: 700; color: #006A71; line-height: 1;"
                                                x-text="activeStats.total">{{ $rekognisiLevelStats['total'] }}</span>
                                            <span
                                                style="font-size: 11px; font-weight: 500; color: #6b7280; margin-top: 4px;">Disetujui</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Rincian Persentase per Level (Seperti Tampilan Sebelumnya, Skala Kompak) -->
                                <div style="display: flex; flex-direction: column; gap: 10px;">
                                    @foreach ($rekognisiLevelStats['levels'] as $level)
                                        <div
                                            style="padding: 10px 12px; border-radius: 12px; border: 1px solid #f1f5f9; background-color: #f8fafc;">
                                            <div
                                                style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px;">
                                                <div style="display: flex; align-items: center; gap: 8px; min-width: 0;">
                                                    <span
                                                        style="width: 10px; height: 10px; border-radius: 9999px; flex-shrink: 0; background-color: {{ $level['color'] }};"></span>
                                                    <span
                                                        style="font-size: 12px; font-weight: 600; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $level['label'] }}</span>
                                                </div>
                                                <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                                                    <span style="font-size: 11px; color: #6b7280;"><span
                                                            x-text="compactLevelStat('{{ $level['key'] }}').count">{{ $level['count'] }}</span>
                                                        data</span>
                                                    <span
                                                        style="display: inline-flex; align-items: center; justify-content: center; min-width: 48px; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 700; background-color: {{ $level['bg_soft'] }}; color: {{ $level['color'] }};"
                                                        x-text="compactLevelStat('{{ $level['key'] }}').percentage_formatted">
                                                        {{ $level['percentage_formatted'] }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div
                                                style="width: 100%; background-color: #e5e7eb; border-radius: 9999px; height: 8px; overflow: hidden;">
                                                <div style="height: 8px; border-radius: 9999px; transition: width 0.35s ease; width: {{ $level['percentage'] }}%; background-color: {{ $level['color'] }};"
                                                    :style="'height: 8px; border-radius: 9999px; transition: width 0.35s ease; background-color: {{ $level['color'] }}; width: ' + compactLevelStat('{{ $level['key'] }}').percentage + '%;'">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <script>
                                    window._latestCompactLevelStats = @json(array_values($rekognisiLevelStats['levels']));
                                    window._latestCompactLevelTotal = {{ (int) ($rekognisiLevelStats['total'] ?? 0) }};

                                    window.initOrUpdateRekognisiLevelChart = function (customLevels, customTotal) {
                                        if (Array.isArray(customLevels)) {
                                            window._latestCompactLevelStats = customLevels;
                                        }
                                        if (typeof customTotal === 'number') {
                                            window._latestCompactLevelTotal = customTotal;
                                        }

                                        const levelCanvas = document.getElementById('rekognisiLevelChart');
                                        if (!levelCanvas || levelCanvas.offsetParent === null) return;

                                        const stats = window._latestCompactLevelStats || [];
                                        const total = window._latestCompactLevelTotal ?? stats.reduce((s, item) => s + (item.count || 0), 0);
                                        const isZero = total <= 0;

                                        const labels = isZero ? ['Tidak ada data'] : stats.map(item => item.label);
                                        const dataValues = isZero ? [100] : stats.map(item => item.percentage);
                                        const bgColors = isZero ? ['#E5E7EB'] : stats.map(item => item.color);

                                        if (window.rekognisiLevelDoughnutChart) {
                                            const chart = window.rekognisiLevelDoughnutChart;
                                            chart.data.labels = labels;
                                            chart.data.datasets[0].data = dataValues;
                                            chart.data.datasets[0].backgroundColor = bgColors;
                                            chart.resize();
                                            chart.update();
                                            return;
                                        }

                                        window.rekognisiLevelDoughnutChart = new Chart(levelCanvas.getContext('2d'), {
                                            type: 'doughnut',
                                            data: {
                                                labels: labels,
                                                datasets: [{
                                                    data: dataValues,
                                                    backgroundColor: bgColors,
                                                    borderColor: '#ffffff',
                                                    borderWidth: 3,
                                                    hoverOffset: 6
                                                }]
                                            },
                                            options: {
                                                responsive: true,
                                                maintainAspectRatio: false,
                                                cutout: '64%',
                                                plugins: {
                                                    legend: {
                                                        display: false
                                                    },
                                                    tooltip: {
                                                        backgroundColor: '#006A71',
                                                        titleColor: '#ffffff',
                                                        bodyColor: '#ffffff',
                                                        padding: 10,
                                                        callbacks: {
                                                            label: function (context) {
                                                                const activeStats = window._latestCompactLevelStats || [];
                                                                const activeTotal = window._latestCompactLevelTotal ?? 0;
                                                                if (activeTotal <= 0) {
                                                                    return ' Tidak ada data pada tahun yang dipilih';
                                                                }
                                                                const item = activeStats[context.dataIndex];
                                                                if (!item) return '';
                                                                return ` ${item.label}: ${item.count} data (${item.percentage_formatted})`;
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        });
                                    };

                                    document.addEventListener('DOMContentLoaded', function () {
                                        setTimeout(() => {
                                            window.initOrUpdateRekognisiLevelChart();
                                        }, 120);
                                    });
                                </script>
                            @endif
                        </div>

                        @if (!$rekognisiLevelStats['is_empty'])
                            <div
                                class="flex items-center justify-between pt-3 mt-3 text-xs text-gray-500 border-t border-gray-100">
                                <span>Total Persentase</span>
                                <span class="font-bold text-[#006A71]"
                                    x-text="(activeStats.total > 0 ? Math.round(activeStats.total_percentage) : 0) + '%'">{{ (int) round($rekognisiLevelStats['total_percentage']) }}%</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        @if ($hasPersentaseLevelPanel && $showRejectedPanel && isset($rekognisiLevelDetail))
            <!-- Tabel Detail Persentase Level Rekognisi (Full Width, otomatis tampil saat panel kanan menampilkan Pengajuan Ditolak, khusus Dashboard Dosen) -->
            <section id="sectionDetailPersentaseLevel" x-show="!hideDitolakCard" x-cloak
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0" class="w-full mt-4">
                @php
                    $dosenNamaLengkap = Auth::user()->dosen?->nama_lengkap ?? '-';
                    $detailTableJsRows = array_values(array_map(function (array $r) use ($dosenNamaLengkap): array {
                        $tahunStr = isset($r['tahun']) && $r['tahun'] !== null ? (string) $r['tahun'] : '';
                        return [
                            'search' => mb_strtolower($dosenNamaLengkap . ' ' . ($r['jenis_label'] ?? '') . ' ' . ($r['level_label'] ?? '') . ' ' . $tahunStr),
                            'jenis_key' => (string) ($r['jenis_key'] ?? ''),
                            'level_key' => (string) ($r['level_key'] ?? ''),
                            'tahun' => $tahunStr,
                            'count' => (int) ($r['count'] ?? 0),
                            'percentage' => (float) ($r['percentage'] ?? 0.0),
                            'percentage_formatted' => (string) ($r['percentage_formatted'] ?? '0%'),
                        ];
                    }, $rekognisiLevelDetail['rows']));
                    $detailFullPctFormatted = ((int) round($rekognisiLevelDetail['total_percentage'])) . '%';
                    $detailLevelMetaJs = array_values($rekognisiLevelStats['levels'] ?? []);
                    $detailAvailableYears = array_values(array_unique(array_merge(
                        range(2000, 2031),
                        $rekognisiLevelDetail['available_years'] ?? []
                    )));
                    rsort($detailAvailableYears);
                @endphp
                <div id="cardDetailPersentaseLevelRekognisi" x-data="{
                                    keyword: '',
                                    selectedJenis: '',
                                    selectedLevel: '',
                                    selectedTahun: '',
                                    page: 1,
                                    perPage: 10,
                                    sortMode: 'default',
                                    baseExportUrl: @js(route('home.export-detail-level')),
                                    fullTotalPct: @js($detailFullPctFormatted),
                                    rows: @js($detailTableJsRows),
                                    levelMeta: @js($detailLevelMetaJs),
                                    init() {
                                        this.$watch('keyword', () => this.syncDetailChart());
                                        this.$watch('selectedJenis', () => this.syncDetailChart());
                                        this.$watch('selectedLevel', () => this.syncDetailChart());
                                        this.$watch('selectedTahun', () => this.syncDetailChart());
                                        this.$nextTick(() => this.syncDetailChart());
                                    },
                                    get orderedIndexes() {
                                        const idxs = this.rows.map((_, i) => i);
                                        if (this.sortMode === 'desc') {
                                            idxs.sort((a, b) => (this.rows[b].count - this.rows[a].count) || (a - b));
                                        } else if (this.sortMode === 'asc') {
                                            idxs.sort((a, b) => (this.rows[a].count - this.rows[b].count) || (a - b));
                                        }
                                        return idxs;
                                    },
                                    get filteredIndexes() {
                                        const q = this.keyword.trim().toLowerCase();
                                        const jenis = this.selectedJenis;
                                        const level = this.selectedLevel;
                                        const tahun = this.selectedTahun;
                                        const ordered = this.orderedIndexes;
                                        if (!q && !jenis && !level && !tahun) return ordered;
                                        return ordered.filter((i) => {
                                            const row = this.rows[i];
                                            if (q && !row.search.includes(q)) return false;
                                            if (jenis && row.jenis_key !== jenis) return false;
                                            if (level && row.level_key !== level) return false;
                                            if (tahun && row.tahun !== tahun) return false;
                                            return true;
                                        });
                                    },
                                    get filteredRowPercentageMap() {
                                        const idxs = this.filteredIndexes;
                                        const total = this.filteredTotalCount;
                                        const map = {};
                                        if (total <= 0 || idxs.length === 0) return map;

                                        const factor = 10;
                                        const targetUnits = 100 * factor;
                                        const floored = {};
                                        const remainders = {};
                                        idxs.forEach((idx) => {
                                            const exact = (this.rows[idx].count / total) * targetUnits;
                                            floored[idx] = Math.floor(exact);
                                            remainders[idx] = exact - floored[idx];
                                        });
                                        let remaining = targetUnits - idxs.reduce((s, idx) => s + floored[idx], 0);
                                        const sorted = [...idxs].sort((a, b) => (remainders[b] - remainders[a]) || (this.rows[b].count - this.rows[a].count));
                                        for (let i = 0; i < remaining && i < sorted.length; i++) {
                                            if (this.rows[sorted[i]].count > 0) floored[sorted[i]] += 1;
                                        }
                                        idxs.forEach((idx) => {
                                            const pct = Math.round(floored[idx]) / factor;
                                            map[idx] = (Number.isInteger(pct) ? pct.toString() : pct.toFixed(1)) + '%';
                                        });
                                        return map;
                                    },
                                    rowPercentageFormatted(idx) {
                                        if (!this.hasActiveFilter) {
                                            return this.rows[idx]?.percentage_formatted ?? '0%';
                                        }
                                        return this.filteredRowPercentageMap[idx] ?? '0%';
                                    },
                                    get filteredLevelStats() {
                                        const countsMap = {};
                                        this.levelMeta.forEach((m) => { countsMap[m.key] = 0; });
                                        this.filteredIndexes.forEach((idx) => {
                                            const row = this.rows[idx];
                                            if (row && Object.prototype.hasOwnProperty.call(countsMap, row.level_key)) {
                                                countsMap[row.level_key] += row.count;
                                            }
                                        });
                                        const total = Object.values(countsMap).reduce((a, b) => a + b, 0);
                                        const pctMap = {};
                                        if (total <= 0) {
                                            this.levelMeta.forEach((m) => { pctMap[m.key] = 0; });
                                        } else {
                                            // Largest Remainder Method (presisi 1 desimal agar total selalu tepat 100%)
                                            const factor = 10;
                                            const targetUnits = 100 * factor;
                                            const floored = {};
                                            const remainders = {};
                                            const keys = this.levelMeta.map((m) => m.key);
                                            keys.forEach((k) => {
                                                const exact = (countsMap[k] / total) * targetUnits;
                                                floored[k] = Math.floor(exact);
                                                remainders[k] = exact - floored[k];
                                            });
                                            let remaining = targetUnits - keys.reduce((s, k) => s + floored[k], 0);
                                            const sorted = [...keys].sort((a, b) => (remainders[b] - remainders[a]) || (countsMap[b] - countsMap[a]));
                                            for (let i = 0; i < remaining && i < sorted.length; i++) {
                                                if (countsMap[sorted[i]] > 0) floored[sorted[i]] += 1;
                                            }
                                            keys.forEach((k) => { pctMap[k] = Math.round(floored[k]) / factor; });
                                        }
                                        return this.levelMeta.map((m) => {
                                            const pct = pctMap[m.key] ?? 0;
                                            const fmt = (Number.isInteger(pct) ? pct.toString() : pct.toFixed(1)) + '%';
                                            return {
                                                key: m.key,
                                                label: m.label,
                                                color: m.color,
                                                bg_soft: m.bg_soft,
                                                count: countsMap[m.key] ?? 0,
                                                percentage: pct,
                                                percentage_formatted: fmt,
                                            };
                                        });
                                    },
                                    levelStat(key) {
                                        return this.filteredLevelStats.find((s) => s.key === key) || { count: 0, percentage: 0, percentage_formatted: '0%' };
                                    },
                                    syncDetailChart() {
                                        if (typeof window.initOrUpdateRekognisiLevelDetailChart === 'function') {
                                            window.initOrUpdateRekognisiLevelDetailChart(this.filteredLevelStats, this.filteredTotalCount);
                                        }
                                    },
                                    get totalPages() {
                                        return Math.max(1, Math.ceil(this.filteredIndexes.length / this.perPage));
                                    },
                                    get currentPage() {
                                        return Math.min(this.page, this.totalPages);
                                    },
                                    get pageNumbers() {
                                        const total = this.totalPages;
                                        const cur = this.currentPage;
                                        if (total <= 5) return Array.from({ length: total }, (_, i) => i + 1);
                                        const pages = [1];
                                        if (cur > 3) pages.push('...');
                                        const start = Math.max(2, cur - 1);
                                        const end = Math.min(total - 1, cur + 1);
                                        for (let p = start; p <= end; p++) pages.push(p);
                                        if (cur < total - 2) pages.push('...');
                                        pages.push(total);
                                        return pages;
                                    },
                                    get pagedIndexes() {
                                        const start = (this.currentPage - 1) * this.perPage;
                                        return this.filteredIndexes.slice(start, start + this.perPage);
                                    },
                                    isRowVisible(idx) {
                                        return this.pagedIndexes.includes(idx);
                                    },
                                    displayNumber(idx) {
                                        const pos = this.filteredIndexes.indexOf(idx);
                                        return pos >= 0 ? pos + 1 : idx + 1;
                                    },
                                    get startItem() {
                                        return this.filteredIndexes.length === 0 ? 0 : ((this.currentPage - 1) * this.perPage) + 1;
                                    },
                                    get endItem() {
                                        return Math.min(this.currentPage * this.perPage, this.filteredIndexes.length);
                                    },
                                    get filteredTotalCount() {
                                        return this.filteredIndexes.reduce((sum, idx) => sum + this.rows[idx].count, 0);
                                    },
                                    get hasActiveFilter() {
                                        return this.keyword.trim() !== '' || this.selectedJenis !== '' || this.selectedLevel !== '' || this.selectedTahun !== '';
                                    },
                                    resetFilters() {
                                        this.keyword = '';
                                        this.selectedJenis = '';
                                        this.selectedLevel = '';
                                        this.selectedTahun = '';
                                        this.page = 1;
                                    },
                                    get filteredChartTotalPctFormatted() {
                                        return this.filteredTotalCount > 0 ? '100%' : '0%';
                                    },
                                    get filteredTotalPctFormatted() {
                                        if (!this.hasActiveFilter) return this.fullTotalPct;
                                        return this.filteredTotalCount > 0 ? '100%' : '0%';
                                    },
                                    get sortLabel() {
                                        if (this.sortMode === 'desc') return 'Terbanyak';
                                        if (this.sortMode === 'asc') return 'Terkecil';
                                        return 'Urutkan';
                                    },
                                    get exportUrl() {
                                        const params = new URLSearchParams();
                                        const q = this.keyword.trim();
                                        if (q) params.set('keyword', q);
                                        if (this.selectedJenis) params.set('jenis', this.selectedJenis);
                                        if (this.selectedLevel) params.set('level', this.selectedLevel);
                                        if (this.selectedTahun) params.set('tahun', this.selectedTahun);
                                        if (this.sortMode !== 'default') params.set('sort', this.sortMode);
                                        const qs = params.toString();
                                        return qs ? `${this.baseExportUrl}?${qs}` : this.baseExportUrl;
                                    },
                                    cycleSort() {
                                        if (this.sortMode === 'default') this.sortMode = 'desc';
                                        else if (this.sortMode === 'desc') this.sortMode = 'asc';
                                        else this.sortMode = 'default';
                                        this.page = 1;
                                        this.$nextTick(() => this.syncDomOrder());
                                    },
                                    syncDomOrder() {
                                        const tbody = this.$refs.detailLevelTbody;
                                        if (!tbody) return;
                                        const emptyRow = tbody.querySelector('[data-empty-row]');
                                        const map = {};
                                        tbody.querySelectorAll('tr[data-row-idx]').forEach((tr) => {
                                            map[tr.dataset.rowIdx] = tr;
                                        });
                                        const frag = document.createDocumentFragment();
                                        this.orderedIndexes.forEach((idx) => {
                                            if (map[String(idx)]) frag.appendChild(map[String(idx)]);
                                        });
                                        if (emptyRow) frag.appendChild(emptyRow);
                                        tbody.appendChild(frag);
                                    },
                                    goToPage(p) {
                                        if (typeof p === 'number' && p >= 1 && p <= this.totalPages) this.page = p;
                                    },
                                    prevPage() {
                                        if (this.currentPage > 1) this.page = this.currentPage - 1;
                                    },
                                    nextPage() {
                                        if (this.currentPage < this.totalPages) this.page = this.currentPage + 1;
                                    }
                                }" class="w-full bg-white p-6 shadow-lg rounded-2xl border border-gray-100">
                    <!-- Header + Filter Sejajar di Atas Diagram -->
                    <div
                        style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; padding-bottom: 14px; margin-bottom: 18px; border-bottom: 1px solid #e5e7eb;">
                        <div>
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                                <h3 class="text-base font-semibold text-[#006A71]" style="margin: 0;">
                                    Detail Persentase Level Rekognisi
                                </h3>
                                @if (!$rekognisiLevelDetail['is_empty'])
                                    <span
                                        style="display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; background-color: #E0F4F5; color: #006A71; border: 1px solid #9ACBD0;">
                                        Total: <strong style="margin: 0 3px;"
                                            x-text="filteredTotalCount">{{ $rekognisiLevelStats['total'] }}</strong> data (<span
                                            x-text="filteredChartTotalPctFormatted">{{ (int) round($rekognisiLevelStats['total_percentage']) }}%</span>)
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5" style="margin-bottom: 0;">
                                Ringkasan empat level dan rincian per jenis rekognisi berstatus <strong>Disetujui</strong>
                            </p>
                        </div>

                        @if (!$rekognisiLevelDetail['is_empty'])
                            <!-- Filter Bar Sejajar Header & di Atas Diagram -->
                            <div id="detailLevelFilterToolbar"
                                style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                                <!-- Input Pencarian -->
                                <div class="relative" style="width: 210px;">
                                    <input type="text" id="searchDetailLevelRekognisi" x-model="keyword" @input="page = 1"
                                        @keydown.enter.prevent="page = 1" placeholder="Cari Jenis Rekognisi"
                                        style="height: 36px; padding: 0 34px 0 12px;"
                                        class="w-full text-sm text-gray-700 bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#006A71] focus:ring-1 focus:ring-[#006A71] transition" />
                                    <button type="button" x-show="keyword.trim().length > 0" x-cloak
                                        @click="keyword = ''; page = 1" title="Hapus pencarian" aria-label="Hapus pencarian"
                                        style="position: absolute; top: 0; bottom: 0; right: 0; padding: 0 9px; background: transparent; border: none; cursor: pointer;"
                                        class="flex items-center justify-center text-gray-400 hover:text-gray-700 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                    <div x-show="keyword.trim().length === 0"
                                        style="position: absolute; top: 0; bottom: 0; right: 0; padding: 0 9px; pointer-events: none;"
                                        class="flex items-center justify-center">
                                        <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd"
                                                d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>

                                <!-- Filter Jenis Rekognisi -->
                                <select id="filterJenisDetailLevel" x-model="selectedJenis" @change="page = 1"
                                    autocomplete="off" style="height: 36px; min-width: 175px; padding: 0 10px;"
                                    class="text-sm text-gray-700 bg-white rounded-lg border-2 border-[#48A6A7] focus:outline-none focus:border-[#006A71]">
                                    <option value="">Semua Jenis Rekognisi</option>
                                    <option value="rekognisi">Rekognisi</option>
                                    <option value="rekognisi_lainnya">Rekognisi Lainnya</option>
                                    <option value="visiting_lecture">Visiting Lecture</option>
                                    <option value="penghargaan">Penghargaan</option>
                                    <option value="sertifikasi">Sertifikasi</option>
                                    <option value="publikasi">Publikasi</option>
                                </select>

                                <!-- Filter Level -->
                                <select id="filterLevelDetailLevel" x-model="selectedLevel" @change="page = 1"
                                    autocomplete="off" style="height: 36px; min-width: 155px; padding: 0 10px;"
                                    class="text-sm text-gray-700 bg-white rounded-lg border-2 border-[#48A6A7] focus:outline-none focus:border-[#006A71]">
                                    <option value="">Semua Level</option>
                                    <option value="internasional">Internasional</option>
                                    <option value="nasional">Nasional</option>
                                    <option value="regional">Regional / Wilayah</option>
                                    <option value="lokal">Lokal</option>
                                </select>

                                <!-- Filter Tahun -->
                                <select id="filterTahunDetailLevel" x-model="selectedTahun" @change="page = 1"
                                    autocomplete="off" style="height: 36px; min-width: 135px; padding: 0 10px;"
                                    class="text-sm text-gray-700 bg-white rounded-lg border-2 border-[#48A6A7] focus:outline-none focus:border-[#006A71]">
                                    <option value="">Semua Tahun</option>
                                    @foreach ($detailAvailableYears as $yr)
                                        <option value="{{ $yr }}">{{ $yr }}</option>
                                    @endforeach
                                </select>

                                <!-- Tombol Reset Filter -->
                                <button type="button" id="btnResetDetailLevelFilter" x-show="hasActiveFilter" x-cloak
                                    @click="resetFilters()"
                                    style="height: 36px; padding: 0 12px; font-size: 12.5px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer; white-space: nowrap;"
                                    class="inline-flex items-center justify-center hover:bg-red-100 transition">
                                    Reset Filter
                                </button>

                                <!-- Tombol Excel -->
                                <a id="btnExportDetailLevelExcel" :href="exportUrl"
                                    href="{{ route('home.export-detail-level') }}" style="height: 36px;"
                                    class="inline-flex items-center justify-center gap-1.5 bg-[#5F9AB8] hover:bg-[#457B9D] text-white text-sm font-medium px-3.5 rounded-lg transition duration-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Excel</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    @if ($rekognisiLevelDetail['is_empty'])
                        <div id="detailPersentaseLevelEmptyState"
                            class="py-6 px-4 text-center bg-gray-50 rounded-xl border border-dashed border-gray-300">
                            <p class="text-sm font-medium text-gray-700" style="margin: 0;">Belum ada data detail persentase level rekognisi</p>
                            <p class="text-xs text-gray-500 mt-1" style="margin-bottom: 0;">Data akan muncul setelah terdapat rekognisi bertingkat yang berstatus Disetujui.</p>
                        </div>
                    @else
                        <!-- 1. Grafik Doughnut + Ringkasan Persentase 4 Level dengan Progress Bar (Dinamis Mengikuti Filter) -->
                        <div class="flex flex-col md:flex-row items-center gap-6 mb-5">
                            <!-- Doughnut Chart -->
                            <div
                                style="display: flex; flex-direction: column; align-items: center; justify-content: center; flex-shrink: 0;">
                                <div style="position: relative; width: 165px; height: 165px;">
                                    <canvas id="rekognisiLevelDetailChart" width="165" height="165"></canvas>
                                    <div
                                        style="pointer-events: none; position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                        <span id="detailLevelChartCenterTotal"
                                            style="font-size: 24px; font-weight: 700; color: #006A71; line-height: 1;"
                                            x-text="filteredTotalCount">{{ $rekognisiLevelStats['total'] }}</span>
                                        <span
                                            style="font-size: 11px; font-weight: 500; color: #6b7280; margin-top: 4px;">Disetujui</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Grid 4 Level (2x2 di desktop agar sejajar rapi dengan grafik doughnut) -->
                            <div id="detailLevelSummaryGrid" class="flex-1 w-full grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($rekognisiLevelStats['levels'] as $level)
                                    <div
                                        style="padding: 12px 14px; border-radius: 12px; border: 1px solid #E2E8F0; background-color: #F8FAFC;">
                                        <div
                                            style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px;">
                                            <span style="display: inline-flex; align-items: center; gap: 7px; min-width: 0;">
                                                <span
                                                    style="width: 9px; height: 9px; border-radius: 9999px; flex-shrink: 0; background-color: {{ $level['color'] }};"></span>
                                                <span
                                                    style="font-size: 12.5px; font-weight: 600; color: #1F2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $level['label'] }}</span>
                                            </span>
                                            <span
                                                style="display: inline-flex; align-items: center; justify-content: center; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 700; background-color: {{ $level['bg_soft'] }}; color: {{ $level['color'] }}; flex-shrink: 0;"
                                                x-text="levelStat('{{ $level['key'] }}').percentage_formatted">
                                                {{ $level['percentage_formatted'] }}
                                            </span>
                                        </div>
                                        <div
                                            style="width: 100%; background-color: #E5E7EB; border-radius: 9999px; height: 7px; overflow: hidden; margin-bottom: 6px;">
                                            <div style="height: 7px; border-radius: 9999px; width: {{ $level['percentage'] }}%; background-color: {{ $level['color'] }}; transition: width 0.25s ease;"
                                                :style="'height: 7px; border-radius: 9999px; transition: width 0.25s ease; background-color: {{ $level['color'] }}; width: ' + levelStat('{{ $level['key'] }}').percentage + '%;'">
                                            </div>
                                        </div>
                                        <div style="font-size: 11.5px; color: #64748B;">
                                            <strong style="color: #1F2937;"
                                                x-text="levelStat('{{ $level['key'] }}').count">{{ $level['count'] }}</strong> data
                                            disetujui
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <script>
                            window._latestDetailLevelStats = @json($rekognisiLevelStats['levels']);
                            window._latestDetailLevelTotal = {{ (int) ($rekognisiLevelStats['total'] ?? 0) }};

                            window.initOrUpdateRekognisiLevelDetailChart = function (customLevels, customTotal) {
                                if (Array.isArray(customLevels)) {
                                    window._latestDetailLevelStats = customLevels;
                                }
                                if (typeof customTotal === 'number') {
                                    window._latestDetailLevelTotal = customTotal;
                                }

                                const detailCanvas = document.getElementById('rekognisiLevelDetailChart');
                                if (!detailCanvas || detailCanvas.offsetParent === null) return;

                                const stats = window._latestDetailLevelStats || [];
                                const total = window._latestDetailLevelTotal ?? stats.reduce((s, item) => s + (item.count || 0), 0);
                                const isZero = total <= 0;

                                const labels = isZero ? ['Tidak ada data'] : stats.map(item => item.label);
                                const dataValues = isZero ? [100] : stats.map(item => item.percentage);
                                const bgColors = isZero ? ['#E5E7EB'] : stats.map(item => item.color);

                                if (window.rekognisiLevelDetailDoughnutChart) {
                                    const chart = window.rekognisiLevelDetailDoughnutChart;
                                    chart.data.labels = labels;
                                    chart.data.datasets[0].data = dataValues;
                                    chart.data.datasets[0].backgroundColor = bgColors;
                                    chart.resize();
                                    chart.update();
                                    return;
                                }

                                window.rekognisiLevelDetailDoughnutChart = new Chart(detailCanvas.getContext('2d'), {
                                    type: 'doughnut',
                                    data: {
                                        labels: labels,
                                        datasets: [{
                                            data: dataValues,
                                            backgroundColor: bgColors,
                                            borderColor: '#ffffff',
                                            borderWidth: 3,
                                            hoverOffset: 6
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        cutout: '64%',
                                        plugins: {
                                            legend: {
                                                display: false
                                            },
                                            tooltip: {
                                                backgroundColor: '#006A71',
                                                titleColor: '#ffffff',
                                                bodyColor: '#ffffff',
                                                padding: 10,
                                                callbacks: {
                                                    label: function (context) {
                                                        const activeStats = window._latestDetailLevelStats || [];
                                                        const activeTotal = window._latestDetailLevelTotal ?? 0;
                                                        if (activeTotal <= 0) {
                                                            return ' Tidak ada data yang cocok dengan filter';
                                                        }
                                                        const item = activeStats[context.dataIndex];
                                                        if (!item) return '';
                                                        return ` ${item.label}: ${item.count} data (${item.percentage_formatted})`;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                });
                            };

                            document.addEventListener('DOMContentLoaded', function () {
                                setTimeout(() => {
                                    window.initOrUpdateRekognisiLevelDetailChart();
                                }, 140);
                            });
                        </script>

                        <!-- 2. Tabel Rincian Kombinasi Level & Jenis Rekognisi -->
                        <div id="detailLevelTableWrapper">
                            <div class="w-full overflow-x-auto">
                                <table class="w-full text-left border-collapse" style="min-width: 680px;">
                                    <thead>
                                        <tr style="background-color: #9ACBD0;">
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151; width: 52px;">
                                                No</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151;">
                                                Nama Lengkap</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151;">
                                                Jenis Rekognisi</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151;">
                                                Level</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151; text-align: center; width: 88px;">
                                                Tahun</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151; text-align: right;">
                                                Jumlah</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151; text-align: right;">
                                                Persentase</th>
                                            <th
                                                style="padding: 12px 14px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #374151; text-align: center; width: 84px;">
                                                Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody x-ref="detailLevelTbody" style="font-size: 13px;">
                                        @foreach ($rekognisiLevelDetail['rows'] as $row)
                                            <tr data-row-idx="{{ $loop->index }}" x-show="isRowVisible({{ $loop->index }})"
                                                style="border-bottom: 1px solid #F1F5F9;">
                                                <td style="padding: 11px 14px; color: #64748B; font-variant-numeric: tabular-nums;"
                                                    x-text="displayNumber({{ $loop->index }})">{{ $loop->iteration }}</td>
                                                <td style="padding: 11px 14px; font-weight: 500; color: #111827;">
                                                    {{ $dosenNamaLengkap }}
                                                </td>
                                                <td style="padding: 11px 14px; color: #374151;">{{ $row['jenis_label'] }}</td>
                                                <td
                                                    style="padding: 11px 14px; font-weight: 600; color: #1F2937; white-space: nowrap;">
                                                    <span style="display: inline-flex; align-items: center; gap: 7px;">
                                                        <span
                                                            style="width: 8px; height: 8px; border-radius: 9999px; flex-shrink: 0; background-color: {{ $row['level_color'] }};"></span>
                                                        <span>{{ $row['level_label'] }}</span>
                                                    </span>
                                                </td>
                                                <td
                                                    style="padding: 11px 14px; text-align: center; color: #374151; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                    {{ $row['tahun'] ?? '-' }}
                                                </td>
                                                <td
                                                    style="padding: 11px 14px; text-align: right; font-weight: 600; color: #1F2937; font-variant-numeric: tabular-nums;">
                                                    {{ $row['count'] }}
                                                </td>
                                                <td style="padding: 11px 14px; text-align: right; font-weight: 700; color: #006A71; font-variant-numeric: tabular-nums;"
                                                    x-text="rowPercentageFormatted({{ $loop->index }})">
                                                    {{ $row['percentage_formatted'] }}
                                                </td>
                                                <td style="padding: 11px 14px; text-align: center;">
                                                    <a href="{{ $row['action_url'] }}" title="{{ $row['action_title'] }}"
                                                        aria-label="{{ $row['action_title'] }}"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-gray-100 transition">
                                                        <svg class="w-5 h-5 text-[#5F9AB8] hover:text-[#457B9D] transition"
                                                            fill="currentColor" viewBox="0 0 20 20">
                                                            <path
                                                                d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                                        </svg>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr data-empty-row x-show="filteredIndexes.length === 0" x-cloak
                                            style="border-bottom: 1px solid #F1F5F9;">
                                            <td colspan="8"
                                                style="padding: 20px 14px; text-align: center; color: #64748B; font-size: 13px;">
                                                Tidak ada data rekognisi yang sesuai dengan filter yang dipilih.
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr style="background-color: #F8FAFC; border-top: 1px solid #E2E8F0;">
                                            <td colspan="5"
                                                style="padding: 11px 14px; font-size: 12.5px; font-weight: 700; color: #334155;">
                                                Total</td>
                                            <td style="padding: 11px 14px; text-align: right; font-size: 12.5px; font-weight: 700; color: #1F2937; font-variant-numeric: tabular-nums;"
                                                x-text="filteredTotalCount">{{ $rekognisiLevelDetail['total'] }}</td>
                                            <td style="padding: 11px 14px; text-align: right; font-size: 12.5px; font-weight: 700; color: #006A71; font-variant-numeric: tabular-nums;"
                                                x-text="filteredTotalPctFormatted">{{ $detailFullPctFormatted }}</td>
                                            <td style="padding: 11px 14px;"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Pagination & Sort Bar (mengikuti gaya tabel Rekognisi Dosen) -->
                            <div id="detailLevelPaginationBar" x-show="filteredIndexes.length > 0"
                                class="w-full flex flex-wrap items-center justify-between gap-3"
                                style="margin-top: 20px; padding-top: 14px; border-top: 1px solid #e5e7eb;">
                                <div style="font-size: 13px; color: #475569; font-weight: 500;">
                                    Menampilkan <span x-text="startItem"></span>&ndash;<span x-text="endItem"></span> dari <span
                                        x-text="filteredIndexes.length"></span> data
                                </div>
                                <div class="flex items-center gap-2.5 flex-wrap ml-auto">
                                    <button type="button" id="btnDetailLevelSort" @click="cycleSort()"
                                        title="Urutkan berdasarkan jumlah (Default / Terbanyak / Terkecil)"
                                        :style="sortMode !== 'default'
                                                                        ? 'display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; font-size: 12px; font-weight: 600; border-radius: 8px; background-color: #E0F4F5; color: #006A71; border: 1px solid #48A6A7; cursor: pointer; transition: all 0.15s ease; user-select: none;'
                                                                        : 'display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; font-size: 12px; font-weight: 600; border-radius: 8px; background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1; cursor: pointer; transition: all 0.15s ease; user-select: none;'">
                                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor"
                                            stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                        </svg>
                                        <span x-text="sortLabel">Urutkan</span>
                                    </button>

                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <!-- Prev -->
                                        <button type="button" id="btnDetailLevelPrev" aria-label="Halaman sebelumnya"
                                            @click="prevPage()" :disabled="currentPage <= 1"
                                            :style="`display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; font-size: 13px; font-weight: 600; border-radius: 8px; background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1; transition: all 0.15s ease; user-select: none; cursor: ${currentPage <= 1 ? 'not-allowed' : 'pointer'}; opacity: ${currentPage <= 1 ? '0.45' : '1'};`">
                                            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor"
                                                stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                            </svg>
                                        </button>

                                        <!-- Page Numbers -->
                                        <template x-for="(p, pIdx) in pageNumbers" :key="`${p}-${pIdx}`">
                                            <span>
                                                <template x-if="p === '...'">
                                                    <span
                                                        style="padding: 0 4px; font-size: 13px; color: #94a3b8; user-select: none;">&hellip;</span>
                                                </template>
                                                <template x-if="p !== '...'">
                                                    <button type="button" @click="goToPage(p)" :aria-label="`Halaman ${p}`"
                                                        x-text="p"
                                                        :style="p === currentPage
                                                                                        ? 'display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; font-size: 13px; font-weight: 600; border-radius: 8px; background-color: #006A71; color: #ffffff; border: 1px solid #006A71; cursor: pointer; transition: all 0.15s ease; user-select: none;'
                                                                                        : 'display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; font-size: 13px; font-weight: 600; border-radius: 8px; background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1; cursor: pointer; transition: all 0.15s ease; user-select: none;'">
                                                    </button>
                                                </template>
                                            </span>
                                        </template>

                                        <!-- Next -->
                                        <button type="button" id="btnDetailLevelNext" aria-label="Halaman berikutnya"
                                            @click="nextPage()" :disabled="currentPage >= totalPages"
                                            :style="`display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; font-size: 13px; font-weight: 600; border-radius: 8px; background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1; transition: all 0.15s ease; user-select: none; cursor: ${currentPage >= totalPages ? 'not-allowed' : 'pointer'}; opacity: ${currentPage >= totalPages ? '0.45' : '1'};`">
                                            <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor"
                                                stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        <!-- Tabel Data Dosen -->
        @if (in_array(Auth::user()->role, ['admin', 'penanggung_jawab']))
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold text-gray-700">Data Dosen</h2>
                    <a href="/kelola-dosen" class="text-sm text-[#006A71] font-semibold hover:underline">Lihat
                        semua</a>

                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-700">
                        <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                            <tr>
                                <th scope="col" class="px-4 py-3">No</th>
                                <th scope="col" class="px-4 py-3">Nama Lengkap</th>
                                <th scope="col" class="px-4 py-3">NIP</th>
                                <th scope="col" class="px-4 py-3">Fakultas</th>
                                <th scope="col" class="px-4 py-3">Program Studi</th>
                                <th scope="col" class="px-4 py-3">Nomer Telepon</th>
                                <th scope="col" class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dosen as $data)
                                <tr class="bg-white border-b">
                                    <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $data->nama_lengkap }}</td>
                                    <td class="px-4 py-3">{{ $data->nip }}</td>
                                    <td class="px-4 py-3">{{ $data->fakultas }}</td>
                                    <td class="px-4 py-3">{{ $data->prodi }}</td>
                                    <td class="px-4 py-3">{{ $data->no_telepon }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-start gap-3">
                                            <!-- Button View -->
                                            <a href="{{ url('/detail-dosen/' . $data->id) }}"
                                                class="relative group flex items-center justify-center w-10 h-10">
                                                <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path
                                                        d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                                </svg>
                                                <span
                                                    class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                    Lihat
                                                </span>
                                            </a>

                                            <!-- Button Delete (Khusus Admin) -->
                                            @if (Auth::user()->role === 'admin')
                                                <button class="relative group flex items-center justify-center w-10 h-10"
                                                    onclick="deleteDataDosen('{{ $data->user_id }}')">
                                                    <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition"
                                                        fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd"
                                                            d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                    <span
                                                        class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                        Hapus
                                                    </span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Modal Pilih Kategori Kartu Rekognisi Disetujui -->
        <div id="pilihKategoriCardModal" x-show="modalKategoriOpen" x-cloak
            @keydown.escape.window="modalKategoriOpen = false" @click.self="modalKategoriOpen = false"
            class="fixed inset-0 z-50 flex justify-center items-center w-full h-full p-4"
            style="background-color: rgba(0, 0, 0, 0.4); backdrop-filter: blur(2px);">
            <div class="relative flex flex-col"
                style="width: 440px; max-width: 94vw; border-radius: 24px; background-color: #ffffff; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #f1f5f9; overflow: hidden; margin: auto;">

                <!-- Modal Header -->
                <div
                    style="display: flex; align-items: flex-start; justify-content: space-between; padding: 22px 24px 16px 24px; border-bottom: 1px solid #f1f5f9;">
                    <div style="padding-right: 8px;">
                        <h3 style="font-size: 18px; font-weight: 700; color: #006A71; line-height: 1.3; margin: 0;">
                            Pilih Kategori Rekognisi
                        </h3>
                        <p
                            style="font-size: 12px; color: #64748b; margin-top: 4px; margin-bottom: 0; line-height: 1.4;">
                            Aktifkan jenis rekognisi yang ingin ditampilkan di kartu dashboard Anda
                        </p>
                    </div>
                    <button type="button" @click="modalKategoriOpen = false"
                        style="width: 36px; height: 36px; min-width: 36px; border-radius: 50%; background-color: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; cursor: pointer; border: none; transition: all 0.2s ease; margin-left: 12px; flex-shrink: 0;"
                        onmouseover="this.style.backgroundColor='#e2e8f0'; this.style.color='#1e293b';"
                        onmouseout="this.style.backgroundColor='#f1f5f9'; this.style.color='#64748b';" title="Tutup">
                        <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Tombol Aksi Cepat -->
                <div
                    style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 20px; background-color: #f8fafc; border-bottom: 1px solid #f1f5f9;">
                    <span style="font-size: 12px; font-weight: 600; color: #475569;"
                        x-text="`${selectedCards.length} dari ${allCardKeys.length} aktif`"></span>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <button type="button" @click="selectAllCards()"
                            style="padding: 5px 10px; font-size: 11px; font-weight: 600; color: #006A71; background-color: #E0F4F5; border: 1px solid rgba(0, 106, 113, 0.25); border-radius: 8px; cursor: pointer;">
                            Pilih Semua
                        </button>
                        <button type="button" @click="resetDefaultCards()"
                            style="padding: 5px 10px; font-size: 11px; font-weight: 600; color: #475569; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                            Default (5)
                        </button>
                        <button type="button" @click="clearAllCards()"
                            style="padding: 5px 10px; font-size: 11px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer;">
                            Kosongkan
                        </button>
                    </div>
                </div>

                <!-- Daftar 10 Kategori -->
                <div id="pilihKategoriScrollArea" style="padding: 16px 20px; max-height: 360px; overflow-y: auto;">
                    @foreach ($approvedCards as $card)
                        <button type="button" @click="toggleCard('{{ $card['key'] }}')"
                            style="width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-radius: 16px; border: 1px solid transparent; cursor: pointer; transition: all 0.2s ease; outline: none; margin-bottom: 10px;"
                            :style="isCardSelected('{{ $card['key'] }}')
                                            ? { backgroundColor: '#f0fdfa', borderColor: '#99f6e4', opacity: '1' }
                                            : { backgroundColor: '#f8fafc', borderColor: 'transparent', opacity: '0.72' }">
                            <div style="display: flex; align-items: center; gap: 12px; min-width: 0; padding-right: 8px;">
                                <span
                                    style="width: 12px; height: 12px; min-width: 12px; border-radius: 4px; background-color: {{ $card['color'] }}; display: inline-block; flex-shrink: 0;"></span>
                                <span
                                    style="font-size: 14px; font-weight: 600; text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                    :style="{ color: isCardSelected('{{ $card['key'] }}') ? '#0f172a' : '#64748b' }">
                                    {{ $card['label'] }}
                                </span>
                            </div>

                            <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0;">
                                <span
                                    style="display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 26px; padding: 0 8px; font-size: 12px; font-weight: 700; color: #006A71; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                    {{ $card['count'] }}
                                </span>
                                <!-- Toggle Switch -->
                                <div style="width: 44px; height: 24px; min-width: 44px; border-radius: 9999px; padding: 2px; display: flex; align-items: center; transition: background-color 0.2s ease;"
                                    :style="{ backgroundColor: isCardSelected('{{ $card['key'] }}') ? '#006A71' : '#cbd5e1' }">
                                    <div style="width: 20px; height: 20px; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.25); transition: transform 0.2s ease;"
                                        :style="{ transform: isCardSelected('{{ $card['key'] }}') ? 'translateX(20px)' : 'translateX(0px)' }">
                                    </div>
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>

                <!-- Modal Footer -->
                <div
                    style="display: flex; align-items: center; justify-content: space-between; padding: 14px 24px; border-top: 1px solid #f1f5f9; background-color: #ffffff;">
                    <span style="font-size: 12px; color: #64748b;">
                        Pilihan tersimpan otomatis di browser
                    </span>
                    <button type="button" @click="modalKategoriOpen = false"
                        style="padding: 9px 24px; font-size: 14px; font-weight: 700; color: #ffffff; background-color: #006A71; border-radius: 12px; border: none; cursor: pointer; transition: all 0.2s ease;"
                        onmouseover="this.style.backgroundColor='#004f55';"
                        onmouseout="this.style.backgroundColor='#006A71';">
                        Selesai
                    </button>
                </div>
            </div>
        </div>
    </main>


    @if ($showChartPanel)
        <!-- Expanded Popup Grafik Rekognisi (Landscape View) -->
        <div id="detailGrafikModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modalGrafikTitle"
            aria-hidden="true" onclick="if(event.target === this) closeModalDetailGrafik()"
            class="hidden grafik-modal-overlay">
            <div class="grafik-modal-dialog" onclick="event.stopPropagation()">
                @php
                    $countRekognisi = array_sum(array_intersect_key($rekognisiByYear, array_flip($years)));
                    $countPublikasi = array_sum(array_intersect_key($publikasiByYear, array_flip($years)));
                    $countHki = array_sum(array_intersect_key($hkiByYear, array_flip($years)));
                    $countPenelitian = array_sum(array_intersect_key($penelitianByYear, array_flip($years)));
                    $countPengabdian = array_sum(array_intersect_key($pengabdianByYear, array_flip($years)));
                    $countRekognisiLainnya = array_sum(array_intersect_key($rekognisiLainnyaByYear, array_flip($years)));
                    $countVisitingLecture = array_sum(array_intersect_key($visitingLectureByYear, array_flip($years)));
                    $countPenghargaan = array_sum(array_intersect_key($penghargaanByYear, array_flip($years)));
                    $countSertifikasi = array_sum(array_intersect_key($sertifikasiByYear, array_flip($years)));
                    $countAnggotaProfesi = array_sum(array_intersect_key($anggotaProfesiByYear, array_flip($years)));

                    $legendItems = [
                        ['index' => 0, 'name' => 'Rekognisi', 'color' => '#6C5B7B', 'count' => $countRekognisi],
                        ['index' => 1, 'name' => 'Publikasi', 'color' => '#2A9D8F', 'count' => $countPublikasi],
                        ['index' => 2, 'name' => 'HKI', 'color' => '#E76F51', 'count' => $countHki],
                        ['index' => 3, 'name' => 'Penelitian', 'color' => '#E9C46A', 'count' => $countPenelitian],
                        ['index' => 4, 'name' => 'Pengabdian', 'color' => '#5F9AB8', 'count' => $countPengabdian],
                        ['index' => 5, 'name' => 'Rekognisi Lainnya', 'color' => '#9D4EDD', 'count' => $countRekognisiLainnya],
                        ['index' => 6, 'name' => 'Visiting Lecture', 'color' => '#0284C7', 'count' => $countVisitingLecture],
                        ['index' => 7, 'name' => 'Penghargaan', 'color' => '#F59E0B', 'count' => $countPenghargaan],
                        ['index' => 8, 'name' => 'Sertifikasi', 'color' => '#10B981', 'count' => $countSertifikasi],
                        ['index' => 9, 'name' => 'Anggota Profesi', 'color' => '#006A71', 'count' => $countAnggotaProfesi],
                    ];

                    foreach (($dynamicChartJsPayload ?? []) as $dynIdx => $dynItem) {
                        $legendItems[] = [
                            'index' => 10 + $dynIdx,
                            'name' => $dynItem['name'],
                            'color' => $dynItem['color'],
                            'count' => $dynItem['count'],
                        ];
                    }

                    $legendSplitCount = (int) ceil(count($legendItems) / 2);
                    $totalSemuaRekognisi = array_sum(array_column($legendItems, 'count'));
                    $initialActiveCategories = count(array_filter($legendItems, fn($item) => ($item['count'] ?? 0) > 0));
                @endphp

                <!-- A. Header Popup -->
                <div
                    style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 24px; border-bottom: 1px solid #e2e8f0; background-color: #ffffff; flex-shrink: 0;">
                    <div style="min-width: 0;">
                        <h3 id="modalGrafikTitle"
                            style="font-size: 19px; font-weight: 700; color: #006A71; line-height: 1.3; margin: 0;">
                            {{ $uiConfig['chart_title'] }} ({{ min($years) }}–{{ max($years) }})
                        </h3>
                        <p style="font-size: 12px; color: #64748b; margin: 3px 0 0 0;">
                            Tampilan diperbesar — atur periode tahun atau sembunyikan/tampilkan kategori di bawah grafik
                        </p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                        <button type="button" id="btnMinimizeGrafikModal" onclick="closeModalDetailGrafik()"
                            class="grafik-expand-btn" aria-label="Perkecil Grafik" title="Perkecil Grafik (Esc)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Konten Scrollable Popup -->
                <div id="detailGrafikScrollAreaDashboard" class="grafik-modal-body">
                    <!-- 1. Filter Periode Tahun (Atas — Tepat di Bawah Header) -->
                    <div class="grafik-period-wrap">
                        <div class="grafik-period-bar">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <svg style="width: 17px; height: 17px; color: #006A71; flex-shrink: 0;" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Filter Periode
                                    Tahun</span>
                            </div>
                            <div class="grafik-period-controls">
                                <div id="fieldTahunAwal" class="grafik-period-field">
                                    <label for="tahunAwal" class="grafik-period-label">Tahun Mulai</label>
                                    <input type="number" id="tahunAwal" min="2000" max="2099" value="{{ min($years) }}"
                                        class="grafik-period-input" />
                                    <svg style="width: 16px; height: 16px; color: #94a3b8; margin-right: 10px; flex-shrink: 0;"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div id="fieldTahunAkhir" class="grafik-period-field">
                                    <label for="tahunAkhir" class="grafik-period-label">Tahun Akhir</label>
                                    <input type="number" id="tahunAkhir" min="{{ min($years) }}" max="2099"
                                        value="{{ max($years) }}" class="grafik-period-input" />
                                    <svg style="width: 16px; height: 16px; color: #94a3b8; margin-right: 10px; flex-shrink: 0;"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <p id="periodeValidationMsg" class="hidden" role="alert"
                            style="font-size: 12px; font-weight: 600; color: #dc2626; margin: 6px 4px 0 4px;"></p>
                    </div>

                    <!-- 2. Grafik Utama (Tengah) -->
                    <div class="grafik-expanded-chart-box">
                        <canvas id="rekognisiChartExpanded"></canvas>
                    </div>

                    <!-- 3. Keterangan Warna / Jenis Rekognisi (Bawah — Collapsible) -->
                    <div class="grafik-collapsible-card">
                        <button type="button" id="btnToggleDetailKategori" onclick="toggleDetailKategoriPanel()"
                            aria-expanded="false" aria-controls="panelDetailKategoriContent"
                            class="grafik-collapsible-trigger">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <svg style="width: 20px; height: 20px; color: #006A71; flex-shrink: 0;" fill="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M12 2C6.49 2 2 6.03 2 11c0 2.79 1.69 5.28 4.31 6.72.77.42 1.19 1.24 1.07 2.11-.14 1.05.68 2.17 1.87 2.17h1.25c1.1 0 2-.9 2-2 0-.55.45-1 1-1h.5c4.42 0 8-3.58 8-8 0-4.97-4.49-9-10-9zm-4.5 9c-.83 0-1.5-.67-1.5-1.5S6.67 8 7.5 8 9 8.67 9 9.5 8.33 11 7.5 11zm3-3C9.67 8 9 7.33 9 6.5S9.67 5 10.5 5 12 5.67 12 6.5 11.33 8 10.5 8zm4 0c-.83 0-1.5-.67-1.5-1.5S13.67 5 14.5 5s1.5.67 1.5 1.5S15.33 8 14.5 8zm3 3c-.83 0-1.5-.67-1.5-1.5S16.67 8 17.5 8s1.5.67 1.5 1.5S18.33 11 17.5 11z" />
                                </svg>
                                <span style="font-size: 14px; font-weight: 700; color: #0f172a;">Keterangan Warna / Jenis
                                    Rekognisi</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0; flex-wrap: wrap;">
                                <span id="detailKategoriActiveCount"
                                    style="font-size: 11.5px; font-weight: 600; color: #006A71; background-color: #E0F4F5; padding: 3px 10px; border-radius: 9999px;">
                                    {{ $initialActiveCategories }} / {{ count($legendItems) }} kategori tampil
                                </span>
                                <span style="font-size: 12.5px; font-weight: 600; color: #475569;">
                                    Total: <strong id="modal-total-count"
                                        style="color: #006A71; font-size: 13.5px;">{{ $totalSemuaRekognisi }}</strong>
                                </span>
                                <svg class="grafik-collapsible-chevron" fill="none" stroke="currentColor" stroke-width="2.4"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </button>

                        <div id="panelDetailKategoriContent" class="grafik-collapsible-content">
                            <div class="grafik-collapsible-inner">
                                <div class="grafik-legend-columns">
                                    @foreach ([array_slice($legendItems, 0, $legendSplitCount), array_slice($legendItems, $legendSplitCount)] as $colItems)
                                        <div class="grafik-legend-col">
                                            @foreach ($colItems as $item)
                                                @php $isItemOn = ($item['count'] ?? 0) > 0; @endphp
                                                <button type="button" onclick="toggleDataset({{ $item['index'] }})"
                                                    id="legend-btn-{{ $item['index'] }}"
                                                    aria-pressed="{{ $isItemOn ? 'true' : 'false' }}"
                                                    title="Klik untuk sembunyikan / tampilkan {{ $item['name'] }}"
                                                    class="grafik-legend-item">
                                                    <div
                                                        style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                                                        <span id="legend-color-{{ $item['index'] }}"
                                                            style="width: 14px; height: 14px; min-width: 14px; border-radius: 9999px; background-color: {{ $item['color'] }}; transition: all 0.2s ease; display: inline-block; flex-shrink: 0;"></span>
                                                        <span id="legend-text-{{ $item['index'] }}"
                                                            style="font-size: 13.5px; font-weight: 500; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; transition: all 0.2s ease;">
                                                            {{ $item['name'] }}
                                                        </span>
                                                    </div>

                                                    <div style="display: flex; align-items: center; gap: 14px; flex-shrink: 0;">
                                                        <!-- Jumlah data kategori (tetap tampil walau 0 atau di-hide) -->
                                                        <span
                                                            style="font-size: 13px; font-weight: 500; color: #334155; white-space: nowrap;">
                                                            <span id="legend-count-{{ $item['index'] }}"
                                                                style="font-weight: 600;">{{ $item['count'] }}</span> data
                                                        </span>
                                                        <!-- Kontrol Hide/Show Switch (otomatis ON jika data > 0, OFF jika 0) -->
                                                        <div id="legend-switch-{{ $item['index'] }}"
                                                            style="width: 42px; height: 24px; min-width: 42px; border-radius: 9999px; background-color: {{ $isItemOn ? '#006A71' : '#cbd5e1' }}; padding: 3px; display: flex; align-items: center; transition: background-color 0.2s ease;">
                                                            <div id="legend-knob-{{ $item['index'] }}"
                                                                style="width: 18px; height: 18px; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.22); transform: translateX({{ $isItemOn ? '18px' : '0px' }}); transition: transform 0.2s ease;">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

</body>

</html>