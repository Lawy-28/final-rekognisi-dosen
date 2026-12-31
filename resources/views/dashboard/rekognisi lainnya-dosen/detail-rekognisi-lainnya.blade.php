<x-header></x-header>
@include('components.upload-helper')

<script>
    /* ── Edit mode ── */
    window.addEdit = function () {
        $('input:disabled, textarea:disabled, select:disabled, button:disabled').each(function () { $(this).removeAttr('disabled'); });
        $('input, textarea, select, button').removeClass('cursor-not-allowed opacity-50');
    };

    /* ── Update data / status ── */
    function kirimUpdateRekognisiLainnya(id, statusBaru) {
        if (statusBaru === 'Draft' && ($('#btnUbah').is(':disabled') || $('#judul_rekognisi').prop('disabled'))) {
            return;
        }

        let judul         = $('#judul_rekognisi').val();
        let tahun         = $('#tahun_rekognisi').val();
        let tingkat       = $('#tingkat_rekognisi').val();
        let penyelenggara = $('#penyelenggara_rekognisi').val();

        if (!judul || !tahun) {
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Judul dan tahun rekognisi wajib diisi.' });
            return;
        }

        const kirimRequest = function (alasanPenolakan) {
            const payload = {
                _token:                   '{{ csrf_token() }}',
                judul_rekognisi:          judul,
                tahun_rekognisi:          tahun,
                tingkat_rekognisi:        tingkat,
                penyelenggara_rekognisi:  penyelenggara,
                status:                   statusBaru,
                custom_fields:            window.collectDynamicCustomFieldsObject ? window.collectDynamicCustomFieldsObject() : {},
                custom_fields_present:    1,
            };
            if (statusBaru === 'Ditolak') {
                payload.alasan_penolakan = alasanPenolakan;
            }

            $.ajax({
                type: 'POST',
                url:  `/rekognisi-lainnya/${id}/update`,
                data: payload,
                success: function () {
                    const pesanMap = {
                        Draft:     'Data rekognisi berhasil diubah!',
                        Diajukan:  'Rekognisi lainnya telah diajukan. Mohon tunggu notifikasi dari admin!',
                        Disetujui: 'Rekognisi lainnya telah disetujui!',
                        Ditolak:   'Rekognisi lainnya telah ditolak!',
                    };
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: pesanMap[statusBaru] || 'Berhasil.' })
                        .then(() => window.location.reload());
                },
                error: function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Terjadi kesalahan.' });
                }
            });
        };

        if (statusBaru === 'Ditolak') {
            konfirmasiPenolakanRekognisi('Konfirmasi Penolakan Rekognisi Lainnya').then(function (alasanPenolakan) {
                if (!alasanPenolakan) return;
                kirimRequest(alasanPenolakan);
            });
            return;
        }

        kirimRequest(null);
    }

    /* ── Komentar ── */
    function addKomentarRekognisiLainnya(id) {
        let komentar = $('#inputKomentar').val();
        if (!komentar) {
            $('#helpKomentar').text('Silakan masukkan komentar!');
            $('#inputKomentar').focus();
            return;
        }
        $('#helpKomentar').text('');

        $.ajax({
            url:  `/rekognisi-lainnya/${id}/komentar`,
            type: 'POST',
            data: { komentar: komentar, _token: '{{ csrf_token() }}' },
            success: function () {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Komentar berhasil ditambahkan!' })
                    .then(() => location.reload());
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan komentar!';
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            }
        });
    }

    function hapusKomentarRekognisiLainnya(kid) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus komentar ini?').then(function (ok) { if (ok) hapusKomentarRekognisiLainnyaProses(kid); });
    }

    function hapusKomentarRekognisiLainnyaProses(kid) {
        $.ajax({
            url:  `/rekognisi-lainnya/komentar/${kid}/hapus`,
            type: 'GET',
            data: { _token: '{{ csrf_token() }}' },
            success: function () {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Komentar berhasil dihapus!' })
                    .then(() => location.reload());
            },
            error: function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan saat menghapus komentar!' });
            }
        });
    }

    /* ── Kolaborasi ── */
    function tambahKolaborasiRekognisiLainnya(rekId) {
        let dosenId = $('#dosen_kolaborator').val();

        if (!dosenId) {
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
            url:  `/rekognisi-lainnya/${rekId}/kolaborasi`,
            type: 'POST',
            data: { dosen_id: dosenId, _token: '{{ csrf_token() }}' },
            success: function () {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Kolaborator berhasil ditambahkan!' })
                    .then(() => location.reload());
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || 'Terjadi kesalahan!';
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            }
        });
    }

    function hapusKolaborasiRekognisiLainnya(kid) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus kolaborator ini?').then(function (ok) { if (ok) hapusKolaborasiRekognisiLainnyaProses(kid); });
    }

    function hapusKolaborasiRekognisiLainnyaProses(kid) {
        $.ajax({
            url:  `/rekognisi-lainnya/kolaborasi/${kid}/hapus`,
            type: 'GET',
            data: { _token: '{{ csrf_token() }}' },
            success: function () {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Kolaborator berhasil dihapus!' })
                    .then(() => location.reload());
            },
            error: function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan saat menghapus kolaborator!' });
            }
        });
    }

    /* ── Upload Bukti ── */
    function uploadBuktiRekognisiLainnya(id) {
        let fileInput = document.getElementById('fileBuktiTambahan');
        if (!fileInput || fileInput.files.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Silakan pilih file terlebih dahulu.' });
            return;
        }

        const galatBerkas = validasiBerkasBukti(fileInput.files[0]);
        if (galatBerkas) {
            Swal.fire({ icon: 'error', title: galatBerkas.title, text: galatBerkas.text, confirmButtonText: 'Oke' });
            return;
        }

        let fd = new FormData();
        fd.append('_token',          '{{ csrf_token() }}');
        fd.append('bukti_rekognisi', fileInput.files[0]);

        $.ajax({
            type:        'POST',
            url:         `/rekognisi-lainnya/${id}/bukti`,
            data:        fd,
            processData: false,
            contentType: false,
            success: function () {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Bukti rekognisi berhasil diunggah!', confirmButtonText: 'Oke' })
                    .then(() => window.location.reload());
            },
            error: function (xhr) {
                tampilkanGagalUnggah(xhr, function () { uploadBuktiRekognisiLainnya(id); });
            }
        });
    }

    /* ── Hapus Bukti ── */
    function hapusBuktiRekognisiLainnya(id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus file bukti ini?').then(function (ok) {
            if (ok) hapusBuktiRekognisiLainnyaProses(id);
        });
    }

    function hapusBuktiRekognisiLainnyaProses(id) {
        $.ajax({
            type: 'DELETE',
            url: `/rekognisi-lainnya/${id}/bukti`,
            data: { _token: '{{ csrf_token() }}' },
            success: function () {
                Swal.fire({
                    title: 'Berhasil',
                    text: 'Bukti rekognisi berhasil dihapus!',
                    icon: 'success',
                    confirmButtonText: 'Oke',
                }).then(() => window.location.reload());
            },
            error: function (xhr) {
                Swal.fire({
                    title: 'Gagal',
                    text: xhr.responseJSON?.message || 'Gagal menghapus file bukti.',
                    icon: 'error',
                    confirmButtonText: 'Oke',
                });
            }
        });
    }

    /* Animasi panah dropdown tingkat rekognisi (> saat tertutup, v saat dibuka) */
    document.addEventListener('DOMContentLoaded', function () {
        const sel = document.getElementById('tingkat_rekognisi');
        const arrow = document.getElementById('tingkat_chevron');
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

    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
          class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Detail Rekognisi Lainnya"
                  description="Pantau dan kelola rekognisi lainnya dari {{ $rekognisiLainnya->nama_dosen }}" />

        {{-- Tombol Kembali ke Halaman Sebelumnya --}}
        @php
            $isFromDashboard = request()->query('from') === 'dashboard';
            $backUrl = $isFromDashboard ? route('home') : route('rekognisi-lainnya.index');
            $backLabel = $isFromDashboard ? 'Kembali ke Dashboard' : 'Kembali ke Daftar Rekognisi Lainnya';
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

        <div class="flex flex-col lg:flex-row gap-4 w-full h-[700px] mt-6">

            {{-- ════════════ PANEL KIRI 70% ════════════ --}}
            <div class="bg-white w-full lg:w-[70%] p-6 shadow rounded overflow-y-auto h-full">

                {{-- Status + Edit --}}
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-y-3 mb-4">
                    @php
                        $st = $rekognisiLainnya->status;
                        $colorMap = ['Draft'=>'#457B9D','Diajukan'=>'#F4A261','Ditolak'=>'#DC2626','Disetujui'=>'#006A71'];
                        $sc = $colorMap[$st] ?? '#000000';
                    @endphp

                    <div class="flex gap-4 items-center">
                        <h1 class="text-md font-semibold text-gray-900">Status Rekognisi</h1>
                        <div class="px-8 py-1 rounded-md" style="border: 2px solid {{ $sc }};">
                            <p class="text-sm font-medium" style="color: {{ $sc }};">{{ $st }}</p>
                        </div>
                    </div>

                    <button type="button" onclick="addEdit()"
                            class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] hover:underline transition duration-300 w-full md:w-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z"/>
                        </svg>
                        Edit Rekognisi
                    </button>
                </div>

                {{-- Form 5 Field --}}
                <div class="mt-6">
                    <form class="space-y-4" action="#">
                        <div class="flex flex-col md:flex-row gap-4">

                            {{-- Kolom Kiri --}}
                            <div class="w-full md:w-1/2 space-y-4">

                                {{-- Judul Rekognisi --}}
                                <div>
                                    <label for="judul_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">Judul Rekognisi</label>
                                    <textarea id="judul_rekognisi" name="judul_rekognisi"
                                              class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 h-28 resize-none"
                                              placeholder="Judul rekognisi" required
                                              disabled>{{ $rekognisiLainnya->judul_rekognisi }}</textarea>
                                </div>

                                {{-- Tahun Rekognisi --}}
                                <div>
                                    <label for="tahun_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">Tahun Rekognisi</label>
                                    <input type="number" id="tahun_rekognisi" name="tahun_rekognisi"
                                           class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                           value="{{ $rekognisiLainnya->tahun_rekognisi }}"
                                           min="2000" max="2099" required disabled/>
                                </div>

                                {{-- Tingkat Rekognisi (Dropdown) --}}
                                <div>
                                    <label for="tingkat_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">Tingkat Rekognisi</label>
                                    <div style="position:relative;">
                                        <select id="tingkat_rekognisi" name="tingkat_rekognisi"
                                                style="-webkit-appearance:none;-moz-appearance:none;appearance:none;background-image:none;"
                                                class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 pr-10 cursor-pointer" disabled>
                                            <option value="" disabled {{ empty($rekognisiLainnya->tingkat_rekognisi) ? 'selected' : '' }}>Pilih Tingkat Rekognisi</option>
                                            <option value="Internasional" {{ $rekognisiLainnya->tingkat_rekognisi == 'Internasional' ? 'selected' : '' }}>Internasional</option>
                                            <option value="Nasional" {{ $rekognisiLainnya->tingkat_rekognisi == 'Nasional' ? 'selected' : '' }}>Nasional</option>
                                            <option value="Regional" {{ $rekognisiLainnya->tingkat_rekognisi == 'Regional' ? 'selected' : '' }}>Regional</option>
                                            <option value="Lokal" {{ $rekognisiLainnya->tingkat_rekognisi == 'Lokal' ? 'selected' : '' }}>Lokal</option>
                                            @if (!in_array($rekognisiLainnya->tingkat_rekognisi, ['Internasional', 'Nasional', 'Regional', 'Lokal', '']) && !empty($rekognisiLainnya->tingkat_rekognisi))
                                                <option value="{{ $rekognisiLainnya->tingkat_rekognisi }}" selected>{{ $rekognisiLainnya->tingkat_rekognisi }}</option>
                                            @endif
                                        </select>
                                        <svg id="tingkat_chevron" style="position:absolute;right:0.75rem;top:50%;margin-top:-0.5rem;width:1rem;height:1rem;color:#6b7280;pointer-events:none;transition:transform 0.3s ease-in-out;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            {{-- Kolom Kanan --}}
                            <div class="w-full md:w-1/2 space-y-4">

                                {{-- Penyelenggara --}}
                                <div>
                                    <label for="penyelenggara_rekognisi" class="block mb-2 text-sm font-medium text-gray-900">Penyelenggara Rekognisi</label>
                                    <textarea id="penyelenggara_rekognisi" name="penyelenggara_rekognisi"
                                              class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 h-28 resize-none"
                                              placeholder="Nama penyelenggara" disabled>{{ $rekognisiLainnya->penyelenggara_rekognisi }}</textarea>
                                </div>
                            </div>
                        </div>
                        @if (isset($customFields) && $customFields->isNotEmpty())
                            <div class="pt-4 border-t border-gray-200">
                                <h2 class="text-sm font-semibold text-[#006A71] mb-3">Informasi Tambahan Rekognisi Lainnya</h2>
                                <x-dynamic-custom-fields :fields="$customFields" :values="$customValues ?? collect()" mode="edit" :disabled="true" />
                            </div>
                        @endif
                        <x-dynamic-archived-values :archivedValues="$archivedCustomValues ?? collect()" />
                    </form>
                </div>

                {{-- ── Bukti File ── --}}
                <div class="mt-12 border-t-2 border-gray-300">
                    <div class="flex items-center justify-between mb-4 mt-6">
                        <h1 class="text-xl font-semibold text-gray-900">Bukti Rekognisi</h1>
                        <button data-modal-target="uploadBuktiModal" data-modal-toggle="uploadBuktiModal"
                                type="button"
                                class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] hover:underline transition duration-300 w-full md:w-auto">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 13V4M7 14H5a1 1 0 00-1 1v4a1 1 0 001 1h14a1 1 0 001-1v-4a1 1 0 00-1-1h-2m-1-5-4 5-4-5m9 8h.01"/>
                            </svg>
                            Unggah Bukti
                        </button>
                    </div>

                    <div class="mt-4 space-y-5">
                        <p class="text-sm text-gray-500">Unggah bukti rekognisi yang telah dilakukan. Pastikan file yang diunggah sesuai dengan format yang ditentukan.</p>

                        @if ($rekognisiLainnya->bukti_rekognisi)
                            @php
                                $ext  = strtolower(pathinfo($rekognisiLainnya->bukti_rekognisi, PATHINFO_EXTENSION));
                                $iconUrl = match ($ext) {
                                    'pdf'              => asset('assets/images/icons/icon-pdf.svg'),
                                    'png'              => asset('assets/images/icons/icon-png.svg'),
                                    'jpg','jpeg'       => asset('assets/images/icons/icon-jpg.svg'),
                                    'doc','docx'       => asset('assets/images/icons/icon-docx.svg'),
                                    'xls','xlsx'       => asset('assets/images/icons/icon-xlsx.svg'),
                                    default            => asset('assets/images/icons/icon-file.svg'),
                                };
                                $fileName = basename($rekognisiLainnya->bukti_rekognisi);
                                $formattedSize = \App\Services\FileSizeService::formatForRecord($rekognisiLainnya->bukti_rekognisi, null, 'public');
                            @endphp
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                <div style="min-width: 0; overflow: hidden;" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100 min-w-0 overflow-hidden">
                                    <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                                        <img src="{{ $iconUrl }}" alt="File Icon" class="w-12 h-12 object-contain">
                                    </div>
                                    <div class="flex flex-col items-start w-full min-w-0" style="min-width: 0;">
                                        <h3 class="text-sm text-gray-800 mb-2 text-start truncate w-full"
                                            title="{{ $fileName }}"
                                            style="display: block; width: 100%; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            {{ $fileName }}
                                        </h3>
                                        <p class="text-sm text-gray-600">Type: {{ strtoupper($ext) }}</p>
                                        <p class="text-sm text-gray-600 mb-4">Size: {{ $formattedSize }}</p>
                                    </div>
                                    <div class="flex gap-4">
                                        @if ($canDeleteBukti ?? false)
                                            <button type="button" onclick="hapusBuktiRekognisiLainnya('{{ $rekognisiLainnya->id }}')"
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
                                        <a href="{{ asset('storage/' . $rekognisiLainnya->bukti_rekognisi) }}"
                                           target="_blank"
                                           class="relative group flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                                            </svg>
                                            <span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">Download</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="text-center text-gray-500 font-medium p-4">
                                Anda belum mengunggah bukti rekognisi.
                            </div>
                        @endif

                        {{-- Tombol Aksi Status --}}
                        <div class="flex flex-wrap items-center justify-start gap-4 mt-6">
                            <button type="button"
                                    id="btnUbah"
                                    disabled
                                    onclick="kirimUpdateRekognisiLainnya('{{ $rekognisiLainnya->id }}', 'Draft')"
                                    class="cursor-not-allowed opacity-50 bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                                Ubah Rekognisi
                            </button>
                            @if ($rekognisiLainnya->status !== 'Diajukan')
                                <button type="button"
                                        onclick="kirimUpdateRekognisiLainnya('{{ $rekognisiLainnya->id }}', 'Diajukan')"
                                        class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Ajukan Rekognisi
                                </button>
                            @endif
                            @if (Auth::user()->isVerifier() && $rekognisiLainnya->status === 'Diajukan')
                                <button type="button"
                                        onclick="kirimUpdateRekognisiLainnya('{{ $rekognisiLainnya->id }}', 'Disetujui')"
                                        class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Setujui Rekognisi
                                </button>
                                <button type="button"
                                        onclick="kirimUpdateRekognisiLainnya('{{ $rekognisiLainnya->id }}', 'Ditolak')"
                                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Tolak Rekognisi
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
            {{-- ════════════ END PANEL KIRI ════════════ --}}

            {{-- ════════════ PANEL KANAN 30% ════════════ --}}
            <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full">
                <x-collapsible-status-pengajuan
                    :status="$rekognisiLainnya->status"
                    :nama-dosen="$rekognisiLainnya->nama_dosen"
                    kategori="Rekognisi Lainnya"
                    :tahun="$rekognisiLainnya->tahun_rekognisi"
                    :created-at="$rekognisiLainnya->created_at"
                    :updated-at="$rekognisiLainnya->updated_at"
                    panel-id="legacyStatusPengajuanRekognisiLainnya" />

                {{-- ── KOMENTAR ── --}}
                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Komentar</p>

                        <div class="relative group">
                            @if (Auth::user()->isVerifier())
                                <button id="dropdownKomentarButton"
                                        data-dropdown-toggle="dropdownKomentar"
                                        class="flex items-center justify-center w-10 h-10 transition">
                                    <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                                         fill="currentColor" viewBox="0 0 20 20">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                              stroke-width="2" d="M5 12h14m-7 7V5"/>
                                    </svg>
                                </button>
                            @endif

                            <span class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Tambah Komentar
                            </span>

                            {{-- Dropdown komentar --}}
                            <div id="dropdownKomentar"
                                 class="z-50 hidden w-75 sm:w-72 md:w-75 absolute right-0 mt-3 bg-white rounded-lg border border-gray-200 shadow-lg p-4">
                                <form action="#" class="space-y-3">
                                    <label for="inputKomentar" class="block text-sm font-medium text-gray-700">Komentar:</label>
                                    <textarea id="inputKomentar" rows="4"
                                              class="w-full p-2 text-sm border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                              placeholder="Tulis komentar Anda..."></textarea>
                                    <p id="helpKomentar" class="text-xs text-red-400"></p>
                                    <button type="button"
                                            onclick="addKomentarRekognisiLainnya('{{ $rekognisiLainnya->id }}')"
                                            class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Kirim Komentar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Daftar Komentar --}}
                    <div class="space-y-2">
                        @if ($komentar->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Belum ada komentar.
                            </div>
                        @else
                            @foreach ($komentar as $km)
                                <div class="bg-gray-100 p-4 rounded-lg shadow-md max-w-md w-full {{ $km->is_alasan_penolakan ? 'border-l-4 border-red-500' : '' }}">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center gap-3">
                                            <x-comment-avatar :foto="$km->foto_profile" :nama="$km->nama_lengkap" />
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-sm font-semibold text-gray-800">{{ $km->nama_lengkap }}</p>
                                                    <x-comment-role-badge :user="$km->user" />
                                                    @if ($km->is_alasan_penolakan)
                                                        <x-rejection-badge />
                                                    @endif
                                                </div>
                                                <p class="text-xs text-gray-500">{{ $km->created_at?->format('d M Y, H:i') }}</p>
                                            </div>
                                        </div>
                                        @if (Auth::user()->isVerifier())
                                            <x-comment-actions onclick="hapusKomentarRekognisiLainnya('{{ $km->id }}')" />
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-800">{{ $km->komentar }}</p>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
                {{-- end Komentar --}}

                {{-- ── KOLABORASI ── --}}
                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Kolaborasi</p>

                        @if (Auth::user()->role === 'admin' || (int) $rekognisiLainnya->dosen_id === (int) Auth::user()->dosen?->id)
                        <div class="relative group">
                            <button id="dropdownKolaborasiButton"
                                    data-dropdown-toggle="dropdownKolaborasi"
                                    class="flex items-center justify-center w-10 h-10 transition">
                                <svg class="w-6 h-6 text-[#5F9AB8] group-hover:text-[#457B9D] transition-colors"
                                     fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                          d="M9 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm-2 9a4 4 0 0 0-4 4v1a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-1a4 4 0 0 0-4-4H7Zm8-1a1 1 0 0 1 1-1h1v-1a1 1 0 1 1 2 0v1h1a1 1 0 1 1 0 2h-1v1a1 1 0 1 1-2 0v-1h-1a1 1 0 0 1-1-1Z"
                                          clip-rule="evenodd"/>
                                </svg>
                            </button>

                            <span class="absolute z-50 top-full left-1/2 transform -translate-x-1/2 mt-2 bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Tambah Kolaborasi
                            </span>

                            {{-- Dropdown form tambah kolaborasi --}}
                            <div id="dropdownKolaborasi"
                                 class="z-50 hidden w-75 sm:w-72 md:w-75 absolute right-0 mt-3 bg-white rounded-lg border border-gray-200 shadow-lg p-4">
                                <form action="#" method="POST" class="space-y-3">
                                    <label for="dosen_kolaborator"
                                           class="block text-sm font-medium text-gray-700">Pilih Dosen:</label>
                                    <select id="dosen_kolaborator" name="dosen_kolaborator"
                                            class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5">
                                        <option value="">Pilih Dosen</option>
                                        @foreach ($dosen as $d)
                                            @if ($d->id != $rekognisiLainnya->dosen_id)
                                                <option value="{{ $d->id }}">{{ $d->nama_lengkap }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <p id="helpKolaborator" class="help is-hidden text-xs mb-4 text-red-400"></p>
                                    <button type="button" onclick="tambahKolaborasiRekognisiLainnya('{{ $rekognisiLainnya->id }}')"
                                            class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Tambah Kolaborasi
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endif
                    </div>

                    <x-kolaborator-claim-banner module="rekognisi_lainnya" :kolaborator="$kolaborator" :owner-name="$rekognisiLainnya->nama_dosen ?? '-'" />

                    {{-- Daftar Kolaborator --}}
                    <div class="space-y-4">
                        @if ($kolaborator->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Belum ada kolaborator.
                            </div>
                        @else
                            @foreach ($kolaborator as $kol)
                                <div class="flex items-center gap-4 w-full p-4 bg-gray-100 rounded-lg shadow-lg">
                                    <x-comment-avatar :foto="$kol->foto_profile" :nama="$kol->nama_lengkap ?? 'Pengguna'" />
                                    <div class="flex justify-between w-full items-center gap-2">
                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                            <p class="text-gray-900 font-medium text-sm" style="margin: 0;">{{ $kol->nama_lengkap }}</p>
                                            <x-kolaborator-claim-badge :status="$kol->claim_status ?? 'claimed'" :note="$kol->claim_note ?? null" />
                                        </div>
                                        @if (Auth::user()->role === 'admin' || (int) $rekognisiLainnya->dosen_id === (int) Auth::user()->dosen?->id)
                                        <button type="button"
                                                onclick="hapusKolaborasiRekognisiLainnya('{{ $kol->id }}')"
                                                class="flex items-center justify-center w-10 h-10">
                                            <svg class="w-5 h-5 text-[#EF4444] hover:text-[#DC2626] transition"
                                                 fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd"
                                                      d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                                      clip-rule="evenodd"/>
                                            </svg>
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
                {{-- end Kolaborasi --}}

            </div>
            {{-- ════════════ END PANEL KANAN ════════════ --}}

        </div>

    </main>

    {{-- ════ MODAL UPLOAD BUKTI ════ --}}
    <div id="uploadBuktiModal" tabindex="-1" aria-hidden="true"
         class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-lg max-h-full" style="max-width: 32rem;">
            <div class="relative bg-white rounded-lg shadow-lg">
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">Unggah / Perbarui Bukti Rekognisi</h3>
                    <button type="button" data-modal-hide="uploadBuktiModal"
                            class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                        <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                        </svg>
                    </button>
                </div>
                <div class="p-4 md:p-5 space-y-4">
                    <p class="text-sm text-gray-500">Pilih file bukti (PDF, JPG, JPEG, PNG — maks. 5 MB). File lama akan digantikan.</p>
                    <input type="file" id="fileBuktiTambahan"
                           class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg block w-full p-2.5"
                           accept=".pdf,.jpg,.jpeg,.png" onchange="cekBerkasPilihan(this)"/>
                </div>
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="uploadBuktiRekognisiLainnya('{{ $rekognisiLainnya->id }}')"
                            class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Unggah
                    </button>
                    <button type="button" data-modal-hide="uploadBuktiModal"
                            class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
