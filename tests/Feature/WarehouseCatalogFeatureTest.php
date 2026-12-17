<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use App\Services\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WarehouseCatalogFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $matriz;

    private Part $balero;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matriz = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos Matriz', 'active' => true]);
        $this->balero = Part::create(['name' => 'Balero 6205', 'clave' => 'BAL6205', 'unit' => 'PZA', 'unit_cost' => 80, 'active' => true]);
    }

    private function user(string $username, array $actions): User
    {
        $user = User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'almacen', 'active' => true, 'module_actions' => ['almacen' => $actions],
        ]);
        $user->costCenters()->sync([$this->matriz->id]);

        return $user;
    }

    public function test_material_card_edit_photo_and_equivalences(): void
    {
        Storage::fake('public');
        $editor = $this->user('editor', ['ver', 'materiales']);
        $viewer = $this->user('consulta', ['ver']);

        $this->actingAs($viewer)->get(route('warehouse.material-card', $this->balero))->assertOk()
            ->assertSee('Balero 6205')->assertDontSee('Guardar cambios');
        $this->actingAs($viewer)->put(route('warehouse.material-card.update', $this->balero), ['name' => 'X'])->assertForbidden();

        $this->actingAs($editor)->put(route('warehouse.material-card.update', $this->balero), [
            'name' => 'Balero 6205', 'characteristics' => "Sellado\n25 mm", 'clave' => 'BAL6205', 'unit' => 'PZA',
            'category' => 'Refacciones y Ptes Mecanica', 'line' => 'Rodamientos', 'barcode' => '7501234567890',
            'application' => 'Bomba de concreto', 'currency' => 'MXN', 'unit_cost' => 95.5, 'active' => 1,
            'brand' => 'SKF', 'part_number' => '6205-2RS', 'compatible_models' => 'Putzmeister SPM 4210',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->balero->refresh();
        $this->assertSame('6205-2RS', $this->balero->part_number);
        $this->actingAs($viewer)->get(route('warehouse.material-card', $this->balero))->assertSee('Putzmeister SPM 4210');
        $this->assertSame(['Sellado', '25 mm'], $this->balero->characteristics);
        $this->assertSame('Rodamientos', $this->balero->line);
        $this->assertSame('7501234567890', $this->balero->barcode);

        // El código de barras no se repite entre materiales.
        $otro = Part::create(['name' => 'Retén', 'clave' => 'RET', 'active' => true]);
        $this->actingAs($editor)->put(route('warehouse.material-card.update', $otro), [
            'name' => 'Retén', 'barcode' => '7501234567890', 'currency' => 'MXN', 'unit_cost' => 1,
        ])->assertSessionHasErrors('barcode');

        $this->actingAs($editor)->post(route('warehouse.material-card.photo', $this->balero), [
            'photo' => UploadedFile::fake()->image('balero.jpg'),
        ])->assertRedirect();
        Storage::disk('public')->assertExists($this->balero->refresh()->photo_path);

        $this->actingAs($editor)->post(route('warehouse.material-card.equivalences.store', $this->balero), ['code' => 'skf-6205-2rs', 'supplier' => 'SKF'])->assertRedirect();
        $this->actingAs($editor)->post(route('warehouse.material-card.equivalences.store', $this->balero), ['code' => 'SKF-6205-2RS'])->assertSessionHasErrors('code');
        $equivalence = $this->balero->equivalences()->firstOrFail();
        $this->assertSame('SKF-6205-2RS', $equivalence->code);

        // El lector de código de barras reconoce la equivalencia.
        $entry = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => now()]);
        $entry->materials()->create(['part_id' => $this->balero->id, 'quantity' => 4]);
        $codes = WarehouseStock::availableMaterials($this->matriz->id)->firstWhere('id', $this->balero->id)['codes'];
        $this->assertContains('SKF-6205-2RS', $codes);

        $this->actingAs($editor)->delete(route('warehouse.material-card.equivalences.destroy', [$this->balero, $equivalence]))->assertRedirect();
        $this->assertSame(0, $this->balero->equivalences()->count());
    }

    public function test_kardex_balance_and_labels(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $old = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => now()->subMonths(2)]);
        $old->materials()->create(['part_id' => $this->balero->id, 'quantity' => 10, 'unit_cost' => 80, 'currency' => 'MXN']);
        $new = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => now()->subDays(5)]);
        $new->materials()->create(['part_id' => $this->balero->id, 'quantity' => 5, 'unit_cost' => 90, 'currency' => 'MXN']);
        WarehouseMaterialExit::create([
            'cost_center_id' => $this->matriz->id, 'part_id' => $this->balero->id, 'quantity' => 12, 'exit_date' => now()->subDays(2),
            'voucher_number' => 'K-1', 'source' => 'Almacén', 'destination' => 'Taller', 'responsible' => 'Juan', 'status' => 'entregado',
        ]);

        $response = $this->actingAs($viewer)->get(route('warehouse.kardex', [
            'part_id' => $this->balero->id, 'cost_center_id' => $this->matriz->id,
            'desde' => now()->subMonth()->format('Y-m-d'), 'hasta' => now()->format('Y-m-d'),
        ]))->assertOk();
        $movements = $response->viewData('movements');
        $this->assertSame(10.0, $response->viewData('opening'));
        $this->assertSame([15.0, 3.0], $movements->pluck('balance')->all());
        // 10 a $80 + 2 a $90 por PEPS.
        $this->assertEqualsWithDelta(980.0, $movements->last()['amount'], 0.01);

        $this->actingAs($viewer)->get(route('warehouse.kardex', ['buscar' => '6205']))->assertOk()->assertSee('BAL6205')->assertSee('Ficha del material');
        // Varias palabras sueltas encuentran el material aunque no vayan juntas en el nombre.
        Part::create(['name' => 'Balero de rodillo 30205', 'clave' => 'BAL30205', 'active' => true]);
        $this->actingAs($viewer)->get(route('warehouse.kardex', ['buscar' => 'balero rodillo']))->assertOk()->assertSee('BAL30205')->assertSee('Ficha del material');
        $this->actingAs($viewer)->get(route('warehouse.kardex', ['buscar' => 'balero']))->assertOk()->assertSee('BAL30205')->assertDontSee('Ficha del material');
        $csv = $this->actingAs($viewer)->get(route('warehouse.kardex', ['part_id' => $this->balero->id, 'exportar' => 1, 'desde' => now()->subMonth()->format('Y-m-d')]))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('K-1', $csv);

        $this->actingAs($viewer)->get(route('warehouse.labels'))->assertOk()->assertSee('Etiquetas con código de barras');
        $this->actingAs($viewer)->get(route('warehouse.labels', ['materials' => [['part_id' => $this->balero->id, 'quantity' => 3]]]))
            ->assertOk()->assertSee('3 etiquetas')->assertSee('data-code="BAL6205"', false);
    }

    public function test_entries_per_period_and_valuation_at_date(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $this->balero->update(['category' => 'Rodamientos']);
        $filtro = Part::create(['name' => 'Filtro de aire', 'clave' => 'FIL1', 'category' => 'Filtros', 'active' => true]);
        $supplier = Supplier::create(['rfc' => 'ABC010203XY1', 'business_name' => 'Rodamientos del Norte', 'active' => true]);
        $order = PurchaseOrder::create(['folio' => 'PED-1226-0009', 'supplier_id' => $supplier->id, 'ordered_on' => now()->subDays(10), 'status' => PurchaseOrder::STATUS_AUTHORIZED]);

        $opening = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => \App\Console\Commands\SisadImportWarehouse::OPENING_TYPE, 'entry_date' => now()->subDays(20)]);
        $opening->materials()->create(['part_id' => $this->balero->id, 'quantity' => 3, 'unit_cost' => 70, 'currency' => 'MXN']);
        $purchase = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => now()->subDays(5),
            'purchase_order_id' => $order->id, 'invoice_number' => 'F-778']);
        $purchase->materials()->create(['part_id' => $this->balero->id, 'quantity' => 4, 'unit_cost' => 100, 'currency' => 'MXN']);
        $purchase->materials()->create(['part_id' => $filtro->id, 'quantity' => 2, 'unit_cost' => 50, 'currency' => 'USD']);

        $params = ['cost_center_id' => $this->matriz->id, 'desde' => now()->subMonth()->format('Y-m-d'), 'hasta' => now()->format('Y-m-d')];
        $response = $this->actingAs($viewer)->get(route('warehouse.entry-report', $params))->assertOk()
            ->assertSee('Rodamientos del Norte')->assertSee('F-778');
        $totals = $response->viewData('totals')->keyBy('currency');
        $this->assertEqualsWithDelta(400.0, (float) $totals['MXN']->amount, 0.01); // sin el saldo inicial
        $this->assertEqualsWithDelta(100.0, (float) $totals['USD']->amount, 0.01);

        $bySupplier = $this->actingAs($viewer)->get(route('warehouse.entry-report', [...$params, 'agrupar' => 'proveedor']))->assertOk()->viewData('rows');
        $this->assertSame('Rodamientos del Norte', $bySupplier->first()->grupo);
        $this->actingAs($viewer)->get(route('warehouse.entry-report', [...$params, 'tipo' => \App\Console\Commands\SisadImportWarehouse::OPENING_TYPE]))
            ->assertOk()->assertDontSee('F-778');
        $csv = $this->actingAs($viewer)->get(route('warehouse.entry-report', [...$params, 'exportar' => 1]))->assertOk()->streamedContent();
        $this->assertStringContainsString('PED-1226-0009', $csv);

        // Inventario a una fecha anterior a la compra y filtrado por categoría.
        $before = $this->actingAs($viewer)->get(route('warehouse.valuation', ['cost_center_id' => $this->matriz->id, 'fecha' => now()->subDays(10)->format('Y-m-d')]))
            ->assertOk()->viewData('rows');
        $this->assertCount(1, $before);
        $this->assertEqualsWithDelta(210.0, (float) $before->first()->total_value, 0.01);
        $filters = $this->actingAs($viewer)->get(route('warehouse.valuation', ['cost_center_id' => $this->matriz->id, 'categoria' => 'Filtros']))->assertOk()->viewData('rows');
        $this->assertSame(['FIL1'], collect($filters->items())->pluck('clave')->all());
    }
}
