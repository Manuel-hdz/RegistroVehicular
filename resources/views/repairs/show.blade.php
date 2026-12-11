@extends('layouts.app')

@section('content')
@php($R = \App\Models\Repair::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>Orden {{ $repair->folio ?? '#'.$repair->id }}
                <span class="pill {{ $repair->statusPill() }}" style="vertical-align:middle;">{{ $R::STATUSES[$repair->status] ?? $repair->status }}</span></h2>
            <p>{{ $R::TYPES[$repair->type] ?? $repair->type }} ·
                <a href="{{ route('service-orders.equipment', $repair->vehicle) }}">{{ $repair->vehicle->identifier }}{{ $repair->vehicle->unit_name ? ' · '.$repair->vehicle->unit_name : '' }}</a>
                @if($repair->plan) · {{ $repair->plan->name }}@endif</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('repairs.index') }}"><i class="bi bi-arrow-left"></i> Órdenes</a>
            <a class="btn btn-secondary" href="{{ route('repairs.print', $repair) }}" target="_blank"><i class="bi bi-printer"></i> Imprimir</a>
            @if($canEdit)
                <a class="btn btn-primary" href="{{ route('repairs.edit', $repair) }}"><i class="bi bi-pencil-square"></i> Editar</a>
            @endif
        </div>
    </div>
    <dl class="info-list">
        <div><dt>Inicio</dt><dd>{{ $repair->started_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
        <div><dt>Turno</dt><dd class="{{ $repair->shift ? '' : 'empty' }}">{{ $R::SHIFTS[$repair->shift] ?? ($repair->shift ?: 'Sin capturar') }}</dd></div>
        <div><dt>Horómetro / odómetro</dt><dd class="{{ $repair->meter_reading !== null ? '' : 'empty' }}">{{ $repair->meter_reading !== null ? number_format($repair->meter_reading, 1) : 'Sin capturar' }}</dd></div>
        <div><dt>Reportó</dt><dd class="{{ $repair->reported_by ? '' : 'empty' }}">{{ $repair->reported_by ?: 'Sin capturar' }}</dd></div>
        <div><dt>Cierre</dt><dd class="{{ $repair->finished_at ? '' : 'empty' }}">{{ $repair->finished_at?->format('d/m/Y H:i') ?? 'Pendiente' }}</dd></div>
        <div><dt>Duración</dt><dd>{{ (float) $repair->duration_hours }} h</dd></div>
        @if($repair->reported_issue)<div class="wide"><dt>Falla reportada</dt><dd>{{ $repair->reported_issue }}</dd></div>@endif
        @if($repair->type === 'correctivo')
            <div class="wide"><dt>Clasificación de la falla</dt><dd>@if($repair->problem){{ $repair->problem->name }} · causa: {{ $repair->cause?->name ?? '—' }} · solución: {{ $repair->remedy?->name ?? '—' }}@else<span class="pill pill-warn">Sin clasificar</span>@endif</dd></div>
        @endif
        @if($repair->component || ($canEdit && $vehicleComponents->isNotEmpty()))
            <div class="wide"><dt>Componente mayor</dt><dd>
                @if($canEdit && $vehicleComponents->isNotEmpty())
                    <form method="POST" action="{{ route('repairs.component', $repair) }}" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                        @csrf @method('PATCH')
                        <select name="component_id" style="max-width:320px;"><option value="">Ninguno (todo el equipo)</option>
                            @foreach($vehicleComponents->push($repair->component)->filter()->unique('id') as $comp)<option value="{{ $comp->id }}" @selected($repair->component_id === $comp->id)>{{ $comp->label() }}</option>@endforeach</select>
                        <button class="btn btn-secondary btn-sm" type="submit">Guardar</button>
                        @if($repair->component)<a href="{{ route('components.show', $repair->component) }}">Ver componente</a>@endif
                    </form>
                @else
                    <a href="{{ route('components.show', $repair->component) }}">{{ $repair->component->label() }}</a>
                @endif
            </dd></div>
        @endif
        @if($repair->notes)<div class="wide"><dt>Observaciones</dt><dd>{{ $repair->notes }}</dd></div>@endif
        <div><dt>Registró</dt><dd>{{ $repair->user?->name ?? '—' }}</dd></div>
    </dl>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-wrench"></i> Actividades</h3>
    <div class="table-responsive">
        <table class="table table-sm" style="width:100%;">
            <thead><tr><th>Sistema</th><th>Aplicación</th><th>Trabajo</th></tr></thead>
            <tbody>
                @forelse($repair->activities as $a)
                    <tr><td>{{ $a->system ?? '—' }}</td><td>{{ $a->application ?? '—' }}</td><td>{{ $a->description }}</td></tr>
                @empty
                    <tr><td colspan="3" class="empty-row">Sin actividades registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-cash-coin"></i> Costos</h3>
    <div class="grid grid-2">
        <div class="table-responsive">
            <table class="table table-sm" style="width:100%;">
                <thead><tr><th>Mecánico</th><th style="text-align:right;">Horas</th><th style="text-align:right;">Costo</th></tr></thead>
                <tbody>
                    @forelse($repair->mechanics as $m)
                        <tr><td>{{ $m->personnel?->full_name ?? $m->name }}</td><td style="text-align:right;">{{ (float) $m->pivot->hours }}</td>
                            <td style="text-align:right;">${{ number_format((float) ($m->pivot->hourly_cost ?? $m->hourlyCost()) * (float) $m->pivot->hours, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty-row">Sin mecánicos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-responsive">
            @if($repair->exits->isNotEmpty())
            <table class="table table-sm" style="width:100%;">
                <thead><tr><th>Salida de almacén</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Costo real</th></tr></thead>
                <tbody>
                    @foreach($repair->exits as $exit)
                        <tr><td>@if(auth()->user()->canAccessSection('almacen'))<a href="{{ route('warehouse.exits.voucher', $exit->exit_folio) }}">{{ $exit->exit_folio }}</a>@else{{ $exit->exit_folio }}@endif · {{ $exit->part?->name }}</td>
                            <td style="text-align:right;">{{ (float) $exit->quantity }} {{ $exit->part?->unit }}</td>
                            <td style="text-align:right; white-space:nowrap;">{{ $exit->total_cost !== null ? '$'.number_format((float) $exit->total_cost, 2).($exit->currency !== 'MXN' ? ' '.$exit->currency.' (no se suma)' : '') : 'Varias monedas (no se suma)' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @if($repair->parts->isNotEmpty())<p class="form-hint">Las refacciones capturadas en la orden se muestran abajo como referencia; el costo usa las salidas de almacén.</p>@endif
            @endif
            @if($repair->parts->isNotEmpty() || $repair->exits->isEmpty())
            <table class="table table-sm" style="width:100%;">
                <thead><tr><th>Refacción{{ $repair->exits->isEmpty() ? ' (costo de catálogo)' : '' }}</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Costo</th></tr></thead>
                <tbody>
                    @forelse($repair->parts as $p)
                        <tr><td>{{ $p->name }}</td><td style="text-align:right;">{{ $p->pivot->quantity }}</td><td style="text-align:right;">${{ number_format($p->unit_cost * $p->pivot->quantity, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty-row">Sin refacciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @endif
        </div>
    </div>
    <div class="stat-grid" style="margin-top:12px;">
        <div class="stat-tile"><small>Mano de obra</small><strong>${{ number_format($repair->laborCost(), 2) }}</strong></div>
        <div class="stat-tile"><small>Refacciones{{ $repair->exits->isNotEmpty() ? ' (almacén, costo real)' : ' (estimado)' }}</small><strong>${{ number_format($repair->partsCost(), 2) }}</strong></div>
        <div class="stat-tile"><small>Total</small><strong>${{ number_format($repair->totalCost(), 2) }}</strong></div>
    </div>
</div>

@if($repair->statusChanges->isNotEmpty() || ($canEdit && $repair->isOpen()))
    <div class="card">
        <h3 class="section-title"><i class="bi bi-hourglass-split"></i> Estado de la orden
            @if($repair->statusChanges->contains('status', $R::WAITING))<span class="pill pill-danger" style="margin-left:8px;">{{ number_format($repair->waitingHours(), 1) }} h esperando refacción</span>@endif</h3>
        @if($canEdit && $repair->isOpen())
            <form method="POST" action="{{ route('repairs.status', $repair) }}" class="filter-bar" style="margin:0 0 12px;">
                @csrf @method('PATCH')
                @if($repair->status === $R::WAITING)
                    <input type="hidden" name="status" value="abierta">
                    <div class="filter-wide"><label for="status_notes">Nota (opcional)</label><input id="status_notes" name="notes" maxlength="300" placeholder="Llegó la refacción por vale…"></div>
                    <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-play-circle"></i> Llegó la refacción: continuar</button></div>
                @else
                    <input type="hidden" name="status" value="{{ $R::WAITING }}">
                    <div class="filter-wide"><label for="status_notes">Qué refacción falta *</label><input id="status_notes" name="notes" maxlength="300" required value="{{ old('notes') }}" placeholder="Bomba de agua, requisición REQ…"></div>
                    <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-pause-circle"></i> Esperando refacción</button></div>
                @endif
            </form>
        @endif
        @if($repair->statusChanges->isNotEmpty())
            <table class="table table-sm" style="width:100%;">
                <thead><tr><th>Fecha</th><th>Estado</th><th>Nota</th><th>Usuario</th></tr></thead>
                <tbody>
                    @foreach($repair->statusChanges as $change)
                        <tr><td style="white-space:nowrap;">{{ $change->changed_at->format('d/m/Y H:i') }}</td><td>{{ $R::STATUSES[$change->status] ?? $change->status }}</td>
                            <td>{{ $change->notes ?: '—' }}</td><td>{{ $change->user?->name ?? '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endif

@if($canEdit && $repair->isOpen())
    <div class="card">
        <h3 class="section-title"><i class="bi bi-check2-circle"></i> Cerrar orden</h3>
        <form method="POST" action="{{ route('repairs.close', $repair) }}" class="filter-bar" style="margin:0;">
            @csrf @method('PATCH')
            <div><label for="finished_at">Terminó</label><input type="datetime-local" id="finished_at" name="finished_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></div>
            <div><label for="duration_hours">Tiempo del equipo parado (horas)</label>
                <input type="number" step="0.25" min="0" id="duration_hours" name="duration_hours" required
                       value="{{ $repair->started_at ? round(max(0, $repair->started_at->diffInMinutes(now())) / 60 * 4) / 4 : 0 }}"></div>
            @if($repair->type === 'correctivo')@include('repairs.partials.failure-fields')@endif
            <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Cerrar orden</button></div>
        </form>
        @if($repair->type === 'preventivo' && $repair->plan)
            <p class="form-hint" style="margin-top:8px;">
                {{ $repair->meter_reading !== null ? 'Se registrará el servicio '.$repair->plan->name.' en el tablero de preventivo con la lectura '.number_format($repair->meter_reading, 1).'.' : 'Captura la lectura de horómetro u odómetro (Editar) para que el servicio cuente en el tablero de preventivo.' }}
            </p>
        @endif
    </div>
@endif

@if($canEdit && ! $repair->isOpen() && $repair->type === 'correctivo')
    <div class="card">
        <h3 class="section-title"><i class="bi bi-tags"></i> {{ $repair->problem ? 'Corregir clasificación de la falla' : 'Clasificar la falla' }}</h3>
        <form method="POST" action="{{ route('repairs.classify', $repair) }}" class="filter-bar" style="margin:0;">
            @csrf @method('PATCH')
            @include('repairs.partials.failure-fields')
            <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button></div>
        </form>
    </div>
@endif
@endsection
