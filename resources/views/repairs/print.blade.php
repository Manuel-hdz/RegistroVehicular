<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Orden de trabajo {{ $repair->folio ?? $repair->id }}</title>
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
        h2 { font-size: 10pt; margin: 4mm 0 2mm; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2mm 6mm; margin-bottom: 4mm; }
        .grid span { display: block; font-size: 8pt; color: #555; }
        .wide { grid-column: 1 / -1; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
        th, td { border: 1px solid #999; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
        th { background: #f1f5f1; font-size: 8.5pt; }
        td.blank { height: 7mm; }
        .signs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10mm; margin-top: 20mm; text-align: center; font-size: 9pt; }
        .signs div { border-top: 1px solid #111; padding-top: 1mm; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    @php($R = \App\Models\Repair::class)
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div>
                @if($company['logo'] ?? null)<img src="@publicAsset($company['logo'])" alt="">@endif
                <strong>{{ $company['name'] ?? '' }}</strong>{{ $company['address'] ?? '' }}
            </div>
            <div class="folio"><span>Folio</span><b>{{ $repair->folio ?? '#'.$repair->id }}</b>{{ $repair->started_at?->format('d/m/Y') }}</div>
        </div>
        <h1>ORDEN DE TRABAJO {{ mb_strtoupper($R::TYPES[$repair->type] ?? $repair->type) }}</h1>
        <div class="grid">
            <div><span>Equipo</span>{{ $repair->vehicle->identifier }}{{ $repair->vehicle->unit_name ? ' · '.$repair->vehicle->unit_name : '' }}</div>
            <div><span>Turno</span>{{ $R::SHIFTS[$repair->shift] ?? $repair->shift }}</div>
            <div><span>Horómetro / odómetro</span>{{ $repair->meter_reading !== null ? number_format($repair->meter_reading, 1) : '' }}</div>
            <div><span>Reportó</span>{{ $repair->reported_by }}</div>
            <div><span>Estado</span>{{ $R::STATUSES[$repair->status] ?? $repair->status }}</div>
            <div><span>Cierre</span>{{ $repair->finished_at?->format('d/m/Y H:i') }}</div>
            @if($repair->plan)<div class="wide"><span>Gama</span>{{ $repair->plan->name }}</div>@endif
            @if($repair->reported_issue)<div class="wide"><span>Falla reportada</span>{{ $repair->reported_issue }}</div>@endif
        </div>

        <h2>Actividades</h2>
        <table>
            <thead><tr><th style="width:22%;">Sistema</th><th style="width:22%;">Aplicación</th><th>Trabajo</th><th style="width:12%;">Hecho</th></tr></thead>
            <tbody>
                @php($lines = $repair->activities->isNotEmpty() ? $repair->activities : ($repair->plan?->tasks ?? collect()))
                @foreach($lines as $line)
                    <tr><td>{{ $line->system }}</td><td>{{ $line->application }}</td><td>{{ $line->description }}</td><td></td></tr>
                @endforeach
                @for($i = $lines->count(); $i < 6; $i++)<tr><td class="blank"></td><td></td><td></td><td></td></tr>@endfor
            </tbody>
        </table>

        <h2>Mano de obra y refacciones</h2>
        <table>
            <thead><tr><th>Mecánico</th><th style="width:15%;">Horas</th><th>Refacción</th><th style="width:15%;">Cantidad</th></tr></thead>
            <tbody>
                @php($rows = max(4, $repair->mechanics->count(), $repair->parts->count()))
                @for($i = 0; $i < $rows; $i++)
                    @php($m = $repair->mechanics->get($i))
                    @php($p = $repair->parts->get($i))
                    <tr>
                        <td class="blank">{{ $m ? ($m->personnel?->full_name ?? $m->name) : '' }}</td><td>{{ $m ? (float) $m->pivot->hours : '' }}</td>
                        <td>{{ $p?->name }}</td><td>{{ $p?->pivot->quantity }}</td>
                    </tr>
                @endfor
            </tbody>
        </table>
        @if($repair->notes)<p><b>Observaciones:</b> {{ $repair->notes }}</p>@endif

        <div class="signs">
            <div>Elaboró</div>
            <div>Mecánico responsable</div>
            <div>Supervisor de mantenimiento</div>
        </div>
    </div>
</body>
</html>
