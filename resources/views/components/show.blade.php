@extends('layouts.app')

@section('content')
@php($C = \App\Models\Component::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $component->label() }} <span class="pill {{ ['montado' => 'pill-ok', 'almacen' => 'pill-info', 'reparacion' => 'pill-warn', 'baja' => 'pill-danger'][$component->status] ?? 'pill-info' }}" style="vertical-align:middle;">{{ $C::STATUSES[$component->status] ?? $component->status }}</span></h2>
            <p>{{ collect([$component->make_model, $component->vehicle ? 'montado en '.$component->vehicle->identifier : null])->filter()->implode(' · ') }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route($component->isTire() ? 'tires.index' : 'components.index') }}"><i class="bi bi-arrow-left"></i> {{ $component->isTire() ? 'Llantas' : 'Componentes' }}</a>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('components.edit', $component) }}"><i class="bi bi-pencil-square"></i> Editar</a>@endif
        </div>
    </div>
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="stat-grid">
        <div class="stat-tile"><small>Horas acumuladas</small><strong>{{ number_format($hours, 1) }}</strong><small>{{ number_format($component->initial_hours, 1) }} al darlo de alta</small></div>
        <div class="stat-tile"><small>Vida útil</small>
            @if($life)
                <strong><span class="pill {{ ['vida_cumplida' => 'pill-danger', 'proxima' => 'pill-warn', 'ok' => 'pill-ok'][$life] }}">{{ number_format($hours / $component->expected_life_hours * 100) }} %</span></strong>
                <small>{{ $life === 'vida_cumplida' ? 'Ya cumplió las '.number_format($component->expected_life_hours).' h' : 'Faltan '.number_format($component->expected_life_hours - $hours).' h de '.number_format($component->expected_life_hours) }}</small>
            @else
                <strong>—</strong><small>Sin capturar</small>
            @endif
        </div>
        @if($component->cost)
            <div class="stat-tile"><small>Costo de compra</small><strong>${{ number_format($component->cost, 2) }}</strong>
                <small>{{ $hours > 0 ? '$'.number_format($component->cost / $hours, 2).' por hora (o km)' : 'Sin horas todavía' }}</small></div>
        @endif
        <div class="stat-tile"><small>Órdenes de trabajo</small><strong>{{ $component->repairs->count() }}</strong><small>${{ number_format($component->repairs->sum(fn ($r) => $r->totalCost()), 2) }} en refacciones y mano de obra</small></div>
    </div>
    @if($component->notes)<p style="margin-top:10px;">{{ $component->notes }}</p>@endif
</div>

