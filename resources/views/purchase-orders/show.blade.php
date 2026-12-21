@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">
                Pedido {{ $order->folio }}
                <span class="badge" style="background:#eef4f0; color:#173629; border:1px solid #cfe0d6; font-size:.8rem;">{{ $order->status_label }}</span>
                <span class="badge" style="background:#f3f4f6; color:#374151; font-size:.8rem;">{{ $order->payment_status_label }}</span>
                @if($order->legacy_source)
                    <span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.75rem;">SISAD</span>
                @endif
            </h2>
            <div style="color:#4b5563;">
                {{ $order->ordered_on?->format('d/m/Y') }}
                · Requisición: <strong>{{ $order->requisition?->folio ?? '—' }}</strong>
                · {{ $order->requesting_area ?: ucwords((string) $order->department) }}
            </div>
            <div style="color:#4b5563; margin-top:4px;">
                Elaboró: {{ $order->prepared_by_name ?? $order->createdBy?->name ?? '—' }}
                @if($order->reviewed_by_name) · Revisó: {{ $order->reviewed_by_name }} @endif
                · Autorizó: {{ $order->authorized_by_name ?? $order->authorizedBy?->name ?? 'pendiente' }}
                @if($order->authorized_at) ({{ $order->authorized_at->format('d/m/Y H:i') }}) @endif
            </div>
            @if($order->cancellation_reason)
                <div style="color:#b91c1c; margin-top:4px;">Motivo de cancelación: {{ $order->cancellation_reason }}</div>
            @endif
        </div>
        <div style="display:flex; gap:8px; align-items:flex-start; flex-wrap:wrap;">
            <a class="btn btn-secondary" href="{{ route('purchase-orders.print', $order) }}" target="_blank"><i class="bi bi-printer me-1"></i>Imprimir / PDF</a>
            @if($order->canBeEditedBy(auth()->user()))
                <a class="btn btn-outline-primary" href="{{ route('purchase-orders.edit', $order) }}"><i class="bi bi-pencil-square me-1"></i>Modificar</a>
            @endif
            @if($order->isReceivable() && auth()->user()->canPerform('almacen', 'entradas'))
                <a class="btn btn-primary" href="{{ route('warehouse.receipts.create', $order) }}"><i class="bi bi-box-arrow-in-down me-1"></i>Recibir en almacén</a>
            @endif
            <a class="btn btn-secondary" href="{{ route('purchase-orders.index') }}">Volver</a>
        </div>
    </div>

    @if($order->canBeAuthorizedBy(auth()->user()))
        <form method="POST" action="{{ route('purchase-orders.authorize', $order) }}" style="margin-top:12px;">
            @csrf @method('PATCH')
            <button class="btn btn-primary" type="submit" onclick="return confirm('¿Autorizar el pedido {{ $order->folio }}?')">Autorizar pedido</button>
        </form>
    @endif
</div>

