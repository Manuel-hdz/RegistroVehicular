@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Gamas de mantenimiento</h2>
            <p>Rutinas de servicio por familia de equipos. A cada equipo le toca la gama más grande que coincide con sus horas o kilómetros.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('preventive.index') }}"><i class="bi bi-arrow-left"></i> Preventivo</a>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('maintenance-plans.create') }}"><i class="bi bi-plus-lg"></i> Nueva gama</a>@endif
        </div>
    </div>
    <form method="GET" action="{{ route('maintenance-plans.index') }}" class="filter-bar">
        <div class="filter-wide"><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Clave, nombre o familia"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Buscar</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Familia</th><th>Área</th><th style="text-align:right;">A las</th><th>Clave</th><th>Gama</th><th style="text-align:right;">Tareas</th><th>Estado</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @forelse($plans as $plan)
                    <tr>
                        <td><strong>{{ $plan->family }}</strong></td>
                        <td>{{ $plan->area ?: 'Todas' }}</td>
                        <td style="text-align:right;">{{ number_format($plan->step) }}</td>
                        <td>{{ $plan->code }}</td>
                        <td>{{ $plan->name }}</td>
                        <td style="text-align:right;">{{ $plan->tasks_count }}</td>
                        <td><span class="pill {{ $plan->active ? 'pill-ok' : 'pill-warn' }}">{{ $plan->active ? 'Activa' : 'Inactiva' }}</span></td>
                        @if($canEdit)<td class="table-actions"><a class="btn btn-sm btn-outline-primary" href="{{ route('maintenance-plans.edit', $plan) }}">Editar</a></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canEdit ? 8 : 7 }}" class="empty-row">No hay gamas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
