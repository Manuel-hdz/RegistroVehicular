@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Etiquetas con código de barras</h2>
            <p style="margin:0; color:#6b7280;">Agrega los materiales y la cantidad de etiquetas de cada uno. El código es el código de barras del material o, si no tiene, su clave.</p>
        </div>
        @if($costCenters->count() > 1)
            <form method="GET" action="{{ route('warehouse.labels') }}">
                <label>Almacén</label>
                <select name="cost_center_id" onchange="this.form.submit()">
                    @foreach($costCenters as $costCenter)
                        <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <form method="GET" action="{{ route('warehouse.labels') }}" target="_blank" style="margin-top:14px;">
        @include('warehouse.partials.material-picker', ['materials' => $materials])
        <p class="warehouse-history-meta">En "Cantidad" va el número de etiquetas.</p>
        <button class="btn btn-primary" type="submit"><i class="bi bi-printer"></i> Ver etiquetas para imprimir</button>
    </form>
</div>
@endsection
