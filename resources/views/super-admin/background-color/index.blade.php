<x-header></x-header>
<x-super-admin-theme />

<style>
    .sa-color-wrap {
        width: 100%;
    }
    .sa-color-stack {
        display: flex;
        flex-direction: column;
        gap: 20px;
        width: 100%;
    }
    .sa-color-card {
        width: 100%;
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .sa-color-card-header {
        background: linear-gradient(135deg, #164E4A 0%, #26736B 100%);
        padding: 16px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .sa-preset-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 12px;
    }
    .sa-preset-btn {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1.5px solid #E2E8F0;
        background: #ffffff;
        cursor: pointer;
        text-align: left;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.12s ease;
    }
    .sa-preset-btn:hover {
        border-color: #26736B;
        box-shadow: 0 4px 12px rgba(22, 78, 74, 0.08);
    }
    .sa-preset-btn.is-active {
        border-color: #164E4A;
        background: #F0FAF9;
        box-shadow: 0 0 0 2px rgba(22, 78, 74, 0.18);
    }
    .sa-preset-swatch {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid rgba(15, 23, 42, 0.18);
        flex-shrink: 0;
    }
    .sa-btn-primary {
        padding: 10px 20px;
        border-radius: 9px;
        border: none;
        background: #164E4A;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .sa-btn-primary:hover {
        background: #113D3A;
    }
    .sa-btn-default {
        padding: 10px 16px;
        border-radius: 9px;
        border: 1px solid #CBD5E1;
        background: #ffffff;
        color: #334155;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .sa-btn-default:hover {
        background: #F8FAFC;
        border-color: #94A3B8;
    }
</style>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false', selectedColor: '{{ $currentColor }}' }">

    <x-sidebar></x-sidebar>

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <div class="sa-color-wrap">
            <x-navbar title="Pengaturan Warna Background" description="Ubah warna latar belakang utama halaman tanpa mengubah warna sidebar maupun kartu konten" />

            <x-super-admin-feedback />

            <div class="sa-color-stack">
                <!-- Panel Live Preview (Paling Atas, Lebar Penuh) -->
                <div class="sa-color-card">
                    <div style="padding: 14px 22px; border-bottom: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 14.5px; font-weight: 700; color: #164E4A;">Pratinjau Langsung</span>
                            <span style="padding: 3px 10px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; background: #F0FAF9; color: #164E4A; border: 1px solid #CBE7E3; font-family: monospace;"
                                x-text="selectedColor">
                                {{ $currentColor }}
                            </span>
                        </div>
                        <span style="font-size: 12px; font-weight: 600; color: #64748B;">Sidebar &amp; Box tetap putih</span>
                    </div>
                    <div style="padding: 18px 22px;">
                        <div style="border: 1px solid #CBD5E1; border-radius: 12px; overflow: hidden; display: flex; min-height: 220px;">
                            <!-- Mini Sidebar (Tetap Putih) -->
                            <div style="width: 110px; background: #FFFFFF; border-right: 1px solid #E2E8F0; padding: 14px 10px; display: flex; flex-direction: column; gap: 9px; flex-shrink: 0;">
                                <div style="height: 9px; width: 64px; border-radius: 4px; background: #006A71;"></div>
                                <div style="height: 20px; border-radius: 6px; background: #E0F4F5;"></div>
                                <div style="height: 15px; border-radius: 5px; background: #F1F5F9;"></div>
                                <div style="height: 15px; border-radius: 5px; background: #F1F5F9;"></div>
                                <div style="height: 15px; border-radius: 5px; background: #F1F5F9;"></div>
                            </div>
                            <!-- Mini Main Area (Berubah Mengikuti Pilihan Warna) -->
                            <div :style="'flex: 1; padding: 16px 18px; transition: background-color 0.2s ease; background-color: ' + selectedColor + ';'">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                    <div>
                                        <div style="height: 9px; width: 96px; border-radius: 4px; background: #334155; margin-bottom: 4px;"></div>
                                        <div style="height: 6px; width: 150px; border-radius: 3px; background: #94A3B8;"></div>
                                    </div>
                                    <div style="width: 24px; height: 24px; border-radius: 9999px; background: #CBD5E1; border: 1.5px solid #006A71;"></div>
                                </div>
                                <!-- Mini Stat Cards (Tetap Putih) -->
                                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 12px;">
                                    <div style="background: #FFFFFF; border-radius: 8px; padding: 10px 12px; box-shadow: 0 1px 4px rgba(15,23,42,0.06);">
                                        <div style="height: 10px; width: 22px; border-radius: 3px; background: #006A71; margin-bottom: 6px;"></div>
                                        <div style="height: 6px; width: 70%; border-radius: 3px; background: #CBD5E1;"></div>
                                    </div>
                                    <div style="background: #FFFFFF; border-radius: 8px; padding: 10px 12px; box-shadow: 0 1px 4px rgba(15,23,42,0.06);">
                                        <div style="height: 10px; width: 26px; border-radius: 3px; background: #006A71; margin-bottom: 6px;"></div>
                                        <div style="height: 6px; width: 65%; border-radius: 3px; background: #CBD5E1;"></div>
                                    </div>
                                    <div style="background: #FFFFFF; border-radius: 8px; padding: 10px 12px; box-shadow: 0 1px 4px rgba(15,23,42,0.06);">
                                        <div style="height: 10px; width: 20px; border-radius: 3px; background: #006A71; margin-bottom: 6px;"></div>
                                        <div style="height: 6px; width: 60%; border-radius: 3px; background: #CBD5E1;"></div>
                                    </div>
                                </div>
                                <!-- Mini Main Box (Tetap Putih) -->
                                <div style="background: #FFFFFF; border-radius: 8px; padding: 12px 14px; height: 84px; box-shadow: 0 1px 4px rgba(15,23,42,0.06);">
                                    <div style="height: 8px; width: 110px; border-radius: 3px; background: #006A71; margin-bottom: 10px;"></div>
                                    <div style="display: flex; align-items: flex-end; gap: 8px; height: 42px;">
                                        <div style="flex: 1; height: 60%; background: #9ACBD0; border-radius: 3px 3px 0 0;"></div>
                                        <div style="flex: 1; height: 85%; background: #48A6A7; border-radius: 3px 3px 0 0;"></div>
                                        <div style="flex: 1; height: 45%; background: #9ACBD0; border-radius: 3px 3px 0 0;"></div>
                                        <div style="flex: 1; height: 75%; background: #006A71; border-radius: 3px 3px 0 0;"></div>
                                        <div style="flex: 1; height: 55%; background: #48A6A7; border-radius: 3px 3px 0 0;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p style="font-size: 12px; color: #64748B; margin: 12px 0 0 0;">
                            Perubahan berlaku otomatis untuk seluruh halaman pengguna (Admin, Dosen, Tendik, Penanggung Jawab) segera setelah disimpan.
                        </p>
                    </div>
                </div>

                <!-- Panel Pilih Warna (Lebar Penuh, Sama Ukuran) -->
                <div class="sa-color-card">
                    <div class="sa-color-card-header">
                        <div>
                            <h2 style="margin: 0; font-size: 15.5px; font-weight: 700; color: #FFFFFF;">
                                Warna Latar Belakang Halaman
                            </h2>
                            <p style="margin: 3px 0 0 0; font-size: 12px; color: #D8EAE5;">
                                Hanya mengubah background belakang halaman. Sidebar, kotak kartu, tabel, dan tombol tetap pada warna aslinya.
                            </p>
                        </div>
                        <span style="padding: 4px 10px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; background: rgba(255,255,255,0.16); color: #FFFFFF; font-family: monospace;"
                            x-text="selectedColor">
                            {{ $currentColor }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('super-admin.background-color.update') }}" style="padding: 20px 22px;">
                        @csrf
                        @method('PUT')

                        <!-- Preset Warna -->
                        <div style="margin-bottom: 20px;">
                            <p style="font-size: 12.5px; font-weight: 700; color: #334155; margin: 0 0 10px 0;">
                                Pilihan Warna Cepat (Preset)
                            </p>
                            <div class="sa-preset-grid">
                                @foreach ($presets as $preset)
                                    <button type="button"
                                        class="sa-preset-btn"
                                        :class="selectedColor.toUpperCase() === '{{ strtoupper($preset['hex']) }}' ? 'is-active' : ''"
                                        @click="selectedColor = '{{ strtoupper($preset['hex']) }}'">
                                        <span class="sa-preset-swatch" style="background-color: {{ $preset['hex'] }};"></span>
                                        <span style="min-width: 0; flex: 1;">
                                            <span style="display: flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 700; color: #0F172A;">
                                                <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $preset['name'] }}</span>
                                            </span>
                                            <span style="display: block; font-size: 11px; color: #64748B; font-family: monospace;">{{ strtoupper($preset['hex']) }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Custom Color Picker + HEX Input -->
                        <div style="padding: 14px 16px; border-radius: 10px; background: #F8FAFC; border: 1px solid #E2E8F0; margin-bottom: 20px;">
                            <label for="bgHexInput" style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 8px;">
                                Atau Pilih Warna Kustom
                            </label>
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
                                <input type="color" id="bgColorPicker"
                                    x-model="selectedColor"
                                    aria-label="Pilih warna background kustom"
                                    style="width: 48px; height: 40px; padding: 2px; border: 1px solid #CBD5E1; border-radius: 8px; background: #ffffff; cursor: pointer;">
                                <input type="text" id="bgHexInput" name="background_color"
                                    x-model="selectedColor"
                                    maxlength="7"
                                    placeholder="#F3F4F6"
                                    style="width: 140px; padding: 9px 12px; border-radius: 8px; border: 1px solid {{ $errors->has('background_color') ? '#DC2626' : '#CBD5E1' }}; font-family: monospace; font-size: 14px; font-weight: 600; color: #0F172A; background: #ffffff;">
                                <span style="font-size: 12px; color: #64748B;">
                                    Default sistem: <strong style="font-family: monospace; color: #164E4A;">{{ $defaultColor }}</strong>
                                </span>
                            </div>
                            @error('background_color')
                                <p style="font-size: 12px; color: #DC2626; margin: 6px 0 0 0;">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Tombol Aksi -->
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding-top: 12px; border-top: 1px solid #E2E8F0;">
                            <button type="button"
                                onclick="document.getElementById('resetBgColorForm').submit();"
                                class="sa-btn-default">
                                Kembalikan Default ({{ $defaultColor }})
                            </button>
                            <button type="submit" class="sa-btn-primary">
                                Simpan Warna Background
                            </button>
                        </div>
                    </form>

                    <form id="resetBgColorForm" method="POST" action="{{ route('super-admin.background-color.reset') }}" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
