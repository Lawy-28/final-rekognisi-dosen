<x-header></x-header>

<script>
    function getPeriodeKeanggotaan() {
        let tm = $("#tahun_mulai").val();
        let ts = $("#tahun_selesai").val();
        if (tm && ts) {
            return tm + " - " + ts;
        } else if (tm) {
            return tm;
        }
        return "";
    }

    function checkPeriodeValid() {
        let tm = $("#tahun_mulai").val();
        let ts = $("#tahun_selesai").val();
        if (tm && ts && parseInt(ts) < parseInt(tm)) {
            Swal.fire({
                title: "Info",
                text: "Tahun selesai tidak boleh lebih kecil dari tahun mulai!",
                icon: "info",
                confirmButtonText: "Oke",
            });
            return false;
        }
        return true;
    }

    function ubahAnggotaProfesi(id) {
        if ($('#btnUbahAnggotaProfesi').is(':disabled') || $('#nama_organisasi').prop('disabled')) {
            return;
        }

        if (!checkPeriodeValid()) return;

        let nama_organisasi     = $("#nama_organisasi").val();
        let jenis_organisasi    = $("#jenis_organisasi").val();
        let peran_jabatan       = $("#peran_jabatan").val();
        let periode_keanggotaan = getPeriodeKeanggotaan();
        let instansi_profesi    = $("#instansi_profesi").val();

        if (!nama_organisasi || !jenis_organisasi || !peran_jabatan || !periode_keanggotaan || !instansi_profesi) {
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
            url: "{{ route('update.anggota-profesi') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id: id,
                nama_organisasi: nama_organisasi,
                jenis_organisasi: jenis_organisasi,
                peran_jabatan: peran_jabatan,
                periode_keanggotaan: periode_keanggotaan,
                instansi_profesi: instansi_profesi,
                status: "Draft",
                custom_fields: window.collectDynamicCustomFieldsObject ? window.collectDynamicCustomFieldsObject() : {},
                custom_fields_present: 1,
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Data anggota profesi berhasil diubah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || "Gagal mengubah data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function ajukanAnggotaProfesi(id) {
        if (!checkPeriodeValid()) return;

        let nama_organisasi     = $("#nama_organisasi").val();
        let jenis_organisasi    = $("#jenis_organisasi").val();
        let peran_jabatan       = $("#peran_jabatan").val();
        let periode_keanggotaan = getPeriodeKeanggotaan();
        let instansi_profesi    = $("#instansi_profesi").val();

        if (!nama_organisasi || !jenis_organisasi || !peran_jabatan || !periode_keanggotaan || !instansi_profesi) {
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
            url: "{{ route('update.anggota-profesi') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id: id,
                nama_organisasi: nama_organisasi,
                jenis_organisasi: jenis_organisasi,
                peran_jabatan: peran_jabatan,
                periode_keanggotaan: periode_keanggotaan,
                instansi_profesi: instansi_profesi,
                status: "Diajukan",
                custom_fields: window.collectDynamicCustomFieldsObject ? window.collectDynamicCustomFieldsObject() : {},
                custom_fields_present: 1,
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Anggota profesi telah diajukan mohon menunggu notifikasi dari admin!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || "Gagal mengajukan data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function terimaAnggotaProfesi(id) {
        let nama_organisasi     = $("#nama_organisasi").val();
        let jenis_organisasi    = $("#jenis_organisasi").val();
        let peran_jabatan       = $("#peran_jabatan").val();
        let periode_keanggotaan = getPeriodeKeanggotaan();
        let instansi_profesi    = $("#instansi_profesi").val();

        $.ajax({
            type: "POST",
            url: "{{ route('update.anggota-profesi') }}",
            data: {
                _token: "{{ csrf_token() }}",
                id: id,
                nama_organisasi: nama_organisasi,
                jenis_organisasi: jenis_organisasi,
                peran_jabatan: peran_jabatan,
                periode_keanggotaan: periode_keanggotaan,
                instansi_profesi: instansi_profesi,
                status: "Disetujui",
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Anggota profesi telah disetujui!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || "Gagal menyetujui data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function tolakAnggotaProfesi(id) {
        let nama_organisasi     = $("#nama_organisasi").val();
        let jenis_organisasi    = $("#jenis_organisasi").val();
        let peran_jabatan       = $("#peran_jabatan").val();
        let periode_keanggotaan = getPeriodeKeanggotaan();
        let instansi_profesi    = $("#instansi_profesi").val();

        konfirmasiPenolakanRekognisi('Konfirmasi Penolakan Anggota Profesi').then(function (alasanPenolakan) {
            if (!alasanPenolakan) return;
            $.ajax({
                type: "POST",
                url: "{{ route('update.anggota-profesi') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: id,
                    nama_organisasi: nama_organisasi,
                    jenis_organisasi: jenis_organisasi,
                    peran_jabatan: peran_jabatan,
                    periode_keanggotaan: periode_keanggotaan,
                    instansi_profesi: instansi_profesi,
                    status: "Ditolak",
                    alasan_penolakan: alasanPenolakan,
                },
                success: function(response) {
                    Swal.fire({
                        title: "Berhasil",
                        text: "Anggota profesi telah ditolak!",
                        icon: "success",
                        confirmButtonText: "Oke",
                    }).then(() => {
                        window.location.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        title: "Gagal",
                        text: xhr.responseJSON?.message || xhr.responseJSON?.error || "Gagal menolak data.",
                        icon: "error",
                        confirmButtonText: "Oke",
                    });
                }
            });
        });
    }

    function uploadFile(anggota_profesi_id) {
        let namaFile = $('#namaFile').val();
        let fileInput = document.getElementById('fileAnggotaProfesi');
        let file = fileInput.files[0];

        if (!namaFile || namaFile.trim() === '') {
            $("#helpJudul")
                .text("Silahkan masukan nama file!")
                .removeClass("is-safe")
                .addClass("is-danger")
                .removeClass("is-hidden");
            $("#namaFile").focus();
            return;
        } else {
            $("#helpJudul").text("").addClass("is-hidden");
        }

        if (!file) {
            $("#helpFileAnggotaProfesi")
                .text("Silahkan pilih file terlebih dahulu!")
                .removeClass("is-safe")
                .addClass("is-danger")
                .removeClass("is-hidden");
            return;
        } else {
            $("#helpFileAnggotaProfesi").text("").addClass("is-hidden");
        }

        let formData = new FormData();
        formData.append('_token', "{{ csrf_token() }}");
        formData.append('namaFile', namaFile);
        formData.append('anggota_profesi_id', anggota_profesi_id);
        formData.append('file', file);

        $.ajax({
            type: "POST",
            url: "{{ route('upload.file.anggota-profesi') }}",
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti anggota profesi berhasil diunggah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                let msg = "Terjadi kesalahan saat mengunggah file.";
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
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

    function hapusFileAnggotaProfesi(file_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus file bukti ini?').then(function(ok) {
            if (ok) {
                $.ajax({
                    type: "DELETE",
                    url: `/delete-file-anggota-profesi/${file_id}`,
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    data: { _token: "{{ csrf_token() }}" },
                    success: function() {
                        Swal.fire({
                            title: "Berhasil",
                            text: "Berkas berhasil dihapus!",
                            icon: "success",
                            confirmButtonText: "Oke",
                        }).then(() => {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            title: "Gagal",
                            text: xhr.responseJSON?.error || "Gagal menghapus berkas.",
                            icon: "error",
                            confirmButtonText: "Oke",
                        });
                    }
                });
            }
        });
    }

    function addKomentar(anggota_profesi_id) {
        let komentar = $('#komentar').val();

        if (!komentar || komentar.trim() === '') {
            $("#helpKomentar")
                .text("Silahkan masukan komentar!")
                .removeClass("is-safe")
                .addClass("is-danger")
                .removeClass("is-hidden");
            $("#komentar").focus();
            return;
        }
        $("#helpKomentar").text("").addClass("is-hidden");

        $.ajax({
            url: "{{ route('add.komentar.anggota-profesi') }}",
            type: 'POST',
            data: {
                isi_komentar: komentar,
                anggota_profesi_id: anggota_profesi_id,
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
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan komentar!',
                });
            }
        });
    }

    function deleteKomentar(komentar_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus komentar ini?').then(function(ok) {
            if (ok) {
                $.ajax({
                    url: `/delete-komentar-anggota-profesi/${komentar_id}`,
                    type: 'GET',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Komentar berhasil dihapus!',
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat menghapus komentar!',
                        });
                    }
                });
            }
        });
    }

    function addKolaborasi(anggota_profesi_id) {
        let dosen_id = $('#dosen_kolaborator').val();

        if (!dosen_id) {
            $("#helpKolaborator")
                .text("Silahkan pilih dosen!")
                .removeClass("is-safe")
                .addClass("is-danger")
                .removeClass("is-hidden");
            $("#dosen_kolaborator").focus();
            return;
        }
        $("#helpKolaborator").text("").addClass("is-hidden");

        $.ajax({
            url: "{{ route('add.kolaborasi.anggota-profesi') }}",
            type: 'POST',
            data: {
                dosen_id: dosen_id,
                anggota_profesi_id: anggota_profesi_id,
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
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Terjadi kesalahan saat menambahkan data!',
                });
            }
        });
    }

    function deleteKolaborasi(kolaborasi_id) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus kolaborasi ini?').then(function(ok) {
            if (ok) {
                $.ajax({
                    url: `/delete-kolaborasi-anggota-profesi/${kolaborasi_id}`,
                    type: 'GET',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Kolaborasi berhasil dihapus!',
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat menghapus kolaborasi!',
                        });
                    }
                });
            }
        });
    }
