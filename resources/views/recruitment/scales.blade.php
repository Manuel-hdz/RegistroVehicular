@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
<div class="card">
    <div class="page-head"><div><h2>Tabuladores de sueldo</h2><p>Rango de sueldo diario de cada puesto por unidad. Solo lo ve quien tiene el permiso de tabuladores.</p></div></div>
    @if($units->count() > 1)
        <form method="GET" class="filter-bar">@include('recruitment.unit-filter')<div class="filter-actions"><button class="btn btn-secondary" type="submit">Ver</button></div></form>
    @endif
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Unidad</th><th>Puesto</th><th style="text-align:right;">Mínimo diario</th><th style="text-align:right;">Máximo diario</th><th>Vigente desde</th><th>Nota</th><th></th></tr></thead>
            <tbody>
                @forelse($scales as $scale)
                    <tr>
                        <td>{{ $scale->unit->name }}</td><td>{{ $scale->profile->name }}</td>
                        <td style="text-align:right;">${{ number_format($scale->daily_min, 2) }}</td><td style="text-align:right;">${{ number_format($scale->daily_max, 2) }}</td>
                        <td>{{ $scale->effective_on->format('d/m/Y') }}</td><td>{{ $scale->notes }}</td>
                        <td><div class="table-actions"><form method="POST" action="{{ route('recruitment.scales.destroy', $scale) }}" onsubmit="return confirm('¿Eliminar este tabulador?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" type="submit" aria-label="Eliminar tabulador de {{ $scale->profile->name }}"><i class="bi bi-x-lg"></i></button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">Aún no hay tabuladores.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <h3 class="section-title"><i class="bi bi-cash-coin"></i> Capturar tabulador</h3>
    @if($profiles->isEmpty())
        <p class="text-soft" style="margin:0;">Primero registra los <a href="{{ route('recruitment.profiles.index') }}">perfiles de puesto</a>.</p>
    @else
        <form method="POST" action="{{ route('recruitment.scales.store') }}">
            @csrf
            <div class="form-grid">
                <div><label for="hr_unit_id">Unidad *</label><select id="hr_unit_id" name="hr_unit_id" required><option value="">Selecciona una opción</option>@foreach($units->where('active', true) as $unit)<option value="{{ $unit->id }}" @selected((int) old('hr_unit_id') === $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
                <div><label for="job_profile_id">Puesto *</label><select id="job_profile_id" name="job_profile_id" required><option value="">Selecciona una opción</option>@foreach($profiles as $profile)<option value="{{ $profile->id }}" @selected((int) old('job_profile_id') === $profile->id)>{{ $profile->name }}</option>@endforeach</select></div>
                <div><label for="effective_on">Vigente desde *</label><input type="date" id="effective_on" name="effective_on" value="{{ old('effective_on', today()->toDateString()) }}" required></div>
                <div><label for="daily_min">Sueldo diario mínimo *</label><input type="number" id="daily_min" name="daily_min" min="0.01" step="0.01" value="{{ old('daily_min') }}" required></div>
                <div><label for="daily_max">Sueldo diario máximo *</label><input type="number" id="daily_max" name="daily_max" min="0.01" step="0.01" value="{{ old('daily_max') }}" required></div>
                <div><label for="notes">Nota</label><input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
            </div>
            <span class="form-hint">Si ese puesto ya tiene tabulador en la unidad, se actualiza.</span>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar tabulador</button></div>
        </form>
    @endif
</div>
@endsection
