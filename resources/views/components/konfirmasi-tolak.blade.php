{{-- Dialog konfirmasi penolakan rekognisi dengan kolom komentar wajib (User Story C-01). --}}
<script>
    window.konfirmasiPenolakanRekognisi = function (judul) {
        return Swal.fire({
            title: judul || 'Konfirmasi Penolakan',
            input: 'textarea',
            inputLabel: 'Alasan Penolakan',
            inputPlaceholder: 'Tuliskan alasan penolakan pengajuan rekognisi...',
            inputAttributes: {
                'aria-label': 'Alasan Penolakan',
                rows: 4
            },
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#6B7280',
            confirmButtonText: 'Tolak Pengajuan',
            cancelButtonText: 'Batal',
            preConfirm: function (value) {
                var trimmed = (value || '').trim();
                if (!trimmed) {
                    Swal.showValidationMessage('Alasan penolakan wajib diisi.');
                    return false;
                }
                return trimmed;
            }
        }).then(function (result) {
            if (result.isConfirmed && result.value) {
                return result.value;
            }
            return null;
        });
    };
</script>
