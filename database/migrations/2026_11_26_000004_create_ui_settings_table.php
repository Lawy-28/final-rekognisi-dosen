<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ui_settings')) {
            Schema::create('ui_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('group', 50)->index();
                $table->string('label', 120);
                $table->text('value')->nullable();
                $table->string('type', 20)->default('string');
                $table->string('description', 255)->nullable();
                $table->string('affected_area', 120)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            // Group: dashboard_widgets
            [
                'key' => 'dashboard.enabled_cards',
                'group' => 'dashboard_widgets',
                'label' => 'Kartu Kategori Aktif & Urutan',
                'value' => json_encode([
                    'rekognisi',
                    'publikasi',
                    'hki',
                    'penelitian',
                    'pengabdian',
                    'rekognisi_lainnya',
                    'visiting_lecture',
                    'penghargaan',
                    'sertifikasi',
                    'anggota_profesi',
                ]),
                'type' => 'json',
                'description' => 'Menentukan kartu statistik rekognisi yang tersedia pada dashboard beserta urutan tampilannya.',
                'affected_area' => 'Dashboard — Kartu Statistik',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.default_selected_cards',
                'group' => 'dashboard_widgets',
                'label' => 'Kartu Terpilih Default',
                'value' => json_encode(['rekognisi', 'publikasi', 'hki', 'penelitian', 'pengabdian']),
                'type' => 'json',
                'description' => 'Kartu statistik default yang langsung ditampilkan pada halaman pertama dashboard.',
                'affected_area' => 'Dashboard — Kartu Statistik',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.cards_per_page',
                'group' => 'dashboard_widgets',
                'label' => 'Jumlah Kartu per Halaman',
                'value' => '5',
                'type' => 'integer',
                'description' => 'Jumlah maksimal kartu statistik yang ditampilkan per halaman pada grid dashboard (1–10).',
                'affected_area' => 'Dashboard — Grid Kartu Statistik',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.default_hide_rejected',
                'group' => 'dashboard_widgets',
                'label' => 'Sembunyikan Pengajuan Ditolak Secara Default',
                'value' => '0',
                'type' => 'boolean',
                'description' => 'Jika aktif, panel Pengajuan Ditolak tersembunyi secara awal bagi pengguna yang belum mengatur preferensi lokal.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
                'is_active' => true,
            ],

            // Group: feature_visibility
            [
                'key' => 'dashboard.show_stat_cards',
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Kartu Statistik Dashboard',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Mengaktifkan atau menonaktifkan seluruh bagian kartu ringkasan rekognisi disetujui di dashboard.',
                'affected_area' => 'Dashboard — Bagian Kartu Ringkasan',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.show_chart',
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Grafik Rekognisi',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Mengaktifkan atau menonaktifkan widget grafik batang tahunan rekognisi pada dashboard.',
                'affected_area' => 'Dashboard — Grafik Rekognisi',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.show_rejected_widget',
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Panel Pengajuan Ditolak',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Mengaktifkan atau menonaktifkan panel ringkasan statistik pengajuan yang ditolak.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.show_level_percentage_widget',
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Persentase Level Rekognisi',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Mengaktifkan atau menonaktifkan widget grafik persentase level rekognisi untuk akun Dosen.',
                'affected_area' => 'Dashboard — Panel Persentase Level',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.allow_user_card_customization',
                'group' => 'feature_visibility',
                'label' => 'Izinkan Pengguna Memilih Kategori Kartu',
                'value' => '1',
                'type' => 'boolean',
                'description' => 'Menampilkan tombol Pilih Kategori agar pengguna dapat menyesuaikan pilihan kartu dari daftar yang diizinkan.',
                'affected_area' => 'Dashboard — Tombol Pilih Kategori',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.show_announcement',
                'group' => 'feature_visibility',
                'label' => 'Tampilkan Banner Informasi Dashboard',
                'value' => '0',
                'type' => 'boolean',
                'description' => 'Menampilkan kotak informasi atau pengumuman tambahan di bagian atas halaman dashboard.',
                'affected_area' => 'Dashboard — Banner Informasi',
                'is_active' => true,
            ],

            // Group: page_content
            [
                'key' => 'dashboard.page_title',
                'group' => 'page_content',
                'label' => 'Judul Halaman Dashboard',
                'value' => 'Dashboard',
                'type' => 'string',
                'description' => 'Judul utama yang tampil pada header navbar halaman Dashboard.',
                'affected_area' => 'Dashboard — Header Navbar',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.page_description',
                'group' => 'page_content',
                'label' => 'Subjudul / Deskripsi Dashboard',
                'value' => 'Pantau dan kelola data dosen secara efisien',
                'type' => 'string',
                'description' => 'Deskripsi singkat di bawah judul utama halaman Dashboard.',
                'affected_area' => 'Dashboard — Header Navbar',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.chart_title',
                'group' => 'page_content',
                'label' => 'Judul Grafik Rekognisi',
                'value' => 'Grafik Rekognisi',
                'type' => 'string',
                'description' => 'Judul yang ditampilkan pada panel grafik batang rekognisi.',
                'affected_area' => 'Dashboard — Panel Grafik',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.rejected_title',
                'group' => 'page_content',
                'label' => 'Judul Panel Pengajuan Ditolak',
                'value' => 'Pengajuan Ditolak',
                'type' => 'string',
                'description' => 'Judul pada panel ringkasan pengajuan ditolak.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.rejected_description',
                'group' => 'page_content',
                'label' => 'Keterangan Panel Pengajuan Ditolak',
                'value' => 'Berikut adalah statistik pengajuan yang ditolak. Anda dapat melihat detailnya pada halaman masing-masing kategori.',
                'type' => 'text',
                'description' => 'Teks keterangan di bagian bawah panel Pengajuan Ditolak.',
                'affected_area' => 'Dashboard — Panel Pengajuan Ditolak',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.level_stats_title',
                'group' => 'page_content',
                'label' => 'Judul Panel Persentase Level',
                'value' => 'Persentase Level Rekognisi',
                'type' => 'string',
                'description' => 'Judul pada panel grafik persentase level rekognisi.',
                'affected_area' => 'Dashboard — Panel Persentase Level',
                'is_active' => true,
            ],
            [
                'key' => 'dashboard.announcement_text',
                'group' => 'page_content',
                'label' => 'Teks Banner Informasi Dashboard',
                'value' => '',
                'type' => 'text',
                'description' => 'Pesan informasi atau pengantar singkat yang tampil saat Banner Informasi diaktifkan.',
                'affected_area' => 'Dashboard — Banner Informasi',
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $item) {
            if (!DB::table('ui_settings')->where('key', $item['key'])->exists()) {
                DB::table('ui_settings')->insert(array_merge($item, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ui_settings');
    }
};
