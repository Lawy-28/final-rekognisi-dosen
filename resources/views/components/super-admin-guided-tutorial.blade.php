@auth
@if (Auth::user()->isInSuperAdminMode())
<style>
    #sagt-highlight-box {
        position: fixed;
        z-index: 9998;
        pointer-events: none;
        border: 3px solid #D6A354;
        border-radius: 12px;
        box-shadow: 0 0 0 4px rgba(214, 163, 84, 0.25), 0 12px 28px rgba(22, 78, 74, 0.28);
        box-sizing: border-box;
        transition: opacity 0.15s ease;
        display: none;
    }
    #sagt-popover {
        position: fixed;
        z-index: 9999;
        width: 385px;
        max-width: calc(100vw - 28px);
        max-height: calc(100vh - 28px);
        background-color: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 16px;
        box-shadow: 0 22px 48px -12px rgba(15, 23, 42, 0.28), 0 4px 12px rgba(15, 23, 42, 0.08);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        display: none;
        overflow-y: auto;
        box-sizing: border-box;
    }
    #sagt-popover .sagt-progress-track {
        width: 100%;
        height: 4px;
        background-color: #E6F4F1;
        overflow: hidden;
    }
    #sagt-popover .sagt-progress-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #26736B 0%, #164E4A 100%);
        transition: width 0.25s ease;
    }
    #sagt-popover .sagt-btn-skip {
        padding: 7px 12px;
        font-size: 12.5px;
        font-weight: 600;
        color: #64748B;
        background: transparent;
        border: none;
        border-radius: 9px;
        cursor: pointer;
    }
    #sagt-popover .sagt-btn-skip:hover {
        background-color: #E2E8F0;
        color: #0F172A;
    }
    #sagt-popover .sagt-btn-prev {
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        background-color: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 9px;
        cursor: pointer;
    }
    #sagt-popover .sagt-btn-prev:hover {
        background-color: #F8FAFC;
        border-color: #94A3B8;
    }
    #sagt-popover .sagt-btn-next {
        padding: 7.5px 16px;
        font-size: 12.5px;
        font-weight: 600;
        color: #FFFFFF;
        background: linear-gradient(135deg, #26736B 0%, #164E4A 100%);
        border: none;
        border-radius: 9px;
        cursor: pointer;
    }
    #sagt-popover .sagt-btn-next:hover {
        filter: brightness(1.06);
    }
</style>

