@extends('layouts.app')
@include('payroll.print-style')

@section('content')
<div class="card">
    <div class="page-head">
        <div><h2>Pago en efectivo · {{ $run->folio }}</h2><p>{{ $run->label }} · Total ${{ number_format($total, 2) }}{{ $run->isDraft() ? ' · BORRADOR' : '' }}</p></div>
        <div class="page-actions no-print"><a class="btn btn-sm btn-secondary" href="{{ route('payroll.show', $run) }}"><i class="bi bi-arrow-left"></i> Volver</a><button class="btn btn-sm btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir o PDF</button></div>
    </div>
    @if($total > 0)
        <h3 class="section-title">Billetes y monedas que se necesitan</h3>
        <div class="table-responsive"><table class="table table-sm" style="max-width:420px;"><thead><tr><th>Denominación</th><th style="text-align:right;">Piezas</th><th style="text-align:right;">Importe</th></tr></thead><tbody>
            @foreach($denominations as $value => $count)@if($count)<tr><td>${{ $value }}</td><td style="text-align:right;">{{ $count }}</td><td style="text-align:right;">${{ number_format($value * $count, 2) }}</td></tr>@endif @endforeach
        </tbody></table></div>
    @else
        <p class="empty-row">Nadie cobra en efectivo en esta nómina.</p>
    @endif
</div>
@foreach($units as $unit => $slips)
<div class="card pay-receipt">
    <h3 class="section-title">{{ $unit }} · ${{ number_format($slips->sum('cash_amount'), 2) }}</h3>
    <div class="table-responsive"><table class="table table-sm align-middle" style="width:100%;"><thead><tr><th>No.</th><th>Trabajador</th><th style="text-align:right;">Efectivo</th><th style="width:38%;">Firma</th></tr></thead><tbody>
        @foreach($slips as $slip)<tr style="height:40px;"><td>{{ $slip->employee_number }}</td><td>{{ $slip->name }}</td><td style="text-align:right;">${{ number_format($slip->cash_amount, 2) }}</td><td></td></tr>@endforeach
    </tbody></table></div>
</div>
@endforeach
@endsection
