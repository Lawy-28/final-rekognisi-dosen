<x-header></x-header>
<x-super-admin-theme />

<style>
    .sa-cat-grid-page .sa-panel {
        background-color: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .sa-cat-grid-page .sa-panel-header {
        padding: 16px 22px;
        border-bottom: 1px solid #F1F5F9;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .sa-cat-grid-page .sa-section-head {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .sa-cat-grid-page .sa-section-num {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background-color: #E6F4F4;
        color: #144D46;
        font-size: 12px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .sa-cat-grid-page .sa-panel-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: #0F172A;
    }
    .sa-cat-grid-page .sa-panel-desc {
        margin: 2px 0 0 0;
        font-size: 12.5px;
        color: #64748B;
    }
    .sa-cat-grid-page .sa-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 16px;
        border-radius: 10px;
        border: none;
        background-color: #144D46;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .sa-cat-grid-page .sa-btn-primary:hover {
        background-color: #0F3B36;
    }
    .sa-cat-grid-page .sa-act-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 6px 11px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid #CBD5E1;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sa-cat-grid-page .sa-act-btn:hover {
        background: #F8FAFC;
        border-color: #94A3B8;
    }
    .sa-cat-grid-page .sa-act-teal {
        background: #E6F4F4;
        border-color: #99D5CE;
        color: #144D46;
    }
    .sa-cat-grid-page .sa-act-teal:hover {
        background: #D1ECEA;
    }
    .sa-cat-grid-page .sa-act-amber {
        background: #FFFBEB;
        border-color: #FDE68A;
        color: #92400E;
    }
    .sa-cat-grid-page .sa-act-emerald {
        background: #ECFDF5;
        border-color: #A7F3D0;
        color: #065F46;
    }
    .sa-cat-grid-page .sa-order-btn {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        border: 1px solid #CBD5E1;
        background: #ffffff;
        color: #475569;
        font-size: 10px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .sa-cat-grid-page .sa-order-btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }
    .sa-cat-grid-page .sa-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: none;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(2px);
        padding: 16px;
    }
    .sa-cat-grid-page .sa-modal-card {
        width: 100%;
        max-width: 560px;
        max-height: 90vh;
        overflow-y: auto;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.22);
    }
    .sa-cat-grid-page .sa-modal-header {
        padding: 16px 22px;
        border-bottom: 1px solid #E2E8F0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .sa-cat-grid-page .sa-modal-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #0F172A;
    }
    .sa-cat-grid-page .sa-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        background: #F1F5F9;
        color: #475569;
        font-size: 20px;
        cursor: pointer;
    }
    .sa-cat-grid-page .sa-field-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
    }
    .sa-cat-grid-page .sa-input {
        width: 100%;
        padding: 9px 11px;
        border: 1px solid #CBD5E1;
        border-radius: 9px;
        font-size: 13px;
        color: #0F172A;
        background: #ffffff;
        outline: none;
    }
    .sa-cat-grid-page .sa-input:focus {
        border-color: #144D46;
        box-shadow: 0 0 0 3px rgba(20, 77, 70, 0.12);
    }
    .sa-icon-option {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 10px;
        border-radius: 9px;
        border: 1px solid #E2E8F0;
        background: #F8FAFC;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .sa-icon-option.is-selected {
        background: #E6F4F4;
        border-color: #144D46;
        color: #144D46;
    }
</style>

