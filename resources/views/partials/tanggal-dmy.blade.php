{{-- Semua input tanggal ditampilkan dd/mm/yyyy; nilai yang dikirim ke server tetap yyyy-mm-dd. --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
    document.querySelectorAll('input[type="date"]').forEach(function (el) {
        flatpickr(el, {
            locale: 'id',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: true,
            minDate: el.min || null,
            maxDate: el.max || null,
            onReady: function (d, s, fp) {
                fp.altInput.placeholder = 'dd/mm/yyyy';
                fp.altInput.required = el.required;
            },
            onChange: function () { el.dispatchEvent(new Event('change', { bubbles: true })); }
        });
    });
</script>
