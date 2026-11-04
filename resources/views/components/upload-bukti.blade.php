{{-- Field Unggah Bukti (drag & drop). Dipakai di semua form tambah data. --}}
<div>
    <label class="block mb-2 text-sm font-medium text-gray-900">
        Unggah Bukti
        <span class="text-gray-400 font-normal">(Opsional – PDF, JPG, PNG, maks. 5 MB)</span>
    </label>

    <label for="bukti_file" id="bukti_dropzone" class="flex flex-col items-center justify-center w-full h-40 border-2 border-gray-300 border-dashed rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition-all px-4">
        <div class="flex flex-col items-center justify-center text-center">
            <svg id="upload-icon" class="w-12 h-12 mb-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
            </svg>
            <p id="dropzone-text" class="text-sm sm:text-base text-gray-500 font-medium">Drag File Kesini/Tap Disini</p>
        </div>
        <input type="file" id="bukti_file" name="bukti" class="hidden" accept=".pdf,.jpg,.jpeg,.png"/>
    </label>
</div>

<script>
    /* Gabungkan data form + file bukti menjadi FormData untuk dikirim via AJAX */
    function buatFormDataBukti(data) {
        const fd = new FormData();
        Object.keys(data).forEach(k => fd.append(k, data[k]));
        const input = document.getElementById('bukti_file');
        if (input && input.files.length > 0) fd.append('bukti', input.files[0]);
        return fd;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('bukti_file');
        const zone  = document.getElementById('bukti_dropzone');
        const icon  = document.getElementById('upload-icon');
        const text  = document.getElementById('dropzone-text');
        if (!input || !zone || !text) return;

        function resetTampilan() {
            input.value = '';
            if (icon) icon.style.display = '';
            text.innerHTML = 'Drag File Kesini/Tap Disini';
        }

        function validasiDanTampilkan(file) {
            if (!file) return false;
            if (window.validasiBerkasBukti) {
                const galat = window.validasiBerkasBukti(file);
                if (galat) {
                    resetTampilan();
                    Swal.fire({
                        icon: 'error',
                        title: galat.title,
                        text: galat.text,
                        confirmButtonText: 'Oke'
                    });
                    return false;
                }
            }
            if (icon) icon.style.display = 'none';
            text.innerHTML = '<span class="text-[#48A6A7] font-semibold">File terpilih:</span> ';
            text.appendChild(document.createTextNode(file.name));
            return true;
        }

        input.addEventListener('change', function () {
            if (input.files && input.files[0]) {
                validasiDanTampilkan(input.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => {
            e.preventDefault();
            zone.style.borderColor = '#48A6A7';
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
</script>
