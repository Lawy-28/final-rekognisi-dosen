{{-- Komponen Modal Avatar Picker ala Discord & Crop Editor 1:1 (512x512) --}}
<style>
    .ap-overlay {
        position: fixed;
        inset: 0;
        z-index: 9990;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background-color: rgba(15, 23, 42, 0.62);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .ap-overlay.is-open {
        display: flex;
        opacity: 1;
    }

    .ap-dialog {
        position: relative;
        width: 100%;
        max-width: 560px;
        max-height: calc(100vh - 32px);
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.28), 0 0 0 1px rgba(15, 23, 42, 0.06);
        overflow: hidden;
        transform: translateY(8px) scale(0.985);
        transition: transform 0.2s ease;
    }

    .ap-overlay.is-open .ap-dialog {
        transform: translateY(0) scale(1);
    }

    .ap-dialog.is-crop-mode {
        max-width: 640px;
    }

    .ap-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 20px 24px 16px;
        border-bottom: 1px solid #E5E7EB;
        background: #ffffff;
    }

    .ap-title {
        margin: 0;
        font-size: 1.125rem;
        font-weight: 700;
        color: #111827;
        line-height: 1.35;
    }

    .ap-subtitle {
        margin: 4px 0 0;
        font-size: 0.8125rem;
        color: #6B7280;
        line-height: 1.45;
    }

    .ap-close-btn {
        flex-shrink: 0;
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        border: 1px solid transparent;
        background: #F3F4F6;
        color: #4B5563;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .ap-close-btn:hover {
        background: #E5E7EB;
        color: #111827;
    }

    .ap-body {
        padding: 20px 24px;
        overflow-y: auto;
        overscroll-behavior: contain;
        flex: 1 1 auto;
    }

    .ap-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 24px;
        border-top: 1px solid #E5E7EB;
        background: #F9FAFB;
        flex-wrap: wrap;
    }

    .ap-footer-right {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-left: auto;
    }

    /* Status Alert */
    .ap-alert {
        display: none;
        align-items: flex-start;
        gap: 10px;
        padding: 11px 14px;
        border-radius: 10px;
        font-size: 0.8125rem;
        line-height: 1.45;
        margin-bottom: 16px;
    }

    .ap-alert.is-visible {
        display: flex;
    }

    .ap-alert.is-error {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #991B1B;
    }

    .ap-alert.is-success {
        background: #ECFDF5;
        border: 1px solid #A7F3D0;
        color: #065F46;
    }

    .ap-alert.is-info {
        background: #F0F9FA;
        border: 1px solid #9ACBD0;
        color: #006A71;
    }

    /* Current Avatar Card */
    .ap-current-card {
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 16px;
        border-radius: 12px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        margin-bottom: 20px;
    }

    .ap-current-circle {
        width: 80px;
        height: 80px;
        min-width: 80px;
        border-radius: 9999px;
        overflow: hidden;
        border: 3px solid #48A6A7;
        background: #CBD5E1;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(72, 166, 167, 0.18);
    }

    .ap-current-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        display: block;
    }

    .ap-current-info {
        flex: 1 1 auto;
        min-width: 0;
    }

    .ap-current-label {
        font-size: 0.875rem;
        font-weight: 600;
        color: #1F2937;
        margin: 0 0 4px;
    }

    .ap-current-hint {
        font-size: 0.75rem;
        color: #6B7280;
        margin: 0 0 12px;
        line-height: 1.4;
    }

    /* Buttons */
    .ap-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.25;
        cursor: pointer;
        border: 1px solid transparent;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }

    .ap-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .ap-btn-primary {
        background: #48A6A7;
        color: #ffffff;
    }

    .ap-btn-primary:hover:not(:disabled) {
        background: #006A71;
    }

    .ap-btn-secondary {
        background: #ffffff;
        color: #374151;
        border-color: #D1D5DB;
    }

    .ap-btn-secondary:hover:not(:disabled) {
        background: #F3F4F6;
    }

    .ap-btn-ghost {
        background: transparent;
        color: #4B5563;
        border-color: transparent;
        padding-left: 10px;
        padding-right: 10px;
    }

    .ap-btn-ghost:hover:not(:disabled) {
        background: #E5E7EB;
        color: #111827;
    }

    /* Recent Avatars Section */
    .ap-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .ap-section-title {
        font-size: 0.8125rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #4B5563;
        margin: 0;
    }

    .ap-badge {
        font-size: 0.725rem;
        font-weight: 600;
        color: #006A71;
        background: #E6F4F4;
        padding: 2px 9px;
        border-radius: 9999px;
    }

    .ap-recent-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 12px;
    }

    .ap-recent-item {
        position: relative;
        aspect-ratio: 1 / 1;
        width: 100%;
        padding: 0;
        border-radius: 9999px;
        border: 3px solid #E5E7EB;
        background: #F3F4F6;
        overflow: visible;
        cursor: pointer;
        transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ap-recent-item:hover:not(:disabled) {
        transform: translateY(-2px);
        border-color: #9ACBD0;
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.12);
    }

    .ap-recent-item.is-active {
        border-color: #48A6A7;
        box-shadow: 0 0 0 3px rgba(72, 166, 167, 0.25);
    }

    .ap-recent-item:disabled {
        cursor: wait;
        opacity: 0.7;
    }

    .ap-recent-thumb {
        width: 100%;
        height: 100%;
        border-radius: 9999px;
        overflow: hidden;
        display: block;
    }

    .ap-recent-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        display: block;
    }

    .ap-active-check {
        position: absolute;
        right: -2px;
        bottom: -2px;
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        background: #48A6A7;
        color: #ffffff;
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    }

    .ap-item-spinner {
        position: absolute;
        inset: 0;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.48);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
    }

    .ap-skeleton {
        aspect-ratio: 1 / 1;
        border-radius: 9999px;
        background: linear-gradient(90deg, #F3F4F6 25%, #E5E7EB 50%, #F3F4F6 75%);
        background-size: 200% 100%;
        animation: apShimmer 1.3s infinite linear;
    }

    @keyframes apShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .ap-empty-state {
        padding: 22px 16px;
        border: 1.5px dashed #CBD5E1;
        border-radius: 12px;
        background: #F8FAFC;
        text-align: center;
        color: #64748B;
        font-size: 0.8125rem;
        line-height: 1.5;
    }

    /* Crop Editor Layout */
    .ap-crop-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 170px;
        gap: 24px;
        align-items: start;
    }

    .ap-crop-stage-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
    }

    .ap-crop-viewport {
        position: relative;
        width: 280px;
        height: 280px;
        max-width: 100%;
        aspect-ratio: 1 / 1;
        border-radius: 12px;
        overflow: hidden;
        background: #0F172A;
        cursor: grab;
        user-select: none;
        -webkit-user-select: none;
        touch-action: none;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.12), 0 8px 20px rgba(15, 23, 42, 0.16);
    }

    .ap-crop-viewport.is-dragging {
        cursor: grabbing;
    }

    .ap-crop-canvas {
        width: 100%;
        height: 100%;
        display: block;
    }

    .ap-crop-mask {
        position: absolute;
        inset: 0;
        pointer-events: none;
    }

    .ap-crop-hint {
        font-size: 0.75rem;
        color: #6B7280;
        margin: 0;
        text-align: center;
    }

    /* Zoom Slider */
    .ap-zoom-row {
        width: 100%;
        max-width: 280px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ap-zoom-btn {
        width: 30px;
        height: 30px;
        flex-shrink: 0;
        border-radius: 8px;
        border: 1px solid #D1D5DB;
        background: #ffffff;
        color: #374151;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-weight: 700;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .ap-zoom-btn:hover:not(:disabled) {
        background: #F3F4F6;
        border-color: #9CA3AF;
    }

    .ap-zoom-slider {
        flex: 1 1 auto;
        accent-color: #48A6A7;
        cursor: pointer;
        height: 6px;
    }

    .ap-zoom-value {
        min-width: 42px;
        text-align: right;
        font-size: 0.75rem;
        font-weight: 600;
        color: #374151;
        font-variant-numeric: tabular-nums;
    }

    /* Live Preview Side Panel */
    .ap-preview-panel {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
        padding: 16px 12px;
        border-radius: 12px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
    }

    .ap-preview-title {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #4B5563;
        margin: 0;
    }

    .ap-live-circle-lg {
        width: 104px;
        height: 104px;
        border-radius: 9999px;
        overflow: hidden;
        border: 3px solid #48A6A7;
        background: #CBD5E1;
        box-shadow: 0 4px 12px rgba(72, 166, 167, 0.2);
    }

    .ap-live-circle-sm {
        width: 44px;
        height: 44px;
        border-radius: 9999px;
        overflow: hidden;
        border: 2px solid #9ACBD0;
        background: #CBD5E1;
    }

    .ap-live-circle-lg canvas,
    .ap-live-circle-sm canvas {
        width: 100%;
        height: 100%;
        display: block;
    }

    .ap-preview-meta {
        font-size: 0.725rem;
        color: #64748B;
        background: #ffffff;
        border: 1px solid #E2E8F0;
        padding: 4px 10px;
        border-radius: 9999px;
        font-weight: 500;
    }

    /* Spinner animation */
    .ap-spin {
        animation: apSpin 0.8s linear infinite;
    }

    @keyframes apSpin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    /* Responsive adjustments */
    @media (max-width: 640px) {
        .ap-overlay {
            padding: 10px;
        }

        .ap-dialog {
            max-height: calc(100vh - 20px);
            border-radius: 14px;
        }

        .ap-header {
            padding: 16px 18px 14px;
        }

        .ap-body {
            padding: 16px 18px;
        }

        .ap-footer {
            padding: 12px 18px;
        }

        .ap-current-card {
            flex-direction: column;
            text-align: center;
            gap: 12px;
        }

        .ap-recent-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            max-width: 280px;
            margin: 0 auto;
        }

        .ap-crop-layout {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .ap-crop-viewport {
            width: min(260px, 76vw);
            height: min(260px, 76vw);
        }

        .ap-preview-panel {
            flex-direction: row;
            justify-content: center;
            flex-wrap: wrap;
            padding: 12px;
        }

        .ap-live-circle-lg {
            width: 68px;
            height: 68px;
        }
    }
</style>

<div id="avatarPickerModal" class="ap-overlay" role="dialog" aria-modal="true" aria-labelledby="apModalTitle" aria-hidden="true">
    <div id="apDialog" class="ap-dialog">
        <!-- Header -->
        <div class="ap-header">
            <div>
                <h2 id="apModalTitle" class="ap-title">Ubah Foto Profil</h2>
                <p id="apModalSubtitle" class="ap-subtitle">Pilih dari riwayat avatar terakhir atau unggah foto baru dari perangkat Anda.</p>
            </div>
            <button type="button" id="apBtnCloseX" class="ap-close-btn" aria-label="Tutup modal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Body -->
        <div class="ap-body">
            <!-- Status Alert -->
            <div id="apStatusAlert" class="ap-alert" role="alert">
                <span id="apStatusText"></span>
            </div>

            <!-- VIEW 1: PICKER (Current Avatar + Upload + Recent Avatars) -->
            <div id="apPickerView">
                <!-- Current Avatar + Upload CTA -->
                <div class="ap-current-card">
                    <div class="ap-current-circle">
                        <img id="apCurrentImg" src="" alt="Foto Profil Aktif" style="display: none;">
                        <span id="apCurrentFallback" style="font-size: 28px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569; user-select: none;">{{ $avatarInitialsText ?? 'US' }}</span>
                    </div>
                    <div class="ap-current-info">
                        <p class="ap-current-label">Foto Profil Aktif</p>
                        <p class="ap-current-hint">Format didukung: JPG, JPEG, PNG, WEBP. Ukuran maksimal 2 MB.</p>
                        <button type="button" id="apBtnChooseFile" class="ap-btn ap-btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="17 8 12 3 7 8"></polyline>
                                <line x1="12" y1="3" x2="12" y2="15"></line>
                            </svg>
                            Unggah Foto Baru
                        </button>
                        <input type="file" id="apFileInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="display: none;" data-locked="true">
                    </div>
                </div>

                <!-- Recent Avatars -->
                <div>
                    <div class="ap-section-head">
                        <h3 class="ap-section-title">Recent Avatars</h3>
                        <span id="apRecentBadge" class="ap-badge">Maks. 6</span>
                    </div>

                    <div id="apRecentContainer">
                        <!-- Diisi secara dinamis dari GET /profile/avatars -->
                    </div>
                </div>
            </div>

            <!-- VIEW 2: CROP EDITOR 1:1 -->
            <div id="apCropView" style="display: none;">
                <div class="ap-crop-layout">
                    <div class="ap-crop-stage-wrap">
                        <div id="apCropViewport" class="ap-crop-viewport" aria-label="Area pemotongan foto 1 banding 1">
                            <canvas id="apCropCanvas" class="ap-crop-canvas"></canvas>
                            <!-- Masker lingkaran dengan area luar semi-transparan -->
                            <svg class="ap-crop-mask" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                <defs>
                                    <mask id="apCircleCutoutMask">
                                        <rect width="100" height="100" fill="white"></rect>
                                        <circle cx="50" cy="50" r="48" fill="black"></circle>
                                    </mask>
                                </defs>
                                <rect width="100" height="100" fill="rgba(15, 23, 42, 0.56)" mask="url(#apCircleCutoutMask)"></rect>
                                <circle cx="50" cy="50" r="48" fill="none" stroke="rgba(255, 255, 255, 0.92)" stroke-width="0.9"></circle>
                            </svg>
                        </div>

                        <p class="ap-crop-hint">Geser gambar untuk mengatur posisi, lalu atur zoom sesuai kebutuhan.</p>

                        <div class="ap-zoom-row">
                            <button type="button" id="apBtnZoomOut" class="ap-zoom-btn" aria-label="Perkecil zoom" title="Perkecil">−</button>
                            <input type="range" id="apZoomSlider" class="ap-zoom-slider" min="1" max="3" step="0.01" value="1" aria-label="Tingkat zoom" data-locked="true">
                            <button type="button" id="apBtnZoomIn" class="ap-zoom-btn" aria-label="Perbesar zoom" title="Perbesar">+</button>
                            <span id="apZoomValue" class="ap-zoom-value">100%</span>
                        </div>
                    </div>

                    <div class="ap-preview-panel">
                        <p class="ap-preview-title">Pratinjau</p>
                        <div class="ap-live-circle-lg">
                            <canvas id="apLivePreviewLg" width="160" height="160"></canvas>
                        </div>
                        <div class="ap-live-circle-sm">
                            <canvas id="apLivePreviewSm" width="88" height="88"></canvas>
                        </div>
                        <span class="ap-preview-meta">512 × 512 px</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Picker View -->
        <div id="apPickerFooter" class="ap-footer">
            <span style="font-size: 0.75rem; color: #6B7280;">Pilih avatar lalu klik "Simpan Perubahan" pada halaman profil untuk menyimpan.</span>
            <div class="ap-footer-right">
                <button type="button" id="apBtnCloseFooter" class="ap-btn ap-btn-secondary">Tutup</button>
            </div>
        </div>

        <!-- Footer Crop View -->
        <div id="apCropFooter" class="ap-footer" style="display: none;">
            <button type="button" id="apBtnReset" class="ap-btn ap-btn-ghost">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                </svg>
                Reset
            </button>
            <div class="ap-footer-right">
                <button type="button" id="apBtnCancelCrop" class="ap-btn ap-btn-secondary">Cancel</button>
                <button type="button" id="apBtnApply" class="ap-btn ap-btn-primary">
                    <span id="apApplySpinner" style="display: none;">
                        <svg class="ap-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <circle cx="12" cy="12" r="9" stroke-opacity="0.3"></circle>
                            <path d="M21 12a9 9 0 0 0-9-9"></path>
                        </svg>
                    </span>
                    <span id="apApplyLabel">Apply</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const ENDPOINTS = {
        index: @json(route('profile.avatars.index')),
        upload: @json(route('profile.avatars.upload')),
        selectTemplate: @json(route('profile.avatars.select', ['avatarId' => '__AVATAR_ID__'])),
    };
    const CSRF_TOKEN = @json(csrf_token());
    const MAX_FILE_BYTES = 2 * 1024 * 1024; // 2 MB
    const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp'];
    const EXPORT_SIZE = 512;
    const MIN_ZOOM = 1;
    const MAX_ZOOM = 3;

    // DOM refs
    const modal = document.getElementById('avatarPickerModal');
    const dialog = document.getElementById('apDialog');
    const titleEl = document.getElementById('apModalTitle');
    const subtitleEl = document.getElementById('apModalSubtitle');
    const alertEl = document.getElementById('apStatusAlert');
    const alertTextEl = document.getElementById('apStatusText');

    const pickerView = document.getElementById('apPickerView');
    const pickerFooter = document.getElementById('apPickerFooter');
    const currentImg = document.getElementById('apCurrentImg');
    const currentFallback = document.getElementById('apCurrentFallback');
    const btnChooseFile = document.getElementById('apBtnChooseFile');
    const fileInput = document.getElementById('apFileInput');
    const recentBadge = document.getElementById('apRecentBadge');
    const recentContainer = document.getElementById('apRecentContainer');

    const cropView = document.getElementById('apCropView');
    const cropFooter = document.getElementById('apCropFooter');
    const cropViewport = document.getElementById('apCropViewport');
    const cropCanvas = document.getElementById('apCropCanvas');
    const livePreviewLg = document.getElementById('apLivePreviewLg');
    const livePreviewSm = document.getElementById('apLivePreviewSm');
    const zoomSlider = document.getElementById('apZoomSlider');
    const zoomValueEl = document.getElementById('apZoomValue');
    const btnZoomOut = document.getElementById('apBtnZoomOut');
    const btnZoomIn = document.getElementById('apBtnZoomIn');
    const btnReset = document.getElementById('apBtnReset');
    const btnCancelCrop = document.getElementById('apBtnCancelCrop');
    const btnApply = document.getElementById('apBtnApply');
    const applySpinner = document.getElementById('apApplySpinner');
    const applyLabel = document.getElementById('apApplyLabel');
    const btnCloseX = document.getElementById('apBtnCloseX');
    const btnCloseFooter = document.getElementById('apBtnCloseFooter');

    if (!modal) {
        return;
    }

    // Application state
    const state = {
        isOpen: false,
        mode: 'picker', // 'picker' | 'crop'
        hasProfile: true,
        activeAvatarUrl: null,
        avatars: [],
        isFetching: false,
        isSelectingId: null,
        isUploading: false,

        // Crop state
        objectUrl: null,
        sourceMime: 'image/jpeg',
        image: null,
        zoom: 1,
        offsetX: 0,
        offsetY: 0,
        isDragging: false,
        activePointerId: null,
        dragStartX: 0,
        dragStartY: 0,
        dragOriginX: 0,
        dragOriginY: 0,
    };

    function clamp(val, min, max) {
        return Math.min(Math.max(val, min), max);
    }

    function showAlert(type, message) {
        alertEl.className = 'ap-alert is-visible is-' + type;
        alertTextEl.textContent = message;
    }

    function hideAlert() {
        alertEl.className = 'ap-alert';
        alertTextEl.textContent = '';
    }

    function revokeObjectUrl() {
        if (state.objectUrl) {
            URL.revokeObjectURL(state.objectUrl);
            state.objectUrl = null;
        }
    }

    function resetCropResources() {
        revokeObjectUrl();
        state.image = null;
        state.zoom = 1;
        state.offsetX = 0;
        state.offsetY = 0;
        state.isDragging = false;
        state.activePointerId = null;
        cropViewport.classList.remove('is-dragging');
        if (fileInput) {
            fileInput.value = '';
        }
    }

    function revokePendingPreviewUrl() {
        if (window.pendingAvatarChange && window.pendingAvatarChange.isObjectUrl && window.pendingAvatarChange.previewUrl) {
            URL.revokeObjectURL(window.pendingAvatarChange.previewUrl);
        }
    }

    function applyPendingPreviewToProfilePage(previewUrl, labelText) {
        const pageImg = document.getElementById('avatarPreview');
        const pageInitials = document.getElementById('avatarInitials');
        const pageDeleteBtn = document.getElementById('btnHapusFoto');
        const legacyFileInput = document.getElementById('foto');
        const legacyLabel = document.getElementById('file-name-label');

        if (previewUrl) {
            if (pageImg) {
                pageImg.src = previewUrl;
                pageImg.classList.remove('hidden');
            }
            if (pageInitials) {
                pageInitials.classList.add('hidden');
            }
            if (pageDeleteBtn) {
                pageDeleteBtn.classList.remove('hidden');
                pageDeleteBtn.classList.add('flex');
            }
            if (legacyFileInput) {
                legacyFileInput.value = '';
            }
            if (legacyLabel) {
                legacyLabel.textContent = labelText || 'Foto dipilih (klik Simpan Perubahan)';
            }
            window.pendingDeleteFoto = false;
        }
    }

    function renderCurrentAvatar(url) {
        state.activeAvatarUrl = url || null;
        if (state.activeAvatarUrl) {
            currentImg.src = state.activeAvatarUrl;
            currentImg.style.display = 'block';
            currentFallback.style.display = 'none';
        } else {
            currentImg.src = '';
            currentImg.style.display = 'none';
            currentFallback.style.display = 'block';
        }
    }

    function renderRecentSkeleton() {
        let html = '<div class="ap-recent-grid">';
        for (let i = 0; i < 6; i++) {
            html += '<div class="ap-skeleton" aria-hidden="true"></div>';
        }
        html += '</div>';
        recentContainer.innerHTML = html;
    }

    function renderRecentAvatars() {
        const list = Array.isArray(state.avatars) ? state.avatars.slice(0, 6) : [];
        recentBadge.textContent = list.length + ' / 6';

        if (!state.hasProfile) {
            btnChooseFile.disabled = true;
            recentContainer.innerHTML =
                '<div class="ap-empty-state">Profil akun belum tersedia sehingga foto profil tidak dapat diubah saat ini.</div>';
            return;
        }

        btnChooseFile.disabled = false;

        if (list.length === 0) {
            recentContainer.innerHTML =
                '<div class="ap-empty-state">Belum ada riwayat avatar.<br>Unggah foto baru untuk mulai menyimpan hingga 6 foto terakhir.</div>';
            return;
        }

        const grid = document.createElement('div');
        grid.className = 'ap-recent-grid';

        const pending = window.pendingAvatarChange || null;

        list.forEach(function (item) {
            const isMarkedActive = pending
                ? (pending.type === 'select' && pending.avatarId === item.id)
                : Boolean(item.is_active);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ap-recent-item' + (isMarkedActive ? ' is-active' : '');
            btn.setAttribute('aria-label', isMarkedActive ? 'Avatar aktif saat ini' : 'Pilih avatar ini');
            btn.title = isMarkedActive ? 'Avatar dipilih' : 'Klik untuk memilih avatar ini';
            btn.disabled = state.isSelectingId !== null;

            const thumb = document.createElement('span');
            thumb.className = 'ap-recent-thumb';

            const img = document.createElement('img');
            img.src = item.url;
            img.alt = 'Recent Avatar';
            img.loading = 'lazy';
            thumb.appendChild(img);
            btn.appendChild(thumb);

            if (isMarkedActive) {
                const badge = document.createElement('span');
                badge.className = 'ap-active-check';
                badge.innerHTML =
                    '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
                btn.appendChild(badge);
            }

            if (state.isSelectingId === item.id) {
                const spinWrap = document.createElement('span');
                spinWrap.className = 'ap-item-spinner';
                spinWrap.innerHTML =
                    '<svg class="ap-spin" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="9" stroke-opacity="0.3"></circle><path d="M21 12a9 9 0 0 0-9-9"></path></svg>';
                btn.appendChild(spinWrap);
            }

            btn.addEventListener('click', function () {
                handleSelectRecentAvatar(item);
            });

            grid.appendChild(btn);
        });

        recentContainer.innerHTML = '';
        recentContainer.appendChild(grid);
    }

    function setMode(mode) {
        state.mode = mode;
        if (mode === 'crop') {
            dialog.classList.add('is-crop-mode');
            pickerView.style.display = 'none';
            pickerFooter.style.display = 'none';
            cropView.style.display = 'block';
            cropFooter.style.display = 'flex';
            titleEl.textContent = 'Sesuaikan Foto Profil';
            subtitleEl.textContent = 'Geser dan perbesar gambar untuk menentukan area potong 1:1.';
        } else {
            dialog.classList.remove('is-crop-mode');
            cropView.style.display = 'none';
            cropFooter.style.display = 'none';
            pickerView.style.display = 'block';
            pickerFooter.style.display = 'flex';
            titleEl.textContent = 'Ubah Foto Profil';
            subtitleEl.textContent = 'Pilih dari riwayat avatar terakhir atau unggah foto baru dari perangkat Anda.';
        }
    }

    function setUploadingState(uploading) {
        state.isUploading = uploading;
        btnApply.disabled = uploading;
        btnCancelCrop.disabled = uploading;
        btnReset.disabled = uploading;
        btnZoomIn.disabled = uploading;
        btnZoomOut.disabled = uploading;
        zoomSlider.disabled = uploading;
        applySpinner.style.display = uploading ? 'inline-flex' : 'none';
        applyLabel.textContent = uploading ? 'Menyimpan...' : 'Apply';
    }

    function parseXhrError(xhr, fallbackMsg) {
        try {
            const json = xhr.responseJSON || JSON.parse(xhr.responseText || '{}');
            if (json.message) {
                return json.message;
            }
            if (json.errors) {
                const flat = Object.values(json.errors).flat();
                if (flat.length > 0) {
                    return flat[0];
                }
            }
        } catch (e) {}
        return fallbackMsg;
    }

    function fetchRecentAvatars() {
        state.isFetching = true;
        renderRecentSkeleton();

        $.ajax({
            type: 'GET',
            url: ENDPOINTS.index,
            headers: { 'Accept': 'application/json' },
            success: function (res) {
                state.isFetching = false;
                state.hasProfile = Boolean(res.has_profile);
                state.avatars = Array.isArray(res.avatars) ? res.avatars : [];
                const pendingUrl = window.pendingAvatarChange ? window.pendingAvatarChange.previewUrl : null;
                const currentDisplayUrl = window.pendingDeleteFoto ? null : (pendingUrl || res.active_avatar_url || null);
                renderCurrentAvatar(currentDisplayUrl);
                renderRecentAvatars();
            },
            error: function (xhr) {
                state.isFetching = false;
                const msg = parseXhrError(xhr, 'Gagal memuat daftar Recent Avatars. Silakan coba lagi.');
                showAlert('error', msg);
                recentContainer.innerHTML =
                    '<div class="ap-empty-state">Tidak dapat memuat riwayat avatar saat ini.</div>';
            },
        });
    }

    function handleSelectRecentAvatar(item) {
        if (state.isSelectingId !== null || state.isUploading) {
            return;
        }

        // Tahap staging: preview langsung tampil, penyimpanan ke server baru dilakukan saat klik "Simpan Perubahan"
        revokePendingPreviewUrl();
        window.pendingAvatarChange = {
            type: 'select',
            avatarId: item.id,
            previewUrl: item.url,
            isObjectUrl: false,
        };

        renderCurrentAvatar(item.url);
        applyPendingPreviewToProfilePage(item.url, 'Avatar dipilih (klik Simpan Perubahan)');
        closeModal();
    }

    // ---- Crop Engine (1:1 Cover-Fitted Math & 512x512 Export) ----

    function getViewportSize() {
        const rect = cropViewport.getBoundingClientRect();
        return Math.max(120, Math.round(rect.width || 280));
    }

    function getCropMetrics() {
        const img = state.image;
        const size = getViewportSize();
        const baseScale = Math.max(size / img.naturalWidth, size / img.naturalHeight);
        const scale = baseScale * state.zoom;
        const dispW = img.naturalWidth * scale;
        const dispH = img.naturalHeight * scale;
        const maxOffsetX = Math.max(0, (dispW - size) / 2);
        const maxOffsetY = Math.max(0, (dispH - size) / 2);

        return { size, baseScale, scale, dispW, dispH, maxOffsetX, maxOffsetY };
    }

    function clampOffsets() {
        if (!state.image) return;
        const m = getCropMetrics();
        state.offsetX = clamp(state.offsetX, -m.maxOffsetX, m.maxOffsetX);
        state.offsetY = clamp(state.offsetY, -m.maxOffsetY, m.maxOffsetY);
    }

    function computeSourceCropRect() {
        const img = state.image;
        const m = getCropMetrics();
        const imgLeft = (m.size - m.dispW) / 2 + state.offsetX;
        const imgTop = (m.size - m.dispH) / 2 + state.offsetY;

        const sWidth = Math.min(img.naturalWidth, m.size / m.scale);
        const sHeight = Math.min(img.naturalHeight, m.size / m.scale);
        const sx = clamp((0 - imgLeft) / m.scale, 0, Math.max(0, img.naturalWidth - sWidth));
        const sy = clamp((0 - imgTop) / m.scale, 0, Math.max(0, img.naturalHeight - sHeight));

        return { sx, sy, sWidth, sHeight };
    }

    function renderCropCanvases() {
        if (!state.image) return;

        clampOffsets();
        const m = getCropMetrics();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);

        // 1. Render main interactive crop canvas
        const targetPx = Math.round(m.size * dpr);
        if (cropCanvas.width !== targetPx || cropCanvas.height !== targetPx) {
            cropCanvas.width = targetPx;
            cropCanvas.height = targetPx;
        }
        const ctx = cropCanvas.getContext('2d');
        ctx.save();
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, m.size, m.size);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';

        const imgLeft = (m.size - m.dispW) / 2 + state.offsetX;
        const imgTop = (m.size - m.dispH) / 2 + state.offsetY;
        ctx.drawImage(state.image, imgLeft, imgTop, m.dispW, m.dispH);
        ctx.restore();

        // 2. Render real-time circular previews using exact same source rect
        const src = computeSourceCropRect();
        [livePreviewLg, livePreviewSm].forEach(function (pvCanvas) {
            const pCtx = pvCanvas.getContext('2d');
            pCtx.clearRect(0, 0, pvCanvas.width, pvCanvas.height);
            pCtx.imageSmoothingEnabled = true;
            pCtx.imageSmoothingQuality = 'high';
            pCtx.drawImage(
                state.image,
                src.sx,
                src.sy,
                src.sWidth,
                src.sHeight,
                0,
                0,
                pvCanvas.width,
                pvCanvas.height
            );
        });

        zoomSlider.value = state.zoom.toFixed(2);
        zoomValueEl.textContent = Math.round(state.zoom * 100) + '%';
    }

    function setZoom(newZoom) {
        if (!state.image) return;
        const clampedZoom = clamp(newZoom, MIN_ZOOM, MAX_ZOOM);
        const ratio = clampedZoom / state.zoom;
        state.zoom = clampedZoom;
        state.offsetX = state.offsetX * ratio;
        state.offsetY = state.offsetY * ratio;
        clampOffsets();
        renderCropCanvases();
    }

    function exportCroppedBlob(callback) {
        if (!state.image) {
            callback(null);
            return;
        }

        const src = computeSourceCropRect();
        const outCanvas = document.createElement('canvas');
        outCanvas.width = EXPORT_SIZE;
        outCanvas.height = EXPORT_SIZE;

        const ctx = outCanvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';

        const preferPng = state.sourceMime === 'image/png';
        if (!preferPng) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, EXPORT_SIZE, EXPORT_SIZE);
        }

        ctx.drawImage(
            state.image,
            src.sx,
            src.sy,
            src.sWidth,
            src.sHeight,
            0,
            0,
            EXPORT_SIZE,
            EXPORT_SIZE
        );

        if (preferPng) {
            outCanvas.toBlob(function (pngBlob) {
                if (pngBlob && pngBlob.size <= MAX_FILE_BYTES) {
                    callback(pngBlob, 'avatar-crop.png');
                } else {
                    // Fallback aman ke JPEG bila hasil PNG melebihi 2 MB
                    outCanvas.toBlob(function (jpgBlob) {
                        callback(jpgBlob, 'avatar-crop.jpg');
                    }, 'image/jpeg', 0.92);
                }
            }, 'image/png');
        } else {
            outCanvas.toBlob(function (jpgBlob) {
                callback(jpgBlob, 'avatar-crop.jpg');
            }, 'image/jpeg', 0.92);
        }
    }

    function handleFileSelected(file) {
        if (!file) return;
        hideAlert();

        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const validMime = file.type ? ALLOWED_MIMES.includes(file.type.toLowerCase()) : false;
        const validExt = ALLOWED_EXTS.includes(ext);

        if (!validMime && !validExt) {
            showAlert('error', 'Format file tidak didukung. Gunakan gambar JPG, JPEG, PNG, atau WEBP.');
            fileInput.value = '';
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            showAlert('error', 'Ukuran file melebihi batas maksimal 2 MB. Silakan pilih foto yang lebih kecil.');
            fileInput.value = '';
            return;
        }

        revokeObjectUrl();
        const url = URL.createObjectURL(file);
        state.objectUrl = url;
        state.sourceMime = file.type || (ext === 'png' ? 'image/png' : 'image/jpeg');

        const img = new Image();
        img.onload = function () {
            if (!img.naturalWidth || !img.naturalHeight) {
                revokeObjectUrl();
                showAlert('error', 'File gambar tidak valid atau rusak. Silakan pilih foto lain.');
                fileInput.value = '';
                return;
            }
            state.image = img;
            state.zoom = 1;
            state.offsetX = 0;
            state.offsetY = 0;
            setMode('crop');
            setUploadingState(false);
            // Render setelah layout cropView tampil agar ukuran viewport akurat
            requestAnimationFrame(function () {
                renderCropCanvases();
            });
        };
        img.onerror = function () {
            revokeObjectUrl();
            showAlert('error', 'Gagal membaca file gambar. Pastikan file berupa JPG, JPEG, PNG, atau WEBP yang valid.');
            fileInput.value = '';
        };
        img.src = url;
    }

    function handleApplyCrop() {
        if (!state.image || state.isUploading) return;

        hideAlert();
        setUploadingState(true);

        exportCroppedBlob(function (blob, filename) {
            if (!blob) {
                setUploadingState(false);
                showAlert('error', 'Gagal memproses hasil potongan gambar. Silakan coba lagi.');
                return;
            }

            if (blob.size > MAX_FILE_BYTES) {
                setUploadingState(false);
                showAlert('error', 'Ukuran hasil gambar melebihi 2 MB. Silakan pilih gambar lain.');
                return;
            }

            // Tahap staging: simpan hasil crop 512x512 di memori dan tampilkan preview;
            // baru diunggah ke server saat pengguna menekan "Simpan Perubahan" (batal = tidak tersimpan)
            revokePendingPreviewUrl();
            const previewUrl = URL.createObjectURL(blob);
            window.pendingAvatarChange = {
                type: 'upload',
                blob: blob,
                filename: filename,
                previewUrl: previewUrl,
                isObjectUrl: true,
            };

            setUploadingState(false);
            applyPendingPreviewToProfilePage(previewUrl, filename + ' (klik Simpan Perubahan)');
            closeModal();
        });
    }

    /**
     * Dipanggil oleh updateDosen() saat tombol "Simpan Perubahan" ditekan.
     * Mengirim pending avatar ke endpoint upload/select sebelum menyimpan data profil lainnya.
     */
    function commitPendingAvatarChange() {
        return new Promise(function (resolve, reject) {
            const pending = window.pendingAvatarChange;
            if (!pending) {
                resolve(null);
                return;
            }

            if (pending.type === 'select') {
                const selectUrl = ENDPOINTS.selectTemplate.replace('__AVATAR_ID__', encodeURIComponent(pending.avatarId));
                $.ajax({
                    type: 'POST',
                    url: selectUrl,
                    headers: { 'Accept': 'application/json' },
                    data: { _token: CSRF_TOKEN },
                    success: function (res) {
                        revokePendingPreviewUrl();
                        window.pendingAvatarChange = null;
                        window.profileHasSavedFoto = true;
                        resolve(res);
                    },
                    error: function (xhr) {
                        let fallback = 'Gagal menerapkan avatar yang dipilih.';
                        if (xhr.status === 404) {
                            fallback = 'Avatar tidak ditemukan atau sudah tidak tersedia.';
                        } else if (xhr.status === 422) {
                            fallback = 'Avatar ini tidak dapat diterapkan.';
                        }
                        reject(parseXhrError(xhr, fallback));
                    },
                });
                return;
            }

            if (pending.type === 'upload') {
                const formData = new FormData();
                formData.append('_token', CSRF_TOKEN);
                formData.append('foto', pending.blob, pending.filename || 'avatar-crop.jpg');

                $.ajax({
                    type: 'POST',
                    url: ENDPOINTS.upload,
                    data: formData,
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        revokePendingPreviewUrl();
                        window.pendingAvatarChange = null;
                        window.profileHasSavedFoto = true;
                        resolve(res);
                    },
                    error: function (xhr) {
                        reject(parseXhrError(xhr, 'Gagal mengunggah foto profil. Silakan coba lagi.'));
                    },
                });
                return;
            }

            resolve(null);
        });
    }

    // ---- Pointer & Keyboard Listeners ----

    function onPointerDown(e) {
        if (!state.image || state.isUploading) return;
        e.preventDefault();
        state.isDragging = true;
        state.activePointerId = e.pointerId;
        state.dragStartX = e.clientX;
        state.dragStartY = e.clientY;
        state.dragOriginX = state.offsetX;
        state.dragOriginY = state.offsetY;
        cropViewport.classList.add('is-dragging');
        if (cropViewport.setPointerCapture) {
            try { cropViewport.setPointerCapture(e.pointerId); } catch (err) {}
        }
    }

    function onPointerMove(e) {
        if (!state.isDragging || e.pointerId !== state.activePointerId) return;
        e.preventDefault();
        const dx = e.clientX - state.dragStartX;
        const dy = e.clientY - state.dragStartY;
        state.offsetX = state.dragOriginX + dx;
        state.offsetY = state.dragOriginY + dy;
        renderCropCanvases();
    }

    function onPointerUp(e) {
        if (!state.isDragging || (e && e.pointerId !== state.activePointerId)) return;
        state.isDragging = false;
        state.activePointerId = null;
        cropViewport.classList.remove('is-dragging');
        if (e && cropViewport.releasePointerCapture) {
            try { cropViewport.releasePointerCapture(e.pointerId); } catch (err) {}
        }
    }

    function onViewportWheel(e) {
        if (!state.image || state.isUploading) return;
        e.preventDefault();
        const delta = e.deltaY < 0 ? 0.1 : -0.1;
        setZoom(state.zoom + delta);
    }

    function onKeyDown(e) {
        if (e.key === 'Escape' && state.isOpen && !state.isUploading) {
            closeModal();
        }
    }

    function onWindowResize() {
        if (state.isOpen && state.mode === 'crop' && state.image) {
            renderCropCanvases();
        }
    }

    // ---- Open / Close Lifecycle ----

    function openModal() {
        if (state.isOpen) return;
        state.isOpen = true;
        hideAlert();
        resetCropResources();
        setMode('picker');

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        document.addEventListener('keydown', onKeyDown);
        window.addEventListener('resize', onWindowResize);

        fetchRecentAvatars();
    }

    function closeModal() {
        if (!state.isOpen || state.isUploading) return;
        state.isOpen = false;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

        document.removeEventListener('keydown', onKeyDown);
        window.removeEventListener('resize', onWindowResize);

        hideAlert();
        resetCropResources();
        setMode('picker');
    }

    // Bind internal events
    btnCloseX.addEventListener('click', closeModal);
    btnCloseFooter.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal && !state.isUploading) {
            closeModal();
        }
    });

    btnChooseFile.addEventListener('click', function () {
        if (!state.hasProfile || state.isUploading) return;
        fileInput.value = '';
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files[0]) {
            handleFileSelected(fileInput.files[0]);
        }
    });

    cropViewport.addEventListener('pointerdown', onPointerDown);
    cropViewport.addEventListener('pointermove', onPointerMove);
    cropViewport.addEventListener('pointerup', onPointerUp);
    cropViewport.addEventListener('pointercancel', onPointerUp);
    cropViewport.addEventListener('wheel', onViewportWheel, { passive: false });

    zoomSlider.addEventListener('input', function () {
        setZoom(parseFloat(zoomSlider.value));
    });

    btnZoomOut.addEventListener('click', function () {
        setZoom(state.zoom - 0.15);
    });

    btnZoomIn.addEventListener('click', function () {
        setZoom(state.zoom + 0.15);
    });

    btnReset.addEventListener('click', function () {
        if (!state.image || state.isUploading) return;
        state.zoom = 1;
        state.offsetX = 0;
        state.offsetY = 0;
        renderCropCanvases();
    });

    btnCancelCrop.addEventListener('click', function () {
        if (state.isUploading) return;
        hideAlert();
        resetCropResources();
        setMode('picker');
    });

    btnApply.addEventListener('click', handleApplyCrop);

    // Expose public triggers
    window.pendingAvatarChange = null;
    window.openAvatarPickerModal = openModal;
    window.closeAvatarPickerModal = closeModal;
    window.commitPendingAvatarChange = commitPendingAvatarChange;
    window.clearPendingAvatarChange = function () {
        revokePendingPreviewUrl();
        window.pendingAvatarChange = null;
    };
})();
</script>
