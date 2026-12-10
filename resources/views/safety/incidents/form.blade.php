@extends('layouts.app')

@php($actions = old('actions', $incident->actions->map(fn ($a) => ['id' => $a->id, 'action' => $a->action, 'responsible' => $a->responsible, 'due_on' => $a->due_on?->toDateString()])->all() ?: [['action' => '']]))

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $incident->exists ? 'Editar informe '.$incident->folio : 'Nuevo informe de accidente o incidente' }}</h2>
            <p>El folio se asigna al guardar.</p>
        </div>
    </div>

    <form method="POST" action="{{ $incident->exists ? route('safety.incidents.update', $incident) : route('safety.incidents.store') }}">
        @csrf
        @if($incident->exists) @method('PUT') @endif

        <section class="form-section">
            <h3><i class="bi bi-exclamation-octagon"></i> Qué pasó</h3>
            <div class="form-grid">
                <div>
                    <label for="type">Tipo *</label>
                    <select id="type" name="type" required>@foreach(\App\Models\SafetyIncident::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('type', $incident->type) === $key)>{{ $label }}</option>@endforeach</select>
                </div>
                <div><label for="occurred_at">Fecha y hora *</label><input type="datetime-local" id="occurred_at" name="occurred_at" value="{{ old('occurred_at', $incident->occurred_at?->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" required></div>
                <div>
                    <label for="shift">Turno</label>
                    <select id="shift" name="shift"><option value="">—</option>@foreach(\App\Models\Repair::SHIFTS as $key => $label)<option value="{{ $key }}" @selected(old('shift', $incident->shift) === $key)>{{ $label }}</option>@endforeach</select>
                </div>
                <div><label for="area">Área</label><input id="area" name="area" value="{{ old('area', $incident->area) }}" maxlength="80"></div>
                <div><label for="place">Lugar exacto</label><input id="place" name="place" value="{{ old('place', $incident->place) }}" maxlength="120"></div>
                <div>
                    <label for="vehicleSelect">Equipo involucrado</label>
                    <select id="vehicleSelect" name="vehicle_id" class="searchable-select" data-placeholder="Buscar equipo...">
                        <option value="">Ninguno</option>
                        @foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((string) old('vehicle_id', $incident->vehicle_id) === (string) $v->id)>{{ $v->identifier }}{{ $v->unit_name ? ' · '.$v->unit_name : '' }}</option>@endforeach
                    </select>
                </div>
                <div style="grid-column:1 / -1;"><label for="description">Descripción *</label><textarea id="description" name="description" rows="3" maxlength="5000" required>{{ old('description', $incident->description) }}</textarea></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-person-exclamation"></i> Persona involucrada</h3>
            <div class="form-grid">
                <div><label for="injured_name">Nombre</label><input id="injured_name" name="injured_name" value="{{ old('injured_name', $incident->injured_name) }}" maxlength="120"></div>
                <div><label for="injured_position">Puesto</label><input id="injured_position" name="injured_position" value="{{ old('injured_position', $incident->injured_position) }}" maxlength="120"></div>
                <div style="grid-column:1 / -1;"><label for="activity">Actividad que realizaba</label><input id="activity" name="activity" value="{{ old('activity', $incident->activity) }}" maxlength="300"></div>
                <div style="grid-column:1 / -1;"><label for="injury">Lesión</label><textarea id="injury" name="injury" rows="2" maxlength="2000">{{ old('injury', $incident->injury) }}</textarea></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-search"></i> Análisis</h3>
            <div class="form-grid">
                <div style="grid-column:1 / -1;"><label for="causes">Causas (por qué pasó, actos y condiciones inseguras)</label><textarea id="causes" name="causes" rows="3" maxlength="5000">{{ old('causes', $incident->causes) }}</textarea></div>
                <div><label for="reported_by">Informó</label><input id="reported_by" name="reported_by" value="{{ old('reported_by', $incident->reported_by) }}" maxlength="120"></div>
                <div style="grid-column:1 / -1;"><label for="notes">Observaciones</label><textarea id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes', $incident->notes) }}</textarea></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-list-check"></i> Acciones preventivas y correctivas</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;" id="actionsTable">
                    <thead><tr><th>Acción</th><th style="width:22%;">Responsable</th><th style="width:150px;">Fecha compromiso</th><th></th></tr></thead>
                    <tbody>
                        @foreach($actions as $i => $a)
                            <tr>
                                <td><input type="hidden" name="actions[{{ $i }}][id]" value="{{ $a['id'] ?? '' }}"><input name="actions[{{ $i }}][action]" value="{{ $a['action'] ?? '' }}" maxlength="500" aria-label="Acción"></td>
                                <td><input name="actions[{{ $i }}][responsible]" value="{{ $a['responsible'] ?? '' }}" maxlength="120" aria-label="Responsable"></td>
                                <td><input type="date" name="actions[{{ $i }}][due_on]" value="{{ $a['due_on'] ?? '' }}" aria-label="Fecha compromiso"></td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="actionsTable"><i class="bi bi-plus-lg"></i> Agregar acción</button>
        </section>

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $incident->exists ? route('safety.incidents.show', $incident) : route('safety.incidents.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')
@include('partials.row-repeater-script')
