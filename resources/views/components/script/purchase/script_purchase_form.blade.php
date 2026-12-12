<script>
    (function() {
        const quantityField = document.getElementById('quantity');
        const priceField = document.getElementById('total_price');
        const ingredientField = document.getElementById('master_ingredient_code');
        const unitLabel = document.getElementById('quantity-unit');
        const preview = document.getElementById('price-preview');

        const formatThousand = function(digits) {
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        const refreshPreview = function() {
            if (ingredientField && unitLabel) {
                const option = ingredientField.options[ingredientField.selectedIndex];

                unitLabel.textContent = option && option.dataset.unit ? option.dataset.unit : '';
            }

            if (!quantityField || !priceField || !preview) {
                return;
            }

            const quantityText = quantityField.value;
            const priceText = priceField.value;
            const isValid = /^\d+(,\d+)?$/.test(quantityText) && /^\d+$/.test(priceText);
            const quantity = Number(quantityText.replace(',', '.'));
            const price = Number(priceText);

            if (!isValid || quantity <= 0 || price <= 0) {
                preview.textContent = '';
                return;
            }

            const unit = unitLabel ? unitLabel.textContent : '';
            const unitPrice = (price / quantity).toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });

            preview.textContent = 'Harga per satuan: Rp ' + unitPrice + (unit ? ' per ' + unit : '');
        };

        // Kolom tampil berformat ribuan (1.000,5); nilai polos (1000,5)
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

            // Tanpa desimal: bagian setelah koma dibuang, supaya angkanya tidak salah baca.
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
            refreshPreview();
        });

        if (ingredientField) {
            ingredientField.addEventListener('change', refreshPreview);
        }

        refreshPreview();
    })();
</script>