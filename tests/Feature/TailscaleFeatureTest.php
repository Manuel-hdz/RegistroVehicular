<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TailscaleFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_systems_sees_devices_with_routes_and_status(): void
    {
        $it = User::create(['name' => 'Sis', 'username' => 'sis1', 'password' => 'secret', 'role' => 'user', 'department' => 'sistemas', 'active' => true]);
        $this->actingAs($it)->get(route('tailscale.index'))->assertOk()->assertSee('Falta conectar Tailscale');

        config(['services.tailscale.client_id' => 'cid', 'services.tailscale.client_secret' => 'secreto']);
        Http::fake([
            'api.tailscale.com/api/v2/oauth/token' => Http::response(['access_token' => 'tok']),
            'api.tailscale.com/api/v2/tailnet/-/devices*' => Http::response(['devices' => [
                ['hostname' => 'unidad-14', 'addresses' => ['100.64.0.14', 'fd7a::14'], 'os' => 'linux', 'clientVersion' => '1.76.1-t123', 'connectedToControl' => true,
                    'lastSeen' => now()->toIso8601String(), 'expires' => now()->addDays(10)->toIso8601String(), 'authorized' => true, 'tags' => ['tag:unidad'],
                    'advertisedRoutes' => ['10.20.14.0/24', '10.20.15.0/24', '0.0.0.0/0', '::/0'], 'enabledRoutes' => ['10.20.14.0/24']],
                ['hostname' => 'oficina-pc', 'addresses' => ['100.64.0.2'], 'os' => 'windows', 'connectedToControl' => false, 'lastSeen' => now()->subHours(3)->toIso8601String(),
                    'keyExpiryDisabled' => true, 'updateAvailable' => true],
            ]]),
        ]);

        $this->actingAs($it)->get(route('tailscale.index', ['actualizar' => 1]))->assertOk()
            ->assertSeeInOrder(['oficina-pc', 'unidad-14'])->assertSee('100.64.0.14')->assertSee('10.20.15.0/24')->assertSee('Nodo de salida')
            ->assertSee('linux 1.76.1')->assertSee('No vence')->assertSee('hace 3 horas')->assertDontSee('fd7a::14');
        $this->actingAs($it)->get(route('tailscale.index', ['estado' => 'fuera']))->assertSee('oficina-pc')->assertDontSee('unidad-14');
        $this->actingAs($it)->get(route('tailscale.index', ['buscar' => '10.20.14']))->assertSee('unidad-14')->assertDontSee('oficina-pc');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'devices') && $r->hasHeader('Authorization', 'Bearer tok'));

        config(['services.tailscale.api_key' => 'tskey-api-x']);
        $this->actingAs($it)->get(route('tailscale.index', ['actualizar' => 1]))->assertOk()->assertSee('unidad-14');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'devices') && $r->hasHeader('Authorization', 'Bearer tskey-api-x'));

        $compras = User::create(['name' => 'C', 'username' => 'c1', 'password' => 'secret', 'role' => 'admin', 'department' => 'compras', 'active' => true]);
        $this->actingAs($compras)->get(route('tailscale.index'))->assertForbidden();
    }
}
