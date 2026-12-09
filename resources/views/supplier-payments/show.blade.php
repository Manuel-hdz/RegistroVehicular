@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">
                Pago {{ $payment->folio }}
                <span class="badge" style="background:{{ $payment->status === 'cancelled' ? '#fee2e2; color:#b91c1c' : '#dcfce7; color:#166534' }}; font-size:.8rem;">
                    {{ $payment->status === 'cancelled' ? 'Cancelado' : 'Aplicado' }}
                </span>
            </h2>
            <div style="color:#4b5563;">
                {{ $payment->paid_on?->format('d/m/Y') }} · {{ $payment->supplier?->business_name }} (RFC {{ $payment->supplier?->rfc }})
            </div>
            <div style="color:#4b5563;">
                {{ $payment->method_label }}
                @if($payment->reference) · Ref. {{ $payment->reference }} @endif
                @if($payment->invoice_number) · Factura {{ $payment->invoice_number }} @endif
                · Registró {{ $payment->createdBy?->name ?? '—' }}
            </div>
            @if($payment->comments)<div style="margin-top:4px;">{{ $payment->comments }}</div>@endif
            @if($payment->cancellation_reason)<div style="color:#b91c1c; margin-top:4px;">Motivo de cancelación: {{ $payment->cancellation_reason }}</div>@endif
        </div>
        <div style="text-align:right;">
            <div style="font-size:1.6rem; font-weight:800;">${{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</div>
            <a class="btn btn-secondary btn-sm" href="{{ route('supplier-payments.index') }}">Volver</a>
        </div>
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <table class="table align-middle" style="width:100%">
        <thead><tr><th>Pedido</th><th style="text-align:right;">Aplicado</th><th>Estado de pago del pedido</th></tr></thead>
        <tbody>
            @foreach($payment->allocations as $allocation)
                <tr>
                    <td><a href="{{ route('purchase-orders.show', $allocation->purchaseOrder) }}">{{ $allocation->purchaseOrder?->folio }}</a></td>
                    <td style="text-align:right;">${{ number_format((float) $allocation->amount, 2) }}</td>
                    <td>{{ $allocation->purchaseOrder?->payment_status_label }} · saldo ${{ number_format((float) $allocation->purchaseOrder?->balance, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if($payment->status === 'applied' && auth()->user()->hasFullModuleAccess('compras'))
    <div class="card" style="margin-top:12px;">
        <form method="POST" action="{{ route('supplier-payments.cancel', $payment) }}" class="grid grid-3">
            @csrf @method('PATCH')
            <div style="grid-column: span 2;">
                <label for="cancellation_reason">Cancelar pago · motivo</label>
                <input id="cancellation_reason" name="cancellation_reason" maxlength="255" required>
                @error('cancellation_reason')<div style="color:#b91c1c;">{{ $message }}</div>@enderror
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button class="btn btn-danger" type="submit" onclick="return confirm('¿Cancelar el pago {{ $payment->folio }}? Los pedidos vuelven a quedar por pagar.')">Cancelar pago</button>
            </div>
        </form>
    </div>
@endif
@endsection
