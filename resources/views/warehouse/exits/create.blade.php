@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Nuevo vale de salida</h2>
            <p style="margin:0; color:#6b7280;">Varios materiales en un mismo vale. Puedes usar el lector de código de barras.</p>
        </div>
        @if($costCenters->count() > 1)
            <form method="GET" action="{{ route('warehouse.exits.create') }}">
                <label>Almacén</label>
                <select name="cost_center_id" onchange="this.form.submit()">
                    @foreach($costCenters as $costCenter)
                        <option value="{{ $costCenter->id }}" @selected($costCenter->id === $selectedCostCenter->id)>{{ $costCenter->name }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <strong>{{ $selectedCostCenter->name }}</strong>
        @endif
    </div>


    <form method="POST" action="{{ route('warehouse.exits.store') }}" style="margin-top:14px;">
        @csrf
        <input type="hidden" name="cost_center_id" value="{{ $selectedCostCenter->id }}">

        @include('warehouse.partials.material-picker', ['materials' => $materials])

        <div class="grid grid-3" style="margin-top:16px;">
            <div>
                <label>Solicitante *</label>
                <input name="responsible" value="{{ old('responsible') }}" required maxlength="180">
            </div>
            <div>
                <label>Departamento</label>
                <input name="department" value="{{ old('department') }}" list="departmentOptions" maxlength="60">
                <datalist id="departmentOptions">@foreach($departments as $value)<option value="{{ $value }}">@endforeach</datalist>
            </div>
            <div>
                <label>Destino *</label>
                <input name="destination" value="{{ old('destination') }}" list="destinationOptions" required maxlength="180">
                <datalist id="destinationOptions">@foreach($destinations as $value)<option value="{{ $value }}">@endforeach</datalist>
            </div>
            <div>
                <label>Cuenta</label>
                <input name="account" value="{{ old('account') }}" list="accountOptions" maxlength="80">
                <datalist id="accountOptions">@foreach($accounts as $value)<option value="{{ $value }}">@endforeach</datalist>
            </div>
            <div>
                <label>Subcuenta</label>
                <input name="subaccount" value="{{ old('subaccount') }}" list="subaccountOptions" maxlength="80">
                <datalist id="subaccountOptions">@foreach($subaccounts as $value)<option value="{{ $value }}">@endforeach</datalist>
            </div>
            <div>
                <label>Equipo de destino</label>
                <input name="equipment" value="{{ old('equipment') }}" list="equipmentOptions" maxlength="60" placeholder="No aplica">
                <datalist id="equipmentOptions">@foreach($equipment as $value)<option value="{{ $value }}">@endforeach</datalist>
            </div>
            <div>
                <label>Turno</label>
                <select name="shift">
                    <option value="">Sin turno</option>
                    @foreach(\App\Models\WarehouseMaterialExit::SHIFTS as $shift)
                        <option value="{{ $shift }}" @selected(old('shift') === $shift)>{{ $shift }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Quién se lo lleva</label>
                <input name="carried_by" value="{{ old('carried_by') }}" maxlength="180" placeholder="El solicitante">
            </div>
            <div>
                <label>Fecha y hora *</label>
                <input type="datetime-local" name="exit_date" value="{{ old('exit_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div style="grid-column:1 / -1;">
                <label>Observaciones</label>
                <textarea name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div style="display:flex; gap:10px; margin-top:16px; flex-wrap:wrap;">
            <button class="btn btn-primary" type="submit"><i class="bi bi-receipt"></i> Generar vale</button>
            <a class="btn btn-secondary" href="{{ route('warehouse.movements', ['cost_center_id' => $selectedCostCenter->id]) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
