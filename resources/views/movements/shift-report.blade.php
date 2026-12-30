<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de turno {{ $start->format('d/m/Y') }}</title>
    <style>
        @page { size: letter landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; color: #111; margin: 0; }
        .toolbar { padding: 10px 14px; background: #f3f4f6; display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; font-size: 13px; }
        .toolbar label { display: flex; flex-direction: column; gap: 3px; font-weight: bold; }
        .toolbar .check { flex-direction: row; align-items: center; gap: 6px; font-weight: normal; }
        .toolbar input, .toolbar select, .toolbar button, .toolbar a { font-size: 14px; padding: 7px 12px; }
        .toolbar button, .toolbar a { cursor: pointer; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #111; text-decoration: none; }
        .toolbar .primary { background: #0f5132; color: #fff; border-color: #0f5132; }
        .sheet { max-width: 1100px; margin: 0 auto; padding: 14px; }
        header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 6px; }
        header img { max-height: 46px; }
        h1 { font-size: 16px; margin: 0; }
        .right { text-align: right; }
        .summary { display: flex; gap: 10px; margin: 8px 0; }
        .summary div { flex: 1; border: 1px solid #999; padding: 4px 8px; }
        .summary strong { font-size: 15px; display: block; }
        h2 { font-size: 12px; margin: 12px 0 4px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 3px 5px; vertical-align: top; text-align: left; }
        th { background: #e5e7eb; }
        .muted { color: #555; }
        .warn { color: #92400e; font-weight: bold; }
        .bad { color: #b91c1c; font-weight: bold; }
        .notes { border: 1px solid #999; height: 60px; margin-top: 4px; }
        .signatures { display: flex; gap: 40px; margin-top: 46px; page-break-inside: avoid; }
        .signatures div { flex: 1; border-top: 1px solid #111; text-align: center; padding-top: 4px; }
        .signatures small { display: block; color: #444; }
        @media print { .toolbar { display: none; } .sheet { padding: 0; max-width: none; } tr { page-break-inside: avoid; } }
    </style>
</head>
<body>
<form class="toolbar" method="GET" action="{{ route('movements.shift-report') }}">
    <a href="{{ route('movements.index') }}">← Movimientos</a>
    <label>Fecha de inicio del turno <input type="date" name="fecha" value="{{ $date->toDateString() }}"></label>
    <label>Turno
        <select name="turno">
            @foreach(\App\Models\Movement::GUARD_SHIFTS as $key => [$from, $to])
                <option value="{{ $key }}" @selected($shift === $key)>{{ $key === 'dia' ? 'Día' : 'Noche' }} ({{ sprintf('%02d:00', $from) }} a {{ sprintf('%02d:00', $to) }})</option>
            @endforeach
        </select>
    </label>
    <label class="check"><input type="checkbox" name="mios" value="1" @checked($mine)> Solo lo que registré yo</label>
    <button type="submit">Ver</button>
    <button type="button" class="primary" onclick="window.print()">Imprimir</button>
</form>

<div class="sheet">
    <header>
        <div>
            <img src="@publicAsset('images/logo_marca_oscuro.png')" alt=""><br>
            <h1>{{ $company['name'] }}</h1>
            <div>Vigilancia · Reporte de entrega de turno</div>
        </div>
        <div class="right">
            <strong>Turno de {{ $shift === 'dia' ? 'día' : 'noche' }}</strong>
            <div>Del {{ $start->format('d/m/Y H:i') }} al {{ $end->format('d/m/Y H:i') }}</div>
            <div>Impreso por {{ auth()->user()->name }} el {{ now()->format('d/m/Y H:i') }}</div>
            @if($mine)<div class="warn">Solo movimientos registrados por {{ auth()->user()->name }}</div>@endif
        </div>
    </header>

    <div class="summary">
        <div>Salidas en el turno<strong>{{ $departures }}</strong></div>
        <div>Entradas en el turno<strong>{{ $arrivals }}</strong></div>
        <div>Unidades fuera al cierre<strong>{{ $stillOut->count() }}</strong></div>
        <div>Entradas sin salida previa<strong>{{ $directArrivals->filter(fn ($a) => $a->arrived_at->between($start, $end))->count() }}</strong></div>
        <div>Visitas dentro al cierre<strong>{{ $visitsAtClose->count() }}</strong></div>
    </div>

    <h2>Movimientos del turno</h2>
    <table>
        <thead>
            <tr>
                <th>#</th><th>Unidad</th><th>Conductor</th>
                <th>Salida</th><th>Destino / motivo</th><th>Autorizó</th>
                <th>Entrada</th><th>Km</th><th>Revisión</th><th>Registró</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $m)
                <tr>
                    <td>{{ $m->id }}</td>
                    <td>{{ $m->vehicle?->identifier ?: $m->vehicle?->plate }}</td>
                    <td>{{ $m->driver?->name }}</td>
                    <td>
                        {{ $m->departed_at->format('d/m/Y H:i') }}<br>
                        <span class="muted">{{ number_format($m->odometer_out) }} km · {{ $m->fuel_out }}%</span>
                        @if($late = $m->lateCapture('out'))<br><span class="warn">Capturada {{ $late }} después</span>@endif
                    </td>
                    <td>{{ $m->destination ?: '—' }}@if($m->purpose)<br><span class="muted">{{ $m->purpose }}</span>@endif
                        @if($m->material_without_pass)<div class="bad">Material sin pase: {{ $m->material_without_pass }}</div>@endif</td>
                    <td>{{ $m->authorized_by ?: '—' }}</td>
                    <td>
                        @if($m->arrived_at)
                            {{ $m->arrived_at->format('d/m/Y H:i') }}<br>
                            <span class="muted">{{ number_format($m->odometer_in) }} km · {{ $m->fuel_in }}%</span>
                            @if($late = $m->lateCapture('in'))<br><span class="warn">Capturada {{ $late }} después</span>@endif
                        @else
                            <span class="bad">Sigue fuera</span>
                        @endif
                    </td>
                    <td>{{ $m->odometer_in !== null ? number_format($m->odometer_in - $m->odometer_out) : '—' }}</td>
                    <td>
                        @if($m->issues_out)<div>Salió: {{ implode(', ', array_map(fn ($k) => \App\Models\Movement::INSPECTION_ITEMS[$k] ?? $k, $m->issues_out)) }}</div>@endif
                        @if($new = $m->newIssues())<div class="bad">Regresó con: {{ implode(', ', array_map(fn ($k) => \App\Models\Movement::INSPECTION_ITEMS[$k] ?? $k, $new)) }}</div>@endif
                        @if(! $m->issues_out && ! $m->newIssues())Sin anomalías @endif
                        @if($m->notes_out || $m->notes_in)<div class="muted">{{ trim($m->notes_out.' '.$m->notes_in) }}</div>@endif
                    </td>
                    <td>
                        S: {{ $m->guardOut?->name ?? '—' }}
                        @if($m->arrived_at)<br>E: {{ $m->guardIn?->name ?? '—' }}@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;">Sin movimientos en este turno.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Visitas y unidades de otros centros de costos</h2>
    <table>
        <thead><tr><th>Tipo</th><th>Vehículo</th><th>Viene de</th><th>Conductor</th><th>Visita a / motivo</th><th>Entrada</th><th>Salida</th><th>Revisión</th><th>Registró</th></tr></thead>
        <tbody>
            @forelse($directArrivals as $a)
                <tr>
                    <td>{{ \App\Models\VehicleArrival::KINDS[$a->kind] }}</td>
                    <td>{{ $a->vehicleLabel() }}</td>
                    <td>{{ $a->originLabel() }}</td>
                    <td>{{ $a->driver_name }}</td>
                    <td>{{ $a->visiting ? $a->visiting.' · ' : '' }}{{ $a->purpose }}</td>
                    <td>
                        {{ $a->arrived_at->format('d/m/Y H:i') }}
                        @if($a->odometer_in !== null)<br><span class="muted">{{ number_format($a->odometer_in) }} km · {{ $a->fuel_in }}%</span>@endif
                        @if($late = $a->lateCapture('in'))<br><span class="warn">Capturada {{ $late }} después</span>@endif
                    </td>
                    <td>
                        @if($a->left_at)
                            {{ $a->left_at->format('d/m/Y H:i') }}
                            @if($late = $a->lateCapture('out'))<br><span class="warn">Capturada {{ $late }} después</span>@endif
                        @else
                            {{ $a->isVisit() ? 'Sigue dentro' : '—' }}
                        @endif
                    </td>
                    <td>
                        @if($a->issues_in)<div class="bad">{{ implode(', ', array_map(fn ($k) => \App\Models\Movement::INSPECTION_ITEMS[$k] ?? $k, $a->issues_in)) }}</div>@elseif(! $a->isVisit())Sin anomalías @endif
                        @if($a->notes)<div class="muted">{{ $a->notes }}</div>@endif
                    </td>
                    <td>E: {{ $a->guardIn?->name ?? '—' }}@if($a->left_at)<br>S: {{ $a->guardOut?->name ?? '—' }}@endif</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">Sin entradas de este tipo en el turno.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($visitsAtClose->isNotEmpty())
        <p><strong>Visitas que se entregan dentro al cierre:</strong> {{ $visitsAtClose->map(fn ($a) => $a->vehicleLabel().' ('.$a->company.', desde '.$a->arrived_at->format('d/m/Y H:i').')')->implode('; ') }}.</p>
    @endif

    <h2>Unidades que se entregan fuera al cierre del turno</h2>
    <table>
        <thead><tr><th>#</th><th>Unidad</th><th>Conductor</th><th>Salió</th><th>Destino / motivo</th><th>Horas fuera al cierre</th></tr></thead>
        <tbody>
            @forelse($stillOut as $m)
                <tr>
                    <td>{{ $m->id }}</td>
                    <td>{{ $m->vehicle?->identifier ?: $m->vehicle?->plate }}</td>
                    <td>{{ $m->driver?->name }}</td>
                    <td>{{ $m->departed_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $m->destination ?: '—' }}@if($m->purpose) · {{ $m->purpose }}@endif</td>
                    <td>{{ (int) $m->departed_at->diffInHours($end) }} h</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Todas las unidades están en planta.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Observaciones del turno</h2>
    <div class="notes"></div>

    <div class="signatures">
        <div>Entrega: nombre y firma<small>Vigilante del turno</small></div>
        <div>Recibe: nombre y firma<small>Vigilante del siguiente turno</small></div>
        <div>Vo. Bo.<small>Supervisor</small></div>
    </div>
</div>
</body>
</html>
