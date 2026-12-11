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
        // Bajo PHPUnit no se sirve desde public/index.php, igual que en Hostinger: los archivos van en /public/...
        $this->get(route('login'))->assertOk()->assertSee(asset('public/images/logo_marca_oscuro.png'), false);
        $this->get('/')->assertOk()->assertSee(asset('public/images/logo_marca.png'), false)->assertSee(asset('public/images/favicon.png'), false)->assertSee('Concreto Lanzado de Fresnillo')->assertSee(route('login'), false)->assertSee('Iniciar sesión');

        $user = User::create(['name' => 'Usuario', 'username' => 'landing', 'password' => 'secret', 'role' => 'user', 'department' => 'almacen', 'active' => true]);
        $this->actingAs($user)->get('/')->assertOk()->assertSee(route('public.dashboard'), false)->assertSee('Ir al sistema');
    }
}
