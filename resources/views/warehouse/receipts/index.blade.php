@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Recepción de pedidos</h2>
    <p style="margin:0; color:#6b7280;">Pedidos autorizados con materiales por recibir. Al recibir se registra la entrada al almacén y se actualizan el pedido y la requisición.</p>

    <form method="GET" action="{{ route('warehouse.receipts.index') }}" class="grid grid-3" style="margin-top:14px;">
        <div style="grid-column: span 2;">
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Folio de pedido, proveedor o requisición">
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Buscar</button>
        </div>
    </form>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Fecha</th>
                    <th>Entrega estimada</th>
                    <th>Proveedor</th>
                    <th>Requisición</th>
                    <th>Partidas por recibir</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php($late = $order->expected_delivery_on && $order->expected_delivery_on->isPast())
                    <tr>
                        <td><strong>{{ $order->folio }}</strong></td>
                        <td>{{ $order->ordered_on?->format('d/m/Y') }}</td>
                        <td style="{{ $late ? 'color:#b91c1c; font-weight:700;' : '' }}">{{ $order->expected_delivery_on?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $order->supplier?->business_name }}</td>
                        <td>{{ $order->requisition?->folio ?? '—' }}</td>
                        <td>{{ $order->pending_items_count }}</td>
                        <td>
                            @if($canReceive)
                                <a class="btn btn-sm btn-primary" href="{{ route('warehouse.receipts.create', $order) }}">Recibir</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center; color:#6b7280;">No hay pedidos por recibir.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</div>
@endsection
