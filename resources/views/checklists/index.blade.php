@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Checklist diario</h2>
            <p>Revisiones de los operadores desde el QR del equipo. Una falla en un punto crítico deja el equipo no disponible.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('checklists.items') }}"><i class="bi bi-list-ol"></i> Puntos del checklist</a>
        </div>
    </div>
    <form method="GET" class="filter-bar">
        <div><label for="fecha">Día</label><input id="fecha" type="date" name="fecha" value="{{ $day->toDateString() }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Consultar</button></div>
    </form>
    <div class="stat-grid" style="margin:12px 0;">
        <div class="stat-tile"><small>Checklists</small><strong>{{ $checklists->count() }}</strong></div>
        <div class="stat-tile"><small>Con fallas</small><strong><span class="pill {{ $checklists->where('failures', '>', 0)->count() ? 'pill-warn' : 'pill-ok' }}">{{ $checklists->where('failures', '>', 0)->count() }}</span></strong></div>
        <div class="stat-tile"><small>Falla crítica</small><strong><span class="pill {{ $checklists->where('critical_failure', true)->count() ? 'pill-danger' : 'pill-ok' }}">{{ $checklists->where('critical_failure', true)->count() }}</span></strong></div>
        <div class="stat-tile"><small>Equipos sin checklist</small><strong>{{ $missing->count() }}</strong></div>
    </div>
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Hora</th><th>Equipo</th><th>Operador</th><th>Lectura</th><th>Resultado</th><th>Orden</th></tr></thead>
        <tbody>
            @forelse($checklists as $c)
                <tr>
                    <td><a href="{{ route('checklists.show', $c) }}">{{ $c->checked_at->format('H:i') }}</a>@if($c->photo_path) <i class="bi bi-camera" title="Con foto"></i>@endif</td>
                    <td>{{ $c->vehicle->identifier }}{{ $c->vehicle->unit_name ? ' · '.$c->vehicle->unit_name : '' }}</td>
                    <td>{{ $c->operator_name }}</td>
                    <td>{{ $c->meter_reading !== null ? number_format((float) $c->meter_reading, 1) : '—' }}</td>
                    <td><span class="pill {{ $c->critical_failure ? 'pill-danger' : ($c->failures ? 'pill-warn' : 'pill-ok') }}">{{ $c->critical_failure ? 'Falla crítica' : ($c->failures ? $c->failures.' falla(s)' : 'Todo bien') }}</span></td>
                    <td>@if($c->repair)<a href="{{ route('repairs.show', $c->repair) }}">{{ $c->repair->folio }}</a>@else — @endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">No hay checklists ese día.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($missing->isNotEmpty())
        <h3 class="section-title" style="margin-top:14px;"><i class="bi bi-hourglass"></i> Equipos con horómetro u odómetro sin checklist ese día</h3>
        <p class="text-soft">{{ $missing->map(fn ($v) => $v->identifier)->implode(', ') }}</p>
    @endif
</div>
@endsection
