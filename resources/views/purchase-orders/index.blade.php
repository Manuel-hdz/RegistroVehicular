@extends('layouts.app')

@php
    $badge = [
        'awaiting_authorization' => 'background:#fff4cc; color:#8a6500;',
        'authorized' => 'background:#dcfce7; color:#166534;',
        'received' => 'background:#dbeafe; color:#1d4ed8;',
        'cancelled' => 'background:#fee2e2; color:#b91c1c;',
    ];
@endphp

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">Pedidos</h2>
            <p style="margin:0; color:#6b7280;">
                Órdenes de compra a proveedores.
                @if($awaitingCount > 0)
                    <strong style="color:#b45309;">{{ $awaitingCount }} por autorizar.</strong>
                @endif
            </p>
        </div>
        @if($canCreate)
            <a href="{{ route('requisitions.pending') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Nuevo pedido desde requisición</a>
        @endif
    </div>

    <form method="GET" action="{{ route('purchase-orders.index') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Estado</label>
            <select name="status" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Folio, proveedor, RFC o requisición">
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
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Requisición</th>
                    <th>Departamento</th>
                    <th style="text-align:right;">Total</th>
                    <th>Estado</th>
                    <th>Pago</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <a href="{{ route('purchase-orders.show', $order) }}"><strong>{{ $order->folio }}</strong></a>
                            @if($order->legacy_source)
                                <span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.7rem;">SISAD</span>
                            @endif
                        </td>
                        <td>{{ $order->ordered_on?->format('d/m/Y') }}</td>
                        <td>{{ $order->supplier?->business_name }}</td>
                        <td>{{ $order->requisition?->folio }}</td>
                        <td>{{ $order->requesting_area ?: ucwords((string) $order->department) }}</td>
                        <td style="text-align:right;">${{ number_format((float) $order->total, 2) }} {{ $order->currency }}</td>
                        <td><span class="badge" style="{{ $badge[$order->status] ?? '' }}">{{ $order->status_label }}</span></td>
                        <td>{{ $order->payment_status_label }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center; color:#6b7280;">No hay pedidos con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</div>
@endsection
