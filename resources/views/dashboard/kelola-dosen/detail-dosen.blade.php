<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Detail Dosen" description="Pantau dan kelola data dosen secara efisien" />

        {{-- Tombol Kembali ke Halaman Sebelumnya --}}
        <div class="mb-4">
            <a href="{{ route('kelola.dosen') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 hover:text-[#006A71] bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm hover:bg-gray-50 transition duration-200">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Kelola Dosen</span>
            </a>
        </div>

        <div class="bg-white w-full p-6 shadow-lg rounded">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 mb-4">
                <div class="flex items-center justify-start gap-6">
                    <a href="/kelola-dosen"
                        class="relative group text-[#48A6A7] hover:text-[#006A71] transition duration-300 ease-in-out ">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 12h14M5 12l4-4m-4 4 4 4" />
                        </svg>
                        <span
                            class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                            Kembali
                        </span>
                    </a>
                    <h1 class="text-xl font-semibold text-gray-900">Detail Dosen</h1>
                </div>
                <!-- Tombol Aksi Admin -->
                @if (Auth::user()->role == 'admin')
                    <div class="flex items-center gap-3 w-full md:w-auto">
                        <button type="button" onclick="confirmDeleteDosen('{{ $dosen?->user_id ?? $dosen?->id }}', '{{ addslashes($dosen?->nama_lengkap ?? 'Dosen ini') }}')"
                            class="flex items-center justify-center gap-2 bg-[#EF4444] text-white px-4 py-2 rounded-lg hover:bg-[#DC2626] transition duration-300 w-full md:w-auto shadow-sm">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            Hapus Dosen
                        </button>
                        <button type="button" onclick="addEdit()"
                            class="flex items-center justify-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto shadow-sm">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z" />
                            </svg>
                            Edit Dosen
                        </button>
                    </div>
                    <script>
                        window.addEdit = function() {
                            $('input:disabled, select:disabled, textarea:disabled, button:disabled').each(function() {
                                $(this).removeAttr('disabled');
                            });
                            $('input, select, textarea, button').removeClass('cursor-not-allowed opacity-50');
                        }
                    </script>
                @endif
            </div>

            <div class="mt-6">
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <!-- Profile Image -->
                    <div class="w-full md:w-1/5 flex justify-center">
                        @php
                            $detailFoto = $dosen?->foto_profile;
                            $detailHasFoto = !empty($detailFoto) && file_exists(public_path($detailFoto));
                        @endphp
                        @if ($detailHasFoto)
                            <img src="{{ asset($detailFoto) }}" alt="Profile Photo"
                                class="w-full aspect-square object-cover rounded-full border-4 border-[#48A6A7] shadow-lg" />
                        @else
                            <div style="background-color: #CBD5E1; width: 200px; height: 200px;"
                                class="rounded-full border-4 border-[#48A6A7] shadow-lg bg-[#CBD5E1] overflow-hidden flex items-center justify-center">
                                <svg class="w-full h-full text-white" viewBox="0 0 24 24" fill="currentColor" style="width: 85%; height: 85%; margin-top: 18%;">
                                    <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2.5c-3.33 0-10 1.67-10 5v2.5h20v-2.5c0-3.33-6.67-5-10-5z"/>
                                </svg>
                            </div>
                        @endif
                    </div>

                    <!-- Form Section -->
                    <div class="w-full md:w-3/4">
                        <form class="space-y-4" action="#">
                            <!-- Row 1 -->
                            <div class="flex flex-col md:flex-row gap-4">
                                <div class="w-full md:w-1/2">
                                    <label for="namaLengkap" class="block mb-2 text-sm font-medium text-gray-900">Nama
                                        Lengkap</label>
                                    <input type="text" name="namaLengkap" id="namaLengkap"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan nama lengkap beserta gelar"
                                        value="{{ $dosen?->nama_lengkap ?? '' }}" required disabled />
                                </div>
                                <div class="w-full md:w-1/2">
                                    <label for="nip"
                                        class="block mb-2 text-sm font-medium text-gray-900">NIP</label>
                                    <input type="text" name="nip" id="nip"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan NIP" value="{{ $dosen?->nip ?? '' }}" required disabled />
                                </div>
                            </div>

                            <!-- Row 2 -->
                            <div class="flex flex-col md:flex-row gap-4">
                                <div class="w-full md:w-1/2">
                                    <label for="fakultas"
                                        class="block mb-2 text-sm font-medium text-gray-900">Fakultas</label>
                                    <select
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        id="fakultas" name="fakultas" disabled>
                                        <option disabled selected>Pilih Fakultas</option>
                                        <option value="Fakultas Kedokteran"
                                            {{ $dosen?->fakultas == 'Fakultas Kedokteran' ? 'selected' : '' }}>
                                            Fakultas Kedokteran</option>
                                        <option value="Fakultas Kedokteran Gigi"
                                            {{ $dosen?->fakultas == 'Fakultas Kedokteran Gigi' ? 'selected' : '' }}>
                                            Fakultas Kedokteran Gigi</option>
                                        <option value="Fakultas Psikologi"
                                            {{ $dosen?->fakultas == 'Fakultas Psikologi' ? 'selected' : '' }}>
                                            Fakultas Psikologi</option>
                                        <option value="Fakultas Ekonomi dan Bisnis"
                                            {{ $dosen?->fakultas == 'Fakultas Ekonomi' ? 'selected' : '' }}>
                                            Fakultas Ekonomi dan Bisnis</option>
                                        <option value="Fakultas Teknologi Informasi"
                                            {{ $dosen?->fakultas == 'Fakultas Teknologi Informasi' ? 'selected' : '' }}>
                                            Fakultas Teknologi Informasi</option>
                                        <option value="Fakultas Hukum"
                                            {{ $dosen?->fakultas == 'Fakultas Hukum' ? 'selected' : '' }}>
                                            Fakultas Hukum</option>
                                    </select>
                                </div>
                                <div class="w-full md:w-1/2">
                                    <label for="prodi" class="block mb-2 text-sm font-medium text-gray-900">Program
                                        Studi</label>
                                    <select
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        id="prodi" name="prodi" disabled>
                                        <option disabled selected>Pilih Program Studi</option>
                                        <option value="Prodi Kedokteran"
                                            {{ $dosen?->prodi == 'Prodi Kedokteran' ? 'selected' : '' }}>
                                            Prodi Kedokteran</option>
                                        <option value="Prodi Kedokteran Gigi"
                                            {{ $dosen?->prodi == 'Prodi Kedokteran Gigi' ? 'selected' : '' }}>
                                            Prodi Kedokteran Gigi</option>
                                        <option value="Prodi Psikologi"
                                            {{ $dosen?->prodi == 'Prodi Psikologi' ? 'selected' : '' }}>
                                            Prodi Psikologi</option>
                                        <option value="Prodi Akutansi"
                                            {{ $dosen?->prodi == 'Prodi Akutansi' ? 'selected' : '' }}>
                                            Prodi Akutansi</option>
                                        <option value="Prodi Manajemen"
                                            {{ $dosen?->prodi == 'Prodi Manajemen' ? 'selected' : '' }}>
                                            Prodi Manajemen</option>
                                        <option value="Prodi Teknik Informatika"
                                            {{ $dosen?->prodi == 'Prodi Teknik Informatika' ? 'selected' : '' }}>
                                            Prodi Teknik Informatika</option>
                                        <option value="Prodi Perpustakaan Sains Informasi"
                                            {{ $dosen?->prodi == 'Prodi Perpustakaan Sains Informasi' ? 'selected' : '' }}>
                                            Prodi Perpustakaan Sains Informasi</option>
                                        <option value="Prodi Hukum"
                                            {{ $dosen?->prodi == 'Prodi Hukum' ? 'selected' : '' }}>
                                            Prodi Hukum</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Row 3 -->
                            <div class="flex flex-col md:flex-row gap-4">
                                <div class="w-full md:w-1/2">
                                    <label for="nomerTelpon" class="block mb-2 text-sm font-medium text-gray-900">Nomer
                                        Telepon</label>
                                    <input type="number" name="nomerTelpon" id="nomerTelpon"
                                        class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                        placeholder="Masukkan nomer telepon" value="{{ $dosen?->no_telepon ?? '' }}" required
                                        disabled />
                                </div>
                                <div class="w-full md:w-1/2">
                                    <label for="role" class="block mb-2 text-sm font-medium text-gray-900">Peran</label>
                                    @php
                                        $currentRole = $dosen?->user?->role ?? 'dosen';
                                    @endphp
                                    @if (Auth::user()->role == 'admin')
                                        <select id="role" name="role"
                                            class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                            disabled>
                                            <option value="dosen" {{ $currentRole === 'dosen' ? 'selected' : '' }}>Dosen</option>
                                            <option value="penanggung_jawab" {{ $currentRole === 'penanggung_jawab' ? 'selected' : '' }}>Penanggung Jawab</option>
                                        </select>
                                    @else
                                        <input type="text" id="role"
                                            class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg block w-full p-2.5"
                                            value="{{ $currentRole === 'penanggung_jawab' ? 'Penanggung Jawab' : 'Dosen' }}"
                                            disabled readonly />
                                    @endif
                                </div>
                            </div>

                            @if (Auth::user()->role == 'admin')
                                <!-- Row 4: Unggah Foto Baru -->
                                <div class="flex flex-col md:flex-row gap-4">
                                    <div class="w-full md:w-1/2">
                                        <label for="foto"
                                            class="block mb-2 text-sm font-medium text-gray-900">Unggah
                                            Foto Baru</label>
                                        <input type="file" id="foto" name="foto"
                                            class="block w-full bg-gray-100 border border-gray-400 text-sm text-gray-700 file:mr-4 file:py-2 file:px-4
                                           file:rounded-lg file:border-0 file:text-sm file:font-medium rounded-lg mb-4
                                           file:bg-[#48A6A7] file:text-white hover:file:bg-[#3f9293]
                                           transition-all duration-200"
                                            disabled />
                                    </div>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            </div>

            @if (Auth::user()->role == 'admin')
                <div class="mt-8 flex flex-col md:flex-row justify-between mb-4 gap-4">
                    <div>
                        <button type="button" onclick="confirmDeleteDosen('{{ $dosen?->user_id ?? $dosen?->id }}', '{{ addslashes($dosen?->nama_lengkap ?? 'Dosen ini') }}')"
                            class="flex items-center justify-center gap-2 bg-[#EF4444] text-white px-4 py-2 rounded-lg hover:bg-white hover:text-[#DC2626] border-2 border-[#DC2626] transition duration-300 w-full md:w-auto shadow-sm">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            Hapus Dosen
                        </button>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="{{ route('kelola.dosen') }}"
                            class="flex items-center justify-center gap-2 bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-white hover:text-gray-700 border-2 border-gray-600 transition duration-300 w-full md:w-auto">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Kembali
                        </a>
                        <button id="update" type="button" onclick="updateDosen()" disabled
                            class="flex items-center justify-center gap-2 cursor-not-allowed opacity-50 bg-[#5F9AB8] text-white px-4 py-2 rounded-lg hover:bg-white hover:text-[#457B9D] border-2 border-[#457B9D] transition duration-300 w-full md:w-auto">
                            Simpan Perubahan
                        </button>
                        <button id="cancel" type="button" disabled onclick="window.location.reload()"
                            class="flex items-center justify-center gap-2 cursor-not-allowed opacity-50 bg-[#EF4444] text-white px-4 py-2 rounded-lg hover:bg-white hover:text-[#DC2626] border-2 border-[#DC2626] transition duration-300 w-full md:w-auto">
                            Batal Perubahan
                        </button>
                    </div>
                </div>
            @else
                <div class="mt-8 flex justify-end mb-4">
                    <a href="{{ route('kelola.dosen') }}"
                        class="flex items-center gap-2 bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-white hover:text-gray-700 border-2 border-gray-600 transition duration-300 w-full md:w-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Kembali
                    </a>
                </div>
            @endif

            @if (Auth::user()->role === 'admin')
            <script>
                window.getData = function() {
                    let form_data = new FormData();
                    let id = @json($dosen?->id);
                    let file = $("#foto")[0].files[0];
                    let namaLengkap = $("#namaLengkap").val() || (@json($dosen?->nama_lengkap) === null ?
                        "Masukkan nama lengkap beserta gelar" : @json($dosen?->nama_lengkap));
                    let nip = $("#nip").val() || (@json($dosen?->nip) === null ? "Masukkan NIP" :
                        @json($dosen?->nip));
                    let fakultas = $("#fakultas").val() || @json($dosen?->fakultas);
                    let prodi = $("#prodi").val() || @json($dosen?->prodi);
                    let nomerTelpon = $("#nomerTelpon").val() ||
                        (@json($dosen?->no_telepon ?? $dosen?->no_telpon) === null ? "Masukkan nomer telepon" : @json($dosen?->no_telepon ?? $dosen?->no_telpon));

                    form_data.append("_token", "{{ csrf_token() }}");
                    form_data.append("id", id);
                    form_data.append("foto", file);
                    form_data.append("namaLengkap", namaLengkap);
                    form_data.append("fakultas", fakultas);
                    form_data.append("prodi", prodi);
                    if ($("#nip").val() != "") {
                        form_data.append("nip", nip);
                    }
                    form_data.append("nomerTelpon", nomerTelpon);
                    if ($("#role").length && $("#role").val()) {
                        form_data.append("role", $("#role").val());
                    }

                    return form_data;
                }

                window.updateDosen = function() {
                    console.log("Data yang akan dikirim:", getData());
                    $.ajax({
                        type: "POST",
                        url: "{{ route('update.dosen') }}",
                        data: getData(),
                        cache: false,
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            Swal.fire({
                                title: "Berhasil",
                                text: "Data dosen berhasil diubah!",
                                icon: "success",
                                confirmButtonText: "Oke",
                            }).then(() => {
                                window.location.reload();
                            });
                        },
                        error: function(xhr) {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message === "NIP sudah digunakan!") {
                                Swal.fire({
                                    title: "Update Gagal",
                                    text: "NIP tersebut telah terdaftar. Silakan gunakan NIP lain!",
                                    icon: "error",
                                    confirmButtonText: "Oke",
                                    customClass: {
                                        confirmButton: 'btn app-btn-primary',
                                        cancelButton: 'btn app-btn-secondary',
                                    },
                                });
                            } else {
                                console.log("Error lain:", response.errors);
                            }
                        }
                    });
                }

                window.confirmDeleteDosen = function(userId, namaDosen) {
                    Swal.fire({
                        title: 'Konfirmasi Hapus Dosen',
                        html: `Apakah Anda yakin ingin menghapus data dosen <b>${$('<div>').text(namaDosen).html()}</b>?<br><span class="text-sm text-red-600 mt-2 block">Perhatian: Akun dan profil dosen ini akan dihapus permanen dari sistem.</span>`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#DC2626',
                        cancelButtonColor: '#6B7280',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: 'Sedang memproses...',
                                text: 'Menghapus data dosen dari sistem.',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            $.ajax({
                                type: "GET",
                                url: `/delete-dosen/${userId}`,
                                data: {
                                    _token: "{{ csrf_token() }}"
                                },
                                success: function(response) {
                                    Swal.fire({
                                        title: "Berhasil Dihapus",
                                        text: "Data dosen telah berhasil dihapus dari sistem.",
                                        icon: "success",
                                        confirmButtonText: "Kembali ke Kelola Dosen",
                                        confirmButtonColor: '#006A71'
                                    }).then(() => {
                                        window.location.href = "{{ route('kelola.dosen') }}";
                                    });
                                },
                                error: function(xhr) {
                                    let errMsg = "Terjadi kesalahan saat menghapus data dosen.";
                                    try {
                                        let res = JSON.parse(xhr.responseText);
                                        if (res.message) errMsg = res.message;
                                    } catch (e) {}
                                    Swal.fire({
                                        title: "Gagal Menghapus",
                                        text: errMsg,
                                        icon: "error",
                                        confirmButtonText: "Tutup",
                                        confirmButtonColor: '#DC2626'
                                    });
                                }
                            });
                        }
                    });
                };
            </script>
            @endif


        </div>

    </main>


</body>

</html>
