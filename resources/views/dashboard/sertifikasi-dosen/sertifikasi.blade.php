<x-header></x-header>

<script>
    $(document).ready(function() {
        $('#search').on('input keyup', function() {
            searchDataSertifikasi();
        });

        $('#searchTahunSertifikasi').on('change', function() {
            searchDataSertifikasi();
        });

        $('.tab-status').on('click', function(e) {
            e.preventDefault();
            $('.tab-status').removeClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            $(this).addClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            searchDataSertifikasi();
        });
    });

    function searchDataSertifikasi() {
        let activeStatus  = $('.tab-status.font-semibold').data('status') || 'Semua';
        let selectedTahun = $('#searchTahunSertifikasi').val() || '';
        let keyword       = $('#search').val() || '';

        $.ajax({
            url: "{{ route('search.sertifikasi') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: keyword,
                status: activeStatus !== 'Semua' ? activeStatus : '',
                tahun: selectedTahun,
            },
            success: function(data) {
                let tbody = $("#tabelSertifikasi");
                tbody.empty();

                if (data.length > 0) {
                    for (let i = 0; i < data.length; i++) {
                        let statusColor = '';
                        switch (data[i].status) {
                            case 'Draft':     statusColor = '#457B9D'; break;
                            case 'Diajukan':  statusColor = '#F4A261'; break;
                            case 'Ditolak':   statusColor = '#DC2626'; break;
                            case 'Disetujui': statusColor = '#006A71'; break;
                            default:          statusColor = '#000000';
                        }

                        let item = data[i];
                        let $row = $('<tr class="bg-white border-b hover:bg-gray-50 transition"></tr>');
                        let addCell = function(value, extraClass) {
                            return $('<td></td>').addClass('px-4 py-3 ' + (extraClass || '')).text(value || '-').appendTo($row);
                        };
                        $('<td></td>').addClass('px-4 py-3').text(i + 1).appendTo($row);
                        addCell(item.nama_dosen, 'font-medium text-gray-900');
                        addCell(item.jenis_sertifikasi);
                        addCell(item.no_registrasi_pendidik);
                        addCell(item.no_sk);
                        addCell(item.tingkat_rekognisi);
                        addCell(item.tahun_sertifikasi);
                        addCell(item.status).css('color', statusColor);

                        let $viewLink = $('<a class="relative group flex items-center justify-center w-10 h-10"></a>')
                            .attr('href', '/detail-sertifikasi/' + encodeURIComponent(item.id))
                            .append('<svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20"><path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" /></svg>')
                            .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Lihat'));

                        let $actionContainer = $('<div class="flex items-center justify-start gap-3"></div>').append($viewLink);
                        let isAdmin = {{ in_array(Auth::user()->role, ['admin', 'tendik'], true) ? 'true' : 'false' }};
                        let currentDosenId = {{ (int) (Auth::user()->dosen?->id ?? 0) }};
                        if (isAdmin || (currentDosenId > 0 && Number(item.dosen_id) === currentDosenId)) {
                            let $deleteBtn = $('<button type="button" class="relative group flex items-center justify-center w-10 h-10"></button>')
                                .append('<svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd" /></svg>')
                                .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Hapus'))
                                .on('click', function() {
                                    deleteDataSertifikasi(item.id);
                                });
                            $actionContainer.append($deleteBtn);
                        }

                        $row.append(
                            $('<td class="px-4 py-3"></td>').append($actionContainer)
                        );
                        tbody.append($row);
                    }
                } else {
                    tbody.append('<tr><td colspan="9" class="text-center py-6 text-gray-500">Tidak ada data ditemukan</td></tr>');
                }
            },
            error: function() {
                alert('Terjadi kesalahan saat memuat data.');
            }
        });
    }

    function addSertifikasi() {
        let id_dosen               = $('#id_dosen').val();
        let nama_dosen             = $('#nama_dosen').val();
        let jenis_sertifikasi      = $('#jenis_sertifikasi').val();
        let no_registrasi_pendidik = $('#no_registrasi_pendidik').val();
        let no_sk                  = $('#no_sk').val();
        let tingkat_rekognisi      = $('#tingkat_rekognisi').val();
        let tahun_sertifikasi      = $('#tahun_sertifikasi').val();

        @if (auth()->user() && in_array(auth()->user()->role, ['admin', 'tendik'], true))
            if (!id_dosen) {
                $('#helpIdDosen').text('Silahkan pilih dosen terlebih dahulu!').removeClass('is-hidden');
                $('#id_dosen').focus();
                return;
            } else {
                $('#helpIdDosen').text('').addClass('is-hidden');
            }
        @endif

        if (!jenis_sertifikasi) {
            $('#helpJenisSertifikasi').text('Silahkan masukkan jenis sertifikasi!').removeClass('is-hidden');
            $('#jenis_sertifikasi').focus();
            return;
        } else {
            $('#helpJenisSertifikasi').text('').addClass('is-hidden');
        }

        if (!no_registrasi_pendidik) {
            $('#helpNoRegistrasiPendidik').text('Silahkan masukkan no. registrasi pendidik!').removeClass('is-hidden');
            $('#no_registrasi_pendidik').focus();
            return;
        } else {
            $('#helpNoRegistrasiPendidik').text('').addClass('is-hidden');
        }

        if (!no_sk) {
            $('#helpNoSk').text('Silahkan masukkan no. SK!').removeClass('is-hidden');
            $('#no_sk').focus();
            return;
        } else {
            $('#helpNoSk').text('').addClass('is-hidden');
        }

        if (!tingkat_rekognisi) {
            $('#helpTingkatRekognisi').text('Silahkan pilih tingkat rekognisi!').removeClass('is-hidden');
            $('#tingkat_rekognisi').focus();
            return;
        } else {
            $('#helpTingkatRekognisi').text('').addClass('is-hidden');
        }

        if (!tahun_sertifikasi) {
            $('#helpTahunSertifikasi').text('Silahkan masukkan tahun sertifikasi!').removeClass('is-hidden');
            $('#tahun_sertifikasi').focus();
            return;
        } else {
            $('#helpTahunSertifikasi').text('').addClass('is-hidden');
        }

        let formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        @if (auth()->user() && in_array(auth()->user()->role, ['admin', 'tendik'], true))
            formData.append('id_dosen', id_dosen);
            formData.append('nama_dosen', nama_dosen);
        @endif
        formData.append('jenis_sertifikasi', jenis_sertifikasi);
        formData.append('no_registrasi_pendidik', no_registrasi_pendidik);
        formData.append('no_sk', no_sk);
        formData.append('tingkat_rekognisi', tingkat_rekognisi);
        formData.append('tahun_sertifikasi', tahun_sertifikasi);

        let inputBukti = document.getElementById('bukti_file');
        if (inputBukti && inputBukti.files && inputBukti.files[0]) {
            formData.append('bukti', inputBukti.files[0]);
        }
        if (window.appendDynamicCustomFieldsToFormData) {
            window.appendDynamicCustomFieldsToFormData(formData);
        }

        $.ajax({
            type: "POST",
            url: "{{ route('add.sertifikasi') }}",
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data sertifikasi berhasil ditambahkan!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                let msg = "Terjadi kesalahan saat menambahkan data.";
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.error) {
                    msg = xhr.responseJSON.error;
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({
                    title: "Gagal",
                    html: msg,
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function deleteDataSertifikasi(id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus data sertifikasi ini?').then(function(ok) {
            if (ok) {
                let cleanId = encodeURIComponent(id);
                $.ajax({
                    type: "GET",
                    url: `/delete-sertifikasi/${cleanId}`,
                    data: { _token: "{{ csrf_token() }}" },
                    success: function() {
                        Swal.fire({
                            title: "Berhasil",
                            text: "Data sertifikasi berhasil dihapus!",
                            icon: "success",
                            confirmButtonText: "Oke",
                        }).then(() => {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            title: "Gagal",
                            text: xhr.responseText || "Gagal menghapus data",
                            icon: "error",
                            confirmButtonText: "Oke",
                        });
                    }
                });
            }
        });
    }

    /* Animasi panah chevron tingkat rekognisi */
    document.addEventListener('DOMContentLoaded', function () {
        const sel = document.getElementById('tingkat_rekognisi');
        const arrow = document.getElementById('tingkat_rekognisi_chevron');
        if (!sel || !arrow) return;
        let open = false;
        const render = () => arrow.style.transform = open ? 'rotate(90deg)' : 'rotate(0deg)';
        sel.addEventListener('mousedown', () => { if (!sel.disabled) { open = !open; render(); } });
        sel.addEventListener('change', () => { open = false; render(); });
        sel.addEventListener('blur', () => { open = false; render(); });
        sel.addEventListener('keydown', e => {
            if (sel.disabled) return;
            if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(e.key)) { open = true; render(); }
            if (e.key === 'Escape') { open = false; render(); }
        });
    });
</script>

@include('components.konfirmasi-hapus')

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Sertifikasi" description="Kelola dan pantau data sertifikasi dosen secara terpadu" />

        <!-- Tombol Kembali ke Rekognisi Dosen -->
        <div class="mt-6">
            <a href="{{ route('rekognisi.dosen.hub') }}"
                class="inline-flex items-center gap-2 bg-[#48A6A7] hover:bg-[#006A71] text-white font-medium px-4 py-2 rounded-lg transition duration-300">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Rekognisi Dosen
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8 mt-4">
                <!-- Tombol Tambah Sertifikasi -->
                <button data-modal-target="tambahSertifikasiModal" data-modal-toggle="tambahSertifikasiModal"
                    type="button"
                    class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                            clip-rule="evenodd" />
                    </svg>
                    Sertifikasi
                </button>

                <!-- Pencarian & Ekspor Excel -->
                <div class="flex flex-row items-stretch sm:items-center gap-4 w-full md:w-auto">
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-64">
                        <input type="text" placeholder="Cari Sertifikasi" id="search"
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
                    <a href="{{ route('download.sertifikasi') }}"
                        class="flex items-center gap-2 bg-[#5F9AB8] text-white px-4 py-2 rounded-lg hover:bg-[#457B9D] transition duration-300 w-full sm:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                        </svg>
                        Excel
                    </a>
                </div>
            </div>

            <!-- Tab Status & Dropdown Tahun -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-12">
                <div class="text-sm font-medium text-center text-gray-700 border-b-2 border-[#457B9D]">
                    <ul class="flex flex-wrap -mb-px">
                        <li class="me-2">
                            <a href="#" data-status="Semua"
                                class="tab-status inline-block p-4 text-[#457B9D] border-b-2 border-[#457B9D] font-semibold rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                                Semua Status
                            </a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Draft"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                                Draft
                            </a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Diajukan"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                                Diajukan
                            </a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Ditolak"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                                Ditolak
                            </a>
                        </li>
                        <li class="me-2">
                            <a href="#" data-status="Disetujui"
                                class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-b-3 hover:border-[#457B9D]">
                                Disetujui
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Dropdown Tahun -->
                <div class="w-full max-w-xs">
                    <select id="searchTahunSertifikasi" name="searchTahunSertifikasi"
                        class="mt-1 block w-full px-4 py-2 rounded-md border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] sm:text-sm">
                        <option value="">Pilih Tahun Sertifikasi</option>
                        @foreach (\App\Support\YearOptions::fromItems($sertifikasi, 'tahun_sertifikasi') as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Tabel Data -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                        <tr>
                            <th scope="col" class="px-4 py-3">NO</th>
                            <th scope="col" class="px-4 py-3">NAMA LENGKAP</th>
                            <th scope="col" class="px-4 py-3">JENIS SERTIFIKASI</th>
                            <th scope="col" class="px-4 py-3">NO. REGISTRASI PENDIDIK</th>
                            <th scope="col" class="px-4 py-3">NO. SK</th>
                            <th scope="col" class="px-4 py-3">TINGKAT REKOGNISI</th>
                            <th scope="col" class="px-4 py-3">TAHUN SERTIFIKASI</th>
                            <th scope="col" class="px-4 py-3">STATUS</th>
                            <th scope="col" class="px-4 py-3">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="tabelSertifikasi">
                        @forelse ($sertifikasi as $index => $item)
                            @php
                                $statusColor = match ($item->status) {
                                    'Draft'     => '#457B9D',
                                    'Diajukan'  => '#F4A261',
                                    'Ditolak'   => '#DC2626',
                                    'Disetujui' => '#006A71',
                                    default     => '#000000',
                                };
                            @endphp
                            <tr class="bg-white border-b hover:bg-gray-50 transition">
                                <td class="px-4 py-3">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $item->nama_dosen }}</td>
                                <td class="px-4 py-3">{{ $item->jenis_sertifikasi }}</td>
                                <td class="px-4 py-3">{{ $item->no_registrasi_pendidik }}</td>
                                <td class="px-4 py-3">{{ $item->no_sk }}</td>
                                <td class="px-4 py-3">{{ $item->tingkat_rekognisi ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->tahun_sertifikasi }}</td>
                                <td class="px-4 py-3" style="color: {{ $statusColor }};">{{ $item->status }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-3">
                                        <!-- Button View -->
                                        <a href="{{ route('detail.sertifikasi', $item->id) }}" class="relative group flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                            </svg>
                                            <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                Lihat
                                            </span>
                                        </a>

                                        <!-- Button Delete -->
                                        @if (in_array(Auth::user()->role, ['admin', 'tendik'], true) || (int) $item->dosen_id === (int) Auth::user()->dosen?->id)
                                        <button type="button" onclick="deleteDataSertifikasi('{{ $item->id }}')" class="relative group flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition"
                                                fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd"
                                                    d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                            <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                Hapus
                                            </span>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-6 text-gray-500">Belum ada data sertifikasi</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-table-pagination tbody-id="tabelSertifikasi" :per-page="10" />
        </div>
    </main>

    <!-- Modal Tambah Data Sertifikasi -->
    <div id="tambahSertifikasiModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Tambah Sertifikasi
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="tambahSertifikasiModal">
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
                                <div class="md:col-span-2">
                                    <label for="id_dosen" class="block mb-2 text-sm font-medium text-gray-900">Pilih Dosen</label>
                                    <select name="id_dosen" id="id_dosen"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        required onchange="updateNamaDosenSertifikasi()">
                                        <option value="">-- Pilih Dosen --</option>
                                        @foreach ($dosen as $data)
                                            <option value="{{ $data->id }}" data-nama="{{ $data->nama_lengkap }}">
                                                {{ $data->nama_lengkap }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p id="helpIdDosen" class="help is-hidden text-xs mt-2 text-red-400"></p>
                                </div>
                                <input type="hidden" name="nama_dosen" id="nama_dosen" />
                            </div>

                            <script>
                                function updateNamaDosenSertifikasi() {
                                    const select = document.getElementById('id_dosen');
                                    const selectedOption = select.options[select.selectedIndex];
                                    const nama = selectedOption ? selectedOption.getAttribute('data-nama') : '';
                                    document.getElementById('nama_dosen').value = nama || '';
                                }
                            </script>
                        @endif

                        <!-- 1. Jenis Sertifikasi -->
                        <div>
                            <label for="jenis_sertifikasi" class="block mb-2 text-sm font-medium text-gray-900">Jenis Sertifikasi</label>
                            <input type="text" name="jenis_sertifikasi" id="jenis_sertifikasi"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan jenis sertifikasi" required />
                            <p id="helpJenisSertifikasi" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>

                        <!-- 2. No. Registrasi Pendidik -->
                        <div>
                            <label for="no_registrasi_pendidik" class="block mb-2 text-sm font-medium text-gray-900">No. Registrasi Pendidik</label>
                            <input type="text" name="no_registrasi_pendidik" id="no_registrasi_pendidik"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan no. registrasi pendidik" required />
                            <p id="helpNoRegistrasiPendidik" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>

                        <!-- 3. No. SK -->
                        <div>
                            <label for="no_sk" class="block mb-2 text-sm font-medium text-gray-900">No. SK</label>
                            <input type="text" name="no_sk" id="no_sk"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan no. SK" required />
                            <p id="helpNoSk" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>

                        <!-- 4. Tingkat Rekognisi -->
                        @php
                            $cfTingkat = $coreFields['tingkat_rekognisi'] ?? null;
                            $tingkatOptions = (is_array($cfTingkat?->options) && count($cfTingkat->options) > 0)
                                ? $cfTingkat->options
                                : ['Internasional', 'Nasional', 'Regional', 'Lokal'];
                        @endphp
                        <div>
                            <label for="tingkat_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">{{ $cfTingkat?->label ?? 'Tingkat Rekognisi' }}</label>
                            <div style="position:relative;">
                                <select name="tingkat_rekognisi" id="tingkat_rekognisi"
                                    style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                    class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer"
                                    required>
                                    <option value="" disabled selected>{{ $cfTingkat?->placeholder ?? 'Pilih Tingkat Rekognisi' }}</option>
                                    @foreach ($tingkatOptions as $optTingkat)
                                        <option value="{{ $optTingkat }}">{{ $optTingkat }}</option>
                                    @endforeach
                                </select>
                                <svg id="tingkat_rekognisi_chevron" style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                            <p id="helpTingkatRekognisi" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>

                        <!-- 5. Tahun Sertifikasi -->
                        <div>
                            <label for="tahun_sertifikasi" class="block mb-2 text-sm font-medium text-gray-900">Tahun Sertifikasi</label>
                            <input type="number" name="tahun_sertifikasi" id="tahun_sertifikasi"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan tahun sertifikasi" min="2000" max="2099" value="" required />
                            <p id="helpTahunSertifikasi" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>

                        <!-- 5. Area Dropzone Unggah Bukti Menggunakan Komponen Standar -->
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
                    <button type="button" onclick="addSertifikasi()"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Tambah Sertifikasi
                    </button>
                    <button data-modal-hide="tambahSertifikasiModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
