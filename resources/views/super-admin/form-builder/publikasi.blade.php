<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar :title="'Dynamic Form Builder — ' . $activeCategoryMeta['label']" :description="$activeCategoryMeta['description']" />

        <!-- Navigasi Pemilihan 10 Kategori Rekognisi -->
        <div class="bg-white rounded-2xl shadow p-4 mt-4 border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase" style="margin: 0 0 10px 0;">Pilih Kategori Formulir (10 Kategori)</p>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                @foreach ($categories as $catSlug => $catMeta)
                    @php
                        $isCurrent = $catSlug === $activeSlug;
                        $catUrl = $catSlug === 'publikasi'
                            ? route('super-admin.form-builder.publikasi')
                            : route('super-admin.form-builder.category', ['category' => $catSlug]);
                        $catCount = $countsBySlug[$catSlug] ?? 0;
                    @endphp
                    <a href="{{ $catUrl }}"
                        style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 10px; font-size: 12px; font-weight: {{ $isCurrent ? '700' : '600' }}; text-decoration: none; border: 1px solid {{ $isCurrent ? '#006A71' : '#CBD5E1' }}; background-color: {{ $isCurrent ? '#006A71' : '#F8FAFC' }}; color: {{ $isCurrent ? '#ffffff' : '#334155' }}; transition: all 0.15s;">
                        <span>{{ $catMeta['label'] }}</span>
                        <span style="padding: 1px 6px; font-size: 10px; border-radius: 9999px; background-color: {{ $isCurrent ? 'rgba(255,255,255,0.22)' : '#E2E8F0' }}; color: {{ $isCurrent ? '#ffffff' : '#475569' }};">
                            {{ $catCount }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        @if (session('success'))
            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; background-color: #E6F4F4; border: 1px solid #48A6A7; color: #005359; font-size: 14px; font-weight: 500;">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; background-color: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; font-size: 13px;">
                <p style="margin: 0 0 6px 0; font-weight: 700;">Terdapat kesalahan pada input:</p>
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Total Field Aktif</p>
                <p class="text-2xl font-bold text-[#006A71] mt-1">{{ $stats['total_fields'] }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Field Inti Sistem</p>
                <p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['core_fields'] }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Custom Field</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['custom_fields'] }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Field Diarsipkan</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['archived_fields'] }}</p>
            </div>
        </div>

        <!-- Manajemen Section -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px;">
                <div>
                    <h2 class="text-base font-bold text-gray-800" style="margin: 0;">Bagian / Section Formulir</h2>
                    <p class="text-xs text-gray-500" style="margin: 2px 0 0 0;">Kelompokkan field ke dalam section agar formulir rapi dan mudah diisi.</p>
                </div>
                <button type="button" onclick="openSectionModal()"
                    style="padding: 8px 14px; border-radius: 10px; border: 1px solid #006A71; background: #E6F4F4; color: #006A71; font-size: 12px; font-weight: 600; cursor: pointer;">
                    + Tambah Section
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach ($sections as $section)
                    <div style="padding: 12px 14px; border-radius: 12px; border: 1px solid #E2E8F0; background: #F8FAFC; display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                        <div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">
                                {{ $section->sort_order }}. {{ $section->title }}
                            </div>
                            <div style="font-size: 11px; color: #64748B; margin-top: 2px;">{{ $section->description ?: 'Tanpa deskripsi' }}</div>
                            <span style="display: inline-block; margin-top: 6px; padding: 1px 7px; font-size: 10px; font-weight: 700; border-radius: 9999px; background-color: {{ $section->is_active ? '#DCFCE7' : '#FEE2E2' }}; color: {{ $section->is_active ? '#166534' : '#991B1B' }};">
                                {{ $section->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <button type="button" onclick='openEditSectionModal(@json($section))'
                            style="padding: 4px 8px; border-radius: 7px; border: 1px solid #CBD5E1; background: #ffffff; font-size: 11px; font-weight: 600; cursor: pointer;">
                            Edit
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Daftar Field Formulir -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px;">
                <div>
                    <h2 class="text-lg font-bold text-gray-800" style="margin: 0;">Daftar Field Formulir {{ $activeCategoryMeta['label'] }}</h2>
                    <p class="text-xs text-gray-500" style="margin: 4px 0 0 0;">
                        Field inti wajib sistem tidak dapat dihapus atau dinonaktifkan agar proses operasional tetap aman.
                    </p>
                </div>
                <button type="button" onclick="openCreateFieldModal()"
                    style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px; border-radius: 10px; border: none; background-color: #006A71; color: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;"
                    onmouseover="this.style.backgroundColor='#005359';"
                    onmouseout="this.style.backgroundColor='#006A71';">
                    <span>+ Tambah Custom Field</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" style="min-width: 860px;">
                    <thead>
                        <tr style="background-color: #E6F4F4; color: #005359; font-size: 12px; text-transform: uppercase;">
                            <th style="padding: 12px 14px; border-top-left-radius: 10px;">Urutan</th>
                            <th style="padding: 12px 14px;">Label &amp; Key</th>
                            <th style="padding: 12px 14px;">Tipe Input</th>
                            <th style="padding: 12px 14px;">Section</th>
                            <th style="padding: 12px 14px;">Aturan &amp; Status</th>
                            <th style="padding: 12px 14px; border-top-right-radius: 10px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 13px;">
                        @foreach ($fields as $idx => $field)
                            <tr style="border-bottom: 1px solid #E5E7EB; background-color: {{ $field->is_active && $field->is_visible ? '#ffffff' : '#F8FAFC' }};">
                                <td style="padding: 12px 14px; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 8px; background: #F1F5F9; font-weight: 700; color: #334155;">
                                            {{ $field->sort_order }}
                                        </span>
                                        <form method="POST" action="{{ route('super-admin.form-builder.fields.reorder', ['category' => $activeSlug]) }}" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="field_id" value="{{ $field->id }}">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" {{ $idx === 0 ? 'disabled' : '' }}
                                                style="padding: 4px 6px; border-radius: 6px; border: 1px solid #CBD5E1; background: #ffffff; cursor: {{ $idx === 0 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === 0 ? '0.4' : '1' }};">▲</button>
                                        </form>
                                        <form method="POST" action="{{ route('super-admin.form-builder.fields.reorder', ['category' => $activeSlug]) }}" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="field_id" value="{{ $field->id }}">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" {{ $idx === $fields->count() - 1 ? 'disabled' : '' }}
                                                style="padding: 4px 6px; border-radius: 6px; border: 1px solid #CBD5E1; background: #ffffff; cursor: {{ $idx === $fields->count() - 1 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === $fields->count() - 1 ? '0.4' : '1' }};">▼</button>
                                        </form>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px;">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <span style="font-weight: 700; color: #1E293B;">{{ $field->label }}</span>
                                        @if ($field->is_core)
                                            <span style="padding: 1px 7px; font-size: 10px; font-weight: 700; border-radius: 9999px; background: #E2E8F0; color: #334155;">Inti</span>
                                        @else
                                            <span style="padding: 1px 7px; font-size: 10px; font-weight: 700; border-radius: 9999px; background: #DBEAFE; color: #1E40AF;">Custom</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 11px; color: #64748B;">Key: <code>{{ $field->field_key }}</code></div>
                                    @if (!empty($field->placeholder))
                                        <div style="font-size: 11px; color: #94A3B8;">Placeholder: {{ $field->placeholder }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;">
                                    <span style="padding: 2px 8px; font-size: 11px; font-weight: 600; border-radius: 8px; background: #F1F5F9; color: #334155;">
                                        {{ $supportedTypes[$field->field_type] ?? $field->field_type }}
                                    </span>
                                    @if (!empty($field->options))
                                        <div style="font-size: 11px; color: #64748B; margin-top: 4px;">
                                            Opsi: {{ implode(', ', $field->options) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px; font-size: 12px; color: #334155;">
                                    {{ $field->section?->title ?? 'Tanpa Section' }}
                                </td>
                                <td style="padding: 12px 14px;">
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                        <span style="padding: 2px 8px; font-size: 10px; font-weight: 700; border-radius: 9999px; background: {{ $field->is_required ? '#FEF3C7' : '#F1F5F9' }}; color: {{ $field->is_required ? '#92400E' : '#475569' }};">
                                            {{ $field->is_required ? 'Wajib' : 'Opsional' }}
                                        </span>
                                        <span style="padding: 2px 8px; font-size: 10px; font-weight: 700; border-radius: 9999px; background: {{ $field->is_active && $field->is_visible ? '#DCFCE7' : '#FEE2E2' }}; color: {{ $field->is_active && $field->is_visible ? '#166534' : '#991B1B' }};">
                                            {{ $field->is_active && $field->is_visible ? 'Tampil' : 'Disembunyikan' }}
                                        </span>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <button type="button" onclick='openEditFieldModal(@json($field))'
                                            style="padding: 5px 9px; border-radius: 8px; border: 1px solid #CBD5E1; background: #ffffff; color: #1E293B; font-size: 11px; font-weight: 600; cursor: pointer;">
                                            Edit
                                        </button>

                                        @if (!($field->is_core && $field->is_locked_required))
                                            <form method="POST" action="{{ route('super-admin.form-builder.fields.toggle', ['category' => $activeSlug, 'formField' => $field]) }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    style="padding: 5px 9px; border-radius: 8px; border: 1px solid {{ $field->is_active ? '#F59E0B' : '#10B981' }}; background: {{ $field->is_active ? '#FEF3C7' : '#D1FAE5' }}; color: {{ $field->is_active ? '#92400E' : '#065F46' }}; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                    {{ $field->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif

                                        @if (!$field->is_core)
                                            <form method="POST" action="{{ route('super-admin.form-builder.fields.archive', ['category' => $activeSlug, 'formField' => $field]) }}"
                                                onsubmit="return confirm('Arsipkan custom field {{ addslashes($field->label) }}? Nilai data lama tetap dipertahankan di database.');"
                                                style="margin: 0; display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    style="padding: 5px 9px; border-radius: 8px; border: 1px solid #EF4444; background: #FEE2E2; color: #991B1B; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                    Arsipkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Preview Formulir Publikasi -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                <div>
                    <h2 class="text-base font-bold text-gray-800" style="margin: 0;">Pratinjau Formulir {{ $activeCategoryMeta['label'] }} (Preview)</h2>
                    <p class="text-xs text-gray-500" style="margin: 2px 0 0 0;">Tampilan simulasi susunan field berdasarkan konfigurasi aktif saat ini (read-only).</p>
                </div>
                <span style="padding: 3px 10px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #E0F4F5; color: #006A71;">
                    Simulasi Form
                </span>
            </div>

            <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 14px; padding: 18px;" class="space-y-5">
                @foreach ($previewGroups as $group)
                    <div>
                        @if ($group['section'])
                            <div style="margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #E2E8F0;">
                                <h3 style="margin: 0; font-size: 14px; font-weight: 700; color: #006A71;">{{ $group['section']->title }}</h3>
                                @if ($group['section']->description)
                                    <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748B;">{{ $group['section']->description }}</p>
                                @endif
                            </div>
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($group['fields'] as $pField)
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px;">
                                        {{ $pField->label }}
                                        @if ($pField->is_required)
                                            <span style="color: #EF4444;">*</span>
                                        @else
                                            <span style="font-weight: 400; color: #64748B;">(Opsional)</span>
                                        @endif
                                    </label>
                                    @if ($pField->field_type === 'textarea')
                                        <textarea disabled rows="2" placeholder="{{ $pField->placeholder ?? '' }}"
                                            style="width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #ffffff; font-size: 12px;"></textarea>
                                    @elseif ($pField->field_type === 'select')
                                        <select disabled style="width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #ffffff; font-size: 12px;">
                                            <option>{{ $pField->placeholder ?: '-- Pilih ' . $pField->label . ' --' }}</option>
                                            @foreach (($pField->options ?? []) as $opt)
                                                <option>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    @elseif (in_array($pField->field_type, ['radio', 'checkbox'], true))
                                        <div style="display: flex; flex-wrap: wrap; gap: 10px; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #ffffff; font-size: 12px;">
                                            @foreach (($pField->options ?? []) as $opt)
                                                <label style="display: inline-flex; align-items: center; gap: 4px;">
                                                    <input type="{{ $pField->field_type }}" disabled>
                                                    <span>{{ $opt }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @else
                                        <input type="{{ $pField->field_type }}" disabled placeholder="{{ $pField->placeholder ?? '' }}"
                                            style="width: 100%; padding: 8px 10px; border: 1px solid #CBD5E1; border-radius: 8px; background: #ffffff; font-size: 12px;">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Arsip Custom Field (Soft Deleted) -->
        @if ($archivedFields->isNotEmpty())
            <div class="bg-white rounded-2xl shadow p-6 mt-6 border border-gray-100">
                <h2 class="text-base font-bold text-gray-800 mb-2">Arsip Custom Field</h2>
                <p class="text-xs text-gray-500 mb-4">Field yang diarsipkan tidak muncul di formulir baru, namun nilai lama yang pernah tersimpan tetap aman di database.</p>
                <div class="space-y-2">
                    @foreach ($archivedFields as $arch)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-radius: 10px; background: #F8FAFC; border: 1px solid #E2E8F0;">
                            <div>
                                <span style="font-size: 13px; font-weight: 600; color: #334155;">{{ $arch->label }}</span>
                                <span style="margin-left: 8px; font-size: 11px; color: #64748B;">({{ $arch->field_key }} — {{ $arch->field_type }})</span>
                            </div>
                            <form method="POST" action="{{ route('super-admin.form-builder.fields.restore', ['category' => $activeSlug, 'id' => $arch->id]) }}" style="margin: 0;">
                                @csrf
                                <button type="submit"
                                    style="padding: 5px 10px; border-radius: 8px; border: 1px solid #006A71; background: #E6F4F4; color: #006A71; font-size: 11px; font-weight: 600; cursor: pointer;">
                                    Pulihkan
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </main>

    <!-- Modal Tambah / Edit Field -->
    <div id="fieldModal" style="display: none; position: fixed; inset: 0; z-index: 60; background: rgba(15, 23, 42, 0.5); align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);">
            <div style="padding: 18px 22px; border-bottom: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between;">
                <h3 id="fieldModalTitle" style="margin: 0; font-size: 17px; font-weight: 700; color: #006A71;">Tambah Custom Field</h3>
                <button type="button" onclick="closeFieldModal()" style="background: transparent; border: none; font-size: 20px; color: #64748B; cursor: pointer;">&times;</button>
            </div>

            <form id="fieldForm" method="POST" action="{{ route('super-admin.form-builder.publikasi.fields.store') }}" style="padding: 20px 22px;">
                @csrf
                <input type="hidden" name="_method" id="fieldFormMethod" value="POST">

                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Label Field <span style="color: #EF4444;">*</span></label>
                    <input type="text" name="label" id="fLabel" required maxlength="120" placeholder="Contoh: Indeks Jurnal (SINTA / Scopus)"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                </div>

                <div id="fKeyWrapper" style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Field Key (Opsional, snake_case)</label>
                    <input type="text" name="field_key" id="fKey" maxlength="60" placeholder="Contoh: indeks_jurnal (kosongkan agar dibuat otomatis)"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Tipe Input <span style="color: #EF4444;">*</span></label>
                        <select name="field_type" id="fType" onchange="toggleOptionsBox()"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px; background: #ffffff;">
                            @foreach ($supportedTypes as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Section</label>
                        <select name="form_section_id" id="fSection"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px; background: #ffffff;">
                            <option value="">-- Tanpa Section --</option>
                            @foreach ($sections as $sec)
                                <option value="{{ $sec->id }}">{{ $sec->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="fOptionsBox" style="display: none; margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Opsi Pilihan (pisahkan dengan baris baru atau koma) <span style="color: #EF4444;">*</span></label>
                    <textarea name="options_text" id="fOptions" rows="3" placeholder="Scopus Q1&#10;Scopus Q2&#10;SINTA 1&#10;SINTA 2"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Placeholder</label>
                        <input type="text" name="placeholder" id="fPlaceholder" maxlength="255" placeholder="Teks petunjuk di dalam input"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Urutan</label>
                        <input type="number" name="sort_order" id="fSortOrder" min="0" max="999" value="{{ ($fields->max('sort_order') ?? 0) + 1 }}"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                    </div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Teks Bantuan (Opsional)</label>
                    <input type="text" name="help_text" id="fHelpText" maxlength="255" placeholder="Keterangan singkat di bawah field"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 18px; padding: 10px 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                        <input type="hidden" name="is_required" value="0">
                        <input type="checkbox" name="is_required" id="fRequired" value="1">
                        <span>Wajib Diisi</span>
                    </label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                        <input type="hidden" name="is_visible" value="0">
                        <input type="checkbox" name="is_visible" id="fVisible" value="1" checked>
                        <span>Tampilkan di Form</span>
                    </label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="fActive" value="1" checked>
                        <span>Aktif</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 12px; border-top: 1px solid #E2E8F0;">
                    <button type="button" onclick="closeFieldModal()"
                        style="padding: 9px 16px; border-radius: 10px; border: 1px solid #CBD5E1; background: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;">Batal</button>
                    <button type="submit"
                        style="padding: 9px 18px; border-radius: 10px; border: none; background: #006A71; color: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;">Simpan Field</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah / Edit Section -->
    <div id="sectionModal" style="display: none; position: fixed; inset: 0; z-index: 60; background: rgba(15, 23, 42, 0.5); align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 460px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);">
            <div style="padding: 16px 20px; border-bottom: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between;">
                <h3 id="sectionModalTitle" style="margin: 0; font-size: 16px; font-weight: 700; color: #006A71;">Tambah Section</h3>
                <button type="button" onclick="closeSectionModal()" style="background: transparent; border: none; font-size: 20px; color: #64748B; cursor: pointer;">&times;</button>
            </div>
            <form id="sectionForm" method="POST" action="{{ route('super-admin.form-builder.publikasi.sections.store') }}" style="padding: 18px 20px;">
                @csrf
                <input type="hidden" name="_method" id="sectionFormMethod" value="POST">
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Judul Section *</label>
                    <input type="text" name="title" id="sTitle" required maxlength="120"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px;">Deskripsi</label>
                    <input type="text" name="description" id="sDesc" maxlength="255"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #334155;">Urutan</label>
                        <input type="number" name="sort_order" id="sOrder" min="0" max="999" value="{{ ($sections->max('sort_order') ?? 0) + 1 }}"
                            style="width: 90px; padding: 7px 10px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 13px;">
                    </div>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer; margin-top: 16px;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="sActive" value="1" checked>
                        <span>Aktif</span>
                    </label>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeSectionModal()"
                        style="padding: 8px 14px; border-radius: 10px; border: 1px solid #CBD5E1; background: #ffffff; font-size: 13px; cursor: pointer;">Batal</button>
                    <button type="submit"
                        style="padding: 8px 16px; border-radius: 10px; border: none; background: #006A71; color: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const optionTypes = @json($optionBasedTypes);
        const activeCategoryLabel = @json($activeCategoryMeta['label']);
        const storeFieldUrl = "{{ route('super-admin.form-builder.fields.store', ['category' => $activeSlug]) }}";
        const updateFieldBaseUrl = "{{ url('/super-admin/form-builder/' . $activeSlug . '/fields') }}";
        const storeSectionUrl = "{{ route('super-admin.form-builder.sections.store', ['category' => $activeSlug]) }}";
        const updateSectionBaseUrl = "{{ url('/super-admin/form-builder/' . $activeSlug . '/sections') }}";

        function toggleOptionsBox() {
            const t = document.getElementById('fType').value;
            document.getElementById('fOptionsBox').style.display = optionTypes.includes(t) ? 'block' : 'none';
        }

        function openCreateFieldModal() {
            document.getElementById('fieldModalTitle').textContent = 'Tambah Custom Field ' + activeCategoryLabel;
            document.getElementById('fieldForm').action = storeFieldUrl;
            document.getElementById('fieldFormMethod').value = 'POST';
            document.getElementById('fKeyWrapper').style.display = 'block';
            document.getElementById('fLabel').value = '';
            document.getElementById('fKey').value = '';
            document.getElementById('fType').value = 'text';
            document.getElementById('fType').disabled = false;
            document.getElementById('fSection').value = '';
            document.getElementById('fOptions').value = '';
            document.getElementById('fPlaceholder').value = '';
            document.getElementById('fHelpText').value = '';
            document.getElementById('fSortOrder').value = {{ ($fields->max('sort_order') ?? 0) + 1 }};
            document.getElementById('fRequired').checked = false;
            document.getElementById('fVisible').checked = true;
            document.getElementById('fActive').checked = true;
            toggleOptionsBox();
            document.getElementById('fieldModal').style.display = 'flex';
        }

        function openEditFieldModal(field) {
            document.getElementById('fieldModalTitle').textContent = field.is_core ? 'Edit Field Inti: ' + field.label : 'Edit Custom Field: ' + field.label;
            document.getElementById('fieldForm').action = updateFieldBaseUrl + '/' + field.id;
            document.getElementById('fieldFormMethod').value = 'PUT';
            document.getElementById('fKeyWrapper').style.display = 'none';
            document.getElementById('fLabel').value = field.label || '';
            document.getElementById('fType').value = field.field_type || 'text';
            document.getElementById('fSection').value = field.form_section_id ? String(field.form_section_id) : '';
            document.getElementById('fOptions').value = Array.isArray(field.options) ? field.options.join('\n') : '';
            document.getElementById('fPlaceholder').value = field.placeholder || '';
            document.getElementById('fHelpText').value = field.help_text || '';
            document.getElementById('fSortOrder').value = field.sort_order ?? 1;
            document.getElementById('fRequired').checked = Boolean(field.is_required);
            document.getElementById('fVisible').checked = Boolean(field.is_visible);
            document.getElementById('fActive').checked = Boolean(field.is_active);
            toggleOptionsBox();
            document.getElementById('fieldModal').style.display = 'flex';
        }

        function closeFieldModal() {
            document.getElementById('fieldModal').style.display = 'none';
        }

        function openSectionModal() {
            document.getElementById('sectionModalTitle').textContent = 'Tambah Section';
            document.getElementById('sectionForm').action = storeSectionUrl;
            document.getElementById('sectionFormMethod').value = 'POST';
            document.getElementById('sTitle').value = '';
            document.getElementById('sDesc').value = '';
            document.getElementById('sOrder').value = {{ ($sections->max('sort_order') ?? 0) + 1 }};
            document.getElementById('sActive').checked = true;
            document.getElementById('sectionModal').style.display = 'flex';
        }

        function openEditSectionModal(sec) {
            document.getElementById('sectionModalTitle').textContent = 'Edit Section';
            document.getElementById('sectionForm').action = updateSectionBaseUrl + '/' + sec.id;
            document.getElementById('sectionFormMethod').value = 'PUT';
            document.getElementById('sTitle').value = sec.title || '';
            document.getElementById('sDesc').value = sec.description || '';
            document.getElementById('sOrder').value = sec.sort_order ?? 1;
            document.getElementById('sActive').checked = Boolean(sec.is_active);
            document.getElementById('sectionModal').style.display = 'flex';
        }

        function closeSectionModal() {
            document.getElementById('sectionModal').style.display = 'none';
        }
    </script>

</body>
</html>
