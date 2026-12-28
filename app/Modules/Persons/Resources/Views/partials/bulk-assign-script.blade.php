{{--
    Assign: the row checkboxes belong to the delete form, so the ticked ids
    are copied into this form as it goes. After a refusal the modal opens
    again on the first field with an error.
--}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('bulk-assign-modal');
    const form = document.getElementById('clients-bulk-assign');

    form.addEventListener('submit', function () {
        form.querySelectorAll('input[name="ids[]"]').forEach(i => i.remove());
        document.querySelectorAll('.js-client-check:checked').forEach(function (box) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = box.value;
            form.appendChild(input);
        });
    });

    modal.addEventListener('shown.bs.modal', function () {
        (form.querySelector('.is-invalid') || form.querySelector('select')).focus();
    });

    @if($errors->bulkAssign->any())
    bootstrap.Modal.getOrCreateInstance(modal).show();
    @endif
});
</script>
