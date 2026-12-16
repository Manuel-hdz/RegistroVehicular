<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrada {{ $entry->entry_key }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .toolbar { padding: 10px 14px; background: #f3f4f6; display: flex; gap: 10px; align-items: center; font-size: 13px; }
        .toolbar button, .toolbar a { font-size: 14px; padding: 7px 12px; cursor: pointer; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #111; text-decoration: none; }
        .toolbar .primary { background: #0f5132; color: #fff; border-color: #0f5132; }
        .sheet { max-width: 820px; margin: 0 auto; padding: 14px; }
        header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 6px; }
        header img { max-height: 46px; }
        h1 { font-size: 16px; margin: 4px 0 0; }
        .right { text-align: right; }
        .folio { font-size: 15px; font-weight: bold; }
        .data { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px 14px; margin: 10px 0; }
        .data div { border-bottom: 1px solid #ccc; padding-bottom: 2px; }
        .data small { display: block; color: #555; text-transform: uppercase; font-size: 9px; }
        .wide { grid-column: span 2; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #999; padding: 4px 5px; vertical-align: top; text-align: left; }
        th { background: #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
        .notes { border: 1px solid #999; min-height: 50px; margin-top: 10px; padding: 4px 6px; }
        .signatures { display: flex; gap: 50px; margin-top: 60px; page-break-inside: avoid; }
        .signatures div { flex: 1; border-top: 1px solid #111; text-align: center; padding-top: 4px; }
        .signatures small { display: block; color: #444; }
        @media print { .toolbar { display: none; } .sheet { padding: 0; max-width: none; } tr { page-break-inside: avoid; } }
    </style>
</head>
<body>
@php
    $order = $entry->purchaseOrder;
    $totals = $entry->materials->groupBy(fn ($line) => $line->currency ?: 'MXN')
        ->map(fn ($lines) => $lines->sum(fn ($line) => (float) $line->quantity * (float) $line->unit_cost));
@endphp
<div class="toolbar">
    <a href="{{ url()->previous() }}">← Regresar</a>
    <button type="button" class="primary" onclick="window.print()">Imprimir</button>
</div>

<div class="sheet">
    <header>
        <div>
            <img src="@publicAsset('images/logo_marca_oscuro.png')" alt="">
            <h1>Entrada de material a almacén</h1>
            <div>{{ $company['name'] }}</div>
        </div>
        <div class="right">
            <div class="folio">{{ $entry->entry_key }}</div>
            <div>{{ $entry->entry_date?->format('d/m/Y H:i') }}</div>
            <div>Almacén: {{ $entry->costCenter?->name }}</div>
        </div>
    </header>

    <div class="data">
        <div class="wide"><small>Proveedor</small>{{ $order?->supplier?->business_name ?? 'Sin proveedor (entrada directa)' }}@if($order?->supplier?->rfc) · {{ $order->supplier->rfc }}@endif</div>
        <div><small>Tipo de entrada</small>{{ $entry->entry_type ?: 'Entrada' }}</div>
        <div><small>Pedido</small>{{ $order?->folio ?? '—' }}</div>
        <div><small>Requisición</small>{{ $order?->requisition?->folio ?? '—' }}</div>
        <div><small>Factura / documento</small>{{ $entry->invoice_number ?: ($entry->invoice_path ? 'Archivo adjunto' : 'Sin factura') }}</div>
        <div class="wide"><small>Registró</small>{{ $entry->registeredBy?->name ?? $entry->registered_by_username ?? '—' }}</div>
        <div><small>Impreso</small>{{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <table>
        <thead>
            <tr><th>#</th><th>Clave</th><th>Material</th><th>Ubicación</th><th>Unidad</th><th class="num">Cantidad</th><th class="num">Costo unit.</th><th class="num">Importe</th></tr>
        </thead>
        <tbody>
            @foreach($entry->materials as $line)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $line->part?->clave }}</td>
                    <td>{{ $line->part?->name }}</td>
                    <td>{{ $line->location?->name }}</td>
                    <td>{{ $line->part?->unit }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format((float) $line->quantity, 2), '0'), '.') }}</td>
                    <td class="num">{{ $line->unit_cost === null ? '—' : '$'.number_format((float) $line->unit_cost, 2) }}</td>
                    <td class="num">{{ $line->unit_cost === null ? '—' : '$'.number_format((float) $line->quantity * (float) $line->unit_cost, 2) }} {{ $line->currency ?: 'MXN' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            @foreach($totals as $currency => $amount)
                <tr><th colspan="7" class="num">Total {{ $currency }}</th><th class="num">${{ number_format($amount, 2) }} {{ $currency }}</th></tr>
            @endforeach
        </tfoot>
    </table>

    <div class="notes"><strong>Comentarios:</strong> {{ $entry->notes }}</div>

    <div class="signatures">
        <div>Entregó<small>Proveedor o transportista: nombre y firma</small></div>
        <div>Recibido por almacén<small>Nombre y firma</small></div>
    </div>
</div>
</body>
</html>
