<script>
document.addEventListener('submit', function(event) {
    const form = event.target;

    if (form.hasAttribute('data-ajax-form') || event.defaultPrevented) {
        return;
    }

    if (form.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"]').forEach(function(button) {
        button.disabled = true;
    });
});

window.addEventListener('pageshow', function() {
    document.querySelectorAll('form[data-submitting="1"]').forEach(function(form) {
        form.dataset.submitting = '0';
        form.querySelectorAll('button[type="submit"]').forEach(function(button) {
            button.disabled = false;
        });
    });
});
</script>