@extends('layouts.app')

@push('head')
<style>
  .filters-top {
    display:flex;
    gap:10px;
    align-items:flex-end;
    flex-wrap:wrap;
    padding:10px;
    margin-bottom:12px;
    border:1px solid var(--line);
    border-radius:10px;
    background:#fff;
  }
  .filters-top .filter-item { display:flex; flex-direction:column; gap:6px; flex:1 1 180px; min-width: 180px; }
  .filters-top .form-label { margin:0; font-size:.76rem; color:var(--grey-700); font-weight:700; }
  .filters-top .form-select, .filters-top .form-control { min-width: 180px; border-radius:8px; }
  .module-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:12px; margin-bottom:8px; }
  .module-tile { display:flex; align-items:center; gap:12px; padding:14px 16px; background:#fff; border:1px solid var(--line); border-radius:12px; color:var(--grey-900); transition:border-color .15s ease, box-shadow .15s ease; }
  .module-tile:hover { border-color:var(--green); box-shadow:0 4px 14px rgba(0,104,71,.10); color:var(--grey-900); }
  .module-tile .icon { width:40px; height:40px; flex:0 0 40px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#e8f4ee; color:var(--green); font-size:1.2rem; }
  .module-tile strong { display:block; font-size:.95rem; }
  .module-tile small { display:block; font-size:.78rem; }
  .equal-card { height:100%; display:flex; flex-direction:column; }
  .equal-card canvas { max-width:100%; height:240px; }
  .section-title {
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin:16px 0 10px;
    padding:0 4px;
  }
  @media (max-width: 900px){ .equal-card canvas { height:200px; } }
</style>
@endpush

@section('content')
@php($homeName = trim(auth()->user()->name ?? '') !== '' ? \Illuminate\Support\Str::before(trim(auth()->user()->name), ' ') : auth()->user()->username)
@php($hour = (int) now(config('audit.timezone'))->format('G'))
<div class="page-head" style="margin-bottom:16px;">
  <div>
    <h2>{{ $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches') }}, {{ $homeName }}</h2>
    <p>Elige un módulo o presiona <kbd>Ctrl K</kbd> para buscar cualquier opción del menú.</p>
  </div>
</div>

<div class="module-grid">
  @foreach(\App\Support\Navigation::for(auth()->user()) as $group)
    @continue($group['key'] === 'inicio')
    <a class="module-tile" href="{{ route($group['items'][0]['route']) }}">
      <span class="icon"><i class="bi {{ $group['icon'] }}"></i></span>
      <span><strong>{{ $group['label'] }}</strong><small>{{ $group['items'][0]['label'] }}{{ count($group['items']) > 1 ? ' y '.(count($group['items']) - 1).' más' : '' }}</small></span>
    </a>
  @endforeach
</div>

<div class="section-title"><h4 style="margin:0">Registro vehicular · últimos 7 días</h4></div>
<div class="filters-top">
  <form method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
    <div class="filter-item">
      <label class="form-label">Vehiculo</label>
      <select name="vehicle_id" class="form-select form-select-sm">
        <option value="">Todos</option>
        @foreach($vehicles as $v)
          <option value="{{ $v->id }}" @selected((string)request('vehicle_id') === (string)$v->id)>{{ $v->identifier }}</option>
        @endforeach
      </select>
    </div>
    <div class="filter-item">
      <label class="form-label">Conductor</label>
      <select name="driver_id" class="form-select form-select-sm">
        <option value="">Todos</option>
        @foreach($drivers as $d)
          <option value="{{ $d->id }}" @selected((string)request('driver_id') === (string)$d->id)>{{ $d->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="ms-auto d-flex gap-2 flex-wrap">
      <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel me-1"></i>Aplicar</button>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('public.dashboard') }}">Limpiar</a>
    </div>
  </form>
</div>

<div class="row g-2" style="margin-bottom:12px;">
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Salidas por d&iacute;a</h5>
      <div class="p-2"><canvas id="chartDays7"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Top 5 equipos por salidas</h5>
      <div class="p-2"><canvas id="chartTopVehicles7"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Top 5 equipos por kilometros</h5>
      <div class="p-2"><canvas id="chartTopKm7"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Top 5 conductores por salidas</h5>
      <div class="p-2"><canvas id="chartTopDrivers7"></canvas></div>
    </div>
  </div>
</div>

<div class="section-title">
  <h4 style="margin:0">Ultimos 30 dias</h4>
  <small class="text-muted">Comparativo extendido</small>
</div>
<div class="row g-2">
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Salidas por d&iacute;a</h5>
      <div class="p-2"><canvas id="chartDays30"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Top 5 equipos por salidas</h5>
      <div class="p-2"><canvas id="chartTopVehicles30"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Top 5 equipos por kilometros</h5>
      <div class="p-2"><canvas id="chartTopKm30"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card equal-card">
      <h5 class="px-2 pt-2" style="margin:0;">Top 5 conductores por salidas</h5>
      <div class="p-2"><canvas id="chartTopDrivers30"></canvas></div>
    </div>
  </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  const days7 = @json($days7 ?? []);
  const series7 = @json($series7 ?? []);
  const days30 = @json($days30 ?? []);
  const series30 = @json($series30 ?? []);

  const tv7 = @json(($topVehicles7 ?? collect())->map(fn($r)=>[$r->vehicle?->identifier ?? 'N/A', (int)$r->total]));
  const tkm7 = @json(($topKm7 ?? collect())->map(fn($r)=>[$r->vehicle?->identifier ?? 'N/A', (int)$r->km]));
  const td7 = @json(($topDrivers7 ?? collect())->map(fn($r)=>[$r->driver?->name ?? 'N/A', (int)$r->total]));

  const tv30 = @json(($topVehicles30 ?? collect())->map(fn($r)=>[$r->vehicle?->identifier ?? 'N/A', (int)$r->total]));
  const tkm30 = @json(($topKm30 ?? collect())->map(fn($r)=>[$r->vehicle?->identifier ?? 'N/A', (int)$r->km]));
  const td30 = @json(($topDrivers30 ?? collect())->map(fn($r)=>[$r->driver?->name ?? 'N/A', (int)$r->total]));

  function lineChart(el, labels, data, label){
    if (!el || !labels?.length) return;
    new Chart(el, {
      type: 'line',
      data: {
        labels,
        datasets: [{
          label,
          data,
          borderColor:'#0d8a5f',
          backgroundColor:'rgba(13,138,95,.14)',
          tension:.25,
          fill:true
        }]
      },
      options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}} }
    });
  }
  function barChart(el, rows, label){
    if (!el || !rows?.length) return;
    const labels = rows.map(r=>r[0]);
    const data = rows.map(r=>r[1]);
    new Chart(el, {
      type: 'bar',
      data: { labels, datasets: [{ label, data, backgroundColor:'#198754', borderRadius:10 }] },
      options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}} }
    });
  }

  lineChart(document.getElementById('chartDays7'), days7, series7, 'Salidas');
  barChart(document.getElementById('chartTopVehicles7'), tv7, 'Salidas');
  barChart(document.getElementById('chartTopKm7'), tkm7, 'Km');
  barChart(document.getElementById('chartTopDrivers7'), td7, 'Salidas');

  lineChart(document.getElementById('chartDays30'), days30, series30, 'Salidas');
  barChart(document.getElementById('chartTopVehicles30'), tv30, 'Salidas');
  barChart(document.getElementById('chartTopKm30'), tkm30, 'Km');
  barChart(document.getElementById('chartTopDrivers30'), td30, 'Salidas');
</script>
@endpush

@endsection
