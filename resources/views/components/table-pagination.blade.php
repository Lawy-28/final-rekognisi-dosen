@props([
    'tbodyId',
    'perPage' => 10,
    'defaultOrder' => 'desc',
    'sortType' => 'date',
])

@php
    $paginationNeedsCsClearance = Auth::check() && \App\Services\FeedbackReportService::canSubmit(Auth::user());
@endphp

@once
    <style>
        @media (min-width: 640px) {
            main:not(.has-cs-dock) .table-pagination-bar.with-cs-clearance {
                padding-right: 72px;
            }
        }
        @media (max-width: 639.98px) {
            .table-pagination-bar.with-cs-clearance {
                padding-bottom: 56px;
            }
        }
    </style>
@endonce

<div id="pagination-{{ $tbodyId }}"
    class="table-pagination-bar {{ $paginationNeedsCsClearance ? 'with-cs-clearance' : '' }}"
    style="display: none; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 20px; padding-top: 14px; border-top: 1px solid #e5e7eb;">
    <div id="pagination-info-{{ $tbodyId }}" style="font-size: 13px; color: #475569; font-weight: 500;">
        Menampilkan 1–10 dari 0 data
    </div>
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <button type="button" id="pagination-sort-{{ $tbodyId }}"
            title="Urutkan berdasarkan waktu input (Terbaru / Terlama / Default)"
            style="display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; font-size: 12px; font-weight: 600; border-radius: 8px; background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1; cursor: pointer; transition: all 0.15s ease; user-select: none;">
            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
            </svg>
            <span id="pagination-sort-label-{{ $tbodyId }}">Urutkan</span>
        </button>
        <div id="pagination-controls-{{ $tbodyId }}" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;"></div>
    </div>
</div>

