@extends('layouts.app')

@section('content')
<div class="card" style="background:linear-gradient(135deg, #f5fff9, #ffffff 55%, #eefbf4); border-color:#cfe8d8;">
    <h2 style="margin:0 0 6px;">Registrar pago · {{ $supplier->business_name }}</h2>
    <p style="margin:0; color:#4b5563;">RFC {{ $supplier->rfc }}. Captura cuánto se paga de cada pedido; deja en 0 los que no se pagan ahora.</p>
</div>

@if($errors->any())
    <div class="alert alert-danger" style="margin-top:12px;">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

<form method="POST" action="{{ route('supplier-payments.store') }}" class="grid" style="margin-top:12px;" id="paymentForm">
    @csrf
    <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">

    <div class="card">
        <div class="grid grid-3">
            <div>
                <label for="paid_on">Fecha de pago</label>
                <input id="paid_on" type="date" name="paid_on" value="{{ old('paid_on', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="payment_method">Forma de pago</label>
                <select id="payment_method" name="payment_method" required>
                    @foreach(\App\Models\SupplierPayment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected(old('payment_method', 'transferencia') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="reference">Referencia (transferencia / cheque)</label>
                <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="80">
            </div>
            <div>
                <label for="invoice_number">Factura(s)</label>
                <input id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" maxlength="120">
            </div>
            <div style="grid-column: span 2;">
                <label for="comments">Comentarios</label>
                <input id="comments" name="comments" value="{{ old('comments') }}" maxlength="2000">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle" style="width:100%">
                <thead>
                    <tr><th>Pedido</th><th>Fecha</th><th style="text-align:right;">Total</th><th style="text-align:right;">Pagado</th><th style="text-align:right;">Saldo</th><th style="width:170px;">Pagar ahora</th></tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        @php($default = $preselected === [] || in_array($order->id, $preselected, true) ? $order->balance : 0)
                        <tr>
                            <td>
                                {{ $order->folio }} <small style="color:#6b7280;">{{ $order->currency }}</small>
                                @if($order->legacy_source)<span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.7rem;">SISAD</span>@endif
                            </td>
                            <td>{{ $order->ordered_on?->format('d/m/Y') }}</td>
                            <td style="text-align:right;">${{ number_format((float) $order->total, 2) }}</td>
                            <td style="text-align:right;">${{ number_format((float) $order->paid_amount, 2) }}</td>
                            <td style="text-align:right;">${{ number_format($order->balance, 2) }}</td>
                            <td><input class="pay-amount" type="number" step="0.01" min="0" max="{{ $order->balance }}" name="allocations[{{ $order->id }}]" value="{{ old('allocations.'.$order->id, $default) }}"></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td colspan="5" style="text-align:right;"><strong>Total del pago</strong></td><td><strong id="paymentTotal">$0.00</strong></td></tr>
                </tfoot>
            </table>
        </div>
        <div style="display:flex; gap:8px; margin-top:8px;">
            <button class="btn btn-primary" type="submit">Registrar pago</button>
            <a class="btn btn-secondary" href="{{ route('supplier-payments.payables') }}">Cancelar</a>
        </div>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('paymentForm');
    const recalc = () => {
        let total = 0;
        form.querySelectorAll('.pay-amount').forEach((input) => { total += parseFloat(input.value) || 0; });
        document.getElementById('paymentTotal').textContent = '$' + total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    form.addEventListener('input', recalc);
    recalc();
})();
</script>
@endsection
