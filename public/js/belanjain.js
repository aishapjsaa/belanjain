// Belanjain: tampilan rupiah real-time, nilai tersimpan tetap angka untuk MySQL.
(function () {
    'use strict';

    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    function onlyNumbers(value) {
        return String(value ?? '').replace(/[^0-9]/g, '');
    }

    function bindMoneyField(input) {
        const hiddenId = input.dataset.rupiahTarget;
        const hidden = hiddenId ? document.getElementById(hiddenId) : null;
        if (!hidden) return;

        function sync() {
            const digits = onlyNumbers(input.value);
            hidden.value = digits === '' ? '' : String(Number(digits));
            input.value = digits === '' ? '' : rupiah.format(Number(digits));
        }

        // Angka contoh dan input lama akan ditampilkan sebagai "45.000".
        input.value = rupiah.format(Number(onlyNumbers(hidden.value) || '0'));
        input.addEventListener('input', sync);
        input.addEventListener('blur', sync);
        input.form?.addEventListener('submit', function (event) {
            sync();
            if (input.required && hidden.value === '') {
                event.preventDefault();
                input.focus();
                input.setCustomValidity('Isi nominal terlebih dahulu.');
                input.reportValidity();
            } else {
                input.setCustomValidity('');
            }
        });
    }

    document.querySelectorAll('[data-rupiah-display]').forEach(bindMoneyField);
    document.querySelectorAll('[data-dismiss-flash]').forEach(button => {
        button.addEventListener('click', () => button.closest('.flash-message')?.remove());
    });
})();