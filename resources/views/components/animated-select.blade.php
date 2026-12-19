<style>
    .yarsi-asel-wrap {
        position: relative;
        display: inline-block;
        vertical-align: middle;
    }
    .yarsi-asel-wrap.is-full {
        display: block;
        width: 100%;
    }
    .yarsi-asel-native {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border: 0 !important;
        pointer-events: none !important;
        opacity: 0 !important;
    }
    .yarsi-asel-trigger {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 0 12px 0 14px;
        border-radius: 8px;
        border: 2px solid #48A6A7;
        background-color: #ffffff;
        color: #334155;
        font-size: 14px;
        font-weight: 500;
        line-height: 1.3;
        cursor: pointer;
        text-align: left;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }
    .yarsi-asel-trigger:hover:not(:disabled) {
        border-color: #006A71;
    }
    .yarsi-asel-trigger:focus-visible,
    .yarsi-asel-trigger[aria-expanded="true"] {
        outline: none;
        border-color: #006A71;
        box-shadow: 0 0 0 3px rgba(0, 106, 113, 0.14);
    }
    .yarsi-asel-trigger:disabled {
        opacity: 0.55;
        cursor: not-allowed;
        background-color: #f1f5f9;
    }
    .yarsi-asel-trigger.is-form-field {
        border: 1px solid #9ca3af;
        background-color: #f3f4f6;
        color: #111827;
        font-weight: 400;
        height: 42px;
    }
    .yarsi-asel-trigger.is-form-field:hover:not(:disabled) {
        border-color: #48A6A7;
    }
    .yarsi-asel-trigger.is-form-field[aria-expanded="true"],
    .yarsi-asel-trigger.is-form-field:focus-visible {
        border-color: #48A6A7;
        background-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(72, 166, 167, 0.16);
    }
    .yarsi-asel-trigger.is-sa-input {
        border: 1px solid #CBD5E1;
        background-color: #ffffff;
        color: #1E293B;
        font-size: 13px;
        font-weight: 500;
        height: 39px;
        border-radius: 8px;
    }
    .yarsi-asel-trigger.is-sa-input .yarsi-asel-chevron {
        color: #164E4A;
    }
    .yarsi-asel-trigger.is-sa-input:hover:not(:disabled) {
        border-color: #26736B;
    }
    .yarsi-asel-trigger.is-sa-input[aria-expanded="true"],
    .yarsi-asel-trigger.is-sa-input:focus-visible {
        border-color: #26736B;
        box-shadow: 0 0 0 3px rgba(38, 115, 107, 0.14);
    }
    .yarsi-asel-label {
        flex: 1;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .yarsi-asel-chevron {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        color: #006A71;
        transition: transform 0.2s ease;
        transform: rotate(0deg);
    }
    .yarsi-asel-trigger[aria-expanded="true"] .yarsi-asel-chevron {
        transform: rotate(90deg);
    }
    .yarsi-asel-menu {
        position: fixed;
        z-index: 9998;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 16px 34px -10px rgba(15, 23, 42, 0.2), 0 4px 10px -2px rgba(15, 23, 42, 0.06);
        padding: 5px;
        max-height: 260px;
        overflow-y: auto;
        opacity: 0;
        transform: translateY(-4px) scale(0.98);
        pointer-events: none;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .yarsi-asel-menu.is-open {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }
    .yarsi-asel-option {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 11px;
        border-radius: 7px;
        border: none;
        background: transparent;
        color: #334155;
        font-size: 13.5px;
        font-weight: 500;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease;
    }
    .yarsi-asel-option:hover:not(:disabled) {
        background-color: #E0F4F5;
        color: #006A71;
    }
    .yarsi-asel-option.is-selected {
        background-color: #006A71;
        color: #ffffff;
        font-weight: 600;
    }
    .yarsi-asel-option:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
    .yarsi-asel-opt-text {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .yarsi-asel-badge {
        display: inline-flex;
        align-items: center;
        padding: 1px 7px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 700;
        line-height: 1.4;
        letter-spacing: 0.02em;
        background-color: #E0F4F5;
        color: #006A71;
        border: 1px solid #9ACBD0;
        flex-shrink: 0;
        white-space: nowrap;
    }
    .yarsi-asel-option.is-selected .yarsi-asel-badge {
        background-color: rgba(255, 255, 255, 0.2);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.38);
    }
    @media (prefers-reduced-motion: reduce) {
        .yarsi-asel-trigger,
        .yarsi-asel-chevron,
        .yarsi-asel-menu,
        .yarsi-asel-option {
            transition: none !important;
        }
    }
</style>

<script>
    (function () {
        if (window.YarsiAnimatedSelect) return;

        const SELECTOR = [
            'select[id^="filter"]',
            'select[id^="searchTahun"]',
            'select#filterStatusKepegawaian',
            'select#fakultas',
            'select#prodi',
            'select#role',
            'select.sa-input',
            'select.sa-preview-select'
        ].join(', ');

        const registry = new Map();
        let activeInst = null;
        let menuEl = null;

        function ensureMenu() {
            if (menuEl) return menuEl;
            menuEl = document.createElement('div');
            menuEl.className = 'yarsi-asel-menu';
            menuEl.setAttribute('role', 'listbox');
            document.body.appendChild(menuEl);

            menuEl.addEventListener('click', function (e) {
                e.stopPropagation();
                const optBtn = e.target.closest('.yarsi-asel-option');
                if (!optBtn || optBtn.disabled || !activeInst) return;

                const newVal = optBtn.getAttribute('data-asel-value');
                const select = activeInst.select;
                const changed = select.value !== newVal;
                select.value = newVal;
                syncInstance(activeInst);
                closeMenu();

                if (changed) {
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                // Sinkronkan ulang semua select lain setelah event handler halaman berjalan (mis. disable level filter)
                setTimeout(syncAll, 0);
            });

            document.addEventListener('click', function (e) {
                if (!activeInst) return;
                if (menuEl.contains(e.target) || activeInst.trigger.contains(e.target)) return;
                closeMenu();
            });

            document.addEventListener('keydown', function (e) {
                if (!activeInst) return;
                if (e.key === 'Escape') {
                    const trg = activeInst.trigger;
                    closeMenu();
                    if (trg) trg.focus();
                }
            });

            window.addEventListener('resize', positionMenu);
            window.addEventListener('scroll', positionMenu, true);

            return menuEl;
        }

        function cleanOptionLabel(opt) {
            if (!opt) return '';
            const raw = String(opt.textContent || '');
            if (opt.getAttribute('data-has-level') === '1') {
                return raw.replace(/^\s*★\s*/, '').trim();
            }
            return raw.trim();
        }

        function positionMenu() {
            if (!menuEl || !activeInst) return;
            const rect = activeInst.trigger.getBoundingClientRect();
            const hasBadges = Boolean(activeInst.select.querySelector('option[data-has-level="1"]'));
            const width = Math.max(rect.width, hasBadges ? 245 : 160);
            const maxW = window.innerWidth - 24;
            const finalW = Math.min(width, maxW);
            const menuH = Math.min(menuEl.scrollHeight || 220, 260);

            let left = rect.left;
            if (left + finalW > window.innerWidth - 12) {
                left = window.innerWidth - finalW - 12;
            }
            if (left < 12) left = 12;

            let top = rect.bottom + 5;
            if (top + menuH > window.innerHeight - 12 && rect.top - menuH - 5 >= 12) {
                top = rect.top - menuH - 5;
            }

            menuEl.style.width = Math.round(finalW) + 'px';
            menuEl.style.left = Math.round(left) + 'px';
            menuEl.style.top = Math.round(top) + 'px';
        }

        function renderOptions(inst) {
            ensureMenu();
            const currentVal = inst.select.value;
            const options = Array.from(inst.select.options);

            menuEl.innerHTML = '';
            options.forEach(function (opt) {
                if (opt.hidden) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'yarsi-asel-option' + (opt.value === currentVal ? ' is-selected' : '');
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', opt.value === currentVal ? 'true' : 'false');
                btn.setAttribute('data-asel-value', opt.value);
                btn.disabled = Boolean(opt.disabled);

                const textSpan = document.createElement('span');
                textSpan.className = 'yarsi-asel-opt-text';
                textSpan.textContent = cleanOptionLabel(opt);
                btn.appendChild(textSpan);

                if (opt.getAttribute('data-has-level') === '1') {
                    const badge = document.createElement('span');
                    badge.className = 'yarsi-asel-badge';
                    badge.textContent = 'Level';
                    btn.appendChild(badge);
                }

                menuEl.appendChild(btn);
            });
        }

        function openMenu(inst) {
            if (inst.select.disabled) return;
            ensureMenu();
            if (activeInst && activeInst !== inst) {
                activeInst.trigger.setAttribute('aria-expanded', 'false');
            }
            activeInst = inst;
            inst.trigger.setAttribute('aria-expanded', 'true');
            renderOptions(inst);
            menuEl.classList.add('is-open');
            positionMenu();

            const selectedBtn = menuEl.querySelector('.is-selected');
            if (selectedBtn) {
                selectedBtn.scrollIntoView({ block: 'nearest' });
            }
        }

        function closeMenu() {
            if (activeInst) {
                activeInst.trigger.setAttribute('aria-expanded', 'false');
            }
            activeInst = null;
            if (menuEl) {
                menuEl.classList.remove('is-open');
            }
        }

        function syncInstance(inst) {
            const select = inst.select;
            const selectedOpt = select.options[select.selectedIndex];
            inst.labelEl.textContent = cleanOptionLabel(selectedOpt);
            inst.trigger.disabled = Boolean(select.disabled);
            if (select.title) {
                inst.trigger.title = select.title;
            }
            if (select.disabled && activeInst === inst) {
                closeMenu();
            }
        }

        function syncAll() {
            registry.forEach(syncInstance);
        }

        function enhanceSelect(select) {
            if (!select || registry.has(select) || select.dataset.aselSkip === '1') return;

            const wrap = document.createElement('div');
            wrap.className = 'yarsi-asel-wrap';

            const isFullWidth = select.classList.contains('w-full');
            if (isFullWidth) {
                wrap.classList.add('is-full');
            }
            if (select.style.minWidth) {
                wrap.style.minWidth = select.style.minWidth;
            }
            if (select.classList.contains('mt-1')) {
                wrap.style.marginTop = '0.25rem';
            }

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'yarsi-asel-trigger';
            const isSaInput = select.classList.contains('sa-input') || select.classList.contains('sa-preview-select');
            const isFormSelect = ['fakultas', 'prodi', 'role', 'detail_fakultas', 'detail_prodi', 'detail_role'].includes(select.id);
            if (isSaInput) {
                trigger.classList.add('is-sa-input');
                wrap.classList.add('is-full');
                if (select.classList.contains('sa-preview-select')) {
                    trigger.style.backgroundColor = '#F8FAFC';
                    trigger.style.fontSize = '12px';
                    trigger.style.color = '#475569';
                }
            } else if (isFormSelect) {
                trigger.classList.add('is-form-field');
            }
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.setAttribute('data-asel-for', select.id || select.name || '');

            const computedHeight = select.style.height || (select.classList.contains('sa-preview-select') ? '36px' : (isSaInput ? '39px' : (isFullWidth || isFormSelect ? '42px' : '38px')));
            trigger.style.height = computedHeight;

            const labelEl = document.createElement('span');
            labelEl.className = 'yarsi-asel-label';

            const svgNS = 'http://www.w3.org/2000/svg';
            const chevron = document.createElementNS(svgNS, 'svg');
            chevron.setAttribute('class', 'yarsi-asel-chevron');
            chevron.setAttribute('fill', 'none');
            chevron.setAttribute('stroke', 'currentColor');
            chevron.setAttribute('stroke-width', '2.2');
            chevron.setAttribute('viewBox', '0 0 24 24');
            chevron.setAttribute('aria-hidden', 'true');
            const path = document.createElementNS(svgNS, 'path');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');
            path.setAttribute('d', 'M9 5l7 7-7 7');
            chevron.appendChild(path);

            trigger.appendChild(labelEl);
            trigger.appendChild(chevron);

            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);
            wrap.appendChild(trigger);
            select.classList.add('yarsi-asel-native');

            const inst = { select: select, wrap: wrap, trigger: trigger, labelEl: labelEl };
            registry.set(select, inst);
            syncInstance(inst);

            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                if (activeInst === inst) {
                    closeMenu();
                } else {
                    openMenu(inst);
                }
            });

            select.addEventListener('change', function () {
                syncInstance(inst);
                setTimeout(syncAll, 0);
            });

            const observer = new MutationObserver(function () {
                syncInstance(inst);
            });
            observer.observe(select, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['disabled', 'title', 'style'],
            });
        }

        function initAll() {
            document.querySelectorAll(SELECTOR).forEach(enhanceSelect);
        }

        // Sinkronisasi tambahan jika tombol Reset Filter diklik via jQuery/JS
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('button');
            if (btn && /reset/i.test(btn.id || btn.textContent || '')) {
                setTimeout(syncAll, 20);
            }
        });

        window.YarsiAnimatedSelect = {
            initAll: initAll,
            syncAll: syncAll,
            enhance: enhanceSelect,
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            initAll();
        }
    })();
</script>
