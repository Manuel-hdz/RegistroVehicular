<nav class="nav nav-tabs mb-3" aria-label="Clínica">
    <a class="nav-link {{ request()->routeIs('clinic.consultations.*') ? 'active' : '' }}" href="{{ route('clinic.consultations.index') }}">Consultas</a>
    <a class="nav-link {{ request()->routeIs('clinic.medicines.*') ? 'active' : '' }}" href="{{ route('clinic.medicines.index') }}">Medicamentos</a>
    <a class="nav-link {{ request()->routeIs('clinic.index') ? 'active' : '' }}" href="{{ route('clinic.index') }}">Historiales</a>
    <a class="nav-link {{ request()->routeIs('clinic.periodic') ? 'active' : '' }}" href="{{ route('clinic.periodic') }}">Periódicos</a>
    <a class="nav-link {{ request()->routeIs('clinic.companies.*') ? 'active' : '' }}" href="{{ route('clinic.companies.index') }}">Empresas externas</a>
    <a class="nav-link {{ request()->routeIs('clinic.doctors.*') ? 'active' : '' }}" href="{{ route('clinic.doctors.index') }}">Médico designado</a>
    <a class="nav-link {{ request()->routeIs('clinic.reports') ? 'active' : '' }}" href="{{ route('clinic.reports') }}">Reportes</a>
</nav>
