{{-- Dialog konfirmasi hapus (seragam dengan halaman Rekognisi Lainnya). --}}
<script>
    function konfirmasiHapus(teks) {
        return Swal.fire({
            title: 'Konfirmasi Hapus',
            text: teks || 'Apakah Anda yakin ingin menghapus data ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#6B7280',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) { return result.isConfirmed; });
    }
</script>
@include('components.konfirmasi-tolak')