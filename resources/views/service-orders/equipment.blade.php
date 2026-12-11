@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $vehicle->identifier }} · {{ $vehicle->unit_name ?: 'Equipo' }}</h2>
            <p>{{ collect([$vehicle->family, $vehicle->area, $vehicle->make_model, $vehicle->serial_number ? 'Serie '.$vehicle->serial_number : null])->filter()->implode(' · ') }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('maintenance.index') }}"><i class="bi bi-arrow-left"></i> Mantenimiento</a>
            @if($canWorkOrders)
                <a class="btn btn-secondary" href="{{ route('repairs.create', ['vehicle_id' => $vehicle->id]) }}"><i class="bi bi-clipboard2-pulse"></i> Nueva orden de trabajo</a>
            @endif
            @if($canEdit)
                <a class="btn btn-primary" href="{{ route('service-orders.create', ['vehicle_id' => $vehicle->id]) }}"><i class="bi bi-plus-lg"></i> Nuevo servicio externo</a>
            @endif
        </div>
    </div>
    <div class="stat-grid">
        <div class="stat-tile"><small>Servicios externos</small><strong>{{ number_format($totals->sum('lines_count')) }}</strong></div>
        @foreach($totals as $total)
            <div class="stat-tile"><small>Costo en {{ \App\Models\ServiceOrder::CURRENCIES[$total->currency] ?? $total->currency }}</small><strong>${{ number_format((float) $total->amount, 2) }}</strong></div>
        @endforeach
        <div class="stat-tile"><small>Estado</small><strong>{{ $vehicle->active ? 'Activo' : 'Baja' }} · {{ $vehicle->availability === 'available' ? 'Disponible' : 'No disponible' }}</strong></div>
    </div>
</div>

@php($unit = $vehicle->meter_type === 'km' ? 'km' : 'h')
@if($components->isNotEmpty())
<div class="card">
    <h3 class="section-title"><i class="bi bi-gear-wide-connected"></i> Componentes mayores y llantas montados</h3>
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Componente</th><th>Marca / modelo</th><th style="text-align:right;">Horas</th><th style="text-align:right;">Vida útil</th></tr></thead>
        <tbody>
            @foreach($components as $c)
                @php($life = $c->lifeStatus($c->hours))
                <tr><td><a href="{{ route('components.show', $c) }}">{{ $c->label() }}</a></td><td>{{ $c->make_model ?: '—' }}</td>
                    <td style="text-align:right;">{{ number_format($c->hours, 1) }}</td>
                    <td style="text-align:right;">@if($life)<span class="pill {{ ['vida_cumplida' => 'pill-danger', 'proxima' => 'pill-warn', 'ok' => 'pill-ok'][$life] }}">{{ number_format($c->hours / $c->expected_life_hours * 100) }} %</span>@else — @endif</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
