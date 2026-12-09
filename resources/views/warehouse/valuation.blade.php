@extends('layouts.app')

@section('content')
@php($money = fn ($n) => '$'.number_format((float) $n, 2))
@php($qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <h2 style="margin:0 0 6px;">Inventario valorizado</h2>
    <p style="margin:0; color:#6b7280;">Existencia y valor por material a la fecha, con costo PEPS (primeras entradas, primeras salidas). Pesos y dólares por separado.</p>

    <form method="GET" action="{{ route('warehouse.valuation') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Almacén</label>
            <select name="cost_center_id">
                @foreach($costCenters as $costCenter)
                    <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>A la fecha</label>
            <input type="date" name="fecha" value="{{ $date->format('Y-m-d') }}">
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
        @forelse($totals as $total)
            <div class="card" style="margin:0; padding:12px 16px;">
                <small style="color:#6b7280; font-weight:700;">Valor en {{ $total->currency }}</small>
                <div style="font-size:1.4rem; font-weight:800;">{{ $money($total->total_value) }}</div>
                <small style="color:#6b7280;">{{ number_format($total->materials) }} materiales</small>
            </div>
        @empty
            <p style="color:#6b7280; margin:0;">Sin existencias a esa fecha.</p>
        @endforelse
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Clave</th><th>Material</th><th style="text-align:right;">Existencia</th>
                    <th style="text-align:right;">Costo promedio</th><th style="text-align:right;">Valor</th><th>Moneda</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row->clave }}</td>
                        <td>{{ $row->name }}@if($row->category)<div class="warehouse-history-meta">{{ $row->category }}</div>@endif</td>
                        <td style="text-align:right;">{{ $qty($row->quantity) }} {{ $row->unit }}</td>
                        <td style="text-align:right;">{{ $money($row->total_value / max((float) $row->quantity, 0.0001)) }}</td>
                        <td style="text-align:right; font-weight:700;">{{ $money($row->total_value) }}</td>
                        <td>{{ $row->currency }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:#6b7280;">Sin existencias.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
