@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Mi equipo</h2>
    <p style="margin:0 0 16px; color:#6b7280;">
        Auxiliares de tu departamento. Siempre pueden consultar el módulo; aquí decides qué más pueden hacer en
        <strong>{{ collect($modules)->pluck('label')->implode(', ') }}</strong>.
    </p>

    @if($members->isEmpty())
        <p class="text-muted">No hay auxiliares en tu departamento. El superadministrador los da de alta en Configuración → Usuarios.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Permisos</th>
                        <th>Activo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($members as $member)
                        <tr>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->username }}</td>
                            <td>
                                @php($labels = collect($modules)->flatMap(fn ($module, $key) => collect($member->grantedActions($key))->map(fn ($action) => $module['actions'][$action] ?? $action)))
                                {{ $labels->isEmpty() ? 'Solo consulta' : $labels->implode(', ') }}
                            </td>
                            <td>{{ $member->active ? 'Sí' : 'No' }}</td>
                            <td><a class="btn btn-secondary" href="{{ route('team.index', ['member' => $member->id]) }}">Permisos</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@if($selectedMember)
    <div class="card" style="margin-top:16px;">
        <h3 style="margin-top:0">Permisos de {{ $selectedMember->name }}</h3>
        <form method="POST" action="{{ route('team.update', $selectedMember) }}">
            @csrf
            @method('PATCH')
            @include('users.partials.module-actions', [
                'modules' => $modules,
                'selected' => collect(array_keys($modules))->mapWithKeys(fn ($m) => [$m => $selectedMember->grantedActions($m)])->all(),
            ])
            <div class="actions" style="margin-top:12px; display:flex; gap:8px;">
                <a class="btn btn-secondary" href="{{ route('team.index') }}">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar permisos</button>
            </div>
        </form>
    </div>
@endif
@endsection
