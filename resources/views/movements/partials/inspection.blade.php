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
    @endpush
@endonce
@include('partials.photo-resize-script')
