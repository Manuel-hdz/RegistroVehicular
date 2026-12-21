<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfigurationAccessFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_configuration_is_only_for_superadmin_and_systems_tools_for_the_systems_department(): void
    {
        $systems = User::create(['name' => 'Sistemas', 'username' => 'sistemas-config', 'password' => 'secret', 'role' => 'admin', 'department' => 'sistemas', 'active' => true]);
        $root = User::create(['name' => 'Raíz', 'username' => 'raiz', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);

        foreach (['vacation-policies.index', 'cost-centers.index', 'bulk-imports.index', 'users.index', 'audit-logs.index'] as $route) {
            $this->actingAs($systems)->get(route($route))->assertForbidden();
            $this->actingAs($root)->get(route($route))->assertOk();
        }
        foreach (['equipment-custodies.index', 'it-consumables.index'] as $route) {
            $this->actingAs($systems)->get(route($route))->assertOk();
        }

        $keys = fn (User $user) => array_column(\App\Support\Navigation::for($user), 'key');
        $this->assertContains('sistemas', $keys($systems));
        $this->assertNotContains('configuracion', $keys($systems));
        $this->assertSame(['sistemas', 'configuracion'], array_values(array_intersect($keys($root), ['sistemas', 'configuracion'])));
    }

    public function test_non_systems_department_user_cannot_access_configuration(): void
    {
        $user = User::create([
            'name' => 'Almacen',
            'username' => 'almacen-config',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'almacen',
            'active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('vacation-policies.index'));

        $response->assertForbidden();
    }

    public function test_user_role_cannot_access_configuration_even_with_additional_permission(): void
    {
        $user = User::create([
            'name' => 'Compras Config',
            'username' => 'compras-config-extra',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'compras',
            'module_permissions' => ['configuracion'],
            'active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('vacation-policies.index'));

        $response->assertForbidden();
    }
}
