@extends('layouts.app')

@section('content')
@php($qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <div class="page-head">
        <div>
            <h2>Kárdex</h2>
            <p>Entradas y salidas de un material en el almacén, con saldo y costo de cada movimiento.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('warehouse.kardex') }}" class="filter-bar">
        @if($part)<input type="hidden" name="part_id" value="{{ $part->id }}">@endif
        <div>
            <label>Almacén</label>
            <select name="cost_center_id">
                @foreach($costCenters as $costCenter)
                    <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label>Desde</label><input type="date" name="desde" value="{{ $from->format('Y-m-d') }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $to->format('Y-m-d') }}"></div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-arrow-repeat"></i> Consultar</button>
            @if($part)<button class="btn btn-outline-primary" type="submit" name="exportar" value="1"><i class="bi bi-download"></i> CSV</button>@endif
        </div>
    </form>

    <form method="GET" action="{{ route('warehouse.kardex') }}" class="filter-bar">
        <input type="hidden" name="cost_center_id" value="{{ $selectedCostCenter->id }}">
        <input type="hidden" name="desde" value="{{ $from->format('Y-m-d') }}">
        <input type="hidden" name="hasta" value="{{ $to->format('Y-m-d') }}">
        <div class="filter-wide">
            <label>{{ $part ? 'Cambiar de material' : 'Material' }}</label>
            <input name="buscar" value="{{ $search }}" placeholder="Nombre, clave, código de barras, número de parte o marca (puedes poner varias palabras)">
        </div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-search"></i> Buscar</button></div>
    </form>

    @if($matches->isNotEmpty())
        <div class="list-group" style="margin-top:10px;">
            @foreach($matches as $match)
                <a class="list-group-item list-group-item-action" href="{{ route('warehouse.kardex', ['part_id' => $match->id, 'cost_center_id' => $selectedCostCenter->id, 'desde' => $from->format('Y-m-d'), 'hasta' => $to->format('Y-m-d')]) }}">
                    <strong>{{ $match->clave }}</strong> {{ $match->name }}{{ is_array($match->characteristics) && $match->characteristics ? ' ('.implode(', ', $match->characteristics).')' : '' }}
                </a>
            @endforeach
        </div>
    @elseif($search !== '' && ! $part)
        <p style="margin-top:10px; color:#6b7280;">No se encontraron materiales.</p>
    @endif
</div>

@if($part)
    <div class="card" style="margin-top:12px;">
        <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <h3 style="margin:0;">{{ $part->clave }} · {{ $part->name }} <small style="color:#6b7280;">{{ $part->unit }}</small></h3>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('warehouse.material-card', $part) }}">Ficha del material</a>
        </div>
        <div class="table-responsive" style="margin-top:10px;">
            <table class="table table-striped align-middle" style="width:100%;">
                <thead>
                    <tr>
                        <th>Fecha</th><th>Movimiento</th><th>Folio</th><th>Concepto</th>
                        <th style="text-align:right;">Entrada</th><th style="text-align:right;">Salida</th><th style="text-align:right;">Saldo</th>
                        <th style="text-align:right;">Costo unit.</th><th style="text-align:right;">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="font-weight:700;">
                        <td>{{ $from->format('d/m/Y') }}</td><td colspan="5">Saldo inicial</td>
                        <td style="text-align:right;">{{ $qty($opening) }}</td><td></td><td></td>
                    </tr>
                    @forelse($movements as $row)
                        <tr>
                            <td>{{ $row['date']->format('d/m/Y H:i') }}</td>
                            <td><span class="badge {{ $row['type'] === 'Entrada' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $row['type'] }}</span></td>
                            <td>@if($row['link'])<a href="{{ $row['link'] }}">{{ $row['folio'] }}</a>@else{{ $row['folio'] }}@endif</td>
                            <td>{{ $row['concept'] }}</td>
                            <td style="text-align:right;">{{ $row['in'] ? $qty($row['in']) : '' }}</td>
                            <td style="text-align:right;">{{ $row['out'] ? $qty($row['out']) : '' }}</td>
                            <td style="text-align:right; font-weight:700;">{{ $qty($row['balance']) }}</td>
                            <td style="text-align:right;">{{ $row['unit_cost'] === null ? '' : '$'.number_format($row['unit_cost'], 2) }}</td>
                            <td style="text-align:right;">{{ $row['amount'] === null ? '' : '$'.number_format($row['amount'], 2).' '.$row['currency'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="color:#6b7280;">Sin movimientos en el periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($legacy->isNotEmpty())
        <div class="card" style="margin-top:12px;">
            <h3 style="margin:0 0 6px;">Historial en SISAD</h3>
            <p style="margin:0 0 10px; color:#6b7280;">Últimos {{ $legacy->count() }} movimientos capturados en SISAD (solo consulta).</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;">
                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Folio</th><th style="text-align:right;">Cantidad</th><th>Proveedor / solicitante</th><th>Destino</th></tr></thead>
                    <tbody>
                        @foreach($legacy as $movement)
                            <tr>
                                <td>{{ $movement->moved_on->format('d/m/Y') }}</td>
                                <td>{{ \App\Models\LegacyWarehouseMovement::TYPES[$movement->type] }}</td>
                                <td>{{ $movement->folio }}</td>
                                <td style="text-align:right;">{{ $qty($movement->quantity) }}</td>
                                <td>{{ $movement->counterpart }}</td>
                                <td>{{ $movement->destination }}{{ $movement->equipment ? ' · '.$movement->equipment : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
