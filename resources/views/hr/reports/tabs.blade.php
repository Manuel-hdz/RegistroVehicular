<div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
    <h2 style="margin:0;"><i class="bi bi-bar-chart"></i> Reportes de Recursos Humanos</h2>
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
        @foreach(['files' => ['Expedientes', 'bi-folder2-open'], 'movements' => ['Altas y bajas', 'bi-arrow-left-right'], 'headcount' => ['Plantilla', 'bi-diagram-3'], 'contracts' => ['Contratos', 'bi-file-earmark-text'], 'birthdays' => ['Cumpleaños', 'bi-gift']] as $tab => [$label, $icon])
            <a class="btn btn-sm {{ request()->routeIs('hr-reports.'.$tab) ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('hr-reports.'.$tab) }}"><i class="bi {{ $icon }}"></i> {{ $label }}</a>
        @endforeach
    </div>
</div>
