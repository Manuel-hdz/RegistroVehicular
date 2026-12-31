@extends('layouts.app')

@push('head')
<style>
    .cmp .num { text-align:right; white-space:nowrap; }
    .cmp details summary { cursor:pointer; }
    .cmp-detail { margin:8px 0 0; }
    .cmp-detail td, .cmp-detail th { padding:2px 10px 2px 0; }
</style>
@endpush

@section('content')
@include('payroll.tabs')
@php
    $money = fn ($v) => $v === null ? '—' : ($v < 0 ? '-' : '').'$'.number_format(abs((float) $v), 2);
    $statuses = \App\Services\Payroll\MicrosipComparison::STATUSES;
    $labels = \App\Services\Payroll\MicrosipComparison::GROUPS;
@endphp
<div class="card">
    <div class="page-head">
        <div><h2>Comparar con Microsip</h2><p><a href="{{ route('payroll.show', $run) }}">{{ $run->folio }}</a> · {{ $run->label }} · Pago: {{ $run->pay_on->format('d/m/Y') }}</p></div>
    </div>
    <form method="POST" action="{{ route('payroll.compare.file', $run) }}" enctype="multipart/form-data">
        @csrf
        <label for="cmpFile">Listado de la nómina tabular (.xlsx)</label>
        <input type="file" id="cmpFile" name="file" accept=".xlsx" required>
        <span class="form-hint">Súbelo como sale de Microsip, sin quitarle columnas. Si trae varias semanas, se usa la de esta nómina. El archivo no se guarda y los recibos no cambian.</span>
        <div class="btn-row" style="margin-top:12px;">
            <button class="btn btn-primary" type="submit"><i class="bi bi-arrow-left-right"></i> Comparar</button>
            <button class="btn btn-outline-secondary" type="submit" id="cmpDownload" formaction="{{ route('payroll.compare.file', [$run, 'formato' => 'csv']) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Comparar y descargar a Excel</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    // La descarga no cambia de página: se reactiva el botón que el envío deja en «Cargando».
    (function () {
        var button = document.getElementById('cmpDownload'), html = button.innerHTML;
        button.form.addEventListener('submit', function () {
            setTimeout(function () { if (button.dataset.loading) { button.disabled = false; button.removeAttribute('aria-busy'); button.innerHTML = html; delete button.dataset.loading; } }, 3000);
        });
    })();
</script>
@endpush

@if($result)
<div class="card">
    <div class="stat-grid">
        @foreach($statuses as $key => $label)<div class="stat-tile"><small>{{ $label }}</small><strong>{{ $result['counts'][$key] ?? 0 }}</strong></div>@endforeach
        <div class="stat-tile"><small>Solo en Microsip</small><strong>{{ $result['only_microsip']->count() }}</strong></div>
        <div class="stat-tile"><small>Solo en el sistema</small><strong>{{ $result['only_system']->count() }}</strong></div>
        <div class="stat-tile"><small>Neto Microsip</small><strong>{{ $money($result['net']['theirs']) }}</strong></div>
        <div class="stat-tile"><small>Neto sistema</small><strong>{{ $money($result['net']['ours']) }}</strong></div>
    </div>
    <p class="form-hint">Hoja «{{ $listing['sheet'] }}»{{ $listing['date'] ? ' del '.\Illuminate\Support\Carbon::parse($listing['date'])->format('d/m/Y') : ', sin fecha: confirma que sea la de esta nómina' }}. Los netos son de quienes están en los dos. Se considera igual hasta $1 de diferencia.</p>
    @if($result['imss_days'] != $result['period_days'])
        <p class="form-hint">Microsip reparte los días del mes entre sus semanas de pago: cobra {{ $result['imss_days'] }} días de IMSS y el sistema, {{ $result['period_days'] }}. Para compararlos, aquí el IMSS y el neto del sistema se muestran con {{ $result['imss_days'] }} días; el recibo conserva los suyos.</p>
    @endif
    @if(! $listing['full'])<div class="error"><span>Es un listado recortado: le faltan columnas de Microsip. Solo se compara lo que trae y no se revisan los impuestos.</span></div>@endif
    @if($listing['unbalanced'])<div class="error"><span>En {{ $listing['unbalanced'] }} persona(s) los conceptos no suman lo que dicen Percepciones o Retenciones: el archivo parece modificado. Usa el que sale de Microsip.</span></div>@endif
    @if($result['checks']['people'])
        <p><strong>Revisión de impuestos:</strong> con el sueldo y las percepciones de Microsip, el sistema obtiene el mismo ISR en {{ $result['checks']['isr'] }} de {{ $result['checks']['people'] }} personas y el mismo IMSS en {{ $result['checks']['imss'] }}. Solo cuenta semanas completas.</p>
    @endif
    <p class="form-hint">Si el sueldo diario es distinto, los demás importes también lo serán: el del sistema es el del expediente en Personal.</p>
</div>

