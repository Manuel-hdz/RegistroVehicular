@extends('layouts.app')

@push('head')
<style>
    .pre-grid input[type=number] { width:68px; min-height:36px; padding:.2rem .35rem; text-align:right; }
    .pre-grid input[type=text] { min-width:200px; min-height:36px; padding:.2rem .5rem; }
    .pre-grid th { white-space:normal; min-width:72px; }
    .pre-grid thead th { position:sticky; top:0; z-index:2; background:#fff; }
    .pre-grid tbody td:first-child { position:sticky; left:0; z-index:1; background:#fff; min-width:150px; }
    .pre-grid thead th:first-child { left:0; z-index:3; }
</style>
@endpush

@section('content')
<div class="card">
    <div class="page-head">
        <div><h2>Pre-nómina · {{ $unit->name }} <span class="pill {{ $sheet?->isSent() ? 'pill-ok' : 'pill-warn' }}">{{ $sheet ? \App\Models\PayrollPresheet::STATUSES[$sheet->status] : 'Sin capturar' }}</span></h2>
            <p>Semana del {{ $start->format('d/m/Y') }} al {{ $end->format('d/m/Y') }}@if($deadline) · Fecha límite: {{ $deadline->format('d/m/Y H:i') }}@endif @if($sheet?->isSent()) · Envió {{ $sheet->submitter?->name }} el {{ $sheet->submitted_at->format('d/m/Y H:i') }}@endif</p></div>
        <div class="page-actions">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.index', ['semana' => $start->toDateString()]) }}"><i class="bi bi-arrow-left"></i> Unidades</a>
            @if($sheet?->isSent() && auth()->user()->canPerform('prenomina', 'devolver'))
                <form method="POST" action="{{ route('presheets.reopen', [$unit, $start->toDateString()]) }}" style="margin:0;" onsubmit="return confirm('¿Devolver a la unidad para que corrija?');">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Devolver a la unidad</button></form>
            @endif
        </div>
    </div>
    @if($canCapture)<p class="form-hint">Las faltas, permisos, incapacidades y vacaciones vienen del kardex; corrige lo que haga falta. En Observaciones anota guardias, bonos por metro, viáticos y lo que RH deba saber.</p>@endif
    <div class="table-responsive" style="max-height:70vh;"><table class="table table-sm align-middle pre-grid" style="width:100%;">
        <thead><tr><th>Trabajador</th>@foreach(\App\Models\PayrollSlip::INPUTS as $label)<th>{{ $label }}</th>@endforeach<th>Observaciones</th></tr></thead>
        <tbody>
            @forelse($people as $person)
                @php($entry = $entries[$person->id] ?? null)
                @php($values = $entry ? ($entry->inputs ?? []) : ($suggested[$person->id] ?? []))
                @php($clock = $suggested[$person->id] ?? [])
                <tr data-person="{{ $person->id }}">
                    <td>{{ $person->full_name }} <span class="text-soft">{{ $person->employee_number }}</span><div class="text-soft">{{ $person->position }}</div>
                        @if(($clock['clock_extra'] ?? 0) > 0 || ($clock['clock_absences'] ?? 0) > 0)<div class="text-soft">Checador: {{ $clock['clock_extra'] ?? 0 }} h de más, {{ $clock['clock_absences'] ?? 0 }} día(s) sin checar</div>@endif</td>
                    @foreach(\App\Models\PayrollSlip::INPUTS as $key => $label)
                        <td>@if($canCapture)<input type="number" min="0" max="{{ str_contains($key, 'hours') ? 100 : 7 }}" step="{{ str_contains($key, 'hours') ? '0.5' : '1' }}" data-key="{{ $key }}" value="{{ ($values[$key] ?? 0) ?: '' }}" aria-label="{{ $label }} de {{ $person->full_name }}">@else{{ ($values[$key] ?? 0) ?: '' }}@endif</td>
                    @endforeach
                    <td>@if($canCapture)<input type="text" maxlength="255" data-key="notes" value="{{ $entry?->notes }}" aria-label="Observaciones de {{ $person->full_name }}">@else{{ $entry?->notes }}@endif</td>
                </tr>
            @empty
                <tr><td colspan="{{ count(\App\Models\PayrollSlip::INPUTS) + 2 }}" class="empty-row">No hay trabajadores de pago semanal en esta unidad.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if($canCapture && $people->isNotEmpty())
        <form method="POST" action="{{ route('presheets.update', [$unit, $start->toDateString()]) }}" id="preForm" class="form-actions">@csrf @method('PUT')
            <input type="hidden" name="rows"><input type="hidden" name="enviar" value="0">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
            <button class="btn btn-primary" type="submit" data-send><i class="bi bi-send"></i> Guardar y enviar a RH</button>
        </form>
    @endif
</div>
@push('scripts')
<script>
    (function () {
        var form = document.getElementById('preForm');
        if (!form) { return; }
        var dirty = false;
        document.querySelectorAll('[data-person] input').forEach(function (input) { input.addEventListener('input', function () { dirty = true; }); });
        form.addEventListener('submit', function (event) {
            var data = {}, bad = null, send = !!(event.submitter && event.submitter.hasAttribute('data-send'));
            document.querySelectorAll('[data-person]').forEach(function (row) {
                var values = data[row.dataset.person] = {};
                row.querySelectorAll('input').forEach(function (input) {
                    if (!input.checkValidity()) { bad = bad || input; }
                    values[input.dataset.key] = input.type === 'text' ? input.value : Number(input.value || 0);
                });
            });
            if (bad) { event.preventDefault(); bad.reportValidity(); return; }
            if (send && !confirm('¿Enviar a Recursos Humanos? Después solo RH puede devolverla para corregir.')) { event.preventDefault(); return; }
            form.elements.rows.value = JSON.stringify(data);
            form.elements.enviar.value = send ? '1' : '0';
            dirty = false;
        });
        window.addEventListener('beforeunload', function (event) { if (dirty) { event.preventDefault(); } });
    })();
</script>
@endpush
@endsection
