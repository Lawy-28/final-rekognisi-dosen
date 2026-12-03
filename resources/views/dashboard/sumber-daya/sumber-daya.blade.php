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
            <div id="cardPanduanWebsite"
                style="width: 300px; min-width: 300px; max-width: 300px; height: 260px; background-color: #3B868B; border-radius: 20px;"
                class="shadow-lg flex flex-col justify-between transition-all duration-300 hover:shadow-xl">
                <!-- Bagian Atas (Banner Amplop Ilustrasi dengan Corner Radius) -->
                <div style="background: linear-gradient(135deg, #48A6A7 0%, #5F9AB8 100%); border-radius: 18px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15); height: 128px;"
                    class="px-4 py-3 flex items-center justify-between gap-2 relative z-10">
                    <div style="width: 58%;" class="text-left">
                        <h4 style="font-family: 'Montserrat', sans-serif; font-size: 11.5px; line-height: 1.35;" class="text-white font-bold leading-snug">
                            Kelola Data Rekognisi Dosen Secara Mudah & Efisien
                        </h4>
                        <p style="font-family: 'Inter', sans-serif; font-size: 8px; color: rgba(255,255,255,0.85);" class="mt-1.5 text-white/90">
                            Fakultas Teknologi Informasi Universitas YARSI
                        </p>
                    </div>
                    <div style="width: 42%;" class="flex justify-end items-end h-full">
                        <img src="{{ asset('assets/images/hero.png') }}" alt="Ilustrasi Dosen"
                            class="h-20 w-auto object-contain drop-shadow-sm" />
                    </div>
                </div>

                <!-- Bagian Bawah (Judul & Tombol Lihat) -->
                <div class="px-4 pt-3.5 pb-5 flex flex-col items-center justify-center text-center flex-1">
                    <h3 style="font-size: 15px; margin-top: -6px; margin-bottom: 20px;" class="text-white font-bold tracking-wide">
                        Panduan Penggunaan Website
                    </h3>
                    <button type="button" onclick="openPanduanChooserModal()"
                        style="background-color: #176B74; border-radius: 12px; width: 135px; height: 40px; display: flex; align-items: center; justify-content: center;"
                        onmouseover="this.style.backgroundColor='#10525A'"
                        onmouseout="this.style.backgroundColor='#176B74'"
                        class="text-white font-bold text-sm shadow-md transition duration-200 cursor-pointer">
                        Lihat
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
                        let icon = '';
                        let tipe = '';
                        if (file.tipe === 'pdf') {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                            tipe = 'PDF';
                        } else if (file.tipe === 'docx') {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                            tipe = 'DOCX';
                        } else if (file.tipe === 'xlsx') {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                            tipe = 'XLSX';
                        } else if (file.tipe === 'gambar') {
                            icon = '/storage/file_rekognisi/' + encodeURIComponent(file.nama_file); // Gambar asli
                            tipe = 'Gambar';
                        } else {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                            tipe = 'File';
                        }

                        let sizeKb = (file.ukuran_file / 1024).toFixed(2);

                        let $card = $('<div style="width: 300px; min-width: 300px; max-width: 300px; height: 260px; border-radius: 20px;" class="bg-white shadow-md p-5 flex flex-col items-center justify-between text-center border border-gray-100 hover:shadow-xl transition-all duration-300"></div>');

                        let $iconWrap = $('<div class="bg-gray-50 rounded-full w-20 h-20 flex items-center justify-center overflow-hidden my-auto"></div>');
                        $('<img>').addClass('w-12 h-12 object-contain').attr('alt', 'File Icon').attr('src', icon).appendTo($iconWrap);
                        $card.append($iconWrap);

                        let $infoWrap = $('<div class="flex flex-col items-center w-full mb-3"></div>');
                        $('<h3></h3>')
                            .addClass('text-sm font-semibold text-gray-800 text-center truncate w-full mb-1')
                            .attr('title', file.nama_file)
                            .text(file.nama_file)
                            .appendTo($infoWrap);
                        $('<p></p>').addClass('text-xs text-gray-500').text(tipe + ' • ' + sizeKb + ' KB').appendTo($infoWrap);
                        $card.append($infoWrap);

                        let $actionWrap = $('<div class="flex items-center gap-3"></div>');
                        @if (Auth::user()->role == 'admin')
                        let $delBtn = $('<button type="button" class="relative group flex items-center justify-center w-9 h-9 rounded-xl hover:bg-red-50 text-red-500 transition"></button>')
                            .append('<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd"/></svg>')
                            .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-1.5 px-2.5 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Hapus'))
                            .on('click', function() {
                                hapusFileSumberDaya(file.id);
                            });
                        $actionWrap.append($delBtn);
                        @endif

                        let $downloadLink = $('<a class="relative group flex items-center justify-center w-9 h-9 rounded-xl hover:bg-teal-50 text-[#006A71] transition"></a>')
                            .attr('href', '/download/sumber-daya/' + encodeURIComponent(file.id))
                            .append('<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill="currentColor" d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/></svg>')
                            .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-1.5 px-2.5 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Download'));
                        $actionWrap.append($downloadLink);
                        $card.append($actionWrap);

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

        if (namaFile === "") {
            $("#helpJudul")
                .text("Silahkan masukan nama file!")
                .removeClass("is-safe")
                .addClass("is-danger");
            $("#namaFile").focus();
            return;
        }

        if (namaFile !== "") {
            $("#helpJudul")
                .text("")
                .removeClass("is-danger");
        }

        if (!file) {
            $("#helpFileSumberDaya")
                .text("Silahkan pilih file terlebih dahulu!")
                .removeClass("is-safe")
                .addClass("is-danger");
            return;
        }

        if (file) {
            $("#helpFileSumberDaya")
                .text("")
                .removeClass("is-danger");
        }

        let formSumberDaya = new FormData();
        formSumberDaya.append('_token', "{{ csrf_token() }}");
        formSumberDaya.append('namaFile', namaFile);
        formSumberDaya.append('file', file);

        $.ajax({
            type: "POST",
            url: "{{ route('upload.sumber.daya') }}",
            data: formSumberDaya,
            contentType: false,
            processData: false,
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti rekognisi berhasil diunggah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal Mengunggah",
                    text: extractSafeAjaxErrorMessage(xhr, "Terjadi kesalahan saat mengunggah berkas. Silakan coba lagi."),
                    icon: "error",
                    confirmButtonText: "Coba Lagi",
                });
            }
        });
    }

    function isSafeUserErrorMessage(msg) {
        if (typeof msg !== 'string') return false;
        const trimmed = msg.trim();
        if (trimmed === '' || trimmed.length > 300) return false;
        const technicalPattern = /(SQLSTATE|Exception|Stack trace|Undefined\s|Call to\s|\.php\b|vendor\/|Illuminate\\|<[a-z][\s\S]*>)/i;
        return !technicalPattern.test(trimmed);
    }

    function extractSafeAjaxErrorMessage(xhr, fallbackMessage) {
        const status = xhr ? xhr.status : 0;
        const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;

        if (status === 419) {
            return "Sesi formulir Anda telah berakhir. Silakan muat ulang halaman dan coba lagi.";
        }
        if (status === 403) {
            return "Anda tidak memiliki hak akses untuk melakukan tindakan ini.";
        }
        if (status === 404) {
            if (json && isSafeUserErrorMessage(json.error)) return json.error;
            if (json && isSafeUserErrorMessage(json.message)) return json.message;
            return "Data atau berkas yang diminta tidak ditemukan.";
        }
        if (status === 422 && json) {
            if (json.errors && typeof json.errors === 'object') {
                const firstKey = Object.keys(json.errors)[0];
                const firstList = firstKey ? json.errors[firstKey] : null;
                const firstMsg = Array.isArray(firstList) ? firstList[0] : firstList;
                if (isSafeUserErrorMessage(firstMsg)) {
                    return firstMsg;
                }
            }
            if (isSafeUserErrorMessage(json.message)) {
                return json.message;
            }
            return "Data yang dikirimkan tidak valid. Silakan periksa kembali formulir Anda.";
        }
        if (status >= 500) {
            return fallbackMessage;
        }
        if (json) {
            if (isSafeUserErrorMessage(json.error)) return json.error;
            if (isSafeUserErrorMessage(json.message)) return json.message;
        }
        return fallbackMessage;
    }

    function hapusFileSumberDaya(file_id) {
        $.ajax({
            type: "GET",
            url: `/delete-sumber-daya/${encodeURIComponent(file_id)}`,
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti rekognisi berhasil dihapus!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.reload();
                    }
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal Menghapus",
                    text: extractSafeAjaxErrorMessage(xhr, "Terjadi kesalahan saat menghapus berkas. Silakan coba lagi."),
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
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
                    <div id="cardPanduanWebsite"
                        style="width: 300px; min-width: 300px; max-width: 300px; height: 260px; background-color: #3B868B; border-radius: 20px;"
                        class="shadow-lg flex flex-col justify-between transition-all duration-300 hover:shadow-xl">
                        <!-- Bagian Atas (Banner Amplop Ilustrasi dengan Corner Radius) -->
                        <div style="background: linear-gradient(135deg, #48A6A7 0%, #5F9AB8 100%); border-radius: 18px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15); height: 128px;"
                            class="px-4 py-3 flex items-center justify-between gap-2 relative z-10">
                            <div style="width: 58%;" class="text-left">
                                <h4 class="text-white font-bold leading-snug"
                                    style="font-family: 'Montserrat', sans-serif; font-size: 11.5px; line-height: 1.35;">
                                    Kelola Data Rekognisi Dosen Secara Mudah & Efisien
                                </h4>
                                <p class="mt-1 text-white/90" style="font-family: 'Inter', sans-serif; font-size: 8px; color: rgba(255,255,255,0.85);">
                                    Fakultas Teknologi Informasi Universitas YARSI
                                </p>
                            </div>
                            <div style="width: 42%;" class="flex justify-end items-end h-full">
                                <img src="{{ asset('assets/images/hero.png') }}" alt="Ilustrasi Dosen"
                                    class="h-20 w-auto object-contain drop-shadow-sm" />
                            </div>
                        </div>

                        <!-- Bagian Bawah (Judul & Tombol Lihat) -->
                        <div class="px-4 pt-3.5 pb-5 flex flex-col items-center justify-center text-center flex-1">
                            <h3 style="font-size: 15px; margin-top: -6px; margin-bottom: 20px;" class="text-white font-bold tracking-wide">
                                Panduan Penggunaan Website
                            </h3>
                            <button type="button" onclick="openPanduanChooserModal()"
                                style="background-color: #176B74; border-radius: 12px; width: 135px; height: 40px; display: flex; align-items: center; justify-content: center;"
                                onmouseover="this.style.backgroundColor='#10525A'"
                                onmouseout="this.style.backgroundColor='#176B74'"
                                class="text-white font-bold text-sm shadow-md transition duration-200 cursor-pointer">
                                Lihat
                            </button>
                        </div>
                    </div>

                    <!-- Card File Sumber Daya Lainnya -->
                    @foreach ($fileSumberDaya as $file)
                        @php
                            $tipe = '';
                            if ($file->tipe == 'pdf') {
                                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                                $tipe = 'PDF';
                            } elseif ($file->tipe == 'docx') {
                                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                                $tipe = 'DOCX';
                            } elseif ($file->tipe == 'xlsx') {
                                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                                $tipe = 'XLSX';
                            } elseif ($file->tipe == 'gambar') {
                                $icon = asset('storage/file_rekognisi/' . $file->nama_file); // tampilkan gambar asli
                                $tipe = 'Gambar';
                            } else {
                                $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                                $tipe = 'File';
                            }

                            $sizeKb = number_format($file->ukuran_file / 1024, 2); // ukuran KB
                        @endphp

                        <div style="width: 300px; min-width: 300px; max-width: 300px; height: 260px; border-radius: 20px;"
                            class="bg-white shadow-md p-5 flex flex-col items-center justify-between text-center border border-gray-100 hover:shadow-xl transition-all duration-300">
                            <div class="bg-gray-50 rounded-full w-20 h-20 flex items-center justify-center overflow-hidden my-auto">
                                <img src="{{ $icon }}" alt="File Icon" class="w-12 h-12 object-contain">
                            </div>
                            <div class="flex flex-col items-center w-full mb-3">
                                <h3 class="text-sm font-semibold text-gray-800 text-center truncate w-full mb-1" title="{{ $file->nama_file }}">{{ $file->nama_file }}</h3>
                                <p class="text-xs text-gray-500">{{ $tipe }} • {{ $sizeKb }} KB</p>
                            </div>

                            <div class="flex items-center gap-3">
                                @if (Auth::user()->role == 'admin')
                                <!-- Tombol Hapus -->
                                <button type="button" onclick="hapusFileSumberDaya('{{ $file->id }}')"
                                    class="relative group flex items-center justify-center w-9 h-9 rounded-xl hover:bg-red-50 text-red-500 transition">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                            clip-rule="evenodd" />
                                    </svg>
                                    <span
                                        class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-1.5 px-2.5 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                        Hapus
                                    </span>
                                </button>
                                @endif

                                <!-- Tombol Download -->
                                <a href="{{ route('download.sumber.daya', $file->id) }}"
                                    class="relative group flex items-center justify-center w-9 h-9 rounded-xl hover:bg-teal-50 text-[#006A71] transition">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill="currentColor"
                                            d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z" />
                                    </svg>
                                    <span
                                        class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-1.5 px-2.5 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                        Download
                                    </span>
                                </a>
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
    <!--Modal Unggah Sumber Daya SumberDaya-->
    <div id="uploadBuktiSumberDayaModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Unggah Sumber Daya SumberDaya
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
                                SumberDaya</label>

                            <div id="drop-area"
                                class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed border-gray-300 rounded-lg bg-gray-100 hover:border-gray-400 cursor-pointer hover:bg-gray-200 transition">
                                <p class="text-sm text-gray-700 mt-4">Tarik dan letakkan gambar atau file di sini atau
                                    klik untuk unggah</p>
                                <input type="file" id="fileSumberDaya" multiple class="hidden"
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
                                            fileItem.querySelector('.preview-size').textContent = `Size: ${(file.size / 1024).toFixed(2)} KB`;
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
                                        fileItem.querySelector('.preview-size').textContent = `Size: ${(file.size / 1024).toFixed(2)} KB`;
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

</body>

</html>
