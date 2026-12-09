@extends('layouts.app')

@section('content')
@php($badge = fn ($status) => match ($status) { 'in_transit' => 'text-bg-warning', 'received' => 'text-bg-success', 'received_with_difference' => 'text-bg-danger', default => 'text-bg-secondary' })
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Traspasos entre almacenes</h2>
            <p style="margin:0; color:#6b7280;">El material sale del almacén de origen al enviarse y entra al de destino cuando éste lo recibe.</p>
        </div>
        @if(auth()->user()->canPerform('almacen', 'salidas'))
            <a class="btn btn-primary" href="{{ route('warehouse.transfers.create', ['cost_center_id' => $selectedCostCenter->id]) }}"><i class="bi bi-truck"></i> Nuevo traspaso</a>
        @endif
    </div>
    <form method="GET" action="{{ route('warehouse.transfers.index') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Almacén</label>
            <select name="cost_center_id" onchange="this.form.submit()">
                @foreach($costCenters as $costCenter)
                    <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Estado</label>
            <select name="status" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach(\App\Models\WarehouseTransfer::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@foreach(['incoming' => ['Por recibir y recibidos en '.$selectedCostCenter->name, 'Origen'], 'outgoing' => ['Enviados desde '.$selectedCostCenter->name, 'Destino']] as $key => [$title, $otherLabel])
    <div class="card" style="margin-top:12px;">
        <h3 style="margin:0 0 10px;">{{ $title }}</h3>
        <div class="table-responsive">
            <table class="table table-striped align-middle" style="width:100%">
                <thead><tr><th>Folio</th><th>Enviado</th><th>{{ $otherLabel }}</th><th>Materiales</th><th>Lleva</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @forelse($$key as $transfer)
                        <tr>
                            <td><strong>{{ $transfer->folio }}</strong></td>
                            <td>{{ $transfer->sent_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $key === 'incoming' ? $transfer->origin->name : $transfer->destination->name }}</td>
                            <td>{{ $transfer->items_count }}</td>
                            <td>{{ $transfer->carried_by }}</td>
                            <td><span class="badge {{ $badge($transfer->status) }}">{{ $transfer->status_label }}</span></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('warehouse.transfers.show', $transfer) }}">{{ $key === 'incoming' && $transfer->isInTransit() ? 'Recibir' : 'Ver' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="color:#6b7280;">Sin traspasos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $$key->links() }}
    </div>
@endforeach
@endsection
