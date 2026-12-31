@extends('layouts.app')

@push('head')
<style>
    .equipment-toolbar {
        display: flex;
        justify-content: flex-end;
        gap: .5rem;
        flex-wrap: wrap;
        width: 100%;
    }
    .equipment-actions-header,
    .equipment-actions-cell {
        position: sticky;
        right: 0;
        z-index: 2;
        text-align: right;
        min-width: 210px;
    }
    .equipment-actions-header { background: #f6faf7; }
    .equipment-actions-cell { background: #ffffff; }
    tbody tr:nth-child(odd) .equipment-actions-cell { background: #fcfefd; }
    tbody tr:hover .equipment-actions-cell { background: #f3fbf6; }
    .equipment-actions-group {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: .45rem;
        flex-wrap: wrap;
    }
    @media (max-width: 768px) {
        .equipment-toolbar {
            justify-content: stretch;
        }
        .equipment-toolbar .btn {
            flex: 1;
        }
    }
</style>
@endpush

@php($cancelTarget = null)
@foreach($equipmentTypes as $typeKey => $typeLabel)
    @php($targetRecord = ($recordsByType[$typeKey] ?? collect())->first(fn ($item) => !$item->cancelled_at))
    @if($targetRecord)
        @php($cancelTarget = $targetRecord)
        @break
    @endif
@endforeach

@section('content')
<div class="card">
    <h2 style="margin:0;">Resguardos de Equipos</h2>
    <p style="margin:.6rem 0 0;">
        Aquí puedes registrar y consultar resguardos de laptops, celulares, lámparas y EPP.
        Flujo: registras el resguardo aquí, el sistema lo envía por correo al responsable para que lo firme en línea,
        y al firmar se guarda el formato firmado y se avisa a Sistemas por correo.
        Si no le llegó, reenvíalo desde su renglón. Si firma en papel, imprime el resguardo y sube el escaneado.
    </p>
</div>

@foreach($equipmentTypes as $type => $label)
    @php($typeRecords = $recordsByType[$type] ?? collect())
    @php($oldTypeSelected = old('equipment_type') === $type)
    <div class="card">
        <div class="split-head" style="margin-bottom:12px;">
            <div>
                <h3 style="margin:0;">Listado de {{ $label }}</h3>
                <small>Total registrados: {{ $typeRecords->count() }}</small>
            </div>
            <div class="equipment-toolbar">
                <a class="btn btn-secondary" href="{{ route('equipment-custodies.export.excel', ['type' => $type]) }}">
                    <i class="bi bi-file-earmark-excel"></i>Exportar Excel
                </a>
                <button
                    type="button"
                    class="btn btn-primary"
                    data-bs-toggle="collapse"
                    data-bs-target="#form-{{ $type }}"
                    aria-expanded="{{ $oldTypeSelected ? 'true' : 'false' }}"
                    aria-controls="form-{{ $type }}"
                >
                    Nuevo resguardo
                </button>
            </div>
        </div>

        <div class="collapse {{ $oldTypeSelected ? 'show' : '' }}" id="form-{{ $type }}">
            <form method="POST" action="{{ route('equipment-custodies.store') }}" class="grid grid-3" style="margin-bottom:16px;" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="equipment_type" value="{{ $type }}">

                <div>
                    <label for="brand-{{ $type }}">Marca</label>
                    <input id="brand-{{ $type }}" name="brand" value="{{ $oldTypeSelected ? old('brand') : '' }}" required>
                </div>
                <div>
                    <label for="model-{{ $type }}">Modelo</label>
                    <input id="model-{{ $type }}" name="model" value="{{ $oldTypeSelected ? old('model') : '' }}" required>
                </div>
                <div>
                    <label for="serial-{{ $type }}">Número de serie</label>
                    <input id="serial-{{ $type }}" name="serial_number" value="{{ $oldTypeSelected ? old('serial_number') : '' }}" required>
                </div>
                <div>
                    <label for="date-{{ $type }}">Fecha</label>
                    <input id="date-{{ $type }}" type="date" name="assigned_at" value="{{ $oldTypeSelected ? old('assigned_at') : '' }}" required>
                </div>
                <div>
                    <label for="personnel-{{ $type }}">Trabajador (de Personal)</label>
                    <select id="personnel-{{ $type }}" name="personnel_id" class="searchable-select" data-clearable data-placeholder="Nombre o número de empleado"
                        onchange="const o=this.selectedOptions[0], f=this.form; f.responsible.value=o.dataset.name||''; f.position.value=o.dataset.position||''; f.department.value=o.dataset.department||''; f.employee_number.value=o.dataset.number||'';">
                        <option value="">Captura manual</option>
                        @foreach($personnel as $person)
                            <option value="{{ $person->id }}" data-name="{{ $person->full_name }}" data-position="{{ $person->position }}" data-department="{{ $person->department }}" data-number="{{ $person->employee_number }}" @selected($oldTypeSelected && (string) old('personnel_id') === (string) $person->id)>{{ $person->employee_number ? $person->employee_number.' · ' : '' }}{{ $person->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="responsible-{{ $type }}">Responsable</label>
                    <input id="responsible-{{ $type }}" name="responsible" value="{{ $oldTypeSelected ? old('responsible') : '' }}" required>
                </div>
                <div>
                    <label>Encargado de sistemas que lo registro</label>
                    <input value="{{ $registeredByDefault }}" readonly>
                </div>
                <div>
                    <label for="position-{{ $type }}">Puesto</label>
                    <input id="position-{{ $type }}" name="position" value="{{ $oldTypeSelected ? old('position') : '' }}">
                </div>
                <div>
                    <label for="department-{{ $type }}">Departamento</label>
                    <input id="department-{{ $type }}" name="department" value="{{ $oldTypeSelected ? old('department') : '' }}">
                </div>
                <div>
                    <label for="employee-{{ $type }}">No. de empleado</label>
                    <input id="employee-{{ $type }}" name="employee_number" value="{{ $oldTypeSelected ? old('employee_number') : '' }}">
                </div>
                <div>
                    <label for="condition-{{ $type }}">Estado físico</label>
                    <select id="condition-{{ $type }}" name="physical_condition">
                        @foreach(\App\Models\EquipmentCustody::CONDITIONS as $condition)
                            <option value="{{ $condition }}" @selected(($oldTypeSelected ? old('physical_condition') : 'Bueno') === $condition)>{{ $condition }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="grid-column: 1/-1;">
                    <label for="accessories-{{ $type }}">Accesorios</label>
                    <textarea id="accessories-{{ $type }}" name="accessories" placeholder="Ejemplo: cargador, mochila, mouse...">{{ $oldTypeSelected ? old('accessories') : '' }}</textarea>
                </div>
                <div style="grid-column: 1/-1;">
                    <label for="observations-{{ $type }}">Observaciones</label>
                    <textarea id="observations-{{ $type }}" name="observations">{{ $oldTypeSelected ? old('observations') : '' }}</textarea>
                </div>
                <div style="grid-column: 1/-1;">
                    <label>Firma del encargado de sistemas (opcional)</label>
                    <canvas data-sign-pad style="width:100%; max-width:420px; height:140px; border:1px dashed #94a3b8; border-radius:6px; touch-action:none; display:block; background:#fff;"></canvas>
                    <input type="hidden" name="systems_signature" data-sign-value>
                    <button type="button" class="btn btn-secondary btn-sm" data-sign-clear style="margin-top:6px;">Borrar firma</button>
                </div>
                <div>
                    <label for="physical_record-{{ $type }}">Resguardo físico (PDF o imagen)</label>
                    <input id="physical_record-{{ $type }}" type="file" name="physical_record" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div style="grid-column: span 2;">
                    <label for="email-{{ $type }}">Correo para notificación</label>
                    <input
                        id="email-{{ $type }}"
                        type="email"
                        name="notification_email"
                        data-directory-email
                        value="{{ $oldTypeSelected ? old('notification_email') : '' }}"
                        placeholder="correo@empresa.com"
                    >
                    <small>Escribe un nombre o correo y elige del directorio, o captura otro. Se le envía el resguardo para que lo firme en línea.</small>
                </div>
                <div class="form-actions" style="grid-column:1/-1; margin-top:4px;">
                    <button class="btn btn-primary" type="submit">Registrar resguardo</button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle" style="width:100%;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Número de serie</th>
                        <th>Accesorios</th>
                        <th>Fecha</th>
                        <th>Responsable</th>
                        <th>Registro sistemas</th>
                        <th>Correo notificación</th>
                        <th class="equipment-actions-header">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($typeRecords as $record)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $record->brand }}</td>
                            <td>{{ $record->model }}</td>
                            <td>{{ $record->serial_number }}</td>
                            <td>{{ $record->accessories ?: '-' }}</td>
                            <td>{{ optional($record->assigned_at)->format('d/m/Y') }}</td>
                            <td>{{ $record->responsible }}</td>
                            <td>{{ $record->registered_by_username }}</td>
                            <td>
                                {{ $record->notification_email ?: '-' }}
                                @if($record->signed_at)
                                    <br><span class="badge text-bg-success">Firmado {{ $record->signed_at->format('d/m/Y') }}</span>
                                @elseif($record->physical_record_path)
                                    <br><span class="badge text-bg-success">Escaneado</span>
                                @elseif($record->notification_email && !$record->cancelled_at)
                                    <br><span class="badge text-bg-warning">Pendiente de firma</span>
                                @endif
                            </td>
                            <td class="equipment-actions-cell">
                                <div class="equipment-actions-group">
                                    <a class="btn btn-secondary btn-sm btn-icon" href="{{ route('equipment-custodies.document', $record) }}" target="_blank" title="Ver resguardo digital" aria-label="Ver resguardo digital">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </a>
                                    @if($record->physical_record_path)
                                        <a
                                            class="btn btn-secondary btn-sm btn-icon"
                                            href="{{ route('equipment-custodies.physical-record', $record) }}"
                                            target="_blank"
                                            title="Ver resguardo físico"
                                            aria-label="Ver resguardo físico"
                                        >
                                            <i class="bi bi-paperclip"></i>
                                        </a>
                                    @endif
                                    @if(!$record->cancelled_at && !$record->signed_at)
                                        @php($sendLabel = $record->notification_email ? 'Reenviar a firma por correo' : 'Enviar a firma por correo')
                                        @php($scanLabel = $record->physical_record_path ? 'Reemplazar resguardo escaneado' : 'Subir resguardo escaneado')
                                        <button type="button" class="btn btn-secondary btn-sm btn-icon" title="{{ $sendLabel }}" aria-label="{{ $sendLabel }}"
                                            data-custody-open="resendCustodyBackdrop" data-url="{{ route('equipment-custodies.resend', $record) }}"
                                            data-name="No. {{ $record->folio() }} · {{ $record->responsible }}" data-email="{{ $record->notification_email }}">
                                            <i class="bi bi-envelope-arrow-up"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm btn-icon" title="{{ $scanLabel }}" aria-label="{{ $scanLabel }}"
                                            data-custody-open="scanCustodyBackdrop" data-url="{{ route('equipment-custodies.physical-record.store', $record) }}"
                                            data-name="No. {{ $record->folio() }} · {{ $record->responsible }}">
                                            <i class="bi bi-upload"></i>
                                        </button>
                                    @endif

                                @if(!$record->cancelled_at)
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-cancel-trigger
                                        data-cancel-url="{{ route('equipment-custodies.cancel', $record) }}"
                                        data-cancel-brand="{{ $record->brand }}"
                                        data-cancel-model="{{ $record->model }}"
                                        data-cancel-serial="{{ $record->serial_number }}"
                                    >
                                        Cancelar
                                    </button>
                                @else
                                    <button type="button" class="btn btn-secondary btn-sm" disabled>
                                        Cancelado
                                    </button>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">No hay resguardos de {{ strtolower($label) }} registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endforeach

@include('partials.directory-emails')
<div class="backdrop" id="resendCustodyBackdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="resendCustodyTitle">
    <form class="modal" method="POST">
        @csrf
        <header>
            <strong id="resendCustodyTitle">Enviar a firma por correo</strong>
            <button class="close-x" type="button" aria-label="Cerrar" data-custody-close>×</button>
        </header>
        <div class="content">
            <p style="margin:0 0 12px;">Resguardo <strong data-custody-name></strong></p>
            <label for="resend_email">Correo del responsable</label>
            <input id="resend_email" type="email" name="notification_email" data-directory-email maxlength="190" placeholder="correo@empresa.com" required>
            <small>Escribe un nombre o correo y elige del directorio, o captura otro. Si cambias el correo, el enlace enviado antes deja de servir.</small>
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="button" data-custody-close>No, volver</button>
            <button class="btn btn-primary" type="submit">Enviar a firma</button>
        </div>
    </form>
</div>

<div class="backdrop" id="scanCustodyBackdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="scanCustodyTitle">
    <form class="modal" method="POST" enctype="multipart/form-data">
        @csrf
        <header>
            <strong id="scanCustodyTitle">Subir resguardo escaneado</strong>
            <button class="close-x" type="button" aria-label="Cerrar" data-custody-close>×</button>
        </header>
        <div class="content">
            <p style="margin:0 0 12px;">Resguardo <strong data-custody-name></strong></p>
            <label for="scan_file">Resguardo firmado en papel</label>
            <input id="scan_file" type="file" name="physical_record" accept=".pdf,.jpg,.jpeg,.png" required>
            <small>PDF, JPG o PNG de hasta 10 MB.</small>
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="button" data-custody-close>No, volver</button>
            <button class="btn btn-primary" type="submit">Guardar escaneado</button>
        </div>
    </form>
</div>

@if($cancelTarget)
    <div class="backdrop" id="cancelCustodyBackdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="cancelCustodyTitle">
        <div class="modal" role="document">
            <header>
                <strong id="cancelCustodyTitle">Confirmar cancelación</strong>
                <button class="close-x" type="button" aria-label="Cerrar" id="btnCloseCancelCustody">×</button>
            </header>
            <div class="content">
                <p style="margin:0;">
                    Se cancelará el resguardo de <strong id="cancelCustodyEquipment">{{ $cancelTarget->brand }} {{ $cancelTarget->model }}</strong>
                    con serie <strong id="cancelCustodySerial">{{ $cancelTarget->serial_number }}</strong>.
                    Este movimiento guardará automáticamente el usuario que confirma y la fecha.
                </p>
            </div>
            <div class="actions">
                <button class="btn btn-secondary" type="button" id="btnCancelCustodyNo">No, volver</button>
                <form method="POST" action="{{ route('equipment-custodies.cancel', $cancelTarget) }}" id="cancelCustodyForm">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-primary" type="submit">Sí, cancelar resguardo</button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@include('partials.searchable-select-scripts')
@push('scripts')
@include('equipment-custodies.partials.sign-pad-script')
<script>
    document.querySelectorAll('[data-custody-open]').forEach(button => button.addEventListener('click', () => {
        const backdrop = document.getElementById(button.dataset.custodyOpen), form = backdrop.querySelector('form');
        form.reset();
        form.action = button.dataset.url;
        backdrop.querySelector('[data-custody-name]').textContent = button.dataset.name;
        if (form.notification_email) form.notification_email.value = button.dataset.email;
        backdrop.setAttribute('aria-hidden', 'false');
        form.querySelector('input:not([type=hidden])').focus();
    }));
    ['resendCustodyBackdrop', 'scanCustodyBackdrop'].map(id => document.getElementById(id)).forEach(backdrop => {
        const close = () => backdrop.setAttribute('aria-hidden', 'true');
        backdrop.addEventListener('click', event => { if (event.target === backdrop || event.target.closest('[data-custody-close]')) close(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    });
</script>
<script>
    (function () {
        const backdrop = document.getElementById('cancelCustodyBackdrop');
        const closeBtn = document.getElementById('btnCloseCancelCustody');
        const noBtn = document.getElementById('btnCancelCustodyNo');
        const equipment = document.getElementById('cancelCustodyEquipment');
        const serial = document.getElementById('cancelCustodySerial');
        const form = document.getElementById('cancelCustodyForm');
        const triggerButtons = document.querySelectorAll('[data-cancel-trigger]');

        if (!backdrop || !form || triggerButtons.length === 0) {
            return;
        }

        function open() {
            backdrop.setAttribute('aria-hidden', 'false');
        }

        function close() {
            backdrop.setAttribute('aria-hidden', 'true');
        }

        triggerButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const brand = button.getAttribute('data-cancel-brand') || '';
                const model = button.getAttribute('data-cancel-model') || '';
                const serialValue = button.getAttribute('data-cancel-serial') || '';
                const action = button.getAttribute('data-cancel-url') || '';

                if (equipment) equipment.textContent = (brand + ' ' + model).trim();
                if (serial) serial.textContent = serialValue;
                if (action) form.setAttribute('action', action);

                open();
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', close);
        if (noBtn) noBtn.addEventListener('click', close);
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) {
                close();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
            }
        });
    })();
</script>
@endpush
