@extends('layouts.app')

@push('head')
<style>
    .report-chart { height:270px; }
    .print-head { display:none; }
    @media print {
        .recruitment-tabs, .filter-bar, .page-actions, .chart-save, .helpf-launcher, .helpf-panel, [class^="chatf"], [class*=" chatf"] { display:none !important; }
        .print-head { display:block; margin-bottom:12px; border-bottom:2px solid #006847; padding-bottom:6px; }
        .chart-card { break-inside:avoid; }
    }
</style>
@endpush

@section('content')
@include('recruitment.tabs')
@php($query = array_filter(['desde' => $from->toDateString(), 'hasta' => $to->toDateString(), 'unidad' => $unit?->id]))
<div class="print-head"><strong>Concreto Lanzado de Fresnillo MARCA · Reclutamiento{{ $unit ? ' · '.$unit->name : '' }}</strong><br><small>Del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }} · Generado el {{ now()->format('d/m/Y H:i') }}</small></div>
<div class="card">
    <div class="page-head">
        <div><h2>Reporte {{ $detailed ? 'detallado' : 'general' }}</h2><p>Vacantes solicitadas en el periodo{{ $detailed ? ', con sus postulantes, etapas y médicos' : '. Las canceladas no cuentan' }}.</p></div>
        <div class="page-actions">
            <a class="btn btn-sm {{ $detailed ? 'btn-outline-primary' : 'btn-primary' }}" href="{{ route('recruitment.reports', $query) }}">General</a>
            <a class="btn btn-sm {{ $detailed ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('recruitment.reports', $query + ['reporte' => 'detallado']) }}">Detallado</a>
            <button class="btn btn-sm btn-secondary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir o PDF</button>
        </div>
    </div>
    <form method="GET" class="filter-bar">
        @if($detailed)<input type="hidden" name="reporte" value="detallado">@endif
        @include('recruitment.unit-filter')
        <div><label for="fFrom">Desde</label><input type="date" id="fFrom" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="fTo">Hasta</label><input type="date" id="fTo" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Ver</button></div>
    </form>
    <div class="stat-grid">
        <div class="stat-tile"><small>Solicitado</small><strong>{{ $total['requested'] }}</strong></div>
        <div class="stat-tile"><small>Contratado</small><strong>{{ $total['hired'] }}</strong></div>
        <div class="stat-tile"><small>Pendiente</small><strong>{{ $total['pending'] }}</strong></div>
        <div class="stat-tile"><small>Avance</small><strong>{{ $total['requested'] ? round($total['hired'] / $total['requested'] * 100) : 0 }}%</strong></div>
    </div>
    @if($loose->where('status', 'contratado')->isNotEmpty())
        <p class="form-hint">Además hay {{ $loose->where('status', 'contratado')->count() }} contratado(s) sin vacante ligada: no cuentan en estas cifras.</p>
    @endif
</div>

@if($detailed)
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%;">
                <thead><tr><th>Vacante</th><th>Unidad y puesto</th><th>Avance</th><th>Postulante</th>@foreach(\App\Models\JobCandidate::STAGES as $label)<th>{{ $label }}</th>@endforeach<th>Estado</th></tr></thead>
                <tbody>
                    @foreach($vacancies as $vacancy)
                        @forelse($vacancy->candidates as $candidate)
                            <tr>
                                @include('recruitment.report-vacancy', ['first' => $loop->first])
                                @include('recruitment.report-candidate')
                            </tr>
                        @empty
                            <tr>
                                @include('recruitment.report-vacancy', ['first' => true])
                                <td colspan="8" class="text-soft">Sin postulantes.</td>
                            </tr>
                        @endforelse
                    @endforeach
                    @foreach($loose as $candidate)
                        <tr><td class="text-soft">Sin vacante</td><td>{{ $candidate->unit->name }}<div class="text-soft">{{ $candidate->position }}</div></td><td>—</td>@include('recruitment.report-candidate')</tr>
                    @endforeach
                    @if($vacancies->isEmpty() && $loose->isEmpty())<tr><td colspan="11" class="empty-row">Sin vacantes ni postulantes en el periodo.</td></tr>@endif
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card">
        <h3 class="section-title"><i class="bi bi-table"></i> Por unidad y puesto</h3>
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%;">
                <thead><tr><th>Unidad</th><th>Puesto</th><th style="text-align:right;">Solicitado</th><th style="text-align:right;">Contratado</th><th style="text-align:right;">Pendiente</th></tr></thead>
                <tbody>
                    @forelse($byPosition as $row)
                        <tr><td>{{ $row['unit'] }}</td><td>{{ $row['position'] }}</td><td style="text-align:right;">{{ $row['requested'] }}</td><td style="text-align:right;">{{ $row['hired'] }}</td><td style="text-align:right;">{{ $row['pending'] }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="empty-row">Sin vacantes en el periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="row g-2">
        @foreach($charts as $chart)
            <div class="col-12 col-lg-6 chart-card">
                <div class="card" style="height:100%; margin:0;">
                    <div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start;">
                        <h5 style="margin:0 0 8px;">{{ $chart['title'] }}</h5>
                        @if(collect($chart['series'])->flatten()->sum() > 0)<button type="button" class="btn btn-sm btn-outline-secondary chart-save" style="width:auto; white-space:nowrap;"><i class="bi bi-image"></i> Descargar imagen</button>@endif
                    </div>
                    @if(collect($chart['series'])->flatten()->sum() > 0)
                        <div class="report-chart"><canvas data-chart='@json($chart)' role="img" aria-label="{{ $chart['title'] }}"></canvas></div>
                    @else
                        <p class="text-soft" style="margin:0;">Sin datos en el periodo.</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@if(! $detailed)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.querySelectorAll('canvas[data-chart]').forEach(function (el) {
        const c = JSON.parse(el.dataset.chart);
        const colors = ["#2563eb"];
        const round = c.type === 'doughnut';
        const names = Object.keys(c.series);
        const tone = { Contratado: '#0d8a5f', Solicitado: '#2563eb', Pendiente: '#d97706', Altas: '#0d8a5f', Bajas: '#b42318' };
        const chart = new Chart(el, {
            type: c.type,
            data: { labels: c.labels, datasets: names.map((name, i) => ({ label: name, data: c.series[name], borderRadius: round ? 0 : 6,
                backgroundColor: round ? ['#2563eb', '#0d8a5f', '#b42318', '#64748b'] : (tone[name] || colors[i]) })) },
            options: { responsive: true, maintainAspectRatio: false, animation: false,
                scales: round ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { display: round || names.length > 1, position: round ? 'bottom' : 'top', labels: { boxWidth: 14 } } } }
        });
        // Imagen para presentaciones: fondo blanco y con el título.
        el.closest('.card').querySelector('.chart-save').addEventListener('click', function () {
            const image = document.createElement('canvas');
            const pad = Math.round(el.width * .06);
            image.width = el.width;
            image.height = el.height + pad;
            const ctx = image.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, image.width, image.height);
            ctx.fillStyle = '#1f2937';
            ctx.font = 'bold ' + Math.round(pad * .5) + 'px sans-serif';
            ctx.fillText(c.title, 10, pad * .65);
            ctx.drawImage(chart.canvas, 0, pad);
            const link = document.createElement('a');
            link.download = c.title + '.png';
            link.href = image.toDataURL('image/png');
            link.click();
        });
    });
</script>
@endpush
@endif
