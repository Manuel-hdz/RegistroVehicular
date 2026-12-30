@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
@if($withoutUnits)
    <div class="alert alert-warning" role="alert"><i class="bi bi-geo-alt"></i> Tu usuario aún no tiene una unidad asignada. Pide a Recursos Humanos que te la asigne en <strong>Reclutamiento › Unidades</strong>.</div>
@endif
<div class="card">
    <div class="page-head">
        <div><h2>Al día de hoy</h2><p>Lo pendiente de tus unidades. Pulsa un dato para abrirlo.</p></div>
        @if($canEdit)
            <div class="page-actions">
                <a class="btn btn-outline-primary" href="{{ route('recruitment.vacancies.create') }}"><i class="bi bi-plus-lg"></i> Nueva vacante</a>
                <a class="btn btn-primary" href="{{ route('recruitment.candidates.create') }}"><i class="bi bi-person-plus"></i> Nuevo postulante</a>
            </div>
        @endif
    </div>
    <div class="stat-grid">
        @foreach([
            ['Vacantes abiertas', $summary['vacancies'], route('recruitment.vacancies.index'), false],
            ['Personas por contratar', $summary['pending'], route('recruitment.reports'), false],
            ['Postulantes en proceso', $summary['in_process'], route('recruitment.candidates.index'), false],
            ['Médicos programados hoy', $summary['exams_today'], route('recruitment.exams.index'), false],
            ['Médicos vencidos sin cerrar', $summary['exams_overdue'], route('recruitment.exams.index'), true],
            ['Contratados sin alta en Personal', $summary['without_file'], route('recruitment.movements'), true],
        ] as [$label, $value, $url, $warn])
            <a class="stat-tile" href="{{ $url }}" @if($warn && $value > 0) style="border-left-color:#d97706;" @endif><small>{{ $label }}</small><strong>{{ $value }}</strong></a>
        @endforeach
    </div>
</div>
<div class="card">
    <h3 class="section-title"><i class="bi bi-signpost-split"></i> Cómo va el proceso</h3>
    <ol style="margin:0; padding-left:20px; line-height:1.9;">
        <li><a href="{{ route('recruitment.vacancies.index') }}">Vacantes</a>: la unidad pide el puesto y cuántas personas necesita.</li>
        <li><a href="{{ route('recruitment.candidates.index') }}">Postulantes</a>: se registran y se anota la fecha de cada etapa.</li>
        <li><a href="{{ route('recruitment.exams.index') }}">Médicos</a>: se programa el examen y se marca si se realizó.</li>
        <li>Al marcar <strong>Contratado</strong>, la vacante descuenta a esa persona y se cierra sola al completarse.</li>
        <li><a href="{{ route('recruitment.movements') }}">Altas y bajas</a>: Recursos Humanos da de alta a los contratados en Personal.</li>
    </ol>
</div>
@endsection
