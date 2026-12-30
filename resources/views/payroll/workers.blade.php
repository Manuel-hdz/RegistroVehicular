@extends('layouts.app')

@section('content')
@include('payroll.tabs')
@if($editing)
<div class="card">
    <h3 class="section-title"><i class="bi bi-person-gear"></i> {{ $person->full_name }}</h3>
    <p class="text-soft">Sueldo diario completo: {{ $person->daily_salary > 0 ? '$'.number_format((float) $person->daily_salary, 2) : 'sin capturar' }} · Cuenta: {{ $person->account_number ?: 'sin capturar' }}. Se cambian en su expediente de Personal.</p>
    <form method="POST" action="{{ route('payroll.workers.update', [$person] + request()->only('unidad', 'buscar', 'page')) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            @include('payroll.payment-fields', ['prefix' => 'one_', 'profile' => $editing->fill(array_intersect_key(old(), array_flip($editing->getFillable())))])
            <div><label for="registered_sbc">SBC registrado en el IMSS</label><input type="number" id="registered_sbc" name="registered_sbc" min="0" step="0.01" value="{{ $editing->registered_sbc }}"><span class="form-hint">Opcional: si es menor al calculado, la nómina avisa.</span></div>
            <div><label for="infonavit_type">INFONAVIT</label><select id="infonavit_type" name="infonavit_type"><option value="">Sin crédito</option>@foreach(\App\Models\PayrollProfile::INFONAVIT_TYPES as $key => $label)<option value="{{ $key }}" @selected($editing->infonavit_type === $key)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="infonavit_value">Valor del INFONAVIT</label><input type="number" id="infonavit_value" name="infonavit_value" min="0" step="0.0001" value="{{ $editing->infonavit_value }}"><span class="form-hint">Si el aviso viene en VSM o UMI, captura su equivalente mensual en pesos.</span></div>
            <div><label for="alimony_percent">Pensión alimenticia (%)</label><input type="number" id="alimony_percent" name="alimony_percent" min="0" max="90" step="0.01" value="{{ $editing->alimony_percent }}"><span class="form-hint">Sobre percepciones menos ISR e IMSS.</span></div>
        </div>
        <label class="btn-row" style="margin:12px 0 0;"><input type="checkbox" name="included" value="1" @checked($editing->included)> Entra en la nómina</label>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button><a class="btn btn-secondary" href="{{ route('payroll.workers', request()->only('unidad', 'buscar', 'page')) }}">Cancelar</a></div>
    </form>
</div>
@endif
<div class="card">
    <div class="page-head"><div><h2>Trabajadores</h2><p>Cada cuánto se les paga y qué parte va al banco o en efectivo. Los impuestos y cuotas se calculan sobre el sueldo completo.</p></div></div>
    <form method="GET" class="filter-bar">
        <div><label for="fSearch">Buscar</label><input id="fSearch" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre o número"></div>
        <div><label for="fUnit">Unidad</label><select id="fUnit" name="unidad"><option value="">Todas</option>@foreach($units as $unit)<option @selected(request('unidad') === $unit)>{{ $unit }}</option>@endforeach</select></div>
        <div><label for="fShow">Ver</label><select id="fShow" name="ver"><option value="">Todos</option><option value="sin_sueldo" @selected(request('ver') === 'sin_sueldo')>Sin sueldo diario</option></select></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Ver</button></div>
    </form>
    <form method="POST" action="{{ route('payroll.workers.bulk') }}">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table table-striped align-middle" style="width:100%;">
                <thead><tr><th><input type="checkbox" id="payAll" aria-label="Marcar a todos los de esta página"></th><th>Trabajador</th><th>Unidad</th><th style="text-align:right;">Sueldo diario</th><th>Periodicidad</th><th>Pago</th><th>Otros</th><th></th></tr></thead>
                <tbody>
                    @forelse($people as $p)
                        @php($profile = $profiles[$p->id] ?? new \App\Models\PayrollProfile)
                        <tr>
                            <td><input type="checkbox" name="personnel[]" value="{{ $p->id }}" data-pay-check aria-label="Marcar a {{ $p->full_name }}"></td>
                            <td>{{ $p->full_name }} <span class="text-soft">{{ $p->employee_number }}</span>@unless($profile->included) <span class="pill pill-danger">Fuera de nómina</span>@endunless</td>
                            <td>{{ $p->cost_control_name ?: '—' }}</td>
                            <td style="text-align:right;">{{ $p->daily_salary > 0 ? '$'.number_format((float) $p->daily_salary, 2) : 'Falta' }}</td>
                            <td>{{ \App\Models\PayrollProfile::FREQUENCIES[$profile->frequency] }}</td>
                            <td style="min-width:150px;">{{ $profile->payment_label }}@if($profile->payment_mode !== 'efectivo' && blank($p->account_number))<div class="text-soft">Sin cuenta</div>@endif</td>
                            <td>{{ implode(', ', array_filter([$profile->infonavit_type ? 'INFONAVIT' : null, $profile->alimony_percent > 0 ? 'Pensión' : null])) }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('payroll.workers', request()->only('unidad', 'buscar', 'page') + ['editar' => $p->id]) }}">Editar</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Sin trabajadores con ese filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $people->links() }}
        <h3 class="section-title" style="margin-top:18px;"><i class="bi bi-check2-square"></i> Aplicar a los marcados</h3>
        <div class="form-grid">@include('payroll.payment-fields', ['prefix' => 'bulk_', 'profile' => new \App\Models\PayrollProfile])</div>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Aplicar</button></div>
    </form>
</div>
@push('scripts')
<script>
    document.getElementById('payAll').addEventListener('change', function () {
        var on = this.checked;
        document.querySelectorAll('[data-pay-check]').forEach(function (box) { box.checked = on; });
    });
</script>
@endpush
@endsection
