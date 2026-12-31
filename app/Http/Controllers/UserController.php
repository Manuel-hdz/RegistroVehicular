<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->with('costCenters')->orderBy('name');
        $departments = ['' => 'Todos'] + $this->departments();

        if ($request->filled('department')) {
            $query->where('department', $request->string('department'));
        }
        if ($search = trim((string) $request->input('buscar'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
        }

        $perPage = in_array($request->integer('por_pagina'), [20, 50, 100], true) ? $request->integer('por_pagina') : 20;
        $users = $query->paginate($perPage)->appends($request->query());
        $selectedUser = null;
        $selectedUserId = (int) $request->input('selected_user');
        if ($selectedUserId > 0) {
            $selectedUser = User::with('costCenters')->find($selectedUserId);
        }

        return view('users.index', [
            'users' => $users,
            'departments' => $departments,
            'selectedUser' => $selectedUser,
            'moduleOptions' => User::modulePermissionLabels(),
            'moduleCatalog' => User::modules(),
            'roles' => $this->roles(),
            'costCenters' => $this->costCenters(),
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => $this->roles(),
            'departments' => $this->departments(),
            'moduleOptions' => User::modulePermissionLabels(),
            'moduleCatalog' => User::modules(),
            'costCenters' => $this->costCenters(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:191', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys($this->roles()))],
            'department' => ['required', Rule::in(array_keys($this->departments()))],
            'special_permissions' => ['nullable', 'boolean'],
            'module_permissions' => ['nullable', 'array'],
            'module_permissions.*' => ['string', Rule::in(array_keys(User::modulePermissionLabels()))],
            'cost_center_ids' => ['nullable', 'array'],
            'cost_center_ids.*' => ['integer', Rule::exists('cost_centers', 'id')->where('active', true)],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['active'] = $request->has('active');
        $data['password'] = bcrypt($data['password']);
        // La contraseña la define Sistemas: es temporal y el usuario debe cambiarla al entrar.
        $data['must_change_password'] = true;
        $data['module_permissions'] = $request->has('special_permissions')
            ? collect($request->input('module_permissions', []))->map(fn ($permission) => (string) $permission)->unique()->values()->all()
            : [];
        $data['module_actions'] = $request->has('special_permissions')
            ? self::sanitizeModuleActions($request->input('module_actions', []), array_keys(User::modules()))
            : [];
        $costCenterIds = collect($data['cost_center_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        unset($data['special_permissions'], $data['cost_center_ids']);

        $user = User::create($data);
        if ($costCenterIds === []) {
            $defaultId = CostCenter::where('code', 'INDIRECTOS-MATRIZ')->value('id');
            $costCenterIds = $defaultId ? [(int) $defaultId] : [];
        }
        $user->costCenters()->sync($costCenterIds);

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => $this->roles(),
            'departments' => $this->departments(),
            'costCenters' => $this->costCenters(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:191', 'unique:users,username,'.$user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys($this->roles()))],
            'department' => ['required', Rule::in(array_keys($this->departments()))],
            'cost_center_ids' => ['nullable', 'array'],
            'cost_center_ids.*' => ['integer', Rule::exists('cost_centers', 'id')->where('active', true)],
            'active' => ['nullable', 'boolean'],
        ]);

        $costCenterIds = array_key_exists('cost_center_ids', $data)
            ? collect($data['cost_center_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all()
            : null;
        unset($data['cost_center_ids']);

        $data['active'] = $request->has('active');
        if (! empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
            // Si Sistemas asigna la contraseña de otra persona, queda como temporal.
            $data['must_change_password'] = $request->user()->isNot($user);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        if ($costCenterIds !== null) {
            $user->costCenters()->sync($costCenterIds);
        }

        return redirect()->route('users.index', array_filter([
            'page' => $request->input('page'),
        ]))->with('status', 'Usuario actualizado.');
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'module_permissions' => ['nullable', 'array'],
            'module_permissions.*' => ['string', Rule::in(array_keys(User::modulePermissionLabels()))],
            'module_actions' => ['nullable', 'array'],
            'page' => ['nullable', 'integer'],
            'department' => ['nullable', 'string'],
        ]);

        $permissions = collect($data['module_permissions'] ?? [])
            ->map(fn ($permission) => (string) $permission)
            ->unique()
            ->values()
            ->all();

        $user->update([
            'module_permissions' => $permissions,
            'module_actions' => self::sanitizeModuleActions($request->input('module_actions', []), array_keys(User::modules())),
        ]);

        return redirect()->route('users.index', array_filter([
            'page' => $request->input('page'),
            'department' => $request->input('department'),
            'selected_user' => $user->id,
        ]))->with('status', 'Permisos actualizados.');
    }

    /**
     * Varios usuarios a la vez: misma configuración de permisos, activar, desactivar o eliminar.
     * Nunca toca la cuenta propia en activar/desactivar/eliminar. Solo elimina cuentas sin registros capturados.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', Rule::exists('users', 'id')],
            'bulk_action' => ['required', Rule::in(['permisos', 'activar', 'desactivar', 'eliminar'])],
            'keep_current' => ['nullable', 'boolean'],
            'module_permissions' => ['nullable', 'array'],
            'module_permissions.*' => ['string', Rule::in(array_keys(User::modulePermissionLabels()))],
            'module_actions' => ['nullable', 'array'],
        ], ['user_ids.required' => 'Selecciona al menos un usuario.']);

        $me = $request->user();
        $users = User::whereIn('id', $data['user_ids'])->orderBy('name')->get();
        $back = redirect()->to(url()->previous(route('users.index')));
        $audit = app(SystemAudit::class);

        if ($data['bulk_action'] === 'permisos') {
            $permissions = collect($data['module_permissions'] ?? [])->map(fn ($p) => (string) $p)->unique()->values()->all();
            $actions = self::sanitizeModuleActions($request->input('module_actions', []), array_keys(User::modules()));
            $keep = $request->boolean('keep_current');
            foreach ($users as $user) {
                $newActions = $actions;
                if ($keep) {
                    foreach ((array) $user->module_actions as $module => $current) {
                        $newActions[$module] = array_values(array_unique(array_merge((array) $current, $actions[$module] ?? [])));
                    }
                }
                $user->update([
                    'module_permissions' => $keep ? array_values(array_unique(array_merge((array) $user->module_permissions, $permissions))) : $permissions,
                    'module_actions' => $newActions,
                ]);
            }
            $audit->record('updated', 'Permisos '.($keep ? 'agregados' : 'reemplazados').' en '.$users->count().' usuarios: '.$users->pluck('username')->implode(', '), ['subject_type' => 'users']);

            return $back->with('status', 'Permisos aplicados a '.$users->count().' usuarios.');
        }

        $others = $users->reject(fn (User $user) => $user->id === $me->id);
        $skippedSelf = $users->count() !== $others->count() ? ' Tu propia cuenta no se modificó.' : '';

        if ($data['bulk_action'] !== 'eliminar') {
            $active = $data['bulk_action'] === 'activar';
            User::whereIn('id', $others->pluck('id'))->update(['active' => $active]);
            $audit->record('updated', ($active ? 'Activados' : 'Desactivados').' '.$others->count().' usuarios: '.$others->pluck('username')->implode(', '), ['subject_type' => 'users']);

            return $back->with('status', $others->count().' usuarios '.($active ? 'activados.' : 'desactivados.').$skippedSelf);
        }

        $deleted = [];
        $blocked = [];
        foreach ($others as $user) {
            $records = $this->capturedRecords($user);
            if ($records > 0) {
                $blocked[] = $user->name.' ('.$records.')';

                continue;
            }
            try {
                DB::transaction(function () use ($user, $audit) {
                    DB::table('users')->where('id', $user->id)->delete();
                    $audit->record('deleted', 'Usuario eliminado (selección múltiple): '.$user->username, [
                        'subject_type' => 'users', 'subject_id' => $user->id,
                        'before_values' => $user->only(['name', 'username', 'role', 'department', 'active']), 'after_values' => [],
                    ]);
                });
                $deleted[] = $user->name;
            } catch (QueryException) {
                $blocked[] = $user->name;
            }
        }

        $message = count($deleted).' usuarios eliminados.'.$skippedSelf;
        if ($blocked) {
            $message .= ' No se eliminaron '.count($blocked).' porque tienen registros capturados (entre paréntesis): '.implode(', ', $blocked).'. Desactívalos para que ya no entren.';
        }

        return $back->with('status', $message);
    }

    /** Registros que el usuario capturó o firmó en otras tablas (las relaciones que se borran en cascada no cuentan). */
    private function capturedRecords(User $user): int
    {
        static $references = null;
        $references ??= collect(Schema::getTables())->pluck('name')->flatMap(fn ($table) => collect(Schema::getForeignKeys($table))
            ->filter(fn ($fk) => $fk['foreign_table'] === 'users' && $fk['on_delete'] !== 'cascade' && count($fk['columns']) === 1)
            ->map(fn ($fk) => [$table, $fk['columns'][0]]))->values()->all();

        return array_sum(array_map(fn ($ref) => DB::table($ref[0])->where($ref[1], $user->id)->count(), $references));
    }

    public function startPreview(Request $request): RedirectResponse
    {
        $originalUser = $this->resolveOriginalUser($request);
        if (! $originalUser || $originalUser->role !== 'superadmin') {
            throw new AccessDeniedHttpException('Solo el superadmin puede usar esta vista.');
        }

        $data = $request->validate([
            'preview_user_id' => ['required', 'exists:users,id'],
        ]);

        $previewUser = User::findOrFail($data['preview_user_id']);
        if (! $previewUser->active) {
            return back()->withErrors(['preview_user_id' => 'Solo puedes ver usuarios activos.']);
        }

        if ((int) $previewUser->id === (int) $originalUser->id) {
            $request->session()->forget(['impersonation.preview_user_id', 'impersonation.origin_user_id']);

            return redirect()->route('home')->with('status', 'Volviste a tu propia vista.');
        }

        $request->session()->put('impersonation.origin_user_id', $originalUser->id);
        $request->session()->put('impersonation.preview_user_id', $previewUser->id);

        return redirect()->route('home')->with('status', 'Vista cambiada a '.$previewUser->name.'.');
    }

    public function stopPreview(Request $request): RedirectResponse
    {
        $originalUser = $this->resolveOriginalUser($request);
        if (! $originalUser || $originalUser->role !== 'superadmin') {
            throw new AccessDeniedHttpException('Solo el superadmin puede salir de esta vista.');
        }

        $request->session()->forget(['impersonation.preview_user_id', 'impersonation.origin_user_id']);

        return redirect()->route('home')->with('status', 'Vista original restaurada.');
    }

    public static function roles(): array
    {
        return [
            'superadmin' => 'SuperAdmin (Sistemas)',
            'admin' => 'Administrador de módulo',
            'user' => 'Auxiliar',
        ];
    }

    public static function departments(): array
    {
        return [
            'compras' => 'Compras',
            'mantenimiento' => 'Mantenimiento',
            'recursos humanos' => 'Recursos Humanos',
            'gerencia' => 'Gerencia',
            'almacen' => 'Almacen',
            'sistemas' => 'Sistemas',
            'calidad' => 'Calidad',
            // Departamentos que llegan de SISAD; su módulo se agregará al migrarlo.
            'clinica' => 'Clínica',
            'contabilidad' => 'Contabilidad',
            'desarrollo' => 'Desarrollo',
            'laboratorio' => 'Laboratorio',
            'lampisteria' => 'Lampistería',
            'paileria' => 'Pailería',
            'produccion' => 'Producción',
            'seguridad industrial' => 'Seguridad Industrial',
            'vigilancia' => 'Vigilancia',
        ];
    }

    /**
     * Deja solo módulos y acciones del catálogo: [modulo => [acciones]].
     *
     * @param  array<string>  $allowedModules
     */
    public static function sanitizeModuleActions(mixed $input, array $allowedModules): array
    {
        $result = [];
        foreach (is_array($input) ? $input : [] as $module => $actions) {
            if (! in_array($module, $allowedModules, true) || ! is_array($actions)) {
                continue;
            }
            $valid = array_values(array_intersect(
                array_unique(array_map('strval', $actions)),
                array_keys(User::moduleActionLabels($module))
            ));
            if ($valid !== []) {
                $result[$module] = $valid;
            }
        }

        return $result;
    }

    private function costCenters()
    {
        return CostCenter::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();
    }

    private function resolveOriginalUser(Request $request): ?User
    {
        $originalUser = $request->attributes->get('original_user');

        return $originalUser instanceof User ? $originalUser : $request->user();
    }
}
