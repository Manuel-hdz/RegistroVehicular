@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Inventario físico</h2>
    <p style="margin:0; color:#6b7280;">Abre un conteo, captura lo que hay físicamente (en pantalla o con CSV) y el administrador de Almacén aplica los ajustes.</p>

    <form method="GET" action="{{ route('warehouse.counts.index') }}" style="margin-top:14px; max-width:320px;">
        <label>Almacén</label>
        <select name="cost_center_id" onchange="this.form.submit()">
            @foreach($costCenters as $costCenter)
                <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
            @endforeach
        </select>
    </form>

    @if($canCount)
        <form method="POST" action="{{ route('warehouse.counts.store') }}" class="grid grid-3" style="margin-top:14px; border-top:1px solid #e5e7eb; padding-top:14px;">
            @csrf
            <input type="hidden" name="cost_center_id" value="{{ $selectedCostCenter->id }}">
            <div>
                <label>Descripción</label>
                <input name="description" maxlength="180" placeholder="Ej. Inventario de cierre de mes">
            </div>
            <div>
                <label>Categoría</label>
                <select name="category">
                    <option value="">Todo el almacén</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}">{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex; flex-direction:column; justify-content:flex-end; gap:6px;">
                <label style="display:flex; gap:6px; align-items:center; margin:0;"><input type="checkbox" name="include_zero" value="1" style="width:auto;"> Incluir materiales con existencia en cero</label>
                <button class="btn btn-primary" type="submit"><i class="bi bi-clipboard-check"></i> Abrir conteo</button>
            </div>
        </form>
    @endif
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Abierto</th><th>Descripción</th><th>Categoría</th><th>Avance</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                @forelse($counts as $count)
                    <tr>
                        <td><strong>{{ $count->folio }}</strong></td>
                        <td>{{ $count->created_at->format('d/m/Y') }} · {{ $count->startedBy?->name }}</td>
                        <td>{{ $count->description }}</td>
                        <td>{{ $count->category ?: 'Todo' }}</td>
                        <td>{{ $count->counted_count }} de {{ $count->lines_count }}</td>
                        <td><span class="badge {{ $count->isCounting() ? 'text-bg-warning' : ($count->status === 'applied' ? 'text-bg-success' : 'text-bg-secondary') }}">{{ $count->status_label }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('warehouse.counts.show', $count) }}">{{ $count->isCounting() ? 'Capturar' : 'Ver' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:#6b7280;">Sin conteos en este almacén.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $counts->links() }}
</div>
@endsection
