<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekognisi Dosen</title>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- JS -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-cookie/1.4.1/jquery.cookie.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Flowbite JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flowbite/1.6.5/flowbite.min.js"></script>

    @include('components.upload-helper')
    @include('components.guided-tutorial')
    @include('components.animated-select')

    @php
        $customPageBgColor = \App\Services\UiSettingService::getPageBackgroundColor();
    @endphp
    @if (strcasecmp($customPageBgColor, \App\Services\UiSettingService::DEFAULT_PAGE_BG_COLOR) !== 0)
        <style id="sa-custom-page-bg">
            body.bg-gray-100,
            main.bg-gray-100 {
                background-color: {{ $customPageBgColor }} !important;
            }
        </style>
    @endif
</head>
