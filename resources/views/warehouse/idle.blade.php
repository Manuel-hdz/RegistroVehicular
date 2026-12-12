@extends('layouts.app')

@section('content')
@php($money = fn ($n) => '$'.number_format((float) $n, 2))
@php($qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <h2 style="margin:0 0 6px;">Material sin movimiento</h2>
    <p style="margin:0; color:#6b7280;">Material con existencia que no ha tenido salidas en el periodo, del más valioso al menos. Incluye el historial de SISAD. No cuentan como salida los ajustes de inventario físico ni los vales devueltos completos.</p>

    <form method="GET" action="{{ route('warehouse.idle') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Almacén</label>
            <select name="cost_center_id">
                @foreach($costCenters as $costCenter)
                    <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Sin salidas en</label>
            <select name="meses">
                @foreach(\App\Http\Controllers\WarehouseValuationController::IDLE_MONTHS as $value)
                    <option value="{{ $value }}" @selected($months === $value)>{{ $value }} meses o más</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Categoría</label>
            <select name="categoria">
                <option value="">Todas</option>
                @foreach($categories as $value)
                    <option value="{{ $value }}" @selected($category === $value)>{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Clave o nombre">
        </div>
        <div style="display:flex; gap:8px; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Consultar</button>
            <button class="btn btn-outline-primary" type="submit" name="exportar" value="1"><i class="bi bi-download"></i> CSV</button>
        </div>
    </form>

    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:14px;">
        @forelse($totals as $currency => $total)
            <div class="card" style="margin:0; padding:12px 16px;">
                <small style="color:#6b7280; font-weight:700;">Valor detenido en {{ $currency }}</small>
                <div style="font-size:1.4rem; font-weight:800;">{{ $money($total->value) }}</div>
                <small style="color:#6b7280;">{{ number_format($total->materials) }} materiales</small>
            </div>
        @empty
            <p style="color:#6b7280; margin:0;">No hay material sin movimiento en ese periodo.</p>
        @endforelse
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Clave</th><th>Material</th><th style="text-align:right;">Existencia</th>
                    <th style="text-align:right;">Valor</th><th>Moneda</th><th>Última salida</th><th>Última entrada</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row->clave }}</td>
                        <td>{{ $row->name }}@if($row->category)<div class="warehouse-history-meta">{{ $row->category }}</div>@endif</td>
                        <td style="text-align:right;">{{ $qty($row->quantity) }} {{ $row->unit }}</td>
                        <td style="text-align:right; font-weight:700;">{{ $money($row->total_value) }}</td>
                        <td>{{ $row->currency }}</td>
                        <td>{{ $row->last_exit ? \Illuminate\Support\Carbon::parse($row->last_exit)->format('d/m/Y') : 'Nunca' }}</td>
                        <td>{{ $row->last_entry ? \Illuminate\Support\Carbon::parse($row->last_entry)->format('d/m/Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:#6b7280;">Sin resultados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
