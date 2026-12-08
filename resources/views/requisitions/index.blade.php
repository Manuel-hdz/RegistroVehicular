@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">Requisiciones</h2>
            <p style="margin:0; color:#6b7280;">
                {{ auth()->user()->isSystemsUser() ? 'Todas las requisiciones.' : 'Requisiciones de tu departamento.' }}
                @if($awaitingCount > 0)
                    <strong style="color:#b45309;">{{ $awaitingCount }} por autorizar.</strong>
                @endif
            </p>
        </div>
        <a href="{{ route('requisitions.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Nueva requisición</a>
    </div>

    <form method="GET" action="{{ route('requisitions.index') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Estado</label>
            <select name="status" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Folio, solicitante o material">
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Buscar</button>
        </div>
    </form>
</div>

@forelse($requisitions as $requisition)
    <div class="card" style="margin-top:12px;">
        <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <div>
                <h3 style="margin:0;">
                    {{ $requisition->folio }}
                    <span class="badge" style="background:#eef4f0; color:#173629; border:1px solid #cfe0d6; font-size:.8rem;">{{ $requisition->status_label }}</span>
                    <span class="badge" style="background:{{ $requisition->priority === 'urgente' ? '#fde8e8' : '#f3f4f6' }}; color:#374151; font-size:.8rem;">{{ $requisition->priority_label }}</span>
                    @if($requisition->legacy_source)
                        <span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.75rem;">SISAD</span>
                    @endif
                </h3>
                <div style="color:#4b5563; margin-top:4px;">
                    {{ optional($requisition->requested_on)->format('d/m/Y') }}
                    · Solicitante: <strong>{{ $requisition->requester_name }}</strong>
                    @if($requisition->prepared_by_name && $requisition->prepared_by_name !== $requisition->requester_name)
                        · Elaboró: {{ $requisition->prepared_by_name }}
                    @endif
                    · {{ ucwords((string) $requisition->department) }}
                    · Centro: {{ $requisition->costCenter?->code }}
                </div>
                @if($requisition->justification)
                    <div style="margin-top:6px;">{{ $requisition->justification }}</div>
                @endif
                @if($requisition->authorization_comment)
                    <div style="margin-top:6px; color:#6b7280;">
                        {{ $requisition->status === \App\Models\Requisition::STATUS_REJECTED ? 'Motivo' : 'Comentario de autorización' }}:
                        {{ $requisition->authorization_comment }}
                        @if($requisition->authorizedBy) ({{ $requisition->authorizedBy->name }}) @endif
                    </div>
                @endif
                @if($requisition->purchasing_comment)
                    <div style="margin-top:6px; color:#6b7280;">Compras: {{ $requisition->purchasing_comment }}</div>
                @endif
            </div>

            @if($requisition->canBeAuthorizedBy(auth()->user()))
                <div style="display:flex; flex-direction:column; gap:8px; min-width:260px;">
                    <form method="POST" action="{{ route('requisitions.authorize', $requisition) }}" style="margin:0; display:flex; gap:6px;">
                        @csrf
                        @method('PATCH')
                        <input name="authorization_comment" placeholder="Comentario (opcional)" maxlength="255">
                        <button class="btn btn-primary" type="submit">Autorizar</button>
                    </form>
                    <form method="POST" action="{{ route('requisitions.reject', $requisition) }}" style="margin:0; display:flex; gap:6px;">
                        @csrf
                        @method('PATCH')
                        <input name="authorization_comment" placeholder="Motivo" maxlength="255" required>
                        <button class="btn btn-danger" type="submit" style="color:#fff;">No autorizar</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="table-responsive" style="margin-top:10px;">
            <table class="table table-sm align-middle" style="width:100%;">
                <thead>
                    <tr><th>#</th><th>Material</th><th>Cantidad</th><th>Aplicación</th><th>Equipo</th><th>Estado</th></tr>
                </thead>
                <tbody>
                    @foreach($requisition->items as $item)
                        <tr>
                            <td>{{ $item->line_number ?? $loop->iteration }}</td>
                            <td>{{ $item->material_name }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }} {{ $item->unit }}</td>
                            <td>{{ $item->application }}</td>
                            <td>{{ $item->equipmentVehicle?->identifier ?? $item->legacy_equipment }}</td>
                            <td>{{ $item->status_label }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="card" style="margin-top:12px;"><p class="text-muted" style="margin:0;">No hay requisiciones con estos filtros.</p></div>
@endforelse

<div style="margin-top:12px;">{{ $requisitions->links() }}</div>
@endsection
