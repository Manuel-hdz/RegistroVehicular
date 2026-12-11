@extends('layouts.app')

@section('content')
@php($unit = $vehicle->meter_type === 'km' ? 'km' : 'h')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Checklist diario · {{ $vehicle->identifier }}</h2>
            <p>{{ collect([$vehicle->unit_name, $vehicle->family, now()->format('d/m/Y H:i')])->filter()->implode(' · ') }}</p>
        </div>
    </div>
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @if($items->isEmpty())
        <p class="empty-row">No hay puntos de checklist activos para este equipo.</p>
    @else
    <form method="POST" action="{{ route('checklists.store', $vehicle) }}" enctype="multipart/form-data">
        @csrf
        @foreach($items as $item)
            @php($answer = old('answers.'.$item->id))
            <div class="check-row">
                <div class="check-name">{{ $item->name }} @if($item->critical)<span class="pill pill-danger" style="font-size:11px;">Crítico</span>@endif</div>
                <div class="check-options">
                    <label class="check-opt ok"><input type="radio" name="answers[{{ $item->id }}]" value="ok" required @checked($answer === 'ok')> <i class="bi bi-check-lg"></i> Bien</label>
                    <label class="check-opt bad"><input type="radio" name="answers[{{ $item->id }}]" value="falla" @checked($answer === 'falla')> <i class="bi bi-x-lg"></i> Falla</label>
                </div>
                <input class="check-comment" name="comments[{{ $item->id }}]" maxlength="300" placeholder="¿Qué tiene?" value="{{ old('comments.'.$item->id) }}">
            </div>
        @endforeach
        @if($vehicle->meter_type)
            <label for="meter_reading" style="margin-top:12px;">{{ $vehicle->meter_type === 'km' ? 'Odómetro' : 'Horómetro' }} ({{ $unit }}){{ $lastReading !== null ? ' · última '.number_format((float) $lastReading, 1) : '' }}</label>
            <input id="meter_reading" name="meter_reading" type="number" inputmode="decimal" step="0.1" min="{{ (float) ($lastReading ?? 0) }}" value="{{ old('meter_reading') }}" style="font-size:1.3rem;">
        @endif
        <label for="photo" style="margin-top:8px;">Fotografía (opcional)</label>
        <input id="photo" name="photo" type="file" accept="image/*">
        <img id="photoPreview" alt="" hidden style="display:block; max-width:100%; max-height:220px; margin-top:6px; border-radius:8px;">
        <label for="notes" style="margin-top:8px;">Observaciones</label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
        <button class="btn btn-primary" type="submit" style="width:100%; margin-top:12px; padding:13px;"><i class="bi bi-clipboard2-check"></i> Guardar checklist</button>
    </form>
    @endif
</div>
<script>
    // Reduce la foto del celular (varios MB) a ~1600 px antes de subirla; si el navegador no puede, se sube como está.
    document.getElementById('photo')?.addEventListener('change', function () {
        var input = this, file = input.files[0], preview = document.getElementById('photoPreview');
        if (!file) { preview.hidden = true; return; }
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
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
                    dt.items.add(new File([blob], 'checklist.jpg', { type: 'image/jpeg' }));
                    input.files = dt.files;
                } catch (e) { /* se sube el original */ }
            }, 'image/jpeg', 0.82);
        };
        img.src = preview.src;
    });
</script>
<style>
    .check-row { padding:10px 0; border-bottom:1px solid #e7ece9; }
    .check-name { font-weight:600; margin-bottom:6px; }
    .check-options { display:flex; gap:8px; }
    .check-opt { flex:1; display:flex; align-items:center; justify-content:center; gap:6px; padding:10px; border:2px solid #d5ddd8; border-radius:10px; cursor:pointer; font-weight:600; margin:0; }
    .check-opt input { position:absolute; opacity:0; pointer-events:none; }
    .check-opt.ok:has(input:checked) { background:#e3f4ea; border-color:#1f9d6b; color:#135c3f; }
    .check-opt.bad:has(input:checked) { background:#fde8e6; border-color:#d33b2c; color:#a12a1e; }
    .check-comment { display:none; margin-top:6px; }
    .check-row:has(.bad input:checked) .check-comment { display:block; }
</style>
@endsection
