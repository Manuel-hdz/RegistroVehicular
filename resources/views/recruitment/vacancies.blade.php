@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
<div class="card">
    <div class="page-head">
        <div><h2>Vacantes</h2><p>Requisiciones de personal de cada unidad.</p></div>
        @if($canEdit)<a class="btn btn-primary" href="{{ route('recruitment.vacancies.create') }}"><i class="bi bi-plus-lg"></i> Nueva vacante</a>@endif
    </div>
    <form method="GET" class="filter-bar">
        <div class="filter-wide"><label for="fSearch">Buscar</label><input id="fSearch" name="buscar" value="{{ $search }}" placeholder="Puesto, área o folio"></div>
        @include('recruitment.unit-filter')
        <div><label for="fStatus">Estado</label>
            <select id="fStatus" name="estado">
                @foreach(\App\Models\JobVacancy::STATUSES + ['todas' => 'Todas'] as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Buscar</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Folio</th><th>Unidad</th><th>Puesto</th><th>Solicitud</th><th>Fin</th><th style="text-align:right;">Requeridas</th><th style="text-align:right;">Contratadas</th><th style="text-align:right;">Pendientes</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                @forelse($vacancies as $vacancy)
                    <tr>
                        <td style="white-space:nowrap;"><strong>{{ $vacancy->folio }}</strong></td>
                        <td>{{ $vacancy->unit->name }}</td>
                        <td>{{ $vacancy->position }}<div class="text-soft" style="font-size:13px;">{{ $vacancy->area }}</div></td>
                        <td style="white-space:nowrap;">{{ $vacancy->requested_on->format('d/m/Y') }}</td>
                        <td style="white-space:nowrap;">{{ $vacancy->closed_on?->format('d/m/Y') ?? '—' }}</td>
                        <td style="text-align:right;">{{ $vacancy->positions }}</td>
                        <td style="text-align:right;">{{ $vacancy->hires_count }}</td>
                        <td style="text-align:right;">{{ $vacancy->pending }}</td>
                        <td><span class="pill {{ ['abierta' => 'pill-warn', 'cubierta' => 'pill-ok'][$vacancy->status] ?? '' }}">{{ $vacancy::STATUSES[$vacancy->status] }}</span></td>
                        <td><div class="table-actions">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('recruitment.candidates.index', ['vacante' => $vacancy->id, 'estado' => 'todos']) }}">Postulantes ({{ $vacancy->candidates_count }})</a>
                            @if($canEdit)
                                @if($vacancy->status === 'abierta')<a class="btn btn-sm btn-outline-primary" href="{{ route('recruitment.candidates.create', ['vacante' => $vacancy->id]) }}" title="Agregar postulante" aria-label="Agregar postulante a {{ $vacancy->folio }}"><i class="bi bi-person-plus"></i></a>@endif
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('recruitment.vacancies.edit', $vacancy) }}" title="Editar" aria-label="Editar {{ $vacancy->folio }}"><i class="bi bi-pencil-square"></i></a>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty-row">No hay vacantes con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $vacancies->links() }}</div>
</div>
@endsection
