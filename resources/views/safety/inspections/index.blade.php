@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Recorridos de seguridad</h2>
            <p>{{ $openTotal }} {{ $openTotal === 1 ? 'anomalía abierta' : 'anomalías abiertas' }} en total.</p>
        </div>
        @if($canEdit)<div class="page-actions"><a class="btn btn-primary" href="{{ route('safety.inspections.create') }}"><i class="bi bi-plus-lg"></i> Nuevo recorrido</a></div>@endif
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="q">Buscar</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Folio, responsable, área o anomalía"></div>
        <label class="check-inline"><input type="checkbox" name="abiertas" value="1" @checked(request()->boolean('abiertas'))> Solo con anomalías abiertas</label>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q', 'abiertas']))<a class="btn btn-link" href="{{ route('safety.inspections.index') }}">Limpiar</a>@endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Responsable</th><th style="text-align:right;">Anomalías</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($inspections as $i)
                    <tr>
                        <td><a href="{{ route('safety.inspections.show', $i) }}">{{ $i->folio }}</a></td>
                        <td>{{ $i->inspected_on->format('d/m/Y') }}</td>
                        <td>{{ $i->responsible }}</td>
                        <td style="text-align:right;">{{ $i->findings_count }}</td>
                        <td><span class="pill {{ $i->open_count ? 'pill-warn' : 'pill-ok' }}">{{ $i->open_count ? $i->open_count.' abiertas' : 'Atendido' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">Sin recorridos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $inspections->links() }}</div>
</div>
@endsection
