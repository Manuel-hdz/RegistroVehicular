@extends('layouts.app')

@section('content')
@php($model = \App\Models\MedicalConsultation::class)
<div class="card" style="margin-bottom:16px;">
    <div class="page-head">
        <div>
            <h2>{{ $consultation->folio }} · {{ $consultation->full_name }}</h2>
            <p>{{ $consultation->consulted_at->format('d/m/Y H:i') }} · {{ $model::KINDS[$consultation->kind] }} · {{ $consultation->company }} · Atendió {{ $consultation->attended_by }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('clinic.consultations.index') }}"><i class="bi bi-arrow-left"></i> Consultas</a>
            @if($canEdit)
                <a class="btn btn-secondary" href="{{ route('clinic.consultations.create', ['anterior' => $consultation->id]) }}">Dar seguimiento</a>
                <a class="btn btn-primary" href="{{ route('clinic.consultations.edit', $consultation) }}"><i class="bi bi-pencil"></i> Editar</a>
            @endif
        </div>
    </div>
    <p><strong>Resultado:</strong> {{ $model::DISPOSITIONS[$consultation->disposition] }}</p>
    @foreach($model::FIELDS as $key => [$label, , $lines])
        @if(filled($consultation->data[$key] ?? null))<p style="white-space:pre-line; overflow-wrap:anywhere;"><strong>{{ $label }}:</strong> {{ $consultation->data[$key] }}</p>@endif
    @endforeach
    @if($consultation->medicines->isNotEmpty())
        <h3 class="section-title"><i class="bi bi-capsule"></i> Entregado</h3>
        <ul>@foreach($consultation->medicines as $m)<li>{{ $m->medicine->name }}: {{ -$m->quantity }} {{ $m->medicine->unit }}{{ $m->batch->lot ? ' (lote '.$m->batch->lot.')' : '' }}</li>@endforeach</ul>
    @endif
</div>
<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Antecedentes de la persona</h3>
    @if($previous->isEmpty() && $exams->isEmpty())<p>Sin otras consultas ni historiales.</p>@endif
    <ul>
        @foreach($previous as $p)<li><a href="{{ route('clinic.consultations.show', $p) }}">{{ $p->folio }}</a> · {{ $p->consulted_at->format('d/m/Y') }} · {{ $model::KINDS[$p->kind] }}</li>@endforeach
        @foreach($exams as $e)<li><a href="{{ route('clinic.show', $e) }}">{{ $e->folio }}</a> · {{ $e->examined_on->format('d/m/Y') }} · Historial clínico</li>@endforeach
    </ul>
</div>
@endsection
