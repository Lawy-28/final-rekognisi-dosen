<x-header></x-header>

<script>
    function collectDynamicCustomFields() {
        let customFields = {};
        let checkboxKeys = {};
        $('#dynamicCustomFieldsContainer [data-custom-field]').each(function() {
            let key = $(this).data('custom-field');
            let type = $(this).data('custom-type');
            if (type === 'checkbox') {
                if (!checkboxKeys[key]) {
                    checkboxKeys[key] = true;
                    customFields[key] = [];
                }
                if ($(this).is(':checked')) {
                    customFields[key].push($(this).val());
                }
            } else if (type === 'radio') {
                if ($(this).is(':checked')) {
                    customFields[key] = $(this).val();
                } else if (!(key in customFields)) {
                    customFields[key] = '';
                }
            } else {
                customFields[key] = $(this).val() ?? '';
            }
        });
        return customFields;
    }

    function ubahPublikasi(id) {
        if ($('#btnUbahPublikasi').is(':disabled') || $('#judul').prop('disabled')) {
            return;
        }

        let kontributor = $("#kontributor").val();
        let judul = $("#judul").val();
        let tahun = $("#tahun").val();
        let jenis = $("#jenis").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let penerbit = $("#penerbit").val();
        let link_publikasi = ($("#link_publikasi").val() || "").trim();
        let tingkatWajib = {{ !empty($publikasi->tingkat_rekognisi) ? 'true' : 'false' }};

        if (kontributor == "" || judul == "" || tahun == "" || jenis == "" || (tingkatWajib && !tingkat_rekognisi) || penerbit == "") {
            Swal.fire({
                title: "Info",
                text: "Semua field wajib diisi!",
                icon: "info",
                confirmButtonText: "Oke",
            }).then(() => {
                window.location.reload();
            });
            return;
        }

        $.ajax({
            type: "POST",
            url: "{{ route('update.publikasi') }}",
            data: {
                _token: "{{ csrf_token() }}",
                kontributor: kontributor,
                id: id,
                judul: judul,
                tahun: tahun,
                jenis: jenis,
                tingkat_rekognisi: tingkat_rekognisi,
                penerbit: penerbit,
                link_publikasi: link_publikasi,
                custom_fields: collectDynamicCustomFields(),
                custom_fields_present: 1,
                status: "Draft",
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data publikasi berhasil diubah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                let msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) || "Terjadi kesalahan saat memproses data.";
                Swal.fire({
                    title: "Gagal",
                    text: msg,
                    icon: "error",
                    confirmButtonText: "Oke",
                    customClass: {
                        confirmButton: 'btn app-btn-primary',
                        cancelButton: 'btn app-btn-secondary',
                    },
                });
            }
        });
    }

    function ajukanPublikasi(id) {
        let kontributor = $("#kontributor").val();
        let judul = $("#judul").val();
        let tahun = $("#tahun").val();
        let jenis = $("#jenis").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let penerbit = $("#penerbit").val();
        let link_publikasi = ($("#link_publikasi").val() || "").trim();
        let tingkatWajib = {{ !empty($publikasi->tingkat_rekognisi) ? 'true' : 'false' }};

        if (kontributor == "" || judul == "" || tahun == "" || jenis == "" || (tingkatWajib && !tingkat_rekognisi) || penerbit == "") {
            Swal.fire({
                title: "Info",
                text: "Semua field wajib diisi!",
                icon: "info",
                confirmButtonText: "Oke",
            }).then(() => {
                window.location.reload();
            });
            return;
        }

        $.ajax({
            type: "POST",
            url: "{{ route('update.publikasi') }}",
            data: {
                _token: "{{ csrf_token() }}",
                kontributor: kontributor,
                id: id,
                judul: judul,
                tahun: tahun,
                jenis: jenis,
                tingkat_rekognisi: tingkat_rekognisi,
                penerbit: penerbit,
                link_publikasi: link_publikasi,
                custom_fields: collectDynamicCustomFields(),
                custom_fields_present: 1,
                status: "Diajukan",
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Publikasi telah diajukan mohon menunggu notifikasi dari admin!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                let msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) || "Terjadi kesalahan saat memproses data.";
                Swal.fire({
                    title: "Gagal",
                    text: msg,
                    icon: "error",
                    confirmButtonText: "Oke",
                    customClass: {
                        confirmButton: 'btn app-btn-primary',
                        cancelButton: 'btn app-btn-secondary',
                    },
                });
            }
        });
    }

    function setujuiPublikasi(id) {
        let kontributor = $("#kontributor").val();
        let judul = $("#judul").val();
        let tahun = $("#tahun").val();
        let jenis = $("#jenis").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let penerbit = $("#penerbit").val();
        let link_publikasi = ($("#link_publikasi").val() || "").trim();

        if (kontributor == "" || judul == "" || tahun == "" || jenis == "" || penerbit == "") {
            Swal.fire({
                title: "Info",
                text: "Semua field wajib diisi!",
                icon: "info",
                confirmButtonText: "Oke",
            }).then(() => {
                window.location.reload();
            });
            return;
        }

        $.ajax({
            type: "POST",
            url: "{{ route('update.publikasi') }}",
            data: {
                _token: "{{ csrf_token() }}",
                kontributor: kontributor,
                id: id,
                judul: judul,
                tahun: tahun,
                jenis: jenis,
                tingkat_rekognisi: tingkat_rekognisi,
                penerbit: penerbit,
                link_publikasi: link_publikasi,
                status: "Disetujui",
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Publikasi telah disetujui!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                let msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) || "Terjadi kesalahan saat memproses data.";
                Swal.fire({
                    title: "Gagal",
                    text: msg,
                    icon: "error",
                    confirmButtonText: "Oke",
                    customClass: {
                        confirmButton: 'btn app-btn-primary',
                        cancelButton: 'btn app-btn-secondary',
                    },
                });
            }
        });
    }

    function tolakPublikasi(id) {
        let kontributor = $("#kontributor").val();
        let judul = $("#judul").val();
        let tahun = $("#tahun").val();
        let jenis = $("#jenis").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let penerbit = $("#penerbit").val();
        let link_publikasi = ($("#link_publikasi").val() || "").trim();

        if (kontributor == "" || judul == "" || tahun == "" || jenis == "" || penerbit == "") {
            Swal.fire({
                title: "Info",
                text: "Semua field wajib diisi!",
                icon: "info",
                confirmButtonText: "Oke",
            }).then(() => {
                window.location.reload();
            });
            return;
        }

        konfirmasiPenolakanRekognisi('Konfirmasi Penolakan Publikasi').then(function (alasanPenolakan) {
            if (!alasanPenolakan) return;
            $.ajax({
                type: "POST",
                url: "{{ route('update.publikasi') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    kontributor: kontributor,
                    id: id,
                    judul: judul,
                    tahun: tahun,
                    jenis: jenis,
                    tingkat_rekognisi: tingkat_rekognisi,
                    penerbit: penerbit,
                    link_publikasi: link_publikasi,
                    status: "Ditolak",
                    alasan_penolakan: alasanPenolakan,
                },
                success: function(response) {
                    Swal.fire({
                        title: "Berhasil",
                        text: "Publikasi telah ditolak!",
                        icon: "success",
                        confirmButtonText: "Oke",
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    let msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error)) || "Terjadi kesalahan saat memproses data.";
                    Swal.fire({
                        title: "Gagal",
                        text: msg,
                        icon: "error",
                        confirmButtonText: "Oke",
                        customClass: {
                            confirmButton: 'btn app-btn-primary',
                            cancelButton: 'btn app-btn-secondary',
                        },
                    });
                }
            });
        });
    }

    function uploadFilePublikasi(publikasi_id) {
        let namaFile = $('#namaFile').val();
        let fileInput = $('#filePublikasi')[0];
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
            $("#helpFilePublikasi")
                .text("Silahkan pilih file terlebih dahulu!")
                .removeClass("is-safe")
                .addClass("is-danger");
            return;
        }

        if (file) {
            $("#helpFilePublikasi")
                .text("")
                .removeClass("is-danger");

            if (window.validasiBerkasBukti) {
                const galat = window.validasiBerkasBukti(file);
                if (galat) {
                    Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                    return;
                }
            }
        }

        let formSumberDaya = new FormData();
        formSumberDaya.append('_token', "{{ csrf_token() }}");
        formSumberDaya.append('namaFile', namaFile);
        formSumberDaya.append('publikasi_id', publikasi_id);
        formSumberDaya.append('file', file);

        $.ajax({
            type: "POST",
            url: "{{ route('upload.file.publikasi') }}",
            data: formSumberDaya,
            contentType: false,
            processData: false,
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti publikasi berhasil diunggah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                if (window.tampilkanGagalUnggah) {
                    window.tampilkanGagalUnggah(xhr, function () { uploadFilePublikasi(publikasi_id); });
                } else {
                    Swal.fire({
                        title: "Gagal",
                        text: "Terjadi kesalahan saat mengunggah file.",
                        icon: "error",
                        confirmButtonText: "Coba Lagi",
                    });
                }
            }
        });
    }

    function hapusFilePublikasi(file_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus file bukti ini?').then(function (ok) { if (ok) hapusFilePublikasiProses(file_id); });
    }

    function hapusFilePublikasiProses(file_id) {
        $.ajax({
            type: "DELETE",
            url: `/delete-file-publikasi/${file_id}`,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti publikasi berhasil dihapus!",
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

        <x-navbar title="Detail Publikasi" description="Pantau dan kelola publikasi dari {{ $publikasi->nama_dosen }}" />

        {{-- Tombol Kembali ke Halaman Sebelumnya --}}
        @php
            $isFromDashboard = request()->query('from') === 'dashboard';
            $backUrl = $isFromDashboard ? route('home') : route('publikasi.dosen');
            $backLabel = $isFromDashboard ? 'Kembali ke Dashboard' : 'Kembali ke Daftar Publikasi';
        @endphp
        <div class="mb-4">
            <a href="{{ $backUrl }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-[#006A71] bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm hover:bg-gray-50 transition duration-200">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>{{ $backLabel }}</span>
            </a>
        </div>

        <div class="flex flex-col lg:flex-row gap-4 w-full h-[700px]">
            <!-- Layout 70% -->
            <div class="bg-white w-full lg:w-[70%] p-6 shadow rounded overflow-y-auto h-full">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-y-3 mb-4">
                    @php
                        $status = $publikasi->status;
                        $warnaBorder = '';
                        $warnaTeks = '';

                        switch ($status) {
                            case 'Draft':
                                $warnaBorder = '#457B9D';
                                $warnaTeks = '#457B9D';
                                break;
                            case 'Diajukan':
                                $warnaBorder = '#F4A261';
                                $warnaTeks = '#F4A261';
                                break;
                            case 'Ditolak':
                                $warnaBorder = '#DC2626';
                                $warnaTeks = '#DC2626';
                                break;
                            case 'Disetujui':
                            case 'Diterima':
                                $warnaBorder = '#006A71';
                                $warnaTeks = '#006A71';
                                break;
                            default:
                                $warnaBorder = '#EF4444';
                                $warnaTeks = '#EF4444';
                                break;
                        }
                    @endphp

                    <div class="flex gap-4">
                        <h1 class="text-md py-1 font-semibold text-gray-900">Status Publikasi</h1>
                        <div class="px-8 py-1 rounded-md" style="border: 2px solid {{ $warnaBorder }}">
                            <p class="text-sm font-medium" style="color: {{ $warnaTeks }}">{{ $status }}</p>
                        </div>
                    </div>
                    <!-- Tombol Edit Publikasi -->
                    <button type="button" onclick="addEdit()"
                        class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] transition duration-300 w-full md:w-auto hover:underline">
                        <!-- Icon Edit (Pencil) -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z" />
                        </svg>
                        Edit Publikasi
                    </button>

                    <script>
                        window.addEdit = function() {
                            $('input:disabled, select:disabled, textarea:disabled, button:disabled').each(function() {
                                $(this).removeAttr('disabled');
                            });
                            $('input, select, textarea, button').removeClass('cursor-not-allowed opacity-50');
                        }
                    </script>

                </div>
                <div class="mt-6">
                    <form class="space-y-4" action="#">
                        @php
                            $cfKontributor = $coreFields['kontributor'] ?? null;
                            $cfJudul = $coreFields['judul'] ?? null;
                            $cfJenis = $coreFields['jenis'] ?? null;
                            $cfTingkat = $coreFields['tingkat_rekognisi'] ?? null;
                            $cfPenerbit = $coreFields['penerbit'] ?? null;
                            $cfTahun = $coreFields['tahun'] ?? null;
                            $cfLink = $coreFields['link_publikasi'] ?? null;
                            $showLinkField = !$cfLink || ($cfLink->is_active && $cfLink->is_visible) || !empty($publikasi->link_publikasi);
                            $tingkatOptions = (is_array($cfTingkat?->options) && count($cfTingkat->options) > 0)
                                ? $cfTingkat->options
                                : ['Internasional', 'Nasional', 'Regional', 'Lokal'];
                            if (!empty($publikasi->tingkat_rekognisi) && !in_array($publikasi->tingkat_rekognisi, $tingkatOptions, true)) {
                                $tingkatOptions[] = $publikasi->tingkat_rekognisi;
                            }
                        @endphp
                        <div class="flex flex-col md:flex-row gap-4">
                            <div class="w-full md:w-1/2 space-y-4">
                                <!-- kontributor -->
                                <div>
                                    <label for="kontributor"
                                        class="block mb-2 text-sm font-medium text-gray-900">{{ $cfKontributor?->label ?? 'Kontributor Publikasi' }}</label>
                                    <input type="text" name="kontributor" id="kontributor"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="{{ $cfKontributor?->placeholder ?? 'Masukkan kontributor dalam publikasi' }}"
                                        value="{{ $publikasi->kontributor }}" required disabled />
                                </div>

                                <!-- Jenis Publikasi -->
                                <div>
                                    <label for="jenis" class="block mb-2 text-sm font-medium text-gray-900">{{ $cfJenis?->label ?? 'Jenis Publikasi' }}</label>
                                    <input type="text" name="jenis" id="jenis"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="{{ $cfJenis?->placeholder ?? 'Masukkan jenis publikasi' }}" value="{{ $publikasi->jenis }}" required
                                        disabled />
                                </div>

                                <!-- Tahun Publikasi -->
                                <div>
                                    <label for="tahun" class="block mb-2 text-sm font-medium text-gray-900">{{ $cfTahun?->label ?? 'Tahun Publikasi' }}</label>
                                    <input type="number" name="tahun" id="tahun"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        value="{{ $publikasi->tahun }}" placeholder="{{ $cfTahun?->placeholder ?? 'Masukkan tahun publikasi' }}"
                                        min="2000" max="2099" required disabled />
                                </div>

                            </div>

                            <div class="w-full md:w-1/2 space-y-4">
                                <!-- Judul Publikasi -->
                                <div>
                                    <label for="judul" class="block mb-2 text-sm font-medium text-gray-900">{{ $cfJudul?->label ?? 'Judul Publikasi' }}</label>
                                    <textarea name="judul" id="judul"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 h-32 resize-none"
                                        placeholder="{{ $cfJudul?->placeholder ?? 'Masukkan judul publikasi' }}" required disabled>{{ $publikasi->judul }}</textarea>
                                </div>

                                <!-- Penerbit -->
                                <div>
                                    <label for="penerbit"
                                        class="block mb-2 text-sm font-medium text-gray-900">{{ $cfPenerbit?->label ?? 'Penerbit' }}</label>
                                    <input type="text" name="penerbit" id="penerbit"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="{{ $cfPenerbit?->placeholder ?? 'Masukkan penerbit dari publikasi' }}"
                                        value="{{ $publikasi->penerbit }}" required disabled />
                                </div>

                                <!-- Tingkat Rekognisi -->
                                <div>
                                    <label for="tingkat_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">{{ $cfTingkat?->label ?? 'Tingkat Rekognisi' }}</label>
                                    <div style="position:relative;">
                                        <select id="tingkat_rekognisi" name="tingkat_rekognisi"
                                            style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                            class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer"
                                            @if (!empty($publikasi->tingkat_rekognisi)) required @endif disabled>
                                            <option value="" disabled {{ empty($publikasi->tingkat_rekognisi) ? 'selected' : '' }}>{{ $cfTingkat?->placeholder ?? 'Pilih Tingkat Rekognisi' }}</option>
                                            @foreach ($tingkatOptions as $optTingkat)
                                                <option value="{{ $optTingkat }}" {{ $publikasi->tingkat_rekognisi == $optTingkat ? 'selected' : '' }}>{{ $optTingkat }}</option>
                                            @endforeach
                                        </select>
                                        <svg id="tingkat_rekognisi_chevron" style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Link Publikasi (Opsional / Konfigurasi) -->
                        @if ($showLinkField)
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; gap: 8px;">
                                <label for="link_publikasi" class="block text-sm font-medium text-gray-900" style="margin: 0;">
                                    {{ $cfLink?->label ?? 'Link Publikasi' }}
                                    @if (!($cfLink && $cfLink->is_required))
                                        <span class="text-xs font-normal text-gray-500">(Opsional)</span>
                                    @endif
                                </label>
                                @if (!empty($publikasi->link_publikasi) && preg_match('/^https?:\/\//i', $publikasi->link_publikasi))
                                    <a href="{{ $publikasi->link_publikasi }}" target="_blank" rel="noopener noreferrer"
                                        style="display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; color: #006A71; text-decoration: none;"
                                        onmouseover="this.style.textDecoration='underline';"
                                        onmouseout="this.style.textDecoration='none';">
                                        <span>Buka Link</span>
                                        <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                @endif
                            </div>
                            <input type="url" name="link_publikasi" id="link_publikasi"
                                class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="{{ $cfLink?->placeholder ?? 'https://contoh-jurnal.ac.id/artikel-publikasi' }}"
                                value="{{ $publikasi->link_publikasi ?? '' }}" disabled />
                        </div>
                        @endif

                        <!-- Custom Fields Dinamis Publikasi -->
                        @if (isset($customFields) && $customFields->isNotEmpty())
                            <div class="pt-4 border-t border-gray-200">
                                <h2 class="text-sm font-semibold text-[#006A71] mb-3">Informasi Tambahan Publikasi</h2>
                                <x-dynamic-custom-fields :fields="$customFields" :values="$customValues ?? collect()" mode="edit" :disabled="true" />
                            </div>
                        @endif

                        <!-- Nilai Historis dari Custom Field yang Diarsipkan (Read-Only) -->
                        @if (isset($archivedCustomValues) && $archivedCustomValues->isNotEmpty())
                            <div class="pt-4 border-t border-gray-200">
                                <h2 class="text-sm font-semibold text-gray-600 mb-3">Data Historis (Field Arsip)</h2>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    @foreach ($archivedCustomValues as $archVal)
                                        <div style="padding: 10px 12px; border-radius: 10px; background: #F8FAFC; border: 1px solid #E2E8F0;">
                                            <div style="font-size: 11px; font-weight: 600; color: #64748B;">{{ $archVal->field->label }}</div>
                                            <div style="font-size: 13px; color: #1E293B; margin-top: 2px;">{{ $archVal->displayValue() }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </form>
                </div>

                <div class="mt-12 border-t-2 border-gray-300">
                    <div class="flex items-center justify-between mb-4 mt-6">
                        <h1 class="text-xl font-semibold text-gray-900">Bukti Publikasi</h1>
                        <!-- Tombol Edit Publikasi -->
                        <button data-modal-target="uploadBuktiPublikasiModal"
                            data-modal-toggle="uploadBuktiPublikasiModal" type="button"
                            class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] transition duration-300 w-full md:w-auto hover:underline">
                            <!-- Icon Edit (Pencil) -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                            </svg>
                            Unggah Bukti
                        </button>
                    </div>

                    <!-- Bukti Publikasi -->
                    <div class="mt-4 space-y-5">
                        <p class="text-sm text-gray-500">Unggah bukti publikasi yang telah dilakukan. Pastikan file
                            yang
                            diunggah sesuai dengan format yang ditentukan.</p>

                        <!-- Kartu Bukti Publikasi -->
                        @if ($filePublikasi->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Anda belum mengunggah bukti publikasi.
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                <!-- Card 1 -->
                                @foreach ($filePublikasi as $file)
                                    @php
                                        $ext = strtolower(pathinfo($file->nama_file, PATHINFO_EXTENSION));
                                        if ($ext === 'pdf' || $file->tipe === 'pdf') {
                                            $icon = asset('assets/images/icons/icon-pdf.svg');
                                            $tipe = 'PDF';
                                        } elseif ($ext === 'png') {
                                            $icon = asset('assets/images/icons/icon-png.svg');
                                            $tipe = 'PNG';
                                        } elseif ($ext === 'jpg' || $ext === 'jpeg') {
                                            $icon = asset('assets/images/icons/icon-jpg.svg');
                                            $tipe = 'JPG';
                                        } elseif ($file->tipe === 'gambar') {
                                            $icon = asset('assets/images/icons/icon-jpg.svg');
                                            $tipe = 'Gambar';
                                        } elseif ($ext === 'docx' || $file->tipe === 'docx') {
                                            $icon = asset('assets/images/icons/icon-docx.svg');
                                            $tipe = 'DOCX';
                                        } elseif ($ext === 'xlsx' || $file->tipe === 'xlsx') {
                                            $icon = asset('assets/images/icons/icon-xlsx.svg');
                                            $tipe = 'XLSX';
                                        } else {
                                            $icon = asset('assets/images/icons/icon-file.svg');
                                            $tipe = strtoupper($ext ?: 'File');
                                        }

                                        $formattedSize = \App\Services\FileSizeService::formatForRecord($file->file_path, $file->size ?? $file->ukuran_file ?? null);
                                    @endphp

                                    @php $displayFileName = preg_replace('/-\d{9,11}(\.[^.]+)$/', '$1', $file->nama_file); @endphp
                                    <div
                                        style="min-width: 0; overflow: hidden;"
                                        class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100 shawdow-lg min-w-0 overflow-hidden">
                                        <div
                                            class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                                            <img src="{{ $icon }}" alt="File Icon"
                                                class="w-12 h-12 object-contain">
                                        </div>
                                        <div class="flex flex-col items-start w-full min-w-0" style="min-width: 0;">
                                            <h3 class="text-sm text-gray-800 mb-4 text-start truncate w-full"
                                                title="{{ $displayFileName }}"
                                                style="display: block; width: 100%; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                {{ $displayFileName }}
                                            </h3>
                                            <p class="text-sm text-gray-600">Type: {{ $tipe }}</p>
                                            <p class="text-sm text-gray-600 mb-4">Size: {{ $formattedSize }}</p>
                                        </div>

                                        <div class="flex gap-4">
                                            {{-- Tombol Hapus --}}
                                            <button type="button" onclick="hapusFilePublikasi('{{ $file->id }}')"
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

                                            {{-- Tombol Download --}}
                                            <a href="{{ route('download.file.publikasi', $file->id) }}"
                                                class="relative group flex items-center justify-center w-10 h-10">
                                                <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill="currentColor"
                                                        d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z" />
                                                </svg>
                                                <span
                                                    class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                    Download
                                                </span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-start gap-4 mt-6">
                            <button type="button" id="btnUbahPublikasi" disabled onclick="ubahPublikasi('{{ $publikasi->id }}')"
                                class="cursor-not-allowed opacity-50 bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                                Ubah Publikasi
                            </button>
                            @if ($publikasi->status != 'Diajukan')
                                <button type="button" onclick="ajukanPublikasi('{{ $publikasi->id }}')"
                                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Ajukan Publikasi
                                </button>
                            @endif
                            @if (Auth::user()->isVerifier() && $publikasi->status != 'Draft')
                                <button type="button" onclick="setujuiPublikasi('{{ $publikasi->id }}')"
                                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Setujui Publikasi
                                </button>
                                <button type="button" onclick="tolakPublikasi('{{ $publikasi->id }}')"
                                    class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Tolak Publikasi
                                </button>
                            @endif
                        </div>
                    </div>

                </div>

            </div>

            <!-- Layout 30% (atas-bawah) -->
            <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full">
                <x-collapsible-status-pengajuan
                    :status="$publikasi->status"
                    :nama-dosen="$publikasi->nama_dosen"
                    kategori="Publikasi"
                    :tahun="$publikasi->tahun"
                    :created-at="$publikasi->created_at"
                    :updated-at="$publikasi->updated_at"
                    panel-id="legacyStatusPengajuanPublikasi" />
                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Komentar</p>

                        <!-- Tombol tambah komentar dengan dropdown -->
                        <div class="relative group">
                            @if (Auth::user()->isVerifier())
                                <!-- Tombol utama -->
                                <button id="dropdownKomentarButton" data-dropdown-toggle="dropdownKomentar"
                                    class="flex items-center justify-center w-10 h-10 transition">
                                    <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                                        fill="currentColor" viewBox="0 0 20 20">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M5 12h14m-7 7V5" />
                                    </svg>
                                </button>
                            @endif

                            <!-- Tooltip -->
                            <span
                                class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Tambah Komentar
                            </span>

                            <!-- Dropdown tambah komentar -->
                            <div id="dropdownKomentar"
                                class="z-50 hidden w-75 sm:w-72 md:w-75 absolute right-0 mt-3 bg-white rounded-lg border border-gray-200 shadow-lg p-4">
                                <form action="#" method="POST" class="space-y-3">
                                    <label for="komentar"
                                        class="block text-sm font-medium text-gray-700">Komentar:</label>
                                    <textarea id="komentar" name="komentar" rows="4"
                                        class="w-full p-2 text-sm border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Tulis komentar Anda..."></textarea>
                                    <p id="helpKomentar" class="help is-hidden text-xs mb-4 text-red-400"></p>
                                    <button type="button" onclick="addKomentar('{{ $publikasi->id }}')"
                                        class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Kirim Komentar
                                    </button>
                                </form>
                                <script>
                                    function addKomentar(publikasi_id) {
                                        let komentar = $('#komentar').val();

                                        if (komentar == "") {
                                            $("#helpKomentar")
                                                .text("Silahkan masukan komentar!")
                                                .removeClass("is-safe")
                                                .addClass("is-danger");
                                            $("#komentar").focus();
                                            return;
                                        }

                                        if (komentar != "") {
                                            $("#helpKomentar")
                                                .text("")
                                                .removeClass("is-danger");
                                        }

                                        $.ajax({
                                            url: "{{ route('add.komentar.publikasi') }}",
                                            type: 'POST',
                                            data: {
                                                isi_komentar: komentar,
                                                publikasi_id: publikasi_id,
                                                _token: '{{ csrf_token() }}'
                                            },
                                            success: function(response) {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Berhasil',
                                                    text: 'Komentar berhasil ditambahkan!',
                                                }).then(() => {
                                                    location.reload();
                                                });
                                            },
                                            error: function(xhr, status, error) {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error',
                                                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan data!',
                                                });
                                            }
                                        });
                                    }
                                </script>
                            </div>
                        </div>

                    </div>

                    <div class="space-y-2">
                        @if ($komentarPublikasi->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Belum ada komentar.
                            </div>
                        @else
                            @foreach ($komentarPublikasi as $data)
                                <div class="bg-gray-100 p-4 rounded-lg shadow-md max-w-md w-full {{ $data->is_alasan_penolakan ? 'border-l-4 border-red-500' : '' }}">
                                    <!-- Profil, Nama & Tombol -->
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center gap-3">
                                            <!-- Foto Profil -->
                                            <x-comment-avatar :foto="$data->foto_profile" :nama="$data->nama_lengkap" />

                                            <!-- Nama dan Tanggal -->
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-sm font-semibold text-gray-800">
                                                        {{ $data->nama_lengkap }}
                                                    </p>
                                                    <x-comment-role-badge :user="$data->user" />
                                                    @if ($data->is_alasan_penolakan)
                                                        <x-rejection-badge />
                                                    @endif
                                                </div>
                                                <p class="text-xs text-gray-500">{{ $data->created_at ? \Carbon\Carbon::parse($data->created_at)->format('d M Y, H:i') : ($data->create_at ?? '') }}</p>
                                            </div>
                                        </div>
                                        <!-- Tombol Ceklis -->
                                        @if (Auth::user()->isVerifier())
                                            <x-comment-actions onclick="deleteKomentar('{{ $data->id }}')" />
                                        @endif
                                    </div>
                                    <!-- Isi Komentar -->
                                    <p class="text-sm text-gray-800 mb-1">{{ $data->komentar }}</p>
                                </div>
                            @endforeach
                        @endif
                        <script>
                            function deleteKomentar(komentar_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus komentar ini?').then(function (ok) { if (ok) deleteKomentarProses(komentar_id); });
    }

    function deleteKomentarProses(komentar_id) {
                                $.ajax({
                                    url: `/delete-komentar-publikasi/${komentar_id}`,
                                    type: 'GET',
                                    data: {
                                        _token: '{{ csrf_token() }}'
                                    },
                                    success: function(response) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil',
                                            text: 'Komentar berhasil dihapus!',
                                        }).then(() => {
                                            location.reload();
                                        });
                                    },
                                    error: function(xhr, status, error) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: 'Terjadi kesalahan saat menghapus komentar!',
                                        });
                                    }
                                });
                            }
                        </script>

                    </div>
                </div>

                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Kolaborasi</p>

                        <!-- Tombol tambah kolaborasi -->
                        @if (Auth::user()->role === 'admin' || (int) $publikasi->dosen_id === (int) Auth::user()->dosen?->id)
                        <div class="relative group">
                            <button id="dropdownKolaborasiButton" data-dropdown-toggle="dropdownKolaborasi"
                                class="flex items-center justify-center w-10 h-10 transition">
                                <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                                    fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M9 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm-2 9a4 4 0 0 0-4 4v1a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-1a4 4 0 0 0-4-4H7Zm8-1a1 1 0 0 1 1-1h1v-1a1 1 0 1 1 2 0v1h1a1 1 0 1 1 0 2h-1v1a1 1 0 1 1-2 0v-1h-1a1 1 0 0 1-1-1Z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>

                            <!-- Tooltip -->
                            <span
                                class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Tambah Kolaborasi
                            </span>

                            <!-- Dropdown form tambah kolaborasi -->
                            <div id="dropdownKolaborasi"
                                class="z-50 hidden w-75 sm:w-72 md:w-75 absolute right-0 mt-3 bg-white rounded-lg border border-gray-200 shadow-lg p-4">
                                <form action="#" method="POST" class="space-y-3">
                                    <label for="dosen_kolaborator"
                                        class="block text-sm font-medium text-gray-700">Pilih Dosen:</label>
                                    <select id="dosen_kolaborator" name="dosen_kolaborator"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5">
                                        <option value="">Pilih Dosen</option>
                                        @foreach ($dosen as $itemDosen)
                                            @if ($itemDosen->id != $publikasi->dosen_id)
                                                <option value="{{ $itemDosen->id }}">{{ $itemDosen->nama_lengkap }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <p id="helpKolaborator" class="help is-hidden text-xs mb-4 text-red-400"></p>
                                    <button type="button" onclick="addKolaborasi('{{ $publikasi->id }}')"
                                        class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Tambah Kolaborasi
                                    </button>
                                </form>
                                <script>
                                    function addKolaborasi(publikasi_id) {
                                        let dosen_id = $('#dosen_kolaborator').val();

                                        if (dosen_id == "") {
                                            $("#helpKolaborator")
                                                .text("Silahkan pilih dosen!")
                                                .removeClass("is-safe")
                                                .addClass("is-danger")
                                                .removeClass("is-hidden");
                                            $("#dosen_kolaborator").focus();
                                            return;
                                        }

                                        $("#helpKolaborator").text("").removeClass("is-danger");

                                        $.ajax({
                                            url: "{{ route('add.kolaborasi.publikasi') }}",
                                            type: 'POST',
                                            data: {
                                                dosen_id: dosen_id,
                                                publikasi_id: publikasi_id,
                                                _token: '{{ csrf_token() }}'
                                            },
                                            success: function(response) {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Berhasil',
                                                    text: 'Kolaborasi berhasil ditambahkan!',
                                                }).then(() => {
                                                    location.reload();
                                                });
                                            },
                                            error: function(xhr, status, error) {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error',
                                                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan data!',
                                                });
                                            }
                                        });
                                    }

                                    function deleteKolaborasi(kolaborasi_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus kolaborasi ini?').then(function (ok) { if (ok) deleteKolaborasiProses(kolaborasi_id); });
    }

    function deleteKolaborasiProses(kolaborasi_id) {
                                        $.ajax({
                                            url: `/delete-kolaborasi-publikasi/${kolaborasi_id}`,
                                            type: 'GET',
                                            data: {
                                                _token: '{{ csrf_token() }}'
                                            },
                                            success: function(response) {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Berhasil',
                                                    text: 'Kolaborasi berhasil dihapus!',
                                                }).then(() => {
                                                    location.reload();
                                                });
                                            },
                                            error: function(xhr, status, error) {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error',
                                                    text: 'Terjadi kesalahan saat menghapus kolaborasi!',
                                                });
                                            }
                                        });
                                    }
                                </script>

                            </div>
                        </div>
                        @endif
                    </div>

                    <x-kolaborator-claim-banner module="publikasi" :kolaborator="$kolaborator" :owner-name="$publikasi->nama_dosen ?? '-'" />

                    <div class="space-y-2">
                        <!-- User Kolaborasi -->
                        @if ($kolaborator->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Anda belum menambahkan kolaborator.
                            </div>
                        @else
                            @foreach ($kolaborator as $data)
                                <div class="flex items-center gap-4 w-full p-4 bg-gray-100 rounded-lg shadow-lg">
                                    <!-- Foto Profil -->
                                    <x-comment-avatar :foto="$data->dosen?->foto_profile" :nama="$data->dosen?->nama_lengkap ?? 'Pengguna'" />
                                    <div class="flex justify-between w-full items-center gap-2">
                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                            <p class="text-gray-900 font-medium text-sm" style="margin: 0;">{{ $data->dosen?->nama_lengkap ?? '-' }}</p>
                                            <x-kolaborator-claim-badge :status="$data->claim_status ?? 'claimed'" :note="$data->claim_note ?? null" />
                                        </div>
                                        <!-- Button Delete -->
                                        @if (Auth::user()->role === 'admin' || (int) $publikasi->dosen_id === (int) Auth::user()->dosen?->id)
                                        <button type="button" onclick="deleteKolaborasi('{{ $data->id }}')"
                                            class="relative group flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition"
                                                fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd"
                                                    d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                            <span
                                                class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                Hapus Kolaborasi
                                            </span>
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </main>

    <!--Modal Unggah Bukti Publikasi-->
    <div id="uploadBuktiPublikasiModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Unggah Bukti Publikasi
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="uploadBuktiPublikasiModal">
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
                        <div>
                            <label for="namaFile" class="block mb-2 text-sm font-medium text-gray-900">Nama
                                File</label>
                            <input type="text" name="namaFile" id="namaFile"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukan nama file" required />
                            <p id="helpJudul" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <!-- Upload Bukti Publikasi (Drag & Drop) -->
                        <div class="mb-4">
                            <label class="block mb-2 text-sm font-medium text-gray-900">Unggah Bukti Publikasi</label>

                            <div id="drop-area"
                                class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed border-gray-300 rounded-lg bg-gray-100 hover:border-gray-400 cursor-pointer hover:bg-gray-200 transition">
                                <p class="text-sm text-gray-700 mt-4">Tarik dan letakkan gambar atau file di sini atau
                                    klik untuk unggah</p>
                                <input type="file" id="filePublikasi" accept=".pdf,.jpg,.jpeg,.png" class="hidden"
                                    onchange="handleFiles(this.files)">
                                <button type="button" onclick="document.getElementById('filePublikasi').click()"
                                    class="mt-4 mb-6 text-white bg-[#48A6A7] hover:bg-[#006A71] font-medium rounded px-4 py-1 text-sm">
                                    Pilih File
                                </button>
                            </div>
                            <p id="helpFilePublikasi" class="help is-hidden text-xs mt-2 mb-4 text-red-400"></p>
                            <!-- Preview File -->
                            <div id="preview" class="mt-4 space-y-4"></div>
                        </div>

                        <script>
                            const dropArea = document.getElementById('drop-area');
                            const preview = document.getElementById('preview');
                            const fileInputEl = document.getElementById('filePublikasi');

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
                                    $('#helpFilePublikasi').text('').removeClass('is-danger');
                                    handleFiles(files);
                                }
                            });

                            function handleFiles(files) {
                                preview.innerHTML = '';
                                if (!files || files.length === 0) return;

                                if (window.validasiBerkasBukti) {
                                    const galat = window.validasiBerkasBukti(files[0]);
                                    if (galat) {
                                        fileInputEl.value = '';
                                        Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                                        return;
                                    }
                                }

                                const namaFileInput = document.getElementById('namaFile');
                                if (namaFileInput && (!namaFileInput.value || namaFileInput.value.trim() === '')) {
                                    namaFileInput.value = files[0].name.replace(/\.[^/.]+$/, "");
                                }
                                $('#helpFilePublikasi').text('').removeClass('is-danger');

                                                                    function beriAnimasiProgressFile(targetItem) {
                                        const pWrap = document.createElement('div');
                                        pWrap.className = 'mt-3 pt-2 border-t border-gray-100';
                                        pWrap.innerHTML = `
                                            <div class="flex items-center justify-between text-xs mb-1">
                                                <span class="prog-label flex items-center gap-1 font-medium text-gray-500" style="font-size: 11px;">
                                                    <svg class="animate-spin" style="width: 13px; height: 13px; color: #10B981; display: inline-block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                    </svg>
                                                    Mengunggah file...
                                                </span>
                                                <span class="prog-val font-bold" style="color: #10B981; font-size: 11px;">0%</span>
                                            </div>
                                            <div class="w-full bg-gray-200 rounded-full overflow-hidden" style="height: 8px; background-color: #E5E7EB; border-radius: 9999px;">
                                                <div class="prog-fill" style="width: 0%; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #34D399, #10B981, #059669); transition: width 0.1s ease-out;"></div>
                                            </div>
                                        `;
                                        targetItem.appendChild(pWrap);
                                        const pFill = pWrap.querySelector('.prog-fill');
                                        const pVal = pWrap.querySelector('.prog-val');
                                        const pLbl = pWrap.querySelector('.prog-label');

                                        let p = 0;
                                        const timer = setInterval(() => {
                                            p += Math.floor(Math.random() * 7) + 4;
                                            if (p >= 100) {
                                                p = 100;
                                                clearInterval(timer);
                                                pFill.style.width = '100%';
                                                pVal.textContent = '100%';
                                                setTimeout(() => {
                                                    pLbl.innerHTML = '<span class="font-semibold flex items-center gap-1" style="color: #059669;"><svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>File berhasil diunggah</span>';
                                                    pVal.textContent = '';
                                                }, 250);
                                            } else {
                                                pFill.style.width = p + '%';
                                                pVal.textContent = p + '%';
                                            }
                                        }, 35);
                                    }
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
                                            beriAnimasiProgressFile(fileItem);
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
                                        beriAnimasiProgressFile(fileItem);
                                        preview.appendChild(fileItem);
                                    }
                                }
                            }
                        </script>

                    </form>
                </div>
                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="uploadFilePublikasi('{{ $publikasi->id }}')"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Unggah Bukti Publikasi
                    </button>
                    <button data-modal-hide="uploadBuktiPublikasiModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
