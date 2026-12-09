<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\InventoryCount;
use App\Models\Part;
use App\Models\Requisition;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use App\Models\WarehouseStockLevel;
use App\Services\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WarehouseStockControlFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $matriz;

    private Part $dado;

    private Part $guante;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matriz = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos Matriz', 'active' => true]);
        $this->dado = Part::create(['name' => 'Dado 9/16', 'clave' => 'DADO916', 'unit' => 'PZA', 'unit_cost' => 40, 'active' => true]);
        $this->guante = Part::create(['name' => 'Guante de carnaza', 'clave' => 'GUANTE', 'unit' => 'PAR', 'unit_cost' => 55, 'active' => true]);

        $entry = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => now()->subDays(3)]);
        $entry->materials()->create(['part_id' => $this->dado->id, 'quantity' => 2]);
        $entry->materials()->create(['part_id' => $this->guante->id, 'quantity' => 20]);
    }

    private function user(string $username, string $role = 'user', array $actions = ['ver', 'entradas', 'salidas', 'inventario']): User
    {
        $user = User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role,
            'department' => 'almacen', 'active' => true, 'module_actions' => ['almacen' => $actions],
        ]);
        $user->costCenters()->sync([$this->matriz->id]);

        return $user;
    }

    private function stock(Part $part): float
    {
        return (float) (WarehouseStock::forCostCenter($this->matriz->id)[$part->id] ?? 0);
    }

    public function test_alerts_and_replenishment_requisition(): void
    {
        $aux = $this->user('auxiliar');
        $viewer = $this->user('consulta', 'user', ['ver']);

        $this->actingAs($aux)->patch(route('warehouse.stock-levels.update', $this->dado), [
            'cost_center_id' => $this->matriz->id, 'min_quantity' => 5, 'max_quantity' => 3,
        ])->assertSessionHasErrors('max_quantity');
        $this->actingAs($aux)->patch(route('warehouse.stock-levels.update', $this->dado), [
            'cost_center_id' => $this->matriz->id, 'min_quantity' => 5, 'max_quantity' => 12,
        ])->assertRedirect();
        WarehouseStockLevel::create(['cost_center_id' => $this->matriz->id, 'part_id' => $this->guante->id, 'min_quantity' => 4, 'max_quantity' => 30]);

        // Solo el dado (2 ≤ 5) está en alerta; se sugiere completar hasta el máximo (12 − 2 = 10).
        $this->actingAs($viewer)->get(route('warehouse.stock-alerts', ['cost_center_id' => $this->matriz->id]))
            ->assertOk()->assertSee('1 alerta')->assertSee('Dado 9/16')->assertDontSee('Guante de carnaza')->assertDontSee('Generar requisición');
        $this->actingAs($aux)->get(route('warehouse.stock-alerts', ['cost_center_id' => $this->matriz->id]))
            ->assertOk()->assertSee('value="10"', false);
        $this->actingAs($viewer)->post(route('warehouse.stock-alerts.requisition'), [])->assertForbidden();

        $this->actingAs($aux)->post(route('warehouse.stock-alerts.requisition'), [
            'cost_center_id' => $this->matriz->id, 'priority' => 'media',
            'items' => [$this->dado->id => ['selected' => 1, 'quantity' => 10], $this->guante->id => ['quantity' => 5]],
        ])->assertRedirect();

        $requisition = Requisition::with('items')->firstOrFail();
        $this->assertSame('almacen', $requisition->department);
        $this->assertSame(Requisition::STATUS_AWAITING_AUTHORIZATION, $requisition->status);
        $this->assertCount(1, $requisition->items);
        $this->assertSame($this->dado->id, $requisition->items->first()->part_id);
        $this->assertSame('DADO916 · Dado 9/16', $requisition->items->first()->material_name);

        // Un material sin existencia ni movimiento en el último año no alerta, salvo que se pida verlo.
        $viejo = Part::create(['name' => 'Refacción descontinuada', 'clave' => 'VIEJO', 'active' => true]);
        WarehouseStockLevel::create(['cost_center_id' => $this->matriz->id, 'part_id' => $viejo->id, 'min_quantity' => 1, 'max_quantity' => 2]);
        $this->actingAs($aux)->get(route('warehouse.stock-alerts', ['cost_center_id' => $this->matriz->id]))->assertDontSee('Refacción descontinuada');
        $this->actingAs($aux)->get(route('warehouse.stock-alerts', ['cost_center_id' => $this->matriz->id, 'sin_movimiento' => 1]))->assertSee('Refacción descontinuada');

                // La alerta muestra que ya está requisitado.
        $this->actingAs($aux)->get(route('warehouse.stock-alerts', ['cost_center_id' => $this->matriz->id]))->assertSee($requisition->folio);
    }

    public function test_physical_count_with_csv_and_adjustments(): void
    {
        $aux = $this->user('auxiliar');
        $admin = $this->user('admin-almacen', 'admin');

        $this->actingAs($aux)->post(route('warehouse.counts.store'), ['cost_center_id' => $this->matriz->id, 'description' => 'Cierre'])->assertRedirect();
        $count = InventoryCount::firstOrFail();
        $this->assertSame('INV-'.now()->format('my').'-001', $count->folio);
        $this->assertSame(2, $count->lines()->count());
        $this->actingAs($aux)->post(route('warehouse.counts.store'), ['cost_center_id' => $this->matriz->id])->assertSessionHasErrors('count');

        $dadoLine = $count->lines()->where('part_id', $this->dado->id)->firstOrFail();
        $guanteLine = $count->lines()->where('part_id', $this->guante->id)->firstOrFail();
        $this->actingAs($aux)->patch(route('warehouse.counts.lines', $count), [
            'lines' => [$dadoLine->id => ['counted_quantity' => 3, 'comments' => 'Apareció uno']],
        ])->assertRedirect();

        // CSV: se descarga y se carga con la columna "Contado" (separado por punto y coma, como Excel en español).
        $this->actingAs($aux)->get(route('warehouse.counts.export', $count))->assertOk()->assertDownload('conteo-'.$count->folio.'.csv');
        $csv = "ID;Clave;Material;Unidad;Existencia sistema;Contado;Comentarios\n{$guanteLine->id};GUANTE;Guante;PAR;20;17,5;Rotos\n999;X;Y;Z;1;1;\n";
        $this->actingAs($aux)->post(route('warehouse.counts.import', $count), [
            'file' => UploadedFile::fake()->createWithContent('conteo.csv', $csv),
        ])->assertSessionHas('status', fn ($status) => str_contains($status, '1 partidas cargadas') && str_contains($status, '1 renglones'));
        $this->assertSame('17.50', $guanteLine->fresh()->counted_quantity);

        // Durante el conteo salió un guante: la diferencia se calcula contra la existencia actual.
        WarehouseMaterialExit::create(['cost_center_id' => $this->matriz->id, 'part_id' => $this->guante->id, 'quantity' => 1,
            'exit_date' => now(), 'source' => 'x', 'destination' => 'CONT008', 'responsible' => 'Ana', 'status' => 'entregado']);

        $this->actingAs($aux)->patch(route('warehouse.counts.apply', $count))->assertForbidden();
        $this->actingAs($admin)->get(route('warehouse.counts.show', $count))->assertOk()->assertSee('Aplicar ajustes')->assertSee('Apareció uno');
        $this->actingAs($admin)->patch(route('warehouse.counts.apply', $count))->assertRedirect();

        $count->refresh();
        $this->assertSame(InventoryCount::STATUS_APPLIED, $count->status);
        $this->assertSame(3.0, $this->stock($this->dado));
        $this->assertSame(17.5, $this->stock($this->guante));
        $this->assertSame('1.00', $dadoLine->fresh()->adjustment_quantity);
        $this->assertSame('-1.50', $guanteLine->fresh()->adjustment_quantity);
        $adjustmentExit = WarehouseMaterialExit::where('inventory_count_id', $count->id)->firstOrFail();
        $this->assertSame(InventoryCount::ADJUSTMENT, $adjustmentExit->destination);
        $this->assertNotNull($adjustmentExit->total_cost);
        $this->assertSame(InventoryCount::ADJUSTMENT, WarehouseEntry::where('inventory_count_id', $count->id)->value('entry_type'));

        // Ya aplicado no se puede volver a aplicar ni capturar.
        $this->actingAs($admin)->patch(route('warehouse.counts.apply', $count))->assertSessionHasErrors('count');
        $this->actingAs($aux)->patch(route('warehouse.counts.lines', $count), ['lines' => [$dadoLine->id => ['counted_quantity' => 9]]])->assertSessionHasErrors('count');
    }

    public function test_cancelled_count_changes_nothing(): void
    {
        $aux = $this->user('auxiliar');
        $this->actingAs($aux)->post(route('warehouse.counts.store'), ['cost_center_id' => $this->matriz->id])->assertRedirect();
        $count = InventoryCount::firstOrFail();

        $this->actingAs($aux)->patch(route('warehouse.counts.cancel', $count))->assertRedirect();
        $this->assertSame(InventoryCount::STATUS_CANCELLED, $count->fresh()->status);
        $this->assertSame(2.0, $this->stock($this->dado));
        $this->actingAs($aux)->post(route('warehouse.counts.store'), ['cost_center_id' => $this->matriz->id])->assertRedirect();
    }
}
