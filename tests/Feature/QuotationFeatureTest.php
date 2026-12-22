<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Requisition;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_compares_quotations_and_builds_the_order_from_the_chosen_one(): void
    {
        Storage::fake('local');
        $buyer = User::create(['name' => 'Compras', 'username' => 'comprador', 'password' => 'secret', 'role' => 'admin', 'department' => 'compras', 'active' => true]);
        [$north, $south] = [Supplier::create(['rfc' => 'ABC010203XY1', 'business_name' => 'Norte', 'active' => true]), Supplier::create(['rfc' => 'ABC010203XY2', 'business_name' => 'Sur', 'active' => true])];
        $requisition = Requisition::create(['folio' => 'MAC-1', 'department' => 'mantenimiento', 'requester_name' => 'Taller', 'status' => Requisition::STATUS_PENDING,
            'cost_center_id' => CostCenter::firstOrCreate(['code' => 'CC-Q'], ['name' => 'Taller', 'active' => true])->id]);
        [$filter, $oil] = $requisition->items()->createMany([['line_number' => 1, 'material_name' => 'Filtro', 'quantity' => 2, 'unit' => 'PZA', 'status' => 'pending'],
            ['line_number' => 2, 'material_name' => 'Aceite', 'quantity' => 4, 'unit' => 'LT', 'status' => 'pending']])->all();
        $url = route('quotations.store', $requisition);
        $base = ['supplier_id' => $north->id, 'quoted_on' => now()->toDateString(), 'currency' => 'MXN'];

        $this->actingAs($buyer)->post($url, $base + ['prices' => [$filter->id => '', 999 => 5]])->assertSessionHasErrors('prices');
        $this->actingAs($buyer)->post($url, $base + ['prices' => [$filter->id => 100, $oil->id => 60], 'file' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertSame(Requisition::STATUS_REVIEWING, $requisition->fresh()->status);
        $this->actingAs($buyer)->post($url, ['supplier_id' => $south->id, 'currency' => 'USD', 'prices' => [$filter->id => 6]] + $base)->assertSessionHasErrors('exchange_rate');
        $this->actingAs($buyer)->post($url, ['supplier_id' => $south->id, 'currency' => 'USD', 'exchange_rate' => 20, 'delivery_days' => 3, 'prices' => [$filter->id => 6, $oil->id => 2]] + $base)->assertSessionHasNoErrors();

        // Sur: filtro 120 y aceite 40 en pesos. Gana el aceite y el total (400 contra 440).
        $quote = Quotation::firstWhere('supplier_id', $south->id);
        $view = $this->actingAs($buyer)->get(route('quotations.index', $requisition))->assertOk()->assertSee('$120.00')->assertSee('$400.00');
        $this->assertEquals([$filter->id => 100, $oil->id => 40], $view->viewData('best')->all());
        $this->assertEquals(400, $view->viewData('bestTotal'));
        $this->actingAs($buyer)->get(route('quotations.index', [$requisition, 'editar' => $quote->id]))->assertOk()->assertSee('Editar cotización');

        // Volver a capturar al mismo proveedor reemplaza la suya y conserva el archivo.
        $this->actingAs($buyer)->post($url, $base + ['prices' => [$filter->id => 90, $oil->id => 60]])->assertSessionHasNoErrors();
        $this->assertSame([2, 90.0], [Quotation::count(), Quotation::firstWhere('supplier_id', $north->id)->priceInPesos($filter->id)]);
        $this->actingAs($buyer)->get(route('quotations.file', Quotation::firstWhere('supplier_id', $north->id)))->assertOk();

        // Pedido solo con el material elegido, ya con proveedor, moneda y precio.
        $create = $this->actingAs($buyer)->get(route('purchase-orders.create', ['requisicion' => $requisition->id, 'cotizacion' => $quote->id, 'materiales' => $oil->id]))->assertOk()->assertSee('3 días');
        $this->assertEquals([$oil->id => 2], $create->viewData('quotedPrices')->all());
        $order = ['requisition_id' => $requisition->id, 'supplier_id' => $south->id, 'quotation_id' => $quote->id, 'ordered_on' => now()->toDateString(), 'currency' => 'USD', 'tax_percent' => 16,
            'items' => [['include' => '1', 'requisition_item_id' => $oil->id, 'description' => 'Aceite', 'quantity' => 4, 'unit_price' => 2]]];
        $this->actingAs($buyer)->post(route('purchase-orders.store'), ['supplier_id' => $north->id] + $order)->assertSessionHasErrors('quotation_id');
        $this->actingAs($buyer)->post(route('purchase-orders.store'), $order)->assertSessionHasNoErrors();
        $this->assertSame($quote->id, PurchaseOrder::sole()->quotation_id);
        $this->actingAs($buyer)->get(route('purchase-orders.show', PurchaseOrder::sole()))->assertSee('Ver cuadro comparativo');
        $this->actingAs($buyer)->delete(route('quotations.destroy', $quote))->assertStatus(409);

        // Las vencidas no compiten; quien solo consulta no captura.
        $this->travel(2)->days();
        Quotation::query()->update(['valid_until' => now()->subDay()->toDateString()]);
        $this->assertNull($this->actingAs($buyer)->get(route('quotations.index', $requisition))->assertSee('Vencida')->viewData('bestTotal'));
        $reader = User::create(['name' => 'Lector', 'username' => 'lector', 'password' => 'secret', 'role' => 'user', 'department' => 'compras', 'active' => true, 'module_actions' => ['compras' => ['ver']]]);
        $this->actingAs($reader)->get(route('quotations.index', $requisition))->assertOk()->assertDontSee('id="cotizacion"', false);
        $this->actingAs($reader)->post($url, $base + ['prices' => [$filter->id => 1]])->assertForbidden();
        $this->actingAs($buyer)->get(route('requisitions.pending'))->assertOk()->assertSee('Cotizaciones (2)');
    }
}
