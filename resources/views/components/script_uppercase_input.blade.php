<script>
document.addEventListener('input', function(event) {
    const field = event.target;

    if (!field.matches || !field.matches('input[data-uppercase]')) {
        return;
    }

    const upper = field.value.toUpperCase();

    if (field.value === upper) {
        return;
    }

    const start = field.selectionStart;
    const end = field.selectionEnd;

    field.value = upper;
    field.setSelectionRange(start, end);
});
</script>