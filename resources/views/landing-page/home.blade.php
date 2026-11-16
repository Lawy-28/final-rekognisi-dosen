<x-header></x-header>

<body>
    {{-- Navbar --}}
    <x-navbar-home></x-navbar-home>
    {{-- End Navbar --}}

    {{-- Hero --}}
    <section id="hero" style="background: linear-gradient(to right, #48A6A7, #5F9AB8);" class="py-20 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-2 items-center gap-12">

            <!-- Left: Text -->
            <div class="ms-0 md:ms-7">
                <h1 class="text-white font-bold text-3xl sm:text-4xl md:text-[48px] leading-tight" style="font-family: 'Montserrat', sans-serif;">
                    Kelola Data Rekognisi Dosen Secara Mudah & Efisien
                </h1>
                <p class="mt-4 text-white text-[18px]" style="font-family: 'Inter', sans-serif;">
                    Fakultas Teknologi Informasi Universitas YARSI
            </div>

            <!-- Right: Image -->
            <div class="flex justify-center">
                <img src="{{ asset('assets/images/hero.png') }}" alt="Ilustrasi Dosen"
                    class="w-full max-w-md drop-shadow-lg" />
            </div>

        </div>
    </section>
    {{-- End Hero --}}

    {{-- Tentang --}}
    <section id="tentang" class="bg-[#F8FAFC] py-16 px-6 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center gap-12">
            <!-- Kiri: Gambar -->
            <div data-aos="fade-up" data-aos-duration="1000" class="w-full md:w-1/2 flex justify-center">
                <img src="{{ asset('assets/images/tentang.png') }}" alt="Pie Chart" class="max-w-full h-auto" />
            </div>

            <!-- Kanan: Teks -->
            <div data-aos="fade-down" data-aos-duration="1000" class="w-full md:w-1/2 text-[#1E293B]">
                <h2 class="text-3xl md:text-4xl font-bold font-montserrat mb-4">
                    Tentang Rekognisi Dosen
                </h2>
                <p class="text-base md:text-lg font-inter mb-6">
                    Platform Rekognisi Dosen dirancang untuk membantu perguruan tinggi dalam mengelola data rekognisi
                    secara efisien dan terintegrasi. Dengan fitur otomatisasi dan pelaporan yang lengkap, proses menjadi
                    lebih cepat dan mudah.
                </p>

                <ul class="space-y-3">
                    <li class="flex items-center">
                        <span class="text-green-600 text-lg mr-2">✅</span> Integrasi Data
                    </li>
                    <li class="flex items-center">
                        <span class="text-green-600 text-lg mr-2">✅</span> Validasi Otomatis
                    </li>
                    <li class="flex items-center">
                        <span class="text-green-600 text-lg mr-2">✅</span> Laporan Cepat
                    </li>
                    <li class="flex items-center">
                        <span class="text-green-600 text-lg mr-2">✅</span> User Friendly
                    </li>
                </ul>
            </div>
        </div>
    </section>
    {{-- End Tentang --}}

    {{-- Visi Misi --}}
    <section id="visi-misi" style="background: linear-gradient(to right, #48A6A7, #5F9AB8);"
        class="py-16 px-6 text-white scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold font-montserrat">Visi & Misi</h2>
                <p class="mt-2 text-lg font-inter">Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                <!-- Visi -->
                <div data-aos="fade-right" data-aos-duration="1000"
                    class="bg-white bg-opacity-10 backdrop-blur-md p-6 rounded-xl shadow-lg">
                    <h3 class="text-2xl font-semibold mb-4">Visi</h3>
                    <ul class="list-disc pl-5 space-y-2 font-inter leading-relaxed">
                        @foreach ($visi as $data)
                            <li>{{ $data->deskripsi }}</li>
                        @endforeach
                    </ul>
                </div>

                <!-- Misi -->
                <div data-aos="fade-left" data-aos-duration="1000"
                    class="bg-white bg-opacity-10 backdrop-blur-md p-6 rounded-xl shadow-lg">
                    <h3 class="text-2xl font-semibold mb-4">Misi</h3>
                    <ul class="list-disc pl-5 space-y-2 font-inter leading-relaxed">
                        @foreach ($misi as $data)
                            <li>{{ $data->deskripsi }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>
    {{-- End Visi Misi --}}


    {{-- Fitur Unggulan --}}

    <section id="fitur" class="bg-[#F8FAFC] py-16 px-6 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto">
            <!-- Heading -->
            <h2 class="text-3xl md:text-4xl font-bold text-center text-[#1E293B] mb-12">
                Fitur Unggulan
            </h2>

            <!-- Grid Card -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Card 1 -->
                <div data-aos="zoom-in-right" data-aos-duration="1000"
                    class="bg-white rounded-[12px] border-2 border-gray-200 p-6 shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <img src="{{ asset('assets/images/data.png') }}" alt="Manajemen Data" class="w-12" />
                    </div>
                    <h3 class="text-xl font-semibold mb-2 text-[#1E293B]">Manajemen Data</h3>
                    <p class="text-base text-[#334155]">Kelola semua data rekognisi dosen secara terpusat.</p>
                </div>

                <!-- Card 2 -->
                <div data-aos="zoom-in-up" data-aos-duration="1000"
                    class="bg-white rounded-[12px] border-2 border-gray-200 p-6 shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <img src="{{ asset('assets/images/validasi.png') }}" alt="Validasi Otomatis" class="w-12" />
                    </div>
                    <h3 class="text-xl font-semibold mb-2 text-[#1E293B]">Validasi Otomatis</h3>
                    <p class="text-base text-[#334155]">Sistem secara otomatis memvalidasi data yang tidak valid.</p>
                </div>

                <!-- Card 3 -->
                <div data-aos="zoom-in-left" data-aos-duration="1000"
                    class="bg-white rounded-[12px] border-2 border-gray-200 p-6 shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <img src="{{ asset('assets/images/laporan.png') }}" alt="Laporan Lengkap" class="w-12" />
                    </div>
                    <h3 class="text-xl font-semibold mb-2 text-[#1E293B]">Laporan Lengkap</h3>
                    <p class="text-base text-[#334155]">Unduh laporan sesuai format LLDIKTi.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- End Fitur Unggulan --}}

    {{-- Statistik --}}
    <section id="statistik" class="bg-[#F8FAFC] py-16 px-6 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-[#1E293B]">Statistik Rekognisi </h2>
                <p class="mt-2 text-lg text-[#334155] font-inter">Data yang telah dikelola oleh sistem
                    Rekognisi Dosen.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 text-center">
                <!-- Stat 1 -->
                <a href="/daftar-rekognisi" data-aos="fade-up-right" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalRekognisi }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Rekognisi Aktif</p>
                </a>

                <!-- Stat 2 -->
                <a href="/publikasi" data-aos="fade-down-right" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalPublikasi }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Publikasi Aktif</p>
                </a>

                <!-- Stat 3 -->
                <a href="/hki" data-aos="zoom-in" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalHki }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">HKI Aktif</p>
                </a>

                <!-- Stat 4 -->
                <a href="/pengabdian" data-aos="fade-down-left" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalPengabdian }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Pengabdian Aktif</p>
                </a>

                <!-- Stat 5 -->
                <a href="/penelitian" data-aos="fade-up-left" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalPenelitian }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Penelitian Aktif</p>
                </a>
            </div>
        </div>
    </section>

    {{-- End Statistik --}}


    {{-- Grafik Rekognisi --}}
    @php
        $countRekognisi = array_sum($rekognisiByYear);
        $countPublikasi = array_sum($publikasiByYear);
        $countHki = array_sum($hkiByYear);
        $countPenelitian = array_sum($penelitianByYear);
        $countPengabdian = array_sum($pengabdianByYear);
        $countRekognisiLainnya = array_sum($rekognisiLainnyaByYear);
        $countVisitingLecture = array_sum($visitingLectureByYear);
        $countPenghargaan = array_sum($penghargaanByYear);
        $countSertifikasi = array_sum($sertifikasiByYear);
        $countAnggotaProfesi = array_sum($anggotaProfesiByYear);
        $totalSemuaRekognisi = $countRekognisi + $countPublikasi + $countHki + $countPenelitian + $countPengabdian + $countRekognisiLainnya + $countVisitingLecture + $countPenghargaan + $countSertifikasi + $countAnggotaProfesi;
    @endphp
    <section data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1500" id="grafik-statistik"
        class="bg-[#F8FAFC] py-16 px-6 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-10">
                <h2 class="text-3xl md:text-4xl font-bold text-[#1E293B] font-montserrat">Grafik Rekognisi ({{ min($years) }}–{{ max($years) }})
                </h2>
                <p class="mt-2 text-lg text-[#334155] font-inter">Berikut grafik statistik jumlah data rekognisi dosen.
                </p>
            </div>

            <!-- Card Grafik seperti di dalam Dashboard -->
            <div class="bg-white max-w-5xl mx-auto p-6 md:p-8 rounded-2xl shadow-lg border border-gray-100">
                <!-- Tombol Detail di Pojok Kanan Atas Card -->
                <div class="flex items-center justify-end mb-4">
                    <button type="button" onclick="openModalDetailGrafik()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#006A71] bg-[#E0F4F5] hover:bg-[#9ACBD0] hover:text-[#004f55] rounded-lg transition-colors border border-[#006A71]/30 cursor-pointer shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                        <span>Detail</span>
                    </button>
                </div>

                <!-- Chart Container -->
                <div class="relative h-[320px] md:h-[380px]">
                    <canvas id="rekognisiChart"></canvas>
                </div>
            </div>
        </div>
    </section>
    {{-- End Grafik Rekognisi --}}


    {{-- Footer --}}
    <x-footer></x-footer>
    {{-- End Footer --}}

    <!-- Script Chart.js -->
    <script>
        const years = @json($years);

        function getDataByYear(data) {
            return years.map(year => data[year] ?? 0);
        }

        const rekognisiData = getDataByYear(@json($rekognisiByYear));
        const publikasiData = getDataByYear(@json($publikasiByYear));
        const hkiData = getDataByYear(@json($hkiByYear));
        const penelitianData = getDataByYear(@json($penelitianByYear));
        const pengabdianData = getDataByYear(@json($pengabdianByYear));
        const rekognisiLainnyaData = getDataByYear(@json($rekognisiLainnyaByYear));
        const visitingLectureData = getDataByYear(@json($visitingLectureByYear));
        const penghargaanData = getDataByYear(@json($penghargaanByYear));
        const sertifikasiData = getDataByYear(@json($sertifikasiByYear));
        const anggotaProfesiData = getDataByYear(@json($anggotaProfesiByYear));

        const ctx = document.getElementById('rekognisiChart').getContext('2d');
        window.rekognisiBarChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: years,
                datasets: [
                    {
                        label: 'Rekognisi',
                        data: rekognisiData,
                        backgroundColor: 'rgba(108, 91, 123, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Publikasi',
                        data: publikasiData,
                        backgroundColor: 'rgba(42, 157, 143, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'HKI',
                        data: hkiData,
                        backgroundColor: 'rgba(231, 111, 81, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Penelitian',
                        data: penelitianData,
                        backgroundColor: 'rgba(233, 196, 106, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Pengabdian',
                        data: pengabdianData,
                        backgroundColor: 'rgba(95, 154, 184, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Rekognisi Lainnya',
                        data: rekognisiLainnyaData,
                        backgroundColor: 'rgba(157, 78, 221, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Visiting Lecture',
                        data: visitingLectureData,
                        backgroundColor: 'rgba(2, 132, 199, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Penghargaan',
                        data: penghargaanData,
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Sertifikasi',
                        data: sertifikasiData,
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    },
                    {
                        label: 'Anggota Profesi',
                        data: anggotaProfesiData,
                        backgroundColor: 'rgba(0, 106, 113, 0.85)',
                        borderRadius: 8,
                        barPercentage: 0.8,
                        categoryPercentage: 0.8,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // Legenda di atas grafik disembunyikan
                    },
                    tooltip: {
                        backgroundColor: '#006A71',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#e5e7eb',
                        borderWidth: 1
                    }
                },
                scales: {
                    x: {
                        offset: true,
                        ticks: {
                            color: '#4B5563',
                            font: {
                                size: 13
                            }
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#4B5563',
                            font: {
                                size: 13
                            }
                        },
                        grid: {
                            color: '#E5E7EB'
                        }
                    }
                }
            }
        });

        function openModalDetailGrafik() {
            const modal = document.getElementById('detailGrafikModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                
                // Cegah scroll background tanpa mereset posisi scroll layar
                window.addEventListener('wheel', preventBackgroundScroll, { passive: false });
                window.addEventListener('touchmove', preventBackgroundScroll, { passive: false });
                window.addEventListener('keydown', preventBackgroundKeyScroll, { passive: false });
            }
        }

        function closeModalDetailGrafik() {
            const modal = document.getElementById('detailGrafikModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                
                // Kembalikan scroll background
                window.removeEventListener('wheel', preventBackgroundScroll);
                window.removeEventListener('touchmove', preventBackgroundScroll);
                window.removeEventListener('keydown', preventBackgroundKeyScroll);
            }
        }

        function preventBackgroundScroll(e) {
            const scrollArea = document.getElementById('detailGrafikScrollArea');
            if (scrollArea && scrollArea.contains(e.target)) {
                return; // Izinkan scroll di dalam daftar modal jika ada
            }
            e.preventDefault();
        }

        const keysToPrevent = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
        function preventBackgroundKeyScroll(e) {
            if (e.key === 'Escape') {
                closeModalDetailGrafik();
                return;
            }
            if (keysToPrevent.includes(e.key)) {
                const scrollArea = document.getElementById('detailGrafikScrollArea');
                if (scrollArea && scrollArea.contains(document.activeElement)) {
                    return;
                }
                e.preventDefault();
            }
        }

        function toggleDataset(index) {
            if (!window.rekognisiBarChart) return;

            const isVisible = window.rekognisiBarChart.isDatasetVisible(index);
            const newVisible = !isVisible;

            // Toggle dataset di grafik
            window.rekognisiBarChart.setDatasetVisibility(index, newVisible);
            window.rekognisiBarChart.update();

            // Update UI di pop up modal (coret jika dinonaktifkan & toggle switch)
            const textEl = document.getElementById(`legend-text-${index}`);
            const colorEl = document.getElementById(`legend-color-${index}`);
            const countEl = document.getElementById(`legend-count-${index}`);
            const switchEl = document.getElementById(`legend-switch-${index}`);
            const knobEl = document.getElementById(`legend-knob-${index}`);
            const btnEl = document.getElementById(`legend-btn-${index}`);

            if (newVisible) {
                if (textEl) {
                    textEl.style.textDecoration = 'none';
                    textEl.style.color = '#1f2937';
                }
                if (colorEl) {
                    colorEl.style.opacity = '1';
                    colorEl.style.filter = 'none';
                }
                if (countEl) {
                    countEl.style.opacity = '1';
                }
                if (switchEl) {
                    switchEl.style.backgroundColor = '#006A71';
                }
                if (knobEl) {
                    knobEl.style.transform = 'translateX(16px)';
                }
                if (btnEl) {
                    btnEl.style.opacity = '1';
                }
            } else {
                if (textEl) {
                    textEl.style.textDecoration = 'line-through';
                    textEl.style.color = '#9ca3af';
                }
                if (colorEl) {
                    colorEl.style.opacity = '0.3';
                    colorEl.style.filter = 'grayscale(100%)';
                }
                if (countEl) {
                    countEl.style.opacity = '0.4';
                }
                if (switchEl) {
                    switchEl.style.backgroundColor = '#d1d5db';
                }
                if (knobEl) {
                    knobEl.style.transform = 'translateX(0px)';
                }
                if (btnEl) {
                    btnEl.style.opacity = '0.65';
                }
            }

            updateModalTotal();
        }

        const legendCounts = [
            {{ $countRekognisi ?? 0 }},
            {{ $countPublikasi ?? 0 }},
            {{ $countHki ?? 0 }},
            {{ $countPenelitian ?? 0 }},
            {{ $countPengabdian ?? 0 }},
            {{ $countRekognisiLainnya ?? 0 }},
            {{ $countVisitingLecture ?? 0 }},
            {{ $countPenghargaan ?? 0 }},
            {{ $countSertifikasi ?? 0 }},
            {{ $countAnggotaProfesi ?? 0 }}
        ];

        function updateModalTotal() {
            let sum = 0;
            legendCounts.forEach((count, i) => {
                if (window.rekognisiBarChart && window.rekognisiBarChart.isDatasetVisible(i)) {
                    sum += count;
                }
            });
            const totalEl = document.getElementById('modal-total-count');
            if (totalEl) totalEl.textContent = sum;
        }
    </script>

    <script>
        function deleteDataRekognisi(id) {
            alert("Hapus data dengan ID: " + id);
        }
    </script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init();
    </script>

    <!-- Modal Detail & Filter Legenda Grafik -->
    <div id="detailGrafikModal" tabindex="-1" aria-hidden="true"
        onclick="if(event.target === this) closeModalDetailGrafik()"
        class="hidden fixed inset-0 z-50 justify-center items-center w-full h-full p-4"
        style="background-color: rgba(0, 0, 0, 0.35);">
        <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-100 flex flex-col"
            style="width: 500px; max-width: 94vw; max-height: 560px; margin: auto;">
            <!-- Modal header -->
            <div class="flex items-start justify-between px-5 pt-4 pb-3 border-b border-gray-100">
                <div class="pr-2">
                    <h3 class="font-bold text-[#006A71]" style="font-size: 16px; line-height: 1.25;">
                        Grafik Rekognisi ({{ min($years) }}–{{ max($years) }})
                    </h3>
                    <p style="font-size: 12px; color: #6b7280; margin-top: 3px; line-height: 1.35;">
                        Klik jenis rekognisi untuk sembunyi / tampilkan pada grafik
                    </p>
                </div>
                <!-- Tombol X Close -->
                <button type="button" onclick="closeModalDetailGrafik()"
                    style="width: 28px; height: 28px; min-width: 28px; border-radius: 9999px; background-color: #f3f4f6; color: #6b7280; display: flex; align-items: center; justify-content: center; cursor: pointer; border: none; transition: all 0.2s ease; margin-left: 8px; flex-shrink: 0;"
                    onmouseover="this.style.backgroundColor='#e5e7eb'; this.style.color='#111827';"
                    onmouseout="this.style.backgroundColor='#f3f4f6'; this.style.color='#6b7280';"
                    title="Tutup">
                    <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <!-- Modal body (List 10 Rekognisi) -->
            <div id="detailGrafikScrollArea" class="p-4 overflow-y-auto space-y-1.5" style="max-height: 410px;">
                @php
                    $legendItems = [
                        ['index' => 0, 'name' => 'Rekognisi', 'color' => '#6C5B7B', 'count' => $countRekognisi],
                        ['index' => 1, 'name' => 'Publikasi', 'color' => '#2A9D8F', 'count' => $countPublikasi],
                        ['index' => 2, 'name' => 'HKI', 'color' => '#E76F51', 'count' => $countHki],
                        ['index' => 3, 'name' => 'Penelitian', 'color' => '#E9C46A', 'count' => $countPenelitian],
                        ['index' => 4, 'name' => 'Pengabdian', 'color' => '#5F9AB8', 'count' => $countPengabdian],
                        ['index' => 5, 'name' => 'Rekognisi Lainnya', 'color' => '#9D4EDD', 'count' => $countRekognisiLainnya],
                        ['index' => 6, 'name' => 'Visiting Lecture', 'color' => '#0284C7', 'count' => $countVisitingLecture],
                        ['index' => 7, 'name' => 'Penghargaan', 'color' => '#F59E0B', 'count' => $countPenghargaan],
                        ['index' => 8, 'name' => 'Sertifikasi', 'color' => '#10B981', 'count' => $countSertifikasi],
                        ['index' => 9, 'name' => 'Anggota Profesi', 'color' => '#006A71', 'count' => $countAnggotaProfesi],
                    ];
                @endphp

                @foreach ($legendItems as $item)
                    <button type="button" onclick="toggleDataset({{ $item['index'] }})" id="legend-btn-{{ $item['index'] }}"
                        class="w-full flex items-center justify-between px-3 py-1.5 bg-transparent hover:bg-gray-50 rounded-lg cursor-pointer transition-colors group"
                        style="border: none; outline: none; transition: all 0.2s ease;">
                        <div class="flex items-center gap-2.5 min-w-0 pr-2">
                            <span id="legend-color-{{ $item['index'] }}"
                                style="width: 12px; height: 12px; min-width: 12px; border-radius: 4px; background-color: {{ $item['color'] }}; transition: all 0.2s ease; display: inline-block;"></span>
                            <span class="font-semibold text-gray-800 truncate text-left" id="legend-text-{{ $item['index'] }}"
                                style="font-size: 13px; transition: all 0.2s ease;">
                                {{ $item['name'] }}
                            </span>
                            <span id="legend-count-{{ $item['index'] }}"
                                class="px-2 py-0.5 text-xs font-semibold text-gray-600 bg-gray-100 rounded-md transition-all">
                                {{ $item['count'] }}
                            </span>
                        </div>
                        <!-- Modern Switch Toggle -->
                        <div id="legend-switch-{{ $item['index'] }}"
                            style="width: 36px; height: 20px; min-width: 36px; border-radius: 9999px; background-color: #006A71; padding: 2px; display: flex; align-items: center; transition: background-color 0.2s ease; cursor: pointer;">
                            <div id="legend-knob-{{ $item['index'] }}"
                                style="width: 16px; height: 16px; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.3); transform: translateX(16px); transition: transform 0.2s ease;"></div>
                        </div>
                    </button>
                @endforeach
            </div>
            <!-- Modal footer -->
            <div class="flex items-center justify-between px-5 py-3 border-t border-gray-100 bg-gray-50/50 rounded-b-2xl">
                <div class="text-xs sm:text-sm font-semibold text-gray-700">
                    Total Rekognisi: <span id="modal-total-count" class="text-[#006A71] font-bold text-sm sm:text-base">{{ $totalSemuaRekognisi }}</span>
                </div>
                <button type="button" onclick="closeModalDetailGrafik()"
                    class="px-4 py-1.5 text-xs font-semibold text-white bg-[#006A71] hover:bg-[#004f55] rounded-lg transition cursor-pointer shadow-xs">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</body>

</html>