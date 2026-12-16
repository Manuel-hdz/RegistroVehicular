<?php

namespace Tests\Feature;

use App\Models\ServiceOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceOrderFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    private function equipment(array $overrides = []): array
    {
        return array_merge(['clave' => 'CLF134', 'nombre' => 'OLLA REVOLVEDORA', 'alta' => '2020-01-10', 'marca_modelo' => 'INTERNATIONAL', 'modelo' => '2019',
            'serie' => 'ABC123', 'serie_olla' => null, 'placas' => 'ZF67916', 'motor' => 'DIESEL', 'area' => 'CONCRETO', 'familia' => 'CLF',
            'fabricacion' => null, 'asignado' => 'JUAN  PEREZ', 'estado' => 'ACTIVO', 'proveedor' => null, 'descripcion' => null,
            'disponibilidad' => 'ACTIVO', 'control_costos' => 'CONT008'], $overrides);
    }

    public function test_import_equipment_and_orders_is_idempotent_and_respects_local_orders(): void
    {
        $existing = Vehicle::create(['identifier' => 'clf134', 'plate' => 'OLD-1', 'availability' => 'unavailable', 'active' => true]);
        Vehicle::create(['identifier' => 'OTRO', 'plate' => 'ZGD021B', 'availability' => 'available', 'active' => true]);
        $supplier = Supplier::create(['rfc' => 'GJB010101AB1', 'business_name' => 'Go-Mar JGB, S.A. de C.V.', 'active' => true]);
        $local = ServiceOrder::create(['folio' => 'SEM1226001', 'classification' => 'servicios', 'department' => 'mtto_mina', 'created_on' => '2026-12-01',
            'supplier_name' => 'Local', 'total_cost' => 5]);
        $order = fn (array $overrides = []) => array_merge(['folio' => 'SEC1222001', 'fecha' => '2022-12-15', 'clasificacion' => 'REPARACIÓN', 'envio' => '2022-12-10',
            'recepcion' => '2022-12-15', 'proveedor' => 'GO-MAR JGB SA DE CV', 'solicito' => 'HECTOR RIOS', 'autorizo' => 'RODRIGO', 'depto' => 'MttoConcreto',
            'costo' => 1500.0, 'moneda' => 'DOLARES', 'factura' => 'F-1', 'complementada' => true,
            'actividades' => [['linea' => 1, 'equipo' => 'CLF134', 'sistema' => 'MOTOR', 'aplicacion' => null, 'descripcion' => 'AJUSTE', 'costo' => 1500.0, 'hecha' => true],
                ['linea' => 2, 'equipo' => 'NOEXISTE', 'sistema' => null, 'aplicacion' => null, 'descripcion' => null, 'costo' => 0.0, 'hecha' => false]],
            'materiales' => [['descripcion' => 'ACEITE', 'cantidad' => 2.0]]], $overrides);
        $path = tempnam(sys_get_temp_dir(), 'mtto').'.json';
        file_put_contents($path, json_encode(['type' => 'mantenimiento', 'equipment' => [
            $this->equipment(),
            $this->equipment(['clave' => 'HIAB001', 'placas' => 'ZGD021B', 'estado' => 'BAJA', 'disponibilidad' => 'INACTIVO', 'control_costos' => null]),
        ], 'orders' => [$order(), $order(['folio' => 'SEM1226001', 'depto' => 'MttoMina']), $order(['folio' => 'SEX1', 'fecha' => null])]]));

        $this->artisan('sisad:importar-mantenimiento', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(2, Vehicle::count());

        $this->artisan('sisad:importar-mantenimiento', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-mantenimiento', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();

        $existing->refresh();
        $this->assertSame('ZF67916', $existing->plate);
        $this->assertSame('OLLA REVOLVEDORA', $existing->unit_name);
        $this->assertSame('JUAN PEREZ', $existing->assigned_personnel);
        $this->assertSame('unavailable', $existing->availability); // la disponibilidad de los que ya existían no se toca
        $this->assertNotNull($existing->cost_center_id);
        $hiab = Vehicle::where('identifier', 'HIAB001')->firstOrFail();
        $this->assertNull($hiab->plate); // la placa ya era de otro equipo
        $this->assertFalse($hiab->active);
        $this->assertSame('unavailable', $hiab->availability);
        $this->assertSame(3, Vehicle::count());

        $imported = ServiceOrder::where('folio', 'SEC1222001')->firstOrFail();
        $this->assertSame('reparacion', $imported->classification);
        $this->assertSame('USD', $imported->currency);
        $this->assertSame($supplier->id, $imported->supplier_id);
        $this->assertTrue($imported->completed);
        $this->assertSame(2, $imported->activities()->count());
        $this->assertSame($existing->id, $imported->activities()->where('line', 1)->value('vehicle_id'));
        $this->assertNull($imported->activities()->where('line', 2)->value('vehicle_id'));
        $this->assertSame(1, $imported->materials()->count());
        $this->assertSame('Local', $local->refresh()->supplier_name); // folio capturado aquí: no se toca
        $this->assertSame(2, ServiceOrder::count());
    }

    public function test_create_complete_print_and_equipment_history(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $mtto = $this->user('mtto', ['ver', 'servicios']);
        $vehicle = Vehicle::create(['identifier' => 'CLF200', 'unit_name' => 'OLLA', 'availability' => 'available', 'active' => true]);
        $supplier = Supplier::create(['rfc' => 'TNO010101AB1', 'business_name' => 'TALLER NORTE', 'active' => true]);
        $payload = ['department' => 'mtto_concreto', 'classification' => 'servicios', 'created_on' => '2026-12-09', 'sent_on' => '2026-12-09',
            'supplier_id' => $supplier->id, 'requested_by' => 'Mtto', 'activities' => [
                ['vehicle_id' => $vehicle->id, 'system' => 'FRENOS', 'description' => 'Cambio de balatas'],
                ['vehicle_id' => '', 'system' => '', 'description' => ''],
            ], 'materials' => [['description' => '', 'quantity' => 1]]];

        $this->actingAs($viewer)->post(route('service-orders.store'), $payload)->assertForbidden();
        $this->actingAs($mtto)->post(route('service-orders.store'), array_merge($payload, ['activities' => [['description' => '']]]))->assertSessionHasErrors('activities');
        $this->actingAs($mtto)->post(route('service-orders.store'), $payload)->assertRedirect();
        $this->actingAs($mtto)->post(route('service-orders.store'), $payload)->assertRedirect();
        $this->assertSame(['SEC1226001', 'SEC1226002'], ServiceOrder::orderBy('folio')->pluck('folio')->all());
        $order = ServiceOrder::where('folio', 'SEC1226001')->firstOrFail();
        $this->assertSame('TALLER NORTE', $order->supplier_name);
        $this->assertSame(1, $order->activities()->count());
        $this->assertSame('CLF200', $order->activities()->value('equipment_code'));

        $activity = $order->activities()->first();
        $this->actingAs($viewer)->patch(route('service-orders.complete', $order), [])->assertForbidden();
        $this->actingAs($mtto)->patch(route('service-orders.complete', $order), ['received_on' => '2026-12-12', 'invoice' => 'A-77', 'currency' => 'MXN',
            'costs' => [$activity->id => 2500.5], 'done' => [$activity->id => 1]])->assertRedirect();
        $order->refresh();
        $this->assertTrue($order->completed);
        $this->assertSame('2500.50', $order->total_cost);
        $this->assertTrue($activity->refresh()->done);

        // Editar conserva el costo de la línea que sigue igual.
        $this->actingAs($mtto)->put(route('service-orders.update', $order), array_merge($payload, ['notes' => 'Urgente']))->assertRedirect();
        $this->assertSame('2500.50', $order->refresh()->total_cost);

        $this->actingAs($viewer)->get(route('service-orders.index', ['desde' => '2026-12-01', 'hasta' => '2026-12-09', 'buscar' => 'CLF200']))->assertOk()
            ->assertSee('SEC1226001')->assertSee('2,500.50')->assertDontSee('Nueva orden');
        $this->actingAs($viewer)->get(route('service-orders.show', $order))->assertOk()->assertSee('Cambio de balatas')->assertSee('A-77');
        $this->actingAs($viewer)->get(route('service-orders.print', $order))->assertOk()->assertSee('ORDEN DE SERVICIO EXTERNO')->assertSee('SEC1226001');
        $this->actingAs($viewer)->get(route('service-orders.equipment', $vehicle))->assertOk()->assertSee('SEC1226001')->assertSee('2,500.50');
        $this->actingAs($mtto)->get(route('service-orders.create', ['vehicle_id' => $vehicle->id]))->assertOk()->assertSee('CLF200');

        $this->actingAs($mtto)->delete(route('service-orders.destroy', $order))->assertRedirect();
        $this->assertSame(0, \App\Models\ServiceOrderActivity::where('service_order_id', $order->id)->count());
    }

    public function test_compras_buyer_completes_external_service_without_creating_orders(): void
    {
        $order = ServiceOrder::create(['folio' => 'SEC1226009', 'created_on' => '2026-12-01', 'supplier_name' => 'TALLER NORTE', 'classification' => array_key_first(ServiceOrder::CLASSIFICATIONS),
            'department' => array_key_first(ServiceOrder::DEPARTMENTS), 'currency' => 'MXN']);
        $activity = $order->activities()->create(['line' => 1, 'description' => 'Rectificado de cabeza']);
        $buyer = User::create(['name' => 'Comprador', 'username' => 'comprador', 'password' => 'secret', 'role' => 'user', 'department' => 'compras',
            'active' => true, 'module_actions' => ['compras' => ['pedidos']]]);
        $reader = User::create(['name' => 'Consulta', 'username' => 'consulta-compras', 'password' => 'secret', 'role' => 'user', 'department' => 'compras', 'active' => true]);

        $this->actingAs($buyer)->get(route('service-orders.index'))->assertOk()->assertSee('SEC1226009');
        $this->actingAs($buyer)->get(route('service-orders.show', $order))->assertOk()->assertSee('Complementar')->assertDontSee('Eliminar orden');
        $this->actingAs($buyer)->get(route('service-orders.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('service-orders.show', $order))->assertOk()->assertDontSee('Complementar');
        $this->actingAs($reader)->patch(route('service-orders.complete', $order), [])->assertForbidden();

        $this->actingAs($buyer)->patch(route('service-orders.complete', $order), ['received_on' => '2026-12-10', 'invoice' => 'B-9', 'currency' => 'MXN',
            'costs' => [$activity->id => 1800]])->assertRedirect();
        $this->assertTrue($order->refresh()->completed);
        $this->assertSame('1800.00', $order->total_cost);
        $this->assertSame('B-9', $order->invoice);
    }
}
