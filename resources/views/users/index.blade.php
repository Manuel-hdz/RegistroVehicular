@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Usuarios</h2>
            <p>Cuentas de acceso, centros de costos y permisos por módulo.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('user-invitations.index') }}" class="btn btn-secondary"><i class="bi bi-envelope"></i> Invitar por correo</a>
            <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo usuario</a>
        </div>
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
        <div style="max-width:140px;">
            <label for="por_pagina">Por página</label>
            <select id="por_pagina" name="por_pagina" onchange="this.form.submit()">
                @foreach([20, 50, 100] as $size)<option value="{{ $size }}" @selected((int) request('por_pagina', 20) === $size)>{{ $size }}</option>@endforeach
            </select>
        </div>
        <div><button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button></div>
    </form>

    {{-- Selección múltiple: las casillas de la tabla pertenecen a este formulario (atributo form). --}}
    <form method="POST" action="{{ route('users.bulk') }}" id="bulkForm" class="bulk-bar"
          style="display:none; gap:10px; align-items:center; flex-wrap:wrap; padding:10px 12px; margin:10px 0; background:#eef4f0; border-radius:10px;">
        @csrf
        @method('PATCH')
        <strong id="bulkCount">0 seleccionados</strong>
        <select name="bulk_action" id="bulkAction" style="width:auto;" aria-label="Acción para los seleccionados">
            <option value="permisos">Aplicar los mismos permisos…</option>
            <option value="activar">Activar</option>
            <option value="desactivar">Desactivar</option>
            <option value="eliminar">Eliminar</option>
        </select>
        <button type="submit" class="btn btn-primary">Aplicar</button>
        <button type="button" class="btn btn-secondary" id="bulkClear">Quitar selección</button>

        <div class="backdrop" id="bulkPermissions" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="bulkPermissionsTitle">
            <div class="modal" role="document" style="width:min(860px, 94vw); max-height:90vh; overflow-y:auto;">
                <header>
                    <strong id="bulkPermissionsTitle">Mismos permisos para <span data-bulk-count>0</span> usuarios</strong>
                    <button type="button" class="close-x" aria-label="Cerrar" data-bulk-close style="border:0; background:none;">×</button>
                </header>
                <div class="content">
                    <label class="check-card" style="margin-bottom:12px;">
                        <input type="checkbox" name="keep_current" value="1">
                        <span>Conservar los permisos que ya tienen y solo agregar los marcados (si no se marca, se reemplazan)</span>
                    </label>
                    <h3 style="font-size:1rem; margin:0 0 8px;">Acceso especial completo a otros módulos</h3>
                    <div class="check-grid">
                        @foreach($moduleOptions as $moduleKey => $label)
                            <label class="check-card"><input type="checkbox" name="module_permissions[]" value="{{ $moduleKey }}"><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                    <h3 style="font-size:1rem; margin:18px 0 8px;">Acciones por módulo (auxiliares o acceso parcial)</h3>
                    @include('users.partials.module-actions', ['modules' => $moduleCatalog, 'selected' => []])
                    <div class="actions" style="margin-top:18px;">
                        <button type="button" class="btn btn-secondary" data-bulk-close>Cancelar</button>
                        <button type="submit" class="btn btn-primary" data-bulk-confirm>Aplicar a <span data-bulk-count>0</span> usuarios</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" id="bulkAll" aria-label="Seleccionar todos los de esta página"></th>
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
                        <td><input type="checkbox" class="bulk-user" form="bulkForm" name="user_ids[]" value="{{ $u->id }}" aria-label="Seleccionar a {{ $u->name }}"></td>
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

<script>
(() => {
    const form = document.getElementById('bulkForm');
    const boxes = [...document.querySelectorAll('.bulk-user')];
    const all = document.getElementById('bulkAll');
    const action = document.getElementById('bulkAction');
    const modal = document.getElementById('bulkPermissions');
    const selected = () => boxes.filter((box) => box.checked);
    const refresh = () => {
        const count = selected().length;
        form.style.display = count === 0 ? 'none' : 'flex';
        document.getElementById('bulkCount').textContent = count + (count === 1 ? ' seleccionado' : ' seleccionados');
        document.querySelectorAll('[data-bulk-count]').forEach((el) => el.textContent = count);
        all.checked = count > 0 && count === boxes.length;
        all.indeterminate = count > 0 && count < boxes.length;
    };
    boxes.forEach((box) => box.addEventListener('change', refresh));
    all.addEventListener('change', () => { boxes.forEach((box) => box.checked = all.checked); refresh(); });
    document.getElementById('bulkClear').addEventListener('click', () => { boxes.forEach((box) => box.checked = false); refresh(); });
    modal.querySelectorAll('[data-bulk-close]').forEach((el) => el.addEventListener('click', () => modal.setAttribute('aria-hidden', 'true')));
    form.addEventListener('submit', (event) => {
        const names = selected().map((box) => box.closest('tr').children[1].textContent.trim());
        if (action.value === 'permisos' && modal.getAttribute('aria-hidden') === 'true') {
            event.preventDefault();
            modal.setAttribute('aria-hidden', 'false');
            return;
        }
        const verb = { permisos: 'aplicar estos permisos a', activar: 'activar a', desactivar: 'desactivar a', eliminar: 'ELIMINAR permanentemente a' }[action.value];
        const extra = action.value === 'eliminar' ? '\n\nSolo se eliminan quienes no han capturado registros; a los demás se les avisa para desactivarlos.' : '';
        if (!confirm('¿Seguro que quieres ' + verb + ' ' + names.length + ' usuarios?\n\n' + names.join('\n') + extra)) event.preventDefault();
    });
    refresh();
})();
</script>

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
