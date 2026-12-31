<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModulePermissionFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_conductores_actions_grant_an_auxiliary_access_to_the_driver_module(): void
    {
        $user = User::create([
            'name' => 'Usuario Conductores',
            'username' => 'usuario-conductores',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'compras',
            // Un auxiliar no recibe acceso especial completo; se le asignan acciones.
            'module_permissions' => ['conductores'],
            'active' => true,
        ]);
        $this->actingAs($user)->get(route('drivers.index'))->assertForbidden();
        $user->update(['module_actions' => ['conductores' => ['ver', 'editar']]]);
        $user = $user->fresh();

        $this->actingAs($user)
            ->get(route('drivers.index'))
            ->assertOk()
            ->assertSee('Conductores')
            ->assertSee(route('drivers.index'));

        $this->actingAs($user)
            ->get(route('drivers.create'))
            ->assertOk()
            ->assertSee('Tipo A')
            ->assertSee('Tipo B')
            ->assertSee('Tipo C')
            ->assertSee('Tipo F')
            ->assertSee('name="license_expires_at"', false);
    }

    public function test_regular_user_without_conductores_permission_cannot_access_driver_module(): void
    {
        $user = User::create([
            'name' => 'Usuario Sin Conductores',
            'username' => 'usuario-sin-conductores',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'compras',
            'active' => true,
        ]);

        $this->actingAs($user)->get(route('drivers.index'))->assertForbidden();
    }

    public function test_superadmin_can_update_additional_module_permissions(): void
    {
        $superadmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin-permissions',
            'password' => 'secret',
            'role' => 'superadmin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        $user = User::create([
            'name' => 'Usuario Compras',
            'username' => 'usuario-compras',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'compras',
            'active' => true,
        ]);

        $response = $this->actingAs($superadmin)->patch(route('users.permissions', $user), [
            'module_permissions' => ['rrhh', 'almacen', 'conductores'],
        ]);

        $response->assertRedirect(route('users.index', ['selected_user' => $user->id]));
        $this->assertSame(['rrhh', 'almacen', 'conductores'], $user->fresh()->grantedModules());
    }

    public function test_superadmin_can_create_user_with_special_permissions(): void
    {
        $superadmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin-create-permissions',
            'password' => 'secret',
            'role' => 'superadmin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        $charcas = CostCenter::where('code', 'ZARPEO-CHARCAS')->firstOrFail();
        $matriz = CostCenter::where('code', 'INDIRECTOS-MATRIZ')->firstOrFail();

        $response = $this->actingAs($superadmin)->post(route('users.store'), [
            'name' => 'Usuario Nuevo',
            'username' => 'usuario-nuevo',
            'password' => 'secret123',
            'role' => 'user',
            'department' => 'compras',
            'active' => '1',
            'special_permissions' => '1',
            'module_permissions' => ['rrhh', 'almacen'],
            'cost_center_ids' => [$charcas->id, $matriz->id],
        ]);

        $createdUser = User::where('username', 'usuario-nuevo')->firstOrFail();

        $response->assertRedirect(route('users.index'));
        $this->assertSame(['rrhh', 'almacen'], $createdUser->grantedModules());
        $this->assertEqualsCanonicalizing(
            [$charcas->id, $matriz->id],
            $createdUser->costCenters()->pluck('cost_centers.id')->all()
        );
    }

    public function test_superadmin_can_replace_a_users_cost_center_assignments(): void
    {
        $superadmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin-update-centers',
            'password' => 'secret',
            'role' => 'superadmin',
            'department' => 'sistemas',
            'active' => true,
        ]);
        $user = User::create([
            'name' => 'Usuario Almacén',
            'username' => 'usuario-update-centers',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'almacen',
            'active' => true,
        ]);
        $charcas = CostCenter::where('code', 'ZARPEO-CHARCAS')->firstOrFail();
        $sanMartin = CostCenter::where('code', 'ZARPEO-SAN-MARTIN')->firstOrFail();
        $matriz = CostCenter::where('code', 'INDIRECTOS-MATRIZ')->firstOrFail();
        $user->costCenters()->sync([$matriz->id]);

        $this->actingAs($superadmin)->put(route('users.update', $user), [
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
            'department' => $user->department,
            'active' => '1',
            'cost_center_ids' => [$charcas->id, $sanMartin->id],
        ])->assertRedirect();

        $this->assertEqualsCanonicalizing(
            [$charcas->id, $sanMartin->id],
            $user->costCenters()->pluck('cost_centers.id')->all()
        );
    }

    public function test_users_list_can_be_searched_by_name_or_username(): void
    {
        $admin = User::create(['name' => 'Admin Sistemas', 'username' => 'admin-buscar', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);
        User::create(['name' => 'Juan Vigilante', 'username' => 'jvig', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        User::create(['name' => 'Pedro Almacén', 'username' => 'palm', 'password' => 'secret', 'role' => 'user', 'department' => 'almacen', 'active' => true]);

        $this->actingAs($admin)->get(route('users.index', ['buscar' => 'vigil']))->assertOk()->assertSee('<td>Juan Vigilante</td>', false)->assertDontSee('<td>Pedro Almacén</td>', false);
        $this->actingAs($admin)->get(route('users.index', ['buscar' => 'palm']))->assertOk()->assertSee('<td>Pedro Almacén</td>', false)->assertDontSee('<td>Juan Vigilante</td>', false);
    }

    public function test_superadmin_applies_permissions_and_deletes_several_users_at_once(): void
    {
        $make = fn (string $username, string $role = 'user', array $extra = []) => \App\Models\User::create(['name' => ucfirst($username), 'username' => $username,
            'password' => 'secret', 'role' => $role, 'department' => 'almacen', 'active' => true] + $extra);
        $admin = $make('jefe', 'superadmin');
        $ana = $make('ana', 'user', ['module_permissions' => ['rrhh'], 'module_actions' => ['mantenimiento' => ['servicios']]]);
        $beto = $make('beto');

        // Reemplazar: los dos quedan con exactamente lo marcado.
        $this->actingAs($admin)->patch(route('users.bulk'), ['user_ids' => [$ana->id, $beto->id], 'bulk_action' => 'permisos',
            'module_permissions' => ['compras'], 'module_actions' => ['compras' => ['pedidos']]])->assertRedirect();
        $this->assertSame(['compras'], $ana->refresh()->module_permissions);
        $this->assertSame(['compras' => ['pedidos']], $ana->module_actions);
        $this->assertSame(['compras' => ['pedidos']], $beto->refresh()->module_actions);

        // Agregar: conserva lo que ya tenía.
        $this->actingAs($admin)->patch(route('users.bulk'), ['user_ids' => [$ana->id], 'bulk_action' => 'permisos', 'keep_current' => 1,
            'module_permissions' => ['rrhh'], 'module_actions' => ['mantenimiento' => ['servicios']]]);
        $this->assertEqualsCanonicalizing(['compras', 'rrhh'], $ana->refresh()->module_permissions);
        $this->assertEquals(['compras' => ['pedidos'], 'mantenimiento' => ['servicios']], $ana->module_actions);

        // Desactivar nunca toca la cuenta propia.
        $this->actingAs($admin)->patch(route('users.bulk'), ['user_ids' => [$admin->id, $beto->id], 'bulk_action' => 'desactivar'])
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'Tu propia cuenta no se modificó'));
        $this->assertFalse($beto->refresh()->active);
        $this->assertTrue($admin->refresh()->active);

        // Eliminar: Ana capturó un registro y se conserva; Beto no tiene registros y se borra.
        $conversation = \App\Models\ChatConversation::create(['is_group' => false]);
        $conversation->messages()->create(['user_id' => $ana->id, 'body' => 'hola']);
        $this->actingAs($admin)->patch(route('users.bulk'), ['user_ids' => [$ana->id, $beto->id, $admin->id], 'bulk_action' => 'eliminar'])
            ->assertSessionHas('status', fn ($status) => str_contains($status, '1 usuarios eliminados') && str_contains($status, 'Ana (1)'));
        $this->assertDatabaseMissing('users', ['id' => $beto->id]);
        $this->assertDatabaseHas('users', ['id' => $ana->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($ana)->patch(route('users.bulk'), ['user_ids' => [$admin->id], 'bulk_action' => 'desactivar'])->assertForbidden();
        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('id="bulkForm"', false);
    }

    public function test_permissions_can_be_marked_by_department(): void
    {
        $admin = User::create(['name' => 'Super', 'username' => 'super9', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);

        // Recursos Humanos abarca tres módulos; Sistemas toma su nombre aunque su módulo no tenga acciones.
        $this->actingAs($admin)->get(route('users.index', ['selected_user' => $admin->id]))->assertOk()
            ->assertSee('data-all="rrhh reclutamiento prenomina conductores"><span>Recursos Humanos</span>', false)
            ->assertSee('data-all="proyectos"><span>Sistemas</span>', false)
            ->assertSee('data-all="almacen"><span>Almacén</span>', false);
    }
}
