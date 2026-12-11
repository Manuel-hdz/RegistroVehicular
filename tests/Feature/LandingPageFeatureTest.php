<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_is_public_and_links_to_login_or_to_the_system(): void
    {
        $this->get('/')->assertOk()->assertSee('Concreto Lanzado de Fresnillo')->assertSee(route('login'), false)->assertSee('Iniciar sesión');

        $user = User::create(['name' => 'Usuario', 'username' => 'landing', 'password' => 'secret', 'role' => 'user', 'department' => 'almacen', 'active' => true]);
        $this->actingAs($user)->get('/')->assertOk()->assertSee(route('public.dashboard'), false)->assertSee('Ir al sistema');
    }
}
