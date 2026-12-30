@extends('layouts.app')

@section('content')
@include('payroll.tabs')
<div class="card">
    <h3 class="section-title"><i class="bi bi-arrow-repeat"></i> Nuevo bono o descuento fijo</h3>
    <form method="POST" action="{{ route('payroll.recurrings.store') }}">
        @csrf
        <div class="form-grid">
            <div><label for="personnel_id">Trabajador *</label><select id="personnel_id" name="personnel_id" class="searchable-select" data-placeholder="Nombre o número de empleado" required><option value="">Selecciona una opción</option>
                @foreach($people as $p)<option value="{{ $p->id }}" @selected((int) old('personnel_id') === $p->id)>{{ $p->employee_number ? $p->employee_number.' · ' : '' }}{{ $p->full_name }}</option>@endforeach</select></div>
            <div><label for="payroll_concept_id">Concepto *</label><select id="payroll_concept_id" name="payroll_concept_id" required><option value="">Selecciona una opción</option>
                @foreach($concepts->groupBy('kind') as $kind => $group)<optgroup label="{{ \App\Models\PayrollConcept::KINDS[$kind] }}">@foreach($group as $concept)<option value="{{ $concept->id }}" @selected((int) old('payroll_concept_id') === $concept->id)>{{ $concept->name }}</option>@endforeach</optgroup>@endforeach</select></div>
            <div><label for="amount">Importe por nómina *</label><input type="number" id="amount" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required></div>
            <div><label for="total">Total (préstamos)</label><input type="number" id="total" name="total" min="0.01" step="0.01" value="{{ old('total') }}"><span class="form-hint">Al cubrirlo deja de descontarse solo. Vacío: sin límite.</span></div>
            <div><label for="starts_on">Desde *</label><input type="date" id="starts_on" name="starts_on" value="{{ old('starts_on', today()->toDateString()) }}" required></div>
            <div><label for="ends_on">Hasta</label><input type="date" id="ends_on" name="ends_on" value="{{ old('ends_on') }}"></div>
            <div><label for="notes">Nota</label><input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button></div>
    </form>
</div>
<div class="card">
    <h3 class="section-title">Registrados</h3>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Trabajador</th><th>Concepto</th><th style="text-align:right;">Por nómina</th><th style="text-align:right;">Total</th><th style="text-align:right;">Aplicado</th><th style="text-align:right;">Saldo</th><th>Vigencia</th><th></th></tr></thead>
            <tbody>
                @forelse($recurrings as $r)
                    <tr>
                        <td>{{ $r->personnel->full_name }}@if($r->notes)<div class="text-soft">{{ $r->notes }}</div>@endif</td>
                        <td>{{ $r->concept->name }}<div class="text-soft">{{ \App\Models\PayrollConcept::KINDS[$r->concept->kind] }}</div></td>
                        <td style="text-align:right;">${{ number_format($r->amount, 2) }}</td>
                        <td style="text-align:right;">{{ $r->total === null ? '—' : '$'.number_format($r->total, 2) }}</td>
                        <td style="text-align:right;">${{ number_format((float) $r->applied, 2) }}</td>
                        <td style="text-align:right;">{{ $r->total === null ? '—' : '$'.number_format(max(0, $r->total - $r->applied), 2) }}</td>
                        <td>{{ $r->starts_on->format('d/m/Y') }}{{ $r->ends_on ? ' – '.$r->ends_on->format('d/m/Y') : '' }}</td>
                        <td><form method="POST" action="{{ route('payroll.recurrings.toggle', $r) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $r->active ? 'btn-outline-secondary' : 'btn-outline-primary' }}" type="submit">{{ $r->active ? 'Detener' : 'Reactivar' }}</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">Aún no hay bonos ni descuentos fijos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <span class="form-hint">«Aplicado» cuenta solo nóminas cerradas o pagadas.</span>
    {{ $recurrings->links() }}
</div>
@include('partials.searchable-select-scripts')
@endsection
