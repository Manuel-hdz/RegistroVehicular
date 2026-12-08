<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Permisos por módulo.
 *
 * Agrega users.module_actions (acciones por módulo para auxiliares o accesos parciales)
 * y, para que nadie pierda acceso al publicar, compara lo que cada usuario podía hacer
 * con las reglas anteriores contra las reglas nuevas y le conserva la diferencia:
 *  - si antes tenía control total de un módulo ajeno -> acceso especial (module_permissions);
 *  - si antes solo consultaba o tenía parte -> esas acciones en module_actions;
 *  - auxiliares en el módulo de su propio departamento -> las acciones que ya tenían.
 * El permiso anterior "ubicaciones_almacen" pasa a la acción almacen.ubicaciones.
 */
return new class extends Migration
{
    private const OLD_ALLOWED = ['administracion', 'mantenimiento', 'rrhh', 'almacen', 'compras', 'configuracion', 'conductores', 'ubicaciones_almacen'];

    private const OLD_SECTION_DEFAULTS = [
        'administracion' => '__all__',
        'mantenimiento' => ['mantenimiento'],
        'rrhh' => ['rrhh', 'recursos humanos'],
        'almacen' => ['almacen'],
        'compras' => ['compras'],
        'refacciones' => ['almacen', 'mantenimiento'],
        'pendientes' => ['compras', 'almacen', 'mantenimiento'],
        'configuracion' => ['sistemas'],
        'conductores' => ['rrhh', 'recursos humanos'],
    ];

    private const OLD_SECTION_LINKS = [
        'administracion' => ['administracion'],
        'mantenimiento' => ['mantenimiento'],
        'rrhh' => ['rrhh'],
        'almacen' => ['almacen'],
        'compras' => ['compras'],
        'refacciones' => ['almacen', 'mantenimiento'],
        'pendientes' => ['compras', 'almacen', 'mantenimiento'],
        'configuracion' => ['configuracion'],
        'conductores' => ['conductores'],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('users', 'module_actions')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('module_actions')->nullable()->after('module_permissions');
            });
        }

        $modules = config('modules.modules');

        DB::table('users')->orderBy('id')->each(function ($user) use ($modules) {
            $permissions = $this->decode($user->module_permissions);
            $actions = $this->decode($user->module_actions);
            $old = $this->oldActions($user, $permissions);

            // El permiso suelto de ubicaciones pasa a ser una acción de Almacén.
            if (in_array('ubicaciones_almacen', $permissions, true)) {
                $actions['almacen'] = array_values(array_unique(array_merge($actions['almacen'] ?? [], ['ver', 'ubicaciones'])));
            }
            $permissions = array_values(array_intersect($permissions, array_keys($modules)));

            foreach ($modules as $key => $module) {
                $allActions = array_keys($module['actions']);
                $oldModuleActions = $old[$key] ?? [];
                if ($oldModuleActions === []) {
                    continue;
                }

                $newActions = $this->newActions($user, $key, $module, $permissions, $actions);
                if ($newActions === true) {
                    continue; // Con las reglas nuevas ya tiene control total.
                }

                $missing = array_values(array_diff($oldModuleActions, $newActions));
                if ($missing === []) {
                    continue;
                }

                $oldFull = $allActions === [] || array_diff($allActions, $oldModuleActions) === [];

                // Un auxiliar no usa acceso especial completo: recibe las acciones.
                if ($oldFull && $user->role !== 'user') {
                    $permissions[] = $key;
                } else {
                    $actions[$key] = array_values(array_unique(array_merge($actions[$key] ?? [], $oldModuleActions)));
                }
            }

            DB::table('users')->where('id', $user->id)->update([
                'module_permissions' => json_encode(array_values(array_unique($permissions))),
                'module_actions' => $actions === [] ? null : json_encode($actions),
            ]);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'module_actions')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('module_actions');
            });
        }
    }

    /** Lo que el usuario podía hacer con las reglas anteriores, por módulo. */
    private function oldActions(object $user, array $permissions): array
    {
        if ($user->active !== null && ! (bool) $user->active) {
            return [];
        }

        $can = fn (string $section) => $this->oldCanAccessSection($user, $permissions, $section);
        $owns = fn (string $department) => $this->oldIsSystems($user)
            || $this->belongsTo($user->department, [$department])
            || in_array($department, $permissions, true);

        $result = [];
        $all = fn (string $module) => array_keys(config('modules.modules.'.$module.'.actions'));

        if ($can('almacen')) {
            $result['almacen'] = ['ver'];
            if ($owns('almacen')) {
                $result['almacen'] = array_merge($result['almacen'], ['entradas', 'salidas', 'materiales', 'requisiciones']);
            }
            if ($user->role === 'superadmin'
                || ($user->role === 'admin' && $owns('almacen'))
                || ($this->belongsTo($user->department, ['almacen']) && in_array('ubicaciones_almacen', $permissions, true))) {
                $result['almacen'][] = 'ubicaciones';
            }
        }

        if ($can('pendientes')) {
            $result['compras'] = ['ver'];
        }
        if ($can('compras') && $owns('compras')) {
            $result['compras'] = ['ver', 'estatus'];
        }

        foreach (['rrhh', 'conductores', 'mantenimiento'] as $module) {
            if ($can($module)) {
                $result[$module] = $all($module);
            }
        }

        if ($can('administracion')) {
            $result['administracion'] = ['ver', 'editar'];
        }
        if (in_array($user->role, ['admin', 'superadmin'], true)) {
            $result['administracion'] = array_merge($result['administracion'] ?? ['ver'], ['salidas']);
        }

        if ($can('configuracion')) {
            $result['configuracion'] = ['__full__'];
        }

        return array_map(fn ($actions) => array_values(array_unique($actions)), $result);
    }

    /** true = control total con las reglas nuevas; si no, las acciones que tendría. */
    private function newActions(object $user, string $key, array $module, array $permissions, array $actions): array|bool
    {
        if ($this->oldIsSystems($user)
            || ($user->role === 'admin' && $this->belongsTo($user->department, $module['departments']))
            || ($user->role !== 'user' && in_array($key, $permissions, true))) {
            return true;
        }

        $granted = $actions[$key] ?? [];
        if ($key !== 'configuracion' && $this->belongsTo($user->department, config('modules.read_all_departments', []))) {
            $granted[] = 'ver';
        }
        if ($user->role === 'user' && $this->belongsTo($user->department, $module['departments'])) {
            $granted[] = 'ver';
        }
        if ($granted !== []) {
            $granted[] = 'ver';
        }

        return array_values(array_unique($granted));
    }

    private function oldCanAccessSection(object $user, array $permissions, string $section): bool
    {
        if ($section === 'conductores' && in_array('conductores', $permissions, true)) {
            return true;
        }
        if ($section === 'almacen') {
            return in_array($user->role, ['admin', 'superadmin'], true) || $this->belongsTo($user->department, ['almacen']);
        }
        if ($user->role === 'user') {
            return false;
        }
        if ($this->oldIsSystems($user)) {
            return true;
        }
        if ($this->belongsTo($user->department, ['gerencia']) && $section !== 'configuracion') {
            return true;
        }
        foreach (self::OLD_SECTION_LINKS[$section] ?? [] as $permission) {
            if (in_array($permission, $permissions, true)) {
                return true;
            }
        }
        $defaults = self::OLD_SECTION_DEFAULTS[$section] ?? [];

        return $defaults === '__all__' || $this->belongsTo($user->department, $defaults);
    }

    private function oldIsSystems(object $user): bool
    {
        return $user->role === 'superadmin' || $this->belongsTo($user->department, ['sistemas']);
    }

    private function belongsTo(?string $department, array $candidates): bool
    {
        $department = $this->normalize((string) $department);
        if ($department === '') {
            return false;
        }
        foreach ($candidates as $candidate) {
            if ($department === $this->normalize($candidate)) {
                return true;
            }
        }

        return false;
    }

    private function decode(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;
        if (! is_array($decoded)) {
            return [];
        }
        if (array_is_list($decoded)) {
            return array_values(array_intersect(
                array_map(fn ($item) => $this->normalize((string) $item), $decoded),
                self::OLD_ALLOWED
            ));
        }

        return $decoded;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(Str::ascii(trim($value)), 'UTF-8');

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }
};
