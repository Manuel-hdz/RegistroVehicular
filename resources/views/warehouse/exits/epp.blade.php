@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Entrega de EPP</h2>
            <p style="margin:0; color:#6b7280;">Elige al trabajador y el equipo de protección que recibe. Se descuenta del almacén y queda en su expediente.</p>
        </div>
        @if($costCenters->count() > 1)
            <form method="GET" action="{{ route('warehouse.epp.create') }}">
                <input type="hidden" name="personnel_id" value="{{ request('personnel_id') }}">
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

        <div class="grid grid-2">
            <div>
                <label for="personnel_id">Trabajador *</label>
                <select id="personnel_id" name="personnel_id" required>
                    <option value="">Elige al trabajador</option>
                    @foreach($personnel as $person)
                        <option value="{{ $person->id }}" @selected((string) old('personnel_id', request('personnel_id')) === (string) $person->id)>{{ $person->employee_number ? $person->employee_number.' · ' : '' }}{{ $person->full_name }}{{ $person->department ? ' · '.$person->department : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Fecha y hora *</label>
                <input type="datetime-local" name="exit_date" value="{{ old('exit_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
        </div>

        <div style="margin-top:16px;">
            @if($materials->isEmpty())
                <p style="color:#6b7280;">No hay EPP con existencia en este almacén.</p>
            @endif
            @include('warehouse.partials.material-picker', ['materials' => $materials])
            <small class="form-hint">
                @if($showAll)
                    Se muestra todo el material. <a href="{{ route('warehouse.epp.create', ['cost_center_id' => $selectedCostCenter->id, 'personnel_id' => request('personnel_id')]) }}">Ver solo EPP</a>
                @else
                    Solo material de las categorías de equipo de seguridad. <a href="{{ route('warehouse.epp.create', ['cost_center_id' => $selectedCostCenter->id, 'personnel_id' => request('personnel_id'), 'todos' => 1]) }}">Ver todo el material</a>
                @endif
            </small>
        </div>

        <div style="margin-top:12px;">
            <label>Observaciones</label>
            <textarea name="notes" rows="2" maxlength="1000" placeholder="Por ejemplo: reposición por desgaste">{{ old('notes') }}</textarea>
        </div>

        <div style="display:flex; gap:10px; margin-top:16px; flex-wrap:wrap;">
            <button class="btn btn-primary" type="submit"><i class="bi bi-shield-check"></i> Registrar entrega</button>
            <a class="btn btn-secondary" href="{{ route('warehouse.movements', ['cost_center_id' => $selectedCostCenter->id]) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
