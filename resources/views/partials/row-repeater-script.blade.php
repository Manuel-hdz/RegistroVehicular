@push('scripts')
<script>
    (function () {
        // Agrega una fila copiando la última; el índice sólo crece para no chocar con filas que se quitaron.
        let next = 1000;
        document.querySelectorAll('[data-add-row]').forEach(button => button.addEventListener('click', () => {
            const body = document.querySelector('#' + button.dataset.addRow + ' tbody');
            const row = body.lastElementChild.cloneNode(true);
            const index = next++;
            row.querySelectorAll('[data-row-only]').forEach(el => el.remove());
            row.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(/\[\d+\]/, '[' + index + ']');
                field.value = field.type === 'number' ? 1 : '';
            });
            body.appendChild(row);
        }));
        document.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-row]');
            if (! button) return;
            const body = button.closest('tbody');
            if (body.children.length > 1) button.closest('tr').remove();
            else {
                button.closest('tr').querySelectorAll('[data-row-only]').forEach(el => el.remove());
                button.closest('tr').querySelectorAll('input, textarea, select').forEach(field => { field.value = field.type === 'number' ? 1 : ''; });
            }
        });
    })();
</script>
@endpush
