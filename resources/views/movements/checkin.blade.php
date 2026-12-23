@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Registrar entrada</h2>
            <p>{{ $movement->vehicle->identifier }} · {{ $movement->driver->name }}</p>
        </div>
    </div>
    <div class="stat-grid" style="margin:16px 0 18px; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr));">
        <div class="stat-tile"><small>Salida</small><strong>{{ $movement->departed_at->format('Y-m-d H:i') }}</strong>@include('movements.partials.late', ['m' => $movement, 'side' => 'out'])</div>
        <div class="stat-tile"><small>Odómetro salida</small><strong>{{ number_format($movement->odometer_out) }} km</strong></div>
        <div class="stat-tile"><small>Combustible salida</small><strong>{{ $movement->fuel_out }}%</strong></div>
        <div class="stat-tile"><small>Destino</small><strong>{{ $movement->destination ?: '—' }}</strong></div>
        <div class="stat-tile"><small>Motivo</small><strong>{{ $movement->purpose ?: '—' }}</strong>@if($movement->authorized_by)<small>Autorizó: {{ $movement->authorized_by }}</small>@endif</div>
    </div>
    @php($photosOut = $movement->photosOf(\App\Models\MovementPhoto::DEPARTURE))
    @if($movement->issues_out || $photosOut->isNotEmpty())
        <div class="alert alert-warning">
            <strong>Así salió:</strong> {{ $movement->issues_out ? implode(', ', array_map(fn ($k) => \App\Models\Movement::INSPECTION_ITEMS[$k] ?? $k, $movement->issues_out)) : 'sin anomalías marcadas' }}.
            @foreach($photosOut as $photo)<a href="{{ route('movements.photos.show', [$movement, $photo]) }}" target="_blank" rel="noopener">Ver foto de salida{{ $photosOut->count() > 1 ? ' '.$loop->iteration : '' }}</a> @endforeach
        </div>
    @endif
    @foreach($movement->photosOf(\App\Models\MovementPhoto::PASS) as $photo)<p><a href="{{ route('movements.photos.show', [$movement, $photo]) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-image"></i> Ver pase de salida{{ $loop->count > 1 ? ' '.$loop->iteration : '' }}</a></p>@endforeach
    <form method="POST" action="{{ route('movements.checkin', $movement) }}" enctype="multipart/form-data" class="grid grid-3">
        @csrf
        @method('PUT')
        <div>
            <label>Odómetro entrada (km)</label>
            <input type="number" name="odometer_in" value="{{ old('odometer_in', $movement->odometer_out) }}" min="{{ $movement->odometer_out }}" required>
        </div>
        <div>
            <label>Combustible entrada</label>
            <div class="field-pair">
                <select name="fuel_in_base" required>
                    <option value="reserve" @selected(old('fuel_in_base')==='reserve')>Reserva</option>
                    <option value="1/4" @selected(old('fuel_in_base')==='1/4')>1/4</option>
                    <option value="1/2" @selected(old('fuel_in_base','1/2')==='1/2')>1/2</option>
                    <option value="3/4" @selected(old('fuel_in_base')==='3/4')>3/4</option>
                    <option value="1" @selected(old('fuel_in_base')==='1')>Lleno</option>
                </select>
                <select name="fuel_in_dir" required>
                    <option value="below" @selected(old('fuel_in_dir')==='below')>Abajo de</option>
                    <option value="exact" @selected(old('fuel_in_dir','exact')==='exact')>Exacto</option>
                    <option value="above" @selected(old('fuel_in_dir')==='above')>Arriba de</option>
                </select>
            </div>
            <small class="form-hint">Se almacenará como porcentaje aproximado.</small>
        </div>
        <div>
            <label>Fecha/Hora entrada</label>
            <input type="datetime-local" name="arrived_at" value="{{ old('arrived_at', now()->format('Y-m-d\TH:i')) }}" required>
            <small class="form-hint">Si la capturas más de {{ \App\Models\Movement::LATE_MINUTES }} min después de la entrada real, queda marcada como capturada después.</small>
        </div>
        <div style="grid-column: 1/-1;">
            <label>Notas</label>
            <textarea name="notes_in">{{ old('notes_in') }}</textarea>
        </div>
        @include('movements.partials.inspection', ['side' => 'in'])
        <div class="form-actions actions-stick" style="grid-column:1/-1; margin-top:4px;">
            <a class="btn btn-secondary" href="{{ route('movements.index') }}">Cancelar</a>
            <button class="btn btn-warning" type="submit"><i class="bi bi-check-lg"></i> Guardar entrada</button>
        </div>
    </form>
    
</div>
<script>
    (function(){
        var input = document.querySelector('input[name="arrived_at"]');
        if(input && !input.value){
            var d = new Date();
            var yyyy = d.getFullYear();
            var mm = String(d.getMonth()+1).padStart(2,'0');
            var dd = String(d.getDate()).padStart(2,'0');
            input.value = yyyy + '-' + mm + '-' + dd + 'T08:00';
        }

        function toggleDirOnReserve(baseSelect, dirSelect){
            if(!baseSelect || !dirSelect) return;
            var sync = function(){
                var isReserve = baseSelect.value === 'reserve';
                dirSelect.disabled = isReserve;
                if(isReserve){
                    dirSelect.value = 'exact';
                }
            };
            baseSelect.addEventListener('change', sync);
            sync();
        }

        toggleDirOnReserve(
            document.querySelector('select[name=\"fuel_in_base\"]'),
            document.querySelector('select[name=\"fuel_in_dir\"]')
        );
    })();
</script>
@endsection
