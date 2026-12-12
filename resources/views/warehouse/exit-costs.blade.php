@extends('layouts.app')

@section('content')
@php($money = fn ($n) => '$'.number_format((float) $n, 2))
<div class="card">
    <h2 style="margin:0 0 6px;">Costo de salidas</h2>
    <p style="margin:0; color:#6b7280;">Importe de las salidas (costo PEPS) en el periodo, agrupado como elijas.</p>

    <form method="GET" action="{{ route('warehouse.exit-costs') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Almacén</label>
            <select name="cost_center_id">
                @foreach($costCenters as $costCenter)
                    <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Desde</label>
            <input type="date" name="desde" value="{{ $from->format('Y-m-d') }}">
        </div>
        <div>
            <label>Hasta</label>
            <input type="date" name="hasta" value="{{ $to->format('Y-m-d') }}">
        </div>
        <div>
            <label>Agrupar por</label>
            <select name="agrupar">
                @foreach(\App\Http\Controllers\WarehouseValuationController::GROUPS as $value => $label)
                    <option value="{{ $value }}" @selected($group === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex; align-items:flex-end;">
            <label style="display:flex; gap:6px; align-items:center; margin:0;">
                <input type="checkbox" name="traspasos" value="1" @checked($withTransfers) style="width:auto;"> Incluir traspasos a otros almacenes
            </label>
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Consultar</button>
        </div>
    </form>

    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:14px;">
        @foreach($totals as $currency => $amount)
            <div class="card" style="margin:0; padding:12px 16px;">
                <small style="color:#6b7280; font-weight:700;">Total en {{ $currency }}</small>
                <div style="font-size:1.4rem; font-weight:800;">{{ $money($amount) }}</div>
            </div>
        @endforeach
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>{{ \App\Http\Controllers\WarehouseValuationController::GROUPS[$group] }}</th>
                    <th style="text-align:right;">Partidas</th>
                    <th style="text-align:right;">Devuelto</th>
                    <th style="text-align:right;">Importe neto</th>
                    <th>Moneda</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row->clave ? $row->clave.' · ' : '' }}{{ $row->grupo ?: 'Sin dato' }}</td>
                        <td style="text-align:right;">{{ number_format($row->line_count) }}</td>
                        <td style="text-align:right; color:#6b7280;">{{ $row->returned > 0 ? $money($row->returned) : '—' }}</td>
                        <td style="text-align:right; font-weight:700;">{{ $money($row->amount) }}</td>
                        <td>{{ $row->currency }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:#6b7280;">Sin salidas en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
