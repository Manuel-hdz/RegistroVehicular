@extends('layouts.app')

@section('content')
@include('attendance.partials.styles')
@php($statuses = \App\Services\AttendanceCalculator::STATUSES)
<div class="card">
    <div class="at-head">
        <div>
            <h2>Asistencia del día</h2>
            <p>Entradas y salidas del checador comparadas con el turno de cada colaborador.
                @if($lastPunch) Última checada recibida: <strong>{{ \Illuminate\Support\Carbon::parse($lastPunch)->format('d/m/Y H:i') }}</strong>.@else Aún no llegan checadas del reloj.@endif
            </p>
        </div>
        @include('attendance.partials.tabs')
    </div>

    <form method="GET" action="{{ route('attendance.daily') }}" class="at-filters">
        <div style="grid-column:span 2;">
            <label>Fecha</label>
            <div style="display:flex; gap:6px;">
                <a class="btn btn-outline-secondary" href="{{ route('attendance.daily', array_merge(request()->query(), ['fecha' => $date->copy()->subDay()->format('Y-m-d')])) }}" title="Día anterior"><i class="bi bi-chevron-left"></i></a>
                <input type="date" name="fecha" value="{{ $date->format('Y-m-d') }}" onchange="this.form.submit()" style="flex:1; min-width:150px;">
                <a class="btn btn-outline-secondary" href="{{ route('attendance.daily', array_merge(request()->query(), ['fecha' => $date->copy()->addDay()->format('Y-m-d')])) }}" title="Día siguiente"><i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
        <div>
            <label>Departamento</label>
            <select name="departamento" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach($departments as $value)<option value="{{ $value }}" @selected($department === $value)>{{ $value }}</option>@endforeach
            </select>
        </div>
        <div><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Nombre o número"></div>
        <input type="hidden" name="estado" value="{{ $status }}">
        <div><button class="btn btn-secondary" type="submit">Consultar</button></div>
    </form>

    <div class="at-stats">
        @foreach(['asistencia', 'retardo', 'incompleta', 'falta', 'justificada', 'sin_turno'] as $key)
            <a class="at-stat {{ $status === $key ? 'active' : '' }}" href="{{ route('attendance.daily', array_merge(request()->query(), ['estado' => $status === $key ? '' : $key])) }}">
                <small>{{ $statuses[$key] }}</small><strong>{{ $counts[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center; margin-bottom:10px;">
        <h3 style="margin:0;">{{ \App\Services\AttendanceCalculator::longDate($date) }}{{ $status ? ' · '.$statuses[$status] : '' }}</h3>
        @if($canCardex && ! $date->isFuture())
            <form method="POST" action="{{ route('attendance.to-cardex') }}" onsubmit="return confirm('¿Pasar al cardex la asistencia del {{ $date->format('d/m/Y') }}? Se registra A a quien checó y F a quien faltó; lo ya capturado no se toca.');">
                @csrf
                <input type="hidden" name="fecha" value="{{ $date->format('Y-m-d') }}">
                <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-calendar-check"></i> Pasar al cardex</button>
            </form>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle at-table" style="width:100%;">
            <thead><tr><th>Colaborador</th><th>Turno</th><th>Entrada</th><th>Salida</th><th style="text-align:right;">Horas</th><th>Estado</th><th>Cardex</th><th>Fotos</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>
                            <a href="{{ route('attendance.period', ['personnel_id' => $row['personnel']->id, 'desde' => $date->copy()->startOfMonth()->format('Y-m-d'), 'hasta' => $date->format('Y-m-d')]) }}"><strong>{{ $row['personnel']->full_name }}</strong></a>
                            <div class="at-muted">{{ $row['personnel']->employee_number }}{{ $row['personnel']->department ? ' · '.$row['personnel']->department : '' }}</div>
                        </td>
                        <td>{{ $row['shift'] ? $row['shift']->schedule_label : '—' }}</td>
                        <td>{{ $row['entry']?->format('H:i') ?? '—' }}@if($row['entry'] && ! $row['entry']->isSameDay($date)) <span class="at-muted">({{ $row['entry']->format('d/m/Y') }})</span>@endif</td>
                        <td>{{ $row['exit']?->format('H:i') ?? '—' }}@if($row['exit'] && ! $row['exit']->isSameDay($date)) <span class="at-muted">({{ $row['exit']->format('d/m/Y') }})</span>@endif</td>
                        <td style="text-align:right;">{{ $row['hours'] !== null ? number_format($row['hours'], 1) : '—' }}</td>
                        <td>
                            <span class="at-badge at-{{ $row['status'] }}">{{ $statuses[$row['status']] }}</span>
                            @if($row['late_minutes'])<span class="at-muted">{{ $row['late_minutes'] }} min</span>@endif
                        </td>
                        <td>{{ $row['cardex'] ?? '' }}</td>
                        <td style="white-space:nowrap;">
                            @foreach($photos->get($row['personnel']->id, []) as $photo)
                                <a href="{{ route('attendance.punch-photo', $photo) }}" target="_blank" title="Foto de la checada de las {{ $photo->punched_at->format('H:i') }}"><i class="bi bi-camera"></i> {{ $photo->punched_at->format('H:i') }}</a>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="at-muted">Nadie con turno asignado ni con checadas en este día{{ $status ? ' con ese estado' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="at-note">Aparecen los colaboradores activos con turno asignado y quien haya checado. Sin turno no se califican retardos ni faltas: asígnalo en <a href="{{ route('attendance.shifts') }}">Turnos</a>.</p>
</div>
@endsection
