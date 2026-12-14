<x-header :with-chart="true"></x-header>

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
                    <li class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#E6F4F4] text-[#006A71] flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span>Integrasi Data</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#E6F4F4] text-[#006A71] flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span>Validasi Otomatis</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#E6F4F4] text-[#006A71] flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span>Laporan Cepat</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#E6F4F4] text-[#006A71] flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span>User Friendly</span>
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
                    <ol class="list-decimal pl-5 space-y-2 font-inter leading-relaxed">
                        @foreach ($visi as $data)
                            <li>{{ $data->deskripsi }}</li>
                        @endforeach
                    </ol>
                </div>

                <!-- Misi -->
                <div data-aos="fade-left" data-aos-duration="1000"
                    class="bg-white bg-opacity-10 backdrop-blur-md p-6 rounded-xl shadow-lg">
                    <h3 class="text-2xl font-semibold mb-4">Misi</h3>
                    <ol class="list-decimal pl-5 space-y-2 font-inter leading-relaxed">
                        @foreach ($misi as $data)
                            <li>{{ $data->deskripsi }}</li>
                        @endforeach
                    </ol>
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

                <!-- Stat 6 -->
                <a href="/daftar-penghargaan" data-aos="fade-up-right" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalPenghargaan }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Penghargaan Aktif</p>
                </a>

                <!-- Stat 7 -->
                <a href="/daftar-sertifikasi" data-aos="fade-down-right" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalSertifikasi }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Sertifikasi Aktif</p>
                </a>

                <!-- Stat 8 -->
                <a href="/daftar-visiting-lecture" data-aos="zoom-in" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalVisitingLecture }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Visiting Lecture Aktif</p>
                </a>

                <!-- Stat 9 -->
                <a href="/daftar-anggota-profesi" data-aos="fade-down-left" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalAnggotaProfesi }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Anggota Profesi Aktif</p>
                </a>

                <!-- Stat 10 -->
                <a href="/daftar-rekognisi-lainnya" data-aos="fade-up-left" data-aos-duration="1000"
                    class="bg-white rounded-xl p-6 shadow-lg border border-gray-200 transform transition duration-300 hover:scale-105">
                    <h3 class="text-4xl font-bold text-[#48A6A7]">{{ $totalRekognisiLainnya }}</h3>
                    <p class="mt-2 text-[#1E293B] font-medium">Rekognisi Lainnya Aktif</p>
                </a>
            </div>
        </div>
    </section>

    {{-- End Statistik --}}


    {{-- Grafik Rekognisi --}}
    @php
        $countRekognisi = array_sum(array_intersect_key($rekognisiByYear, array_flip($years)));
        $countPublikasi = array_sum(array_intersect_key($publikasiByYear, array_flip($years)));
        $countHki = array_sum(array_intersect_key($hkiByYear, array_flip($years)));
        $countPenelitian = array_sum(array_intersect_key($penelitianByYear, array_flip($years)));
        $countPengabdian = array_sum(array_intersect_key($pengabdianByYear, array_flip($years)));
        $countRekognisiLainnya = array_sum(array_intersect_key($rekognisiLainnyaByYear, array_flip($years)));
        $countVisitingLecture = array_sum(array_intersect_key($visitingLectureByYear, array_flip($years)));
        $countPenghargaan = array_sum(array_intersect_key($penghargaanByYear, array_flip($years)));
        $countSertifikasi = array_sum(array_intersect_key($sertifikasiByYear, array_flip($years)));
        $countAnggotaProfesi = array_sum(array_intersect_key($anggotaProfesiByYear, array_flip($years)));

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

        $totalSemuaRekognisi = array_sum(array_column($legendItems, 'count'));
        $initialActiveCategories = count(array_filter($legendItems, fn ($item) => ($item['count'] ?? 0) > 0));
    @endphp
    <section data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1500" id="grafik-statistik"
        class="bg-[#F8FAFC] py-16 px-6 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-10">
                <h2 class="text-3xl md:text-4xl font-bold text-[#1E293B] font-montserrat">Grafik Rekognisi (<span id="headerTahunRange">{{ min($years) }}–{{ max($years) }}</span>)
                </h2>
                <p class="mt-2 text-lg text-[#334155] font-inter">Berikut grafik statistik jumlah data rekognisi dosen.
                </p>
            </div>

            <!-- Card Grafik seperti di dalam Dashboard -->
            <div class="bg-white max-w-5xl mx-auto p-6 md:p-8 rounded-2xl shadow-lg border border-gray-100">
                <!-- Tombol Perbesar Grafik (Icon Only, sama seperti Dashboard Admin) -->
                <div class="flex items-center justify-end mb-4">
                    <button type="button" id="btnToggleExpandGrafik"
                        onclick="toggleExpandGrafik()"
                        aria-expanded="false"
                        aria-controls="detailGrafikModal"
                        aria-label="Perbesar Grafik Rekognisi"
                        title="Perbesar Grafik Rekognisi"
                        class="grafik-expand-btn shadow-xs">
                        <svg id="iconExpandGrafik" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
                        </svg>
                        <svg id="iconCollapseGrafik" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
                        </svg>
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
        const allRekognisiByYear = @json($rekognisiByYear);
        const allPublikasiByYear = @json($publikasiByYear);
        const allHkiByYear = @json($hkiByYear);
        const allPenelitianByYear = @json($penelitianByYear);
        const allPengabdianByYear = @json($pengabdianByYear);
        const allRekognisiLainnyaByYear = @json($rekognisiLainnyaByYear);
        const allVisitingLectureByYear = @json($visitingLectureByYear);
        const allPenghargaanByYear = @json($penghargaanByYear);
        const allSertifikasiByYear = @json($sertifikasiByYear);
        const allAnggotaProfesiByYear = @json($anggotaProfesiByYear);

        let activeYears = @json($years);

        function getDataByYear(data, yearsList) {
            return yearsList.map(year => {
                const rawCount = Number(data[year] ?? 0);
                return rawCount > 0 ? rawCount : null;
            });
        }

        const chartBaseTitle = 'Grafik Rekognisi';
        const allYearDataSources = [
            allRekognisiByYear,
            allPublikasiByYear,
            allHkiByYear,
            allPenelitianByYear,
            allPengabdianByYear,
            allRekognisiLainnyaByYear,
            allVisitingLectureByYear,
            allPenghargaanByYear,
            allSertifikasiByYear,
            allAnggotaProfesiByYear
        ];
        const chartDatasetMeta = [
            { label: 'Rekognisi', backgroundColor: 'rgba(108, 91, 123, 0.85)' },
            { label: 'Publikasi', backgroundColor: 'rgba(42, 157, 143, 0.85)' },
            { label: 'HKI', backgroundColor: 'rgba(231, 111, 81, 0.85)' },
            { label: 'Penelitian', backgroundColor: 'rgba(233, 196, 106, 0.85)' },
            { label: 'Pengabdian', backgroundColor: 'rgba(95, 154, 184, 0.85)' },
            { label: 'Rekognisi Lainnya', backgroundColor: 'rgba(157, 78, 221, 0.85)' },
            { label: 'Visiting Lecture', backgroundColor: 'rgba(2, 132, 199, 0.85)' },
            { label: 'Penghargaan', backgroundColor: 'rgba(245, 158, 11, 0.85)' },
            { label: 'Sertifikasi', backgroundColor: 'rgba(16, 185, 129, 0.85)' },
            { label: 'Anggota Profesi', backgroundColor: 'rgba(0, 106, 113, 0.85)' }
        ];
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
        // Kategori dengan data > 0 otomatis menyala (ON); data 0 otomatis mati (OFF)
        const datasetVisibility = legendCounts.map(count => count > 0);
        let appliedStartYear = {{ min($years) }};
        let appliedEndYear = {{ max($years) }};
        let isGrafikExpanded = false;
        let isDetailKategoriOpen = false;

        function computeSuggestedMax(datasets) {
            let maxVal = 0;
            datasets.forEach(ds => {
                ds.data.forEach(v => {
                    if (typeof v === 'number' && v > maxVal) maxVal = v;
                });
            });
            return Math.max(5, Math.ceil(maxVal * 1.15));
        }

        function buildRekognisiDatasets(yearsList, isExpanded = false) {
            return chartDatasetMeta.map((meta, idx) => ({
                label: meta.label,
                data: getDataByYear(allYearDataSources[idx], yearsList),
                backgroundColor: meta.backgroundColor,
                borderRadius: 8,
                barPercentage: 0.85,
                categoryPercentage: 0.78,
                maxBarThickness: isExpanded ? 24 : 18,
                skipNull: true,
                hidden: !datasetVisibility[idx]
            }));
        }

        function buildRekognisiChartConfig(yearsList, isExpanded = false) {
            const datasets = buildRekognisiDatasets(yearsList, isExpanded);
            return {
                type: 'bar',
                data: {
                    labels: [...yearsList],
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#006A71',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#e5e7eb',
                            borderWidth: 1,
                            callbacks: {
                                label: function(context) {
                                    const actualValue = Number(context.raw ?? 0);
                                    return `${context.dataset.label}: ${actualValue}`;
                                }
                            }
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
                            min: 0,
                            suggestedMax: computeSuggestedMax(datasets),
                            ticks: {
                                precision: 0,
                                callback: function(value) {
                                    return Number.isInteger(value) ? String(value) : '';
                                },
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
            };
        }

        const ctx = document.getElementById('rekognisiChart').getContext('2d');
        window.rekognisiBarChart = new Chart(ctx, buildRekognisiChartConfig(activeYears));
        window.rekognisiBarChartExpanded = null;

        function syncChartInstance(chartInstance) {
            if (!chartInstance) return;
            chartInstance.data.labels = [...activeYears];
            allYearDataSources.forEach((src, idx) => {
                chartInstance.data.datasets[idx].data = getDataByYear(src, activeYears);
                chartInstance.setDatasetVisibility(idx, datasetVisibility[idx]);
            });
            chartInstance.options.scales.y.suggestedMax = computeSuggestedMax(chartInstance.data.datasets);
            chartInstance.update();
        }

        function updateExpandButtonUI(expanded) {
            const btn = document.getElementById('btnToggleExpandGrafik');
            const iconExpand = document.getElementById('iconExpandGrafik');
            const iconCollapse = document.getElementById('iconCollapseGrafik');

            if (btn) {
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                const labelText = expanded ? 'Perkecil Grafik Rekognisi' : 'Perbesar Grafik Rekognisi';
                btn.title = labelText;
                btn.setAttribute('aria-label', labelText);
            }
            if (iconExpand) iconExpand.classList.toggle('hidden', expanded);
            if (iconCollapse) iconCollapse.classList.toggle('hidden', !expanded);
        }

        function toggleExpandGrafik() {
            if (isGrafikExpanded) {
                closeModalDetailGrafik();
            } else {
                openModalDetailGrafik();
            }
        }

        let lockedScrollY = 0;

        function keepWindowScrollLocked() {
            if (!isGrafikExpanded) return;
            if (window.scrollY !== lockedScrollY) {
                window.scrollTo({ top: lockedScrollY, behavior: 'instant' });
            }
        }

        function lockLandingPageScroll() {
            lockedScrollY = window.scrollY || window.pageYOffset || 0;
            window.addEventListener('scroll', keepWindowScrollLocked, { passive: true });
        }

        function unlockLandingPageScroll() {
            window.removeEventListener('scroll', keepWindowScrollLocked);
        }

        function openModalDetailGrafik() {
            const modal = document.getElementById('detailGrafikModal');
            if (!modal) return;

            const inputAwal = document.getElementById('tahunAwal');
            const inputAkhir = document.getElementById('tahunAkhir');
            if (inputAwal) inputAwal.value = appliedStartYear;
            if (inputAkhir) {
                inputAkhir.min = appliedStartYear;
                inputAkhir.max = 2099;
                inputAkhir.value = appliedEndYear;
            }
            setPeriodeValidation('');

            isGrafikExpanded = true;
            updateExpandButtonUI(true);
            lockLandingPageScroll();

            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(() => {
                modal.classList.add('is-open');
                const expandedCanvas = document.getElementById('rekognisiChartExpanded');
                if (expandedCanvas) {
                    if (!window.rekognisiBarChartExpanded) {
                        window.rekognisiBarChartExpanded = new Chart(
                            expandedCanvas.getContext('2d'),
                            buildRekognisiChartConfig(activeYears, true)
                        );
                    } else {
                        syncChartInstance(window.rekognisiBarChartExpanded);
                        window.rekognisiBarChartExpanded.resize();
                    }
                }
            });

            window.addEventListener('wheel', preventBackgroundScroll, { passive: false });
            window.addEventListener('touchmove', preventBackgroundScroll, { passive: false });
            window.addEventListener('keydown', preventBackgroundKeyScroll, { passive: false });
        }

        function closeModalDetailGrafik() {
            const modal = document.getElementById('detailGrafikModal');
            if (!modal) return;

            isGrafikExpanded = false;
            updateExpandButtonUI(false);

            modal.classList.remove('is-open');
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            unlockLandingPageScroll();

            window.removeEventListener('wheel', preventBackgroundScroll);
            window.removeEventListener('touchmove', preventBackgroundScroll);
            window.removeEventListener('keydown', preventBackgroundKeyScroll);

            requestAnimationFrame(() => {
                if (window.rekognisiBarChart) {
                    window.rekognisiBarChart.resize();
                }
            });
        }

        function toggleDetailKategoriPanel() {
            isDetailKategoriOpen = !isDetailKategoriOpen;
            const trigger = document.getElementById('btnToggleDetailKategori');
            const content = document.getElementById('panelDetailKategoriContent');
            if (trigger) {
                trigger.setAttribute('aria-expanded', isDetailKategoriOpen ? 'true' : 'false');
            }
            if (content) {
                content.classList.toggle('is-open', isDetailKategoriOpen);
            }
        }

        function preventBackgroundScroll(e) {
            const scrollArea = document.getElementById('detailGrafikScrollArea');
            if (!scrollArea || !scrollArea.contains(e.target)) {
                e.preventDefault();
                return;
            }

            const maxScrollTop = scrollArea.scrollHeight - scrollArea.clientHeight;
            if (maxScrollTop <= 0) {
                e.preventDefault();
                return;
            }

            if (e.type === 'wheel') {
                const scrollingUpAtTop = e.deltaY < 0 && scrollArea.scrollTop <= 0;
                const scrollingDownAtBottom = e.deltaY > 0 && scrollArea.scrollTop >= maxScrollTop - 1;
                if (scrollingUpAtTop || scrollingDownAtBottom) {
                    e.preventDefault();
                }
            }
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

        function syncLegendItemUI(index) {
            const isVisible = Boolean(datasetVisibility[index]);
            const hasData = (legendCounts[index] ?? 0) > 0;

            const textEl = document.getElementById(`legend-text-${index}`);
            const colorEl = document.getElementById(`legend-color-${index}`);
            const countEl = document.getElementById(`legend-count-${index}`);
            const switchEl = document.getElementById(`legend-switch-${index}`);
            const knobEl = document.getElementById(`legend-knob-${index}`);
            const btnEl = document.getElementById(`legend-btn-${index}`);

            if (btnEl) {
                btnEl.setAttribute('aria-pressed', isVisible ? 'true' : 'false');
                btnEl.classList.toggle('is-hidden', hasData && !isVisible);
            }

            if (colorEl) {
                if (hasData && !isVisible) {
                    colorEl.style.opacity = '0.35';
                    colorEl.style.filter = 'grayscale(100%)';
                } else {
                    colorEl.style.opacity = '1';
                    colorEl.style.filter = 'none';
                }
            }

            if (textEl) {
                if (hasData && !isVisible) {
                    textEl.style.textDecoration = 'line-through';
                    textEl.style.color = '#9ca3af';
                } else {
                    textEl.style.textDecoration = 'none';
                    textEl.style.color = '#1e293b';
                }
            }

            if (countEl) {
                countEl.style.opacity = (hasData && !isVisible) ? '0.65' : '1';
            }

            if (switchEl) {
                switchEl.style.backgroundColor = isVisible ? '#006A71' : '#cbd5e1';
            }
            if (knobEl) {
                knobEl.style.transform = isVisible ? 'translateX(18px)' : 'translateX(0px)';
            }
        }

        function toggleDataset(index) {
            if (index < 0 || index >= datasetVisibility.length) return;

            const newVisible = !datasetVisibility[index];
            datasetVisibility[index] = newVisible;

            if (window.rekognisiBarChart) {
                window.rekognisiBarChart.setDatasetVisibility(index, newVisible);
                window.rekognisiBarChart.update();
            }
            if (window.rekognisiBarChartExpanded) {
                window.rekognisiBarChartExpanded.setDatasetVisibility(index, newVisible);
                window.rekognisiBarChartExpanded.update();
            }

            syncLegendItemUI(index);
            updateModalTotal();
        }

        function updateModalTotal() {
            let sumVisible = 0;
            let visibleCategories = 0;
            legendCounts.forEach((count, i) => {
                if (datasetVisibility[i]) {
                    sumVisible += count;
                    visibleCategories++;
                }
            });
            const totalEl = document.getElementById('modal-total-count');
            if (totalEl) totalEl.textContent = sumVisible;

            const activeCountEl = document.getElementById('detailKategoriActiveCount');
            if (activeCountEl) {
                activeCountEl.textContent = `${visibleCategories} / ${datasetVisibility.length} kategori tampil`;
            }
        }

        function setPeriodeValidation(message) {
            const msgEl = document.getElementById('periodeValidationMsg');
            const fieldAwal = document.getElementById('fieldTahunAwal');
            const fieldAkhir = document.getElementById('fieldTahunAkhir');
            const hasError = Boolean(message);

            if (msgEl) {
                msgEl.textContent = message || '';
                msgEl.classList.toggle('hidden', !hasError);
            }
            if (fieldAwal) fieldAwal.classList.toggle('is-invalid', hasError);
            if (fieldAkhir) fieldAkhir.classList.toggle('is-invalid', hasError);
        }

        function handleTahunAwalChange() {
            const inputTahunAwal = document.getElementById('tahunAwal');
            const inputTahunAkhir = document.getElementById('tahunAkhir');
            if (!inputTahunAwal || !inputTahunAkhir) return;

            const rawVal = String(inputTahunAwal.value || '').trim();
            if (rawVal.length < 4) return;

            let start = parseInt(rawVal, 10);
            if (isNaN(start) || start < 2000 || start > 2099) {
                setPeriodeValidation('Tahun mulai harus berada di antara 2000 hingga 2099.');
                return;
            }

            let end = Math.min(2099, start + 4);

            inputTahunAkhir.min = start;
            inputTahunAkhir.max = 2099;
            inputTahunAkhir.value = end;

            setPeriodeValidation('');
            applyYearRange(start, end);
        }

        function handleTahunAkhirChange() {
            const inputTahunAwal = document.getElementById('tahunAwal');
            const inputTahunAkhir = document.getElementById('tahunAkhir');
            if (!inputTahunAwal || !inputTahunAkhir) return;

            const rawVal = String(inputTahunAkhir.value || '').trim();
            if (rawVal.length < 4) return;

            let start = parseInt(inputTahunAwal.value, 10);
            let end = parseInt(rawVal, 10);
            if (isNaN(start) || isNaN(end)) return;

            if (end < start) {
                setPeriodeValidation(`Tahun akhir tidak boleh lebih kecil dari tahun mulai (${start}).`);
                return;
            }
            if (end > 2099) {
                inputTahunAkhir.value = 2099;
                end = 2099;
                setPeriodeValidation('Tahun akhir maksimal adalah 2099.');
            } else {
                setPeriodeValidation('');
            }

            applyYearRange(start, end);
        }

        function applyYearRange(start, end) {
            if (start > end) {
                setPeriodeValidation(`Tahun mulai (${start}) tidak boleh melebihi tahun akhir (${end}).`);
                return;
            }

            appliedStartYear = start;
            appliedEndYear = end;

            const newYears = [];
            for (let y = start; y <= end; y++) {
                newYears.push(y);
            }
            activeYears = newYears;

            allYearDataSources.forEach((ds, i) => {
                const prevCount = legendCounts[i] ?? 0;
                const count = activeYears.reduce((sum, y) => sum + (ds[y] ?? 0), 0);
                legendCounts[i] = count;

                if (count === 0) {
                    datasetVisibility[i] = false;
                } else if (prevCount === 0 && count > 0) {
                    datasetVisibility[i] = true;
                }

                const countEl = document.getElementById(`legend-count-${i}`);
                if (countEl) countEl.textContent = count;
                syncLegendItemUI(i);
            });

            syncChartInstance(window.rekognisiBarChart);
            syncChartInstance(window.rekognisiBarChartExpanded);

            const rangeStr = `${start}–${end}`;
            const headerRangeEl = document.getElementById('headerTahunRange');
            if (headerRangeEl) headerRangeEl.textContent = rangeStr;

            const modalTitleEl = document.getElementById('modalGrafikTitle');
            if (modalTitleEl) modalTitleEl.textContent = `${chartBaseTitle} (${rangeStr})`;

            updateModalTotal();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const inputTahunAwal = document.getElementById('tahunAwal');
            const inputTahunAkhir = document.getElementById('tahunAkhir');
            if (inputTahunAwal) {
                inputTahunAwal.addEventListener('input', handleTahunAwalChange);
                inputTahunAwal.addEventListener('change', handleTahunAwalChange);
                inputTahunAwal.addEventListener('blur', function() {
                    let start = parseInt(inputTahunAwal.value, 10);
                    if (isNaN(start) || start < 2000 || start > 2099) {
                        inputTahunAwal.value = appliedStartYear;
                        setPeriodeValidation('');
                    }
                });
            }
            if (inputTahunAkhir) {
                inputTahunAkhir.addEventListener('input', handleTahunAkhirChange);
                inputTahunAkhir.addEventListener('change', handleTahunAkhirChange);
                inputTahunAkhir.addEventListener('blur', function() {
                    const start = parseInt(inputTahunAwal ? inputTahunAwal.value : String(appliedStartYear), 10);
                    const end = parseInt(inputTahunAkhir.value, 10);
                    if (isNaN(end) || end < start) {
                        inputTahunAkhir.value = start;
                        setPeriodeValidation('');
                        applyYearRange(start, start);
                    }
                });
            }

            window.addEventListener('resize', function() {
                if (isGrafikExpanded && window.rekognisiBarChartExpanded) {
                    window.rekognisiBarChartExpanded.resize();
                }
            });
        });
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

    <style>
        /* Scrollbar rapi untuk modal grafik landing page */
        #detailGrafikScrollArea::-webkit-scrollbar {
            width: 6px;
        }
        #detailGrafikScrollArea::-webkit-scrollbar-track {
            background: transparent;
        }
        #detailGrafikScrollArea::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 9999px;
        }
        #detailGrafikScrollArea::-webkit-scrollbar-thumb:hover {
            background-color: #94a3b8;
        }

        /* Grafik Rekognisi: Compact Expand Button & Expanded Landscape Popup (sinkron dengan Dashboard Admin) */
        .grafik-expand-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            padding: 0;
            color: #006A71;
            background-color: #E0F4F5;
            border: 1px solid rgba(0, 106, 113, 0.3);
            border-radius: 10px;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }
        .grafik-expand-btn:hover {
            background-color: #9ACBD0;
            color: #004f55;
            border-color: rgba(0, 106, 113, 0.45);
        }
        .grafik-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 60;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background-color: rgba(15, 23, 42, 0.52);
            backdrop-filter: blur(3px);
            overscroll-behavior: contain;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .grafik-modal-overlay.hidden {
            display: none !important;
        }
        .grafik-modal-overlay.is-open {
            opacity: 1;
        }
        .grafik-modal-dialog {
            width: min(90vw, 1240px);
            height: min(86vh, 840px);
            max-width: 92vw;
            max-height: 88vh;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transform: scale(0.98);
            transition: transform 0.2s ease;
        }
        .grafik-modal-overlay.is-open .grafik-modal-dialog {
            transform: scale(1);
        }
        .grafik-modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            padding: 20px 24px 24px 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .grafik-expanded-chart-box {
            position: relative;
            width: 100%;
            height: clamp(270px, 43vh, 430px);
            flex-shrink: 0;
            background-color: #ffffff;
            border: 1px solid #e5eff0;
            border-radius: 16px;
            padding: 16px 18px;
        }
        .grafik-period-wrap {
            flex-shrink: 0;
        }
        .grafik-period-bar {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 14px 16px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
        }
        .grafik-period-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .grafik-period-field {
            display: inline-flex;
            align-items: center;
            flex: 1 1 200px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            overflow: hidden;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .grafik-period-field:focus-within {
            border-color: #006A71;
            box-shadow: 0 0 0 3px rgba(0, 106, 113, 0.14);
        }
        .grafik-period-field.is-invalid {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
        }
        .grafik-period-label {
            padding: 9px 12px;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            background-color: #f1f5f9;
            border-right: 1px solid #e2e8f0;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .grafik-period-input {
            width: 100%;
            min-width: 72px;
            padding: 8px 10px;
            font-size: 13.5px;
            font-weight: 600;
            color: #1e293b;
            background-color: transparent;
            border: none;
            outline: none;
        }
        .grafik-collapsible-card {
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background-color: #ffffff;
            overflow: hidden;
        }
        .grafik-collapsible-trigger {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 16px;
            background-color: #ffffff;
            border: none;
            cursor: pointer;
            text-align: left;
            transition: background-color 0.15s ease;
        }
        .grafik-collapsible-trigger:hover {
            background-color: #f8fafc;
        }
        .grafik-collapsible-chevron {
            width: 18px;
            height: 18px;
            color: #006A71;
            flex-shrink: 0;
            transition: transform 0.22s ease;
        }
        .grafik-collapsible-trigger[aria-expanded="true"] .grafik-collapsible-chevron {
            transform: rotate(90deg);
        }
        .grafik-collapsible-content {
            display: grid;
            grid-template-rows: 0fr;
            transition: grid-template-rows 0.24s ease;
        }
        .grafik-collapsible-content.is-open {
            grid-template-rows: 1fr;
        }
        .grafik-collapsible-inner {
            overflow: hidden;
        }
        .grafik-legend-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 14px;
            padding: 4px 16px 16px 16px;
        }
        .grafik-legend-col {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .grafik-legend-item {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 14px;
            background-color: #f8fafc;
            border: 1px solid #eef2f6;
            border-radius: 11px;
            cursor: pointer;
            text-align: left;
            transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }
        .grafik-legend-item:hover {
            background-color: #f1f5f9;
            border-color: #dbe4ee;
        }
        .grafik-legend-item.is-hidden {
            opacity: 0.65;
            background-color: #fafafa;
        }
        @media (max-width: 768px) {
            .grafik-modal-overlay {
                padding: 10px;
            }
            .grafik-modal-dialog {
                width: 95vw;
                height: 90vh;
                max-width: 95vw;
                max-height: 90vh;
                border-radius: 16px;
            }
            .grafik-modal-body {
                padding: 14px 14px 18px 14px;
            }
            .grafik-expanded-chart-box {
                height: clamp(230px, 38vh, 320px);
                padding: 12px;
            }
            .grafik-legend-columns {
                grid-template-columns: minmax(0, 1fr);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .grafik-modal-overlay,
            .grafik-modal-dialog,
            .grafik-collapsible-chevron,
            .grafik-collapsible-content,
            .grafik-expand-btn,
            .grafik-legend-item {
                transition: none !important;
            }
        }
    </style>

    <!-- Expanded Popup Grafik Rekognisi (Landscape View — sinkron dengan Dashboard Admin) -->
    <div id="detailGrafikModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modalGrafikTitle" aria-hidden="true"
        onclick="if(event.target === this) closeModalDetailGrafik()"
        class="hidden grafik-modal-overlay">
        <div class="grafik-modal-dialog" onclick="event.stopPropagation()">
            <!-- A. Header Popup -->
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 24px; border-bottom: 1px solid #e2e8f0; background-color: #ffffff; flex-shrink: 0;">
                <div style="min-width: 0;">
                    <h3 id="modalGrafikTitle" style="font-size: 19px; font-weight: 700; color: #006A71; line-height: 1.3; margin: 0;">
                        Grafik Rekognisi ({{ min($years) }}–{{ max($years) }})
                    </h3>
                    <p style="font-size: 12px; color: #64748b; margin: 3px 0 0 0;">
                        Tampilan diperbesar — atur periode tahun atau sembunyikan/tampilkan kategori di bawah grafik
                    </p>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                    <button type="button" id="btnMinimizeGrafikModal" onclick="closeModalDetailGrafik()"
                        class="grafik-expand-btn"
                        aria-label="Perkecil Grafik"
                        title="Perkecil Grafik (Esc)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Konten Scrollable Popup -->
            <div id="detailGrafikScrollArea" class="grafik-modal-body">
                <!-- 1. Filter Periode Tahun (Atas — Tepat di Bawah Header) -->
                <div class="grafik-period-wrap">
                    <div class="grafik-period-bar">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg style="width: 17px; height: 17px; color: #006A71; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Filter Periode Tahun</span>
                        </div>
                        <div class="grafik-period-controls">
                            <div id="fieldTahunAwal" class="grafik-period-field">
                                <label for="tahunAwal" class="grafik-period-label">Tahun Mulai</label>
                                <input type="number" id="tahunAwal" min="2000" max="2099" value="{{ min($years) }}"
                                    class="grafik-period-input" />
                                <svg style="width: 16px; height: 16px; color: #94a3b8; margin-right: 10px; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div id="fieldTahunAkhir" class="grafik-period-field">
                                <label for="tahunAkhir" class="grafik-period-label">Tahun Akhir</label>
                                <input type="number" id="tahunAkhir" min="{{ min($years) }}" max="2099" value="{{ max($years) }}"
                                    class="grafik-period-input" />
                                <svg style="width: 16px; height: 16px; color: #94a3b8; margin-right: 10px; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                    <p id="periodeValidationMsg" class="hidden" role="alert" style="font-size: 12px; font-weight: 600; color: #dc2626; margin: 6px 4px 0 4px;"></p>
                </div>

                <!-- 2. Grafik Utama (Tengah) -->
                <div class="grafik-expanded-chart-box">
                    <canvas id="rekognisiChartExpanded"></canvas>
                </div>

                <!-- 3. Keterangan Warna / Jenis Rekognisi (Bawah — Collapsible) -->
                <div class="grafik-collapsible-card">
                    <button type="button" id="btnToggleDetailKategori"
                        onclick="toggleDetailKategoriPanel()"
                        aria-expanded="false"
                        aria-controls="panelDetailKategoriContent"
                        class="grafik-collapsible-trigger">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <svg style="width: 20px; height: 20px; color: #006A71; flex-shrink: 0;" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 2C6.49 2 2 6.03 2 11c0 2.79 1.69 5.28 4.31 6.72.77.42 1.19 1.24 1.07 2.11-.14 1.05.68 2.17 1.87 2.17h1.25c1.1 0 2-.9 2-2 0-.55.45-1 1-1h.5c4.42 0 8-3.58 8-8 0-4.97-4.49-9-10-9zm-4.5 9c-.83 0-1.5-.67-1.5-1.5S6.67 8 7.5 8 9 8.67 9 9.5 8.33 11 7.5 11zm3-3C9.67 8 9 7.33 9 6.5S9.67 5 10.5 5 12 5.67 12 6.5 11.33 8 10.5 8zm4 0c-.83 0-1.5-.67-1.5-1.5S13.67 5 14.5 5s1.5.67 1.5 1.5S15.33 8 14.5 8zm3 3c-.83 0-1.5-.67-1.5-1.5S16.67 8 17.5 8s1.5.67 1.5 1.5S18.33 11 17.5 11z"/>
                            </svg>
                            <span style="font-size: 14px; font-weight: 700; color: #0f172a;">Keterangan Warna / Jenis Rekognisi</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0; flex-wrap: wrap;">
                            <span id="detailKategoriActiveCount"
                                style="font-size: 11.5px; font-weight: 600; color: #006A71; background-color: #E0F4F5; padding: 3px 10px; border-radius: 9999px;">
                                {{ $initialActiveCategories }} / {{ count($legendItems) }} kategori tampil
                            </span>
                            <span style="font-size: 12.5px; font-weight: 600; color: #475569;">
                                Total: <strong id="modal-total-count" style="color: #006A71; font-size: 13.5px;">{{ $totalSemuaRekognisi }}</strong>
                            </span>
                            <svg class="grafik-collapsible-chevron" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </button>

                    <div id="panelDetailKategoriContent" class="grafik-collapsible-content">
                        <div class="grafik-collapsible-inner">
                            <div class="grafik-legend-columns">
                                @foreach ([array_slice($legendItems, 0, 5), array_slice($legendItems, 5, 5)] as $colItems)
                                    <div class="grafik-legend-col">
                                        @foreach ($colItems as $item)
                                            @php $isItemOn = ($item['count'] ?? 0) > 0; @endphp
                                            <button type="button"
                                                onclick="toggleDataset({{ $item['index'] }})"
                                                id="legend-btn-{{ $item['index'] }}"
                                                aria-pressed="{{ $isItemOn ? 'true' : 'false' }}"
                                                title="Klik untuk sembunyikan / tampilkan {{ $item['name'] }}"
                                                class="grafik-legend-item">
                                                <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                                                    <span id="legend-color-{{ $item['index'] }}"
                                                        style="width: 14px; height: 14px; min-width: 14px; border-radius: 9999px; background-color: {{ $item['color'] }}; transition: all 0.2s ease; display: inline-block; flex-shrink: 0;"></span>
                                                    <span id="legend-text-{{ $item['index'] }}"
                                                        style="font-size: 13.5px; font-weight: 500; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; transition: all 0.2s ease;">
                                                        {{ $item['name'] }}
                                                    </span>
                                                </div>

                                                <div style="display: flex; align-items: center; gap: 14px; flex-shrink: 0;">
                                                    <span style="font-size: 13px; font-weight: 500; color: #334155; white-space: nowrap;">
                                                        <span id="legend-count-{{ $item['index'] }}" style="font-weight: 600;">{{ $item['count'] }}</span> data
                                                    </span>
                                                    <div id="legend-switch-{{ $item['index'] }}"
                                                        style="width: 42px; height: 24px; min-width: 42px; border-radius: 9999px; background-color: {{ $isItemOn ? '#006A71' : '#cbd5e1' }}; padding: 3px; display: flex; align-items: center; transition: background-color 0.2s ease;">
                                                        <div id="legend-knob-{{ $item['index'] }}"
                                                            style="width: 18px; height: 18px; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.22); transform: translateX({{ $isItemOn ? '18px' : '0px' }}); transition: transform 0.2s ease;"></div>
                                                    </div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>