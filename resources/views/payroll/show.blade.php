@extends('layouts.app')

@push('head')
<style>
    .pay-grid input { width:68px; min-height:32px; padding:.2rem .35rem; text-align:right; }
    .pay-grid th, .pay-grid td { white-space:nowrap; }
    .pay-grid .num { text-align:right; }
    .pay-grid thead th { position:sticky; top:0; z-index:2; background:#fff; }
    .pay-grid tr[data-slip] td:first-child { position:sticky; left:0; z-index:1; background:#fff; }
    .pay-grid thead th:first-child { left:0; z-index:3; }
    @media (max-width:640px) { .pay-grid tr[data-slip] td:first-child { white-space:normal; min-width:130px; } }
    .pay-warn { white-space:normal !important; min-width:260px; }
</style>
@endpush

@section('content')
@include('payroll.tabs')
@php
    $me = auth()->user();
    $canCalc = $run->isDraft() && $me->canPerform('nominas', 'calcular');
    $canClose = $me->canPerform('nominas', 'cerrar');
    $money = fn ($v) => '$'.number_format((float) $v, 2);
    $warned = $slips->filter(fn ($s) => $s->warnings);
    $ordinary = $run->type === 'ordinaria';
    $bank = \App\Services\Payroll\BbvaPayrollFile::groups($slips);
@endphp
<div class="card">
    <div class="page-head">
        <div><h2>{{ $run->folio }} @include('payroll.status-pill')</h2><p>{{ $run->label }} · Pago: {{ $run->pay_on->format('d/m/Y') }}{{ $run->notes ? ' · '.$run->notes : '' }}@if($run->closed_at) · Cerró {{ $run->closedBy?->name }} el {{ $run->closed_at->format('d/m/Y H:i') }}@endif</p></div>
        <div class="page-actions">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.receipts', $run) }}"><i class="bi bi-receipt"></i> Recibos</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.cash', $run) }}"><i class="bi bi-cash"></i> Lista de efectivo</a>
            @if($bank['bbva']->isNotEmpty())<a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.export', [$run, 'bbva']) }}"><i class="bi bi-bank"></i> TXT BBVA ({{ $bank['bbva']->count() }})</a>@endif
            @if($bank['otros']->isNotEmpty())<a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.export', [$run, 'otros']) }}"><i class="bi bi-bank2"></i> TXT otros bancos ({{ $bank['otros']->count() }})</a>@endif
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.export', [$run, 'banco']) }}"><i class="bi bi-list-ul"></i> Depósitos a Excel</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.export', [$run, 'detalle']) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Detalle a Excel</a>
            @if($ordinary && $me->canPerform('nominas', 'calcular'))<a class="btn btn-sm btn-outline-secondary" href="{{ route('payroll.compare', $run) }}"><i class="bi bi-arrow-left-right"></i> Comparar con Microsip</a>@endif
        </div>
    </div>
    <div class="stat-grid">
        <div class="stat-tile"><small>Trabajadores</small><strong>{{ $slips->count() }}</strong></div>
        <div class="stat-tile"><small>Percepciones</small><strong>{{ $money($slips->sum('gross')) }}</strong></div>
        <div class="stat-tile"><small>ISR retenido</small><strong>{{ $money($slips->sum('isr')) }}</strong></div>
        <div class="stat-tile"><small>IMSS obrero</small><strong>{{ $money($slips->sum('imss')) }}</strong></div>
        <div class="stat-tile"><small>Neto a pagar</small><strong>{{ $money($slips->sum('net')) }}</strong></div>
        <div class="stat-tile"><small>Al banco</small><strong>{{ $money($slips->sum('bank_amount')) }}</strong></div>
        <div class="stat-tile"><small>En efectivo</small><strong>{{ $money($slips->sum('cash_amount')) }}</strong></div>
        <div class="stat-tile"><small>Costo patronal estimado</small><strong>{{ $money($slips->sum('employer_cost')) }}</strong></div>
    </div>
    @if($bank['bbva']->isNotEmpty() || $bank['otros']->isNotEmpty())<p class="form-hint">En los TXT: BBVA {{ $money($bank['bbva']->sum('slip.bank_amount')) }}, otros bancos {{ $money($bank['otros']->sum('slip.bank_amount')) }}.</p>@endif
    @if($bank['rechazados']->isNotEmpty())
        <details class="error" style="display:block;">
            <summary>{{ $bank['rechazados']->count() }} trabajador(es) no van en los TXT por su cuenta: {{ $money($bank['rechazados']->sum('slip.bank_amount')) }}</summary>
            <ul style="margin:8px 0;">@foreach($bank['rechazados'] as $row)<li>{{ $row['slip']->name }}: {{ $row['account'] }}</li>@endforeach</ul>
            Corrige la cuenta en Personal y pulsa «Recalcular».
        </details>
    @endif
    <div class="btn-row" style="margin-top:16px;">
        @if($canCalc)
            <form method="POST" action="{{ route('payroll.recalculate', $run) }}" class="btn-row">
                @csrf
                @if($ordinary)<label class="btn-row" style="margin:0;"><input type="checkbox" name="kardex" value="1"> Volver a leer el kárdex</label>@endif
                <label class="btn-row" style="margin:0;"><input type="checkbox" name="agregar" value="1"> Agregar a quienes falten</label>
                <button class="btn btn-sm btn-secondary" type="submit"><i class="bi bi-arrow-clockwise"></i> Recalcular</button>
            </form>
        @endif
        @if($canClose && $run->isDraft())
            <form method="POST" action="{{ route('payroll.status', $run) }}" onsubmit="return confirm('¿Cerrar la nómina? Ya no se podrán cambiar los recibos.');">@csrf @method('PATCH')<input type="hidden" name="status" value="cerrada"><button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-lock"></i> Cerrar nómina</button></form>
        @elseif($canClose && $run->status === 'cerrada')
            <form method="POST" action="{{ route('payroll.status', $run) }}" onsubmit="return confirm('¿Marcar como pagada? Después no se puede reabrir.');">@csrf @method('PATCH')<input type="hidden" name="status" value="pagada"><button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Marcar pagada</button></form>
            <form method="POST" action="{{ route('payroll.status', $run) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="borrador"><button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-unlock"></i> Reabrir</button></form>
        @endif
        @if($canCalc)
            <form method="POST" action="{{ route('payroll.destroy', $run) }}" onsubmit="return confirm('¿Eliminar este borrador con sus recibos?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger" type="submit">Eliminar borrador</button></form>
        @endif
    </div>
