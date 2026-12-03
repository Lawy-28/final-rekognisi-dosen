{{-- Helper untuk menjaga state filter (status, tingkat/level, jenis, tahun, keyword) tetap aktif saat hapus data maupun reload halaman. --}}
<script>
    window.FilterStateHelper = (function () {
        const PARAM_KEYS = ['status', 'jenis', 'tingkat', 'tahun', 'keyword'];

        function getActiveStatus(statusSelector) {
            if (!statusSelector) return 'Semua';
            const $active = $(`${statusSelector}.font-semibold`);
            return ($active.data('status') || 'Semua').toString();
        }

        function setActiveStatus(statusSelector, statusVal) {
            if (!statusSelector) return;
            const target = statusVal && statusVal !== '' ? statusVal : 'Semua';
            $(statusSelector).removeClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            let $match = $(`${statusSelector}[data-status="${target}"]`);
            if ($match.length === 0) {
                $match = $(`${statusSelector}[data-status="Semua"]`);
            }
            $match.addClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
        }

        function readCurrentValues(cfg) {
            return {
                status: getActiveStatus(cfg.statusSelector),
                jenis: cfg.jenisSelector ? ($(cfg.jenisSelector).val() || '') : '',
                tingkat: cfg.levelSelector ? ($(cfg.levelSelector).val() || '') : '',
                tahun: cfg.yearSelector ? ($(cfg.yearSelector).val() || '') : '',
                keyword: cfg.keywordSelector ? ($(cfg.keywordSelector).val() || '') : '',
            };
        }

        function syncUrl(cfg) {
            if (!window.history || !window.history.replaceState) return;
            const vals = readCurrentValues(cfg);
            const url = new URL(window.location.href);

            if (vals.status && vals.status !== 'Semua') url.searchParams.set('status', vals.status);
            else url.searchParams.delete('status');

            if (vals.jenis) url.searchParams.set('jenis', vals.jenis);
            else url.searchParams.delete('jenis');

            if (vals.tingkat) url.searchParams.set('tingkat', vals.tingkat);
            else url.searchParams.delete('tingkat');

            if (vals.tahun) url.searchParams.set('tahun', vals.tahun);
            else url.searchParams.delete('tahun');

            if (vals.keyword && vals.keyword.trim() !== '') url.searchParams.set('keyword', vals.keyword);
            else url.searchParams.delete('keyword');

            window.history.replaceState(null, '', url.pathname + url.search + url.hash);
        }

        function hasAnyFilter(vals) {
            return (vals.status && vals.status !== 'Semua')
                || (vals.jenis && vals.jenis !== '')
                || (vals.tingkat && vals.tingkat !== '')
                || (vals.tahun && vals.tahun !== '')
                || (vals.keyword && vals.keyword.trim() !== '');
        }

        function restoreAndApply(cfg) {
            const params = new URLSearchParams(window.location.search);
            const hasUrlParams = PARAM_KEYS.some((k) => params.has(k) && (params.get(k) || '').trim() !== '');

            if (hasUrlParams) {
                if (cfg.statusSelector && params.has('status')) {
                    setActiveStatus(cfg.statusSelector, params.get('status'));
                }
                if (cfg.jenisSelector && params.has('jenis')) {
                    $(cfg.jenisSelector).val(params.get('jenis') || '');
                }
                if (cfg.levelSelector && params.has('tingkat')) {
                    $(cfg.levelSelector).val(params.get('tingkat') || '');
                }
                if (cfg.yearSelector && params.has('tahun')) {
                    $(cfg.yearSelector).val(params.get('tahun') || '');
                }
                if (cfg.keywordSelector && params.has('keyword')) {
                    $(cfg.keywordSelector).val(params.get('keyword') || '');
                }
            }

            const vals = readCurrentValues(cfg);
            if (hasAnyFilter(vals) && typeof cfg.onApply === 'function') {
                cfg.onApply();
            }
        }

        function reset(cfg) {
            if (cfg.keywordSelector) $(cfg.keywordSelector).val('');
            if (cfg.yearSelector) $(cfg.yearSelector).val('');
            if (cfg.levelSelector) $(cfg.levelSelector).val('');
            if (cfg.jenisSelector) $(cfg.jenisSelector).val('');
            setActiveStatus(cfg.statusSelector, 'Semua');
            syncUrl(cfg);
            if (typeof cfg.onApply === 'function') {
                cfg.onApply();
            }
        }

        function bindBFCache(cfg) {
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    restoreAndApply(cfg);
                }
            });
        }

        return {
            syncUrl,
            restoreAndApply,
            reset,
            bindBFCache,
        };
    })();
</script>
