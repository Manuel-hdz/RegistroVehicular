@php
    $user = $user ?? null;
    $selectedCostCenterIds = array_map('intval', old('cost_center_ids', $user ? $user->costCenters->pluck('id')->all() : []));
    $useDefaultCostCenter = ! $user && old('cost_center_ids') === null;
@endphp

<section class="form-section">
    <h3><i class="bi bi-person-badge"></i> Cuenta</h3>
    <div class="form-grid">
        <div>
            <label>Nombre</label>
            <input name="name" value="{{ old('name', $user?->name) }}" required>
        </div>
        <div>
            <label>Usuario</label>
            <input type="text" name="username" value="{{ old('username', $user?->username) }}" required>
        </div>
        <div>
            <label>{{ $user ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
            <input type="password" name="password" @required(! $user) autocomplete="new-password">
        </div>
        <div>
            <label>Rol</label>
            <select name="role" required>
                @foreach($roles as $k => $label)
                    <option value="{{ $k }}" @selected(old('role', $user?->role) === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Departamento</label>
            <select name="department" required>
                @foreach($departments as $k => $label)
                    <option value="{{ $k }}" @selected(old('department', $user?->department) === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="check-inline"><input type="checkbox" name="active" value="1" @checked($user ? old('active', $user->active) : true)> Activo</label>
        </div>
    </div>
</section>

<section class="form-section">
    <h3><i class="bi bi-buildings"></i> Centros de costos</h3>
    <p class="text-soft" style="margin:-4px 0 12px;">Selecciona uno o varios almacenes a los que tendrá acceso.</p>
    <div class="check-grid">
        @foreach($costCenters as $costCenter)
            <label class="check-card">
                <input type="checkbox" name="cost_center_ids[]" value="{{ $costCenter->id }}" @checked(in_array($costCenter->id, $selectedCostCenterIds, true) || ($useDefaultCostCenter && $costCenter->code === 'INDIRECTOS-MATRIZ'))>
                <span>{{ $costCenter->name }}</span>
            </label>
        @endforeach
    </div>
</section>
