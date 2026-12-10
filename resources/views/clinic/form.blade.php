@extends('layouts.app')

@section('content')
@php($form = \App\Support\MedicalExamForm::class)
@php($work = old('work_history', $exam->data['trabajo'] ?? []) ?: [[]])
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $exam->exists ? 'Editar historial '.$exam->folio : 'Nuevo historial clínico' }}</h2>
            <p>Todo lo médico se guarda cifrado. Solo los campos con * son obligatorios.</p>
        </div>
    </div>
    <form method="POST" action="{{ $exam->exists ? route('clinic.update', $exam) : route('clinic.store') }}">
        @csrf
        @if($exam->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-person-vcard"></i> Examen</h3>
            <div class="form-grid">
                <div class="span-2">
                    <label>Empleado (si ya está registrado)</label>
                    <select name="personnel_id" class="searchable-select" data-placeholder="Buscar empleado..." data-name-target="#fullName" data-employee-target="#employeeNumber">
                        <option value="">No es empleado / candidato</option>
                        @foreach($people as $person)
                            <option value="{{ $person->id }}" data-personnel-name="{{ $person->full_name }}" data-employee-number="{{ $person->employee_number }}" @selected((string) old('personnel_id', $exam->personnel_id) === (string) $person->id)>{{ $person->employee_number ? $person->employee_number.' · ' : '' }}{{ $person->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label>Tipo de examen *</label><select name="exam_type" required>@foreach($form::EXAM_TYPES as $key => $label)<option value="{{ $key }}" @selected(old('exam_type', $exam->exam_type) === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="span-2"><label>Nombre completo *</label><input id="fullName" name="full_name" value="{{ old('full_name', $exam->full_name) }}" maxlength="120" required></div>
                <div><label>Número de empleado</label><input id="employeeNumber" name="employee_number" value="{{ old('employee_number', $exam->employee_number) }}" maxlength="20"></div>
                <div><label>Fecha *</label><input type="date" name="examined_on" value="{{ old('examined_on', $exam->examined_on?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></div>
                <div><label>Empresa</label><input name="company" value="{{ old('company', $exam->company) }}" maxlength="120" list="clinic-companies">
                    <datalist id="clinic-companies">@foreach($companies as $name)<option value="{{ $name }}">@endforeach</datalist></div>
                <div><label>Puesto a realizar</label><input name="position" value="{{ old('position', $exam->position) }}" maxlength="120"></div>
                <div><label>Médico</label><input name="doctor" value="{{ old('doctor', $exam->doctor) }}" maxlength="120" title="Los exámenes del año en curso llevan al médico ocupacional designado"></div>
                <div><label>Próximo examen periódico</label><input type="date" name="next_exam_on" value="{{ old('next_exam_on', $exam->next_exam_on?->format('Y-m-d')) }}"></div>
            </div>
        </section>

        @foreach($form::SECTIONS as $section => $definition)
            <section class="form-section">
                <h3>{{ $definition['label'] }}</h3>
                <div class="form-grid">
                    @foreach($definition['fields'] as $key => [$label, $fieldType])
                        @php($name = "data[$section][$key]")
                        @php($value = old("data.$section.$key", $exam->value($section, $key)))
                        <div class="{{ $fieldType === 'long' ? 'wide' : '' }}">
                            <label>{{ $label }}</label>
                            @if($fieldType === 'long')
                                <textarea name="{{ $name }}" rows="2" maxlength="5000">{{ $value }}</textarea>
                            @elseif($fieldType === 'date')
                                <input type="date" name="{{ $name }}" value="{{ $value }}">
                            @elseif($fieldType === 'number')
                                <input type="number" name="{{ $name }}" value="{{ $value }}" min="0" step="any">
                            @else
                                <input name="{{ $name }}" value="{{ $value }}" maxlength="250">
                            @endif
                            @error("data.$section.$key")<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
            @if($section === 'no_patologicos')
                <section class="form-section">
                    <h3>Historial laboral</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle" style="width:100%;" id="workTable">
                            <thead><tr>@foreach($form::WORK_HISTORY as $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
                            <tbody>
                                @foreach($work as $i => $row)
                                    <tr>
                                        @foreach($form::WORK_HISTORY as $key => $label)<td><input name="work_history[{{ $i }}][{{ $key }}]" value="{{ $row[$key] ?? '' }}" maxlength="250" aria-label="{{ $label }}"></td>@endforeach
                                        <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-add-row><i class="bi bi-plus-lg"></i> Agregar empleo</button>
                </section>
            @endif
        @endforeach

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $exam->exists ? route('clinic.show', $exam) : route('clinic.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')

@push('scripts')
<script>
    (function () {
        document.querySelector('[data-add-row]').addEventListener('click', () => {
            const body = document.querySelector('#workTable tbody');
            const row = body.lastElementChild.cloneNode(true);
            const index = body.children.length;
            row.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace(/\[\d+\]/, '[' + index + ']'); field.value = ''; });
            body.appendChild(row);
        });
        document.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-row]');
            if (! button) return;
            const body = button.closest('tbody');
            if (body.children.length > 1) button.closest('tr').remove();
            else button.closest('tr').querySelectorAll('input').forEach(field => { field.value = ''; });
        });
    })();
</script>
@endpush
