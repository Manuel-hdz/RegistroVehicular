@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Estimaciones de Topografía</h2>
            <p>Histórico de SISAD (2012 a 2014), solo consulta. Todo en pesos: el importe es la parte en M.N. más la parte cotizada en dólares, ya convertida al tipo de cambio de la estimación.</p>
        </div>
    </div>

    <form method="GET" class="filter-bar">
        <div>
            <label for="anio">Año</label>
            <select id="anio" name="anio"><option value="">Todos</option>@foreach($years as $y)<option value="{{ $y }}" @selected((string) $year === (string) $y)>{{ $y }}</option>@endforeach</select>
        </div>
        <div class="filter-wide"><label for="obra">Obra</label><input id="obra" name="obra" value="{{ $work }}" placeholder="F-560, NICHO…"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </form>

    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Estimaciones</small><strong>{{ number_format($totals->entries) }}</strong></div>
        <div class="stat-tile"><small>Obras</small><strong>{{ number_format($totals->works) }}</strong></div>
        <div class="stat-tile"><small>Parte M.N.</small><strong>${{ number_format((float) $totals->mn, 2) }}</strong></div>
        <div class="stat-tile"><small>Parte dólares (en pesos)</small><strong>${{ number_format((float) $totals->usd, 2) }}</strong></div>
        <div class="stat-tile"><small>Importe</small><strong>${{ number_format((float) $totals->amount, 2) }}</strong></div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Quincena</th><th>Obra</th><th>Tipo</th><th>Sección</th><th style="text-align:right;">Cantidad</th><th style="text-align:right;">M.N.</th><th style="text-align:right;">Parte dólares</th><th style="text-align:right;">Importe</th></tr></thead>
            <tbody>
                @forelse($estimates as $e)
                    <tr>
                        <td>{{ $e->legacy_id }}</td>
                        <td style="white-space:nowrap;">{{ $e->estimated_on->format('d/m/Y') }}</td>
                        <td>{{ $e->fortnight ?: '—' }}</td>
                        <td><a href="{{ route('mine.estimates', ['obra' => $e->work]) }}">{{ $e->work }}</a>@if($e->category)<div class="text-soft" style="font-size:12px;">{{ $e->category }}</div>@endif</td>
                        <td>{{ $e->work_type ?: '—' }}</td>
                        <td>{{ $e->section ?: '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ number_format($e->quantity, 2) }} {{ $e->unit }}</td>
                        <td style="text-align:right;">{{ number_format($e->total_mn, 2) }}</td>
                        <td style="text-align:right;">{{ number_format($e->total_usd, 2) }}</td>
                        <td style="text-align:right;"><strong>{{ number_format($e->amount, 2) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty-row">No hay estimaciones con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $estimates->links() }}</div>
</div>
@endsection
