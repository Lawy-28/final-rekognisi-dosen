<x-header></x-header>

<script>
    $(document).ready(function() {
        $('#search').on('keyup', function() {
            let query = $(this).val();
            if (query != "") {
                searchDataSumberDaya(query);
            } else {
                window.location.reload();
            }
        });

    });

    function searchDataSumberDaya(query) {
        $.ajax({
            url: "{{ route('search.sumber.daya') }}",
            type: "GET",
            data: {
                _token: "{{ csrf_token() }}",
                keyword: query,
            },
            success: function(data) {
                console.log(data);
                let container = $(
                "#container"); 
                container.empty();

                if (data.length > 0) {
                    data.forEach(file => {
                        let icon = '';
                        let tipe = '';
                        if (file.tipe === 'pdf') {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                            tipe = 'PDF';
                        } else if (file.tipe === 'docx') {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                            tipe = 'DOCX';
                        } else if (file.tipe === 'xlsx') {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                            tipe = 'XLSX';
                        } else if (file.tipe === 'gambar') {
                            icon = `/storage/file_rekognisi/${file.nama_file}`; // Gambar asli
                            tipe = 'Gambar';
                        } else {
                            icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                            tipe = 'File';
                        }

                        let sizeKb = (file.ukuran_file / 1024).toFixed(2);

                        container.append(`
                <div class="bg-white rounded-xl shadow-lg p-4 flex flex-col items-center text-center border-2 border-gray-100 shawdow-lg">
                    <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                        <img src="${icon}" alt="File Icon" class="w-12 h-12 object-contain">
                    </div>
                    <div class="flex flex-col items-start">
                        <h3 class="text-sm text-gray-800 mb-4 text-start">${file.nama_file}</h3>
                        <p class="text-sm text-gray-600">Type: ${tipe}</p>
                        <p class="text-sm text-gray-600 mb-4">Size: ${sizeKb} KB</p>
                    </div>
                    <div class="flex gap-4">
                        @if (Auth::user()->role == 'admin')
                        <!-- Tombol Hapus -->
                        <button type="button" onclick="hapusFileSumberDaya('${file.id}')" class="relative group flex items-center justify-center w-10 h-10">
                            <svg class="w-5 h-5 text-[#EF4444] group-hover:text-[#DC2626] transition" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z" clip-rule="evenodd"/>
                            </svg>
                            <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Hapus
                            </span>
                        </button>
                        @endif

                        <!-- Tombol Download -->
                        <a href="/download/sumber-daya/${file.id}" class="relative group flex items-center justify-center w-10 h-10">
                            <svg class="w-5 h-5 text-[#5F9AB8] group-hover:text-[#457B9D] transition" fill="currentColor" viewBox="0 0 20 20">
                                <path fill="currentColor" d="M3 16a2 2 0 002 2h10a2 2 0 002-2v-3h-2v3H5v-3H3v3zm7-1a1 1 0 001-1V5a1 1 0 10-2 0v9a1 1 0 001 1zm-3-3a1 1 0 011.707-.707L10 13.586l1.293-1.293A1 1 0 1112.707 13.707l-2 2a1 1 0 01-1.414 0l-2-2A1 1 0 017 12z"/>
                            </svg>
                            <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition-all duration-200">
                                Download
                            </span>
                        </a>
                    </div>
                </div>
            `);
                    });
                } else {
                    container.append(
                        `<div class="text-center text-gray-500">Tidak ada data ditemukan</div>`);
                }
            }

        });
    }

    function uploadFileSumberDaya() {
        let namaFile = $('#namaFile').val();
        let fileInput = $('#fileSumberDaya')[0];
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
            $("#helpFileSumberDaya")
                .text("Silahkan pilih file terlebih dahulu!")
                .removeClass("is-safe")
                .addClass("is-danger");
            return;
        }

        if (file) {
            $("#helpFileSumberDaya")
                .text("")
                .removeClass("is-danger");
        }

        let formSumberDaya = new FormData();
        formSumberDaya.append('_token', "{{ csrf_token() }}");
        formSumberDaya.append('namaFile', namaFile);
        formSumberDaya.append('file', file);

        $.ajax({
            type: "POST",
            url: "{{ route('upload.sumber.daya') }}",
            data: formSumberDaya,
            contentType: false,
            processData: false,
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti rekognisi berhasil diunggah!",
                    icon: "success",
                    confirmButtonText: "Oke",
                }).then(() => {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                Swal.fire({
                    title: "Gagal",
                    text: "Terjadi kesalahan saat mengunggah file.",
                    icon: "error",
                    confirmButtonText: "Coba Lagi",
                });
            }
        });
    }

    function hapusFileSumberDaya(file_id) {
        $.ajax({
            type: "GET",
            url: `/delete-sumber-daya/${file_id}`,
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                Swal.fire({
                    title: "Berhasil",
                    text: "Bukti rekognisi berhasil dihapus!",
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
</script>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar title="Sumber Daya" description="Download tamplate surat tugas dan juga panduan pengguna." />

        <!-- Tabel Data SumberDaya -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mt-8">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4 mt-4">
                @if (Auth::user()->role == 'admin')
                <!-- Tombol Tambah SumberDaya -->
                <button data-modal-target="uploadBuktiSumberDayaModal" data-modal-toggle="uploadBuktiSumberDayaModal"
                    type="button"
                    class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1h-2m-1-5-4 5-4-5m9 8h.01" />
                    </svg>
                    Unggah Sumber Daya
                </button>
                @endif

                <!-- Bagian Pencarian dan Ekspor CSV -->
                <div class="flex flex-row  items-stretch sm:items-center gap-4 w-full md:w-auto">
                    <!-- Input Pencarian -->
                    <div class="relative w-full sm:w-64">
                        <input type="text" placeholder="Cari Sumber Daya" id="search"
                            class="w-full border border-gray-400 rounded-lg px-4 py-2 pr-10 focus:outline-none focus:ring-2 focus:ring-[#48A6A7]" />
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <svg class="w-5 h-5 text-[#006A71]" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M12.9 14.32a8 8 0 111.414-1.414l4.387 4.387a1 1 0 01-1.414 1.414l-4.387-4.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>


        </div>

        <!-- Card Sumber Daya -->
        <div class="overflow-x-auto mt-10">
            <div id="container" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-4">
                <!-- Card 1 -->
                @foreach ($fileSumberDaya as $file)
                    @php
                        $tipe = '';
                        if ($file->tipe == 'pdf') {
                            $icon = 'https://cdn-icons-png.flaticon.com/512/337/337946.png';
                            $tipe = 'PDF';
                        } elseif ($file->tipe == 'docx') {
                            $icon = 'https://cdn-icons-png.flaticon.com/512/337/337932.png';
                            $tipe = 'DOCX';
                        } elseif ($file->tipe == 'xlsx') {
                            $icon = 'https://cdn-icons-png.flaticon.com/512/337/337947.png';
                            $tipe = 'XLSX';
                        } elseif ($file->tipe == 'gambar') {
                            $icon = asset('storage/file_rekognisi/' . $file->nama_file); // tampilkan gambar asli
                            $tipe = 'Gambar';
                        } else {
                            $icon = 'https://cdn-icons-png.flaticon.com/512/337/337940.png';
                            $tipe = 'File';
                        }

                        $sizeKb = number_format($file->ukuran_file / 1024, 2); // ukuran KB
                    @endphp

                    <div
                        class="bg-white rounded-xl shadow-lg p-4 flex flex-col items-center text-center border-2 border-gray-100 shawdow-lg">
                        <div
                            class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mb-4 overflow-hidden">
                            <img src="{{ $icon }}" alt="File Icon" class="w-12 h-12 object-contain">
                        </div>
                        <div class="flex flex-col items-start">
                            <h3 class="text-sm text-gray-800 mb-4 text-start">{{ $file->nama_file }}
                            </h3>
                            <p class="text-sm text-gray-600">Type: {{ $tipe }}</p>
                            <p class="text-sm text-gray-600 mb-4">Size: {{ $sizeKb }} KB</p>
                        </div>

                        <div class="flex gap-4">
                            @if (Auth::user()->role == 'admin')
                            {{-- Tombol Hapus --}}
                            <button type="button" onclick="hapusFileSumberDaya('{{ $file->id }}')"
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

                            {{-- Tombol Download --}}
                            <a href="{{ route('download.sumber.daya', $file->id) }}"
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

        </div>

    </main>

    <!--Modal Tambah Sumber Daya-->
    <!--Modal Unggah Sumber Daya SumberDaya-->
    <div id="uploadBuktiSumberDayaModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
        <div class="relative p-4 w-full max-w-2xl max-h-full">
            <!-- Modal content -->
            <div class="relative bg-white rounded-lg shadow-lg">
                <!-- Modal header -->
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t border-gray-200">
                    <h3 class="text-xl font-semibold text-[#006A71]">
                        Unggah Sumber Daya SumberDaya
                    </h3>
                    <button type="button"
                        class="bg-transparent text-red-400 hover:bg-gray-100 hover:text-red-600 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center"
                        data-modal-hide="uploadBuktiSumberDayaModal">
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
                            <label for="namaFile" class="block mb-2 text-sm font-medium text-gray-900">Nama
                                File</label>
                            <input type="text" name="namaFile" id="namaFile"
                                class="bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5"
                                placeholder="Masukan nama file" required />
                            <p id="helpJudul" class="help is-hidden text-xs mt-2 text-red-400"></p>
                        </div>
                        <!-- Upload Bukti SumberDaya (Drag & Drop) -->
                        <div class="mb-4">
                            <label class="block mb-2 text-sm font-medium text-gray-900">Unggah Sumber Daya
                                SumberDaya</label>

                            <div id="drop-area"
                                class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed border-gray-300 rounded-lg bg-gray-100 hover:border-gray-400 cursor-pointer hover:bg-gray-200 transition">
                                <p class="text-sm text-gray-700 mt-4">Tarik dan letakkan gambar atau file di sini atau
                                    klik untuk unggah</p>
                                <input type="file" id="fileSumberDaya" multiple class="hidden"
                                    onchange="handleFiles(this.files)">
                                <button type="button" onclick="document.getElementById('fileSumberDaya').click()"
                                    class="mt-4 mb-6 text-white bg-[#48A6A7] hover:bg-[#006A71] font-medium rounded px-4 py-1 text-sm">
                                    Pilih File
                                </button>
                            </div>
                            <p id="helpFileSumberDaya" class="help is-hidden text-xs mt-2 mb-4 text-red-400"></p>
                            <!-- Preview File -->
                            <div id="preview" class="mt-4 space-y-4"></div>
                        </div>

                        <script>
                            const dropArea = document.getElementById('drop-area');
                            const preview = document.getElementById('preview');
                            const fileInputEl = document.getElementById('fileSumberDaya');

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
                                    $('#helpFileSumberDaya').text('').removeClass('is-danger');
                                    handleFiles(files);
                                }
                            });

                            function handleFiles(files) {
                                preview.innerHTML = '';
                                if (!files || files.length === 0) return;

                                const namaFileInput = document.getElementById('namaFile');
                                if (namaFileInput && (!namaFileInput.value || namaFileInput.value.trim() === '')) {
                                    namaFileInput.value = files[0].name.replace(/\.[^/.]+$/, "");
                                }
                                $('#helpFileSumberDaya').text('').removeClass('is-danger');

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
                                      <img src="${e.target.result}" class="object-cover rounded mb-2 border" />
                                      <p class="font-medium break-words">${file.name}</p>
                                      <p class="text-sm text-gray-600">Type: ${file.type || 'Unknown'}</p>
                                      <p class="text-sm text-gray-600">Size: ${(file.size / 1024).toFixed(2)} KB</p>
                                    `;
                                            fileItem.appendChild(closeBtn);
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
                                        <p class="font-medium break-words">${file.name}</p>
                                        <p class="text-sm text-gray-600">Type: ${file.type || 'Unknown'}</p>
                                        <p class="text-sm text-gray-600">Size: ${(file.size / 1024).toFixed(2)} KB</p>
                                      </div>
                                    </div>
                                  `;
                                        fileItem.appendChild(closeBtn);
                                        preview.appendChild(fileItem);
                                    }
                                }
                            }
                        </script>

                    </form>
                </div>
                <!-- Modal footer -->
                <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b gap-4">
                    <button type="button" onclick="uploadFileSumberDaya()"
                        class="bg-[#5F9AB8] border-2 border-[#457B9D] hover:bg-white text-white hover:text-[#457B9D] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Unggah Sumber Daya
                    </button>
                    <button data-modal-hide="uploadBuktiSumberDayaModal"
                        class="bg-[#EF4444] border-2 border-[#DC2626] hover:bg-white text-white hover:text-[#DC2626] font-medium py-2 px-4 rounded-lg transition duration-300">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
