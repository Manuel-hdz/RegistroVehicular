<?php

namespace Tests\Feature;

use App\Models\Component;
use App\Models\MeterReading;
use App\Models\Repair;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComponentFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_engine_hours_follow_it_across_equipment_and_warn_near_end_of_life(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $chief = $this->user('jefe', ['ver', 'componentes', 'reparaciones']);
        $sc1 = Vehicle::create(['identifier' => 'SC-01', 'family' => 'SCOOP', 'meter_type' => 'horas', 'active' => true]);
        $sc2 = Vehicle::create(['identifier' => 'SC-02', 'family' => 'SCOOP', 'meter_type' => 'horas', 'active' => true]);
        MeterReading::create(['vehicle_id' => $sc1->id, 'read_on' => '2026-11-01', 'reading' => 5000]);
        MeterReading::create(['vehicle_id' => $sc2->id, 'read_on' => '2026-11-01', 'reading' => 8000]);

        $engine = ['kind' => 'motor', 'serial_number' => 'DZ-1001', 'make_model' => 'Deutz', 'initial_hours' => 1000, 'expected_life_hours' => 10000];
        $this->actingAs($viewer)->post(route('components.store'), $engine)->assertForbidden();
        $this->actingAs($chief)->post(route('components.store'), $engine)->assertRedirect();
        $this->actingAs($chief)->post(route('components.store'), $engine)->assertSessionHasErrors('serial_number');
        $c = Component::sole();

        // 4,000 h en SC-01 (5000 → 9000), luego a SC-02 desde 8000; SC-02 va en 12,500 → 4,500 h más.
        $this->actingAs($chief)->post(route('components.install', $c), ['vehicle_id' => $sc1->id, 'installed_on' => '2026-01-10', 'install_reading' => 5000])->assertRedirect();
        $this->actingAs($chief)->post(route('components.install', $c), ['vehicle_id' => $sc2->id, 'installed_on' => '2026-01-10'])->assertStatus(422);
        $this->actingAs($chief)->post(route('components.remove', $c), ['removed_on' => '2026-06-01', 'remove_reading' => 4000, 'remove_reason' => 'reemplazo', 'status' => 'almacen'])->assertSessionHasErrors('remove_reading');
        $this->actingAs($chief)->post(route('components.remove', $c), ['removed_on' => '2026-06-01', 'remove_reading' => 9000, 'remove_reason' => 'reemplazo', 'status' => 'almacen'])->assertRedirect();
        $this->assertSame([null, 'almacen'], [$c->refresh()->vehicle_id, $c->status]);
        $this->actingAs($chief)->post(route('components.install', $c), ['vehicle_id' => $sc2->id, 'installed_on' => '2026-06-05', 'install_reading' => 8000])->assertRedirect();
        MeterReading::create(['vehicle_id' => $sc2->id, 'read_on' => '2026-12-01', 'reading' => 12500]);
        $this->assertSame(9500.0, $c->refresh()->load('installs')->hours(\App\Http\Controllers\ComponentController::readings([$sc1->id, $sc2->id])));

        $this->actingAs($viewer)->get(route('components.index'))->assertOk()->assertSee('1 componente(s) al 90 % o más de su vida útil')->assertSee('Motor DZ-1001 en SC-02 (95 %)');
        $this->actingAs($viewer)->get(route('components.show', $c))->assertOk()->assertSee('9,500.0')->assertSee('Faltan 500 h')->assertDontSee('Desmontar');
        $this->actingAs($viewer)->get(route('service-orders.equipment', $sc2))->assertOk()->assertSee('Componentes mayores montados')->assertSee('Motor DZ-1001');

        // La orden se liga solo a un componente montado en su equipo.
        $order = Repair::create(['folio' => 'ORT1226001', 'vehicle_id' => $sc2->id, 'type' => 'correctivo', 'status' => 'abierta', 'started_at' => now()]);
        $other = Repair::create(['folio' => 'ORT1226002', 'vehicle_id' => $sc1->id, 'type' => 'correctivo', 'status' => 'abierta', 'started_at' => now()]);
        $this->actingAs($chief)->patch(route('repairs.component', $other), ['component_id' => $c->id])->assertSessionHasErrors('component_id');
        $this->actingAs($chief)->patch(route('repairs.component', $order), ['component_id' => $c->id])->assertRedirect();
        $this->assertSame($c->id, $order->refresh()->component_id);
        $this->actingAs($viewer)->get(route('components.show', $c))->assertSee('ORT1226001')->assertDontSee('ORT1226002');
    }
}
