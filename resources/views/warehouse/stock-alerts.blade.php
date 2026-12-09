@extends('layouts.app')

@section('content')
@php($qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Mínimos y máximos</h2>
            <p style="margin:0; color:#6b7280;">Materiales en o por debajo de su mínimo en <strong>{{ $selectedCostCenter->name }}</strong>. Selecciona los que quieras pedir y genera la requisición de reposición.</p>
        </div>
        <span class="badge {{ $alertCount ? 'text-bg-danger' : 'text-bg-success' }}" style="font-size:1rem;">{{ $alertCount }} {{ $alertCount === 1 ? 'alerta' : 'alertas' }}</span>
    </div>

    <form method="GET" action="{{ route('warehouse.stock-alerts') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Almacén</label>
            <select name="cost_center_id" onchange="this.form.submit()">
                @foreach($costCenters as $costCenter)
                    <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Mostrar</label>
            <select name="ver" onchange="this.form.submit()">
                <option value="alertas" @selected($onlyAlerts)>Solo en o bajo el mínimo</option>
                <option value="todos" @selected(! $onlyAlerts)>Todos los materiales del almacén</option>
            </select>
        </div>
        <div>
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Clave o nombre">
        </div>
        <div style="grid-column:1 / -1;">
            <label style="display:flex; gap:6px; align-items:center; margin:0;">
                <input type="checkbox" name="sin_movimiento" value="1" @checked($withInactive) onchange="this.form.submit()" style="width:auto;">
                Incluir materiales sin existencia y sin movimiento en los últimos 12 meses
            </label>
        </div>
    </form>
</div>

<div class="card" style="margin-top:12px;">
    <form method="POST" action="{{ route('warehouse.stock-alerts.requisition') }}" id="replenishForm">
        @csrf
        <input type="hidden" name="cost_center_id" value="{{ $selectedCostCenter->id }}">
    </form>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    @if($canManage)<th style="width:36px;"><input type="checkbox" id="selectAll" style="width:auto;" title="Seleccionar alertas"></th>@endif
                    <th>Clave</th><th>Material</th>
                    <th style="text-align:right;">Existencia</th>
                    <th style="width:{{ $canManage ? '120px' : 'auto' }};">Mínimo</th>
                    <th style="width:{{ $canManage ? '120px' : 'auto' }};">Máximo</th>
                    @if($canManage)<th></th>@endif
                    <th>En requisición</th>
                    @if($canManage)<th style="width:120px;">A pedir</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr @if($row['alert']) style="background:#fef2f2;" @endif>
                        @if($canManage)
                            <td><input type="checkbox" form="replenishForm" name="items[{{ $row['id'] }}][selected]" value="1" class="pick" data-alert="{{ $row['alert'] ? 1 : 0 }}" style="width:auto;"></td>
                        @endif
                        <td>{{ $row['clave'] }}</td>
                        <td><a href="{{ route('warehouse.material-card', $row['id']) }}">{{ $row['name'] }}</a></td>
                        <td style="text-align:right; {{ $row['alert'] ? 'color:#b91c1c; font-weight:800;' : '' }}">{{ $qty($row['stock']) }} {{ $row['unit'] }}</td>
                        @if($canManage)
                            <td><input type="number" step="0.01" min="0" name="min_quantity" form="level-{{ $row['id'] }}" value="{{ $row['min'] }}"></td>
                            <td><input type="number" step="0.01" min="0" name="max_quantity" form="level-{{ $row['id'] }}" value="{{ $row['max'] }}"></td>
                            <td><button class="btn btn-sm btn-outline-secondary" type="submit" form="level-{{ $row['id'] }}" title="Guardar mínimo y máximo"><i class="bi bi-save"></i></button></td>
                        @else
                            <td>{{ $qty($row['min']) }}</td>
                            <td>{{ $qty($row['max']) }}</td>
                        @endif
                        <td>{{ implode(', ', $row['requisitions']) ?: '—' }}</td>
                        @if($canManage)
                            <td><input type="number" step="0.01" min="0" form="replenishForm" name="items[{{ $row['id'] }}][quantity]" value="{{ $row['alert'] ? $row['suggested'] : '' }}"></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9" style="color:#6b7280;">{{ $onlyAlerts ? 'Ningún material está en o por debajo de su mínimo.' : 'Sin materiales.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}

    @if($canManage)
        @foreach($rows as $row)
            <form id="level-{{ $row['id'] }}" method="POST" action="{{ route('warehouse.stock-levels.update', $row['id']) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="cost_center_id" value="{{ $selectedCostCenter->id }}">
            </form>
        @endforeach

        <div style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-top:14px;">
            <div>
                <label>Prioridad</label>
                <select name="priority" form="replenishForm">
                    @foreach(\App\Models\Requisition::PRIORITIES as $value => $label)
                        <option value="{{ $value }}" @selected($value === 'media')>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit" form="replenishForm"><i class="bi bi-cart-plus"></i> Generar requisición con lo seleccionado</button>
        </div>
        <p class="warehouse-history-meta" style="margin-top:6px;">La cantidad sugerida completa hasta el máximo. Si un material ya está en una requisición abierta, aparece su folio.</p>
    @endif
</div>

@if($canManage)
<script>
document.getElementById('selectAll')?.addEventListener('change', function (event) {
    document.querySelectorAll('.pick').forEach(function (box) { if (box.dataset.alert === '1') box.checked = event.target.checked; });
});
</script>
@endif
@endsection
