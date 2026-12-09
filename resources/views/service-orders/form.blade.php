@extends('layouts.app')

@section('content')
@php($so = \App\Models\ServiceOrder::class)
@php($date = fn ($field) => old($field, $order->{$field}?->format('Y-m-d')))
@php($activities = old('activities', $order->activities->map(fn ($a) => $a->only(['vehicle_id', 'system', 'application', 'description']))->all() ?: [['vehicle_id' => null]]))
@php($materials = old('materials', $order->materials->map(fn ($m) => ['description' => $m->description, 'quantity' => (float) $m->quantity])->all()))
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $order->exists ? 'Editar orden '.$order->folio : 'Nueva orden de servicio externo' }}</h2>
            <p>{{ $order->exists ? 'Los costos se capturan al complementar la orden.' : 'El folio se asigna al guardar. Los costos se capturan al complementar la orden.' }}</p>
        </div>
    </div>
    <form method="POST" action="{{ $order->exists ? route('service-orders.update', $order) : route('service-orders.store') }}">
        @csrf
        @if($order->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-file-earmark-text"></i> Orden</h3>
            <div class="form-grid">
                <div>
                    <label>Departamento *</label>
                    <select name="department" required>
                        @foreach($so::DEPARTMENTS as $key => $label)<option value="{{ $key }}" @selected(old('department', $order->department) === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label>Clasificación *</label>
                    <select name="classification" required>
                        @foreach($so::CLASSIFICATIONS as $key => $label)<option value="{{ $key }}" @selected(old('classification', $order->classification) === $key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div><label>Fecha *</label><input type="date" name="created_on" value="{{ $date('created_on') }}" required></div>
                <div class="span-2">
                    <label>Proveedor *</label>
                    <select name="supplier_id" class="searchable-select" id="supplierSelect" data-placeholder="Buscar proveedor...">
                        <option value="">Otro (escribir el nombre)</option>
                        @foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $order->supplier_id) === (string) $supplier->id)>{{ $supplier->business_name }}</option>@endforeach
                    </select>
                </div>
                <div><label>Fecha de envío</label><input type="date" name="sent_on" value="{{ $date('sent_on') }}"></div>
                <div class="span-2" id="supplierNameField"><label>Nombre del proveedor (si no está en el catálogo)</label><input name="supplier_name" value="{{ old('supplier_name', $order->supplier_id ? '' : $order->supplier_name) }}" maxlength="200"></div>
                <div><label>Solicitó</label><input name="requested_by" value="{{ old('requested_by', $order->requested_by) }}" maxlength="120"></div>
                <div><label>Autorizó</label><input name="authorized_by" value="{{ old('authorized_by', $order->authorized_by) }}" maxlength="120"></div>
                <div class="span-2"><label>Notas</label><input name="notes" value="{{ old('notes', $order->notes) }}" maxlength="2000"></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-wrench"></i> Trabajos a realizar</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;" id="activitiesTable">
                    <thead><tr><th style="width:22%;">Equipo</th><th style="width:16%;">Sistema</th><th style="width:16%;">Aplicación</th><th>Descripción del trabajo *</th><th></th></tr></thead>
                    <tbody>
                        @foreach($activities as $i => $activity)
                            <tr>
                                <td>
                                    <select name="activities[{{ $i }}][vehicle_id]" aria-label="Equipo">
                                        <option value="">Sin equipo</option>
                                        @foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected((string) ($activity['vehicle_id'] ?? '') === (string) $vehicle->id)>{{ $vehicle->identifier }}{{ $vehicle->unit_name ? ' · '.$vehicle->unit_name : '' }}</option>@endforeach
                                    </select>
                                </td>
                                <td><input name="activities[{{ $i }}][system]" value="{{ $activity['system'] ?? '' }}" maxlength="120" aria-label="Sistema" placeholder="Motor, hidráulico…"></td>
                                <td><input name="activities[{{ $i }}][application]" value="{{ $activity['application'] ?? '' }}" maxlength="120" aria-label="Aplicación"></td>
                                <td><textarea name="activities[{{ $i }}][description]" rows="2" maxlength="2000" aria-label="Descripción">{{ $activity['description'] ?? '' }}</textarea></td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="activitiesTable"><i class="bi bi-plus-lg"></i> Agregar trabajo</button>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-box-seam"></i> Materiales que lleva el proveedor <span class="text-soft" style="font-weight:400; font-size:.9rem;">(opcional)</span></h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;" id="materialsTable">
                    <thead><tr><th>Descripción</th><th style="width:140px;">Cantidad</th><th></th></tr></thead>
                    <tbody>
                        @foreach($materials ?: [['description' => '', 'quantity' => 1]] as $i => $material)
                            <tr>
                                <td><input name="materials[{{ $i }}][description]" value="{{ $material['description'] ?? '' }}" maxlength="250" aria-label="Material"></td>
                                <td><input type="number" name="materials[{{ $i }}][quantity]" value="{{ $material['quantity'] ?? 1 }}" min="0.01" step="0.01" aria-label="Cantidad"></td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="materialsTable"><i class="bi bi-plus-lg"></i> Agregar material</button>
        </section>

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $order->exists ? route('service-orders.show', $order) : route('service-orders.index') }}">Cancelar</a>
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
            const last = body.lastElementChild;
            const row = last.cloneNode(true);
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
        const supplier = document.getElementById('supplierSelect');
        const nameField = document.getElementById('supplierNameField');
        const toggle = () => { nameField.hidden = supplier.value !== ''; };
        supplier?.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endpush
