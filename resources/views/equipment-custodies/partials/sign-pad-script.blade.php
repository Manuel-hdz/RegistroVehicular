<script>
    // Recuadro de firma: dibuja con mouse o dedo y al enviar el formulario guarda la imagen PNG en el campo oculto.
    document.querySelectorAll('[data-sign-pad]').forEach(function (canvas) {
        const form = canvas.closest('form');
        const input = form.querySelector('[data-sign-value]');
        const ctx = canvas.getContext('2d');
        let drawing = false, drawn = false;

        function fit() {
            if (!canvas.offsetWidth) return; // oculto (formulario plegado): se ajusta al primer trazo
            canvas.width = canvas.offsetWidth;
            canvas.height = canvas.offsetHeight;
            ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.strokeStyle = '#0b1f4d';
            drawn = false;
        }
        function point(e) {
            const r = canvas.getBoundingClientRect();
            return [e.clientX - r.left, e.clientY - r.top];
        }
        canvas.addEventListener('pointerdown', function (e) {
            if (canvas.width !== canvas.offsetWidth) fit();
            drawing = true; canvas.setPointerCapture(e.pointerId);
            ctx.beginPath(); ctx.moveTo(...point(e));
        });
        canvas.addEventListener('pointermove', function (e) {
            if (!drawing) return;
            ctx.lineTo(...point(e)); ctx.stroke(); drawn = true;
        });
        canvas.addEventListener('pointerup', function () { drawing = false; });
        form.querySelector('[data-sign-clear]')?.addEventListener('click', fit);
        form.addEventListener('submit', function (e) {
            input.value = drawn ? canvas.toDataURL('image/png') : '';
            if (!drawn && input.hasAttribute('data-required')) {
                e.preventDefault();
                alert('Dibuja tu firma antes de enviar.');
            }
        });
        fit();
    });
</script>
