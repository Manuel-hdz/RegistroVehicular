<?php

namespace Tests\Feature;

use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\PreventiveService;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreventiveFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_plans_readings_services_and_board(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $mtto = $this->user('mtto', ['ver', 'preventivo']);
        $trp = Vehicle::create(['identifier' => 'TRP001', 'unit_name' => 'TROMPO', 'family' => 'Trompo ', 'area' => 'CONCRETO', 'meter_type' => 'horas', 'availability' => 'available', 'active' => true]);
        $scoop = Vehicle::create(['identifier' => 'ST01', 'family' => 'SCOOP', 'area' => 'MINA', 'availability' => 'available', 'active' => true]);
        Vehicle::create(['identifier' => 'OFI1', 'family' => 'OFICINA', 'availability' => 'available', 'active' => true]);
        $plan = ['code' => 'TRP250', 'name' => 'Trompo 250', 'family' => 'TROMPO', 'area' => '', 'step' => 250, 'active' => 1,
            'tasks' => [['system' => 'MOTOR', 'description' => 'Cambiar aceite'], ['description' => '']]];

        $this->actingAs($viewer)->post(route('maintenance-plans.store'), $plan)->assertForbidden();
        $this->actingAs($mtto)->post(route('maintenance-plans.store'), array_merge($plan, ['tasks' => [['description' => '']]]))->assertSessionHasErrors('tasks');
        $this->actingAs($mtto)->post(route('maintenance-plans.store'), $plan)->assertRedirect();
        $this->actingAs($mtto)->post(route('maintenance-plans.store'), array_merge($plan, ['code' => 'TRP500', 'name' => 'Trompo 500', 'step' => 500]))->assertRedirect();
        $this->actingAs($mtto)->post(route('maintenance-plans.store'), array_merge($plan, ['code' => 'ST250', 'name' => 'Scoop 250', 'family' => 'SCOOP', 'area' => 'MINA']))->assertRedirect();
        $p250 = MaintenancePlan::where('code', 'TRP250')->firstOrFail();
        $p500 = MaintenancePlan::where('code', 'TRP500')->firstOrFail();
        $this->assertSame(1, $p250->tasks()->count());
        $this->assertNull($p250->area);

        // Lecturas en bloque; una menor que la anterior se rechaza y no se guarda nada.
        $this->actingAs($viewer)->post(route('preventive.readings.store'), ['read_on' => '2026-12-01', 'readings' => [$trp->id => 100]])->assertForbidden();
        $this->actingAs($mtto)->post(route('preventive.readings.store'), ['read_on' => '2026-12-01', 'readings' => [$trp->id => 240, $scoop->id => '']])->assertRedirect();
        $this->actingAs($mtto)->post(route('preventive.readings.store'), ['read_on' => '2026-12-02', 'readings' => [$trp->id => 200, $scoop->id => 10]])
            ->assertSessionHasErrors('readings.'.$trp->id);
        $this->assertSame(1, MeterReading::count());

        $this->actingAs($viewer)->get(route('preventive.index'))->assertOk()
            ->assertSee('TRP001')->assertSee('Trompo 250')->assertSee('Próximo')->assertSee('ST01')->assertSee('Sin lectura')
            ->assertDontSee('OFI1')->assertSee('1 equipo(s) activos no tienen gama')->assertDontSee('Guardar lecturas');

        // Servicio a las 250 → siguiente a las 500 con la gama de 500; la lectura del servicio también se guarda.
        $this->actingAs($mtto)->post(route('preventive.service.store', $trp), ['maintenance_plan_id' => $p250->id, 'done_on' => '2026-12-03', 'reading' => 252])->assertRedirect();
        $this->assertSame(252.0, (float) MeterReading::where('vehicle_id', $trp->id)->max('reading'));
        $this->actingAs($mtto)->get(route('preventive.index', ['estado' => 'al_dia']))->assertOk()->assertSee('TRP001')->assertSee('Trompo 500')->assertDontSee('ST01');

        $this->actingAs($viewer)->get(route('service-orders.equipment', $trp))->assertOk()->assertSee('Trompo 250')->assertSee('252.0')->assertDontSee('Registrar lectura');
        $this->actingAs($mtto)->get(route('service-orders.equipment', $trp))->assertOk()->assertSee('Registrar lectura');
        $this->actingAs($viewer)->get(route('preventive.sheet', [$trp, $p500, 'a' => 500]))->assertOk()->assertSee('HOJA DE MANTENIMIENTO PREVENTIVO')->assertSee('Cambiar aceite');

        $service = PreventiveService::firstOrFail();
        $this->actingAs($mtto)->delete(route('preventive.service.destroy', [$scoop, $service]))->assertNotFound();
        $this->actingAs($mtto)->delete(route('preventive.service.destroy', [$trp, $service]))->assertRedirect();
        $this->assertSame(0, PreventiveService::count());

        $this->actingAs($mtto)->put(route('maintenance-plans.update', $p500), array_merge($plan, ['code' => 'TRP500', 'name' => 'Trompo 500 nueva', 'step' => 500, 'active' => 0]))->assertRedirect();
        $this->assertFalse($p500->refresh()->active);
        $this->actingAs($viewer)->get(route('maintenance-plans.index'))->assertOk()->assertSee('Trompo 500 nueva')->assertSee('Inactiva');
    }

    public function test_import_brings_plans_and_meter_type(): void
    {
        Vehicle::create(['identifier' => 'CLF1', 'meter_type' => 'horas', 'availability' => 'available', 'active' => true]);
        MaintenancePlan::create(['code' => 'ALP250', 'name' => 'Ajustada aquí', 'family' => 'ALPHA', 'step' => 250]);
        $equipment = fn ($code, $metric) => ['clave' => $code, 'nombre' => null, 'alta' => null, 'marca_modelo' => null, 'modelo' => null, 'serie' => null,
            'serie_olla' => null, 'placas' => null, 'motor' => null, 'area' => 'MINA', 'familia' => 'SCOOP', 'fabricacion' => null, 'asignado' => null,
            'estado' => 'ACTIVO', 'proveedor' => null, 'descripcion' => null, 'disponibilidad' => 'ACTIVO', 'control_costos' => null, 'metrica' => $metric];
        $path = tempnam(sys_get_temp_dir(), 'mtto').'.json';
        file_put_contents($path, json_encode(['type' => 'mantenimiento', 'equipment' => [$equipment('CLF1', 'ODOMETRO'), $equipment('ST9', 'ODOMETRO')], 'orders' => [],
            'plans' => [
                ['clave' => 'ST500', 'nombre' => 'SCOOP TRAM 500HRS', 'descripcion' => null, 'area' => 'MINA', 'familia' => 'SCOOP', 'ciclo' => 250,
                    'tareas' => [['sistema' => 'MOTOR', 'aplicacion' => null, 'descripcion' => 'CAMBIO DE ACEITE']]],
                ['clave' => 'MT-1000', 'nombre' => 'SERV. MT 1000 HRS.', 'descripcion' => null, 'area' => 'MINA', 'familia' => 'CBP', 'ciclo' => 1000, 'tareas' => []],
                ['clave' => 'ST-500', 'nombre' => 'SCOOP 500', 'descripcion' => null, 'area' => 'MINA', 'familia' => 'SCOOP', 'ciclo' => 250, 'tareas' => []],
                ['clave' => 'ALP250', 'nombre' => 'GAMA 250 ALPHA', 'descripcion' => null, 'area' => 'CONCRETO', 'familia' => 'ALPHA', 'ciclo' => 250, 'tareas' => []],
            ]]));

        $this->artisan('sisad:importar-mantenimiento', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-mantenimiento', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();

        $this->assertSame('horas', Vehicle::where('identifier', 'CLF1')->value('meter_type')); // ya tenía: no se toca
        $this->assertSame('km', Vehicle::where('identifier', 'ST9')->value('meter_type'));
        $st = MaintenancePlan::where('code', 'ST500')->firstOrFail();
        $this->assertSame([500, true, 1], [$st->step, $st->active, $st->tasks()->count()]);
        $this->assertTrue(MaintenancePlan::where('code', 'MT-1000')->value('active')); // sin tareas pero única en su paso: cuenta
        $this->assertFalse(MaintenancePlan::where('code', 'ST-500')->value('active')); // sin tareas y ya hay otra de 500 con tareas
        $this->assertSame('Ajustada aquí', MaintenancePlan::where('code', 'ALP250')->value('name'));
        $this->assertSame(4, MaintenancePlan::count());
    }

    public function test_due_equipment_gets_its_preventive_work_order_with_the_plan_tasks(): void
    {
        $chief = $this->user('jefe', ['ver', 'preventivo', 'reparaciones']);
        $viewer = $this->user('consulta', ['ver']);
        $plan = MaintenancePlan::create(['code' => 'TRP250', 'name' => 'Trompo 250', 'family' => 'TROMPO', 'step' => 250, 'active' => true]);
        $plan->tasks()->createMany([['line' => 1, 'system' => 'MOTOR', 'description' => 'Cambiar aceite'], ['line' => 2, 'system' => 'MOTOR', 'description' => 'Cambiar filtros']]);
        $due = Vehicle::create(['identifier' => 'TRP001', 'family' => 'TROMPO', 'meter_type' => 'horas', 'active' => true]);
        $fine = Vehicle::create(['identifier' => 'TRP002', 'family' => 'TROMPO', 'meter_type' => 'horas', 'active' => true]);
        MeterReading::create(['vehicle_id' => $due->id, 'read_on' => '2026-12-01', 'reading' => 245]);  // toca a las 250: próximo
        MeterReading::create(['vehicle_id' => $fine->id, 'read_on' => '2026-12-01', 'reading' => 100]); // al día

        $this->actingAs($viewer)->get(route('preventive.index'))->assertOk()->assertDontSee('Generar orden');
        $this->actingAs($viewer)->post(route('preventive.work-orders.store'), ['vehicle_ids' => [$due->id]])->assertForbidden();
        $this->actingAs($chief)->get(route('preventive.index'))->assertOk()->assertSee('Generar órdenes de vencidos y próximos (1)');

        $this->actingAs($chief)->post(route('preventive.work-orders.store'), ['vehicle_ids' => [$due->id, $fine->id]])->assertRedirect();
        $order = \App\Models\Repair::sole();
        $this->assertSame([$due->id, 'preventivo', 'abierta', $plan->id, 245.0], [$order->vehicle_id, $order->type, $order->status, $order->maintenance_plan_id, $order->meter_reading]);
        $this->assertSame(['Cambiar aceite', 'Cambiar filtros'], $order->activities->pluck('description')->all());

        // Con la orden abierta, el tablero la muestra y no se duplica.
        $this->actingAs($chief)->get(route('preventive.index'))->assertOk()->assertSee($order->folio)->assertDontSee('Generar órdenes de vencidos');
        $this->actingAs($chief)->post(route('preventive.work-orders.store'), ['vehicle_ids' => [$due->id]])->assertSessionHasErrors('work_orders');
        $this->assertSame(1, \App\Models\Repair::count());
    }
}
