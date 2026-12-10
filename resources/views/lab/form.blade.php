@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $sample->exists ? 'Editar muestra '.$sample->folio : 'Nueva muestra de concreto' }}</h2>
            <p>Las rupturas se capturan en la ficha de la muestra.</p>
        </div>
    </div>

    <form method="POST" action="{{ $sample->exists ? route('lab.update', $sample) : route('lab.store') }}">
        @csrf
        @if($sample->exists) @method('PUT') @endif
        <section class="form-section">
            <div class="form-grid">
                <div style="grid-column:1 / -1;"><label for="location">Obra / ubicación *</label><input id="location" name="location" value="{{ old('location', $sample->location) }}" maxlength="150" required placeholder="Nivel 390, San Jaime 14"></div>
                <div><label for="cast_on">Fecha de colado *</label><input type="date" id="cast_on" name="cast_on" value="{{ old('cast_on', $sample->cast_on?->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div><label for="mix">Mezcla</label><input id="mix" name="mix" list="mixList" value="{{ old('mix', $sample->mix) }}" maxlength="60" placeholder="FC=250 S"></div>
                <div><label for="sample_type">Tipo de obra</label><input id="sample_type" name="sample_type" value="{{ old('sample_type', $sample->sample_type) }}" maxlength="60" placeholder="Obra de zarpeo"></div>
                <div><label for="design_strength">f'c de proyecto (kg/cm²) *</label><input type="number" step="0.01" min="0.01" id="design_strength" name="design_strength" value="{{ old('design_strength', $sample->design_strength) }}" required></div>
                <div><label for="diameter">Diámetro de la muestra (cm) *</label><input type="number" step="0.01" min="0.01" id="diameter" name="diameter" value="{{ old('diameter', $sample->diameter) }}" required></div>
                <div><label for="slump">Revenimiento (cm)</label><input type="number" step="0.01" min="0" id="slump" name="slump" value="{{ old('slump', $sample->slump) }}"></div>
                <div style="grid-column:1 / -1;"><label for="notes">Observaciones</label><input id="notes" name="notes" value="{{ old('notes', $sample->notes) }}" maxlength="500"></div>
            </div>
            <datalist id="mixList">@foreach($mixes as $m)<option value="{{ $m }}">@endforeach</datalist>
        </section>
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $sample->exists ? route('lab.show', $sample) : route('lab.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
