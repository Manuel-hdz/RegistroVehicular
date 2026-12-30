@php($money = fn ($v) => '$'.number_format((float) $v, 2))
<div class="pay-cols" style="margin-top:14px;">
    @foreach(['percepcion' => 'Percepciones', 'deduccion' => 'Descuentos'] as $kind => $title)
        <table class="table table-sm">
            <thead><tr><th>{{ $title }}</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Importe</th></tr></thead>
            <tbody>
                @foreach($slip->lines->where('kind', $kind) as $line)
                    <tr><td>{{ $line->name }}</td><td style="text-align:right;">{{ $line->quantity ? round($line->quantity, 2) : '' }}</td><td style="text-align:right;">{{ $money($line->amount) }}</td></tr>
                @endforeach
                <tr><td colspan="2"><strong>Total</strong></td><td style="text-align:right;"><strong>{{ $money($kind === 'percepcion' ? $slip->gross : $slip->deductions) }}</strong></td></tr>
            </tbody>
        </table>
    @endforeach
</div>
<p style="margin:0;"><strong>Neto: {{ $money($slip->net) }}</strong> — depósito al banco {{ $money($slip->bank_amount) }}, efectivo {{ $money($slip->cash_amount) }}</p>
