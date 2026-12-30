@extends('layouts.app')

@push('head')<style>.pay-cols { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px; }</style>@endpush

@section('content')
@include('payroll.tabs')
@php($canCalc = $run->isDraft() && auth()->user()->canPerform('nominas', 'calcular'))
<div class="card">
    <div class="page-head">
        <div><h2>{{ $slip->name }}</h2><p>{{ $slip->employee_number }} · {{ $slip->position }} · {{ $slip->unit }}</p></div>
        <div class="page-actions">
            <a class="btn btn-sm btn-secondary" href="{{ route('payroll.show', $run) }}"><i class="bi bi-arrow-left"></i> {{ $run->folio }}</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.receipts', [$run, 'recibo' => $slip->id]) }}"><i class="bi bi-printer"></i> Recibo</a>
        </div>
    </div>
    @foreach($slip->warnings ?? [] as $warning)<div class="error">{{ $warning }}</div>@endforeach
    <div class="stat-grid">
        <div class="stat-tile"><small>Sueldo diario</small><strong>${{ number_format($slip->daily_salary, 2) }}</strong></div>
        <div class="stat-tile"><small>SBC</small><strong>${{ number_format($slip->sbc, 2) }}</strong></div>
        <div class="stat-tile"><small>Días pagados</small><strong>{{ round($slip->days_paid, 2) }}</strong></div>
        <div class="stat-tile"><small>Gravado para ISR</small><strong>${{ number_format($slip->taxable, 2) }}</strong></div>
        <div class="stat-tile"><small>Subsidio aplicado</small><strong>${{ number_format($slip->subsidy, 2) }}</strong></div>
    </div>
    @include('payroll.slip-table')
</div>
@if($canCalc)
<div class="card">
    <h3 class="section-title"><i class="bi bi-plus-slash-minus"></i> Bonos y descuentos solo de esta nómina</h3>
    @foreach($slip->inputs['manual'] ?? [] as $i => $manual)
        <form method="POST" action="{{ route('payroll.slips.movement', [$run, $slip]) }}" class="btn-row">@csrf<input type="hidden" name="remove" value="{{ $i }}">
            <span>{{ $conceptNames[$manual['concept_id']] ?? 'Concepto' }}: ${{ number_format($manual['amount'], 2) }}</span><button class="btn btn-sm btn-link text-danger p-0" type="submit">Quitar</button></form>
    @endforeach
    <form method="POST" action="{{ route('payroll.slips.movement', [$run, $slip]) }}" style="margin-top:10px;">
        @csrf
        <div class="form-grid">
            <div><label for="concept_id">Concepto *</label><select id="concept_id" name="concept_id" required><option value="">Selecciona una opción</option>
                @foreach($concepts->groupBy('kind') as $kind => $group)<optgroup label="{{ \App\Models\PayrollConcept::KINDS[$kind] }}">@foreach($group as $concept)<option value="{{ $concept->id }}" @selected((int) old('concept_id') === $concept->id)>{{ $concept->name }}</option>@endforeach</optgroup>@endforeach</select></div>
            <div><label for="amount">Importe *</label><input type="number" id="amount" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required></div>
        </div>
        <span class="form-hint">Para algo que se repite cada nómina usa «Bonos y descuentos fijos».</span>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Agregar</button></div>
    </form>
    <form method="POST" action="{{ route('payroll.slips.destroy', [$run, $slip]) }}" onsubmit="return confirm('¿Quitar a este trabajador de la nómina?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit">Quitar de esta nómina</button></form>
</div>
@endif
@endsection
