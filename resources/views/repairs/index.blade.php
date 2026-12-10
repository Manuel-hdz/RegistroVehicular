@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Órdenes de trabajo</h2>
            <p>Trabajos internos del taller: correctivos y preventivos con actividades, refacciones y horas de mecánico.
                @if($openCount)<strong>{{ $openCount }} abierta(s).</strong>@endif</p>
        </div>
        @if($canEdit)
            <a href="{{ route('repairs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva orden</a>
        @endif
    </div>
    <form method="GET" class="filter-bar">
        <div class="filter-wide">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Folio, falla o actividad">
        </div>
        <div>
            <label for="vehicle_id">Equipo</label>
            <select id="vehicle_id" name="vehicle_id">
                <option value="">Todos</option>
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected(request('vehicle_id') == $v->id)>{{ $v->identifier }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status">Estado</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                @foreach(\App\Models\Repair::STATUSES as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="type">Tipo</label>
            <select id="type" name="type">
                <option value="">Todos</option>
                @foreach(\App\Models\Repair::TYPES as $key => $label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q', 'vehicle_id', 'status', 'type']))<a class="btn btn-link" href="{{ route('repairs.index') }}">Limpiar</a>@endif
        </div>
    </form>
    <div class="table-responsive">
    <table class="table align-middle" style="width:100%">
        <thead><tr><th>Folio</th><th>Equipo</th><th>Tipo</th><th>Inicio</th><th>Trabajo</th><th>Estado</th><th style="text-align:right;">Costo</th>@if(auth()->user()?->canDeleteAnyRecord())<th></th>@endif</tr></thead>
        <tbody>
            @forelse($repairs as $r)
                <tr>
                    <td><a href="{{ route('repairs.show', $r) }}"><strong>{{ $r->folio ?? '#'.$r->id }}</strong></a></td>
                    <td>{{ $r->vehicle->identifier }}</td>
                    <td>{{ \App\Models\Repair::TYPES[$r->type] ?? $r->type }}</td>
                    <td style="white-space:nowrap;">{{ $r->started_at?->format('d/m/Y H:i') }}</td>
                    <td style="max-width:360px;">
                        {{ \Illuminate\Support\Str::limit($r->reported_issue ?: $r->activities->pluck('description')->implode('; ') ?: $r->notes, 110) ?: '—' }}
                    </td>
                    <td><span class="pill {{ $r->isOpen() ? 'pill-warn' : 'pill-ok' }}">{{ \App\Models\Repair::STATUSES[$r->status] ?? $r->status }}</span></td>
                    <td style="text-align:right; white-space:nowrap;">${{ number_format($r->totalCost(), 2) }}</td>
                    @if(auth()->user()?->canDeleteAnyRecord())<td>@include('partials.delete-record', ['deletableRecord' => $r])</td>@endif
                </tr>
            @empty
                <tr><td colspan="8" class="empty-row">Sin órdenes de trabajo con estos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $repairs->links() }}</div>
</div>
@endsection