<div class="grid grid-2" style="margin-top:12px;">
    <div class="card">
        <h3 style="margin-top:0;">Proveedor</h3>
        <strong>{{ $order->supplier?->business_name }}</strong>
        @if($order->quotation_id)<div><a href="{{ route('quotations.index', $order->requisition_id) }}">Ver cuadro comparativo</a></div>@endif
        <div>RFC: {{ $order->supplier?->rfc }}</div>
        @if($order->supplier?->address)<div>{{ $order->supplier->address }}</div>@endif
        <div>{{ $order->supplier?->contact_name }} {{ $order->supplier?->phone ? '· '.$order->supplier->phone : '' }}</div>
        @if($order->supplier?->email)<div>{{ $order->supplier->email }}</div>@endif
    </div>
    <div class="card">
        <h3 style="margin-top:0;">Condiciones</h3>
        <div>Entrega: {{ $order->delivery_terms ?: '—' }} · Plazo: {{ $order->delivery_time ?: '—' }}</div>
        <div>Pago: {{ $order->payment_terms ?: '—' }} {{ $order->payment_method ? '· '.$order->payment_method : '' }}</div>
        <div>Vía: {{ \App\Models\PurchaseOrder::ORDER_CHANNELS[$order->order_channel] ?? ($order->order_channel ?: '—') }}
            @if($order->expected_delivery_on) · Entrega estimada: {{ $order->expected_delivery_on->format('d/m/Y') }} @endif
        </div>
        @if($order->comments)<div style="margin-top:6px;">{{ $order->comments }}</div>@endif
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>#</th><th>Descripción</th><th>Cantidad</th><th>Unidad</th>
                    <th style="text-align:right;">Precio</th><th style="text-align:right;">Importe</th><th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item->line_number }}</td>
                        <td>{{ $item->description }}@if($item->equipment)<div style="color:#6b7280; font-size:.8rem;">Equipo {{ $item->equipment }}</div>@endif</td>
                        <td>{{ number_format((float) $item->quantity, 2) }}</td>
                        <td>{{ $item->unit }}</td>
                        <td style="text-align:right;">${{ number_format((float) $item->unit_price, 2) }}</td>
                        <td style="text-align:right;">${{ number_format((float) $item->amount, 2) }}</td>
                        <td>{{ $item->status_label }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5" style="text-align:right;">Subtotal</td><td style="text-align:right;">${{ number_format((float) $order->subtotal, 2) }}</td><td></td></tr>
                @if((float) $order->discount_amount > 0)
                    <tr><td colspan="5" style="text-align:right;">Descuento ({{ (float) $order->discount_percent }}%)</td><td style="text-align:right;">-${{ number_format((float) $order->discount_amount, 2) }}</td><td></td></tr>
                @endif
                <tr><td colspan="5" style="text-align:right;">IVA ({{ round((float) $order->tax_rate * 100, 2) }}%)</td><td style="text-align:right;">${{ number_format((float) $order->tax_amount, 2) }}</td><td></td></tr>
                <tr><td colspan="5" style="text-align:right;"><strong>Total {{ $order->currency }}</strong></td><td style="text-align:right;"><strong>${{ number_format((float) $order->total, 2) }}</strong></td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;">Pago: {{ $order->payment_status_label }}</h3>
            <div style="color:#4b5563;">
                Pagado ${{ number_format((float) $order->paid_amount, 2) }} de ${{ number_format((float) $order->total, 2) }} {{ $order->currency }}
                · Saldo <strong>${{ number_format($order->balance, 2) }}</strong>
                @if($order->paid_on) · Liquidado el {{ $order->paid_on->format('d/m/Y') }} @endif
            </div>
        </div>
        @if($order->isPayable() && auth()->user()->canPerform('compras', 'pagos'))
            <a class="btn btn-primary btn-sm" href="{{ route('supplier-payments.create', ['proveedor' => $order->supplier_id, 'pedidos' => [$order->id]]) }}">Registrar pago</a>
        @endif
    </div>
    @foreach($order->paymentAllocations as $allocation)
        <div style="margin-top:4px; {{ $allocation->payment?->status === 'cancelled' ? 'text-decoration:line-through; color:#9ca3af;' : '' }}">
            <a href="{{ route('supplier-payments.show', $allocation->payment) }}">{{ $allocation->payment?->folio }}</a>
            · {{ $allocation->payment?->paid_on?->format('d/m/Y') }} · {{ $allocation->payment?->method_label }}
            · ${{ number_format((float) $allocation->amount, 2) }}
        </div>
    @endforeach
</div>

@if($order->warehouseEntries->isNotEmpty())
    <div class="card" style="margin-top:12px;">
        <h3 style="margin-top:0;">Recepciones en almacén</h3>
        @foreach($order->warehouseEntries as $entry)
            <div>
                <strong>{{ $entry->entry_key }}</strong> · {{ $entry->entry_date?->format('d/m/Y H:i') }}
                · {{ $entry->registered_by_username }}
                @if($entry->invoice_number) · Factura {{ $entry->invoice_number }} @endif
                @if($entry->invoice_path) · <a href="{{ asset('storage/'.$entry->invoice_path) }}" target="_blank">archivo</a> @endif
                · {{ $entry->materials->count() }} materiales
            </div>
        @endforeach
    </div>
@endif

@if($order->canBeCancelledBy(auth()->user()))
    <div class="card" style="margin-top:12px;">
        <form method="POST" action="{{ route('purchase-orders.cancel', $order) }}" class="grid grid-3">
            @csrf @method('PATCH')
            <div style="grid-column: span 2;">
                <label for="cancellation_reason">Cancelar pedido · motivo</label>
                <input id="cancellation_reason" name="cancellation_reason" maxlength="255" required>
                @error('cancellation_reason')<div style="color:#b91c1c;">{{ $message }}</div>@enderror
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button class="btn btn-danger" type="submit" onclick="return confirm('¿Cancelar el pedido {{ $order->folio }}? Sus materiales vuelven a quedar pendientes en la requisición.')">Cancelar pedido</button>
            </div>
        </form>
    </div>
@endif
@endsection
