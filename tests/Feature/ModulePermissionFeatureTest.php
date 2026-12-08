<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModulePermissionFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $role, string $department, array $extra = []): User
    {
        $user = User::create(array_merge([
            'name' => ucfirst($username),
            'username' => $username,
            'password' => 'secret',
            'role' => $role,
            'department' => $department,
            'active' => true,
        ], $extra));
        $user->costCenters()->sync(CostCenter::pluck('id'));

        return $user;
    }

    public function test_module_administrator_controls_only_the_module_of_their_department(): void
    {
        $admin = $this->user('admin-rh', 'admin', 'recursos humanos');

        $this->actingAs($admin)->get(route('personnel.index'))->assertOk();
        $this->actingAs($admin)->get(route('personnel.create'))->assertOk();
        $this->actingAs($admin)->get(route('drivers.create'))->assertOk();
        $this->actingAs($admin)->get(route('warehouse.inventory'))->assertForbidden();
        $this->actingAs($admin)->get(route('vehicles.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('maintenance.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('cost-centers.index'))->assertForbidden();

        $admin->update(['module_permissions' => ['mantenimiento']]);
        $this->actingAs($admin->fresh())->get(route('maintenance.index'))->assertOk();
        $this->actingAs($admin->fresh())->get(route('mechanics.create'))->assertOk();
    }

    public function test_maintenance_administrator_owns_vehicles_and_departures(): void
    {
        $admin = $this->user('admin-mtto', 'admin', 'mantenimiento');

        $this->actingAs($admin)->get(route('vehicles.index'))->assertOk();
        $this->actingAs($admin)->get(route('vehicles.create'))->assertOk();
        $this->actingAs($admin)->get(route('departures.index'))->assertOk();
        $this->actingAs($admin)->get(route('requisitions.pending'))->assertOk();
        $this->actingAs($admin)->get(route('personnel.index'))->assertForbidden();
    }

    public function test_auxiliary_views_own_module_and_only_does_granted_actions(): void
    {
        $aux = $this->user('aux-mtto', 'user', 'mantenimiento');

        $this->actingAs($aux)->get(route('maintenance.index'))->assertOk();
        $this->actingAs($aux)->get(route('repairs.index'))->assertOk();
        $this->actingAs($aux)->get(route('repairs.create'))->assertForbidden();
        $this->actingAs($aux)->get(route('mechanics.create'))->assertForbidden();
        $this->actingAs($aux)->get(route('personnel.index'))->assertForbidden();

        $aux->update(['module_actions' => ['mantenimiento' => ['reparaciones']]]);
        $aux = $aux->fresh();
        $this->actingAs($aux)->get(route('repairs.create'))->assertOk();
        $this->actingAs($aux)->get(route('mechanics.create'))->assertForbidden();
        $this->assertFalse($aux->hasFullModuleAccess('mantenimiento'));
    }

    public function test_auxiliary_never_gets_full_special_access(): void
    {
        $aux = $this->user('aux-compras', 'user', 'compras', ['module_permissions' => ['configuracion', 'almacen']]);

        $this->actingAs($aux)->get(route('cost-centers.index'))->assertForbidden();
        $this->actingAs($aux)->get(route('warehouse.inventory'))->assertForbidden();
    }

    public function test_management_reads_every_module_but_cannot_modify(): void
    {
        $manager = $this->user('gerente', 'admin', 'gerencia');

        $this->actingAs($manager)->get(route('personnel.index'))->assertOk();
        $this->actingAs($manager)->get(route('warehouse.inventory'))->assertOk();
        $this->actingAs($manager)->get(route('vehicles.index'))->assertOk();
        $this->actingAs($manager)->get(route('personnel.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('vehicles.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('cost-centers.index'))->assertForbidden();
    }

    public function test_module_administrator_manages_actions_of_own_auxiliaries_only(): void
    {
        $admin = $this->user('admin-alm', 'admin', 'almacen');
        $aux = $this->user('aux-alm', 'user', 'almacen', ['module_actions' => ['conductores' => ['ver']]]);
        $foreignAux = $this->user('aux-rh', 'user', 'recursos humanos');
        $otherAdmin = $this->user('admin-alm-2', 'admin', 'almacen');

        $this->actingAs($admin)->get(route('team.index'))
            ->assertOk()->assertSee('aux-alm')->assertDontSee('aux-rh')->assertDontSee('admin-alm-2');
        $this->actingAs($admin)->get(route('team.index', ['member' => $aux->id]))
            ->assertOk()->assertSee('Registrar salidas y entregas')->assertDontSee('Cambiar estatus de requisiciones');

        $this->actingAs($admin)->patch(route('team.update', $aux), [
            // Intenta dar acciones fuera de su módulo: se ignoran.
            'module_actions' => ['almacen' => ['salidas', 'inventada'], 'compras' => ['estatus']],
        ])->assertRedirect(route('team.index', ['member' => $aux->id]));

        $aux = $aux->fresh();
        $this->assertSame(['salidas'], $aux->grantedActions('almacen'));
        $this->assertSame([], $aux->grantedActions('compras'));
        $this->assertSame(['ver'], $aux->grantedActions('conductores'), 'Conserva lo que Sistemas le dio en otros módulos');
        $this->assertTrue($aux->canPerform('almacen', 'salidas'));
        $this->assertFalse($aux->canPerform('almacen', 'entradas'));

        $this->actingAs($admin)->patch(route('team.update', $foreignAux), ['module_actions' => ['almacen' => ['salidas']]])->assertForbidden();
        $this->actingAs($admin)->patch(route('team.update', $otherAdmin), ['module_actions' => ['almacen' => ['salidas']]])->assertForbidden();
        $this->actingAs($aux)->get(route('team.index'))->assertForbidden();
        $this->actingAs($this->user('admin-calidad', 'admin', 'calidad'))->get(route('team.index'))->assertForbidden();
    }

    public function test_superadmin_assigns_special_access_and_actions_from_users_panel(): void
    {
        $superadmin = $this->user('super', 'superadmin', 'sistemas');
        $aux = $this->user('aux-rrhh', 'user', 'recursos humanos');

        $this->actingAs($superadmin)->get(route('users.index', ['selected_user' => $aux->id]))
            ->assertOk()->assertSee('Registrar y editar personal (altas y bajas)');

        $this->actingAs($superadmin)->patch(route('users.permissions', $aux), [
            'module_permissions' => ['compras'],
            'module_actions' => ['rrhh' => ['personal'], 'modulo-falso' => ['x']],
        ])->assertRedirect();

        $aux = $aux->fresh();
        $this->assertSame(['compras'], $aux->grantedModules());
        $this->assertSame(['rrhh' => ['personal']], $aux->module_actions);
        $this->actingAs($aux)->get(route('personnel.create'))->assertOk();
        $this->actingAs($aux)->get(route('cardex.import.index'))->assertForbidden();
    }

    public function test_migration_keeps_what_existing_users_could_do_before(): void
    {
        // Regresa hasta antes de la 054, sin importar cuántas migraciones vengan después.
        $steps = collect(glob(database_path('migrations/*.php')))
            ->filter(fn (string $file) => strcmp(basename($file), '054_') >= 0)
            ->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();

        $insert = fn (string $username, string $role, string $department, array $permissions = []) => DB::table('users')->insertGetId([
            'name' => $username, 'username' => $username, 'password' => bcrypt('secret'),
            'role' => $role, 'department' => $department, 'active' => true,
            'module_permissions' => json_encode($permissions), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $comprasAdmin = $insert('compras-admin', 'admin', 'compras');
        $almacenAux = $insert('almacen-aux', 'user', 'almacen', ['ubicaciones_almacen']);
        $comprasAuxDrivers = $insert('compras-aux', 'user', 'compras', ['conductores']);
        $mttoAdmin = $insert('mtto-admin', 'admin', 'mantenimiento');
        $gerente = $insert('gerente', 'admin', 'gerencia');

        $this->artisan('migrate')->assertSuccessful();

        // Antes cualquier administrador veía Vehículos/Salidas y consultaba Almacén.
        $admin = User::findOrFail($comprasAdmin);
        $this->assertTrue($admin->hasFullModuleAccess('administracion'));
        $this->assertTrue($admin->canPerform('almacen', 'ver'));
        $this->assertFalse($admin->canPerform('almacen', 'salidas'));
        $this->assertTrue($admin->hasFullModuleAccess('compras'));

        // El auxiliar de almacén conserva lo que hacía, más su permiso de ubicaciones.
        $aux = User::findOrFail($almacenAux);
        foreach (['entradas', 'salidas', 'materiales', 'requisiciones', 'ubicaciones'] as $action) {
            $this->assertTrue($aux->canPerform('almacen', $action), $action);
        }
        $this->assertFalse($aux->hasFullModuleAccess('almacen'));
        $this->assertSame([], $aux->grantedModules());

        // Un auxiliar con "conductores" pasa a tener las acciones del módulo.
        $this->assertTrue(User::findOrFail($comprasAuxDrivers)->canPerform('conductores', 'editar'));

        // Quien ya tenía control total con las reglas nuevas no recibe nada extra.
        $this->assertSame([], User::findOrFail($mttoAdmin)->grantedModules());

        // Gerencia podía modificar RRHH, Mantenimiento y Vehículos: se conserva.
        $manager = User::findOrFail($gerente);
        $this->assertTrue($manager->hasFullModuleAccess('rrhh'));
        $this->assertTrue($manager->hasFullModuleAccess('mantenimiento'));
        $this->assertFalse($manager->hasFullModuleAccess('compras'));
        $this->assertFalse($manager->canPerform('configuracion'));
    }
}
