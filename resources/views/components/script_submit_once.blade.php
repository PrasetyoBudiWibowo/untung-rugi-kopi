<script>
document.addEventListener('submit', function(event) {
    var form = event.target;

    if (form.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"]').forEach(function(button) {
        button.disabled = true;
        button.classList.add('opacity-60', 'cursor-not-allowed');
    });
});

window.addEventListener('pageshow', function(event) {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('form[data-submitting="1"]').forEach(function(form) {
        form.dataset.submitting = '0';
        form.querySelectorAll('button[type="submit"]').forEach(function(button) {
            button.disabled = false;
            button.classList.remove('opacity-60', 'cursor-not-allowed');
        });
    });
});
</script>