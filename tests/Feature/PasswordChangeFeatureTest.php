<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Usuario Temporal',
            'username' => 'temporal',
            'password' => 'Temporal123',
            'role' => 'admin',
            'department' => 'almacen',
            'active' => true,
            'must_change_password' => true,
        ], $attributes));
    }

    public function test_user_with_temporary_password_is_sent_to_change_screen(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get(route('public.dashboard'))
            ->assertRedirect(route('password.change'));
        $this->actingAs($user)->get(route('warehouse.inventory'))
            ->assertRedirect(route('password.change'));
        $this->actingAs($user)->get(route('password.change'))
            ->assertOk()
            ->assertSee('Tu contrase', false);
    }

    public function test_user_can_set_new_password_and_continue(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'Temporal123',
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ])->assertRedirect(route('public.dashboard'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NuevaClave2026', $user->password));
        $this->actingAs($user)->get(route('public.dashboard'))->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_changed', 'subject_id' => $user->id]);
    }

    public function test_password_change_rejects_wrong_current_weak_or_repeated_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'Incorrecta1',
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'Temporal123',
            'password' => 'corta',
            'password_confirmation' => 'corta',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'Temporal123',
            'password' => 'Temporal123',
            'password_confirmation' => 'Temporal123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_password_set_by_superadmin_is_temporary(): void
    {
        $admin = $this->user([
            'name' => 'Super', 'username' => 'super', 'role' => 'superadmin',
            'department' => 'sistemas', 'must_change_password' => false,
        ]);
        $target = $this->user(['username' => 'destino', 'must_change_password' => false]);

        $this->actingAs($admin)->put(route('users.update', $target), [
            'name' => $target->name,
            'username' => $target->username,
            'password' => 'Asignada123',
            'role' => 'admin',
            'department' => 'almacen',
            'active' => '1',
        ])->assertRedirect();

        $this->assertTrue($target->fresh()->must_change_password);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Nuevo',
            'username' => 'nuevo',
            'password' => 'Asignada123',
            'role' => 'user',
            'department' => 'almacen',
            'active' => '1',
        ])->assertRedirect();

        $this->assertTrue(User::where('username', 'nuevo')->firstOrFail()->must_change_password);
    }
}
