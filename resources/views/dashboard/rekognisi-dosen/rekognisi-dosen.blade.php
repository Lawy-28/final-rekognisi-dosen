<x-header></x-header>
@include('components.filter-state-helper')

<script>
    const rekognisiHubFilterConfig = {
        statusSelector: '.tab-status',
        keywordSelector: '#search',
        yearSelector: '#searchTahunRekognisi',
        levelSelector: '#filterLevelRekognisiHub',
        jenisSelector: '#filterJenisRekognisiHub',
        onApply: searchDataRekognisiDosen,
    };

    $(document).ready(function() {
        // Search by keyword (live search di setiap huruf)
        $('#search').on('input keyup', function() {
            searchDataRekognisiDosen();
        });

        // Filter by tahun, jenis, dan level
        $('#searchTahunRekognisi, #filterJenisRekognisiHub, #filterLevelRekognisiHub').on('change', function() {
            searchDataRekognisiDosen();
        });

        // Reset semua filter (H-01 AC 3)
        $('#btnResetFilterRekognisiHub').on('click', function() {
            FilterStateHelper.reset(rekognisiHubFilterConfig);
        });

        // Filter by status tab
        $('.tab-status').on('click', function(e) {
            e.preventDefault();
            $('.tab-status').removeClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            $(this).addClass('text-[#457B9D] border-b-2 border-[#457B9D] font-semibold');
            searchDataRekognisiDosen();
        });

        FilterStateHelper.restoreAndApply(rekognisiHubFilterConfig);
        FilterStateHelper.bindBFCache(rekognisiHubFilterConfig);

        // Dropdown "+ Rekognisi Dosen" (animasi buka/tutup + panah berputar + pencarian jenis)
        function filterJenisRekognisi(keyword) {
            const q = String(keyword || '').trim().toLowerCase();
            let visibleCount = 0;

            $('#dropdownJenisList .jenis-item').each(function() {
                const text = $(this).text().toLowerCase();
                const match = q === '' || text.includes(q);
                this.style.display = match ? 'flex' : 'none';
                if (match) visibleCount++;
            });

            const emptyEl = document.getElementById('dropdownJenisEmpty');
            if (emptyEl) {
                emptyEl.style.display = visibleCount === 0 ? 'block' : 'none';
            }

            const clearBtn = document.getElementById('clearSearchJenisBtn');
            if (clearBtn) {
                clearBtn.style.display = q.length > 0 ? 'flex' : 'none';
            }
        }

        function setDropdown(open) {
            const menu = document.getElementById('dropdownMenu');
            const arrow = document.getElementById('dropdownArrow');
            const searchInput = document.getElementById('searchJenisRekognisi');
            $(menu).data('open', open);
            menu.style.opacity = open ? '1' : '0';
            menu.style.transform = open ? 'translateY(0) scale(1)' : 'translateY(-8px) scale(0.95)';
            menu.style.visibility = open ? 'visible' : 'hidden';
            menu.style.pointerEvents = open ? 'auto' : 'none';
            arrow.style.transform = open ? 'rotate(90deg)' : 'rotate(0deg)';

            if (open && searchInput) {
                setTimeout(() => searchInput.focus(), 120);
            } else if (!open && searchInput) {
                searchInput.value = '';
                filterJenisRekognisi('');
                const listEl = document.getElementById('dropdownJenisList');
                if (listEl) listEl.scrollTop = 0;
            }
        }
        $('#dropdownBtn').on('click', function(e) {
            e.stopPropagation();
            setDropdown(!$('#dropdownMenu').data('open'));
        });
        $(document).on('click', function() {
            setDropdown(false);
        });
        $('#dropdownMenu').on('click', function(e) {
            e.stopPropagation();
        });
        $('#searchJenisRekognisi').on('input keyup', function() {
            filterJenisRekognisi($(this).val());
        });
        $('#clearSearchJenisBtn').on('click', function() {
            $('#searchJenisRekognisi').val('').focus();
            filterJenisRekognisi('');
        });
    });

    function syncLevelFilterAvailabilityHub() {
        const $jenisSel = $('#filterJenisRekognisiHub');
        const $levelSel = $('#filterLevelRekognisiHub');
        if (!$jenisSel.length || !$levelSel.length) return;

        const selectedOpt = $jenisSel.find('option:selected');
        const hasLevelAttr = selectedOpt.attr('data-has-level');
        const levelDisabled = hasLevelAttr === '0';

        if (levelDisabled) {
            $levelSel.val('');
            $levelSel.prop('disabled', true)
                .css({ opacity: '0.55', cursor: 'not-allowed', backgroundColor: '#f1f5f9' })
                .attr('title', 'Jenis rekognisi ini tidak memiliki tingkatan level');
        } else {
            $levelSel.prop('disabled', false)
                .css({ opacity: '1', cursor: 'pointer', backgroundColor: '#ffffff' })
                .attr('title', 'Filter berdasarkan level / tingkatan');
        }
    }

    function updateResetButtonRekognisiHub() {
        let activeStatus = $('.tab-status.font-semibold').data('status') || 'Semua';
        let hasFilter = ($('#search').val() || '').trim() !== ''
            || ($('#searchTahunRekognisi').val() || '') !== ''
            || ($('#filterJenisRekognisiHub').val() || '') !== ''
            || ($('#filterLevelRekognisiHub').val() || '') !== ''
            || activeStatus !== 'Semua';
        $('#btnResetFilterRekognisiHub').toggle(hasFilter);
    }

    function searchDataRekognisiDosen() {
        syncLevelFilterAvailabilityHub();
        let activeStatus = $('.tab-status.font-semibold').data('status') || 'Semua';
        let selectedTahun = $('#searchTahunRekognisi').val() || '';
        let selectedJenis = $('#filterJenisRekognisiHub').val() || '';
        let selectedLevel = $('#filterLevelRekognisiHub').val() || '';
        let keyword = $('#search').val() || '';

        updateResetButtonRekognisiHub();
        FilterStateHelper.syncUrl(rekognisiHubFilterConfig);

        $.ajax({
            url: "{{ route('search.rekognisi.hub') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: keyword,
                status: activeStatus !== 'Semua' ? activeStatus : '',
                tahun: selectedTahun,
                jenis: selectedJenis,
                tingkat: selectedLevel,
            },
            success: function(data) {
                let tbody = $("#tabelRekognisiDosen");
                tbody.empty();

                if (data.length > 0) {
                    const isAdminOrTendik = {{ in_array(Auth::user()->role, ['admin', 'tendik'], true) ? 'true' : 'false' }};
                    const currentDosenId = {{ (int) (Auth::user()->dosen?->id ?? 0) }};

                    for (let i = 0; i < data.length; i++) {
                        const item = data[i];
                        let statusColor = '#000000';
                        switch (item.status) {
                            case 'Draft':      statusColor = '#457B9D'; break;
                            case 'Diajukan':   statusColor = '#F4A261'; break;
                            case 'Ditolak':    statusColor = '#DC2626'; break;
                            case 'Disetujui':  statusColor = '#006A71'; break;
                        }

                        const jenisRekognisi = item.kategori || item.bentuk_rekognisi || '-';
                        const tahun = (item.tahun !== null && item.tahun !== undefined && item.tahun !== '') ? String(item.tahun) : '-';
                        const detailUrl = item.detail_url || ('/detail-rekognisi/' + encodeURIComponent(item.id));
                        const canDelete = typeof item.can_delete === 'boolean'
                            ? item.can_delete
                            : (isAdminOrTendik || (currentDosenId > 0 && Number(item.dosen_id) === currentDosenId));

                        // Render aman melalui DOM API / .text() / .attr() untuk mencegah Stored XSS
                        const $row = $('<tr class="bg-white border-b"></tr>');
                        $('<td></td>').addClass('px-4 py-3').text(String(i + 1)).appendTo($row);
                        $('<td></td>').addClass('px-4 py-3 font-medium text-gray-900').text(item.nama_dosen || '-').appendTo($row);
                        $('<td></td>').addClass('px-4 py-3').text(jenisRekognisi).appendTo($row);
                        $('<td></td>').addClass('px-4 py-3').text(item.tingkat || '-').appendTo($row);
                        $('<td></td>').addClass('px-4 py-3').text(tahun).appendTo($row);
                        $('<td></td>').addClass('px-4 py-3').css('color', statusColor).text(item.status || '-').appendTo($row);

                        const $actions = $('<div class="flex items-center justify-start gap-3"></div>');
                        const $viewLink = $('<a class="relative group flex items-center justify-center w-10 h-10"></a>')
                            .attr('href', detailUrl)
                            .append('<svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20"><path d="M10 3C5 3 1 8 1 8s4 5 9 5 9-5 9-5-4-5-9-5zm0 8a3 3 0 110-6 3 3 0 010 6z" /></svg>')
                            .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Lihat'));
                        $actions.append($viewLink);

                        if (canDelete) {
                            const deleteUrl = item.delete_url || ('/delete-rekognisi/' + encodeURIComponent(item.id));
                            const deleteMethod = item.delete_method || (item.delete_url ? 'GET' : 'DELETE');
                            const $deleteBtn = $('<button class="relative group flex items-center justify-center w-10 h-10" type="button"></button>')
                                .append('<svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd" /></svg>')
                                .append($('<span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200"></span>').text('Hapus'))
                                .on('click', function() {
                                    deleteDataRekognisiHub(deleteUrl, deleteMethod);
                                });
                            $actions.append($deleteBtn);
                        }

                        $('<td></td>').addClass('px-4 py-3').append($actions).appendTo($row);
                        tbody.append($row);
                    }
                } else {
                    tbody.append('<tr class="bg-white border-b"><td colspan="7" class="text-center py-6 text-gray-500">Data rekognisi tidak ditemukan.</td></tr>');
                }
            },
            error: function() {
                alert('Terjadi kesalahan saat memuat data.');
            }
        });
    }

    function deleteDataRekognisiHub(url, method = 'GET') {
        const httpMethod = String(method || 'GET').toUpperCase();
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
                const ajaxConfig = {
                    type: httpMethod,
                    url: url,
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'Accept': 'application/json',
                    },
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        const msg = (response && typeof response === 'object' && response.message)
                            ? response.message
                            : "Data rekognisi berhasil dihapus!";
                        Swal.fire({
                            title: "Berhasil",
                            text: msg,
                            icon: "success",
                            confirmButtonText: "Oke",
                        }).then(() => { searchDataRekognisiDosen(); });
                    },
                    error: function(xhr) {
                        const errMsg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : (xhr.responseText || "Gagal menghapus data");
                        Swal.fire({
                            title: "Gagal",
                            text: errMsg,
                            icon: "error",
                            confirmButtonText: "Oke",
                        });
                    }
                };
                $.ajax(ajaxConfig);
            }
        });
    }

    function deleteDataRekognisi(id) {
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
                $.ajax({
                    type: "DELETE",
                    url: `/delete-rekognisi/${id}`,
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'Accept': 'application/json',
                    },
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        Swal.fire({
                            title: "Berhasil",
                            text: "Data rekognisi berhasil dihapus!",
                            icon: "success",
                            confirmButtonText: "Oke",
                        }).then(() => { searchDataRekognisiDosen(); });
                    },
                    error: function(xhr) {
                        const errMsg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) || "Gagal menghapus data.";
                        Swal.fire({
                            title: "Gagal",
                            text: errMsg,
                            icon: "error",
                            confirmButtonText: "Oke",
                        });
                    }
                });
            }
        });
    }
