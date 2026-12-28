@php
    $issueNames = fn (?array $keys) => implode(', ', array_map(fn ($k) => \App\Models\Movement::INSPECTION_ITEMS[$k] ?? $k, $keys ?? []));
    $departurePhotos = $movement->photosOf(\App\Models\MovementPhoto::DEPARTURE);
    $passPhotos = $movement->photosOf(\App\Models\MovementPhoto::PASS);
    $arrivalPhotos = $movement->photosOf(\App\Models\MovementPhoto::ARRIVAL);
    $newIssues = $movement->newIssues();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de movimiento {{ $movement->id }}</title>
    <style>
        @page { size: letter portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .toolbar { padding: 10px 14px; background: #f3f4f6; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; font-size: 13px; }
        .toolbar button, .toolbar a { font-size: 14px; padding: 7px 12px; cursor: pointer; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #111; text-decoration: none; }
        .toolbar .primary { background: #0f5132; color: #fff; border-color: #0f5132; }
        .sheet { max-width: 820px; margin: 0 auto; padding: 14px; }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #111; padding-bottom: 6px; }
        header img { max-height: 46px; }
        h1 { font-size: 16px; margin: 0; }
        .right { text-align: right; }
        h2 { font-size: 12px; margin: 14px 0 4px; text-transform: uppercase; break-after: avoid; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #999; padding: 4px 6px; vertical-align: top; text-align: left; overflow-wrap: anywhere; }
        th { background: #e5e7eb; width: 17%; }
        tr { break-inside: avoid; }
        .notes { white-space: pre-line; }
        .muted { color: #555; }
        .warn { color: #92400e; font-weight: bold; }
        .bad { color: #b91c1c; font-weight: bold; }
        .photos { display: flex; flex-wrap: wrap; gap: 8px; }
        .photos figure { margin: 0; width: calc(50% - 4px); border: 1px solid #999; padding: 4px; text-align: center; break-inside: avoid; }
        .photos img { display: block; max-width: 100%; max-height: 82mm; margin: 0 auto; }
        /* El pase es una nota escrita: va a todo lo ancho para que se pueda leer. */
        .photos.pass figure { width: 100%; }
        .photos.pass img { max-height: 200mm; }
        figcaption { margin-top: 3px; color: #444; }
        .empty { border: 1px solid #999; padding: 6px; margin: 0; }
        @media print { .toolbar { display: none; } .sheet { padding: 0; max-width: none; } }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('movements.edit', $movement) }}">← Editar movimiento</a>
    <button type="button" class="primary" onclick="window.print()">Imprimir</button>
</div>

<div class="sheet">
    <header>
        <div>
            <img src="@publicAsset('images/logo_marca_oscuro.png')" alt=""><br>
            <h1>CONCRETO LANZADO DE FRESNILLO MARCA</h1>
            <div>Vigilancia · Reporte de movimiento</div>
        </div>
        <div class="right">
            <strong>Folio {{ $movement->id }}</strong>
            <div>Estado: <span @class(['bad' => $movement->status === 'cancelled'])>{{ ['open' => 'Abierto', 'closed' => 'Cerrado', 'cancelled' => 'Cancelado'][$movement->status] ?? $movement->status }}</span></div>
            <div>Impreso por {{ auth()->user()->name }} el {{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </header>

    <h2>Salida</h2>
    <table>
        <tr>
            <th>Vehículo</th>
            <td>{{ $movement->vehicle?->identifier ?: '—' }}@if($movement->vehicle?->plate)<br><span class="muted">Placas {{ $movement->vehicle->plate }}</span>@endif</td>
            <th>Conductor</th>
            <td>{{ $movement->driver?->name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Odómetro salida</th>
            <td>{{ number_format($movement->odometer_out) }} km</td>
            <th>Combustible salida</th>
            <td>{{ $movement->fuel_out }}%</td>
        </tr>
        <tr>
            <th>Fecha/Hora salida</th>
            <td>{{ $movement->departed_at?->format('d/m/Y H:i') ?? '—' }}@if($late = $movement->lateCapture('out'))<br><span class="warn">Capturada {{ $late }} después</span>@endif</td>
            <th>Registró salida</th>
            <td>{{ $movement->guardOut?->name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Destino</th>
            <td>{{ $movement->destination ?: '—' }}</td>
            <th>Motivo</th>
            <td>{{ $movement->purpose ?: '—' }}</td>
        </tr>
        <tr>
            <th>Autorizó</th>
            <td>{{ $movement->authorized_by ?: '—' }}</td>
            <th>Revisión al salir</th>
            <td>{{ $issueNames($movement->issues_out) ?: 'Sin anomalías' }}</td>
        </tr>
        <tr>
            <th>Notas salida</th>
            <td colspan="3" class="notes">{{ $movement->notes_out ?: 'Sin notas.' }}</td>
        </tr>
        <tr>
            <th>Material sin pase</th>
            <td colspan="3" @class(['bad' => $movement->material_without_pass])>{{ $movement->material_without_pass ?: 'No' }}</td>
        </tr>
    </table>

    <h2>Fotografías de salida</h2>
    @if($departurePhotos->isEmpty())
        <p class="empty">Sin fotografías.</p>
    @else
        <div class="photos">
            @foreach($departurePhotos as $photo)
                <figure>
                    <img src="{{ route('movements.photos.show', [$movement, $photo]) }}" alt="Foto de salida {{ $loop->iteration }}">
                    <figcaption>Foto {{ $loop->iteration }} de {{ $loop->count }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif

    <h2>Pase de salida</h2>
    @if($passPhotos->isEmpty())
        <p class="empty">Sin pase de salida.</p>
    @else
        <div class="photos pass">
            @foreach($passPhotos as $photo)
                <figure>
                    <img src="{{ route('movements.photos.show', [$movement, $photo]) }}" alt="Pase de salida {{ $loop->iteration }}">
                    <figcaption>Pase {{ $loop->iteration }} de {{ $loop->count }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif

    <h2>Entrada</h2>
    @if(! $movement->arrived_at)
        <p class="empty">Sin entrada registrada.</p>
    @else
        <table>
            <tr>
                <th>Odómetro entrada</th>
                <td>{{ $movement->odometer_in !== null ? number_format($movement->odometer_in).' km' : '—' }}</td>
                <th>Combustible entrada</th>
                <td>{{ $movement->fuel_in !== null ? $movement->fuel_in.'%' : '—' }}</td>
            </tr>
            <tr>
                <th>Fecha/Hora entrada</th>
                <td>{{ $movement->arrived_at->format('d/m/Y H:i') }}@if($late = $movement->lateCapture('in'))<br><span class="warn">Capturada {{ $late }} después</span>@endif</td>
                <th>Registró entrada</th>
                <td>{{ $movement->guardIn?->name ?? '—' }}</td>
            </tr>
            <tr>
                <th>Km recorridos</th>
                <td>{{ $movement->odometer_in !== null ? number_format($movement->odometer_in - $movement->odometer_out) : '—' }}</td>
                <th>Revisión al regresar</th>
                <td>{{ $issueNames($movement->issues_in) ?: 'Sin anomalías' }}@if($newIssues)<div class="bad">Nuevo en el viaje: {{ $issueNames($newIssues) }}</div>@endif</td>
            </tr>
            <tr>
                <th>Notas entrada</th>
                <td colspan="3" class="notes">{{ $movement->notes_in ?: 'Sin notas.' }}</td>
            </tr>
        </table>
    @endif
    @if($arrivalPhotos->isNotEmpty())
        <h2>Fotografías de entrada</h2>
        <div class="photos">
            @foreach($arrivalPhotos as $photo)
                <figure>
                    <img src="{{ route('movements.photos.show', [$movement, $photo]) }}" alt="Foto de entrada {{ $loop->iteration }}">
                    <figcaption>Entrada {{ $loop->iteration }} de {{ $loop->count }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</div>
</body>
</html>
