@extends('layouts.app')

@section('content')
@push('head-pre')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
@endpush
@push('head')
<style>
  /* Ocultar columnas pesadas en móviles para la tabla de abiertos */
  @media (max-width: 575.98px){
    table.movements-open thead th:nth-child(4),
    table.movements-open thead th:nth-child(5),
    table.movements-open thead th:nth-child(7),
    table.movements-open thead th:nth-child(8),
    table.movements-open tbody td:nth-child(4),
    table.movements-open tbody td:nth-child(5),
    table.movements-open tbody td:nth-child(7),
    table.movements-open tbody td:nth-child(8){
      display: none !important;
    }
  }
</style>
@endpush
<div class="card">
    <div class="page-head">
        <div>
            <h2>Movimientos</h2>
            <p>Unidades fuera y entradas recientes.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('movements.shift-report') }}" class="btn btn-secondary"><i class="bi bi-printer"></i> Reporte de turno</a>
            <a href="{{ route('vehicle-arrivals.create') }}" class="btn btn-secondary"><i class="bi bi-box-arrow-in-left"></i> Entrada sin salida previa</a>
            <a href="{{ route('movements.create') }}" class="btn btn-primary"><i class="bi bi-box-arrow-right"></i> Registrar salida</a>
        </div>
    </div>
</div>

@php($documentAlerts = \App\Models\Vehicle::documentAlerts())
@if($documentAlerts->isNotEmpty())
    <div class="alert alert-warning">
        <i class="bi bi-file-earmark-x"></i> <strong>Documentos vencidos o por vencer:</strong>
        {{ $documentAlerts->map(fn ($a) => $a['vehicle']->identifier.' — '.$a['document'].' '.($a['expired'] ? 'venció' : 'vence').' el '.$a['date']->format('d/m/Y'))->implode('; ') }}.
    </div>
@endif
@php($overdue = $open->filter->isOverdue())
@if($overdue->isNotEmpty())
    <div class="alert alert-danger">
        <i class="bi bi-alarm"></i> <strong>{{ $overdue->count() }} unidad(es) con más de {{ \App\Models\Movement::OVERDUE_HOURS }} h fuera:</strong>
        {{ $overdue->map(fn ($m) => $m->vehicle->identifier.' ('.$m->driver->name.', '.(int) $m->departed_at->diffInHours(now()).' h)')->implode(', ') }}.
        Confirma con el conductor o registra su entrada.
    </div>
@endif
<div class="card">
    <h3 class="section-title"><i class="bi bi-signpost-split"></i> Abiertos</h3>
    <div class="table-responsive">
    <table class="table table-striped align-middle movements-open">
        <thead>
            <tr>
                <th>#</th>
                <th>Vehículo</th>
                <th>Conductor</th>
                <th class="d-none d-sm-table-cell">Odómetro Salida</th>
                <th>Combustible Salida</th>
                <th>Fecha/Hora Salida</th>
                <th>Destino</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($open as $m)
                <tr>
                    <td>{{ $m->id }}</td>
                    <td>{{ $m->vehicle->identifier }}@if($m->material_without_pass)<br><span class="pill-danger" style="white-space:nowrap;" title="{{ $m->material_without_pass }}">Sin pase</span>@endif</td>
                    <td>{{ $m->driver->name }}</td>
                    <td>{{ $m->odometer_out }}</td>
                    <td>{{ $m->fuel_out }}%</td>
                    <td>{{ $m->departed_at->format('d/m/Y H:i') }}
                        @if($m->isOverdue())<span class="pill-danger">{{ (int) $m->departed_at->diffInHours(now()) }} h fuera</span>@endif
                        @include('movements.partials.late', ['side' => 'out'])</td>
                    <td>{{ $m->destination }}@if($m->purpose)<br><small class="form-hint">{{ $m->purpose }}{{ $m->authorized_by ? ' · Autorizó: '.$m->authorized_by : '' }}</small>@endif
                        @if($m->material_without_pass)<br><small class="form-hint">Sin pase: {{ $m->material_without_pass }}</small>@endif</td>
                    <td>
                        <div class="table-actions" style="justify-content:flex-start;">
                        <a class="btn btn-warning" href="{{ route('movements.checkin.form', $m) }}">Registrar entrada</a>
                        @include('partials.delete-record', ['deletableRecord' => $m])
                        @auth
                            @if(auth()->user()->role === 'superadmin')
                                <div class="table-actions">
                                    <a class="btn btn-secondary btn-icon" href="{{ route('movements.edit', $m) }}" title="Editar" aria-label="Editar">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    </a>
                                    <form action="{{ route('movements.cancel', $m) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas cancelar esta salida?');">
                                        @csrf
                                        @method('PUT')
                                        <button class="btn btn-secondary btn-icon" type="submit" title="Cancelar" aria-label="Cancelar">
                                            <i class="bi bi-x-circle" aria-hidden="true" style="color:#dc2626;"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        @endauth
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Sin movimientos abiertos</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

@include('movements.partials.arrivals')

<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Cerrados recientes</h3>
    <div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th>#</th>
                <th>Vehículo</th>
                <th>Conductor</th>
                <th>Salida</th>
                <th>Entrada</th>
                <th>Km Recorridos</th>
                <th>Revisión</th>
                @if(auth()->user()?->canDeleteAnyRecord())<th>Acciones</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($recentClosed as $m)
                <tr>
                    <td>{{ $m->id }}</td>
                    <td>{{ $m->vehicle->identifier }}</td>
                    <td>{{ $m->driver->name }}</td>
                    <td>{{ $m->departed_at?->format('d/m/Y H:i') }} @include('movements.partials.late', ['side' => 'out'])</td>
                    <td>{{ $m->arrived_at?->format('d/m/Y H:i') }} @include('movements.partials.late', ['side' => 'in'])</td>
                    <td>{{ ($m->odometer_in ?? 0) - ($m->odometer_out ?? 0) }}</td>
                    <td>
                        @foreach($m->newIssues() as $issue)<span class="pill-danger">{{ \App\Models\Movement::INSPECTION_ITEMS[$issue] ?? $issue }}</span> @endforeach
                        @if($m->material_without_pass)<span class="pill-danger">Sin pase: {{ $m->material_without_pass }}</span>@endif
                        @if($m->repair)<small>{{ $m->repair->folio }}</small>@endif
                        @if($m->photosOf(\App\Models\MovementPhoto::DEPARTURE)->isNotEmpty())<a href="{{ route('movements.photo', [$m, 'salida']) }}" target="_blank" rel="noopener" title="Foto de salida"><i class="bi bi-camera"></i> S</a>@endif
                        @foreach($m->photosOf(\App\Models\MovementPhoto::PASS) as $photo)<a href="{{ route('movements.photos.show', [$m, $photo]) }}" target="_blank" rel="noopener" title="Pase de salida"><i class="bi bi-file-earmark-image"></i> P</a>@endforeach
                        @foreach($m->photosOf(\App\Models\MovementPhoto::ARRIVAL) as $photo)<a href="{{ route('movements.photos.show', [$m, $photo]) }}" target="_blank" rel="noopener" title="Foto de entrada {{ $loop->iteration }}"><i class="bi bi-camera"></i> E{{ $loop->count > 1 ? $loop->iteration : '' }}</a> @endforeach
                    </td>
                    @if(auth()->user()?->canDeleteAnyRecord())<td>@include('partials.delete-record', ['deletableRecord' => $m])</td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()?->canDeleteAnyRecord() ? 8 : 7 }}">Sin historial</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
