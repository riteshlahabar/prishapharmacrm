{{--
    Delete Selected: select-all, the live count on the button, and a confirm
    before the form goes. The server re-checks permission and every id.
--}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('clients-bulk-delete');
    const button = document.getElementById('bulk-delete-btn');
    const count = document.getElementById('bulk-delete-count');
    const all = document.getElementById('select-all-clients');
    if (!form || !button) return;

    const boxes = () => Array.from(document.querySelectorAll('.js-client-check'));

    function refresh() {
        const list = boxes();
        const ticked = list.filter(b => b.checked).length;
        count.textContent = ticked;
        button.disabled = ticked === 0;
        if (all) {
            all.checked = list.length > 0 && ticked === list.length;
            all.indeterminate = ticked > 0 && ticked < list.length;
        }
    }

    if (all) {
        all.addEventListener('change', function () {
            boxes().forEach(b => { b.checked = all.checked; });
            refresh();
        });
    }
    boxes().forEach(b => b.addEventListener('change', refresh));

    form.addEventListener('submit', function (e) {
        const ticked = boxes().filter(b => b.checked).length;
        if (ticked === 0 || !confirm('Delete ' + ticked + ' selected client(s)? This cannot be undone.')) {
            e.preventDefault();
        }
    });

    refresh();
});
</script>
