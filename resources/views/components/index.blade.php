@extends('layouts.app')

@section('content')
@php($lifePills = ['vida_cumplida' => 'pill-danger', 'proxima' => 'pill-warn', 'ok' => 'pill-ok'])
<div class="card">
    <div class="page-head">
        <div>
            <h2>Componentes mayores</h2>
            <p>Motores, transmisiones y demás con número de serie. Sus horas se suman del horómetro de cada equipo donde han estado montados.</p>
        </div>
        @if($canEdit)
            <div class="page-actions"><a class="btn btn-primary" href="{{ route('components.create') }}"><i class="bi bi-plus-lg"></i> Nuevo componente</a></div>
        @endif
    </div>
    @if($alerts->isNotEmpty())
        <div class="alert alert-warning" style="margin-bottom:12px;">
            <i class="bi bi-alarm"></i> <strong>{{ $alerts->count() }} componente(s) al {{ (int) (\App\Models\Component::WARN_SHARE * 100) }} % o más de su vida útil:</strong>
            {{ $alerts->map(fn ($c) => $c->label().($c->vehicle ? ' en '.$c->vehicle->identifier : '').' ('.number_format($c->hours / $c->expected_life_hours * 100).' %)')->implode(', ') }}
        </div>
    @endif
    <form method="GET" class="filter-bar">
        <div><label for="tipo">Tipo</label><select id="tipo" name="tipo"><option value="">Todos</option>@foreach(\App\Models\Component::KINDS as $key => $label)<option value="{{ $key }}" @selected($kind === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="estado">Estado</label><select id="estado" name="estado"><option value="">Todos</option>@foreach(\App\Models\Component::STATUSES as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="filter-wide"><label for="buscar">Buscar (serie, marca o equipo)</label><input id="buscar" name="buscar" value="{{ $search }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Consultar</button></div>
    </form>
    <table class="table table-sm" style="width:100%; margin-top:10px;">
        <thead><tr><th>Componente</th><th>Marca / modelo</th><th>Estado</th><th>Equipo</th><th style="text-align:right;">Horas</th><th style="text-align:right;">Vida útil</th></tr></thead>
        <tbody>
            @forelse($components as $c)
                <tr>
                    <td><a href="{{ route('components.show', $c) }}">{{ $c->label() }}</a></td>
                    <td>{{ $c->make_model ?: '—' }}</td>
                    <td>{{ \App\Models\Component::STATUSES[$c->status] ?? $c->status }}</td>
                    <td>@if($c->vehicle)<a href="{{ route('service-orders.equipment', $c->vehicle) }}">{{ $c->vehicle->identifier }}</a>@else — @endif</td>
                    <td style="text-align:right;">{{ number_format($c->hours, 1) }}</td>
                    <td style="text-align:right;">@if($c->life)<span class="pill {{ $lifePills[$c->life] }}">{{ number_format($c->hours / $c->expected_life_hours * 100) }} % de {{ number_format($c->expected_life_hours) }}</span>@else — @endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">No hay componentes registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
