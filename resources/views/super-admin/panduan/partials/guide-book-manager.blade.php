@php
    $guideSectionsPayload = $guideSections->map(function ($sec) {
        return [
            'id' => (int) $sec->id,
            'target_role' => (string) $sec->target_role,
            'tag' => (string) $sec->tag,
            'title' => (string) $sec->title,
            'description' => (string) $sec->description,
            'icon' => (string) $sec->icon,
            'is_active' => (bool) $sec->is_active,
            'sort_order' => (int) $sec->sort_order,
            'items' => is_array($sec->items) ? array_values($sec->items) : [],
        ];
    })->values()->all();
@endphp

<section id="kelolaBukuPanduanSection" class="mt-8"
    x-data="guideBookManager({
        role: @js($activeGuideRole),
        storeUrl: @js(route('super-admin.panduan.sections.store')),
        updateUrlTemplate: @js(route('super-admin.panduan.sections.update', ['section' => 0])),
        sections: @js($guideSectionsPayload),
        previewSteps: @js($guidePreview['steps'] ?? []),
        previewRoleLabel: @js($guideRoles[$activeGuideRole] ?? 'Dosen'),
        previewDocument: @js($guideDocument)
    })">

    {{-- Flash & Validation Alerts --}}
    @if (session('success'))
        <div role="alert" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; background-color: #ECFDF5; border: 1px solid #6EE7B7; color: #065F46; font-size: 13.5px; font-weight: 500;">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div role="alert" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; background-color: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; font-size: 13.5px; font-weight: 500;">
            {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 12px; background-color: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; font-size: 13px;">
            <strong style="display: block; margin-bottom: 4px;">Periksa kembali input Anda:</strong>
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
        {{-- Header Section --}}
        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-gray-200">
            <div>
                <span style="display: inline-block; padding: 3px 10px; border-radius: 9999px; background-color: #E6F4F4; color: #164E4A; font-size: 11px; font-weight: 700; letter-spacing: 0.04em; margin-bottom: 6px;">
                    KELOLA BUKU PANDUAN PENGGUNA
                </span>
                <h2 class="text-xl font-bold text-gray-900">Editor Buku Panduan ({{ $guideRoles[$activeGuideRole] ?? 'Dosen' }})</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Kelola bab, subpoin, urutan, dan dokumen resmi Buku Panduan yang tampil di halaman Sumber Daya sesuai role pengguna. Panduan Interaktif tetap terpisah dan tidak berubah.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnPreviewGuideBook" @click="openPreviewModal()"
                    style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; border-radius: 10px; background-color: #F0F7F6; border: 1px solid #99D5CF; color: #164E4A; font-size: 13px; font-weight: 600; cursor: pointer;">
                    <span>Pratinjau</span>
                </button>
                <button type="button" id="btnAddGuideSection" @click="openCreateModal()"
                    style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 10px; background: linear-gradient(135deg, #26736B 0%, #164E4A 100%); border: none; color: #FFFFFF; font-size: 13px; font-weight: 600; cursor: pointer;">
                    <span>+ Tambah Bab</span>
                </button>
                <form method="POST" action="{{ route('super-admin.panduan.reset') }}"
                    onsubmit="return confirm('Kembalikan seluruh bab Buku Panduan untuk peran {{ $guideRoles[$activeGuideRole] ?? 'ini' }} ke konten bawaan sistem? Dokumen yang sudah diunggah tidak akan dihapus.');">
                    @csrf
                    <input type="hidden" name="target_role" value="{{ $activeGuideRole }}">
                    <button type="submit" id="btnResetGuideBookDefault"
                        style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; border-radius: 10px; background-color: #FFFBEB; border: 1px solid #FCD34D; color: #92400E; font-size: 13px; font-weight: 600; cursor: pointer;">
                        <span>Reset Default</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Role Tabs --}}
        <div class="flex flex-wrap items-center gap-2 mt-5 mb-6" role="tablist" aria-label="Pilih Role Buku Panduan">
            @foreach ($guideRoles as $roleKey => $roleLabel)
                @php $isRoleActive = $roleKey === $activeGuideRole; @endphp
                <a href="{{ route('super-admin.panduan.index', ['role' => $roleKey]) }}"
                    data-guide-role-tab="{{ $roleKey }}"
                    style="display: inline-flex; align-items: center; padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.15s ease; {{ $isRoleActive ? 'background-color: #164E4A; color: #FFFFFF; box-shadow: 0 2px 8px rgba(22,78,74,0.22);' : 'background-color: #F1F5F9; color: #334155; border: 1px solid #E2E8F0;' }}">
                    {{ $roleLabel }}
                </a>
            @endforeach
        </div>

        {{-- Kartu Pengelolaan Dokumen Resmi Buku Panduan (PDF / DOC / DOCX, Maks 5 MB) --}}
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 mb-6" id="guideBookDocumentCard">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Dokumen Resmi Buku Panduan — {{ $guideRoles[$activeGuideRole] ?? 'Dosen' }}</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Format yang diizinkan: <strong>PDF, DOC, atau DOCX</strong> (maksimal 5 MB). Disimpan di penyimpanan privat dan dapat diunduh pengguna sesuai role-nya.
                    </p>
                </div>
                @if ($guideDocument)
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btnSaPreviewGuideDoc" @click="openDocPreviewModal()"
                            style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; background-color: #FFFFFF; border: 1px solid #99D5CF; color: #164E4A; font-size: 12px; font-weight: 600; cursor: pointer;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Preview</span>
                        </button>
                        <a href="{{ $guideDocument['download_url'] }}" id="btnSaDownloadGuideDoc"
                            style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; background-color: #E6F4F4; border: 1px solid #99D5CF; color: #164E4A; font-size: 12px; font-weight: 600; text-decoration: none;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Download ({{ $guideDocument['extension'] }} · {{ $guideDocument['size_formatted'] }})</span>
                        </a>
                        <button type="button" id="btnSaDeleteGuideDoc" @click="openDocDeleteModal()"
                            style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; background-color: #FEF2F2; border: 1px solid #FCA5A5; color: #B91C1C; font-size: 12px; font-weight: 600; cursor: pointer;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus Dokumen</span>
                        </button>
                    </div>
                @endif
            </div>

            @if ($guideDocument)
                <div class="mt-3 p-3 rounded-lg bg-white border border-gray-200 text-xs text-gray-700 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <strong class="text-gray-900">{{ $guideDocument['title'] }}</strong>
                        <span class="text-gray-500 ml-2">{{ $guideDocument['nama_file'] }}</span>
                    </div>
                    <span class="text-gray-500">Diperbarui: {{ $guideDocument['updated_at'] }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('super-admin.panduan.document.upload') }}" enctype="multipart/form-data"
                class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                <input type="hidden" name="target_role" value="{{ $activeGuideRole }}">
                <div class="md:col-span-4">
                    <label for="guide_document_title" class="block text-xs font-semibold text-gray-700 mb-1">Judul Dokumen (Opsional)</label>
                    <input type="text" id="guide_document_title" name="document_title" maxlength="180"
                        value="{{ old('document_title', $guideDocument['title'] ?? '') }}"
                        placeholder="Contoh: Buku Panduan {{ $guideRoles[$activeGuideRole] ?? '' }}"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900">
                </div>
                <div class="md:col-span-5">
                    <label for="guide_document_file" class="block text-xs font-semibold text-gray-700 mb-1">
                        {{ $guideDocument ? 'Ganti File Dokumen (PDF, DOC, DOCX — maks 5 MB)' : 'Pilih File Dokumen (PDF, DOC, DOCX — maks 5 MB)' }}
                    </label>
                    <input type="file" id="guide_document_file" name="document_file" accept=".pdf,.doc,.docx" required
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900">
                </div>
                <div class="md:col-span-3">
                    <button type="submit" id="btnSaUploadGuideDoc"
                        style="width: 100%; padding: 9px 14px; border-radius: 10px; background-color: #164E4A; color: #FFFFFF; font-size: 13px; font-weight: 600; border: none; cursor: pointer;">
                        {{ $guideDocument ? 'Ganti Dokumen' : 'Unggah Dokumen' }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Daftar Bab Buku Panduan --}}
        <div class="space-y-3" id="guideBookSectionList">
            @forelse ($guideSections as $idx => $sec)
                <div class="rounded-xl border border-gray-200 p-4 {{ $sec->is_active ? 'bg-white' : 'bg-gray-50 opacity-75' }}"
                    data-guide-section-id="{{ $sec->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; background-color: #164E4A; color: #FFFFFF; font-size: 12px; font-weight: 700;">
                                    {{ $idx + 1 }}
                                </span>
                                <span style="padding: 2px 9px; border-radius: 9999px; background-color: #E6F4F4; color: #164E4A; font-size: 11px; font-weight: 600;">
                                    {{ $sec->tag }}
                                </span>
                                <span style="padding: 2px 9px; border-radius: 9999px; font-size: 11px; font-weight: 600; {{ $sec->is_active ? 'background-color: #ECFDF5; color: #065F46;' : 'background-color: #F1F5F9; color: #64748B;' }}">
                                    {{ $sec->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <span class="text-xs text-gray-400">Ikon: {{ $guideIcons[$sec->icon] ?? $sec->icon }} · {{ count($sec->items ?? []) }} subpoin</span>
                            </div>
                            <h4 class="text-base font-bold text-gray-900">{{ $sec->title }}</h4>
                            <p class="text-xs text-gray-600 mt-1">{{ $sec->description }}</p>

                            @if (!empty($sec->items))
                                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                                    @foreach ($sec->items as $subItem)
                                        <div class="rounded-lg border border-gray-100 bg-gray-50 px-3 py-2">
                                            <div class="text-xs font-semibold text-gray-800">{{ $subItem['title'] ?? '-' }}</div>
                                            <div class="text-xs text-gray-500 mt-0.5">{{ $subItem['desc'] ?? '' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Aksi Bab --}}
                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <form method="POST" action="{{ route('super-admin.panduan.sections.move', $sec) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" {{ $idx === 0 ? 'disabled' : '' }} title="Geser ke atas"
                                    style="padding: 6px 9px; border-radius: 8px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 12px; cursor: {{ $idx === 0 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === 0 ? '0.45' : '1' }};">
                                    ↑
                                </button>
                            </form>
                            <form method="POST" action="{{ route('super-admin.panduan.sections.move', $sec) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" {{ $idx === $guideSections->count() - 1 ? 'disabled' : '' }} title="Geser ke bawah"
                                    style="padding: 6px 9px; border-radius: 8px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 12px; cursor: {{ $idx === $guideSections->count() - 1 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === $guideSections->count() - 1 ? '0.45' : '1' }};">
                                    ↓
                                </button>
                            </form>
                            <form method="POST" action="{{ route('super-admin.panduan.sections.toggle', $sec) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    style="padding: 6px 10px; border-radius: 8px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 12px; font-weight: 600; cursor: pointer;">
                                    {{ $sec->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <button type="button" @click="openEditModal({{ $sec->id }})"
                                style="padding: 6px 11px; border-radius: 8px; border: 1px solid #99D5CF; background: #F0F7F6; color: #164E4A; font-size: 12px; font-weight: 600; cursor: pointer;">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('super-admin.panduan.sections.destroy', $sec) }}"
                                onsubmit="return confirm('Hapus bab {{ json_encode($sec->title) }} dari Buku Panduan?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    style="padding: 6px 10px; border-radius: 8px; border: 1px solid #FCA5A5; background: #FEF2F2; color: #B91C1C; font-size: 12px; font-weight: 600; cursor: pointer;">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500">
                    Belum ada bab Buku Panduan untuk peran ini. Klik <strong>+ Tambah Bab</strong> atau <strong>Reset Default</strong>.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Modal Tambah / Edit Bab & Subpoin --}}
    <div x-show="editorOpen" x-cloak
        @keydown.escape.window="if (editorOpen) editorOpen = false"
        style="position: fixed; inset: 0; z-index: 60; background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(3px); overflow-y: auto; padding: 16px;"
        @click.self="editorOpen = false">
        <div style="max-width: 780px; margin: 24px auto; background: #FFFFFF; border-radius: 18px; box-shadow: 0 24px 50px rgba(15,23,42,0.28); overflow: hidden;">
            <div style="padding: 18px 24px; background: #F0F7F6; border-bottom: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between;">
                <h3 style="margin: 0; font-size: 17px; font-weight: 700; color: #164E4A;"
                    x-text="editingId ? 'Edit Bab Buku Panduan' : 'Tambah Bab Buku Panduan Baru'"></h3>
                <button type="button" @click="editorOpen = false"
                    style="border: none; background: transparent; font-size: 20px; color: #64748B; cursor: pointer;">&times;</button>
            </div>

            <form method="POST" :action="formAction()" style="padding: 20px 24px;">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="target_role" :value="role">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tag / Label Bab <span class="text-red-500">*</span></label>
                        <input type="text" name="tag" x-model="form.tag" required maxlength="80"
                            placeholder="Contoh: Pengenalan, Verifikasi"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Ikon Bab <span class="text-red-500">*</span></label>
                        <select name="icon" x-model="form.icon" required
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 bg-white">
                            @foreach ($guideIcons as $iconKey => $iconLabel)
                                <option value="{{ $iconKey }}">{{ $iconLabel }} ({{ $iconKey }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Bab <span class="text-red-500">*</span></label>
                    <input type="text" name="title" x-model="form.title" required maxlength="180"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900">
                </div>

                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi Bab <span class="text-red-500">*</span></label>
                    <textarea name="description" x-model="form.description" required rows="2" maxlength="1000"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900"></textarea>
                </div>

                <div class="mb-5">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" style="accent-color: #164E4A;">
                        <span>Tampilkan bab ini pada Buku Panduan pengguna (Aktif)</span>
                    </label>
                </div>

                {{-- Daftar Subpoin --}}
                <div class="border-t border-gray-200 pt-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-sm font-bold text-gray-900">Daftar Subpoin (Minimal 1, Maksimal 12)</h4>
                        <button type="button" @click="addSubItem()"
                            style="padding: 6px 12px; border-radius: 8px; background-color: #E6F4F4; border: 1px solid #99D5CF; color: #164E4A; font-size: 12px; font-weight: 600; cursor: pointer;">
                            + Tambah Subpoin
                        </button>
                    </div>

                    <div class="space-y-3" style="max-height: 280px; overflow-y: auto; padding-right: 4px;">
                        <template x-for="(sub, sIdx) in form.items" :key="sIdx">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-bold text-gray-600" x-text="'Subpoin #' + (sIdx + 1)"></span>
                                    <button type="button" x-show="form.items.length > 1" @click="removeSubItem(sIdx)"
                                        style="border: none; background: transparent; color: #DC2626; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        Hapus
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mb-2">
                                    <div>
                                        <select :name="'items[' + sIdx + '][icon]'" x-model="sub.icon" required
                                            class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs text-gray-900 bg-white">
                                            @foreach ($guideIcons as $iconKey => $iconLabel)
                                                <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <input type="text" :name="'items[' + sIdx + '][title]'" x-model="sub.title" required maxlength="140"
                                            placeholder="Judul subpoin"
                                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs text-gray-900 bg-white">
                                    </div>
                                </div>
                                <textarea :name="'items[' + sIdx + '][desc]'" x-model="sub.desc" required rows="2" maxlength="600"
                                    placeholder="Isi / deskripsi subpoin"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs text-gray-900 bg-white"></textarea>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-gray-200 pt-4">
                    <button type="button" @click="editorOpen = false"
                        style="padding: 9px 16px; border-radius: 10px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit"
                        style="padding: 9px 18px; border-radius: 10px; border: none; background: linear-gradient(135deg, #26736B 0%, #164E4A 100%); color: #FFFFFF; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Simpan Bab
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Pratinjau Buku Panduan (Sesuai Tampilan Pengguna di Sumber Daya) --}}
    <div x-show="previewOpen" x-cloak
        @keydown.escape.window="if (previewOpen) previewOpen = false"
        style="position: fixed; inset: 0; z-index: 60; background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); overflow-y: auto; padding: 16px;"
        @click.self="previewOpen = false">
        <div style="max-width: 52rem; margin: 24px auto; background: #FFFFFF; border-radius: 18px; box-shadow: 0 24px 50px rgba(15,23,42,0.3); overflow: hidden;">
            <div style="padding: 16px 24px; background: #F0F7F6; border-bottom: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #164E4A;"
                        x-text="'Pratinjau Buku Panduan — ' + previewRoleLabel"></h3>
                    <p style="margin: 2px 0 0; font-size: 12px; color: #64748B;">Hanya menampilkan bab yang berstatus Aktif sesuai tampilan pengguna di halaman Sumber Daya.</p>
                </div>
                <button type="button" @click="previewOpen = false"
                    style="border: none; background: transparent; font-size: 20px; color: #64748B; cursor: pointer;">&times;</button>
            </div>

            <div style="padding: 24px; min-height: 360px;">
                <template x-if="previewSteps.length === 0">
                    <p class="text-center text-sm text-gray-500 py-12">Tidak ada bab aktif untuk ditampilkan.</p>
                </template>
                <template x-if="previewSteps.length > 0">
                    <div>
                        <div style="padding: 16px 18px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 14px; margin-bottom: 16px;">
                            <span style="display: inline-block; padding: 3px 10px; border-radius: 9999px; background: #E6F4F4; color: #006A71; font-size: 11px; font-weight: 600; margin-bottom: 6px;"
                                x-text="previewSteps[previewIndex].badge"></span>
                            <h4 style="margin: 0 0 4px; font-size: 18px; font-weight: 700; color: #0F172A;"
                                x-text="previewSteps[previewIndex].title"></h4>
                            <p style="margin: 0; font-size: 13px; color: #64748B;"
                                x-text="previewSteps[previewIndex].description"></p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <template x-for="(pItem, pIdx) in (previewSteps[previewIndex].items || [])" :key="pIdx">
                                <div style="padding: 14px 16px; border: 1px solid #E2E8F0; border-radius: 12px; background: #FFFFFF;">
                                    <div style="font-size: 13.5px; font-weight: 700; color: #1E293B;" x-text="pItem.title"></div>
                                    <div style="font-size: 12px; color: #64748B; margin-top: 4px;" x-text="pItem.desc"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div style="padding: 14px 24px; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                <span class="text-xs font-semibold text-gray-600"
                    x-text="previewSteps.length > 0 ? ('Langkah ' + (previewIndex + 1) + ' dari ' + previewSteps.length) : '0 langkah'"></span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="if (previewIndex > 0) previewIndex--" :disabled="previewIndex <= 0"
                        style="padding: 8px 14px; border-radius: 10px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Sebelumnya
                    </button>
                    <button type="button" @click="if (previewIndex < previewSteps.length - 1) { previewIndex++; } else { previewOpen = false; }"
                        style="padding: 8px 16px; border-radius: 10px; border: none; background: #164E4A; color: #FFFFFF; font-size: 13px; font-weight: 600; cursor: pointer;"
                        x-text="previewIndex >= previewSteps.length - 1 ? 'Tutup' : 'Selanjutnya'"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Pratinjau Dokumen Buku Panduan (PDF Inline / Info DOC & DOCX + Tombol Download) --}}
    @if ($guideDocument)
        <div id="saPreviewGuideDocModal"
            x-show="docPreviewOpen" x-cloak
            role="dialog" aria-modal="true" aria-labelledby="saPreviewGuideDocTitle"
            @keydown.escape.window="if (docPreviewOpen) docPreviewOpen = false"
            style="position: fixed; inset: 0; z-index: 65; background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); overflow-y: auto; padding: 16px;"
            @click.self="docPreviewOpen = false">
            <div style="max-width: 56rem; margin: 16px auto; background: #FFFFFF; border-radius: 18px; box-shadow: 0 24px 54px rgba(15,23,42,0.34); border: 1px solid #E2E8F0; overflow: hidden;">
                <div style="padding: 16px 22px; background: linear-gradient(135deg, #F0F7F6 0%, #FFFFFF 100%); border-bottom: 1px solid #E2E8F0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                    <div style="min-width: 0;">
                        <h3 id="saPreviewGuideDocTitle" style="margin: 0; font-size: 16px; font-weight: 700; color: #164E4A;">
                            Pratinjau Dokumen — {{ $guideDocument['title'] }}
                        </h3>
                        <p style="margin: 3px 0 0; font-size: 12px; color: #64748B;">
                            {{ $guideDocument['nama_file'] }} · {{ $guideDocument['extension'] }} · {{ $guideDocument['size_formatted'] }}
                        </p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <a href="{{ $guideDocument['download_url'] }}"
                            style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; background-color: #164E4A; color: #FFFFFF; font-size: 12.5px; font-weight: 600; text-decoration: none;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Download</span>
                        </a>
                        <button type="button" id="btnCloseSaPreviewGuideDoc" @click="docPreviewOpen = false" aria-label="Tutup pratinjau dokumen"
                            style="padding: 8px 12px; border-radius: 10px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                            Tutup
                        </button>
                    </div>
                </div>

                <div style="padding: 18px 22px; background: #F8FAFC;">
                    @if (!empty($guideDocument['is_previewable']) && !empty($guideDocument['preview_url']))
                        <iframe id="saGuideDocPdfFrame"
                            :src="docPreviewOpen ? @js($guideDocument['preview_url']) : ''"
                            title="Pratinjau Dokumen PDF {{ $guideDocument['nama_file'] }}"
                            style="width: 100%; height: 68vh; min-height: 360px; border: 1px solid #E2E8F0; border-radius: 12px; background: #FFFFFF;"></iframe>
                    @else
                        <div id="saGuideDocNonPreviewableNotice"
                            style="padding: 36px 24px; text-align: center; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px;">
                            <div style="width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 16px; background-color: #FEF3C7; color: #B45309; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <h4 style="margin: 0 0 6px; font-size: 16px; font-weight: 700; color: #0F172A;">
                                Pratinjau Langsung Tidak Tersedia untuk Format {{ $guideDocument['extension'] }}
                            </h4>
                            <p style="margin: 0 auto 18px; max-width: 460px; font-size: 13px; color: #64748B; line-height: 1.55;">
                                Browser tidak mendukung pratinjau langsung secara native untuk file <strong>{{ $guideDocument['extension'] }}</strong>. Anda dapat mengunduh dokumen <strong>{{ $guideDocument['nama_file'] }}</strong> ({{ $guideDocument['size_formatted'] }}) untuk membukanya di perangkat Anda.
                            </p>
                            <a href="{{ $guideDocument['download_url'] }}"
                                style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 10px; background: linear-gradient(135deg, #26736B 0%, #164E4A 100%); color: #FFFFFF; font-size: 13.5px; font-weight: 600; text-decoration: none;">
                                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Download Dokumen ({{ $guideDocument['extension'] }})</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Konfirmasi Hapus Dokumen Buku Panduan (Kustom, Tanpa window.confirm) --}}
        <div id="saDeleteGuideDocModal"
            x-show="docDeleteOpen" x-cloak
            role="dialog" aria-modal="true" aria-labelledby="saDeleteGuideDocTitle"
            @keydown.escape.window="if (docDeleteOpen) docDeleteOpen = false"
            style="position: fixed; inset: 0; z-index: 65; background-color: rgba(15, 23, 42, 0.62); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; padding: 16px;"
            @click.self="docDeleteOpen = false">
            <div style="width: 100%; max-width: 440px; background: #FFFFFF; border-radius: 18px; box-shadow: 0 24px 54px rgba(15,23,42,0.32); border: 1px solid #E2E8F0; overflow: hidden;">
                <div style="padding: 24px 24px 18px; text-align: center;">
                    <div style="width: 54px; height: 54px; margin: 0 auto 14px; border-radius: 9999px; background-color: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; display: flex; align-items: center; justify-content: center;">
                        <svg style="width: 26px; height: 26px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 id="saDeleteGuideDocTitle" style="margin: 0 0 8px; font-size: 17px; font-weight: 700; color: #0F172A;">
                        Hapus Dokumen Buku Panduan?
                    </h3>
                    <p style="margin: 0 0 12px; font-size: 13px; color: #64748B; line-height: 1.55;">
                        Dokumen resmi Buku Panduan untuk peran <strong>{{ $guideRoles[$activeGuideRole] ?? 'ini' }}</strong> akan dihapus secara permanen dari penyimpanan privat dan tidak lagi tersedia untuk diunduh pengguna.
                    </p>
                    <div style="padding: 10px 12px; border-radius: 10px; background-color: #F8FAFC; border: 1px solid #E2E8F0; font-size: 12.5px; color: #1E293B; word-break: break-word;">
                        <strong>{{ $guideDocument['nama_file'] }}</strong>
                        <span style="color: #64748B;"> ({{ $guideDocument['extension'] }} · {{ $guideDocument['size_formatted'] }})</span>
                    </div>
                </div>

                <div style="padding: 14px 24px 20px; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
                    <button type="button" id="btnCancelDeleteGuideDoc" @click="docDeleteOpen = false"
                        style="padding: 9px 16px; border-radius: 10px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <form method="POST" action="{{ route('super-admin.panduan.document.destroy') }}" style="margin: 0;">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="target_role" value="{{ $activeGuideRole }}">
                        <button type="submit" id="btnConfirmDeleteGuideDoc"
                            style="padding: 9px 18px; border-radius: 10px; border: none; background-color: #DC2626; color: #FFFFFF; font-size: 13px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 8px rgba(220,38,38,0.28);">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</section>

