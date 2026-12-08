<script>
    /* Helper unggah berkas: validasi di sisi klien + pesan kegagalan yang jelas.
       Digunakan bersama oleh seluruh modul (Rekognisi, HKI, Publikasi, Penelitian, Pengabdian, Rekognisi Lainnya). */
    (function () {
        if (window._uploadHelperLoaded) return;
        window._uploadHelperLoaded = true;

        const MAKS_MB = 5;
        const FORMAT_DEFAULT = ['pdf', 'jpg', 'jpeg', 'png'];
        const MIME_ALLOWED = ['application/pdf', 'image/jpeg', 'image/png'];

        /* Mengembalikan {title, text} bila berkas tidak valid, atau null bila valid. */
        window.validasiBerkasBukti = function (file, customFormats) {
            if (!file) return null;

            const formats = (Array.isArray(customFormats) && customFormats.length > 0)
                ? customFormats.map(function (f) { return f.toLowerCase(); })
                : FORMAT_DEFAULT;

            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const mime = (file.type || '').toLowerCase();
            if (!formats.includes(ext) || (mime && !MIME_ALLOWED.includes(mime))) {
                return {
                    title: 'Format File Tidak Didukung',
                    text: 'Format file tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.'
                };
            }
            if (file.size > MAKS_MB * 1024 * 1024) {
                return {
                    title: 'Ukuran File Terlalu Besar',
                    text: 'Ukuran file maksimal 5 MB.'
                };
            }
            return null;
        };

        /* Dipakai di input file biasa: tolak langsung saat berkas dipilih. */
        window.cekBerkasPilihan = function (input, customFormats) {
            if (!input || !input.files || !input.files[0]) return;
            const galat = window.validasiBerkasBukti(input.files[0], customFormats);
            if (galat) {
                input.value = '';
                Swal.fire({ icon: 'error', title: galat.title, text: galat.text, confirmButtonText: 'Oke' });
            }
        };

        /* Terjemahkan respons gagal dari server menjadi pesan untuk pengguna. */
        window.pesanGagalUnggah = function (xhr) {
            const status = xhr ? xhr.status : 0;
            const res = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};

            if (status === 0) {
                return { title: 'Koneksi Bermasalah', text: 'Unggahan gagal karena gangguan jaringan. Periksa koneksi internet Anda lalu coba lagi.', retry: true };
            }
            if (status === 413) {
                return { title: 'Ukuran Berkas Terlalu Besar', text: 'Ukuran berkas melebihi batas maksimal ' + MAKS_MB + ' MB.', retry: false };
            }
            if (status === 419) {
                return { title: 'Sesi Berakhir', text: 'Sesi Anda telah berakhir. Muat ulang halaman lalu coba unggah kembali.', retry: false, reload: true };
            }
            if (status === 422) {
                const errs = res.errors || {};
                const fieldBukti = errs.bukti_rekognisi || errs.file || errs.bukti || errs.bukti_file;
                const pesan = (fieldBukti && fieldBukti[0])
                    || Object.values(errs).flat()[0]
                    || res.message
                    || 'Data yang dikirim tidak valid.';
                return { title: fieldBukti ? 'Berkas Bukti Tidak Valid' : 'Data Tidak Valid', text: pesan, retry: false };
            }
            if (status === 408 || status === 429 || status >= 500) {
                return { title: 'Terjadi Gangguan', text: 'Server sedang bermasalah atau unggahan terputus. Silakan coba lagi.', retry: true };
            }
            return { title: 'Gagal', text: res.message || res.error || 'Terjadi kesalahan saat mengunggah berkas.', retry: true };
        };

        /* Tampilkan pesan gagal; beri tombol "Coba Lagi" bila penyebabnya gangguan jaringan/server. */
        window.tampilkanGagalUnggah = function (xhr, ulangi) {
            const info = window.pesanGagalUnggah(xhr);
            const bisaUlang = !!(info.retry && typeof ulangi === 'function');

            Swal.fire({
                icon: 'error',
                title: info.title,
                text: info.text,
                showCancelButton: bisaUlang,
                confirmButtonText: info.reload ? 'Muat Ulang' : (bisaUlang ? 'Coba Lagi' : 'Oke'),
                cancelButtonText: 'Tutup'
            }).then(function (hasil) {
                if (!hasil.isConfirmed) return;
                if (info.reload) { window.location.reload(); }
                else if (bisaUlang) { ulangi(); }
            });
        };
    })();
</script>
