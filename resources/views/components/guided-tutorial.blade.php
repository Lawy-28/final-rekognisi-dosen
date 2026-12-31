@auth
@if (session('active_mode') !== 'super_admin')
@php
    $gtAuthUser = Auth::user();
    $gtCurrentUserId = $gtAuthUser ? (int) $gtAuthUser->id : null;
    $gtUserDisplayName = $gtAuthUser ? trim((string) $gtAuthUser->displayName()) : 'Pengguna';
    if ($gtAuthUser && $gtAuthUser->role === 'admin' && preg_match('/^admin\s+yarsi$/i', $gtUserDisplayName)) {
        $gtUserDisplayName = 'Admin FTI';
    }
    if ($gtUserDisplayName === '') {
        $gtUserDisplayName = 'Pengguna';
    }
    $gtIsHomePage = request()->routeIs('home');
    $gtTutorialStatus = \App\Models\User::hasInteractiveTutorialColumns()
        ? $gtAuthUser?->interactive_tutorial_status
        : null;
    $gtShouldAutoStart = false;

    if (
        $gtIsHomePage
        && $gtAuthUser
        && $gtAuthUser->needsAutoInteractiveTutorial()
        && session()->pull('auto_interactive_tutorial_pending', false)
    ) {
        $gtShouldAutoStart = true;
        session()->put(\App\Models\User::ONBOARDING_SESSION_MARKER, (int) $gtAuthUser->id);
    }

    $gtHasOnboardingSession = $gtAuthUser
        && session(\App\Models\User::ONBOARDING_SESSION_MARKER) !== null
        && (int) session(\App\Models\User::ONBOARDING_SESSION_MARKER) === (int) $gtAuthUser->id;

    $gtVisibleMenus = $gtAuthUser
        ? \App\Services\SidebarMenuService::getMenusForUser($gtAuthUser)
        : collect();
    $gtVisibleSlugs = $gtVisibleMenus->pluck('slug')->filter()->all();
    $gtAllSidebarDescriptions = [
        'dashboard' => [
            'title' => 'Menu Dashboard',
            'description' => 'Menampilkan halaman utama Dashboard berisi ringkasan statistik, grafik rekognisi per tahun, serta informasi perkembangan pengajuan Anda.',
        ],
        'dosen' => [
            'title' => 'Menu Dosen',
            'description' => 'Menampilkan daftar data dosen yang berada dalam cakupan pemantauan dan pengelolaan akun Anda.',
        ],
        'rekognisi-dosen' => [
            'title' => 'Menu Rekognisi Dosen',
            'description' => 'Pusat pengelolaan seluruh kategori rekognisi dosen, mulai dari pembuatan Draft, kelengkapan bukti, hingga proses pengajuan dan verifikasi.',
        ],
        'rekognisi-lainnya' => [
            'title' => 'Menu Rekognisi Lainnya',
            'description' => 'Menampilkan dan mengelola data rekognisi di luar kategori utama secara terpisah.',
        ],
        'data-kepegawaian' => [
            'title' => 'Menu Data Kepegawaian',
            'description' => 'Menampilkan dan mengelola informasi data kepegawaian dosen beserta dokumen pendukungnya.',
        ],
        'sumber-daya' => [
            'title' => 'Menu Sumber Daya',
            'description' => 'Berisi dokumen referensi, Buku Panduan pengguna, serta menu Panduan Pengguna untuk mengulang tutorial interaktif secara manual kapan saja.',
        ],
        'visi-misi' => [
            'title' => 'Menu Visi Misi',
            'description' => 'Menampilkan dan mengelola informasi Visi dan Misi Fakultas Teknologi Informasi.',
        ],
        'laporan-saran' => [
            'title' => 'Menu Laporan & Saran',
            'description' => 'Menampilkan daftar laporan kendala dan saran yang dikirimkan oleh pengguna.',
        ],
    ];
    $gtSidebarDescriptionsForUser = array_intersect_key($gtAllSidebarDescriptions, array_flip($gtVisibleSlugs));
    $gtSumberDayaMenu = $gtVisibleMenus->firstWhere('slug', 'sumber-daya');
    $gtGuideMenuLabel = $gtSumberDayaMenu ? ('menu ' . trim((string) $gtSumberDayaMenu->label)) : 'halaman Panduan';
