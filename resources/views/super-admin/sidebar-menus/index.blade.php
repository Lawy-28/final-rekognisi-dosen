<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Manajemen Sidebar" description="Atur menu utama, submenu, ikon, urutan, dan visibilitas navigasi website secara dinamis" />

        <!-- Flash Notifications -->
        @if (session('success'))
            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; background-color: #E6F4F4; border: 1px solid #48A6A7; color: #005359; font-size: 14px; font-weight: 500; display: flex; align-items: center; justify-content: space-between;">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; background-color: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; font-size: 14px; font-weight: 500;">
                {{ session('error') }}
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
                <p class="text-xs font-semibold text-gray-500 uppercase">Menu Utama</p>
                <p class="text-2xl font-bold text-[#006A71] mt-1">{{ $stats['total_parents'] }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Total Submenu</p>
                <p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['total_submenus'] }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Menu Aktif</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['total_active'] }}</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Menu Disembunyikan</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['total_hidden'] }}</p>
            </div>
        </div>

        <!-- Toolbar & Tabel Daftar Menu -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px;">
                <div>
                    <h2 class="text-lg font-bold text-gray-800" style="margin: 0;">Daftar Menu Sidebar Operasional</h2>
                    <p class="text-xs text-gray-500" style="margin: 4px 0 0 0;">
                        Menu sistem bawaan dilindungi dari penghapusan, namun tetap dapat diubah label, ikon, urutan, atau disembunyikan.
                    </p>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" onclick="openCreateModal(null)"
                        style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px; border-radius: 10px; background-color: #006A71; color: #ffffff; font-size: 13px; font-weight: 600; border: none; cursor: pointer;"
                        onmouseover="this.style.backgroundColor='#005359';"
                        onmouseout="this.style.backgroundColor='#006A71';">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Menu</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" style="min-width: 820px;">
                    <thead>
                        <tr style="background-color: #E6F4F4; color: #005359; font-size: 12px; text-transform: uppercase;">
                            <th style="padding: 12px 14px; border-top-left-radius: 10px;">Urutan</th>
                            <th style="padding: 12px 14px;">Menu &amp; Ikon</th>
                            <th style="padding: 12px 14px;">Tujuan Route / URL</th>
                            <th style="padding: 12px 14px;">Target Role</th>
                            <th style="padding: 12px 14px;">Status</th>
                            <th style="padding: 12px 14px; border-top-right-radius: 10px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 13px;">
                        @forelse ($parentMenus as $index => $menu)
                            <!-- Baris Menu Utama -->
                            <tr style="border-bottom: 1px solid #E5E7EB; background-color: {{ $menu->is_active ? '#ffffff' : '#F8FAFC' }};">
                                <td style="padding: 12px 14px; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 8px; background-color: #F1F5F9; font-weight: 700; color: #334155;">
                                            {{ $menu->sort_order }}
                                        </span>
                                        <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" title="Geser ke atas" {{ $index === 0 ? 'disabled' : '' }}
                                                style="padding: 4px 6px; border-radius: 6px; border: 1px solid #CBD5E1; background: #ffffff; cursor: {{ $index === 0 ? 'not-allowed' : 'pointer' }}; opacity: {{ $index === 0 ? '0.4' : '1' }};">
                                                ▲
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" title="Geser ke bawah" {{ $index === $parentMenus->count() - 1 ? 'disabled' : '' }}
                                                style="padding: 4px 6px; border-radius: 6px; border: 1px solid #CBD5E1; background: #ffffff; cursor: {{ $index === $parentMenus->count() - 1 ? 'not-allowed' : 'pointer' }}; opacity: {{ $index === $parentMenus->count() - 1 ? '0.4' : '1' }};">
                                                ▼
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 34px; height: 34px; border-radius: 8px; background-color: #E6F4F4; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                            <x-sidebar-icon :name="$menu->icon" class="w-4 h-4 text-[#006A71]" />
                                        </div>
                                        <div>
                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span style="font-weight: 700; color: #1E293B;">{{ $menu->label }}</span>
                                                @if ($menu->is_system)
                                                    <span style="padding: 1px 7px; font-size: 10px; font-weight: 700; border-radius: 9999px; background-color: #E2E8F0; color: #334155;">
                                                        Sistem
                                                    </span>
                                                @else
                                                    <span style="padding: 1px 7px; font-size: 10px; font-weight: 700; border-radius: 9999px; background-color: #DBEAFE; color: #1E40AF;">
                                                        Kustom
                                                    </span>
                                                @endif
                                                @if ($menu->children->isNotEmpty())
                                                    <span style="padding: 1px 7px; font-size: 10px; font-weight: 600; border-radius: 9999px; background-color: #FEF3C7; color: #92400E;">
                                                        {{ $menu->children->count() }} Submenu
                                                    </span>
                                                @endif
                                            </div>
                                            <span style="font-size: 11px; color: #64748B;">Ikon: {{ $availableIcons[$menu->icon] ?? $menu->icon }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if ($menu->route_name)
                                        <div style="font-weight: 600; color: #0F172A;">{{ $menu->route_name }}</div>
                                        <div style="font-size: 11px; color: #64748B;">{{ $menu->url }}</div>
                                    @else
                                        <span style="font-size: 12px; color: #64748B; font-style: italic;">Grup Submenu (tanpa route langsung)</span>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if (empty($menu->roles))
                                        <span style="padding: 2px 8px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #F1F5F9; color: #475569;">
                                            Semua Role
                                        </span>
                                    @else
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                            @foreach ($menu->roles as $roleKey)
                                                <span style="padding: 2px 8px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #E0F4F5; color: #006A71;">
                                                    {{ $availableRoles[$roleKey] ?? $roleKey }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if ($menu->is_active)
                                        <span style="padding: 3px 10px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #DCFCE7; color: #166534;">
                                            Aktif
                                        </span>
                                    @else
                                        <span style="padding: 3px 10px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #FEE2E2; color: #991B1B;">
                                            Disembunyikan
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <button type="button" onclick="openCreateModal({{ $menu->id }})"
                                            title="Tambah Submenu"
                                            style="padding: 5px 9px; border-radius: 8px; border: 1px solid #48A6A7; background: #E6F4F4; color: #006A71; font-size: 11px; font-weight: 600; cursor: pointer;">
                                            + Submenu
                                        </button>

                                        <button type="button"
                                            onclick='openEditModal(@json($menu))'
                                            style="padding: 5px 9px; border-radius: 8px; border: 1px solid #CBD5E1; background: #ffffff; color: #1E293B; font-size: 11px; font-weight: 600; cursor: pointer;">
                                            Edit
                                        </button>

                                        <form method="POST" action="{{ route('super-admin.sidebar-menus.toggle', $menu) }}" style="margin: 0; display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                style="padding: 5px 9px; border-radius: 8px; border: 1px solid {{ $menu->is_active ? '#F59E0B' : '#10B981' }}; background: {{ $menu->is_active ? '#FEF3C7' : '#D1FAE5' }}; color: {{ $menu->is_active ? '#92400E' : '#065F46' }}; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                {{ $menu->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                            </button>
                                        </form>

                                        @if (!$menu->is_system)
                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.destroy', $menu) }}"
                                                onsubmit="return confirm('Hapus menu {{ addslashes($menu->label) }} beserta seluruh submenunya?');"
                                                style="margin: 0; display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    style="padding: 5px 9px; border-radius: 8px; border: 1px solid #EF4444; background: #FEE2E2; color: #991B1B; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            <!-- Baris Submenu (jika ada) -->
                            @foreach ($menu->children as $childIdx => $child)
                                <tr style="border-bottom: 1px solid #F1F5F9; background-color: {{ $child->is_active ? '#F8FAFC' : '#F1F5F9' }};">
                                    <td style="padding: 10px 14px 10px 28px; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <span style="color: #94A3B8;">↳</span>
                                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; background-color: #E2E8F0; font-size: 11px; font-weight: 700; color: #334155;">
                                                {{ $child->sort_order }}
                                            </span>
                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="menu_id" value="{{ $child->id }}">
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" {{ $childIdx === 0 ? 'disabled' : '' }}
                                                    style="padding: 2px 5px; font-size: 10px; border-radius: 5px; border: 1px solid #CBD5E1; background: #ffffff; cursor: {{ $childIdx === 0 ? 'not-allowed' : 'pointer' }}; opacity: {{ $childIdx === 0 ? '0.4' : '1' }};">
                                                    ▲
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.reorder') }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="menu_id" value="{{ $child->id }}">
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" {{ $childIdx === $menu->children->count() - 1 ? 'disabled' : '' }}
                                                    style="padding: 2px 5px; font-size: 10px; border-radius: 5px; border: 1px solid #CBD5E1; background: #ffffff; cursor: {{ $childIdx === $menu->children->count() - 1 ? 'not-allowed' : 'pointer' }}; opacity: {{ $childIdx === $menu->children->count() - 1 ? '0.4' : '1' }};">
                                                    ▼
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td style="padding: 10px 14px 10px 32px;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <div style="width: 28px; height: 28px; border-radius: 7px; background-color: #ffffff; border: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                <x-sidebar-icon :name="$child->icon" class="w-3.5 h-3.5 text-[#006A71]" />
                                            </div>
                                            <div>
                                                <span style="font-weight: 600; color: #334155;">{{ $child->label }}</span>
                                                <span style="margin-left: 6px; padding: 1px 6px; font-size: 10px; font-weight: 600; border-radius: 9999px; background-color: #E0E7FF; color: #3730A3;">
                                                    Submenu
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="padding: 10px 14px;">
                                        <div style="font-weight: 600; color: #334155;">{{ $child->route_name }}</div>
                                        <div style="font-size: 11px; color: #64748B;">{{ $child->url }}</div>
                                    </td>
                                    <td style="padding: 10px 14px;">
                                        @if (empty($child->roles))
                                            <span style="padding: 2px 8px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #E2E8F0; color: #475569;">
                                                Semua Role
                                            </span>
                                        @else
                                            <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                                @foreach ($child->roles as $roleKey)
                                                    <span style="padding: 2px 8px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #E0F4F5; color: #006A71;">
                                                        {{ $availableRoles[$roleKey] ?? $roleKey }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 10px 14px;">
                                        @if ($child->is_active)
                                            <span style="padding: 2px 9px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #DCFCE7; color: #166534;">
                                                Aktif
                                            </span>
                                        @else
                                            <span style="padding: 2px 9px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #FEE2E2; color: #991B1B;">
                                                Disembunyikan
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 10px 14px; text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <button type="button"
                                                onclick='openEditModal(@json($child))'
                                                style="padding: 4px 8px; border-radius: 7px; border: 1px solid #CBD5E1; background: #ffffff; color: #1E293B; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                Edit
                                            </button>

                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.toggle', $child) }}" style="margin: 0; display: inline;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    style="padding: 4px 8px; border-radius: 7px; border: 1px solid {{ $child->is_active ? '#F59E0B' : '#10B981' }}; background: {{ $child->is_active ? '#FEF3C7' : '#D1FAE5' }}; color: {{ $child->is_active ? '#92400E' : '#065F46' }}; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                    {{ $child->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('super-admin.sidebar-menus.destroy', $child) }}"
                                                onsubmit="return confirm('Hapus submenu {{ addslashes($child->label) }}?');"
                                                style="margin: 0; display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    style="padding: 4px 8px; border-radius: 7px; border: 1px solid #EF4444; background: #FEE2E2; color: #991B1B; font-size: 11px; font-weight: 600; cursor: pointer;">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 24px; text-align: center; color: #64748B;">
                                    Belum ada menu sidebar yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Catatan Keamanan -->
        <div class="bg-white rounded-2xl shadow p-5 mt-6 border border-gray-100">
            <p class="text-xs text-gray-600" style="margin: 0;">
                <strong>Catatan Keamanan:</strong> Menyembunyikan menu pada sidebar hanya mengubah tampilan navigasi dan tidak mencabut atau memberikan hak akses route. Seluruh endpoint operasional tetap dilindungi oleh middleware autentikasi dan otorisasi backend.
            </p>
        </div>

    </main>

    <!-- Modal Tambah / Edit Menu Sidebar -->
    <div id="sidebarMenuModal"
        style="display: none; position: fixed; inset: 0; z-index: 60; background-color: rgba(15, 23, 42, 0.5); align-items: center; justify-content: center; padding: 16px;">
        <div style="background-color: #ffffff; border-radius: 16px; width: 100%; max-width: 540px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);">
            <div style="padding: 18px 22px; border-bottom: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between;">
                <h3 id="modalTitle" style="margin: 0; font-size: 17px; font-weight: 700; color: #006A71;">Tambah Menu Sidebar</h3>
                <button type="button" onclick="closeMenuModal()"
                    style="background: transparent; border: none; font-size: 20px; color: #64748B; cursor: pointer;">&times;</button>
            </div>

            <form id="sidebarMenuForm" method="POST" action="{{ route('super-admin.sidebar-menus.store') }}" style="padding: 20px 22px;">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Nama Menu <span style="color: #EF4444;">*</span>
                    </label>
                    <input type="text" name="label" id="fieldLabel" required maxlength="100"
                        placeholder="Contoh: Publikasi Dosen"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Ikon (Whitelist Aman) <span style="color: #EF4444;">*</span>
                        </label>
                        <select name="icon" id="fieldIcon" required
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px; background: #ffffff;">
                            @foreach ($availableIcons as $iconKey => $iconLabel)
                                <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Urutan Tampilan
                        </label>
                        <input type="number" name="sort_order" id="fieldSortOrder" min="0" max="9999" value="1"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                    </div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Induk Menu (Opsional — pilih jika ingin membuat Submenu)
                    </label>
                    <select name="parent_id" id="fieldParentId"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px; background: #ffffff;">
                        <option value="">-- Menu Utama (Tingkat Atas) --</option>
                        @foreach ($parentMenus as $parentOption)
                            <option value="{{ $parentOption->id }}">{{ $parentOption->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Tujuan Route Internal
                    </label>
                    <select name="route_name" id="fieldRouteName"
                        style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px; background: #ffffff;">
                        <option value="">-- Tanpa Route (Khusus Grup Submenu) --</option>
                        @foreach ($availableRoutes as $routeKey => $routeMeta)
                            <option value="{{ $routeKey }}">{{ $routeMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">
                        Hanya route internal aplikasi yang terdaftar pada whitelist keamanan yang dapat dipilih.
                    </p>
                </div>

                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Visibilitas Role (Kosongkan agar tampil untuk semua role operasional)
                    </label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 10px 12px; border: 1px solid #E2E8F0; border-radius: 10px; background-color: #F8FAFC;">
                        @foreach ($availableRoles as $roleKey => $roleLabel)
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; cursor: pointer;">
                                <input type="checkbox" name="roles[]" value="{{ $roleKey }}" class="role-checkbox">
                                <span>{{ $roleLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="margin-bottom: 18px;">
                    <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #334155; cursor: pointer;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="fieldIsActive" value="1" checked>
                        <span>Aktifkan dan tampilkan menu pada sidebar</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 12px; border-top: 1px solid #E2E8F0;">
                    <button type="button" onclick="closeMenuModal()"
                        style="padding: 9px 16px; border-radius: 10px; border: 1px solid #CBD5E1; background: #ffffff; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit" id="modalSubmitBtn"
                        style="padding: 9px 18px; border-radius: 10px; border: none; background: #006A71; color: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const storeUrl = "{{ route('super-admin.sidebar-menus.store') }}";
        const updateBaseUrl = "{{ url('/super-admin/sidebar-menus') }}";

        function openCreateModal(parentId) {
            const modal = document.getElementById('sidebarMenuModal');
            const form = document.getElementById('sidebarMenuForm');

            document.getElementById('modalTitle').textContent = parentId ? 'Tambah Submenu Sidebar' : 'Tambah Menu Sidebar';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan Menu';
            form.action = storeUrl;
            document.getElementById('formMethod').value = 'POST';

            document.getElementById('fieldLabel').value = '';
            document.getElementById('fieldIcon').value = 'document-text';
            document.getElementById('fieldSortOrder').value = {{ ($parentMenus->max('sort_order') ?? 0) + 1 }};
            document.getElementById('fieldParentId').value = parentId ? String(parentId) : '';
            document.getElementById('fieldParentId').disabled = false;
            document.getElementById('fieldRouteName').value = '';
            document.getElementById('fieldIsActive').checked = true;

            document.querySelectorAll('.role-checkbox').forEach(cb => cb.checked = false);

            modal.style.display = 'flex';
        }

        function openEditModal(menu) {
            const modal = document.getElementById('sidebarMenuModal');
            const form = document.getElementById('sidebarMenuForm');

            document.getElementById('modalTitle').textContent = menu.parent_id ? 'Edit Submenu Sidebar' : 'Edit Menu Sidebar';
            document.getElementById('modalSubmitBtn').textContent = 'Simpan Perubahan';
            form.action = updateBaseUrl + '/' + menu.id;
            document.getElementById('formMethod').value = 'PUT';

            document.getElementById('fieldLabel').value = menu.label || '';
            document.getElementById('fieldIcon').value = menu.icon || 'document-text';
            document.getElementById('fieldSortOrder').value = menu.sort_order ?? 1;
            document.getElementById('fieldParentId').value = menu.parent_id ? String(menu.parent_id) : '';
            document.getElementById('fieldRouteName').value = menu.route_name || '';
            document.getElementById('fieldIsActive').checked = Boolean(menu.is_active);

            const roles = Array.isArray(menu.roles) ? menu.roles : [];
            document.querySelectorAll('.role-checkbox').forEach(cb => {
                cb.checked = roles.includes(cb.value);
            });

            modal.style.display = 'flex';
        }

        function closeMenuModal() {
            document.getElementById('sidebarMenuModal').style.display = 'none';
        }
    </script>

</body>
</html>
