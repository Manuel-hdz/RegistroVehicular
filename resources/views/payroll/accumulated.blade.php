@extends('layouts.app')

@section('content')
@include('payroll.tabs')
@php($columns = ['gross' => 'Percepciones', 'taxable' => 'Gravado', 'isr' => 'ISR', 'subsidy' => 'Subsidio', 'imss' => 'IMSS', 'net' => 'Neto', 'bank_amount' => 'Banco', 'cash_amount' => 'Efectivo', 'employer_cost' => 'Costo patronal'])
<div class="card">
    <div class="page-head"><div><h2>Acumulados {{ $year }}</h2><p>Nóminas cerradas y pagadas, por fecha de pago.</p></div>
        <div class="page-actions"><a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.accumulated', ['anio' => $year, 'formato' => 'csv']) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</a></div></div>
    <form method="GET" class="filter-bar"><div><label for="fYear">Año</label><input type="number" id="fYear" name="anio" value="{{ $year }}" min="2026" max="2100"></div><div class="filter-actions"><button class="btn btn-secondary" type="submit">Ver</button></div></form>
    <div class="table-responsive"><table class="table table-striped align-middle" style="width:100%;">
        <thead><tr><th>Trabajador</th><th>Unidad</th><th style="text-align:right;">Recibos</th>@foreach($columns as $label)<th style="text-align:right;">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr><td>{{ $row->name }} <span class="text-soft">{{ $row->employee_number }}</span></td><td>{{ $row->unit }}</td><td style="text-align:right;">{{ $row->receipts }}</td>@foreach($columns as $key => $label)<td style="text-align:right;">${{ number_format((float) $row->$key, 2) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="12" class="empty-row">Sin nóminas cerradas en {{ $year }}.</td></tr>
            @endforelse
        </tbody>
        @if($rows->isNotEmpty())<tfoot><tr><th colspan="2">Total</th><th style="text-align:right;">{{ $rows->sum('receipts') }}</th>@foreach($columns as $key => $label)<th style="text-align:right;">${{ number_format((float) $rows->sum($key), 2) }}</th>@endforeach</tr></tfoot>@endif
    </table></div>
</div>
@endsection
