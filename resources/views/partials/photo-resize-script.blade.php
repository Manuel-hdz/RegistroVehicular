@once
    @push('scripts')
    <script>
        // Reduce la foto del celular a ~1600 px antes de subirla; si el navegador no puede, se sube como está.
        // Escucha en el documento para incluir las filas que se agregan después.
        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input.matches('.js-photo-resize')) { return; }
            var file = input.files[0];
            if (!file) { return; }
            var img = new Image();
            img.onload = function () {
                var scale = Math.min(1, 1600 / Math.max(img.width, img.height));
                if (scale === 1 && file.size < 1500000) { return; }
                var canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                    } catch (e) { /* se sube el original */ }
                }, 'image/jpeg', 0.82);
            };
            img.src = URL.createObjectURL(file);
        });
        // PHP descarta sin avisar los archivos después del 20: mejor detenerlo aquí.
        document.addEventListener('submit', function (event) {
            var photos = Array.from(event.target.querySelectorAll('.js-photo-resize')).filter(function (i) { return i.files.length; });
            if (photos.length > 20) {
                event.preventDefault();
                alert('Se pueden subir hasta 20 fotos a la vez. Guarda primero 20 y agrega las demás al editar.');
            }
        });
    </script>
    @endpush
@endonce
