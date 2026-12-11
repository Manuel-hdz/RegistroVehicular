@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div><h2>{{ $component->exists ? 'Editar '.$component->label() : 'Nuevo componente' }}</h2>
            <p>Para saber sus horas, se monta en un equipo y se usa el horómetro de ese equipo.</p></div>
        <div class="page-actions"><a class="btn btn-secondary" href="{{ $component->exists ? route('components.show', $component) : route($component->kind === 'llanta' ? 'tires.index' : 'components.index') }}"><i class="bi bi-arrow-left"></i> Regresar</a></div>
    </div>
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ $component->exists ? route('components.update', $component) : route('components.store') }}" class="grid" style="gap:10px; max-width:640px;">
        @csrf @if($component->exists) @method('PUT') @endif
        <div><label for="kind">Tipo *</label><select id="kind" name="kind" required>@foreach(\App\Models\Component::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind', $component->kind) === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="serial_number">Número de serie *</label><input id="serial_number" name="serial_number" maxlength="100" required value="{{ old('serial_number', $component->serial_number) }}"></div>
        <div><label for="make_model">Marca / modelo</label><input id="make_model" name="make_model" maxlength="150" value="{{ old('make_model', $component->make_model) }}" placeholder="Deutz BF6M1013"></div>
        <div><label for="initial_hours">Horas que ya trae *</label><input id="initial_hours" name="initial_hours" type="number" step="0.1" min="0" required value="{{ old('initial_hours', $component->initial_hours ?? 0) }}">
            <div class="form-hint">0 si es nuevo o recién reconstruido; si no, las horas que lleva desde su última reparación mayor.</div></div>
        <div><label for="expected_life_hours">Vida útil esperada (horas)</label><input id="expected_life_hours" name="expected_life_hours" type="number" step="1" min="1" value="{{ old('expected_life_hours', $component->expected_life_hours) }}" placeholder="12000">
            <div class="form-hint">Hasta la siguiente reparación mayor. Avisa al {{ (int) (\App\Models\Component::WARN_SHARE * 100) }} %.</div></div>
        <div><label for="cost">Costo de compra (MXN)</label><input id="cost" name="cost" type="number" step="0.01" min="0" value="{{ old('cost', $component->cost) }}">
            <div class="form-hint">Para el costo por hora; en llantas sirve para comparar marcas.</div></div>
        <div><label for="notes">Notas</label><textarea id="notes" name="notes" rows="2" maxlength="1000">{{ old('notes', $component->notes) }}</textarea></div>
        <div><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button></div>
    </form>
</div>
@endsection
