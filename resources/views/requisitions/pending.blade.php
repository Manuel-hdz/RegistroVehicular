@extends('layouts.app')

@php
    $badgeStyles = [
        'pending' => 'background:#fff4cc; color:#8a6500;',
        'reviewing' => 'background:#dbeafe; color:#1d4ed8;',
        'approved' => 'background:#dcfce7; color:#166534;',
        'in_process' => 'background:#e0f2fe; color:#0369a1;',
        'in_transit' => 'background:#ffedd5; color:#c2410c;',
        'purchased' => 'background:#ede9fe; color:#6d28d9;',
        'delivered' => 'background:#dbeafe; color:#1d4ed8;',
        'cancelled' => 'background:#fee2e2; color:#b91c1c;',
        'rejected' => 'background:#fee2e2; color:#b91c1c;',
    ];
@endphp

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Pendientes</h2>
            <p>Solicitudes registradas desde el formulario público de requisiciones.</p>
            @if(!$canManageRequisitionItems && !$canManageRequisitionStatus)
                <p>Vista compartida en modo consulta. Solo Compras y Almacén pueden editar.</p>
            @endif
        </div>
        <div class="page-actions">
            <a href="{{ route('requisitions.create') }}" class="btn btn-secondary"><i class="bi bi-box-arrow-up-right"></i> Abrir formulario</a>
            <form method="GET" action="{{ route('requisitions.pending') }}" style="margin:0;">
                <select name="status" onchange="this.form.submit()" aria-label="Estatus" style="min-width:190px;">
                    <option value="">Todos los estatus</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
</div>

