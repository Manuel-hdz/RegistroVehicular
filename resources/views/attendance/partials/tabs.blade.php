<div class="at-tabs">
    <a class="btn btn-sm {{ request()->routeIs('attendance.daily') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('attendance.daily') }}"><i class="bi bi-calendar-day"></i> Día</a>
    <a class="btn btn-sm {{ request()->routeIs('attendance.period') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('attendance.period') }}"><i class="bi bi-calendar-range"></i> Periodo</a>
    <a class="btn btn-sm {{ request()->routeIs('attendance.shifts') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('attendance.shifts') }}"><i class="bi bi-clock"></i> Turnos</a>
    <a class="btn btn-sm {{ request()->routeIs('attendance.devices') ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('attendance.devices') }}"><i class="bi bi-phone"></i> Checador</a>
</div>
