<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Permiso de trabajo {{ $permit->folio }}</title>
    <style>
        @page { size: letter; margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 8.5pt; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 190mm; margin: 6mm auto; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #15803d; padding-bottom: 2mm; }
        .head img { max-height: 14mm; }
        h1 { font-size: 12pt; text-align: center; margin: 3mm 0; }
        .state { text-align: center; font-weight: bold; border: 2px solid #b42318; color: #b42318; padding: 2mm; margin-bottom: 2mm; }
        p { margin: 1mm 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 2mm; }
        th, td { border: 1px solid #999; padding: .8mm 2mm; text-align: left; }
        th { background: #f1f5f1; }
        tr { break-inside: avoid; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 10mm; margin-top: 6mm; text-align: center; break-inside: avoid; }
        .signs div { display: flex; flex-direction: column; justify-content: flex-end; }
        .signs img { max-height: 18mm; margin: 0 auto; }
        .signs span { border-top: 1px solid #111; padding-top: 1mm; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    @php($model = \App\Models\WorkPermit::class)
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div>@if($company['logo'])<img src="@publicAsset($company['logo'])" alt="">@endif <strong>{{ $company['name'] }}</strong></div>
            <div style="text-align:right;"><b>{{ $permit->folio }}</b><br>{{ $model::STATUSES[$permit->status] }}</div>
        </div>
        <h1>PERMISO DE TRABAJO</h1>
        @if($permit->status !== $model::AUTHORIZED || $permit->isExpired())<div class="state">NO VÁLIDO PARA TRABAJAR: {{ $permit->isExpired() ? 'VENCIDO' : mb_strtoupper($model::STATUSES[$permit->status]) }}</div>@endif
        <p><b>Tipo:</b> {{ $permit->typeLabels() }}</p>
        <p><b>Trabajo:</b> {{ $permit->description }}</p>
        <p><b>Lugar:</b> {{ $permit->place }} · <b>Supervisor:</b> {{ $permit->supervisor }}@if($permit->contractor) · <b>Contratista:</b> {{ $permit->contractor }}@endif</p>
        <p><b>Válido:</b> {{ $permit->starts_at->format('d/m/Y H:i') }} a {{ $permit->ends_at->format('d/m/Y H:i') }}</p>
        @if($permit->notes)<p><b>Medidas adicionales:</b> {{ $permit->notes }}</p>@endif
        <table>
            @foreach(collect($permit->checklist)->groupBy('group') as $group => $points)
                <tr><th>{{ $model::TYPES[$group] ?? 'Medidas generales' }}</th><th style="width:20mm;">Cumple</th></tr>
                @foreach($points as $point)<tr><td>{{ $point['text'] }}</td><td>{{ $model::ANSWERS[$point['answer']] ?? '' }}</td></tr>@endforeach
            @endforeach
        </table>
        <table>
            <tr><th>Personal enterado de los riesgos</th><th style="width:70mm;">Firma</th></tr>
            @foreach($permit->workers as $name)<tr><td>{{ $name }}</td><td style="height:7mm;"></td></tr>@endforeach
        </table>
        <div class="signs">
            <div><span>{{ $permit->supervisor }}<br>Supervisor del trabajo</span></div>
            <div>@if($sign = \App\Support\Signature::dataUri($permit->signature_path))<img src="{{ $sign }}" alt="Firma">@endif<span>{{ $permit->authorizer?->name ?? ' ' }}<br>Autorizó, Seguridad{{ $permit->authorized_at ? ' '.$permit->authorized_at->format('d/m/Y H:i') : '' }}</span></div>
        </div>
    </div>
</body>
</html>
