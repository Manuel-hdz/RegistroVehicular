@extends('layouts.app')

@section('content')
@php($qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
@php($money = fn ($n) => '$'.number_format((float) $n, 2))
@php($canSeeOrders = auth()->user()->canPerform('compras', 'ver'))
<div class="card">
    <h2 style="margin:0 0 6px;">Entradas por periodo</h2>
    <p style="margin:0; color:#6b7280;">Lo recibido en el almacén con proveedor, pedido, documento y costo. Por omisión no incluye el saldo inicial de SISAD ni los traspasos entre almacenes.</p>

    <form method="GET" action="{{ route('warehouse.entry-report') }}" class="grid grid-3" style="margin-top:14px;">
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
        <div>
            <label>Tipo de entrada</label>
            <select name="tipo">
                <option value="">Todas (sin saldo inicial ni traspasos)</option>
                @foreach($types as $value)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Agrupar por</label>
            <select name="agrupar">
                @foreach(\App\Http\Controllers\WarehouseEntryReportController::GROUPS as $value => $label)
                    <option value="{{ $value }}" @selected($group === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Material, proveedor, pedido o documento"></div>
        <div style="display:flex; gap:8px; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Consultar</button>
            <button class="btn btn-outline-primary" type="submit" name="exportar" value="1"><i class="bi bi-download"></i> CSV</button>
        </div>
    </form>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
        @forelse($totals as $total)
            <div class="badge text-bg-light" style="font-size:.95rem; padding:10px 14px;">{{ $money($total->amount) }} {{ $total->currency }} · {{ $total->line_count }} partidas</div>
        @empty
            <span style="color:#6b7280;">Sin entradas en el periodo.</span>
        @endforelse
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        @if($group === 'detalle')
            <table class="table table-striped align-middle" style="width:100%;">
                <thead>
                    <tr>
                        <th>Fecha</th><th>Folio</th><th>Tipo</th><th>Proveedor / pedido</th><th>Documento</th><th>Material</th>
                        <th style="text-align:right;">Cantidad</th><th style="text-align:right;">Costo unit.</th><th style="text-align:right;">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($row->entry_date)->format('d/m/Y') }}</td>
                            <td><a href="{{ route('warehouse.entries.print', $row->entry_id) }}" target="_blank" title="Imprimir entrada">{{ $row->entry_key }}</a></td>
                            <td>{{ $row->entry_type }}</td>
                            <td>
                                {{ $row->supplier }}
                                @if($row->order_id)<div class="warehouse-history-meta">@if($canSeeOrders)<a href="{{ route('purchase-orders.show', $row->order_id) }}">{{ $row->order_folio }}</a>@else{{ $row->order_folio }}@endif</div>@endif
                            </td>
                            <td>{{ $row->invoice_number }}</td>
                            <td><a href="{{ route('warehouse.material-card', $row->part_id) }}">{{ $row->clave }}</a> {{ $row->name }}</td>
                            <td style="text-align:right;">{{ $qty($row->quantity) }} {{ $row->unit }}</td>
                            <td style="text-align:right;">{{ $row->unit_cost === null ? '—' : $money($row->unit_cost) }}</td>
                            <td style="text-align:right; font-weight:700;">{{ $money($row->amount) }} {{ $row->currency }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="color:#6b7280;">Sin entradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $rows->links() }}
        @else
            <table class="table table-striped align-middle" style="width:100%;">
                <thead>
                    <tr>
                        <th>{{ \App\Http\Controllers\WarehouseEntryReportController::GROUPS[$group] }}</th>
                        <th style="text-align:right;">Entradas</th><th style="text-align:right;">Partidas</th>
                        @if($group === 'material')<th style="text-align:right;">Cantidad</th>@endif
                        <th style="text-align:right;">Importe</th><th>Moneda</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>@if($row->clave)<strong>{{ $row->clave }}</strong> @endif{{ $row->grupo }}</td>
                            <td style="text-align:right;">{{ $row->entry_count }}</td>
                            <td style="text-align:right;">{{ $row->line_count }}</td>
                            @if($group === 'material')<td style="text-align:right;">{{ $qty($row->quantity) }}</td>@endif
                            <td style="text-align:right; font-weight:700;">{{ $money($row->amount) }}</td>
                            <td>{{ $row->currency }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="color:#6b7280;">Sin entradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
