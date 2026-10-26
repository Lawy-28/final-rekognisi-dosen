<x-header></x-header>

<script>
    $(document).ready(function() {
        $('#search').on('keyup', function() {
            let query = $(this).val();
            if (query != "") {
                searchDataPenelitian(query);
            } else {
                window.location.reload();
            }
        });

        $('.tab-tahun').on('click', function(e) {
            e.preventDefault();

            let tahun = String($(this).data('tahun'));

            $('.tab-tahun').removeClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            $(this).addClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');

            if (tahun !== "Semua Tahun") {
                searchDataPenelitian(tahun);
            } else {
                window.location.reload();
            }
        });

    });

    function searchDataPenelitian(query) {
        $.ajax({
            url: "{{ route('search.daftar.penelitian') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: query,
            },
            success: function(data) {
                let tabelPenelitian = $("#tabelPenelitian");
                tabelPenelitian.empty();

                if (data.length > 0) {
                    for (let i = 0; i < data.length; i++) {
                        tabelPenelitian.append(
                            `<tr class="bg-white border-b">
                                 <td class="px-4 py-3">${i + 1}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">${data[i].nama_dosen}</td>
                                <td class="px-4 py-3">${data[i].jabatan}</td>
                                <td class="px-4 py-3">${data[i].judul}</td>
                                <td class="px-4 py-3">${data[i].tahun}</td>
                                <td class="px-4 py-3">Rp ${parseInt(data[i].besaran_dana).toLocaleString()}</td>
                                <td class="px-4 py-3">${data[i].sumber_dana}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-3">
                                        <!-- Button View -->
                                        <button type="button" onclick="viewFilePenelitian('${data[i].id}')" class="relative group flex items-center justify-center w-10 h-10">
                                        <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                            fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                        </svg>
                                        <span
                                            class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                            Lihat
                                        </span>
                                    </button>
                                    </div>
                                </td>
                            </tr>`
                        );
                    }

                } else {
                    tabelPenelitian.append(
                        '<tr class="bg-white border-b"><td colspan="9" class="text-center">Tidak ada data ditemukan</td></tr>'
                    );
                }
            },
            error: function() {
                alert('Terjadi kesalahan saat memuat data.');
            }
        });

    }

    function viewFilePenelitian(id) {
        $.ajax({
            url: `/detail-file-penelitian/${id}`,
            type: "GET",
            success: function(data) {
                $('#modalContent').html(data)
                $('#filePenelitianModal').removeClass('hidden')
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'info',
                    title: 'Informasi',
                    text: xhr.responseText,
                });
            }
        });
    }

    function closeModal() {
        $('#filePenelitianModal').addClass('hidden')
    }
</script>

<body class="min-h-screen flex flex-col">
    {{-- Navbar --}}
    <x-navbar-home></x-navbar-home>
    {{-- End Navbar --}}

    {{-- Hero --}}
    <section id="hero-daftar-rekognisi" class="py-30 scroll-mt-[80px] shrink-0"
        style="background: linear-gradient(to right, #48A6A7, #5F9AB8);">
        <div class="max-w-7xl mx-auto px-6 text-start mt-10 py-10">
            <h1 class="text-white font-bold text-4xl md:text-5xl leading-tight font-montserrat">
                Daftar Penelitian Dosen
            </h1>
        </div>
    </section>
    {{-- End Hero --}}

    {{-- Main Content --}}
    <main class="flex-grow">
        {{-- Dropdown Tahun & Tabs Status --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-12 px-10 mt-8">
            <div class="text-sm font-medium text-center text-gray-700 border-b-2 border-[#457B9D]">
                <ul class="flex flex-wrap -mb-px">
                    <li class="me-2">
                        <a href="#" data-tahun="Semua Tahun"
                            class="tab-tahun inline-block p-4 text-[#457B9D] border-b-2 border-[#457B9D] font-semibold rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                            Semua Tahun
                        </a>
                    </li>
                    @foreach ([2025, 2024, 2023, 2022, 2021] as $year)
                        <li class="me-2">
                            <a href="#" data-tahun="{{ $year }}"
                                class="tab-tahun inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                                {{ $year }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch gap-4 w-full md:w-auto">
                <div class="relative w-full sm:w-64">
                    <input type="text" placeholder="Cari Rekognisi Dosen" id="search"
                        class="w-full border border-gray-400 rounded-lg px-4 py-2 pr-10 focus:outline-none focus:ring-2 focus:ring-[#48A6A7]" />
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <svg class="w-5 h-5 text-[#006A71]" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>
            </div>

        </div>


        {{-- Tabel --}}
        <div class="overflow-x-auto px-10">
            <table class="min-w-full text-sm text-left text-gray-700 mb-8">
                <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Jabatan dalam Penelitian</th>
                        <th class="px-4 py-3">Judul Penelitian</th>
                        <th class="px-4 py-3">Tahun Penelitian</th>
                        <th class="px-4 py-3">Besaran Dana</th>
                        <th class="px-4 py-3">Sumber Dana</th>
                        <th class="px-4 py-3">Bukti Kegiatan</th>
                    </tr>
                </thead>
                <tbody id="tabelPenelitian">
                    @foreach ($penelitian as $data)
                        <tr class="bg-white border-b">
                            <td class="px-4 py-3">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $data->nama_dosen }}</td>
                            <td class="px-4 py-3">{{ $data->jabatan }}</td>
                            <td class="px-4 py-3">{{ $data->judul }}</td>
                            <td class="px-4 py-3">{{ $data->tahun }}</td>
                            <td class="px-4 py-3">Rp {{ number_format($data->besaran_dana, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $data->sumber_dana }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-start gap-3">
                                    <!-- Button View -->
                                    <button type="button" onclick="viewFilePenelitian('{{ $data->id }}')"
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
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </main>

    {{-- Footer --}}
    <x-footer></x-footer>
    {{-- End Footer --}}

    <!-- Modal File penelitian -->
    <div id="filePenelitianModal" tabindex="-1" aria-hidden="true"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40">

        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Bukti Penelitian Dosen
                    </h3>
                    <button type="button" onclick="closeModal()"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>

                <!-- Modal body -->
                <div class="p-4 md:p-5 max-h-96 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"
                    id="modalContent">
                    <div id="buktipenelitian">
                    </div>

                </div>

                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button onclick="closeModal()"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Kembali
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>
