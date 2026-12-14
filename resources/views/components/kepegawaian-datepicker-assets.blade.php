<style>
    .kp-dp-trigger {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 12px;
        border-radius: 8px;
        border: 1px solid #94a3b8;
        background-color: #ffffff;
        color: #0f172a;
        font-size: 14px;
        line-height: 1.4;
        cursor: pointer;
        text-align: left;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .kp-dp-trigger:hover {
        border-color: #48A6A7;
    }
    .kp-dp-trigger:focus-visible,
    .kp-dp-trigger[aria-expanded="true"] {
        outline: none;
        border-color: #006A71;
        box-shadow: 0 0 0 3px rgba(0, 106, 113, 0.14);
    }
    .kp-dp-trigger.is-error {
        border-color: #dc2626 !important;
    }
    .kp-dp-trigger-left {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1;
    }
    .kp-dp-trigger-text {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .kp-dp-trigger-text.is-placeholder {
        color: #94a3b8;
    }
    .kp-dp-trigger-actions {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        flex-shrink: 0;
    }
    .kp-dp-clear-btn {
        display: none;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        border-radius: 9999px;
        border: none;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        padding: 0;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .kp-dp-clear-btn:hover {
        background-color: #f1f5f9;
        color: #dc2626;
    }
    .kp-dp-chevron {
        width: 15px;
        height: 15px;
        color: #64748b;
        flex-shrink: 0;
        transition: transform 0.2s ease, color 0.15s ease;
        transform: rotate(0deg);
    }
    .kp-dp-trigger[aria-expanded="true"] .kp-dp-chevron,
    .kp-dp-sub-trigger[aria-expanded="true"] .kp-dp-chevron {
        transform: rotate(90deg);
        color: #006A71;
    }

    /* Popup Kalender Kotak (Portal di body agar tidak terpotong modal/container) */
    .kp-dp-popup {
        position: fixed;
        z-index: 9999;
        width: 304px;
        max-width: calc(100vw - 24px);
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        box-shadow: 0 20px 42px -12px rgba(15, 23, 42, 0.22), 0 4px 12px -2px rgba(15, 23, 42, 0.08);
        padding: 14px;
        user-select: none;
        opacity: 0;
        transform: translateY(-4px) scale(0.98);
        pointer-events: none;
        transition: opacity 0.16s ease, transform 0.16s ease;
    }
    .kp-dp-popup.is-open {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }
    .kp-dp-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 10px;
    }
    .kp-dp-nav-btn {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .kp-dp-nav-btn:hover:not(:disabled) {
        background-color: #E0F4F5;
        border-color: #9ACBD0;
        color: #006A71;
    }
    .kp-dp-nav-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }
    .kp-dp-selectors {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 1;
        justify-content: center;
        min-width: 0;
    }
    .kp-dp-sub-wrap {
        position: relative;
    }
    .kp-dp-sub-trigger {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        height: 30px;
        padding: 0 9px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .kp-dp-sub-trigger:hover,
    .kp-dp-sub-trigger[aria-expanded="true"] {
        border-color: #006A71;
        background-color: #f0f9fa;
        color: #006A71;
    }
    .kp-dp-sub-menu {
        position: absolute;
        top: calc(100% + 4px);
        left: 50%;
        transform: translateX(-50%);
        z-index: 20;
        min-width: 128px;
        max-height: 204px;
        overflow-y: auto;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.2);
        padding: 4px;
        display: none;
    }
    .kp-dp-sub-menu.is-open {
        display: block;
    }
    .kp-dp-sub-option {
        width: 100%;
        text-align: left;
        padding: 6px 10px;
        border-radius: 7px;
        border: none;
        background: transparent;
        color: #334155;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease;
    }
    .kp-dp-sub-option:hover {
        background-color: #E0F4F5;
        color: #006A71;
    }
    .kp-dp-sub-option.is-selected {
        background-color: #006A71;
        color: #ffffff;
        font-weight: 700;
    }
    .kp-dp-weekdays {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 3px;
        margin-bottom: 6px;
    }
    .kp-dp-weekday {
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        padding: 4px 0;
    }
    .kp-dp-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 3px;
    }
    .kp-dp-day {
        aspect-ratio: 1 / 1;
        min-height: 34px;
        border-radius: 8px;
        border: 1px solid transparent;
        background-color: transparent;
        color: #1e293b;
        font-size: 13px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease, border-color 0.12s ease;
    }
    .kp-dp-day:hover:not(:disabled):not(.is-selected) {
        background-color: #E0F4F5;
        color: #006A71;
    }
    .kp-dp-day.is-today:not(.is-selected) {
        border-color: #48A6A7;
        color: #006A71;
        font-weight: 700;
    }
    .kp-dp-day.is-selected {
        background-color: #006A71;
        color: #ffffff;
        font-weight: 700;
    }
    .kp-dp-day.is-outside {
        color: #cbd5e1;
    }
    .kp-dp-day:disabled {
        color: #cbd5e1;
        cursor: not-allowed;
        opacity: 0.55;
    }
    .kp-dp-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 10px;
        padding-top: 9px;
        border-top: 1px solid #e2e8f0;
    }
    .kp-dp-footer-btn {
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 7px;
        border: none;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .kp-dp-btn-today {
        background-color: #E0F4F5;
        color: #006A71;
    }
    .kp-dp-btn-today:hover {
        background-color: #ccebed;
    }
    .kp-dp-btn-clear {
        background-color: transparent;
        color: #64748b;
    }
    .kp-dp-btn-clear:hover {
        background-color: #fef2f2;
        color: #dc2626;
    }

    @media (prefers-reduced-motion: reduce) {
        .kp-dp-trigger,
        .kp-dp-chevron,
        .kp-dp-popup,
        .kp-dp-nav-btn,
        .kp-dp-sub-trigger,
        .kp-dp-sub-option,
        .kp-dp-day,
        .kp-dp-footer-btn {
            transition: none !important;
        }
    }
</style>

<script>
    (function () {
        if (window.KepegawaianDatePicker) return;

        const MONTHS = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        const instances = new Map();
        let activeInstance = null;
        let popupEl = null;
        let viewYear = new Date().getFullYear();
        let viewMonth = new Date().getMonth(); // 0..11
        let openSubMenu = null; // 'month' | 'year' | null

        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function parseIsoDate(str) {
            const match = String(str || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (!match) return null;
            const y = parseInt(match[1], 10);
            const m = parseInt(match[2], 10);
            const d = parseInt(match[3], 10);
            const dt = new Date(y, m - 1, d);
            if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
            return { y, m: m - 1, d };
        }

        function formatIndonesianDate(str) {
            const parsed = parseIsoDate(str);
            if (!parsed) return '';
            return pad2(parsed.d) + ' ' + MONTHS[parsed.m] + ' ' + parsed.y;
        }

        function todayIso() {
            const now = new Date();
            return now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate());
        }

        function ensurePopup() {
            if (popupEl) return popupEl;

            popupEl = document.createElement('div');
            popupEl.className = 'kp-dp-popup';
            popupEl.setAttribute('role', 'dialog');
            popupEl.setAttribute('aria-label', 'Pilih Tanggal');
            popupEl.innerHTML = ''
                + '<div class="kp-dp-header">'
                + '  <button type="button" class="kp-dp-nav-btn" data-dp-prev aria-label="Bulan sebelumnya">'
                + '    <svg style="width:15px;height:15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>'
                + '  </button>'
                + '  <div class="kp-dp-selectors">'
                + '    <div class="kp-dp-sub-wrap">'
                + '      <button type="button" class="kp-dp-sub-trigger" data-dp-month-btn aria-expanded="false" aria-haspopup="listbox">'
                + '        <span data-dp-month-label></span>'
                + '        <svg class="kp-dp-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>'
                + '      </button>'
                + '      <div class="kp-dp-sub-menu" data-dp-month-menu role="listbox" aria-label="Pilih Bulan"></div>'
                + '    </div>'
                + '    <div class="kp-dp-sub-wrap">'
                + '      <button type="button" class="kp-dp-sub-trigger" data-dp-year-btn aria-expanded="false" aria-haspopup="listbox">'
                + '        <span data-dp-year-label></span>'
                + '        <svg class="kp-dp-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>'
                + '      </button>'
                + '      <div class="kp-dp-sub-menu" data-dp-year-menu role="listbox" aria-label="Pilih Tahun"></div>'
                + '    </div>'
                + '  </div>'
                + '  <button type="button" class="kp-dp-nav-btn" data-dp-next aria-label="Bulan berikutnya">'
                + '    <svg style="width:15px;height:15px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>'
                + '  </button>'
                + '</div>'
                + '<div class="kp-dp-weekdays">'
                + WEEKDAYS.map(function (w) { return '<div class="kp-dp-weekday">' + w + '</div>'; }).join('')
                + '</div>'
                + '<div class="kp-dp-days" data-dp-days></div>'
                + '<div class="kp-dp-footer">'
                + '  <button type="button" class="kp-dp-footer-btn kp-dp-btn-today" data-dp-today>Hari Ini</button>'
                + '  <button type="button" class="kp-dp-footer-btn kp-dp-btn-clear" data-dp-clear>Hapus</button>'
                + '</div>';

            document.body.appendChild(popupEl);

            popupEl.addEventListener('click', function (e) {
                e.stopPropagation();

                const prevBtn = e.target.closest('[data-dp-prev]');
                if (prevBtn) {
                    setSubMenu(null);
                    shiftMonth(-1);
                    return;
                }

                const nextBtn = e.target.closest('[data-dp-next]');
                if (nextBtn) {
                    setSubMenu(null);
                    shiftMonth(1);
                    return;
                }

                const monthBtn = e.target.closest('[data-dp-month-btn]');
                if (monthBtn) {
                    setSubMenu(openSubMenu === 'month' ? null : 'month');
                    return;
                }

                const yearBtn = e.target.closest('[data-dp-year-btn]');
                if (yearBtn) {
                    setSubMenu(openSubMenu === 'year' ? null : 'year');
                    return;
                }

                const monthOpt = e.target.closest('[data-dp-month-opt]');
                if (monthOpt) {
                    viewMonth = parseInt(monthOpt.getAttribute('data-dp-month-opt'), 10);
                    setSubMenu(null);
                    renderCalendar();
                    return;
                }

                const yearOpt = e.target.closest('[data-dp-year-opt]');
                if (yearOpt) {
                    viewYear = parseInt(yearOpt.getAttribute('data-dp-year-opt'), 10);
                    setSubMenu(null);
                    renderCalendar();
                    return;
                }

                const dayBtn = e.target.closest('[data-dp-date]');
                if (dayBtn && !dayBtn.disabled && activeInstance) {
                    applyValue(activeInstance, dayBtn.getAttribute('data-dp-date'), true);
                    closePopup();
                    return;
                }

                if (e.target.closest('[data-dp-today]') && activeInstance) {
                    applyValue(activeInstance, todayIso(), true);
                    closePopup();
                    return;
                }

                if (e.target.closest('[data-dp-clear]') && activeInstance) {
                    applyValue(activeInstance, '', true);
                    closePopup();
                    return;
                }

                setSubMenu(null);
            });

            document.addEventListener('click', function (e) {
                if (!activeInstance) return;
                if (popupEl.contains(e.target)) return;
                if (activeInstance.trigger.contains(e.target)) return;
                closePopup();
            });

            document.addEventListener('keydown', function (e) {
                if (!activeInstance) return;
                if (e.key === 'Escape') {
                    if (openSubMenu) {
                        setSubMenu(null);
                    } else {
                        const trg = activeInstance.trigger;
                        closePopup();
                        if (trg) trg.focus();
                    }
                }
            });

            window.addEventListener('resize', positionPopup);
            window.addEventListener('scroll', positionPopup, true);

            return popupEl;
        }

        function setSubMenu(which) {
            openSubMenu = which;
            if (!popupEl) return;

            const monthBtn = popupEl.querySelector('[data-dp-month-btn]');
            const yearBtn = popupEl.querySelector('[data-dp-year-btn]');
            const monthMenu = popupEl.querySelector('[data-dp-month-menu]');
            const yearMenu = popupEl.querySelector('[data-dp-year-menu]');

            const isMonth = which === 'month';
            const isYear = which === 'year';

            monthBtn.setAttribute('aria-expanded', isMonth ? 'true' : 'false');
            yearBtn.setAttribute('aria-expanded', isYear ? 'true' : 'false');
            monthMenu.classList.toggle('is-open', isMonth);
            yearMenu.classList.toggle('is-open', isYear);

            if (isMonth) {
                const sel = monthMenu.querySelector('.is-selected');
                if (sel) sel.scrollIntoView({ block: 'nearest' });
            }
            if (isYear) {
                const sel = yearMenu.querySelector('.is-selected');
                if (sel) sel.scrollIntoView({ block: 'center' });
            }
        }

        function shiftMonth(delta) {
            if (!activeInstance) return;
            let m = viewMonth + delta;
            let y = viewYear;
            if (m < 0) { m = 11; y -= 1; }
            if (m > 11) { m = 0; y += 1; }
            if (y < activeInstance.minYear || y > activeInstance.maxYear) return;
            viewMonth = m;
            viewYear = y;
            renderCalendar();
        }

        function renderCalendar() {
            if (!popupEl || !activeInstance) return;

            popupEl.querySelector('[data-dp-month-label]').textContent = MONTHS[viewMonth];
            popupEl.querySelector('[data-dp-year-label]').textContent = String(viewYear);

            const monthMenu = popupEl.querySelector('[data-dp-month-menu]');
            monthMenu.innerHTML = MONTHS.map(function (name, idx) {
                const cls = 'kp-dp-sub-option' + (idx === viewMonth ? ' is-selected' : '');
                return '<button type="button" class="' + cls + '" data-dp-month-opt="' + idx + '" role="option" aria-selected="' + (idx === viewMonth ? 'true' : 'false') + '">' + name + '</button>';
            }).join('');

            const yearMenu = popupEl.querySelector('[data-dp-year-menu]');
            let yearHtml = '';
            for (let yr = activeInstance.maxYear; yr >= activeInstance.minYear; yr--) {
                const cls = 'kp-dp-sub-option' + (yr === viewYear ? ' is-selected' : '');
                yearHtml += '<button type="button" class="' + cls + '" data-dp-year-opt="' + yr + '" role="option" aria-selected="' + (yr === viewYear ? 'true' : 'false') + '">' + yr + '</button>';
            }
            yearMenu.innerHTML = yearHtml;

            const prevBtn = popupEl.querySelector('[data-dp-prev]');
            const nextBtn = popupEl.querySelector('[data-dp-next]');
            prevBtn.disabled = (viewYear <= activeInstance.minYear && viewMonth === 0);
            nextBtn.disabled = (viewYear >= activeInstance.maxYear && viewMonth === 11);

            const daysWrap = popupEl.querySelector('[data-dp-days]');
            const firstWeekday = new Date(viewYear, viewMonth, 1).getDay();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const selectedIso = activeInstance.hidden.value || '';
            const today = todayIso();
            const maxIso = activeInstance.maxDate || today;

            let cellsHtml = '';
            for (let i = 0; i < firstWeekday; i++) {
                cellsHtml += '<span></span>';
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const iso = viewYear + '-' + pad2(viewMonth + 1) + '-' + pad2(day);
                const isSelected = iso === selectedIso;
                const isToday = iso === today;
                const isDisabled = maxIso && iso > maxIso;

                const classes = ['kp-dp-day'];
                if (isSelected) classes.push('is-selected');
                if (isToday) classes.push('is-today');

                cellsHtml += '<button type="button" class="' + classes.join(' ') + '" data-dp-date="' + iso + '"'
                    + (isDisabled ? ' disabled' : '')
                    + ' aria-label="' + day + ' ' + MONTHS[viewMonth] + ' ' + viewYear + '"'
                    + (isSelected ? ' aria-pressed="true"' : ' aria-pressed="false"')
                    + '>' + day + '</button>';
            }

            daysWrap.innerHTML = cellsHtml;
        }

        function positionPopup() {
            if (!popupEl || !activeInstance) return;
            const rect = activeInstance.trigger.getBoundingClientRect();
            const popupWidth = Math.min(304, window.innerWidth - 24);
            const popupHeight = popupEl.offsetHeight || 340;

            let left = rect.left;
            if (left + popupWidth > window.innerWidth - 12) {
                left = window.innerWidth - popupWidth - 12;
            }
            if (left < 12) left = 12;

            let top = rect.bottom + 6;
            if (top + popupHeight > window.innerHeight - 12 && rect.top - popupHeight - 6 >= 12) {
                top = rect.top - popupHeight - 6;
            } else if (top + popupHeight > window.innerHeight - 12) {
                top = Math.max(12, window.innerHeight - popupHeight - 12);
            }

            popupEl.style.left = Math.round(left) + 'px';
            popupEl.style.top = Math.round(top) + 'px';
        }

        function openPopup(inst) {
            ensurePopup();
            if (activeInstance && activeInstance !== inst) {
                activeInstance.trigger.setAttribute('aria-expanded', 'false');
            }
            activeInstance = inst;
            inst.trigger.setAttribute('aria-expanded', 'true');

            const parsed = parseIsoDate(inst.hidden.value);
            if (parsed) {
                viewYear = parsed.y;
                viewMonth = parsed.m;
            } else {
                const now = new Date();
                viewYear = Math.min(inst.maxYear, Math.max(inst.minYear, now.getFullYear()));
                viewMonth = now.getMonth();
            }

            setSubMenu(null);
            renderCalendar();
            popupEl.classList.add('is-open');
            positionPopup();
        }

        function closePopup() {
            if (activeInstance) {
                activeInstance.trigger.setAttribute('aria-expanded', 'false');
            }
            activeInstance = null;
            setSubMenu(null);
            if (popupEl) {
                popupEl.classList.remove('is-open');
            }
        }

        function updateDisplay(inst) {
            const val = inst.hidden.value || '';
            const formatted = formatIndonesianDate(val);
            if (formatted) {
                inst.textEl.textContent = formatted;
                inst.textEl.classList.remove('is-placeholder');
                if (inst.clearBtn) inst.clearBtn.style.display = 'inline-flex';
            } else {
                inst.textEl.textContent = inst.placeholder;
                inst.textEl.classList.add('is-placeholder');
                if (inst.clearBtn) inst.clearBtn.style.display = 'none';
            }
        }

        function applyValue(inst, isoVal, fireEvents) {
            const normalized = parseIsoDate(isoVal) ? String(isoVal).trim() : '';
            inst.hidden.value = normalized;
            updateDisplay(inst);
            if (fireEvents) {
                inst.hidden.dispatchEvent(new Event('change', { bubbles: true }));
                inst.hidden.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }

        function initOne(trigger) {
            const hiddenId = trigger.getAttribute('data-dp-target');
            if (!hiddenId || instances.has(hiddenId)) return;
            const hidden = document.getElementById(hiddenId);
            if (!hidden) return;

            const currentYear = new Date().getFullYear();
            const inst = {
                hidden: hidden,
                trigger: trigger,
                textEl: trigger.querySelector('[data-dp-display]'),
                clearBtn: trigger.querySelector('[data-dp-inline-clear]'),
                placeholder: trigger.getAttribute('data-dp-placeholder') || 'Pilih tanggal',
                minYear: parseInt(trigger.getAttribute('data-dp-min-year') || '1940', 10),
                maxYear: parseInt(trigger.getAttribute('data-dp-max-year') || String(currentYear), 10),
                maxDate: trigger.getAttribute('data-dp-max-date') || todayIso(),
            };

            instances.set(hiddenId, inst);
            updateDisplay(inst);

            trigger.addEventListener('click', function (e) {
                if (e.target.closest('[data-dp-inline-clear]')) {
                    e.stopPropagation();
                    applyValue(inst, '', true);
                    if (activeInstance === inst) closePopup();
                    return;
                }
                e.stopPropagation();
                if (activeInstance === inst) {
                    closePopup();
                } else {
                    openPopup(inst);
                }
            });
        }

        window.KepegawaianDatePicker = {
            initAll: function () {
                document.querySelectorAll('[data-dp-target]').forEach(initOne);
            },
            setValue: function (hiddenId, isoVal, fireEvents) {
                const inst = instances.get(hiddenId);
                if (!inst) {
                    const el = document.getElementById(hiddenId);
                    if (el) el.value = isoVal || '';
                    return;
                }
                applyValue(inst, isoVal, Boolean(fireEvents));
            },
            setError: function (hiddenId, hasError) {
                const inst = instances.get(hiddenId);
                if (inst) {
                    inst.trigger.classList.toggle('is-error', Boolean(hasError));
                }
            },
            close: closePopup,
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                window.KepegawaianDatePicker.initAll();
            });
        } else {
            window.KepegawaianDatePicker.initAll();
        }
    })();
</script>
