<x-header></x-header>

<body class="bg-gray-100" x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }">

    <x-sidebar></x-sidebar>

    <!-- Konten utama -->
    <main :class="sidebarOpen ? 'sm:ml-56' : 'sm:ml-16'"
        class="transition-all duration-300 p-8 bg-gray-100 min-h-screen">

        <x-navbar :title="$title ?? 'Profil Dosen'" :description="$description ?? 'Pantau dan kelola data profil Anda secara efisien'" />

        <div class="bg-white w-full p-6 shadow-lg rounded">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 mb-4">
                <div class="flex items-center justify-start gap-6">
                    <a href="/home"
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
                <!-- Tombol Edit Dosen -->
                <button type="button" onclick="addEdit()"
                    class="flex items-center gap-2 bg-[#48A6A7] text-white px-4 py-2 rounded-lg hover:bg-[#006A71] transition duration-300 w-full md:w-auto">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828zM4 15h12v2H4v-2z" />
                    </svg>
                    Edit Dosen
                </button>
                <script>
                    window.isProfileEditMode = false;
                    window.addEdit = function () {
                        window.isProfileEditMode = true;
                        $('main input:not(#role):not([data-locked]):disabled, main select:disabled, main textarea:disabled, main button:disabled').each(function () {
                            $(this).removeAttr('disabled');
                        });
                        $('main input:not(#role):not([data-locked]), main select, main textarea, main button').removeClass('cursor-not-allowed opacity-50 opacity-60');
                        // Enable custom file label
                        $('#fileLabel').removeClass('opacity-50 pointer-events-none bg-gray-100').addClass('bg-white cursor-pointer');
                        $('#foto').removeAttr('disabled');
                        // Tampilkan tombol hapus foto hanya saat mode Edit aktif dan foto tersedia
                        const hasPhotoNow = Boolean(window.profileHasSavedFoto)
                            || Boolean(window.pendingAvatarChange)
                            || ($('#foto')[0] && $('#foto')[0].files && $('#foto')[0].files.length > 0);
                        if (hasPhotoNow) {
                            $('#btnHapusFoto').removeClass('hidden').addClass('flex');
                        }
                    }
                </script>
            </div>

            <div class="mt-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                    <!-- Kolom Kiri: Foto Profil (1 Kolom) -->
                    <div class="md:col-span-1 flex items-center justify-center pt-2">
                        @php
                            $dosen = Auth::user()->getTableDatabase();
                            $fotoPath = $dosen?->foto_profile ?? $dosen?->foto ?? null;
                            $hasFoto = !empty($fotoPath) && file_exists(public_path($fotoPath));
                            $isAdmin = Auth::user()->role === 'admin';
                            $avatarInitialsText = Auth::user()->initials();
                        @endphp
                        <div class="relative inline-block">
                            <div class="rounded-full overflow-hidden border-4 border-[#48A6A7] shadow-md bg-[#CBD5E1] flex items-center justify-center shrink-0"
                                style="width: 220px; height: 220px; min-width: 220px; min-height: 220px; max-width: 220px; max-height: 220px; aspect-ratio: 1 / 1; background-color: #CBD5E1;">
                                @if($hasFoto)
                                    <img id="avatarPreview" src="{{ asset($fotoPath) }}" alt="Foto Profil" class="w-full h-full object-cover" style="width: 100%; height: 100%; object-fit: cover; object-position: center; border-radius: 9999px;">
                                    <span id="avatarInitials" class="hidden select-none"
                                        style="font-size: 76px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569;">{{ $avatarInitialsText }}</span>
                                @else
                                    <img id="avatarPreview" src="" alt="Foto Profil" class="w-full h-full object-cover hidden" style="width: 100%; height: 100%; object-fit: cover; object-position: center; border-radius: 9999px;">
                                    <span id="avatarInitials" class="select-none"
                                        style="font-size: 76px; font-weight: 700; line-height: 1; letter-spacing: 0.04em; color: #475569;">{{ $avatarInitialsText }}</span>
                                @endif
                            </div>

                            <!-- Tombol Icon Hapus Foto Profil (hanya tampil saat mode Edit Dosen aktif) -->
                            <button type="button" id="btnHapusFoto" onclick="konfirmasiHapusFoto()"
                                title="Hapus Foto Profil"
                                style="bottom: 8px; right: 8px; width: 42px; height: 42px; background-color: #EF4444; border: 2px solid #ffffff;"
                                onmouseover="this.style.backgroundColor='#DC2626'"
                                onmouseout="this.style.backgroundColor='#EF4444'"
                                class="hidden absolute rounded-full text-white items-center justify-center shadow-lg transition duration-200 cursor-pointer group">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M6 2a1 1 0 00-1 1v1H2a1 1 0 100 2h1v11a2 2 0 002 2h10a2 2 0 002-2V6h1a1 1 0 100-2h-3V3a1 1 0 00-1-1H6zm3 5a1 1 0 012 0v7a1 1 0 11-2 0V7zm-4 0a1 1 0 012 0v7a1 1 0 11-2 0V7zm8 0a1 1 0 012 0v7a1 1 0 11-2 0V7z"
                                        clip-rule="evenodd" />
                                </svg>
                                <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-white border border-gray-300 shadow-lg text-gray-700 text-xs rounded-lg py-1.5 px-3 whitespace-nowrap">
                                    Hapus Foto Profil
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Form Input Data & Tombol Aksi (2 Kolom) -->
                    <div class="md:col-span-2 space-y-6">
                        <form class="space-y-4" action="#" enctype="multipart/form-data">
                            @csrf
                            <!-- Row 1: Nama Lengkap & NIP -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="namaLengkap" class="block mb-1.5 text-sm font-semibold text-gray-800">Nama Lengkap</label>
                                    <input type="text" name="namaLengkap" id="namaLengkap"
                                        class="cursor-not-allowed opacity-60 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 shadow-sm transition"
                                        placeholder="Masukkan nama lengkap beserta gelar"
                                        value="{{ Auth::user()->getTableDatabase()?->nama_lengkap ?? '' }}" required disabled />
                                </div>
                                <div>
                                    <label for="nip" class="block mb-1.5 text-sm font-semibold text-gray-800">NIP</label>
                                    <input type="text" name="nip" id="nip"
                                        class="cursor-not-allowed opacity-60 bg-gray-100 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 shadow-sm transition"
                                        placeholder="Masukkan NIP" value="{{ Auth::user()->getTableDatabase()?->nip ?? '' }}" required @unless($isAdmin) data-locked="true" @endunless disabled />
                                </div>
                            </div>

                            <!-- Row 2: Fakultas & Program Studi -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="fakultas" class="block mb-1.5 text-sm font-semibold text-gray-800">Fakultas</label>
                                    <select
                                        class="bg-gray-100 cursor-not-allowed opacity-60 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 shadow-sm transition"
                                        id="fakultas" name="fakultas" disabled>
                                        <option disabled selected>Pilih Fakultas</option>
                                        <option value="Fakultas Kedokteran"
                                            {{ Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Kedokteran' ? 'selected' : '' }}>
                                            Fakultas Kedokteran</option>
                                        <option value="Fakultas Kedokteran Gigi"
                                            {{ Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Kedokteran Gigi' ? 'selected' : '' }}>
                                            Fakultas Kedokteran Gigi</option>
                                        <option value="Fakultas Psikologi"
                                            {{ Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Psikologi' ? 'selected' : '' }}>
                                            Fakultas Psikologi</option>
                                        <option value="Fakultas Ekonomi dan Bisnis"
                                            {{ Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Ekonomi' || Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Ekonomi dan Bisnis' ? 'selected' : '' }}>
                                            Fakultas Ekonomi dan Bisnis</option>
                                        <option value="Fakultas Teknologi Informasi"
                                            {{ Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Teknologi Informasi' ? 'selected' : '' }}>
                                            Fakultas Teknologi Informasi</option>
                                        <option value="Fakultas Hukum"
                                            {{ Auth::user()->getTableDatabase()?->fakultas == 'Fakultas Hukum' ? 'selected' : '' }}>
                                            Fakultas Hukum</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="prodi" class="block mb-1.5 text-sm font-semibold text-gray-800">Program Studi</label>
                                    <select
                                        class="bg-gray-100 cursor-not-allowed opacity-60 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 shadow-sm transition"
                                        id="prodi" name="prodi" disabled>
                                        <option disabled selected>Pilih Program Studi</option>
                                        <option value="Prodi Kedokteran"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Kedokteran' ? 'selected' : '' }}>
                                            Prodi Kedokteran</option>
                                        <option value="Prodi Kedokteran Gigi"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Kedokteran Gigi' ? 'selected' : '' }}>
                                            Prodi Kedokteran Gigi</option>
                                        <option value="Prodi Psikologi"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Psikologi' ? 'selected' : '' }}>
                                            Prodi Psikologi</option>
                                        <option value="Prodi Akutansi"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Akutansi' ? 'selected' : '' }}>
                                            Prodi Akutansi</option>
                                        <option value="Prodi Manajemen"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Manajemen' ? 'selected' : '' }}>
                                            Prodi Manajemen</option>
                                        <option value="Prodi Teknik Informatika"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Teknik Informatika' ? 'selected' : '' }}>
                                            Prodi Teknik Informatika</option>
                                        <option value="Prodi Perpustakaan Sains Informasi"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Perpustakaan Sains Informasi' ? 'selected' : '' }}>
                                            Prodi Perpustakaan Sains Informasi</option>
                                        <option value="Prodi Hukum"
                                            {{ Auth::user()->getTableDatabase()?->prodi == 'Prodi Hukum' ? 'selected' : '' }}>
                                            Prodi Hukum</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Row 3: Nomer Telepon & Peran -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="nomerTelpon" class="block mb-1.5 text-sm font-semibold text-gray-800">Nomer Telepon</label>
                                    <input type="text" name="nomerTelpon" id="nomerTelpon"
                                        class="bg-gray-100 cursor-not-allowed opacity-60 border border-gray-400 text-gray-900 text-sm rounded-lg focus:ring-[#48A6A7] focus:border-[#48A6A7] block w-full p-2.5 shadow-sm transition"
                                        placeholder="Masukkan nomer telepon" value="{{ Auth::user()->getTableDatabase()?->no_telepon ?? '' }}" required disabled />
                                </div>
                                <div>
                                    <label for="role" class="block mb-1.5 text-sm font-semibold text-gray-800">Peran</label>
                                    <div class="flex items-center rounded-lg border border-gray-400 overflow-hidden bg-gray-100 shadow-sm">
                                        <div class="bg-[#48A6A7] px-3 py-2.5 flex items-center justify-center text-white shrink-0">
                                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M4 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4z"></path>
                                                <circle cx="12" cy="8" r="2.5"></circle>
                                                <path d="M8 14c0-1.5 1.8-2.5 4-2.5s4 1 4 2.5"></path>
                                                <path d="M4 18a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2"></path>
                                            </svg>
                                        </div>
                                        <input type="text" name="role" id="role"
                                            class="cursor-not-allowed bg-transparent text-gray-900 text-sm font-medium block w-full px-3 py-2.5 focus:outline-none"
                                            value="{{ Auth::user()->roleLabel() }}" disabled readonly />
                                    </div>
                                </div>
                            </div>

                            <!-- Row 4: Unggah Foto Baru -->
                            <div>
                                <label class="block mb-1.5 text-sm font-semibold text-gray-800">Unggah Foto Baru</label>
                                <div class="relative w-full">
                                    <label id="fileLabel"
                                        onclick="if(!document.getElementById('foto').disabled){event.preventDefault();window.openAvatarPickerModal && window.openAvatarPickerModal();}"
                                        class="w-full flex items-center bg-gray-100 border border-gray-400 rounded-lg overflow-hidden opacity-50 pointer-events-none shadow-sm transition">
                                        <span class="px-5 py-2.5 bg-[#48A6A7] text-white text-sm font-semibold shrink-0 transition">Pilih Foto</span>
                                        <span class="px-4 text-sm text-gray-500 truncate" id="file-name-label">Tidak ada file dipilih</span>
                                        <input type="file" id="foto" name="foto" accept="image/*" class="hidden"
                                            disabled onchange="handleFileChange(this)" />
                                    </label>
                                    <p class="text-xs text-gray-400 mt-1">Format: JPG, JPEG, PNG, WEBP. Maks. 2MB. Klik "Edit Dosen" untuk mengaktifkan.</p>
                                </div>
                            </div>
                        </form>

                        <!-- Tombol Aksi di Kanan Bawah Form -->
                        <div class="pt-4 flex justify-end items-center gap-3">
                            <button id="cancel" type="button" disabled onclick="window.location.reload()"
                                class="px-6 py-2.5 rounded-lg border border-gray-400 text-gray-700 bg-white hover:bg-gray-100 font-medium text-sm transition duration-200 shadow-sm cursor-not-allowed opacity-50">
                                Batal Perubahan
                            </button>
                            <button id="update" type="button" onclick="updateDosen()" disabled
                                class="px-6 py-2.5 rounded-lg bg-[#48A6A7] hover:bg-[#006A71] text-white font-medium text-sm transition duration-200 shadow-sm cursor-not-allowed opacity-50">
                                Simpan Perubahan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                window.getData = function () {
                    let form_data = new FormData();
                    let id = @json(Auth::user()->getTableDatabase()?->id);
                    let file = $("#foto")[0].files[0];
                    let namaLengkap = $("#namaLengkap").val() || (@json(Auth::user()->getTableDatabase()?->nama_lengkap) === null ?
                        "Masukkan nama lengkap beserta gelar" : @json(Auth::user()->getTableDatabase()?->nama_lengkap));
                    let nip = $("#nip").val() || (@json(Auth::user()->getTableDatabase()?->nip) === null ? "Masukkan NIP" : @json(Auth::user()->getTableDatabase()?->nip));
                    let fakultas = $("#fakultas").val() || @json(Auth::user()->getTableDatabase()?->fakultas);
                    let prodi = $("#prodi").val() || @json(Auth::user()->getTableDatabase()?->prodi);
                    let nomerTelpon = $("#nomerTelpon").val() ||
                        (@json(Auth::user()->getTableDatabase()?->no_telepon ?? Auth::user()->getTableDatabase()?->no_telpon) === null ? "Masukkan nomer telepon" : @json(Auth::user()->getTableDatabase()?->no_telepon ?? Auth::user()->getTableDatabase()?->no_telpon));

                    form_data.append("_token", "{{ csrf_token() }}");
                    form_data.append("id", id);
                    if (file) {
                        form_data.append("foto", file);
                    }
                    form_data.append("namaLengkap", namaLengkap);
                    form_data.append("fakultas", fakultas);
                    form_data.append("prodi", prodi);
                    if (!$("#nip").is('[data-locked]') && $("#nip").val() != "") {
                        form_data.append("nip", nip);
                    }
                    form_data.append("nomerTelpon", nomerTelpon);

                    return form_data;
                }

                window.pendingDeleteFoto = false;

                window.updateDosen = function () {
                    const $updateBtn = $('#update');
                    if ($updateBtn.data('submitting')) {
                        return;
                    }
                    $updateBtn.data('submitting', true).prop('disabled', true).addClass('opacity-60 cursor-wait');

                    let commitAvatar;
                    if (window.pendingDeleteFoto) {
                        commitAvatar = new Promise(function (resolve, reject) {
                            $.ajax({
                                type: "POST",
                                url: "{{ route('delete.foto.dosen') }}",
                                data: {
                                    _token: "{{ csrf_token() }}",
                                    id: @json(Auth::user()->getTableDatabase()?->id),
                                    is_self_profile: true,
                                },
                                success: function (res) {
                                    window.pendingDeleteFoto = false;
                                    window.profileHasSavedFoto = false;
                                    resolve(res);
                                },
                                error: function (xhr) {
                                    let msg = "Gagal menghapus foto profil.";
                                    try {
                                        const res = JSON.parse(xhr.responseText);
                                        msg = res.message || msg;
                                    } catch (e) {}
                                    reject(msg);
                                }
                            });
                        });
                    } else if (typeof window.commitPendingAvatarChange === 'function') {
                        commitAvatar = window.commitPendingAvatarChange();
                    } else {
                        commitAvatar = Promise.resolve(null);
                    }

                    commitAvatar.then(function () {
                        $.ajax({
                            type: "POST",
                            url: "{{ route('update.dosen') }}",
                            data: getData(),
                            cache: false,
                            contentType: false,
                            processData: false,
                            success: function (response) {
                                $updateBtn.data('submitting', false);
                                Swal.fire({
                                    title: "Berhasil",
                                    text: "Data dosen berhasil diubah!",
                                    icon: "success",
                                    confirmButtonText: "Oke",
                                }).then(() => {
                                    window.location.reload();
                                });
                            },
                            error: function (xhr) {
                                $updateBtn.data('submitting', false).prop('disabled', false).removeClass('opacity-60 cursor-wait');
                                let msg = "Terjadi kesalahan saat menyimpan data.";
                                try {
                                    const response = JSON.parse(xhr.responseText);
                                    msg = response.message || (response.errors ? Object.values(response.errors).flat().join(', ') : msg);
                                } catch (e) {}
                                Swal.fire({
                                    title: "Update Gagal",
                                    text: msg,
                                    icon: "error",
                                    confirmButtonText: "Oke",
                                });
                            }
                        });
                    }).catch(function (avatarErrMsg) {
                        $updateBtn.data('submitting', false).prop('disabled', false).removeClass('opacity-60 cursor-wait');
                        Swal.fire({
                            title: "Update Gagal",
                            text: typeof avatarErrMsg === 'string' ? avatarErrMsg : "Gagal menyimpan foto profil.",
                            icon: "error",
                            confirmButtonText: "Oke",
                        });
                    });
                }
                window.handleFileChange = function (input) {
                    const label = document.getElementById('file-name-label');
                    if (input.files && input.files[0]) {
                        label.textContent = input.files[0].name;
                        let reader = new FileReader();
                        reader.onload = function (e) {
                            $('#avatarPreview').attr('src', e.target.result).removeClass('hidden');
                            $('#avatarInitials').addClass('hidden');
                            $('#btnHapusFoto').removeClass('hidden').addClass('flex');
                        };
                        reader.readAsDataURL(input.files[0]);
                    } else {
                        label.textContent = 'Tidak ada file dipilih';
                    }
                };

                window.profileHasSavedFoto = @json($hasFoto);

                window.konfirmasiHapusFoto = function () {
                    const hasSavedFoto = Boolean(window.profileHasSavedFoto);
                    const fileInput = document.getElementById('foto');

                    Swal.fire({
                        title: "Hapus Foto Profil?",
                        text: hasSavedFoto
                            ? "Foto profil akan dihapus setelah Anda menekan tombol Simpan Perubahan."
                            : "Apakah Anda yakin ingin membatalkan foto profil yang dipilih?",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonColor: "#EF4444",
                        cancelButtonColor: "#6B7280",
                        confirmButtonText: "Ya, Hapus",
                        cancelButtonText: "Batal",
                    }).then((result) => {
                        if (result.isConfirmed) {
                            if (fileInput) {
                                fileInput.value = '';
                            }
                            if (typeof window.clearPendingAvatarChange === 'function') {
                                window.clearPendingAvatarChange();
                            }

                            window.pendingDeleteFoto = hasSavedFoto;

                            document.getElementById('file-name-label').textContent = hasSavedFoto
                                ? 'Foto akan dihapus (klik Simpan Perubahan)'
                                : 'Tidak ada file dipilih';
                            $('#avatarPreview').attr('src', '').addClass('hidden');
                            $('#avatarInitials').removeClass('hidden');
                            $('#btnHapusFoto').addClass('hidden').removeClass('flex');
                        }
                    });
                };
            </script>


        </div>

    </main>

    @include('components.avatar-picker-modal')

</body>

</html>