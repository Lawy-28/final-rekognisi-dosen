<x-header></x-header>
<x-konfirmasi-hapus></x-konfirmasi-hapus>

<script>

    function tambahDataVisi() {
        let visi = $("#visi").val();

        if (visi === "") {
            $("#helpNama")
                .text("Silahkan masukan visi!")
                .removeClass("is-safe")
                .addClass("is-danger");
            $("#visi").focus();
            return;
        }

        $.ajax({
            url: "{{ route('add.visi') }}",
            type: "POST",
            data: {
                deskripsi: visi,
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: 'Visi berhasil ditambahkan!',
                }).then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                $("#helpNama")
                    .text("Terjadi kesalahan, silahkan coba lagi.")
                    .removeClass("is-safe")
                    .addClass("is-danger");
            }
        });
    }

    function tambahDataMisi() {
        let misi = $("#misi").val();

        if (misi === "") {
            $("#helpNama")
                .text("Silahkan masukan misi!")
                .removeClass("is-safe")
                .addClass("is-danger");
            $("#misi").focus();
            return;
        }

        $.ajax({
            url: "{{ route('add.misi') }}",
            type: "POST",
            data: {
                deskripsi: misi,
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: 'Misi berhasil ditambahkan!',
                }).then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                $("#helpNama")
                    .text("Terjadi kesalahan, silahkan coba lagi.")
                    .removeClass("is-safe")
                    .addClass("is-danger");
            }
        });
    }

    function deleteVisi(visiId) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus visi ini?').then(function(ok) {
            if (ok) deleteVisiProses(visiId);
        });
    }

    function deleteVisiProses(visiId) {
        $.ajax({
            type: "DELETE",
            url: `/delete-visi/${visiId}`,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Visi berhasil dihapus!",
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
                    text: xhr.responseJSON?.message || "Terjadi kesalahan saat menghapus data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }

    function deleteMisi(misiId) {
        konfirmasiHapus('Apakah Anda yakin ingin menghapus misi ini?').then(function(ok) {
            if (ok) deleteMisiProses(misiId);
        });
    }

    function deleteMisiProses(misiId) {
        $.ajax({
            type: "DELETE",
            url: `/delete-misi/${misiId}`,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Misi berhasil dihapus!",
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
                    text: xhr.responseJSON?.message || "Terjadi kesalahan saat menghapus data.",
                    icon: "error",
                    confirmButtonText: "Oke",
                });
            }
        });
    }
</script>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Visi & Misi" description="Pantau dan kelola visi dan misi fakultas di sini." />

        <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full md:w-1/2 bg-white rounded-xl shadow-md p-8">
                <div class="flex justify-between items-center mb-10">
                    <h2 class="text-xl font-semibold text-gray-800">Atur Visi</h2>
                    <!-- Tombol Tambah Visi -->
                    <button data-modal-target="tambahVisiModal" data-modal-toggle="tambahVisiModal" type="button"
                        class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                                clip-rule="evenodd" />
                        </svg>
                        Tambah Visi
                    </button>
                </div>

                <!-- List Visi -->
                <ul class="space-y-6">
                    @foreach ($visi as $data)
                    <li
                        class="bg-white border-2 border-[#9ACBD0] text-gray-800 p-4 rounded-lg shadow-lg flex items-center justify-between">
                        <span>{{ $loop->iteration }}. {{ $data->deskripsi }}</span>
                        <div class="flex gap-2">
                            <!-- Button Delete -->
                            <button type="button" onclick="deleteVisi({{ $data->id }})"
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
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>

            <div class="w-full md:w-1/2 bg-white rounded-xl shadow-md p-8">
                <div class="flex justify-between items-center mb-10">
                    <h2 class="text-xl font-semibold text-gray-800">Atur Misi</h2>
                    <!-- Tombol Tambah Misi -->
                    <button data-modal-target="tambahMisiModal" data-modal-toggle="tambahMisiModal" type="button"
                        class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"
                                clip-rule="evenodd" />
                        </svg>
                        Tambah Misi
                    </button>
                </div>

                <!-- List Misi -->
                <ul class="space-y-6">
                    @foreach ($misi as $data)
                    <li
                        class="bg-white border-2 border-[#9ACBD0] text-gray-800 p-4 rounded-lg shadow-lg flex items-center justify-between">
                        <span>{{ $loop->iteration }}. {{ $data->deskripsi }}</span>
                        <div class="flex gap-2">

                            <!-- Button Delete -->
                            <button type="button" onclick="deleteMisi({{ $data->id }})"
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
                        </div>
                    </li>
                    @endforeach
                </ul>

            </div>
        </div>


    </main>

    <!--Modal Tambah Visi-->
    <div id="tambahVisiModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Tambah Visi
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="tambahVisiModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <!-- Modal body -->
                <div class="p-4 md:p-5 max-h-96 overflow-y-auto">
                    <form class="space-y-4" action="#">
                        <div>
                            <label for="visi" class="block mb-2 text-sm font-medium text-gray-900">Masukan Visi</label>
                            <input type="text" name="visi" id="visi"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukan nama lengkap beserta gelar" />
                            <p id="helpNama" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                    </form>
                </div>
                <!-- Modal footer -->
                <div onclick="tambahDataVisi()" class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Tambah Visi
                    </button>
                    <button data-modal-hide="tambahVisiModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!--Modal Tambah Dosen-->
    <div id="tambahMisiModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Tambah Misi
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="tambahMisiModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <!-- Modal body -->
                <div class="p-4 md:p-5 max-h-96 overflow-y-auto">
                    <form class="space-y-4" action="#">
                        <div>
                            <label for="misi" class="block mb-2 text-sm font-medium text-gray-900">Masukan Misi</label>
                            <input type="text" name="misi" id="misi"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukan nama lengkap beserta gelar" />
                            <p id="helpNama" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                    </form>
                </div>
                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="tambahDataMisi()"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Tambah Misi
                    </button>
                    <button data-modal-hide="tambahMisiModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
