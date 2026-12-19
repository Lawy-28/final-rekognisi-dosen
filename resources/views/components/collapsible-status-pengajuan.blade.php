@props([
    'status' => '-',
    'namaDosen' => '-',
    'kategori' => '-',
    'tahun' => null,
    'createdAt' => null,
    'updatedAt' => null,
    'panelId' => 'statusPengajuanPanel',
])

@php
    $badgeStyle = match ($status) {
        'Draft' => 'background-color: #eff6ff; color: #457B9D; border: 1px solid #bfdbfe;',
        'Diajukan' => 'background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a;',
        'Ditolak' => 'background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;',
        'Disetujui', 'Diterima' => 'background-color: #E0F4F5; color: #006A71; border: 1px solid #9ACBD0;',
        default => 'background-color: #f3f4f6; color: #374151; border: 1px solid #d1d5db;',
    };

    $fmtCreated = $createdAt instanceof \Carbon\CarbonInterface
        ? $createdAt->format('d M Y, H:i')
        : (is_string($createdAt) && trim($createdAt) !== '' ? $createdAt : '-');
    $fmtUpdated = $updatedAt instanceof \Carbon\CarbonInterface
        ? $updatedAt->format('d M Y, H:i')
        : (is_string($updatedAt) && trim($updatedAt) !== '' ? $updatedAt : '-');
@endphp

<div class="bg-white w-full rounded-lg shadow border border-gray-100"
    data-collapsible-status-pengajuan="true"
    x-data="{ open: false }">
    <button type="button"
        @click="open = !open"
        :aria-expanded="open ? 'true' : 'false'"
        aria-controls="{{ $panelId }}"
        class="w-full flex items-center justify-between gap-2 p-4 text-left bg-transparent border-0 cursor-pointer hover:bg-gray-50 transition rounded-lg">
        <div class="flex items-center gap-2 min-w-0">
            <span class="text-sm font-semibold text-gray-900">Status Pengajuan</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold"
                style="{{ $badgeStyle }}">
                {{ $status }}
            </span>
        </div>
        <svg class="w-4 h-4 text-gray-500 shrink-0 transition-transform duration-200"
            :style="open ? 'transform: rotate(180deg);' : 'transform: rotate(0deg);'"
            fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div id="{{ $panelId }}"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="border-t border-gray-200 p-4 space-y-3 text-sm">
        <div>
            <p class="text-xs text-gray-500">Nama Dosen</p>
            <p class="font-semibold text-gray-900 mt-0.5">{{ $namaDosen ?: '-' }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Kategori Rekognisi</p>
            <p class="font-medium text-gray-800 mt-0.5">{{ $kategori ?: '-' }}</p>
        </div>
        @if ($tahun !== null && trim((string) $tahun) !== '')
            <div>
                <p class="text-xs text-gray-500">Tahun / Periode</p>
                <p class="font-medium text-gray-800 mt-0.5">{{ $tahun }}</p>
            </div>
        @endif
        <div>
            <p class="text-xs text-gray-500">Dibuat Pada</p>
            <p class="text-gray-700 mt-0.5">{{ $fmtCreated }}</p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Terakhir Diperbarui</p>
            <p class="text-gray-700 mt-0.5">{{ $fmtUpdated }}</p>
        </div>

        @if (trim((string) $slot) !== '')
            <div class="border-t border-gray-200 pt-3">
                {{ $slot }}
            </div>
        @endif
    </div>
</div>