<body class="bg-gray-100 sa-cat-grid-page" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">
    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'" class="transition-all duration-300 p-6 md:p-8 bg-gray-100 min-h-screen">
        <div class="max-w-7xl mx-auto space-y-6">
            <x-navbar
                title="Jenis Rekognisi Dinamis"
                description="Buat, atur metadata, urutan, dan arsip jenis rekognisi tambahan tanpa mengubah 10 kategori bawaan." />

            <x-super-admin-feedback />

            <!-- 1. Daftar Jenis Rekognisi Dinamis Aktif -->
            <section class="sa-panel" aria-label="Daftar Jenis Rekognisi Dinamis Aktif">
                <div class="sa-panel-header">
                    <div class="sa-section-head">
                        <span class="sa-section-num">01</span>
                        <div>
                            <h2 class="sa-panel-title">Jenis Rekognisi Dinamis Aktif ({{ $activeDynamicCategories->count() }})</h2>
                            <p class="sa-panel-desc">Seluruh section dan field ditentukan sepenuhnya oleh Super Admin tanpa field inti paksaan.</p>
                        </div>
                    </div>
                    <button type="button" id="btnOpenCreateCategoryModal" onclick="openCreateCategoryModal()" class="sa-btn-primary">
                        <span>+ Tambah Jenis Rekognisi</span>
                    </button>
                </div>

                @if ($activeDynamicCategories->isEmpty())
                    <div style="padding: 36px 24px; text-align: center; color: #64748B; font-size: 13.5px;">
                        Belum ada jenis rekognisi dinamis. Klik <strong>+ Tambah Jenis Rekognisi</strong> untuk membuat kategori baru.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                            <thead>
                                <tr style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0; text-align: left; color: #475569; font-size: 11.5px; text-transform: uppercase;">
                                    <th style="padding: 11px 16px;">Urutan</th>
                                    <th style="padding: 11px 16px;">Jenis Rekognisi</th>
                                    <th style="padding: 11px 16px;">Struktur Form</th>
                                    <th style="padding: 11px 16px;">Visibilitas</th>
                                    <th style="padding: 11px 16px; text-align: right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activeDynamicCategories as $idx => $cat)
                                    <tr style="border-bottom: 1px solid #F1F5F9;">
                                        <td style="padding: 13px 16px; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 5px;">
                                                <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 26px; padding: 0 6px; border-radius: 6px; background: #F1F5F9; font-weight: 700; color: #334155;">{{ $cat->sort_order }}</span>
                                                <form method="POST" action="{{ route('super-admin.form-builder.categories.reorder') }}" style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="category_id" value="{{ $cat->id }}">
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" {{ $idx === 0 ? 'disabled' : '' }} class="sa-order-btn" title="Naikkan urutan">▲</button>
                                                </form>
                                                <form method="POST" action="{{ route('super-admin.form-builder.categories.reorder') }}" style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="category_id" value="{{ $cat->id }}">
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" {{ $idx === $activeDynamicCategories->count() - 1 ? 'disabled' : '' }} class="sa-order-btn" title="Turunkan urutan">▼</button>
                                                </form>
                                            </div>
                                        </td>
                                        <td style="padding: 13px 16px;">
                                            <div style="display: flex; align-items: center; gap: 11px;">
                                                <div style="width: 36px; height: 36px; border-radius: 10px; background: #E6F4F4; color: {{ $cat->accent_color ?: '#006A71' }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                    <x-sidebar-icon :name="$cat->icon ?: 'document-badge'" />
                                                </div>
                                                <div>
                                                    <div style="font-weight: 700; color: #0F172A;">{{ $cat->name }}</div>
                                                    <div style="font-size: 11.5px; color: #64748B;">
                                                        Slug: <code style="color: #144D46;">{{ $cat->slug }}</code> &middot; Skema v{{ $cat->schema_version }}
                                                    </div>
                                                    @if ($cat->description)
                                                        <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">{{ $cat->description }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td style="padding: 13px 16px; white-space: nowrap; color: #334155;">
                                            <strong>{{ $cat->sections_count }}</strong> section &middot; <strong>{{ $cat->fields_count }}</strong> field
                                        </td>
                                        <td style="padding: 13px 16px; white-space: nowrap;">
                                            <span style="display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; background: {{ $cat->show_in_dropdown ? '#ECFDF5' : '#F1F5F9' }}; color: {{ $cat->show_in_dropdown ? '#065F46' : '#475569' }};">
                                                {{ $cat->show_in_dropdown ? 'Tampil di Dropdown' : 'Tersembunyi di Dropdown' }}
                                            </span>
                                        </td>
                                        <td style="padding: 13px 16px; text-align: right; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                <a href="{{ route('super-admin.form-builder.category', ['category' => $cat->slug]) }}" class="sa-act-btn sa-act-teal">
                                                    Kelola Form
                                                </a>
                                                <button type="button" onclick='openEditCategoryModal(@json($cat))' class="sa-act-btn">
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('super-admin.form-builder.categories.archive', ['formDefinition' => $cat]) }}"
                                                    data-sa-confirm="Arsipkan jenis rekognisi {{ $cat->name }}? Kategori tidak akan menerima pengajuan baru, tetapi seluruh konfigurasi dan data historis tetap tersimpan aman."
                                                    data-sa-confirm-title="Arsipkan Jenis Rekognisi"
                                                    data-sa-confirm-variant="warning"
                                                    data-sa-confirm-ok="Ya, Arsipkan"
                                                    style="margin: 0; display: inline;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="sa-act-btn sa-act-amber">
                                                        Arsipkan
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <!-- 2. Arsip Jenis Rekognisi Dinamis -->
            @if ($archivedDynamicCategories->isNotEmpty())
                <section class="sa-panel" style="border-color: #FDE68A;" aria-label="Arsip Jenis Rekognisi Dinamis">
                    <div class="sa-panel-header" style="background: #FFFBEB; border-bottom-color: #FDE68A;">
                        <div class="sa-section-head">
                            <span class="sa-section-num" style="background: #D97706; color: #ffffff;">02</span>
                            <div>
                                <h2 class="sa-panel-title" style="color: #92400E;">Arsip Jenis Rekognisi ({{ $archivedDynamicCategories->count() }})</h2>
                                <p class="sa-panel-desc" style="color: #78350F;">Kategori yang diarsipkan tidak dapat menerima pengajuan baru namun seluruh konfigurasi dan riwayatnya tetap utuh dan dapat diaktifkan kembali.</p>
                            </div>
                        </div>
                    </div>
                    <div style="padding: 16px 22px;" class="space-y-3">
                        @foreach ($archivedDynamicCategories as $arch)
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 15px; border-radius: 11px; background: #F8FAFC; border: 1px solid #E2E8F0;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 34px; height: 34px; border-radius: 9px; background: #FEF3C7; color: #92400E; display: inline-flex; align-items: center; justify-content: center;">
                                        <x-sidebar-icon :name="$arch->icon ?: 'document-badge'" />
                                    </div>
                                    <div>
                                        <div style="font-size: 13.5px; font-weight: 700; color: #0F172A;">{{ $arch->name }}</div>
                                        <div style="font-size: 11.5px; color: #64748B;">
                                            Slug: <code>{{ $arch->slug }}</code> &middot; {{ $arch->sections_count }} section, {{ $arch->fields_count }} field &middot; Diarsipkan {{ $arch->archived_at?->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <a href="{{ route('super-admin.form-builder.category', ['category' => $arch->slug]) }}" class="sa-act-btn">
                                        Lihat Form
                                    </a>
                                    <form method="POST" action="{{ route('super-admin.form-builder.categories.reactivate', ['formDefinition' => $arch]) }}" style="margin: 0; display: inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="sa-act-btn sa-act-emerald">
                                            Aktifkan Kembali
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- 3. Ringkasan 10 Kategori Bawaan Sistem -->
            <section class="sa-panel" aria-label="10 Kategori Rekognisi Bawaan">
                <div class="sa-panel-header">
                    <div class="sa-section-head">
                        <span class="sa-section-num">{{ $archivedDynamicCategories->isNotEmpty() ? '03' : '02' }}</span>
                        <div>
                            <h2 class="sa-panel-title">10 Kategori Rekognisi Bawaan (Dilindungi)</h2>
                            <p class="sa-panel-desc">Kategori bawaan sistem tetap berjalan pada modul aslinya dan tidak dapat diarsipkan atau diubah melalui pengelola kategori dinamis.</p>
                        </div>
                    </div>
                </div>
                <div style="padding: 16px 22px;">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        @foreach ($systemCategories as $sysSlug => $sysMeta)
                            <a href="{{ $sysSlug === 'publikasi' ? route('super-admin.form-builder.publikasi') : route('super-admin.form-builder.category', ['category' => $sysSlug]) }}"
                                style="display: block; padding: 12px 14px; border-radius: 10px; border: 1px solid #E2E8F0; background: #F8FAFC; text-decoration: none; transition: border-color 0.15s ease;">
                                <div style="font-size: 13px; font-weight: 700; color: #0F172A;">{{ $sysMeta['label'] }}</div>
                                <div style="font-size: 11px; color: #64748B; margin-top: 3px;">Bawaan Sistem</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Modal Tambah / Edit Jenis Rekognisi Dinamis -->
    <div id="categoryModal" class="sa-modal-backdrop" onclick="if (event.target === this) closeCategoryModal();">
        <div class="sa-modal-card">
            <div class="sa-modal-header">
                <h3 id="categoryModalTitle">Tambah Jenis Rekognisi</h3>
                <button type="button" onclick="closeCategoryModal()" class="sa-modal-close" aria-label="Tutup modal">&times;</button>
            </div>
            <form id="categoryForm" method="POST" action="{{ route('super-admin.form-builder.categories.store') }}" style="padding: 20px 22px;">
                @csrf
                <input type="hidden" name="_method" id="categoryFormMethod" value="POST">

                <div style="margin-bottom: 12px;">
                    <label for="catName" class="sa-field-label">Nama Jenis Rekognisi <span style="color: #DC2626;">*</span></label>
                    <input type="text" name="name" id="catName" required maxlength="120"
                        placeholder="Contoh: Reviewer Jurnal Internasional" class="sa-input">
                </div>

                <div id="catSlugWrapper" style="margin-bottom: 12px;">
                    <label for="catSlug" class="sa-field-label">Slug Kategori (Opsional)</label>
                    <input type="text" name="slug" id="catSlug" maxlength="60"
                        placeholder="Contoh: reviewer-jurnal (kosongkan agar dibuat otomatis)" class="sa-input">
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="catDesc" class="sa-field-label">Deskripsi Singkat</label>
                    <input type="text" name="description" id="catDesc" maxlength="255"
                        placeholder="Contoh: Tambah data rekognisi sebagai reviewer jurnal ilmiah" class="sa-input">
                </div>

                <div style="margin-bottom: 12px;">
                    <label class="sa-field-label">Pilih Ikon <span style="color: #DC2626;">*</span></label>
                    <input type="hidden" name="icon" id="catIconInput" value="document-badge">
                    <div id="catIconPicker" style="display: flex; flex-wrap: wrap; gap: 7px;">
                        @foreach ($availableIcons as $iconKey => $iconLabel)
                            <button type="button" data-icon-key="{{ $iconKey }}" onclick="selectCategoryIcon('{{ $iconKey }}')"
                                class="sa-icon-option {{ $iconKey === 'document-badge' ? 'is-selected' : '' }}">
                                <span style="width: 16px; height: 16px; display: inline-flex; align-items: center; justify-content: center;">
                                    <x-sidebar-icon :name="$iconKey" />
                                </span>
                                <span>{{ $iconLabel }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <label for="catColor" class="sa-field-label">Warna Aksen</label>
                        <input type="color" name="accent_color" id="catColor" value="#006A71"
                            style="width: 100%; height: 38px; padding: 3px; border: 1px solid #CBD5E1; border-radius: 9px; background: #ffffff; cursor: pointer;">
                    </div>
                    <div>
                        <label for="catSortOrder" class="sa-field-label">Urutan Tampil (min 11)</label>
                        <input type="number" name="sort_order" id="catSortOrder" min="11" max="999" value="{{ $nextSortOrder }}" class="sa-input">
                    </div>
                </div>

                <div style="margin-bottom: 18px; padding: 11px 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="hidden" name="show_in_dropdown" value="0">
                        <input type="checkbox" name="show_in_dropdown" id="catShowDropdown" value="1" checked style="accent-color: #144D46; width: 16px; height: 16px;">
                        <span style="font-size: 12.5px; font-weight: 600; color: #334155;">Tampilkan pada dropdown + Rekognisi Dosen</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #E2E8F0;">
                    <button type="button" onclick="closeCategoryModal()" class="sa-act-btn" style="padding: 9px 16px;">Batal</button>
                    <button type="submit" class="sa-btn-primary">Simpan Jenis Rekognisi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const storeCategoryUrl = "{{ route('super-admin.form-builder.categories.store') }}";
        const updateCategoryBaseUrl = "{{ url('/super-admin/form-builder/categories') }}";
        const defaultNextOrder = {{ $nextSortOrder }};

        function selectCategoryIcon(iconKey) {
            document.getElementById('catIconInput').value = iconKey;
            document.querySelectorAll('#catIconPicker .sa-icon-option').forEach(btn => {
                btn.classList.toggle('is-selected', btn.getAttribute('data-icon-key') === iconKey);
            });
        }

        function openCreateCategoryModal() {
            document.getElementById('categoryModalTitle').textContent = 'Tambah Jenis Rekognisi';
            document.getElementById('categoryForm').action = storeCategoryUrl;
            document.getElementById('categoryFormMethod').value = 'POST';
            document.getElementById('catSlugWrapper').style.display = 'block';
            document.getElementById('catName').value = '';
            document.getElementById('catSlug').value = '';
            document.getElementById('catDesc').value = '';
            document.getElementById('catColor').value = '#006A71';
            document.getElementById('catSortOrder').value = defaultNextOrder;
            document.getElementById('catShowDropdown').checked = true;
            selectCategoryIcon('document-badge');
            document.getElementById('categoryModal').style.display = 'flex';
        }

        function openEditCategoryModal(cat) {
            document.getElementById('categoryModalTitle').textContent = 'Edit Jenis Rekognisi: ' + cat.name;
            document.getElementById('categoryForm').action = updateCategoryBaseUrl + '/' + cat.id;
            document.getElementById('categoryFormMethod').value = 'PUT';
            document.getElementById('catSlugWrapper').style.display = 'none';
            document.getElementById('catName').value = cat.name || '';
            document.getElementById('catDesc').value = cat.description || '';
            document.getElementById('catColor').value = cat.accent_color || '#006A71';
            document.getElementById('catSortOrder').value = cat.sort_order ?? defaultNextOrder;
            document.getElementById('catShowDropdown').checked = Boolean(cat.show_in_dropdown);
            selectCategoryIcon(cat.icon || 'document-badge');
            document.getElementById('categoryModal').style.display = 'flex';
        }

        function closeCategoryModal() {
            document.getElementById('categoryModal').style.display = 'none';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeCategoryModal();
            }
        });
    </script>
</body>
</html>
