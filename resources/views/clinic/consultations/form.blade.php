@extends('layouts.app')

@section('content')
@php($model = \App\Models\MedicalConsultation::class)
@php($rows = old('medicines', [[]]) ?: [[]])
<div class="card">
    <div class="page-head"><div><h2>{{ $consultation->exists ? 'Editar consulta '.$consultation->folio : 'Nueva consulta' }}</h2><p>Lo médico se guarda cifrado. Los campos con * son obligatorios.</p></div></div>
    <form method="POST" action="{{ $consultation->exists ? route('clinic.consultations.update', $consultation) : route('clinic.consultations.store') }}">
        @csrf
        @if($consultation->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-person-vcard"></i> Paciente</h3>
            <div class="form-grid">
                <div class="span-2">
                    <label>Empleado</label>
                    <select name="personnel_id" class="searchable-select" data-placeholder="Buscar empleado..." data-name-target="#fullName" data-employee-target="#employeeNumber">
                        <option value="">No es empleado</option>
                        @foreach($people as $person)
                            <option value="{{ $person->id }}" data-personnel-name="{{ $person->full_name }}" data-employee-number="{{ $person->employee_number }}" @selected((string) old('personnel_id', $consultation->personnel_id) === (string) $person->id)>{{ $person->employee_number ? $person->employee_number.' · ' : '' }}{{ $person->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="span-2"><label for="fullName">Nombre completo *</label><input id="fullName" name="full_name" value="{{ old('full_name', $consultation->full_name) }}" maxlength="120" required></div>
                <div><label for="employeeNumber">Número de empleado</label><input id="employeeNumber" name="employee_number" value="{{ old('employee_number', $consultation->employee_number) }}" maxlength="20"></div>
                <div><label for="company">Empresa</label><input id="company" name="company" value="{{ old('company', $consultation->company) }}" maxlength="120" list="companies"><datalist id="companies">@foreach($companies as $name)<option value="{{ $name }}">@endforeach</datalist></div>
                <div><label for="consulted_at">Fecha y hora *</label><input type="datetime-local" id="consulted_at" name="consulted_at" value="{{ old('consulted_at', $consultation->consulted_at->format('Y-m-d\TH:i')) }}" required></div>
                <div><label for="kind">Tipo *</label><select id="kind" name="kind">@foreach($model::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind', $consultation->kind) === $key)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="attended_by">Atendió *</label><input id="attended_by" name="attended_by" value="{{ old('attended_by', $consultation->attended_by) }}" maxlength="120" required></div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-clipboard2-pulse"></i> Consulta</h3>
            <div class="form-grid">
                @foreach($model::FIELDS as $key => [$label, $max, $lines])
                    <div class="{{ $lines ? 'wide' : '' }}">
                        @php($required = in_array($key, $model::REQUIRED, true))
                        <label for="f_{{ $key }}">{{ $label }}{{ $required ? ' *' : '' }}</label>
                        @if($lines)<textarea id="f_{{ $key }}" name="data[{{ $key }}]" rows="{{ $lines }}" maxlength="{{ $max }}" @required($required)>{{ old("data.$key", $consultation->data[$key] ?? '') }}</textarea>
                        @else<input id="f_{{ $key }}" name="data[{{ $key }}]" value="{{ old("data.$key", $consultation->data[$key] ?? '') }}" maxlength="{{ $max }}" @required($required) @if($key === 'allergies') placeholder="Escribe «Ninguna» si no tiene" @endif>@endif
                    </div>
                @endforeach
                <div><label for="disposition">Resultado *</label><select id="disposition" name="disposition">@foreach($model::DISPOSITIONS as $key => $label)<option value="{{ $key }}" @selected(old('disposition', $consultation->disposition) === $key)>{{ $label }}</option>@endforeach</select></div>
            </div>
        </section>
        @unless($consultation->exists)
            <section class="form-section">
                <h3><i class="bi bi-capsule"></i> Medicamentos y material entregados</h3>
                @if($medicines->isEmpty())<p>No hay existencia capturada en Medicamentos.</p>@else
                <table class="table table-sm align-middle" style="width:100%; max-width:680px;" id="medicinesTable">
                    <thead><tr><th>Medicamento (existencia)</th><th style="width:120px;">Cantidad</th><th style="width:40px;"></th></tr></thead>
                    <tbody>
                        @foreach($rows as $i => $row)
                            <tr>
                                <td><select name="medicines[{{ $i }}][id]" aria-label="Medicamento"><option value="">—</option>@foreach($medicines as $m)<option value="{{ $m->id }}" @selected((int) ($row['id'] ?? 0) === $m->id)>{{ $m->name }} ({{ $m->stock }} {{ $m->unit }})</option>@endforeach</select></td>
                                <td><input type="number" min="1" name="medicines[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" aria-label="Cantidad"></td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-secondary" data-add-row="medicinesTable" style="width:auto;"><i class="bi bi-plus-lg"></i> Agregar otro</button>
                @endif
            </section>
        @endunless
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $consultation->exists ? route('clinic.consultations.show', $consultation) : route('clinic.consultations.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</div>
@include('partials.searchable-select-scripts')
@include('partials.row-repeater-script')
@endsection