</script>

@include('components.konfirmasi-hapus')

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Detail Anggota Profesi" description="Pantau dan kelola data anggota profesi dari {{ $anggotaProfesi->nama_dosen }}" />

        {{-- Tombol Kembali ke Halaman Sebelumnya --}}
        <div class="mb-4">
            <a href="{{ route('anggota-profesi.index') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-[#006A71] bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm hover:bg-gray-50 transition duration-200">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Daftar Anggota Profesi</span>
            </a>
        </div>

        <div class="flex flex-col lg:flex-row gap-4 w-full h-[700px]">
            <!-- Layout 70% (Kiri) -->
            <div class="bg-white w-full lg:w-[70%] p-6 shadow rounded overflow-y-auto h-full">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-y-3 mb-4">
                    @php
                        $status = $anggotaProfesi->status;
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
                        <h1 class="text-md py-1 font-semibold text-gray-900">Status Anggota Profesi</h1>
                        <div class="px-8 py-1 rounded-md" style="border: 2px solid {{ $warnaBorder }}">
                            <p class="text-sm font-medium" style="color: {{ $warnaTeks }}">{{ $status }}</p>
                        </div>
                    </div>

                    <!-- Tombol Edit Anggota Profesi -->
                    <button type="button" onclick="addEdit()"
                        class="flex items-center gap-2 text-[#48A6A7] px-4 py-2 hover:text-[#006A71] transition duration-300 w-full md:w-auto hover:underline">
                        <!-- Icon Edit (Pencil) -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z" />
                        </svg>
                        Edit Anggota Profesi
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

                <!-- Form Isian Anggota Profesi -->
                <div class="mt-6">
                    <form class="space-y-4" action="#">
                        <div class="flex flex-col md:flex-row gap-4">
                            <!-- Kolom Kiri -->
                            <div class="w-full md:w-1/2 space-y-4">
                                <!-- 1. Nama Organisasi -->
                                <div>
                                    <label for="nama_organisasi" class="block mb-2 text-sm font-medium text-gray-900">Nama Organisasi</label>
                                    <input type="text" name="nama_organisasi" id="nama_organisasi"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan nama organisasi" value="{{ $anggotaProfesi->nama_organisasi }}" required disabled />
                                </div>

                                <!-- 2. Jenis Organisasi -->
                                <div>
                                    <label for="jenis_organisasi" class="block mb-2 text-sm font-medium text-gray-900">Jenis Organisasi</label>
                                    <input type="text" name="jenis_organisasi" id="jenis_organisasi"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Contoh: Nasional / Internasional / Wilayah" value="{{ $anggotaProfesi->jenis_organisasi }}" required disabled />
                                </div>

                                <!-- 3. Peran / Jabatan -->
                                <div>
                                    <label for="peran_jabatan" class="block mb-2 text-sm font-medium text-gray-900">Peran / Jabatan</label>
                                    <input type="text" name="peran_jabatan" id="peran_jabatan"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan peran atau jabatan" value="{{ $anggotaProfesi->peran_jabatan }}" required disabled />
                                </div>
                            </div>

                            <!-- Kolom Kanan -->
                            <div class="w-full md:w-1/2 space-y-4">
                                <!-- 4. Periode Keanggotaan -->
                                <div>
                                    <label class="block mb-2 text-sm font-medium text-gray-900">Periode Keanggotaan</label>
                                    @php
                                        $parts = explode('-', $anggotaProfesi->periode_keanggotaan ?? '');
                                        $tahunMulai = trim($parts[0] ?? '');
                                        $tahunSelesai = isset($parts[1]) ? trim($parts[1]) : '';
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <input type="number" name="tahun_mulai" id="tahun_mulai" min="2000" max="2099"
                                            class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                            placeholder="2025" value="{{ $tahunMulai }}" required disabled />
                                        <span class="text-gray-500 font-bold text-base px-1">-</span>
                                        <input type="number" name="tahun_selesai" id="tahun_selesai" min="2000" max="2099"
                                            class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                            placeholder="2026" value="{{ $tahunSelesai }}" disabled />
                                    </div>
                                </div>

                                <!-- 5. Instansi Profesi -->
                                <div>
                                    <label for="instansi_profesi" class="block mb-2 text-sm font-medium text-gray-900">Instansi Profesi</label>
                                    <textarea name="instansi_profesi" id="instansi_profesi"
                                        class="cursor-not-allowed opacity-50 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 h-32 sm:h-36 resize-none"
                                        placeholder="Masukkan instansi profesi" required disabled>{{ $anggotaProfesi->instansi_profesi }}</textarea>
                                </div>
                            </div>
                        </div>
                        @if (isset($customFields) && $customFields->isNotEmpty())
                            <div class="pt-4 border-t border-gray-200">
                                <h2 class="text-sm font-semibold text-[#006A71] mb-3">Informasi Tambahan Anggota Profesi</h2>
                                <x-dynamic-custom-fields :fields="$customFields" :values="$customValues ?? collect()" mode="edit" :disabled="true" />
                            </div>
                        @endif
                        <x-dynamic-archived-values :archivedValues="$archivedCustomValues ?? collect()" />
                    </form>
                </div>

                <!-- Bagian Bukti Anggota Profesi -->
                <div class="mt-12 border-t-2 border-gray-300">
                    <div class="flex items-center justify-between mb-4 mt-6">
                        <h1 class="text-xl font-semibold text-gray-900">Bukti Anggota Profesi</h1>
                        <!-- Tombol Unggah Bukti -->
                        <button data-modal-target="uploadBuktiAnggotaProfesiModal"
                            data-modal-toggle="uploadBuktiAnggotaProfesiModal" type="button"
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

                    <!-- Bukti Anggota Profesi -->
                    <div class="mt-4 space-y-5">
                        <p class="text-sm text-gray-500">Unggah bukti anggota profesi yang telah dilakukan. Pastikan file yang diunggah sesuai dengan format yang ditentukan.</p>

                        <!-- Kartu Bukti Anggota Profesi -->
                        @if ($fileAnggotaProfesi->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Anda belum mengunggah bukti anggota profesi.
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                @foreach ($fileAnggotaProfesi as $file)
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
                                    <div style="min-width: 0; overflow: hidden;" class="bg-white rounded-lg shadow p-4 flex flex-col items-center text-center border-2 border-gray-100 shawdow-lg min-w-0 overflow-hidden">
                                        <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                                            <img src="{{ $icon }}" alt="File Icon" class="w-12 h-12 object-contain"
                                                onerror="this.src='{{ asset('assets/images/icons/icon-file.svg') }}'">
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
                                            <button type="button" onclick="hapusFileAnggotaProfesi('{{ $file->id }}')"
                                                class="relative group flex items-center justify-center w-10 h-10">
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

                                            {{-- Tombol Download --}}
                                            <a href="{{ route('download.file.anggota-profesi', $file->id) }}"
                                                class="relative group flex items-center justify-center w-10 h-10">
                                                <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill="currentColor"
                                                        d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z" />
                                                </svg>
                                                <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                                    Download
                                                </span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-start gap-4 mt-6">
                            <button type="button" id="btnUbahAnggotaProfesi" disabled onclick="ubahAnggotaProfesi('{{ $anggotaProfesi->id }}')"
                                class="cursor-not-allowed opacity-50 bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                                Ubah Anggota Profesi
                            </button>
                            @if ($anggotaProfesi->status != 'Diajukan')
                                <button type="button" onclick="ajukanAnggotaProfesi('{{ $anggotaProfesi->id }}')"
                                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Ajukan Anggota Profesi
                                </button>
                            @endif
                            @if (Auth::user()->isVerifier() && $anggotaProfesi->status != 'Draft')
                                <button type="button" onclick="terimaAnggotaProfesi('{{ $anggotaProfesi->id }}')"
                                    class="bg-[#48A6A7] border-2 border-[#006A71] hover:bg-white text-white hover:text-[#006A71] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Setujui Anggota Profesi
                                </button>
                                <button type="button" onclick="tolakAnggotaProfesi('{{ $anggotaProfesi->id }}')"
                                    class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                                    Tolak Anggota Profesi
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Layout 30% (atas-bawah) -->
            <div class="w-full lg:w-[30%] flex flex-col gap-4 h-full">
                <x-collapsible-status-pengajuan
                    :status="$anggotaProfesi->status"
                    :nama-dosen="$anggotaProfesi->nama_dosen"
                    kategori="Anggota Profesi"
                    :tahun="$anggotaProfesi->periode_keanggotaan"
                    :created-at="$anggotaProfesi->created_at"
                    :updated-at="$anggotaProfesi->updated_at"
                    panel-id="legacyStatusPengajuanAnggotaProfesi" />
                <!-- Card Komentar -->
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
                                    <button type="button" onclick="addKomentar('{{ $anggotaProfesi->id }}')"
                                        class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Kirim Komentar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @if ($komentarAnggotaProfesi->isEmpty())
                            <div class="text-center text-gray-500 font-medium p-4">
                                Belum ada komentar.
                            </div>
                        @else
                            @foreach ($komentarAnggotaProfesi as $data)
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
                                                <p class="text-xs text-gray-500">{{ $data->created_at ? $data->created_at->format('d M Y, H:i') : '' }}</p>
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
                    </div>
                </div>

                <!-- Card Kolaborasi -->
                <div class="bg-white w-full p-4 shadow rounded overflow-y-auto h-[50%]">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-gray-900 font-semibold">Kolaborasi</p>

                        <!-- Tombol tambah kolaborasi -->
                        @if (Auth::user()->role === 'admin' || (int) $anggotaProfesi->dosen_id === (int) Auth::user()->dosen?->id)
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
                                            @if ($itemDosen->id != $anggotaProfesi->dosen_id)
                                                <option value="{{ $itemDosen->id }}">{{ $itemDosen->nama_lengkap }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <p id="helpKolaborator" class="help is-hidden text-xs mb-4 text-red-400"></p>
                                    <button type="button" onclick="addKolaborasi('{{ $anggotaProfesi->id }}')"
                                        class="w-full text-white bg-[#5F9AB8] hover:bg-[#457B9D] focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center transition">
                                        Tambah Kolaborasi
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endif
                    </div>

                    <x-kolaborator-claim-banner module="anggota_profesi" :kolaborator="$kolaborator" :owner-name="$anggotaProfesi->nama_dosen ?? '-'" />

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
                                        @if (Auth::user()->role === 'admin' || (int) $anggotaProfesi->dosen_id === (int) Auth::user()->dosen?->id)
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

    <!-- Modal Unggah Bukti Anggota Profesi -->
    <div id="uploadBuktiAnggotaProfesiModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <div class="relative bg-white rounded-lg shadow-lg">
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Unggah Bukti Anggota Profesi
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="uploadBuktiAnggotaProfesiModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <div class="p-4 md:p-5 max-h-96 overflow-y-auto">
                    <form class="space-y-4" action="#">
                        <div>
                            <label for="namaFile" class="block mb-2 text-sm font-medium text-gray-900">Nama File</label>
                            <input type="text" name="namaFile" id="namaFile"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukan nama file" required />
                            <p id="helpJudul" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <div class="mb-4">
                            <label class="block mb-2 text-sm font-medium text-gray-900">Unggah Bukti Anggota Profesi</label>

                            <div id="drop-area-anggota-profesi"
                                class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed border-gray-300 rounded-lg bg-gray-100 hover:border-gray-400 cursor-pointer hover:bg-gray-200 transition">
                                <p class="text-sm text-gray-700 mt-4">Tarik dan letakkan gambar atau file di sini atau klik untuk unggah</p>
                                <input type="file" id="fileAnggotaProfesi" accept=".pdf,.jpg,.jpeg,.png" class="hidden"
                                    onchange="handleFilesAnggotaProfesi(this.files)">
                                <button type="button" onclick="document.getElementById('fileAnggotaProfesi').click()"
                                    class="mt-4 mb-6 text-white bg-[#48A6A7] hover:bg-[#006A71] font-medium rounded px-4 py-1 text-sm">
                                    Pilih File
                                </button>
                            </div>
                            <p id="helpFileAnggotaProfesi" class="help is-hidden text-xs mt-2 mb-4 text-red-400"></p>
                            <div id="preview-anggota-profesi" class="mt-4 space-y-4"></div>
                        </div>

                        <script>
                            const dropAreaAP = document.getElementById('drop-area-anggota-profesi');
                            const previewAP = document.getElementById('preview-anggota-profesi');
                            const fileInputAP = document.getElementById('fileAnggotaProfesi');

                            dropAreaAP.addEventListener('click', (e) => {
                                if (e.target.tagName !== 'BUTTON' && !e.target.closest('button') && !e.target.closest('#preview-anggota-profesi')) {
                                fileInputAP.click();
                            }
                            });

                            dropAreaAP.addEventListener('dragover', (e) => {
                                e.preventDefault();
                                dropAreaAP.classList.add('bg-gray-200');
                            });

                            dropAreaAP.addEventListener('dragleave', () => {
                                dropAreaAP.classList.remove('bg-gray-200');
                            });

                            dropAreaAP.addEventListener('drop', (e) => {
                                e.preventDefault();
                                dropAreaAP.classList.remove('bg-gray-200');
                                const files = e.dataTransfer.files;
                                if (files && files.length > 0) {
                                    fileInputAP.files = files;
                                    $('#helpFileAnggotaProfesi').text('').addClass('is-hidden');
                                    handleFilesAnggotaProfesi(files);
                                }
                            });

                            function handleFilesAnggotaProfesi(files) {
                                previewAP.innerHTML = '';
                                if (!files || files.length === 0) return;

                                if (window.validasiBerkasBukti) {
                                    const galat = window.validasiBerkasBukti(files[0]);
                                    if (galat) {
                                        fileInputAP.value = '';
                                        $('#helpFileAnggotaProfesi').text(galat.text).removeClass('is-hidden');
                                        Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
                                        return;
                                    }
                                }

                                const namaFileInput = document.getElementById('namaFile');
                                if (namaFileInput && (!namaFileInput.value || namaFileInput.value.trim() === '')) {
                                    namaFileInput.value = files[0].name.replace(/\.[^/.]+$/, "");
                                }
                                $('#helpFileAnggotaProfesi').text('').addClass('is-hidden');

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
                                        fileInputAP.value = '';
                                    };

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
                                    previewAP.appendChild(fileItem);
                                }
                            }
                        </script>
                    </form>
                </div>
                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="uploadFile('{{ $anggotaProfesi->id }}')"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Unggah Bukti
                    </button>
                    <button data-modal-hide="uploadBuktiAnggotaProfesiModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
