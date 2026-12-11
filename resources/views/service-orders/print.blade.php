<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Orden de servicio {{ $order->folio }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 10pt; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 190mm; margin: 8mm auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #15803d; padding-bottom: 3mm; margin-bottom: 5mm; }
        .head strong { font-size: 12pt; display: block; }
        .head img { max-height: 16mm; }
        .folio { text-align: right; }
        .folio b { font-size: 13pt; display: block; }
        h1 { font-size: 12pt; text-align: center; margin: 0 0 4mm; letter-spacing: .06em; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2mm 6mm; margin-bottom: 5mm; }
        .grid span { display: block; font-size: 8pt; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
        th, td { border: 1px solid #999; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
        th { background: #f1f5f1; font-size: 8.5pt; }
        .signs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10mm; margin-top: 22mm; text-align: center; font-size: 9pt; }
        .signs div { border-top: 1px solid #111; padding-top: 1mm; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    @php($so = \App\Models\ServiceOrder::class)
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div>
                @if($company['logo'])<img src="@publicAsset($company['logo'])" alt="">@endif
                <strong>{{ $company['name'] }}</strong>{{ $company['address'] }}
            </div>
            <div class="folio"><span>Folio</span><b>{{ $order->folio }}</b>{{ $order->created_on->format('d/m/Y') }}</div>
        </div>
        <h1>ORDEN DE SERVICIO EXTERNO</h1>
        <div class="grid">
            <div><span>Proveedor</span>{{ $order->supplier_name }}</div>
            <div><span>Clasificación</span>{{ $so::CLASSIFICATIONS[$order->classification] ?? $order->classification }}</div>
            <div><span>Departamento</span>{{ $so::DEPARTMENTS[$order->department] ?? $order->department }}</div>
            <div><span>Fecha de envío</span>{{ $order->sent_on?->format('d/m/Y') ?? '' }}</div>
            <div><span>Solicitó</span>{{ $order->requested_by }}</div>
            <div><span>Autorizó</span>{{ $order->authorized_by }}</div>
        </div>
        <table>
            <thead><tr><th style="width:6%;">#</th><th style="width:18%;">Equipo</th><th style="width:18%;">Sistema</th><th>Trabajo a realizar</th></tr></thead>
            <tbody>
                @foreach($order->activities as $activity)
                    <tr>
                        <td>{{ $activity->line }}</td>
                        <td>{{ $activity->vehicle?->identifier ?? $activity->equipment_code }}@if($activity->vehicle?->unit_name)<br><small>{{ $activity->vehicle->unit_name }}</small>@endif</td>
                        <td>{{ $activity->system }}@if($activity->application)<br><small>{{ $activity->application }}</small>@endif</td>
                        <td style="white-space:pre-line;">{{ $activity->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($order->materials->isNotEmpty())
            <table>
                <thead><tr><th>Material</th><th style="width:18%;">Cantidad</th></tr></thead>
                <tbody>@foreach($order->materials as $material)<tr><td>{{ $material->description }}</td><td>{{ rtrim(rtrim(number_format((float) $material->quantity, 2), '0'), '.') }}</td></tr>@endforeach</tbody>
            </table>
        @endif
        @if($order->notes)<p><b>Notas:</b> {{ $order->notes }}</p>@endif
        <div class="signs">
            <div>{{ $order->requested_by }}<br>Solicitó</div>
            <div>{{ $order->authorized_by }}<br>Autorizó</div>
            <div>{{ $order->supplier_name }}<br>Recibe (proveedor)</div>
        </div>
    </div>
</body>
</html>