</script>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <style>
        @media (min-width: 768px) {
            .rekognisi-hub-main.has-cs-dock {
                padding-right: 104px !important;
                padding-bottom: 104px !important;
            }
        }
        @media (max-width: 767.98px) {
            .rekognisi-hub-main.has-cs-dock {
                padding-bottom: 112px !important;
            }
        }
    </style>

    @php
        $hasFloatingCsDock = Auth::check() && \App\Services\FeedbackReportService::canSubmit(Auth::user());
    @endphp

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="rekognisi-hub-main {{ $hasFloatingCsDock ? 'has-cs-dock' : '' }} transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Rekognisi Dosen" description="Pusat rekapitulasi dan pengelolaan seluruh data rekognisi dosen secara terpadu" />

        <!-- Tabel Data Rekognisi -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8 mt-4">

                <!-- Tombol + Rekognisi Dosen dengan Dropdown -->
                <div class="relative" id="dropdownWrapper">
                    <button id="dropdownBtn" type="button"
                        class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                                clip-rule="evenodd" />
                        </svg>
                        Rekognisi Dosen
                        <svg id="dropdownArrow" class="w-4 h-4 ml-1" style="transition:transform 0.3s ease-in-out;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <style>
        #dropdownMenu .jenis-item { transition: background-color 0.2s ease, padding-left 0.2s ease; border-bottom: 1px solid #f3f4f6; }
        #dropdownMenu .jenis-item:last-of-type { border-bottom: none; }
        #dropdownMenu .jenis-item:hover { background-color: #E0F4F5; padding-left: 1.25rem; }
        #dropdownMenu .jenis-item > div:first-child { transition: background-color 0.2s ease, transform 0.2s ease; }
        #dropdownMenu .jenis-item:hover > div:first-child { background-color: #9ACBD0; transform: scale(1.1); }
        #dropdownJenisList::-webkit-scrollbar { width: 6px; }
        #dropdownJenisList::-webkit-scrollbar-track { background: transparent; }
        #dropdownJenisList::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 9999px; }
        #dropdownJenisList::-webkit-scrollbar-thumb:hover { background-color: #94a3b8; }
    </style>

                    <!-- Dropdown Menu -->
                    <div id="dropdownMenu"
                        style="opacity:0;visibility:hidden;pointer-events:none;transform:translateY(-8px) scale(0.95);transform-origin:top left;transition:opacity 0.2s ease,transform 0.2s ease,visibility 0.2s;overflow:hidden;"
                        class="absolute left-0 mt-2 w-64 bg-white border border-gray-200 rounded-xl shadow-xl z-50">
                        <!-- Pencarian Jenis Rekognisi -->
                        <div style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb; background-color: #f8fafc;">
                            <div style="position: relative; display: flex; align-items: center;">
                                <svg style="position: absolute; left: 10px; width: 15px; height: 15px; color: #64748b; pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                                <input type="text" id="searchJenisRekognisi" autocomplete="off"
                                    placeholder="Cari jenis rekognisi..."
                                    style="width: 100%; padding: 7px 28px 7px 32px; font-size: 12px; color: #1e293b; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; outline: none;"
                                    onfocus="this.style.borderColor='#006A71';"
                                    onblur="this.style.borderColor='#cbd5e1';" />
                                <button type="button" id="clearSearchJenisBtn" title="Hapus pencarian"
                                    style="display: none; position: absolute; right: 6px; width: 20px; height: 20px; align-items: center; justify-content: center; border-radius: 9999px; border: none; background: transparent; color: #94a3b8; cursor: pointer;"
                                    onmouseover="this.style.color='#334155';"
                                    onmouseout="this.style.color='#94a3b8';">
                                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Daftar Jenis Rekognisi (Default tampil 4 jenis, selebihnya scroll ke bawah) -->
                        <div id="dropdownJenisList" style="max-height: 332px; overflow-y: auto;">
                        <!-- Rekognisi -->
                        <a href="{{ route('rekognisi.dosen') }}"
                            data-tour="menu-jenis-rekognisi"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 22 21">
                                    <path d="M6 16v-3h.375a.626.626 0 0 1 .625.626v1.749a.626.626 0 0 1-.626.625H6Zm6-2.5a.5.5 0 1 1 1 0v2a.5.5 0 0 1-1 0v-2Z" />
                                    <path fill-rule="evenodd" d="M11 7V2h7a2 2 0 0 1 2 2v5h1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-1a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2H3a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1h6a2 2 0 0 0 2-2Zm7.683 6.006 1.335-.024-.037-2-1.327.024a2.647 2.647 0 0 0-2.636 2.647v1.706a2.647 2.647 0 0 0 2.647 2.647H20v-2h-1.335a.647.647 0 0 1-.647-.647v-1.706a.647.647 0 0 1 .647-.647h.018ZM5 11a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1h1.376A2.626 2.626 0 0 0 9 15.375v-1.75A2.626 2.626 0 0 0 6.375 11H5Zm7.5 0a2.5 2.5 0 0 0-2.5 2.5v2a2.5 2.5 0 0 0 5 0v-2a2.5 2.5 0 0 0-2.5-2.5Z" clip-rule="evenodd" />
                                    <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Rekognisi</p>
                                <p class="text-xs text-gray-500">Tambah data rekognisi dosen</p>
                            </div>
                        </a>

                        <!-- Publikasi -->
                        <a href="{{ route('publikasi.dosen') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 22 21">
                                    <path d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Z" />
                                    <path fill-rule="evenodd" d="M11 7V2h7a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9h5a2 2 0 0 0 2-2Zm4.707 5.707a1 1 0 0 0-1.414-1.414L11 14.586l-1.293-1.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Publikasi</p>
                                <p class="text-xs text-gray-500">Tambah data publikasi dosen</p>
                            </div>
                        </a>

                        <!-- HKI -->
                        <a href="{{ route('hki.dosen') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 22 21">
                                    <path fill-rule="evenodd" d="M4 4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H4Zm10 5a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm0 3a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm0 3a1 1 0 0 1 1-1h3a1 1 0 1 1 0 2h-3a1 1 0 0 1-1-1Zm-8-5a3 3 0 1 1 6 0 3 3 0 0 1-6 0Zm1.942 4a3 3 0 0 0-2.847 2.051l-.044.133-.004.012c-.042.126-.055.167-.042.195.006.013.02.023.038.039.032.025.08.064.146.155A1 1 0 0 0 6 17h6a1 1 0 0 0 .811-.415.713.713 0 0 1 .146-.155c.019-.016.031-.026.038-.04.014-.027 0-.068-.042-.194l-.004-.012-.044-.133A3 3 0 0 0 10.059 14H7.942Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Hak Kekayaan Intelektual (HKI)</p>
                                <p class="text-xs text-gray-500">Tambah data HKI dosen</p>
                            </div>
                        </a>

                        <!-- Penelitian -->
                        <a href="{{ route('penelitian.dosen') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 24 24">
                                    <path fill-rule="evenodd" d="M9 7V2.221a2 2 0 0 0-.5.365L4.586 6.5a2 2 0 0 0-.365.5H9Zm2 0V2h7a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9h5a2 2 0 0 0 2-2Zm.5 5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm0 5c.47 0 .917-.092 1.326-.26l1.967 1.967a1 1 0 0 0 1.414-1.414l-1.817-1.818A3.5 3.5 0 1 0 11.5 17Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Penelitian</p>
                                <p class="text-xs text-gray-500">Tambah data penelitian dosen</p>
                            </div>
                        </a>

                        <!-- Pengabdian -->
                        <a href="{{ route('pengabdian.dosen') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 22 21">
                                    <path fill-rule="evenodd" d="M6 2a2 2 0 0 0-2 2v15a3 3 0 0 0 3 3h12a1 1 0 1 0 0-2h-2v-2h2a1 1 0 0 0 1-1V4a2 2 0 0 0-2-2h-8v16h5v2H7a1 1 0 1 1 0-2h1V2H6Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Pengabdian</p>
                                <p class="text-xs text-gray-500">Tambah data pengabdian dosen</p>
                            </div>
                        </a>

                        <!-- Visiting Lecture -->
                        <a href="{{ route('visiting-lecture.index') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 24 24">
                                    <path fill-rule="evenodd" d="M10 4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-3v2h1.5a.75.75 0 0 1 0 1.5h-5a.75.75 0 0 1 0-1.5H16v-2h-4a2 2 0 0 1-2-2V4zm2 .5a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-7z" clip-rule="evenodd" />
                                    <circle cx="5" cy="7" r="2.5" />
                                    <path d="M0 16.5C0 14.015 2.239 12 5 12s5 2.015 5 4.5V18H0v-1.5z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Visiting Lecture</p>
                                <p class="text-xs text-gray-500">Tambah data visiting lecture dosen</p>
                            </div>
                        </a>

                        <!-- Penghargaan -->
                        <a href="{{ route('penghargaan.index') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2a6 6 0 0 0-6 6c0 1.92.9 3.63 2.31 4.73L6.2 19.86a.75.75 0 0 0 1.05.97L12 18.2l4.75 2.63a.75.75 0 0 0 1.05-.97l-2.11-7.13A5.99 5.99 0 0 0 18 8a6 6 0 0 0-6-6zm0 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Penghargaan</p>
                                <p class="text-xs text-gray-500">Tambah data penghargaan dosen</p>
                            </div>
                        </a>

                        <!-- Sertifikasi -->
                        <a href="{{ route('sertifikasi.index') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <circle cx="10" cy="8" r="4" />
                                    <path d="M4 20c0-3.3 2.7-6 6-6 1.1 0 2.2.3 3 .8" />
                                    <circle cx="17.5" cy="17.5" r="3.5" />
                                    <path d="m16 17.5 1 1 2-2" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Sertifikasi</p>
                                <p class="text-xs text-gray-500">Tambah data sertifikasi dosen</p>
                            </div>
                        </a>

                        <!-- Anggota Profesi -->
                        <a href="{{ route('anggota-profesi.index') }}"
                            class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                            <div class="shrink-0 flex items-center justify-center w-8 h-8 bg-[#E0F4F5] rounded-lg group-hover:bg-[#9ACBD0]">
                                <svg class="w-4 h-4 text-[#006A71]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Anggota Profesi</p>
                                <p class="text-xs text-gray-500">Tambah data anggota profesi dosen</p>
                            </div>
                        </a>

                        @if (Auth::check() && Auth::user()->canAccessDynamicRekognisi() && isset($dynamicCategories) && $dynamicCategories->isNotEmpty())
                            @foreach ($dynamicCategories as $dynCat)
                                @php
                                    $dynAccent = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $dynCat->accent_color)
                                        ? $dynCat->accent_color
                                        : '#006A71';
                                    $dynIcon = $dynCat->icon ?: 'document-badge';
                                    $dynDesc = trim((string) ($dynCat->description ?? '')) !== ''
                                        ? $dynCat->description
                                        : 'Tambah data ' . strtolower($dynCat->name);
                                @endphp
                                <a href="{{ route('dynamic-rekognisi.index', ['slug' => $dynCat->slug]) }}"
                                    data-dynamic-category="{{ $dynCat->slug }}"
                                    class="jenis-item flex items-center gap-3 px-4 py-3 hover:bg-[#E0F4F5] transition group">
                                    <div class="shrink-0 flex items-center justify-center w-8 h-8 rounded-lg"
                                        style="background-color: {{ $dynAccent }}1A; color: {{ $dynAccent }};">
                                        <x-sidebar-icon :name="$dynIcon" class="w-4 h-4" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-800 truncate">{{ $dynCat->name }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ $dynDesc }}</p>
                                    </div>
                                </a>
                            @endforeach
                        @endif

                        <!-- Empty State Pencarian -->
                        <div id="dropdownJenisEmpty" style="display: none; padding: 20px 16px; text-align: center; font-size: 12px; color: #64748b;">
                            Jenis rekognisi tidak ditemukan.
                        </div>
                        </div>
                    </div>
                </div>

                <!-- Bagian Pencarian dan Ekspor Excel -->
                <div class="flex flex-row items-stretch sm:items-center gap-4 w-full md:w-auto">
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
                    <a href="{{ route('download.rekognisi.hub') }}"
                        class="flex items-center gap-2 bg-[#5F9AB8] text-white px-4 py-2 rounded-lg hover:bg-[#457B9D] transition duration-300 w-full sm:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                        </svg>
                        Excel
                    </a>
                </div>
            </div>

            <div class="mb-6">
                <!-- Tab Status -->
                <div class="w-full text-sm font-medium text-gray-700 border-b border-gray-200 overflow-x-auto">
                    <ul class="flex flex-nowrap items-center gap-1 -mb-px whitespace-nowrap">
                        <li>
                            <a href="#" data-status="Semua"
                                class="tab-status inline-block px-4 py-3 text-[#457B9D] border-b-2 border-[#457B9D] font-semibold rounded-t-lg hover:text-[#457B9D] transition">Semua Status</a>
                        </li>
                        <li>
                            <a href="#" data-status="Draft"
                                class="tab-status inline-block px-4 py-3 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-[#457B9D] transition">Draft</a>
                        </li>
                        <li>
                            <a href="#" data-status="Diajukan"
                                class="tab-status inline-block px-4 py-3 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-[#457B9D] transition">Diajukan</a>
                        </li>
                        <li>
                            <a href="#" data-status="Ditolak"
                                class="tab-status inline-block px-4 py-3 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-[#457B9D] transition">Ditolak</a>
                        </li>
                        <li>
                            <a href="#" data-status="Disetujui"
                                class="tab-status inline-block px-4 py-3 border-b-2 border-transparent rounded-t-lg hover:text-[#457B9D] hover:border-[#457B9D] transition">Disetujui</a>
                        </li>
                    </ul>
                </div>

                <!-- Filter Dropdown: Jenis, Level, Tahun & Reset (H-01) -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 16px;">
                    <span style="display: inline-flex; align-items: center; gap: 6px; margin-right: 4px;"
                        class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <svg class="w-4 h-4 text-[#006A71]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter:
                    </span>

                    <select id="filterJenisRekognisiHub" name="filterJenisRekognisiHub" autocomplete="off"
                        style="height: 38px; min-width: 190px;"
                        class="px-3 py-1.5 rounded-lg border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] text-sm bg-white text-gray-700">
                        <option value="">Semua Jenis Rekognisi</option>
                        <option value="Rekognisi" data-has-level="1">★ Rekognisi</option>
                        <option value="Publikasi" data-has-level="1">★ Publikasi</option>
                        <option value="Hak Kekayaan Intelektual" data-has-level="0">Hak Kekayaan Intelektual</option>
                        <option value="Penelitian" data-has-level="0">Penelitian</option>
                        <option value="Pengabdian" data-has-level="0">Pengabdian</option>
                        <option value="Visiting Lecture" data-has-level="1">★ Visiting Lecture</option>
                        <option value="Rekognisi Lainnya" data-has-level="1">★ Rekognisi Lainnya</option>
                        <option value="Penghargaan" data-has-level="1">★ Penghargaan</option>
                        <option value="Sertifikasi" data-has-level="1">★ Sertifikasi</option>
                        <option value="Anggota Profesi" data-has-level="1">★ Anggota Profesi</option>
                        @php
                            $hubFilterDynamicCategories = $filterDynamicCategories ?? $dynamicCategories ?? collect();
                        @endphp
                        @if ($hubFilterDynamicCategories->isNotEmpty())
                            @foreach ($hubFilterDynamicCategories as $dynCat)
                                <option value="{{ $dynCat->name }}" data-has-level="0">{{ $dynCat->name }}</option>
                            @endforeach
                        @endif
                    </select>

                    <select id="filterLevelRekognisiHub" name="filterLevelRekognisiHub" autocomplete="off"
                        style="height: 38px; min-width: 165px;"
                        class="px-3 py-1.5 rounded-lg border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] text-sm bg-white text-gray-700">
                        <option value="">Semua Level</option>
                        <option value="Lokal">Lokal</option>
                        <option value="Regional">Regional / Wilayah</option>
                        <option value="Nasional">Nasional</option>
                        <option value="Internasional">Internasional</option>
                    </select>

                    <select id="searchTahunRekognisi" name="searchTahunRekognisi" autocomplete="off"
                        style="height: 38px; min-width: 140px;"
                        class="px-3 py-1.5 rounded-lg border-2 border-[#48A6A7] focus:border-[#006A71] focus:ring-[#006A71] text-sm bg-white text-gray-700">
                        <option value="">Semua Tahun</option>
                        @foreach (\App\Support\YearOptions::fromItems($rekognisi, 'tahun') as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>

                    <button type="button" id="btnResetFilterRekognisiHub"
                        style="display: none; height: 38px; padding: 0 14px; font-size: 13px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer; white-space: nowrap;"
                        class="inline-flex items-center justify-center hover:bg-red-100 transition">
                        Reset Filter
                    </button>
                </div>
            </div>

            <!-- Tabel Rekognisi Dosen -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-700 mb-8">
                    <thead class="text-xs text-gray-700 uppercase bg-[#9ACBD0]">
                        <tr>
                            <th scope="col" class="px-4 py-3 w-16">No</th>
                            <th scope="col" class="px-4 py-3">Nama Lengkap</th>
                            <th scope="col" class="px-4 py-3">Jenis Rekognisi</th>
                            <th scope="col" class="px-4 py-3">Level</th>
                            <th scope="col" class="px-4 py-3">Tahun</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tabelRekognisiDosen">
                        @forelse ($rekognisi as $data)
                            <tr class="bg-white border-b">
                                <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $data->nama_dosen ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $data->kategori ?? $data->bentuk_rekognisi ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $data->tingkat ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $data->tahun ?? '-' }}</td>
                                @php
                                    $statusColor = match ($data->status) {
                                        'Draft'     => '#457B9D',
                                        'Diajukan'  => '#F4A261',
                                        'Ditolak'   => '#DC2626',
                                        'Disetujui' => '#006A71',
                                        default     => '#000000',
                                    };
                                @endphp
                                <td class="px-4 py-3" style="color: {{ $statusColor }};">{{ $data->status ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-3">
                                        <!-- Button View -->
                                        <a href="{{ $data->detail_url ?? url('/detail-rekognisi/' . $data->id) }}"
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
                                        @php
                                            $canDeleteHubRow = isset($data->can_delete)
                                                ? (bool) $data->can_delete
                                                : (in_array(Auth::user()->role, ['admin', 'tendik'], true) || (int) ($data->dosen_id ?? 0) === (int) Auth::user()->dosen?->id);
                                            $deleteHubMethod = $data->delete_method ?? 'GET';
                                        @endphp
                                        @if ($canDeleteHubRow)
                                        <button type="button"
                                            onclick="{{ isset($data->delete_url) ? "deleteDataRekognisiHub('" . e($data->delete_url) . "', '" . e($deleteHubMethod) . "')" : "deleteDataRekognisi('" . e((string) $data->id) . "')" }}"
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
                        @empty
                            <tr class="bg-white border-b">
                                <td colspan="7" class="text-center py-6 text-gray-500">Tidak ada data ditemukan</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-table-pagination tbody-id="tabelRekognisiDosen" :per-page="10" />

        </div>

    </main>

</body>

</html>

