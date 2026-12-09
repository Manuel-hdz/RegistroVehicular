<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseEntryMaterial;
use App\Models\WarehouseExitCost;
use App\Models\WarehouseMaterialExit;
use App\Models\WarehouseTransfer;
use App\Services\WarehouseCosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseCostingFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $matriz;

    private CostCenter $charcas;

    private Part $dado;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matriz = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos Matriz', 'active' => true]);
        $this->charcas = CostCenter::firstOrCreate(['code' => 'ZARPEO-CHARCAS'], ['name' => 'Zarpeo Charcas', 'active' => true]);
        $this->dado = Part::create(['name' => 'Dado 9/16', 'clave' => 'DADO916', 'unit_cost' => 40, 'active' => true]);
        $this->user = User::create([
            'name' => 'Almacenista', 'username' => 'almacenista', 'password' => 'secret', 'role' => 'user',
            'department' => 'almacen', 'active' => true, 'module_actions' => ['almacen' => ['ver', 'entradas', 'salidas']],
        ]);
        $this->user->costCenters()->sync([$this->matriz->id, $this->charcas->id]);
    }

    private function entry(CostCenter $center, string $date, float $quantity, ?float $cost): WarehouseEntryMaterial
    {
        $entry = WarehouseEntry::create(['cost_center_id' => $center->id, 'entry_type' => 'Compra', 'entry_date' => $date]);

        return $entry->materials()->create(['part_id' => $this->dado->id, 'quantity' => $quantity, 'unit_cost' => $cost]);
    }

    private function exit(float $quantity, string $date = '2026-12-05'): WarehouseMaterialExit
    {
        return WarehouseMaterialExit::create([
            'cost_center_id' => $this->matriz->id, 'part_id' => $this->dado->id, 'quantity' => $quantity, 'exit_date' => $date,
            'source' => 'x', 'destination' => 'CONT008', 'responsible' => 'Ana', 'status' => 'en_curso', 'account' => 'Mantenimiento',
        ]);
    }

    public function test_exits_consume_oldest_layers_first(): void
    {
        $first = $this->entry($this->matriz, '2026-12-01', 10, 40);
        $second = $this->entry($this->matriz, '2026-12-02', 10, 50);
        $default = $this->entry($this->matriz, '2026-12-03', 5, null);
        $this->assertSame('40.0000', $default->fresh()->unit_cost);
        $this->assertSame('MXN', $default->fresh()->currency);

        $exit = $this->exit(12);
        $this->assertSame('500.00', $exit->fresh()->total_cost); // 10 × 40 + 2 × 50
        $this->assertSame('41.6667', $exit->fresh()->unit_cost);
        $this->assertSame('0.00', $first->fresh()->remaining_quantity);
        $this->assertSame('8.00', $second->fresh()->remaining_quantity);

        // Al borrar la salida, las capas recuperan lo consumido.
        $exit->delete();
        $this->assertSame('10.00', $first->fresh()->remaining_quantity);
        $this->assertSame(0, WarehouseExitCost::count());
    }

    public function test_rebuild_replays_exits_by_date(): void
    {
        $this->entry($this->matriz, '2026-12-01', 10, 40);
        $this->entry($this->matriz, '2026-12-02', 10, 50);
        $late = $this->exit(5, '2026-12-08');
        $early = $this->exit(10, '2026-12-04');
        // Como se capturaron al revés, la salida del día 4 quedó con capas mezcladas.
        $this->assertSame('450.00', $early->fresh()->total_cost);

        $this->artisan('almacen:recalcular-costos')->expectsOutputToContain('Simulación')->assertSuccessful();
        $this->artisan('almacen:recalcular-costos', ['--aplicar' => true])->assertSuccessful();

        $this->assertSame('400.00', $early->fresh()->total_cost);
        $this->assertSame('250.00', $late->fresh()->total_cost);
        $this->assertSame(['layers' => 2, 'exits' => 2, 'uncovered' => 0], WarehouseCosting::rebuild());
    }

    public function test_exit_without_enough_layers_uses_material_cost(): void
    {
        $this->entry($this->matriz, '2026-12-01', 2, 30);
        $exit = $this->exit(3);

        $this->assertSame('100.00', $exit->fresh()->total_cost); // 2 × 30 + 1 × 40
        $this->assertSame(1, WarehouseExitCost::whereNull('warehouse_entry_material_id')->count());
    }

    public function test_transfer_carries_origin_cost_and_cancel_restores_layers(): void
    {
        $layer = $this->entry($this->matriz, '2026-12-01', 10, 40);
        $this->entry($this->matriz, '2026-12-02', 10, 70);

        $this->actingAs($this->user)->post(route('warehouse.transfers.store'), [
            'cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->charcas->id, 'sent_at' => '2026-12-05 08:00',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 15]],
        ])->assertRedirect();
        $transfer = WarehouseTransfer::firstOrFail();
        $item = $transfer->items()->firstOrFail();

        $this->actingAs($this->user)->patch(route('warehouse.transfers.receive', $transfer), [
            'received_at' => '2026-12-05 12:00', 'items' => [$item->id => ['quantity_received' => 15]],
        ])->assertRedirect();

        $received = $transfer->fresh()->entry->materials()->firstOrFail();
        $this->assertSame('50.0000', $received->unit_cost); // (10 × 40 + 5 × 70) / 15

        // Otro traspaso cancelado regresa sus capas en el origen.
        $this->actingAs($this->user)->post(route('warehouse.transfers.store'), [
            'cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->charcas->id, 'sent_at' => '2026-12-06 08:00',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 5]],
        ])->assertRedirect();
        $second = WarehouseTransfer::latest('id')->firstOrFail();
        $this->assertSame(0.0, (float) WarehouseEntryMaterial::whereHas('entry', fn ($q) => $q->where('cost_center_id', $this->matriz->id))->sum('remaining_quantity'));
        $this->actingAs($this->user)->patch(route('warehouse.transfers.cancel', $second), ['cancellation_reason' => 'Error'])->assertRedirect();
        $this->assertSame(5.0, (float) WarehouseEntryMaterial::whereHas('entry', fn ($q) => $q->where('cost_center_id', $this->matriz->id))->sum('remaining_quantity'));
        $this->assertSame('0.00', $layer->fresh()->remaining_quantity);
    }

    public function test_valuation_and_exit_cost_reports(): void
    {
        $this->entry($this->matriz, '2026-12-01', 10, 40);
        $this->entry($this->matriz, '2026-12-03', 10, 50);
        $this->exit(12, '2026-12-05');

        // Hoy: 8 × 50 = 400.
        $this->actingAs($this->user)->get(route('warehouse.valuation', ['cost_center_id' => $this->matriz->id]))
            ->assertOk()->assertSee('DADO916')->assertSee('$400.00');
        // Al día 2 solo existía la primera entrada: 10 × 40.
        $this->actingAs($this->user)->get(route('warehouse.valuation', ['cost_center_id' => $this->matriz->id, 'fecha' => '2026-12-02']))
            ->assertOk()->assertSee('$400.00');
        // Al día 4, antes de la salida: 400 + 500.
        $this->actingAs($this->user)->get(route('warehouse.valuation', ['cost_center_id' => $this->matriz->id, 'fecha' => '2026-12-04']))
            ->assertOk()->assertSee('$900.00');
        $this->actingAs($this->user)->get(route('warehouse.valuation', ['cost_center_id' => $this->matriz->id, 'exportar' => 1]))
            ->assertOk()->assertDownload('inventario-valorizado-'.now()->format('Y-m-d').'.csv');

        foreach (['destination' => 'CONT008', 'account' => 'Mantenimiento', 'material' => 'Dado 9/16'] as $group => $label) {
            $this->actingAs($this->user)->get(route('warehouse.exit-costs', [
                'cost_center_id' => $this->matriz->id, 'desde' => '2026-12-01', 'hasta' => '2026-12-31', 'agrupar' => $group,
            ]))->assertOk()->assertSee($label)->assertSee('$500.00');
        }
    }

    public function test_manual_entry_accepts_unit_cost(): void
    {
        $location = $this->matriz->warehouseLocations()->firstOrFail();

        $this->actingAs($this->user)->post(route('warehouse.materials.store'), [
            'cost_center_id' => $this->matriz->id, 'entry_date' => '2026-12-01 08:00', 'entry_type' => 'Compra',
            'materials' => [['part_id' => $this->dado->id, 'name' => 'Dado 9/16', 'quantity' => 4, 'unit_cost' => 45.5, 'warehouse_location_id' => $location->id]],
        ])->assertRedirect();

        $this->assertSame('45.5000', WarehouseEntryMaterial::firstOrFail()->unit_cost);
        $this->assertSame('45.50', $this->dado->fresh()->unit_cost);
    }
}
