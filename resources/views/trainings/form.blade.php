@extends('layouts.app')

@section('content')
@php($value = fn (string $field) => old($field, $training->{$field} instanceof \Carbon\CarbonInterface ? $training->{$field}->format('Y-m-d') : $training->{$field}))
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $training->exists ? 'Editar capacitación' : 'Nueva capacitación' }}</h2>
            <p>Los datos marcados con * aparecen en la constancia DC-3.</p>
        </div>
    </div>
    <form method="POST" action="{{ $training->exists ? route('trainings.update', $training) : route('trainings.store') }}">
        @csrf
        @if($training->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-journal-text"></i> Curso</h3>
            <div class="form-grid">
                <div class="span-2"><label>Nombre del curso *</label><input name="name" value="{{ $value('name') }}" required maxlength="150"></div>
                <div><label>Norma</label><input name="standard" value="{{ $value('standard') }}" maxlength="60" placeholder="NOM-029-STPS-2011"></div>
                <div class="span-2"><label>Tema</label><input name="topic" value="{{ $value('topic') }}" maxlength="250"></div>
                <div>
                    <label>Área temática *</label>
                    <select name="thematic_area">
                        <option value="">Sin indicar</option>
                        @foreach(\App\Models\Training::THEMATIC_AREAS as $code => $label)<option value="{{ $code }}" @selected((string) $value('thematic_area') === (string) $code)>{{ $code }} · {{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="wide"><label>Descripción</label><input name="description" value="{{ $value('description') }}" maxlength="500"></div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-calendar-event"></i> Impartición</h3>
            <div class="form-grid">
                <div><label>Inicio *</label><input type="date" name="starts_on" value="{{ $value('starts_on') }}" required></div>
                <div><label>Fin *</label><input type="date" name="ends_on" value="{{ $value('ends_on') }}" required></div>
                <div><label>Duración (horas) *</label><input type="number" name="hours" min="0.5" step="0.5" value="{{ $value('hours') }}" required></div>
                <div>
                    <label>Modalidad</label>
                    <select name="modality" required>
                        @foreach(\App\Models\Training::MODALITIES as $code => $label)<option value="{{ $code }}" @selected((string) $value('modality') === (string) $code)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="span-2">
                    <label>Objetivo</label>
                    <select name="objective" required>
                        @foreach(\App\Models\Training::OBJECTIVES as $code => $label)<option value="{{ $code }}" @selected((string) $value('objective') === (string) $code)>{{ $label }}</option>@endforeach
                    </select>
                </div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-person-video3"></i> Instructor</h3>
            <div class="form-grid">
                <div>
                    <label>Tipo</label>
                    <select name="instructor_type" required>
                        <option value="interno" @selected($value('instructor_type') === 'interno')>Interno</option>
                        <option value="externo" @selected($value('instructor_type') === 'externo')>Externo</option>
                    </select>
                </div>
                <div><label>Nombre del instructor o agente capacitador *</label><input name="instructor" value="{{ $value('instructor') }}" required maxlength="160"></div>
                <div><label>Registro STPS *</label><input name="instructor_registry" value="{{ $value('instructor_registry') }}" maxlength="30"></div>
            </div>
        </section>
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $training->exists ? route('trainings.show', $training) : route('trainings.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
