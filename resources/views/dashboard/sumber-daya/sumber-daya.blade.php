<x-header></x-header>

<script>
    $(document).ready(function() {
        $('#search').on('keyup', function() {
            let query = $(this).val().trim();
            if (query !== "") {
                searchDataSumberDaya(query);
            } else {
                window.location.reload();
            }
        });

    });

    function getPanduanCardHtml() {
        return `
            <div id="cardPanduanWebsite" class="sd-panduan-card">
                <div class="sd-panduan-banner">
                    <span class="sd-panduan-badge">PANDUAN</span>
                    <div class="sd-panduan-banner-copy">
                        <h4>Kelola Data Rekognisi Dosen Secara Mudah &amp; Efisien</h4>
                        <p>Fakultas Teknologi Informasi Universitas YARSI</p>
                    </div>
                    <div class="sd-panduan-banner-art">
                        <img src="{{ asset('assets/images/hero.png') }}" alt="Ilustrasi Panduan Website" class="sd-panduan-hero-img" />
                    </div>
                </div>
                <div class="sd-panduan-content">
                    <div>
                        <h3 class="sd-panduan-title">Panduan Penggunaan Website</h3>
                        <p class="sd-panduan-desc">Pelajari cara menggunakan fitur dan layanan website Rekognisi Dosen.</p>
                    </div>
                    <button type="button" onclick="openPanduanChooserModal()" class="sd-panduan-btn">
                        <svg style="width: 15px; height: 15px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>Lihat Panduan</span>
                    </button>
                </div>
            </div>
        `;
    }

    @php
        $panduanUser = Auth::user();
        $panduanRole = $panduanUser?->role ?? 'dosen';

        $panduanByRole = [
            'admin' => [
                'card_desc' => 'Ringkasan 8 langkah pengelolaan dosen & role, data kepegawaian, 10+ kategori rekognisi, verifikasi lintas prodi, sumber daya, hingga ekspor laporan.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen (Admin)',
                        'description' => 'Panduan ringkas pengelolaan sistem rekognisi, data dosen, verifikasi lintas program studi, dan pelaporan capaian.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'chart', 'title' => 'Dashboard & Statistik Level', 'desc' => 'Pantau grafik statistik 10+ kategori rekognisi, filter Jenis, Level, dan Tahun, serta tabel persentase capaian.'],
                            ['icon' => 'users', 'title' => 'Kontrol Penuh Operasional', 'desc' => 'Kelola data master dosen, penetapan role pengguna, data kepegawaian, serta pengajuan lintas prodi.'],
                            ['icon' => 'shield', 'title' => 'Verifikasi & Arsip Terpadu', 'desc' => 'Periksa bukti pendukung, setujui atau tolak pengajuan dengan alasan penolakan, dan kelola dokumen resmi.'],
                            ['icon' => 'table', 'title' => 'Ekspor Laporan Excel', 'desc' => 'Unduh rekap data dosen, rekognisi per kategori, detail persentase level, dan kepegawaian (.xlsx).'],
                        ],
                    ],
                    [
                        'tag' => 'Dosen & Role',
                        'title' => 'Kelola Data Dosen, Role, & Visi Misi',
                        'description' => 'Atur data master dosen, penetapan kewenangan role pengguna, serta informasi Visi Misi pada sidebar.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'users', 'title' => 'Menu Dosen', 'desc' => 'Tambah, ubah, cari, hapus, dan ekspor data master dosen termasuk NIP, fakultas, prodi, dan kontak.'],
                            ['icon' => 'key', 'title' => 'Penetapan Role Pengguna', 'desc' => 'Atur atau ubah role akun dosen menjadi Dosen, Penanggung Jawab (PJ), atau Tenaga Kependidikan (Tendik).'],
                            ['icon' => 'building', 'title' => 'Menu Visi Misi', 'desc' => 'Tambahkan, perbarui, atau hapus poin Visi dan Misi fakultas yang tampil pada halaman publik.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Sistem', 'desc' => 'Pantau lonceng notifikasi di navbar untuk setiap pengajuan baru yang menunggu pemeriksaan.'],
                        ],
                    ],
                    [
                        'tag' => 'Kepegawaian',
                        'title' => 'Pengelolaan Data Kepegawaian Dosen',
                        'description' => 'Pantau kelengkapan administrasi dan kelola berkas kepegawaian seluruh dosen secara terpusat.',
                        'icon' => 'briefcase',
                        'items' => [
                            ['icon' => 'clipboard', 'title' => 'Pantau Status Kelengkapan', 'desc' => 'Filter daftar dosen berdasarkan status Lengkap atau Belum Lengkap serta pencarian cepat data kepegawaian.'],
                            ['icon' => 'edit', 'title' => 'Lihat & Perbarui Data', 'desc' => 'Buka detail kepegawaian dosen untuk memperbarui informasi kepegawaian, nomor serdos, JFA, dan keterangan.'],
                            ['icon' => 'paperclip', 'title' => 'Dokumen & Pas Foto', 'desc' => 'Unggah, unduh, atau hapus dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto khusus kepegawaian.'],
                            ['icon' => 'document-report', 'title' => 'Ekspor Excel Kepegawaian', 'desc' => 'Cetak rekap data kepegawaian seluruh dosen ke format Excel (.xlsx) langsung dari halaman Data Kepegawaian.'],
                        ],
                    ],
                    [
                        'tag' => 'Rekognisi & Bukti',
                        'title' => 'Kelola 10+ Kategori Rekognisi & Bukti',
                        'description' => 'Catat dan kelola seluruh kategori rekognisi dosen beserta berkas bukti pendukung dan kolaborator.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Akses Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, serta kategori dinamis.'],
                            ['icon' => 'globe', 'title' => 'Tingkat & Filter Data', 'desc' => 'Tentukan tingkat Wilayah/Regional, Nasional, atau Internasional dan gunakan filter status, tahun, serta tingkat.'],
                            ['icon' => 'upload', 'title' => 'Unggah, Unduh, & Hapus Bukti', 'desc' => 'Format bukti rekognisi: PDF, JPG, JPEG, atau PNG (maks. 5 MB), lengkap dengan isi Nama File otomatis & ukuran file (KB/MB).'],
                            ['icon' => 'user-group', 'title' => 'Kolaborator & Status Klaim', 'desc' => 'Tambahkan rekan dosen sebagai kolaborator dan pantau status klaim kolaborasi pada halaman Detail.'],
                        ],
                    ],
                    [
                        'tag' => 'Verifikasi',
                        'title' => 'Verifikasi Pengajuan, Komentar, & Penolakan',
                        'description' => 'Lakukan verifikasi pengajuan lintas prodi dengan catatan masukan dan alasan penolakan yang transparan.',
                        'icon' => 'check-badge',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Periksa Halaman Detail', 'desc' => 'Buka detail pengajuan berstatus Diajukan untuk meninjau rincian data, custom field, dan berkas bukti.'],
                            ['icon' => 'check-circle', 'title' => 'Setujui Rekognisi', 'desc' => 'Klik Setujui Rekognisi untuk mengubah status menjadi Disetujui dan mengirim notifikasi otomatis ke dosen.'],
                            ['icon' => 'exclamation', 'title' => 'Tolak dengan Alasan Wajib', 'desc' => 'Saat menolak pengajuan, isi kolom Alasan Penolakan pada pop-up; alasan otomatis tampil ber-badge merah di panel Komentar.'],
                            ['icon' => 'chat', 'title' => 'Komentar Masukan', 'desc' => 'Tambahkan komentar biasa kapan saja untuk berdiskusi atau memberi catatan perbaikan tanpa mengubah status.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya',
                        'title' => 'Kelola Dokumen & Template Sumber Daya',
                        'description' => 'Sediakan template surat tugas, pedoman, dan berkas resmi fakultas yang dapat diakses seluruh pengguna.',
                        'icon' => 'folder',
                        'items' => [
                            ['icon' => 'upload', 'title' => 'Unggah Sumber Daya', 'desc' => 'Unggah dokumen berformat PDF, DOC, DOCX, JPG, JPEG, PNG, atau WEBP (maks. 5 MB) melalui tombol Unggah Sumber Daya.'],
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Langsung', 'desc' => 'Klik Preview pada kartu dokumen untuk meninjau file PDF, Word (DOCX), dan gambar langsung di modal.'],
                            ['icon' => 'download', 'title' => 'Unduh & Hapus Dokumen', 'desc' => 'Unduh berkas kapan saja atau hapus dokumen yang sudah tidak berlaku dengan konfirmasi keamanan.'],
                            ['icon' => 'search', 'title' => 'Pencarian Cepat', 'desc' => 'Gunakan kolom Cari Sumber Daya untuk menyaring dokumen berdasarkan nama file secara cepat.'],
                        ],
                    ],
                    [
                        'tag' => 'Ekspor & Sistem',
                        'title' => 'Ekspor Laporan & Mode Super Admin',
                        'description' => 'Manfaatkan fitur ekspor menyeluruh dan pengaturan tampilan sistem khusus bagi Admin berwenang.',
                        'icon' => 'cog',
                        'items' => [
                            ['icon' => 'document-report', 'title' => 'Ekspor Excel Lengkap', 'desc' => 'Ekspor data per kategori rekognisi, rekap Rekognisi Dosen, serta tabel detail level persentase dari Dashboard.'],
                            ['icon' => 'adjustments', 'title' => 'Mode Super Admin (Jika Berwenang)', 'desc' => 'Akun Admin dengan izin Super Admin dapat beralih mode untuk mengatur Sidebar Dinamis, Pengaturan UI, dan Warna Background.'],
                            ['icon' => 'collection', 'title' => 'Form Builder & Kategori Dinamis', 'desc' => 'Melalui Mode Super Admin, atur custom field form dan kelola kategori rekognisi dinamis sesuai kebutuhan fakultas.'],
                            ['icon' => 'lock', 'title' => 'Isolasi Mode & Keamanan Sesi', 'desc' => 'Mode Super Admin terisolasi dari operasional harian; sistem juga menerapkan batas satu sesi aktif per akun.'],
                        ],
                    ],
                    [
                        'tag' => 'Selesai',
                        'title' => 'Siap Mengelola Website Rekognisi Dosen',
                        'description' => 'Seluruh fitur utama untuk peran Admin telah dirangkum dan siap digunakan untuk operasional harian.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'clipboard', 'title' => 'Alur Verifikasi Terstruktur', 'desc' => 'Draft → Diajukan → Disetujui / Ditolak (dengan Alasan Penolakan) memastikan data tervalidasi rapi.'],
                            ['icon' => 'book', 'title' => 'Buka Panduan Kapan Saja', 'desc' => 'Anda dapat kembali membuka Informasi Panduan maupun Panduan Pengguna Interaktif melalui menu Sumber Daya.'],
                            ['icon' => 'device', 'title' => 'Akses Multi-Perangkat', 'desc' => 'Antarmuka responsif dapat digunakan dengan nyaman melalui desktop, laptop, maupun perangkat mobile.'],
                            ['icon' => 'check-circle', 'title' => 'Mulai Sekarang', 'desc' => 'Klik tombol Selesai di bawah untuk menutup panduan dan mulai mengelola data sistem.'],
                        ],
                    ],
                ],
            ],
            'penanggung_jawab' => [
                'card_desc' => 'Ringkasan 8 langkah peran Penanggung Jawab: dashboard prodi, profil & kepegawaian, rekognisi pribadi, verifikasi prodi, komentar, sumber daya, hingga ekspor.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen (Penanggung Jawab)',
                        'description' => 'Panduan ringkas tugas verifikasi pengajuan dosen pada program studi kewenangan Anda sekaligus pengelolaan portofolio pribadi.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'shield', 'title' => 'Peran Ganda Verifikator & Dosen', 'desc' => 'Anda dapat memverifikasi pengajuan dosen dalam program studi Anda sekaligus mencatat rekognisi milik sendiri.'],
                            ['icon' => 'chart', 'title' => 'Dashboard & Statistik Level', 'desc' => 'Pantau grafik 10+ jenis rekognisi, filter Jenis, Level, dan Tahun, serta tabel persentase capaian.'],
                            ['icon' => 'users', 'title' => 'Pemantauan Daftar Dosen', 'desc' => 'Lihat daftar dan detail dosen untuk memantau progres pengajuan rekognisi pada prodi Anda.'],
                            ['icon' => 'table', 'title' => 'Siap Pelaporan & Ekspor', 'desc' => 'Ekspor rekap data rekognisi dan detail persentase level ke Excel (.xlsx) untuk kebutuhan prodi.'],
                        ],
                    ],
                    [
                        'tag' => 'Profil & Kepegawaian',
                        'title' => 'Profil Akun & Data Kepegawaian Pribadi',
                        'description' => 'Pastikan profil akun dan kelengkapan data kepegawaian pribadi Anda selalu mutakhir.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'user-circle', 'title' => 'Profil & Avatar Picker', 'desc' => 'Klik avatar di pojok kanan atas untuk membuka Profil, ubah nomor telepon, dan pilih/unggah foto (JPG, PNG, WEBP; tersimpan hingga 6 foto terakhir).'],
                            ['icon' => 'briefcase', 'title' => 'Data Kepegawaian Sendiri', 'desc' => 'Buka menu Data Kepegawaian untuk melengkapi data kepegawaian pribadi Anda secara mandiri.'],
                            ['icon' => 'paperclip', 'title' => 'Bukti & Pas Foto Kepegawaian', 'desc' => 'Unggah dokumen bukti kepegawaian (PDF, Word, Excel) dan pas foto khusus kepegawaian yang terpisah dari avatar profil.'],
                            ['icon' => 'lock', 'title' => 'Keamanan Data Master', 'desc' => 'Nama lengkap, NIP, fakultas, prodi, dan role dijaga oleh sistem dan hanya dapat diubah oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Rekognisi Pribadi',
                        'title' => 'Mengelola Rekognisi Milik Sendiri',
                        'description' => 'Catat capaian akademik pribadi Anda pada seluruh kategori rekognisi yang tersedia.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Akses Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, serta kategori dinamis.'],
                            ['icon' => 'globe', 'title' => 'Tentukan Tingkat Capaian', 'desc' => 'Pilih tingkat Wilayah/Regional, Nasional, atau Internasional saat menambah maupun mengubah data.'],
                            ['icon' => 'clipboard', 'title' => 'Simpan Draft & Ajukan', 'desc' => 'Data baru tersimpan sebagai Draft; setelah lengkap, klik Ajukan Rekognisi pada halaman Detail agar berstatus Diajukan.'],
                            ['icon' => 'user-group', 'title' => 'Kolaborator & Klaim', 'desc' => 'Tambahkan rekan dosen sebagai kolaborator atau klaim/tolak undangan kolaborasi melalui banner di halaman Detail.'],
                        ],
                    ],
                    [
                        'tag' => 'Bukti Pendukung',
                        'title' => 'Unggah, Periksa, & Kelola Bukti Pendukung',
                        'description' => 'Kelengkapan dokumen bukti memastikan keabsahan data sebelum pengajuan disetujui.',
                        'icon' => 'upload',
                        'items' => [
                            ['icon' => 'paperclip', 'title' => 'Format & Batas Ukuran', 'desc' => 'Unggah bukti dalam format PDF, JPG, JPEG, atau PNG (maks. 5 MB per file); unggah bukti bersifat opsional saat tambah data.'],
                            ['icon' => 'edit', 'title' => 'Isi Nama File Otomatis', 'desc' => 'Saat memilih atau drag-and-drop file, kolom Nama File otomatis terisi tanpa ekstensi dan tetap dapat diedit manual.'],
                            ['icon' => 'eye', 'title' => 'Ukuran File & Unduh', 'desc' => 'Setiap kartu bukti menampilkan ukuran file (KB/MB), nama lengkap lewat tooltip, serta tombol Unduh untuk pemeriksaan berkas.'],
                            ['icon' => 'trash', 'title' => 'Hapus Bukti dengan Konfirmasi', 'desc' => 'Gunakan ikon hapus merah pada kartu bukti jika perlu mengganti berkas; penghapusan bukti tidak menghapus data rekognisi utama.'],
                        ],
                    ],
                    [
                        'tag' => 'Verifikasi Prodi',
                        'title' => 'Verifikasi Pengajuan Dosen Satu Prodi',
                        'description' => 'Tinjau dan berikan keputusan verifikasi pada pengajuan rekognisi dosen dalam program studi Anda.',
                        'icon' => 'check-badge',
                        'items' => [
                            ['icon' => 'shield', 'title' => 'Cakupan Program Studi', 'desc' => 'Anda berwenang memeriksa dan memverifikasi pengajuan dosen yang berada pada program studi kewenangan Anda.'],
                            ['icon' => 'check-circle', 'title' => 'Setujui Pengajuan', 'desc' => 'Jika data dan bukti sudah sesuai, klik Setujui pada halaman Detail agar status berubah menjadi Disetujui.'],
                            ['icon' => 'exclamation', 'title' => 'Tolak dengan Alasan Wajib', 'desc' => 'Saat menekan Tolak, pop-up mewajibkan pengisian Alasan Penolakan agar dosen mengetahui bagian yang perlu diperbaiki.'],
                            ['icon' => 'refresh', 'title' => 'Pantau Pengajuan Ulang', 'desc' => 'Pengajuan berstatus Ditolak dapat diperbaiki dan diajukan kembali oleh dosen untuk diverifikasi ulang.'],
                        ],
                    ],
                    [
                        'tag' => 'Komentar & Notifikasi',
                        'title' => 'Komentar Verifikasi & Notifikasi',
                        'description' => 'Berikan masukan terarah melalui panel Komentar dan pantau pengajuan masuk secara real-time.',
                        'icon' => 'chat',
                        'items' => [
                            ['icon' => 'chat', 'title' => 'Komentar Masukan Biasa', 'desc' => 'Gunakan tombol tambah pada panel Komentar untuk menulis catatan atau saran perbaikan tanpa mengubah status rekognisi.'],
                            ['icon' => 'exclamation', 'title' => 'Badge Alasan Penolakan', 'desc' => 'Alasan penolakan otomatis tersimpan di panel Komentar dengan penanda khusus "Alasan Penolakan" agar mudah dikenali dosen.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Pengajuan Baru', 'desc' => 'Ikon lonceng di navbar memberi tahu setiap pengajuan baru dari dosen prodi Anda dan undangan kolaborasi.'],
                            ['icon' => 'search', 'title' => 'Pencarian & Filter Cepat', 'desc' => 'Saring daftar pengajuan berdasarkan status (Draft, Diajukan, Disetujui, Ditolak), tahun, tingkat, atau kata kunci.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya',
                        'title' => 'Dokumen & Template Sumber Daya',
                        'description' => 'Akses pedoman, template surat tugas, dan berkas resmi fakultas langsung dari menu Sumber Daya.',
                        'icon' => 'folder',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Langsung', 'desc' => 'Klik Preview pada kartu dokumen untuk membaca file PDF, Word (DOCX), atau gambar tanpa harus mengunduh dulu.'],
                            ['icon' => 'download', 'title' => 'Unduh Template Resmi', 'desc' => 'Unduh template surat tugas dan format dokumen resmi yang telah disediakan oleh Admin fakultas.'],
                            ['icon' => 'search', 'title' => 'Cari Dokumen Sumber Daya', 'desc' => 'Ketik nama berkas pada kolom Cari Sumber Daya untuk menemukan dokumen yang dibutuhkan dengan cepat.'],
                            ['icon' => 'lock', 'title' => 'Hak Akses Lihat & Unduh', 'desc' => 'Penanggung Jawab dapat melihat, meninjau, dan mengunduh dokumen; pengunggahan dan penghapusan dikelola oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Laporan & Selesai',
                        'title' => 'Ekspor Laporan & Siap Digunakan',
                        'description' => 'Unduh rekap capaian untuk pelaporan prodi dan mulai jalankan tugas verifikasi Anda.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'document-report', 'title' => 'Ekspor ke Excel (.xlsx)', 'desc' => 'Gunakan tombol ekspor pada menu Rekognisi maupun tabel detail level Dashboard untuk mencetak laporan Excel.'],
                            ['icon' => 'book', 'title' => 'Akses Panduan Kapan Saja', 'desc' => 'Buka kembali Informasi Panduan atau Panduan Pengguna Interaktif melalui tombol Lihat Panduan di Sumber Daya.'],
                            ['icon' => 'device', 'title' => 'Responsif di Semua Perangkat', 'desc' => 'Lakukan peninjauan dan verifikasi dengan nyaman melalui komputer kantor, laptop, maupun ponsel.'],
                            ['icon' => 'check-circle', 'title' => 'Siap Memverifikasi!', 'desc' => 'Klik Selesai di bawah untuk menutup panduan dan mulai memantau pengajuan prodi Anda.'],
                        ],
                    ],
                ],
            ],
            'tendik' => [
                'card_desc' => 'Ringkasan 7 langkah peran Tendik: dashboard, profil & kepegawaian, input & pengajuan atas nama dosen, bukti & kolaborasi, sumber daya, hingga ekspor.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen (Tendik)',
                        'description' => 'Panduan ringkas pendampingan input, pembaruan draft, pengajuan, dan rekapitulasi data rekognisi atas nama dosen.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'users', 'title' => 'Pendampingan Input Data Dosen', 'desc' => 'Tendik dapat membantu mencatat, melengkapi bukti, mengedit draft, mengajukan, dan menghapus data rekognisi atas nama dosen.'],
                            ['icon' => 'chart', 'title' => 'Dashboard & Statistik Level', 'desc' => 'Pantau grafik capaian 10+ jenis rekognisi dengan filter Jenis, Level, dan Tahun serta tabel persentase level.'],
                            ['icon' => 'eye', 'title' => 'Daftar Dosen (Mode Lihat)', 'desc' => 'Akses menu Dosen untuk melihat daftar dan detail profil dosen secara read-only tanpa mengubah data master.'],
                            ['icon' => 'table', 'title' => 'Siap Pelaporan Excel', 'desc' => 'Unduh rekap data rekognisi dan detail persentase level ke format Excel (.xlsx) untuk administrasi fakultas.'],
                        ],
                    ],
                    [
                        'tag' => 'Profil & Kepegawaian',
                        'title' => 'Profil Akun & Data Kepegawaian Pribadi',
                        'description' => 'Kelola informasi profil pribadi serta lengkapi data kepegawaian milik Anda sendiri.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'user-circle', 'title' => 'Profil & Avatar Picker', 'desc' => 'Klik avatar di pojok kanan atas untuk membuka Profil, ubah nomor telepon, dan unggah/pilih foto profil (JPG, PNG, WEBP; 6 foto terakhir).'],
                            ['icon' => 'briefcase', 'title' => 'Data Kepegawaian Sendiri', 'desc' => 'Akses menu Data Kepegawaian untuk melihat dan memperbarui data kepegawaian milik Anda sendiri.'],
                            ['icon' => 'paperclip', 'title' => 'Bukti & Pas Foto Kepegawaian', 'desc' => 'Unggah dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto khusus kepegawaian Anda.'],
                            ['icon' => 'lock', 'title' => 'Batas Akses Data Master', 'desc' => 'Penambahan, pengubahan, dan penghapusan data master dosen serta menu Visi Misi hanya dapat dilakukan oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Input Data Dosen',
                        'title' => 'Menambahkan Rekognisi Atas Nama Dosen',
                        'description' => 'Catat berbagai capaian akademik dosen melalui menu Rekognisi Dosen dan Rekognisi Lainnya.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'user', 'title' => 'Pilih Dosen Target', 'desc' => 'Saat membuka form Tambah data, pilih nama dosen yang bersangkutan agar rekognisi tercatat tepat pada portofolionya.'],
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Tersedia Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, dan kategori dinamis.'],
                            ['icon' => 'globe', 'title' => 'Tingkat & Rincian Kegiatan', 'desc' => 'Lengkapi judul/bentuk kegiatan, tahun, penyelenggara, serta tingkat capaian (Wilayah/Regional, Nasional, atau Internasional).'],
                            ['icon' => 'search', 'title' => 'Pencarian & Filter Lintas Dosen', 'desc' => 'Gunakan pencarian dan filter status, tahun, serta tingkat untuk menemukan data dosen dengan cepat.'],
                        ],
                    ],
                    [
                        'tag' => 'Draft & Pengajuan',
                        'title' => 'Mengelola Draft, Pengajuan, & Penghapusan',
                        'description' => 'Pahami alur status data yang dapat diedit, diajukan, dan dihapus oleh Tendik.',
                        'icon' => 'clipboard',
                        'items' => [
                            ['icon' => 'edit', 'title' => 'Edit Status Draft & Ditolak', 'desc' => 'Data berstatus Draft atau Ditolak dapat diperbaiki kembali melalui tombol Edit pada halaman Detail.'],
                            ['icon' => 'refresh', 'title' => 'Ajukan Atas Nama Dosen', 'desc' => 'Setelah data dan bukti lengkap, klik Ajukan Rekognisi untuk mengubah status dari Draft menjadi Diajukan.'],
                            ['icon' => 'trash', 'title' => 'Hapus Data Rekognisi', 'desc' => 'Tendik dapat menghapus data rekognisi yang keliru atau duplikat sesuai kewenangan pengelolaan data.'],
                            ['icon' => 'shield', 'title' => 'Batas Kewenangan Verifikasi', 'desc' => 'Persetujuan (Disetujui) dan penolakan (Ditolak) pengajuan hanya dilakukan oleh Admin atau Penanggung Jawab prodi.'],
                        ],
                    ],
                    [
                        'tag' => 'Bukti & Kolaborasi',
                        'title' => 'Bukti Pendukung, Kolaborator, & Komentar',
                        'description' => 'Lengkapi berkas bukti pendukung, atur daftar kolaborator, dan pantau catatan perbaikan verifikator.',
                        'icon' => 'upload',
                        'items' => [
                            ['icon' => 'paperclip', 'title' => 'Unggah & Kelola Bukti', 'desc' => 'Unggah, unduh, atau hapus file bukti berformat PDF, JPG, JPEG, atau PNG (maks. 5 MB); Nama File terisi otomatis tanpa ekstensi.'],
                            ['icon' => 'user-group', 'title' => 'Kolaborator Dosen', 'desc' => 'Tambahkan rekan dosen sebagai kolaborator pada halaman Detail dan pantau status klaim kolaborasinya.'],
                            ['icon' => 'chat', 'title' => 'Pantau Komentar & Alasan Penolakan', 'desc' => 'Jika pengajuan ditolak, lihat badge "Alasan Penolakan" di panel Komentar sebagai acuan perbaikan data sebelum diajukan ulang.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Sistem', 'desc' => 'Pantau ikon lonceng di navbar untuk mengetahui pembaruan terkait pengajuan atau kolaborasi.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya',
                        'title' => 'Akses Dokumen & Template Sumber Daya',
                        'description' => 'Tinjau dan unduh berkas template resmi fakultas pada halaman Sumber Daya.',
                        'icon' => 'folder',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Langsung', 'desc' => 'Klik tombol Preview pada kartu dokumen untuk melihat isi PDF, Word (DOCX), dan gambar langsung di layar.'],
                            ['icon' => 'download', 'title' => 'Unduh Template Resmi', 'desc' => 'Unduh surat tugas, pedoman, atau template resmi fakultas untuk mendukung pemberkasan dosen.'],
                            ['icon' => 'search', 'title' => 'Pencarian Dokumen', 'desc' => 'Gunakan kolom Cari Sumber Daya untuk menyaring dokumen berdasarkan nama file.'],
                            ['icon' => 'lock', 'title' => 'Akses Lihat & Unduh', 'desc' => 'Tendik dapat melihat dan mengunduh dokumen; penambahan dan penghapusan file Sumber Daya dikelola oleh Admin.'],
                        ],
                    ],
                    [
                        'tag' => 'Ekspor & Selesai',
                        'title' => 'Ekspor Laporan & Siap Digunakan',
                        'description' => 'Unduh rekap data untuk kebutuhan administrasi dan mulai bantu pengelolaan rekognisi dosen.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'document-report', 'title' => 'Ekspor Rekap ke Excel', 'desc' => 'Klik tombol ekspor pada menu Rekognisi maupun tabel detail level Dashboard untuk mengunduh laporan Excel (.xlsx).'],
                            ['icon' => 'book', 'title' => 'Panduan Tersedia Kapan Saja', 'desc' => 'Buka kembali Informasi Panduan atau Panduan Pengguna Interaktif melalui menu Sumber Daya kapan pun dibutuhkan.'],
                            ['icon' => 'device', 'title' => 'Akses Fleksibel', 'desc' => 'Website dapat diakses dengan rapi melalui komputer kantor, laptop, maupun perangkat mobile.'],
                            ['icon' => 'check-circle', 'title' => 'Siap Bertugas!', 'desc' => 'Klik Selesai di bawah untuk menutup panduan dan mulai mengelola data rekognisi dosen.'],
                        ],
                    ],
                ],
            ],
            'dosen' => [
                'card_desc' => 'Ringkasan 7 langkah bagi Dosen: dashboard, profil & kepegawaian, 10+ kategori rekognisi, bukti pendukung, pengajuan & alasan penolakan, kolaborasi, hingga ekspor.',
                'steps' => [
                    [
                        'tag' => 'Pengenalan',
                        'title' => 'Selamat Datang di Web Rekognisi Dosen',
                        'description' => 'Panduan ringkas penggunaan sistem untuk mencatat, memantau, mengajukan, dan melaporkan capaian rekognisi serta tridharma Anda.',
                        'icon' => 'academic',
                        'items' => [
                            ['icon' => 'chart', 'title' => 'Dashboard & Filter Statistik', 'desc' => 'Pantau grafik capaian pribadi dari 10+ jenis rekognisi lengkap dengan filter Jenis, Level, Tahun, dan kolom tahun.'],
                            ['icon' => 'collection', 'title' => 'Pusat 10+ Kategori Rekognisi', 'desc' => 'Dokumentasikan rekognisi, publikasi, HKI, penelitian, pengabdian, visiting lecture, sertifikasi, penghargaan, hingga kategori dinamis.'],
                            ['icon' => 'shield', 'title' => 'Arsip Bukti Digital', 'desc' => 'Simpan dokumen pendukung (SK, sertifikat, surat tugas) secara terstruktur dengan tampilan ukuran file yang jelas.'],
                            ['icon' => 'table', 'title' => 'Siap Pelaporan BKD & Excel', 'desc' => 'Ekspor seluruh rekapan data dan detail persentase level ke format Excel (.xlsx) untuk kebutuhan pelaporan.'],
                        ],
                    ],
                    [
                        'tag' => 'Profil & Kepegawaian',
                        'title' => 'Profil Dosen & Data Kepegawaian Pribadi',
                        'description' => 'Pastikan profil akun, foto profil, dan data kepegawaian pribadi Anda selalu terisi dengan data terbaru.',
                        'icon' => 'user',
                        'items' => [
                            ['icon' => 'user-circle', 'title' => 'Buka Profil & Avatar Picker', 'desc' => 'Klik foto/avatar di pojok kanan atas untuk membuka Profil, edit nomor telepon, dan unggah atau pilih ulang hingga 6 foto terakhir (JPG, PNG, WEBP).'],
                            ['icon' => 'briefcase', 'title' => 'Menu Data Kepegawaian', 'desc' => 'Lengkapi data kepegawaian pribadi Anda (tempat/tanggal lahir, alamat, serdos, JFA, keterangan) melalui menu Data Kepegawaian.'],
                            ['icon' => 'paperclip', 'title' => 'Bukti & Pas Foto Kepegawaian', 'desc' => 'Unggah dokumen bukti kepegawaian (PDF, Word, Excel) serta pas foto resmi kepegawaian yang terpisah dari avatar profil.'],
                            ['icon' => 'lock', 'title' => 'Keamanan Data Master', 'desc' => 'Nama lengkap, NIP, fakultas, prodi, dan role dikunci otomatis oleh sistem; hubungi Admin jika perlu pembaruan data master.'],
                        ],
                    ],
                    [
                        'tag' => 'Kategori Rekognisi',
                        'title' => 'Menambah Data & Memilih Kategori Rekognisi',
                        'description' => 'Catat setiap capaian akademik pada menu Rekognisi Dosen dan Rekognisi Lainnya secara terstruktur.',
                        'icon' => 'sparkles',
                        'items' => [
                            ['icon' => 'collection', 'title' => '10 Kategori & Kategori Dinamis', 'desc' => 'Pilih kategori Rekognisi, Visiting Lecture, Sertifikasi, Anggota Profesi, Publikasi, HKI, Penelitian, Pengabdian, Penghargaan, Rekognisi Lainnya, atau kategori dinamis.'],
                            ['icon' => 'plus-circle', 'title' => 'Form Tambah Data Baru', 'desc' => 'Klik tombol Tambah pada kategori yang sesuai, lalu isi rincian kegiatan, tahun pelaksanaan, dan penyelenggara.'],
                            ['icon' => 'globe', 'title' => 'Pilih Tingkat / Level', 'desc' => 'Tentukan tingkat capaian (Wilayah/Regional, Nasional, atau Internasional) agar tercatat akurat pada grafik persentase Dashboard.'],
                            ['icon' => 'search', 'title' => 'Pencarian & Filter Data', 'desc' => 'Gunakan pencarian dan filter berdasarkan status, tahun, jenis, atau tingkat untuk menelusuri riwayat kegiatan Anda.'],
                        ],
                    ],
                    [
                        'tag' => 'Bukti Pendukung',
                        'title' => 'Unggah, Unduh, & Hapus Bukti Pendukung',
                        'description' => 'Lampirkan berkas bukti pendukung yang sah pada halaman Detail untuk mempermudah proses verifikasi.',
                        'icon' => 'upload',
                        'items' => [
                            ['icon' => 'paperclip', 'title' => 'Format PDF, JPG, JPEG, PNG', 'desc' => 'Unggah bukti pendukung berformat PDF, JPG, JPEG, atau PNG dengan ukuran maksimal 5 MB per file (opsional saat tambah data).'],
                            ['icon' => 'edit', 'title' => 'Isi Nama File Otomatis', 'desc' => 'Saat memilih atau drag-and-drop file di pop-up Unggah Bukti, kolom Nama File otomatis terisi tanpa ekstensi dan bisa disesuaikan manual.'],
                            ['icon' => 'eye', 'title' => 'Ukuran File & Tooltip Nama', 'desc' => 'Setiap kartu bukti menampilkan ukuran file sebenarnya (KB/MB), nama lengkap melalui tooltip saat diarahkan kursor, dan tombol Unduh.'],
                            ['icon' => 'trash', 'title' => 'Hapus Bukti dengan Konfirmasi', 'desc' => 'Klik ikon tempat sampah merah untuk menghapus bukti yang keliru tanpa menghapus data rekognisi utamanya.'],
                        ],
                    ],
                    [
                        'tag' => 'Alur Pengajuan',
                        'title' => 'Status Draft, Pengajuan, & Alasan Penolakan',
                        'description' => 'Ikuti alur status pengajuan dari Draft hingga Disetujui serta cara menindaklanjuti pengajuan yang ditolak.',
                        'icon' => 'clipboard',
                        'items' => [
                            ['icon' => 'edit', 'title' => 'Simpan sebagai Draft', 'desc' => 'Data yang baru ditambahkan otomatis berstatus Draft sehingga Anda dapat melengkapi rincian dan bukti sebelum diajukan.'],
                            ['icon' => 'check-badge', 'title' => 'Ajukan untuk Verifikasi', 'desc' => 'Buka halaman Detail lalu klik Ajukan Rekognisi agar status berubah menjadi Diajukan dan diperiksa oleh Admin atau Penanggung Jawab prodi.'],
                            ['icon' => 'exclamation', 'title' => 'Baca Alasan Penolakan', 'desc' => 'Jika status menjadi Ditolak, buka panel Komentar pada halaman Detail untuk melihat catatan bertanda badge "Alasan Penolakan".'],
                            ['icon' => 'refresh', 'title' => 'Perbaiki & Ajukan Ulang', 'desc' => 'Lakukan perbaikan data atau bukti pada pengajuan yang ditolak, simpan perubahan, lalu ajukan kembali untuk diverifikasi.'],
                        ],
                    ],
                    [
                        'tag' => 'Kolaborasi & Notifikasi',
                        'title' => 'Kolaborator, Klaim Kolaborasi, & Notifikasi',
                        'description' => 'Kelola kerja sama kegiatan bersama rekan dosen dan pantau setiap pemberitahuan terbaru.',
                        'icon' => 'user-group',
                        'items' => [
                            ['icon' => 'user-group', 'title' => 'Tambah Kolaborator Dosen', 'desc' => 'Pada panel Kolaborasi di halaman Detail, tambahkan rekan dosen yang terlibat dalam kegiatan atau publikasi bersama.'],
                            ['icon' => 'check-circle', 'title' => 'Klaim / Tolak Kolaborasi', 'desc' => 'Jika Anda ditambahkan sebagai kolaborator, buka halaman Detail dan klik Klaim atau Tolak pada banner konfirmasi kolaborasi.'],
                            ['icon' => 'chat', 'title' => 'Panel Komentar', 'desc' => 'Pantau komentar masukan dari Admin atau Penanggung Jawab prodi secara langsung di sisi kanan halaman Detail.'],
                            ['icon' => 'bell', 'title' => 'Notifikasi Lonceng Navbar', 'desc' => 'Cek ikon lonceng di kanan atas untuk pemberitahuan persetujuan, penolakan, komentar baru, dan undangan klaim kolaborasi.'],
                        ],
                    ],
                    [
                        'tag' => 'Sumber Daya & Laporan',
                        'title' => 'Sumber Daya, Preview Dokumen, & Ekspor Excel',
                        'description' => 'Manfaatkan dokumen resmi fakultas dan unduh rekapitulasi capaian Anda kapan saja.',
                        'icon' => 'check-circle',
                        'items' => [
                            ['icon' => 'eye', 'title' => 'Pratinjau Dokumen Sumber Daya', 'desc' => 'Di menu Sumber Daya, klik Preview untuk meninjau file PDF, Word (DOCX), atau gambar secara langsung di modal.'],
                            ['icon' => 'download', 'title' => 'Unduh Template Resmi', 'desc' => 'Unduh template surat tugas dan format berkas resmi fakultas yang disediakan Admin untuk kelengkapan dokumen Anda.'],
                            ['icon' => 'document-report', 'title' => 'Ekspor Rekap ke Excel', 'desc' => 'Klik tombol ekspor pada menu Rekognisi maupun tabel detail level Dashboard untuk mengunduh laporan Excel (.xlsx).'],
                            ['icon' => 'check-circle', 'title' => 'Siap Digunakan!', 'desc' => 'Anda telah memahami seluruh alur utama. Klik Selesai di bawah untuk mulai mengelola portofolio rekognisi Anda.'],
                        ],
                    ],
                ],
            ],
        ];

        $resolvedGuideBook = is_array($guideBookData ?? null)
            ? $guideBookData
            : app(\App\Services\GuideBookService::class)->getForUserRole($panduanRole);

        $panduanStepsData = $resolvedGuideBook['steps'] ?? [];
        $panduanTotalSteps = (int) ($resolvedGuideBook['total_steps'] ?? count($panduanStepsData));
        $panduanCardDesc = (string) ($resolvedGuideBook['card_desc'] ?? '');
        $panduanDocument = $resolvedGuideBook['document'] ?? null;
    @endphp

    let currentPanduanStep = 0;
    const panduanIconPaths = {
        'academic': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-5.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M12 14v7"></path>',
        'chart': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
        'shield': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>',
        'table': '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
        'user': '<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
        'user-circle': '<path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'users': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
        'user-group': '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>',
        'briefcase': '<path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
        'sparkles': '<path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>',
        'collection': '<path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>',
        'plus-circle': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'edit': '<path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>',
        'globe': '<path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'search': '<path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>',
        'upload': '<path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>',
        'download': '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>',
        'paperclip': '<path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>',
        'eye': '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>',
        'trash': '<path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>',
        'clipboard': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
        'check-badge': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>',
        'check-circle': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'exclamation': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
        'chat': '<path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>',
        'bell': '<path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>',
        'refresh': '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>',
        'folder': '<path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>',
        'document-report': '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        'lock': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>',
        'key': '<path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>',
        'building': '<path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>',
        'cog': '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
        'adjustments': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>',
        'book': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
        'device': '<path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>'
    };

    function getPanduanIconSvg(name, sizePx) {
        const path = panduanIconPaths[name] || panduanIconPaths['book'];
        return `<svg style="width: ${sizePx}px; height: ${sizePx}px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${path}</svg>`;
    }

    function escapeGuideHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    const panduanSteps = @json($panduanStepsData);

    function renderPanduanStep(index) {
        if (!Array.isArray(panduanSteps) || panduanSteps.length === 0) {
            $('#panduanContentArea').html('<div style="padding: 40px 20px; text-align: center; color: #64748B; font-size: 14px;">Belum ada bab Buku Panduan aktif untuk peran Anda.</div>');
            $('#panduanStepIndicator').text('0 bab');
            $('#panduanDots').empty();
            return;
        }
        currentPanduanStep = Math.max(0, Math.min(index, panduanSteps.length - 1));
        const step = panduanSteps[currentPanduanStep];

        const contentHtml = `
            <div style="width: 100%; display: flex; flex-direction: column; justify-content: space-between; height: 100%;">
                <!-- Header Langkah: Banner Elegan dengan Icon, Badge, Judul & Subjudul (Tinggi Terkunci Stabil) -->
                <div style="display: flex; align-items: flex-start; gap: 18px; padding: 18px 20px; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 16px; margin-bottom: 18px; min-height: 106px;">
                    <!-- Icon Utama Langkah -->
                    <div style="width: 54px; height: 54px; min-width: 54px; min-height: 54px; background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 106, 113, 0.25); flex-shrink: 0;">
                        ${getPanduanIconSvg(step.icon, 28)}
                    </div>
                    <!-- Teks Informasi Langkah -->
                    <div style="flex: 1; min-width: 0;">
                        <span style="display: inline-block; background-color: #E6F4F4; color: #006A71; font-weight: 600; font-size: 11px; padding: 3px 11px; border-radius: 9999px; margin-bottom: 6px; border: 1px solid rgba(0, 106, 113, 0.2); font-family: 'Inter', sans-serif;">
                            ${escapeGuideHtml(step.badge)}
                        </span>
                        <h3 style="font-family: 'Montserrat', sans-serif; font-size: 19px; font-weight: 700; color: #0F172A; margin: 0 0 5px 0; line-height: 1.3;">
                            ${escapeGuideHtml(step.title)}
                        </h3>
                        <p style="font-family: 'Inter', sans-serif; font-size: 13px; color: #64748B; margin: 0; line-height: 1.5;">
                            ${escapeGuideHtml(step.description)}
                        </p>
                    </div>
                </div>

                <!-- 4 Kotak Fitur / Poin Panduan (Grid Responsif 2 Kolom Desktop, 1 Kolom Mobile) -->
                <div class="panduan-items-grid">
                    ${(step.items || []).map(item => `
                        <div style="display: flex; flex-direction: row; align-items: flex-start; gap: 14px; padding: 16px 18px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03); min-height: 88px; transition: all 0.2s ease;"
                            onmouseover="this.style.borderColor='#48A6A7'; this.style.backgroundColor='#FAFCFD'; this.style.boxShadow='0 4px 12px rgba(72,166,167,0.12)'; this.style.transform='translateY(-2px)';"
                            onmouseout="this.style.borderColor='#E2E8F0'; this.style.backgroundColor='#FFFFFF'; this.style.boxShadow='0 1px 3px rgba(0, 0, 0, 0.03)'; this.style.transform='translateY(0)';"
                        >
                            <!-- Icon Box Fitur -->
                            <div style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; max-width: 42px; max-height: 42px; background-color: #EBF6F6; border: 1px solid #C2E5E6; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #006A71; flex-shrink: 0; margin-top: 2px;">
                                ${getPanduanIconSvg(item.icon, 20)}
                            </div>
                            <!-- Konten: Judul & Subjudul -->
                            <div style="flex: 1; min-width: 0; display: flex; flex-direction: column;">
                                <h4 style="font-family: 'Montserrat', sans-serif; font-size: 14px; font-weight: 700; color: #1E293B; margin: 0 0 4px 0; line-height: 1.35; display: block;">
                                    ${escapeGuideHtml(item.title)}
                                </h4>
                                <p style="font-family: 'Inter', sans-serif; font-size: 12px; color: #64748B; margin: 0; line-height: 1.5; display: block;">
                                    ${escapeGuideHtml(item.desc)}
                                </p>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;

        $('#panduanContentArea').html(contentHtml);
        $('#panduanStepIndicator').text(`Langkah ${currentPanduanStep + 1} dari ${panduanSteps.length}`);

        // Update Indikator Langkah (Stepper Nomor Elegan dari Kiri ke Kanan)
        let dotsHtml = '';
        for (let i = 0; i < panduanSteps.length; i++) {
            if (i === currentPanduanStep) {
                dotsHtml += `
                    <button type="button" onclick="goToPanduanStep(${i})" title="Langkah ${i+1}"
                        style="width: 28px; height: 28px; min-width: 28px; border-radius: 9999px; background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%); color: #FFFFFF; font-family: 'Inter', sans-serif; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0, 106, 113, 0.4); border: 2px solid #FFFFFF; outline: 2px solid #006A71; cursor: pointer; transition: all 0.2s ease;"
                    >${i+1}</button>
                `;
            } else if (i < currentPanduanStep) {
                dotsHtml += `
                    <button type="button" onclick="goToPanduanStep(${i})" title="Langkah ${i+1}"
                        style="width: 24px; height: 24px; min-width: 24px; border-radius: 9999px; background-color: #E6F4F4; color: #006A71; font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #A2D5D6; cursor: pointer; transition: all 0.15s ease;"
                        onmouseover="this.style.backgroundColor='#CCEAEA'; this.style.borderColor='#006A71';"
                        onmouseout="this.style.backgroundColor='#E6F4F4'; this.style.borderColor='#A2D5D6';"
                    >${i+1}</button>
                `;
            } else {
                dotsHtml += `
                    <button type="button" onclick="goToPanduanStep(${i})" title="Langkah ${i+1}"
                        style="width: 24px; height: 24px; min-width: 24px; border-radius: 9999px; background-color: #F1F5F9; color: #94A3B8; font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #E2E8F0; cursor: pointer; transition: all 0.15s ease;"
                        onmouseover="this.style.backgroundColor='#E2E8F0'; this.style.color='#475569';"
                        onmouseout="this.style.backgroundColor='#F1F5F9'; this.style.color='#94A3B8';"
                    >${i+1}</button>
                `;
            }

            if (i < panduanSteps.length - 1) {
                let lineColor = (i < currentPanduanStep) ? '#48A6A7' : '#E2E8F0';
                dotsHtml += `<span style="width: 8px; height: 2px; background-color: ${lineColor}; border-radius: 2px; display: inline-block;"></span>`;
            }
        }
        $('#panduanDots').html(dotsHtml);

        if (currentPanduanStep > 0) {
            $('#btnPrevPanduan').css('display', 'inline-flex');
        } else {
            $('#btnPrevPanduan').css('display', 'none');
        }

        if (currentPanduanStep === panduanSteps.length - 1) {
            $('#btnSkipPanduan').css('display', 'none');
        } else {
            $('#btnSkipPanduan').css('display', 'inline-flex');
        }

        if (currentPanduanStep === panduanSteps.length - 1) {
            $('#btnNextPanduanText').text('Selesai');
            $('#btnNextPanduanIcon').hide().empty();
            $('#btnNextPanduan').css({
                'background': '#006A71',
                'padding': '9.5px 28px',
                'font-weight': '700'
            });
        } else {
            $('#btnNextPanduanText').text('Selanjutnya');
            $('#btnNextPanduanIcon').show().html('<path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>');
            $('#btnNextPanduan').css({
                'background': 'linear-gradient(135deg, #48A6A7 0%, #006A71 100%)',
                'padding': '9.5px 22px',
                'font-weight': '600'
            });
        }
    }

    function nextPanduanStep() {
        if (currentPanduanStep < panduanSteps.length - 1) {
            renderPanduanStep(currentPanduanStep + 1);
        } else {
            closePanduanModal();
        }
    }

    function prevPanduanStep() {
        if (currentPanduanStep > 0) {
            renderPanduanStep(currentPanduanStep - 1);
        }
    }

    function goToPanduanStep(idx) {
        renderPanduanStep(idx);
    }

    function openPanduanModal() {
        const modal = document.getElementById('panduanPenggunaModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            renderPanduanStep(0);
        }
    }

    function closePanduanModal() {
        const modal = document.getElementById('panduanPenggunaModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function getSumberDayaSvgIcon(kind) {
        if (kind === 'pdf') {
            return '<svg style="width:44px;height:44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">' +
                '<rect x="9" y="5" width="30" height="38" rx="6" fill="#FFFFFF" stroke="#FCA5A5" stroke-width="1.8"/>' +
                '<path d="M29 5v9a2 2 0 002 2h8" fill="#FEE2E2"/>' +
                '<path d="M29 5v9a2 2 0 002 2h8" stroke="#FCA5A5" stroke-width="1.6" stroke-linejoin="round"/>' +
                '<rect x="13" y="23" width="22" height="12" rx="3.5" fill="#DC2626"/>' +
                '<text x="24" y="31.5" text-anchor="middle" fill="#FFFFFF" font-size="7.5" font-weight="800" font-family="Inter, sans-serif">PDF</text>' +
                '</svg>';
        }
        if (kind === 'docx' || kind === 'doc') {
            const label = kind === 'doc' ? 'DOC' : 'DOCX';
            return '<svg style="width:44px;height:44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">' +
                '<rect x="9" y="5" width="30" height="38" rx="6" fill="#FFFFFF" stroke="#93C5FD" stroke-width="1.8"/>' +
                '<path d="M29 5v9a2 2 0 002 2h8" fill="#DBEAFE"/>' +
                '<path d="M29 5v9a2 2 0 002 2h8" stroke="#93C5FD" stroke-width="1.6" stroke-linejoin="round"/>' +
                '<rect x="12" y="23" width="24" height="12" rx="3.5" fill="#2563EB"/>' +
                '<text x="24" y="31.5" text-anchor="middle" fill="#FFFFFF" font-size="6.8" font-weight="800" font-family="Inter, sans-serif">' + label + '</text>' +
                '</svg>';
        }
        if (kind === 'gambar') {
            return '<svg style="width:44px;height:44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">' +
                '<rect x="6" y="10" width="36" height="28" rx="6" fill="#FFFFFF" stroke="#5EEAD4" stroke-width="1.8"/>' +
                '<circle cx="17" cy="19.5" r="3.2" fill="#006A71"/>' +
                '<path d="M10 34l9-9.5a2 2 0 012.9 0L27 30l4.2-4.4a2 2 0 012.9 0L38 30v4a2 2 0 01-2 2H12a2 2 0 01-2-2z" fill="#48A6A7"/>' +
                '</svg>';
        }
        return '<svg style="width:44px;height:44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">' +
            '<rect x="9" y="5" width="30" height="38" rx="6" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.8"/>' +
            '<path d="M16 19h16M16 25h16M16 31h10" stroke="#006A71" stroke-width="2.2" stroke-linecap="round"/>' +
            '</svg>';
    }

    function detectSumberDayaKind(file) {
        const name = (file.nama_file || '').toLowerCase();
        const ext = name.includes('.') ? name.split('.').pop() : '';
        if (ext === 'pdf' || file.tipe === 'pdf') return { kind: 'pdf', label: 'PDF', bg: 'linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%)', badgeBg: '#FEE2E2', badgeColor: '#B91C1C' };
        if (ext === 'docx' || file.tipe === 'docx') return { kind: 'docx', label: 'DOCX', bg: 'linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%)', badgeBg: '#DBEAFE', badgeColor: '#1D4ED8' };
        if (ext === 'doc' || file.tipe === 'doc') return { kind: 'doc', label: 'DOC', bg: 'linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%)', badgeBg: '#DBEAFE', badgeColor: '#1D4ED8' };
        if (['jpg', 'jpeg', 'png', 'webp'].includes(ext) || file.tipe === 'gambar') {
            return { kind: 'gambar', label: ext ? ext.toUpperCase() : 'GAMBAR', bg: 'linear-gradient(135deg, #E6F4F4 0%, #CCF0EE 100%)', badgeBg: '#CCF0EE', badgeColor: '#006A71' };
        }
        return { kind: 'file', label: ext ? ext.toUpperCase() : 'FILE', bg: 'linear-gradient(135deg, #F1F5F9 0%, #E2E8F0 100%)', badgeBg: '#E2E8F0', badgeColor: '#334155' };
    }

    function validasiBerkasSumberDaya(file) {
        if (!file) return null;
        const maxBytes = 5 * 1024 * 1024;
        if (file.size > maxBytes) {
            return { title: 'Ukuran Terlalu Besar', text: 'Ukuran file maksimal 5 MB.' };
        }
        const allowedExt = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];
        const ext = (file.name || '').split('.').pop().toLowerCase();
        if (!allowedExt.includes(ext)) {
            return { title: 'Format Tidak Didukung', text: 'Format file tidak didukung. Gunakan PDF, DOC, DOCX, JPG, JPEG, PNG, atau WEBP.' };
        }
        return null;
    }

    function searchDataSumberDaya(query) {
        $.ajax({
            url: "{{ route('search.sumber.daya') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: query,
            },
            success: function(data) {
                let container = $("#container");
                container.empty();

                let matchPanduan = "panduan penggunaan website".includes(query.toLowerCase());
                if (matchPanduan) {
                    container.append(getPanduanCardHtml());
                }

                if (data.length > 0) {
                    data.forEach(file => {
                        const meta = detectSumberDayaKind(file);

                        let formattedSize = file.formatted_size;
                        if (!formattedSize) {
                            if (file.resolved_size !== undefined && file.resolved_size !== null && !isNaN(file.resolved_size) && Number(file.resolved_size) >= 0) {
                                let bytes = Number(file.resolved_size);
                                formattedSize = bytes >= 1048576
                                    ? (bytes / 1048576).toFixed(2) + ' MB'
                                    : (bytes / 1024).toFixed(2) + ' KB';
                            } else {
                                formattedSize = 'Ukuran tidak tersedia';
                            }
                        }

                        let $card = $('<div class="sd-file-card"></div>')
                            .on('click', function() {
                                openPreviewSumberDaya(file.id);
                            });

                        let $banner = $('<div class="sd-file-banner"></div>').css('background', meta.bg);
                        $('<span class="sd-file-badge"></span>')
                            .css({ backgroundColor: meta.badgeBg, color: meta.badgeColor })
                            .text(meta.label)
                            .appendTo($banner);

                        if (meta.kind === 'gambar') {
                            let $fallback = $('<div class="sd-img-fallback" style="display:none;"></div>').html(getSumberDayaSvgIcon('gambar'));
                            let $thumb = $('<img class="sd-file-thumb" loading="lazy" />')
                                .attr('alt', '')
                                .attr('src', '/preview-sumber-daya/' + encodeURIComponent(file.id) + '/file')
                                .on('error', function() {
                                    $(this).hide();
                                    $fallback.css('display', 'flex');
                                });
                            $banner.append($thumb).append($fallback);
                        } else {
                            $('<div class="sd-file-icon-box"></div>').html(getSumberDayaSvgIcon(meta.kind)).appendTo($banner);
                        }
                        $card.append($banner);

                        let $content = $('<div class="sd-file-content"></div>');
                        let $infoWrap = $('<div class="w-full text-left"></div>');
                        $('<h3></h3>')
                            .addClass('sd-file-name')
                            .attr('title', file.nama_file)
                            .text(file.nama_file)
                            .appendTo($infoWrap);
                        $('<p></p>').addClass('sd-file-sub').text(meta.label + ' • ' + formattedSize).appendTo($infoWrap);
                        $content.append($infoWrap);

                        let $footer = $('<div class="sd-file-footer"></div>');
                        let $previewBtn = $('<button type="button" class="sd-btn-preview"></button>')
                            .append('<svg style="width:14px;height:14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>')
                            .append($('<span></span>').text('Preview'))
                            .on('click', function(e) {
                                e.stopPropagation();
                                openPreviewSumberDaya(file.id);
                            });
                        $footer.append($previewBtn);

                        let $actionIcons = $('<div class="flex items-center gap-1.5"></div>');
                        let $downloadLink = $('<a class="relative group flex items-center justify-center w-8 h-8 rounded-lg hover:bg-teal-50 text-[#006A71] transition" title="Download"></a>')
                            .attr('href', '/download-sumber-daya/' + encodeURIComponent(file.id))
                            .on('click', function(e) {
                                e.stopPropagation();
                            })
                            .append('<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill="currentColor" d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/></svg>');
                        $actionIcons.append($downloadLink);

                        @if (Auth::user()->role == 'admin')
                        let $delBtn = $('<button type="button" class="relative group flex items-center justify-center w-8 h-8 rounded-lg hover:bg-red-50 text-red-500 transition" title="Hapus"></button>')
                            .append('<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd"/></svg>')
                            .on('click', function(e) {
                                e.stopPropagation();
                                hapusFileSumberDaya(file.id, file.nama_file);
                            });
                        $actionIcons.append($delBtn);
                        @endif

                        $footer.append($actionIcons);
                        $content.append($footer);
                        $card.append($content);

                        container.append($card);
                    });
                } else if (!matchPanduan) {
                    container.append(
                        `<div class="col-span-full text-center text-gray-500 py-8">Tidak ada data ditemukan</div>`);
                }
            }

        });
    }

    function uploadFileSumberDaya() {
        let namaFile = $('#namaFile').val();
        let fileInput = $('#fileSumberDaya')[0];
        let file = fileInput.files[0];

        if (namaFile.trim() === "") {
            $("#helpJudul")
                .text("Silakan masukkan nama file.")
                .removeClass("is-safe is-hidden")
                .addClass("is-danger");
            $("#namaFile").focus();
            return;
        }

        if (namaFile.trim() !== "") {
            $("#helpJudul")
                .text("")
                .removeClass("is-danger");
        }

        if (!file) {
            $("#helpFileSumberDaya")
                .text("Silakan pilih file yang ingin diunggah.")
                .removeClass("is-safe is-hidden")
                .addClass("is-danger");
            return;
        }

        if (file) {
            const galat = validasiBerkasSumberDaya(file);
            if (galat) {
                $("#helpFileSumberDaya").text(galat.text).addClass("is-danger").removeClass("is-hidden");
                Swal.fire({ icon: "error", title: galat.title, text: galat.text, confirmButtonText: "Oke" });
                return;
            }
            $("#helpFileSumberDaya")
                .text("")
                .removeClass("is-danger");
        }

        let formSumberDaya = new FormData();
        formSumberDaya.append('_token', "{{ csrf_token() }}");
        formSumberDaya.append('namaFile', namaFile.trim());
        formSumberDaya.append('file', file);

        $.ajax({
            type: "POST",
            url: "{{ route('upload.sumber.daya') }}",
            data: formSumberDaya,
            contentType: false,
            processData: false,
            success: function(response) {
                const uploadedName = (response && response.nama_file) ? response.nama_file : file.name;
                Swal.fire({
                    title: "Berhasil",
                    text: `File "${uploadedName}" berhasil diunggah!`,
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                const errMsg = (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.file && xhr.responseJSON.errors.file[0])
                    || (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.namaFile && xhr.responseJSON.errors.namaFile[0])
                    || (xhr.responseJSON && xhr.responseJSON.message)
                    || "File gagal diunggah. Silakan coba kembali.";
                Swal.fire({
                    title: "Gagal",
                    text: errMsg,
                    icon: "error",
                    confirmButtonText: "Coba Lagi",
                });
            }
        });
    }

    function hapusFileSumberDaya(file_id, nama_file) {
        const displayName = (nama_file && String(nama_file).trim() !== '') ? String(nama_file).trim() : 'file ini';

        const container = document.createElement('div');
        container.style.display = 'flex';
        container.style.flexDirection = 'column';
        container.style.alignItems = 'center';
        container.style.gap = '10px';

        const promptText = document.createElement('p');
        promptText.style.margin = '0';
        promptText.style.fontSize = '0.9rem';
        promptText.style.color = '#475569';
        promptText.textContent = 'Yakin ingin menghapus file berikut?';
        container.appendChild(promptText);

        const nameBadge = document.createElement('div');
        nameBadge.style.padding = '8px 14px';
        nameBadge.style.borderRadius = '10px';
        nameBadge.style.backgroundColor = '#F1F5F9';
        nameBadge.style.border = '1px solid #E2E8F0';
        nameBadge.style.color = '#0F172A';
        nameBadge.style.fontSize = '0.85rem';
        nameBadge.style.fontWeight = '600';
        nameBadge.style.wordBreak = 'break-word';
        nameBadge.style.maxWidth = '100%';
        nameBadge.textContent = displayName;
        container.appendChild(nameBadge);

        Swal.fire({
            title: 'Hapus File?',
            html: container,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#64748B',
            reverseButtons: true,
        }).then((confirmResult) => {
            if (!confirmResult.isConfirmed) {
                return;
            }

            $.ajax({
                type: "DELETE",
                url: `/delete-sumber-daya/${encodeURIComponent(file_id)}`,
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    const deletedLabel = (response && response.nama_file) ? response.nama_file : displayName;
                    Swal.fire({
                        title: "Berhasil",
                        text: `File "${deletedLabel}" berhasil dihapus!`,
                        icon: "success",
                        confirmButtonText: "Oke",
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    const errMsg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message))
                        || 'Terjadi kesalahan saat menghapus file.';
                    Swal.fire({
                        title: "Gagal Menghapus",
                        text: errMsg,
                        icon: "error",
                        confirmButtonText: "Oke",
                    });
                }
            });
        });
    }
</script>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Sumber Daya" description="Download template surat tugas dan juga panduan pengguna." />

        <!-- Kontainer Utama Sumber Daya -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8 min-h-[420px]">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4 mt-2">
                @if (Auth::user()->role == 'admin')
                <!-- Tombol Tambah SumberDaya -->
                <button data-modal-target="uploadBuktiSumberDayaModal" data-modal-toggle="uploadBuktiSumberDayaModal"
                    type="button"
                    class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                    </svg>
                    Unggah Sumber Daya
                </button>
                @endif

                <!-- Bagian Pencarian -->
                <div class="flex flex-row items-stretch sm:items-center gap-4 w-full md:w-auto">
                    <!-- Input Pencarian -->
                    <div class="relative w-full sm:w-72">
                        <input type="text" placeholder="Cari Sumber Daya" id="search"
                            class="w-full bg-[#F9FAFB] border border-gray-200 text-gray-700 text-sm rounded-xl px-4 py-2.5 pr-10 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#48A6A7] focus:bg-white transition" />
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3.5 pointer-events-none">
                            <svg class="w-4.5 h-4.5 text-[#006A71]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grid Card Sumber Daya -->
            <div class="mt-6">
                <div id="container" class="flex flex-wrap gap-6 items-start">
                    <!-- Card Panduan Penggunaan Website -->
                    <div id="cardPanduanWebsite" class="sd-panduan-card">
                        <div class="sd-panduan-banner">
                            <span class="sd-panduan-badge">PANDUAN</span>
                            <div class="sd-panduan-banner-copy">
                                <h4>Kelola Data Rekognisi Dosen Secara Mudah &amp; Efisien</h4>
                                <p>Fakultas Teknologi Informasi Universitas YARSI</p>
                            </div>
                            <div class="sd-panduan-banner-art">
                                <img src="{{ asset('assets/images/hero.png') }}" alt="Ilustrasi Panduan Website"
                                    class="sd-panduan-hero-img" />
                            </div>
                        </div>

                        <div class="sd-panduan-content">
                            <div>
                                <h3 class="sd-panduan-title">Panduan Penggunaan Website</h3>
                                <p class="sd-panduan-desc">Pelajari cara menggunakan fitur dan layanan website Rekognisi Dosen.</p>
                            </div>
                            <button type="button" onclick="openPanduanChooserModal()" class="sd-panduan-btn">
                                <svg style="width: 15px; height: 15px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <span>Lihat Panduan</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card File Sumber Daya Lainnya -->
                    @foreach ($fileSumberDaya as $file)
                        @php
                            $ext = strtolower(pathinfo($file->nama_file, PATHINFO_EXTENSION));
                            if ($ext === 'pdf' || $file->tipe === 'pdf') {
                                $kind = 'pdf';
                                $tipe = 'PDF';
                                $bannerBg = 'linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%)';
                                $badgeBg = '#FEE2E2';
                                $badgeColor = '#B91C1C';
                            } elseif ($ext === 'docx' || $file->tipe === 'docx') {
                                $kind = 'docx';
                                $tipe = 'DOCX';
                                $bannerBg = 'linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%)';
                                $badgeBg = '#DBEAFE';
                                $badgeColor = '#1D4ED8';
                            } elseif ($ext === 'doc' || $file->tipe === 'doc') {
                                $kind = 'doc';
                                $tipe = 'DOC';
                                $bannerBg = 'linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%)';
                                $badgeBg = '#DBEAFE';
                                $badgeColor = '#1D4ED8';
                            } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || $file->tipe === 'gambar') {
                                $kind = 'gambar';
                                $tipe = $ext ? strtoupper($ext) : 'GAMBAR';
                                $bannerBg = 'linear-gradient(135deg, #E6F4F4 0%, #CCF0EE 100%)';
                                $badgeBg = '#CCF0EE';
                                $badgeColor = '#006A71';
                            } else {
                                $kind = 'file';
                                $tipe = $ext ? strtoupper($ext) : 'FILE';
                                $bannerBg = 'linear-gradient(135deg, #F1F5F9 0%, #E2E8F0 100%)';
                                $badgeBg = '#E2E8F0';
                                $badgeColor = '#334155';
                            }

                            $formattedSize = \App\Services\FileSizeService::formatForRecord($file->file_path, $file->size);
                        @endphp

                        <div class="sd-file-card" onclick="openPreviewSumberDaya('{{ $file->id }}')">
                            <div class="sd-file-banner" style="background: {{ $bannerBg }};">
                                <span class="sd-file-badge" style="background-color: {{ $badgeBg }}; color: {{ $badgeColor }};">{{ $tipe }}</span>
                                @if ($kind === 'gambar')
                                    <img src="{{ route('preview.sumber.daya.file', $file->id) }}"
                                        alt=""
                                        loading="lazy"
                                        class="sd-file-thumb"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                                    <div class="sd-img-fallback" style="display: none;">
                                        <svg style="width: 44px; height: 44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="6" y="10" width="36" height="28" rx="6" fill="#FFFFFF" stroke="#5EEAD4" stroke-width="1.8"/>
                                            <circle cx="17" cy="19.5" r="3.2" fill="#006A71"/>
                                            <path d="M10 34l9-9.5a2 2 0 012.9 0L27 30l4.2-4.4a2 2 0 012.9 0L38 30v4a2 2 0 01-2 2H12a2 2 0 01-2-2z" fill="#48A6A7"/>
                                        </svg>
                                    </div>
                                @elseif ($kind === 'pdf')
                                    <div class="sd-file-icon-box">
                                        <svg style="width: 44px; height: 44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="9" y="5" width="30" height="38" rx="6" fill="#FFFFFF" stroke="#FCA5A5" stroke-width="1.8"/>
                                            <path d="M29 5v9a2 2 0 002 2h8" fill="#FEE2E2"/>
                                            <path d="M29 5v9a2 2 0 002 2h8" stroke="#FCA5A5" stroke-width="1.6" stroke-linejoin="round"/>
                                            <rect x="13" y="23" width="22" height="12" rx="3.5" fill="#DC2626"/>
                                            <text x="24" y="31.5" text-anchor="middle" fill="#FFFFFF" font-size="7.5" font-weight="800" font-family="Inter, sans-serif">PDF</text>
                                        </svg>
                                    </div>
                                @elseif ($kind === 'docx' || $kind === 'doc')
                                    <div class="sd-file-icon-box">
                                        <svg style="width: 44px; height: 44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="9" y="5" width="30" height="38" rx="6" fill="#FFFFFF" stroke="#93C5FD" stroke-width="1.8"/>
                                            <path d="M29 5v9a2 2 0 002 2h8" fill="#DBEAFE"/>
                                            <path d="M29 5v9a2 2 0 002 2h8" stroke="#93C5FD" stroke-width="1.6" stroke-linejoin="round"/>
                                            <rect x="12" y="23" width="24" height="12" rx="3.5" fill="#2563EB"/>
                                            <text x="24" y="31.5" text-anchor="middle" fill="#FFFFFF" font-size="6.8" font-weight="800" font-family="Inter, sans-serif">{{ $tipe }}</text>
                                        </svg>
                                    </div>
                                @else
                                    <div class="sd-file-icon-box">
                                        <svg style="width: 44px; height: 44px;" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="9" y="5" width="30" height="38" rx="6" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.8"/>
                                            <path d="M16 19h16M16 25h16M16 31h10" stroke="#006A71" stroke-width="2.2" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                @endif
                            </div>

                            <div class="sd-file-content">
                                <div class="w-full text-left">
                                    <h3 class="sd-file-name" title="{{ $file->nama_file }}">{{ $file->nama_file }}</h3>
                                    <p class="sd-file-sub">{{ $tipe }} • {{ $formattedSize }}</p>
                                </div>

                                <div class="sd-file-footer">
                                    <button type="button" onclick="event.stopPropagation(); openPreviewSumberDaya('{{ $file->id }}')" class="sd-btn-preview">
                                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Preview</span>
                                    </button>

                                    <div class="flex items-center gap-1.5">
                                        <!-- Tombol Download -->
                                        <a href="{{ route('download.sumber.daya', $file->id) }}"
                                            onclick="event.stopPropagation()"
                                            title="Download"
                                            class="relative group flex items-center justify-center w-8 h-8 rounded-lg hover:bg-teal-50 text-[#006A71] transition">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill="currentColor"
                                                    d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z" />
                                            </svg>
                                        </a>

                                        @if (Auth::user()->role == 'admin')
                                        <!-- Tombol Hapus -->
                                        <button type="button"
                                            data-file-id="{{ $file->id }}"
                                            data-file-name="{{ $file->nama_file }}"
                                            onclick="event.stopPropagation(); hapusFileSumberDaya(this.dataset.fileId, this.dataset.fileName)"
                                            title="Hapus"
                                            class="relative group flex items-center justify-center w-8 h-8 rounded-lg hover:bg-red-50 text-red-500 transition">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd"
                                                    d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

    </main>

    <!-- Modal Pilihan Panduan: Informasi Panduan (lama) & Panduan Pengguna (interaktif) -->
    <style>
        .pc-backdrop {
            background-color: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        .pc-card {
            width: 100%;
            max-width: 660px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 24px 54px -12px rgba(15, 23, 42, 0.28);
            overflow: hidden;
        }

        .pc-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 26px 18px;
            background: linear-gradient(135deg, #F0F9FA 0%, #FFFFFF 100%);
            border-bottom: 1px solid #E2E8F0;
        }

        .pc-header-title {
            margin: 0;
            font-size: 1.175rem;
            font-weight: 700;
            color: #006A71;
            line-height: 1.3;
        }

        .pc-header-sub {
            margin: 4px 0 0;
            font-size: 0.8125rem;
            color: #64748B;
            line-height: 1.45;
        }

        .pc-close-btn {
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            border-radius: 9999px;
            border: 1px solid #E2E8F0;
            background: #FFFFFF;
            color: #64748B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.16s ease;
        }

        .pc-close-btn:hover {
            background: #F1F5F9;
            color: #0F172A;
            border-color: #CBD5E1;
        }

        .pc-body {
            padding: 24px 26px 26px;
        }

        .pc-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .pc-choice-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            padding: 20px;
            text-align: left;
            background: #FFFFFF;
            border: 1.5px solid #E2E8F0;
            border-radius: 16px;
            cursor: pointer;
            transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        .pc-choice-card:hover {
            transform: translateY(-2px);
            border-color: #48A6A7;
            background: #FAFEFE;
            box-shadow: 0 12px 24px -8px rgba(0, 106, 113, 0.16);
        }

        .pc-choice-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }

        .pc-icon-box {
            width: 46px;
            height: 46px;
            min-width: 46px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .pc-icon-box.is-teal {
            background: #E6F4F4;
            color: #006A71;
        }

        .pc-icon-box.is-coral {
            background: #FEF2F2;
            color: #DC2626;
        }

        .pc-pill {
            font-size: 0.6875rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 9999px;
            letter-spacing: 0.02em;
        }

        .pc-pill.is-teal {
            background: #E6F4F4;
            color: #006A71;
        }

        .pc-pill.is-coral {
            background: #FEE2E2;
            color: #B91C1C;
        }

        .pc-choice-title {
            margin: 0 0 6px;
            font-size: 0.975rem;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.35;
        }

        .pc-choice-desc {
            margin: 0;
            font-size: 0.8rem;
            color: #64748B;
            line-height: 1.55;
        }

        .pc-choice-cta {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #006A71;
            padding-top: 10px;
            border-top: 1px solid #F1F5F9;
        }

        .pc-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9px;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            color: #475569;
            font-size: 0.785rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            margin-bottom: 16px;
        }

        .pc-back-btn:hover {
            background: #E6F4F4;
            border-color: #9ACBD0;
            color: #006A71;
        }

        .pc-tour-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 18px 20px;
            border-radius: 16px;
            border: 1.5px solid #E2E8F0;
            background: #FAFCFD;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .pc-tour-card:hover {
            border-color: #48A6A7;
            box-shadow: 0 10px 20px -8px rgba(0, 106, 113, 0.14);
        }

        .pc-tour-left {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            min-width: 0;
            flex: 1 1 auto;
        }

        .pc-tour-title-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 6px;
        }

        .pc-tour-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.35;
        }

        .pc-tour-desc {
            margin: 0;
            font-size: 0.8rem;
            color: #64748B;
            line-height: 1.55;
        }

        .pc-start-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 18px;
            border-radius: 11px;
            border: none;
            background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%);
            color: #FFFFFF;
            font-size: 0.8125rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 106, 113, 0.25);
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }

        .pc-start-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 106, 113, 0.35);
        }

        @media (max-width: 640px) {
            .pc-header {
                padding: 18px 18px 14px;
            }
            .pc-body {
                padding: 18px;
            }
            .pc-grid {
                grid-template-columns: 1fr;
            }
            .pc-tour-card {
                flex-direction: column;
                align-items: stretch;
            }
            .pc-start-btn {
                width: 100%;
            }
        }
    </style>

    <div id="panduanChooserModal" tabindex="-1" aria-hidden="true"
        class="pc-backdrop hidden fixed inset-0 z-50 justify-center items-center w-full h-full p-4 overflow-y-auto">
        <div class="pc-card my-auto">
            <!-- Header -->
            <div class="pc-header">
                <div>
                    <h3 id="panduanChooserTitle" class="pc-header-title">Panduan Penggunaan Website</h3>
                    <p id="panduanChooserSubtitle" class="pc-header-sub">Pilih jenis panduan yang ingin Anda buka.</p>
                </div>
                <button type="button" id="btnClosePanduanChooser" onclick="closePanduanChooserModal()" aria-label="Tutup modal" class="pc-close-btn">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Tampilan 1: Dua Pilihan Utama -->
            <div id="panduanChooserMainView" class="pc-body">
                <div class="pc-grid">
                    <!-- Pilihan 1: Informasi Panduan (Panduan Lama Utuh) -->
                    <button type="button" id="btnPilihInformasiPanduan" onclick="pilihInformasiPanduan()" class="pc-choice-card">
                        <div>
                            <div class="pc-choice-top">
                                <span class="pc-icon-box is-teal">
                                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                </span>
                                <span class="pc-pill is-teal">{{ $panduanTotalSteps }} Langkah</span>
                            </div>
                            <h4 class="pc-choice-title">Informasi Panduan</h4>
                            <p class="pc-choice-desc">
                                {{ $panduanCardDesc }}
                            </p>
                        </div>
                        <span class="pc-choice-cta">
                            <span>Buka Informasi Panduan</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </span>
                    </button>

                    <!-- Pilihan 2: Panduan Pengguna (Guided Tutorial Interaktif) -->
                    <button type="button" id="btnPilihPanduanPengguna" onclick="showPanduanTutorialList()" class="pc-choice-card">
                        <div>
                            <div class="pc-choice-top">
                                <span class="pc-icon-box is-coral">
                                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
                                    </svg>
                                </span>
                                <span class="pc-pill is-coral">Interaktif</span>
                            </div>
                            <h4 class="pc-choice-title">Panduan Pengguna</h4>
                            <p class="pc-choice-desc">
                                Tutorial interaktif langsung pada halaman website dengan sorotan elemen dan penunjuk langkah demi langkah.
                            </p>
                        </div>
                        <span class="pc-choice-cta">
                            <span>Pilih Tutorial Interaktif</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </span>
                    </button>
                </div>
            </div>

            <!-- Tampilan 2: Daftar Tutorial Interaktif -->
            <div id="panduanTutorialListView" class="hidden pc-body">
                <div>
                    <button type="button" onclick="backToPanduanChooserMain()" class="pc-back-btn">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Kembali ke Pilihan Panduan</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div id="tourCardPengisianRekognisi" class="pc-tour-card">
                        <div class="pc-tour-left">
                            <span class="pc-icon-box is-teal">
                                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </span>
                            <div>
                                <div class="pc-tour-title-row">
                                    <span class="pc-tour-title">Panduan Pengisian Form Rekognisi</span>
                                    <span class="pc-pill is-teal">Interaktif</span>
                                </div>
                                <p class="pc-tour-desc">
                                    Panduan langkah demi langkah mulai dari halaman Rekognisi Dosen, memilih kategori Rekognisi, mengisi formulir, mengunggah bukti, hingga penyimpanan Draft dan pengajuan di halaman Detail.
                                </p>
                            </div>
                        </div>
                        <button type="button" id="btnMulaiTutorialRekognisi"
                            onclick="mulaiTutorialInteraktif('pengisian-rekognisi')"
                            class="pc-start-btn">
                            <span>Mulai Panduan</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openPanduanChooserModal() {
            const modal = document.getElementById('panduanChooserModal');
            if (!modal) return;
            backToPanduanChooserMain();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closePanduanChooserModal() {
            const modal = document.getElementById('panduanChooserModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function showPanduanTutorialList() {
            const mainView = document.getElementById('panduanChooserMainView');
            const listView = document.getElementById('panduanTutorialListView');
            const titleEl = document.getElementById('panduanChooserTitle');
            const subEl = document.getElementById('panduanChooserSubtitle');
            if (mainView) mainView.classList.add('hidden');
            if (listView) listView.classList.remove('hidden');
            if (titleEl) titleEl.textContent = 'Panduan Pengguna Interaktif';
            if (subEl) subEl.textContent = 'Pilih tutorial di bawah untuk memulai panduan langkah demi langkah.';
        }

        function backToPanduanChooserMain() {
            const mainView = document.getElementById('panduanChooserMainView');
            const listView = document.getElementById('panduanTutorialListView');
            const titleEl = document.getElementById('panduanChooserTitle');
            const subEl = document.getElementById('panduanChooserSubtitle');
            if (mainView) mainView.classList.remove('hidden');
            if (listView) listView.classList.add('hidden');
            if (titleEl) titleEl.textContent = 'Panduan Penggunaan Website';
            if (subEl) subEl.textContent = 'Pilih jenis panduan yang ingin Anda buka.';
        }

        function pilihInformasiPanduan() {
            closePanduanChooserModal();
            openPanduanModal();
        }

        function mulaiTutorialInteraktif(tourId) {
            closePanduanChooserModal();
            if (window.GuidedTutorial && typeof window.GuidedTutorial.start === 'function') {
                window.GuidedTutorial.start(tourId);
            }
        }
    </script>

    <!-- Modal Detail Panduan Pengguna (Hanya bisa ditutup lewat tombol Lewati/Selesai) -->
    <style>
        .panduan-items-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .panduan-modal-footer {
            background-color: #F8FAFC;
            border-top: 1px solid rgba(226, 232, 240, 0.85);
            padding: 14px 28px 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .panduan-stepper-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #E2E8F0;
        }
        .panduan-nav-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .panduan-doc-actions {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .panduan-doc-download-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 12px;
            background-color: #E6F4F4;
            border: 1.5px solid rgba(0, 106, 113, 0.28);
            color: #006A71;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            line-height: 1.25;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .panduan-doc-download-btn:hover {
            background-color: #006A71;
            border-color: #006A71;
            color: #FFFFFF;
        }
        .panduan-doc-preview-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 12px;
            background-color: #FFFFFF;
            border: 1.5px solid #CBD5E1;
            color: #0F172A;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .panduan-doc-preview-btn:hover {
            background-color: #F0F9FA;
            border-color: #48A6A7;
            color: #006A71;
        }
        .panduan-doc-empty-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 10px;
            background-color: #F1F5F9;
            border: 1px dashed #CBD5E1;
            color: #64748B;
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.3;
        }
        .panduan-step-nav-group {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-left: auto;
        }
        @media (max-width: 640px) {
            .panduan-items-grid {
                grid-template-columns: minmax(0, 1fr);
            }
            .panduan-modal-footer {
                padding: 14px 16px 16px;
            }
            .panduan-nav-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .panduan-doc-actions {
                width: 100%;
                justify-content: flex-start;
            }
            .panduan-step-nav-group {
                width: 100%;
                margin-left: 0;
                justify-content: flex-end;
            }
        }
    </style>
    <div id="panduanPenggunaModal" tabindex="-1" aria-hidden="true"
        style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px);"
        class="hidden fixed inset-0 z-50 justify-center items-center w-full h-full p-3 sm:p-6 overflow-y-auto">
        <div style="max-width: 52rem;" class="relative w-full max-w-4xl my-auto">
            <!-- Modal Card (Clean Tanpa Header Tambahan) -->
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col border border-gray-100">
                <!-- Area Konten Panduan (Dinamis per Langkah dengan Tinggi Terkunci Stabil) -->
                <div id="panduanContentArea" style="min-height: 440px;" class="bg-white p-6 sm:p-7 flex flex-col justify-between">
                    <!-- Disuntikkan via renderPanduanStep() -->
                </div>

                <!-- Footer Modal: Baris Indikator Langkah + Baris Navigasi (Kiri: Download & Preview, Kanan: Lewati - Sebelumnya - Selanjutnya) -->
                <div class="panduan-modal-footer">
                    <!-- Baris 1: Stepper Dots & Indikator Langkah -->
                    <div class="panduan-stepper-row">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <div id="panduanDots" class="flex items-center gap-1.5 flex-wrap">
                                <!-- Dots digenerate via JS -->
                            </div>
                            <span id="panduanStepIndicator" class="text-xs font-semibold text-gray-600 ml-1">
                                Langkah 1 dari {{ $panduanTotalSteps }}
                            </span>
                        </div>
                    </div>

                    <!-- Baris 2: Area Navigasi Sejajar (Kiri: Download & Preview Dokumen, Kanan: Lewati - Sebelumnya - Selanjutnya/Selesai) -->
                    <div id="panduanNavigationBar" class="panduan-nav-bar">
                        <!-- Sisi Kiri: Aksi Dokumen Buku Panduan (Download & Preview) atau Status Kosong -->
                        <div class="panduan-doc-actions">
                            @if (!empty($panduanDocument))
                                <a id="btnDownloadGuideBookDocument"
                                    href="{{ $panduanDocument['download_url'] }}"
                                    title="Download {{ $panduanDocument['nama_file'] }} ({{ $panduanDocument['size_formatted'] }})"
                                    class="panduan-doc-download-btn">
                                    <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Download {{ $panduanDocument['extension'] }} ({{ $panduanDocument['size_formatted'] }})</span>
                                </a>
                                <button type="button"
                                    id="btnPreviewGuideBookDocument"
                                    onclick="openGuideBookDocumentPreview()"
                                    title="Pratinjau {{ $panduanDocument['nama_file'] }}"
                                    class="panduan-doc-preview-btn">
                                    <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Preview</span>
                                </button>
                            @else
                                <span id="guideBookDocumentEmptyState" class="panduan-doc-empty-pill">
                                    <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Dokumen Buku Panduan belum tersedia.</span>
                                </span>
                            @endif
                        </div>

                        <!-- Sisi Kanan: Tombol Navigasi (Lewati - Sebelumnya - Selanjutnya/Selesai) -->
                        <div class="panduan-step-nav-group">
                            <!-- Tombol Lewati -->
                            <button type="button" id="btnSkipPanduan" onclick="closePanduanModal()"
                                style="display: inline-flex; align-items: center; justify-content: center; background-color: transparent; border: none; color: #64748B; font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; padding: 9px 16px; border-radius: 12px; cursor: pointer; transition: all 0.15s ease;"
                                onmouseover="this.style.color='#0F172A'; this.style.backgroundColor='#E2E8F0';"
                                onmouseout="this.style.color='#64748B'; this.style.backgroundColor='transparent';">
                                Lewati
                            </button>

                            <!-- Tombol Sebelumnya -->
                            <button type="button" id="btnPrevPanduan" onclick="prevPanduanStep()"
                                style="display: none; align-items: center; gap: 7px; background-color: #FFFFFF; border: 1.5px solid #CBD5E1; color: #334155; font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; padding: 9px 18px; border-radius: 12px; cursor: pointer; transition: all 0.15s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.04);"
                                onmouseover="this.style.backgroundColor='#F8FAFC'; this.style.borderColor='#94A3B8'; this.style.color='#0F172A';"
                                onmouseout="this.style.backgroundColor='#FFFFFF'; this.style.borderColor='#CBD5E1'; this.style.color='#334155';">
                                <svg style="width: 15px; height: 15px; display: block;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path>
                                </svg>
                                <span>Sebelumnya</span>
                            </button>

                            <!-- Tombol Selanjutnya / Selesai (Tanpa Centang) -->
                            <button type="button" id="btnNextPanduan" onclick="nextPanduanStep()"
                                style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%); border: none; color: #FFFFFF; font-family: 'Inter', sans-serif; font-size: 13.5px; font-weight: 600; padding: 9.5px 22px; border-radius: 12px; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 3px 10px rgba(0, 106, 113, 0.28);"
                                onmouseover="this.style.boxShadow='0 5px 14px rgba(0, 106, 113, 0.38)'; this.style.transform='translateY(-1px)';"
                                onmouseout="this.style.boxShadow='0 3px 10px rgba(0, 106, 113, 0.28)'; this.style.transform='translateY(0)';">
                                <span id="btnNextPanduanText">Selanjutnya</span>
                                <svg id="btnNextPanduanIcon" style="width: 15px; height: 15px; display: block;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (!empty($panduanDocument))
        <!-- Modal Preview Dokumen Buku Panduan (Terproteksi per Role) -->
        <div id="guideBookDocPreviewModal" tabindex="-1" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="guideBookDocPreviewTitle"
            onclick="if (event.target === this) closeGuideBookDocumentPreview();"
            style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 60;"
            class="hidden fixed inset-0 justify-center items-center w-full h-full p-3 sm:p-6 overflow-y-auto">
            <div style="max-width: 56rem; max-height: 90vh;" class="relative w-full my-auto bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden flex flex-col">
                <div style="background: linear-gradient(135deg, #F0F9FA 0%, #FFFFFF 100%);" class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3 flex-wrap">
                    <div class="min-w-0 flex-1">
                        <h3 id="guideBookDocPreviewTitle" class="text-base font-bold text-[#006A71] truncate" style="margin: 0;">
                            {{ $panduanDocument['title'] }}
                        </h3>
                        <p id="guideBookDocPreviewMeta" class="text-xs text-gray-500 truncate" style="margin: 2px 0 0;">
                            {{ $panduanDocument['nama_file'] }} • {{ $panduanDocument['extension'] }} • {{ $panduanDocument['size_formatted'] }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a id="guideBookDocPreviewDownloadBtn"
                            href="{{ $panduanDocument['download_url'] }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#E6F4F4] text-[#006A71] hover:bg-[#006A71] hover:text-white transition"
                            style="text-decoration: none;">
                            <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Download</span>
                        </a>
                        <button type="button" id="btnCloseGuideBookDocPreview" onclick="closeGuideBookDocumentPreview()"
                            aria-label="Tutup pratinjau dokumen Buku Panduan"
                            class="w-9 h-9 rounded-full border border-gray-200 bg-white text-gray-500 hover:bg-gray-100 hover:text-gray-900 inline-flex items-center justify-center transition cursor-pointer">
                            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-4 sm:p-5 bg-[#F8FAFC] flex-1 overflow-y-auto">
                    @if (!empty($panduanDocument['is_previewable']) && !empty($panduanDocument['preview_url']))
                        <iframe id="guideBookDocPdfFrame"
                            data-preview-src="{{ $panduanDocument['preview_url'] }}#view=FitH"
                            src="about:blank"
                            title="Pratinjau {{ $panduanDocument['nama_file'] }}"
                            style="width: 100%; height: 68vh; min-height: 400px; border: 1px solid #E2E8F0; border-radius: 12px; background: #FFFFFF; display: block;">
                        </iframe>
                    @else
                        <div id="guideBookDocNonPreviewableNotice"
                            style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 48px 24px; background: #FFFFFF; border: 1px dashed #CBD5E1; border-radius: 14px; gap: 14px;">
                            <div style="width: 58px; height: 58px; border-radius: 9999px; background: #EFF6FF; color: #1D4ED8; display: flex; align-items: center; justify-content: center;">
                                <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-gray-900" style="margin: 0 0 6px;">
                                    Pratinjau Langsung Tidak Tersedia untuk Format {{ $panduanDocument['extension'] }}
                                </h4>
                                <p class="text-sm text-gray-600 max-w-md mx-auto" style="margin: 0; line-height: 1.55;">
                                    Format dokumen <strong>{{ $panduanDocument['extension'] }}</strong> tidak mendukung pratinjau langsung di browser. Silakan unduh dokumen di bawah ini untuk membukanya pada perangkat Anda.
                                </p>
                            </div>
                            <a id="guideBookDocNonPreviewableDownloadBtn"
                                href="{{ $panduanDocument['download_url'] }}"
                                style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 12px; background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%); color: #FFFFFF; font-size: 13.5px; font-weight: 600; text-decoration: none; box-shadow: 0 4px 12px rgba(0, 106, 113, 0.25);">
                                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Download Dokumen ({{ $panduanDocument['extension'] }})</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <script>
        function openGuideBookDocumentPreview() {
            const modal = document.getElementById('guideBookDocPreviewModal');
            if (!modal) return;

            const iframe = document.getElementById('guideBookDocPdfFrame');
            if (iframe) {
                const targetSrc = iframe.getAttribute('data-preview-src');
                if (targetSrc && iframe.getAttribute('src') !== targetSrc) {
                    iframe.setAttribute('src', targetSrc);
                }
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeGuideBookDocumentPreview() {
            const modal = document.getElementById('guideBookDocPreviewModal');
            if (!modal) return;

            modal.classList.add('hidden');
            modal.classList.remove('flex');

            const iframe = document.getElementById('guideBookDocPdfFrame');
            if (iframe) {
                iframe.setAttribute('src', 'about:blank');
            }
        }
    </script>

    <!--Modal Tambah Sumber Daya-->
    <!--Modal Unggah Sumber Daya-->
    <div id="uploadBuktiSumberDayaModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Unggah Sumber Daya
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="uploadBuktiSumberDayaModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <!-- Modal body -->
                <div class="p-4 md:p-5 max-h-96 overflow-y-auto">
                    <form class="space-y-4" action="#">
                        <div>
                            <label for="namaFile" class="block mb-2 text-sm font-medium text-gray-900">Nama
                                File</label>
                            <input type="text" name="namaFile" id="namaFile"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukan nama file" required />
                            <p id="helpJudul" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <!-- Upload Bukti SumberDaya (Drag & Drop) -->
                        <div class="mb-4">
                            <label class="block mb-2 text-sm font-medium text-gray-900">Unggah Sumber Daya
                                <span class="text-gray-400 font-normal">(PDF, DOC, DOCX, JPG, JPEG, PNG, WEBP, maks. 5 MB)</span></label>

                            <div id="drop-area"
                                class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed border-gray-300 rounded-lg bg-gray-100 hover:border-gray-400 cursor-pointer hover:bg-gray-200 transition">
                                <p class="text-sm text-gray-700 mt-4 text-center">Tarik dan letakkan file PDF, Word (DOC/DOCX), atau Gambar (JPG/PNG/WEBP) di sini atau klik untuk unggah</p>
                                <input type="file" id="fileSumberDaya" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" class="hidden"
                                    onchange="handleFiles(this.files)">
                                <button type="button" onclick="document.getElementById('fileSumberDaya').click()"
                                    class="mt-4 mb-6 text-white bg-[#48A6A7] hover:bg-[#006A71] font-medium rounded px-4 py-1 text-sm">
                                    Pilih File
                                </button>
                            </div>
                            <p id="helpFileSumberDaya" class="help is-hidden text-xs mt-2 mb-4 text-red-400"></p>
                            <!-- Preview File -->
                            <div id="preview" class="mt-4 space-y-4"></div>
                        </div>

                        <script>
                            const dropArea = document.getElementById('drop-area');
                            const preview = document.getElementById('preview');
                            const fileInputEl = document.getElementById('fileSumberDaya');

                            dropArea.addEventListener('click', (e) => {
                                if (e.target.tagName !== 'BUTTON' && !e.target.closest('button') && !e.target.closest('#preview')) {
                                    fileInputEl.click();
                                }
                            });

                            dropArea.addEventListener('dragover', (e) => {
                                e.preventDefault();
                                dropArea.classList.add('bg-gray-200');
                            });

                            dropArea.addEventListener('dragleave', () => {
                                dropArea.classList.remove('bg-gray-200');
                            });

                            dropArea.addEventListener('drop', (e) => {
                                e.preventDefault();
                                dropArea.classList.remove('bg-gray-200');
                                const files = e.dataTransfer.files;
                                if (files && files.length > 0) {
                                    try {
                                        fileInputEl.files = files;
                                    } catch (err) {
                                        const dt = new DataTransfer();
                                        for (let i = 0; i < files.length; i++) {
                                            dt.items.add(files[i]);
                                        }
                                        fileInputEl.files = dt.files;
                                    }
                                    $('#helpFileSumberDaya').text('').removeClass('is-danger');
                                    handleFiles(files);
                                }
                            });

                            function handleFiles(files) {
                                preview.innerHTML = '';
                                if (!files || files.length === 0) return;

                                const galat = validasiBerkasSumberDaya(files[0]);
                                if (galat) {
                                    fileInputEl.value = '';
                                    $('#helpFileSumberDaya').text(galat.text).addClass('is-danger').removeClass('is-hidden');
                                    Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                                    return;
                                }

                                const namaFileInput = document.getElementById('namaFile');
                                if (namaFileInput && (!namaFileInput.value || namaFileInput.value.trim() === '')) {
                                    namaFileInput.value = files[0].name.replace(/\.[^/.]+$/, "");
                                }
                                $('#helpFileSumberDaya').text('').removeClass('is-danger');

                                for (const file of files) {
                                    const fileItem = document.createElement('div');
                                    fileItem.className = 'p-4 border rounded bg-white shadow-sm relative';

                                    const closeBtn = document.createElement('button');
                                    closeBtn.type = 'button';
                                    closeBtn.innerHTML = '×';
                                    closeBtn.className = 'absolute top-2 right-2 text-red-500 hover:text-red-700 text-xl font-bold';
                                    closeBtn.onclick = (e) => {
                                        e.stopPropagation();
                                        fileItem.remove();
                                        fileInputEl.value = '';
                                    };

                                    if (file.type.startsWith('image/')) {
                                        const reader = new FileReader();
                                        reader.onload = (e) => {
                                            fileItem.innerHTML = `
                                      <img class="object-cover rounded mb-2 border preview-img" />
                                      <p class="font-medium break-words preview-name"></p>
                                      <p class="text-sm text-gray-600 preview-type"></p>
                                      <p class="text-sm text-gray-600 preview-size"></p>
                                    `;
                                            fileItem.querySelector('.preview-img').src = e.target.result;
                                            fileItem.querySelector('.preview-name').textContent = file.name;
                                            fileItem.querySelector('.preview-type').textContent = `Type: ${file.type || 'Unknown'}`;
                                            fileItem.querySelector('.preview-size').textContent = `Size: ${file.size >= 1048576 ? (file.size / 1048576).toFixed(2) + ' MB' : (file.size / 1024).toFixed(2) + ' KB'}`;
                                            fileItem.appendChild(closeBtn);
                                            preview.appendChild(fileItem);
                                        };
                                        reader.readAsDataURL(file);
                                    } else {
                                        fileItem.innerHTML = `
                                    <div class="flex items-center gap-2">
                                      <svg class="w-6 h-6 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M8 2a1 1 0 00-1 1v1H5a1 1 0 00-1 1v10a2 2 0 002 2h6a2 2 0 002-2V5a1 1 0 00-1-1H8z" />
                                      </svg>
                                      <div>
                                        <p class="font-medium break-words preview-name"></p>
                                        <p class="text-sm text-gray-600 preview-type"></p>
                                        <p class="text-sm text-gray-600 preview-size"></p>
                                      </div>
                                    </div>
                                  `;
                                        fileItem.querySelector('.preview-name').textContent = file.name;
                                        fileItem.querySelector('.preview-type').textContent = `Type: ${file.type || 'Unknown'}`;
                                        fileItem.querySelector('.preview-size').textContent = `Size: ${file.size >= 1048576 ? (file.size / 1048576).toFixed(2) + ' MB' : (file.size / 1024).toFixed(2) + ' KB'}`;
                                        fileItem.appendChild(closeBtn);
                                        preview.appendChild(fileItem);
                                    }
                                }
                            }
                        </script>

                    </form>
                </div>
                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="uploadFileSumberDaya()"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Unggah Sumber Daya
                    </button>
                    <button data-modal-hide="uploadBuktiSumberDayaModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Styling Khusus Card Panduan Penggunaan Website -->
    <style>
        .sd-panduan-card {
            width: 300px;
            min-width: 300px;
            max-width: 300px;
            min-height: 260px;
            border-radius: 20px;
            background: #ffffff;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .sd-panduan-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px -6px rgba(0, 106, 113, 0.16);
            border-color: #99D5D6;
        }
        @media (max-width: 640px) {
            .sd-panduan-card {
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }
        }
        .sd-panduan-banner {
            position: relative;
            height: 122px;
            width: 100%;
            padding: 14px 14px 10px 16px;
            background: linear-gradient(135deg, #E6F4F4 0%, #CFEBEC 100%);
            border-bottom: 1px solid rgba(0, 106, 113, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .sd-panduan-badge {
            position: absolute;
            top: 10px;
            right: 12px;
            z-index: 2;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            padding: 3px 9px;
            border-radius: 9999px;
            background-color: #006A71;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(0, 106, 113, 0.22);
        }
        .sd-panduan-banner-copy {
            width: 58%;
            text-align: left;
            z-index: 1;
        }
        .sd-panduan-banner-copy h4 {
            margin: 0;
            font-family: 'Montserrat', sans-serif;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.35;
            color: #0F4C52;
        }
        .sd-panduan-banner-copy p {
            margin: 4px 0 0;
            font-family: 'Inter', sans-serif;
            font-size: 8.5px;
            color: #3B7A7E;
            line-height: 1.3;
        }
        .sd-panduan-banner-art {
            width: 42%;
            height: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: flex-end;
            padding-top: 16px;
        }
        .sd-panduan-hero-img {
            max-height: 86px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            display: block;
            filter: drop-shadow(0 3px 6px rgba(15, 23, 42, 0.12));
            transition: transform 0.25s ease;
        }
        .sd-panduan-card:hover .sd-panduan-hero-img {
            transform: scale(1.04);
        }
        .sd-panduan-content {
            flex: 1;
            padding: 13px 16px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
            text-align: left;
        }
        .sd-panduan-title {
            margin: 0 0 3px;
            font-size: 0.875rem;
            font-weight: 700;
            color: #1E293B;
            line-height: 1.3;
            transition: color 0.18s ease;
        }
        .sd-panduan-card:hover .sd-panduan-title {
            color: #006A71;
        }
        .sd-panduan-desc {
            margin: 0;
            font-size: 0.72rem;
            color: #64748B;
            line-height: 1.4;
        }
        .sd-panduan-btn {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(0, 106, 113, 0.2);
            transition: filter 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
        }
        .sd-panduan-btn:hover {
            filter: brightness(0.94);
            box-shadow: 0 5px 14px rgba(0, 106, 113, 0.28);
        }
    </style>

    <!-- Modal Preview File Sumber Daya & Styling Kartu -->
    <style>
        .sd-file-card {
            width: 300px;
            min-width: 300px;
            max-width: 300px;
            height: 260px;
            border-radius: 20px;
            background: #ffffff;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .sd-file-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px -6px rgba(0, 106, 113, 0.16);
            border-color: #99D5D6;
        }
        @media (max-width: 640px) {
            .sd-file-card {
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }
        }
        .sd-file-banner {
            position: relative;
            height: 122px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            border-bottom: 1px solid rgba(15, 23, 42, 0.05);
        }
        .sd-file-badge {
            position: absolute;
            top: 10px;
            right: 12px;
            z-index: 2;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.04em;
            padding: 3px 9px;
            border-radius: 9999px;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
        }
        .sd-file-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }
        .sd-file-card:hover .sd-file-thumb {
            transform: scale(1.04);
        }
        .sd-file-icon-box,
        .sd-img-fallback {
            width: 68px;
            height: 68px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.07);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.22s ease;
        }
        .sd-file-card:hover .sd-file-icon-box,
        .sd-file-card:hover .sd-img-fallback {
            transform: scale(1.06);
        }
        .sd-file-content {
            flex: 1;
            min-height: 0;
            padding: 14px 16px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
        }
        .sd-file-name {
            margin: 0 0 3px;
            font-size: 0.875rem;
            font-weight: 700;
            color: #1E293B;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: color 0.18s ease;
        }
        .sd-file-card:hover .sd-file-name {
            color: #006A71;
        }
        .sd-file-sub {
            margin: 0;
            font-size: 0.75rem;
            color: #64748B;
        }
        .sd-file-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 10px;
            border-top: 1px solid #F1F5F9;
        }
        .sd-btn-preview {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 9px;
            background-color: #E6F4F4;
            color: #006A71;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: background-color 0.16s ease, color 0.16s ease;
        }
        .sd-btn-preview:hover {
            background-color: #006A71;
            color: #ffffff;
        }
        .sd-preview-overlay {
            position: fixed;
            inset: 0;
            z-index: 60;
            background-color: rgba(15, 23, 42, 0.62);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .sd-preview-overlay.is-open {
            display: flex;
        }
        .sd-preview-dialog {
            width: 78vw;
            max-width: 960px;
            max-height: 84vh;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 24px 54px -12px rgba(15, 23, 42, 0.32);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        @media (max-width: 768px) {
            .sd-preview-dialog {
                width: 94vw;
                max-height: 86vh;
                border-radius: 16px;
            }
        }
        .sd-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 16px 22px;
            background: linear-gradient(135deg, #F0F9FA 0%, #FFFFFF 100%);
            border-bottom: 1px solid #E2E8F0;
            flex-shrink: 0;
        }
        .sd-preview-title-wrap {
            min-width: 0;
            flex: 1;
        }
        .sd-preview-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #006A71;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sd-preview-meta {
            margin: 2px 0 0;
            font-size: 0.75rem;
            color: #64748B;
        }
        .sd-preview-header-actions {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .sd-preview-download-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            border-radius: 10px;
            background-color: #E6F4F4;
            color: #006A71;
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.16s ease;
        }
        .sd-preview-download-btn:hover {
            background-color: #CCEAEA;
        }
        .sd-preview-close-btn {
            width: 34px;
            height: 34px;
            border-radius: 9999px;
            border: 1px solid #E2E8F0;
            background: #ffffff;
            color: #64748B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .sd-preview-close-btn:hover {
            background: #F1F5F9;
            color: #0F172A;
            border-color: #CBD5E1;
        }
        .sd-preview-body {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 18px 22px;
            background-color: #F8FAFC;
        }
        .sd-preview-pdf-frame {
            width: 100%;
            height: 66vh;
            min-height: 420px;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            background: #ffffff;
            display: block;
        }
        .sd-preview-img-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 320px;
            width: 100%;
        }
        .sd-preview-img {
            max-width: 100%;
            max-height: 66vh;
            object-fit: contain;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.12);
            background: #ffffff;
        }
        .sd-docx-paper {
            background: #ffffff;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 28px 32px;
            color: #1E293B;
            font-size: 0.92rem;
            line-height: 1.7;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            word-break: break-word;
        }
        .sd-docx-h1 { font-size: 1.35rem; font-weight: 700; color: #0F172A; margin: 0 0 12px; }
        .sd-docx-h2 { font-size: 1.125rem; font-weight: 700; color: #006A71; margin: 16px 0 8px; }
        .sd-docx-h3 { font-size: 1rem; font-weight: 600; color: #334155; margin: 14px 0 6px; }
        .sd-docx-p { margin: 0 0 10px; }
        .sd-docx-list { margin: 0 0 6px; padding-left: 16px; }
        .sd-docx-table-wrap { width: 100%; overflow-x: auto; margin: 14px 0; }
        .sd-docx-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        .sd-docx-table th, .sd-docx-table td { border: 1px solid #CBD5E1; padding: 8px 10px; text-align: left; vertical-align: top; }
        .sd-docx-table th { background-color: #F1F5F9; font-weight: 600; color: #0F172A; }
        .sd-preview-fallback {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 44px 20px;
            background: #ffffff;
            border: 1px dashed #CBD5E1;
            border-radius: 14px;
            gap: 12px;
        }
    </style>

    <div id="previewSumberDayaModal" class="sd-preview-overlay" role="dialog" aria-modal="true" aria-labelledby="previewSumberDayaTitle"
        onclick="if (event.target === this) closePreviewSumberDaya();">
        <div class="sd-preview-dialog">
            <div class="sd-preview-header">
                <div class="sd-preview-title-wrap">
                    <h3 id="previewSumberDayaTitle" class="sd-preview-title">Memuat preview...</h3>
                    <p id="previewSumberDayaMeta" class="sd-preview-meta"></p>
                </div>
                <div class="sd-preview-header-actions">
                    <a id="previewSumberDayaDownloadBtn" href="#" class="sd-preview-download-btn" style="display: none;">
                        <svg style="width: 16px; height: 16px;" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z" />
                        </svg>
                        <span>Download</span>
                    </a>
                    <button type="button" class="sd-preview-close-btn" onclick="closePreviewSumberDaya()" aria-label="Tutup preview">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
            <div id="previewSumberDayaBody" class="sd-preview-body"></div>
        </div>
    </div>

    <script>
        let sdPreviousBodyOverflow = '';

        function renderPreviewFallback(message, downloadUrl) {
            const $body = $('#previewSumberDayaBody').empty();
            const $box = $('<div class="sd-preview-fallback"></div>');
            $box.append(
                '<div style="width: 56px; height: 56px; border-radius: 9999px; background: #E6F4F4; color: #006A71; display: flex; align-items: center; justify-content: center;">' +
                '<svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>' +
                '</div>'
            );
            $('<p class="text-sm font-semibold text-gray-800 max-w-md"></p>').text(message).appendTo($box);
            if (downloadUrl) {
                $('<a class="inline-flex items-center gap-2 bg-[#48A6A7] hover:bg-[#006A71] text-white font-semibold text-sm px-5 py-2.5 rounded-xl transition shadow-sm"></a>')
                    .attr('href', downloadUrl)
                    .append('<svg style="width: 16px; height: 16px;" fill="currentColor" viewBox="0 0 20 20"><path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/></svg>')
                    .append($('<span></span>').text('Download File'))
                    .appendTo($box);
            }
            $body.append($box);
        }

        function openPreviewSumberDaya(fileId) {
            const modal = document.getElementById('previewSumberDayaModal');
            if (!modal) return;

            sdPreviousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            modal.classList.add('is-open');

            $('#previewSumberDayaTitle').text('Memuat preview...');
            $('#previewSumberDayaMeta').text('');
            $('#previewSumberDayaDownloadBtn').hide().attr('href', '#');
            $('#previewSumberDayaBody').html(
                '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:56px 16px;gap:12px;color:#64748B;">' +
                '<svg class="animate-spin" style="width:32px;height:32px;color:#006A71;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>' +
                '<span class="text-sm font-medium">Memuat pratinjau dokumen...</span></div>'
            );

            $.ajax({
                url: '/preview-sumber-daya/' + encodeURIComponent(fileId),
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    $('#previewSumberDayaTitle').text(res.nama_file || 'Preview File');
                    $('#previewSumberDayaMeta').text((res.ext || 'FILE') + (res.formatted_size ? ' • ' + res.formatted_size : ''));

                    if (res.download_url) {
                        $('#previewSumberDayaDownloadBtn').attr('href', res.download_url).show();
                    }

                    const $body = $('#previewSumberDayaBody').empty();

                    if (res.mode === 'pdf' && res.inline_url) {
                        $('<iframe></iframe>')
                            .addClass('sd-preview-pdf-frame')
                            .attr('src', res.inline_url + '#view=FitH')
                            .attr('title', res.nama_file || 'Preview PDF')
                            .appendTo($body);
                    } else if (res.mode === 'image' && res.inline_url) {
                        const $wrap = $('<div class="sd-preview-img-wrap"></div>');
                        $('<img>')
                            .addClass('sd-preview-img')
                            .attr('src', res.inline_url)
                            .attr('alt', res.nama_file || 'Preview Gambar')
                            .appendTo($wrap);
                        $body.append($wrap);
                    } else if (res.mode === 'docx' && res.html) {
                        $('<div class="sd-docx-paper"></div>').html(res.html).appendTo($body);
                    } else {
                        renderPreviewFallback(
                            res.message || 'Preview langsung belum tersedia untuk format file ini. Silakan unduh file untuk membukanya.',
                            res.download_url
                        );
                    }
                },
                error: function(xhr) {
                    const errMsg = (xhr.responseJSON && xhr.responseJSON.error)
                        ? xhr.responseJSON.error
                        : 'Gagal memuat pratinjau file.';
                    $('#previewSumberDayaTitle').text('Preview Tidak Tersedia');
                    $('#previewSumberDayaMeta').text('');
                    renderPreviewFallback(errMsg, '/download-sumber-daya/' + encodeURIComponent(fileId));
                }
            });
        }

        function closePreviewSumberDaya() {
            const modal = document.getElementById('previewSumberDayaModal');
            if (!modal) return;
            modal.classList.remove('is-open');
            document.body.style.overflow = sdPreviousBodyOverflow || '';
            $('#previewSumberDayaBody').empty();
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const guideDocModal = document.getElementById('guideBookDocPreviewModal');
                if (guideDocModal && !guideDocModal.classList.contains('hidden')) {
                    closeGuideBookDocumentPreview();
                    return;
                }
                const modal = document.getElementById('previewSumberDayaModal');
                if (modal && modal.classList.contains('is-open')) {
                    closePreviewSumberDaya();
                }
            }
        });
    </script>

</body>

</html>
