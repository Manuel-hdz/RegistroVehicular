@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">Pagos a proveedores</h2>
            <p style="margin:0; color:#6b7280;">Pagos registrados contra pedidos.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('supplier-payments.payables') }}" class="btn btn-primary"><i class="bi bi-cash-stack me-1"></i>Por pagar</a>
        </div>
    </div>

    <form method="GET" action="{{ route('supplier-payments.index') }}" class="grid grid-3" style="margin-top:14px;">
        <div style="grid-column: span 2;">
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Folio, proveedor, RFC, referencia o factura">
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
                    <th>Folio</th><th>Fecha</th><th>Proveedor</th><th>Forma</th><th>Referencia / factura</th>
                    <th>Pedidos</th><th style="text-align:right;">Importe</th><th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr style="{{ $payment->status === 'cancelled' ? 'opacity:.55;' : '' }}">
                        <td><a href="{{ route('supplier-payments.show', $payment) }}"><strong>{{ $payment->folio }}</strong></a></td>
                        <td>{{ $payment->paid_on?->format('d/m/Y') }}</td>
                        <td>{{ $payment->supplier?->business_name }}</td>
                        <td>{{ $payment->method_label }}</td>
                        <td>{{ $payment->reference }}{{ $payment->invoice_number ? ' · '.$payment->invoice_number : '' }}</td>
                        <td>{{ $payment->allocations->map(fn ($allocation) => $allocation->purchaseOrder?->folio)->implode(', ') }}</td>
                        <td style="text-align:right;">${{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</td>
                        <td>{{ $payment->status === 'cancelled' ? 'Cancelado' : 'Aplicado' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center; color:#6b7280;">No hay pagos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection
