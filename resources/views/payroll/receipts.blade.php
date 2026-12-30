@extends('layouts.app')
@include('payroll.print-style')

@section('content')
<div class="card no-print">
    <div class="page-head">
        <div><h2>Recibos · {{ $run->folio }}</h2><p>{{ $slips->count() }} recibo(s). Comprobante interno: no sustituye al CFDI de nómina timbrado.</p></div>
        <div class="page-actions"><a class="btn btn-sm btn-secondary" href="{{ route('payroll.show', $run) }}"><i class="bi bi-arrow-left"></i> Volver</a><button class="btn btn-sm btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir o PDF</button></div>
    </div>
    <form method="GET" class="filter-bar"><div><label for="fUnit">Unidad</label><select id="fUnit" name="unidad" onchange="this.form.submit()"><option value="">Todas</option>@foreach($run->slips()->reorder('unit')->whereNotNull('unit')->distinct()->pluck('unit') as $unit)<option @selected(request('unidad') === $unit)>{{ $unit }}</option>@endforeach</select></div></form>
</div>
@forelse($slips as $slip)
    <div class="card pay-receipt">
        <p style="margin:0 0 8px;"><strong>Concreto Lanzado de Fresnillo MARCA</strong> · Recibo interno de nómina {{ $run->folio }}{{ $run->isDraft() ? ' (BORRADOR)' : '' }}<br>
            <strong>{{ $slip->name }}</strong> · No. {{ $slip->employee_number }} · {{ $slip->position }} · {{ $slip->unit }}<br>
            <small>{{ $run->label }} · Pago {{ $run->pay_on->format('d/m/Y') }} · RFC {{ $slip->rfc ?: '—' }} · NSS {{ $slip->nss ?: '—' }} · Sueldo diario ${{ number_format($slip->daily_salary, 2) }} · Días {{ round($slip->days_paid, 2) }}</small></p>
        @include('payroll.slip-table')
        <div class="pay-sign">Recibí de conformidad</div>
    </div>
@empty
    <div class="card empty-row">No hay recibos con importe.</div>
@endforelse
@endsection
