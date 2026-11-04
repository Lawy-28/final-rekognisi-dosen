{{-- Field Unggah Bukti (drag & drop) dengan animasi progress bar garis hijau. Dipakai di semua form tambah data. --}}
<div>
    <label class="block mb-2 text-sm font-medium text-gray-900">
        Unggah Bukti
        <span class="text-gray-400 font-normal">(Opsional – PDF, JPG, PNG, maks. 5 MB)</span>
    </label>

    <label for="bukti_file" id="bukti_dropzone" class="relative flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition-all px-4 overflow-hidden" style="height: 128px; min-height: 128px;">
        {{-- State 1: Tampilan Default --}}
        <div id="dropzone-default" class="flex flex-col items-center justify-center text-center">
            <svg id="upload-icon" class="w-10 h-10 mb-1 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
            </svg>
            <p id="dropzone-text" class="text-sm text-gray-500 font-medium">Drag File Kesini/Tap Disini</p>
        </div>

        {{-- State 2: Saat Progress Mengunggah (Garis Hijau Mengisi Sedikit demi Sedikit) --}}
        <div id="dropzone-progress" class="flex flex-col items-center justify-center w-full max-w-xs px-2 text-center" style="display: none;">
            <div class="flex items-center justify-between w-full mb-1.5 px-0.5">
                <span id="progress-filename" class="text-xs font-semibold text-gray-700 truncate" style="max-width: 190px;">nama_file.pdf</span>
                <span id="progress-percent" class="text-xs font-bold text-emerald-600" style="color: #10B981;">0%</span>
            </div>
            {{-- Garis Progres Hijau --}}
            <div class="w-full bg-gray-200 rounded-full overflow-hidden" style="height: 10px; background-color: #E5E7EB; border-radius: 9999px;">
                <div id="progress-bar-fill" style="width: 0%; height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #34D399, #10B981, #059669); transition: width 0.1s ease-out;"></div>
            </div>
            <p class="text-[11px] text-gray-500 mt-2 flex items-center justify-center gap-1.5 font-medium" style="font-size: 11px; margin-top: 8px;">
                <svg class="animate-spin" style="width: 14px; height: 14px; color: #10B981; display: inline-block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Mengunggah file...</span>
            </p>
        </div>

        {{-- State 3: Selesai Terunggah (100%) --}}
        <div id="dropzone-success" class="flex flex-col items-center justify-center w-full max-w-sm px-2 text-center" style="display: none;">
            <div class="rounded-full flex items-center justify-center mb-1" style="width: 32px; height: 32px; background-color: #D1FAE5; color: #059669;">
                <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <p class="text-xs font-semibold text-emerald-700 truncate px-2" id="success-filename" style="color: #047857; max-width: 260px;">file.pdf</p>
            <div class="flex items-center justify-center gap-2" style="font-size: 11px; margin-top: 2px;">
                <span id="success-filesize" class="text-gray-500">0 KB</span>
                <span class="text-gray-300">•</span>
                <span class="font-semibold" style="color: #059669;">File berhasil diunggah</span>
            </div>
            <span class="hover:underline" style="font-size: 10px; color: #48A6A7; margin-top: 4px;">Klik untuk ganti file</span>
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
        const input       = document.getElementById('bukti_file');
        const zone        = document.getElementById('bukti_dropzone');
        const defaultBox  = document.getElementById('dropzone-default');
        const progressBox = document.getElementById('dropzone-progress');
        const successBox  = document.getElementById('dropzone-success');
        const barFill     = document.getElementById('progress-bar-fill');
        const percentText = document.getElementById('progress-percent');
        const filenameTxt = document.getElementById('progress-filename');
        const successName = document.getElementById('success-filename');
        const successSize = document.getElementById('success-filesize');

        if (!input || !zone) return;

        let timer = null;

        function resetTampilan() {
            if (timer) clearInterval(timer);
            input.value = '';
            if (defaultBox) defaultBox.style.display = 'flex';
            if (progressBox) progressBox.style.display = 'none';
            if (successBox) successBox.style.display = 'none';
            if (barFill) barFill.style.width = '0%';
        }
        window.resetUploadBukti = resetTampilan;

        const form = zone.closest('form');
        if (form) {
            form.addEventListener('reset', resetTampilan);
        }

        function mulaiAnimasiUpload(file) {
            if (timer) clearInterval(timer);

            // Beralih ke tampilan animasi progress
            defaultBox.style.display = 'none';
            successBox.style.display = 'none';
            progressBox.style.display = 'flex';

            filenameTxt.textContent = file.name;
            barFill.style.width = '0%';
            percentText.textContent = '0%';

            let progress = 0;
            // Garis hijau berjalan bertahap sedikit demi sedikit sampai penuh
            timer = setInterval(function () {
                const step = Math.floor(Math.random() * 6) + 4; // 4% - 9%
                progress += step;

                if (progress >= 100) {
                    progress = 100;
                    clearInterval(timer);
                    barFill.style.width = '100%';
                    percentText.textContent = '100%';

                    // Jeda sedikit setelah penuh agar garis hijau 100% terlihat jelas, lalu status selesai
                    setTimeout(function () {
                        progressBox.style.display = 'none';
                        successBox.style.display = 'flex';

                        successName.textContent = file.name;
                        const kb = (file.size / 1024).toFixed(1);
                        successSize.textContent = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : kb + ' KB';
                    }, 250);
                } else {
                    barFill.style.width = progress + '%';
                    percentText.textContent = progress + '%';
                }
            }, 40);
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
            mulaiAnimasiUpload(file);
            return true;
        }

        input.addEventListener('change', function () {
            if (input.files && input.files[0]) {
                validasiDanTampilkan(input.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => {
            e.preventDefault();
            zone.style.borderColor = '#10B981';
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