@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Nuevo traspaso</h2>
            <p style="margin:0; color:#6b7280;">El material sale de <strong>{{ $selectedCostCenter->name }}</strong> y queda en tránsito hasta que el almacén de destino lo reciba.</p>
        </div>
        @if($costCenters->count() > 1)
            <form method="GET" action="{{ route('warehouse.transfers.create') }}">
                <label>Almacén de origen</label>
                <select name="cost_center_id" onchange="this.form.submit()">
                    @foreach($costCenters as $costCenter)
                        <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>


    <form method="POST" action="{{ route('warehouse.transfers.store') }}" style="margin-top:14px;">
        @csrf
        <input type="hidden" name="cost_center_id" value="{{ $selectedCostCenter->id }}">
        <div class="grid grid-3">
            <div>
                <label>Almacén de destino *</label>
                <select name="destination_cost_center_id" required>
                    <option value="">Selecciona</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}" @selected((int) old('destination_cost_center_id') === $destination->id)>{{ $destination->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Quién lo lleva</label>
                <input name="carried_by" value="{{ old('carried_by') }}" maxlength="180">
            </div>
            <div>
                <label>Fecha y hora de envío *</label>
                <input type="datetime-local" name="sent_at" value="{{ old('sent_at', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
        </div>

        <div style="margin-top:16px;">
            @include('warehouse.partials.material-picker', ['materials' => $materials])
        </div>

        <div style="margin-top:12px;">
            <label>Observaciones</label>
            <textarea name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
        </div>

        <div style="display:flex; gap:10px; margin-top:16px; flex-wrap:wrap;">
            <button class="btn btn-primary" type="submit"><i class="bi bi-truck"></i> Enviar traspaso</button>
            <a class="btn btn-secondary" href="{{ route('warehouse.transfers.index', ['cost_center_id' => $selectedCostCenter->id]) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