@endphp
<style>
    #gt-highlight-box {
        position: fixed;
        z-index: 9998;
        pointer-events: none;
        border: 3px solid #EF4444;
        border-radius: 10px;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.22), 0 10px 26px rgba(239, 68, 68, 0.24);
        transition: top 0.18s ease, left 0.18s ease, width 0.18s ease, height 0.18s ease, opacity 0.18s ease;
        display: none;
    }

    #gt-arrow-layer {
        position: fixed;
        inset: 0;
        width: 100vw;
        height: 100vh;
        z-index: 9998;
        pointer-events: none;
        display: none;
    }

    #gt-popover {
        position: fixed;
        z-index: 9999;
        width: 380px;
        max-width: calc(100vw - 24px);
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        box-shadow: 0 22px 48px -12px rgba(15, 23, 42, 0.24), 0 4px 12px rgba(15, 23, 42, 0.06);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        display: none;
        overflow: hidden;
    }

    #gt-popover .gt-progress-track {
        width: 100%;
        height: 4px;
        background-color: #E6F4F4;
        overflow: hidden;
    }

    #gt-popover .gt-progress-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #48A6A7 0%, #006A71 100%);
        transition: width 0.25s ease;
    }

    #gt-popover .gt-btn-skip {
        padding: 7px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #64748B;
        background: transparent;
        border: none;
        border-radius: 9px;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    #gt-popover .gt-btn-skip:hover {
        background-color: #E2E8F0;
        color: #0F172A;
    }

    #gt-popover .gt-btn-prev {
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        background-color: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 9px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    #gt-popover .gt-btn-prev:hover {
        background-color: #F1F5F9;
        border-color: #94A3B8;
        color: #0F172A;
    }

    #gt-popover .gt-btn-next {
        padding: 7.5px 16px;
        font-size: 12.5px;
        font-weight: 600;
        color: #FFFFFF;
        background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%);
        border: none;
        border-radius: 9px;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(0, 106, 113, 0.24);
        transition: box-shadow 0.15s ease, transform 0.12s ease, opacity 0.15s ease;
    }

    #gt-popover .gt-btn-next:hover {
        box-shadow: 0 5px 14px rgba(0, 106, 113, 0.34);
        transform: translateY(-1px);
    }

    #gt-popover #gt-desc strong {
        color: #0F172A;
        font-weight: 600;
    }

    @media (max-width: 639.98px) {
        #gt-popover {
            width: auto !important;
            left: 12px !important;
            right: 12px !important;
            top: auto !important;
            bottom: 12px !important;
            border-radius: 14px;
        }
    }

    /* Onboarding Landscape Modals (Tahap 1, 4, 6) & Skip Confirmation (z-index > 9999) */
    .gt-ob-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10000;
        background-color: rgba(15, 23, 42, 0.48);
        backdrop-filter: blur(2.5px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    .gt-ob-backdrop.is-open {
        display: flex;
    }

    .gt-ob-dialog {
        width: min(92vw, 660px);
        max-height: 90vh;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        box-shadow: 0 24px 54px -12px rgba(15, 23, 42, 0.28), 0 6px 18px rgba(15, 23, 42, 0.08);
        overflow: hidden;
        display: grid;
        grid-template-columns: 225px minmax(0, 1fr);
        animation: gtObFadeIn 0.22s ease-out;
    }

    @keyframes gtObFadeIn {
        from { opacity: 0; transform: translateY(8px) scale(0.985); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .gt-ob-side {
        background: linear-gradient(155deg, #006A71 0%, #2C8A8B 58%, #48A6A7 100%);
        color: #FFFFFF;
        padding: 26px 22px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 18px;
    }

    .gt-ob-side-badge {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        padding: 4px 10px;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.26);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.03em;
        color: #F0FDFA;
    }

    .gt-ob-side-icon {
        width: 52px;
        height: 52px;
        border-radius: 15px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.24);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #FFFFFF;
    }

    .gt-ob-roadmap {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
        font-size: 12px;
        color: rgba(240, 253, 250, 0.92);
    }

    .gt-ob-roadmap li {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .gt-ob-roadmap-dot {
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.22);
        font-size: 10.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .gt-ob-main {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
        overflow-y: auto;
    }

    .gt-ob-body {
        padding: 26px 26px 18px;
    }

    .gt-ob-title {
        margin: 0 0 6px 0;
        font-size: 21px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.25;
        letter-spacing: -0.01em;
    }

    .gt-ob-greeting {
        margin: 0 0 12px 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #006A71;
        line-height: 1.4;
    }

    .gt-ob-text {
        margin: 0 0 10px 0;
        font-size: 13.5px;
        color: #475569;
        line-height: 1.65;
    }

    .gt-ob-callout {
        margin-top: 12px;
        padding: 10px 13px;
        border-radius: 11px;
        background: #F0F9FA;
        border: 1px solid #CCEAEA;
        font-size: 12.5px;
        color: #006A71;
        line-height: 1.5;
    }

    .gt-ob-error {
        margin-top: 12px;
        padding: 10px 13px;
        border-radius: 10px;
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #B91C1C;
        font-size: 12.5px;
        line-height: 1.5;
        display: none;
    }

    .gt-ob-error.is-visible {
        display: block;
    }

    .gt-ob-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding: 14px 26px;
        background: #F8FAFC;
        border-top: 1px solid #EEF2F6;
    }

    .gt-ob-footer-right {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    .gt-ob-btn-skip {
        padding: 8px 13px;
        font-size: 13px;
        font-weight: 600;
        color: #64748B;
        background: transparent;
        border: none;
        border-radius: 9px;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .gt-ob-btn-skip:hover {
        background: #E2E8F0;
        color: #0F172A;
    }

    .gt-ob-btn-secondary {
        padding: 8px 15px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 9px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .gt-ob-btn-secondary:hover {
        background: #F1F5F9;
        border-color: #94A3B8;
    }

    .gt-ob-btn-primary {
        padding: 8.5px 18px;
        font-size: 13px;
        font-weight: 600;
        color: #FFFFFF;
        background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%);
        border: none;
        border-radius: 9px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 106, 113, 0.24);
        transition: box-shadow 0.15s ease, transform 0.12s ease, opacity 0.15s ease;
    }

    .gt-ob-btn-primary:hover:not(:disabled) {
        box-shadow: 0 6px 16px rgba(0, 106, 113, 0.34);
        transform: translateY(-1px);
    }

    .gt-ob-btn-primary:disabled,
    .gt-ob-btn-danger:disabled {
        opacity: 0.65;
        cursor: not-allowed;
        transform: none;
    }

    .gt-ob-btn-danger {
        padding: 8.5px 16px;
        font-size: 13px;
        font-weight: 600;
        color: #FFFFFF;
        background: #DC2626;
        border: none;
        border-radius: 9px;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(220, 38, 38, 0.24);
        transition: background-color 0.15s ease;
    }

    .gt-ob-btn-danger:hover:not(:disabled) {
        background: #B91C1C;
    }

    /* Konfirmasi Skip: selalu di atas modal & popover tutorial (z-index 10010) */
    .gt-skip-confirm-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10010;
        background-color: rgba(15, 23, 42, 0.56);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    .gt-skip-confirm-backdrop.is-open {
        display: flex;
    }

    .gt-skip-confirm-dialog {
        width: min(92vw, 430px);
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        box-shadow: 0 24px 50px -12px rgba(15, 23, 42, 0.34);
        overflow: hidden;
        animation: gtObFadeIn 0.18s ease-out;
    }

    @media (max-width: 639.98px) {
        .gt-ob-dialog {
            grid-template-columns: minmax(0, 1fr);
            width: min(94vw, 460px);
            border-radius: 16px;
        }
        .gt-ob-side {
            padding: 18px 20px;
            gap: 10px;
        }
        .gt-ob-roadmap {
            display: none;
        }
        .gt-ob-body {
            padding: 20px 20px 14px;
        }
        .gt-ob-footer {
            padding: 12px 20px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .gt-ob-dialog,
        .gt-skip-confirm-dialog {
            animation: none !important;
        }
    }
</style>

<script>
(function () {
    if (window.GuidedTutorial) return;

    const STORAGE_KEY = 'rekognisi_guided_tutorial_v1';
    const CURRENT_USER_ID = @json($gtCurrentUserId);
    const USER_ROLE = @json($gtAuthUser->role ?? '');
    const USER_DISPLAY_NAME = @json($gtUserDisplayName);
    const CSRF_TOKEN = @json(csrf_token());
    const STATUS_ENDPOINT = @json(route('interactive-tutorial.status'));
    const AUTO_START_TOUR_ID = 'pengisian-rekognisi';
    const SHOULD_AUTO_START = @json($gtShouldAutoStart);
    const HAS_ONBOARDING_SESSION = @json($gtHasOnboardingSession);
    const GUIDE_MENU_LABEL = @json($gtGuideMenuLabel);
    const SIDEBAR_MENU_DESCRIPTIONS = @json($gtSidebarDescriptionsForUser);
    const ROUTES = {
        home: @json(route('home')),
        hub: @json(route('rekognisi.dosen.hub')),
        rekognisi: @json(route('rekognisi.dosen')),
        sumberDaya: @json(route('sumber.daya')),
    };
    let persistedTutorialStatus = @json($gtTutorialStatus);
    let statusSaveInFlight = false;
    let autoStartScheduled = false;
    let sidebarSavedOpenState = null;
    let sidebarChangedByTutorial = false;

    function toPath(url) {
        try {
            return new URL(url, window.location.origin).pathname.replace(/\/+$/, '') || '/';
        } catch (e) {
            return url;
        }
    }

    function isDetailRekognisiPath(pathname) {
        return /^\/detail-rekognisi\/[^/]+$/.test(pathname);
    }

    function getDetailStatus() {
        const el = document.querySelector('[data-detail-status]');
        return el ? String(el.getAttribute('data-detail-status') || '').trim() : '';
    }

    function openHubDropdown() {
        const menu = document.getElementById('dropdownMenu');
        const btn = document.getElementById('dropdownBtn');
        if (!menu || !btn) return;
        const isOpen = menu.style.visibility === 'visible' && menu.style.opacity === '1';
        if (!isOpen) {
            btn.click();
        }
    }

    function closeHubDropdown() {
        const menu = document.getElementById('dropdownMenu');
        const btn = document.getElementById('dropdownBtn');
        if (!menu || !btn) return;
        const isOpen = menu.style.visibility === 'visible' && menu.style.opacity === '1';
        if (isOpen) {
            btn.click();
        }
    }

    function openRekognisiModal() {
        const modal = document.getElementById('tambahRekognisiModal');
        if (!modal) return;
        if (modal.classList.contains('hidden')) {
            const trigger = document.querySelector('[data-tour="btn-tambah-rekognisi"]')
                || document.querySelector('[data-modal-target="tambahRekognisiModal"]');
            if (trigger) {
                trigger.click();
            } else {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }
    }

    function closeRekognisiModal() {
        const modal = document.getElementById('tambahRekognisiModal');
        if (!modal) return;
        if (!modal.classList.contains('hidden')) {
            const closeBtn = modal.querySelector('[data-modal-hide="tambahRekognisiModal"]');
            if (closeBtn) {
                closeBtn.click();
            } else {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }
    }

    function findDraftRowOrTable() {
        const draftRows = Array.from(document.querySelectorAll('#tabelRekognisi tr[data-tour-status="Draft"]'));
        const visibleDraft = draftRows.find((tr) => tr.style.display !== 'none');
        if (visibleDraft) return { el: visibleDraft, foundDraft: true };
        if (draftRows.length > 0) return { el: draftRows[0], foundDraft: true };
        return { el: document.getElementById('tabelRekognisi'), foundDraft: false };
    }

    function findDetailLinkOnList() {
        const draftLinks = Array.from(document.querySelectorAll('#tabelRekognisi a[data-tour="btn-lihat-rekognisi"][data-tour-status="Draft"]'));
        const visibleDraftLink = draftLinks.find((a) => {
            const tr = a.closest('tr');
            return !tr || tr.style.display !== 'none';
        });
        if (visibleDraftLink) return { el: visibleDraftLink, foundDraft: true };
        if (draftLinks.length > 0) return { el: draftLinks[0], foundDraft: true };

        const anyLink = document.querySelector('#tabelRekognisi a[data-tour="btn-lihat-rekognisi"]');
        if (anyLink) return { el: anyLink, foundDraft: false };
        return { el: document.getElementById('tabelRekognisi'), foundDraft: false };
    }

    // Registry Skenario Guided Tutorial (Tahap 1-3 + Perluasan Detail & Ajukan Rekognisi)
    const TOURS = {
        'pengisian-rekognisi': {
            id: 'pengisian-rekognisi',
            name: 'Panduan Pengisian Form Rekognisi',
            steps: [
                {
                    key: 'hub-btn',
                    url: ROUTES.hub,
                    selector: '#dropdownBtn',
                    placement: 'bottom',
                    beforeShow: closeHubDropdown,
                    title: 'Buka Menu Rekognisi Dosen',
                    description: 'Langkah pertama, klik tombol "+ Rekognisi Dosen" yang ditandai kotak merah untuk membuka daftar kategori rekognisi yang tersedia.'
                },
                {
                    key: 'hub-menu-rekognisi',
                    url: ROUTES.hub,
                    selector: '[data-tour="menu-jenis-rekognisi"]',
                    placement: 'right',
                    beforeShow: openHubDropdown,
                    delayMs: 240,
                    title: 'Pilih Kategori Rekognisi',
                    description: 'Di dalam daftar kategori ini, pilih "Rekognisi" untuk menuju halaman daftar sekaligus formulir pengisian Rekognisi. Anda juga dapat mencari kategori melalui kotak pencarian di atas daftar.'
                },
                {
                    key: 'list-open-modal',
                    url: ROUTES.rekognisi,
                    selector: '[data-tour="btn-tambah-rekognisi"]',
                    placement: 'bottom',
                    beforeShow: closeRekognisiModal,
                    title: 'Buka Formulir Tambah Rekognisi',
                    description: 'Pada halaman Rekognisi, klik tombol "+ Tambah Rekognisi" untuk membuka jendela formulir pengisian data baru.'
                },
                {
                    key: 'modal-dosen',
                    url: ROUTES.rekognisi,
                    selector: '#id_dosen',
                    placement: 'right',
                    roles: ['admin', 'tendik'],
                    optional: true,
                    beforeShow: openRekognisiModal,
                    delayMs: 220,
                    title: 'Pilih Dosen Pemilik Rekognisi',
                    description: 'Khusus peran Admin dan Tendik, pilih terlebih dahulu nama dosen pemilik data rekognisi pada dropdown ini sebelum mengisi rincian kegiatan.'
                },
                {
                    key: 'modal-bentuk',
                    url: ROUTES.rekognisi,
                    selector: '#bentuk',
                    placement: 'right',
                    beforeShow: openRekognisiModal,
                    delayMs: 220,
                    title: 'Isi Bentuk Rekognisi',
                    description: 'Masukkan judul atau bentuk rekognisi yang diperoleh, misalnya Keynote Speaker, Narasumber Seminar, Reviewer Jurnal, atau Juri Lomba.'
                },
                {
                    key: 'modal-tahun',
                    url: ROUTES.rekognisi,
                    selector: '#tahun',
                    placement: 'right',
                    beforeShow: openRekognisiModal,
                    title: 'Isi Tahun Rekognisi',
                    description: 'Masukkan tahun pelaksanaan kegiatan rekognisi dengan format 4 digit angka (contoh: 2025).'
                },
                {
                    key: 'modal-tingkat',
                    url: ROUTES.rekognisi,
                    selector: '#tingkat',
                    placement: 'right',
                    beforeShow: openRekognisiModal,
                    title: 'Pilih Tingkat Rekognisi',
                    description: 'Pilih cakupan tingkatan rekognisi (Internasional, Nasional, Regional, atau Lokal). Tingkatan ini akan dihitung pada statistik persentase level di Dashboard Dosen setelah disetujui.'
                },
                {
                    key: 'modal-penyelenggara',
                    url: ROUTES.rekognisi,
                    selector: '#penyelenggara',
                    placement: 'right',
                    beforeShow: openRekognisiModal,
                    title: 'Isi Penyelenggara Rekognisi',
                    description: 'Tuliskan nama instansi, universitas, organisasi, atau lembaga penyelenggara kegiatan rekognisi tersebut.'
                },
                {
                    key: 'modal-bukti',
                    url: ROUTES.rekognisi,
                    selector: '#bukti_dropzone',
                    placement: 'top',
                    beforeShow: openRekognisiModal,
                    title: 'Unggah Bukti Pendukung (Opsional)',
                    description: 'Lampirkan dokumen bukti seperti SK, sertifikat, atau surat tugas dengan menyeret file ke kotak ini atau mengkliknya (format PDF, JPG, atau PNG, maksimal 5 MB).'
                },
                {
                    key: 'modal-save-draft',
                    url: ROUTES.rekognisi,
                    selector: '[data-tour="btn-simpan-rekognisi"]',
                    placement: 'top',
                    beforeShow: openRekognisiModal,
                    title: 'Simpan Data sebagai Draft',
                    description: 'Jika data sudah diisi, klik tombol "Tambah Rekognisi" sendiri untuk menyimpan data dengan status Draft (tutorial tidak akan menekan tombol ini secara otomatis). Setelah halaman memuat ulang, tutorial akan langsung melanjutkan ke daftar data. Anda juga bisa klik "Selanjutnya" untuk melihat langkah berikutnya di daftar tabel.'
                },
                {
                    key: 'list-draft-row',
                    url: ROUTES.rekognisi,
                    resolveTarget: () => findDraftRowOrTable().el,
                    placement: 'top',
                    beforeShow: closeRekognisiModal,
                    delayMs: 160,
                    title: 'Data Tersimpan dengan Status Draft',
                    resolveDescription: () => {
                        const info = findDraftRowOrTable();
                        if (info.foundDraft) {
                            return 'Data rekognisi yang baru Anda simpan tampil pada daftar ini dengan status "Draft". Status Draft berarti data belum diajukan untuk verifikasi dan masih dapat dilengkapi sebelum diajukan.';
                        }
                        return 'Data rekognisi yang baru disimpan akan muncul pada tabel ini dengan status "Draft". Saat ini belum ditemukan baris berstatus Draft pada tabel — silakan simpan data terlebih dahulu atau pilih data Draft Anda secara manual.';
                    }
                },
                {
                    key: 'list-open-detail',
                    url: ROUTES.rekognisi,
                    resolveTarget: () => findDetailLinkOnList().el,
                    placement: 'left',
                    beforeShow: closeRekognisiModal,
                    title: 'Buka Halaman Detail Rekognisi',
                    resolveDescription: () => {
                        const info = findDetailLinkOnList();
                        if (info.foundDraft) {
                            return 'Klik ikon mata (Lihat) pada baris data Draft yang ditandai kotak merah untuk membuka halaman Detail Rekognisi. Anda juga dapat menekan "Selanjutnya" agar tutorial mengarahkan ke halaman detail data tersebut.';
                        }
                        if (info.el && info.el.tagName === 'A') {
                            return 'Klik ikon mata (Lihat) pada baris rekognisi untuk membuka halaman Detail. Karena belum ada baris Draft, silakan pilih data yang ingin Anda lihat atau klik "Selanjutnya" untuk meninjau halaman detailnya.';
                        }
                        return 'Belum ada data rekognisi di tabel untuk dibuka detailnya. Simpan minimal satu data rekognisi terlebih dahulu, lalu klik ikon mata (Lihat) pada baris data Draft untuk melanjutkan ke halaman Detail.';
                    }
                },
                {
                    key: 'detail-status',
                    urlMatcher: isDetailRekognisiPath,
                    fallbackUrl: ROUTES.rekognisi,
                    selector: '[data-tour="detail-status-rekognisi"]',
                    placement: 'bottom',
                    title: 'Cek Status Rekognisi di Halaman Detail',
                    resolveDescription: () => {
                        const st = getDetailStatus();
                        if (st === 'Draft') {
                            return 'Pada bagian ini terlihat status rekognisi saat ini adalah "Draft". Artinya data masih tersimpan sementara dan siap Anda periksa sebelum diajukan untuk verifikasi.';
                        }
                        if (st) {
                            return `Bagian ini menampilkan status rekognisi saat ini ("${st}"). Untuk data yang baru dibuat dari formulir tambah, status awalnya adalah "Draft".`;
                        }
                        return 'Bagian ini menampilkan status terkini dari data rekognisi (Draft, Diajukan, Disetujui, atau Ditolak).';
                    }
                },
                {
                    key: 'detail-info',
                    urlMatcher: isDetailRekognisiPath,
                    fallbackUrl: ROUTES.rekognisi,
                    selector: '[data-tour="detail-info-rekognisi"]',
                    placement: 'bottom',
                    title: 'Periksa Informasi Utama Rekognisi',
                    description: 'Pastikan Bentuk Rekognisi, Tahun, Tingkat, dan Penyelenggara sudah sesuai. Secara bawaan field terkunci agar tidak berubah tidak sengaja — klik "Edit Rekognisi" di kanan atas apabila perlu memperbaiki data sebelum diajukan.'
                },
                {
                    key: 'detail-bukti',
                    urlMatcher: isDetailRekognisiPath,
                    fallbackUrl: ROUTES.rekognisi,
                    selector: '[data-tour="detail-bukti-rekognisi"]',
                    placement: 'top',
                    title: 'Periksa & Lengkapi Dokumen Bukti',
                    description: 'Bagian ini menampilkan dokumen bukti yang telah diunggah (SK, sertifikat, atau surat tugas). Jika belum lengkap, Anda dapat menambah dokumen melalui tombol "Unggah Bukti" sebelum mengajukan.'
                },
                {
                    key: 'detail-ajukan',
                    urlMatcher: isDetailRekognisiPath,
                    fallbackUrl: ROUTES.rekognisi,
                    selector: '[data-tour="btn-ajukan-rekognisi"]',
                    placement: 'top',
                    title: 'Ajukan Rekognisi untuk Proses Verifikasi',
                    resolveDescription: () => {
                        const btn = document.querySelector('[data-tour="btn-ajukan-rekognisi"]');
                        if (btn) {
                            return 'Klik tombol "Ajukan Rekognisi" secara manual apabila seluruh data dan bukti sudah siap. Penekanan tombol ini langsung mengubah status menjadi "Diajukan" untuk diverifikasi (tanpa dialog konfirmasi tambahan sebelum terkirim; notifikasi berhasil akan muncul setelah tersimpan). Tutorial tidak akan menekan tombol ini secara otomatis.';
                        }
                        const st = getDetailStatus();
                        if (st === 'Diajukan') {
                            return 'Data ini sudah berstatus "Diajukan", sehingga tombol "Ajukan Rekognisi" tidak lagi ditampilkan. Pengajuan Anda sedang menunggu proses verifikasi.';
                        }
                        return 'Tombol "Ajukan Rekognisi" tampil pada data yang belum berstatus Diajukan. Gunakan tombol tersebut secara manual jika data sudah siap diajukan.';
                    }
                },
                {
                    key: 'detail-submitted-done',
                    urlMatcher: isDetailRekognisiPath,
                    fallbackUrl: ROUTES.rekognisi,
                    onlyWhenSubmitted: true,
                    selector: '[data-tour="detail-status-rekognisi"]',
                    placement: 'bottom',
                    title: 'Rekognisi Berhasil Diajukan',
                    description: 'Status rekognisi kini telah berubah menjadi "Diajukan". Data Anda telah masuk ke antrean verifikasi. Klik "Selesai" untuk mengakhiri panduan.'
                }
            ]
        }
    };

    let state = null;
    let activeTargetEl = null;
    let resizeObserver = null;
    let rafId = null;
    let waitTimer = null;

    let highlightEl = null;
    let arrowSvg = null;
    let arrowLine = null;
    let popoverEl = null;
    let onboardingModalEl = null;
    let skipConfirmModalEl = null;

    function getDashboardOnboardingSteps() {
        const candidates = [
            {
                key: 'ob-dash-cards',
                url: ROUTES.home,
                selector: '#cardsContainer',
                placement: 'bottom',
                title: 'Kartu Statistik Rekognisi',
                description: 'Kartu ini menampilkan ringkasan jumlah rekognisi dosen yang telah disetujui berdasarkan kategori.'
            },
            {
                key: 'ob-dash-count',
                url: ROUTES.home,
                selector: '.badge-kategori-count',
                placement: 'bottom',
                title: 'Informasi Jumlah Kategori',
                description: 'Bagian ini menunjukkan jumlah kategori rekognisi yang sedang ditampilkan dibandingkan dengan seluruh kategori yang tersedia.'
            },
            {
                key: 'ob-dash-pager',
                url: ROUTES.home,
                selector: '#cardPagerControls',
                placement: 'bottom',
                optional: true,
                title: 'Navigasi Halaman Kategori',
                description: 'Gunakan tombol ini untuk berpindah halaman kartu statistik jika jumlah kategori melebihi kapasitas tampilan.'
            },
            {
                key: 'ob-dash-pilih-kategori',
                url: ROUTES.home,
                selector: '#btnPilihKategoriCard',
                placement: 'bottom',
                optional: true,
                title: 'Tombol Pilih Kategori',
                description: 'Melalui tombol ini, Anda dapat mengatur kategori rekognisi yang ingin ditampilkan pada Dashboard.'
            },
            {
                key: 'ob-dash-grafik',
                url: ROUTES.home,
                selector: '.grafik-panel-wrap',
                placement: 'top',
                title: 'Grafik Rekognisi',
                description: 'Grafik ini memberikan gambaran jumlah rekognisi berdasarkan tahun sehingga perkembangan rekognisi dapat dipantau. Anda juga dapat menekan tombol perbesar di pojok kanan atas grafik untuk melihat detail periode dan kategori.'
            },
            {
                key: 'ob-dash-level-dosen',
                url: ROUTES.home,
                selector: '#cardPersentaseLevelRekognisi',
                placement: 'left',
                roles: ['dosen'],
                optional: true,
                title: 'Persentase Level Rekognisi',
                description: 'Bagian ini menampilkan persentase rekognisi yang telah disetujui berdasarkan tingkat rekognisi.'
            },
            {
                key: 'ob-dash-level-eye-dosen',
                url: ROUTES.home,
                selector: '#cardPersentaseLevelRekognisi #btnShowPengajuanDitolak',
                placement: 'left',
                roles: ['dosen'],
                optional: true,
                title: 'Beralih Tampilan Panel',
                description: 'Tombol ini digunakan untuk beralih melihat informasi pengajuan yang ditolak beserta detail persentase rekognisi.'
            },
            {
                key: 'ob-dash-rejected-panel',
                url: ROUTES.home,
                selector: '#cardPengajuanDitolak',
                placement: 'left',
                roles: ['tendik', 'penanggung_jawab'],
                optional: true,
                title: 'Pengajuan Ditolak',
                description: 'Bagian ini menampilkan ringkasan pengajuan rekognisi yang berstatus ditolak. Anda juga dapat menggunakan tombol ikon mata di kanan atas panel untuk menyembunyikan atau menampilkan panel ini.'
            }
        ];

        return candidates.filter((step) => {
            if (Array.isArray(step.roles) && step.roles.length > 0 && !step.roles.includes(USER_ROLE)) {
                return false;
            }
            const el = document.querySelector(step.selector);
            return Boolean(el && isElementVisible(el));
        });
    }

    function getSidebarOnboardingSteps() {
        const nodes = Array.from(document.querySelectorAll('#separator-sidebar [data-menu-slug]'));
        const seen = new Set();
        const steps = [];

        nodes.forEach((node) => {
            const slug = String(node.getAttribute('data-menu-slug') || '').trim();
            if (!slug || seen.has(slug)) return;
            seen.add(slug);

            const label = String(node.getAttribute('title') || node.textContent || slug).trim();
            const meta = SIDEBAR_MENU_DESCRIPTIONS[slug] || {
                title: 'Menu ' + label,
                description: 'Menu navigasi untuk mengakses halaman "' + label + '".'
            };

            steps.push({
                key: 'ob-sidebar-' + slug,
                url: ROUTES.home,
                selector: '#separator-sidebar [data-menu-slug="' + slug.replace(/"/g, '\\"') + '"]',
                placement: 'right',
                optional: true,
                title: meta.title,
                description: meta.description
            });
        });

        return steps;
    }

    function getBodyAlpineData() {
        try {
            if (window.Alpine && typeof window.Alpine.$data === 'function') {
                return window.Alpine.$data(document.body);
            }
        } catch (e) {}
        return null;
    }

    function ensureSidebarExpandedForOnboarding() {
        const bodyData = getBodyAlpineData();
        if (!bodyData || typeof bodyData.sidebarOpen === 'undefined') return false;
        if (!sidebarChangedByTutorial) {
            sidebarSavedOpenState = Boolean(bodyData.sidebarOpen);
        }
        if (!bodyData.sidebarOpen) {
            bodyData.sidebarOpen = true;
            sidebarChangedByTutorial = true;
            return true;
        }
        return false;
    }

    function restoreSidebarIfNeeded() {
        if (!sidebarChangedByTutorial) return;
        const bodyData = getBodyAlpineData();
        if (bodyData && typeof bodyData.sidebarOpen !== 'undefined' && sidebarSavedOpenState !== null) {
            bodyData.sidebarOpen = sidebarSavedOpenState;
        }
        sidebarChangedByTutorial = false;
        sidebarSavedOpenState = null;
    }

    function saveState(nextState) {
        state = nextState;
        try {
            if (nextState) {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify(nextState));
            } else {
                sessionStorage.removeItem(STORAGE_KEY);
            }
        } catch (e) {}
    }

    function loadState() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || !parsed.active) return null;
            if (CURRENT_USER_ID === null || Number(parsed.userId) !== Number(CURRENT_USER_ID)) {
                sessionStorage.removeItem(STORAGE_KEY);
                return null;
            }
            if (parsed.isOnboarding && !HAS_ONBOARDING_SESSION) {
                sessionStorage.removeItem(STORAGE_KEY);
                return null;
            }
            if (!parsed.isOnboarding && !TOURS[parsed.tourId]) {
                return null;
            }
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function persistTutorialStatus(status, tourId) {
        if (status !== 'completed' && status !== 'skipped') {
            return Promise.resolve({ ok: false, message: 'Status tutorial tidak valid.' });
        }
        if (CURRENT_USER_ID === null || !STATUS_ENDPOINT) {
            return Promise.resolve({ ok: false, message: 'Sesi pengguna tidak valid.' });
        }
        if (!HAS_ONBOARDING_SESSION) {
            return Promise.resolve({ ok: false, message: 'Sesi onboarding tidak aktif.' });
        }
        if (statusSaveInFlight) {
            return Promise.resolve({ ok: false, inFlight: true, message: 'Penyimpanan sedang diproses.' });
        }

        statusSaveInFlight = true;
        return fetch(STATUS_ENDPOINT, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                status: status,
                tour_id: tourId || 'onboarding',
            }),
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (res.ok && data && data.success) {
                    persistedTutorialStatus = status;
                    return { ok: true, data: data };
                }
                const msg = (data && data.message)
                    ? data.message
                    : 'Gagal menyimpan status panduan. Silakan coba kembali.';
                return { ok: false, status: res.status, message: msg };
            });
        }).catch(function () {
            return {
                ok: false,
                message: 'Tidak dapat menghubungi server untuk menyimpan status panduan. Periksa koneksi lalu coba kembali.',
            };
        }).finally(function () {
            statusSaveInFlight = false;
        });
    }

    function getEligibleSteps(tourId, currentState) {
        const tour = TOURS[tourId];
        if (!tour) return [];
        const showSubmittedStep = Boolean(currentState && currentState.submittedConfirmed);
        return tour.steps.filter((step) => {
            if (step.onlyWhenSubmitted && !showSubmittedStep) {
                return false;
            }
            if (Array.isArray(step.roles) && step.roles.length > 0) {
                return step.roles.includes(USER_ROLE);
            }
            return true;
        });
    }

    function stepMatchesCurrentPage(step, currentPath) {
        if (typeof step.urlMatcher === 'function') {
            return step.urlMatcher(currentPath);
        }
        if (step.url) {
            return currentPath === toPath(step.url);
        }
        return true;
    }

    function ensureOverlayDom() {
        if (highlightEl && popoverEl && arrowSvg) return;

        highlightEl = document.createElement('div');
        highlightEl.id = 'gt-highlight-box';
        highlightEl.setAttribute('aria-hidden', 'true');

        arrowSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        arrowSvg.id = 'gt-arrow-layer';
        arrowSvg.setAttribute('aria-hidden', 'true');
        arrowSvg.innerHTML = `
            <defs>
                <marker id="gt-arrowhead" markerWidth="10" markerHeight="10" refX="8" refY="5" orient="auto">
                    <path d="M 0 1 L 9 5 L 0 9 z" fill="#EF4444"></path>
                </marker>
            </defs>
            <line id="gt-arrow-line" x1="0" y1="0" x2="0" y2="0"
                  stroke="#EF4444" stroke-width="3" stroke-linecap="round"
                  marker-end="url(#gt-arrowhead)"></line>
        `;
        arrowLine = arrowSvg.querySelector('#gt-arrow-line');

        popoverEl = document.createElement('div');
        popoverEl.id = 'gt-popover';
        popoverEl.setAttribute('role', 'dialog');
        popoverEl.setAttribute('aria-live', 'polite');
        popoverEl.innerHTML = `
            <div class="gt-progress-track">
                <div id="gt-progress-fill" class="gt-progress-fill"></div>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 18px 0;">
                <span id="gt-step-badge" style="display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 9999px; background-color: #E6F4F4; border: 1px solid rgba(0, 106, 113, 0.18); font-size: 11px; font-weight: 700; color: #006A71; letter-spacing: 0.01em;">Langkah 1</span>
                <span style="font-size: 11px; font-weight: 600; color: #94A3B8; letter-spacing: 0.02em;">Panduan Interaktif</span>
            </div>
            <div style="padding: 12px 18px 16px;">
                <h4 id="gt-title" style="margin: 0 0 8px 0; font-size: 15.5px; font-weight: 700; color: #0F172A; line-height: 1.4;"></h4>
                <p id="gt-desc" style="margin: 0; font-size: 13px; color: #475569; line-height: 1.65;"></p>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 18px; background-color: #F8FAFC; border-top: 1px solid #EEF2F6;">
                <button type="button" id="gt-skip-btn" class="gt-btn-skip">
                    Lewati
                </button>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" id="gt-prev-btn" class="gt-btn-prev">
                        Sebelumnya
                    </button>
                    <button type="button" id="gt-next-btn" class="gt-btn-next">
                        Selanjutnya
                    </button>
                </div>
            </div>
        `;

        // Mencegah klik pada popover menutup dropdown atau modal yang sedang dijelaskan
        popoverEl.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        popoverEl.querySelector('#gt-skip-btn').addEventListener('click', function () {
            if (state && state.isOnboarding) {
                openSkipConfirmModal();
            } else {
                stop();
            }
        });
        popoverEl.querySelector('#gt-prev-btn').addEventListener('click', prev);
        popoverEl.querySelector('#gt-next-btn').addEventListener('click', next);

        document.body.appendChild(highlightEl);
        document.body.appendChild(arrowSvg);
        document.body.appendChild(popoverEl);
    }

    function hideOverlay() {
        if (waitTimer) {
            clearTimeout(waitTimer);
            waitTimer = null;
        }
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (resizeObserver) {
            resizeObserver.disconnect();
            resizeObserver = null;
        }
        activeTargetEl = null;
        if (highlightEl) highlightEl.style.display = 'none';
        if (arrowSvg) arrowSvg.style.display = 'none';
        if (popoverEl) popoverEl.style.display = 'none';
    }

    function isElementVisible(el) {
        if (!el) return false;
        const rect = el.getBoundingClientRect();
        const style = window.getComputedStyle(el);
        return rect.width > 0 && rect.height > 0 && style.visibility !== 'hidden' && style.display !== 'none';
    }

    function positionOverlay(el, step) {
        if (!highlightEl || !popoverEl || !arrowSvg) return;

        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const isMobile = vw < 640;

        popoverEl.style.display = 'block';

        if (!el || !isElementVisible(el)) {
            highlightEl.style.display = 'none';
            arrowSvg.style.display = 'none';
            if (!isMobile) {
                const pw = popoverEl.offsetWidth || 380;
                const ph = popoverEl.offsetHeight || 200;
                popoverEl.style.left = Math.max(12, Math.round((vw - pw) / 2)) + 'px';
                popoverEl.style.top = Math.max(12, Math.round((vh - ph) / 2)) + 'px';
            }
            return;
        }

        const pad = 6;
        const rect = el.getBoundingClientRect();
        const hLeft = Math.max(4, rect.left - pad);
        const hTop = Math.max(4, rect.top - pad);
        const hWidth = Math.min(vw - hLeft - 4, rect.width + pad * 2);
        const hHeight = Math.min(vh - hTop - 4, rect.height + pad * 2);

        highlightEl.style.display = 'block';
        highlightEl.style.left = hLeft + 'px';
        highlightEl.style.top = hTop + 'px';
        highlightEl.style.width = Math.max(16, hWidth) + 'px';
        highlightEl.style.height = Math.max(16, hHeight) + 'px';

        const pw = popoverEl.offsetWidth || 380;
        const ph = popoverEl.offsetHeight || 200;
        const gap = 36;
        const margin = 12;

        if (!isMobile) {
            const placements = [step.placement || 'bottom', 'bottom', 'top', 'right', 'left'];
            let chosen = null;
            let pLeft = margin;
            let pTop = margin;

            for (const dir of placements) {
                if (dir === 'bottom' && hTop + hHeight + gap + ph + margin <= vh) {
                    pLeft = Math.min(Math.max(margin, rect.left + (rect.width - pw) / 2), vw - pw - margin);
                    pTop = hTop + hHeight + gap;
                    chosen = 'bottom';
                    break;
                }
                if (dir === 'top' && hTop - gap - ph >= margin) {
                    pLeft = Math.min(Math.max(margin, rect.left + (rect.width - pw) / 2), vw - pw - margin);
                    pTop = hTop - gap - ph;
                    chosen = 'top';
                    break;
                }
                if (dir === 'right' && hLeft + hWidth + gap + pw + margin <= vw) {
                    pLeft = hLeft + hWidth + gap;
                    pTop = Math.min(Math.max(margin, rect.top + (rect.height - ph) / 2), vh - ph - margin);
                    chosen = 'right';
                    break;
                }
                if (dir === 'left' && hLeft - gap - pw >= margin) {
                    pLeft = hLeft - gap - pw;
                    pTop = Math.min(Math.max(margin, rect.top + (rect.height - ph) / 2), vh - ph - margin);
                    chosen = 'left';
                    break;
                }
            }

            if (!chosen) {
                pLeft = Math.min(Math.max(margin, rect.left + (rect.width - pw) / 2), vw - pw - margin);
                pTop = (hTop > vh / 2)
                    ? Math.max(margin, hTop - ph - 24)
                    : Math.min(vh - ph - margin, hTop + hHeight + 24);
            }

            popoverEl.style.left = Math.round(pLeft) + 'px';
            popoverEl.style.top = Math.round(pTop) + 'px';
        }

        // Gambar panah SVG dari tepi popover terdekat menuju tepi kotak highlight merah
        const popRect = popoverEl.getBoundingClientRect();
        const tCx = hLeft + hWidth / 2;
        const tCy = hTop + hHeight / 2;
        const pCx = popRect.left + popRect.width / 2;
        const pCy = popRect.top + popRect.height / 2;

        let x1 = pCx, y1 = pCy, x2 = tCx, y2 = tCy;
        const dx = tCx - pCx;
        const dy = tCy - pCy;

        if (Math.abs(dy) >= Math.abs(dx)) {
            if (dy < 0) {
                x1 = Math.min(Math.max(popRect.left + 24, tCx), popRect.right - 24);
                y1 = popRect.top - 2;
                x2 = tCx;
                y2 = hTop + hHeight + 4;
            } else {
                x1 = Math.min(Math.max(popRect.left + 24, tCx), popRect.right - 24);
                y1 = popRect.bottom + 2;
                x2 = tCx;
                y2 = hTop - 4;
            }
        } else {
            if (dx < 0) {
                x1 = popRect.left - 2;
                y1 = Math.min(Math.max(popRect.top + 24, tCy), popRect.bottom - 24);
                x2 = hLeft + hWidth + 4;
                y2 = tCy;
            } else {
                x1 = popRect.right + 2;
                y1 = Math.min(Math.max(popRect.top + 24, tCy), popRect.bottom - 24);
                x2 = hLeft - 4;
                y2 = tCy;
            }
        }

        const dist = Math.hypot(x2 - x1, y2 - y1);
        if (dist >= 14 && dist <= 520) {
            arrowLine.setAttribute('x1', String(Math.round(x1)));
            arrowLine.setAttribute('y1', String(Math.round(y1)));
            arrowLine.setAttribute('x2', String(Math.round(x2)));
            arrowLine.setAttribute('y2', String(Math.round(y2)));
            arrowSvg.style.display = 'block';
        } else {
            arrowSvg.style.display = 'none';
        }
    }

    function scheduleReposition() {
        if (!state || !state.active) return;
        if (state.isOnboarding && (state.onboardingPhase === 'welcome' || state.onboardingPhase === 'pre-practice' || state.onboardingPhase === 'completed')) {
            return;
        }
        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(() => {
            let steps;
            if (state.isOnboarding && state.onboardingPhase === 'dashboard') {
                steps = getDashboardOnboardingSteps();
            } else if (state.isOnboarding && state.onboardingPhase === 'sidebar') {
                steps = getSidebarOnboardingSteps();
            } else {
                steps = getEligibleSteps(state.tourId, state);
            }
            const step = steps[state.stepIndex];
            if (step && activeTargetEl) positionOverlay(activeTargetEl, step);
        });
    }

    function resolveStepTarget(step) {
        if (typeof step.resolveTarget === 'function') {
            return step.resolveTarget();
        }
        if (step.selector) {
            return document.querySelector(step.selector);
        }
        return null;
    }

    function renderCurrentStep() {
        if (!state || !state.active) return;

        const currentPath = toPath(window.location.href);

        // Deteksi status aktual setelah pengguna menekan tombol Ajukan Rekognisi secara manual & halaman reload
        if (state.pendingManualSubmit && isDetailRekognisiPath(currentPath)) {
            state.pendingManualSubmit = false;
            if (getDetailStatus() === 'Diajukan') {
                state.submittedConfirmed = true;
                const updatedSteps = getEligibleSteps(state.tourId, state);
                state.stepIndex = updatedSteps.length - 1;
            }
            saveState(state);
        }

        // Jika pengguna baru saja menyimpan Draft di modal dan halaman reload ke /rekognisi-dosen
        if (state.pendingDraftSave && currentPath === toPath(ROUTES.rekognisi)) {
            state.pendingDraftSave = false;
            const stepsNow = getEligibleSteps(state.tourId, state);
            const draftRowIdx = stepsNow.findIndex((s) => s.key === 'list-draft-row');
            if (draftRowIdx >= 0) {
                state.stepIndex = draftRowIdx;
            }
            saveState(state);
        }

        // Jika pengguna mengklik manual tombol mata (Lihat) menuju halaman detail saat berada di langkah daftar
        if (isDetailRekognisiPath(currentPath)) {
            state.detailUrl = window.location.pathname;
            const stepsNow = getEligibleSteps(state.tourId, state);
            const cur = stepsNow[state.stepIndex];
            if (cur && !stepMatchesCurrentPage(cur, currentPath)) {
                const firstDetailIdx = stepsNow.findIndex((s) => s.key === 'detail-status');
                if (firstDetailIdx >= 0) {
                    state.stepIndex = firstDetailIdx;
                }
            }
            saveState(state);
        }

        const steps = getEligibleSteps(state.tourId, state);
        if (steps.length === 0) {
            stop();
            return;
        }

        const idx = Math.max(0, Math.min(state.stepIndex, steps.length - 1));
        state.stepIndex = idx;
        saveState(state);

        const step = steps[idx];

        // Perpindahan halaman otomatis apabila langkah membutuhkan halaman lain
        if (!stepMatchesCurrentPage(step, currentPath)) {
            if (step.url) {
                window.location.href = step.url;
                return;
            }
            if (step.urlMatcher && state.detailUrl) {
                window.location.href = state.detailUrl;
                return;
            }
            if (step.fallbackUrl && currentPath !== toPath(step.fallbackUrl)) {
                window.location.href = step.fallbackUrl;
                return;
            }
        }

        ensureOverlayDom();

        const descText = typeof step.resolveDescription === 'function'
            ? step.resolveDescription()
            : step.description;

        function formatDescriptionHtml(raw) {
            const escaped = String(raw || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            return escaped.replace(/"([^"]+)"/g, '<strong>&ldquo;$1&rdquo;</strong>');
        }

        const progressPct = Math.round(((idx + 1) / steps.length) * 100);
        const progressFill = popoverEl.querySelector('#gt-progress-fill');
        if (progressFill) {
            progressFill.style.width = progressPct + '%';
        }

        popoverEl.querySelector('#gt-step-badge').textContent = `Langkah ${idx + 1} dari ${steps.length}`;
        popoverEl.querySelector('#gt-title').textContent = step.title;
        popoverEl.querySelector('#gt-desc').innerHTML = formatDescriptionHtml(descText);

        const prevBtn = popoverEl.querySelector('#gt-prev-btn');
        const nextBtn = popoverEl.querySelector('#gt-next-btn');
        const skipBtn = popoverEl.querySelector('#gt-skip-btn');

        prevBtn.style.display = idx > 0 ? 'inline-flex' : 'none';
        skipBtn.style.display = idx === steps.length - 1 ? 'none' : 'inline-flex';
        nextBtn.textContent = idx === steps.length - 1 ? 'Selesai' : 'Selanjutnya';

        if (typeof step.beforeShow === 'function') {
            try {
                step.beforeShow();
            } catch (e) {}
        }

        const startDelay = step.delayMs || 80;
        let attempts = 0;
        const maxAttempts = 16;

        function tryLocate() {
            const el = resolveStepTarget(step);
            if (el && isElementVisible(el)) {
                activeTargetEl = el;
                try {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
                } catch (e) {}

                positionOverlay(el, step);
                setTimeout(() => positionOverlay(el, step), 260);

                if (window.ResizeObserver) {
                    if (resizeObserver) resizeObserver.disconnect();
                    resizeObserver = new ResizeObserver(() => scheduleReposition());
                    resizeObserver.observe(el);
                }
                return;
            }

            attempts++;
            if (attempts < maxAttempts) {
                waitTimer = setTimeout(tryLocate, 100);
            } else if (step.optional && idx < steps.length - 1) {
                state.stepIndex = idx + 1;
                saveState(state);
                renderCurrentStep();
            } else {
                activeTargetEl = null;
                positionOverlay(null, step);
            }
        }

        if (waitTimer) clearTimeout(waitTimer);
        waitTimer = setTimeout(tryLocate, startDelay);
    }

    function ensureOnboardingModalsDom() {
        if (!onboardingModalEl) {
            onboardingModalEl = document.createElement('div');
            onboardingModalEl.id = 'gt-onboarding-modal';
            onboardingModalEl.className = 'gt-ob-backdrop';
            onboardingModalEl.setAttribute('role', 'dialog');
            onboardingModalEl.setAttribute('aria-modal', 'true');
            onboardingModalEl.setAttribute('aria-labelledby', 'gt-ob-title');
            onboardingModalEl.innerHTML = `
                <div class="gt-ob-dialog" id="gt-ob-dialog">
                    <div class="gt-ob-side">
                        <div>
                            <span id="gt-ob-side-badge" class="gt-ob-side-badge">Panduan Pengenalan</span>
                            <div class="gt-ob-side-icon" id="gt-ob-side-icon" style="margin-top: 18px;" aria-hidden="true">
                                <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                        </div>
                        <ul class="gt-ob-roadmap" id="gt-ob-roadmap">
                            <li><span class="gt-ob-roadmap-dot">1</span><span>Kenali Dashboard</span></li>
                            <li><span class="gt-ob-roadmap-dot">2</span><span>Kenali Navigasi Sidebar</span></li>
                            <li><span class="gt-ob-roadmap-dot">3</span><span>Praktik Pengajuan Rekognisi</span></li>
                        </ul>
                    </div>
                    <div class="gt-ob-main">
                        <div class="gt-ob-body">
                            <h3 id="gt-ob-title" class="gt-ob-title"></h3>
                            <p id="gt-ob-greeting" class="gt-ob-greeting" style="display: none;"></p>
                            <div id="gt-ob-paragraphs"></div>
                            <div id="gt-ob-callout" class="gt-ob-callout" style="display: none;"></div>
                            <div id="gt-ob-error" class="gt-ob-error" role="alert"></div>
                        </div>
                        <div class="gt-ob-footer">
                            <button type="button" id="gt-ob-skip-btn" class="gt-ob-btn-skip">Lewati Tutorial</button>
                            <div class="gt-ob-footer-right">
                                <button type="button" id="gt-ob-prev-btn" class="gt-ob-btn-secondary" style="display: none;">Sebelumnya</button>
                                <button type="button" id="gt-ob-close-fallback-btn" class="gt-ob-btn-secondary" style="display: none;">Tutup Sementara</button>
                                <button type="button" id="gt-ob-primary-btn" class="gt-ob-btn-primary">Selanjutnya</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(onboardingModalEl);
        }

        if (!skipConfirmModalEl) {
            skipConfirmModalEl = document.createElement('div');
            skipConfirmModalEl.id = 'gt-skip-confirm-modal';
            skipConfirmModalEl.className = 'gt-skip-confirm-backdrop';
            skipConfirmModalEl.setAttribute('role', 'dialog');
            skipConfirmModalEl.setAttribute('aria-modal', 'true');
            skipConfirmModalEl.setAttribute('aria-labelledby', 'gt-skip-confirm-title');
            skipConfirmModalEl.innerHTML = `
                <div class="gt-skip-confirm-dialog">
                    <div style="padding: 22px 22px 16px;">
                        <div style="width: 44px; height: 44px; border-radius: 12px; background: #FEF2F2; color: #DC2626; display: flex; align-items: center; justify-content: center; margin-bottom: 14px;" aria-hidden="true">
                            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.14l-7.5-13a1 1 0 00-1.74 0z" />
                            </svg>
                        </div>
                        <h3 id="gt-skip-confirm-title" style="margin: 0 0 8px 0; font-size: 16.5px; font-weight: 700; color: #0F172A;">Lewati seluruh panduan pengenalan?</h3>
                        <p id="gt-skip-confirm-desc" style="margin: 0; font-size: 13.5px; color: #475569; line-height: 1.6;">
                            Anda tetap dapat membuka panduan secara manual kapan saja melalui ${GUIDE_MENU_LABEL}.
                        </p>
                        <div id="gt-skip-confirm-error" class="gt-ob-error" role="alert"></div>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; padding: 13px 22px; background: #F8FAFC; border-top: 1px solid #EEF2F6;">
                        <button type="button" id="gt-skip-cancel-btn" class="gt-ob-btn-secondary">Lanjutkan Panduan</button>
                        <button type="button" id="gt-skip-confirm-btn" class="gt-ob-btn-danger">Ya, Lewati</button>
                    </div>
                </div>
            `;
            document.body.appendChild(skipConfirmModalEl);

            skipConfirmModalEl.querySelector('#gt-skip-cancel-btn').addEventListener('click', closeSkipConfirmModal);
            skipConfirmModalEl.querySelector('#gt-skip-confirm-btn').addEventListener('click', confirmSkipOnboarding);
        }
    }

    function hideOnboardingModal() {
        if (onboardingModalEl) {
            onboardingModalEl.classList.remove('is-open');
        }
    }

    function isSkipConfirmOpen() {
        return Boolean(skipConfirmModalEl && skipConfirmModalEl.classList.contains('is-open'));
    }

    function openSkipConfirmModal() {
        ensureOnboardingModalsDom();
        const errEl = skipConfirmModalEl.querySelector('#gt-skip-confirm-error');
        const confirmBtn = skipConfirmModalEl.querySelector('#gt-skip-confirm-btn');
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.remove('is-visible');
        }
        if (confirmBtn) {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Ya, Lewati';
        }
        skipConfirmModalEl.classList.add('is-open');
        const cancelBtn = skipConfirmModalEl.querySelector('#gt-skip-cancel-btn');
        if (cancelBtn) cancelBtn.focus();
    }

    function closeSkipConfirmModal() {
        if (!skipConfirmModalEl) return;
        skipConfirmModalEl.classList.remove('is-open');
    }

    function confirmSkipOnboarding() {
        if (!skipConfirmModalEl) return;
        const confirmBtn = skipConfirmModalEl.querySelector('#gt-skip-confirm-btn');
        const cancelBtn = skipConfirmModalEl.querySelector('#gt-skip-cancel-btn');
        const errEl = skipConfirmModalEl.querySelector('#gt-skip-confirm-error');

        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Menyimpan...';
        }
        if (cancelBtn) cancelBtn.disabled = true;
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.remove('is-visible');
        }

        const tourId = (state && state.onboardingPhase === 'practice') ? AUTO_START_TOUR_ID : 'onboarding';
        persistTutorialStatus('skipped', tourId).then(function (result) {
            if (cancelBtn) cancelBtn.disabled = false;
            if (result && result.ok) {
                closeSkipConfirmModal();
                hideOnboardingModal();
                restoreSidebarIfNeeded();
                saveState(null);
                hideOverlay();
                return;
            }
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Coba Lagi';
            }
            if (errEl) {
                errEl.textContent = (result && result.message)
                    ? result.message
                    : 'Gagal menyimpan status lewati. Silakan coba kembali.';
                errEl.classList.add('is-visible');
            }
        });
    }

    function renderOnboardingModalPhase(phase) {
        ensureOnboardingModalsDom();
        hideOverlay();

        const badgeEl = onboardingModalEl.querySelector('#gt-ob-side-badge');
        const titleEl = onboardingModalEl.querySelector('#gt-ob-title');
        const greetingEl = onboardingModalEl.querySelector('#gt-ob-greeting');
        const paragraphsEl = onboardingModalEl.querySelector('#gt-ob-paragraphs');
        const calloutEl = onboardingModalEl.querySelector('#gt-ob-callout');
        const errorEl = onboardingModalEl.querySelector('#gt-ob-error');
        const skipBtn = onboardingModalEl.querySelector('#gt-ob-skip-btn');
        const prevBtn = onboardingModalEl.querySelector('#gt-ob-prev-btn');
        const fallbackCloseBtn = onboardingModalEl.querySelector('#gt-ob-close-fallback-btn');
        const primaryBtn = onboardingModalEl.querySelector('#gt-ob-primary-btn');

        errorEl.textContent = '';
        errorEl.classList.remove('is-visible');
        calloutEl.style.display = 'none';
        greetingEl.style.display = 'none';
        prevBtn.style.display = 'none';
        fallbackCloseBtn.style.display = 'none';
        skipBtn.style.display = 'inline-flex';
        primaryBtn.disabled = false;

        // Bersihkan handler lama dengan cloneNode agar tidak pernah menumpuk
        const freshSkip = skipBtn.cloneNode(true);
        const freshPrev = prevBtn.cloneNode(true);
        const freshFallback = fallbackCloseBtn.cloneNode(true);
        const freshPrimary = primaryBtn.cloneNode(true);
        skipBtn.replaceWith(freshSkip);
        prevBtn.replaceWith(freshPrev);
        fallbackCloseBtn.replaceWith(freshFallback);
        primaryBtn.replaceWith(freshPrimary);

        freshSkip.addEventListener('click', openSkipConfirmModal);
        freshFallback.addEventListener('click', function () {
            hideOnboardingModal();
            restoreSidebarIfNeeded();
            hideOverlay();
        });

        paragraphsEl.innerHTML = '';
        function addParagraph(text) {
            const p = document.createElement('p');
            p.className = 'gt-ob-text';
            p.textContent = text;
            paragraphsEl.appendChild(p);
        }

        if (phase === 'welcome') {
            badgeEl.textContent = 'Tahap 1 • Selamat Datang';
            titleEl.textContent = 'Selamat Datang!';
            greetingEl.textContent = 'Halo, ' + USER_DISPLAY_NAME + '!';
            greetingEl.style.display = 'block';
            addParagraph('Selamat datang di Website Rekognisi Dosen Universitas YARSI.');
            addParagraph('Melalui panduan singkat ini, Anda akan mengenal halaman Dashboard, menu navigasi, serta cara melakukan pengajuan rekognisi.');
            freshPrimary.textContent = 'Selanjutnya';
            freshPrimary.addEventListener('click', function () {
                hideOnboardingModal();
                enterOnboardingPhase('dashboard', 0);
            });
        } else if (phase === 'pre-practice') {
            badgeEl.textContent = 'Tahap 4 • Persiapan Praktik';
            titleEl.textContent = 'Saatnya Mencoba!';
            addParagraph('Anda sudah mengenal halaman Dashboard dan menu navigasi Website Rekognisi Dosen.');
            addParagraph('Selanjutnya, mari pelajari cara menambahkan data rekognisi, mengisi informasi yang diperlukan, serta mengajukan rekognisi.');
            freshPrev.style.display = 'inline-flex';
            freshPrev.addEventListener('click', function () {
                hideOnboardingModal();
                const sidebarSteps = getSidebarOnboardingSteps();
                if (sidebarSteps.length > 0) {
                    enterOnboardingPhase('sidebar', sidebarSteps.length - 1);
                } else {
                    const dashSteps = getDashboardOnboardingSteps();
                    if (dashSteps.length > 0) {
                        enterOnboardingPhase('dashboard', dashSteps.length - 1);
                    } else {
                        enterOnboardingPhase('welcome', 0);
                    }
                }
            });
            freshPrimary.textContent = 'Mulai Praktik';
            freshPrimary.addEventListener('click', function () {
                hideOnboardingModal();
                enterOnboardingPhase('practice', 0);
            });
        } else if (phase === 'completed') {
            badgeEl.textContent = 'Tahap 6 • Selesai';
            titleEl.textContent = 'Tutorial Selesai!';
            addParagraph('Selamat! Anda telah menyelesaikan panduan pengenalan Website Rekognisi Dosen.');
            addParagraph('Sekarang Anda sudah mengenal Dashboard, menu navigasi, serta cara melakukan pengajuan rekognisi.');
            addParagraph('Anda dapat mulai menggunakan fitur-fitur yang tersedia sesuai hak akses akun Anda.');
            calloutEl.textContent = 'Jika membutuhkan panduan kembali, Anda dapat mengakses ' + GUIDE_MENU_LABEL + ' → Panduan Pengguna.';
            calloutEl.style.display = 'block';
            freshSkip.style.display = 'none';
            freshPrimary.textContent = 'Selesai';
            freshPrimary.addEventListener('click', function () {
                freshPrimary.disabled = true;
                freshPrimary.textContent = 'Menyimpan...';
                errorEl.textContent = '';
                errorEl.classList.remove('is-visible');

                persistTutorialStatus('completed', AUTO_START_TOUR_ID).then(function (result) {
                    if (result && result.ok) {
                        hideOnboardingModal();
                        restoreSidebarIfNeeded();
                        saveState(null);
                        hideOverlay();
                        return;
                    }
                    freshPrimary.disabled = false;
                    freshPrimary.textContent = 'Coba Lagi';
                    freshFallback.style.display = 'inline-flex';
                    errorEl.textContent = (result && result.message)
                        ? result.message
                        : 'Gagal menyimpan status selesai. Silakan coba kembali.';
                    errorEl.classList.add('is-visible');
                });
            });
        }

        onboardingModalEl.classList.add('is-open');
        freshPrimary.focus();
    }

    function enterOnboardingPhase(phase, stepIndex) {
        if (!state || !state.active || !state.isOnboarding) return;

        if (phase !== 'sidebar') {
            restoreSidebarIfNeeded();
        }

        state.onboardingPhase = phase;
        state.stepIndex = Math.max(0, Number(stepIndex) || 0);
        saveState(state);

        if (phase === 'welcome' || phase === 'pre-practice' || phase === 'completed') {
            renderOnboardingModalPhase(phase);
            return;
        }

        if (phase === 'dashboard') {
            hideOnboardingModal();
            const dashSteps = getDashboardOnboardingSteps();
            if (dashSteps.length === 0) {
                enterOnboardingPhase('sidebar', 0);
                return;
            }
            if (state.stepIndex >= dashSteps.length) {
                state.stepIndex = dashSteps.length - 1;
                saveState(state);
            }
            renderOnboardingHighlightStep('dashboard', dashSteps);
            return;
        }

        if (phase === 'sidebar') {
            hideOnboardingModal();
            const changed = ensureSidebarExpandedForOnboarding();
            const runSidebar = function () {
                const sidebarSteps = getSidebarOnboardingSteps();
                if (sidebarSteps.length === 0) {
                    restoreSidebarIfNeeded();
                    enterOnboardingPhase('pre-practice', 0);
                    return;
                }
                if (state.stepIndex >= sidebarSteps.length) {
                    state.stepIndex = sidebarSteps.length - 1;
                    saveState(state);
                }
                renderOnboardingHighlightStep('sidebar', sidebarSteps);
            };
            if (changed) {
                window.setTimeout(runSidebar, 320);
            } else {
                runSidebar();
            }
            return;
        }

        if (phase === 'practice') {
            hideOnboardingModal();
            state.tourId = AUTO_START_TOUR_ID;
            saveState(state);
            renderCurrentStep();
        }
    }

    function renderOnboardingHighlightStep(phase, steps) {
        if (!state || !state.active || !state.isOnboarding) return;
        const idx = Math.max(0, Math.min(state.stepIndex, steps.length - 1));
        state.stepIndex = idx;
        saveState(state);

        const step = steps[idx];
        const el = document.querySelector(step.selector);
        if (!el || !isElementVisible(el)) {
            if (idx < steps.length - 1) {
                state.stepIndex = idx + 1;
                saveState(state);
                renderOnboardingHighlightStep(phase, steps);
            } else if (phase === 'dashboard') {
                enterOnboardingPhase('sidebar', 0);
            } else {
                restoreSidebarIfNeeded();
                enterOnboardingPhase('pre-practice', 0);
            }
            return;
        }

        ensureOverlayDom();
        const phaseLabel = phase === 'dashboard' ? 'Pengenalan Dashboard' : 'Pengenalan Sidebar';
        const progressPct = Math.round(((idx + 1) / steps.length) * 100);
        const progressFill = popoverEl.querySelector('#gt-progress-fill');
        if (progressFill) progressFill.style.width = progressPct + '%';

        popoverEl.querySelector('#gt-step-badge').textContent = `${phaseLabel} • ${idx + 1}/${steps.length}`;
        popoverEl.querySelector('#gt-title').textContent = step.title;
        popoverEl.querySelector('#gt-desc').textContent = step.description;

        const prevBtn = popoverEl.querySelector('#gt-prev-btn');
        const nextBtn = popoverEl.querySelector('#gt-next-btn');
        const skipBtn = popoverEl.querySelector('#gt-skip-btn');

        prevBtn.style.display = 'inline-flex';
        skipBtn.style.display = 'inline-flex';
        skipBtn.textContent = 'Lewati Tutorial';
        nextBtn.textContent = 'Selanjutnya';

        activeTargetEl = el;
        try {
            el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
        } catch (e) {}

        positionOverlay(el, step);
        window.setTimeout(() => positionOverlay(el, step), 260);

        if (window.ResizeObserver) {
            if (resizeObserver) resizeObserver.disconnect();
            resizeObserver = new ResizeObserver(() => {
                if (state && state.active && activeTargetEl) {
                    positionOverlay(activeTargetEl, step);
                }
            });
            resizeObserver.observe(el);
        }
    }

    function startOnboarding() {
        if (state && state.active) return;
        if (CURRENT_USER_ID === null || !HAS_ONBOARDING_SESSION) return;

        const initialState = {
            userId: CURRENT_USER_ID,
            isOnboarding: true,
            onboardingPhase: 'welcome',
            tourId: AUTO_START_TOUR_ID,
            stepIndex: 0,
            active: true,
            detailUrl: null,
            pendingDraftSave: false,
            pendingManualSubmit: false,
            submittedConfirmed: false,
            startedAt: Date.now()
        };

        saveState(initialState);
        renderOnboardingModalPhase('welcome');
    }

    function start(tourId) {
        if (state && state.active) return;
        if (CURRENT_USER_ID === null) return;

        const initialState = {
            userId: CURRENT_USER_ID,
            isOnboarding: false,
            onboardingPhase: null,
            tourId: tourId,
            stepIndex: 0,
            active: true,
            detailUrl: null,
            pendingDraftSave: false,
            pendingManualSubmit: false,
            submittedConfirmed: false,
            startedAt: Date.now()
        };
        const steps = getEligibleSteps(tourId, initialState);
        if (steps.length === 0) return;

        saveState(initialState);
        renderCurrentStep();
    }

    function next() {
        if (!state || !state.active) return;

        if (state.isOnboarding && state.onboardingPhase === 'dashboard') {
            const dashSteps = getDashboardOnboardingSteps();
            if (state.stepIndex < dashSteps.length - 1) {
                state.stepIndex += 1;
                saveState(state);
                renderOnboardingHighlightStep('dashboard', dashSteps);
            } else {
                enterOnboardingPhase('sidebar', 0);
            }
            return;
        }

        if (state.isOnboarding && state.onboardingPhase === 'sidebar') {
            const sidebarSteps = getSidebarOnboardingSteps();
            if (state.stepIndex < sidebarSteps.length - 1) {
                state.stepIndex += 1;
                saveState(state);
                renderOnboardingHighlightStep('sidebar', sidebarSteps);
            } else {
                restoreSidebarIfNeeded();
                enterOnboardingPhase('pre-practice', 0);
            }
            return;
        }

        const steps = getEligibleSteps(state.tourId, state);
        const currentStep = steps[state.stepIndex];

        // Jika berpindah dari langkah "Buka Halaman Detail" ke halaman Detail via tombol Selanjutnya
        if (currentStep && currentStep.key === 'list-open-detail') {
            const linkInfo = findDetailLinkOnList();
            if (linkInfo.el && linkInfo.el.tagName === 'A' && linkInfo.el.getAttribute('href')) {
                state.detailUrl = linkInfo.el.getAttribute('href');
                state.stepIndex += 1;
                saveState(state);
                window.location.href = state.detailUrl;
                return;
            }
            // Tidak ada data sama sekali di tabel -> tetap di langkah ini tanpa mengarang ID
            renderCurrentStep();
            return;
        }

        if (state.stepIndex < steps.length - 1) {
            state.stepIndex += 1;
            saveState(state);
            renderCurrentStep();
        } else if (state.isOnboarding) {
            enterOnboardingPhase('completed', 0);
        } else {
            stop();
        }
    }

    function prev() {
        if (!state || !state.active) return;

        if (state.isOnboarding && state.onboardingPhase === 'dashboard') {
            if (state.stepIndex > 0) {
                state.stepIndex -= 1;
                saveState(state);
                renderOnboardingHighlightStep('dashboard', getDashboardOnboardingSteps());
            } else {
                enterOnboardingPhase('welcome', 0);
            }
            return;
        }

        if (state.isOnboarding && state.onboardingPhase === 'sidebar') {
            if (state.stepIndex > 0) {
                state.stepIndex -= 1;
                saveState(state);
                renderOnboardingHighlightStep('sidebar', getSidebarOnboardingSteps());
            } else {
                restoreSidebarIfNeeded();
                const dashSteps = getDashboardOnboardingSteps();
                if (dashSteps.length > 0) {
                    enterOnboardingPhase('dashboard', dashSteps.length - 1);
                } else {
                    enterOnboardingPhase('welcome', 0);
                }
            }
            return;
        }

        if (state.stepIndex > 0) {
            state.stepIndex -= 1;
            saveState(state);
            renderCurrentStep();
        }
    }

    function stop() {
        restoreSidebarIfNeeded();
        hideOnboardingModal();
        closeSkipConfirmModal();
        saveState(null);
        hideOverlay();
    }

    // Pengamat pasif (read-only) untuk tindakan manual pengguna pada tombol simpan Draft, buka Detail, dan Ajukan Rekognisi
    document.addEventListener('click', function (e) {
        if (!state || !state.active) return;
        const target = e.target;
        if (!target || !target.closest) return;

        // 1. Pengguna mengklik sendiri tombol Tambah Rekognisi (simpan Draft)
        if (target.closest('[data-tour="btn-simpan-rekognisi"]')) {
            state.pendingDraftSave = true;
            saveState(state);
            return;
        }

        // 2. Pengguna mengklik sendiri tombol mata (Lihat) ke halaman Detail
        const detailLink = target.closest('a[data-tour="btn-lihat-rekognisi"]');
        if (detailLink && detailLink.getAttribute('href')) {
            const steps = getEligibleSteps(state.tourId, state);
            const firstDetailIdx = steps.findIndex((s) => s.key === 'detail-status');
            state.detailUrl = detailLink.getAttribute('href');
            if (firstDetailIdx >= 0) {
                state.stepIndex = firstDetailIdx;
            }
            saveState(state);
            return;
        }

        // 3. Pengguna mengklik sendiri tombol Ajukan Rekognisi (tidak dipicu otomatis oleh tutorial!)
        if (target.closest('[data-tour="btn-ajukan-rekognisi"]')) {
            state.pendingManualSubmit = true;
            saveState(state);
        }
    }, true);

    // Listener global untuk scroll (termasuk scroll di dalam modal!) & resize & Esc
    window.addEventListener('scroll', scheduleReposition, true);
    window.addEventListener('resize', scheduleReposition);
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (isSkipConfirmOpen()) {
            e.preventDefault();
            closeSkipConfirmModal();
            return;
        }
        if (state && state.active) {
            if (state.isOnboarding) {
                if (state.onboardingPhase === 'completed') return;
                e.preventDefault();
                openSkipConfirmModal();
            } else {
                stop();
            }
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const saved = loadState();
        if (saved && saved.active) {
            state = saved;
            if (state.isOnboarding) {
                if (state.onboardingPhase === 'practice') {
                    renderCurrentStep();
                } else {
                    enterOnboardingPhase(state.onboardingPhase || 'welcome', state.stepIndex || 0);
                }
            } else {
                renderCurrentStep();
            }
            return;
        }

        if (SHOULD_AUTO_START && HAS_ONBOARDING_SESSION && !autoStartScheduled && toPath(window.location.href) === toPath(ROUTES.home)) {
            autoStartScheduled = true;
            window.setTimeout(function () {
                if (state && state.active) return;
                startOnboarding();
            }, 400);
        }
    });

    window.GuidedTutorial = {
        startOnboarding: startOnboarding,
        start: start,
        next: next,
        prev: prev,
        stop: stop,
        isActive: function () { return Boolean(state && state.active); },
        getTours: function () { return Object.keys(TOURS); }
    };
})();
</script>
@endif
@endauth
