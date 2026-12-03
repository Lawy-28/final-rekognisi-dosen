@props(['onclick'])

<div class="flex items-center gap-2 shrink-0">
    <span aria-label="Status Komentar"
        class="relative group w-6 h-6 flex items-center justify-center bg-green-100 rounded-full">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-600"
            viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
                d="M16.707 5.293a1 1 0 00-1.414 0L8 12.586 4.707 9.293a1 1 0 00-1.414 1.414l4 4a1 1 0 001.414 0l8-8a1 1 0 000-1.414z"
                clip-rule="evenodd" />
        </svg>
        <span
            class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
            Telah Selesai
        </span>
    </span>
    <button type="button" onclick="{!! $onclick !!}" aria-label="Hapus Komentar"
        class="relative group w-6 h-6 flex items-center justify-center rounded-full hover:bg-red-50 transition">
        <svg class="w-4 h-4 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd"
                d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                clip-rule="evenodd" />
        </svg>
        <span
            class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
            Hapus Komentar
        </span>
    </button>
</div>
