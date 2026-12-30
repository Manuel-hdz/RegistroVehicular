@extends('layouts.app')

@section('content')
@include('payroll.tabs')
<div class="card">
    <div class="page-head"><div><h2>Nóminas</h2><p>Cada nómina se prepara en borrador, se revisa, se cierra y se marca como pagada.</p></div></div>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Folio</th><th>Periodo</th><th>Pago</th><th>Estado</th><th style="text-align:right;">Trabajadores</th><th style="text-align:right;">Neto</th><th style="text-align:right;">Banco</th><th style="text-align:right;">Efectivo</th></tr></thead>
            <tbody>
                @forelse($runs as $run)
                    <tr>
                        <td><a href="{{ route('payroll.show', $run) }}"><strong>{{ $run->folio }}</strong></a></td>
                        <td>{{ $run->label }}@if($run->notes)<div class="text-soft">{{ $run->notes }}</div>@endif</td>
                        <td>{{ $run->pay_on->format('d/m/Y') }}</td>
                        <td>@include('payroll.status-pill')</td>
                        <td style="text-align:right;">{{ $run->slips_count }}</td>
                        <td style="text-align:right;">${{ number_format($run->net, 2) }}</td>
                        <td style="text-align:right;">${{ number_format($run->bank, 2) }}</td>
                        <td style="text-align:right;">${{ number_format($run->cash, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">Aún no hay nóminas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $runs->links() }}
</div>
@if(auth()->user()->canPerform('nominas', 'calcular'))
<div class="card">
    <h3 class="section-title"><i class="bi bi-plus-circle"></i> Nueva nómina</h3>
    <form method="POST" action="{{ route('payroll.store') }}">
        @csrf
        <div class="form-grid">
            <div><label for="type">Tipo *</label><select id="type" name="type">@foreach(\App\Models\PayrollRun::TYPES as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div data-ordinary><label for="frequency">Periodicidad *</label><select id="frequency" name="frequency">@foreach(\App\Models\PayrollProfile::FREQUENCIES as $key => $label)<option value="{{ $key }}" @selected(old('frequency') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div data-ordinary><label for="starts_on">Inicio del periodo *</label><input type="date" id="starts_on" name="starts_on" value="{{ old('starts_on', $start->toDateString()) }}"></div>
            <div><label for="pay_on">Fecha de pago *</label><input type="date" id="pay_on" name="pay_on" value="{{ old('pay_on', $start->copy()->addDays(6)->toDateString()) }}" required></div>
            <div><label for="unit">Unidad</label><select id="unit" name="unit"><option value="">Todas</option>@foreach($units as $unit)<option @selected(old('unit') === $unit)>{{ $unit }}</option>@endforeach</select></div>
            <div><label for="notes">Nota</label><input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
        </div>
        <span class="form-hint">El fin del periodo se pone solo. Entran los trabajadores con esa periodicidad que no estén en otra nómina de las mismas fechas; quien no tiene datos de nómina se considera semanal y con pago al banco.</span>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-calculator"></i> Crear y calcular</button></div>
    </form>
</div>
@push('scripts')
<script>
    (function () {
        var type = document.getElementById('type');
        function sync() { document.querySelectorAll('[data-ordinary]').forEach(function (el) { el.hidden = type.value !== 'ordinaria'; }); }
        type.addEventListener('change', sync); sync();
    })();
</script>
@endpush
@endif
@endsection
