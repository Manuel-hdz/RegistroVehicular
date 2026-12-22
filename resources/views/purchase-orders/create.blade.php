@extends('layouts.app')

@section('content')
@php($order ??= null)
@php($quotation ??= null)
@php($quotedPrices ??= collect())
<div class="card" style="background:linear-gradient(135deg, #f5fff9, #ffffff 55%, #eefbf4); border-color:#cfe8d8;">
    <h2 style="margin:0 0 6px;">{{ $order ? 'Modificar pedido '.$order->folio : 'Nuevo pedido' }} · requisición {{ $requisition?->folio ?? '—' }}</h2>
    @if($requisition)
    <p style="margin:0; color:#4b5563;">
        {{ ucwords((string) $requisition->department) }} · Solicitante: <strong>{{ $requisition->requester_name }}</strong>
        · Prioridad: {{ $requisition->priority_label }}
        @if($requisition->justification)<br>{{ $requisition->justification }}@endif
    </p>
    @endif
    <p style="margin:8px 0 0; color:#4b5563;">
        @if($order && $needsAuthorization && $order->status === \App\Models\PurchaseOrder::STATUS_AUTHORIZED)
            Al guardar los cambios, el pedido vuelve a quedar <strong>por autorizar</strong> por el administrador de Compras.
        @elseif($order)
            Se conserva el folio. Quitar un material lo deja libre otra vez en la requisición.
        @elseif($needsAuthorization)
            El pedido quedará <strong>por autorizar</strong> por el administrador de Compras.
        @else
            El pedido quedará <strong>autorizado</strong> al guardarlo.
        @endif
    </p>
</div>

@if($errors->any())
    <div class="alert alert-danger" style="margin-top:12px;">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

