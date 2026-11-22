<x-header></x-header>

<style>
    /* Sembunyikan scrollbar secara visual namun tetap bisa di-scroll */
    .no-scrollbar::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }
    .no-scrollbar {
        -ms-overflow-style: none !important;  /* IE and Edge */
        scrollbar-width: none !important;  /* Firefox */
    }

    /* Scrollbar rapi untuk modal grafik */
    #detailGrafikScrollAreaDashboard::-webkit-scrollbar {
        width: 6px;
    }
    #detailGrafikScrollAreaDashboard::-webkit-scrollbar-track {
        background: transparent;
    }
    #detailGrafikScrollAreaDashboard::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 9999px;
    }
    #detailGrafikScrollAreaDashboard::-webkit-scrollbar-thumb:hover {
        background-color: #94a3b8;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const slider = document.getElementById('cardsContainer');
        if (slider) {
            slider.addEventListener('wheel', (evt) => {
                if (evt.deltaY !== 0) {
                    evt.preventDefault();
                    slider.scrollLeft += evt.deltaY * 1.5;
                }
            }, { passive: false });
        }
    });

    function deleteDataDosen(user_id) {
        $.ajax({
            type: "GET",
            url: `/delete-dosen/${user_id}`,
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data dosen berhasil dihapus!",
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
                    title: "Delete Failed",
                    text: xhr.responseText,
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

        <x-navbar title="Dashboard" description="Pantau dan kelola data dosen secara efisien" />

        <!-- Statistik Cards -->
        <div id="cardsContainer" class="flex flex-row overflow-x-auto gap-4 pb-4 mb-6 mt-4 w-full scroll-smooth no-scrollbar" style="scrollbar-width: none; -ms-overflow-style: none;">

            <!-- Card 1 - Rekognisi Dosen -->
            <a href="/rekognisi-dosen" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M6 16v-3h.375a.626.626 0 0 1 .625.626v1.749a.626.626 0 0 1-.626.625H6Zm6-2.5a.5.5 0 1 1 1 0v2a.5.5 0 0 1-1 0v-2Z"/>
                            <path fill-rule="evenodd" d="M11 7V2h7a2 2 0 0 1 2 2v5h1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-1a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2H3a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1h6a2 2 0 0 0 2-2Zm7.683 6.006 1.335-.024-.037-2-1.327.024a2.647 2.647 0 0 0-2.636 2.647v1.706a2.647 2.647 0 0 0 2.647 2.647H20v-2h-1.335a.647.647 0 0 1-.647-.647v-1.706a.647.647 0 0 1 .647-.647h.018ZM5 11a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1h1.376A2.626 2.626 0 0 0 9 15.375v-1.75A2.626 2.626 0 0 0 6.375 11H5Zm7.5 0a2.5 2.5 0 0 0-2.5 2.5v2a2.5 2.5 0 0 0 5 0v-2a2.5 2.5 0 0 0-2.5-2.5Z" clip-rule="evenodd"/>
                            <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalRekognisiAktif }}</h3>
                    <p class="text-sm">Rekognisi Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 2 - Publikasi -->
            <a href="/publikasi-dosen" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z"/>
                            <path fill-rule="evenodd" d="M11 7V2h7a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9h5a2 2 0 0 0 2-2Zm4.707 5.707a1 1 0 0 0-1.414-1.414L11 14.586l-1.293-1.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4Z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalPublikasiAktif }}</h3>
                    <p class="text-sm">Publikasi Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 3 - HKI -->
            <a href="/hki-dosen" style="width: 250px; min-width: 250px;" class="h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M4 4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H4Zm10 5a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm0 3a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm0 3a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm-8-5a3 3 0 1 1 6 0 3 3 0 0 1-6 0Zm1.942 4a3 3 0 0 0-2.847 2.051l-.044.133-.004.012c-.042.126-.055.167-.042.195.006.013.02.023.038.039.032.025.08.064.146.155A1 1 0 0 0 6 17h6a1 1 0 0 0 .811-.415.713.713 0 0 1 .146-.155c.019-.016.031-.026.038-.04.014-.027 0-.068-.042-.194l-.004-.012-.044-.133A3 3 0 0 0 10.059 14H7.942Z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalHkiAktif }}</h3>
                    <p class="text-sm">HKI Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 4 - Penelitian -->
            <a href="/penelitian-dosen" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Zm2 0V2h7a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9h5a2 2 0 0 0 2-2Zm.5 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5c.47 0 .917-.092 1.326-.26l1.967 1.967a1 1 0 0 0 1.414-1.414l-1.817-1.818A3.5 3.5 0 1 0 11.5 17Z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalPenelitianiAktif }}</h3>
                    <p class="text-sm">Penelitian Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 5 - Pengabdian -->
            <a href="/pengabdian-dosen" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M6 2a2 2 0 0 0-2 2v15a3 3 0 0 0 3 3h12a1 1 0 1 0 0-2h-2v-2h2a1 1 0 0 0 1-1V4a2 2 0 0 0-2-2h-8v16h5v2H7a1 1 0 1 1 0-2h1V2H6Z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalPengabdianAktif }}</h3>
                    <p class="text-sm">Pengabdian Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 6 - Rekognisi Lainnya (scroll kanan untuk lihat) -->
            <a href="/rekognisi-lainnya" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M9 2.221V7H4.221a2 2 0 0 1 .365-.5L8.5 2.586A2 2 0 0 1 9 2.22ZM11 2v5a2 2 0 0 1-2 2H4v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2h-7ZM8 16a1 1 0 0 1 1-1h6a1 1 0 1 1 0 2H9a1 1 0 0 1-1-1Zm1-5a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2H9Z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalRekognisiLainnyaAktif }}</h3>
                    <p class="text-sm">Rekognisi Lainnya Disetujui</p>
                </div>
            </a>

            <!-- Card 7 - Visiting Lecture -->
            <a href="/visiting-lecture" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M10 4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-3v2h1.5a.75.75 0 0 1 0 1.5h-5a.75.75 0 0 1 0-1.5H16v-2h-4a2 2 0 0 1-2-2V4zm2 .5a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-7z" clip-rule="evenodd" />
                            <circle cx="5" cy="7" r="2.5" />
                            <path d="M0 16.5C0 14.015 2.239 12 5 12s5 2.015 5 4.5V18H0v-1.5z" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalVisitingLectureAktif }}</h3>
                    <p class="text-sm">Visiting Lecture Disetujui</p>
                </div>
            </a>

            <!-- Card 8 - Penghargaan -->
            <a href="/penghargaan" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2a6 6 0 0 0-6 6c0 1.92.9 3.63 2.31 4.73L6.2 19.86a.75.75 0 0 0 1.05.97L12 18.2l4.75 2.63a.75.75 0 0 0 1.05-.97l-2.11-7.13A5.99 5.99 0 0 0 18 8a6 6 0 0 0-6-6zm0 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalPenghargaanAktif }}</h3>
                    <p class="text-sm">Penghargaan Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 9 - Sertifikasi -->
            <a href="/sertifikasi" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <circle cx="10" cy="8" r="4" />
                            <path d="M4 20c0-3.3 2.7-6 6-6 1.1 0 2.2.3 3 .8" />
                            <circle cx="17.5" cy="17.5" r="3.5" />
                            <path d="m16 17.5 1 1 2-2" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalSertifikasiAktif }}</h3>
                    <p class="text-sm">Sertifikasi Dosen Disetujui</p>
                </div>
            </a>

            <!-- Card 10 - Anggota Profesi -->
            <a href="/anggota-profesi" class="w-[240px] min-w-[240px] max-w-[240px] h-[175px] min-h-[175px] flex-shrink-0 flex flex-col justify-between bg-white text-[#006A71] p-5 rounded-2xl shadow-lg hover:shadow-2xl hover:scale-102 transition-all duration-300 transform relative group">
                <span class="absolute top-3 right-4 text-xs text-[#006A71] underline opacity-0 group-hover:opacity-100 transition-opacity duration-300">Lihat selengkapnya</span>
                <div class="flex items-center space-x-3">
                    <div class="bg-[#006A71] text-white p-2 rounded-full">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="text-3xl font-bold leading-none mb-2 text-[#006A71]">{{ $totalAnggotaProfesiAktif }}</h3>
                    <p class="text-sm">Anggota Profesi Disetujui</p>
                </div>
            </a>

        </div>
        <!-- Statistik Chart -->
        <div class="flex flex-col lg:flex-row gap-4 w-full">
            <!-- Grafik Rekognisi -->
            <div class="bg-white w-full lg:w-[70%] p-6 shadow-lg rounded-lg overflow-y-auto h-full">
                <!-- Judul & Tombol Detail -->
                <div class="flex items-center justify-between mb-6 border-b border-gray-200 pb-2">
                    <h2 class="text-xl font-semibold text-[#006A71]">
                        Grafik Rekognisi (<span id="headerTahunRange">{{ min($years) }}–{{ max($years) }}</span>)
                    </h2>
                    <button type="button" onclick="openModalDetailGrafik()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#006A71] bg-[#E0F4F5] hover:bg-[#9ACBD0] hover:text-[#004f55] rounded-lg transition-colors border border-[#006A71]/30 cursor-pointer shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                        <span>Detail</span>
                    </button>
                </div>

                <!-- Chart Container -->
                <div class="relative h-[250px] md:h-[285px]">
                    <canvas id="rekognisiChart"></canvas>
                </div>
            </div>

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
                    return yearsList.map(year => (data[year] ?? 0) * 0.1);
                }

                const rekognisiData = getDataByYear(allRekognisiByYear, activeYears);
                const publikasiData = getDataByYear(allPublikasiByYear, activeYears);
                const hkiData = getDataByYear(allHkiByYear, activeYears);
                const penelitianData = getDataByYear(allPenelitianByYear, activeYears);
                const pengabdianData = getDataByYear(allPengabdianByYear, activeYears);
                const rekognisiLainnyaData = getDataByYear(allRekognisiLainnyaByYear, activeYears);
                const visitingLectureData = getDataByYear(allVisitingLectureByYear, activeYears);
                const penghargaanData = getDataByYear(allPenghargaanByYear, activeYears);
                const sertifikasiData = getDataByYear(allSertifikasiByYear, activeYears);
                const anggotaProfesiData = getDataByYear(allAnggotaProfesiByYear, activeYears);

                const ctx = document.getElementById('rekognisiChart').getContext('2d');
                window.rekognisiBarChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: activeYears,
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
                                borderWidth: 1,
                                callbacks: {
                                    label: function(context) {
                                        const actualValue = Math.round(context.raw * 10);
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
                                suggestedMax: 1.0,
                                ticks: {
                                    stepSize: 0.1,
                                    callback: function(value) {
                                        const val = Number(value.toFixed(1));
                                        return val === 0 ? '0' : val.toFixed(1);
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
                    const scrollArea = document.getElementById('detailGrafikScrollAreaDashboard');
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
                        const scrollArea = document.getElementById('detailGrafikScrollAreaDashboard');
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
                            knobEl.style.transform = 'translateX(20px)';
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
                            switchEl.style.backgroundColor = '#cbd5e1';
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
                    {{ array_sum(array_intersect_key($rekognisiByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($publikasiByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($hkiByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($penelitianByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($pengabdianByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($rekognisiLainnyaByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($visitingLectureByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($penghargaanByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($sertifikasiByYear, array_flip($years))) }},
                    {{ array_sum(array_intersect_key($anggotaProfesiByYear, array_flip($years))) }}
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

                function handleTahunAwalChange() {
                    const inputTahunAwal = document.getElementById('tahunAwal');
                    const inputTahunAkhir = document.getElementById('tahunAkhir');
                    if (!inputTahunAwal || !inputTahunAkhir) return;

                    const rawVal = String(inputTahunAwal.value || '').trim();
                    // Hanya proses jika sudah berupa tahun 4 digit lengkap (misal 2026)
                    if (rawVal.length < 4) return;

                    let start = parseInt(rawVal);
                    if (isNaN(start) || start < 1900 || start > 2100) return;

                    // Otomatis langsung mengisi tahun akhir rentang 5 tahun akreditasi:
                    // Jika kiri diisi 2026 -> kanan langsung otomatis 2030 (5 tahun: 26, 27, 28, 29, 30)
                    // Jika kiri diisi 2025 -> kanan langsung otomatis 2030
                    // Jika kiri diisi 2021 -> kanan langsung otomatis 2025
                    let end = (start === 2025) ? 2030 : (start + 4);

                    const minEnd = start;
                    const maxEnd = Math.max(start + 5, end);

                    inputTahunAkhir.min = minEnd;
                    inputTahunAkhir.max = maxEnd;
                    inputTahunAkhir.value = end;

                    applyYearRange(start, end);
                }

                function handleTahunAkhirChange() {
                    const inputTahunAwal = document.getElementById('tahunAwal');
                    const inputTahunAkhir = document.getElementById('tahunAkhir');
                    if (!inputTahunAwal || !inputTahunAkhir) return;

                    const rawVal = String(inputTahunAkhir.value || '').trim();
                    if (rawVal.length < 4) return;

                    let start = parseInt(inputTahunAwal.value);
                    let end = parseInt(rawVal);
                    if (isNaN(start) || isNaN(end)) return;

                    const minEnd = start;
                    const maxEnd = Math.max(start + 5, (start === 2025 ? 2030 : start + 4));

                    if (end > maxEnd) {
                        inputTahunAkhir.value = maxEnd;
                        end = maxEnd;
                    } else if (end < minEnd) {
                        inputTahunAkhir.value = minEnd;
                        end = minEnd;
                    }

                    applyYearRange(start, end);
                }

                function applyYearRange(start, end) {
                    const newYears = [];
                    for (let y = start; y <= end; y++) {
                        newYears.push(y);
                    }
                    activeYears = newYears;

                    if (window.rekognisiBarChart) {
                        window.rekognisiBarChart.data.labels = activeYears;
                        window.rekognisiBarChart.data.datasets[0].data = getDataByYear(allRekognisiByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[1].data = getDataByYear(allPublikasiByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[2].data = getDataByYear(allHkiByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[3].data = getDataByYear(allPenelitianByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[4].data = getDataByYear(allPengabdianByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[5].data = getDataByYear(allRekognisiLainnyaByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[6].data = getDataByYear(allVisitingLectureByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[7].data = getDataByYear(allPenghargaanByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[8].data = getDataByYear(allSertifikasiByYear, activeYears);
                        window.rekognisiBarChart.data.datasets[9].data = getDataByYear(allAnggotaProfesiByYear, activeYears);

                        let maxVal = 0;
                        window.rekognisiBarChart.data.datasets.forEach(ds => {
                            ds.data.forEach(v => { if (v > maxVal) maxVal = v; });
                        });
                        window.rekognisiBarChart.options.scales.y.suggestedMax = Math.max(1.0, (Math.ceil((maxVal * 10 + 2) / 2) * 2) * 0.1);

                        window.rekognisiBarChart.update();
                    }

                    // Update teks rentang tahun di header
                    const rangeStr = `${start}–${end}`;
                    const headerRangeEl = document.getElementById('headerTahunRange');
                    if (headerRangeEl) headerRangeEl.textContent = rangeStr;

                    const modalTitleEl = document.getElementById('modalGrafikTitle');
                    if (modalTitleEl) modalTitleEl.textContent = `Grafik Rekognisi (${rangeStr})`;

                    // Update jumlah data di tiap legenda pada modal detail
                    const allDatasets = [
                        allRekognisiByYear, allPublikasiByYear, allHkiByYear, allPenelitianByYear, allPengabdianByYear,
                        allRekognisiLainnyaByYear, allVisitingLectureByYear, allPenghargaanByYear, allSertifikasiByYear, allAnggotaProfesiByYear
                    ];

                    allDatasets.forEach((ds, i) => {
                        const count = activeYears.reduce((sum, y) => sum + (ds[y] ?? 0), 0);
                        legendCounts[i] = count;
                        const countEl = document.getElementById(`legend-count-${i}`);
                        if (countEl) countEl.textContent = count;
                    });

                    updateModalTotal();
                }

                document.addEventListener('DOMContentLoaded', function() {
                    const inputTahunAwal = document.getElementById('tahunAwal');
                    const inputTahunAkhir = document.getElementById('tahunAkhir');
                    if (inputTahunAwal) {
                        inputTahunAwal.addEventListener('input', handleTahunAwalChange);
                        inputTahunAwal.addEventListener('change', handleTahunAwalChange);
                        inputTahunAwal.addEventListener('keyup', handleTahunAwalChange);
                        inputTahunAwal.addEventListener('blur', function() {
                            let start = parseInt(inputTahunAwal.value);
                            if (isNaN(start) || start < 1900) {
                                inputTahunAwal.value = 2021;
                                handleTahunAwalChange();
                            }
                        });
                    }
                    if (inputTahunAkhir) {
                        inputTahunAkhir.addEventListener('input', handleTahunAkhirChange);
                        inputTahunAkhir.addEventListener('change', handleTahunAkhirChange);
                        inputTahunAkhir.addEventListener('keyup', handleTahunAkhirChange);
                    }
                });
            </script>

            <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full">
                <!-- Review Panel -->
                <div class="bg-white p-6 rounded-2xl shadow-lg" x-data="{ showAllDitolak: false }">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Pengajuan Ditolak</h2>

                    <div class="space-y-4">

                        {{-- Rekognisi --}}
                        <div>
                            <div class="flex justify-between text-sm">
                                <span>Rekognisi</span>
                                <span>{{ $totalRekognisiDitolak }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                <div class="bg-[#F4A261] h-2 rounded-full"
                                    style="width: {{ $totalRekognisiDitolak > 0 ? max(5, min(100, $persenRekognisiDitolak)) : 0 }}%"></div>
                            </div>
                        </div>

                        {{-- Publikasi --}}
                        <div>
                            <div class="flex justify-between text-sm">
                                <span>Publikasi</span>
                                <span>{{ $totalPublikasiDitolak }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                <div class="bg-[#F4A261] h-2 rounded-full"
                                    style="width: {{ $totalPublikasiDitolak > 0 ? max(5, min(100, $persenPublikasiDitolak)) : 0 }}%"></div>
                            </div>
                        </div>

                        {{-- HKI --}}
                        <div>
                            <div class="flex justify-between text-sm">
                                <span>Hak Kekayaan Intelektual</span>
                                <span>{{ $totalHkiDitolak }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                <div class="bg-[#F4A261] h-2 rounded-full"
                                    style="width: {{ $totalHkiDitolak > 0 ? max(5, min(100, $persenHkiDitolak)) : 0 }}%"></div>
                            </div>
                        </div>

                        {{-- Penelitian --}}
                        <div>
                            <div class="flex justify-between text-sm">
                                <span>Penelitian</span>
                                <span>{{ $totalPenelitianDitolak }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                <div class="bg-[#F4A261] h-2 rounded-full"
                                    style="width: {{ $totalPenelitianDitolak > 0 ? max(5, min(100, $persenPenelitianDitolak)) : 0 }}%"></div>
                            </div>
                        </div>

                        {{-- Pengabdian --}}
                        <div>
                            <div class="flex justify-between text-sm">
                                <span>Pengabdian</span>
                                <span>{{ $totalPengabdianDitolak }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                <div class="bg-[#F4A261] h-2 rounded-full"
                                    style="width: {{ $totalPengabdianDitolak > 0 ? max(5, min(100, $persenPengabdianDitolak)) : 0 }}%"></div>
                            </div>
                        </div>

                        {{-- 5 Kategori Tambahan (Tampil saat tombol Lihat Semua ditekan) --}}
                        <div x-show="showAllDitolak" x-transition.duration.300ms class="space-y-4 pt-1" style="display: none;">
                            {{-- Rekognisi Lainnya --}}
                            <div>
                                <div class="flex justify-between text-sm">
                                    <span>Rekognisi Lainnya</span>
                                    <span>{{ $totalRekognisiLainnyaDitolak }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                    <div class="bg-[#F4A261] h-2 rounded-full"
                                        style="width: {{ $totalRekognisiLainnyaDitolak > 0 ? max(5, min(100, $persenRekognisiLainnyaDitolak)) : 0 }}%"></div>
                                </div>
                            </div>

                            {{-- Visiting Lecture --}}
                            <div>
                                <div class="flex justify-between text-sm">
                                    <span>Visiting Lecture</span>
                                    <span>{{ $totalVisitingLectureDitolak }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                    <div class="bg-[#F4A261] h-2 rounded-full"
                                        style="width: {{ $totalVisitingLectureDitolak > 0 ? max(5, min(100, $persenVisitingLectureDitolak)) : 0 }}%"></div>
                                </div>
                            </div>

                            {{-- Penghargaan --}}
                            <div>
                                <div class="flex justify-between text-sm">
                                    <span>Penghargaan</span>
                                    <span>{{ $totalPenghargaanDitolak }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                    <div class="bg-[#F4A261] h-2 rounded-full"
                                        style="width: {{ $totalPenghargaanDitolak > 0 ? max(5, min(100, $persenPenghargaanDitolak)) : 0 }}%"></div>
                                </div>
                            </div>

                            {{-- Sertifikasi --}}
                            <div>
                                <div class="flex justify-between text-sm">
                                    <span>Sertifikasi</span>
                                    <span>{{ $totalSertifikasiDitolak }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                    <div class="bg-[#F4A261] h-2 rounded-full"
                                        style="width: {{ $totalSertifikasiDitolak > 0 ? max(5, min(100, $persenSertifikasiDitolak)) : 0 }}%"></div>
                                </div>
                            </div>

                            {{-- Anggota Profesi --}}
                            <div>
                                <div class="flex justify-between text-sm">
                                    <span>Anggota Profesi</span>
                                    <span>{{ $totalAnggotaProfesiDitolak }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                    <div class="bg-[#F4A261] h-2 rounded-full"
                                        style="width: {{ $totalAnggotaProfesiDitolak > 0 ? max(5, min(100, $persenAnggotaProfesiDitolak)) : 0 }}%"></div>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Tombol Lihat Semua di bawah daftar --}}
                    <div class="mt-4 pt-2 border-t border-gray-100">
                        <button type="button" @click="showAllDitolak = !showAllDitolak"
                            class="w-full text-center py-2 px-3 text-xs font-semibold text-[#006A71] hover:text-white hover:bg-[#006A71] rounded-lg transition-all duration-200 border border-[#006A71]/30 cursor-pointer">
                            <span x-text="showAllDitolak ? 'Tampilkan lebih sedikit' : 'Lihat semua'"></span>
                        </button>
                    </div>

                    <p class="text-sm text-gray-600 mt-4">
                        Berikut adalah statistik pengajuan yang ditolak.
                         Anda dapat melihat detailnya pada halaman masing-masing kategori.
                    </p>
                </div>
            </div>
        </div>

        <!-- PBI D-05: Grafik Persentase Level Rekognisi (Khusus Dosen) -->
        @if (Auth::user()->role === 'dosen' && !empty($rekognisiLevelStats))
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6" id="cardPersentaseLevelRekognisi">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6 border-b border-gray-200 pb-3">
                    <div>
                        <h2 class="text-xl font-semibold text-[#006A71]">
                            Persentase Level Rekognisi
                        </h2>
                        <p class="text-xs text-gray-500 mt-1">
                            Perbandingan tingkat rekognisi berstatus <strong>Disetujui</strong> (Rekognisi, Rekognisi Lainnya, Visiting Lecture, dan Penghargaan)
                        </p>
                    </div>
                    @if (!$rekognisiLevelStats['is_empty'])
                        <span class="inline-flex items-center gap-1.5 self-start sm:self-center px-3 py-1.5 text-xs font-semibold text-[#006A71] bg-[#E0F4F5] rounded-lg border border-[#006A71]/20">
                            <span>Total Dasar Perhitungan:</span>
                            <span class="font-bold">{{ $rekognisiLevelStats['total'] }}</span>
                        </span>
                    @endif
                </div>

                @if ($rekognisiLevelStats['is_empty'])
                    <!-- Kondisi Kosong (Empty State) -->
                    <div id="rekognisiLevelEmptyState" class="flex flex-col items-center justify-center text-center py-10 px-4 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                        <div class="w-16 h-16 rounded-full bg-[#E0F4F5] text-[#006A71] flex items-center justify-center mb-4">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-gray-800 mb-1">
                            Data Rekognisi Belum Tersedia
                        </h3>
                        <p class="text-sm text-gray-500 max-w-md mb-5">
                            Anda belum memiliki data rekognisi berstatus Disetujui pada kategori Rekognisi, Rekognisi Lainnya, Visiting Lecture, maupun Penghargaan.
                        </p>
                        <a href="{{ route('rekognisi.dosen.hub') }}"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-[#006A71] hover:bg-[#004f55] rounded-lg transition duration-200 shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Kelola Rekognisi</span>
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                        <!-- Doughnut Chart -->
                        <div class="lg:col-span-5 flex flex-col items-center justify-center">
                            <div class="relative w-full max-w-[260px] h-[260px]">
                                <canvas id="rekognisiLevelChart"></canvas>
                                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                                    <span class="text-3xl font-bold text-[#006A71] leading-none">{{ $rekognisiLevelStats['total'] }}</span>
                                    <span class="text-xs font-medium text-gray-500 mt-1">Disetujui</span>
                                </div>
                            </div>
                        </div>

                        <!-- Rincian Persentase per Level -->
                        <div class="lg:col-span-7 space-y-4">
                            @foreach ($rekognisiLevelStats['levels'] as $level)
                                <div class="p-3.5 rounded-xl border border-gray-100 bg-gray-50/70">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-3.5 h-3.5 rounded-full flex-shrink-0"
                                                style="background-color: {{ $level['color'] }};"></span>
                                            <span class="text-sm font-semibold text-gray-800">{{ $level['label'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-xs text-gray-500">{{ $level['count'] }} data</span>
                                            <span class="inline-flex items-center justify-center min-w-[56px] px-2.5 py-0.5 rounded-full text-xs font-bold"
                                                style="background-color: {{ $level['bg_soft'] }}; color: {{ $level['color'] }};">
                                                {{ $level['percentage_formatted'] }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                                        <div class="h-2.5 rounded-full transition-all duration-500"
                                            style="width: {{ $level['percentage'] }}%; background-color: {{ $level['color'] }};"></div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="flex items-center justify-between pt-2 px-1 text-xs text-gray-500 border-t border-gray-100">
                                <span>Total Persentase Seluruh Level</span>
                                <span class="font-bold text-[#006A71]">{{ (int) round($rekognisiLevelStats['total_percentage']) }}%</span>
                            </div>
                        </div>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const levelCanvas = document.getElementById('rekognisiLevelChart');
                            if (!levelCanvas) return;

                            const levelStats = @json($rekognisiLevelStats['levels']);

                            new Chart(levelCanvas.getContext('2d'), {
                                type: 'doughnut',
                                data: {
                                    labels: levelStats.map(item => item.label),
                                    datasets: [{
                                        data: levelStats.map(item => item.percentage),
                                        backgroundColor: levelStats.map(item => item.color),
                                        borderColor: '#ffffff',
                                        borderWidth: 3,
                                        hoverOffset: 8
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    cutout: '64%',
                                    plugins: {
                                        legend: {
                                            display: false
                                        },
                                        tooltip: {
                                            backgroundColor: '#006A71',
                                            titleColor: '#ffffff',
                                            bodyColor: '#ffffff',
                                            padding: 10,
                                            callbacks: {
                                                label: function(context) {
                                                    const item = levelStats[context.dataIndex];
                                                    return ` ${item.label}: ${item.count} data (${item.percentage_formatted})`;
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                        });
                    </script>
                @endif
            </div>
        @endif

        <!-- Tabel Data Dosen -->
        @if (in_array(Auth::user()->role, ['admin', 'penanggung_jawab']))
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold text-gray-700">Data Dosen</h2>
                    <a href="/kelola-dosen" class="text-sm text-[#006A71] font-semibold hover:underline">Lihat
                        semua</a>

                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-700">
                        <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                            <tr>
                                <th scope="col" class="px-4 py-3">No</th>
                                <th scope="col" class="px-4 py-3">Nama Lengkap</th>
                                <th scope="col" class="px-4 py-3">NIP</th>
                                <th scope="col" class="px-4 py-3">Fakultas</th>
                                <th scope="col" class="px-4 py-3">Program Studi</th>
                                <th scope="col" class="px-4 py-3">Nomer Telepon</th>
                                <th scope="col" class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dosen as $data)
                                <tr class="bg-white border-b">
                                    <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $data->nama_lengkap }}</td>
                                    <td class="px-4 py-3">{{ $data->nip }}</td>
                                    <td class="px-4 py-3">{{ $data->fakultas }}</td>
                                    <td class="px-4 py-3">{{ $data->prodi }}</td>
                                    <td class="px-4 py-3">{{ $data->no_telepon }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-start gap-3">
                                            <!-- Button View -->
                                            <a href="{{ url('/detail-dosen/' . $data->id) }}"
                                                class="relative group flex items-center justify-center w-10 h-10">
                                                <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path
                                                        d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                                </svg>
                                                <span
                                                    class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                    Lihat
                                                </span>
                                            </a>

                                            <!-- Button Delete (Khusus Admin) -->
                                            @if (Auth::user()->role === 'admin')
                                            <button class="relative group flex items-center justify-center w-10 h-10"
                                                onclick="deleteDataDosen('{{ $data->user_id }}')">
                                                <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd"
                                                        d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                                <span
                                                    class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                    Hapus
                                                </span>
                                            </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </main>


    <!-- Modal Detail & Filter Legenda Grafik -->
    <div id="detailGrafikModal" tabindex="-1" aria-hidden="true"
        onclick="if(event.target === this) closeModalDetailGrafik()"
        class="hidden fixed inset-0 z-50 justify-center items-center w-full h-full p-4"
        style="background-color: rgba(0, 0, 0, 0.4); backdrop-filter: blur(2px);">
        <div class="relative flex flex-col"
            style="width: 420px; max-width: 92vw; border-radius: 24px; background-color: #ffffff; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #f1f5f9; overflow: hidden; margin: auto;">
            
            <!-- Modal header -->
            <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 22px 24px 16px 24px; border-bottom: 1px solid #f1f5f9;">
                <div style="padding-right: 8px;">
                    <h3 id="modalGrafikTitle" style="font-size: 18px; font-weight: 700; color: #006A71; line-height: 1.3; margin: 0;">
                        Grafik Rekognisi ({{ min($years) }}–{{ max($years) }})
                    </h3>
                    <p style="font-size: 12px; color: #64748b; margin-top: 4px; margin-bottom: 0; line-height: 1.4;">
                        Klik jenis rekognisi untuk sembunyi / tampilkan pada grafik
                    </p>
                </div>
                <!-- Tombol X Close -->
                <button type="button" onclick="closeModalDetailGrafik()"
                    style="width: 36px; height: 36px; min-width: 36px; border-radius: 50%; background-color: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; cursor: pointer; border: none; transition: all 0.2s ease; margin-left: 12px; flex-shrink: 0;"
                    onmouseover="this.style.backgroundColor='#e2e8f0'; this.style.color='#1e293b';"
                    onmouseout="this.style.backgroundColor='#f1f5f9'; this.style.color='#64748b';"
                    title="Tutup">
                    <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal body (List 10 Rekognisi) -->
            <div id="detailGrafikScrollAreaDashboard" style="padding: 16px 20px; max-height: 350px; overflow-y: auto;">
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
                @endphp

                <!-- Pilihan Periode Tahun (di atas Rekognisi) -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background-color: #f8fafc; border-radius: 14px; border: 1px solid #e2e8f0; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <svg style="width: 16px; height: 16px; color: #006A71;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span style="font-size: 13px; font-weight: 600; color: #1e293b;">Periode Tahun:</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <label for="tahunAwal" style="font-size: 11px; color: #64748b; font-weight: 500;">Dari</label>
                            <input type="number" id="tahunAwal" min="2000" max="2099" value="{{ min($years) }}"
                                oninput="handleTahunAwalChange()" onchange="handleTahunAwalChange()" onkeyup="handleTahunAwalChange()"
                                style="width: 66px; padding: 4px 6px; font-size: 13px; font-weight: 700; color: #1e293b; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; text-align: center; outline: none;" />
                        </div>
                        <span style="color: #94a3b8; font-weight: 700;">-</span>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <label for="tahunAkhir" style="font-size: 11px; color: #64748b; font-weight: 500;">Sampai</label>
                            <input type="number" id="tahunAkhir" min="{{ min($years) }}" max="{{ min($years) + 5 }}" value="{{ max($years) }}"
                                oninput="handleTahunAkhirChange()" onchange="handleTahunAkhirChange()" onkeyup="handleTahunAkhirChange()"
                                style="width: 66px; padding: 4px 6px; font-size: 13px; font-weight: 700; color: #1e293b; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; text-align: center; outline: none;" />
                        </div>
                    </div>
                </div>

                @foreach ($legendItems as $item)
                    <button type="button" onclick="toggleDataset({{ $item['index'] }})" id="legend-btn-{{ $item['index'] }}"
                        style="width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background-color: #f8fafc; border-radius: 16px; border: 1px solid transparent; cursor: pointer; transition: all 0.2s ease; outline: none; margin-bottom: 10px;"
                        onmouseover="this.style.backgroundColor='#f1f5f9';"
                        onmouseout="this.style.backgroundColor='#f8fafc';">
                        
                        <div style="display: flex; align-items: center; gap: 12px; min-width: 0; padding-right: 8px;">
                            <span id="legend-color-{{ $item['index'] }}"
                                style="width: 14px; height: 14px; min-width: 14px; border-radius: 4px; background-color: {{ $item['color'] }}; transition: all 0.2s ease; display: inline-block; flex-shrink: 0;"></span>
                            <span style="font-size: 14px; font-weight: 500; color: #1e293b; text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; transition: all 0.2s ease;" id="legend-text-{{ $item['index'] }}">
                                {{ $item['name'] }}
                            </span>
                        </div>

                        <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0;">
                            <!-- Badge jumlah data -->
                            <span id="legend-count-{{ $item['index'] }}"
                                style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 26px; padding: 0 8px; font-size: 12px; font-weight: 600; color: #475569; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: all 0.2s ease;">
                                {{ $item['count'] }}
                            </span>
                            <!-- Modern Switch Toggle -->
                            <div id="legend-switch-{{ $item['index'] }}"
                                style="width: 44px; height: 24px; min-width: 44px; border-radius: 9999px; background-color: #006A71; padding: 2px; display: flex; align-items: center; cursor: pointer; transition: background-color 0.2s ease;">
                                <div id="legend-knob-{{ $item['index'] }}"
                                    style="width: 20px; height: 20px; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.25); transform: translateX(20px); transition: transform 0.2s ease;"></div>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>

            <!-- Modal footer -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 24px; border-top: 1px solid #f1f5f9; background-color: #ffffff;">
                <div style="font-size: 14px; font-weight: 500; color: #475569;">
                    Total Rekognisi: <span id="modal-total-count" style="font-size: 18px; font-weight: 700; color: #006A71; margin-left: 4px;">{{ $totalSemuaRekognisi }}</span>
                </div>
                <button type="button" onclick="closeModalDetailGrafik()"
                    style="padding: 10px 26px; font-size: 14px; font-weight: 700; color: #ffffff; background-color: #006A71; border-radius: 12px; border: none; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);"
                    onmouseover="this.style.backgroundColor='#004f55';"
                    onmouseout="this.style.backgroundColor='#006A71';">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</body>

</html>
