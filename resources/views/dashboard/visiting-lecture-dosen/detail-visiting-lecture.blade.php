<x-header></x-header>

<script>
    function ubahVisitingLecture(id) {
        if ($('#btnUbahVisitingLecture').is(':disabled') || $('#judul_kegiatan').prop('disabled')) {
            return;
        }

        let judul_kegiatan    = $("#judul_kegiatan").val();
        let institusi_tujuan  = $("#institusi_tujuan").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let topik             = $("#topik").val();
        let tahun_kegiatan    = $("#tahun_kegiatan").val();

        if (judul_kegiatan == "" || institusi_tujuan == "" || tingkat_rekognisi == "" || topik == "" || tahun_kegiatan == "") {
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
            url: "{{ route('update.visiting-lecture') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id: id,
                judul_kegiatan: judul_kegiatan,
                institusi_tujuan: institusi_tujuan,
                tingkat_rekognisi: tingkat_rekognisi,
                topik: topik,
                tahun_kegiatan: tahun_kegiatan,
                status: "Draft",
                custom_fields: window.collectDynamicCustomFieldsObject ? window.collectDynamicCustomFieldsObject() : {},
                custom_fields_present: 1,
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data visiting lecture berhasil diubah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: xhr.responseJSON?.message || "Gagal mengubah data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function ajukanVisitingLecture(id) {
        let judul_kegiatan    = $("#judul_kegiatan").val();
        let institusi_tujuan  = $("#institusi_tujuan").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let topik             = $("#topik").val();
        let tahun_kegiatan    = $("#tahun_kegiatan").val();

        if (judul_kegiatan == "" || institusi_tujuan == "" || tingkat_rekognisi == "" || topik == "" || tahun_kegiatan == "") {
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
            url: "{{ route('update.visiting-lecture') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id: id,
                judul_kegiatan: judul_kegiatan,
                institusi_tujuan: institusi_tujuan,
                tingkat_rekognisi: tingkat_rekognisi,
                topik: topik,
                tahun_kegiatan: tahun_kegiatan,
                status: "Diajukan",
                custom_fields: window.collectDynamicCustomFieldsObject ? window.collectDynamicCustomFieldsObject() : {},
                custom_fields_present: 1,
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Visiting lecture telah diajukan mohon menunggu notifikasi dari admin!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: xhr.responseJSON?.message || "Gagal mengajukan data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function setujuiVisitingLecture(id) {
        let judul_kegiatan    = $("#judul_kegiatan").val();
        let institusi_tujuan  = $("#institusi_tujuan").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let topik             = $("#topik").val();
        let tahun_kegiatan    = $("#tahun_kegiatan").val();

        if (judul_kegiatan == "" || institusi_tujuan == "" || tingkat_rekognisi == "" || topik == "" || tahun_kegiatan == "") {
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
            url: "{{ route('update.visiting-lecture') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id: id,
                judul_kegiatan: judul_kegiatan,
                institusi_tujuan: institusi_tujuan,
                tingkat_rekognisi: tingkat_rekognisi,
                topik: topik,
                tahun_kegiatan: tahun_kegiatan,
                status: "Disetujui",
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Visiting lecture telah disetujui!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: xhr.responseJSON?.message || "Gagal menyetujui data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function tolakVisitingLecture(id) {
        let judul_kegiatan    = $("#judul_kegiatan").val();
        let institusi_tujuan  = $("#institusi_tujuan").val();
        let tingkat_rekognisi = $("#tingkat_rekognisi").val();
        let topik             = $("#topik").val();
        let tahun_kegiatan    = $("#tahun_kegiatan").val();

        if (judul_kegiatan == "" || institusi_tujuan == "" || tingkat_rekognisi == "" || topik == "" || tahun_kegiatan == "") {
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

        konfirmasiPenolakanRekognisi('Konfirmasi Penolakan Visiting Lecture').then(function (alasanPenolakan) {
            if (!alasanPenolakan) return;
            $.ajax({
                type: "POST",
                url: "{{ route('update.visiting-lecture') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: id,
                    judul_kegiatan: judul_kegiatan,
                    institusi_tujuan: institusi_tujuan,
                    tingkat_rekognisi: tingkat_rekognisi,
                    topik: topik,
                    tahun_kegiatan: tahun_kegiatan,
                    status: "Ditolak",
                    alasan_penolakan: alasanPenolakan,
                },
                success: function(response) {
                    Swal.fire({
                        title: "Berhasil",
                        text: "Visiting lecture telah ditolak!",
                        icon: "success",
                        confirmButtonText: "Oke",
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        title: "Gagal",
                        text: xhr.responseJSON?.message || "Gagal menolak data.",
                        icon: "error",
                        confirmButtonText: "Oke",
                    });
                }
            });
        });
    }

    function uploadFileVisitingLecture(visiting_lecture_id) {
        let namaFile = $('#namaFile').val();
        let fileInput = $('#fileVisitingLecture')[0];
        let file = fileInput.files[0];

        if (namaFile === "") {
            $("#helpJudul")
                .text("Silahkan masukkan nama file!")
                .removeClass("is-safe")
                .addClass("is-danger");
            $("#namaFile").focus();
            return;
        }

        $("#helpJudul").text("").removeClass("is-danger");

        if (!file) {
            $("#helpFileVisitingLecture")
                .text("Silahkan pilih file terlebih dahulu!")
                .removeClass("is-safe")
                .addClass("is-danger");
            return;
        }

        $("#helpFileVisitingLecture").text("").removeClass("is-danger");

        if (window.validasiBerkasBukti) {
            const galat = window.validasiBerkasBukti(file);
            if (galat) {
                Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                return;
            }
        }

        let formData = new FormData();
        formData.append('_token', "{{ csrf_token() }}");
        formData.append('namaFile', namaFile);
        formData.append('visiting_lecture_id', visiting_lecture_id);
        formData.append('file', file);

        $.ajax({
            type: "POST",
            url: "{{ route('upload.file.visiting-lecture') }}",
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti visiting lecture berhasil diunggah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                if (window.tampilkanGagalUnggah) {
                    window.tampilkanGagalUnggah(xhr, function () { uploadFileVisitingLecture(visiting_lecture_id); });
                } else {
                    Swal.fire({
                        title: "Gagal",
                        text: xhr.responseJSON?.message || "Terjadi kesalahan saat mengunggah file.",
                        icon: "error",
                        confirmButtonText: "Coba Lagi",
                    });
                }
            }
        });
    }

    function hapusFileVisitingLecture(file_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus file bukti ini?').then(function (ok) {
            if (ok) hapusFileVisitingLectureProses(file_id);
        });
    }

    function hapusFileVisitingLectureProses(file_id) {
        $.ajax({
            type: "DELETE",
            url: `/delete-file-visiting-lecture/${file_id}`,
            headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
            data: { _token: "{{ csrf_token() }}" },
            success: function() {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti visiting lecture berhasil dihapus!",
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
                    title: "Gagal",
                    text: xhr.responseText || "Gagal menghapus file.",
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

        <x-navbar title="Detail Visiting Lecture" description="Pantau dan kelola kegiatan visiting lecture dari {{ $visitingLecture->nama_dosen }}" />

        {{-- Tombol Kembali ke Halaman Sebelumnya --}}
        @php
            $isFromDashboard = request()->query('from') === 'dashboard';
            $backUrl = $isFromDashboard ? route('home') : route('visiting-lecture.index');
            $backLabel = $isFromDashboard ? 'Kembali ke Dashboard' : 'Kembali ke Daftar Visiting Lecture';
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
            <!-- Layout 70% (Kiri) -->
            <div class="bg-white w-full lg:w-[70%] p-6 shadow rounded overflow-y-auto h-full">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-y-3 mb-4">
                    @php
                        $status = $visitingLecture->status;
                        $warnaBorder = match ($status) {
                            'Draft'     => '#457B9D',
                            'Diajukan'  => '#F4A261',
                            'Ditolak'   => '#DC2626',
                            'Disetujui', 'Diterima' => '#006A71',
                            default     => '#EF4444',
                        };
                        $warnaTeks = $warnaBorder;
                    @endphp

                    <div class="flex gap-4">
                        <h1 class="text-md py-1 font-semibold text-gray-900">Status Visiting Lecture</h1>
                        <div class="px-8 py-1 rounded-md" style="border: 2px solid {{ $warnaBorder }}">
                            <p class="text-sm font-medium" style="color: {{ $warnaTeks }}">{{ $status }}</p>
                        </div>
                    </div>

                    <!-- Tombol Edit Visiting Lecture -->
                    <button type="button" onclick="addEdit()"
                        class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] transition duration-300 w-full md:w-auto hover:underline">
                        <!-- Icon Edit (Pencil) -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z" />
                        </svg>
                        Edit Visiting Lecture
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

                <!-- Form Isian Visiting Lecture (Struktur 2 Kolom Persis Rekognisi) -->
                <div class="mt-6">
                    <form class="space-y-4" action="#">
                        <div class="flex flex-col md:flex-row gap-4">
                            <!-- Kolom Kiri -->
                            <div class="w-full md:w-1/2 space-y-4">
                                <!-- 1. Judul Kegiatan -->
                                <div>
                                    <label for="judul_kegiatan"
                                        class="block mb-2 text-sm font-medium text-gray-900">Judul Kegiatan</label>
                                    <input type="text" name="judul_kegiatan" id="judul_kegiatan"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan judul kegiatan visiting lecture"
                                        value="{{ $visitingLecture->judul_kegiatan }}" required disabled />
                                </div>

                                <!-- 2. Institusi Tujuan -->
                                <div>
                                    <label for="institusi_tujuan"
                                        class="block mb-2 text-sm font-medium text-gray-900">Institusi Tujuan</label>
                                    <input type="text" name="institusi_tujuan" id="institusi_tujuan"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan institusi / universitas tujuan"
                                        value="{{ $visitingLecture->institusi_tujuan }}" required disabled />
                                </div>

                                <!-- 3. Tingkat Rekognisi -->
                                <div>
                                    <label for="tingkat_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">Tingkat Rekognisi</label>
                                    <div style="position:relative;">
                                        <select id="tingkat_rekognisi" name="tingkat_rekognisi"
                                            style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                            class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer"
                                            required disabled>
                                            <option value="" disabled {{ empty($visitingLecture->tingkat_rekognisi) ? 'selected' : '' }}>Pilih Tingkat Rekognisi</option>
                                            <option value="Internasional" {{ $visitingLecture->tingkat_rekognisi == 'Internasional' ? 'selected' : '' }}>Internasional</option>
                                            <option value="Nasional" {{ $visitingLecture->tingkat_rekognisi == 'Nasional' ? 'selected' : '' }}>Nasional</option>
                                            <option value="Regional" {{ $visitingLecture->tingkat_rekognisi == 'Regional' ? 'selected' : '' }}>Regional</option>
                                            <option value="Lokal" {{ $visitingLecture->tingkat_rekognisi == 'Lokal' ? 'selected' : '' }}>Lokal</option>
                                        </select>
                                        <svg id="tingkat_rekognisi_chevron" style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan -->
                            <div class="w-full md:w-1/2 space-y-4">
                                <!-- 4. Topik yang Disampaikan -->
                                <div>
                                    <label for="topik"
                                        class="block mb-2 text-sm font-medium text-gray-900">Topik yang Disampaikan</label>
                                    <textarea name="topik" id="topik"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 h-32 resize-none"
                                        placeholder="Masukkan materi / topik yang disampaikan" required disabled>{{ $visitingLecture->topik }}</textarea>
                                </div>

                                <!-- 5. Tahun Kegiatan -->
                                <div>
                                    <label for="tahun_kegiatan" class="block mb-2 text-sm font-medium text-gray-900">Tahun Kegiatan</label>
                                    <input type="number" name="tahun_kegiatan" id="tahun_kegiatan"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        value="{{ $visitingLecture->tahun_kegiatan }}" placeholder="Masukkan tahun kegiatan"
                                        min="2000" max="2099" required disabled />
                                </div>
                            </div>
                        </div>
                        @if (isset($customFields) && $customFields->isNotEmpty())
                            <div class="pt-4 border-t border-gray-200">
                                <h2 class="text-sm font-semibold text-[#006A71] mb-3">Informasi Tambahan Visiting Lecturer</h2>
                                <x-dynamic-custom-fields :fields="$customFields" :values="$customValues ?? collect()" mode="edit" :disabled="true" />
                            </div>
                        @endif
                        <x-dynamic-archived-values :archivedValues="$archivedCustomValues ?? collect()" />
                    </form>
                </div>

                <!-- Bagian Bukti Kegiatan (Struktur Identik Bukti Rekognisi) -->
                <div class="mt-12 border-t-2 border-gray-300">
                    <div class="flex items-center justify-between mb-4 mt-6">
                        <h1 class="text-xl font-semibold text-gray-900">Bukti Visiting Lecture</h1>
                        <!-- Tombol Unggah Bukti -->
                        <button data-modal-target="uploadBuktiVisitingLectureModal"
                            data-modal-toggle="uploadBuktiVisitingLectureModal" type="button"
                            class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] transition duration-300 w-full md:w-auto hover:underline">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                            </svg>
                            Unggah Bukti
                        </button>
                    </div>

                    <div class="mt-4 space-y-5">
                        <p class="text-sm text-gray-500">Unggah bukti visiting lecture yang telah dilakukan. Pastikan file yang diunggah sesuai dengan format yang ditentukan.</p>

                        <!-- Kartu Bukti Visiting Lecture -->
                        @if ($fileVisitingLecture->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Anda belum mengunggah bukti visiting lecture.
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                @foreach ($fileVisitingLecture as $file)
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

                                        $formattedSize = \App\Services\FileSizeService::formatForRecord($file->file_path, $file->size ?? null);
                                    @endphp

                                    @php $displayFileName = preg_replace('/-\d{9,11}(\.[^.]+)$/', '$1', $file->nama_file); @endphp
                                    <div style="min-width: 0; overflow: hidden;" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100 min-w-0 overflow-hidden">
                                        <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                                            <img src="{{ $icon }}" alt="File Icon" class="w-12 h-12 object-contain"
                                                onerror="this.onerror=null; this.src='{{ asset('assets/images/icons/icon-file.svg') }}';">
                                        </div>
                                        <div class="flex flex-col items-start w-full min-w-0" style="min-width: 0;">
                                            <h3 class="text-sm text-gray-800 mb-2 text-start font-medium truncate w-full"
                                                title="{{ $displayFileName }}"
                                                style="display: block; width: 100%; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                {{ $displayFileName }}
                                            </h3>
                                            <p class="text-sm text-gray-600">Type: {{ $tipe }}</p>
                                            <p class="text-sm text-gray-600 mb-4">Size: {{ $formattedSize }}</p>
                                        </div>

                                        <div class="flex gap-4">
                                            <!-- Tombol Hapus -->
                                            <button type="button" onclick="hapusFileVisitingLecture('{{ $file->id }}')"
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

                                            <!-- Tombol Download -->
                                            <a href="{{ route('download.file.visiting-lecture', $file->id) }}"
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

                        <!-- Tombol Aksi di Bawah Form (Identik dengan Detail Rekognisi) -->
                        <div class="flex flex-wrap items-center justify-start gap-4 mt-6">
                            <button type="button" id="btnUbahVisitingLecture" disabled onclick="ubahVisitingLecture('{{ $visitingLecture->id }}')"
                                class="cursor-not-allowed opacity-50 bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                                Ubah Visiting Lecture
                            </button>
                            @if ($visitingLecture->status != 'Diajukan')
                                <button type="button" onclick="ajukanVisitingLecture('{{ $visitingLecture->id }}')"
                                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Ajukan Visiting Lecture
                                </button>
                            @endif
                            @if (Auth::user()->isVerifier() && $visitingLecture->status != 'Draft')
                                <button type="button" onclick="setujuiVisitingLecture('{{ $visitingLecture->id }}')"
                                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Setujui Visiting Lecture
                                </button>
                                <button type="button" onclick="tolakVisitingLecture('{{ $visitingLecture->id }}')"
                                    class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Tolak Visiting Lecture
                                </button>
                            @endif
                        </div>

                    </div>
                </div>

            </div>

            <!-- Layout 30% (Kanan: Komentar & Kolaborasi Atas-Bawah Identik Detail Rekognisi) -->
            <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full">
                <x-collapsible-status-pengajuan
                    :status="$visitingLecture->status"
                    :nama-dosen="$visitingLecture->nama_dosen"
                    kategori="Visiting Lecture"
                    :tahun="$visitingLecture->tahun_kegiatan"
                    :created-at="$visitingLecture->created_at"
                    :updated-at="$visitingLecture->updated_at"
                    panel-id="legacyStatusPengajuanVisitingLecture" />

                <!-- Kartu Komentar (50% tinggi) -->
                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Komentar</p>

                        <!-- Tombol tambah komentar dengan dropdown -->
                        <div class="relative group">
                            @if (Auth::user()->isVerifier())
                                <button id="dropdownKomentarButton" data-dropdown-toggle="dropdownKomentar"
                                    class="flex items-center justify-center w-10 h-10 transition">
                                    <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                                        fill="currentColor" viewBox="0 0 20 20">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                            stroke-width="2" d="M5 12h14m-7 7V5" />
                                    </svg>
                                </button>
                            @endif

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
                                    <button type="button" onclick="addKomentar('{{ $visitingLecture->id }}')"
                                        class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Kirim Komentar
                                    </button>
                                </form>
                                <script>
                                    function addKomentar(visiting_lecture_id) {
                                        let komentar = $('#komentar').val();

                                        if (komentar == "") {
                                            $("#helpKomentar")
                                                .text("Silahkan masukkan komentar!")
                                                .removeClass("is-safe")
                                                .addClass("is-danger");
                                            $("#komentar").focus();
                                            return;
                                        }

                                        $("#helpKomentar").text("").removeClass("is-danger");

                                        $.ajax({
                                            url: "{{ route('add.komentar.visiting-lecture') }}",
                                            type: 'POST',
                                            data: {
                                                isi_komentar: komentar,
                                                visiting_lecture_id: visiting_lecture_id,
                                                _token: '{{ csrf_token() }}'
                                            },
                                            success: function() {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Berhasil',
                                                    text: 'Komentar berhasil ditambahkan!',
                                                }).then(() => {
                                                    location.reload();
                                                });
                                            },
                                            error: function(xhr) {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error',
                                                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan komentar!',
                                                });
                                            }
                                        });
                                    }
                                </script>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @if ($komentarVisitingLecture->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Belum ada komentar.
                            </div>
                        @else
                            @foreach ($komentarVisitingLecture as $data)
                                <div class="bg-gray-100 p-4 rounded-lg shadow-md max-w-md w-full {{ $data->is_alasan_penolakan ? 'border-l-4 border-red-500' : '' }}">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center gap-3">
                                            <x-comment-avatar :foto="$data->foto_profile" :nama="$data->nama_lengkap" />
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-sm font-semibold text-gray-800">{{ $data->nama_lengkap }}</p>
                                                    <x-comment-role-badge :user="$data->user" />
                                                    @if ($data->is_alasan_penolakan)
                                                        <x-rejection-badge />
                                                    @endif
                                                </div>
                                                <p class="text-xs text-gray-500">{{ $data->created_at ? $data->created_at->format('d M Y, H:i') : '-' }}</p>
                                            </div>
                                        </div>
                                        @if (Auth::user()->isVerifier())
                                            <x-comment-actions onclick="deleteKomentar('{{ $data->id }}')" />
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-800 mb-1">{{ $data->komentar }}</p>
                                </div>
                            @endforeach
                        @endif

                        <script>
                            function deleteKomentar(komentar_id) {
                                konfirmasiHapus('Apakah Anda yakin ingin menghapus komentar ini?').then(function (ok) {
                                    if (ok) deleteKomentarProses(komentar_id);
                                });
                            }

                            function deleteKomentarProses(komentar_id) {
                                $.ajax({
                                    url: `/delete-komentar-visiting-lecture/${komentar_id}`,
                                    type: 'GET',
                                    data: { _token: '{{ csrf_token() }}' },
                                    success: function() {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Berhasil',
                                            text: 'Komentar berhasil dihapus!',
                                        }).then(() => {
                                            location.reload();
                                        });
                                    },
                                    error: function() {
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

                <!-- Kartu Kolaborasi (50% tinggi) -->
                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Kolaborasi</p>

                        <!-- Tombol tambah kolaborasi -->
                        @if (Auth::user()->role === 'admin' || (int) $visitingLecture->dosen_id === (int) Auth::user()->dosen?->id)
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

                            <span
                                class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Tambah Kolaborator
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
                                            @if ($itemDosen->id != $visitingLecture->dosen_id)
                                                <option value="{{ $itemDosen->id }}">{{ $itemDosen->nama_lengkap }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <p id="helpKolaborator" class="help is-hidden text-xs mb-4 text-red-400"></p>
                                    <button type="button" onclick="addKolaborasi('{{ $visitingLecture->id }}')"
                                        class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Tambah Kolaborasi
                                    </button>
                                </form>
                                <script>
                                    function addKolaborasi(visiting_lecture_id) {
                                        let dosen_id = $('#dosen_kolaborator').val();

                                        if (dosen_id == "") {
                                            $("#helpKolaborator")
                                                .text("Silahkan pilih dosen!")
                                                .removeClass("is-safe")
                                                .addClass("is-danger");
                                            $("#dosen_kolaborator").focus();
                                            return;
                                        }

                                        $("#helpKolaborator").text("").removeClass("is-danger");

                                        $.ajax({
                                            url: "{{ route('add.kolaborasi.visiting-lecture') }}",
                                            type: 'POST',
                                            data: {
                                                dosen_id: dosen_id,
                                                visiting_lecture_id: visiting_lecture_id,
                                                _token: '{{ csrf_token() }}'
                                            },
                                            success: function() {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Berhasil',
                                                    text: 'Kolaborasi berhasil ditambahkan!',
                                                }).then(() => {
                                                    location.reload();
                                                });
                                            },
                                            error: function(xhr) {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error',
                                                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan kolaborasi!',
                                                });
                                            }
                                        });
                                    }

                                    function deleteKolaborasi(kolaborasi_id) {
                                        konfirmasiHapus('Apakah Anda yakin ingin menghapus kolaborasi ini?').then(function (ok) {
                                            if (ok) deleteKolaborasiProses(kolaborasi_id);
                                        });
                                    }

                                    function deleteKolaborasiProses(kolaborasi_id) {
                                        $.ajax({
                                            url: `/delete-kolaborasi-visiting-lecture/${kolaborasi_id}`,
                                            type: 'GET',
                                            data: { _token: '{{ csrf_token() }}' },
                                            success: function() {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Berhasil',
                                                    text: 'Kolaborasi berhasil dihapus!',
                                                }).then(() => {
                                                    location.reload();
                                                });
                                            },
                                            error: function() {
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

                    <x-kolaborator-claim-banner module="visiting_lecture" :kolaborator="$kolaborator" :owner-name="$visitingLecture->nama_dosen ?? '-'" />

                    <div class="space-y-2">
                        @if ($kolaborator->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Anda belum menambahkan kolaborator.
                            </div>
                        @else
                            @foreach ($kolaborator as $data)
                                <div class="flex items-center gap-4 w-full p-4 bg-gray-100 rounded-lg shadow-lg">
                                    <x-comment-avatar :foto="$data->dosen?->foto_profile" :nama="$data->dosen?->nama_lengkap ?? 'Pengguna'" />
                                    <div class="flex justify-between w-full items-center gap-2">
                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                            <p class="text-gray-900 font-medium text-sm" style="margin: 0;">{{ $data->dosen?->nama_lengkap ?? '-' }}</p>
                                            <x-kolaborator-claim-badge :status="$data->claim_status ?? 'claimed'" :note="$data->claim_note ?? null" />
                                        </div>
                                        @if (Auth::user()->role === 'admin' || (int) $visitingLecture->dosen_id === (int) Auth::user()->dosen?->id)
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

    <!-- Modal Unggah Bukti Visiting Lecture (Struktur Identik Modal Unggah Bukti Rekognisi) -->
    <div id="uploadBuktiVisitingLectureModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Unggah Bukti Visiting Lecture
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="uploadBuktiVisitingLectureModal">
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
                            <label for="namaFile" class="block mb-2 text-sm font-medium text-gray-900">Nama File</label>
                            <input type="text" name="namaFile" id="namaFile"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukkan nama file" required />
                            <p id="helpJudul" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>

                        <!-- Upload Bukti Visiting Lecture (Drag & Drop) -->
                        <div class="mb-4">
                            <label class="block mb-2 text-sm font-medium text-gray-900">Unggah Bukti</label>

                            <div id="drop-area-vl"
                                class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed border-gray-300 rounded-lg bg-gray-100 hover:border-gray-400 cursor-pointer hover:bg-gray-200 transition">
                                <p class="text-sm text-gray-700 mt-4">Tarik dan letakkan gambar atau file di sini atau klik untuk unggah</p>
                                <input type="file" id="fileVisitingLecture" accept=".pdf,.jpg,.jpeg,.png" class="hidden"
                                    onchange="handleFilesVL(this.files)">
                                <button type="button" onclick="document.getElementById('fileVisitingLecture').click()"
                                    class="mt-4 mb-6 text-white bg-[#48A6A7] hover:bg-[#006A71] font-medium rounded px-4 py-1 text-sm">
                                    Pilih File
                                </button>
                            </div>
                            <p id="helpFileVisitingLecture" class="help is-hidden text-xs mt-2 mb-4 text-red-400"></p>
                            <!-- Preview File -->
                            <div id="preview-vl" class="mt-4 space-y-4"></div>
                        </div>

                        <script>
                            const dropAreaVL = document.getElementById('drop-area-vl');
                            const previewVL = document.getElementById('preview-vl');
                            const fileInputVL = document.getElementById('fileVisitingLecture');

                            dropAreaVL.addEventListener('click', (e) => {
                                if (e.target.tagName !== 'BUTTON' && !e.target.closest('button') && !e.target.closest('#preview-vl')) {
                                    fileInputVL.click();
                                }
                            });

                            dropAreaVL.addEventListener('dragover', (e) => {
                                e.preventDefault();
                                dropAreaVL.classList.add('bg-gray-200');
                            });

                            dropAreaVL.addEventListener('dragleave', () => {
                                dropAreaVL.classList.remove('bg-gray-200');
                            });

                            dropAreaVL.addEventListener('drop', (e) => {
                                e.preventDefault();
                                dropAreaVL.classList.remove('bg-gray-200');
                                const files = e.dataTransfer.files;
                                if (files && files.length > 0) {
                                    try {
                                        fileInputVL.files = files;
                                    } catch (err) {
                                        const dt = new DataTransfer();
                                        for (let i = 0; i < files.length; i++) {
                                            dt.items.add(files[i]);
                                        }
                                        fileInputVL.files = dt.files;
                                    }
                                    handleFilesVL(files);
                                }
                            });

                            function handleFilesVL(files) {
                                previewVL.innerHTML = '';
                                const file = files[0];
                                if (!file) return;

                                if (window.validasiBerkasBukti) {
                                    const galat = window.validasiBerkasBukti(file);
                                    if (galat) {
                                        fileInputVL.value = '';
                                        Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                                        return;
                                    }
                                }

                                const namaFileInput = document.getElementById('namaFile');
                                if (namaFileInput && (!namaFileInput.value || namaFileInput.value.trim() === '')) {
                                    namaFileInput.value = file.name.replace(/\.[^/.]+$/, "");
                                }
                                $('#helpJudul').text('').removeClass('is-danger');
                                $('#helpFileVisitingLecture').text('').removeClass('is-danger');

                                const fileItem = document.createElement('div');
                                fileItem.className = 'flex items-center justify-between p-2 bg-gray-50 border rounded-lg';
                                fileItem.innerHTML = `
                                    <div class="flex items-center gap-2">
                                        <svg class="w-6 h-6 text-[#48A6A7]" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"/>
                                        </svg>
                                        <span class="text-sm text-gray-700 preview-name"></span>
                                    </div>
                                    <button type="button" class="text-red-500 hover:text-red-700 text-sm font-semibold btn-hapus-preview">Hapus</button>
                                `;
                                fileItem.querySelector('.preview-name').textContent = file.name;
                                fileItem.querySelector('.btn-hapus-preview').onclick = () => { previewVL.innerHTML = ''; fileInputVL.value = ''; };
                                previewVL.appendChild(fileItem);
                            }
                        </script>

                        <!-- Modal footer -->
                        <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                            <button type="button" onclick="uploadFileVisitingLecture('{{ $visitingLecture->id }}')"
                                class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                                Unggah Bukti
                            </button>
                            <button data-modal-hide="uploadBuktiVisitingLectureModal" type="button"
                                class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
