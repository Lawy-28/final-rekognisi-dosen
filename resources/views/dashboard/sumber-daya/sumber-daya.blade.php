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

    let currentPanduanStep = 0;
    const panduanSteps = [
        {
            badge: "Langkah 1 dari 6 • Pengenalan",
            title: "Selamat Datang di Web Rekognisi Dosen",
            description: "Panduan ringkas penggunaan sistem untuk mempermudah pencatatan, pemantauan, dan pengelolaan capaian tridharma dosen.",
            iconSvg: `<svg style="width: 28px; height: 28px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-5.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M12 14v7"></path></svg>`,
            items: [
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>`,
                    title: "Dashboard Terpadu",
                    desc: "Pantau grafik statistik dan total capaian dari 10 jenis rekognisi secara real-time."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`,
                    title: "Pusat Rekapitulasi",
                    desc: "Dokumentasikan capaian rekognisi, karya ilmiah, penelitian, dan pengabdian Anda."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>`,
                    title: "Arsip Bukti Digital",
                    desc: "Simpan dokumen pendukung (SK, sertifikat, surat tugas) secara aman dalam satu tempat."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>`,
                    title: "Siap Pelaporan BKD",
                    desc: "Ekspor seluruh rekapan data ke format Excel (.xlsx) dengan sekali klik untuk akreditasi."
                }
            ]
        },
        {
            badge: "Langkah 2 dari 6 • Profil Akun",
            title: "Kelola & Perbarui Profil Dosen",
            description: "Pastikan informasi kontak dan foto profil Anda selalu terisi dengan data terbaru agar portofolio akurat.",
            iconSvg: `<svg style="width: 28px; height: 28px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>`,
            items: [
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
                    title: "Buka Menu Profil",
                    desc: "Klik foto/avatar di pojok kanan atas navbar untuk membuka halaman Profil Dosen."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>`,
                    title: "Tombol Edit Dosen",
                    desc: "Klik tombol 'Edit Dosen' di kanan atas form untuk mengaktifkan pengeditan nomor telepon dan foto."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>`,
                    title: "Unggah Foto Formal",
                    desc: "Pilih foto resmi berformat JPG atau PNG (maks. 2MB) agar akun profil Anda terlihat profesional."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>`,
                    title: "Keamanan Data Master",
                    desc: "Nama lengkap, NIP, fakultas, dan peran dikunci otomatis oleh sistem untuk integritas data kepegawaian."
                }
            ]
        },
        {
            badge: "Langkah 3 dari 6 • Rekognisi Dosen",
            title: "Menambahkan Rekognisi Dosen",
            description: "Catat setiap pengakuan, keahlian, atau aktivitas rekognisi akademik yang Anda peroleh.",
            iconSvg: `<svg style="width: 28px; height: 28px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>`,
            items: [
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>`,
                    title: "Pilih Menu Rekognisi",
                    desc: "Akses menu 'Rekognisi Dosen' melalui bilah navigasi sidebar di sebelah kiri."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
                    title: "Form Tambah Baru",
                    desc: "Klik tombol '+ Tambah Rekognisi' berwarna toska untuk membuka jendela formulir isian."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>`,
                    title: "Lengkapi Rincian",
                    desc: "Isi nama kegiatan rekognisi, tanggal pelaksanaan, serta deskripsi singkat capaian Anda."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
                    title: "Pilih Tingkat Capaian",
                    desc: "Tentukan cakupan rekognisi apakah tingkat Wilayah/Lokal, Nasional, atau Internasional."
                }
            ]
        },
        {
            badge: "Langkah 4 dari 6 • Ragam Kategori",
            title: "Kategori Tridharma & Rekognisi Lainnya",
            description: "Selain rekognisi umum, sistem menyediakan pencatatan terstruktur untuk seluruh rumpun kegiatan tridharma.",
            iconSvg: `<svg style="width: 28px; height: 28px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>`,
            items: [
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>`,
                    title: "Publikasi & HKI",
                    desc: "Catat artikel jurnal, prosiding seminar, serta perolehan Hak Cipta dan Paten (HKI)."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>`,
                    title: "Penelitian & Pengabdian",
                    desc: "Dokumentasikan pelaksanaan riset pendanaan dan pengabdian kepada masyarakat."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>`,
                    title: "Visiting & Penghargaan",
                    desc: "Input data sebagai Visiting Lecturer, narasumber ahli, dan penghargaan akademik."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>`,
                    title: "Pencarian Pintar",
                    desc: "Gunakan fitur pencarian dan filter untuk menemukan riwayat kegiatan berdasarkan tahun."
                }
            ]
        },
        {
            badge: "Langkah 5 dari 6 • Dokumen & Tim",
            title: "Unggah Berkas Bukti & Kolaborasi",
            description: "Kelengkapan dokumen fisik sangat penting untuk proses audit mutu, akreditasi, dan verifikasi.",
            iconSvg: `<svg style="width: 28px; height: 28px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>`,
            items: [
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>`,
                    title: "Buka Halaman Detail",
                    desc: "Klik icon 'mata' pada baris rekognisi yang ingin Anda lengkapi berkas buktinya."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>`,
                    title: "Unggah Dokumen Bukti",
                    desc: "Lampirkan berkas bukti seperti SK, surat tugas, atau sertifikat dalam format PDF atau Gambar."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>`,
                    title: "Kolaborasi Dosen",
                    desc: "Tambahkan rekan dosen jika rekognisi/kegiatan dilakukan bersama tim dosen lain."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>`,
                    title: "Kolom Komentar",
                    desc: "Pantau masukan dari admin jika berkas bukti rekognisi yang diajukan belum lengkap atau butuh perbaikan."
                }
            ]
        },
        {
            badge: "Langkah 6 dari 6 • Selesai",
            title: "Unduh Template & Ekspor Laporan",
            description: "Manfaatkan berkas resmi fakultas dan unduh rekapitulasi capaian Anda kapan saja.",
            iconSvg: `<svg style="width: 28px; height: 28px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`,
            items: [
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>`,
                    title: "Unduh Template Resmi",
                    desc: "Di halaman Sumber Daya ini, unduh template surat tugas dan format berkas resmi fakultas."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`,
                    title: "Ekspor ke Excel",
                    desc: "Klik tombol download pada menu Rekognisi untuk mencetak seluruh rekap data ke Excel (.xlsx)."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>`,
                    title: "Akses Fleksibel",
                    desc: "Website dapat diakses secara fleksibel baik melalui laptop, komputer kantor, maupun ponsel."
                },
                {
                    icon: `<svg style="width: 20px; height: 20px; display: block;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
                    title: "Siap Digunakan!",
                    desc: "Anda telah memahami alur sistem. Klik 'Selesai' di bawah untuk mulai mengelola rekognisi."
                }
            ]
        }
    ];

    function renderPanduanStep(index) {
        currentPanduanStep = Math.max(0, Math.min(index, panduanSteps.length - 1));
        const step = panduanSteps[currentPanduanStep];

        const contentHtml = `
            <div style="width: 100%; display: flex; flex-direction: column; justify-content: space-between; height: 100%;">
                <!-- Header Langkah: Banner Elegan dengan Icon, Badge, Judul & Subjudul (Tinggi Terkunci Stabil) -->
                <div style="display: flex; align-items: flex-start; gap: 18px; padding: 18px 20px; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 16px; margin-bottom: 18px; min-height: 106px;">
                    <!-- Icon Utama Langkah -->
                    <div style="width: 54px; height: 54px; min-width: 54px; min-height: 54px; background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #ffffff; box-shadow: 0 4px 12px rgba(0, 106, 113, 0.25); flex-shrink: 0;">
                        ${step.iconSvg}
                    </div>
                    <!-- Teks Informasi Langkah -->
                    <div style="flex: 1; min-width: 0;">
                        <span style="display: inline-block; background-color: #E6F4F4; color: #006A71; font-weight: 600; font-size: 11px; padding: 3px 11px; border-radius: 9999px; margin-bottom: 6px; border: 1px solid rgba(0, 106, 113, 0.2); font-family: 'Inter', sans-serif;">
                            ${step.badge}
                        </span>
                        <h3 style="font-family: 'Montserrat', sans-serif; font-size: 19px; font-weight: 700; color: #0F172A; margin: 0 0 5px 0; line-height: 1.3;">
                            ${step.title}
                        </h3>
                        <p style="font-family: 'Inter', sans-serif; font-size: 13px; color: #64748B; margin: 0; line-height: 1.5;">
                            ${step.description}
                        </p>
                    </div>
                </div>

                <!-- 4 Kotak Fitur / Poin Panduan (Grid 2 Kolom dengan Tinggi Terkunci Stabil) -->
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px;">
                    ${step.items.map(item => `
                        <div style="display: flex; flex-direction: row; align-items: flex-start; gap: 14px; padding: 16px 18px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03); min-height: 88px; transition: all 0.2s ease;"
                            onmouseover="this.style.borderColor='#48A6A7'; this.style.backgroundColor='#FAFCFD'; this.style.boxShadow='0 4px 12px rgba(72,166,167,0.12)'; this.style.transform='translateY(-2px)';"
                            onmouseout="this.style.borderColor='#E2E8F0'; this.style.backgroundColor='#FFFFFF'; this.style.boxShadow='0 1px 3px rgba(0, 0, 0, 0.03)'; this.style.transform='translateY(0)';"
                        >
                            <!-- Icon Box Fitur -->
                            <div style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; max-width: 42px; max-height: 42px; background-color: #EBF6F6; border: 1px solid #C2E5E6; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #006A71; flex-shrink: 0; margin-top: 2px;">
                                ${item.icon}
                            </div>
                            <!-- Konten: Judul & Subjudul -->
                            <div style="flex: 1; min-width: 0; display: flex; flex-direction: column;">
                                <h4 style="font-family: 'Montserrat', sans-serif; font-size: 14px; font-weight: 700; color: #1E293B; margin: 0 0 4px 0; line-height: 1.35; display: block;">
                                    ${item.title}
                                </h4>
                                <p style="font-family: 'Inter', sans-serif; font-size: 12px; color: #64748B; margin: 0; line-height: 1.5; display: block;">
                                    ${item.desc}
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
                // Langkah Aktif: Lingkaran Toska Elegan dengan bayangan dan nomor
                dotsHtml += `
                    <button type="button" onclick="goToPanduanStep(${i})" title="Langkah ${i+1}"
                        style="width: 28px; height: 28px; min-width: 28px; border-radius: 9999px; background: linear-gradient(135deg, #48A6A7 0%, #006A71 100%); color: #FFFFFF; font-family: 'Inter', sans-serif; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0, 106, 113, 0.4); border: 2px solid #FFFFFF; outline: 2px solid #006A71; cursor: pointer; transition: all 0.2s ease;"
                    >${i+1}</button>
                `;
            } else if (i < currentPanduanStep) {
                // Langkah Selesai: Toska Muda dengan nomor langkah
                dotsHtml += `
                    <button type="button" onclick="goToPanduanStep(${i})" title="Langkah ${i+1}"
                        style="width: 24px; height: 24px; min-width: 24px; border-radius: 9999px; background-color: #E6F4F4; color: #006A71; font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #A2D5D6; cursor: pointer; transition: all 0.15s ease;"
                        onmouseover="this.style.backgroundColor='#CCEAEA'; this.style.borderColor='#006A71';"
                        onmouseout="this.style.backgroundColor='#E6F4F4'; this.style.borderColor='#A2D5D6';"
                    >${i+1}</button>
                `;
            } else {
                // Langkah Berikutnya: Abu-abu Bersih dengan nomor langkah
                dotsHtml += `
                    <button type="button" onclick="goToPanduanStep(${i})" title="Langkah ${i+1}"
                        style="width: 24px; height: 24px; min-width: 24px; border-radius: 9999px; background-color: #F1F5F9; color: #94A3B8; font-family: 'Inter', sans-serif; font-weight: 600; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #E2E8F0; cursor: pointer; transition: all 0.15s ease;"
                        onmouseover="this.style.backgroundColor='#E2E8F0'; this.style.color='#475569';"
                        onmouseout="this.style.backgroundColor='#F1F5F9'; this.style.color='#94A3B8';"
                    >${i+1}</button>
                `;
            }

            // Garis penghubung antar nomor langkah
            if (i < panduanSteps.length - 1) {
                let lineColor = (i < currentPanduanStep) ? '#48A6A7' : '#E2E8F0';
                dotsHtml += `<span style="width: 8px; height: 2px; background-color: ${lineColor}; border-radius: 2px; display: inline-block;"></span>`;
            }
        }
        $('#panduanDots').html(dotsHtml);

        // Tombol Sebelumnya
        if (currentPanduanStep > 0) {
            $('#btnPrevPanduan').css('display', 'inline-flex');
        } else {
            $('#btnPrevPanduan').css('display', 'none');
        }

        // Tombol Lewati (sembunyikan pada langkah terakhir)
        if (currentPanduanStep === panduanSteps.length - 1) {
            $('#btnSkipPanduan').css('display', 'none');
        } else {
            $('#btnSkipPanduan').css('display', 'inline-flex');
        }

        // Tombol Selanjutnya / Selesai (Selesai tanpa tanda centang)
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
                type: "GET",
                url: `/delete-sumber-daya/${encodeURIComponent(file_id)}`,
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
                                <span class="pc-pill is-teal">6 Langkah</span>
                            </div>
                            <h4 class="pc-choice-title">Informasi Panduan</h4>
                            <p class="pc-choice-desc">
                                Ringkasan 6 langkah pengenalan sistem, profil dosen, kategori tridharma, unggah bukti, hingga ekspor laporan.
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

                <!-- Footer Modal (Indikator Dots & Tombol Sebelumnya - Lewati - Selanjutnya) -->
                <div class="bg-[#F8FAFC] border-t border-gray-200/80 px-6 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
                    <!-- Dots Indikator -->
                    <div class="flex items-center gap-2.5">
                        <div id="panduanDots" class="flex items-center gap-1.5">
                            <!-- Dots digenerate via JS -->
                        </div>
                        <span id="panduanStepIndicator" class="text-xs font-semibold text-gray-600 ml-2">
                            Langkah 1 dari 6
                        </span>
                    </div>

                    <!-- Tombol Navigasi: Sebelumnya - Lewati - Selanjutnya/Selesai -->
                    <div style="display: flex; align-items: center; gap: 10px; margin-left: auto;">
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
                const modal = document.getElementById('previewSumberDayaModal');
                if (modal && modal.classList.contains('is-open')) {
                    closePreviewSumberDaya();
                }
            }
        });
    </script>

</body>

</html>
