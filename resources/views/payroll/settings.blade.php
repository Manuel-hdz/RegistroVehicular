@extends('layouts.app')

@section('content')
@include('payroll.tabs')
<div class="card">
    <h2>Valores del año</h2>
    <p class="text-soft">Cada nómina usa el renglón vigente en su fecha de pago. En enero cambian el salario mínimo y el subsidio; el 1 de febrero, la UMA.</p>
    <div class="table-responsive"><table class="table table-striped align-middle" style="width:100%;">
        <thead><tr><th>Desde</th><th>UMA</th><th>Salario mínimo</th><th>Subsidio</th><th>Tope del subsidio</th><th>Prima de riesgo</th><th>Imp. sobre nómina</th><th>Prima vacacional</th><th>Aguinaldo</th><th>Séptimo día</th><th>Hora extra</th></tr></thead>
        <tbody>@foreach($parameters as $p)<tr><td>{{ $p->effective_on->format('d/m/Y') }}@if($p->is($current)) <span class="pill pill-ok">Vigente</span>@endif</td><td>${{ number_format($p->uma, 2) }}</td><td>${{ number_format($p->minimum_wage, 2) }}</td><td>{{ $p->subsidy_percent }}% UMA</td><td>${{ number_format($p->subsidy_limit, 2) }}</td>
            <td>{{ $p->risk_premium === null ? 'Falta' : $p->risk_premium.'%' }}</td><td>{{ $p->state_tax_percent === null ? 'Falta' : $p->state_tax_percent.'%' }}</td><td>{{ $p->vacation_bonus_percent }}%</td><td>{{ $p->aguinaldo_days }} días</td><td>{{ $p->seventh_day ? 'Se descuenta proporcional' : 'No se descuenta' }}</td><td>{{ $p->overtime_day_hours ? 'Diario ÷ '.$p->overtime_day_hours.' h' : 'Según jornada' }}</td></tr>@endforeach</tbody>
    </table></div>
    <details style="margin-top:14px;" @if($errors->any()) open @endif>
        <summary><strong>Capturar o corregir valores</strong></summary>
        <form method="POST" action="{{ route('payroll.parameters.store') }}" style="margin-top:12px;">
            @csrf
            @php($last = $parameters->first())
            <div class="form-grid">
                <div><label for="effective_on">Vigente desde *</label><input type="date" id="effective_on" name="effective_on" value="{{ old('effective_on') }}" required></div>
                @foreach(['uma' => 'UMA diaria *', 'minimum_wage' => 'Salario mínimo diario *', 'subsidy_percent' => 'Subsidio al empleo (% de la UMA mensual) *', 'subsidy_limit' => 'Tope de ingreso mensual para subsidio *', 'risk_premium' => 'Prima de riesgo de trabajo (%)', 'state_tax_percent' => 'Impuesto estatal sobre nómina (%)', 'vacation_bonus_percent' => 'Prima vacacional (%) *', 'aguinaldo_days' => 'Días de aguinaldo *', 'overtime_day_hours' => 'Horas para el valor de la hora extra'] as $field => $label)
                    <div><label for="{{ $field }}">{{ $label }}</label><input type="number" id="{{ $field }}" name="{{ $field }}" min="0" step="any" value="{{ old($field, $last->$field) }}" @required(str_ends_with($label, '*'))></div>
                @endforeach
            </div>
            <label class="btn-row" style="margin:12px 0 0;"><input type="checkbox" name="seventh_day" value="1" @checked($last->seventh_day)> Cada falta descuenta también su parte del séptimo día</label>
            <span class="form-hint">Con una fecha que ya existe se corrige ese renglón. «Horas para el valor de la hora extra» vacío usa la jornada del expediente, como el SISAD.</span>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar valores</button></div>
        </form>
    </details>
</div>
<div class="card">
    <h2>Conceptos</h2>
    <p class="text-soft">Bonos y descuentos que captura RH. Sueldo, vacaciones, horas extra, primas, ISR, IMSS, INFONAVIT y pensión los pone el cálculo.</p>
    <div class="table-responsive"><table class="table align-middle" style="width:100%;">
        <thead><tr><th>Nombre</th><th>Tipo</th><th>Clave SAT</th><th>Grava ISR</th><th>Integra SBC</th><th>Activo</th><th></th></tr></thead>
        <tbody>
            @foreach($concepts as $concept)
                <tr>
                    <td><form id="concept-{{ $concept->id }}" method="POST" action="{{ route('payroll.concepts.update', $concept) }}">@csrf @method('PUT')</form><input form="concept-{{ $concept->id }}" name="name" value="{{ $concept->name }}" maxlength="80" required aria-label="Nombre"></td>
                    <td>{{ \App\Models\PayrollConcept::KINDS[$concept->kind] }}</td>
                    <td><input form="concept-{{ $concept->id }}" name="sat_code" value="{{ $concept->sat_code }}" maxlength="3" style="width:80px;" aria-label="Clave SAT de {{ $concept->name }}"></td>
                    @foreach(['taxable' => 'Grava', 'integrates' => 'Integra', 'active' => 'Activo'] as $field => $label)
                        <td>@if($field === 'active' || $concept->kind === 'percepcion')<input form="concept-{{ $concept->id }}" type="checkbox" name="{{ $field }}" value="1" @checked($concept->$field) aria-label="{{ $label }}: {{ $concept->name }}">@endif</td>
                    @endforeach
                    <td><button form="concept-{{ $concept->id }}" class="btn btn-sm btn-outline-primary" type="submit">Guardar</button></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
    <h3 class="section-title" style="margin-top:16px;"><i class="bi bi-plus-circle"></i> Nuevo concepto</h3>
    <form method="POST" action="{{ route('payroll.concepts.store') }}">
        @csrf
        <div class="form-grid">
            <div><label for="c_name">Nombre *</label><input id="c_name" name="name" maxlength="80" required></div>
            <div><label for="c_kind">Tipo *</label><select id="c_kind" name="kind">@foreach(\App\Models\PayrollConcept::KINDS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
            <div><label for="c_sat">Clave SAT</label><input id="c_sat" name="sat_code" maxlength="3"></div>
        </div>
        <div class="btn-row" style="margin-top:12px;"><label class="btn-row" style="margin:0;"><input type="checkbox" name="taxable" value="1" checked> Grava ISR</label><label class="btn-row" style="margin:0;"><input type="checkbox" name="integrates" value="1"> Integra al SBC cuando es fijo</label></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Agregar concepto</button></div>
    </form>
</div>
@endsection
