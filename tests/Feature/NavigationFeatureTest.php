<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_shows_only_permitted_modules_and_marks_current_page(): void
    {
        $mechanic = User::create(['name' => 'Taller Uno', 'username' => 'taller', 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => ['ver']]]);
        $root = User::create(['name' => 'Raíz', 'username' => 'raiz', 'password' => 'secret', 'role' => 'superadmin',
            'department' => 'sistemas', 'active' => true]);

        $keys = fn (User $user) => array_column(Navigation::for($user), 'key');
        $this->assertContains('mantenimiento', $keys($mechanic));
        $this->assertNotContains('clinica', $keys($mechanic));
        $this->assertNotContains('configuracion', $keys($mechanic));
        $this->assertContains('clinica', $keys($root));
        $this->assertContains('configuracion', $keys($root));

        $this->actingAs($mechanic)->get(route('preventive.index'))->assertOk()
            ->assertSee('id="appSidebar"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee(route('users.index'));
    }
}
