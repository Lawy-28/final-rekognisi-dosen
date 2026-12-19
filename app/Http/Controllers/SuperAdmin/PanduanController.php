<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PanduanController extends Controller
{
    public function index(): View
    {
        $steps = self::informasiPanduanSteps();
        $totalSteps = count($steps);

        $formattedSteps = [];
        foreach ($steps as $idx => $step) {
            $formattedSteps[] = [
                'badge' => 'Langkah ' . ($idx + 1) . ' dari ' . $totalSteps . ' • ' . $step['tag'],
                'title' => $step['title'],
                'description' => $step['description'],
                'icon' => $step['icon'],
                'items' => $step['items'],
            ];
        }

        return view('super-admin.panduan.index', [
            'panduanSteps' => $formattedSteps,
            'panduanTotalSteps' => $totalSteps,
            'panduanCardDesc' => "Ringkasan {$totalSteps} langkah cara kerja Mode Super Admin: perpindahan mode, dashboard, manajemen sidebar, konfigurasi UI, warna background, form builder, hingga kategori dinamis.",
            'interactiveTours' => self::interactiveTours(),
        ]);
    }

    /**
     * Sumber data tunggal langkah Informasi Panduan Super Admin (berbasis fitur aktual).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function informasiPanduanSteps(): array
    {
        return [
            [
                'tag' => 'Pengenalan & Mode Akses',
                'title' => 'Mengenal Mode Super Admin & Perpindahan Mode',
                'description' => 'Mode Super Admin adalah ruang khusus konfigurasi sistem yang terisolasi dari operasional harian agar pengaturan website tetap aman.',
                'icon' => 'shield',
                'items' => [
                    [
                        'icon' => 'key',
                        'title' => 'Cara Masuk Mode Super Admin',
                        'desc' => 'Khusus akun Admin yang memiliki izin Super Admin, klik avatar di kanan atas navbar lalu pilih Super Admin pada bagian Pilih Mode Akses.',
                    ],
                    [
                        'icon' => 'refresh',
                        'title' => 'Berpindah Mode Tanpa Logout',
                        'desc' => 'Anda dapat beralih antara Mode Admin dan Mode Super Admin lewat dropdown profil atau tombol Kembali ke Mode Admin tanpa keluar sesi.',
                    ],
                    [
                        'icon' => 'lock',
                        'title' => 'Isolasi Operasional Sistem',
                        'desc' => 'Selama aktif di Mode Super Admin, halaman operasional harian otomatis dialihkan ke Dashboard Super Admin untuk mencegah kesalahan operasional.',
                    ],
                    [
                        'icon' => 'cog',
                        'title' => 'Fokus Konfigurasi Global',
                        'desc' => 'Super Admin mengatur navigasi sidebar, tampilan dashboard, warna background, struktur formulir, dan kategori rekognisi dinamis.',
                    ],
                ],
            ],
            [
                'tag' => 'Dashboard Super Admin',
                'title' => 'Memantau Ringkasan Konfigurasi di Dashboard',
                'description' => 'Dashboard Super Admin menyajikan ringkasan kondisi seluruh konfigurasi sistem secara real-time dalam satu halaman.',
                'icon' => 'chart',
                'items' => [
                    [
                        'icon' => 'table',
                        'title' => '4 Kartu Metrik Konfigurasi',
                        'desc' => 'Lihat total Menu Sidebar (aktif/nonaktif), Kategori Form, Custom Fields (aktif/nonaktif/arsip), serta jumlah UI Settings aktif.',
                    ],
                    [
                        'icon' => 'clipboard',
                        'title' => 'Tabel Formulir per Kategori',
                        'desc' => 'Pantau jumlah section, core fields, dan custom field aktif pada setiap kategori rekognisi lalu klik Atur untuk langsung mengeditnya.',
                    ],
                    [
                        'icon' => 'eye',
                        'title' => 'Status Fitur Dashboard Operasional',
                        'desc' => 'Periksa status aktif/nonaktif Kartu Statistik, Grafik Tahunan, Panel Ditolak, Persentase Level, Kustomisasi Kartu, dan Banner Pengumuman.',
                    ],
                    [
                        'icon' => 'arrow-left',
                        'title' => 'Pintasan Kembali ke Mode Admin',
                        'desc' => 'Gunakan tombol Kembali ke Mode Admin di pojok kanan banner atas apabila Anda ingin kembali mengerjakan verifikasi atau operasional harian.',
                    ],
                ],
            ],
            [
                'tag' => 'Manajemen Sidebar',
                'title' => 'Mengelola Menu & Urutan Navigasi Sidebar',
                'description' => 'Atur struktur menu navigasi yang tampil pada sidebar operasional Admin biasa, Dosen, Tendik, dan Penanggung Jawab.',
                'icon' => 'layers',
                'items' => [
                    [
                        'icon' => 'plus-circle',
                        'title' => 'Tambah Menu & Submenu',
                        'desc' => 'Buat menu utama atau submenu baru dengan menentukan label, ikon, route/URL tujuan, serta role mana saja yang dapat melihat menu tersebut.',
                    ],
                    [
                        'icon' => 'edit',
                        'title' => 'Ubah, Sembunyikan, & Urutkan',
                        'desc' => 'Edit label/ikon/hak akses menu, aktifkan atau sembunyikan visibilitas menu, dan geser urutan menu ke atas atau ke bawah.',
                    ],
                    [
                        'icon' => 'shield',
                        'title' => 'Perlindungan Menu Sistem Inti',
                        'desc' => 'Menu bawaan sistem (seperti Dashboard, Dosen, Rekognisi Dosen, Data Kepegawaian, Sumber Daya) dilindungi agar tidak terhapus atau salah dipindah menjadi submenu.',
                    ],
                    [
                        'icon' => 'users',
                        'title' => 'Dampak ke Role Operasional',
                        'desc' => 'Setelah disimpan, cache sidebar langsung diperbarui sehingga perubahan menu dan urutan otomatis berlaku pada sidebar role operasional.',
                    ],
                ],
            ],
            [
                'tag' => 'Konfigurasi UI',
                'title' => 'Mengatur Widget, Teks, & Banner Dashboard',
                'description' => 'Sesuaikan komponen tampilan dan konten teks halaman Dashboard operasional tanpa mengubah kode program.',
                'icon' => 'adjustments',
                'items' => [
                    [
                        'icon' => 'collection',
                        'title' => 'Kartu Kategori & Batas per Halaman',
                        'desc' => 'Pilih kartu kategori rekognisi yang diaktifkan, atur urutannya, tentukan kartu default, serta jumlah kartu per halaman (1–10).',
                    ],
                    [
                        'icon' => 'eye',
                        'title' => 'Visibilitas Widget Dashboard',
                        'desc' => 'Aktifkan atau nonaktifkan Kartu Statistik, Grafik Rekognisi, Panel Pengajuan Ditolak, Persentase Level, Kustomisasi Kartu Pengguna, dan Banner Pengumuman.',
                    ],
                    [
                        'icon' => 'document-text',
                        'title' => 'Kustomisasi Teks & Pengumuman',
                        'desc' => 'Ubah judul halaman, subjudul, judul grafik, judul panel, dan teks banner informasi (teks biasa aman tanpa HTML/JavaScript mentah).',
                    ],
                    [
                        'icon' => 'refresh',
                        'title' => 'Reset ke Pengaturan Default',
                        'desc' => 'Gunakan tombol Reset Default apabila Anda ingin mengembalikan seluruh konfigurasi UI Dashboard ke setelan awal sistem.',
                    ],
                ],
            ],
            [
                'tag' => 'Color',
                'title' => 'Mengatur Warna Background Halaman',
                'description' => 'Ubah warna latar belakang utama halaman operasional agar tampilan nyaman dan selaras dengan identitas fakultas.',
                'icon' => 'swatch',
                'items' => [
                    [
                        'icon' => 'swatch',
                        'title' => 'Pilih Preset atau Kode HEX',
                        'desc' => 'Buka menu Color, pilih warna preset yang tersedia atau masukkan kode warna HEX 6 digit yang valid (contoh: #F3F4F6).',
                    ],
                    [
                        'icon' => 'eye',
                        'title' => 'Cakupan Perubahan Terbatas',
                        'desc' => 'Pengaturan ini hanya mengubah warna latar belakang utama halaman operasional, tanpa mengubah warna sidebar maupun kartu/box konten.',
                    ],
                    [
                        'icon' => 'users',
                        'title' => 'Berlaku ke Seluruh Role',
                        'desc' => 'Setelah disimpan, warna background terbaru otomatis diterapkan pada halaman operasional Admin, Dosen, Tendik, dan Penanggung Jawab.',
                    ],
                    [
                        'icon' => 'refresh',
                        'title' => 'Kembalikan ke Warna Default',
                        'desc' => 'Klik tombol Reset ke Default kapan saja untuk mengembalikan latar belakang halaman ke warna standar sistem (#F3F4F6).',
                    ],
                ],
            ],
            [
                'tag' => 'Form Builder',
                'title' => 'Mengelola Section & Custom Fields Formulir',
                'description' => 'Tambahkan atau atur kolom isian tambahan (custom fields) pada 10 kategori bawaan maupun kategori rekognisi dinamis.',
                'icon' => 'clipboard',
                'items' => [
                    [
                        'icon' => 'layers',
                        'title' => 'Pilih Kategori & Kelola Section',
                        'desc' => 'Buka menu Form Builder di sidebar, pilih kategori rekognisi, lalu tambah, ubah, atau atur urutan section pengelompokan field.',
                    ],
                    [
                        'icon' => 'plus-circle',
                        'title' => '9+ Tipe Custom Field & Live Preview',
                        'desc' => 'Tersedia tipe text, textarea, number, year, date, select, radio, checkbox, dan url (serta tipe Upload Dokumen khusus kategori dinamis) lengkap dengan live preview.',
                    ],
                    [
                        'icon' => 'adjustments',
                        'title' => 'Atur Wajib Isi, Tabel, & Urutan',
                        'desc' => 'Tentukan label, placeholder, teks bantuan, status wajib diisi, tampil di tabel daftar, urutan field, serta aktif/nonaktif field.',
                    ],
                    [
                        'icon' => 'archive',
                        'title' => 'Arsipkan & Pulihkan Tanpa Hapus Data',
                        'desc' => 'Custom field yang tidak dipakai lagi diarsipkan (bukan dihapus permanen) sehingga nilai data pengajuan lama tetap aman dan field dapat dipulihkan.',
                    ],
                ],
            ],
            [
                'tag' => 'Kategori Dinamis',
                'title' => 'Menambah & Mengelola Jenis Rekognisi Dinamis',
                'description' => 'Perluas cakupan pencatatan melampaui 10 kategori bawaan dengan menambahkan jenis rekognisi baru secara dinamis.',
                'icon' => 'sparkles',
                'items' => [
                    [
                        'icon' => 'plus-circle',
                        'title' => 'Menu + Tambah Jenis Rekognisi',
                        'desc' => 'Buka Form Builder → + Tambah Jenis Rekognisi untuk membuat kategori baru lengkap dengan nama, slug, deskripsi, ikon, warna, dan urutan.',
                    ],
                    [
                        'icon' => 'clipboard',
                        'title' => 'Lengkapi Struktur Form Kategori',
                        'desc' => 'Setelah kategori dinamis dibuat, klik namanya pada submenu Form Builder untuk menambahkan section dan custom fields (termasuk tipe Upload Dokumen).',
                    ],
                    [
                        'icon' => 'users',
                        'title' => 'Otomatis Tersedia di Seluruh Role',
                        'desc' => 'Kategori dinamis yang aktif otomatis muncul di hub Rekognisi Dosen dan mendukung alur lengkap: Draft, Ajukan, Verifikasi, Komentar, Kolaborator, & Ekspor Excel.',
                    ],
                    [
                        'icon' => 'archive',
                        'title' => 'Arsipkan & Aktifkan Kembali',
                        'desc' => 'Kategori dinamis dapat diubah urutannya, diarsipkan agar tidak menerima input baru tanpa menghapus data historis, atau diaktifkan kembali kapan saja.',
                    ],
                ],
            ],
            [
                'tag' => 'Dampak & Selesai',
                'title' => 'Ringkasan Dampak Konfigurasi & Siap Digunakan',
                'description' => 'Pastikan setiap perubahan konfigurasi ditinjau dampaknya sebelum kembali ke operasional harian.',
                'icon' => 'check-circle',
                'items' => [
                    [
                        'icon' => 'globe',
                        'title' => 'Sinkronisasi Otomatis via Cache',
                        'desc' => 'Setiap penyimpanan di Manajemen Sidebar, Konfigurasi UI, Color, dan Form Builder otomatis memperbarui cache agar langsung tampil di seluruh role.',
                    ],
                    [
                        'icon' => 'shield',
                        'title' => 'Batasan Kewenangan Super Admin',
                        'desc' => 'Mode Super Admin tidak digunakan untuk menambah/memverifikasi data rekognisi harian atau mengubah role dosen; beralihlah ke Mode Admin untuk tugas tersebut.',
                    ],
                    [
                        'icon' => 'book',
                        'title' => 'Coba Tutorial Interaktif',
                        'desc' => 'Gunakan pilihan Panduan Pengguna (Interaktif) pada halaman Panduan ini untuk mencoba sorotan elemen langsung di halaman-halaman Super Admin.',
                    ],
                    [
                        'icon' => 'check-circle',
                        'title' => 'Siap Mengelola Sistem!',
                        'desc' => 'Anda telah memahami seluruh cara kerja Mode Super Admin. Klik Selesai di bawah untuk menutup panduan ini.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Daftar Tutorial Interaktif khusus Mode Super Admin.
     *
     * @return array<int, array<string, string>>
     */
    public static function interactiveTours(): array
    {
        return [
            [
                'id' => 'sa-dashboard-nav',
                'icon' => 'shield',
                'title' => 'Pengenalan Dashboard & Navigasi Super Admin',
                'badge' => '6 Langkah',
                'desc' => 'Kenali pengelompokan sidebar Super Admin, tombol Kembali ke Mode Admin, 4 kartu metrik, tabel formulir, status fitur, dan pintasan modul.',
            ],
            [
                'id' => 'sa-sidebar-menus',
                'icon' => 'layers',
                'title' => 'Panduan Manajemen Sidebar',
                'badge' => '6 Langkah',
                'desc' => 'Pelajari cara menambah menu utama & submenu, mengatur ikon, route whitelist, target role, urutan, visibilitas, serta proteksi menu sistem.',
            ],
            [
                'id' => 'sa-ui-settings',
                'icon' => 'adjustments',
                'title' => 'Panduan Konfigurasi UI Dashboard',
                'badge' => '7 Langkah',
                'desc' => 'Gunakan Live Preview, atur 6 toggle widget, batas & urutan kartu kategori, label teks, banner informasi, Simpan Konfigurasi, hingga Reset Default.',
            ],
            [
                'id' => 'sa-background-color',
                'icon' => 'swatch',
                'title' => 'Panduan Pengaturan Warna Background',
                'badge' => '4 Langkah',
                'desc' => 'Lihat pratinjau langsung, pilih warna preset atau kode HEX kustom, simpan perubahan ke seluruh role, atau kembalikan warna default sistem.',
            ],
            [
                'id' => 'sa-form-builder',
                'icon' => 'clipboard',
                'title' => 'Panduan Form Builder',
                'badge' => '8 Langkah',
                'desc' => 'Pahami pemilihan kategori, Live Preview, pengelolaan section, penambahan custom field (9+ tipe), urutan, proteksi field inti, serta arsip & pemulihan.',
            ],
            [
                'id' => 'sa-dynamic-categories',
                'icon' => 'sparkles',
                'title' => 'Panduan Jenis Rekognisi Dinamis',
                'badge' => '6 Langkah',
                'desc' => 'Pelajari cara membuat jenis rekognisi baru, mengatur slug/ikon/warna/urutan, mengelola formnya, mengarsipkan & mengaktifkan kembali, serta dampaknya ke role operasional.',
            ],
        ];
    }
}