</div>

@if($canCalc && $presheets->isNotEmpty())
<div class="card">
    <div class="page-head"><div><h3 class="section-title" style="margin:0;"><i class="bi bi-clipboard-check"></i> Pre-nóminas de las unidades</h3><p>Al traerlas, sus incidencias sustituyen a las que tengan esas personas en esta nómina.</p></div>
        @if($presheets->contains(fn ($s) => $s->isSent()))<form method="POST" action="{{ route('payroll.presheets', $run) }}" onsubmit="return confirm('¿Traer las pre-nóminas enviadas? Sustituyen las incidencias capturadas de esas personas.');">@csrf<button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-download"></i> Traer las enviadas</button></form>@endif</div>
    <div class="table-responsive"><table class="table table-sm" style="width:100%;"><tbody>
        @foreach($presheets as $sheet)
            <tr><td><strong>{{ $sheet->unit->name }}</strong> <span class="text-soft">{{ $sheet->entries_count }}</span></td>
                <td><span class="pill {{ $sheet->isSent() ? 'pill-ok' : 'pill-warn' }}">{{ \App\Models\PayrollPresheet::STATUSES[$sheet->status] }}</span>@if($sheet->isSent()) <span class="text-soft">{{ $sheet->submitter?->name }} · {{ $sheet->submitted_at->format('d/m/Y H:i') }}</span>@endif</td>
                <td>@if($sheet->payroll_run_id === $run->id){{ $sheet->isSent() && $sheet->submitted_at->lte($sheet->applied_at) ? 'Ya está en esta nómina' : 'Cambió después de traerla' }}@elseif($sheet->isSent())Falta traerla @endif</td></tr>
        @endforeach
    </tbody></table></div>
</div>
@endif

@if($warned->isNotEmpty())
<div class="card">
    <details @if($run->isDraft() && $warned->count() <= 15) open @endif>
        <summary><strong><i class="bi bi-exclamation-triangle"></i> Por revisar ({{ $warned->count() }})</strong></summary>
        <div class="table-responsive" style="margin-top:10px;"><table class="table table-sm align-middle" style="width:100%;"><tbody>
            @foreach($warned as $slip)<tr><td><a href="{{ route('payroll.slip', [$run, $slip]) }}">{{ $slip->name }}</a></td><td>{{ implode(' ', $slip->warnings) }}</td></tr>@endforeach
        </tbody></table></div>
    </details>
</div>
@endif

