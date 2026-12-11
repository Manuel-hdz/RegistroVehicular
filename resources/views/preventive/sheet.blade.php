<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $plan->name }} · {{ $vehicle->identifier }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 10pt; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 190mm; margin: 8mm auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #15803d; padding-bottom: 3mm; margin-bottom: 5mm; }
        .head strong { font-size: 12pt; display: block; }
        .head img { max-height: 16mm; }
        h1 { font-size: 12pt; text-align: center; margin: 0 0 4mm; letter-spacing: .06em; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 2mm 6mm; margin-bottom: 5mm; }
        .grid span { display: block; font-size: 8pt; color: #555; }
        .line { border-bottom: 1px solid #111; min-height: 5mm; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
        th, td { border: 1px solid #999; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
        th { background: #f1f5f1; font-size: 8.5pt; }
        .box { width: 8mm; text-align: center; }
        .signs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10mm; margin-top: 18mm; text-align: center; font-size: 9pt; }
        .signs div { border-top: 1px solid #111; padding-top: 1mm; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    @php($unit = $vehicle->meter_type === 'km' ? 'km' : 'h')
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div>
                @if($company['logo'])<img src="@publicAsset($company['logo'])" alt="">@endif
                <strong>{{ $company['name'] }}</strong>{{ $company['address'] }}
            </div>
            <div style="text-align:right;"><b>{{ $plan->code }}</b><br>{{ now()->format('d/m/Y') }}</div>
        </div>
        <h1>HOJA DE MANTENIMIENTO PREVENTIVO</h1>
        <div class="grid">
            <div><span>Equipo</span>{{ $vehicle->identifier }}</div>
            <div><span>Nombre</span>{{ $vehicle->unit_name }}</div>
            <div><span>Familia / área</span>{{ $vehicle->family }} · {{ $vehicle->area }}</div>
            <div><span>Gama</span>{{ $plan->name }}</div>
            <div><span>Servicio de las</span>{{ $next ? number_format($next).' '.$unit : number_format($plan->step).' '.$unit }}</div>
            <div><span>Última lectura</span>{{ $reading !== null ? number_format((float) $reading, 1).' '.$unit : '' }}</div>
            <div><span>Lectura al servicio</span><div class="line"></div></div>
            <div><span>Fecha</span><div class="line"></div></div>
        </div>
        <table>
            <thead><tr><th style="width:6%;">#</th><th style="width:18%;">Sistema</th><th>Tarea</th><th class="box">OK</th><th style="width:24%;">Observaciones</th></tr></thead>
            <tbody>
                @forelse($plan->tasks as $task)
                    <tr>
                        <td>{{ $task->line }}</td>
                        <td>{{ $task->system }}@if($task->application)<br><small>{{ $task->application }}</small>@endif</td>
                        <td>{{ $task->description }}</td>
                        <td class="box">☐</td>
                        <td></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Esta gama no tiene tareas.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="signs">
            <div>Mecánico</div>
            <div>Supervisor</div>
            <div>Operador</div>
        </div>
    </div>
</body>
</html>
