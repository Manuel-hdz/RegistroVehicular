@extends('layouts.app')

@section('content')
@php($types = \App\Support\MedicalExamForm::EXAM_TYPES)
<div class="card">
    <div class="page-head">
        <div>
            <h2>Clínica</h2>
            <p>Historiales clínicos de ingreso, periódicos y de empresas externas. Información confidencial: cada consulta queda registrada.</p>
        </div>
        @if($canEdit)
            <a class="btn btn-primary" href="{{ route('clinic.create') }}"><i class="bi bi-plus-lg"></i> Nuevo historial</a>
        @endif
    </div>

    @if($upcoming->isNotEmpty())
        <section class="panel-soft" style="margin-bottom:14px;">
            <strong><i class="bi bi-calendar-check"></i> Exámenes periódicos vencidos o en los próximos 30 días</strong>
            <div class="table-responsive" style="margin-top:8px;">
                <table class="table table-sm align-middle" style="width:100%; margin:0;">
                    <tbody>
                        @foreach($upcoming as $item)
                            <tr>
                                <td><a href="{{ route('clinic.show', $item) }}">{{ $item->full_name }}</a></td>
                                <td>{{ $item->position }}</td>
                                <td style="white-space:nowrap;"><span class="pill {{ $item->next_exam_on->isPast() ? 'pill-danger' : 'pill-warn' }}">{{ $item->next_exam_on->format('d/m/Y') }}</span></td>
                                @if($canEdit)
                                    <td class="table-actions">
                                        @if($item->personnel_id)<a class="btn btn-sm btn-outline-primary" href="{{ route('clinic.create', ['personnel_id' => $item->personnel_id]) }}">Registrar periódico</a>@endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <form method="GET" action="{{ route('clinic.index') }}" class="filter-bar">
        <div class="filter-wide"><label>Buscar</label><input name="buscar" value="{{ $search }}" placeholder="Nombre, número de empleado, folio o empresa"></div>
        <div>
            <label>Tipo</label>
            <select name="tipo">
                <option value="">Todos</option>
                @foreach($types as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div><label>Año</label><input type="number" name="anio" value="{{ $year }}" min="1990" max="{{ now()->year }}" placeholder="Todos"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Buscar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Nombre</th><th>Tipo</th><th>Empresa</th><th>Puesto</th><th>Médico</th></tr></thead>
            <tbody>
                @forelse($exams as $exam)
                    <tr>
                        <td><a href="{{ route('clinic.show', $exam) }}"><strong>{{ $exam->folio }}</strong></a></td>
                        <td style="white-space:nowrap;">{{ $exam->examined_on->format('d/m/Y') }}</td>
                        <td>{{ $exam->full_name }}@if($exam->employee_number)<div class="text-soft" style="font-size:12px;">No. {{ $exam->employee_number }}</div>@endif</td>
                        <td>{{ $types[$exam->exam_type] ?? $exam->exam_type }}</td>
                        <td>{{ $exam->company ?: '—' }}</td>
                        <td>{{ $exam->position ?: '—' }}</td>
                        <td>{{ $exam->doctor ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No hay historiales con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $exams->links() }}</div>
</div>
@endsection