@forelse($requisitions as $requisition)
    <div class="card">
        <div class="split-head" style="margin-bottom:14px;">
            <div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h3 style="margin:0;">{{ $requisition->folio }}</h3>
                    <span class="pill" style="{{ $badgeStyles[$requisition->status] ?? '' }}">{{ $requisition->status_label }}</span>
                    @if($requisition->priority === 'urgente')
                        <span class="pill pill-danger">Urgente</span>
                    @endif
                    @if($requisition->legacy_source)
                        <span class="pill">SISAD</span>
                    @endif
                </div>
                <p style="margin:8px 0 0; color:#4b5563;">
                    Solicitante: <strong>{{ $requisition->requester_name }}</strong>
                    @if($requisition->department)
                        · Departamento: <strong>{{ ucfirst($requisition->department) }}</strong>
                    @endif
                    · Centro de costos: <strong>{{ $requisition->costCenter?->code }} - {{ $requisition->costCenter?->name }}</strong>
                    · Fecha: {{ optional($requisition->requested_on ?? $requisition->created_at)->format('d/m/Y') }}
                    · Prioridad: <strong>{{ $requisition->priority_label }}</strong>
                </p>
                @if($requisition->justification)
                    <p style="margin:6px 0 0; color:#4b5563;">Justificación: {{ $requisition->justification }}</p>
                @endif
                @if($requisition->authorizedBy && $requisition->authorizedBy->id !== $requisition->requested_by_user_id)
                    <p style="margin:6px 0 0; color:#166534;">Autorizó: {{ $requisition->authorizedBy->name }}</p>
                @endif
            </div>
            <div style="padding:10px 14px; border-radius:12px; background:#f7faf8; border:1px solid #dbe7df; text-align:center; flex:0 1 240px;">
                <div style="font-size:28px; font-weight:800; color:#0f5132; line-height:1;">{{ $requisition->items->count() }}</div>
                <div style="color:#6b7280;">materiales solicitados</div>
                @if($requisition->purchaseOrders->isNotEmpty())
                    <div style="margin-top:6px; font-size:.85rem;">
                        Pedidos:
                        @foreach($requisition->purchaseOrders as $purchaseOrder)
                            <a href="{{ route('purchase-orders.show', $purchaseOrder) }}" style="{{ $purchaseOrder->status === 'cancelled' ? 'text-decoration:line-through;' : '' }}">{{ $purchaseOrder->folio }}</a>
                        @endforeach
                    </div>
                @endif
                @if(auth()->user()->canPerform('compras'))
                    <a class="btn btn-sm btn-secondary" style="margin-top:8px;" href="{{ route('quotations.index', $requisition) }}"><i class="bi bi-columns-gap me-1"></i>Cotizaciones{{ $requisition->quotations_count ? ' ('.$requisition->quotations_count.')' : '' }}</a>
                @endif
                @if($canCreatePurchaseOrders && ! $requisition->isFinalStatus())
                    <a class="btn btn-sm btn-primary" style="margin-top:8px;" href="{{ route('purchase-orders.create', ['requisicion' => $requisition->id]) }}">
                        <i class="bi bi-receipt me-1"></i>Generar pedido
                    </a>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Material</th>
                        <th>Cantidad</th>
                        <th>Equipo destino / aplicación</th>
                        <th>Justificación</th>
                        <th>Estado</th>
                        <th>Encargado</th>
                        <th>En almacén</th>
                        @if(auth()->user()?->canDeleteAnyRecord())<th>Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($requisition->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->material_name }}</td>
                            <td>{{ number_format((float) $item->quantity, 2) }} {{ $item->unit }}</td>
                            <td>
                                {{ $item->equipmentVehicle?->identifier ?: ($item->legacy_equipment ?: 'Sin equipo específico') }}
                                {{ $item->equipmentVehicle?->plate ? ' / '.$item->equipmentVehicle->plate : '' }}
                                @if($item->application)<div style="color:#6b7280; font-size:.85rem;">{{ $item->application }}</div>@endif
                            </td>
                            <td>{{ $item->justification ?: 'Sin justificación' }}</td>
                            <td>{{ $item->status_label }}</td>
                            <td>
                                @if($canManageRequisitionItems)
                                    <form method="POST" action="{{ route('requisitions.items.checks', $item) }}" class="item-check-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status_context" value="{{ $selectedStatus }}">
                                        <input type="hidden" name="field" value="is_ordered">
                                        <input type="hidden" name="value" value="{{ $item->is_ordered ? 0 : 1 }}">
                                        <label style="display:inline-flex; align-items:center; gap:8px; margin:0; font-size:.9rem; text-transform:none; letter-spacing:0; color:#203129; font-weight:700;">
                                            <input
                                                type="checkbox"
                                                class="item-check-toggle"
                                                data-confirm-check="Ya fue encargado este material?"
                                                {{ $item->is_ordered ? 'checked' : '' }}
                                            >
                                            <span>{{ $item->is_ordered ? 'Si' : 'No' }}</span>
                                        </label>
                                    </form>
                                @else
                                    <span style="display:inline-flex; align-items:center; gap:8px; padding:6px 10px; border-radius:999px; background:#f3f4f6; color:#374151; font-weight:700;">
                                        <i class="bi {{ $item->is_ordered ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                        <span>{{ $item->is_ordered ? 'Si' : 'No' }}</span>
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($canManageRequisitionItems)
                                    <form method="POST" action="{{ route('requisitions.items.checks', $item) }}" class="item-check-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status_context" value="{{ $selectedStatus }}">
                                        <input type="hidden" name="field" value="is_in_storage">
                                        <input type="hidden" name="value" value="{{ $item->is_in_storage ? 0 : 1 }}">
                                        <label style="display:inline-flex; align-items:center; gap:8px; margin:0; font-size:.9rem; text-transform:none; letter-spacing:0; color:#203129; font-weight:700;">
                                            <input
                                                type="checkbox"
                                                class="item-check-toggle"
                                                data-confirm-check="¿Este material ya se encuentra en almacén?"
                                                {{ $item->is_in_storage ? 'checked' : '' }}
                                            >
                                            <span>{{ $item->is_in_storage ? 'Si' : 'No' }}</span>
                                        </label>
                                    </form>
                                @else
                                    <span style="display:inline-flex; align-items:center; gap:8px; padding:6px 10px; border-radius:999px; background:#f3f4f6; color:#374151; font-weight:700;">
                                        <i class="bi {{ $item->is_in_storage ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                                        <span>{{ $item->is_in_storage ? 'Si' : 'No' }}</span>
                                    </span>
                                @endif
                            </td>
                            @if(auth()->user()?->canDeleteAnyRecord())<td>@include('partials.delete-record', ['deletableRecord' => $item])</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px;">
            @if($requisition->isFinalStatus())
                <div
                    style="padding:14px 16px; border-radius:18px; font-weight:800; text-align:center; {{ $requisition->status === 'delivered' ? 'background:#dbeafe; color:#1d4ed8;' : 'background:#fee2e2; color:#b91c1c;' }}"
                >
                    {{ $requisition->status_label }}
                </div>
            @elseif($canManageRequisitionStatus)
                <form method="POST" action="{{ route('requisitions.status', $requisition) }}" class="requisition-status-form" data-requisition-status-form>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status_context" value="{{ $selectedStatus }}">
                    <div class="filter-bar" style="margin:0;">
                        <div class="filter-wide">
                            <label>Estatus general</label>
                            <select name="status">
                                @foreach($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected($requisition->status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar estatus</button>
                        </div>
                    </div>
                </form>
            @else
                <div style="display:flex; justify-content:flex-end;">
                    <div style="padding:14px 16px; border-radius:18px; font-weight:800; text-align:center; min-width:220px; {{ $badgeStyles[$requisition->status] ?? 'background:#e5e7eb; color:#374151;' }}">
                        {{ $requisition->status_label }}
                    </div>
                </div>
            @endif
        </div>

        @if(auth()->user()?->canDeleteAnyRecord())
            <details class="danger-zone" style="margin-top:14px;">
                <summary>Eliminar requisición</summary>
                <div>@include('partials.delete-record', ['deletableRecord' => $requisition])</div>
            </details>
        @endif
    </div>
@empty
    <div class="card">
        <h3 style="margin-top:0;">Sin registros</h3>
        <p class="text-soft" style="margin-bottom:0;">No hay solicitudes para el filtro seleccionado.</p>
    </div>
@endforelse

<div class="card" style="padding-top:12px; padding-bottom:12px;">
    {{ $requisitions->links() }}
</div>

<div class="backdrop" id="requisitionStatusBackdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="requisitionStatusTitle">
    <div class="modal" role="document">
        <header>
            <strong id="requisitionStatusTitle">Confirmar cambio</strong>
            <button class="close-x" type="button" aria-label="Cerrar" id="btnCloseRequisitionStatus">×</button>
        </header>
        <div class="content" id="requisitionStatusMessage">
            Confirma el cambio de estatus.
        </div>
        <div class="actions">
            <button class="btn btn-secondary" type="button" id="btnCancelRequisitionStatus">Cancelar</button>
            <button class="btn btn-primary" type="button" id="btnConfirmRequisitionStatus">Confirmar</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('.item-check-toggle').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                var form = checkbox.closest('.item-check-form');
                if (!form) {
                    return;
                }

                if (checkbox.checked) {
                    var message = checkbox.dataset.confirmCheck || '¿Confirmar acción?';
                    if (!window.confirm(message)) {
                        checkbox.checked = false;
                        return;
                    }
                }

                form.submit();
            });
        });
    })();

    (function () {
        var backdrop = document.getElementById('requisitionStatusBackdrop');
        var message = document.getElementById('requisitionStatusMessage');
        var closeButton = document.getElementById('btnCloseRequisitionStatus');
        var cancelButton = document.getElementById('btnCancelRequisitionStatus');
        var confirmButton = document.getElementById('btnConfirmRequisitionStatus');
        var activeForm = null;

        if (!backdrop || !message || !confirmButton) {
            return;
        }

        function closeModal() {
            backdrop.setAttribute('aria-hidden', 'true');
            activeForm = null;
        }

        document.querySelectorAll('[data-requisition-status-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var statusField = form.querySelector('select[name="status"]');
                if (!statusField) {
                    return;
                }

                if (statusField.value !== 'delivered' && statusField.value !== 'cancelled') {
                    return;
                }

                event.preventDefault();
                activeForm = form;
                message.textContent = statusField.value === 'delivered'
                    ? 'Esta requisición será marcada como entregada. ¿Deseas continuar?'
                    : 'Esta requisición será marcada como cancelada. ¿Deseas continuar?';
                backdrop.setAttribute('aria-hidden', 'false');
            });
        });

        confirmButton.addEventListener('click', function () {
            if (!activeForm) {
                closeModal();
                return;
            }

            var formToSubmit = activeForm;
            closeModal();
            HTMLFormElement.prototype.submit.call(formToSubmit);
        });

        if (closeButton) {
            closeButton.addEventListener('click', closeModal);
        }

        if (cancelButton) {
            cancelButton.addEventListener('click', closeModal);
        }

        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && backdrop.getAttribute('aria-hidden') === 'false') {
                closeModal();
            }
        });
    })();
</script>
@endpush
