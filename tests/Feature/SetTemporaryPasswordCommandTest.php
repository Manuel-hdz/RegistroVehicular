<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetTemporaryPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_sets_temporary_password_only_on_accounts_not_yet_activated(): void
    {
        $pending = User::create(['name' => 'Pendiente', 'username' => 'pendiente', 'password' => 'vieja123', 'role' => 'user', 'department' => 'compras', 'active' => true, 'must_change_password' => true]);
        $activated = User::create(['name' => 'Activa', 'username' => 'activa', 'password' => 'propia123', 'role' => 'user', 'department' => 'compras', 'active' => true, 'must_change_password' => false]);

        $this->artisan('app:temporary-password')
            ->expectsQuestion('Contraseña temporal', 'Temporal1')
            ->expectsQuestion('Repite la contraseña temporal', 'Temporal1')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('Temporal1', $pending->fresh()->password));
        $this->assertTrue($pending->fresh()->must_change_password);
        $this->assertTrue(Hash::check('propia123', $activated->fresh()->password));
    }

    public function test_mismatched_confirmation_changes_nothing(): void
    {
        $pending = User::create(['name' => 'Pendiente', 'username' => 'pendiente', 'password' => 'vieja123', 'role' => 'user', 'department' => 'compras', 'active' => true, 'must_change_password' => true]);

        $this->artisan('app:temporary-password')
            ->expectsQuestion('Contraseña temporal', 'Temporal1')
            ->expectsQuestion('Repite la contraseña temporal', 'Otra')
            ->assertFailed();

        $this->assertTrue(Hash::check('vieja123', $pending->fresh()->password));
    }
}
