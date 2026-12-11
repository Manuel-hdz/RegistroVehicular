{{-- Revisión rápida: se marca solo lo que NO está bien; $side = out | in. --}}
<div style="grid-column: 1/-1;">
    <label>Revisión de la unidad <span class="form-hint">(marca solo lo que esté mal)</span></label>
    <div class="inspection-grid">
        @foreach(\App\Models\Movement::INSPECTION_ITEMS as $key => $label)
            <label class="inspection-opt"><input type="checkbox" name="issues_{{ $side }}[]" value="{{ $key }}" @checked(in_array($key, old('issues_'.$side, []), true))> {{ $label }}</label>
        @endforeach
    </div>
</div>
<div style="grid-column: 1/-1;">
    <label for="photo_{{ $side }}">Fotografía (opcional)</label>
    <input id="photo_{{ $side }}" name="photo_{{ $side }}" type="file" accept="image/*" class="js-photo-resize">
    <div class="form-hint">Útil si hay un golpe o daño: queda como evidencia de cómo {{ $side === 'out' ? 'salió' : 'regresó' }} la unidad.</div>
</div>
@once
    @push('scripts')
    <style>
        .inspection-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:8px; }
        .inspection-opt { display:flex; align-items:center; gap:8px; padding:10px; border:1px solid #d5ddd8; border-radius:10px; margin:0; font-weight:500; cursor:pointer; }
        .inspection-opt:has(input:checked) { background:#fde8e6; border-color:#d33b2c; color:#a12a1e; }
    </style>
    <script>
        // Reduce la foto del celular a ~1600 px antes de subirla; si el navegador no puede, se sube como está.
        document.querySelectorAll('.js-photo-resize').forEach(function (input) {
            input.addEventListener('change', function () {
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
                            dt.items.add(new File([blob], 'unidad.jpg', { type: 'image/jpeg' }));
                            input.files = dt.files;
                        } catch (e) { /* se sube el original */ }
                    }, 'image/jpeg', 0.82);
                };
                img.src = URL.createObjectURL(file);
            });
        });
    </script>
    @endpush
@endonce
