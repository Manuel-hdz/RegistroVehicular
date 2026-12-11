@extends('layouts.app')

@section('content')
@php($pct = fn ($v) => $v === null ? '—' : number_format($v, 1).'%')
@php($h = fn ($v) => $v === null ? '—' : number_format($v, 1).' h')
@php($tone = fn ($v) => $v >= 90 ? 'pill-ok' : ($v >= 80 ? 'pill-warn' : 'pill-danger'))
<div class="card">
    <div class="page-head">
        <div>
            <h2>Indicadores de mantenimiento</h2>
            <p>Del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}, {{ $fleet['vehicles'] }} equipos activos. Horas calendario; el tiempo parado es el que se captura al cerrar cada orden.</p>
        </div>
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}" max="{{ now()->toDateString() }}"></div>
        <div><label for="familia">Familia</label><select id="familia" name="familia"><option value="">Todas</option>@foreach($families as $f)<option @selected($family === $f)>{{ $f }}</option>@endforeach</select></div>
        <div><label for="area">Área</label><select id="area" name="area"><option value="">Todas</option>@foreach($areas as $a)<option @selected($area === $a)>{{ $a }}</option>@endforeach</select></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </form>

    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Disponibilidad mecánica</small><strong>{{ $pct($fleet['availability']) }}</strong></div>
        <div class="stat-tile"><small>MTBF (tiempo medio entre fallas)</small><strong>{{ $h($fleet['mtbf']) }}</strong></div>
        <div class="stat-tile"><small>MTTR (tiempo medio de reparación)</small><strong>{{ $h($fleet['mttr']) }}</strong></div>
        <div class="stat-tile"><small>Fallas (correctivas)</small><strong>{{ $fleet['failures'] }}</strong></div>
        <div class="stat-tile"><small>Preventivo / total de órdenes</small><strong>{{ $fleet['orders'] ? number_format($fleet['preventive'] / $fleet['orders'] * 100, 0).'%' : '—' }}</strong></div>
        <div class="stat-tile"><small>Preventivo al día (hoy, {{ $preventiveTotal }} equipos)</small><strong>{{ $pct($preventiveCompliance) }}</strong></div>
        <div class="stat-tile"><small>Esperando refacción (del tiempo parado)</small><strong>{{ $h($fleet['waiting']) }}{{ $fleet['down'] > 0 ? ' · '.number_format(min(100, $fleet['waiting'] / $fleet['down'] * 100), 0).'%' : '' }}</strong></div>
    </div>

    <div class="grid grid-2" style="margin-bottom:16px;">
        @foreach(['Fallas por problema' => $problems, 'Fallas por causa' => $causes] as $title => $pareto)
            <section>
                <h3 class="section-title"><i class="bi bi-bar-chart-steps"></i> {{ $title }}</h3>
                <table class="table table-sm align-middle" style="width:100%;">
                    <thead><tr><th></th><th style="text-align:right;">Fallas</th><th style="width:30%;"></th><th style="text-align:right;">Acum.</th><th style="text-align:right;">Parado</th></tr></thead>
                    <tbody>
                        @forelse($pareto->take(10) as $row)
                            <tr>
                                <td>@if($row['name'] === 'SIN CLASIFICAR')<span class="pill pill-warn">Sin clasificar</span>@else{{ $row['name'] }}@endif</td>
                                <td style="text-align:right;">{{ $row['count'] }}</td>
                                <td><div style="background:var(--bs-primary, #15803d); height:8px; border-radius:4px; width:{{ max(2, $row['share']) }}%;" title="{{ number_format($row['share'], 1) }}%"></div></td>
                                <td style="text-align:right;" class="text-soft">{{ number_format($row['cumulative'], 0) }}%</td>
                                <td style="text-align:right; white-space:nowrap;">{{ number_format($row['down'], 1) }} h</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-row">Sin fallas en el periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>

    <h3 class="section-title"><i class="bi bi-diagram-2"></i> Por familia</h3>
    <div class="table-responsive" style="margin-bottom:16px;">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Familia</th><th style="text-align:right;">Equipos</th><th style="text-align:right;">Órdenes</th><th style="text-align:right;">Fallas</th><th style="text-align:right;">Horas paradas</th><th style="text-align:right;">Esperando refacción</th>
                <th style="text-align:right;">Disponibilidad</th><th style="text-align:right;">MTBF</th><th style="text-align:right;">MTTR</th></tr></thead>
            <tbody>
                @foreach($byFamily as $name => $k)
                    <tr><td><a href="{{ route('maintenance.kpis', ['desde' => $from->toDateString(), 'hasta' => $to->toDateString(), 'familia' => $name === 'SIN FAMILIA' ? '' : $name]) }}">{{ $name }}</a></td>
                        <td style="text-align:right;">{{ $k['vehicles'] }}</td><td style="text-align:right;">{{ $k['orders'] }}</td><td style="text-align:right;">{{ $k['failures'] }}</td>
                        <td style="text-align:right;">{{ number_format($k['down'], 1) }}</td><td style="text-align:right;">{{ number_format($k['waiting'], 1) }}</td><td style="text-align:right;"><span class="pill {{ $tone($k['availability']) }}">{{ $pct($k['availability']) }}</span></td>
                        <td style="text-align:right;">{{ $h($k['mtbf']) }}</td><td style="text-align:right;">{{ $h($k['mttr']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h3 class="section-title"><i class="bi bi-exclamation-triangle"></i> Equipos con órdenes en el periodo (menor disponibilidad primero)</h3>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Equipo</th><th>Familia</th><th style="text-align:right;">Órdenes</th><th style="text-align:right;">Fallas</th><th style="text-align:right;">Horas paradas</th><th style="text-align:right;">Esperando refacción</th>
                <th style="text-align:right;">Disponibilidad</th><th style="text-align:right;">MTBF</th><th style="text-align:right;">MTTR</th></tr></thead>
            <tbody>
                @forelse($worst as $row)
                    <tr><td><a href="{{ route('repairs.index', ['vehicle_id' => $row['vehicle']->id]) }}">{{ $row['vehicle']->identifier }}</a></td><td>{{ $row['vehicle']->family ?: '—' }}</td>
                        <td style="text-align:right;">{{ $row['orders'] }}</td><td style="text-align:right;">{{ $row['failures'] }}</td><td style="text-align:right;">{{ number_format($row['down'], 1) }}</td><td style="text-align:right;">{{ number_format($row['waiting'], 1) }}</td>
                        <td style="text-align:right;"><span class="pill {{ $tone($row['availability']) }}">{{ $pct($row['availability']) }}</span></td>
                        <td style="text-align:right;">{{ $h($row['mtbf']) }}</td><td style="text-align:right;">{{ $h($row['mttr']) }}</td></tr>
                @empty
                    <tr><td colspan="9" class="empty-row">No hay órdenes de trabajo en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
