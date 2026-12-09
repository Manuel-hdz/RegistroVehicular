@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Historial de SISAD</h2>
    <p style="margin:0; color:#6b7280;">Entradas y salidas que se capturaron en SISAD antes del cambio a este sistema. Solo consulta: no afectan existencias.</p>

    <form method="GET" action="{{ route('warehouse.legacy-history') }}" class="grid grid-3" style="margin-top:14px;">
        <div style="grid-column: span 2;">
            <label>Buscar</label>
            <input name="search" value="{{ $filters['search'] }}" placeholder="Clave o nombre de material, folio, proveedor, solicitante, equipo, factura o vale">
        </div>
        <div>
            <label>Tipo</label>
            <select name="type">
                <option value="">Entradas y salidas</option>
                @foreach(\App\Models\LegacyWarehouseMovement::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}s</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Desde</label>
            <input type="date" name="from" value="{{ $filters['from'] }}">
        </div>
        <div>
            <label>Hasta</label>
            <input type="date" name="to" value="{{ $filters['to'] }}">
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Buscar</button>
        </div>
    </form>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Folio</th>
                    <th>Material</th>
                    <th style="text-align:right;">Cantidad</th>
                    <th style="text-align:right;">Costo total</th>
                    <th>Proveedor / Solicitante</th>
                    <th>Destino</th>
                    <th>Factura / Vale</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $movement)
                    <tr>
                        <td>{{ $movement->moved_on->format('d/m/Y') }}</td>
                        <td>
                            <span class="badge {{ $movement->type === 'entrada' ? 'text-bg-success' : 'text-bg-warning' }}">{{ \App\Models\LegacyWarehouseMovement::TYPES[$movement->type] }}</span>
                        </td>
                        <td>{{ $movement->folio }}</td>
                        <td><strong>{{ $movement->material_code }}</strong> {{ $movement->material_name }}</td>
                        <td style="text-align:right;">{{ rtrim(rtrim(number_format((float) $movement->quantity, 4), '0'), '.') }} {{ $movement->unit }}</td>
                        <td style="text-align:right;">${{ number_format((float) $movement->total_cost, 2) }} {{ $movement->currency }}</td>
                        <td>{{ $movement->counterpart }}</td>
                        <td>{{ $movement->destination }}{{ $movement->department ? ' · '.$movement->department : '' }}{{ $movement->equipment ? ' · '.$movement->equipment : '' }}</td>
                        <td>{{ $movement->document }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="color:#6b7280;">No hay movimientos con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $movements->links() }}
</div>
@endsection
