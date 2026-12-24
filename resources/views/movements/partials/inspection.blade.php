{{-- Revisión rápida: se marca solo lo que NO está bien; $side = out | in. Opcionales: $checklist = false deja solo la foto; $photoHint. --}}
@if($checklist ?? true)
<div style="grid-column: 1/-1;">
    <label>Revisión de la unidad <span class="form-hint">(marca solo lo que esté mal)</span></label>
    <div class="inspection-grid">
        @foreach(\App\Models\Movement::INSPECTION_ITEMS as $key => $label)
            <label class="inspection-opt"><input type="checkbox" name="issues_{{ $side }}[]" value="{{ $key }}" @checked(in_array($key, old('issues_'.$side, []), true))> {{ $label }}</label>
        @endforeach
    </div>
</div>
@endif
@if($side === 'out')
    @include('movements.partials.photo-picker', ['field' => 'photos_out', 'kind' => \App\Models\MovementPhoto::DEPARTURE, 'camera' => true,
        'title' => 'Fotografías de salida (opcional)', 'hint' => 'Quedan como evidencia de cómo salió la unidad. Desde PC puedes elegir fotos guardadas.'])
@else
<div style="grid-column: 1/-1;">
    <label>Fotografía de entrada (opcional)</label>
    {{-- capture: en tablet o celular abre la cámara trasera; en PC abre el explorador de archivos. --}}
    <input id="photo_{{ $side }}" name="photo_{{ $side }}" type="file" accept="image/*" capture="environment" class="js-photo-resize photo-capture-input">
    <label for="photo_{{ $side }}" class="btn btn-secondary photo-capture-btn"><i class="bi bi-camera"></i> <span>Tomar foto</span></label>
    <img class="photo-capture-preview" alt="Vista previa de la foto" hidden>
    <div class="form-hint">{{ $photoHint ?? 'Queda como evidencia de cómo regresó la unidad.' }} Desde PC puedes elegir una foto guardada.</div>
</div>
@endif
@once
    @push('scripts')
    <style>
        .inspection-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:8px; }
        .inspection-opt { display:flex; align-items:center; gap:8px; padding:10px; border:1px solid #d5ddd8; border-radius:10px; margin:0; font-weight:500; cursor:pointer; }
        .inspection-opt:has(input:checked) { background:#fde8e6; border-color:#d33b2c; color:#a12a1e; }
        .photo-capture-input { position:absolute; width:1px; height:1px; opacity:0; }
        .photo-capture-btn { display:inline-flex; align-items:center; gap:8px; padding:12px 18px; font-size:1.05rem; margin:4px 0; }
        .photo-capture-preview { display:block; max-width:260px; max-height:200px; border-radius:10px; border:1px solid #d5ddd8; margin:6px 0; object-fit:cover; }
        .photo-capture-preview[hidden] { display:none; }
    </style>
    <script>
        // Muestra la foto elegida y cambia el botón a "Cambiar foto".
        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input.matches('.photo-capture-input') || !input.files[0]) { return; }
            var box = input.parentNode;
            var preview = box.querySelector('.photo-capture-preview');
            preview.src = URL.createObjectURL(input.files[0]);
            preview.hidden = false;
            box.querySelector('.photo-capture-btn span').textContent = 'Cambiar foto';
        });
    </script>
    @endpush
@endonce
@include('partials.photo-resize-script')
