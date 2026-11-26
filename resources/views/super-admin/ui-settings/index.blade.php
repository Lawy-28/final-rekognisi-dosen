<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen"
        x-data="{
            previewTitle: @js(old('page_title', $dashboardConfig['page_title'])),
            previewDesc: @js(old('page_description', $dashboardConfig['page_description'])),
            previewChartTitle: @js(old('chart_title', $dashboardConfig['chart_title'])),
            previewRejectedTitle: @js(old('rejected_title', $dashboardConfig['rejected_title'])),
            previewLevelTitle: @js(old('level_stats_title', $dashboardConfig['level_stats_title'])),
            previewAnnouncement: @js(old('announcement_text', $dashboardConfig['announcement_text'])),
            showStatCards: @js((bool) $dashboardConfig['show_stat_cards']),
            showChart: @js((bool) $dashboardConfig['show_chart']),
            showRejected: @js((bool) $dashboardConfig['show_rejected_widget']),
            showLevel: @js((bool) $dashboardConfig['show_level_percentage_widget']),
            showAnnouncement: @js((bool) $dashboardConfig['show_announcement']),
            allowCustom: @js((bool) $dashboardConfig['allow_user_card_customization']),
            cardsPerPage: @js((int) $dashboardConfig['cards_per_page']),
        }">

        <x-navbar title="Konfigurasi UI & Fitur" description="Atur tampilan widget dashboard, visibilitas komponen, dan label konten halaman secara terpusat" />

        <!-- Flash Notifications -->
        @if (session('success'))
            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; background-color: #E6F4F4; border: 1px solid #48A6A7; color: #005359; font-size: 14px; font-weight: 500;">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="margin-top: 16px; padding: 14px 18px; border-radius: 12px; background-color: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; font-size: 13px;">
                <p style="margin: 0 0 6px 0; font-weight: 700;">Terdapat kesalahan pada input konfigurasi:</p>
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Live Preview Sederhana (Sebelum Disimpan) -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-5 border border-gray-100">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                <div>
                    <h2 class="text-base font-bold text-gray-800" style="margin: 0;">Pratinjau Tampilan Dashboard (Live Preview)</h2>
                    <p class="text-xs text-gray-500" style="margin: 2px 0 0 0;">
                        Pratinjau ini hanya simulasi tampilan sebelum Anda menekan tombol <strong>Simpan Konfigurasi</strong>.
                    </p>
                </div>
                <span style="padding: 3px 10px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: #E0F4F5; color: #006A71;">
                    Belum Mempengaruhi Data Asli
                </span>
            </div>

            <div style="background-color: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 14px; padding: 16px;">
                <!-- Preview Header -->
                <div style="margin-bottom: 12px;">
                    <div style="font-size: 16px; font-weight: 700; color: #0F172A;" x-text="previewTitle || 'Dashboard'"></div>
                    <div style="font-size: 12px; color: #64748B;" x-text="previewDesc || 'Pantau dan kelola data dosen secara efisien'"></div>
                </div>

                <!-- Preview Banner Pengumuman -->
                <div x-show="showAnnouncement && previewAnnouncement.trim().length > 0"
                    style="margin-bottom: 12px; padding: 10px 14px; border-radius: 10px; background-color: #E6F4F4; border: 1px solid #48A6A7; color: #005359; font-size: 12px;">
                    <strong style="margin-right: 4px;">Info:</strong>
                    <span x-text="previewAnnouncement"></span>
                </div>

                <!-- Preview Stat Cards -->
                <div x-show="showStatCards" style="margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span style="font-size: 11px; font-weight: 600; color: #475569;">Kartu Statistik (maks. <span x-text="cardsPerPage"></span>/halaman)</span>
                        <span x-show="allowCustom" style="font-size: 10px; padding: 2px 8px; border-radius: 9999px; background-color: #E0F4F5; color: #006A71; font-weight: 600;">Tombol Pilih Kategori Aktif</span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px;">
                        <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px; text-align: center; font-size: 11px; color: #006A71; font-weight: 700;">Kartu 1</div>
                        <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px; text-align: center; font-size: 11px; color: #006A71; font-weight: 700;">Kartu 2</div>
                        <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px; text-align: center; font-size: 11px; color: #006A71; font-weight: 700;">Kartu 3</div>
                        <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px; text-align: center; font-size: 11px; color: #006A71; font-weight: 700;">Kartu 4</div>
                        <div style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 10px; text-align: center; font-size: 11px; color: #006A71; font-weight: 700;">Kartu 5</div>
                    </div>
                </div>

                <!-- Preview Chart & Right Panel -->
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px;">
                    <div x-show="showChart" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px;">
                        <div style="font-size: 12px; font-weight: 700; color: #006A71;" x-text="previewChartTitle || 'Grafik Rekognisi'"></div>
                        <div style="font-size: 11px; color: #94A3B8; margin-top: 6px;">[Grafik Batang Tahunan]</div>
                    </div>
                    <div x-show="showRejected || showLevel" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px;">
                        <div x-show="showRejected" style="font-size: 12px; font-weight: 700; color: #334155;" x-text="previewRejectedTitle || 'Pengajuan Ditolak'"></div>
                        <div x-show="showLevel" style="font-size: 11px; color: #006A71; margin-top: 4px;" x-text="'Dosen: ' + (previewLevelTitle || 'Persentase Level Rekognisi')"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Utama Konfigurasi UI -->
        <form method="POST" action="{{ route('super-admin.ui-settings.update') }}"
            onsubmit="return confirm('Simpan perubahan konfigurasi UI? Perubahan akan langsung diterapkan pada halaman Dashboard.');">
            @csrf
            @method('PUT')

            <!-- Kategori 1: Visibilitas Fitur & Komponen -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
                <div style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #E5E7EB;">
                    <h2 class="text-lg font-bold text-gray-800" style="margin: 0;">1. Visibilitas Fitur &amp; Komponen</h2>
                    <p class="text-xs text-gray-500" style="margin: 4px 0 0 0;">
                        Mengatur komponen tampilan yang ditampilkan atau disembunyikan pada Dashboard. Tidak memengaruhi hak akses backend maupun route.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @php
                        $featureToggles = [
                            ['field' => 'show_stat_cards', 'key' => 'dashboard.show_stat_cards', 'model' => 'showStatCards'],
                            ['field' => 'show_chart', 'key' => 'dashboard.show_chart', 'model' => 'showChart'],
                            ['field' => 'show_rejected_widget', 'key' => 'dashboard.show_rejected_widget', 'model' => 'showRejected'],
                            ['field' => 'show_level_percentage_widget', 'key' => 'dashboard.show_level_percentage_widget', 'model' => 'showLevel'],
                            ['field' => 'allow_user_card_customization', 'key' => 'dashboard.allow_user_card_customization', 'model' => 'allowCustom'],
                            ['field' => 'show_announcement', 'key' => 'dashboard.show_announcement', 'model' => 'showAnnouncement'],
                        ];
                    @endphp

                    @foreach ($featureToggles as $toggle)
                        @php
                            $meta = $groupedSettings['feature_visibility']['items'][$toggle['key']];
                        @endphp
                        <div style="padding: 14px 16px; border: 1px solid #E2E8F0; border-radius: 12px; background-color: #F8FAFC; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                            <div>
                                <div style="font-size: 13px; font-weight: 700; color: #1E293B;">{{ $meta['label'] }}</div>
                                <p style="margin: 4px 0 6px 0; font-size: 12px; color: #64748B;">{{ $meta['description'] }}</p>
                                <span style="display: inline-block; padding: 2px 8px; font-size: 10px; font-weight: 600; border-radius: 9999px; background-color: #E0F4F5; color: #006A71;">
                                    Dampak: {{ $meta['affected_area'] }}
                                </span>
                            </div>
                            <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; flex-shrink: 0; margin-top: 2px;">
                                <input type="hidden" name="{{ $toggle['field'] }}" value="0">
                                <input type="checkbox" name="{{ $toggle['field'] }}" value="1"
                                    x-model="{{ $toggle['model'] }}"
                                    {{ $meta['value'] ? 'checked' : '' }}
                                    style="width: 18px; height: 18px; accent-color: #006A71; cursor: pointer;">
                                <span style="font-size: 12px; font-weight: 600; color: #334155;" x-text="{{ $toggle['model'] }} ? 'Aktif' : 'Nonaktif'"></span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Kategori 2: Konfigurasi Widget Dashboard (Kartu, Urutan, Default) -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
                <div style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #E5E7EB;">
                    <h2 class="text-lg font-bold text-gray-800" style="margin: 0;">2. Konfigurasi Widget Dashboard</h2>
                    <p class="text-xs text-gray-500" style="margin: 4px 0 0 0;">
                        Atur kartu kategori rekognisi yang tersedia, kartu terpilih default, urutan tampilan kartu, serta jumlah kartu per halaman.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                    <div style="padding: 14px 16px; border: 1px solid #E2E8F0; border-radius: 12px; background-color: #F8FAFC;">
                        <label style="display: block; font-size: 13px; font-weight: 700; color: #1E293B; margin-bottom: 6px;">
                            Jumlah Kartu per Halaman (1–10)
                        </label>
                        <input type="number" name="cards_per_page" min="1" max="10" required
                            x-model.number="cardsPerPage"
                            value="{{ old('cards_per_page', $dashboardConfig['cards_per_page']) }}"
                            style="width: 120px; padding: 8px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px; background: #ffffff;">
                        <p style="margin: 6px 0 0 0; font-size: 11px; color: #64748B;">Dampak: Dashboard — Grid Kartu Statistik</p>
                    </div>

                    <div style="padding: 14px 16px; border: 1px solid #E2E8F0; border-radius: 12px; background-color: #F8FAFC; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                        <div>
                            <div style="font-size: 13px; font-weight: 700; color: #1E293B;">Sembunyikan Pengajuan Ditolak Secara Default</div>
                            <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Berlaku bagi pengguna yang belum menyimpan preferensi lokal.</p>
                        </div>
                        <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                            <input type="hidden" name="default_hide_rejected" value="0">
                            <input type="checkbox" name="default_hide_rejected" value="1"
                                {{ $dashboardConfig['default_hide_rejected'] ? 'checked' : '' }}
                                style="width: 18px; height: 18px; accent-color: #006A71; cursor: pointer;">
                            <span style="font-size: 12px; font-weight: 600; color: #334155;">Ya</span>
                        </label>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" style="min-width: 640px;">
                        <thead>
                            <tr style="background-color: #E6F4F4; color: #005359; font-size: 12px; text-transform: uppercase;">
                                <th style="padding: 10px 14px; border-top-left-radius: 10px;">Urutan</th>
                                <th style="padding: 10px 14px;">Kartu Statistik Kategori</th>
                                <th style="padding: 10px 14px; text-align: center;">Tersedia / Aktif</th>
                                <th style="padding: 10px 14px; border-top-right-radius: 10px; text-align: center;">Terpilih Default</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: 13px;">
                            @php
                                $enabledCards = $dashboardConfig['enabled_cards'];
                                $defaultSelected = $dashboardConfig['default_selected_cards'];
                                // Urutkan tampilan tabel mengikuti enabled_cards terlebih dahulu, lalu sisanya
                                $orderedKeys = array_values(array_unique(array_merge($enabledCards, array_keys($availableCards))));
                            @endphp
                            @foreach ($orderedKeys as $idx => $cardKey)
                                @if (isset($availableCards[$cardKey]))
                                    <tr style="border-bottom: 1px solid #E5E7EB;">
                                        <td style="padding: 10px 14px; width: 100px;">
                                            <input type="number" name="card_order[{{ $cardKey }}]" min="1" max="99"
                                                value="{{ $idx + 1 }}"
                                                style="width: 64px; padding: 6px 8px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 12px; text-align: center;">
                                        </td>
                                        <td style="padding: 10px 14px;">
                                            <span style="font-weight: 600; color: #1E293B;">{{ $availableCards[$cardKey] }}</span>
                                            <span style="margin-left: 6px; font-size: 11px; color: #64748B;">({{ $cardKey }})</span>
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center;">
                                            <input type="checkbox" name="enabled_cards[]" value="{{ $cardKey }}"
                                                {{ in_array($cardKey, $enabledCards, true) ? 'checked' : '' }}
                                                style="width: 17px; height: 17px; accent-color: #006A71; cursor: pointer;">
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center;">
                                            <input type="checkbox" name="default_selected_cards[]" value="{{ $cardKey }}"
                                                {{ in_array($cardKey, $defaultSelected, true) ? 'checked' : '' }}
                                                style="width: 17px; height: 17px; accent-color: #006A71; cursor: pointer;">
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kategori 3: Konten & Label Halaman -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6 border border-gray-100">
                <div style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #E5E7EB;">
                    <h2 class="text-lg font-bold text-gray-800" style="margin: 0;">3. Konten &amp; Label Halaman</h2>
                    <p class="text-xs text-gray-500" style="margin: 4px 0 0 0;">
                        Ubah judul, subjudul, dan teks keterangan komponen dashboard. Hanya teks biasa yang diizinkan (HTML dan JavaScript mentah ditolak).
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Judul Halaman Dashboard <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="page_title" required maxlength="100"
                            x-model="previewTitle"
                            value="{{ old('page_title', $dashboardConfig['page_title']) }}"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                        <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Dampak: Header Navbar Dashboard</p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Subjudul / Deskripsi Dashboard <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="page_description" required maxlength="200"
                            x-model="previewDesc"
                            value="{{ old('page_description', $dashboardConfig['page_description']) }}"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                        <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Dampak: Header Navbar Dashboard</p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Judul Grafik Rekognisi <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="chart_title" required maxlength="100"
                            x-model="previewChartTitle"
                            value="{{ old('chart_title', $dashboardConfig['chart_title']) }}"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                        <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Dampak: Panel Grafik Dashboard</p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Judul Panel Pengajuan Ditolak <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="rejected_title" required maxlength="100"
                            x-model="previewRejectedTitle"
                            value="{{ old('rejected_title', $dashboardConfig['rejected_title']) }}"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                        <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Dampak: Panel Pengajuan Ditolak</p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Judul Panel Persentase Level <span style="color: #EF4444;">*</span>
                        </label>
                        <input type="text" name="level_stats_title" required maxlength="100"
                            x-model="previewLevelTitle"
                            value="{{ old('level_stats_title', $dashboardConfig['level_stats_title']) }}"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">
                        <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Dampak: Panel Persentase Level (Dosen)</p>
                    </div>

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Keterangan Panel Pengajuan Ditolak <span style="color: #EF4444;">*</span>
                        </label>
                        <textarea name="rejected_description" rows="2" required maxlength="255"
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">{{ old('rejected_description', $dashboardConfig['rejected_description']) }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                            Teks Banner Informasi Dashboard (Opsional)
                        </label>
                        <textarea name="announcement_text" rows="2" maxlength="400"
                            x-model="previewAnnouncement"
                            placeholder="Contoh: Batas akhir pelaporan rekognisi semester ganjil adalah 30 Desember."
                            style="width: 100%; padding: 9px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 13px;">{{ old('announcement_text', $dashboardConfig['announcement_text']) }}</textarea>
                        <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748B;">Tampil di bagian atas Dashboard jika toggle "Tampilkan Banner Informasi Dashboard" diaktifkan.</p>
                    </div>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 20px;">
                <p class="text-xs text-gray-500" style="margin: 0;">
                    Total {{ $totalSettings }} konfigurasi terkelola secara terpusat di database (tabel <code>ui_settings</code>).
                </p>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="submit"
                        style="display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px; border-radius: 10px; border: none; background-color: #006A71; color: #ffffff; font-size: 14px; font-weight: 600; cursor: pointer;"
                        onmouseover="this.style.backgroundColor='#005359';"
                        onmouseout="this.style.backgroundColor='#006A71';">
                        <span>Simpan Konfigurasi</span>
                    </button>
                </div>
            </div>
        </form>

        <!-- Form Reset ke Bawaan (Terpisah) -->
        <div class="bg-white rounded-2xl shadow p-5 mt-6 border border-gray-100" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
            <div>
                <p class="text-sm font-semibold text-gray-800" style="margin: 0;">Kembalikan ke Pengaturan Bawaan</p>
                <p class="text-xs text-gray-500" style="margin: 2px 0 0 0;">Mengembalikan seluruh konfigurasi widget, visibilitas, dan label teks dashboard ke nilai default sistem.</p>
            </div>
            <form method="POST" action="{{ route('super-admin.ui-settings.reset') }}"
                onsubmit="return confirm('Kembalikan seluruh konfigurasi UI ke nilai bawaan?');"
                style="margin: 0;">
                @csrf
                <button type="submit"
                    style="padding: 8px 14px; border-radius: 10px; border: 1px solid #CBD5E1; background: #ffffff; color: #334155; font-size: 12px; font-weight: 600; cursor: pointer;">
                    Reset Default
                </button>
            </form>
        </div>

    </main>

</body>
</html>