<script>
(function () {
    'use strict';

    const STORAGE_KEY = 'sa_guided_tutorial_state_v1';
    const VIEWPORT_MARGIN = 14;
    const HIGHLIGHT_PAD = 6;
    const POPOVER_GAP = 14;

    const TOURS = {
        'sa-dashboard-nav': {
            title: 'Pengenalan Dashboard & Navigasi Super Admin',
            steps: [
                {
                    route: @json(route('super-admin.dashboard')),
                    pathMatch: '/super-admin/dashboard',
                    selector: '#separator-sidebar ul, #separator-sidebar',
                    title: 'Sidebar Konfigurasi Super Admin',
                    desc: 'Seluruh menu Super Admin terpusat di sidebar ini dan terpisah menjadi kelompok KONFIGURASI SISTEM (Dashboard, Manajemen Sidebar, Konfigurasi UI, Color, Form Builder) serta INFORMASI & BANTUAN (Panduan). Navigasi ini terisolasi dari sidebar operasional agar pengaturan sistem tidak tercampur dengan operasional harian.'
                },
                {
                    route: @json(route('super-admin.dashboard')),
                    pathMatch: '/super-admin/dashboard',
                    selector: '.sa-command-bar',
                    title: 'Ringkasan Sesi & Kembali ke Mode Admin',
                    desc: 'Banner ini menampilkan tanggal sesi dan waktu pembaruan konfigurasi terakhir. Klik tombol "Kembali ke Mode Admin" di kanan (atau lewat dropdown profil kanan atas) untuk beralih kembali ke Mode Admin biasa tanpa logout apabila Anda ingin mengelola data dosen dan verifikasi rekognisi.'
                },
                {
                    route: @json(route('super-admin.dashboard')),
                    pathMatch: '/super-admin/dashboard',
                    selector: 'section[aria-label="Ringkasan Konfigurasi Sistem"], .sa-kpi-strip',
                    title: '4 Kartu Metrik Konfigurasi Sistem',
                    desc: 'Pantau kondisi konfigurasi secara real-time dalam satu baris: jumlah Menu Sidebar (aktif/nonaktif), Kategori Form (aktif & jumlah section), Custom Fields (aktif/nonaktif/arsip), serta total UI Settings yang sedang berjalan di aplikasi.'
                },
                {
                    route: @json(route('super-admin.dashboard')),
                    pathMatch: '/super-admin/dashboard',
                    selector: 'section[aria-label="Distribusi Formulir per Kategori"]',
                    title: 'Tabel Konfigurasi Formulir per Kategori',
                    desc: 'Tabel ini merangkum jumlah section, core fields, custom field aktif, dan status setiap kategori rekognisi. Klik "Atur" pada kolom Aksi untuk langsung membuka Form Builder kategori terkait, atau klik "Kelola Semua" di pojok kanan atas.'
                },
                {
                    route: @json(route('super-admin.dashboard')),
                    pathMatch: '/super-admin/dashboard',
                    selector: 'section[aria-label="Status Konfigurasi Tampilan Dashboard"]',
                    title: 'Status Fitur Dashboard, Perlindungan, & Rumus',
                    desc: 'Periksa status aktif/nonaktif tiap widget Dashboard operasional lalu klik "Ubah" untuk menuju Konfigurasi UI. Di bawah panel ini tersedia ringkasan Perlindungan Konfigurasi (menu bawaan, field inti, arsip) serta tombol "Rumus Persentase" sebagai acuan perhitungan level rekognisi Dashboard Dosen.'
                },
                {
                    route: @json(route('super-admin.dashboard')),
                    pathMatch: '/super-admin/dashboard',
                    selector: 'section[aria-label="Modul Konfigurasi Sistem"], #saSidebarPanduanLink',
                    title: 'Pintasan Modul Konfigurasi & Menu Panduan',
                    desc: 'Gunakan kartu modul ini sebagai pintasan cepat menuju Kelola Sidebar, UI Settings, atau Form Builder lengkap dengan ringkasan metriknya. Kapan saja ingin membuka Informasi Panduan atau Tutorial Interaktif lainnya, klik menu Panduan di sidebar kiri.'
                }
            ]
        },
        'sa-sidebar-menus': {
            title: 'Panduan Manajemen Sidebar',
            steps: [
                {
                    route: @json(route('super-admin.sidebar-menus.index')),
                    pathMatch: '/super-admin/sidebar-menus',
                    selector: 'section[aria-label="Statistik Menu Sidebar"], .sa-kpi-strip',
                    title: 'Ringkasan Statistik Menu Sidebar',
                    desc: 'Halaman Manajemen Sidebar mengatur navigasi sidebar operasional bagi Admin biasa, Dosen, Tendik, dan Penanggung Jawab. Baris statistik ini menampilkan jumlah Menu Utama, Total Submenu, Menu Aktif, dan Menu Disembunyikan saat ini.'
                },
                {
                    route: @json(route('super-admin.sidebar-menus.index')),
                    pathMatch: '/super-admin/sidebar-menus',
                    selector: 'main button[onclick*="openCreateModal(null)"], main .sa-btn-primary',
                    title: 'Menambahkan Menu Utama Baru',
                    desc: 'Klik "+ Tambah Menu" untuk membuka form pembuatan menu. Di dalamnya Anda dapat mengisi Nama Menu, memilih Ikon (Whitelist Aman), Urutan Tampilan, Tujuan Route Internal yang terdaftar di whitelist, memilih Visibilitas Role (kosongkan agar tampil untuk semua role), dan mengaktifkan status tampil. Tutorial ini tidak menyimpan perubahan otomatis.'
                },
                {
                    route: @json(route('super-admin.sidebar-menus.index')),
                    pathMatch: '/super-admin/sidebar-menus',
                    selector: '.sa-menu-table tbody tr.sa-row-parent:first-of-type .sa-order-badge, .sa-menu-table thead',
                    title: 'Mengatur Urutan Menu & Menambah Submenu',
                    desc: 'Gunakan tombol ▲ dan ▼ di kolom Urutan untuk menggeser posisi menu utama maupun submenu ke atas/bawah. Untuk membuat submenu di bawah menu tertentu, klik "+ Submenu" pada kolom Aksi baris menu induk (atau pilih Induk Menu saat menambah menu).'
                },
                {
                    route: @json(route('super-admin.sidebar-menus.index')),
                    pathMatch: '/super-admin/sidebar-menus',
                    selector: '.sa-menu-table',
                    title: 'Identitas Menu, Tujuan Route, & Target Role',
                    desc: 'Tabel ini menampilkan label & ikon menu, badge "Sistem" (bawaan) atau "Kustom", Tujuan Route/URL (atau "Grup Submenu" jika tanpa route langsung), serta Target Role ("Semua Role" atau role spesifik seperti Admin, Dosen, Tendik, Penanggung Jawab).'
                },
                {
                    route: @json(route('super-admin.sidebar-menus.index')),
                    pathMatch: '/super-admin/sidebar-menus',
                    selector: '.sa-menu-table tbody tr.sa-row-parent:first-of-type td:last-child, .sa-menu-table',
                    title: 'Edit, Visibilitas, & Perlindungan Menu Sistem',
                    desc: 'Klik "Edit" untuk mengubah label, ikon, route, atau role; klik "Sembunyikan"/"Tampilkan" untuk mengatur visibilitas menu tanpa menghapusnya; dan klik "Hapus" khusus pada menu kustom atau submenu. Menu bertanda "Sistem" dilindungi agar tidak dapat dihapus.'
                },
                {
                    route: @json(route('super-admin.sidebar-menus.index')),
                    pathMatch: '/super-admin/sidebar-menus',
                    selector: 'main .sa-governance-note',
                    title: 'Dampak ke Role Operasional & Batasan Keamanan',
                    desc: 'Setiap perubahan langsung memperbarui cache sidebar sehingga otomatis berlaku pada Admin biasa, Dosen, Tendik, dan Penanggung Jawab. Namun, menyembunyikan menu hanya mengubah tampilan navigasi—hak akses endpoint tetap dijaga middleware autentikasi dan otorisasi backend.'
                }
            ]
        },
        'sa-ui-settings': {
            title: 'Panduan Konfigurasi UI Dashboard',
            steps: [
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: 'section[aria-label="Pratinjau Tampilan Dashboard"]',
                    title: 'Pratinjau Tampilan Dashboard (Live Preview)',
                    desc: 'Area ini mensimulasikan perubahan Dashboard operasional (/home) secara langsung sebelum disimpan. Setiap kali Anda mengubah toggle widget, batas kartu, judul, atau teks banner di bawah, pratinjau langsung diperbarui tanpa memengaruhi pengguna terlebih dahulu.'
                },
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: 'section[aria-label="Visibilitas Fitur dan Komponen"]',
                    title: 'Visibilitas Fitur & Komponen (Bagian 01)',
                    desc: 'Gunakan sakelar Aktif/Nonaktif pada Bagian 01 untuk menampilkan atau menyembunyikan 6 komponen Dashboard: Kartu Statistik, Grafik Rekognisi Tahunan, Panel Pengajuan Ditolak, Panel Persentase Level (Dosen), Kustomisasi Kartu Pengguna, dan Banner Informasi Dashboard.'
                },
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: '#cardsPerPageInput',
                    title: 'Batas Kartu per Halaman & Default Panel Ditolak',
                    desc: 'Pada Bagian 02 (Konfigurasi Widget Dashboard), atur "Jumlah Kartu per Halaman (1–10)" untuk membatasi kartu statistik yang tampil per halaman, serta gunakan sakelar di sampingnya untuk menyembunyikan Panel Pengajuan Ditolak secara default bagi pengguna baru.'
                },
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: 'section[aria-label="Konfigurasi Widget Dashboard"] .sa-cards-table, section[aria-label="Konfigurasi Widget Dashboard"]',
                    title: 'Urutan, Ketersediaan, & Default Kartu Kategori',
                    desc: 'Pada tabel kartu kategori ini, ubah angka pada kolom "Urutan", centang "Tersedia / Aktif" agar kategori dapat dipakai pada Dashboard, dan centang "Terpilih Default" untuk menentukan kartu mana yang langsung tampil bagi pengguna operasional.'
                },
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: 'section[aria-label="Konten dan Label Halaman"]',
                    title: 'Konten, Label Halaman, & Banner Informasi (Bagian 03)',
                    desc: 'Bagian 03 digunakan untuk mengubah Judul & Subjudul Dashboard, Judul Grafik, Judul & Keterangan Panel Ditolak, Judul Persentase Level, serta Teks Banner Informasi (maks. 400 karakter). Sistem hanya menerima teks biasa dan menolak HTML/JavaScript mentah demi keamanan.'
                },
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: '.sa-save-bar',
                    title: 'Menyimpan Konfigurasi ke Seluruh Role',
                    desc: 'Setelah simulasi sesuai, klik "Simpan Konfigurasi" dan konfirmasi pada pop-up. Seluruh perubahan disimpan ke tabel ui_settings, cache otomatis disegarkan, dan tampilan Dashboard operasional Admin, Dosen, Tendik, serta Penanggung Jawab langsung berubah.'
                },
                {
                    route: @json(route('super-admin.ui-settings.index')),
                    pathMatch: '/super-admin/ui-settings',
                    selector: '.sa-reset-box',
                    title: 'Mengembalikan ke Pengaturan Bawaan (Reset Default)',
                    desc: 'Apabila ingin membatalkan seluruh kustomisasi UI, klik "Reset Default" pada kotak peringatan ini lalu konfirmasi. Tindakan ini mengembalikan seluruh widget, kartu kategori, dan label teks Dashboard ke nilai standar bawaan sistem.'
                }
            ]
        },
        'sa-background-color': {
            title: 'Panduan Pengaturan Warna Background',
            steps: [
                {
                    route: @json(route('super-admin.background-color.index')),
                    pathMatch: '/super-admin/background-color',
                    selector: '.sa-color-stack .sa-color-card:first-of-type',
                    title: 'Pratinjau Langsung Warna Background',
                    desc: 'Panel Pratinjau Langsung memperlihatkan simulasi warna latar belakang halaman operasional secara real-time. Pengaturan ini hanya mengubah background utama halaman—sidebar, kotak kartu, tabel, dan tombol tetap putih agar keterbacaan tetap nyaman.'
                },
                {
                    route: @json(route('super-admin.background-color.index')),
                    pathMatch: '/super-admin/background-color',
                    selector: '.sa-preset-grid',
                    title: 'Pilihan Warna Cepat (Preset)',
                    desc: 'Klik salah satu warna pada daftar Pilihan Warna Cepat (Preset) untuk mencobanya langsung di pratinjau. Preset yang sedang dipilih ditandai bingkai hijau tua dan kode HEX-nya otomatis tersinkronisasi.'
                },
                {
                    route: @json(route('super-admin.background-color.index')),
                    pathMatch: '/super-admin/background-color',
                    selector: '#bgHexInput, #bgColorPicker',
                    title: 'Warna Kustom (Color Picker & Kode HEX)',
                    desc: 'Jika membutuhkan warna di luar preset, klik pemilih warna (Color Picker) atau ketik kode warna HEX 6 digit yang valid (contoh: #F3F4F6) pada kolom ini. Sistem memvalidasi format HEX sebelum menyimpan.'
                },
                {
                    route: @json(route('super-admin.background-color.index')),
                    pathMatch: '/super-admin/background-color',
                    selector: 'form[action*="background-color"] .sa-btn-primary, .sa-btn-default',
                    title: 'Simpan Warna atau Kembalikan Default',
                    desc: 'Klik "Simpan Warna Background" untuk langsung menerapkan warna ke seluruh halaman operasional Admin, Dosen, Tendik, dan Penanggung Jawab. Gunakan tombol "Kembalikan Default (#F3F4F6)" di sisi kiri kapan saja untuk kembali ke warna standar sistem.'
                }
            ]
        },
        'sa-form-builder': {
            title: 'Panduan Form Builder',
            steps: [
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Ringkasan Kategori Formulir"]',
                    title: 'Memilih Kategori & Ringkasan Statistik Field',
                    desc: 'Pilih kategori rekognisi yang ingin diatur melalui submenu Form Builder di sidebar kiri (tersedia 10 kategori bawaan dan seluruh kategori dinamis). Panel ini menampilkan nama kategori aktif serta jumlah Total Field Aktif, Field Inti Sistem, Custom Field, dan Field Diarsipkan.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Pratinjau Formulir"]',
                    title: 'Live Preview Struktur Formulir',
                    desc: 'Area Pratinjau Formulir menampilkan simulasi read-only susunan section dan field persis seperti yang dilihat dosen saat mengisi formulir. Klik "Sembunyikan Preview" / "Tampilkan Preview" di kanan atas untuk meringkas layar saat menyusun field.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Pengelolaan Section Formulir"]',
                    title: 'Menambah & Mengelola Section Formulir (Bagian 01)',
                    desc: 'Section mengelompokkan field agar formulir rapi dan mudah diisi. Klik "+ Tambah Section" untuk membuat bagian baru (judul, deskripsi, urutan, status aktif), gunakan tombol ▲/▼ untuk mengubah urutan section, atau klik "Edit" pada kartu section.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Daftar Field Formulir"] .sa-btn-primary, section[aria-label="Daftar Field Formulir"]',
                    title: 'Menambahkan Custom Field Baru (Bagian 02)',
                    desc: 'Klik "+ Tambah Custom Field" untuk menambah kolom isian baru. Tersedia live preview, pilihan Section, 9 tipe input standar (text, textarea, number, year, date, select, radio, checkbox, url—plus tipe Upload Dokumen khusus kategori dinamis), placeholder, teks bantuan, wajib/opsional, dan opsi tampil di tabel.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Daftar Field Formulir"] .sa-field-table, section[aria-label="Daftar Field Formulir"]',
                    title: 'Urutan Field, Label, & Perlindungan Field Inti',
                    desc: 'Gunakan tombol ▲/▼ pada kolom Urutan untuk mengatur posisi field. Field bertanda "Inti" dilindungi sistem agar tidak dapat dihapus atau dinonaktifkan jika wajib, namun label dan placeholder-nya tetap dapat disesuaikan melalui tombol Edit.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Daftar Field Formulir"] .sa-field-table thead, section[aria-label="Daftar Field Formulir"]',
                    title: 'Aturan Wajib/Opsional, Visibilitas, & Kolom Tabel',
                    desc: 'Kolom "Aturan & Status" menampilkan apakah field bersifat Wajib atau Opsional, status Tampil atau Disembunyikan pada formulir, serta badge "Kolom Tabel" apabila nilai field juga ditampilkan di tabel daftar rekognisi operasional.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Daftar Field Formulir"] .sa-field-table tbody td:last-child > div:has(.sa-act-danger), section[aria-label="Daftar Field Formulir"] .sa-field-table tbody td:last-child > div:has(.sa-act-amber), section[aria-label="Daftar Field Formulir"] .sa-field-table tbody td:last-child > div:has(.sa-act-emerald), section[aria-label="Daftar Field Formulir"] .sa-field-table tbody tr:first-of-type td:last-child > div',
                    title: 'Edit, Nonaktifkan, & Arsipkan Field dengan Aman',
                    desc: 'Pada tombol aksi baris field: klik "Edit" (tersedia di semua field) untuk mengubah konfigurasi, "Nonaktifkan"/"Aktifkan" (tersedia pada field opsional & custom field; field inti wajib dilindungi), atau "Arsipkan" (muncul khusus pada custom field yang ditambahkan) agar nilai data pengajuan lama tetap aman di database.'
                },
                {
                    route: @json(route('super-admin.form-builder.publikasi')),
                    pathMatch: '/super-admin/form-builder/publikasi',
                    selector: 'section[aria-label="Arsip Custom Field"], section[aria-label="Ringkasan Kategori Formulir"] .sa-cat-stats',
                    title: 'Pemulihan Arsip & Dampak ke Pengajuan Operasional',
                    desc: 'Jika ada custom field yang diarsipkan, bagian Arsip Custom Field muncul di bawah tabel dengan tombol "Pulihkan". Setiap perubahan di Form Builder langsung memperbarui cache sehingga formulir Tambah, Edit, dan Detail seluruh role otomatis menyesuaikan tanpa merusak data historis.'
                }
            ]
        },
        'sa-dynamic-categories': {
            title: 'Panduan Jenis Rekognisi Dinamis',
            steps: [
                {
                    route: @json(route('super-admin.form-builder.categories.index')),
                    pathMatch: '/super-admin/form-builder/categories',
                    selector: 'section[aria-label="Daftar Jenis Rekognisi Dinamis Aktif"]',
                    title: 'Halaman Pengelolaan Jenis Rekognisi Dinamis',
                    desc: 'Diakses lewat Form Builder → "+ Tambah Jenis Rekognisi", halaman ini digunakan untuk membuat dan mengelola kategori rekognisi tambahan di luar 10 kategori bawaan. Seluruh section dan field kategori dinamis bebas dirancang oleh Super Admin.'
                },
                {
                    route: @json(route('super-admin.form-builder.categories.index')),
                    pathMatch: '/super-admin/form-builder/categories',
                    selector: '#btnOpenCreateCategoryModal',
                    title: 'Menambahkan Jenis Rekognisi Baru',
                    desc: 'Klik "+ Tambah Jenis Rekognisi" untuk membuka form kategori baru: isi Nama Jenis Rekognisi, Slug (opsional, otomatis dibuat bila kosong), Deskripsi Singkat, pilih Ikon, Warna Aksen, Urutan Tampil (min. 11), dan centang opsi tampil di dropdown "+ Rekognisi Dosen".'
                },
                {
                    route: @json(route('super-admin.form-builder.categories.index')),
                    pathMatch: '/super-admin/form-builder/categories',
                    selector: 'section[aria-label="Daftar Jenis Rekognisi Dinamis Aktif"] table, #btnOpenCreateCategoryModal',
                    title: 'Urutan, Visibilitas Dropdown, & Kelola Form',
                    desc: 'Jika daftar kategori dinamis masih kosong, mulai dengan mengklik "+ Tambah Jenis Rekognisi". Setelah kategori tersedia pada tabel daftar aktif, gunakan ▲/▼ untuk mengatur urutan, "Kelola Form" untuk menyusun section & custom field (termasuk Upload Dokumen maks. 10 MB/file), "Edit" untuk metadata/visibilitas dropdown, atau "Arsipkan".'
                },
                {
                    route: @json(route('super-admin.form-builder.categories.index')),
                    pathMatch: '/super-admin/form-builder/categories',
                    selector: 'section[aria-label="Arsip Jenis Rekognisi Dinamis"], section[aria-label="Daftar Jenis Rekognisi Dinamis Aktif"] .sa-act-amber, main .max-w-7xl > div.flex.items-center.justify-between > div.min-w-0',
                    title: 'Pengarsipan & Pengaktifan Kembali Kategori',
                    desc: 'Kategori dinamis yang tidak lagi dipakai dapat diarsipkan lewat tombol "Arsipkan" tanpa menghapus konfigurasi maupun riwayat pengajuan lama. Jika saat ini belum ada kategori yang diarsipkan, bagian "Arsip Jenis Rekognisi" (beserta tombol "Lihat Form" dan "Aktifkan Kembali") akan muncul otomatis di halaman ini setelah Anda mengarsipkan kategori.'
                },
                {
                    route: @json(route('super-admin.form-builder.categories.index')),
                    pathMatch: '/super-admin/form-builder/categories',
                    selector: 'section[aria-label="10 Kategori Rekognisi Bawaan"]',
                    title: 'Perlindungan 10 Kategori Rekognisi Bawaan',
                    desc: 'Bagian bawah menampilkan 10 kategori rekognisi bawaan yang dilindungi sistem sehingga tidak dapat diarsipkan atau dihapus. Anda tetap dapat mengklik salah satu kartu kategori tersebut sebagai pintasan menuju halaman Form Builder-nya.'
                },
                {
                    route: @json(route('super-admin.form-builder.categories.index')),
                    pathMatch: '/super-admin/form-builder/categories',
                    selector: '#saAddDynamicCategoryLink, #separator-sidebar',
                    title: 'Dampak Kategori Dinamis ke Role Operasional',
                    desc: 'Kategori dinamis yang aktif dan dicentang tampil di dropdown otomatis muncul pada menu Rekognisi Dosen untuk Admin biasa, Dosen, Tendik, dan Penanggung Jawab—mendukung penuh alur Draft, Ajukan, Verifikasi, Komentar, Kolaborator, hingga Ekspor Excel.'
                }
            ]
        }
    };

    let highlightEl = null;
    let popoverEl = null;
    let activeState = null;
    let currentTargetEl = null;
    let listenersAttached = false;
    let resizeObserver = null;
    let rafRepositionId = null;
    let settleRafId = null;
    let settleDeadline = 0;

    function loadState() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function saveState(state) {
        try {
            if (!state) {
                sessionStorage.removeItem(STORAGE_KEY);
            } else {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            }
        } catch (e) {}
    }

    function getViewportSize() {
        if (window.visualViewport) {
            return {
                vw: Math.round(window.visualViewport.width),
                vh: Math.round(window.visualViewport.height)
            };
        }
        return {
            vw: document.documentElement.clientWidth || window.innerWidth,
            vh: document.documentElement.clientHeight || window.innerHeight
        };
    }

    function ensureUi() {
        if (!highlightEl) {
            highlightEl = document.createElement('div');
            highlightEl.id = 'sagt-highlight-box';
            document.body.appendChild(highlightEl);
        }
        if (!popoverEl) {
            popoverEl = document.createElement('div');
            popoverEl.id = 'sagt-popover';
            popoverEl.setAttribute('role', 'dialog');
            popoverEl.setAttribute('aria-modal', 'false');
            popoverEl.innerHTML = `
                <div class="sagt-progress-track"><div class="sagt-progress-fill" id="sagt-progress-fill"></div></div>
                <div style="padding: 16px 18px 14px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px;">
                        <span id="sagt-badge" style="display: inline-block; background: #E6F4F1; color: #164E4A; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 9999px;"></span>
                        <button type="button" id="sagt-btn-close" aria-label="Tutup tutorial" style="border: none; background: transparent; color: #64748B; cursor: pointer; padding: 4px; border-radius: 6px; line-height: 1;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <h4 id="sagt-title" style="margin: 0 0 6px; font-size: 15px; font-weight: 700; color: #0F172A; line-height: 1.35;"></h4>
                    <p id="sagt-desc" style="margin: 0; font-size: 12.8px; color: #475569; line-height: 1.55;"></p>
                </div>
                <div style="padding: 11px 16px; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                    <button type="button" id="sagt-btn-skip" class="sagt-btn-skip">Lewati</button>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" id="sagt-btn-prev" class="sagt-btn-prev">Sebelumnya</button>
                        <button type="button" id="sagt-btn-next" class="sagt-btn-next">Selanjutnya</button>
                    </div>
                </div>
            `;
            document.body.appendChild(popoverEl);

            popoverEl.querySelector('#sagt-btn-close').addEventListener('click', stop);
            popoverEl.querySelector('#sagt-btn-skip').addEventListener('click', stop);
            popoverEl.querySelector('#sagt-btn-prev').addEventListener('click', prev);
            popoverEl.querySelector('#sagt-btn-next').addEventListener('click', next);
        }
    }

    function findTarget(selector) {
        if (!selector) return null;
        try {
            const parts = selector.split(',').map(s => s.trim()).filter(Boolean);
            for (const part of parts) {
                const el = document.querySelector(part);
                if (el) {
                    const rect = el.getBoundingClientRect();
                    if (rect.width > 0 && rect.height > 0) return el;
                }
            }
        } catch (e) {}
        return null;
    }

    function isElementComfortableInViewport(el) {
        if (!el) return true;
        const { vw, vh } = getViewportSize();
        const r = el.getBoundingClientRect();
        return r.top >= VIEWPORT_MARGIN && r.bottom <= (vh - VIEWPORT_MARGIN) && r.left >= 0 && r.right <= vw;
    }

    function positionElements(targetEl) {
        if (!popoverEl || !highlightEl) return;

        const { vw, vh } = getViewportSize();
        popoverEl.style.display = 'block';
        popoverEl.style.visibility = 'visible';
        popoverEl.style.opacity = '1';

        const popRect = popoverEl.getBoundingClientRect();
        const popW = popRect.width || Math.min(385, vw - VIEWPORT_MARGIN * 2);
        const popH = popRect.height || 190;

        if (!targetEl || !document.body.contains(targetEl)) {
            highlightEl.style.display = 'none';
            popoverEl.style.left = Math.max(VIEWPORT_MARGIN, Math.round((vw - popW) / 2)) + 'px';
            popoverEl.style.top = Math.max(VIEWPORT_MARGIN, Math.round((vh - popH) / 2)) + 'px';
            return;
        }

        const rect = targetEl.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) {
            highlightEl.style.display = 'none';
            popoverEl.style.left = Math.max(VIEWPORT_MARGIN, Math.round((vw - popW) / 2)) + 'px';
            popoverEl.style.top = Math.max(VIEWPORT_MARGIN, Math.round((vh - popH) / 2)) + 'px';
            return;
        }

        // Clamp kotak highlight ke area viewport yang terlihat agar tidak meluap atau terpotong aneh
        const visTop = Math.max(4, Math.min(vh - 8, rect.top - HIGHLIGHT_PAD));
        const visLeft = Math.max(4, Math.min(vw - 8, rect.left - HIGHLIGHT_PAD));
        const visRight = Math.max(visLeft + 8, Math.min(vw - 4, rect.right + HIGHLIGHT_PAD));
        const visBottom = Math.max(visTop + 8, Math.min(vh - 4, rect.bottom + HIGHLIGHT_PAD));

        const isOutOfView = rect.bottom < 4 || rect.top > vh - 4 || rect.right < 4 || rect.left > vw - 4;
        if (isOutOfView) {
            highlightEl.style.display = 'none';
        } else {
            highlightEl.style.display = 'block';
            highlightEl.style.top = Math.round(visTop) + 'px';
            highlightEl.style.left = Math.round(visLeft) + 'px';
            highlightEl.style.width = Math.round(visRight - visLeft) + 'px';
            highlightEl.style.height = Math.round(visBottom - visTop) + 'px';
        }

        // Penempatan pop-up adaptif: uji ruang bawah -> atas -> kanan -> kiri -> posisi aman kanan-bawah
        const clampX = (x) => Math.max(VIEWPORT_MARGIN, Math.min(vw - popW - VIEWPORT_MARGIN, x));
        const clampY = (y) => Math.max(VIEWPORT_MARGIN, Math.min(vh - popH - VIEWPORT_MARGIN, y));

        const spaceBelow = vh - visBottom - VIEWPORT_MARGIN;
        const spaceAbove = visTop - VIEWPORT_MARGIN;
        const spaceRight = vw - visRight - VIEWPORT_MARGIN;
        const spaceLeft = visLeft - VIEWPORT_MARGIN;

        let top;
        let left;

        if (!isOutOfView && spaceBelow >= popH + POPOVER_GAP) {
            top = visBottom + POPOVER_GAP;
            left = clampX(visLeft);
        } else if (!isOutOfView && spaceAbove >= popH + POPOVER_GAP) {
            top = visTop - popH - POPOVER_GAP;
            left = clampX(visLeft);
        } else if (!isOutOfView && spaceRight >= popW + POPOVER_GAP) {
            top = clampY(visTop);
            left = visRight + POPOVER_GAP;
        } else if (!isOutOfView && spaceLeft >= popW + POPOVER_GAP) {
            top = clampY(visTop);
            left = visLeft - popW - POPOVER_GAP;
        } else {
            // Fallback aman saat elemen target besar atau layar terbatas (pojok kanan-bawah viewport)
            top = clampY(vh - popH - VIEWPORT_MARGIN);
            left = clampX(vw - popW - VIEWPORT_MARGIN);
        }

        popoverEl.style.top = Math.round(clampY(top)) + 'px';
        popoverEl.style.left = Math.round(clampX(left)) + 'px';
    }

    function scheduleReposition() {
        if (!activeState) return;
        if (rafRepositionId !== null) return;
        rafRepositionId = requestAnimationFrame(function () {
            rafRepositionId = null;
            if (!activeState) return;
            const tour = TOURS[activeState.tourId];
            if (!tour) return;
            const step = tour.steps[activeState.stepIndex];
            if (!step) return;
            currentTargetEl = findTarget(step.selector);
            positionElements(currentTargetEl);
        });
    }

    function stopSettleLoop() {
        if (settleRafId !== null) {
            cancelAnimationFrame(settleRafId);
            settleRafId = null;
        }
    }

    function startSettleLoop(selector) {
        stopSettleLoop();
        settleDeadline = performance.now() + 1000;
        let lastTop = null;
        let lastLeft = null;
        let stableFrames = 0;

        function tick(now) {
            if (!activeState) {
                settleRafId = null;
                return;
            }
            const el = findTarget(selector);
            currentTargetEl = el;
            positionElements(el);

            if (el) {
                const r = el.getBoundingClientRect();
                if (lastTop !== null && Math.abs(r.top - lastTop) < 0.5 && Math.abs(r.left - lastLeft) < 0.5) {
                    stableFrames += 1;
                } else {
                    stableFrames = 0;
                }
                lastTop = r.top;
                lastLeft = r.left;
            } else {
                stableFrames += 1;
            }

            if (stableFrames >= 4 || now >= settleDeadline) {
                settleRafId = null;
                return;
            }
            settleRafId = requestAnimationFrame(tick);
        }

        settleRafId = requestAnimationFrame(tick);
    }

    function onGlobalScrollOrResize() {
        scheduleReposition();
    }

    function onSidebarManualClick(e) {
        if (!activeState) return;
        const link = e.target && e.target.closest ? e.target.closest('#separator-sidebar a.sidebar-link') : null;
        if (link) {
            // Pengguna memilih menu sidebar secara manual: hentikan tutorial agar tidak terjadi redirect balik
            stop();
        }
    }

    function onKeyDown(e) {
        if (e.key === 'Escape' && activeState) {
            stop();
        }
    }

    function attachDynamicListeners() {
        if (listenersAttached) return;
        listenersAttached = true;

        window.addEventListener('scroll', onGlobalScrollOrResize, { capture: true, passive: true });
        window.addEventListener('resize', onGlobalScrollOrResize, { passive: true });
        window.addEventListener('scrollend', onGlobalScrollOrResize, { capture: true, passive: true });
        document.addEventListener('click', onSidebarManualClick, true);
        document.addEventListener('keydown', onKeyDown);

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', onGlobalScrollOrResize, { passive: true });
            window.visualViewport.addEventListener('scroll', onGlobalScrollOrResize, { passive: true });
        }

        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(function () {
                scheduleReposition();
            });
            const sidebar = document.getElementById('separator-sidebar');
            const mainEl = document.querySelector('main');
            if (sidebar) resizeObserver.observe(sidebar);
            if (mainEl) resizeObserver.observe(mainEl);
        }
    }

    function detachDynamicListeners() {
        stopSettleLoop();
        if (rafRepositionId !== null) {
            cancelAnimationFrame(rafRepositionId);
            rafRepositionId = null;
        }
        if (resizeObserver) {
            try { resizeObserver.disconnect(); } catch (e) {}
            resizeObserver = null;
        }
        if (!listenersAttached) return;
        listenersAttached = false;

        window.removeEventListener('scroll', onGlobalScrollOrResize, true);
        window.removeEventListener('resize', onGlobalScrollOrResize);
        window.removeEventListener('scrollend', onGlobalScrollOrResize, true);
        document.removeEventListener('click', onSidebarManualClick, true);
        document.removeEventListener('keydown', onKeyDown);

        if (window.visualViewport) {
            window.visualViewport.removeEventListener('resize', onGlobalScrollOrResize);
            window.visualViewport.removeEventListener('scroll', onGlobalScrollOrResize);
        }
    }

    function renderCurrent() {
        if (!activeState) return;
        const tour = TOURS[activeState.tourId];
        if (!tour || !tour.steps || tour.steps.length === 0) {
            stop();
            return;
        }

        const idx = Math.max(0, Math.min(activeState.stepIndex, tour.steps.length - 1));
        activeState.stepIndex = idx;

        const step = tour.steps[idx];
        const currentPath = window.location.pathname;
        if (step.pathMatch && !currentPath.startsWith(step.pathMatch)) {
            activeState.expectingNavigation = true;
            saveState(activeState);
            window.location.href = step.route;
            return;
        }

        activeState.expectingNavigation = false;
        saveState(activeState);

        ensureUi();
        attachDynamicListeners();

        const pct = Math.round(((idx + 1) / tour.steps.length) * 100);
        popoverEl.querySelector('#sagt-progress-fill').style.width = pct + '%';
        popoverEl.querySelector('#sagt-badge').textContent = `Langkah ${idx + 1} dari ${tour.steps.length}`;
        popoverEl.querySelector('#sagt-title').textContent = step.title;
        popoverEl.querySelector('#sagt-desc').textContent = step.desc;

        const prevBtn = popoverEl.querySelector('#sagt-btn-prev');
        const nextBtn = popoverEl.querySelector('#sagt-btn-next');
        const skipBtn = popoverEl.querySelector('#sagt-btn-skip');

        prevBtn.style.display = idx > 0 ? 'inline-block' : 'none';
        skipBtn.style.display = idx === tour.steps.length - 1 ? 'none' : 'inline-block';
        nextBtn.textContent = idx === tour.steps.length - 1 ? 'Selesai' : 'Selanjutnya';

        const targetEl = findTarget(step.selector);
        currentTargetEl = targetEl;

        if (resizeObserver && targetEl) {
            try { resizeObserver.observe(targetEl); } catch (e) {}
        }

        if (targetEl && !isElementComfortableInViewport(targetEl) && typeof targetEl.scrollIntoView === 'function') {
            try {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
            } catch (e) {
                targetEl.scrollIntoView(true);
            }
        }

        // Tampilkan & sinkronkan posisi secara kontinyu hingga smooth scroll & layout benar-benar stabil
        positionElements(targetEl);
        startSettleLoop(step.selector);
    }

    function start(tourId) {
        if (!TOURS[tourId]) return;
        activeState = { tourId: tourId, stepIndex: 0, expectingNavigation: false };
        saveState(activeState);
        renderCurrent();
    }

    function next() {
        if (!activeState) return;
        const tour = TOURS[activeState.tourId];
        if (!tour) { stop(); return; }
        if (activeState.stepIndex < tour.steps.length - 1) {
            activeState.stepIndex += 1;
            activeState.expectingNavigation = false;
            saveState(activeState);
            renderCurrent();
        } else {
            stop();
        }
    }

    function prev() {
        if (!activeState) return;
        if (activeState.stepIndex > 0) {
            activeState.stepIndex -= 1;
            activeState.expectingNavigation = false;
            saveState(activeState);
            renderCurrent();
        }
    }

    function stop() {
        activeState = null;
        currentTargetEl = null;
        saveState(null);
        detachDynamicListeners();
        if (highlightEl) highlightEl.style.display = 'none';
        if (popoverEl) popoverEl.style.display = 'none';
    }

    window.SuperAdminTutorial = {
        start: start,
        next: next,
        prev: prev,
        stop: stop,
        reposition: scheduleReposition,
        tours: Object.keys(TOURS)
    };

    document.addEventListener('DOMContentLoaded', function () {
        const saved = loadState();
        if (!saved || !TOURS[saved.tourId]) {
            return;
        }
        const tour = TOURS[saved.tourId];
        const step = tour.steps[saved.stepIndex];
        if (!step) {
            stop();
            return;
        }
        const currentPath = window.location.pathname;
        // Jika halaman saat ini tidak sesuai langkah aktif DAN bukan hasil navigasi otomatis tutorial,
        // berarti pengguna berpindah halaman manual -> hentikan tutorial agar tidak menjebak pengguna.
        if (step.pathMatch && !currentPath.startsWith(step.pathMatch) && !saved.expectingNavigation) {
            stop();
            return;
        }
        activeState = saved;
        renderCurrent();
    });
})();
</script>
@endif
@endauth
