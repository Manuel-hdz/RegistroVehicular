@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
@php($value = fn (string $field) => old($field, $vacancy->{$field} instanceof \Carbon\CarbonInterface ? $vacancy->{$field}->format('Y-m-d') : $vacancy->{$field}))
<div class="card">
    <div class="page-head"><div>
        <h2>{{ $vacancy->exists ? 'Requisición '.$vacancy->folio : 'Nueva vacante' }}</h2>
        <p>La fecha de fin se pone sola cuando se contrata a las personas requeridas.</p>
    </div></div>
    <form method="POST" action="{{ $vacancy->exists ? route('recruitment.vacancies.update', $vacancy) : route('recruitment.vacancies.store') }}">
        @csrf
        @if($vacancy->exists) @method('PUT') @endif
        <div class="form-grid">
            <div><label for="hr_unit_id">Unidad *</label>
                @if($locked)
                    <input type="hidden" name="hr_unit_id" value="{{ $vacancy->hr_unit_id }}"><input id="hr_unit_id" value="{{ $vacancy->unit->name }}" disabled>
                    <span class="form-hint">Ya tiene postulantes: la unidad no cambia.</span>
                @else
                    <select id="hr_unit_id" name="hr_unit_id" required>
                        @if($units->count() !== 1)<option value="">Selecciona una opción</option>@endif
                        @foreach($units as $unit)<option value="{{ $unit->id }}" @selected((int) $value('hr_unit_id') === $unit->id)>{{ $unit->name }}</option>@endforeach
                    </select>
                @endif
            </div>
            <div><label for="job_profile_id">Perfil de puesto</label>
                <select id="job_profile_id" name="job_profile_id">
                    <option value="">Sin perfil</option>
                    @foreach($profiles as $profile)<option value="{{ $profile->id }}" data-name="{{ $profile->name }}" data-area="{{ $profile->area }}" @selected((int) $value('job_profile_id') === $profile->id)>{{ $profile->name }}</option>@endforeach
                </select>
                <span class="form-hint">Al elegirlo se llenan el puesto y el área.</span>
            </div>
            <div><label for="positions">Personas requeridas *</label><input type="number" id="positions" name="positions" min="1" max="500" value="{{ $value('positions') }}" required></div>
            <div><label for="position">Puesto *</label><input id="position" name="position" value="{{ $value('position') }}" maxlength="120" required></div>
            <div><label for="area">Área *</label><input id="area" name="area" value="{{ $value('area') }}" maxlength="120" required></div>
            <div><label for="requested_on">Fecha de solicitud *</label><input type="date" id="requested_on" name="requested_on" value="{{ $value('requested_on') }}" required></div>
            <div class="wide"><label for="notes">Observaciones</label><textarea id="notes" name="notes" rows="2" maxlength="2000">{{ $value('notes') }}</textarea></div>
            @if($vacancy->exists)
                <div class="wide"><label class="check-inline"><input type="checkbox" name="cancelled" value="1" @checked(old('cancelled', $vacancy->status === 'cancelada'))> Cancelar esta requisición (deja de contar como pendiente)</label></div>
            @endif
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('recruitment.vacancies.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('job_profile_id').addEventListener('change', function () {
        const option = this.selectedOptions[0];
        if (! option.value) { return; }
        document.getElementById('position').value = option.dataset.name;
        if (option.dataset.area) { document.getElementById('area').value = option.dataset.area; }
    });
</script>
@endpush
