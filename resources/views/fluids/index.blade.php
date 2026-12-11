@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Combustible y lubricantes</h2>
            <p>Litros despachados a cada equipo: diésel, gasolina, aceites y anticongelante.</p>
        </div>
    </div>

    @if($canEdit)
        <form method="POST" action="{{ route('fluids.store') }}" class="panel-soft" style="margin-bottom:16px;">
            @csrf
            <h3 class="section-title"><i class="bi bi-fuel-pump"></i> Registrar despacho</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));">
                <div style="grid-column:span 2;">
                    <label for="vehicleSelect">Equipo *</label>
                    <select name="vehicle_id" id="vehicleSelect" class="searchable-select" data-placeholder="Buscar equipo..." required>
                        <option value="">Seleccione…</option>
                        @foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((string) old('vehicle_id') === (string) $v->id)>{{ $v->identifier }}{{ $v->unit_name ? ' · '.$v->unit_name : '' }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="product">Producto *</label>
                    <input id="product" name="product" list="productList" value="{{ old('product', 'DIESEL') }}" maxlength="60" required>
                </div>
                <div><label for="quantity">Litros *</label><input type="number" step="0.01" min="0.01" id="quantity" name="quantity" value="{{ old('quantity') }}" required></div>
                <div><label for="meter_reading">Horómetro / odómetro</label><input type="number" step="0.1" min="0" id="meter_reading" name="meter_reading" value="{{ old('meter_reading') }}">
                    <small class="form-hint">Obligatorio en diésel y gasolina para equipos con medidor.</small></div>
                <div><label for="dispensed_on">Fecha *</label><input type="date" id="dispensed_on" name="dispensed_on" value="{{ old('dispensed_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div>
                    <label for="shift">Turno</label>
                    <select name="shift" id="shift">
                        <option value="">—</option>
                        @foreach(\App\Models\Repair::SHIFTS as $key => $label)<option value="{{ $key }}" @selected(old('shift') === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div><label for="unit_cost">Costo por litro</label><input type="number" step="0.01" min="0" id="unit_cost" name="unit_cost" value="{{ old('unit_cost') }}"></div>
                <div><label for="voucher">Vale</label><input id="voucher" name="voucher" value="{{ old('voucher') }}" maxlength="30"></div>
                <div style="grid-column:span 2;"><label for="responsible">Despachó</label><input id="responsible" name="responsible" value="{{ old('responsible') }}" maxlength="120"></div>
                <div style="grid-column:span 2;"><label for="notes">Notas</label><input id="notes" name="notes" value="" maxlength="300"></div>
            </div>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;">
                <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Registrar</button>
            </div>
            <datalist id="productList">@foreach($products as $p)<option value="{{ $p }}">@endforeach</datalist>
        </form>
    @endif

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div>
            <label for="fvehicle">Equipo</label>
            <select id="fvehicle" name="vehicle_id">
                <option value="">Todos</option>
                @foreach($vehicles as $v)<option value="{{ $v->id }}" @selected(request('vehicle_id') == $v->id)>{{ $v->identifier }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="fproduct">Producto</label>
            <select id="fproduct" name="producto">
                <option value="">Todos</option>
                @foreach($products as $p)<option value="{{ $p }}" @selected(request('producto') === $p)>{{ $p }}</option>@endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['desde', 'hasta', 'vehicle_id', 'producto']))<a class="btn btn-link" href="{{ route('fluids.index') }}">Limpiar</a>@endif
        </div>
    </form>

    <div class="stat-grid" style="margin-bottom:16px;">
        @forelse($totals as $t)
            <div class="stat-tile"><small>{{ $t->product }} · {{ $t->loads }} despachos</small><strong>{{ number_format((float) $t->liters, 1) }} L</strong>
                @if((float) $t->amount > 0)<small style="text-transform:none; letter-spacing:0;">${{ number_format((float) $t->amount, 2) }}</small>@endif</div>
        @empty
            <div class="stat-tile"><small>Periodo</small><strong>Sin despachos</strong></div>
        @endforelse
    </div>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Fecha</th><th>Equipo</th><th>Producto</th><th style="text-align:right;">Litros</th><th style="text-align:right;">Lectura</th><th style="text-align:right;">Costo</th><th>Vale</th><th>Despachó</th><th></th></tr></thead>
            <tbody>
                @forelse($dispenses as $d)
                    <tr>
                        <td style="white-space:nowrap;">{{ $d->dispensed_on->format('d/m/Y') }}</td>
                        <td>@if($d->vehicle)<a href="{{ route('service-orders.equipment', $d->vehicle) }}">{{ $d->vehicle->identifier }}</a>@else{{ $d->equipment_code ?? '—' }}@endif</td>
                        <td>{{ $d->product }}</td>
                        <td style="text-align:right;">{{ number_format($d->quantity, 2) }}</td>
                        <td style="text-align:right;">{{ $d->meter_reading !== null ? number_format($d->meter_reading, 1) : '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ $d->cost() !== null ? '$'.number_format($d->cost(), 2) : '—' }}</td>
                        <td>{{ $d->voucher ?? '—' }}</td>
                        <td>{{ $d->responsible ?? ($d->legacy_id ? 'SISAD' : $d->user?->name) }}</td>
                        <td class="table-actions">
                            @if($canEdit && ! $d->legacy_id)
                                <form method="POST" action="{{ route('fluids.destroy', $d) }}" onsubmit="return confirm('¿Eliminar este despacho?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Eliminar" aria-label="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Sin despachos en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $dispenses->links() }}</div>
</div>
@endsection

@include('partials.searchable-select-scripts')
