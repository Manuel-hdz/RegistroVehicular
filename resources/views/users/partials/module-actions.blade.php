{{-- Casillas de acciones por módulo. Recibe: $modules (clave => módulo del catálogo), $selected (clave => [acciones]). --}}
@foreach($modules as $moduleKey => $module)
    @continue(empty($module['actions']))
    <fieldset style="margin:0 0 14px; padding:14px 16px; border:1px solid #d9e3dd; border-radius:16px; background:#fff;">
        <legend style="font-weight:800; font-size:1rem; padding:0 6px; width:auto; float:none;">{{ $module['label'] }}</legend>
        <div class="grid grid-2" style="gap:8px;">
            @foreach($module['actions'] as $actionKey => $actionLabel)
                <label style="display:flex; align-items:center; gap:10px; margin:0; text-transform:none; letter-spacing:0; color:#173629; font-weight:600;">
                    <input type="checkbox" name="module_actions[{{ $moduleKey }}][]" value="{{ $actionKey }}"
                        {{ in_array($actionKey, $selected[$moduleKey] ?? [], true) ? 'checked' : '' }}>
                    <span>{{ $actionLabel }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
@endforeach
