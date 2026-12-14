<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        @php
            $isEdit = $mode === 'edit' && $submission !== null;
            $pageTitle = ($isEdit ? 'Edit ' : 'Tambah ') . $definition->name;
            $formAction = $isEdit
                ? route('dynamic-rekognisi.update', ['slug' => $definition->slug, 'submission' => $submission->id])
                : route('dynamic-rekognisi.store', ['slug' => $definition->slug]);
        @endphp

        <x-navbar
            :title="$pageTitle"
            :description="$definition->description ?: 'Formulir pengelolaan data ' . $definition->name" />

        <div class="mt-4 mb-4">
            <a href="{{ $isEdit ? route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $submission->id]) : route('dynamic-rekognisi.index', ['slug' => $definition->slug]) }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-[#006A71] bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm hover:bg-gray-50 transition duration-200">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 sm:p-8 mt-4 max-w-4xl" x-data="{ submitting: false }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-5 border-b border-gray-200">
                <div>
                    <h2 class="text-lg font-bold text-[#006A71]">{{ $pageTitle }}</h2>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $isEdit ? 'Perbarui informasi pengajuan sesuai konfigurasi formulir.' : 'Pengajuan baru akan tersimpan dengan status Draft.' }}
                    </p>
                </div>
            </div>

            @if ($errors->any())
                <div role="alert" style="margin-top: 20px; padding: 12px 16px; border-radius: 12px; border: 1px solid #fecaca; background-color: #fef2f2; color: #991b1b; font-size: 14px;">
                    <p style="font-weight: 600; margin: 0 0 4px 0;">Periksa kembali isian formulir:</p>
                    <ul class="list-disc pl-5 space-y-1 text-xs" style="margin: 0;">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data"
                @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                class="mt-6 space-y-6">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif
                <input type="hidden" name="custom_fields_present" value="1">

                <!-- Identitas Pemilik Dosen -->
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 space-y-3">
                    <h3 class="text-sm font-bold text-[#006A71]">Identitas Pemilik Pengajuan</h3>
                    @if ($canSelectDosen && !$isEdit)
                        <div>
                            <label for="dosen_id" class="block text-sm font-medium text-gray-800 mb-1.5">
                                Pilih Dosen <span class="text-red-500">*</span>
                            </label>
                            <select id="dosen_id" name="dosen_id" required
                                class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#006A71] block w-full p-2.5">
                                <option value="">-- Pilih Dosen --</option>
                                @foreach ($dosenList as $d)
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
                                <p class="font-semibold text-gray-800 mt-0.5">
                                    {{ $isEdit ? $submission->nama_dosen : (Auth::user()->dosen?->nama_lengkap ?? Auth::user()->displayName()) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Status</p>
                                <p class="font-semibold text-[#006A71] mt-0.5">
                                    {{ $isEdit ? $submission->status : 'Draft' }}
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Multi-Section Dynamic Fields (L2) -->
                @forelse ($groupedFields as $group)
                    <div class="rounded-xl border border-gray-200 p-5 space-y-4">
                        <div class="pb-3 border-b border-gray-100">
                            <h3 class="text-sm font-bold text-gray-800">
                                {{ $group['section'] ? $group['section']->title : 'Informasi Pengajuan' }}
                            </h3>
                            @if ($group['section'] && !empty($group['section']->description))
                                <p class="text-xs text-gray-500 mt-0.5">{{ $group['section']->description }}</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-4">
                            @foreach ($group['fields'] as $field)
                                @include('dashboard.dynamic-rekognisi.partials.field-input', [
                                    'field' => $field,
                                    'storedValues' => $storedValues,
                                    'storedFieldFiles' => $storedFieldFiles ?? collect(),
                                    'definition' => $definition,
                                    'submission' => $submission ?? null,
                                    'mode' => $mode,
                                    'relaxedRequiredKeys' => $relaxedRequiredKeys ?? [],
                                ])
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600">
                        Belum ada field aktif yang dikonfigurasi Super Admin pada kategori ini. Anda tetap dapat menyimpan pengajuan sebagai Draft.
                    </div>
                @endforelse

                <!-- Nilai Historis Field Arsip pada Mode Edit (M1) -->
                @if ($isEdit && isset($archivedValues) && $archivedValues->isNotEmpty())
                    <div style="padding: 20px; border-radius: 12px; border: 1px solid #fde68a; background-color: #fffbeb;" class="space-y-3">
                        <div>
                            <h3 class="text-sm font-bold" style="color: #78350f;">Data Historis (Field Arsip — Read-Only)</h3>
                            <p class="text-xs mt-1" style="color: #92400e;">
                                Nilai di bawah ini berasal dari field yang telah diarsipkan dan tetap dipertahankan secara otomatis.
                            </p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($archivedValues as $archVal)
                                <div class="rounded-lg bg-white p-3" style="border: 1px solid #fde68a;">
                                    <div class="text-xs font-semibold text-gray-500">{{ $archVal->field->label }}</div>
                                    <div class="text-sm text-gray-800 mt-1">{{ $archVal->displayValue() }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ $isEdit ? route('dynamic-rekognisi.show', ['slug' => $definition->slug, 'submission' => $submission->id]) : route('dynamic-rekognisi.index', ['slug' => $definition->slug]) }}"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition">
                        Batal
                    </a>
                    <button type="submit"
                        :disabled="submitting"
                        class="px-5 py-2 rounded-lg bg-[#006A71] text-white text-sm font-semibold hover:bg-[#005157] disabled:opacity-60 disabled:cursor-not-allowed transition cursor-pointer">
                        <span x-show="!submitting">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan sebagai Draft' }}</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

    </main>

</body>

</html>