<script>
    (function () {
        const tbodyId = @json($tbodyId);
        const perPage = Number(@json((int) $perPage)) || 10;
        const defaultOrder = @json($defaultOrder) === 'asc' ? 'asc' : 'desc';
        const sortType = @json($sortType) === 'alpha' ? 'alpha' : 'date';

        function initTablePagination() {
            const tbody = document.getElementById(tbodyId);
            const wrapper = document.getElementById(`pagination-${tbodyId}`);
            const infoEl = document.getElementById(`pagination-info-${tbodyId}`);
            const controlsEl = document.getElementById(`pagination-controls-${tbodyId}`);
            const sortBtn = document.getElementById(`pagination-sort-${tbodyId}`);
            const sortLabelEl = document.getElementById(`pagination-sort-label-${tbodyId}`);

            if (!tbody || !wrapper || !infoEl || !controlsEl) return;

            let currentPage = 1;
            let sortMode = 'default'; // 'default' | 'newest' | 'oldest'
            let observer = null;
            let observerTimer = null;

            function getDataRows() {
                const rows = Array.from(tbody.querySelectorAll(':scope > tr'));
                if (rows.length === 1 && rows[0].querySelector('td[colspan]')) {
                    return [];
                }
                return rows;
            }

            function tagOriginalOrder() {
                const rows = getDataRows();
                rows.forEach((row, idx) => {
                    if (!row.dataset.origIdx) {
                        row.dataset.origIdx = String(idx);
                    }
                });
            }

            function findYearColumnIndex() {
                const table = tbody.closest('table');
                if (!table) return -1;
                const headers = Array.from(table.querySelectorAll('thead th'));
                return headers.findIndex((th) => {
                    const txt = (th.textContent || '').trim().toLowerCase();
                    return txt.includes('tahun') || txt.includes('periode');
                });
            }

            function extractRowYear(row, yearColIdx) {
                if (yearColIdx < 0) return null;
                const cells = row.querySelectorAll(':scope > td');
                if (!cells[yearColIdx]) return null;
                const match = (cells[yearColIdx].textContent || '').match(/\b(19|20)\d{2}\b/);
                return match ? parseInt(match[0], 10) : 0;
            }

            function findNameColumnIndex() {
                const table = tbody.closest('table');
                if (!table) return 1;
                const headers = Array.from(table.querySelectorAll('thead th'));
                const idx = headers.findIndex((th) => {
                    const txt = (th.textContent || '').trim().toLowerCase();
                    return txt.includes('nama');
                });
                return idx >= 0 ? idx : 1;
            }

            function extractRowText(row, colIdx) {
                const cells = row.querySelectorAll(':scope > td');
                if (!cells[colIdx]) return '';
                return (cells[colIdx].textContent || '').trim().toLowerCase();
            }

            function findExportLinks() {
                const container = tbody.closest('.bg-white') || document;
                const links = container.querySelectorAll(`a[data-sort-sync="${tbodyId}"], a[href*="download-"], a[href*="/export"]`);
                return Array.from(links).filter((a) => {
                    const href = a.getAttribute('href') || '';
                    return !href.includes('download-file');
                });
            }

            function syncDownloadSortLinks() {
                const container = tbody.closest('.bg-white') || document;
                const searchEl = container.querySelector('#search') || document.getElementById('search');
                const yearEl = container.querySelector('select[id^="searchTahun"]');
                const jenisEl = container.querySelector('#filterJenisRekognisiHub') || document.getElementById('filterJenisRekognisiHub');
                const tingkatEl = container.querySelector('#filterLevelRekognisiHub') || document.getElementById('filterLevelRekognisiHub');
                const activeStatusEl = container.querySelector('.tab-status.font-semibold');

                const keyword = searchEl ? (searchEl.value || '').trim() : '';
                const tahun = yearEl ? (yearEl.value || '').trim() : '';
                const jenis = jenisEl ? (jenisEl.value || '').trim() : '';
                const tingkat = tingkatEl ? (tingkatEl.value || '').trim() : '';
                let status = activeStatusEl ? (activeStatusEl.dataset.status || '').trim() : '';
                if (status.toLowerCase() === 'semua') status = '';

                const sortParam = sortType === 'alpha'
                    ? (sortMode === 'oldest' ? 'za' : 'az')
                    : sortMode;

                findExportLinks().forEach((link) => {
                    try {
                        const url = new URL(link.getAttribute('href'), window.location.origin);
                        if (keyword) url.searchParams.set('keyword', keyword);
                        else url.searchParams.delete('keyword');

                        if (status) url.searchParams.set('status', status);
                        else url.searchParams.delete('status');

                        if (tahun) url.searchParams.set('tahun', tahun);
                        else url.searchParams.delete('tahun');

                        if (jenis) url.searchParams.set('jenis', jenis);
                        else url.searchParams.delete('jenis');

                        if (tingkat) url.searchParams.set('tingkat', tingkat);
                        else url.searchParams.delete('tingkat');

                        url.searchParams.set('sort', sortParam);
                        link.setAttribute('href', url.pathname + url.search);
                    } catch (e) {}
                });
            }

            // Pastikan link Excel selalu ter-update tepat saat diklik
            findExportLinks().forEach((link) => {
                link.addEventListener('click', syncDownloadSortLinks);
            });

            function updateSortButtonUI() {
                syncDownloadSortLinks();
                if (!sortBtn || !sortLabelEl) return;
                if (sortType === 'alpha') {
                    if (sortMode === 'oldest') {
                        sortLabelEl.textContent = 'Z–A';
                        sortBtn.style.backgroundColor = '#E0F4F5';
                        sortBtn.style.color = '#006A71';
                        sortBtn.style.borderColor = '#48A6A7';
                    } else {
                        sortLabelEl.textContent = 'A–Z';
                        sortBtn.style.backgroundColor = '#ffffff';
                        sortBtn.style.color = '#334155';
                        sortBtn.style.borderColor = '#cbd5e1';
                    }
                    return;
                }

                if (sortMode === 'newest') {
                    sortLabelEl.textContent = 'Terbaru';
                    sortBtn.style.backgroundColor = '#E0F4F5';
                    sortBtn.style.color = '#006A71';
                    sortBtn.style.borderColor = '#48A6A7';
                } else if (sortMode === 'oldest') {
                    sortLabelEl.textContent = 'Terlama';
                    sortBtn.style.backgroundColor = '#E0F4F5';
                    sortBtn.style.color = '#006A71';
                    sortBtn.style.borderColor = '#48A6A7';
                } else {
                    sortLabelEl.textContent = 'Urutkan';
                    sortBtn.style.backgroundColor = '#ffffff';
                    sortBtn.style.color = '#334155';
                    sortBtn.style.borderColor = '#cbd5e1';
                }
            }

            function applySortOrder() {
                const rows = getDataRows();
                if (rows.length <= 1) return;

                tagOriginalOrder();
                const yearColIdx = findYearColumnIndex();
                const nameColIdx = findNameColumnIndex();

                const sorted = [...rows].sort((a, b) => {
                    const origA = parseInt(a.dataset.origIdx || '0', 10);
                    const origB = parseInt(b.dataset.origIdx || '0', 10);

                    if (sortType === 'alpha') {
                        const nameA = extractRowText(a, nameColIdx);
                        const nameB = extractRowText(b, nameColIdx);
                        const cmp = nameA.localeCompare(nameB, 'id', { sensitivity: 'base' });
                        if (cmp !== 0) {
                            return sortMode === 'oldest' ? -cmp : cmp;
                        }
                        return origA - origB;
                    }

                    if (sortMode === 'default') {
                        // Default ("Urutkan"): urutkan dari tahun terbaru
                        if (yearColIdx >= 0) {
                            const yearA = extractRowYear(a, yearColIdx) ?? 0;
                            const yearB = extractRowYear(b, yearColIdx) ?? 0;
                            if (yearA !== yearB) {
                                return yearB - yearA;
                            }
                        }
                        return defaultOrder === 'desc' ? (origA - origB) : (origB - origA);
                    }

                    // "Terbaru" / "Terlama": urutkan murni berdasarkan waktu input (created_at / urutan penambahan data)
                    if (sortMode === 'newest') {
                        return defaultOrder === 'desc' ? (origA - origB) : (origB - origA);
                    }
                    // sortMode === 'oldest'
                    return defaultOrder === 'desc' ? (origB - origA) : (origA - origB);
                });

                if (observer) observer.disconnect();
                try {
                    const frag = document.createDocumentFragment();
                    sorted.forEach((row, idx) => {
                        const firstTd = row.querySelector(':scope > td');
                        if (firstTd && /^\d+$/.test((firstTd.textContent || '').trim())) {
                            firstTd.textContent = String(idx + 1);
                        }
                        frag.appendChild(row);
                    });
                    tbody.appendChild(frag);
                } finally {
                    if (observer) observer.observe(tbody, { childList: true });
                }
            }

            if (sortBtn) {
                sortBtn.addEventListener('mouseenter', function () {
                    if (sortMode === 'default') {
                        sortBtn.style.backgroundColor = '#E0F4F5';
                        sortBtn.style.color = '#006A71';
                        sortBtn.style.borderColor = '#48A6A7';
                    }
                });
                sortBtn.addEventListener('mouseleave', function () {
                    updateSortButtonUI();
                });
                sortBtn.addEventListener('click', function () {
                    if (sortType === 'alpha') {
                        sortMode = sortMode === 'oldest' ? 'default' : 'oldest';
                    } else if (sortMode === 'default') {
                        sortMode = 'newest';
                    } else if (sortMode === 'newest') {
                        sortMode = 'oldest';
                    } else {
                        sortMode = 'default';
                    }
                    updateSortButtonUI();
                    applySortOrder();
                    renderPage(true);
                });
            }

            function buildPageNumbers(current, total) {
                if (total <= 5) {
                    return Array.from({ length: total }, (_, i) => i + 1);
                }
                const pages = [1];
                if (current > 3) pages.push('...');
                const start = Math.max(2, current - 1);
                const end = Math.min(total - 1, current + 1);
                for (let p = start; p <= end; p++) pages.push(p);
                if (current < total - 2) pages.push('...');
                pages.push(total);
                return pages;
            }

            function createNavBtn(label, disabled, active, onClick, ariaLabel) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.innerHTML = label;
                if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
                btn.disabled = disabled;

                const baseBg = active ? '#006A71' : '#ffffff';
                const baseColor = active ? '#ffffff' : '#334155';
                const baseBorder = active ? '#006A71' : '#cbd5e1';

                btn.style.cssText = [
                    'display: inline-flex',
                    'align-items: center',
                    'justify-content: center',
                    'min-width: 34px',
                    'height: 34px',
                    'padding: 0 10px',
                    'font-size: 13px',
                    'font-weight: 600',
                    'border-radius: 8px',
                    `background-color: ${baseBg}`,
                    `color: ${baseColor}`,
                    `border: 1px solid ${baseBorder}`,
                    `cursor: ${disabled ? 'not-allowed' : 'pointer'}`,
                    `opacity: ${disabled ? '0.45' : '1'}`,
                    'transition: all 0.15s ease',
                    'user-select: none',
                ].join(';');

                if (!disabled && !active) {
                    btn.addEventListener('mouseenter', function () {
                        btn.style.backgroundColor = '#E0F4F5';
                        btn.style.color = '#006A71';
                        btn.style.borderColor = '#48A6A7';
                    });
                    btn.addEventListener('mouseleave', function () {
                        btn.style.backgroundColor = '#ffffff';
                        btn.style.color = '#334155';
                        btn.style.borderColor = '#cbd5e1';
                    });
                }

                if (!disabled && typeof onClick === 'function') {
                    btn.addEventListener('click', onClick);
                }

                return btn;
            }

            function renderPage(resetToFirst) {
                const rows = getDataRows();
                const total = rows.length;

                if (total === 0) {
                    wrapper.style.display = 'none';
                    return;
                }

                const totalPages = Math.max(1, Math.ceil(total / perPage));
                if (resetToFirst) {
                    currentPage = 1;
                } else if (currentPage > totalPages) {
                    currentPage = totalPages;
                } else if (currentPage < 1) {
                    currentPage = 1;
                }

                const startIdx = (currentPage - 1) * perPage;
                const endIdx = Math.min(startIdx + perPage, total);

                rows.forEach((row, idx) => {
                    row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
                });

                wrapper.style.display = 'flex';
                infoEl.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${total} data`;

                controlsEl.innerHTML = '';

                // Tombol Prev
                controlsEl.appendChild(
                    createNavBtn(
                        '<svg style="width:15px;height:15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>',
                        currentPage <= 1,
                        false,
                        () => { currentPage--; renderPage(false); },
                        'Halaman sebelumnya'
                    )
                );

                // Nomor halaman
                buildPageNumbers(currentPage, totalPages).forEach((item) => {
                    if (item === '...') {
                        const dots = document.createElement('span');
                        dots.textContent = '…';
                        dots.style.cssText = 'padding: 0 4px; font-size: 13px; color: #94a3b8; user-select: none;';
                        controlsEl.appendChild(dots);
                    } else {
                        controlsEl.appendChild(
                            createNavBtn(
                                String(item),
                                false,
                                item === currentPage,
                                () => { currentPage = item; renderPage(false); },
                                `Halaman ${item}`
                            )
                        );
                    }
                });

                // Tombol Next
                controlsEl.appendChild(
                    createNavBtn(
                        '<svg style="width:15px;height:15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>',
                        currentPage >= totalPages,
                        false,
                        () => { currentPage++; renderPage(false); },
                        'Halaman berikutnya'
                    )
                );
            }

            // Pantau perubahan baris saat AJAX search / filter status / filter tahun memperbarui tbody
            observer = new MutationObserver(function () {
                clearTimeout(observerTimer);
                observerTimer = setTimeout(() => {
                    tagOriginalOrder();
                    applySortOrder();
                    renderPage(true);
                }, 20);
            });

            tagOriginalOrder();
            updateSortButtonUI();
            applySortOrder();
            renderPage(true);
            observer.observe(tbody, { childList: true });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initTablePagination);
        } else {
            initTablePagination();
        }
    })();
</script>
