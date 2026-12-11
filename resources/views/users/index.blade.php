@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Usuarios</h2>
            <p>Cuentas de acceso, centros de costos y permisos por módulo.</p>
        </div>
        <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo usuario</a>
    </div>
    <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
        <input type="hidden" name="page" value="1">
        <div style="max-width:320px;">
            <label>Departamento</label>
            <select name="department" onchange="this.form.submit()">
                @foreach($departments as $key => $label)
                    <option value="{{ $key }}" @selected(request('department', '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="max-width:320px;">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Nombre o usuario">
        </div>
        <div><button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Departamento</th>
                    <th>Centros de costos</th>
                    <th>Permisos extra</th>
                    <th>Activo</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>{{ $u->name }}</td>
                        <td>{{ $u->username }}</td>
                        <td style="text-transform:uppercase;">{{ $u->role }}</td>
                        <td>{{ $u->department ? ucfirst($u->department) : '-' }}</td>
                        <td>{{ $u->costCenters->isNotEmpty() ? $u->costCenters->pluck('name')->join(', ') : 'Sin asignar' }}</td>
                        <td>{{ count($u->grantedModules()) > 0 ? implode(', ', array_map(fn ($module) => $moduleOptions[$module] ?? $module, $u->grantedModules())) : 'Sin permisos extra' }}</td>
                        <td>{{ $u->active ? 'Si' : 'No' }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-secondary" href="{{ route('users.index', array_filter(['selected_user' => $u->id, 'department' => request('department', ''), 'page' => $users->currentPage()])) }}">Permisos</a>
                                <a class="btn btn-secondary" href="{{ route('users.edit', $u) }}?page={{ $users->currentPage() }}">Editar</a>
                                @include('partials.delete-record', ['deletableRecord' => $u])
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $users->links() }}</div>
</div>

@if($selectedUser)
    <div class="backdrop" id="permissionsBackdrop" aria-hidden="false" role="dialog" aria-modal="true" aria-labelledby="permissionsTitle">
        <div class="modal" role="document" style="width:min(860px, 94vw); max-height:90vh; overflow-y:auto;">
            <header>
                <strong id="permissionsTitle">Permisos de {{ $selectedUser->name }}</strong>
                <a
                    href="{{ route('users.index', array_filter(['department' => request('department', ''), 'page' => request('page', $users->currentPage())])) }}"
                    class="close-x"
                    aria-label="Cerrar"
                    style="text-decoration:none;"
                >×</a>
            </header>
            <div class="content">
                <p style="margin:0 0 6px; color:#6b7280;">
                    Rol: <strong>{{ $roles[$selectedUser->role] ?? $selectedUser->role }}</strong> ·
                    Módulo de su departamento: <strong>{{ collect($selectedUser->homeModules())->map(fn ($m) => $moduleOptions[$m] ?? $m)->implode(', ') ?: 'Ninguno' }}</strong>
                </p>
                <p style="margin:0 0 16px; color:#6b7280;">
                    Un administrador controla por completo el módulo de su departamento. Un auxiliar solo puede hacer las acciones marcadas abajo.
                </p>
                <form method="POST" action="{{ route('users.permissions', $selectedUser) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="page" value="{{ request('page', $users->currentPage()) }}">
                    <input type="hidden" name="department" value="{{ request('department', '') }}">
                    <h3 style="font-size:1rem; margin:0 0 8px;">Acceso especial completo a otros módulos</h3>
                    <div class="check-grid">
                        @foreach($moduleOptions as $moduleKey => $label)
                            @continue(in_array($moduleKey, $selectedUser->homeModules(), true) && $selectedUser->role === 'admin')
                            <label class="check-card">
                                <input type="checkbox" name="module_permissions[]" value="{{ $moduleKey }}" {{ in_array($moduleKey, old('module_permissions', $selectedUser->grantedModules()), true) ? 'checked' : '' }}>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <h3 style="font-size:1rem; margin:18px 0 8px;">Acciones por módulo (auxiliares o acceso parcial)</h3>
                    @include('users.partials.module-actions', [
                        'modules' => $moduleCatalog,
                        'selected' => old('module_actions', collect(array_keys($moduleCatalog))->mapWithKeys(fn ($m) => [$m => $selectedUser->grantedActions($m)])->all()),
                    ])
                    <div class="actions" style="margin-top:18px;">
                        <a class="btn btn-secondary" href="{{ route('users.index', array_filter(['department' => request('department', ''), 'page' => request('page', $users->currentPage())])) }}">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar permisos</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
