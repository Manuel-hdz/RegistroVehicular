@php
    $me = auth()->user();
    $tabs = array_filter([
        'payroll.index' => ['Nóminas', 'bi-cash-stack', ['payroll.index', 'payroll.show', 'payroll.slip', 'payroll.compare*']],
        'payroll.workers' => $me->canPerform('nominas', 'configurar') ? ['Trabajadores', 'bi-people', ['payroll.workers']] : null,
        'payroll.recurrings' => $me->canPerform('nominas', 'calcular') ? ['Bonos y descuentos fijos', 'bi-arrow-repeat', ['payroll.recurrings']] : null,
        'payroll.accumulated' => ['Acumulados', 'bi-bar-chart', ['payroll.accumulated']],
        'payroll.settings' => $me->canPerform('nominas', 'configurar') ? ['Conceptos y valores', 'bi-sliders', ['payroll.settings']] : null,
    ]);
@endphp
<div class="card" role="navigation" aria-label="Nóminas" style="display:flex; flex-direction:row; align-items:center; gap:6px; flex-wrap:wrap;">
    <h2 style="margin:0 12px 0 0; font-size:1.15rem;"><i class="bi bi-cash-coin"></i> Nóminas</h2>
    @foreach($tabs as $route => [$label, $icon, $active])
        <a class="btn btn-sm {{ request()->routeIs($active) ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route($route) }}" @if(request()->routeIs($active)) aria-current="page" @endif><i class="bi {{ $icon }}"></i> {{ $label }}</a>
    @endforeach
</div>
@if(! empty($stale))
    <div class="error"><span>{{ $stale }} @if($me->canPerform('nominas', 'configurar'))<a href="{{ route('payroll.settings') }}">Capturar valores</a>@endif</span></div>
@endif
