{{-- Casillas de acciones por módulo. Recibe: $modules (clave => módulo del catálogo), $selected (clave => [acciones]). --}}
@php
    $byDepartment = collect($modules)->groupBy(fn ($module) => $module['departments'][0] ?? '', true)
        ->map(fn ($group, $department) => [
            'label' => ($group->first(fn ($m) => mb_strtolower(\Illuminate\Support\Str::ascii($m['label'])) === $department) ?? $group->first())['label'],
            'modules' => $group->reject(fn ($m) => empty($m['actions']))->keys(),
        ])->filter(fn ($group, $department) => $department !== '' && $group['modules']->isNotEmpty());
@endphp
<div data-module-actions>
    @if($byDepartment->count() > 1)
        <fieldset class="panel-soft" style="margin:0 0 14px;">
            <legend style="font-weight:800; font-size:1rem; padding:0 6px; width:auto; float:none;">Marcar todos los permisos de un departamento</legend>
            <div class="check-grid">
                @foreach($byDepartment as $group)
                    <label class="check-card"><input type="checkbox" data-all="{{ $group['modules']->implode(' ') }}"><span>{{ $group['label'] }}</span></label>
                @endforeach
            </div>
        </fieldset>
    @endif
    @foreach($modules as $moduleKey => $module)
        @continue(empty($module['actions']))
        <fieldset style="margin:0 0 14px; padding:14px 16px; border:1px solid #d9e3dd; border-radius:16px; background:#fff;">
            <legend style="font-weight:800; font-size:1rem; padding:0 6px; width:auto; float:none;">
                {{ $module['label'] }}
                <label style="display:inline-flex; align-items:center; gap:6px; margin:0 0 0 10px; font-size:.85rem; text-transform:none; letter-spacing:0;"><input type="checkbox" data-all="{{ $moduleKey }}" aria-label="Todos los permisos de {{ $module['label'] }}"> Todos</label>
            </legend>
            <div class="grid grid-2" style="gap:8px;">
                @foreach($module['actions'] as $actionKey => $actionLabel)
                    <label style="display:flex; align-items:center; gap:10px; margin:0; text-transform:none; letter-spacing:0; color:#173629; font-weight:600;">
                        <input type="checkbox" name="module_actions[{{ $moduleKey }}][]" value="{{ $actionKey }}" data-module="{{ $moduleKey }}"
                            {{ in_array($actionKey, $selected[$moduleKey] ?? [], true) ? 'checked' : '' }}>
                        <span>{{ $actionLabel }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
</div>
@once
<script>
    // Las casillas "todos" no se envían: solo marcan las acciones de sus módulos y reflejan cómo están.
    (function () {
        function actions(all) {
            var modules = all.dataset.all.split(' ');
            return [...all.closest('[data-module-actions]').querySelectorAll('[data-module]')].filter(function (box) { return modules.includes(box.dataset.module); });
        }
        function refresh() {
            document.querySelectorAll('[data-all]').forEach(function (all) {
                var boxes = actions(all), checked = boxes.filter(function (box) { return box.checked; }).length;
                all.checked = checked === boxes.length;
                all.indeterminate = checked > 0 && checked < boxes.length;
            });
        }
        document.addEventListener('change', function (event) {
            if (!event.target.matches('[data-all], [data-module]')) return;
            if (event.target.dataset.all) actions(event.target).forEach(function (box) { box.checked = event.target.checked; });
            refresh();
        });
        document.addEventListener('DOMContentLoaded', refresh);
    })();
</script>
@endonce
