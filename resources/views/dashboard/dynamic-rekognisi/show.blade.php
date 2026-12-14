<x-header></x-header>

<body class="bg-gray-100" x-data="{
    sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false',
    editMode: {{ ($canEdit && $errors->any()) ? 'true' : 'false' }},
    editSubmitting: false
}">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar
            :title="'Detail ' . $definition->name"
            :description="'Pantau dan kelola ' . strtolower($definition->name) . ' dari ' . $submission->nama_dosen" />

        @php
            $status = $submission->status;
            [$warnaBorder, $warnaTeks] = match ($status) {
                'Draft' => ['#457B9D', '#457B9D'],
                'Diajukan' => ['#F4A261', '#F4A261'],
                'Ditolak' => ['#DC2626', '#DC2626'],
                'Disetujui', 'Diterima' => ['#006A71', '#006A71'],
                default => ['#475569', '#475569'],
            };
        @endphp

        <!-- Tombol Kembali (mengikuti pola persis detail kategori Legacy) -->
        <div class="mb-4">
            <a href="{{ route('dynamic-rekognisi.index', ['slug' => $definition->slug]) }}"
                id="btnBackToDynamicList"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-[#006A71] bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm hover:bg-gray-50 transition duration-200">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Daftar {{ $definition->name }}</span>
            </a>
        </div>

        @if (session('success'))
            <div role="alert"
                id="dynamicDetailFlashSuccess"
                style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; border: 1px solid #a7f3d0; background-color: #ecfdf5; color: #065f46; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px;">
                <svg class="w-5 h-5 shrink-0" style="color: #059669;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div role="alert"
                id="dynamicDetailFlashError"
                style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; border: 1px solid #fecaca; background-color: #fef2f2; color: #991b1b; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px;">
                <svg class="w-5 h-5 shrink-0" style="color: #dc2626;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (!$definition->canAcceptNewSubmissions())
            <div role="status"
                style="margin-bottom: 16px; padding: 14px 18px; border-radius: 12px; border: 1px solid #fde68a; background-color: #fffbeb; color: #78350f; font-size: 14px;">
                <p style="font-weight: 600; margin: 0;">Kategori Arsip / Nonaktif — Mode Baca (Read-Only)</p>
                <p style="font-size: 12px; color: #92400e; margin: 4px 0 0 0;">
                    Kategori <strong>{{ $definition->name }}</strong> sedang diarsipkan atau nonaktif. Seluruh data historis tetap ditampilkan sesuai struktur formulir saat pengajuan dibuat.
                </p>
            </div>
        @endif

        <!-- Layout 70:30 mengikuti persis detail-rekognisi.blade.php -->
        <div class="flex flex-col lg:flex-row gap-4 w-full items-start">
            <!-- Kolom Kiri (70%): 1 Card Putih Utama (Header Status+Edit, Field Dinamis / Inline Edit, Divider, Bukti Rekognisi, Tombol Workflow Horizontal) -->
            <div class="bg-white w-full lg:w-[70%] p-6 shadow rounded">
                <!-- Header Bar dalam Card (persis detail-rekognisi.blade.php:428-444) -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-y-3 mb-4">
                    <div class="flex items-center gap-4">
                        <h1 class="text-md py-1 font-semibold text-gray-900">Status {{ $definition->name }}</h1>
                        <div class="px-8 py-1 rounded-md" style="border: 2px solid {{ $warnaBorder }};">
                            <p class="text-sm font-medium" style="color: {{ $warnaTeks }}; margin: 0;">{{ $status }}</p>
                        </div>
                    </div>

                    @if ($canEdit)
                        <a href="{{ route('dynamic-rekognisi.edit', ['slug' => $definition->slug, 'submission' => $submission->id]) }}"
                            id="btnEditDynamicSubmission"
                            @click.prevent="editMode = !editMode"
                            class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] transition duration-300 w-full md:w-auto hover:underline font-medium text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z" />
                            </svg>
                            <span x-show="!editMode">Edit {{ $definition->name }}</span>
                            <span x-show="editMode" x-cloak>Batal Edit</span>
                        </a>
                    @endif
                </div>

                @if ($canEdit)
                    <!-- Mode Edit Inline (mengikuti pola edit inline detail Legacy) -->
                    <div id="dynamicInlineEditCard" x-show="editMode" x-cloak class="mt-4">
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

                        <form id="dynamicInlineEditForm"
                            method="POST"
                            action="{{ route('dynamic-rekognisi.update', ['slug' => $definition->slug, 'submission' => $submission->id]) }}"
                            enctype="multipart/form-data"
                            @submit="if (editSubmitting) { $event.preventDefault(); return; } editSubmitting = true;"
                            class="space-y-5">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="custom_fields_present" value="1">

                            @forelse (($editGroupedFields ?? collect()) as $group)
                                <div class="space-y-4">
                                    @if (count($editGroupedFields ?? []) > 1 || ($group['section'] && !empty($group['section']->title)))
                                        <div class="pb-2 border-b border-gray-200">
                                            <h3 class="text-sm font-semibold text-[#006A71]">
                                                {{ $group['section'] ? $group['section']->title : 'Informasi Pengajuan' }}
                                            </h3>
                                            @if ($group['section'] && !empty($group['section']->description))
                                                <p class="text-xs text-gray-500 mt-1">{{ $group['section']->description }}</p>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        @foreach ($group['fields'] as $field)
                                            <div @if (in_array($field->field_type, ['textarea', 'file'], true)) style="grid-column: 1 / -1;" @endif>
                                                @include('dashboard.dynamic-rekognisi.partials.field-input', [
                                                    'field' => $field,
                                                    'storedValues' => $editStoredValues ?? collect(),
                                                    'storedFieldFiles' => $editStoredFieldFiles ?? collect(),
                                                    'definition' => $definition,
                                                    'submission' => $submission,
                                                    'mode' => 'edit',
                                                    'relaxedRequiredKeys' => $editRelaxedRequiredKeys ?? [],
                                                ])
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600">
                                    Belum ada field aktif yang dapat diedit pada kategori ini.
                                </div>
                            @endforelse

                            @if (isset($editArchivedValues) && $editArchivedValues->isNotEmpty())
                                <div style="padding: 16px; border-radius: 10px; border: 1px solid #fde68a; background-color: #fffbeb;" class="space-y-3">
                                    <div>
                                        <h3 class="text-sm font-bold" style="color: #78350f;">Data Historis (Field Arsip — Read-Only)</h3>
                                        <p class="text-xs mt-1" style="color: #92400e;">
                                            Nilai di bawah ini berasal dari field yang telah diarsipkan dan tetap dipertahankan secara otomatis.
                                        </p>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach ($editArchivedValues as $archVal)
                                            <div class="rounded-lg bg-white p-3" style="border: 1px solid #fde68a;">
                                                <div class="text-xs font-semibold text-gray-500">{{ $archVal->field->label }}</div>
                                                <div class="text-sm text-gray-800 mt-1">{{ $archVal->displayValue() }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center justify-start gap-3 pt-2">
                                <button type="submit"
                                    id="btnSubmitDynamicInlineEdit"
                                    :disabled="editSubmitting"
                                    class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                                    <span x-show="!editSubmitting">Ubah {{ $definition->name }}</span>
                                    <span x-show="editSubmitting" x-cloak>Menyimpan...</span>
                                </button>
                                <button type="button"
                                    @click="editMode = false"
                                    class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition cursor-pointer">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                <!-- Mode Read-Only: Field Dinamis bergaya input disabled Legacy (label + kotak abu-abu) -->
                <div x-show="!editMode" class="space-y-5 mt-4">
                    @forelse ($detailGroups as $group)
                        <div class="space-y-4">
                            @if (count($detailGroups) > 1)
                                <div class="pb-2 border-b border-gray-200">
                                    <h2 class="text-sm font-semibold text-[#006A71]">{{ $group['title'] }}</h2>
                                    @if (!empty($group['description']))
                                        <p class="text-xs text-gray-500 mt-1">{{ $group['description'] }}</p>
                                    @endif
                                </div>
                            @endif

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $isFullSpan = in_array($item['field_type'], ['textarea', 'file'], true);
                                    @endphp
                                    <div @if ($isFullSpan) style="grid-column: 1 / -1;" @endif>
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <label class="block text-sm font-medium text-gray-900">{{ $item['label'] }}</label>
                                            @if (!empty($item['is_archived']))
                                                <span style="padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; background-color: #fef3c7; color: #92400e;">
                                                    Field Arsip
                                                </span>
                                            @endif
                                            @if (!empty($item['is_historical_option']))
                                                <span style="padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; background-color: #e2e8f0; color: #334155;">
                                                    Opsi Historis
                                                </span>
                                            @endif
                                        </div>

                                        @if ($item['field_type'] === 'url' && is_string($item['raw_value'] ?? null) && preg_match('/^https?:\/\//i', $item['raw_value']))
                                            <div class="bg-gray-100 border border-gray-300 text-sm rounded-lg w-full p-2.5">
                                                <a href="{{ $item['raw_value'] }}" target="_blank" rel="noopener noreferrer"
                                                    class="font-medium text-[#006A71] hover:underline break-all">
                                                    {{ $item['raw_value'] }}
                                                </a>
                                            </div>
                                        @elseif ($item['field_type'] === 'file')
                                            @php
                                                $itemFiles = is_array($item['files'] ?? null) ? $item['files'] : [];
                                            @endphp
                                            <div class="bg-gray-50 border border-gray-300 rounded-lg p-3">
                                                @if (!empty($itemFiles) && !empty($item['field_id']))
                                                    <div class="space-y-2">
                                                        @foreach ($itemFiles as $fItem)
                                                            <div class="flex flex-wrap items-center justify-between gap-2 p-2 rounded-lg bg-white border border-gray-200 text-xs">
                                                                <div class="flex items-center gap-2 min-w-0">
                                                                    <span style="padding: 2px 8px; border-radius: 4px; font-weight: 700; background-color: #E6F4F4; color: #006A71;">{{ $fItem['type_label'] }}</span>
                                                                    <span class="font-medium text-gray-800 truncate">{{ $fItem['nama_file'] }}</span>
                                                                    <span class="text-gray-500">({{ $fItem['size_formatted'] }})</span>
                                                                </div>
                                                                <div class="flex items-center gap-2">
                                                                    @if (!empty($fItem['is_previewable']))
                                                                        <a href="{{ route('dynamic-rekognisi.field-files.preview', ['slug' => $definition->slug, 'submission' => $submission->id, 'field' => $item['field_id'], 'file' => $fItem['id']]) }}"
                                                                            target="_blank" rel="noopener noreferrer"
                                                                            class="px-3 py-1 rounded bg-teal-50 text-[#006A71] font-semibold hover:bg-teal-100 transition">
                                                                            Pratinjau
                                                                        </a>
                                                                    @endif
                                                                    <a href="{{ route('dynamic-rekognisi.field-files.download', ['slug' => $definition->slug, 'submission' => $submission->id, 'field' => $item['field_id'], 'file' => $fItem['id']]) }}"
                                                                        class="px-3 py-1 rounded bg-gray-100 text-gray-700 font-semibold hover:bg-gray-200 transition">
                                                                        Unduh
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-sm text-gray-500">-</p>
                                                @endif
                                            </div>
                                        @else
                                            <div class="bg-gray-100 border border-gray-300 text-gray-700 text-sm rounded-lg w-full p-2.5 whitespace-pre-line break-words"
                                                style="min-height: 42px;">{{ $item['display_value'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-500">
                            Belum ada rincian field yang tercatat pada pengajuan ini.
                        </div>
                    @endforelse
                </div>

                <!-- Garis Pemisah menuju Bukti Rekognisi (persis Legacy) -->
                @if (!empty($canViewFiles))
                    <hr class="my-6 border-gray-300" />
                    @include('dashboard.dynamic-rekognisi.partials.evidence-files')
                @endif

                <!-- Baris Tombol Workflow Horizontal di Bawah Card Kiri (persis detail-rekognisi.blade.php:641-663) -->
                @include('dashboard.dynamic-rekognisi.partials.workflow-actions', ['section' => 'actions'])
            </div>

            <!-- Kolom Kanan (30%): Status Pengajuan (Collapsible, default tertutup, berisi Riwayat Workflow) + Komentar + Kolaborasi -->
            <div class="w-full lg:w-[30%] flex flex-col gap-4">
                <x-collapsible-status-pengajuan
                    :status="$submission->status"
                    :nama-dosen="$submission->nama_dosen"
                    :kategori="$definition->name"
                    :tahun="$submission->event_year"
                    :created-at="$submission->created_at"
                    :updated-at="$submission->updated_at"
                    panel-id="dynamicStatusPengajuanPanel">
                    @include('dashboard.dynamic-rekognisi.partials.workflow-actions', ['section' => 'history'])
                </x-collapsible-status-pengajuan>

                @include('dashboard.dynamic-rekognisi.partials.comments-collaboration')
            </div>
        </div>

    </main>

</body>

</html>
