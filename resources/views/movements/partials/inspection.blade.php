{{-- Revisión rápida: se marca solo lo que NO está bien; $side = out | in. Opcionales: $checklist = false deja solo las fotos; $photoHint. --}}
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
    {{-- movement = null: aquí solo se agregan; las guardadas se ven y se quitan en la edición. --}}
    @include('movements.partials.photo-picker', ['field' => 'photos_in', 'kind' => \App\Models\MovementPhoto::ARRIVAL, 'camera' => true, 'movement' => null,
        'title' => 'Fotografías de entrada (opcional)', 'hint' => ($photoHint ?? 'Quedan como evidencia de cómo regresó la unidad.').' Desde PC puedes elegir fotos guardadas.'])
@endif
@once
    @push('scripts')
    <style>
        .inspection-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:8px; }
        .inspection-opt { display:flex; align-items:center; gap:8px; padding:10px; border:1px solid #d5ddd8; border-radius:10px; margin:0; font-weight:500; cursor:pointer; }
        .inspection-opt:has(input:checked) { background:#fde8e6; border-color:#d33b2c; color:#a12a1e; }
    </style>
    @endpush
@endonce