<div class="card cmp">
    <h3 class="section-title">Por concepto</h3>
    <div class="table-responsive"><table class="table table-sm" style="max-width:720px;">
        <thead><tr><th>Concepto</th><th class="num">Microsip</th><th class="num">Sistema</th><th class="num">Diferencia</th></tr></thead>
        <tbody>@foreach($result['totals'] as $t)<tr><td>{{ $t['label'] }}</td><td class="num">{{ $money($t['theirs']) }}</td><td class="num">{{ $money($t['ours']) }}</td><td class="num">{{ $money(round($t['ours'] - $t['theirs'], 2)) }}</td></tr>@endforeach</tbody>
    </table></div>
</div>

<div class="card cmp">
    <div class="page-head">
        <div><h3 class="section-title" style="margin:0;">Por trabajador</h3><p>De mayor a menor diferencia. La diferencia es sistema menos Microsip.</p></div>
        <div><label for="cmpStatus" class="visually-hidden">Mostrar</label><select id="cmpStatus"><option value="">Todos</option>@foreach($statuses as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
    </div>
    <div class="table-responsive"><table class="table table-sm align-middle" style="width:100%;">
        <thead><tr><th>Trabajador</th><th>Resultado</th><th class="num">Diario Microsip</th><th class="num">Diario sistema</th><th class="num">Neto Microsip</th><th class="num">Neto sistema</th><th class="num">Diferencia</th></tr></thead>
        <tbody>
            @forelse($result['rows'] as $row)
                @php($different = array_filter($row['groups'], fn ($g) => abs($g['diff']) > \App\Services\Payroll\MicrosipComparison::TOLERANCE))
                <tr data-status="{{ $row['status'] }}">
                    <td><a href="{{ route('payroll.slip', [$run, $row['slip_id']]) }}">{{ $row['name'] }}</a> <span class="text-soft">{{ $row['number'] }} · {{ $row['unit'] ?: 'Sin unidad' }}</span>
                        @if($row['similar'])<div class="text-soft"><i class="bi bi-exclamation-triangle text-warning"></i> En Microsip: {{ $row['similar'] }}. Confirma que sea la misma persona.</div>@endif
                        @if($different)
                            <details><summary class="text-soft">{{ implode(', ', array_map(fn ($key) => $labels[$key], array_keys($different))) }}</summary>
                                <table class="cmp-detail"><thead><tr><th></th><th class="num">Microsip</th><th class="num">Sistema</th><th class="num">Diferencia</th></tr></thead><tbody>
                                    @foreach($different as $key => $g)<tr><td>{{ $labels[$key] }}</td><td class="num">{{ $money($g['theirs']) }}</td><td class="num">{{ $money($g['ours']) }}</td><td class="num">{{ $money($g['diff']) }}</td></tr>@endforeach
                                </tbody></table>
                                @if($row['check'])<div class="text-soft">Con los datos de Microsip el sistema daría ISR {{ $money($row['check']['isr'][1]) }} e IMSS {{ $money($row['check']['imss'][1]) }}; Microsip cobró {{ $money($row['check']['isr'][0]) }} y {{ $money($row['check']['imss'][0]) }}.</div>@endif
                            </details>
                        @endif</td>
                    <td><span class="pill {{ $row['status'] === 'igual' ? 'pill-ok' : 'pill-warn' }}">{{ $statuses[$row['status']] }}</span></td>
                    <td class="num">{{ $money($row['daily_theirs']) }}</td><td class="num">{{ $money($row['daily_ours']) }}</td>
                    <td class="num">{{ $money($row['net_theirs']) }}</td><td class="num">{{ $money($row['net_ours']) }}</td><td class="num"><strong>{{ $money($row['net_diff']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-row">Ningún trabajador de Microsip está en esta nómina.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>

@if($result['only_microsip']->isNotEmpty() || $result['only_system']->isNotEmpty() || $result['other_units'])
<div class="card cmp">
    <h3 class="section-title">Solo en uno de los dos</h3>
    @if($result['other_units'])<p class="form-hint">Además, {{ $result['other_units'] }} trabajador(es) del listado son de otras unidades y no van en esta nómina.</p>@endif
    <div class="table-responsive"><table class="table table-sm" style="width:100%;">
        <thead><tr><th>Trabajador</th><th>Dónde está</th><th class="num">Neto</th></tr></thead>
        <tbody>
            @foreach($result['only_microsip'] as $row)<tr><td>{{ $row['name'] }}</td><td>Solo en Microsip. {{ $row['reason'] }}</td><td class="num">{{ $money($row['net']) }}</td></tr>@endforeach
            @foreach($result['only_system'] as $slip)<tr><td><a href="{{ route('payroll.slip', [$run, $slip]) }}">{{ $slip->name }}</a></td><td>Solo en el sistema</td><td class="num">{{ $money($slip->net) }}</td></tr>@endforeach
        </tbody>
    </table></div>
</div>
@endif
@push('scripts')
<script>
    document.getElementById('cmpStatus').addEventListener('change', function () {
        var status = this.value;
        document.querySelectorAll('[data-status]').forEach(function (row) { row.hidden = status !== '' && row.dataset.status !== status; });
    });
</script>
@endpush
@endif
@endsection
