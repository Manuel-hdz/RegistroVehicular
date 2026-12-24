@extends('layouts.app')

@push('head')
<style>
  .module-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:12px; margin-bottom:16px; }
  .module-tile { display:flex; align-items:center; gap:12px; padding:12px 14px; background:#fff; border:1px solid var(--line); border-radius:12px; color:var(--grey-900); transition:border-color .15s ease, box-shadow .15s ease; }
  .module-tile:hover { border-color:var(--green); box-shadow:0 4px 14px rgba(0,104,71,.10); color:var(--grey-900); }
  .module-tile .icon { width:36px; height:36px; flex:0 0 36px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#e8f4ee; color:var(--green); font-size:1.1rem; }
  .module-tile strong { font-size:.92rem; }
  .panel-chart { height:240px; }
  @media (max-width: 900px){ .panel-chart { height:200px; } }
  .panel-filter { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin-bottom:12px; }
  .panel-filter label { display:flex; flex-direction:column; font-size:.8rem; color:#6b7280; gap:2px; }
  .panel-filter select, .panel-filter input { width:auto; }
  .pick-item { position:relative; min-width:0; }
  .pick-item > .stat-tile { display:block; height:100%; }
  .pick-box { display:none; position:absolute; top:6px; right:8px; z-index:2; margin:0; }
  .pick-box input { width:18px; height:18px; cursor:pointer; }
  body.picking .pick-box { display:block; }
  body.picking .pick-item.off { opacity:.4; }
  .pick-bar { display:none; position:sticky; top:0; z-index:5; background:#fff7e6; border:1px solid #f3d19e; border-radius:10px; padding:8px 12px; margin-bottom:12px; gap:8px; align-items:center; flex-wrap:wrap; }
  body.picking .pick-bar { display:flex; }
  .print-head { display:none; }
  @media print {
    .panel-filter, .pick-bar, .pick-box, .module-grid, .page-head, .helpf-launcher, .helpf-panel, [class^="chatf"], [class*=" chatf"] { display:none !important; }
    .pick-item.off, .panel-section.off { display:none !important; }
    .pick-item.off-chart { display:none !important; }
    .print-head { display:block; margin-bottom:12px; border-bottom:2px solid #006847; padding-bottom:6px; }
    .card, .pick-item { break-inside:avoid; }
    .col-lg-6 { width:50% !important; flex:0 0 50% !important; }
  }
</style>
@endpush

@section('content')
<div class="page-head" style="margin-bottom:12px;">
    <div>
        <h2>Panel de {{ $title }}</h2>
        <p>Indicadores {{ str_starts_with($periodLabel, 'del ') ? $periodLabel : 'de '.$periodLabel }}. {{ $filters ? '' : 'Los pendientes son al día de hoy.' }}</p>
    </div>
    <button type="button" class="btn btn-secondary" id="pickStart" style="width:auto;"><i class="bi bi-file-earmark-pdf"></i> Generar PDF</button>
</div>

<div class="print-head">
    <strong>Concreto Lanzado de Fresnillo MARCA · Panel de {{ $title }}</strong><br>
    <small>Periodo: {{ $periodLabel }} @foreach($filters as [$label, , $chosen]) @if($chosen)· {{ $label }}: {{ $chosen }} @endif @endforeach· {{ $filters ? 'Fecha:' : 'Pendientes al' }} {{ now()->locale('es')->isoFormat('D MMM YYYY, HH:mm') }} · Generado por {{ auth()->user()->name }}</small>
</div>

<form method="GET" class="panel-filter" id="panelFilter">
    <label>Periodo
        <select name="periodo" id="periodSelect">
            @foreach($periods as $key => $name)
                <option value="{{ $key }}" @selected($period === $key)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label class="range-field" @if($period !== 'rango') hidden @endif>Desde <input type="date" name="desde" value="{{ $from->toDateString() }}"></label>
    <label class="range-field" @if($period !== 'rango') hidden @endif>Hasta <input type="date" name="hasta" value="{{ $to->toDateString() }}"></label>
    @foreach($filters as $name => [$label, $options, $chosen])
        <label>{{ $label }}
            <select name="{{ $name }}">
                <option value="">Todos</option>
                @foreach($options as $option)<option @selected($chosen === $option)>{{ $option }}</option>@endforeach
            </select>
        </label>
    @endforeach
    <button type="submit" class="btn btn-primary" style="width:auto;">Ver</button>
</form>

<div class="pick-bar" role="region" aria-label="Elegir fichas para el PDF">
    <span><i class="bi bi-check2-square"></i> Desmarca las fichas y gráficas que no quieras en el PDF.</span>
    <button type="button" class="btn btn-secondary" id="pickAll" style="width:auto;">Marcar todas</button>
    <button type="button" class="btn btn-primary" id="pickPrint" style="width:auto;"><i class="bi bi-printer"></i> Imprimir o guardar PDF</button>
    <button type="button" class="btn btn-secondary" id="pickCancel" style="width:auto;">Cancelar</button>
</div>

@if($shortcuts)
    <div class="module-grid">
        @foreach($shortcuts as [$label, $icon, $route])
            <a class="module-tile" href="{{ route($route) }}"><span class="icon"><i class="bi {{ $icon }}"></i></span><strong>{{ $label }}</strong></a>
        @endforeach
    </div>
@endif

<div class="card">
    @foreach($sections as [$sectionTitle, $icon, $tiles])
        <div class="panel-section">
        <h3 class="section-title"><i class="bi {{ $icon }}"></i> {{ $sectionTitle }}</h3>
        <div class="stat-grid" style="margin-bottom:16px;">
            @foreach($tiles as $tile)
                <div class="pick-item">
                <label class="pick-box"><input type="checkbox" checked aria-label="Incluir {{ $tile['label'] }} en el PDF"></label>
                {{-- Un pendiente con valor se resalta para que se atienda. --}}
                @php($alert = $tile['tone'] === 'warn' && is_numeric($tile['value']) && $tile['value'] > 0)
                @if($tile['route'])
                    <a class="stat-tile" href="{{ route($tile['route'], $tile['params']) }}" @if($alert) style="border-left:4px solid #d97706;" @endif>
                        <small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong>
                    </a>
                @else
                    <div class="stat-tile"><small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong></div>
                @endif
                </div>
            @endforeach
        </div>
        </div>
    @endforeach
</div>

@isset($hires)
    <div class="pick-item">
        <label class="pick-box"><input type="checkbox" checked aria-label="Incluir Últimos ingresos en el PDF"></label>
        <div class="card">
            <h3 class="section-title"><i class="bi bi-person-plus"></i> Últimos ingresos</h3>
            <p style="color:#6b7280; margin:0 0 8px;">Los 10 más recientes al día de hoy, sin importar el periodo. <a href="{{ route('hr-reports.movements') }}">Ver altas y bajas</a></p>
            <div class="table-responsive">
                <table class="table table-sm" style="width:100%; margin:0;">
                    <thead><tr><th>Ingreso</th><th>No.</th><th>Nombre</th><th>Puesto</th><th>Departamento</th></tr></thead>
                    <tbody>
                        @forelse($hires as $person)
                            <tr>
                                <td style="white-space:nowrap;">{{ $person->hire_date->format('d/m/Y') }}</td>
                                <td>{{ $person->employee_number }}</td>
                                <td><a href="{{ route('personnel.index', ['personnel_id' => $person->id, 'estado' => 'todos']) }}">{{ $person->full_name }}</a>{{ $person->active ? '' : ' (baja)' }}</td>
                                <td>{{ $person->position ?: '—' }}</td>
                                <td>{{ $person->department ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="color:#6b7280;">Sin ingresos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endisset

@if($charts)
    <div class="row g-2" style="margin-top:4px;">
        @foreach($charts as $chart)
            <div class="col-12 col-lg-6 pick-item">
                <label class="pick-box"><input type="checkbox" checked aria-label="Incluir la gráfica {{ $chart['title'] }} en el PDF"></label>
                <div class="card" style="height:100%; margin:0;">
                    <h5 style="margin:0 0 8px;">{{ $chart['title'] }}</h5>
                    @if(collect($chart['series'])->flatten()->sum() > 0)
                        <div class="panel-chart"><canvas data-chart='@json($chart)' aria-label="{{ $chart['title'] }}"></canvas></div>
                    @else
                        <p style="color:#6b7280; margin:0;">Sin datos en el periodo.</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.querySelectorAll('canvas[data-chart]').forEach(function (el) {
        var c = JSON.parse(el.dataset.chart);
        var colors = c.tones || ['#0d8a5f', '#d97706', '#2563eb', '#7c3aed', '#64748b', '#be185d'];
        var round = c.type === 'pie' || c.type === 'doughnut';
        var series = Object.keys(c.series);
        new Chart(el, {
            type: c.type,
            data: {
                labels: c.labels,
                datasets: series.map(function (name, i) {
                    if (round) { return { label: name, data: c.series[name], backgroundColor: c.colors.map(function (n) { return colors[n]; }) }; }
                    return { label: name, data: c.series[name], borderColor: colors[i], backgroundColor: c.type === 'line' ? colors[i] + '24' : colors[i],
                        fill: c.type === 'line', tension: .25, borderRadius: 8 };
                })
            },
            options: { responsive: true, maintainAspectRatio: false, animation: false, scales: c.tones && !round ? { x: { ticks: { autoSkip: false } } } : {}, plugins: { legend: { display: round || series.length > 1, position: round ? 'bottom' : 'top', labels: { boxWidth: 14 } } } }
        });
    });

    // Filtro de periodo: las fechas libres solo con "Otras fechas".
    document.getElementById('periodSelect').addEventListener('change', function () {
        var range = this.value === 'rango';
        document.querySelectorAll('.range-field').forEach(function (f) { f.hidden = !range; });
        if (!range) { document.getElementById('panelFilter').requestSubmit(); }
    });

    // Elegir fichas para el PDF: lo desmarcado no se imprime; una sección sin fichas tampoco.
    function syncPicks() {
        document.querySelectorAll('.pick-item').forEach(function (item) {
            item.classList.toggle('off', !item.querySelector('.pick-box input').checked);
        });
        document.querySelectorAll('.panel-section').forEach(function (section) {
            section.classList.toggle('off', !section.querySelector('.pick-item:not(.off)'));
        });
    }
    document.querySelectorAll('.pick-box input').forEach(function (box) { box.addEventListener('change', syncPicks); });
    document.getElementById('pickStart').addEventListener('click', function () { document.body.classList.add('picking'); });
    document.getElementById('pickCancel').addEventListener('click', function () { document.body.classList.remove('picking'); });
    document.getElementById('pickAll').addEventListener('click', function () {
        document.querySelectorAll('.pick-box input').forEach(function (box) { box.checked = true; });
        syncPicks();
    });
    document.getElementById('pickPrint').addEventListener('click', function () { syncPicks(); window.print(); });
</script>
@endpush