<div class="card">
    <div class="page-head">
        <div><h3 class="section-title" style="margin:0;"><i class="bi bi-people"></i> Trabajadores</h3>@if($canCalc && $ordinary)<p>Captura las incidencias en la tabla y pulsa «Guardar incidencias». Cada falta descuenta el día{{ $parameter->seventh_day ? ' y su parte del séptimo día' : '' }}.</p>@endif</div>
        <div><label for="paySearch" class="visually-hidden">Buscar trabajador</label><input type="search" id="paySearch" placeholder="Buscar nombre, número o unidad"></div>
    </div>
    <div class="table-responsive" style="max-height:70vh;">
        <table class="table table-sm align-middle pay-grid" style="width:100%;">
            <thead><tr><th>Trabajador</th><th class="num">Diario</th>
                @if($ordinary)@foreach(\App\Models\PayrollSlip::INPUTS as $label)<th style="white-space:normal; min-width:72px;">{{ $label }}</th>@endforeach @endif
                <th class="num">Días pagados</th><th class="num">Percepciones</th><th class="num">Descuentos</th><th class="num">Neto</th><th class="num">Banco</th><th class="num">Efectivo</th></tr></thead>
            <tbody>
                @foreach($units as $unit => $group)
                    <tr class="table-light" data-unit-row><td colspan="{{ $ordinary ? 9 : 1 }}"><strong>{{ $unit }}</strong> <span class="text-soft">{{ $group->count() }}</span></td>
                        <td colspan="4" class="num"><strong>{{ $money($group->sum('net')) }}</strong></td><td class="num"><strong>{{ $money($group->sum('bank_amount')) }}</strong></td><td class="num"><strong>{{ $money($group->sum('cash_amount')) }}</strong></td></tr>
                    @foreach($group as $slip)
                        <tr data-slip="{{ $slip->id }}" data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($slip->name.' '.$slip->employee_number.' '.$unit)) }}">
                            <td><a href="{{ route('payroll.slip', [$run, $slip]) }}">{{ $slip->name }}</a> <span class="text-soft">{{ $slip->employee_number }}</span>@if($slip->warnings) <i class="bi bi-exclamation-triangle text-warning" title="{{ implode(' ', $slip->warnings) }}"></i>@endif
                                @if(($slip->inputs['clock_extra'] ?? 0) > 0 || ($slip->inputs['clock_absences'] ?? 0) > 0)<div class="text-soft">Checador: {{ $slip->inputs['clock_extra'] ?? 0 }} h de más, {{ $slip->inputs['clock_absences'] ?? 0 }} día(s) sin checar</div>@endif
                                @if($slip->inputs['unit_notes'] ?? null)<div class="text-soft" style="white-space:normal;"><i class="bi bi-chat-left-text"></i> {{ $slip->inputs['unit_notes'] }}</div>@endif</td>
                            <td class="num">{{ $money($slip->daily_salary) }}</td>
                            @if($ordinary)@foreach(\App\Models\PayrollSlip::INPUTS as $key => $label)
                                <td>@if($canCalc)<input type="number" min="0" step="{{ str_contains($key, 'hours') ? '0.5' : '1' }}" data-key="{{ $key }}" value="{{ ($slip->inputs[$key] ?? 0) ?: '' }}" aria-label="{{ $label }} de {{ $slip->name }}">@else{{ ($slip->inputs[$key] ?? 0) ?: '' }}@endif</td>
                            @endforeach @endif
                            <td class="num">{{ round($slip->days_paid, 2) }}</td><td class="num">{{ $money($slip->gross) }}</td><td class="num">{{ $money($slip->deductions) }}</td>
                            <td class="num"><strong>{{ $money($slip->net) }}</strong></td><td class="num">{{ $money($slip->bank_amount) }}</td><td class="num">{{ $money($slip->cash_amount) }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    @if($canCalc && $ordinary)
        <form method="POST" action="{{ route('payroll.incidents', $run) }}" id="payIncidents" class="form-actions">@csrf @method('PUT')<input type="hidden" name="rows"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar incidencias</button></form>
    @endif
</div>

@if($employer)
<div class="card">
    <h3 class="section-title"><i class="bi bi-building"></i> Costo patronal estimado</h3>
    <div class="table-responsive"><table class="table table-sm" style="max-width:520px;"><tbody>@foreach($employer as $name => $amount)<tr><td>{{ $name }}</td><td style="text-align:right;">{{ $money($amount) }}</td></tr>@endforeach</tbody></table></div>
    <span class="form-hint">Para presupuesto; el pago oficial es el que determina el SUA.@if($parameter->risk_premium === null) Falta la prima de riesgo de trabajo.@endif @if($parameter->state_tax_percent === null) Falta la tasa del impuesto sobre nómina.@endif</span>
</div>
@endif
@push('scripts')
<script>
    (function () {
        var rows = Array.prototype.slice.call(document.querySelectorAll('[data-slip]'));
        document.getElementById('paySearch').addEventListener('input', function () {
            var term = this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            rows.forEach(function (row) { row.hidden = row.dataset.search.indexOf(term) === -1; });
            document.querySelectorAll('[data-unit-row]').forEach(function (row) { row.hidden = term !== ''; });
        });
        var form = document.getElementById('payIncidents');
        if (!form) { return; }
        var dirty = {};
        document.querySelectorAll('[data-slip] input[data-key]').forEach(function (input) {
            input.addEventListener('input', function () { dirty[input.closest('[data-slip]').dataset.slip] = true; });
        });
        form.addEventListener('submit', function (event) {
            var data = {}, bad = null;
            Object.keys(dirty).forEach(function (id) {
                data[id] = {};
                document.querySelectorAll('[data-slip="' + id + '"] input[data-key]').forEach(function (input) {
                    if (!input.checkValidity()) { bad = bad || input; }
                    data[id][input.dataset.key] = input.value === '' ? 0 : Number(input.value);
                });
            });
            if (bad) { event.preventDefault(); bad.reportValidity(); return; }
            form.elements.rows.value = JSON.stringify(data);
            dirty = {};
        });
        window.addEventListener('beforeunload', function (event) { if (Object.keys(dirty).length) { event.preventDefault(); } });
    })();
</script>
@endpush
@endsection
