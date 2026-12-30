@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
@php($value = fn (string $field) => old($field, $candidate->{$field} instanceof \Carbon\CarbonInterface ? $candidate->{$field}->format('Y-m-d') : $candidate->{$field}))
<div class="card">
    <div class="page-head"><div>
        <h2>{{ $candidate->exists ? 'Editar postulante' : 'Nuevo postulante' }}</h2>
        <p>Los campos con * son obligatorios; los demás se pueden completar después.</p>
    </div></div>
    <form method="POST" action="{{ $candidate->exists ? route('recruitment.candidates.update', $candidate) : route('recruitment.candidates.store') }}">
        @csrf
        @if($candidate->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-briefcase"></i> Puesto</h3>
            <div class="form-grid">
                <div class="wide"><label for="job_vacancy_id">Vacante</label>
                    <select id="job_vacancy_id" name="job_vacancy_id">
                        <option value="">Sin vacante (cartera)</option>
                        @foreach($vacancies as $vacancy)
                            <option value="{{ $vacancy->id }}" data-unit="{{ $vacancy->hr_unit_id }}" data-area="{{ $vacancy->area }}" data-position="{{ $vacancy->position }}" @selected((int) $value('job_vacancy_id') === $vacancy->id)>{{ $vacancy->folio }} · {{ $vacancy->position }} · {{ $vacancy->unit->name }}</option>
                        @endforeach
                    </select>
                    <span class="form-hint">Con vacante, la unidad, el área y el puesto son los de ella.</span>
                </div>
                <div><label for="hr_unit_id">Unidad *</label>
                    <select id="hr_unit_id" name="hr_unit_id" required>
                        @if($units->count() !== 1)<option value="">Selecciona una opción</option>@endif
                        @foreach($units as $unit)<option value="{{ $unit->id }}" @selected((int) $value('hr_unit_id') === $unit->id)>{{ $unit->name }}</option>@endforeach
                    </select>
                </div>
                <div><label for="area">Área *</label><input id="area" name="area" value="{{ $value('area') }}" maxlength="120" required></div>
                <div><label for="position">Puesto *</label><input id="position" name="position" value="{{ $value('position') }}" maxlength="120" required></div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-person-vcard"></i> Datos personales</h3>
            <div class="form-grid">
                <div><label for="first_name">Nombre(s) *</label><input id="first_name" name="first_name" value="{{ $value('first_name') }}" maxlength="120" required></div>
                <div><label for="last_name">Apellido paterno *</label><input id="last_name" name="last_name" value="{{ $value('last_name') }}" maxlength="120" required></div>
                <div><label for="middle_name">Apellido materno</label><input id="middle_name" name="middle_name" value="{{ $value('middle_name') }}" maxlength="120"></div>
                <div><label for="curp">CURP</label><input id="curp" name="curp" value="{{ $value('curp') }}" maxlength="22" style="text-transform:uppercase;"></div>
                <div><label for="rfc">RFC</label><input id="rfc" name="rfc" value="{{ $value('rfc') }}" maxlength="17" style="text-transform:uppercase;"></div>
                <div><label for="nss">NSS</label><input id="nss" name="nss" value="{{ $value('nss') }}" maxlength="15" inputmode="numeric"></div>
                <div><label for="birth_date">Fecha de nacimiento</label><input type="date" id="birth_date" name="birth_date" value="{{ $value('birth_date') }}" max="{{ today()->toDateString() }}"><span class="form-hint" id="ageHint" aria-live="polite">La edad se calcula sola.</span></div>
                <div><label for="birthplace">Lugar de nacimiento</label><input id="birthplace" name="birthplace" value="{{ $value('birthplace') }}" maxlength="120"></div>
                <div><label for="education_level">Grado de estudios</label>
                    <select id="education_level" name="education_level"><option value="">Selecciona una opción</option>@foreach(\App\Models\Personnel::EDUCATION_LEVELS as $level)<option @selected($value('education_level') === $level)>{{ $level }}</option>@endforeach</select>
                </div>
                <div class="span-2"><label for="address">Domicilio</label><input id="address" name="address" value="{{ $value('address') }}" maxlength="255"></div>
                <div><label for="phone">Teléfono</label><input type="tel" id="phone" name="phone" value="{{ $value('phone') }}" maxlength="40"></div>
                <div class="wide"><label for="notes">Observaciones</label><textarea id="notes" name="notes" rows="2" maxlength="2000">{{ $value('notes') }}</textarea><span class="form-hint">No anotes diagnósticos ni resultados médicos: van en Clínica.</span></div>
            </div>
        </section>
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $candidate->exists ? route('recruitment.candidates.show', $candidate) : route('recruitment.candidates.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const el = id => document.getElementById(id);
        const vacancy = el('job_vacancy_id');
        function fromVacancy() {
            const option = vacancy.selectedOptions[0];
            const linked = Boolean(option.value);
            if (linked) {
                el('hr_unit_id').value = option.dataset.unit;
                el('area').value = option.dataset.area;
                el('position').value = option.dataset.position;
            }
            el('area').readOnly = el('position').readOnly = linked;
        }
        vacancy.addEventListener('change', fromVacancy);
        fromVacancy();

        const birth = el('birth_date');
        function age() {
            const parts = birth.value.split('-').map(Number);
            const now = new Date();
            const years = now.getFullYear() - parts[0] - (now.getMonth() + 1 < parts[1] || (now.getMonth() + 1 === parts[1] && now.getDate() < parts[2]) ? 1 : 0);
            el('ageHint').textContent = birth.value && years >= 0 && years < 110 ? 'Edad: ' + years + ' años' : 'La edad se calcula sola.';
        }
        birth.addEventListener('input', age);
        age();
    })();
</script>
@endpush
