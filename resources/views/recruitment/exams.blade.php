@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
@if($canEdit)
    <div class="card">
        <div class="page-head"><div><h2>Programar médico</h2><p>Escribe el nombre: se llenan los datos del postulante o del trabajador.</p></div></div>
        <form method="POST" action="{{ route('recruitment.exams.store') }}">
            @csrf
            <div class="form-grid">
                <div class="wide"><label>Persona *</label>
                    <select name="person" id="person" class="searchable-select" data-placeholder="Nombre del postulante o trabajador..." data-clearable>
                        <option value=""></option>
                        @foreach($candidates as $person)
                            <option value="candidato:{{ $person->id }}" data-info="{{ json_encode(['Unidad' => $person->unit->name, 'Puesto' => $person->position, 'Edad' => $person->age, 'NSS' => $person->nss, 'Teléfono' => $person->phone]) }}" @selected($selected === 'candidato:'.$person->id)>{{ $person->full_name }} · Postulante</option>
                        @endforeach
                        @foreach($people as $person)
                            <option value="personal:{{ $person->id }}" data-info="{{ json_encode(['Unidad' => $person->cost_control_name, 'Puesto' => $person->position, 'Edad' => $person->birth_date?->age, 'NSS' => $person->nss, 'Teléfono' => $person->phone]) }}" @selected($selected === 'personal:'.$person->id)>{{ $person->full_name }} · No. {{ $person->employee_number }}</option>
                        @endforeach
                    </select>
                </div>
                <dl class="info-list panel-soft wide" id="personInfo" hidden></dl>
                <div><label for="exam_type">Tipo de examen *</label><select id="exam_type" name="exam_type" required>@foreach(\App\Models\MedicalAppointment::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('exam_type') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="scheduled_on">Fecha *</label><input type="date" id="scheduled_on" name="scheduled_on" value="{{ old('scheduled_on') }}" required></div>
                <div><label for="notes">Nota</label><input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255" placeholder="Lugar u hora"><span class="form-hint">No anotes diagnósticos ni resultados.</span></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-calendar-plus"></i> Programar</button></div>
        </form>
    </div>
@endif
<div class="card">
    <h3 class="section-title"><i class="bi bi-heart-pulse"></i> Médicos</h3>
    <form method="GET" class="filter-bar">
        <div class="filter-wide"><label for="fSearch">Nombre</label><input id="fSearch" name="buscar" value="{{ $search }}"></div>
        @include('recruitment.unit-filter')
        <div><label for="fType">Tipo</label><select id="fType" name="tipo"><option value="">Todos</option>@foreach(\App\Models\MedicalAppointment::TYPES as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="fStatus">Estatus</label><select id="fStatus" name="estado">@foreach(\App\Models\MedicalAppointment::STATUSES + ['todos' => 'Todos'] as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Buscar</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Persona</th><th>Unidad</th><th>Examen</th><th>Nota</th><th>Estatus</th>@if($canEdit)<th>Cambiar</th>@endif</tr></thead>
            <tbody>
                @forelse($appointments as $appointment)
                    @php($person = $appointment->candidate ?? $appointment->personnel)
                    <tr>
                        <td style="white-space:nowrap;">{{ $appointment->scheduled_on->format('d/m/Y') }}@if($appointment->status === 'programado' && $appointment->scheduled_on->lt(today()))<br><span class="pill pill-danger">Vencida</span>@endif</td>
                        <td>@if($appointment->candidate)<a href="{{ route('recruitment.candidates.show', $appointment->candidate) }}">{{ $person->full_name }}</a><div class="text-soft" style="font-size:13px;">Postulante · {{ $person->position }}</div>@else{{ $person?->full_name }}<div class="text-soft" style="font-size:13px;">No. {{ $person?->employee_number }} · {{ $person?->position }}</div>@endif</td>
                        <td>{{ $appointment->unit?->name ?? '—' }}</td>
                        <td>{{ $appointment::TYPES[$appointment->exam_type] }}</td>
                        <td>{{ $appointment->notes }}</td>
                        <td><span class="pill {{ $appointment::TONES[$appointment->status] }}">{{ $appointment::STATUSES[$appointment->status] }}</span></td>
                        @if($canEdit)
                            <td>@if($appointment->status !== 'reprogramado')
                                <form method="POST" action="{{ route('recruitment.exams.update', $appointment) }}" class="exam-status" style="display:flex; gap:6px; margin:0; flex-wrap:wrap;">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Estatus de {{ $person?->full_name }}" style="width:auto;">@foreach($appointment::STATUSES as $key => $label)<option value="{{ $key }}" @selected($appointment->status === $key)>{{ $label }}</option>@endforeach</select>
                                    <input type="date" name="new_date" aria-label="Nueva fecha" style="width:auto;" hidden disabled>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Guardar</button>
                                </form>
                            @endif</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No hay médicos con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $appointments->links() }}</div>
</div>
@endsection

@if($canEdit)
@push('scripts')
<script>
    (function () {
        const person = document.getElementById('person');
        const info = document.getElementById('personInfo');
        function show() {
            const data = JSON.parse(person.selectedOptions[0]?.dataset.info || '{}');
            info.replaceChildren(...Object.entries(data).map(([label, value]) => {
                const box = document.createElement('div');
                const dt = document.createElement('dt');
                const dd = document.createElement('dd');
                dt.textContent = label;
                dd.textContent = value ?? 'Sin capturar';
                dd.classList.toggle('empty', value === null || value === '');
                box.append(dt, dd);
                return box;
            }));
            info.hidden = ! Object.keys(data).length;
        }
        person.addEventListener('change', show);
        show();
        // La nueva fecha solo se pide al reprogramar.
        document.querySelectorAll('.exam-status').forEach(form => form.elements.status.addEventListener('change', function () {
            const date = form.elements.new_date;
            date.hidden = date.disabled = this.value !== 'reprogramado';
            date.required = ! date.hidden;
        }));
    })();
</script>
@endpush
@include('partials.searchable-select-scripts')
@endif
