@if (Auth::check() && \App\Services\FeedbackReportService::canSubmit(Auth::user()))
    <style>
        .cs-floating-dock {
            position: fixed;
            right: 30px;
            bottom: 34px;
            z-index: 45;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            pointer-events: none;
        }

        .cs-fab-item {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            pointer-events: auto;
        }

        .cs-fab-btn {
            width: 56px;
            height: 56px;
            border-radius: 9999px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.22s ease, background-color 0.2s ease;
        }

        .cs-fab-btn:focus-visible {
            outline: 2px solid #006A71;
            outline-offset: 3px;
        }

        .cs-fab-cs {
            background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%);
            color: #FFFFFF;
            box-shadow: 0 10px 24px -6px rgba(0, 106, 113, 0.45), 0 4px 10px -2px rgba(15, 23, 42, 0.12);
        }

        .cs-fab-cs:hover {
            transform: translateY(-2px) scale(1.03);
            box-shadow: 0 14px 28px -6px rgba(0, 106, 113, 0.52);
        }

        .cs-fab-top {
            background-color: #FFFFFF;
            color: #006A71;
            border: 1px solid #CBD5E1;
            box-shadow: 0 8px 20px -6px rgba(15, 23, 42, 0.18);
            opacity: 0;
            transform: translateY(10px) scale(0.92);
            pointer-events: none;
            visibility: hidden;
        }

        .cs-fab-top.is-visible {
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
            visibility: visible;
        }

        .cs-fab-top:hover {
            background-color: #F0F9FA;
            border-color: #48A6A7;
            transform: translateY(-2px);
        }

        .cs-fab-tooltip {
            position: absolute;
            right: calc(100% + 10px);
            top: 50%;
            transform: translateY(-50%) translateX(4px);
            background-color: #0F172A;
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            padding: 6px 10px;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.22);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.16s ease, transform 0.16s ease;
        }

        .cs-fab-item:hover .cs-fab-tooltip,
        .cs-fab-item:focus-within .cs-fab-tooltip {
            opacity: 1;
            transform: translateY(-50%) translateX(0);
        }

        @media (max-width: 640px) {
            .cs-floating-dock {
                right: calc(20px + env(safe-area-inset-right, 0px));
                bottom: calc(24px + env(safe-area-inset-bottom, 0px));
                gap: 12px;
            }
            .cs-fab-btn {
                width: 50px;
                height: 50px;
            }
            .cs-fab-tooltip {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .cs-fab-btn,
            .cs-fab-tooltip {
                transition: none !important;
            }
        }
    </style>

    <div id="csFloatingDock" class="cs-floating-dock" aria-label="Aksi cepat halaman">
        <!-- Tombol Kembali ke Atas (hanya tampil di bagian paling bawah halaman) -->
        <div class="cs-fab-item">
            <span class="cs-fab-tooltip" aria-hidden="true">Kembali ke Atas</span>
            <button type="button"
                id="csBackToTopBtn"
                class="cs-fab-btn cs-fab-top"
                aria-label="Kembali ke atas halaman"
                title="Kembali ke Atas"
                aria-hidden="true"
                tabindex="-1">
                <svg style="width: 23px; height: 23px;" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                </svg>
            </button>
        </div>

        <!-- Tombol Customer Service (selalu tampil di role operasional) -->
        <div class="cs-fab-item">
            <span class="cs-fab-tooltip" aria-hidden="true">Laporan &amp; Saran</span>
            <button type="button"
                id="csFloatingTriggerBtn"
                class="cs-fab-btn cs-fab-cs"
                aria-label="Buka Customer Service Laporan dan Saran"
                title="Customer Service — Laporan &amp; Saran">
                <svg style="width: 25px; height: 25px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 13v-1a8 8 0 0116 0v1" />
                    <rect x="2" y="13" width="4" height="6" rx="2" stroke-linecap="round" stroke-linejoin="round" />
                    <rect x="18" y="13" width="4" height="6" rx="2" stroke-linecap="round" stroke-linejoin="round" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 19a3 3 0 01-3 3h-3" />
                </svg>
            </button>
        </div>
    </div>

    @include('components.customer-service-modal')

    <script>
        (function () {
            var backToTopBtn = document.getElementById('csBackToTopBtn');
            var csTriggerBtn = document.getElementById('csFloatingTriggerBtn');

            function updateBackToTopVisibility() {
                if (!backToTopBtn) return;

                var docEl = document.documentElement;
                var scrollHeight = Math.max(docEl.scrollHeight, document.body ? document.body.scrollHeight : 0);
                var viewportHeight = window.innerHeight || docEl.clientHeight;
                var scrollTop = window.scrollY || docEl.scrollTop || 0;

                var hasScrollableContent = scrollHeight > viewportHeight + 40;
                var isAtBottom = hasScrollableContent && (scrollTop + viewportHeight >= scrollHeight - 24);

                if (isAtBottom) {
                    backToTopBtn.classList.add('is-visible');
                    backToTopBtn.setAttribute('aria-hidden', 'false');
                    backToTopBtn.setAttribute('tabindex', '0');
                } else {
                    backToTopBtn.classList.remove('is-visible');
                    backToTopBtn.setAttribute('aria-hidden', 'true');
                    backToTopBtn.setAttribute('tabindex', '-1');
                }
            }

            if (backToTopBtn) {
                backToTopBtn.addEventListener('click', function () {
                    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    window.scrollTo({
                        top: 0,
                        behavior: reducedMotion ? 'auto' : 'smooth',
                    });
                });

                window.addEventListener('scroll', updateBackToTopVisibility, { passive: true });
                window.addEventListener('resize', updateBackToTopVisibility, { passive: true });
                document.addEventListener('DOMContentLoaded', updateBackToTopVisibility);
                updateBackToTopVisibility();
            }

            if (csTriggerBtn) {
                csTriggerBtn.addEventListener('click', function () {
                    if (typeof window.openCustomerServiceModal === 'function') {
                        window.openCustomerServiceModal();
                    }
                });
            }
        })();
    </script>
@endif
