@extends('layouts.app')

@section('content')
@php($model = \App\Models\WorkPermit::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>Permisos de trabajo</h2>
            <p>@if($expired)<a href="{{ route('safety.permits.index', ['estado' => 'vencido']) }}">{{ $expired }} {{ $expired === 1 ? 'vencido sin cerrar' : 'vencidos sin cerrar' }}</a>@else Ninguno vencido sin cerrar.@endif</p>
        </div>
        @if($canEdit)<div class="page-actions"><a class="btn btn-primary" href="{{ route('safety.permits.create') }}"><i class="bi bi-plus-lg"></i> Nuevo permiso</a></div>@endif
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="q">Buscar</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Folio, lugar, trabajo o supervisor"></div>
        <div><label for="tipo">Tipo</label><select id="tipo" name="tipo"><option value="">Todos</option>@foreach($model::TYPES as $key => $label)<option value="{{ $key }}" @selected(request('tipo') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="estado">Estado</label><select id="estado" name="estado"><option value="">Todos</option>@foreach(['vigente' => 'Vigente', 'vencido' => 'Vencido sin cerrar'] + $model::STATUSES as $key => $label)<option value="{{ $key }}" @selected(request('estado') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Trabajo</th><th>Lugar</th><th>Horario</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($permits as $permit)
                    <tr>
                        <td><a href="{{ route('safety.permits.show', $permit) }}">{{ $permit->folio }}</a></td>
                        <td>{{ $permit->typeLabels() }}<br><small class="text-muted">{{ Str::limit($permit->description, 90) }}</small></td>
                        <td>{{ $permit->place }}<br><small class="text-muted">{{ $permit->contractor ?? $permit->supervisor }}</small></td>
                        <td>{{ $permit->starts_at->format('d/m/Y H:i') }}<br><small class="text-muted">a {{ $permit->ends_at->format('d/m/Y H:i') }}</small></td>
                        <td>@include('safety.permits.status')</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">Sin permisos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $permits->links() }}</div>
</div>
@endsection
