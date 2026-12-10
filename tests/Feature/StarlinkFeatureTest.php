<?php

namespace Tests\Feature;

use App\Models\StarlinkTerminal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarlinkFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_terminal_gets_a_key_and_reports_its_status(): void
    {
        $it = User::create(['name' => 'Sis', 'username' => 'sis1', 'password' => 'secret', 'role' => 'user', 'department' => 'sistemas', 'active' => true]);
        $other = User::create(['name' => 'Com', 'username' => 'com1', 'password' => 'secret', 'role' => 'admin', 'department' => 'compras', 'active' => true]);
        $this->actingAs($other)->get(route('starlink.index'))->assertForbidden();

        $token = $this->actingAs($it)->post(route('starlink.store'), ['name' => 'STARLINK MINA', 'site' => 'San Martín'])->assertRedirect()->getSession()->get('starlinkToken')['token'];
        $this->actingAs($it)->get(route('starlink.index'))->assertSee('Sin instalar');
        auth()->logout();

        $this->postJson(route('starlink.report'), ['dishGetStatus' => []], ['Authorization' => 'Bearer equivocada'])->assertUnauthorized();
        $status = ['deviceInfo' => ['id' => 'ut01', 'softwareVersion' => 'v1'], 'deviceState' => ['uptimeS' => '3600'], 'popPingDropRate' => 0.012,
            'popPingLatencyMs' => 41.5, 'downlinkThroughputBps' => 25000000, 'uplinkThroughputBps' => 3000000, 'obstructionStats' => ['fractionObstructed' => 0.034],
            'alerts' => ['thermalThrottle' => true, 'motorsStuck' => false]];
        $this->postJson(route('starlink.report'), ['dishGetStatus' => $status], ['Authorization' => "Bearer $token"])->assertOk()->assertJson(['estado' => 'CONECTADA']);

        $terminal = StarlinkTerminal::sole();
        $this->assertSame(['ut01', 41.5, ['thermalThrottle'], 3600], [$terminal->dish_id, $terminal->latency_ms, $terminal->alerts, (int) $terminal->uptime_s]);
        $this->actingAs($it)->get(route('starlink.index'))->assertSee('Conectada')->assertSee('25.0 Mbps')->assertSee('Calor: baja velocidad')->assertSee('3.4%');

        $this->postJson(route('starlink.report'), ['dishGetStatus' => $status + ['outage' => ['cause' => 'OBSTRUCTED']]], ['Authorization' => "Bearer $token"])->assertJson(['estado' => 'OBSTRUCTED']);
        $this->postJson(route('starlink.report'), ['error' => 'timeout'], ['Authorization' => "Bearer $token"])->assertJson(['estado' => 'ANTENA SIN RESPUESTA']);
        $this->assertSame(3, $terminal->readings()->count());
        $this->assertSame('ut01', $terminal->fresh()->dish_id);

        $this->travel(20)->minutes();
        $this->actingAs($it)->get(route('starlink.index'))->assertSee('Sin reporte');
        $this->actingAs($it)->post(route('starlink.regenerate', $terminal))->assertRedirect();
        $this->postJson(route('starlink.report'), ['error' => 'x'], ['Authorization' => "Bearer $token"])->assertUnauthorized();
    }
}
