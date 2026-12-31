@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Producción diaria</h2>
            <p>Metros cúbicos producidos por destino del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}.</p>
        </div>
    </div>

    @if($budgets->isNotEmpty())
        <div class="stat-grid" style="margin-bottom:16px;">
            @foreach($budgets as $row)
                <div class="stat-tile">
                    <small>{{ $row['budget']->destination }} · {{ $row['budget']->starts_on->format('d/m/Y') }}–{{ $row['budget']->ends_on->format('d/m/Y') }}</small>
                    <strong>{{ number_format($row['done'], 1) }} / {{ number_format($row['budget']->volume, 0) }} m³</strong>
                    <div class="progress" style="height:6px; margin-top:6px;" role="progressbar" aria-label="Avance" aria-valuenow="{{ round($row['percent']) }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $row['percent'] >= $row['expected'] ? 'bg-success' : 'bg-warning' }}" style="width:{{ min(100, $row['percent']) }}%"></div>
                    </div>
                    <small style="text-transform:none; letter-spacing:0;">{{ number_format($row['percent'], 0) }}% del presupuesto{{ $row['expected'] < 100 ? ' · debería ir en '.number_format($row['expected'], 0).'%' : '' }}</small>
                </div>
            @endforeach
        </div>
    @endif

    @if($canEdit)
        <form method="POST" action="{{ route('production.store') }}" class="panel-soft" style="margin-bottom:16px;">
            @csrf
            <h3 class="section-title"><i class="bi bi-plus-square"></i> Capturar producción del día</h3>
            @error('volumes')<div class="text-danger" style="margin-bottom:8px;">{{ $message }}</div>@enderror
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));">
                <div><label for="produced_on">Fecha *</label><input type="date" id="produced_on" name="produced_on" value="{{ old('produced_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                @foreach(\App\Models\ProductionLog::DESTINATIONS as $i => $d)
                    <div><label for="vol{{ $i }}">{{ ucfirst(mb_strtolower($d)) }} (m³)</label><input type="number" step="0.01" min="0" id="vol{{ $i }}" name="volumes[{{ $d }}]" value="{{ old('volumes.'.$d) }}"></div>
                @endforeach
                <div><label for="destination_other">Otro destino</label><input id="destination_other" name="destination_other" value="{{ old('destination_other') }}" maxlength="60"></div>
                <div><label for="volume_other">Volumen (m³)</label><input type="number" step="0.01" min="0" id="volume_other" name="volume_other" value="{{ old('volume_other') }}"></div>
                <div style="grid-column:1 / -1;"><label for="notes">Observaciones</label><input id="notes" name="notes" value="{{ old('notes') }}" maxlength="200"></div>
            </div>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Registrar</button></div>
        </form>
    @endif

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Ver periodo</button>
            @if(request()->hasAny(['desde', 'hasta']))<a class="btn btn-link" href="{{ route('production.index') }}">Periodo actual</a>@endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead>
                <tr><th>Fecha</th>@foreach($destinations as $d)<th style="text-align:right;">{{ ucfirst(mb_strtolower($d)) }}</th>@endforeach<th style="text-align:right;">Total</th><th>Observaciones</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($days as $date => $rows)
                    <tr>
                        <td style="white-space:nowrap;">{{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</td>
                        @foreach($destinations as $d)
                            @php($v = $rows->where('destination', $d)->sum('volume'))
                            <td style="text-align:right;">{{ $v ? number_format($v, 1) : '—' }}</td>
                        @endforeach
                        <td style="text-align:right;"><strong>{{ number_format($rows->sum('volume'), 1) }}</strong></td>
                        <td>{{ $rows->pluck('notes')->filter()->unique()->implode(' · ') ?: '—' }}</td>
                        <td class="table-actions">
                            @if($canEdit)
                                @foreach($rows->whereNull('legacy_id') as $log)
                                    <form method="POST" action="{{ route('production.destroy', $log) }}" onsubmit="return confirm('¿Eliminar {{ number_format($log->volume, 1) }} m³ de {{ $log->destination }}?')" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Eliminar {{ $log->destination }}" aria-label="Eliminar {{ $log->destination }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $destinations->count() + 4 }}" class="empty-row">Sin producción en este periodo.</td></tr>
                @endforelse
            </tbody>
            @if($days->isNotEmpty())
                <tfoot><tr><th>Total</th>@foreach($destinations as $d)<th style="text-align:right;">{{ number_format($totals[$d] ?? 0, 1) }}</th>@endforeach<th style="text-align:right;">{{ number_format($totals->sum(), 1) }}</th><th colspan="2"></th></tr></tfoot>
            @endif
        </table>
    </div>

    @if($canEdit)
        <details style="margin-top:16px;">
            <summary><strong>Registrar presupuesto de un periodo</strong></summary>
            <form method="POST" action="{{ route('production.budgets.store') }}" class="panel-soft" style="margin-top:8px;">
                @csrf
                <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));">
                    <div><label for="bdestination">Destino *</label><input id="bdestination" name="destination" list="destList" maxlength="60" required></div>
                    <div><label for="starts_on">Del *</label><input type="date" id="starts_on" name="starts_on" required></div>
                    <div><label for="ends_on">Al *</label><input type="date" id="ends_on" name="ends_on" required></div>
                    <div><label for="bvolume">Volumen (m³) *</label><input type="number" step="0.01" min="0.01" id="bvolume" name="volume" required></div>
                </div>
                <datalist id="destList">@foreach($destinations as $d)<option value="{{ $d }}">@endforeach</datalist>
                <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-secondary" type="submit"><i class="bi bi-plus-lg"></i> Guardar presupuesto</button></div>
            </form>
        </details>
    @endif
</div>
@endsection
