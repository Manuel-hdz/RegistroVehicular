@extends('layouts.app')

@section('content')
@php($activities = old('activities', $repair->activities->map(fn ($a) => $a->only(['system', 'application', 'description']))->all() ?: [['description' => '']]))
@php($partRows = old('parts', $repair->parts->map(fn ($p) => ['id' => $p->id, 'qty' => $p->pivot->quantity])->all() ?: [['id' => '', 'qty' => 1]]))
@php($mechanicRows = old('mechanics', $repair->mechanics->map(fn ($m) => ['id' => $m->id, 'hours' => (float) $m->pivot->hours])->all() ?: [['id' => '', 'hours' => 1]]))
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $repair->exists ? 'Editar orden '.($repair->folio ?? '#'.$repair->id) : 'Nueva orden de trabajo' }}</h2>
            <p>{{ $repair->exists ? 'Los cambios no alteran el estado de la orden.' : 'El folio se asigna al guardar. La orden queda abierta hasta que la cierres desde su ficha.' }}</p>
        </div>
    </div>
    <form method="POST" action="{{ $repair->exists ? route('repairs.update', $repair) : route('repairs.store') }}">
        @csrf
        @if($repair->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-clipboard2-pulse"></i> Orden</h3>
            <div class="form-grid">
                <div class="span-2">
                    <label for="vehicleSelect">Equipo *</label>
                    <select name="vehicle_id" id="vehicleSelect" class="searchable-select" data-placeholder="Buscar equipo..." required>
                        <option value="">Seleccione…</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}" @selected((string) old('vehicle_id', $repair->vehicle_id) === (string) $v->id)>{{ $v->identifier }}{{ $v->unit_name ? ' · '.$v->unit_name : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type">Tipo *</label>
                    <select name="type" id="type" required>
                        @foreach(\App\Models\Repair::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('type', $repair->type) === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="span-2" id="planField">
                    <label for="plan">Gama del servicio *</label>
                    <select name="maintenance_plan_id" id="plan">
                        <option value="">Seleccione…</option>
                        @foreach($plans->groupBy('family') as $family => $familyPlans)
                            <optgroup label="{{ $family }}">
                                @foreach($familyPlans as $plan)<option value="{{ $plan->id }}" @selected((string) old('maintenance_plan_id', $repair->maintenance_plan_id) === (string) $plan->id)>{{ $plan->name }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <span class="form-hint">Al cerrar la orden se registra el servicio en el tablero de preventivo.</span>
                </div>
                <div><label for="started_at">Inicio *</label><input type="datetime-local" id="started_at" name="started_at" value="{{ old('started_at', $repair->started_at?->format('Y-m-d\TH:i')) }}" required></div>
                <div>
                    <label for="shift">Turno</label>
                    <select name="shift" id="shift">
                        <option value="">—</option>
                        @foreach(\App\Models\Repair::SHIFTS as $key => $label)<option value="{{ $key }}" @selected(old('shift', $repair->shift) === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div><label for="meter_reading">Horómetro / odómetro</label><input type="number" step="0.1" min="0" id="meter_reading" name="meter_reading" value="{{ old('meter_reading', $repair->meter_reading) }}"></div>
                <div><label for="reported_by">Reportó (operador)</label><input id="reported_by" name="reported_by" value="{{ old('reported_by', $repair->reported_by) }}" maxlength="120"></div>
                <div class="span-2"><label for="reported_issue">Falla reportada</label><input id="reported_issue" name="reported_issue" value="{{ old('reported_issue', $repair->reported_issue) }}" maxlength="1000" placeholder="Qué presenta el equipo"></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-wrench"></i> Actividades</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;" id="activitiesTable">
                    <thead><tr><th style="width:20%;">Sistema</th><th style="width:20%;">Aplicación</th><th>Descripción del trabajo</th><th></th></tr></thead>
                    <tbody>
                        @foreach($activities as $i => $a)
                            <tr>
                                <td><input name="activities[{{ $i }}][system]" value="{{ $a['system'] ?? '' }}" maxlength="120" aria-label="Sistema" placeholder="Motor, frenos…" list="systemsList"></td>
                                <td><input name="activities[{{ $i }}][application]" value="{{ $a['application'] ?? '' }}" maxlength="120" aria-label="Aplicación"></td>
                                <td><textarea name="activities[{{ $i }}][description]" rows="2" maxlength="1000" aria-label="Descripción">{{ $a['description'] ?? '' }}</textarea></td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <datalist id="systemsList">
                @foreach(['MOTOR', 'TRANSMISION', 'HIDRAULICO', 'ELECTRICO', 'FRENOS', 'SUSPENSION', 'DIRECCION', 'ENFRIAMIENTO', 'NEUMATICO', 'CARROCERIA', 'LUBRICACION'] as $system)<option value="{{ $system }}">@endforeach
            </datalist>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="activitiesTable"><i class="bi bi-plus-lg"></i> Agregar actividad</button>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-people"></i> Mano de obra y refacciones</h3>
            <div class="grid grid-2">
                <div>
                    <table class="table table-sm align-middle" style="width:100%;" id="mechanicsTable">
                        <thead><tr><th>Mecánico</th><th style="width:110px;">Horas</th><th></th></tr></thead>
                        <tbody>
                            @foreach($mechanicRows as $i => $row)
                                <tr>
                                    <td><select name="mechanics[{{ $i }}][id]" aria-label="Mecánico">
                                        <option value="">—</option>
                                        @foreach($mechanics as $m)<option value="{{ $m->id }}" @selected((string) ($row['id'] ?? '') === (string) $m->id)>{{ $m->personnel?->full_name ?? $m->name }} (${{ number_format($m->hourlyCost(), 2) }}/h)</option>@endforeach
                                    </select></td>
                                    <td><input type="number" step="0.25" min="0" name="mechanics[{{ $i }}][hours]" value="{{ $row['hours'] ?? 1 }}" aria-label="Horas"></td>
                                    <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="mechanicsTable"><i class="bi bi-plus-lg"></i> Agregar mecánico</button>
                </div>
                <div>
                    <table class="table table-sm align-middle" style="width:100%;" id="partsTable">
                        <thead><tr><th>Refacción</th><th style="width:110px;">Cantidad</th><th></th></tr></thead>
                        <tbody>
                            @foreach($partRows as $i => $row)
                                <tr>
                                    <td><select name="parts[{{ $i }}][id]" aria-label="Refacción">
                                        <option value="">—</option>
                                        @foreach($parts as $p)<option value="{{ $p->id }}" @selected((string) ($row['id'] ?? '') === (string) $p->id)>{{ $p->name }} (${{ number_format($p->unit_cost, 2) }})</option>@endforeach
                                    </select></td>
                                    <td><input type="number" min="1" name="parts[{{ $i }}][qty]" value="{{ $row['qty'] ?? 1 }}" aria-label="Cantidad"></td>
                                    <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="partsTable"><i class="bi bi-plus-lg"></i> Agregar refacción</button>
                </div>
            </div>
            <div style="margin-top:14px;"><label for="notes">Observaciones</label><textarea id="notes" name="notes" maxlength="2000" rows="2">{{ old('notes', $repair->notes) }}</textarea></div>
        </section>

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $repair->exists ? route('repairs.show', $repair) : route('repairs.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')

@push('scripts')
<script>
    (function () {
        // Agrega una fila copiando la última y renumerando el índice de los nombres.
        document.querySelectorAll('[data-add-row]').forEach(button => button.addEventListener('click', () => {
            const body = document.querySelector('#' + button.dataset.addRow + ' tbody');
            const row = body.lastElementChild.cloneNode(true);
            const index = body.children.length;
            row.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(/\[\d+\]/, '[' + index + ']');
                field.value = field.type === 'number' ? 1 : '';
            });
            body.appendChild(row);
        }));
        document.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-row]');
            if (! button) return;
            const body = button.closest('tbody');
            if (body.children.length > 1) button.closest('tr').remove();
            else button.closest('tr').querySelectorAll('input, textarea, select').forEach(field => { field.value = field.type === 'number' ? 1 : ''; });
        });
        const type = document.getElementById('type');
        const planField = document.getElementById('planField');
        const toggle = () => { planField.hidden = type.value !== 'preventivo'; };
        type.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endpush
