@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Capacitaciones</h2>
            <p>Cursos impartidos, quién los tomó y su constancia DC-3.</p>
        </div>
        @if($canEdit)
            <a class="btn btn-primary" href="{{ route('trainings.create') }}"><i class="bi bi-plus-lg"></i> Nueva capacitación</a>
        @endif
    </div>
    <form method="GET" action="{{ route('trainings.index') }}" class="filter-bar">
        <div class="filter-wide"><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Curso, norma, tema o instructor"></div>
        <div>
            <label>Año</label>
            <select name="anio" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach($years as $value)<option value="{{ $value }}" @selected($year === $value)>{{ $value }}</option>@endforeach
            </select>
        </div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Buscar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Curso</th><th>Norma</th><th>Instructor</th><th style="text-align:right;">Horas</th><th style="text-align:right;">Asistentes</th></tr></thead>
            <tbody>
                @forelse($trainings as $training)
                    <tr>
                        <td style="white-space:nowrap;">{{ $training->starts_on?->format('d/m/Y') ?? '—' }}</td>
                        <td><a href="{{ route('trainings.show', $training) }}"><strong>{{ $training->name }}</strong></a>@if($training->topic && $training->topic !== $training->name)<div class="text-soft" style="font-size:13px;">{{ $training->topic }}</div>@endif</td>
                        <td>{{ $training->standard ?: '—' }}</td>
                        <td>{{ $training->instructor ?: '—' }}</td>
                        <td style="text-align:right;">{{ $training->hours !== null ? rtrim(rtrim($training->hours, '0'), '.') : '—' }}</td>
                        <td style="text-align:right;">{{ $training->personnel_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No hay capacitaciones con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $trainings->links() }}</div>
</div>
@endsection