<div class="card">
    <div class="split-head">
        <h3 class="section-title"><i class="bi bi-speedometer2"></i> Preventivo</h3>
        @if($preventive)
            <span class="pill {{ ['vencido' => 'pill-danger', 'proximo' => 'pill-warn', 'al_dia' => 'pill-ok', 'sin_lectura' => 'pill-info'][$preventive['status']] }}">
                {{ \App\Services\PreventiveSchedule::STATUSES[$preventive['status']] }}: toca {{ $preventive['plan']->name }} a las {{ number_format($preventive['next']) }} {{ $unit }}{{ $preventive['remaining'] !== null ? ' (faltan '.number_format($preventive['remaining'], 1).')' : '' }}
            </span>
        @endif
    </div>
    @if($plans->isEmpty())
        <p class="text-soft">No hay gamas activas para la familia «{{ $vehicle->family ?: 'sin familia' }}». <a href="{{ route('maintenance-plans.index') }}">Ver gamas</a></p>
    @else
        <p class="text-soft" style="margin-top:0;">Gamas:
            @foreach($plans as $plan)<a href="{{ route('preventive.sheet', [$vehicle, $plan]) }}" target="_blank">{{ $plan->name }}</a>{{ $loop->last ? '' : ' · ' }}@endforeach
        </p>
    @endif
    @if($canPreventive)
        <div class="pf-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px; margin-bottom:12px;">
            <form method="POST" action="{{ route('preventive.reading.store', $vehicle) }}" class="panel-soft">
                @csrf
                <strong>Registrar lectura</strong>
                <div class="form-grid" style="margin-top:8px;">
                    <div><label>Fecha</label><input type="date" name="read_on" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required></div>
                    <div><label>Lectura ({{ $unit }})</label><input type="number" name="reading" min="0" step="0.1" required></div>
                </div>
                @error('reading')<div class="text-danger">{{ $message }}</div>@enderror
                <button class="btn btn-sm btn-primary" type="submit" style="margin-top:8px;"><i class="bi bi-save"></i> Guardar lectura</button>
            </form>
            <form method="POST" action="{{ route('preventive.service.store', $vehicle) }}" class="panel-soft">
                @csrf
                <strong>Registrar servicio preventivo hecho</strong>
                <div class="form-grid" style="margin-top:8px;">
                    <div>
                        <label>Gama</label>
                        <select name="maintenance_plan_id">
                            <option value="">Sin gama</option>
                            @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($preventive && $preventive['plan']->id === $plan->id)>{{ $plan->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label>Fecha</label><input type="date" name="done_on" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required></div>
                    <div><label>Lectura ({{ $unit }})</label><input type="number" name="reading" min="0" step="0.1" value="{{ $preventive['reading'] ?? '' }}" required></div>
                    <div><label>Notas</label><input name="notes" maxlength="500"></div>
                </div>
                <button class="btn btn-sm btn-primary" type="submit" style="margin-top:8px;"><i class="bi bi-check2"></i> Registrar servicio</button>
            </form>
        </div>
    @endif
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px;">
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%;">
                <thead><tr><th>Servicio</th><th>Fecha</th><th style="text-align:right;">Lectura</th>@if($canPreventive)<th></th>@endif</tr></thead>
                <tbody>
                    @forelse($services as $service)
                        <tr>
                            <td>{{ $service->plan?->name ?? 'Servicio' }}@if($service->notes)<div class="text-soft" style="font-size:12px;">{{ $service->notes }}</div>@endif</td>
                            <td>{{ $service->done_on->format('d/m/Y') }}</td>
                            <td style="text-align:right;">{{ number_format($service->reading, 1) }}</td>
                            @if($canPreventive)
                                <td><form method="POST" action="{{ route('preventive.service.destroy', [$vehicle, $service]) }}" onsubmit="return confirm('¿Eliminar este servicio?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" title="Eliminar" aria-label="Eliminar servicio"><i class="bi bi-x-lg"></i></button></form></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">Sin servicios preventivos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%;">
                <thead><tr><th>Lectura</th><th>Fecha</th><th>Capturó</th>@if($canPreventive)<th></th>@endif</tr></thead>
                <tbody>
                    @forelse($readings as $reading)
                        <tr>
                            <td>{{ number_format($reading->reading, 1) }} {{ $unit }}@if($reading->notes)<div class="text-soft" style="font-size:12px;">{{ $reading->notes }}</div>@endif</td>
                            <td>{{ $reading->read_on->format('d/m/Y') }}</td>
                            <td>{{ $reading->user?->name ?? '—' }}</td>
                            @if($canPreventive)
                                <td><form method="POST" action="{{ route('preventive.reading.destroy', [$vehicle, $reading]) }}" onsubmit="return confirm('¿Eliminar esta lectura?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" title="Eliminar" aria-label="Eliminar lectura"><i class="bi bi-x-lg"></i></button></form></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">Sin lecturas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="split-head">
        <h3 class="section-title"><i class="bi bi-clipboard2-pulse"></i> Órdenes de trabajo internas</h3>
        @if($workOrderCount > $workOrders->count())<a href="{{ route('repairs.index', ['vehicle_id' => $vehicle->id]) }}">Ver las {{ $workOrderCount }}</a>@endif
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>Folio</th><th>Inicio</th><th>Tipo</th><th>Trabajo</th><th>Estado</th><th style="text-align:right;">Costo</th></tr></thead>
            <tbody>
                @forelse($workOrders as $wo)
                    <tr>
                        <td><a href="{{ route('repairs.show', $wo) }}">{{ $wo->folio ?? '#'.$wo->id }}</a></td>
                        <td style="white-space:nowrap;">{{ $wo->started_at?->format('d/m/Y') }}</td>
                        <td>{{ \App\Models\Repair::TYPES[$wo->type] ?? $wo->type }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($wo->reported_issue ?: $wo->activities->pluck('description')->implode('; ') ?: $wo->notes, 120) ?: '—' }}</td>
                        <td><span class="pill {{ $wo->statusPill() }}">{{ \App\Models\Repair::STATUSES[$wo->status] ?? $wo->status }}</span></td>
                        <td style="text-align:right; white-space:nowrap;">${{ number_format($wo->totalCost(), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin órdenes de trabajo en el sistema nuevo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($fluidTotals->isNotEmpty())
<div class="card">
    <div class="split-head">
        <h3 class="section-title"><i class="bi bi-fuel-pump"></i> Combustible y lubricantes</h3>
        <a href="{{ route('fluids.index', ['vehicle_id' => $vehicle->id, 'desde' => '2000-01-01']) }}">Ver todos los despachos</a>
    </div>
    <div class="stat-grid" style="margin-bottom:12px;">
        @foreach($fluidTotals as $t)<div class="stat-tile"><small>{{ $t->product }} (total)</small><strong>{{ number_format((float) $t->liters, 1) }} L</strong></div>@endforeach
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Producto</th><th style="text-align:right;">Litros</th><th style="text-align:right;">Lectura</th><th>Despachó</th></tr></thead>
            <tbody>
                @foreach($fluids as $d)
                    <tr><td>{{ $d->dispensed_on->format('d/m/Y') }}</td><td>{{ $d->product }}</td><td style="text-align:right;">{{ number_format($d->quantity, 2) }}</td>
                        <td style="text-align:right;">{{ $d->meter_reading !== null ? number_format($d->meter_reading, 1) : '—' }}</td><td>{{ $d->responsible ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Historial de servicios externos</h3>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Orden</th><th>Proveedor</th><th>Sistema</th><th>Trabajo</th><th style="text-align:right;">Costo</th></tr></thead>
            <tbody>
                @forelse($activities as $activity)
                    <tr>
                        <td style="white-space:nowrap;">{{ $activity->serviceOrder->created_on->format('d/m/Y') }}</td>
                        <td><a href="{{ route('service-orders.show', $activity->serviceOrder) }}">{{ $activity->serviceOrder->folio }}</a></td>
                        <td>{{ $activity->serviceOrder->supplier_name }}</td>
                        <td>{{ $activity->system ?: '—' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($activity->description, 160) }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ (float) $activity->cost > 0 ? '$'.number_format((float) $activity->cost, 2).' '.$activity->serviceOrder->currency : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Este equipo no tiene servicios externos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $activities->links() }}</div>
</div>

@if($legacyLogs->total())
<div class="card" id="sisad">
    <h3 class="section-title"><i class="bi bi-archive"></i> Historial de mantenimiento en SISAD <span class="text-soft" style="font-weight:400; font-size:.88rem;">({{ number_format($legacyLogs->total()) }} registros, solo consulta)</span></h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Lectura</th><th>Actividades</th><th>Mecánicos</th><th style="text-align:right;">Costo</th></tr></thead>
            <tbody>
                @foreach($legacyLogs as $log)
                    <tr>
                        <td style="white-space:nowrap;">{{ $log->done_on?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ ucfirst((string) $log->type) ?: '—' }}{{ $log->work_order ? ' · '.$log->work_order : '' }}</td>
                        <td>{{ $log->meter_reading ? number_format($log->meter_reading, 1) : '—' }}</td>
                        <td>
                            @forelse($log->activities ?? [] as $a)
                                <div>{{ $a['sistema'] ? $a['sistema'].': ' : '' }}{{ $a['descripcion'] }}</div>
                            @empty
                                <span class="text-soft">{{ $log->notes ?: '—' }}</span>
                            @endforelse
                        </td>
                        <td>{{ $log->mechanics ?: '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ $log->cost ? '$'.number_format((float) $log->cost, 2) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $legacyLogs->fragment('sisad')->links() }}</div>
</div>
@endif
@endsection
