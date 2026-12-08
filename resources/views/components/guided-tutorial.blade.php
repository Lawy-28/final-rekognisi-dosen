@auth
@if (session('active_mode') !== 'super_admin')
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
</style>

<script>
(function () {
    if (window.GuidedTutorial) return;

    const STORAGE_KEY = 'rekognisi_guided_tutorial_v1';
    const USER_ROLE = @json(Auth::user()->role ?? '');
    const ROUTES = {
        hub: @json(route('rekognisi.dosen.hub')),
        rekognisi: @json(route('rekognisi.dosen')),
        sumberDaya: @json(route('sumber.daya')),
    };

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
            if (!parsed || !parsed.active || !TOURS[parsed.tourId]) return null;
            return parsed;
        } catch (e) {
            return null;
        }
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

        popoverEl.querySelector('#gt-skip-btn').addEventListener('click', stop);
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
        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(() => {
            const steps = getEligibleSteps(state.tourId, state);
            const step = steps[state.stepIndex];
            if (step) positionOverlay(activeTargetEl, step);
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

    function start(tourId) {
        const initialState = {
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
        } else {
            stop();
        }
    }

    function prev() {
        if (!state || !state.active) return;
        if (state.stepIndex > 0) {
            state.stepIndex -= 1;
            saveState(state);
            renderCurrentStep();
        }
    }

    function stop() {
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
        if (e.key === 'Escape' && state && state.active) {
            stop();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const saved = loadState();
        if (saved && saved.active) {
            state = saved;
            renderCurrentStep();
        }
    });

    window.GuidedTutorial = {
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
