<?php

namespace App\Services;

use App\Models\UiSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class UiSettingService
{
    public const CACHE_KEY = 'ui_settings_all_v1';
    public const PAGE_BG_CACHE_KEY = 'ui_page_bg_color_v1';
    public const PAGE_BG_SETTING_KEY = 'theme.page_background_color';
    public const DEFAULT_PAGE_BG_COLOR = '#F3F4F6';

    /**
     * Pilihan preset warna background halaman yang nyaman dibaca.
     *
     * @return array<int, array{name: string, hex: string, desc: string, is_default?: bool}>
     */
    public static function pageBackgroundPresets(): array
    {
        return [
            ['name' => 'Default (Abu-abu Terang)', 'hex' => '#F3F4F6', 'desc' => 'Warna bawaan website', 'is_default' => true],
            ['name' => 'Mint Soft', 'hex' => '#EEF7F7', 'desc' => 'Nuansa teal lembut YARSI'],
            ['name' => 'Ice Blue', 'hex' => '#EFF6FF', 'desc' => 'Biru sejuk minimalis'],
            ['name' => 'Sage Mist', 'hex' => '#F1F6F3', 'desc' => 'Hijau lembut menenangkan'],
            ['name' => 'Slate Light', 'hex' => '#EDF2F7', 'desc' => 'Abu kebiruan modern'],
            ['name' => 'Warm Sand', 'hex' => '#F7F5F0', 'desc' => 'Hangat & netral'],
            ['name' => 'Lavender Mist', 'hex' => '#F4F3FF', 'desc' => 'Ungu pastel halus'],
            ['name' => 'Putih Bersih', 'hex' => '#FAFAFA', 'desc' => 'Sangat terang & bersih'],
        ];
    }

    /**
     * Ambil warna background halaman yang aktif (hanya HEX 6 digit valid).
     */
    public static function getPageBackgroundColor(): string
    {
        try {
            $color = Cache::remember(self::PAGE_BG_CACHE_KEY, now()->addMinutes(10), function () {
                $row = UiSetting::where('key', self::PAGE_BG_SETTING_KEY)
                    ->where('is_active', true)
                    ->first();

                return $row ? trim((string) $row->value) : self::DEFAULT_PAGE_BG_COLOR;
            });

            if (is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1) {
                return strtoupper($color);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat warna background halaman, menggunakan default.', [
                'error' => $e->getMessage(),
            ]);
        }

        return self::DEFAULT_PAGE_BG_COLOR;
    }

    /**
     * Daftar 10 kartu statistik dashboard yang tersedia secara resmi.
     *
     * @return array<string, string>
     */
    public static function availableDashboardCards(): array
    {
        return [
            'rekognisi' => 'Rekognisi Dosen',
            'publikasi' => 'Publikasi Dosen',
            'hki' => 'HKI Dosen',
            'penelitian' => 'Penelitian Dosen',
            'pengabdian' => 'Pengabdian Dosen',
            'rekognisi_lainnya' => 'Rekognisi Lainnya',
            'visiting_lecture' => 'Visiting Lecture',
            'penghargaan' => 'Penghargaan Dosen',
            'sertifikasi' => 'Sertifikasi Dosen',
            'anggota_profesi' => 'Anggota Profesi',
        ];
    }

    /**
     * Label kategori (group) konfigurasi UI.
     *
     * @return array<string, string>
     */
    public static function availableGroups(): array
    {
        return [
            'dashboard_widgets' => 'Konfigurasi Widget Dashboard',
            'feature_visibility' => 'Visibilitas Fitur & Komponen',
            'page_content' => 'Konten & Label Halaman',
        ];
    }

    /**
     * Whitelist resmi seluruh key konfigurasi UI beserta tipe, default value, dan metadata.
     * Hanya key yang terdaftar di sini yang dapat dibaca/diubah melalui panel Super Admin.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        $allCardKeys = array_keys(self::availableDashboardCards());

        return [
            'dashboard.enabled_cards' => [
                'group' => 'dashboard_widgets',
                'label' => 'Kartu Kategori Aktif & Urutan',
                'type' => 'json',
                'default' => $allCardKeys,
                'description' => 'Menentukan kartu statistik rekognisi yang tersedia pada dashboard beserta urutan tampilannya.',
                'affected_area' => 'Dashboard — Kartu Statistik',
            ],
            'dashboard.default_selected_cards' => [
                'group' => 'dashboard_widgets',
                'label' => 'Kartu Terpilih Default',
                'type' => 'json',
                'default' => ['rekognisi', 'publikasi', 'hki', 'penelitian', 'pengabdian'],
                'description' => 'Kartu statistik default yang langsung ditampilkan pada halaman pertama dashboard.',
                'affected_area' => 'Dashboard — Kartu Statistik',
            ],
            'dashboard.cards_per_page' => [
                'group' => 'dashboard_widgets',
                'label' => 'Jumlah Kartu per Halaman',
                'type' => 'integer',
                'default' => 5,
                'description' => 'Jumlah maksimal kartu statistik yang ditampilkan per halaman pada grid dashboard (1–10).',
                'affected_area' => 'Dashboard — Grid Kartu Statistik',
            ],
            'dashboard.default_hide_rejected' => [
                'group' => 'dashboard_widgets',
                'label' => 'Sembunyikan Pengajuan Ditolak Secara Default',
                'type' => 'boolean',
                'default' => false,
                'description' => 'Jika aktif, panel Pengajuan Ditolak tersembunyi secara awal bagi pengguna yang belum mengatur preferensi lokal.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
            ],
            'dashboard.show_stat_cards' => [
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Kartu Statistik Dashboard',
                'type' => 'boolean',
                'default' => true,
                'description' => 'Mengaktifkan atau menonaktifkan seluruh bagian kartu ringkasan rekognisi disetujui di dashboard.',
                'affected_area' => 'Dashboard — Bagian Kartu Ringkasan',
            ],
            'dashboard.show_chart' => [
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Grafik Rekognisi',
                'type' => 'boolean',
                'default' => true,
                'description' => 'Mengaktifkan atau menonaktifkan widget grafik batang tahunan rekognisi pada dashboard.',
                'affected_area' => 'Dashboard — Grafik Rekognisi',
            ],
            'dashboard.show_rejected_widget' => [
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Panel Pengajuan Ditolak',
                'type' => 'boolean',
                'default' => true,
                'description' => 'Mengaktifkan atau menonaktifkan panel ringkasan statistik pengajuan yang ditolak.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
            ],
            'dashboard.show_level_percentage_widget' => [
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Persentase Level Rekognisi',
                'type' => 'boolean',
                'default' => true,
                'description' => 'Mengaktifkan atau menonaktifkan widget grafik persentase level rekognisi untuk akun Dosen.',
                'affected_area' => 'Dashboard — Panel Persentase Level',
            ],
            'dashboard.allow_user_card_customization' => [
                'group' => 'feature_visibility',
                'label' => 'Izinkan Pengguna Memilih Kategori Kartu',
                'type' => 'boolean',
                'default' => true,
                'description' => 'Menampilkan tombol Pilih Kategori agar pengguna dapat menyesuaikan pilihan kartu dari daftar yang diizinkan.',
                'affected_area' => 'Dashboard — Tombol Pilih Kategori',
            ],
            'dashboard.show_announcement' => [
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Banner Informasi Dashboard',
                'type' => 'boolean',
                'default' => false,
                'description' => 'Menampilkan kotak informasi atau pengumuman tambahan di bagian atas halaman dashboard.',
                'affected_area' => 'Dashboard — Banner Informasi',
            ],
            'dashboard.page_title' => [
                'group' => 'page_content',
                'label' => 'Judul Halaman Dashboard',
                'type' => 'string',
                'default' => 'Dashboard',
                'description' => 'Judul utama yang tampil pada header navbar halaman Dashboard.',
                'affected_area' => 'Dashboard — Header Navbar',
            ],
            'dashboard.page_description' => [
                'group' => 'page_content',
                'label' => 'Subjudul / Deskripsi Dashboard',
                'type' => 'string',
                'default' => 'Pantau dan kelola data dosen secara efisien',
                'description' => 'Deskripsi singkat di bawah judul utama halaman Dashboard.',
                'affected_area' => 'Dashboard — Header Navbar',
            ],
            'dashboard.chart_title' => [
                'group' => 'page_content',
                'label' => 'Judul Grafik Rekognisi',
                'type' => 'string',
                'default' => 'Grafik Rekognisi',
                'description' => 'Judul yang ditampilkan pada panel grafik batang rekognisi.',
                'affected_area' => 'Dashboard — Panel Grafik',
            ],
            'dashboard.rejected_title' => [
                'group' => 'page_content',
                'label' => 'Judul Panel Pengajuan Ditolak',
                'type' => 'string',
                'default' => 'Pengajuan Ditolak',
                'description' => 'Judul pada panel ringkasan pengajuan ditolak.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
            ],
            'dashboard.rejected_description' => [
                'group' => 'page_content',
                'label' => 'Keterangan Panel Pengajuan Ditolak',
                'type' => 'text',
                'default' => 'Berikut adalah statistik pengajuan yang ditolak. Anda dapat melihat detailnya pada halaman masing-masing kategori.',
                'description' => 'Teks keterangan di bagian bawah panel Pengajuan Ditolak.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
            ],
            'dashboard.level_stats_title' => [
                'group' => 'page_content',
                'label' => 'Judul Panel Persentase Level',
                'type' => 'string',
                'default' => 'Persentase Level Rekognisi',
                'description' => 'Judul pada panel grafik persentase level rekognisi.',
                'affected_area' => 'Dashboard — Panel Persentase Level',
            ],
            'dashboard.announcement_text' => [
                'group' => 'page_content',
                'label' => 'Teks Banner Informasi Dashboard',
                'type' => 'text',
                'default' => '',
                'description' => 'Pesan informasi atau pengantar singkat yang tampil saat Banner Informasi diaktifkan.',
                'affected_area' => 'Dashboard — Banner Informasi',
            ],
        ];
    }

    /**
     * Encode nilai bertipe ke bentuk string untuk penyimpanan database.
     */
    public static function encodeValue(mixed $value, string $type): string
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'integer' => (string) ((int) $value),
            'json' => json_encode(is_array($value) ? array_values($value) : []),
            default => trim((string) ($value ?? '')),
        };
    }

    /**
     * Deteksi apakah string mengandung tag HTML mentah atau payload JavaScript berbahaya.
     */
    public static function containsUnsafeHtmlOrJs(?string $text): bool
    {
        if ($text === null || $text === '') {
            return false;
        }

        // Tolak tag HTML (mis. <script>, <img ...>, <b>) atau skema javascript:/vbscript:/event handler
        if (preg_match('/<\s*\/?\s*[a-zA-Z][^>]*>/', $text)) {
            return true;
        }

        if (preg_match('/(javascript\s*:|vbscript\s*:|data\s*:\s*text\/html|on\w+\s*=)/i', $text)) {
            return true;
        }

        return false;
    }

    /**
     * Ambil seluruh nilai konfigurasi UI dari cache (dengan fallback aman ke default).
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $definitions = self::definitions();

        try {
            $stored = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
                return UiSetting::query()
                    ->where('is_active', true)
                    ->get()
                    ->mapWithKeys(fn (UiSetting $item) => [$item->key => $item->typedValue()])
                    ->toArray();
            });
        } catch (\Throwable $e) {
            Log::warning('Gagal memuat ui_settings dari database, menggunakan nilai default.', [
                'error' => $e->getMessage(),
            ]);
            $stored = [];
        }

        $resolved = [];
        foreach ($definitions as $key => $meta) {
            $resolved[$key] = array_key_exists($key, $stored) ? $stored[$key] : $meta['default'];
        }

        return $resolved;
    }

    /**
     * Ambil satu nilai konfigurasi UI berdasarkan key dengan default fallback.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        $definitions = self::definitions();
        if (isset($definitions[$key])) {
            return $definitions[$key]['default'];
        }

        return $default;
    }

    /**
     * Kembalikan paket konfigurasi khusus halaman Dashboard yang siap dipakai view.
     *
     * @return array<string, mixed>
     */
    public static function getDashboardConfig(): array
    {
        $all = self::all();
        $validCardKeys = array_keys(self::availableDashboardCards());

        $enabledCards = is_array($all['dashboard.enabled_cards']) ? $all['dashboard.enabled_cards'] : $validCardKeys;
        $enabledCards = array_values(array_unique(array_filter(
            $enabledCards,
            fn ($k) => is_string($k) && in_array($k, $validCardKeys, true)
        )));

        $defaultSelected = is_array($all['dashboard.default_selected_cards']) ? $all['dashboard.default_selected_cards'] : [];
        $defaultSelected = array_values(array_intersect($enabledCards, $defaultSelected));
        if (empty($defaultSelected) && !empty($enabledCards)) {
            $defaultSelected = array_slice($enabledCards, 0, min(5, count($enabledCards)));
        }

        $cardsPerPage = (int) ($all['dashboard.cards_per_page'] ?? 5);
        $cardsPerPage = max(1, min(10, $cardsPerPage));

        return [
            'enabled_cards' => $enabledCards,
            'default_selected_cards' => $defaultSelected,
            'cards_per_page' => $cardsPerPage,
            'default_hide_rejected' => (bool) ($all['dashboard.default_hide_rejected'] ?? false),
            'show_stat_cards' => (bool) ($all['dashboard.show_stat_cards'] ?? true),
            'show_chart' => (bool) ($all['dashboard.show_chart'] ?? true),
            'show_rejected_widget' => (bool) ($all['dashboard.show_rejected_widget'] ?? true),
            'show_level_percentage_widget' => (bool) ($all['dashboard.show_level_percentage_widget'] ?? true),
            'allow_user_card_customization' => (bool) ($all['dashboard.allow_user_card_customization'] ?? true),
            'show_announcement' => (bool) ($all['dashboard.show_announcement'] ?? false),
            'page_title' => (string) ($all['dashboard.page_title'] ?: 'Dashboard'),
            'page_description' => (string) ($all['dashboard.page_description'] ?: 'Pantau dan kelola data dosen secara efisien'),
            'chart_title' => (string) ($all['dashboard.chart_title'] ?: 'Grafik Rekognisi'),
            'rejected_title' => (string) ($all['dashboard.rejected_title'] ?: 'Pengajuan Ditolak'),
            'rejected_description' => (string) ($all['dashboard.rejected_description'] ?: 'Berikut adalah statistik pengajuan yang ditolak. Anda dapat melihat detailnya pada halaman masing-masing kategori.'),
            'level_stats_title' => (string) ($all['dashboard.level_stats_title'] ?: 'Persentase Level Rekognisi'),
            'announcement_text' => (string) ($all['dashboard.announcement_text'] ?? ''),
        ];
    }

    /**
     * Hapus cache konfigurasi UI setelah ada pembaruan.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::PAGE_BG_CACHE_KEY);
    }
}
