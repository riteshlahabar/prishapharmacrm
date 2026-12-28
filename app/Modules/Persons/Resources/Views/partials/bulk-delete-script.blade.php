{{--
    Delete Selected: a confirm before the form goes. The ticking and the live
    count are in selection-script. The server re-checks permission and every id.
--}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('clients-bulk-delete').addEventListener('submit', function (e) {
        const ticked = document.querySelectorAll('.js-client-check:checked').length;
        if (ticked === 0 || !confirm('Delete ' + ticked + ' selected client(s)? This cannot be undone.')) {
            e.preventDefault();
        }
    });
});
</script>
