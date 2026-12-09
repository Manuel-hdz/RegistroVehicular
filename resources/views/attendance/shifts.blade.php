@extends('layouts.app')

@section('content')
@include('attendance.partials.styles')
@php($days = \App\Models\WorkShift::DAYS)
<div class="card">
    <div class="at-head">
        <div>
            <h2>Turnos</h2>
            <p>Horario, tolerancia y días de descanso de cada turno. El turno asignado define retardos y faltas en Asistencia.</p>
        </div>
        @include('attendance.partials.tabs')
    </div>
    @if($unassigned)
        <p class="at-note"><i class="bi bi-info-circle"></i> {{ $unassigned }} colaboradores activos no tienen turno.</p>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle at-table" style="width:100%;">
            <thead><tr><th>Turno</th><th>Horario</th><th style="text-align:right;">Tolerancia</th><th>Descanso</th><th style="text-align:right;">Personas</th><th>Estado</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @foreach($shifts as $shift)
                    <tr>
                        <td><strong>{{ $shift->name }}</strong>@if($shift->notes)<div class="at-muted">{{ $shift->notes }}</div>@endif</td>
                        <td>{{ $shift->schedule_label }}{{ $shift->crossesMidnight() ? ' (termina al día siguiente)' : '' }}</td>
                        <td style="text-align:right;">{{ $shift->tolerance_minutes }} min</td>
                        <td>{{ collect($shift->restDays())->map(fn ($day) => $days[$day])->implode(', ') ?: 'Ninguno' }}</td>
                        <td style="text-align:right;">{{ $shift->personnel_count }}</td>
                        <td><span class="at-badge {{ $shift->active ? 'at-asistencia' : 'at-descanso' }}">{{ $shift->active ? 'Activo' : 'Inactivo' }}</span></td>
                        @if($canEdit)
                            <td style="text-align:right;"><button class="btn btn-sm btn-link" type="button" data-bs-toggle="collapse" data-bs-target="#shift{{ $shift->id }}">Editar</button></td>
                        @endif
                    </tr>
                    @if($canEdit)
                        <tr class="collapse" id="shift{{ $shift->id }}">
                            <td colspan="7" style="background:#f8fafc;">
                                @include('attendance.partials.shift-form', ['shift' => $shift])
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @if($canEdit)
        <details style="margin-top:10px;">
            <summary style="cursor:pointer; color:#15803d; font-weight:600;"><i class="bi bi-plus-lg"></i> Nuevo turno</summary>
            <div style="margin-top:10px;">@include('attendance.partials.shift-form', ['shift' => null])</div>
        </details>
    @endif
</div>

@if($canEdit)
    <div class="card">
        <h3 style="margin-top:0;">Asignar turno</h3>
        <form method="POST" action="{{ route('attendance.shifts.assign') }}">
            @csrf
            <div class="at-filters" style="margin-top:0;">
                <div>
                    <label>Turno</label>
                    <select name="work_shift_id">
                        <option value="">Quitar turno</option>
                        @foreach($shifts->where('active', true) as $shift)<option value="{{ $shift->id }}">{{ $shift->name }} ({{ $shift->schedule_label }})</option>@endforeach
                    </select>
                </div>
                <div>
                    <label>A todo el departamento</label>
                    <select name="department" id="assignDepartment">
                        <option value="">— o elige personas abajo —</option>
                        @foreach($departments as $value)<option value="{{ $value }}">{{ $value }}</option>@endforeach
                    </select>
                </div>
                <div><label>Filtrar la lista</label><input type="search" id="assignFilter" placeholder="Nombre, número o departamento"></div>
                <div><button class="btn btn-primary" type="submit" onclick="return confirm('¿Asignar el turno?');">Asignar</button></div>
            </div>
            <div class="table-responsive" style="max-height:420px; overflow:auto; margin-top:12px; border:1px solid #e5e7eb; border-radius:12px;">
                <table class="table table-sm align-middle at-table" style="width:100%; margin:0;">
                    <thead style="position:sticky; top:0; background:#fff; z-index:1;"><tr><th style="width:36px;"><input type="checkbox" id="assignAll" title="Seleccionar visibles"></th><th>Colaborador</th><th>Departamento</th><th>Turno actual</th></tr></thead>
                    <tbody>
                        @foreach($people as $person)
                            <tr data-search="{{ mb_strtolower($person->employee_number.' '.$person->full_name.' '.$person->department) }}">
                                <td><input type="checkbox" name="personnel_ids[]" value="{{ $person->id }}"></td>
                                <td>{{ $person->full_name }} <span class="at-muted">{{ $person->employee_number }}</span></td>
                                <td>{{ $person->department ?: '—' }}</td>
                                <td>{{ $person->workShift?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const filter = document.getElementById('assignFilter');
        const all = document.getElementById('assignAll');
        const rows = () => Array.from(document.querySelectorAll('tr[data-search]'));
        filter?.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            rows().forEach(row => { row.hidden = term !== '' && ! row.dataset.search.includes(term); });
        });
        all?.addEventListener('change', function () {
            rows().filter(row => ! row.hidden).forEach(row => { row.querySelector('input[type=checkbox]').checked = all.checked; });
        });
    })();
</script>
@endpush
