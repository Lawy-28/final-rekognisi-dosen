<x-header></x-header>

<body>
    {{-- Navbar --}}
    <x-navbar-home></x-navbar-home>
    {{-- End Navbar --}}

    {{-- Hero --}}
    <section id="hero" style="background: linear-gradient(to right, #48A6A7, #5F9AB8);"
        class="py-20 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-2 items-center gap-12">

            <!-- Left: Text -->
            <div class="ms-7">
                <h1 class="text-white font-bold text-[48px] leading-tight" style="font-family: 'Montserrat', sans-serif;">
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
                <div data-aos="fade-right" data-aos-duration="1000" class="bg-white bg-opacity-10 backdrop-blur-md p-6 rounded-xl shadow-lg">
                    <h3 class="text-2xl font-semibold mb-4">Visi</h3>
                    <ul class="list-disc pl-5 space-y-2 font-inter leading-relaxed">
                        @foreach ($visi as $data)
                            <li>{{ $data->deskripsi }}</li>
                        @endforeach
                    </ul>
                </div>

                <!-- Misi -->
                <div data-aos="fade-left" data-aos-duration="1000"class="bg-white bg-opacity-10 backdrop-blur-md p-6 rounded-xl shadow-lg">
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


    {{-- Statistik --}}
    <section data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1500"s id="statistik"
        class="bg-[#F8FAFC] py-16 px-6 scroll-mt-[80px]">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-[#1E293B] font-montserrat">Grafik Rekognisi (2021–2025)
                </h2>
                <p class="mt-2 text-lg text-[#334155] font-inter">Berikut grafik statistik jumlah data rekognisi dosen.
                </p>
            </div>

            <div class="flex justify-center">
                <canvas id="rekognisiChart" class="w-full max-w-4xl" style="height: 350px;"></canvas>
            </div>
        </div>
    </section>
    {{-- End Statistik --}}


    {{-- Footer --}}
    <x-footer></x-footer>
    {{-- End Footer --}}

    <!-- Script Chart.js -->
    <script>
        const years = @json($years);

        function getDataByYear(data) {
            return years.map(year => data[year] ?? 0);
        }

        const publikasiData = getDataByYear(@json($publikasiByYear));
        const penelitianData = getDataByYear(@json($penelitianByYear));
        const pengabdianData = getDataByYear(@json($pengabdianByYear));
        const hkiData = getDataByYear(@json($hkiByYear));
        const rekognisiData = getDataByYear(@json($rekognisiByYear));

        const ctx = document.getElementById('rekognisiChart').getContext('2d');
        const rekognisiBarChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: years,
                datasets: [{
                        label: 'Rekognisi',
                        data: rekognisiData,
                        backgroundColor: 'rgba(108, 91, 123, 0.8)',
                        borderRadius: 10,
                        barPercentage: 0.6,
                        categoryPercentage: 0.6,
                    },
                    {
                        label: 'Publikasi',
                        data: publikasiData,
                        backgroundColor: 'rgba(42, 157, 143, 0.8)',
                        borderRadius: 10,
                        barPercentage: 0.6,
                        categoryPercentage: 0.6,
                    },
                    {
                        label: 'HKI',
                        data: hkiData,
                        backgroundColor: 'rgba(231, 111, 81, 0.8)',
                        borderRadius: 10,
                        barPercentage: 0.6,
                        categoryPercentage: 0.6,
                    },
                    {
                        label: 'Penelitian',
                        data: penelitianData,
                        backgroundColor: 'rgba(233, 196, 106, 0.8)',
                        borderRadius: 10,
                        barPercentage: 0.6,
                        categoryPercentage: 0.6,
                    },
                    {
                        label: 'Pengabdian',
                        data: pengabdianData,
                        backgroundColor: 'rgba(95, 154, 184, 0.8)',
                        borderRadius: 10,
                        barPercentage: 0.6,
                        categoryPercentage: 0.6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#374151',
                            font: {
                                size: 14,
                                weight: '500'
                            }
                        }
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

</body>

</html>
