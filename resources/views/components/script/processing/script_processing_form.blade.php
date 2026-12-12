<script>
    (function() {
        const ingredientField = document.getElementById('master_ingredient_code');
        const inputField = document.getElementById('input_quantity');
        const outputField = document.getElementById('output_quantity');
        const inputUnitLabel = document.getElementById('input-unit');
        const outputUnitLabel = document.getElementById('output-unit');
        const preview = document.getElementById('processing-preview');

        const formatThousand = function(digits) {
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        const formatRupiah = function(value) {
            return 'Rp ' + value.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        };

        // Harga bahan sumber: dari pilihan bahan (halaman catat) atau dari atribut (halaman ubah).
        const readSourceCost = function() {
            if (ingredientField) {
                const option = ingredientField.options[ingredientField.selectedIndex];

                return option && option.dataset.sourceCost ? option.dataset.sourceCost : '';
            }

            return preview && preview.dataset.sourceCost ? preview.dataset.sourceCost : '';
        };

        const refreshPreview = function() {
            if (ingredientField) {
                const option = ingredientField.options[ingredientField.selectedIndex];

                if (inputUnitLabel) {
                    inputUnitLabel.textContent = option && option.dataset.sourceUnit ? option.dataset.sourceUnit :
                        '';
                }

                if (outputUnitLabel) {
                    outputUnitLabel.textContent = option && option.dataset.unit ? option.dataset.unit : '';
                }
            }

            if (!inputField || !outputField || !preview) {
                return;
            }

            const isValid = /^\d+(,\d+)?$/.test(inputField.value) && /^\d+(,\d+)?$/.test(outputField.value);
            const inputQuantity = Number(inputField.value.replace(',', '.'));
            const outputQuantity = Number(outputField.value.replace(',', '.'));

            if (!isValid || inputQuantity <= 0 || outputQuantity <= 0) {
                preview.textContent = '';
                return;
            }

            const sourceCost = readSourceCost();

            if (sourceCost === '') {
                preview.textContent = 'Modal belum bisa dihitung: bahan sumber belum punya catatan pembelian.';
                return;
            }

            const totalCost = Number(sourceCost) * inputQuantity;
            const unitCost = totalCost / outputQuantity;
            const unit = outputUnitLabel ? outputUnitLabel.textContent : '';

            preview.textContent = 'Modal per ' + (unit || 'satuan') + ' hasil jadi: ' + formatRupiah(unitCost) +
                ' (modal bahan diolah ' + formatRupiah(totalCost) + ')';
        };

        // Kolom tampil berformat ribuan (1.000,5); nilai polos (1000,5) dikirim lewat kolom tersembunyi.
        const handleThousandInput = function(field, event) {
            const hidden = document.getElementById(field.dataset.thousandInput);

            if (!hidden) {
                return;
            }

            const caret = field.selectionStart;
            let raw = field.value;

            if (event && event.inputType === 'insertText' && event.data === '.') {
                raw = raw.slice(0, caret - 1) + ',' + raw.slice(caret);
            }

            const cleaned = raw.replace(/[^\d,]/g, '');
            const commaIndex = cleaned.indexOf(',');
            const hasComma = commaIndex !== -1;

            let integerDigits = hasComma ? cleaned.slice(0, commaIndex) : cleaned;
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