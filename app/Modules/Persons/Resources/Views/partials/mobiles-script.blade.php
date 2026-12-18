{{-- Adds and removes the extra number boxes, then shows the first invalid field. --}}
<script>
    (function () {
        var list = document.getElementById('other-mobiles');
        var template = document.getElementById('other-mobile-template');
        var add = document.getElementById('add-mobile');

        if (list && template && add) {
            var max = parseInt(list.dataset.max, 10);
            // Only ever goes up, so a removed box never hands its index, and
            // the message that belongs to it, to another number.
            var next = list.children.length;
            list.querySelectorAll('input').forEach(function (input) {
                var index = parseInt((input.name.match(/\[(\d+)\]/) || [])[1], 10);
                if (index >= next) { next = index + 1; }
            });

            var sync = function () {
                add.style.display = list.children.length >= max ? 'none' : '';
            };

            add.addEventListener('click', function () {
                var holder = document.createElement('div');
                holder.innerHTML = template.innerHTML.replace(/__INDEX__/g, next++);
                var row = holder.firstElementChild;
                list.appendChild(row);
                if (window.feather) { window.feather.replace(); }
                row.querySelector('input').focus();
                sync();
            });

            list.addEventListener('click', function (event) {
                var button = event.target.closest('.js-remove-mobile');
                if (button) {
                    button.closest('.js-mobile-row').remove();
                    sync();
                }
            });

            sync();
        }

        var invalid = document.querySelector('.theme-form .is-invalid');
        if (invalid) {
            invalid.scrollIntoView({ block: 'center' });
            invalid.focus({ preventScroll: true });
        }
    })();
</script>
