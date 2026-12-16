@extends('layouts.app')

@section('content')
@php($so = \App\Models\ServiceOrder::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>Orden {{ $order->folio }} <span class="pill {{ $order->completed ? 'pill-ok' : 'pill-warn' }}" style="vertical-align:middle;">{{ $order->completed ? 'Complementada' : 'Por complementar' }}</span></h2>
            <p>{{ $order->supplier_name }} · {{ $so::CLASSIFICATIONS[$order->classification] ?? $order->classification }} · {{ $so::DEPARTMENTS[$order->department] ?? $order->department }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('service-orders.index') }}"><i class="bi bi-arrow-left"></i> Órdenes</a>
            <a class="btn btn-outline-primary" href="{{ route('service-orders.print', $order) }}" target="_blank"><i class="bi bi-printer"></i> Imprimir</a>
            @if($canEdit)
                <a class="btn btn-primary" href="{{ route('service-orders.edit', $order) }}"><i class="bi bi-pencil-square"></i> Editar</a>
            @endif
        </div>
    </div>
    <dl class="info-list">
        <div><dt>Fecha</dt><dd>{{ $order->created_on->format('d/m/Y') }}</dd></div>
        <div><dt>Envío al proveedor</dt><dd class="{{ $order->sent_on ? '' : 'empty' }}">{{ $order->sent_on?->format('d/m/Y') ?? 'Sin capturar' }}</dd></div>
        <div><dt>Recepción</dt><dd class="{{ $order->received_on ? '' : 'empty' }}">{{ $order->received_on?->format('d/m/Y') ?? 'Pendiente' }}</dd></div>
        <div><dt>Solicitó</dt><dd class="{{ $order->requested_by ? '' : 'empty' }}">{{ $order->requested_by ?: 'Sin capturar' }}</dd></div>
        <div><dt>Autorizó</dt><dd class="{{ $order->authorized_by ? '' : 'empty' }}">{{ $order->authorized_by ?: 'Sin capturar' }}</dd></div>
        <div><dt>Factura</dt><dd class="{{ $order->invoice ? '' : 'empty' }}">{{ $order->invoice ?: 'Sin capturar' }}</dd></div>
        <div><dt>Costo total</dt><dd>${{ number_format((float) $order->total_cost, 2) }} {{ $order->currency }}</dd></div>
        <div><dt>Registró</dt><dd>{{ $order->legacy_source === 'sisad' ? 'SISAD' : ($order->user?->name ?? '—') }}</dd></div>
        @if($order->notes)<div class="wide"><dt>Notas</dt><dd>{{ $order->notes }}</dd></div>@endif
    </dl>
</div>

<div class="card">
    @if($canComplete)<form method="POST" action="{{ route('service-orders.complete', $order) }}">@csrf @method('PATCH')@endif
    <h3 class="section-title"><i class="bi bi-wrench"></i> Trabajos</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>#</th><th>Equipo</th><th>Sistema</th><th>Trabajo</th><th style="text-align:right; width:150px;">Costo</th><th style="text-align:center;">Realizado</th></tr></thead>
            <tbody>
                @foreach($order->activities as $activity)
                    <tr>
                        <td>{{ $activity->line }}</td>
                        <td>
                            @if($activity->vehicle)
                                @if(auth()->user()->canAccessSection('mantenimiento'))<a href="{{ route('service-orders.equipment', $activity->vehicle) }}">{{ $activity->vehicle->identifier }}</a>@else{{ $activity->vehicle->identifier }}@endif
                                <div class="text-soft" style="font-size:12px;">{{ $activity->vehicle->unit_name }}</div>
                            @else
                                {{ $activity->equipment_code ?: '—' }}
                            @endif
                        </td>
                        <td>{{ $activity->system ?: '—' }}@if($activity->application)<div class="text-soft" style="font-size:12px;">{{ $activity->application }}</div>@endif</td>
                        <td style="white-space:pre-line;">{{ $activity->description }}</td>
                        <td style="text-align:right;">
                            @if($canComplete)
                                <input type="number" name="costs[{{ $activity->id }}]" value="{{ (float) $activity->cost ?: '' }}" min="0" step="0.01" aria-label="Costo de la actividad {{ $activity->line }}" style="text-align:right;">
                            @else
                                ${{ number_format((float) $activity->cost, 2) }}
                            @endif
                        </td>
                        <td style="text-align:center;">
                            @if($canComplete)
                                <input type="checkbox" name="done[{{ $activity->id }}]" value="1" @checked($activity->done) aria-label="Actividad {{ $activity->line }} realizada">
                            @else
                                {{ $activity->done ? 'Sí' : 'No' }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($canComplete)
        <div class="filter-bar" style="margin:12px 0 0;">
            <div><label>Fecha de recepción *</label><input type="date" name="received_on" value="{{ old('received_on', ($order->received_on ?? now())->format('Y-m-d')) }}" required></div>
            <div><label>Factura</label><input name="invoice" value="{{ old('invoice', $order->invoice) }}" maxlength="60"></div>
            <div>
                <label>Moneda</label>
                <select name="currency">@foreach($so::CURRENCIES as $key => $label)<option value="{{ $key }}" @selected(old('currency', $order->currency) === $key)>{{ $label }}</option>@endforeach</select>
            </div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check2-all"></i> {{ $order->completed ? 'Guardar costos' : 'Complementar' }}</button></div>
        </div>
        <p class="text-soft" style="font-size:13px; margin:8px 0 0;">El costo total de la orden es la suma de los trabajos.</p>
        </form>
    @endif

    @if($order->materials->isNotEmpty())
        <h3 class="section-title" style="margin-top:18px;"><i class="bi bi-box-seam"></i> Materiales</h3>
        <ul style="margin:0;">@foreach($order->materials as $material)<li>{{ rtrim(rtrim(number_format((float) $material->quantity, 2), '0'), '.') }} × {{ $material->description }}</li>@endforeach</ul>
    @endif
</div>

@if($canEdit)
    <div class="card">
        <details class="danger-zone">
            <summary>Eliminar orden</summary>
            <form method="POST" action="{{ route('service-orders.destroy', $order) }}" onsubmit="return confirm('¿Eliminar la orden {{ $order->folio }}?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Eliminar</button>
            </form>
        </details>
    </div>
@endif
@endsection
