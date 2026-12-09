@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">Pedidos por pagar</h2>
            <p style="margin:0; color:#6b7280;">
                Pedidos autorizados o recibidos con saldo, por proveedor.
                Total:
                @forelse($grandTotals as $currency => $amount)
                    <strong>${{ number_format($amount, 2) }} {{ $currency }}</strong>@if(! $loop->last), @endif
                @empty
                    <strong>$0.00</strong>
                @endforelse
            </p>
        </div>
        <a href="{{ route('supplier-payments.index') }}" class="btn btn-secondary">Pagos registrados</a>
    </div>

    <form method="GET" action="{{ route('supplier-payments.payables') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Proveedor</label>
            <input name="search" value="{{ $search }}" placeholder="Razón social o RFC">
        </div>
        <div style="display:flex; align-items:flex-end;">
            <label style="display:inline-flex; gap:8px; align-items:center; text-transform:none;">
                <input type="checkbox" name="sisad" value="1" @checked($includeLegacy) onchange="this.form.submit()"> Incluir pedidos importados de SISAD
            </label>
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Buscar</button>
        </div>
    </form>
</div>

@forelse($groups as $group)
    <div class="card" style="margin-top:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <div>
                <h3 style="margin:0;">{{ $group['supplier']?->business_name }}</h3>
                <div style="color:#6b7280;">
                    RFC {{ $group['supplier']?->rfc }} · Saldo:
                    @foreach($group['totals'] as $currency => $amount)
                        <strong>${{ number_format($amount, 2) }} {{ $currency }}</strong>@if(! $loop->last), @endif
                    @endforeach
                </div>
            </div>
            @if($canPay)
                <a class="btn btn-primary btn-sm" href="{{ route('supplier-payments.create', ['proveedor' => $group['supplier']?->id]) }}">Registrar pago</a>
            @endif
        </div>
        <div class="table-responsive" style="margin-top:8px;">
            <table class="table table-sm align-middle" style="width:100%">
                <thead>
                    <tr><th>Pedido</th><th>Fecha</th><th>Estado</th><th style="text-align:right;">Total</th><th style="text-align:right;">Pagado</th><th style="text-align:right;">Saldo</th></tr>
                </thead>
                <tbody>
                    @foreach($group['orders'] as $order)
                        <tr>
                            <td>
                                <a href="{{ route('purchase-orders.show', $order) }}">{{ $order->folio }}</a>
                                @if($order->legacy_source)<span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.7rem;">SISAD</span>@endif
                            </td>
                            <td>{{ $order->ordered_on?->format('d/m/Y') }}</td>
                            <td>{{ $order->status_label }} · {{ $order->payment_status_label }}</td>
                            <td style="text-align:right;">${{ number_format((float) $order->total, 2) }} {{ $order->currency }}</td>
                            <td style="text-align:right;">${{ number_format((float) $order->paid_amount, 2) }}</td>
                            <td style="text-align:right;"><strong>${{ number_format($order->balance, 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="card" style="margin-top:12px; text-align:center; color:#6b7280;">No hay pedidos por pagar.</div>
@endforelse
@endsection