<script>
    function guideBookManager(config) {
        return {
            role: config.role,
            storeUrl: config.storeUrl,
            updateUrlTemplate: config.updateUrlTemplate,
            sections: config.sections || [],
            previewSteps: config.previewSteps || [],
            previewRoleLabel: config.previewRoleLabel || '',
            previewDocument: config.previewDocument || null,
            editorOpen: false,
            previewOpen: false,
            docPreviewOpen: false,
            docDeleteOpen: false,
            previewIndex: 0,
            editingId: null,
            form: {
                tag: '',
                title: '',
                description: '',
                icon: 'book',
                is_active: true,
                items: [{ icon: 'book', title: '', desc: '' }]
            },

            formAction() {
                if (this.editingId) {
                    return this.updateUrlTemplate.replace(/\/0$/, '/' + encodeURIComponent(this.editingId));
                }
                return this.storeUrl;
            },

            openCreateModal() {
                this.editingId = null;
                this.form = {
                    tag: '',
                    title: '',
                    description: '',
                    icon: 'book',
                    is_active: true,
                    items: [{ icon: 'book', title: '', desc: '' }]
                };
                this.editorOpen = true;
            },

            openEditModal(id) {
                const found = this.sections.find((s) => Number(s.id) === Number(id));
                if (!found) return;
                this.editingId = found.id;
                this.form = {
                    tag: found.tag || '',
                    title: found.title || '',
                    description: found.description || '',
                    icon: found.icon || 'book',
                    is_active: !!found.is_active,
                    items: Array.isArray(found.items) && found.items.length > 0
                        ? found.items.map((it) => ({
                            icon: it.icon || 'book',
                            title: it.title || '',
                            desc: it.desc || ''
                        }))
                        : [{ icon: 'book', title: '', desc: '' }]
                };
                this.editorOpen = true;
            },

            addSubItem() {
                if (this.form.items.length < 12) {
                    this.form.items.push({ icon: 'book', title: '', desc: '' });
                }
            },

            removeSubItem(idx) {
                if (this.form.items.length > 1) {
                    this.form.items.splice(idx, 1);
                }
            },

            openPreviewModal() {
                this.previewIndex = 0;
                this.previewOpen = true;
            },

            openDocPreviewModal() {
                this.docPreviewOpen = true;
            },

            openDocDeleteModal() {
                this.docDeleteOpen = true;
            }
        };
    }
</script>
