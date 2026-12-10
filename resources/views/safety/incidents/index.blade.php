@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Accidentes e incidentes</h2>
            <p>Informes con sus acciones preventivas y correctivas.</p>
        </div>
        @if($canEdit)<div class="page-actions"><a class="btn btn-primary" href="{{ route('safety.incidents.create') }}"><i class="bi bi-plus-lg"></i> Nuevo informe</a></div>@endif
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="q">Buscar</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Folio, persona, área o descripción"></div>
        <div>
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo"><option value="">Todos</option>@foreach(\App\Models\SafetyIncident::TYPES as $key => $label)<option value="{{ $key }}" @selected(request('tipo') === $key)>{{ $label }}</option>@endforeach</select>
        </div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q', 'tipo']))<a class="btn btn-link" href="{{ route('safety.incidents.index') }}">Limpiar</a>@endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Tipo</th><th>Área</th><th>Persona involucrada</th><th>Acciones</th></tr></thead>
            <tbody>
                @forelse($incidents as $i)
                    <tr>
                        <td><a href="{{ route('safety.incidents.show', $i) }}">{{ $i->folio }}</a></td>
                        <td style="white-space:nowrap;">{{ $i->occurred_at->format('d/m/Y H:i') }}</td>
                        <td><span class="pill {{ $i->type === 'accidente' ? 'pill-danger' : 'pill-info' }}">{{ \App\Models\SafetyIncident::TYPES[$i->type] ?? $i->type }}</span></td>
                        <td>{{ $i->area ?? '—' }}</td>
                        <td>{{ $i->injured_name ?? '—' }}</td>
                        <td>@if($i->actions_count)<span class="pill {{ $i->pending_count ? 'pill-warn' : 'pill-ok' }}">{{ $i->pending_count ? $i->pending_count.' pendientes' : 'Cumplidas' }}</span>@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin informes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $incidents->links() }}</div>
</div>
@endsection
