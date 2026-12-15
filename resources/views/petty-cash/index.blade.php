@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Caja chica</h2>
            <p style="margin:0; color:#6b7280;">Efectivo: ingresos a la caja y salidas con su destino.</p>
        </div>
        @if($hasFunds)<a class="btn btn-outline-secondary btn-sm" href="{{ route('petty-cash.funds') }}">Fondos anteriores</a>@endif
    </div>
    <div class="stat-grid" style="margin-top:12px;">
        <div class="stat-tile"><small>Efectivo en caja</small><strong style="color:{{ $balance < 0 ? '#b91c1c' : '#166534' }};">${{ number_format($balance, 2) }}</strong></div>
        <div class="stat-tile"><small>Ingresos del mes</small><strong>${{ number_format($monthIn, 2) }}</strong></div>
        <div class="stat-tile"><small>Salidas del mes</small><strong>${{ number_format($monthOut, 2) }}</strong></div>
    </div>
    @if($errors->any())<div class="alert alert-danger" style="margin-top:10px;">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
</div>

@if($canManage)
    <div class="card" style="margin-top:12px;">
        <h3 style="margin-top:0;">Ingreso de efectivo</h3>
        <form method="POST" action="{{ route('petty-cash.incomes.store') }}" class="grid grid-3">
            @csrf
            <div>
                <label for="income_date">Fecha</label>
                <input id="income_date" type="date" name="entry_date" value="{{ now()->toDateString() }}" required>
            </div>
            <div>
                <label for="origin">Origen</label>
                <input id="origin" name="origin" maxlength="120" placeholder="Ej. Retiro de banco, reposición" required>
            </div>
            <div>
                <label for="income_amount">Monto</label>
                <input id="income_amount" type="number" step="0.01" min="0.01" name="amount" required>
            </div>
            <div><button class="btn btn-primary" type="submit">Registrar ingreso</button></div>
        </form>
    </div>

    <div class="card" style="margin-top:12px;">
        <h3 style="margin-top:0;">Salida de efectivo</h3>
        <form method="POST" action="{{ route('petty-cash.expenses.store') }}" class="grid grid-3">
            @csrf
            <div>
                <label for="expense_date">Fecha</label>
                <input id="expense_date" type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="expense_amount">Monto</label>
                <input id="expense_amount" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required>
            </div>
            <div>
                <label for="delivered_to">Entregado a</label>
                <input id="delivered_to" name="delivered_to" value="{{ old('delivered_to') }}" maxlength="120" required>
            </div>
            <div style="grid-column: span 3;">
                <label for="description">Descripción</label>
                <input id="description" name="description" value="{{ old('description') }}" maxlength="255" required>
            </div>
            <div>
                <label for="purchase_order_id">Pedido</label>
                <select id="purchase_order_id" name="purchase_order_id">
                    <option value="">Sin pedido</option>
                    @foreach($orders as $order)<option value="{{ $order->id }}" @selected((string) old('purchase_order_id') === (string) $order->id)>{{ $order->folio }}{{ $order->supplier ? ' · '.$order->supplier->business_name : '' }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="invoice_number">No. de factura</label>
                <input id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" maxlength="60" placeholder="Vacío = sin factura">
            </div>
            <div>
                <label for="cost_center_id">Centro de costos</label>
                <select id="cost_center_id" name="cost_center_id" required>
                    <option value="">Selecciona…</option>
                    @foreach($costCenters as $center)<option value="{{ $center->id }}" @selected((string) old('cost_center_id') === (string) $center->id)>{{ $center->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="vehicle_id">Equipo</label>
                <select id="vehicle_id" name="vehicle_id">
                    <option value="">Sin equipo</option>
                    @foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>{{ $vehicle->identifier ?: $vehicle->plate }}{{ $vehicle->unit_name ? ' · '.$vehicle->unit_name : '' }}</option>@endforeach
                </select>
            </div>
            <div><button class="btn btn-primary" type="submit">Registrar salida</button></div>
        </form>
    </div>
@endif

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Fecha</th><th>Tipo</th><th>Origen / Descripción</th><th>Pedido</th><th>Factura</th>
                    <th>Centro de costos</th><th>Equipo</th><th>Entregado a</th><th style="text-align:right;">Monto</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>{{ $entry->entry_date?->format('d/m/Y') }}</td>
                        @if($entry->isIncome())
                            <td><span class="badge" style="background:#dcfce7; color:#166534;">Ingreso</span></td>
                            <td>{{ $entry->origin }}</td>
                            <td colspan="5"></td>
                            <td style="text-align:right; color:#166534;">+${{ number_format((float) $entry->amount, 2) }}</td>
                        @else
                            <td><span class="badge" style="background:#fee2e2; color:#991b1b;">Salida</span></td>
                            <td>{{ $entry->description }}</td>
                            <td>
                                @if($entry->purchaseOrder)<a href="{{ route('purchase-orders.show', $entry->purchaseOrder) }}">{{ $entry->purchaseOrder->folio }}</a>@else — @endif
                            </td>
                            <td>{!! $entry->invoice_number ? e($entry->invoice_number) : '<span style="color:#b45309;">Sin factura</span>' !!}</td>
                            <td>{{ $entry->costCenter?->name }}</td>
                            <td>{{ $entry->vehicle ? ($entry->vehicle->identifier ?: $entry->vehicle->plate) : '—' }}</td>
                            <td>{{ $entry->delivered_to }}</td>
                            <td style="text-align:right; color:#991b1b;">−${{ number_format((float) $entry->amount, 2) }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center; color:#6b7280;">Sin movimientos de caja chica.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $entries->links() }}
</div>
@endsection
