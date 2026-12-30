<x-header></x-header>
@include('components.upload-helper')
@include('components.filter-state-helper')

<script>
    const rekognisiLainnyaFilterConfig = {
        statusSelector: '.tab-status',
        keywordSelector: '#search',
        yearSelector: '#filterTahun',
        levelSelector: '#filterTingkat',
        onApply: cariRekognisiLainnya,
    };

    $(document).ready(function () {
        // Search by keyword (live search)
        $('#search').on('input keyup', function () {
            cariRekognisiLainnya();
        });

        // Filter by tahun & tingkat
        $('#filterTahun, #filterTingkat').on('change', function () {
            cariRekognisiLainnya();
        });

        // Reset filter
        $('#btnResetFilterRekognisiLainnya').on('click', function () {
            FilterStateHelper.reset(rekognisiLainnyaFilterConfig);
        });

        // Filter by status tab
        $('.tab-status').on('click', function (e) {
            e.preventDefault();
            $('.tab-status').removeClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            $(this).addClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            cariRekognisiLainnya();
        });

        FilterStateHelper.restoreAndApply(rekognisiLainnyaFilterConfig);
        FilterStateHelper.bindBFCache(rekognisiLainnyaFilterConfig);
    });

    function updateResetButtonRekognisiLainnya() {
        let activeStatus = $('.tab-status.font-semibold').data('status') || 'Semua';
        let hasFilter = ($('#search').val() || '').trim() !== ''
            || ($('#filterTahun').val() || '') !== ''
            || ($('#filterTingkat').val() || '') !== ''
            || activeStatus !== 'Semua';
        $('#btnResetFilterRekognisiLainnya').toggle(hasFilter);
    }

    /* ── AJAX Search ── */
    function cariRekognisiLainnya() {
        let activeStatus = $('.tab-status.font-semibold').data('status') || 'Semua';
        let selectedTahun = $('#filterTahun').val() || '';
        let selectedTingkat = $('#filterTingkat').val() || '';
        let keyword = $('#search').val() || '';

        updateResetButtonRekognisiLainnya();
        FilterStateHelper.syncUrl(rekognisiLainnyaFilterConfig);

        $.ajax({
            url: "{{ route('rekognisi-lainnya.search') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: keyword,
                status: activeStatus !== 'Semua' ? activeStatus : '',
                tahun: selectedTahun,
                tingkat: selectedTingkat,
            },
            success: function (data) {
                let tbody = $("#tabelRekognisiLainnya");
                tbody.empty();

                if (data.length > 0) {
                    for (let i = 0; i < data.length; i++) {
                        let statusColor = getStatusColor(data[i].status);
                        let item = data[i];
                        let $row = $('<tr class="bg-white border-b hover:bg-gray-50 transition"></tr>');
                        let addCell = function (value, extraClass) {
                            return $('<td></td>').addClass('px-6 py-4 ' + (extraClass || '')).text(value || '-').appendTo($row);
                        };
                        $('<td></td>').addClass('px-6 py-4').text(i + 1).appendTo($row);
                        addCell(item.nama_dosen, 'font-medium text-gray-900');
                        addCell(item.judul_rekognisi);
                        addCell(item.penyelenggara_rekognisi);
                        addCell(item.tingkat_rekognisi);
                        addCell(item.tahun_rekognisi);
                        addCell(item.status).css('color', statusColor);

                        let $viewLink = $('<a class="relative group flex items-center justify-center w-10 h-10"></a>')
                            .attr('href', '/rekognisi-lainnya/' + encodeURIComponent(item.id))
                            .append('<svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20"><path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z"/></svg>')
                            .append($('<span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Lihat'));

                        let isAdmin = {{ in_array(Auth::user()->role, ['admin', 'tendik'], true) ? 'true' : 'false' }};
                        let currentDosenId = {{ (int) (Auth::user()->dosen?->id ?? 0) }};
                        let canDelete = isAdmin || (currentDosenId > 0 && Number(item.dosen_id) === currentDosenId);
                        let $actionButtons = $('<div class="flex items-center justify-start gap-3"></div>').append($viewLink);

                        if (canDelete) {
                            let $deleteBtn = $('<button type="button" class="relative group flex items-center justify-center w-10 h-10"></button>')
                                .append('<svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd"/></svg>')
                                .append($('<span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Hapus'))
                                .on('click', function () {
                                    hapusRekognisiLainnya(item.id);
                                });
                            $actionButtons.append($deleteBtn);
                        }

                        $row.append(
                            $('<td class="px-6 py-4"></td>').append($actionButtons)
                        );
                        tbody.append($row);
                    }
                } else {
                    tbody.append('<tr><td colspan="8" class="text-center py-6 text-gray-500">Tidak ada data ditemukan</td></tr>');
                }
            },
            error: function () { alert('Terjadi kesalahan saat memuat data.'); }
        });
    }

    function getStatusColor(status) {
        const map = { Draft: '#457B9D', Diajukan: '#F4A261', Ditolak: '#DC2626', Disetujui: '#006A71' };
        return map[status] || '#000000';
    }

    /* ── Tambah Data ── */
    function tambahRekognisiLainnya() {
        let formData = new FormData();

        @php $authUser = auth()->user(); @endphp
        @if ($authUser && in_array($authUser->role, ['admin', 'tendik'], true))
            let dosenId = document.getElementById('dosen_id').value;
            let namaDosen = document.getElementById('nama_dosen').value;
            if (!dosenId) {
                Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Silakan pilih dosen terlebih dahulu.' });
                return;
            }
            formData.append('dosen_id', dosenId);
            formData.append('nama_dosen', namaDosen);
        @endif

        let judul = document.getElementById('judul_rekognisi').value;
        let tahun = document.getElementById('tahun_rekognisi').value;
        let tingkat = document.getElementById('tingkat_rekognisi').value;
        let penyelenggara = document.getElementById('penyelenggara_rekognisi').value;
        let fileInput = document.getElementById('bukti_rekognisi');

        if (!judul) {
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Judul rekognisi wajib diisi.' });
            return;
        }
        if (!tahun) {
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Tahun rekognisi wajib diisi.' });
            return;
        }
        if (!tingkat) {
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Tingkat rekognisi wajib dipilih.' });
            return;
        }

        formData.append('judul_rekognisi', judul);
        formData.append('tahun_rekognisi', tahun);
        formData.append('tingkat_rekognisi', tingkat);
        formData.append('penyelenggara_rekognisi', penyelenggara);
        formData.append('_token', '{{ csrf_token() }}');

        if (fileInput && fileInput.files.length > 0) {
            const galatBerkas = validasiBerkasBukti(fileInput.files[0]);
            if (galatBerkas) {
                Swal.fire({ icon: 'error', title: galatBerkas.title, text: galatBerkas.text, confirmButtonText: 'Oke' });
                return;
            }
            formData.append('bukti_rekognisi', fileInput.files[0]);
        }
        if (window.appendDynamicCustomFieldsToFormData) {
            window.appendDynamicCustomFieldsToFormData(formData);
        }

        $.ajax({
            url: "{{ route('rekognisi-lainnya.store') }}",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                Swal.fire({ title: 'Berhasil!', text: 'Data rekognisi lainnya berhasil ditambahkan!', icon: 'success', confirmButtonText: 'Oke' })
                    .then(() => { window.location.reload(); });
            },
            error: function (xhr) {
                tampilkanGagalUnggah(xhr, tambahRekognisiLainnya);
            }
        });
    }

    /* ── Hapus Data ── */
    function hapusRekognisiLainnya(id) {
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: 'Apakah Anda yakin ingin menghapus data ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#6B7280',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                let cleanId = encodeURIComponent(id);
                $.ajax({
                    type: "DELETE",
                    url: `/rekognisi-lainnya/${cleanId}/hapus`,
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    data: { _token: "{{ csrf_token() }}" },
                    success: function () {
                        Swal.fire({ title: 'Berhasil', text: 'Data berhasil dihapus!', icon: 'success', confirmButtonText: 'Oke' })
                            .then(() => { cariRekognisiLainnya(); });
                    },
                    error: function (xhr) {
                        Swal.fire({ title: 'Gagal', text: xhr.responseText, icon: 'error', confirmButtonText: 'Oke' });
                    }
                });
            }
        });
    }

    /* ── Populate nama dosen saat dropdown dipilih (admin) ── */
    function updateNamaDosenLainnya() {
        const select = document.getElementById('dosen_id');
        const opt = select.options[select.selectedIndex];
        document.getElementById('nama_dosen').value = opt.getAttribute('data-nama') || '';
    }

    /* Dropzone bukti rekognisi dengan animasi progress bar garis hijau */
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('bukti_rekognisi');
        const zone = document.getElementById('bukti_dropzone');
        const defaultBox = document.getElementById('dropzone-default');
        const progressBox = document.getElementById('dropzone-progress');
        const successBox = document.getElementById('dropzone-success');
        const barFill = document.getElementById('progress-bar-fill');
        const percentText = document.getElementById('progress-percent');
        const filenameTxt = document.getElementById('progress-filename');
        const successName = document.getElementById('success-filename');
        const successSize = document.getElementById('success-filesize');

        if (!input || !zone) return;

        let timer = null;

        function resetDropzone() {
            if (timer) clearInterval(timer);
            input.value = '';
            if (defaultBox) defaultBox.style.display = 'flex';
            if (progressBox) progressBox.style.display = 'none';
            if (successBox) successBox.style.display = 'none';
            if (barFill) barFill.style.width = '0%';
        }

        const form = zone.closest('form');
        if (form) {
            form.addEventListener('reset', resetDropzone);
        }

        function mulaiAnimasiUpload(file) {
            if (timer) clearInterval(timer);

            defaultBox.style.display = 'none';
            successBox.style.display = 'none';
            progressBox.style.display = 'flex';

            filenameTxt.textContent = file.name;
            barFill.style.width = '0%';
            percentText.textContent = '0%';

            let progress = 0;
            timer = setInterval(function () {
                const step = Math.floor(Math.random() * 6) + 4; // 4% - 9%
                progress += step;

                if (progress >= 100) {
                    progress = 100;
                    clearInterval(timer);
                    barFill.style.width = '100%';
                    percentText.textContent = '100%';

                    setTimeout(function () {
                        progressBox.style.display = 'none';
                        successBox.style.display = 'flex';

                        successName.textContent = file.name;
                        const kb = (file.size / 1024).toFixed(1);
                        successSize.textContent = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : kb + ' KB';
                    }, 250);
                } else {
                    barFill.style.width = progress + '%';
                    percentText.textContent = progress + '%';
                }
            }, 40);
        }

        function validasiDanTampilkan(file) {
            if (!file) return false;
            if (window.validasiBerkasBukti) {
                const galat = validasiBerkasBukti(file);
                if (galat) {
                    resetDropzone();
                    Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                    return false;
                }
            }
            mulaiAnimasiUpload(file);
            return true;
        }

        input.addEventListener('change', function () {
            if (input.files && input.files[0]) {
                validasiDanTampilkan(input.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => {
            e.preventDefault();
            zone.style.borderColor = '#10B981';
        }));
        ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => {
            e.preventDefault();
            zone.style.borderColor = '';
        }));
        zone.addEventListener('drop', e => {
            e.preventDefault();
            const file = (e.dataTransfer && e.dataTransfer.files) ? e.dataTransfer.files[0] : null;
            if (!file) return;
            if (!validasiDanTampilkan(file)) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
        });
    });
    /* Animasi panah dropdown (> saat tertutup, v saat dibuka) */
    document.addEventListener('DOMContentLoaded', function () {
        [['tingkat_rekognisi', 'tingkat_chevron'], ['dosen_id', 'dosen_chevron']].forEach(function (pair) {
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
    });</script>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <style>
        @media (min-width: 768px) {
            .rekognisi-lainnya-main.has-cs-dock {
                padding-right: 104px !important;
                padding-bottom: 104px !important;
            }
        }
        @media (max-width: 767.98px) {
            .rekognisi-lainnya-main.has-cs-dock {
                padding-bottom: 112px !important;
            }
        }
    </style>

    @php
        $hasFloatingCsDock = Auth::check() && \App\Services\FeedbackReportService::canSubmit(Auth::user());
    @endphp

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="rekognisi-lainnya-main {{ $hasFloatingCsDock ? 'has-cs-dock' : '' }} transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Rekognisi Lainnya"
            description="Pusat rekapitulasi dan pengelolaan seluruh data rekognisi lainnya secara terpadu" />

        {{-- Card Tabel --}}
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">

            {{-- Action Bar --}}
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8 mt-4">

                {{-- Tombol Tambah --}}
                <button type="button" data-modal-target="tambahRekognisiLainnyaModal"
                    data-modal-toggle="tambahRekognisiLainnyaModal"
                    class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto shadow-sm">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                            clip-rule="evenodd" />
                    </svg>
                    Rekognisi Lainnya
                </button>

                {{-- Search + Excel --}}
                <div class="flex flex-row items-stretch sm:items-center gap-4 w-full md:w-auto">
                    <div class="relative w-full sm:w-64">
                        <input type="text" id="search" placeholder="Cari Rekognisi Lainnya…" autocomplete="off"
                            class="w-full border border-gray-400 rounded-lg px-4 py-2 pr-10 focus:outline-none focus:ring-2 focus:ring-[#48A6A7]" />
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg class="w-5 h-5 text-[#006A71]" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>

                    <a href="{{ route('rekognisi-lainnya.export') }}"
                        class="flex items-center gap-2 bg-[#5F9AB8] text-white px-4 py-2 rounded-lg hover:bg-[#457B9D] transition duration-300 w-full sm:w-auto">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 13V4M7 14H5a1 1 0 00-1 1v4a1 1 0 001 1h14a1 1 0 001-1v-4a1 1 0 00-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                        </svg>
                        Excel
                    </a>
                </div>
            </div>

            {{-- Filter Status & Tahun --}}
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-10">

                <div class="text-sm font-medium text-center text-gray-700 border-b-2 border-[#457B9D]">
                    <ul class="flex flex-wrap -mb-px">
                        @foreach (['Semua' => 'Semua Status', 'Draft' => 'Draft', 'Diajukan' => 'Diajukan', 'Ditolak' => 'Ditolak', 'Disetujui' => 'Disetujui'] as $val => $label)
                            <li class="me-2">
                                <a href="#" data-status="{{ $val }}"
                                    class="tab-status inline-block p-4 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-[#457B9D]
                                                  {{ $val === 'Semua' ? 'text-[#457B9D] border-[#457B9D] font-semibold' : '' }}">
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                    <select id="filterTingkat" autocomplete="off"
                        style="min-width: 165px;"
                        class="mt-1 block px-3 py-2 rounded-md border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] sm:text-sm bg-white">
                        <option value="">Semua Level</option>
                        <option value="Lokal">Lokal</option>
                        <option value="Regional">Regional</option>
                        <option value="Nasional">Nasional</option>
                        <option value="Internasional">Internasional</option>
                    </select>

                    <select id="filterTahun" autocomplete="off"
                        style="min-width: 165px;"
                        class="mt-1 block px-3 py-2 rounded-md border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] sm:text-sm bg-white">
                        <option value="">Semua Tahun</option>
                        @foreach (\App\Support\YearOptions::fromItems($rekognisiLainnya, 'tahun_rekognisi') as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>

                    <button type="button" id="btnResetFilterRekognisiLainnya" style="display: none; padding: 8px 14px; font-size: 13px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer;"
                        class="mt-1 hover:bg-red-100 transition">
                        Reset Filter
                    </button>
                </div>
            </div>

            {{-- Tabel --}}
            <div class="overflow-x-auto">
                <table class="w-full table-auto text-sm text-left text-gray-700 mb-8">
                    <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">Nama Lengkap</th>
                            <th class="px-6 py-4">Judul Rekognisi</th>
                            <th class="px-6 py-4">Penyelenggara</th>
                            <th class="px-6 py-4">Tingkat</th>
                            <th class="px-6 py-4">Tahun</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tabelRekognisiLainnya">
                        @forelse ($rekognisiLainnya as $data)
                            <tr class="bg-white border-b hover:bg-gray-50 transition">
                                <td class="px-6 py-4">{{ $loop->iteration }}</td>
                                <td class="px-6 py-4 font-medium text-gray-900">{{ $data->nama_dosen ?? '-' }}</td>
                                <td class="px-6 py-4">{{ $data->judul_rekognisi ?? '-' }}</td>
                                <td class="px-6 py-4">{{ $data->penyelenggara_rekognisi ?? '-' }}</td>
                                <td class="px-6 py-4">{{ $data->tingkat_rekognisi ?? '-' }}</td>
                                <td class="px-6 py-4">{{ $data->tahun_rekognisi ?? '-' }}</td>
                                @php
                                    $statusColor = match ($data->status) {
                                        'Draft' => '#457B9D',
                                        'Diajukan' => '#F4A261',
                                        'Ditolak' => '#DC2626',
                                        'Disetujui' => '#006A71',
                                        default => '#000000',
                                    };
                                @endphp
                                <td class="px-6 py-4" style="color: {{ $statusColor }};">
                                    {{ $data->status ?? '-' }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-start gap-3">
                                        {{-- Lihat --}}
                                        <a href="{{ route('rekognisi-lainnya.show', $data->id) }}"
                                            class="relative group flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                fill="currentColor" viewBox="0 0 20 20">
                                                <path
                                                    d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" />
                                            </svg>
                                            <span
                                                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">Lihat</span>
                                        </a>

                                        {{-- Hapus --}}
                                        @if (in_array(Auth::user()->role, ['admin', 'tendik'], true) || (int) $data->dosen_id === (int) Auth::user()->dosen?->id)
                                            <button type="button" onclick="hapusRekognisiLainnya('{{ $data->id }}')"
                                                class="relative group flex items-center justify-center w-10 h-10">
                                                <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd"
                                                        d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                                <span
                                                    class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">Hapus</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-6 text-gray-500">
                                    Belum ada data Rekognisi Lainnya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-table-pagination tbody-id="tabelRekognisiLainnya" :per-page="10" />

        </div>{{-- /card --}}

    </main>

    {{-- ════════════ MODAL TAMBAH REKOGNISI LAINNYA ════════════ --}}
    <div id="tambahRekognisiLainnyaModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <div class="relative bg-white rounded-lg shadow-lg">

                {{-- Header --}}
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">Tambah Rekognisi Lainnya</h3>
                    <button type="button" data-modal-hide="tambahRekognisiLainnyaModal"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                        <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Tutup</span>
                    </button>
                </div>

                {{-- Body --}}
                <div class="p-4 md:p-5 max-h-[70vh] overflow-y-auto">
                    <form class="space-y-4" action="#">

                        @php $authUser = auth()->user(); @endphp

                        {{-- Pilih Dosen (admin) --}}
                        @if ($authUser && in_array($authUser->role, ['admin', 'tendik'], true))
                            <div>
                                <label for="dosen_id" class="block mb-2 text-sm font-medium text-gray-900">
                                    Pilih Dosen
                                </label>
                                <div style="position:relative;">
                                    <select id="dosen_id" name="dosen_id"
                                        style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer"
                                        required onchange="updateNamaDosenLainnya()">
                                        <option value="">-- Pilih Dosen --</option>
                                        @foreach ($dosen as $d)
                                            <option value="{{ $d->id }}" data-nama="{{ $d->nama_lengkap }}">
                                                {{ $d->nama_lengkap }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <svg id="dosen_chevron"
                                        style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;"
                                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </div>
                            </div>
                            <input type="hidden" id="nama_dosen" name="nama_dosen" />
                        @endif

                        {{-- Judul Rekognisi --}}
                        <div>
                            <label for="judul_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">
                                Judul Rekognisi
                            </label>
                            <textarea id="judul_rekognisi" name="judul_rekognisi" rows="3"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 resize-none"
                                placeholder="Masukkan judul rekognisi" required></textarea>
                        </div>

                        {{-- Tahun Rekognisi --}}
                        <div>
                            <label for="tahun_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">
                                Tahun Rekognisi
                            </label>
                            <input type="number" id="tahun_rekognisi" name="tahun_rekognisi"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan Tahun Rekognisi" min="2000" max="2099" required />
                        </div>

                        {{-- Tingkat Rekognisi (Dropdown) --}}
                        <div>
                            <label for="tingkat_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">
                                Tingkat Rekognisi
                            </label>
                            <div style="position:relative;">
                                <select id="tingkat_rekognisi" name="tingkat_rekognisi"
                                    style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                    class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer"
                                    required>
                                    <option value="" disabled selected>Pilih Tingkat Rekognisi</option>
                                    <option value="Internasional">Internasional</option>
                                    <option value="Nasional">Nasional</option>
                                    <option value="Regional">Regional</option>
                                    <option value="Lokal">Lokal</option>
                                </select>
                                <svg id="tingkat_chevron"
                                    style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;"
                                    fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>

                        {{-- Penyelenggara Rekognisi --}}
                        <div>
                            <label for="penyelenggara_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">
                                Penyelenggara Rekognisi
                            </label>
                            <input type="text" id="penyelenggara_rekognisi" name="penyelenggara_rekognisi"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan nama penyelenggara" />
                        </div>

                        {{-- Bukti Rekognisi --}}
                        <div>
                            <label class="block mb-2 text-sm font-medium text-gray-900">
                                Bukti Rekognisi
                                <span class="text-gray-400 font-normal">(Opsional – PDF, JPG, PNG, maks. 5 MB)</span>
                            </label>

                            <label for="bukti_rekognisi" id="bukti_dropzone"
                                class="relative flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition-all px-4 overflow-hidden"
                                style="height: 128px; min-height: 128px;">
                                {{-- State 1: Tampilan Default --}}
                                <div id="dropzone-default"
                                    class="flex flex-col items-center justify-center text-center">
                                    <svg id="upload-icon" class="w-10 h-10 mb-1 text-gray-400" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                        </path>
                                    </svg>
                                    <p id="dropzone-text" class="text-sm text-gray-500 font-medium">Drag File Kesini/Tap
                                        Disini</p>
                                </div>

                                {{-- State 2: Saat Progress Mengunggah (Garis Hijau Mengisi Sedikit demi Sedikit) --}}
                                <div id="dropzone-progress"
                                    class="flex flex-col items-center justify-center w-full max-w-xs px-2 text-center"
                                    style="display: none;">
                                    <div class="flex items-center justify-between w-full mb-1.5 px-0.5">
                                        <span id="progress-filename"
                                            class="text-xs font-semibold text-gray-700 truncate"
                                            style="max-width: 190px;">nama_file.pdf</span>
                                        <span id="progress-percent" class="text-xs font-bold text-emerald-600"
                                            style="color: #10B981;">0%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full overflow-hidden"
                                        style="height: 10px; background-color: #E5E7EB; border-radius: 9999px;">
                                        <div id="progress-bar-fill"
                                            style="width: 0%; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #34D399, #10B981, #059669); transition: width 0.1s ease-out;">
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-gray-500 mt-2 flex items-center justify-center gap-1.5 font-medium"
                                        style="font-size: 11px; margin-top: 8px;">
                                        <svg class="animate-spin"
                                            style="width: 14px; height: 14px; color: #10B981; display: inline-block;"
                                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z">
                                            </path>
                                        </svg>
                                        <span>Mengunggah file...</span>
                                    </p>
                                </div>

                                {{-- State 3: Selesai Terunggah (100%) --}}
                                <div id="dropzone-success"
                                    class="flex flex-col items-center justify-center w-full max-w-sm px-2 text-center"
                                    style="display: none;">
                                    <div class="rounded-full flex items-center justify-center mb-1"
                                        style="width: 32px; height: 32px; background-color: #D1FAE5; color: #059669;">
                                        <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor"
                                            stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                    <p class="text-xs font-semibold text-emerald-700 truncate px-2"
                                        id="success-filename" style="color: #047857; max-width: 260px;">file.pdf</p>
                                    <div class="flex items-center justify-center gap-2"
                                        style="font-size: 11px; margin-top: 2px;">
                                        <span id="success-filesize" class="text-gray-500">0 KB</span>
                                        <span class="text-gray-300">•</span>
                                        <span class="font-semibold" style="color: #059669;">File berhasil
                                            diunggah</span>
                                    </div>
                                    <span class="hover:underline"
                                        style="font-size: 10px; color: #48A6A7; margin-top: 4px;">Klik untuk ganti
                                        file</span>
                                </div>

                                <input type="file" id="bukti_rekognisi" name="bukti_rekognisi" class="hidden"
                                    accept=".pdf,.jpg,.jpeg,.png" />
                            </label>
                        </div>

                        @if (isset($customFields) && $customFields->isNotEmpty())
                            <div class="pt-2 border-t border-gray-200">
                                <x-dynamic-custom-fields :fields="$customFields" mode="create" />
                            </div>
                        @endif

                    </form>
                </div>

                {{-- Footer --}}
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="tambahRekognisiLainnya()"
                        class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Simpan Data
                    </button>
                    <button type="button" data-modal-hide="tambahRekognisiLainnyaModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>

            </div>
        </div>
    </div>

</body>

</html>