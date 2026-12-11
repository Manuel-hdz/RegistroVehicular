@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Rendimiento de combustible</h2>
            <p>Del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}. Se calcula de carga a carga con la lectura del horómetro u odómetro capturada en cada despacho, y se compara contra la mediana de su familia.</p>
        </div>
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div><label for="producto">Combustible</label><select id="producto" name="producto">@foreach(\App\Http\Controllers\FuelEfficiencyController::FUELS as $p)<option @selected($product === $p)>{{ $p }}</option>@endforeach</select></div>
        <div><label for="familia">Familia</label><select id="familia" name="familia"><option value="">Todas</option>@foreach($families as $f)<option @selected($family === $f)>{{ $f }}</option>@endforeach</select></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </form>

    @php($high = $rows->where('high', true)->count())
    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Litros de {{ mb_strtolower($product) }}</small><strong>{{ number_format($liters, 0) }} L</strong></div>
        <div class="stat-tile"><small>Despachos con lectura</small><strong>{{ number_format($withReading) }} de {{ number_format($loads) }}</strong></div>
        <div class="stat-tile"><small>Equipos con rendimiento</small><strong>{{ $rows->whereNotNull('rate')->count() }} de {{ $rows->count() }}</strong></div>
        <div class="stat-tile"><small>Con consumo alto</small><strong>{{ $high }}</strong></div>
    </div>
    @if($loads && $withReading < $loads)
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-speedometer2"></i>
            <span>{{ number_format($loads - $withReading) }} despachos no tienen lectura de horómetro u odómetro. Para que cuenten en el rendimiento, captura la lectura en cada carga en <a href="{{ route('fluids.index') }}">Combustible</a>.</span>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Equipo</th><th>Familia</th><th style="text-align:right;">Cargas (con lectura)</th><th style="text-align:right;">Litros</th><th style="text-align:right;">Uso medido</th>
                <th style="text-align:right;">Rendimiento</th><th style="text-align:right;">Mediana de la familia</th><th style="text-align:right;">Diferencia</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    @php($unit = $row['perKm'] ? 'km/L' : 'L/h')
                    <tr>
                        <td style="white-space:nowrap;"><a href="{{ route('service-orders.equipment', $row['vehicle']) }}">{{ $row['vehicle']->identifier ?: $row['vehicle']->plate }}</a></td>
                        <td>{{ $row['vehicle']->family ?: '—' }}</td>
                        <td style="text-align:right;">{{ $row['loads'] }} ({{ $row['withReading'] }})</td>
                        <td style="text-align:right;">{{ number_format($row['liters'], 0) }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ $row['usage'] > 0 ? number_format($row['usage'], 0).($row['perKm'] ? ' km' : ' h') : '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;"><strong>{{ $row['rate'] !== null ? number_format($row['rate'], 2).' '.$unit : 'Sin datos' }}</strong></td>
                        <td style="text-align:right; white-space:nowrap;" class="text-soft">{{ $row['median'] ? number_format($row['median'], 2).' '.$unit : '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">
                            @if($row['deviation'] !== null)
                                <span class="pill {{ $row['high'] ? 'pill-danger' : ($row['deviation'] > 0 ? 'pill-warn' : 'pill-ok') }}">{{ $row['high'] ? 'Consumo alto · ' : '' }}{{ $row['deviation'] > 0 ? '+' : '' }}{{ number_format($row['deviation'] * 100, 0) }}%</span>
                            @else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">Sin despachos de {{ mb_strtolower($product) }} en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="form-hint" style="margin-top:8px;">Se necesitan al menos dos cargas con lectura por equipo. La diferencia contra la mediana solo se calcula en familias con tres equipos o más; más de {{ (int) (\App\Http\Controllers\FuelEfficiencyController::HIGH_SHARE * 100) }}% peor se marca como consumo alto. Una lectura mal capturada distorsiona el resultado: si un equipo sale muy fuera, revisa sus lecturas.</p>
</div>
@endsection
