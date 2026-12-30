@extends('layouts.app')

@section('content')
@include('attendance.partials.styles')
@php($statuses = \App\Services\AttendanceCalculator::STATUSES)
<div class="card">
    <div class="at-head">
        <div>
            <h2>{{ $person ? 'Asistencia de '.$person->full_name : 'Asistencia por periodo' }}</h2>
            <p>{{ $person ? ($person->employee_number.($person->workShift ? ' · '.$person->workShift->name.' ('.$person->workShift->schedule_label.')' : ' · Sin turno asignado')) : 'Días trabajados, retardos, faltas y horas de cada colaborador.' }}</p>
        </div>
        @include('attendance.partials.tabs')
    </div>

    <form method="GET" action="{{ route('attendance.period') }}" class="at-filters">
        @if($person)<input type="hidden" name="personnel_id" value="{{ $person->id }}">@endif
        <div><label>Desde</label><input type="date" name="desde" value="{{ $from->format('Y-m-d') }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $to->format('Y-m-d') }}"></div>
        @unless($person)
            <div>
                <label>Departamento</label>
                <select name="departamento">
                    <option value="">Todos</option>
                    @foreach($departments as $value)<option value="{{ $value }}" @selected($department === $value)>{{ $value }}</option>@endforeach
                </select>
            </div>
            <div><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Nombre o número"></div>
        @endunless
        <div style="display:flex; gap:8px;">
            <button class="btn btn-secondary" type="submit">Consultar</button>
            <button class="btn btn-outline-primary" type="submit" name="exportar" value="1"><i class="bi bi-download"></i> CSV</button>
        </div>
    </form>
    <p class="at-note" style="margin-bottom:0;">Máximo 63 días por consulta.
        @if($person)<a href="{{ route('attendance.period', ['desde' => $from->format('Y-m-d'), 'hasta' => $to->format('Y-m-d')]) }}">Ver a todos</a> · <a href="{{ route('personnel.index', ['personnel_id' => $person->id, 'estado' => 'todos']) }}">Expediente</a>@endif
    </p>
</div>

@php($totals = $summary->first())
@if($person && $totals)
    <div class="card">
        <div class="at-stats" style="margin-top:0;">
            <div class="at-stat"><small>Días trabajados</small><strong>{{ $totals['worked'] }}</strong></div>
            <div class="at-stat"><small>Retardos</small><strong>{{ $totals['late'] }}</strong></div>
            <div class="at-stat"><small>Sin salida</small><strong>{{ $totals['incomplete'] }}</strong></div>
            <div class="at-stat"><small>Faltas</small><strong>{{ $totals['absences'] }}</strong></div>
            <div class="at-stat"><small>Justificadas</small><strong>{{ $totals['justified'] }}</strong></div>
            <div class="at-stat"><small>Horas</small><strong>{{ number_format($totals['hours'], 1) }}</strong></div>
        </div>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle at-table" style="width:100%;">
                <thead><tr><th>Día</th><th>Entrada</th><th>Salida</th><th style="text-align:right;">Horas</th><th>Estado</th><th>Cardex</th></tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td style="white-space:nowrap;"><a href="{{ route('attendance.daily', ['fecha' => $row['date']->format('Y-m-d')]) }}">{{ \App\Services\AttendanceCalculator::shortDate($row['date']) }}</a></td>
                            <td>{{ $row['entry']?->format('H:i') ?? '—' }}</td>
                            <td>{{ $row['exit']?->format('H:i') ?? '—' }}@if($row['exit'] && ! $row['exit']->isSameDay($row['date'])) <span class="at-muted">({{ $row['exit']->format('d/m/Y') }})</span>@endif</td>
                            <td style="text-align:right;">{{ $row['hours'] !== null ? number_format($row['hours'], 1) : '—' }}</td>
                            <td><span class="at-badge at-{{ $row['status'] }}">{{ $statuses[$row['status']] }}</span>@if($row['late_minutes']) <span class="at-muted">{{ $row['late_minutes'] }} min</span>@endif</td>
                            <td>{{ $row['cardex'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@elseif(! $person)
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle at-table" style="width:100%;">
                <thead>
                    <tr>
                        <th>Colaborador</th><th>Turno</th>
                        <th style="text-align:right;">Trabajados</th><th style="text-align:right;">Retardos</th><th style="text-align:right;">Min. retardo</th>
                        <th style="text-align:right;">Sin salida</th><th style="text-align:right;">Faltas</th><th style="text-align:right;">Justif.</th><th style="text-align:right;">Horas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summary as $row)
                        <tr>
                            <td>
                                <a href="{{ route('attendance.period', ['personnel_id' => $row['personnel']->id, 'desde' => $from->format('Y-m-d'), 'hasta' => $to->format('Y-m-d')]) }}"><strong>{{ $row['personnel']->full_name }}</strong></a>
                                <div class="at-muted">{{ $row['personnel']->employee_number }}{{ $row['personnel']->department ? ' · '.$row['personnel']->department : '' }}</div>
                            </td>
                            <td>{{ $row['shift']?->name ?? '—' }}</td>
                            <td style="text-align:right;">{{ $row['worked'] }}</td>
                            <td style="text-align:right; {{ $row['late'] ? 'color:#92400e; font-weight:700;' : '' }}">{{ $row['late'] }}</td>
                            <td style="text-align:right;">{{ $row['late_minutes'] ?: '' }}</td>
                            <td style="text-align:right;">{{ $row['incomplete'] ?: '' }}</td>
                            <td style="text-align:right; {{ $row['absences'] ? 'color:#b91c1c; font-weight:700;' : '' }}">{{ $row['absences'] }}</td>
                            <td style="text-align:right;">{{ $row['justified'] ?: '' }}</td>
                            <td style="text-align:right;">{{ number_format($row['hours'], 1) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="at-muted">Nadie con turno asignado ni con checadas en el periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
