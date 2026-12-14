@extends('layouts.app')

@section('content')
@include('hr.reports.tabs')
<div class="card">
    <form method="GET" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
        <div><label>Desde</label><input type="date" name="desde" value="{{ $from->format('Y-m-d') }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $to->format('Y-m-d') }}"></div>
        <button class="btn btn-outline-primary" type="submit">Consultar</button>
    </form>
    <div class="grid grid-3" style="margin-top:14px;">
        <div class="card" style="margin:0;"><small>Altas y reingresos</small><h3 style="margin:4px 0 0;">{{ $hires }}</h3></div>
        <div class="card" style="margin:0;"><small>Bajas</small><h3 style="margin:4px 0 0;">{{ $exits }}</h3></div>
        <div class="card" style="margin:0;"><small>Rotación (bajas ÷ activos hoy)</small><h3 style="margin:4px 0 0;">{{ $active ? number_format($exits / $active * 100, 1) : '0.0' }}%</h3><small style="color:#6b7280;">{{ $active }} activos</small></div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Por departamento</h3>
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Departamento</th><th style="text-align:right;">Altas</th><th style="text-align:right;">Bajas</th></tr></thead>
        <tbody>
            @forelse($byDepartment as $name => $counts)
                <tr><td>{{ $name }}</td><td style="text-align:right;">{{ $counts['altas'] }}</td><td style="text-align:right;">{{ $counts['bajas'] }}</td></tr>
            @empty
                <tr><td colspan="3" style="color:#6b7280;">Sin movimientos en el periodo.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0;">Detalle</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Movimiento</th><th>Colaborador</th><th>Departamento</th><th>Puesto</th><th>Motivo / observaciones</th></tr></thead>
            <tbody>
                @foreach($movements as $movement)
                    <tr>
                        <td style="white-space:nowrap;">{{ $movement->moved_on->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $movement->type === 'baja' ? 'text-bg-danger' : 'text-bg-success' }}">{{ $movement->type_label }}</span></td>
                        <td>@if($movement->personnel)<a href="{{ route('personnel.index', ['personnel_id' => $movement->personnel_id, 'estado' => 'todos']) }}">{{ $movement->personnel->full_name }}</a>@endif</td>
                        <td>{{ $movement->department ?: '—' }}</td>
                        <td>{{ $movement->position ?: '—' }}</td>
                        <td>{{ $movement->notes }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
