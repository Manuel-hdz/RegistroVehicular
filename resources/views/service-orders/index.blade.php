@extends('layouts.app')

@section('content')
@php($so = \App\Models\ServiceOrder::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>Servicios externos</h2>
            <p>Órdenes de servicio a proveedores: qué se le hizo a cada equipo, cuánto costó y su factura.</p>
        </div>
        @if($canEdit)
            <a class="btn btn-primary" href="{{ route('service-orders.create') }}"><i class="bi bi-plus-lg"></i> Nueva orden</a>
        @endif
    </div>
    <form method="GET" action="{{ route('service-orders.index') }}" class="filter-bar">
        <div><label>Desde</label><input type="date" name="desde" value="{{ $from->format('Y-m-d') }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $to->format('Y-m-d') }}"></div>
        <div>
            <label>Estado</label>
            <select name="estado">
                <option value="">Todas</option>
                <option value="pendientes" @selected($status === 'pendientes')>Por complementar</option>
                <option value="complementadas" @selected($status === 'complementadas')>Complementadas</option>
            </select>
        </div>
        <div>
            <label>Departamento</label>
            <select name="departamento">
                <option value="">Todos</option>
                @foreach($so::DEPARTMENTS as $key => $label)<option value="{{ $key }}" @selected($department === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="filter-wide"><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Folio, proveedor, equipo o trabajo"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Consultar</button></div>
    </form>

    <div class="stat-grid" style="margin-bottom:14px;">
        <div class="stat-tile"><small>Órdenes</small><strong>{{ number_format($totals->sum('orders_count')) }}</strong></div>
        @foreach($totals as $total)
            <div class="stat-tile"><small>Costo en {{ $so::CURRENCIES[$total->currency] ?? $total->currency }}</small><strong>${{ number_format((float) $total->amount, 2) }}</strong></div>
        @endforeach
    </div>

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Proveedor</th><th>Equipos</th><th>Clasificación</th><th style="text-align:right;">Costo</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><a href="{{ route('service-orders.show', $order) }}"><strong>{{ $order->folio }}</strong></a></td>
                        <td style="white-space:nowrap;">{{ $order->created_on->format('d/m/Y') }}</td>
                        <td>{{ $order->supplier_name }}</td>
                        <td>{{ $order->activities->pluck('equipment_code')->filter()->unique()->implode(', ') ?: '—' }}</td>
                        <td>{{ $so::CLASSIFICATIONS[$order->classification] ?? $order->classification }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ (float) $order->total_cost > 0 ? '$'.number_format((float) $order->total_cost, 2).' '.$order->currency : '—' }}</td>
                        <td><span class="pill {{ $order->completed ? 'pill-ok' : 'pill-warn' }}">{{ $order->completed ? 'Complementada' : 'Por complementar' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No hay órdenes con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $orders->links() }}</div>
</div>
@endsection
