<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar
            :title="$definition->name"
            :description="$definition->description ?: 'Kategori rekognisi dinamis Program Studi Teknik Informatika'" />

        @php
            $accentColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $definition->accent_color)
                ? $definition->accent_color
                : '#006A71';
            $iconName = $definition->icon ?: 'document-badge';
        @endphp

        <div class="bg-white rounded-2xl shadow-lg p-8 mt-8 max-w-4xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-gray-200">
                <div class="flex items-center gap-4">
                    <div class="shrink-0 flex items-center justify-center w-12 h-12 rounded-xl"
                        style="background-color: {{ $accentColor }}1A; color: {{ $accentColor }};">
                        <x-sidebar-icon :name="$iconName" class="w-6 h-6" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold text-gray-800">{{ $definition->name }}</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                style="background-color: #E0F4F5; color: #006A71;">
                                Kategori Dinamis Aktif
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">
                            {{ $definition->description ?: 'Jenis rekognisi ini dikelola secara dinamis melalui Super Admin Form Builder.' }}
                        </p>
                    </div>
                </div>

                <a href="{{ route('rekognisi.dosen.hub') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Kembali ke Rekognisi Dosen
                </a>
            </div>

            <div class="mt-6 rounded-xl border border-[#9ACBD0] bg-[#F2FAFA] p-5">
                <h3 class="text-sm font-semibold text-[#006A71]">Halaman Pengajuan Sedang Disiapkan</h3>
                <p class="text-sm text-gray-700 mt-1 leading-relaxed">
                    Kategori <strong>{{ $definition->name }}</strong> sudah aktif dan terintegrasi pada navigasi internal.
                    Formulir pengajuan, tabel daftar, detail, verifikasi, komentar, kolaborasi, dan ekspor Excel untuk kategori dinamis
                    akan tersedia pada tahap pengembangan berikutnya.
                </p>
                <div class="mt-4 flex flex-wrap gap-3 text-xs text-gray-600">
                    <span class="inline-flex items-center px-3 py-1 rounded-lg bg-white border border-gray-200">
                        Slug: <strong class="ml-1 text-gray-800">{{ $definition->slug }}</strong>
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-lg bg-white border border-gray-200">
                        Section Aktif: <strong class="ml-1 text-gray-800">{{ $activeSectionsCount }}</strong>
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-lg bg-white border border-gray-200">
                        Field Aktif: <strong class="ml-1 text-gray-800">{{ $activeFieldsCount }}</strong>
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-lg bg-white border border-gray-200">
                        Versi Skema: <strong class="ml-1 text-gray-800">v{{ (int) ($definition->schema_version ?: 1) }}</strong>
                    </span>
                </div>
            </div>
        </div>

    </main>

</body>

</html>
