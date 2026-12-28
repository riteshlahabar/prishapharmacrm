{{--
    The row checkboxes of the client list: select-all, and the live count on
    every button that needs a ticked client (Assign, Delete Selected).
--}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const all = document.getElementById('select-all-clients');
    const boxes = Array.from(document.querySelectorAll('.js-client-check'));

    function refresh() {
        const ticked = boxes.filter(b => b.checked).length;
        document.querySelectorAll('.js-client-count').forEach(c => { c.textContent = ticked; });
        document.querySelectorAll('.js-needs-clients').forEach(b => { b.disabled = ticked === 0; });
        all.checked = boxes.length > 0 && ticked === boxes.length;
        all.indeterminate = ticked > 0 && ticked < boxes.length;
    }

    all.addEventListener('change', function () {
        boxes.forEach(b => { b.checked = all.checked; });
        refresh();
    });
    boxes.forEach(b => b.addEventListener('change', refresh));

    refresh();
});
</script>
