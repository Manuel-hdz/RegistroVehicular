<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\Repair;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaintenanceCostFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_cost_per_equipment_adds_every_source_in_pesos(): void
    {
        $viewer = User::create(['name' => 'Consulta', 'username' => 'consulta', 'password' => 'secret', 'role' => 'user', 'department' => 'mantenimiento',
            'active' => true, 'module_actions' => ['mantenimiento' => ['ver']]]);
        $olla = Vehicle::create(['identifier' => 'OLLA-7', 'family' => 'OLLA', 'active' => true, 'meter_type' => 'horas']);
        $part = Part::create(['name' => 'Bomba de agua', 'unit_cost' => 500, 'active' => true]);
        $order = Repair::create(['vehicle_id' => $olla->id, 'type' => 'correctivo', 'status' => 'cerrada', 'started_at' => '2026-12-03 08:00']);
        $order->parts()->attach($part->id, ['quantity' => 2]); // estimado de catálogo: 1,000

        $exit = fn (array $data) => DB::table('warehouse_material_exits')->insert($data + ['part_id' => $part->id, 'exit_date' => '2026-12-04 09:00',
            'source' => 'Almacén', 'destination' => 'Taller', 'responsible' => 'Joaquín', 'currency' => 'MXN', 'quantity' => 1]);
        $exit(['repair_id' => $order->id, 'vehicle_id' => $olla->id, 'total_cost' => 1800]); // costo real: reemplaza al estimado
        $exit(['vehicle_id' => $olla->id, 'total_cost' => 300]);                              // almacén directo
        $exit(['vehicle_id' => $olla->id, 'total_cost' => 50, 'currency' => 'USD']);          // otra moneda: no se suma

        $service = DB::table('service_orders')->insertGetId(['folio' => 'OS-1', 'classification' => 'X', 'department' => 'MANTENIMIENTO', 'created_on' => '2026-12-05',
            'supplier_name' => 'Taller externo', 'currency' => 'MXN']);
        DB::table('service_order_activities')->insert(['service_order_id' => $service, 'line' => 1, 'description' => 'Rectificado', 'vehicle_id' => $olla->id, 'cost' => 4000]);
        DB::table('fluid_dispenses')->insert(['vehicle_id' => $olla->id, 'product' => 'DIESEL', 'dispensed_on' => '2026-12-06', 'quantity' => 100, 'unit_cost' => 25]);
        DB::table('meter_readings')->insert([['vehicle_id' => $olla->id, 'read_on' => '2026-12-01', 'reading' => 1000], ['vehicle_id' => $olla->id, 'read_on' => '2026-12-09', 'reading' => 1100]]);

        // 1,800 + 300 + 4,000 + 2,500 = 8,600 en 100 h → $86.00 / h.
        $this->actingAs($viewer)->get(route('maintenance.costs', ['desde' => '2026-12-01', 'hasta' => '2026-12-10']))->assertOk()
            ->assertSee('$8,600')->assertSee('$1,800')->assertSee('$86.00 / h')->assertSee('USD 50.00');
        $this->actingAs($viewer)->get(route('repairs.show', $order))->assertOk()->assertSee('Refacciones (almacén, costo real)')->assertSee('$1,800.00');
        $this->assertSame(1800.0, $order->fresh()->partsCost());
    }
}
