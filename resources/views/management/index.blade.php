@extends('layouts.app')

@section('content')
@php($money = fn ($v) => '$'.number_format($v, 0))
<div class="card">
    <div class="page-head">
        <div>
            <h2>Panel de Gerencia</h2>
            <p>Indicadores de {{ ucfirst($month->locale('es')->isoFormat('MMMM YYYY')) }}. Los pendientes (requisiciones, órdenes, anomalías, cobranza) son al día de hoy.</p>
        </div>
        <form method="GET" class="page-actions" style="display:flex; gap:8px; align-items:center;">
            <input type="month" name="mes" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" aria-label="Mes">
            <button class="btn btn-secondary" type="submit">Ver</button>
        </form>
    </div>

    <h3 class="section-title"><i class="bi bi-graph-up"></i> Operación del mes</h3>
    <div class="stat-grid" style="margin-bottom:16px;">
        <a class="stat-tile" href="{{ route('production.index') }}"><small>Producción (zarpeo y colados)</small><strong>{{ number_format($current['production'], 1) }} m³</strong></a>
        <a class="stat-tile" href="{{ route('pours.index') }}"><small>Colados a clientes</small><strong>{{ number_format($current['pours'], 1) }} m³</strong></a>
        <a class="stat-tile" href="{{ route('pours.index') }}"><small>Cobranza pendiente de colados</small><strong>{{ $money($pendingCollection) }}</strong></a>
        <a class="stat-tile" href="{{ route('mine.index') }}"><small>Avance de obra en mina</small><strong>{{ number_format($current['advance'], 1) }} m</strong></a>
        <a class="stat-tile" href="{{ route('lab.index') }}"><small>Pruebas de resistencia</small><strong>{{ $monthBreaks }}</strong></a>
    </div>

    <h3 class="section-title"><i class="bi bi-cart"></i> Compras y almacén</h3>
    <div class="stat-grid" style="margin-bottom:16px;">
        <a class="stat-tile" href="{{ route('requisitions.index') }}"><small>Requisiciones abiertas</small><strong>{{ $openRequisitions }}</strong></a>
        <div class="stat-tile"><small>Por autorizar (requisiciones y órdenes)</small><strong>{{ $awaitingAuthorization }}</strong></div>
        <div class="stat-tile"><small>Órdenes de compra del mes (M.N.)</small><strong>{{ $money($current['purchases']) }}</strong></div>
        <div class="stat-tile"><small>Salidas de almacén del mes (costo)</small><strong>{{ $money($current['exits']) }}</strong></div>
    </div>

    <h3 class="section-title"><i class="bi bi-tools"></i> Mantenimiento, seguridad y personal</h3>
    <div class="stat-grid" style="margin-bottom:16px;">
        <a class="stat-tile" href="{{ route('repairs.index') }}"><small>Órdenes de trabajo abiertas</small><strong>{{ $openRepairs }}</strong></a>
        <div class="stat-tile"><small>Órdenes de trabajo del mes</small><strong>{{ $monthRepairs }}</strong></div>
        <a class="stat-tile" href="{{ route('maintenance.costs', ['desde' => $month->toDateString(), 'hasta' => $month->copy()->endOfMonth()->toDateString()]) }}"><small>Costo de mantenimiento del mes</small><strong>${{ number_format($maintenanceCost, 0) }}</strong></a>
        @foreach($fuel as $f)
            <a class="stat-tile" href="{{ route('fluids.index') }}"><small>{{ $f->product }} entregado</small><strong>{{ number_format((float) $f->total, 0) }} L</strong></a>
        @endforeach
        <a class="stat-tile" href="{{ route('safety.inspections.index') }}"><small>Anomalías de seguridad abiertas</small><strong>{{ $openFindings }}</strong></a>
        <a class="stat-tile" href="{{ route('safety.incidents.index') }}"><small>Accidentes e incidentes (mes / año)</small><strong>{{ $monthIncidents }} / {{ $yearIncidents }}</strong></a>
        <div class="stat-tile"><small>Personal activo</small><strong>{{ number_format($activePersonnel) }}</strong></div>
    </div>

    <h3 class="section-title"><i class="bi bi-calendar3"></i> Comparativo de los últimos 6 meses</h3>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Mes</th><th style="text-align:right;">Producción m³</th><th style="text-align:right;">Colados m³</th><th style="text-align:right;">Avance m</th>
                <th style="text-align:right;">Compras M.N.</th><th style="text-align:right;">Salidas de almacén</th></tr></thead>
            <tbody>
                @foreach($trend as $row)
                    <tr @if($row['month']->equalTo($month->copy()->startOfMonth())) style="font-weight:600;" @endif>
                        <td><a href="{{ route('management.index', ['mes' => $row['month']->format('Y-m')]) }}">{{ ucfirst($row['month']->locale('es')->isoFormat('MMM YYYY')) }}</a></td>
                        <td style="text-align:right;">{{ number_format($row['production'], 1) }}</td>
                        <td style="text-align:right;">{{ number_format($row['pours'], 1) }}</td>
                        <td style="text-align:right;">{{ number_format($row['advance'], 1) }}</td>
                        <td style="text-align:right;">{{ $money($row['purchases']) }}</td>
                        <td style="text-align:right;">{{ $money($row['exits']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
