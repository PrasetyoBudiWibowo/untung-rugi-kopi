<script>
(function() {
    const formatThousand = function(digits) {
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    const handleThousandInput = function(field, event) {
        const hidden = document.getElementById(field.dataset.thousandInput);

        if (!hidden) {
            return;
        }

        const allowDecimal = field.hasAttribute('data-allow-decimal');
        const caret = field.selectionStart;
        let raw = field.value;

        if (allowDecimal && event && event.inputType === 'insertText' && event.data === '.') {
            raw = raw.slice(0, caret - 1) + ',' + raw.slice(caret);
        }

        const cleaned = raw.replace(/[^\d,]/g, '');
        const commaIndex = cleaned.indexOf(',');
        const hasComma = allowDecimal && commaIndex !== -1;

        let integerDigits = commaIndex === -1 ? cleaned : cleaned.slice(0, commaIndex);
        const decimals = hasComma ? cleaned.slice(commaIndex + 1).replace(/,/g, '').slice(0, 3) : '';

        integerDigits = integerDigits.replace(/^0+(?=\d)/, '');

        if (integerDigits === '' && hasComma) {
            integerDigits = '0';
        }

        const formatted = formatThousand(integerDigits) + (hasComma ? ',' + decimals : '');

        // Jaga posisi kursor berdasarkan jumlah angka dan koma di sebelah kirinya.
        const significantBeforeCaret = raw.slice(0, caret).replace(/[^\d,]/g, '').length;
        let position = 0;
        let seen = 0;

        while (position < formatted.length && seen < significantBeforeCaret) {
            if (/[\d,]/.test(formatted[position])) {
                seen++;
            }

            position++;
        }

        field.value = formatted;
        field.setSelectionRange(position, position);
        hidden.value = integerDigits + (hasComma && decimals !== '' ? ',' + decimals : '');
    };

    document.addEventListener('input', function(event) {
        const field = event.target;

        if (!field.matches || !field.matches('input[data-thousand-input]')) {
            return;
        }

        handleThousandInput(field, event);
    });
})();
</script>