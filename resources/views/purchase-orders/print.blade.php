<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Pedido {{ $order->folio }}</title>
    <style>
        @page { size: letter; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .toolbar { padding: 10px; background: #f3f4f6; text-align: right; }
        .toolbar button { font-size: 13px; padding: 6px 14px; cursor: pointer; }
        .sheet { max-width: 900px; margin: 0 auto; padding: 16px; position: relative; }
        header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 8px; }
        header img { max-height: 60px; }
        h1 { font-size: 18px; margin: 0; }
        .folio { text-align: right; }
        .folio strong { font-size: 16px; }
        .boxes { display: flex; gap: 10px; margin-top: 10px; }
        .box { flex: 1; border: 1px solid #999; padding: 6px 8px; }
        .box h3 { margin: 0 0 4px; font-size: 11px; text-transform: uppercase; color: #444; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #999; padding: 4px 6px; vertical-align: top; }
        table.items th { background: #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 260px; margin-left: auto; border-collapse: collapse; margin-top: 6px; }
        .totals td { padding: 3px 6px; border: 1px solid #999; }
        .signatures { display: flex; gap: 30px; margin-top: 50px; }
        .signatures div { flex: 1; border-top: 1px solid #111; text-align: center; padding-top: 4px; }
        .watermark { position: absolute; top: 40%; left: 0; right: 0; text-align: center; font-size: 64px; color: rgba(185, 28, 28, .18); transform: rotate(-20deg); pointer-events: none; font-weight: bold; }
        .foot { margin-top: 14px; font-size: 10px; color: #444; }
        @media print { .toolbar { display: none; } .sheet { padding: 0; } }
    </style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">Imprimir / Guardar como PDF</button></div>
<div class="sheet">
    @if($order->status === \App\Models\PurchaseOrder::STATUS_CANCELLED)
        <div class="watermark">CANCELADO</div>
    @elseif($order->isAwaitingAuthorization())
        <div class="watermark">POR AUTORIZAR</div>
    @endif

    <header>
        <div>
            @if(!empty($company['logo']))<img src="@publicAsset($company['logo'])" alt=""><br>@endif
            <h1>{{ $company['name'] }}</h1>
            @if(!empty($company['rfc']))<div>RFC: {{ $company['rfc'] }}</div>@endif
            @if(!empty($company['address']))<div>{{ $company['address'] }}</div>@endif
            <div>{{ implode(' · ', array_filter([$company['phone'] ?? null, $company['email'] ?? null])) }}</div>
        </div>
        <div class="folio">
            <div>ORDEN DE COMPRA</div>
            <strong>{{ $order->folio }}</strong>
            <div>Fecha: {{ $order->ordered_on?->format('d/m/Y') }}</div>
            <div>Requisición: {{ $order->requisition?->folio ?? '—' }}</div>
            <div>Área: {{ $order->requesting_area ?: ucwords((string) $order->department) }}</div>
        </div>
    </header>

    <div class="boxes">
        <div class="box">
            <h3>Proveedor</h3>
            <strong>{{ $order->supplier?->business_name }}</strong><br>
            RFC: {{ $order->supplier?->rfc }}<br>
            @if($order->supplier?->address){{ $order->supplier->address }}<br>@endif
            {{ implode(' · ', array_filter([$order->supplier?->contact_name, $order->supplier?->phone, $order->supplier?->email])) }}
        </div>
        <div class="box">
            <h3>Condiciones</h3>
            Entrega: {{ $order->delivery_terms ?: '—' }}<br>
            Plazo: {{ $order->delivery_time ?: '—' }}
            @if($order->expected_delivery_on) · Fecha estimada: {{ $order->expected_delivery_on->format('d/m/Y') }} @endif<br>
            Pago: {{ $order->payment_terms ?: '—' }} {{ $order->payment_method ? '· '.$order->payment_method : '' }}<br>
            Moneda: {{ \App\Models\PurchaseOrder::CURRENCIES[$order->currency] ?? $order->currency }}
        </div>
    </div>

    <table class="items">
        <thead>
            <tr><th>#</th><th>Cantidad</th><th>Unidad</th><th>Descripción</th><th>Equipo</th><th>P. unitario</th><th>Importe</th></tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->line_number }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                    <td>{{ $item->unit }}</td>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->equipment }}</td>
                    <td class="num">${{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="num">${{ number_format((float) $item->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">${{ number_format((float) $order->subtotal, 2) }}</td></tr>
        @if((float) $order->discount_amount > 0)
            <tr><td>Descuento {{ (float) $order->discount_percent }}%</td><td class="num">-${{ number_format((float) $order->discount_amount, 2) }}</td></tr>
        @endif
        <tr><td>IVA {{ round((float) $order->tax_rate * 100, 2) }}%</td><td class="num">${{ number_format((float) $order->tax_amount, 2) }}</td></tr>
        <tr><td><strong>Total {{ $order->currency }}</strong></td><td class="num"><strong>${{ number_format((float) $order->total, 2) }}</strong></td></tr>
    </table>

    @if($order->comments)<div class="foot"><strong>Comentarios:</strong> {{ $order->comments }}</div>@endif

    <div class="signatures">
        <div>Elaboró<br>{{ $order->prepared_by_name }}</div>
        @if($order->reviewed_by_name)<div>Revisó<br>{{ $order->reviewed_by_name }}</div>@endif
        <div>Autorizó<br>{{ $order->authorized_by_name }}</div>
    </div>

    @if(!empty($company['footer']))<div class="foot">{{ $company['footer'] }}</div>@endif
</div>
</body>
</html>
