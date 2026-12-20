<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekognisi Dosen</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <script>
        (function () {
            var root = document.documentElement;
            root.classList.add('sidebar-preload');
            try {
                if (window.innerWidth < 640 || window.localStorage.getItem('sidebarOpen') === 'false') {
                    root.classList.add('sidebar-init-collapsed');
                }
            } catch (e) { }

            var released = false;
            function releaseSidebarPreload() {
                if (released) return;
                released = true;
                requestAnimationFrame(function () {
                    root.classList.remove('sidebar-init-collapsed');
                    requestAnimationFrame(function () {
                        root.classList.remove('sidebar-preload');
                    });
                });
            }

            // Lepas preload HANYA setelah Alpine.js selesai mengaplikasikan state sidebarOpen (:class & x-show)
            document.addEventListener('alpine:initialized', releaseSidebarPreload, { once: true });

            // Fallback aman bila CDN Alpine gagal dimuat agar transisi tetap pulih setelah load
            window.addEventListener('load', function () {
                if (!window.Alpine) {
                    releaseSidebarPreload();
                }
            }, { once: true });
        })();
    </script>
    <style id="sidebar-preload-style">
        [x-cloak] {
            display: none !important;
        }

        html.sidebar-preload #separator-sidebar,
        html.sidebar-preload #separator-sidebar *,
        html.sidebar-preload main {
            transition: none !important;
        }

        html.sidebar-init-collapsed #separator-sidebar [x-show="sidebarOpen"] {
            display: none !important;
        }

        @media (min-width: 640px) {
            html.sidebar-init-collapsed #separator-sidebar {
                width: 4rem !important;
            }

            html.sidebar-init-collapsed main {
                margin-left: 4rem !important;
            }

            html.sidebar-preload:not(.sidebar-init-collapsed) #separator-sidebar {
                width: 14rem !important;
            }

            html.sidebar-preload:not(.sidebar-init-collapsed) main {
                margin-left: 14rem !important;
            }
        }

        @media (max-width: 639.98px) {
            html.sidebar-init-collapsed #separator-sidebar {
                width: 0 !important;
            }
        }

        @keyframes yarsiMainFadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        main {
            animation: yarsiMainFadeIn 130ms ease-out 1;
        }

        @media (prefers-reduced-motion: reduce) {
            main {
                animation: none !important;
            }

            #separator-sidebar,
            main {
                transition: none !important;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($withChart)
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @endif

    <!-- JS -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-cookie/1.4.1/jquery.cookie.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Flowbite JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flowbite/1.6.5/flowbite.min.js" defer></script>

    @include('components.upload-helper')
    @include('components.guided-tutorial')
    @include('components.super-admin-guided-tutorial')
    @include('components.animated-select')

    @php
        $customPageBgColor = \App\Services\UiSettingService::getPageBackgroundColor();
    @endphp
    @if (strcasecmp($customPageBgColor, \App\Services\UiSettingService::DEFAULT_PAGE_BG_COLOR) !== 0)
        <style id="sa-custom-page-bg">
            body.bg-gray-100,
            main.bg-gray-100 {
                background-color:
                    {{ $customPageBgColor }}
                    !important;
            }
        </style>
    @endif
    <style id="yarsi-main-scrollbar-style">
        @media (hover: hover) and (pointer: fine) {
            html {
                scrollbar-width: thin;
                scrollbar-color: #CBD5E1 #FFFFFF;
            }

            html::-webkit-scrollbar {
                width: 10px;
                height: 10px;
            }

            html::-webkit-scrollbar-track {
                background-color: #FFFFFF;
            }

            html::-webkit-scrollbar-thumb {
                background-color: #CBD5E1;
                border-radius: 9999px;
                border: 2px solid #FFFFFF;
            }

            html::-webkit-scrollbar-thumb:hover {
                background-color: #94A3B8;
            }
        }
    </style>
</head>