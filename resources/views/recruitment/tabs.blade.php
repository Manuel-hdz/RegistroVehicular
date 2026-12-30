@php
    $me = auth()->user();
    $tabs = array_filter([
        'recruitment.index' => ['Menú', 'bi-grid', 'recruitment.index'],
        'recruitment.vacancies.index' => ['Vacantes', 'bi-briefcase', 'recruitment.vacancies.*'],
        'recruitment.candidates.index' => ['Postulantes', 'bi-person-lines-fill', 'recruitment.candidates.*'],
        'recruitment.exams.index' => ['Médicos', 'bi-heart-pulse', 'recruitment.exams.*'],
        'recruitment.movements' => ['Altas y bajas', 'bi-arrow-left-right', 'recruitment.movements'],
        'recruitment.reports' => ['Reportes', 'bi-bar-chart', 'recruitment.reports'],
        'recruitment.profiles.index' => ['Perfiles de puesto', 'bi-person-badge', 'recruitment.profiles.*'],
        'recruitment.scales.index' => $me->canPerform('reclutamiento', 'tabuladores') ? ['Tabuladores', 'bi-cash-coin', 'recruitment.scales.*'] : null,
        'recruitment.units.index' => \App\Models\HrUnit::seesAll($me) ? ['Unidades', 'bi-geo-alt', 'recruitment.units.*'] : null,
    ]);
@endphp
<div class="card recruitment-tabs" role="navigation" aria-label="Reclutamiento" style="display:flex; flex-direction:row; align-items:center; gap:6px; flex-wrap:wrap;">
    <h2 style="margin:0 12px 0 0; font-size:1.15rem;"><i class="bi bi-person-plus"></i> Reclutamiento</h2>
    @foreach($tabs as $route => [$label, $icon, $active])
        <a class="btn btn-sm {{ request()->routeIs($active) ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route($route) }}" @if(request()->routeIs($active)) aria-current="page" @endif><i class="bi {{ $icon }}"></i> {{ $label }}</a>
    @endforeach
</div>
