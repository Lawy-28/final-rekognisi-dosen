<x-header></x-header>
@include('components.filter-state-helper')

<script>
    const rekognisiFilterConfig = {
        statusSelector: '.tab-status',
        keywordSelector: '#search',
        yearSelector: '#searchTahunRekognisi',
        levelSelector: '#filterTingkatRekognisi',
        onApply: searchDataRekognisi,
    };

    $(document).ready(function() {
        $('#search').on('input keyup', function() {
            searchDataRekognisi();
        });

        $('#searchTahunRekognisi, #filterTingkatRekognisi').on('change', function() {
            searchDataRekognisi();
        });

        $('#btnResetFilterRekognisi').on('click', function() {
            FilterStateHelper.reset(rekognisiFilterConfig);
        });

        $('.tab-status').on('click', function(e) {
            e.preventDefault();
            $('.tab-status').removeClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            $(this).addClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            searchDataRekognisi();
        });

        FilterStateHelper.restoreAndApply(rekognisiFilterConfig);
        FilterStateHelper.bindBFCache(rekognisiFilterConfig);
    });

    function updateResetButtonRekognisi() {
        let activeStatus = $('.tab-status.font-semibold').data('status') || 'Semua';
        let hasFilter = ($('#search').val() || '').trim() !== ''
            || ($('#searchTahunRekognisi').val() || '') !== ''
            || ($('#filterTingkatRekognisi').val() || '') !== ''
            || activeStatus !== 'Semua';
        $('#btnResetFilterRekognisi').toggle(hasFilter);
    }

    function searchDataRekognisi() {
        let activeStatus = $('.tab-status.font-semibold').data('status') || 'Semua';
        let selectedTahun = $('#searchTahunRekognisi').val() || '';
        let selectedTingkat = $('#filterTingkatRekognisi').val() || '';
        let keyword = $('#search').val() || '';

        updateResetButtonRekognisi();
        FilterStateHelper.syncUrl(rekognisiFilterConfig);

        $.ajax({
            url: "{{ route('search.rekognisi') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: keyword,
                status: activeStatus !== 'Semua' ? activeStatus : '',
                tahun: selectedTahun,
                tingkat: selectedTingkat,
            },
            success: function(data) {
                console.log(data);
                let tabelRekognisi = $("#tabelRekognisi");
                tabelRekognisi.empty();

                if (data.length > 0) {
                    for (let i = 0; i < data.length; i++) {
                        let statusColor = '';
                        switch (data[i].status) {
                            case 'Draft':
                                statusColor = '#457B9D';
                                break;
                            case 'Diajukan':
                                statusColor = '#F4A261';
                                break;
                            case 'Ditolak':
                                statusColor = '#DC2626';
                                break;
                            case 'Disetujui':
                                statusColor = '#006A71';
                                break;
                            default:
                                statusColor = '#000000';
                        }

                        // Data dari AJAX dimasukkan lewat .text()/.attr() (bukan template literal HTML)
                        // sehingga karakter HTML selalu tampil sebagai teks biasa.
                        let item = data[i];
                        let $row = $('<tr class="bg-white border-b"></tr>');
                        let addCell = function(value, extraClass) {
                            return $('<td></td>').addClass('px-4 py-3 ' + (extraClass || '')).text(value ?? '').appendTo($row);
                        };
                        addCell(i + 1);
                        addCell(item.nama_dosen, 'font-medium text-gray-900');
                        addCell(item.bentuk_rekognisi);
                        addCell(item.penyelenggara);
                        addCell(item.tingkat);
                        addCell(item.tahun);
                        addCell(item.status).css('color', statusColor);

                        let $viewLink = $('<a class="relative group flex items-center justify-center w-10 h-10"></a>')
                            .attr('href', '/detail-rekognisi/' + encodeURIComponent(item.id))
                            .append('<svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20"><path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" /></svg>')
                            .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Lihat'));

                        let isAdmin = {{ in_array(Auth::user()->role, ['admin', 'tendik'], true) ? 'true' : 'false' }};
                        let currentDosenId = {{ (int) (Auth::user()->dosen?->id ?? 0) }};
                        let canDelete = isAdmin || (currentDosenId > 0 && Number(item.dosen_id) === currentDosenId);
                        let $actionButtons = $('<div class="flex items-center justify-start gap-3"></div>').append($viewLink);

                        if (canDelete) {
                            let $deleteBtn = $('<button class="relative group flex items-center justify-center w-10 h-10" type="button"></button>')
                                .append('<svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd" /></svg>')
                                .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Hapus'))
                                .on('click', function() {
                                    deleteDataRekognisi(item.id);
                                });
                            $actionButtons.append($deleteBtn);
                        }

                        $row.append(
                            $('<td class="px-4 py-3"></td>').append($actionButtons)
                        );
                        tabelRekognisi.append($row);
                    }

                } else {
                    tabelRekognisi.append(
                        '<tr class="bg-white border-b"><td colspan="9" class="text-center">Tidak ada data ditemukan</td></tr>'
                    );
                }
            },
            error: function() {
                alert('Terjadi kesalahan saat memuat data.');
            }
        });
    }

    function addRekognisi() {
        let bentuk = $("#bentuk").val();
        let tahun = $("#tahun").val();
        let tingkat = $("#tingkat").val();
        let penyelenggara = $("#penyelenggara").val();
        let dosen_id = $("#id_dosen").val(); // ambil dari dropdown
        let nama_dosen = $("#nama_dosen").val(); // ambil dari input hidden

        // Validasi dasar
        if (bentuk === "") {
            $("#helpBentuk").text("Silahkan masukan bentuk rekognisi!").removeClass("is-safe").addClass("is-danger");
            $("#bentuk").focus();
            return;
        } else {
            $("#helpBentuk").text("");
        }

        if (tahun === "") {
            $("#helpTahun").text("Silahkan masukan tahun rekognisi!").removeClass("is-safe").addClass("is-danger");
            $("#tahun").focus();
            return;
        } else {
            $("#helpTahun").text("");
        }

        if (!tingkat) {
            $("#helpTingkat").text("Silahkan pilih tingkat rekognisi!").removeClass("is-hidden is-safe").addClass("is-danger");
            $("#tingkat").focus();
            return;
        } else {
            $("#helpTingkat").text("").addClass("is-hidden").removeClass("is-danger");
        }

        if (penyelenggara === "") {
            $("#helpPenyelenggara").text("Silahkan masukan penyelenggara rekognisi!").removeClass("is-safe").addClass(
                "is-danger");
            $("#penyelenggara").focus();
            return;
        } else {
            $("#helpPenyelenggara").text("");
        }

        // Kirim ke server
        $.ajax({
            url: "{{ route('add.rekognisi') }}",
            type: 'POST',
            processData: false,
            contentType: false,
            data: (function() {
                const fd = buatFormDataBukti({
                    dosen_id: dosen_id,
                    nama_dosen: nama_dosen,
                    bentuk_rekognisi: bentuk,
                    tahun: tahun,
                    tingkat: tingkat,
                    penyelenggara: penyelenggara,
                    _token: '{{ csrf_token() }}'
                });
                return window.appendDynamicCustomFieldsToFormData ? window.appendDynamicCustomFieldsToFormData(fd) : fd;
            })(),
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: 'Data rekognisi berhasil ditambahkan!',
                }).then(() => {
                    location.reload();
                });
            },
            error: function(xhr, status, error) {
                if (window.tampilkanGagalUnggah) {
                    window.tampilkanGagalUnggah(xhr);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan saat menambahkan data!',
                    });
                }
            }
        });
    }



    function deleteDataRekognisi(id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus data ini?').then(function (ok) { if (ok) deleteDataRekognisiProses(id); });
    }

    function deleteDataRekognisiProses(id) {
        $.ajax({
            type: "DELETE",
            url: `/delete-rekognisi/${id}`,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data rekognisi berhasil dihapus!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then((result) => {
                    if (result.isConfirmed) {
                        searchDataRekognisi();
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

    /* Animasi panah dropdown (> saat tertutup, v saat dibuka) */
    document.addEventListener('DOMContentLoaded', function () {
        [['tingkat', 'tingkat_chevron'], ['id_dosen', 'dosen_chevron']].forEach(function (pair) {
            const sel = document.getElementById(pair[0]);
            const arrow = document.getElementById(pair[1]);
            if (!sel || !arrow) return;
            let open = false;
            const render = () => arrow.style.transform = open ? 'rotate(90deg)' : 'rotate(0deg)';
            sel.addEventListener('mousedown', () => { open = !open; render(); });
            sel.addEventListener('change', () => { open = false; render(); });
            sel.addEventListener('blur', () => { open = false; render(); });
            sel.addEventListener('keydown', e => {
                if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(e.key)) { open = true; render(); }
                if (e.key === 'Escape') { open = false; render(); }
            });
        });
    });
</script>

@include('components.konfirmasi-hapus')
<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Rekognisi Dosen" description="Pantau dan kelola data rekognisi secara efisien" />

        <!-- Tombol Kembali -->
        <div class="mt-6">
            <a href="{{ route('rekognisi.dosen.hub') }}"
                class="inline-flex items-center gap-2 bg-[#48A6A7] hover:bg-[#006A71] text-white font-medium px-4 py-2 rounded-lg transition duration-300">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Rekognisi Dosen
            </a>
        </div>

        <!-- Tabel Data Rekognisi -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8 mt-4">
                <!-- Tombol Tambah Rekognisi -->
                <button data-modal-target="tambahRekognisiModal" data-modal-toggle="tambahRekognisiModal" type="button"
                    data-tour="btn-tambah-rekognisi"
                    class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                            clip-rule="evenodd" />
                    </svg>
                    Rekognisi Dosen
                </button>

                <!-- Bagian Pencarian dan Ekspor Excel -->
                <div class="flex flex-row  items-stretch sm:items-center gap-4 w-full md:w-auto">
                    <!-- Input Pencarian -->
                    <div class="relative w-full sm:w-64">
                        <input type="text" placeholder="Cari Rekognisi Dosen" id="search" autocomplete="off"
                            class="w-full border border-gray-400 rounded-lg px-4 py-2 pr-10 focus:outline-none focus:ring-2 focus:ring-[#48A6A7]" />
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg class="w-5 h-5 text-[#006A71]" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>

                    <!-- Tombol Ekspor Excel -->
                    <a href="{{ route('download.rekognisi') }}"
                        class="flex items-center gap-2 bg-[#5F9AB8] text-white px-4 py-2 rounded-lg hover:bg-[#457B9D] transition duration-300 w-full sm:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                        </svg>
                        Excel
                    </a>
                </div>
            </div>

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-12">
                <div class="text-sm font-medium text-center text-gray-700 border-b-2 border-[#457B9D]">
                    <ul class="flex flex-wrap -mb-px">
                        <li class="me-2">
                            <a href="#" data-status="Semua"
                                class="tab-status inline-block p-4 text-[#457B9D] border-b-2 border-[#457B9D] font-semibold rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">Semua
                                Status</a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Draft"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">Draft</a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Diajukan"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">Diajukan</a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Ditolak"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">Ditolak</a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Disetujui"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">Disetujui</a>
                        </li>
                    </ul>
                </div>

                <!-- Dropdown Level, Tahun & Reset Filter (H-01) -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                    <select id="filterTingkatRekognisi" name="filterTingkatRekognisi" autocomplete="off"
                        style="min-width: 165px;"
                        class="mt-1 block px-3 py-2 rounded-md border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] sm:text-sm bg-white">
                        <option value="">Semua Level</option>
                        <option value="Lokal">Lokal</option>
                        <option value="Regional">Regional</option>
                        <option value="Nasional">Nasional</option>
                        <option value="Internasional">Internasional</option>
                    </select>

                    <select id="searchTahunRekognisi" name="searchTahunRekognisi" autocomplete="off"
                        style="min-width: 165px;"
                        class="mt-1 block px-3 py-2 rounded-md border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] sm:text-sm bg-white">
                        <option value="">Semua Tahun</option>
                        @foreach (\App\Support\YearOptions::fromItems($rekognisi, 'tahun') as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>

                    <button type="button" id="btnResetFilterRekognisi" style="display: none; padding: 8px 14px; font-size: 13px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer;"
                        class="mt-1 hover:bg-red-100 transition">
                        Reset Filter
                    </button>
                </div>

            </div>

            <!-- Tabel Rekognisi Dosen -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-700 mb-8">
                    <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                        <tr>
                            <th scope="col" class="px-4 py-3">No</th>
                            <th scope="col" class="px-4 py-3">Nama Lengkap</th>
                            <th scope="col" class="px-4 py-3">Bentuk Rekognisi</th>
                            <th scope="col" class="px-4 py-3">Institusi/Penyelenggara</th>
                            <th scope="col" class="px-4 py-3">Tingkat</th>
                            <th scope="col" class="px-4 py-3">Tahun Rekognisi</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tabelRekognisi">
                        @foreach ($rekognisi as $data)
                            <tr class="bg-white border-b" data-tour-status="{{ $data->status }}">
                                <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $data->nama_dosen }}</td>
                                <td class="px-4 py-3">{{ $data->bentuk_rekognisi }}</td>
                                <td class="px-4 py-3">{{ $data->penyelenggara }}</td>
                                <td class="px-4 py-3">{{ $data->tingkat }}</td>
                                <td class="px-4 py-3">{{ $data->tahun }}</td>
                                @php
                                    $statusColor = match ($data->status) {
                                        'Draft' => '#457B9D',
                                        'Diajukan' => '#F4A261',
                                        'Ditolak' => '#DC2626',
                                        'Disetujui' => '#006A71',
                                        default => '#000000',
                                    };
                                @endphp

                                <td class="px-4 py-3" style="color: {{ $statusColor }};">{{ $data->status }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-3">
                                        <!-- Button View -->
                                        <a href="{{ url('/detail-rekognisi/' . $data->id) }}"
                                            data-tour="btn-lihat-rekognisi"
                                            data-tour-status="{{ $data->status }}"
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

                                        <!-- Button Delete -->
                                        @if (in_array(Auth::user()->role, ['admin', 'tendik'], true) || (int) $data->dosen_id === (int) Auth::user()->dosen?->id)
                                        <button type="button" onclick="deleteDataRekognisi('{{ $data->id }}')"
                                            class="relative group flex items-center justify-center w-10 h-10">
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

                <x-table-pagination tbody-id="tabelRekognisi" :per-page="10" default-order="asc" />

                <!-- Pagination Table -->
                {{-- <div class="flex items-center justify-between mt-8">
                    <span class="text-sm text-gray-700">Menampilkan 1 dari 10 data</span>
                    <nav aria-label="Page navigation example">
                        <ul class="flex items-center -space-x-px h-8 text-sm gap-4">
                            <li>
                                <a href="#"
                                    class="flex items-center justify-center px-3 h-8 ms-0 leading-tight text-gray-700 bg-gray-100 border border-gray-400 rounded-s-lg hover:bg-gray-100 hover:text-[#006A71] hover:border-[#006A71]">
                                    <span class="sr-only">Previous</span>
                                    <svg class="w-2.5 h-2.5 rtl:rotate-180" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M5 1 1 5l4 4" />
                                    </svg>
                                </a>
                            </li>
                            <li>
                                <a href="#"
                                    class="flex items-center justify-center px-3 h-8 leading-tight text-gray-700 bg-gray-100 border border-gray-400 hover:bg-gray-100 hover:text-[#006A71] hover:border-[#006A71]">1</a>
                            </li>
                            <li>
                                <a href="#"
                                    class="flex items-center justify-center px-3 h-8 leading-tight text-gray-700 bg-gray-100 border border-gray-400 hover:bg-gray-100 hover:text-[#006A71] hover:border-[#006A71]">2</a>
                            </li>
                            <li>
                                <a href="#" aria-current="page"
                                    class="z-10 flex items-center justify-center px-3 h-8 leading-tight text-white border border-[#48A6A7] bg-[#48A6A7]">3</a>
                            </li>
                            <li>
                                <a href="#"
                                    class="flex items-center justify-center px-3 h-8 leading-tight text-gray-700 bg-gray-100 border border-gray-400 hover:bg-gray-100 hover:text-[#006A71] hover:border-[#006A71]">4</a>
                            </li>
                            <li>
                                <a href="#"
                                    class="flex items-center justify-center px-3 h-8 leading-tight text-gray-700 bg-gray-100 border border-gray-400 hover:bg-gray-100 hover:text-[#006A71] hover:border-[#006A71]">5</a>
                            </li>
                            <li>
                                <a href="#"
                                    class="flex items-center justify-center px-3 h-8 leading-tight text-gray-700 bg-gray-100 border border-gray-400 rounded-e-lg hover:bg-gray-100 hover:text-[#006A71] hover:border-[#006A71]">
                                    <span class="sr-only">Next</span>
                                    <svg class="w-2.5 h-2.5 rtl:rotate-180" aria-hidden="true"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="m1 9 4-4-4-4" />
                                    </svg>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div> --}}

            </div>
        </div>

    </main>

    <!--Modal Tambah Rekognisi-->
    <div id="tambahRekognisiModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Tambah Rekognisi
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="tambahRekognisiModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <!-- Modal body -->
                <div class="p-4 md:p-5 max-h-96 overflow-y-auto">
                    <form class="space-y-4" action="#">
                        @php
                            $user = auth()->user();
                        @endphp

                        @if ($user && in_array($user->role, ['admin', 'tendik'], true))
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Dropdown ID Dosen (Full Width) -->
                                <div class="md:col-span-2">
                                    <label for="id_dosen" class="block mb-2 text-sm font-medium text-gray-900">Pilih
                                        Dosen</label>
                                    <select name="id_dosen" id="id_dosen"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        required onchange="updateNamaDosen()">
                                        <option value="">-- Pilih Dosen --</option>
                                        @foreach ($dosen as $data)
                                            <option value="{{ $data->id }}"
                                                data-nama="{{ $data->nama_lengkap }}">
                                                {{ $data->nama_lengkap }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p id="helpIdDosen" class="help is-hidden text-xs mt-2 text-red-400"></p>
                                </div>

                                <!-- Nama Dosen (hidden input tetap terkirim ke DB) -->
                                <input type="hidden" name="nama_dosen" id="nama_dosen" />
                            </div>

                            <script>
                                function updateNamaDosen() {
                                    const select = document.getElementById('id_dosen');
                                    const selectedOption = select.options[select.selectedIndex];
                                    const nama = selectedOption.getAttribute('data-nama');
                                    document.getElementById('nama_dosen').value = nama || '';
                                }
                            </script>
                        @endif


                        <div>
                            <label for="bentuk" class="block mb-2 text-sm font-medium text-gray-900">Bentuk
                                Rekognisi</label>
                            <input type="text" name="bentuk" id="bentuk"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan bentuk rekognisi" required />
                            <p id="helpBentuk" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <div>
                            <label for="tahun" class="block mb-2 text-sm font-medium text-gray-900">Tahun
                                Rekognisi</label>
                            <input type="number" name="tahun" id="tahun"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan tahun rekognisi" min="2000" max="2099" required />
                            <p id="helpTahun" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <div>
                            <label for="tingkat" class="block mb-2 text-sm font-medium text-gray-900">Tingkat
                                Rekognisi</label>
                            <div style="position:relative;">
                                <select name="tingkat" id="tingkat"
                                    style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                    class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer"
                                    required>
                                    <option value="" disabled selected>Pilih Tingkat Rekognisi</option>
                                    <option value="Internasional">Internasional</option>
                                    <option value="Nasional">Nasional</option>
                                    <option value="Regional">Regional</option>
                                    <option value="Lokal">Lokal</option>
                                </select>
                                <svg id="tingkat_chevron" style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                            <p id="helpTingkat" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <div>
                            <label for="penyelenggara"
                                class="block mb-2 text-sm font-medium text-gray-900">Penyelenggara
                                Rekognisi</label>
                            <textarea name="penyelenggara" id="penyelenggara"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 h-32 resize-none"
                                placeholder="Masukkan penyelenggara rekognisi" required></textarea>
                            <p id="helpPenyelenggara" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                    @if (isset($customFields) && $customFields->isNotEmpty())
                        <div class="pt-2 border-t border-gray-200">
                            <x-dynamic-custom-fields :fields="$customFields" mode="create" />
                        </div>
                    @endif
                    @include('components.upload-bukti')
                    </form>
                </div>
                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="addRekognisi()"
                        data-tour="btn-simpan-rekognisi"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Tambah Rekognisi
                    </button>
                    <button data-modal-hide="tambahRekognisiModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
