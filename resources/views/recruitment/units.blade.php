@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
<div class="card">
    <div class="page-head"><div><h2>Unidades y quién captura</h2><p>Recursos Humanos ve todas. Los demás usuarios solo ven y capturan en las unidades que se marquen aquí.</p></div></div>
    @if($users->isEmpty())
        <div class="alert alert-info"><i class="bi bi-info-circle"></i> Aún no hay usuarios de las unidades con permiso de Reclutamiento o Pre-nómina. El administrador lo da en <strong>Configuración › Usuarios</strong> (consultar y capturar) y después aparecen aquí.</div>
    @endif
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%;">
            <thead><tr><th>Unidad</th><th>Quién captura</th></tr></thead>
            <tbody>
                @forelse($units as $unit)
                    <tr>
                        <td><strong>{{ $unit->name }}</strong>@unless($unit->active) <span class="pill">Inactiva</span>@endunless</td>
                        <td>
                            @if($canEdit)
                                <form method="POST" action="{{ route('recruitment.units.update', $unit) }}" style="display:flex; gap:8px 16px; flex-wrap:wrap; align-items:center; margin:0;">
                                    @csrf
                                    @method('PUT')
                                    @foreach($users as $user)<label class="check-inline"><input type="checkbox" name="users[]" value="{{ $user->id }}" @checked($unit->users->contains('id', $user->id))> {{ $user->name }}</label>@endforeach
                                    <label class="check-inline text-soft"><input type="checkbox" name="active" value="1" @checked($unit->active)> Unidad activa</label>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Guardar</button>
                                </form>
                            @else
                                {{ $unit->users->pluck('name')->implode(', ') ?: '—' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="empty-row">Aún no hay unidades.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($canEdit)
        <form method="POST" action="{{ route('recruitment.units.store') }}" class="filter-bar" style="margin:16px 0 0;">
            @csrf
            <div class="filter-wide"><label for="name">Agregar unidad</label><input id="name" name="name" list="missingUnits" maxlength="120" required>
                <datalist id="missingUnits">@foreach($missing as $name)<option value="{{ $name }}">@endforeach</datalist>
                <span class="form-hint">Escríbela igual que el centro de costos de Personal, para que cuadren sus altas y bajas.</span></div>
            <div class="filter-actions"><button class="btn btn-secondary" type="submit">Agregar</button></div>
        </form>
    @endif
</div>
@endsection
