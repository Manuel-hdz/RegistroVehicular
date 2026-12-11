@extends('layouts.app')

@section('content')
@php($money = fn ($v) => $v ? '$'.number_format($v, 0) : '—')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Costo de mantenimiento por equipo</h2>
            <p>Del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}, en pesos. Suma órdenes de trabajo (mano de obra y refacciones), salidas de almacén al equipo sin orden, servicios externos y combustible.</p>
        </div>
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div><label for="familia">Familia</label><select id="familia" name="familia"><option value="">Todas</option>@foreach($families as $f)<option @selected($family === $f)>{{ $f }}</option>@endforeach</select></div>
        <div><label for="area">Área</label><select id="area" name="area"><option value="">Todas</option>@foreach($areas as $a)<option @selected($area === $a)>{{ $a }}</option>@endforeach</select></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </form>

    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Total del periodo</small><strong>{{ $money($totals['total']) }}</strong></div>
        @foreach(\App\Services\MaintenanceCost::PARTS as $key => $label)
            <div class="stat-tile"><small>{{ $label }}</small><strong>{{ $money($totals[$key]) }}</strong></div>
        @endforeach
    </div>
    @if($foreign->isNotEmpty())
        <p class="form-hint">No incluido por estar en otra moneda: @foreach($foreign as $currency => $amount){{ $currency }} {{ number_format($amount, 2) }}@if(! $loop->last), @endif @endforeach.</p>
    @endif

    <h3 class="section-title"><i class="bi bi-diagram-2"></i> Por familia</h3>
    <div class="table-responsive" style="margin-bottom:16px;">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Familia</th><th style="text-align:right;">Equipos</th>@foreach(\App\Services\MaintenanceCost::PARTS as $label)<th style="text-align:right;">{{ $label }}</th>@endforeach<th style="text-align:right;">Total</th></tr></thead>
            <tbody>
                @forelse($byFamily as $name => $k)
                    <tr><td><a href="{{ route('maintenance.costs', ['desde' => $from->toDateString(), 'hasta' => $to->toDateString(), 'familia' => $name === 'SIN FAMILIA' ? '' : $name]) }}">{{ $name }}</a></td>
                        <td style="text-align:right;">{{ $k['vehicles'] }}</td>
                        @foreach(array_keys(\App\Services\MaintenanceCost::PARTS) as $key)<td style="text-align:right;">{{ $money($k[$key]) }}</td>@endforeach
                        <td style="text-align:right;"><strong>{{ $money($k['total']) }}</strong></td></tr>
                @empty
                    <tr><td colspan="8" class="empty-row">Sin costos registrados en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="section-title"><i class="bi bi-truck"></i> Por equipo (mayor costo primero)</h3>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Equipo</th><th>Familia</th>@foreach(\App\Services\MaintenanceCost::PARTS as $label)<th style="text-align:right;">{{ $label }}</th>@endforeach
                <th style="text-align:right;">Total</th><th style="text-align:right;">Uso</th><th style="text-align:right;">Costo por uso</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    @php($unit = $row['vehicle']->meter_type === 'km' ? 'km' : 'h')
                    <tr><td style="white-space:nowrap;"><a href="{{ route('service-orders.equipment', $row['vehicle']) }}">{{ $row['vehicle']->identifier ?: $row['vehicle']->plate }}</a></td><td>{{ $row['vehicle']->family ?: '—' }}</td>
                        @foreach(array_keys(\App\Services\MaintenanceCost::PARTS) as $key)<td style="text-align:right;">{{ $money($row[$key]) }}</td>@endforeach
                        <td style="text-align:right;"><strong>{{ $money($row['total']) }}</strong></td>
                        <td style="text-align:right; white-space:nowrap;">{{ $row['usage'] > 0 ? number_format($row['usage'], 0).' '.$unit : '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ $row['usage'] > 0 ? '$'.number_format($row['total'] / $row['usage'], 2).' / '.$unit : '—' }}</td></tr>
                @empty
                    <tr><td colspan="10" class="empty-row">Sin costos registrados en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="form-hint" style="margin-top:8px;">Las órdenes de trabajo con salidas de almacén ligadas usan el costo real de esas salidas; sin salidas, el costo de catálogo de las refacciones capturadas. El uso es la diferencia entre la lectura mayor y la menor del periodo.</p>
</div>
@endsection
