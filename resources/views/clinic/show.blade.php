@extends('layouts.app')

@section('content')
@php($form = \App\Support\MedicalExamForm::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $exam->full_name }}</h2>
            <p>Historial {{ $exam->folio }} · {{ $form::EXAM_TYPES[$exam->exam_type] ?? $exam->exam_type }} · {{ $exam->examined_on->format('d/m/Y') }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('clinic.index') }}"><i class="bi bi-arrow-left"></i> Clínica</a>
            <a class="btn btn-outline-primary" href="{{ route('clinic.print', $exam) }}" target="_blank"><i class="bi bi-printer"></i> Imprimir</a>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('clinic.edit', $exam) }}"><i class="bi bi-pencil-square"></i> Editar</a>@endif
        </div>
    </div>
    <dl class="info-list">
        <div><dt>Empleado</dt><dd class="{{ $exam->personnel ? '' : 'empty' }}">{{ $exam->personnel ? ($exam->personnel->employee_number ? $exam->personnel->employee_number.' · ' : '').$exam->personnel->full_name : 'No ligado a un empleado' }}</dd></div>
        <div><dt>Empresa</dt><dd class="{{ $exam->company ? '' : 'empty' }}">{{ $exam->company ?: 'Sin capturar' }}</dd></div>
        <div><dt>Puesto a realizar</dt><dd class="{{ $exam->position ? '' : 'empty' }}">{{ $exam->position ?: 'Sin capturar' }}</dd></div>
        <div><dt>Médico</dt><dd class="{{ $exam->doctor ? '' : 'empty' }}">{{ $exam->doctor ?: 'Sin capturar' }}</dd></div>
        <div><dt>Próximo periódico</dt><dd class="{{ $exam->next_exam_on ? '' : 'empty' }}">{{ $exam->next_exam_on?->format('d/m/Y') ?? 'Sin programar' }}</dd></div>
        <div><dt>Registró</dt><dd>{{ $exam->legacy_source === 'sisad' ? 'SISAD' : ($exam->user?->name ?? '—') }}</dd></div>
    </dl>
    @if($history->isNotEmpty())
        <p class="text-soft" style="margin:12px 0 0;">Otros exámenes de esta persona:
            @foreach($history as $other)<a href="{{ route('clinic.show', $other) }}">{{ $other->folio }} ({{ $other->examined_on->format('d/m/Y') }})</a>{{ $loop->last ? '' : ' · ' }}@endforeach
        </p>
    @endif
</div>

@foreach($form::SECTIONS as $section => $definition)
    @if(! empty($exam->data[$section]))
    <div class="card">
        <h3 class="section-title">{{ $definition['label'] }}</h3>
        <dl class="info-list">
            @foreach($definition['fields'] as $key => [$label, $fieldType])
                @continue($exam->value($section, $key) === null)
                <div class="{{ $fieldType === 'long' ? 'wide' : '' }}"><dt>{{ $label }}</dt><dd style="white-space:pre-line;">{{ $exam->value($section, $key) }}</dd></div>
            @endforeach
        </dl>
    </div>
    @endif
    @if($section === 'no_patologicos' && ! empty($exam->data['trabajo']))
        <div class="card">
            <h3 class="section-title">Historial laboral</h3>
            <div class="table-responsive">
                <table class="table table-sm" style="width:100%;">
                    <thead><tr>@foreach($form::WORK_HISTORY as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>@foreach($exam->data['trabajo'] as $row)<tr>@foreach(array_keys($form::WORK_HISTORY) as $key)<td>{{ $row[$key] ?? '' }}</td>@endforeach</tr>@endforeach</tbody>
                </table>
            </div>
        </div>
    @endif
@endforeach

@if($canDelete)
    <div class="card">
        <details class="danger-zone">
            <summary>Eliminar historial</summary>
            <form method="POST" action="{{ route('clinic.destroy', $exam) }}" onsubmit="return confirm('¿Eliminar el historial {{ $exam->folio }}? No se puede deshacer.');">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Eliminar</button>
            </form>
        </details>
    </div>
@endif
@endsection
