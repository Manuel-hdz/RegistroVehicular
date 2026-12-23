{{-- Varias fotos por campo. $field = nombre del input, $kind = tipo en MovementPhoto, $title, $hint, $camera = abrir la cámara
     directamente. Con $movement (edición) muestra las guardadas, con opción de quitarlas al guardar. --}}
@php($limit = \App\Models\MovementPhoto::LIMITS[$kind])
<div style="grid-column: 1/-1;" class="photo-picker" data-max="{{ $limit }}">
    <label for="{{ $field }}">{{ $title }}</label>
    @isset($movement)
        <div class="photo-picker-list">
            @forelse($movement->photosOf($kind) as $photo)
                <div class="photo-picker-item">
                    <a href="{{ route('movements.photos.show', [$movement, $photo]) }}" target="_blank" rel="noopener" title="Ver foto completa"><img src="{{ route('movements.photos.show', [$movement, $photo]) }}" alt="{{ $title }}: foto {{ $loop->iteration }}" loading="lazy"></a>
                    <label class="photo-picker-remove"><input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('remove_photos', [])))> Quitar</label>
                </div>
            @empty
                <span class="form-hint">Sin fotos guardadas.</span>
            @endforelse
        </div>
    @endisset
    <input id="{{ $field }}" name="{{ $field }}[]" type="file" accept="image/*" multiple @if($camera ?? false) capture="environment" @endif class="photo-picker-input">
    <label for="{{ $field }}" class="btn btn-secondary photo-picker-btn"><i class="bi bi-camera"></i> <span>Agregar foto</span></label>
    <div class="photo-picker-list photo-picker-new"></div>
    <div class="form-hint">{{ $hint }} Hasta {{ $limit }} fotos.@isset($movement) Las que marques en «Quitar» se borran al guardar.@endisset</div>
</div>
@once
    @push('scripts')
    <style>
        .photo-picker { position:relative; }
        .photo-picker-input { position:absolute; width:1px; height:1px; opacity:0; }
        .photo-picker-input:focus-visible + .photo-picker-btn { outline:2px solid currentColor; outline-offset:2px; }
        .photo-picker-btn { display:inline-flex; align-items:center; gap:8px; padding:12px 18px; font-size:1.05rem; margin:4px 0; }
        .photo-picker-list { display:flex; flex-wrap:wrap; gap:10px; margin:6px 0; }
        .photo-picker-list:empty { display:none; }
        .photo-picker-item { position:relative; width:150px; }
        .photo-picker-item img { display:block; width:150px; height:115px; object-fit:cover; border-radius:10px; border:1px solid #d5ddd8; }
        .photo-picker-item:has(input:checked) img { opacity:.35; }
        .photo-picker-remove { display:flex; align-items:center; gap:6px; margin:4px 0 0; font-weight:500; cursor:pointer; }
        .photo-picker-remove input { width:auto; }
        .photo-picker-x { position:absolute; top:4px; right:4px; width:32px; height:32px; border:0; border-radius:50%; background:rgba(0,0,0,.65); color:#fff; font-size:1.2rem; line-height:1; cursor:pointer; }
    </style>
    <script>
        // Cada toma se suma a las anteriores (el navegador, por sí solo, las reemplaza).
        (function () {
            var chosen = new WeakMap();

            function sync(input) {
                var dt = new DataTransfer();
                chosen.get(input).forEach(function (file) { dt.items.add(file); });
                input.files = dt.files;
            }

            function render(input) {
                var list = input.closest('.photo-picker').querySelector('.photo-picker-new');
                list.querySelectorAll('img').forEach(function (img) { URL.revokeObjectURL(img.src); });
                list.innerHTML = '';
                chosen.get(input).forEach(function (file, index) {
                    var item = document.createElement('div');
                    item.className = 'photo-picker-item';
                    var img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Foto nueva ' + (index + 1);
                    var remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'photo-picker-x';
                    remove.textContent = '×';
                    remove.setAttribute('aria-label', 'Quitar foto nueva ' + (index + 1));
                    remove.addEventListener('click', function () {
                        chosen.get(input).splice(index, 1);
                        sync(input);
                        render(input);
                    });
                    item.append(img, remove);
                    list.appendChild(item);
                });
            }

            // No se puede guardar mientras se reducen las fotos: se subirían las originales, mucho más pesadas.
            function busy(form, delta) {
                form.photosPending = (form.photosPending || 0) + delta;
                form.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = form.photosPending > 0; });
            }

            document.addEventListener('change', function (event) {
                var input = event.target;
                if (!input.matches('.photo-picker-input')) { return; }
                try { new DataTransfer(); } catch (e) { return; } // navegador antiguo: se sube la selección tal cual
                var files = Array.from(input.files);
                var max = Number(input.closest('.photo-picker').dataset.max);
                if (!chosen.has(input)) { chosen.set(input, []); }
                busy(input.form, 1);
                Promise.all(files.map(function (file) {
                    return new Promise(function (resolve) { window.resizePhoto(file, resolve); });
                })).then(function (ready) {
                    var all = chosen.get(input).concat(ready);
                    chosen.set(input, all.slice(0, max));
                    sync(input);
                    render(input);
                    busy(input.form, -1);
                    if (all.length > max) { alert('Se permiten hasta ' + max + ' fotos; las demás no se agregaron.'); }
                });
            });
        })();
    </script>
    @endpush
@endonce
@include('partials.photo-resize-script')