@if($canEdit && $component->status !== 'baja')
    <div class="card">
        @if($current)
            <h3 class="section-title"><i class="bi bi-box-arrow-up"></i> Desmontar de {{ $current->vehicle->identifier }}</h3>
            <form method="POST" action="{{ route('components.remove', $component) }}" class="filter-bar">
                @csrf
                <div><label for="removed_on">Fecha *</label><input id="removed_on" type="date" name="removed_on" required value="{{ old('removed_on', today()->toDateString()) }}"></div>
                <div><label for="remove_reading">Horómetro del equipo</label><input id="remove_reading" name="remove_reading" type="number" step="0.1" min="0" value="{{ old('remove_reading', $readings[$current->vehicle_id] ?? null) }}"></div>
                <div><label for="remove_reason">Motivo *</label><select id="remove_reason" name="remove_reason" required>@foreach($C::REMOVE_REASONS as $key => $label)<option value="{{ $key }}" @selected(old('remove_reason') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="status">Queda en *</label><select id="status" name="status" required>@foreach(['reparacion', 'almacen', 'baja'] as $key)<option value="{{ $key }}" @selected(old('status') === $key)>{{ $C::STATUSES[$key] }}</option>@endforeach</select></div>
                <div class="filter-wide"><label for="remove_notes">Notas</label><input id="remove_notes" name="notes" maxlength="500"></div>
                <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-box-arrow-up"></i> Desmontar</button></div>
            </form>
        @else
            <h3 class="section-title"><i class="bi bi-box-arrow-in-down"></i> Montar en un equipo</h3>
            <form method="POST" action="{{ route('components.install', $component) }}" class="filter-bar">
                @csrf
                @if($component->isTire())
                    <div><label for="position">Posición *</label><select id="position" name="position" required><option value="">Elige…</option>@foreach($C::TIRE_POSITIONS as $key => $label)<option value="{{ $key }}" @selected(old('position') === $key)>{{ $label }}</option>@endforeach</select></div>
                @endif
                <div class="filter-wide"><label for="vehicle_id">Equipo *</label><select id="vehicle_id" name="vehicle_id" required><option value="">Elige…</option>@foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((int) old('vehicle_id') === $v->id)>{{ $v->identifier }}{{ $v->unit_name ? ' · '.$v->unit_name : '' }}</option>@endforeach</select></div>
                <div><label for="installed_on">Fecha *</label><input id="installed_on" type="date" name="installed_on" required value="{{ old('installed_on', today()->toDateString()) }}"></div>
                <div><label for="install_reading">Horómetro del equipo</label><input id="install_reading" name="install_reading" type="number" step="0.1" min="0" value="{{ old('install_reading') }}"></div>
                <div class="filter-wide"><label for="install_notes">Notas</label><input id="install_notes" name="notes" maxlength="500"></div>
                <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-box-arrow-in-down"></i> Montar</button></div>
            </form>
            <p class="form-hint">Sin horómetro al montar, ese periodo no suma horas.</p>
        @endif
    </div>
@endif

<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Historial de montajes</h3>
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Equipo</th>@if($component->isTire())<th>Posición</th>@endif<th>Montado</th><th>Desmontado</th><th>Motivo</th><th style="text-align:right;">Horas</th><th>Notas</th></tr></thead>
        <tbody>
            @forelse($component->installs as $i)
                @php($end = $i->removed_on ? $i->remove_reading : ($readings[$i->vehicle_id] ?? null))
                <tr>
                    <td><a href="{{ route('service-orders.equipment', $i->vehicle) }}">{{ $i->vehicle->identifier }}</a></td>
                    @if($component->isTire())<td>{{ $C::TIRE_POSITIONS[$i->position] ?? '—' }}</td>@endif
                    <td>{{ $i->installed_on->format('d/m/Y') }}{{ $i->install_reading !== null ? ' · '.number_format($i->install_reading, 1) : '' }}</td>
                    <td>{{ $i->removed_on ? $i->removed_on->format('d/m/Y').($i->remove_reading !== null ? ' · '.number_format($i->remove_reading, 1) : '') : 'Montado' }}</td>
                    <td>{{ $C::REMOVE_REASONS[$i->remove_reason] ?? '—' }}</td>
                    <td style="text-align:right;">{{ $i->install_reading !== null && $end !== null ? number_format(max(0, $end - $i->install_reading), 1) : '—' }}</td>
                    <td>{{ $i->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-row">Todavía no se ha montado en ningún equipo.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-clipboard2-pulse"></i> Órdenes de trabajo del componente</h3>
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Folio</th><th>Equipo</th><th>Inicio</th><th>Estado</th><th>Falla</th><th style="text-align:right;">Costo</th></tr></thead>
        <tbody>
            @forelse($component->repairs as $r)
                <tr><td><a href="{{ route('repairs.show', $r) }}">{{ $r->folio }}</a></td><td>{{ $r->vehicle->identifier }}</td><td>{{ $r->started_at?->format('d/m/Y') }}</td>
                    <td><span class="pill {{ $r->statusPill() }}">{{ \App\Models\Repair::STATUSES[$r->status] ?? $r->status }}</span></td>
                    <td>{{ \Illuminate\Support\Str::limit($r->reported_issue, 70) ?: '—' }}</td><td style="text-align:right;">${{ number_format($r->totalCost(), 2) }}</td></tr>
            @empty
                <tr><td colspan="6" class="empty-row">Sin órdenes ligadas. En la orden de trabajo se elige el componente.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
