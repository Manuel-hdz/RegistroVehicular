@extends('layouts.app')

@section('content')
@php($isVisit = $kind === \App\Models\VehicleArrival::VISIT)
<div class="card">
    <div class="page-head">
        <div>
            <h2>Entrada sin salida previa</h2>
            <p>Visitas, proveedores y unidades de la empresa que llegan de otro centro de costos.</p>
        </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin:12px 0 16px;">
        @foreach(\App\Models\VehicleArrival::KINDS as $key => $label)
            <a href="{{ route('vehicle-arrivals.create', ['tipo' => $key]) }}" class="btn {{ $kind === $key ? 'btn-primary' : 'btn-secondary' }}" @if($kind === $key) aria-current="page" @endif><i class="bi {{ $key === \App\Models\VehicleArrival::VISIT ? 'bi-person-badge' : 'bi-truck' }}"></i> {{ $label }}</a>
        @endforeach
    </div>
    <form method="POST" action="{{ route('vehicle-arrivals.store') }}" enctype="multipart/form-data" class="grid grid-3">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        @if($isVisit)
            <div>
                <label for="company">Empresa o proveedor *</label>
                <input id="company" type="text" name="company" value="{{ old('company') }}" maxlength="150" required placeholder="Si es particular, escribe «Particular»">
            </div>
            <div>
                <label for="plate">Placas *</label>
                <input id="plate" type="text" name="plate" value="{{ old('plate') }}" maxlength="20" required autocomplete="off" style="text-transform:uppercase;">
            </div>
            <div>
                <label for="vehicle_description">Vehículo</label>
                <input id="vehicle_description" type="text" name="vehicle_description" value="{{ old('vehicle_description') }}" maxlength="150" placeholder="Ej. camioneta blanca Nissan">
            </div>
        @else
            <div>
                <label for="vehicle_id">Unidad *</label>
                <select id="vehicle_id" name="vehicle_id" class="searchable-select" data-clearable data-placeholder="Escribe la unidad...">
                    <option value=""></option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id)>{{ $v->identifier ?: $v->plate }}</option>
                    @endforeach
                </select>
                <small class="form-hint">Si la unidad salió de aquí, usa «Registrar entrada» en Movimientos.</small>
            </div>
            <div>
                <label for="origin_cost_center_id">Centro de costos de donde viene</label>
                <select id="origin_cost_center_id" name="origin_cost_center_id">
                    <option value="">Otro lugar (anótalo en Notas)</option>
                    @foreach($costCenters as $center)
                        <option value="{{ $center->id }}" @selected(old('origin_cost_center_id') == $center->id)>{{ $center->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label for="driver_name">Conductor *</label>
            <input id="driver_name" type="text" name="driver_name" value="{{ old('driver_name') }}" maxlength="150" required autocomplete="off" @unless($isVisit) list="drivers" @endunless>
            @unless($isVisit)<datalist id="drivers">@foreach($drivers as $name)<option value="{{ $name }}"></option>@endforeach</datalist>@endunless
        </div>
        @if($isVisit)
            <div>
                <label for="visiting">A quién visita *</label>
                <input id="visiting" type="text" name="visiting" value="{{ old('visiting') }}" maxlength="150" required placeholder="Persona o departamento">
            </div>
        @else
            <div>
                <label for="odometer_in">Odómetro entrada (km) *</label>
                <input id="odometer_in" type="number" name="odometer_in" value="{{ old('odometer_in') }}" min="0" required>
            </div>
            <div>
                <label for="fuel_in_base">Combustible entrada</label>
                <div class="field-pair">
                    <select id="fuel_in_base" name="fuel_in_base" required>
                        @foreach(['reserve' => 'Reserva', '1/4' => '1/4', '1/2' => '1/2', '3/4' => '3/4', '1' => 'Lleno'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('fuel_in_base', '1/2') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="fuel_in_dir" required aria-label="Ajuste del combustible">
                        @foreach(['below' => 'Abajo de', 'exact' => 'Exacto', 'above' => 'Arriba de'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('fuel_in_dir', 'exact') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
        <div>
            <label for="purpose">Motivo *</label>
            <input id="purpose" type="text" name="purpose" value="{{ old('purpose') }}" maxlength="255" required placeholder="{{ $isVisit ? 'Ej. entrega de material' : 'Ej. traslado, mantenimiento' }}">
        </div>
        <div>
            <label for="arrived_at">Fecha/Hora entrada *</label>
            <input id="arrived_at" type="datetime-local" name="arrived_at" value="{{ old('arrived_at', now()->format('Y-m-d\TH:i')) }}" required>
            <small class="form-hint">Si la capturas más de {{ \App\Models\Movement::LATE_MINUTES }} min después de la entrada real, queda marcada como capturada después.</small>
        </div>
        <div style="grid-column: 1/-1;">
            <label for="notes">Notas</label>
            <textarea id="notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea>
        </div>
        @include('movements.partials.inspection', ['side' => 'in', 'checklist' => ! $isVisit, 'photoHint' => $isVisit ? 'Quedan como evidencia del vehículo y sus placas.' : 'Quedan como evidencia de cómo llegó la unidad.'])
        <div class="form-actions actions-stick" style="grid-column:1/-1; margin-top:4px;">
            <a class="btn btn-secondary" href="{{ route('movements.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar entrada</button>
        </div>
    </form>
</div>
@unless($isVisit)@include('partials.searchable-select-scripts')@endunless
@endsection
