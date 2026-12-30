@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
@if($pending->isNotEmpty())
    <div class="card">
        <h3 class="section-title"><i class="bi bi-person-exclamation"></i> Contratados por dar de alta en Personal ({{ $pending->count() }})</h3>
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%; margin:0;">
                <thead><tr><th>Contratado</th><th>Nombre</th><th>Unidad</th><th>Puesto</th><th></th></tr></thead>
                <tbody>
                    @foreach($pending as $candidate)
                        <tr>
                            <td style="white-space:nowrap;">{{ $candidate->status_on?->format('d/m/Y') }}</td>
                            <td>{{ $candidate->full_name }}</td><td>{{ $candidate->unit->name }}</td><td>{{ $candidate->position }}</td>
                            {{-- Pasa por su ficha: ahí se avisa si es reingreso y ya tiene expediente. --}}
                            <td style="text-align:right;"><a class="btn btn-sm btn-outline-primary" href="{{ route('recruitment.candidates.show', $candidate) }}">{{ $canHire ? 'Dar de alta' : 'Ver' }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
<div class="card">
    <div class="page-head">
        <div><h2>Altas y bajas{{ $unit ? ' · '.$unit->name : '' }}</h2><p>Movimientos registrados en Personal. La unidad es el centro de costos actual del trabajador.</p></div>
        @if($canHire)<a class="btn btn-outline-primary" href="{{ route('personnel.index') }}"><i class="bi bi-person-dash"></i> Registrar una baja en Personal</a>@endif
    </div>
    <form method="GET" class="filter-bar">
        @include('recruitment.unit-filter')
        <div><label for="fFrom">Desde</label><input type="date" id="fFrom" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="fTo">Hasta</label><input type="date" id="fTo" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Ver</button></div>
    </form>
    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Altas y reingresos</small><strong>{{ $hires }}</strong></div>
        <div class="stat-tile"><small>Bajas</small><strong>{{ $exits }}</strong></div>
        <div class="stat-tile"><small>Diferencia</small><strong>{{ sprintf('%+d', $hires - $exits) }}</strong></div>
    </div>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Movimiento</th><th>Trabajador</th><th>Unidad</th><th>Puesto</th><th>Motivo</th></tr></thead>
            <tbody>
                @forelse($movements as $movement)
                    <tr>
                        <td style="white-space:nowrap;">{{ $movement->moved_on->format('d/m/Y') }}</td>
                        <td><span class="pill {{ $movement->type === 'baja' ? 'pill-danger' : 'pill-ok' }}">{{ $movement->type_label }}</span></td>
                        <td>@if($canSeeFile && $movement->personnel)<a href="{{ route('personnel.index', ['personnel_id' => $movement->personnel_id, 'estado' => 'todos']) }}">{{ $movement->personnel->full_name }}</a>@else{{ $movement->personnel?->full_name }}@endif <span class="text-soft">{{ $movement->personnel?->employee_number }}</span></td>
                        <td>{{ $movement->personnel?->cost_control_name ?: '—' }}</td>
                        <td>{{ $movement->position ?: '—' }}</td>
                        <td>{{ $movement->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin altas ni bajas en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
