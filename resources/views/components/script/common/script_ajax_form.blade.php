<script>
    (function() {
        const getAlertBox = function(form) {
            return form.querySelector('[data-form-alert]') || document.getElementById('ajax-alert');
        };

        const showAlert = function(message, form) {
            const box = getAlertBox(form);

            if (!box) {
                window.alert(message);
                return;
            }

            box.textContent = message;
            box.classList.remove('hidden');
            box.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });
        };

        const clearErrors = function(form) {
            const boxes = [form.querySelector('[data-form-alert]'), document.getElementById('ajax-alert')];

            boxes.forEach(function(box) {
                if (box) {
                    box.textContent = '';
                    box.classList.add('hidden');
                }
            });

            form.querySelectorAll('[data-error-for]').forEach(function(element) {
                element.textContent = '';
            });
        };

        const showFieldErrors = function(form, errors) {
            const leftovers = [];

            Object.keys(errors).forEach(function(field) {
                const element = form.querySelector('[data-error-for="' + field + '"]');
                const message = errors[field][0];

                if (element) {
                    element.textContent = message;
                } else {
                    leftovers.push(message);
                }
            });

            if (leftovers.length > 0) {
                showAlert(leftovers.join(' '), form);
            }
        };

        document.addEventListener('submit', async function(event) {
            const form = event.target;

            if (!form.hasAttribute('data-ajax-form')) {
                return;
            }

            event.preventDefault();

            if (form.dataset.submitting === '1') {
                return;
            }

            const confirmMessage = form.dataset.confirm;

            if (confirmMessage && !window.confirm(confirmMessage)) {
                return;
            }

            const buttons = form.querySelectorAll('button[type="submit"]');
            let redirecting = false;

            form.dataset.submitting = '1';
            buttons.forEach(function(button) {
                button.disabled = true;
            });
            clearErrors(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                let result = null;

                try {
                    result = await response.json();
                } catch (parseError) {
                    result = null;
                }

                if (response.ok && result && result.status) {
                    redirecting = true;
                    window.location.href = result.redirect || window.location.href;
                    return;
                }

                if (response.status === 419) {
                    showAlert('Sesi sudah habis. Muat ulang halaman lalu coba lagi.', form);
                } else if (result && result.errors) {
                    showFieldErrors(form, result.errors);
                } else if (result && result.message) {
                    showAlert(result.message, form);
                } else {
                    showAlert('Terjadi kesalahan pada server. Coba lagi.', form);
                }
            } catch (networkError) {
                showAlert(
                    'Koneksi bermasalah. Periksa jaringan lalu tekan simpan lagi, data tidak akan tersimpan dobel.',
                    form);
            } finally {
                if (!redirecting) {
                    form.dataset.submitting = '0';
                    buttons.forEach(function(button) {
                        button.disabled = false;
                    });
                }
            }
        });
    })();
</script>