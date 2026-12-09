@extends('layouts.app')

@section('content')
@php($m = \App\Models\Training::class)
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $training->name }}</h2>
            <p>{{ $training->starts_on?->format('d/m/Y') }}{{ $training->ends_on && ! $training->ends_on->equalTo($training->starts_on) ? ' al '.$training->ends_on->format('d/m/Y') : '' }}{{ $training->legacy_code ? ' · '.$training->legacy_code : '' }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('trainings.index') }}"><i class="bi bi-arrow-left"></i> Capacitaciones</a>
            @if($training->personnel->isNotEmpty())
                <a class="btn btn-outline-primary" href="{{ route('trainings.dc3', $training) }}" target="_blank"><i class="bi bi-printer"></i> DC-3 de todos</a>
            @endif
            @if($canEdit)
                <a class="btn btn-primary" href="{{ route('trainings.edit', $training) }}"><i class="bi bi-pencil-square"></i> Editar</a>
            @endif
        </div>
    </div>
    <dl class="info-list">
        <div><dt>Norma</dt><dd class="{{ $training->standard ? '' : 'empty' }}">{{ $training->standard ?: 'Sin capturar' }}</dd></div>
        <div><dt>Duración</dt><dd class="{{ $training->hours !== null ? '' : 'empty' }}">{{ $training->hours !== null ? rtrim(rtrim($training->hours, '0'), '.').' h' : 'Sin capturar' }}</dd></div>
        <div><dt>Modalidad</dt><dd class="{{ $training->modality ? '' : 'empty' }}">{{ $m::MODALITIES[$training->modality] ?? 'Sin capturar' }}</dd></div>
        <div><dt>Instructor</dt><dd class="{{ $training->instructor ? '' : 'empty' }}">{{ $training->instructor ?: 'Sin capturar' }}{{ $training->instructor_type ? ' ('.$training->instructor_type.')' : '' }}</dd></div>
        <div><dt>Registro STPS</dt><dd class="{{ $training->instructor_registry ? '' : 'empty' }}">{{ $training->instructor_registry ?: 'Sin capturar' }}</dd></div>
        <div><dt>Área temática</dt><dd class="{{ $training->thematic_area ? '' : 'empty' }}">{{ $training->thematic_area ? $training->thematic_area.' · '.$m::THEMATIC_AREAS[$training->thematic_area] : 'Sin capturar' }}</dd></div>
        <div class="wide"><dt>Objetivo</dt><dd class="{{ $training->objective ? '' : 'empty' }}">{{ $m::OBJECTIVES[$training->objective] ?? 'Sin capturar' }}</dd></div>
        @if($training->topic)<div class="wide"><dt>Tema</dt><dd>{{ $training->topic }}</dd></div>@endif
        @if($training->description)<div class="wide"><dt>Descripción</dt><dd>{{ $training->description }}</dd></div>@endif
    </dl>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-people"></i> Asistentes ({{ $training->personnel->count() }})</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>Colaborador</th><th>Departamento</th><th>Puesto</th><th></th></tr></thead>
            <tbody>
                @forelse($training->personnel as $person)
                    <tr>
                        <td><a href="{{ route('personnel.index', ['personnel_id' => $person->id, 'estado' => 'todos']) }}">{{ $person->full_name }}</a> <span class="text-soft">{{ $person->employee_number }}</span>@unless($person->active) <span class="pill">Baja</span>@endunless</td>
                        <td>{{ $person->department ?: '—' }}</td>
                        <td>{{ $person->position ?: '—' }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('trainings.dc3', [$training, 'personnel_id' => $person->id]) }}" target="_blank" title="Constancia DC-3"><i class="bi bi-printer"></i> DC-3</a>
                                @if($canEdit)
                                    <form method="POST" action="{{ route('trainings.attendees.destroy', [$training, $person]) }}" onsubmit="return confirm('¿Quitar a {{ $person->full_name }} de la capacitación?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Aún no hay asistentes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($canEdit && $candidates->isNotEmpty())
        <details style="margin-top:12px;" {{ $training->personnel->isEmpty() ? 'open' : '' }}>
            <summary style="cursor:pointer; color:#15803d; font-weight:600;"><i class="bi bi-plus-lg"></i> Agregar asistentes</summary>
            <form method="POST" action="{{ route('trainings.attendees.store', $training) }}" style="margin-top:10px;">
                @csrf
                <div class="filter-bar" style="margin-bottom:10px;">
                    <div class="filter-wide"><label>Filtrar la lista</label><input type="search" id="attendeeFilter" placeholder="Nombre, número, departamento o puesto"></div>
                    <div class="filter-actions"><button class="btn btn-primary" type="submit">Agregar seleccionados</button></div>
                </div>
                <div class="table-responsive" style="max-height:380px; overflow:auto; border:1px solid #e5e7eb; border-radius:12px;">
                    <table class="table table-sm align-middle" style="width:100%; margin:0;">
                        <thead style="position:sticky; top:0; background:#fff; z-index:1;"><tr><th style="width:36px;"><input type="checkbox" id="attendeeAll" title="Seleccionar visibles" aria-label="Seleccionar visibles"></th><th>Colaborador</th><th>Departamento</th><th>Puesto</th></tr></thead>
                        <tbody>
                            @foreach($candidates as $person)
                                <tr data-search="{{ mb_strtolower($person->employee_number.' '.$person->full_name.' '.$person->department.' '.$person->position) }}">
                                    <td><input type="checkbox" name="personnel_ids[]" value="{{ $person->id }}" aria-label="{{ $person->full_name }}"></td>
                                    <td>{{ $person->full_name }} <span class="text-soft">{{ $person->employee_number }}</span></td>
                                    <td>{{ $person->department ?: '—' }}</td>
                                    <td>{{ $person->position ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        </details>
    @endif
</div>

@if($canEdit)
    <div class="card">
        <details class="danger-zone">
            <summary>Eliminar capacitación</summary>
            <form method="POST" action="{{ route('trainings.destroy', $training) }}" onsubmit="return confirm('¿Eliminar la capacitación y su lista de asistentes?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Eliminar</button>
            </form>
        </details>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const rows = () => Array.from(document.querySelectorAll('tr[data-search]'));
        document.getElementById('attendeeFilter')?.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            rows().forEach(row => { row.hidden = term !== '' && ! row.dataset.search.includes(term); });
        });
        const all = document.getElementById('attendeeAll');
        all?.addEventListener('change', () => rows().filter(row => ! row.hidden).forEach(row => { row.querySelector('input').checked = all.checked; }));
    })();
</script>
@endpush
