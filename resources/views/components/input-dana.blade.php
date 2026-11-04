{{-- Format input dana: tampil dengan titik pemisah ribuan (10.000.000), dikirim sebagai angka biasa. --}}
<script>
    function formatRibuan(nilai) {
        const digit = String(nilai).replace(/\D/g, '');
        return digit.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function ambilAngkaDana() {
        return String($('#dana').val() || '').replace(/\./g, '');
    }
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('dana');
        if (!el) return;
        el.value = formatRibuan(el.value);
        el.addEventListener('input', function () {
            el.value = formatRibuan(el.value);
        });
    });
</script>