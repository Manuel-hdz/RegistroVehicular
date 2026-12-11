@extends('layouts.app')

@section('content')
@php($statuses = \App\Services\PreventiveSchedule::STATUSES)
@php($pills = ['vencido' => 'pill-danger', 'proximo' => 'pill-warn', 'al_dia' => 'pill-ok', 'sin_lectura' => 'pill-info'])
@php($unit = fn ($vehicle) => $vehicle->meter_type === 'km' ? 'km' : 'h')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Mantenimiento preventivo</h2>
            <p>Qué equipos ya les toca servicio según su última lectura de horómetro u odómetro y sus gamas.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('maintenance-plans.index') }}"><i class="bi bi-list-ol"></i> Gamas</a>
            @php($pendingOrders = $rows->whereIn('status', ['vencido', 'proximo'])->reject(fn ($row) => $openOrders->has($row['vehicle']->id)))
            @if($canWorkOrders && $pendingOrders->isNotEmpty())
                <form method="POST" action="{{ route('preventive.work-orders.store') }}" onsubmit="return confirm('¿Generar {{ $pendingOrders->count() }} orden(es) de trabajo preventivas con las tareas de su gama?');">@csrf
                    @foreach($pendingOrders as $row)<input type="hidden" name="vehicle_ids[]" value="{{ $row['vehicle']->id }}">@endforeach
                    <button class="btn btn-primary" type="submit"><i class="bi bi-clipboard2-plus"></i> Generar órdenes de vencidos y próximos ({{ $pendingOrders->count() }})</button>
                </form>
            @endif
        </div>
    </div>
    @foreach(collect(\App\Services\PreventiveSchedule::HOUR_ALERTS)->sort() as $hours)
        @if($alerts->has($hours))
            <div class="alert {{ $hours <= 20 ? 'alert-danger' : 'alert-warning' }}" style="margin-bottom:10px;">
                <i class="bi bi-alarm"></i> <strong>{{ $alerts[$hours]->count() }} equipo(s) a {{ $hours }} h o menos de su servicio:</strong>
                {{ $alerts[$hours]->map(fn ($row) => $row['vehicle']->identifier.' ('.number_format($row['remaining'], 1).' h, '.$row['plan']->name.')')->implode(', ') }}
            </div>
        @endif
    @endforeach
    <div class="stat-grid" style="margin-bottom:14px;">
        @foreach($statuses as $key => $label)
            <a class="stat-tile" href="{{ route('preventive.index', array_filter(['area' => $area, 'buscar' => $search, 'estado' => $status === $key ? null : $key])) }}" style="text-decoration:none; color:inherit; {{ $status === $key ? 'outline:2px solid currentColor;' : '' }}">
                <small>{{ $label }}</small><strong><span class="pill {{ $pills[$key] }}">{{ $counts[$key] ?? 0 }}</span></strong>
            </a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('preventive.index') }}" class="filter-bar">
        <div>
            <label>Área</label>
            <select name="area">
                <option value="">Todas</option>
                @foreach(['CONCRETO' => 'Concreto', 'MINA' => 'Mina'] as $key => $label)<option value="{{ $key }}" @selected($area === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label>Estado</label>
            <select name="estado">
                <option value="">Todos</option>
                @foreach($statuses as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="filter-wide"><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Equipo, nombre o familia"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Consultar</button></div>
    </form>

    @if($canEdit)<form method="POST" action="{{ route('preventive.readings.store') }}">@csrf @endif
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead>
                <tr>
                    <th>Equipo</th><th>Familia</th><th style="text-align:right;">Última lectura</th><th>Último servicio</th>
                    <th style="text-align:right;">Toca a las</th><th>Gama</th><th style="text-align:right;">Faltan</th><th>Estado</th>
                    @if($canEdit)<th style="width:130px;">Nueva lectura</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php($v = $row['vehicle'])
                    <tr>
                        <td><a href="{{ route('service-orders.equipment', $v) }}"><strong>{{ $v->identifier }}</strong></a><div class="text-soft" style="font-size:12px;">{{ $v->unit_name }}</div></td>
                        <td>{{ $v->family }}<div class="text-soft" style="font-size:12px;">{{ $v->area }}</div></td>
                        <td style="text-align:right; white-space:nowrap;">
                            @if($row['reading'] !== null){{ number_format($row['reading'], 1) }} {{ $unit($v) }}<div class="text-soft" style="font-size:12px;">{{ \Illuminate\Support\Carbon::parse($row['read_on'])->format('d/m/Y') }}</div>@else — @endif
                        </td>
                        <td>
                            @if($row['last'])
                                {{ $row['last']->plan?->name ?? 'Servicio' }}<div class="text-soft" style="font-size:12px;">{{ number_format($row['last']->reading, 1) }} {{ $unit($v) }} · {{ $row['last']->done_on->format('d/m/Y') }}</div>
                            @else
                                <span class="text-soft">Sin registrar</span>
                            @endif
                        </td>
                        <td style="text-align:right;">{{ number_format($row['next']) }} {{ $unit($v) }}</td>
                        <td><a href="{{ route('preventive.sheet', [$v, $row['plan'], 'a' => $row['next']]) }}" target="_blank" title="Hoja de trabajo">{{ $row['plan']->name }}</a></td>
                        <td style="text-align:right; white-space:nowrap;">{{ $row['remaining'] === null ? '—' : number_format($row['remaining'], 1).' '.$unit($v) }}
                            @if($row['alert'])<div><span class="pill {{ $row['alert'] <= 20 ? 'pill-danger' : 'pill-warn' }}" style="font-size:11px;">≤ {{ $row['alert'] }} h</span></div>@endif</td>
                        <td><span class="pill {{ $pills[$row['status']] }}">{{ $statuses[$row['status']] }}</span>
                            @if($openOrders->has($v->id))
                                <div style="font-size:12px;"><a href="{{ route('repairs.show', $openOrders[$v->id]->id) }}"><i class="bi bi-clipboard2-pulse"></i> {{ $openOrders[$v->id]->folio }}</a></div>
                            @elseif($canWorkOrders && in_array($row['status'], ['vencido', 'proximo'], true))
                                <div><button class="btn btn-link btn-sm" style="padding:0; font-size:12px;" type="submit" form="genOrder{{ $v->id }}">Generar orden</button></div>
                            @endif
                        </td>
                        @if($canEdit)
                            <td><input type="number" name="readings[{{ $v->id }}]" value="{{ old('readings.'.$v->id) }}" min="0" step="0.1" aria-label="Nueva lectura de {{ $v->identifier }}"></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canEdit ? 9 : 8 }}" class="empty-row">No hay equipos con gama para ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($canEdit)
        @error('readings')<div class="text-danger" style="margin-top:8px;">{{ $message }}</div>@enderror
        @foreach($errors->getMessages() as $key => $messages)
            @if(str_starts_with($key, 'readings.'))<div class="text-danger">{{ $messages[0] }}</div>@endif
        @endforeach
        @if($rows->isNotEmpty())
            <div class="filter-bar" style="margin:12px 0 0;">
                <div><label>Fecha de las lecturas</label><input type="date" name="read_on" value="{{ old('read_on', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></div>
                <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar lecturas</button></div>
            </div>
        @endif
        </form>
    @endif
    {{-- Formularios fuera de la tabla: la tabla ya vive dentro del formulario de lecturas. --}}
    @if($canWorkOrders)
        @foreach($rows as $row)
            @if(! $openOrders->has($row['vehicle']->id) && in_array($row['status'], ['vencido', 'proximo'], true))
                <form id="genOrder{{ $row['vehicle']->id }}" method="POST" action="{{ route('preventive.work-orders.store') }}" hidden>@csrf<input type="hidden" name="vehicle_ids[]" value="{{ $row['vehicle']->id }}"></form>
            @endif
        @endforeach
        @error('work_orders')<div class="text-danger" style="margin-top:8px;">{{ $message }}</div>@enderror
    @endif
    @if($withoutPlan > 0)
        <p class="text-soft" style="font-size:13px; margin:10px 0 0;">{{ $withoutPlan }} equipo(s) activos no tienen gama para su familia y no aparecen aquí.</p>
    @endif
</div>
@endsection
