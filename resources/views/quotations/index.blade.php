@extends('layouts.app')

@section('content')
@php($money = fn ($value) => '$'.number_format($value, 2))
@php($old = fn ($field, $default = null) => old($field, $editing?->$field ?? $default))
<div class="card" style="margin-bottom:16px;">
    <div class="page-head">
        <div>
            <h2>Cotizaciones · requisición {{ $requisition->folio }}</h2>
            <p>{{ ucwords((string) $requisition->department) }} · {{ $requisition->requester_name }} · {{ $requisition->status_label }}. Precios en pesos y sin IVA; en verde, el más bajo vigente.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('requisitions.pending') }}" style="width:auto;"><i class="bi bi-arrow-left"></i> Pendientes</a>
    </div>
    @if($quotations->isEmpty())
        <p class="empty-row">Sin cotizaciones. {{ $canEdit ? 'Captura la primera abajo.' : '' }}</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th style="min-width:200px;">Material</th><th style="text-align:right;">Último pagado</th>
                        @foreach($quotations as $q)
                            <th style="text-align:right; min-width:150px;">{{ $q->supplier->business_name }}
                                @if($q->supplier->latestEvaluation)<br><small>Evaluación {{ $q->supplier->latestEvaluation->total_points }}/{{ \App\Models\SupplierEvaluation::MAX_POINTS }}</small>@endif
                                @if($q->isExpired())<br><span class="pill pill-danger">Vencida</span>@endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td>{{ $item->material_name }}<br><small class="text-muted">{{ (float) $item->quantity }} {{ $item->unit }}</small></td>
                            <td style="text-align:right;">@if($last = $lastPrices[$item->id] ?? null){{ $money($last->unit_cost) }} {{ $last->currency ?: 'MXN' }}<br><small class="text-muted">{{ \Illuminate\Support\Carbon::parse($last->entry_date)->format('d/m/Y') }}</small>@else — @endif</td>
                            @foreach($quotations as $q)
                                @php($price = $q->priceInPesos($item->id))
                                @php($isBest = $price !== null && ! $q->isExpired() && abs($price - $best[$item->id]) < 0.00005)
                                <td style="text-align:right; {{ $isBest ? 'background:#e3f5ea; font-weight:700;' : '' }}">{{ $price === null ? 'No cotizó' : $money($price) }}@if($isBest)<br><small>Más bajo</small>@endif</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th colspan="2">Total de lo cotizado</th>
                        @foreach($quotations as $q)
                            @php($isBest = $bestTotal !== null && ! $q->isExpired() && $q->items->count() >= $items->count() && abs($totals[$q->id] - $bestTotal) < 0.005)
                            <td style="text-align:right; {{ $isBest ? 'background:#e3f5ea;' : '' }}"><strong>{{ $money($totals[$q->id]) }}</strong><br><small>{{ $items->filter(fn ($i) => $q->priceInPesos($i->id) !== null)->count() }} de {{ $items->count() }} materiales</small></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th colspan="2">Condiciones</th>
                        @foreach($quotations as $q)
                            <td style="text-align:right;"><small>
                                {{ $q->quoted_on->format('d/m/Y') }}{{ $q->valid_until ? ', vigente al '.$q->valid_until->format('d/m/Y') : '' }}
                                @if($q->delivery_days !== null)<br>Entrega: {{ $q->delivery_days }} días @endif
                                @if($q->payment_terms)<br>{{ $q->payment_terms }}@endif
                                @if($q->currency !== 'MXN')<br>{{ $q->currency }} a {{ $q->exchange_rate }}@endif
                                @if($q->notes)<br>{{ $q->notes }}@endif
                                @if($q->file_path)<br><a href="{{ route('quotations.file', $q) }}" target="_blank">Ver archivo</a>@endif
                            </small></td>
                        @endforeach
                    </tr>
                    <tr>
                        <td colspan="2"></td>
                        @foreach($quotations as $q)
                            @php($cheapest = $q->isExpired() ? collect() : $items->filter(fn ($i) => ($p = $q->priceInPesos($i->id)) !== null && abs($p - $best[$i->id]) < 0.00005)->pluck('id'))
                            <td style="text-align:right;">
                                @foreach($orders[$q->id] ?? [] as $order)<div><a href="{{ route('purchase-orders.show', $order) }}">Pedido {{ $order->folio }}</a></div>@endforeach
                                @if($canEdit)
                                    <a class="btn btn-sm btn-primary" href="{{ route('purchase-orders.create', ['requisicion' => $requisition->id, 'cotizacion' => $q->id]) }}">Pedir todo</a>
                                    @if($cheapest->isNotEmpty() && $cheapest->count() < $q->items->count())<a class="btn btn-sm btn-secondary" style="margin-top:4px;" href="{{ route('purchase-orders.create', ['requisicion' => $requisition->id, 'cotizacion' => $q->id, 'materiales' => $cheapest->implode(',')]) }}">Solo lo más bajo ({{ $cheapest->count() }})</a>@endif
                                    <div style="margin-top:6px;"><a href="{{ route('quotations.index', [$requisition, 'editar' => $q->id]) }}#cotizacion">Editar</a></div>
                                    @if(empty($orders[$q->id]))
                                        <form method="POST" action="{{ route('quotations.destroy', $q) }}" onsubmit="return confirm('¿Eliminar esta cotización?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit">Eliminar</button></form>
                                    @endif
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

