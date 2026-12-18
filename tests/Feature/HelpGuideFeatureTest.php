<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class HelpGuideFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_guide_points_to_existing_routes(): void
    {
        $names = collect(Route::getRoutes()->getRoutesByName())->keys();

        foreach (array_keys(config('ayuda.pantallas')) as $key) {
            foreach (explode('|', $key) as $pattern) {
                $this->assertTrue($names->contains(fn ($name) => Str::is($pattern, $name)), "La guía «{$pattern}» no coincide con ninguna ruta.");
            }
        }
    }

    public function test_help_button_shows_the_guide_of_the_current_screen(): void
    {
        $user = User::create(['name' => 'Ana', 'username' => 'ana-ayuda', 'password' => 'secret', 'role' => 'user', 'active' => true]);

        $this->actingAs($user)->get(route('requisitions.create'))->assertOk()
            ->assertSee('helpfLauncher', false)->assertSee('Nueva requisición')->assertSee('Usar en la requisición');
    }

    public function test_guests_do_not_see_the_help_button(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('helpfLauncher', false);
    }
}