<form method="POST" action="{{ $order ? route('purchase-orders.update', $order) : route('purchase-orders.store') }}" class="grid" id="purchaseOrderForm">
    @csrf
    @if($order)
        @method('PUT')
    @else
        <input type="hidden" name="requisition_id" value="{{ $requisition->id }}">
        @if($quotation)<input type="hidden" name="quotation_id" value="{{ $quotation->id }}">@endif
    @endif

    <div class="card">
        <h3 style="margin-top:0;">Proveedor y condiciones</h3>
        <div class="grid grid-3">
            <div style="grid-column: span 2;">
                <label for="supplier_id">Proveedor</label>
                <select id="supplier_id" name="supplier_id" required>
                    <option value="">Elige un proveedor…</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((int) old('supplier_id', $order?->supplier_id ?? $quotation?->supplier_id) === $supplier->id)>{{ $supplier->business_name }} — {{ $supplier->rfc }}</option>
                    @endforeach
                </select>
                @if(auth()->user()->canPerform('compras', 'proveedores'))
                    <small><a href="{{ route('suppliers.create') }}" target="_blank">¿No está? Dar de alta proveedor</a></small>
                @endif
            </div>
            <div>
                <label for="ordered_on">Fecha</label>
                @if($order)
                    <input id="ordered_on" type="date" value="{{ $order->ordered_on?->toDateString() }}" disabled title="La fecha no cambia: de ella sale el folio">
                @else
                    <input id="ordered_on" type="date" name="ordered_on" value="{{ old('ordered_on', now()->toDateString()) }}" required>
                @endif
            </div>
            <div>
                <label for="currency">Moneda</label>
                <select id="currency" name="currency">
                    @foreach(\App\Models\PurchaseOrder::CURRENCIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('currency', $order?->currency ?? $quotation?->currency ?? 'MXN') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tax_percent">IVA (%)</label>
                <input id="tax_percent" type="number" step="0.01" min="0" max="100" name="tax_percent" value="{{ old('tax_percent', $defaultTaxRate) }}" required>
            </div>
            <div>
                <label for="discount_percent">Descuento (%)</label>
                <input id="discount_percent" type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent', $order ? (float) $order->discount_percent : 0) }}">
            </div>
            <div>
                <label for="delivery_terms">Condiciones de entrega</label>
                <input id="delivery_terms" name="delivery_terms" value="{{ old('delivery_terms', $order?->delivery_terms) }}" maxlength="120" placeholder="Ej. LAB nuestro almacén">
            </div>
            <div>
                <label for="payment_terms">Condiciones de pago</label>
                <input id="payment_terms" name="payment_terms" value="{{ old('payment_terms', $order?->payment_terms ?? $quotation?->payment_terms) }}" maxlength="150" placeholder="Ej. Crédito 30 días">
            </div>
            <div>
                <label for="delivery_time">Plazo de entrega</label>
                <input id="delivery_time" name="delivery_time" value="{{ old('delivery_time', $order?->delivery_time ?? ($quotation?->delivery_days !== null ? $quotation->delivery_days.' días' : null)) }}" maxlength="40" placeholder="Ej. 5 días">
            </div>
            <div>
                <label for="expected_delivery_on">Fecha estimada de entrega</label>
                <input id="expected_delivery_on" type="date" name="expected_delivery_on" value="{{ old('expected_delivery_on', $order?->expected_delivery_on?->toDateString()) }}">
            </div>
            <div>
                <label for="payment_method">Forma de pago</label>
                <input id="payment_method" name="payment_method" value="{{ old('payment_method', $order?->payment_method) }}" maxlength="40" placeholder="Ej. Transferencia">
            </div>
            <div>
                <label for="order_channel">Vía del pedido</label>
                <select id="order_channel" name="order_channel">
                    @foreach(\App\Models\PurchaseOrder::ORDER_CHANNELS as $key => $label)
                        <option value="{{ $key }}" @selected(old('order_channel', $order ? $order->order_channel : 'electronica') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Materiales</h3>
        @if($items->isEmpty())
            <p style="color:#6b7280;">Todos los materiales de esta requisición ya están en un pedido, entregados o cancelados.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Incluir</th>
                            <th>Descripción</th>
                            <th style="width:110px;">Cantidad</th>
                            <th style="width:90px;">Unidad</th>
                            <th style="width:140px;">Precio unitario</th>
                            <th style="width:130px; text-align:right;">Importe</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $i => $item)
                            @php($old = old('items.'.$i, []))
                            @php($line = $order
                                ? ['description' => $item->description, 'info' => $item->equipment ? 'Equipo '.$item->equipment : '', 'equipment' => $item->equipment, 'quantity' => (float) $item->quantity, 'unit' => $item->unit, 'unit_price' => (float) $item->unit_price]
                                : ['description' => $item->material_name, 'info' => $item->application.($item->legacy_equipment ? ' · Equipo '.$item->legacy_equipment : ''), 'equipment' => $item->legacy_equipment, 'quantity' => (float) $item->quantity, 'unit' => $item->unit, 'unit_price' => $quotedPrices[$item->id] ?? ((float) $item->unit_price ?: '')])
                            <tr class="po-line">
                                <td>
                                    <input type="hidden" name="items[{{ $i }}][{{ $order ? 'id' : 'requisition_item_id' }}]" value="{{ $item->id }}">
                                    <input type="hidden" name="items[{{ $i }}][include]" value="0">
                                    <input type="checkbox" class="po-include" name="items[{{ $i }}][include]" value="1" @checked(old('items') ? ($old['include'] ?? false) : (! $quotation || $quotedPrices->has($item->id)))>
                                </td>
                                <td>
                                    <input name="items[{{ $i }}][description]" value="{{ $old['description'] ?? $line['description'] }}" maxlength="400">
                                    <div style="color:#6b7280; font-size:.8rem;">
                                        {{ $line['info'] }}
                                    </div>
                                    <input type="hidden" name="items[{{ $i }}][equipment]" value="{{ $line['equipment'] }}">
                                </td>
                                <td><input class="po-qty" type="number" step="0.01" min="0.01" name="items[{{ $i }}][quantity]" value="{{ $old['quantity'] ?? $line['quantity'] }}"></td>
                                <td><input name="items[{{ $i }}][unit]" value="{{ $old['unit'] ?? $line['unit'] }}" maxlength="20"></td>
                                <td><input class="po-price" type="number" step="0.0001" min="0" name="items[{{ $i }}][unit_price]" value="{{ $old['unit_price'] ?? $line['unit_price'] }}"></td>
                                <td class="po-amount" style="text-align:right;">$0.00</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="display:flex; justify-content:flex-end; margin-top:8px;">
                <table style="min-width:280px;">
                    <tr><td>Subtotal</td><td style="text-align:right;" id="poSubtotal">$0.00</td></tr>
                    <tr><td>Descuento</td><td style="text-align:right;" id="poDiscount">$0.00</td></tr>
                    <tr><td>IVA</td><td style="text-align:right;" id="poTax">$0.00</td></tr>
                    <tr><td><strong>Total</strong></td><td style="text-align:right;"><strong id="poTotal">$0.00</strong></td></tr>
                </table>
            </div>
        @endif

        <label for="comments" style="margin-top:12px;">Comentarios</label>
        <textarea id="comments" name="comments" rows="2" maxlength="2000">{{ old('comments', $order?->comments) }}</textarea>

        <div style="display:flex; gap:8px; margin-top:16px;">
            <button class="btn btn-primary" type="submit" @disabled($items->isEmpty())>{{ $order ? 'Guardar cambios' : 'Guardar pedido' }}</button>
            <a class="btn btn-secondary" href="{{ $order ? route('purchase-orders.show', $order) : route('requisitions.pending') }}">Cancelar</a>
        </div>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('purchaseOrderForm');
    const money = (value) => '$' + value.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const recalc = () => {
        let subtotal = 0;
        form.querySelectorAll('.po-line').forEach((row) => {
            const qty = parseFloat(row.querySelector('.po-qty').value) || 0;
            const price = parseFloat(row.querySelector('.po-price').value) || 0;
            const amount = Math.round(qty * price * 100) / 100;
            row.querySelector('.po-amount').textContent = money(amount);
            row.style.opacity = row.querySelector('.po-include').checked ? 1 : 0.45;
            if (row.querySelector('.po-include').checked) subtotal += amount;
        });
        const discount = Math.round(subtotal * (parseFloat(form.discount_percent.value) || 0)) / 100;
        const tax = Math.round((subtotal - discount) * (parseFloat(form.tax_percent.value) || 0)) / 100;
        const total = subtotal - discount + tax;
        const set = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = money(value); };
        set('poSubtotal', subtotal); set('poDiscount', discount); set('poTax', tax); set('poTotal', total);
    };
    form.addEventListener('input', recalc);
    form.addEventListener('change', recalc);
    recalc();
})();
</script>
@endsection