@if($canEdit)
<div class="card" id="cotizacion">
    <h3 class="section-title"><i class="bi bi-tag"></i> {{ $editing ? 'Editar cotización' : 'Agregar cotización' }}</h3>
    <form method="POST" action="{{ route('quotations.store', $requisition) }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
            <div class="span-2">
                <label for="supplier_id">Proveedor *</label>
                @if($editing)
                    <input type="hidden" name="supplier_id" value="{{ $editing->supplier_id }}"><input value="{{ $editing->supplier->business_name }}" disabled>
                @else
                    <select id="supplier_id" name="supplier_id" class="searchable-select" data-placeholder="Buscar proveedor..." required>
                        <option value="">Elige un proveedor…</option>
                        @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected((int) old('supplier_id') === $s->id)>{{ $s->business_name }} — {{ $s->rfc }}</option>@endforeach
                    </select>
                    <small class="text-muted">Si el proveedor ya cotizó, se reemplaza su cotización.</small>
                @endif
            </div>
            <div><label for="quoted_on">Fecha *</label><input type="date" id="quoted_on" name="quoted_on" value="{{ old('quoted_on', ($editing?->quoted_on ?? now())->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
            <div><label for="valid_until">Vigente hasta</label><input type="date" id="valid_until" name="valid_until" value="{{ old('valid_until', $editing?->valid_until?->toDateString()) }}"></div>
            <div><label for="currency">Moneda *</label><select id="currency" name="currency">@foreach(\App\Models\PurchaseOrder::CURRENCIES as $key => $label)<option value="{{ $key }}" @selected($old('currency', 'MXN') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="exchange_rate">Tipo de cambio</label><input type="number" step="0.0001" min="0" id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', $editing && $editing->currency !== 'MXN' ? $editing->exchange_rate : '') }}" placeholder="Solo en dólares"></div>
            <div><label for="delivery_days">Días de entrega</label><input type="number" min="0" max="365" id="delivery_days" name="delivery_days" value="{{ $old('delivery_days') }}"></div>
            <div><label for="payment_terms">Condiciones de pago</label><input id="payment_terms" name="payment_terms" value="{{ $old('payment_terms') }}" maxlength="150" placeholder="Ej. Crédito 30 días"></div>
            <div><label for="file">PDF o foto</label><input type="file" id="file" name="file" accept=".pdf,image/*"></div>
            <div class="span-2"><label for="notes">Notas</label><input id="notes" name="notes" value="{{ $old('notes') }}" maxlength="500"></div>
        </div>
        <table class="table table-sm align-middle" style="width:100%; margin-top:12px;">
            <thead><tr><th>Material</th><th style="width:190px;">Precio unitario sin IVA</th></tr></thead>
            <tbody>
                @foreach($items as $item)
                    <tr><td>{{ $item->material_name }}<br><small class="text-muted">{{ (float) $item->quantity }} {{ $item->unit }}</small></td>
                        <td><input type="number" step="0.0001" min="0" name="prices[{{ $item->id }}]" value="{{ old('prices.'.$item->id, $editing?->items->firstWhere('requisition_item_id', $item->id)?->unit_price) }}" aria-label="Precio de {{ $item->material_name }}" placeholder="No cotizó"></td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="form-actions">@if($editing)<a class="btn btn-secondary" href="{{ route('quotations.index', $requisition) }}">Cancelar</a>@endif<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar cotización</button></div>
    </form>
</div>
@include('partials.searchable-select-scripts')
@endif
@endsection
