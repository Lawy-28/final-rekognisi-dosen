<x-header></x-header>

@include('components.konfirmasi-hapus')
<body class="bg-gray-100" x-data="{
    sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false',
    openCreateModal: {{ ($canCreate && $errors->any()) ? 'true' : 'false' }},
    createFormDirty: false,
    createSubmitting: false,
    closeCreateModal() {
        if (this.createFormDirty && !confirm('Perubahan yang belum disimpan akan hilang. Tutup formulir?')) {
            return;
        }
        this.openCreateModal = false;
    }
}" x-effect="document.body.style.overflow = openCreateModal ? 'hidden' : ''">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar
            :title="$definition->name"
            :description="$definition->description ?: 'Pantau dan kelola data ' . $definition->name . ' secara efisien'" />

        @php
            $statuses = ['Semua', 'Draft', 'Diajukan', 'Ditolak', 'Disetujui'];
            $exportParams = array_filter([
                'slug' => $definition->slug,
                'status' => $selectedStatus !== 'Semua' ? $selectedStatus : null,
                'search' => $searchKeyword !== '' ? $searchKeyword : null,
                'tahun' => $selectedYear !== '' ? $selectedYear : null,
            ], fn ($v) => $v !== null);
            $hasActiveFilter = $searchKeyword !== '' || $selectedYear !== '' || $selectedStatus !== 'Semua';
        @endphp

        <!-- Tombol Kembali (di luar atas card — selaras dengan halaman kategori Legacy) -->
        <div class="mt-6">
            <a href="{{ route('rekognisi.dosen.hub') }}"
                id="btnKembaliKeHub"
                class="inline-flex items-center gap-2 bg-[#48A6A7] hover:bg-[#006A71] text-white font-medium px-4 py-2 rounded-lg transition duration-300">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Rekognisi Dosen
            </a>
        </div>

        @if (session('success'))
            <div role="alert"
                id="dynamicFlashSuccess"
                style="margin-top: 16px; padding: 12px 16px; border-radius: 12px; border: 1px solid #a7f3d0; background-color: #ecfdf5; color: #065f46; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px;">
                <svg class="w-5 h-5 shrink-0" style="color: #059669;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div role="alert"
                id="dynamicFlashError"
                style="margin-top: 16px; padding: 12px 16px; border-radius: 12px; border: 1px solid #fecaca; background-color: #fef2f2; color: #991b1b; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px;">
                <svg class="w-5 h-5 shrink-0" style="color: #dc2626;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (!$canCreate)
            <div role="status"
                style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; border: 1px solid #fde68a; background-color: #fffbeb; color: #78350f; display: flex; align-items: flex-start; gap: 12px;">
                <svg class="w-5 h-5 shrink-0" style="color: #d97706; margin-top: 2px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <div style="font-size: 14px;">
                    <p style="font-weight: 600; margin: 0;">Kategori Arsip / Nonaktif — Mode Baca Historis</p>
                    <p style="font-size: 12px; color: #92400e; margin: 4px 0 0 0;">
                        Kategori <strong>{{ $definition->name }}</strong> sedang diarsipkan atau dinonaktifkan. Pengajuan baru tidak dapat dibuat, namun seluruh data historis tetap dapat dilihat dan dicari.
                    </p>
                </div>
            </div>
        @endif

        <!-- Card Tabel Daftar Submission Dinamis -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">

            <!-- Toolbar Atas: Tombol Tambah (kiri) + Pencarian & Ekspor Excel (kanan) -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8 mt-4">
                <div>
                    @if ($canCreate)
                        <a href="{{ route('dynamic-rekognisi.create', ['slug' => $definition->slug]) }}"
                            id="btnTambahDynamicSubmission"
                            @click.prevent="openCreateModal = true"
                            class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ $definition->name }}</span>
                        </a>
                    @endif
                </div>

                <!-- Bagian Pencarian dan Ekspor Excel -->
                <div class="flex flex-row items-stretch sm:items-center gap-4 w-full md:w-auto">
                    <form method="GET" action="{{ route('dynamic-rekognisi.index', ['slug' => $definition->slug]) }}"
                        class="relative w-full sm:w-64 m-0">
                        @if ($selectedStatus !== 'Semua')
                            <input type="hidden" name="status" value="{{ $selectedStatus }}">
                        @endif
                        @if ($selectedYear !== '')
                            <input type="hidden" name="tahun" value="{{ $selectedYear }}">
                        @endif
                        <input type="text" name="search" id="searchDynamicRekognisi" value="{{ $searchKeyword }}" autocomplete="off"
                            placeholder="Cari {{ $definition->name }}"
                            class="w-full border border-gray-400 rounded-lg px-4 py-2 pr-10 focus:outline-none focus:ring-2 focus:ring-[#48A6A7]" />
                        <button type="submit" aria-label="Cari"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#006A71] bg-transparent border-0 cursor-pointer">
                            <svg class="w-5 h-5 text-[#006A71]" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z"
                                    clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>

                    <a href="{{ route('dynamic-rekognisi.export', $exportParams) }}"
                        id="btnExportDynamicRekognisiExcel"
                        class="flex items-center justify-center gap-2 bg-[#5F9AB8] text-white px-4 py-2 rounded-lg hover:bg-[#457B9D] transition duration-300 w-full sm:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                        </svg>
                        <span>Excel</span>
                    </a>
                </div>
            </div>

            <!-- Baris Tab Status (kiri) sejajar dengan Filter Tahun & Reset (kanan) -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div class="text-sm font-medium text-center text-gray-700 border-b-2 border-[#457B9D]">
                    <ul class="flex flex-wrap -mb-px">
                        @foreach ($statuses as $st)
                            @php
                                $isTabActive = $selectedStatus === $st;
                                $tabParams = array_filter([
                                    'slug' => $definition->slug,
                                    'status' => $st === 'Semua' ? null : $st,
                                    'search' => $searchKeyword !== '' ? $searchKeyword : null,
                                    'tahun' => $selectedYear !== '' ? $selectedYear : null,
                                ], fn ($v) => $v !== null);
                            @endphp
                            <li class="me-2">
                                <a href="{{ route('dynamic-rekognisi.index', $tabParams) }}"
                                    class="inline-block p-4 rounded-t-lg transition {{ $isTabActive ? 'text-[#457B9D] border-b-2 border-[#457B9D] font-semibold' : 'border-b-2 border-transparent hover:text-[#457B9D] hover:border-[#457B9D]' }}">
                                    {{ $st === 'Semua' ? 'Semua Status' : $st }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($hasValidYearSource || $hasActiveFilter)
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                        @if ($hasValidYearSource)
                            <form method="GET" action="{{ route('dynamic-rekognisi.index', ['slug' => $definition->slug]) }}" class="m-0">
                                @if ($selectedStatus !== 'Semua')
                                    <input type="hidden" name="status" value="{{ $selectedStatus }}">
                                @endif
                                @if ($searchKeyword !== '')
                                    <input type="hidden" name="search" value="{{ $searchKeyword }}">
                                @endif
                                <select name="tahun" id="filterTahunDynamic" onchange="this.form.submit()"
                                    style="min-width: 165px;"
                                    class="mt-1 block px-3 py-2 rounded-md border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] sm:text-sm bg-white text-gray-700">
                                    <option value="">Semua Tahun</option>
                                    @foreach ($availableYears as $yr)
                                        <option value="{{ $yr }}" {{ (string) $selectedYear === (string) $yr ? 'selected' : '' }}>
                                            {{ $yr }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif

                        @if ($hasActiveFilter)
                            <a href="{{ route('dynamic-rekognisi.index', ['slug' => $definition->slug]) }}"
                                style="padding: 8px 14px; font-size: 13px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; text-decoration: none;"
                                class="mt-1 hover:bg-red-100 transition">
                                Reset Filter
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Tabel Daftar Submission Dinamis -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-700 mb-6">
                    <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                        <tr>
                            <th scope="col" class="px-4 py-3 w-14">No</th>
                            <th scope="col" class="px-4 py-3">Nama Lengkap</th>
                            @if ($tableColumns->isNotEmpty())
                                @foreach ($tableColumns as $colField)
                                    <th scope="col" class="px-4 py-3">{{ $colField->label }}</th>
                                @endforeach
                            @else
                                <th scope="col" class="px-4 py-3">Ringkasan</th>
                            @endif
                            @if ($hasValidYearSource)
                                <th scope="col" class="px-4 py-3 w-24">Tahun</th>
                            @endif
                            <th scope="col" class="px-4 py-3 w-28">Status</th>
                            <th scope="col" class="px-4 py-3 w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalCols = 4 + ($tableColumns->isNotEmpty() ? $tableColumns->count() : 1) + ($hasValidYearSource ? 1 : 0);
                        @endphp
                        @forelse ($submissions as $sub)
                            @php
                                $valuesByFieldId = $sub->fieldValues->keyBy('form_field_id');
                                $statusColor = match ($sub->status) {
                                    'Draft' => '#457B9D',
                                    'Diajukan' => '#F4A261',
                                    'Ditolak' => '#DC2626',
                                    'Disetujui' => '#006A71',
                                    default => '#334155',
                                };
                                $canDeleteRow = $submissionService->canDeleteSubmission(Auth::user(), $definition, $sub);
                            @endphp
                            <tr class="bg-white border-b hover:bg-gray-50">
                                <td class="px-4 py-3">{{ ($submissions->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $sub->nama_dosen }}</td>

                                @if ($tableColumns->isNotEmpty())
                                    @foreach ($tableColumns as $colField)
                                        @php
                                            $valModel = $valuesByFieldId->get($colField->id);
                                        @endphp
                                        <td class="px-4 py-3">{{ $valModel ? $valModel->displayValue() : '-' }}</td>
                                    @endforeach
                                @else
                                    <td class="px-4 py-3">
                                        {{ $sub->summary_title ?: ('Pengajuan #' . $sub->id) }}
                                    </td>
                                @endif

                                @if ($hasValidYearSource)
                                    <td class="px-4 py-3">{{ $sub->event_year ?? '-' }}</td>
                                @endif

                                <td class="px-4 py-3 font-medium" style="color: {{ $statusColor }};">
                                    {{ $sub->status }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-2">
                                        <!-- Ikon Mata: Lihat / Detail -->
                                        <a href="{{ route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $sub->id]) }}"
                                            aria-label="Lihat Detail"
                                            class="relative group flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                            </svg>
                                            <span
                                                class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                Lihat
                                            </span>
                                        </a>

                                        @if ($canDeleteRow)
                                            <!-- Ikon Trash: Hapus -->
                                            <form method="POST"
                                                action="{{ route('dynamic-rekognisi.destroy', ['slug' => $definition->slug, 'submission' => $sub->id]) }}"
                                                class="inline-block m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    aria-label="Hapus"
                                                    onclick="confirmDeleteDynamicSubmission(this)"
                                                    class="relative group flex items-center justify-center w-10 h-10 bg-transparent border-0 cursor-pointer">
                                                    <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition"
                                                        fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd"
                                                            d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                    <span
                                                        class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                        Hapus
                                                    </span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="bg-white border-b">
                                <td colspan="{{ $totalCols }}" class="px-4 py-8 text-center text-gray-500">
                                    Belum ada data pengajuan {{ $definition->name }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($submissions->hasPages())
                <div class="mt-6">
                    {{ $submissions->links() }}
                </div>
            @endif
        </div>

    </main>

    @if ($canCreate)
        <!-- Modal Tambah Dynamic Rekognisi (Tahap 6 — Overlay fixed + inner flex centering agar tidak ditimpa Alpine x-show) -->
        <div id="tambahDynamicRekognisiModal"
            x-show="openCreateModal"
            x-cloak
            @keydown.escape.window="if (openCreateModal) closeCreateModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tambahDynamicModalTitle"
            style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; width: 100vw; height: 100vh; z-index: 60; background-color: rgba(15, 23, 42, 0.52); backdrop-filter: blur(2px); overflow-y: auto; overflow-x: hidden;">
            <div @click.self="closeCreateModal()"
                style="min-height: 100%; width: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
                <div style="width: 100%; max-width: 720px; max-height: calc(100vh - 32px); margin: 0 auto; display: flex; flex-direction: column; background-color: #ffffff; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28); overflow: hidden;">
                <!-- Modal Header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b border-gray-200">
                    <div>
                        <h3 id="tambahDynamicModalTitle" class="text-xl font-semibold text-[#006A71]">
                            Tambah {{ $definition->name }}
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">
                            Pengajuan baru akan tersimpan dengan status Draft.
                        </p>
                    </div>
                    <button type="button"
                        @click="closeCreateModal()"
                        aria-label="Tutup modal"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center border-0 cursor-pointer">
                        <svg class="w-3 h-3" aria-hidden="true" fill="none" viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-4 md:p-5 overflow-y-auto" style="flex: 1 1 auto;">
                    @if ($errors->any())
                        <div role="alert" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; border: 1px solid #fecaca; background-color: #fef2f2; color: #991b1b; font-size: 13px;">
                            <p style="font-weight: 600; margin: 0 0 4px 0;">Periksa kembali isian formulir:</p>
                            <ul class="list-disc pl-5 space-y-1 text-xs" style="margin: 0;">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="dynamicCreateModalForm"
                        method="POST"
                        action="{{ route('dynamic-rekognisi.store', ['slug' => $definition->slug]) }}"
                        enctype="multipart/form-data"
                        @input="createFormDirty = true"
                        @change="createFormDirty = true"
                        @submit="if (createSubmitting) { $event.preventDefault(); return; } createSubmitting = true;"
                        class="space-y-5">
                        @csrf
                        <input type="hidden" name="custom_fields_present" value="1">

                        <!-- Identitas Pemilik Dosen -->
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3">
                            <h4 class="text-sm font-bold text-[#006A71]">Identitas Pemilik Pengajuan</h4>
                            @if (!empty($canSelectDosen))
                                <div>
                                    <label for="modal_dosen_id" class="block text-sm font-medium text-gray-800 mb-1">
                                        Pilih Dosen <span class="text-red-500">*</span>
                                    </label>
                                    <select id="modal_dosen_id" name="dosen_id" required
                                        class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#006A71] block w-full p-2.5">
                                        <option value="">-- Pilih Dosen --</option>
                                        @foreach (($dosenList ?? collect()) as $d)
                                            <option value="{{ $d->id }}" {{ (string) old('dosen_id') === (string) $d->id ? 'selected' : '' }}>
                                                {{ $d->nama_lengkap }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('dosen_id')
                                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p class="text-xs text-gray-500">Nama Dosen</p>
                                        <p class="font-semibold text-gray-800 mt-1">
                                            {{ Auth::user()->dosen?->nama_lengkap ?? Auth::user()->displayName() }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500">Status Awal</p>
                                        <p class="font-semibold text-[#006A71] mt-1">Draft</p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Multi-Section Dynamic Fields -->
                        @forelse (($createGroupedFields ?? collect()) as $group)
                            <div class="rounded-xl border border-gray-200 p-4 space-y-4">
                                <div class="pb-2 border-b border-gray-100">
                                    <h4 class="text-sm font-bold text-gray-800">
                                        {{ $group['section'] ? $group['section']->title : 'Informasi Pengajuan' }}
                                    </h4>
                                    @if ($group['section'] && !empty($group['section']->description))
                                        <p class="text-xs text-gray-500 mt-1">{{ $group['section']->description }}</p>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 gap-4">
                                    @foreach ($group['fields'] as $field)
                                        @include('dashboard.dynamic-rekognisi.partials.field-input', [
                                            'field' => $field,
                                            'storedValues' => collect(),
                                            'storedFieldFiles' => collect(),
                                            'definition' => $definition,
                                            'submission' => null,
                                            'mode' => 'create',
                                            'relaxedRequiredKeys' => [],
                                        ])
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600">
                                Belum ada field aktif yang dikonfigurasi Super Admin pada kategori ini. Anda tetap dapat menyimpan pengajuan sebagai Draft.
                            </div>
                        @endforelse

                        <!-- Modal Footer -->
                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                            <button type="button"
                                @click="closeCreateModal()"
                                class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                id="btnSubmitDynamicCreateModal"
                                :disabled="createSubmitting"
                                class="px-5 py-2 rounded-lg bg-[#006A71] text-white text-sm font-semibold hover:bg-[#005157] disabled:opacity-60 disabled:cursor-not-allowed transition cursor-pointer">
                                <span x-show="!createSubmitting">Simpan sebagai Draft</span>
                                <span x-show="createSubmitting" x-cloak>Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            </div>
        </div>
    @endif

    <script>
        function confirmDeleteDynamicSubmission(button) {
            const form = button.closest('form');
            if (!form) return;

            if (typeof konfirmasiHapus === 'function') {
                konfirmasiHapus('Apakah Anda yakin ingin menghapus data pengajuan ini?').then(function (ok) {
                    if (ok) {
                        form.submit();
                    }
                });
            } else if (confirm('Apakah Anda yakin ingin menghapus data pengajuan ini?')) {
                form.submit();
            }
        }
    </script>

</body>
</html>
