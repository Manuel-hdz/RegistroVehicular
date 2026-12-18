<?php

namespace Tests\Feature;

use App\Models\LegacyMaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\Repair;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_work_order_lifecycle_and_preventive_close_feeds_the_board(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $chief = $this->user('jefe', ['ver', 'reparaciones']);
        $vehicle = Vehicle::create(['identifier' => 'ALP001', 'family' => 'ALPHA', 'active' => true, 'meter_type' => 'horas']);
        $plan = MaintenancePlan::create(['code' => 'ALP250', 'name' => 'Gama 250 Alpha', 'family' => 'ALPHA', 'step' => 250, 'active' => true]);

        $this->actingAs($viewer)->get(route('repairs.create'))->assertForbidden();
        $this->actingAs($chief)->post(route('repairs.store'), ['vehicle_id' => $vehicle->id, 'type' => 'preventivo', 'started_at' => '2026-12-01 08:00'])
            ->assertSessionHasErrors('maintenance_plan_id');

        $this->actingAs($chief)->post(route('repairs.store'), [
            'vehicle_id' => $vehicle->id, 'type' => 'preventivo', 'maintenance_plan_id' => $plan->id, 'started_at' => '2026-12-01 08:00',
            'meter_reading' => 1250, 'reported_issue' => 'Servicio de 250 h',
        ])->assertRedirect();
        $order = Repair::firstOrFail();
        $this->assertSame('ORT1226001', $order->folio);
        $this->assertTrue($order->isOpen());

        // Sin actividades no se puede cerrar.
        $this->actingAs($chief)->patch(route('repairs.close', $order), ['finished_at' => '2026-12-01 12:00', 'duration_hours' => 4])
            ->assertSessionHasErrors('activities');

        $this->actingAs($chief)->put(route('repairs.update', $order), [
            'vehicle_id' => $vehicle->id, 'type' => 'preventivo', 'maintenance_plan_id' => $plan->id, 'started_at' => '2026-12-01 08:00',
            'meter_reading' => 1250, 'activities' => [['system' => 'MOTOR', 'description' => 'Cambio de aceite y filtros'], ['description' => '']],
        ])->assertRedirect(route('repairs.show', $order));
        $this->assertSame(1, $order->activities()->count());

        $this->actingAs($chief)->patch(route('repairs.close', $order), ['finished_at' => '2026-12-01 12:00', 'duration_hours' => 4])->assertRedirect();
        $order->refresh();
        $this->assertSame('cerrada', $order->status);
        $this->assertDatabaseHas('preventive_services', ['vehicle_id' => $vehicle->id, 'maintenance_plan_id' => $plan->id, 'reading' => 1250]);
        $this->assertDatabaseHas('meter_readings', ['vehicle_id' => $vehicle->id, 'reading' => 1250]);

        $this->actingAs($viewer)->get(route('repairs.index'))->assertOk()->assertSee('ORT1226001')->assertDontSee('Nueva orden');
        $this->actingAs($viewer)->get(route('repairs.show', $order))->assertOk()->assertSee('Cambio de aceite y filtros')->assertDontSee('</i> Cerrar orden', false);
        $this->actingAs($viewer)->get(route('repairs.print', $order))->assertOk()->assertSee('ORDEN DE TRABAJO PREVENTIVO');
    }

    public function test_sisad_maintenance_log_import_is_repeatable_and_shows_on_equipment(): void
    {
        $vehicle = Vehicle::create(['identifier' => 'ST013', 'active' => true]);
        $path = tempnam(sys_get_temp_dir(), 'bit');
        file_put_contents($path, json_encode(['type' => 'bitacora-mtto', 'logs' => [
            ['id' => 'BIT0421178', 'equipo' => 'st013', 'tipo' => 'CORRECTIVO', 'fecha' => '2021-04-21', 'turno' => 'TURNO DE SEGUNDA', 'lectura' => 5492.3,
                'tiempo' => '00:02', 'costo' => 250, 'factura' => null, 'orden' => null, 'mecanicos' => ['TIBURCIO SOLIS', 'MIGUEL LUNA'],
                'actividades' => [['sistema' => 'FRENOS', 'aplicacion' => 'CAMIONETA', 'descripcion' => 'CAMBIO DE BALATAS']], 'notas' => null],
            ['id' => 'BIT0421179', 'equipo' => 'JU999', 'tipo' => 'PREVENTIVO', 'fecha' => '2021-04-21', 'turno' => null, 'lectura' => null,
                'tiempo' => null, 'costo' => null, 'factura' => null, 'orden' => 'ORT0421001', 'mecanicos' => [], 'actividades' => [], 'notas' => 'Servicio'],
        ]]));

        $this->artisan('sisad:importar-bitacora-mtto', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, LegacyMaintenanceLog::count());
        $this->artisan('sisad:importar-bitacora-mtto', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-bitacora-mtto', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $this->assertSame(2, LegacyMaintenanceLog::count());
        $this->assertSame($vehicle->id, LegacyMaintenanceLog::where('legacy_id', 'BIT0421178')->value('vehicle_id'));
        $this->assertNull(LegacyMaintenanceLog::where('legacy_id', 'BIT0421179')->value('vehicle_id'));

        $chief = $this->user('jefe', ['ver', 'reparaciones']);
        $this->actingAs($chief)->get(route('service-orders.equipment', $vehicle))->assertOk()
            ->assertSee('Historial de mantenimiento en SISAD')->assertSee('FRENOS: CAMBIO DE BALATAS')->assertSee('TIBURCIO SOLIS, MIGUEL LUNA');
    }
}
