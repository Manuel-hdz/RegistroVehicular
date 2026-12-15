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
</style>
@endpush

@section('content')
<div class="page-head" style="margin-bottom:12px;">
    <div>
        <h2>Panel de {{ $title }}</h2>
        <p>Indicadores de {{ ucfirst($month->locale('es')->isoFormat('MMMM YYYY')) }}. Los pendientes son al día de hoy.</p>
    </div>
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
        <h3 class="section-title"><i class="bi {{ $icon }}"></i> {{ $sectionTitle }}</h3>
        <div class="stat-grid" style="margin-bottom:16px;">
            @foreach($tiles as $tile)
                {{-- Un pendiente con valor se resalta para que se atienda. --}}
                @php($alert = $tile['tone'] === 'warn' && is_numeric($tile['value']) && $tile['value'] > 0)
                @if($tile['route'])
                    <a class="stat-tile" href="{{ route($tile['route'], $tile['params']) }}" @if($alert) style="border-left:4px solid #d97706;" @endif>
                        <small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong>
                    </a>
                @else
                    <div class="stat-tile"><small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong></div>
                @endif
            @endforeach
        </div>
    @endforeach
</div>

@if($charts)
    <div class="row g-2" style="margin-top:4px;">
        @foreach($charts as $chart)
            <div class="col-12 col-lg-6">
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
        var colors = ['#0d8a5f', '#d97706', '#2563eb', '#7c3aed'];
        var series = Object.keys(c.series);
        new Chart(el, {
            type: c.type,
            data: {
                labels: c.labels,
                datasets: series.map(function (name, i) {
                    return { label: name, data: c.series[name], borderColor: colors[i], backgroundColor: c.type === 'line' ? colors[i] + '24' : colors[i],
                        fill: c.type === 'line', tension: .25, borderRadius: 8 };
                })
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: series.length > 1 } } }
        });
    });
</script>
@endpush
