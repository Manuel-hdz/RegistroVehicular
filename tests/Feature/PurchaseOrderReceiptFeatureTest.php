<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderReceiptFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $costCenter;

    private WarehouseLocation $location;

    private Requisition $requisition;

    private PurchaseOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->costCenter = CostCenter::where('code', 'INDIRECTOS-MATRIZ')->firstOrFail();
        $this->location = WarehouseLocation::create(['cost_center_id' => $this->costCenter->id, 'name' => 'Rack A', 'level' => 1, 'active' => true]);

        $this->requisition = Requisition::create([
            'folio' => 'MAC-1226-0001', 'department' => 'mantenimiento', 'cost_center_id' => $this->costCenter->id,
            'requester_name' => 'Taller', 'status' => Requisition::STATUS_PURCHASED,
        ]);
        $filter = $this->requisition->items()->create(['line_number' => 1, 'material_name' => 'Filtro', 'quantity' => 4, 'status' => 'ordered', 'is_ordered' => true]);
        $oil = $this->requisition->items()->create(['line_number' => 2, 'material_name' => 'Aceite', 'quantity' => 2, 'status' => 'ordered', 'is_ordered' => true]);

        $supplier = Supplier::create(['rfc' => 'ABC010203XY1', 'business_name' => 'Refacciones del Norte', 'active' => true]);
        $this->order = PurchaseOrder::create([
            'folio' => 'PED-1226-0001', 'supplier_id' => $supplier->id, 'requisition_id' => $this->requisition->id,
            'ordered_on' => '2026-12-08', 'status' => PurchaseOrder::STATUS_AUTHORIZED,
        ]);
        $this->order->items()->createMany([
            ['line_number' => 1, 'requisition_item_id' => $filter->id, 'description' => 'Filtro hidráulico', 'unit' => 'PZA', 'quantity' => 4, 'unit_price' => 100, 'amount' => 400],
            ['line_number' => 2, 'requisition_item_id' => $oil->id, 'description' => 'Aceite 15W40', 'unit' => 'LT', 'quantity' => 2, 'unit_price' => 50, 'amount' => 100],
        ]);
    }

    private function warehouseUser(array $actions = ['ver', 'entradas']): User
    {
        $user = User::create([
            'name' => 'Almacenista', 'username' => 'almacenista', 'password' => 'secret',
            'role' => 'user', 'department' => 'almacen', 'active' => true,
            'module_actions' => ['almacen' => $actions],
        ]);
        $user->costCenters()->sync([$this->costCenter->id]);

        return $user;
    }

    private function receive(User $user, array $quantities, array $extra = [])
    {
        $items = $this->order->items()->get();
        $materials = [];
        foreach ($items as $index => $item) {
            $materials[$index] = [
                'purchase_order_item_id' => $item->id,
                'quantity' => $quantities[$index] ?? 0,
                'name' => $item->description,
                'warehouse_location_id' => $this->location->id,
            ];
        }

        return $this->actingAs($user)->post(route('warehouse.receipts.store', $this->order), array_merge([
            'cost_center_id' => $this->costCenter->id,
            'entry_date' => '2026-12-09 10:00',
            'invoice_number' => 'F-123',
            'materials' => $materials,
        ], $extra));
    }

    public function test_partial_then_complete_receipt_updates_order_and_requisition(): void
    {
        $user = $this->warehouseUser();

        $this->actingAs($user)->get(route('warehouse.receipts.index'))->assertOk()->assertSee('PED-1226-0001');
        $this->actingAs($user)->get(route('warehouse.receipts.create', $this->order))->assertOk()->assertSee('Filtro hidráulico')->assertSee('Rack A');

        // Llegan 3 de 4 filtros y todo el aceite.
        $this->receive($user, [3, 2])->assertRedirect(route('warehouse.receipts.index'));

        $entry = WarehouseEntry::with('materials')->firstOrFail();
        $this->assertSame($this->order->id, $entry->purchase_order_id);
        $this->assertSame('Compra', $entry->entry_type);
        $this->assertSame('F-123', $entry->invoice_number);
        $this->assertCount(2, $entry->materials);
        $this->assertNotNull($entry->materials[0]->purchase_order_item_id);
        $this->assertSame(1, Part::where('name', 'Filtro hidráulico')->count());

        [$filterLine, $oilLine] = $this->order->items()->get();
        $this->assertSame('3.00', $filterLine->received_quantity);
        $this->assertSame('pending', $filterLine->status);
        $this->assertSame('received', $oilLine->status);
        $this->assertSame(PurchaseOrder::STATUS_AUTHORIZED, $this->order->fresh()->status);

        $requisitionItems = $this->requisition->items()->get()->keyBy('material_name');
        $this->assertSame('ordered', $requisitionItems['Filtro']->status);
        $this->assertSame('3.00', $requisitionItems['Filtro']->delivered_quantity);
        $this->assertSame('delivered', $requisitionItems['Aceite']->status);
        $this->assertTrue($requisitionItems['Aceite']->is_in_storage);
        $this->assertSame(Requisition::STATUS_PURCHASED, $this->requisition->fresh()->status);

        // No se puede recibir más de lo que falta.
        $this->receive($user, [2, 0])->assertSessionHasErrors('materials.0.quantity');

        // Llega el filtro faltante: el pedido y la requisición se cierran.
        $this->receive($user, [1])->assertRedirect();
        $this->assertSame(PurchaseOrder::STATUS_RECEIVED, $this->order->fresh()->status);
        $this->assertSame(Requisition::STATUS_DELIVERED, $this->requisition->fresh()->status);
        $this->assertSame(1, Part::where('name', 'Filtro hidráulico')->count());

        // El inventario del almacén ya muestra lo recibido.
        $this->actingAs($user)->get(route('warehouse.inventory', ['cost_center_id' => $this->costCenter->id]))
            ->assertOk()->assertSee('Filtro hidráulico');

        // Ya no aparece por recibir.
        $this->actingAs($user)->get(route('warehouse.receipts.create', $this->order))->assertRedirect(route('warehouse.receipts.index'));
    }

    public function test_requires_quantity_and_active_location_and_permission(): void
    {
        $viewer = $this->warehouseUser(['ver']);
        $this->actingAs($viewer)->get(route('warehouse.receipts.index'))->assertOk();
        $this->receive($viewer, [1, 1])->assertForbidden();

        $user = User::create([
            'name' => 'Admin almacén', 'username' => 'admin-alm', 'password' => 'secret',
            'role' => 'admin', 'department' => 'almacen', 'active' => true,
        ]);
        $user->costCenters()->sync([$this->costCenter->id]);

        $this->receive($user, [0, 0])->assertSessionHasErrors('materials');

        $this->location->update(['active' => false]);
        $this->receive($user, [1, 0])->assertSessionHasErrors('materials.0.warehouse_location_id');
        $this->assertSame(0, WarehouseEntry::count());
    }

    public function test_cannot_receive_order_awaiting_authorization(): void
    {
        $user = $this->warehouseUser();
        $this->order->update(['status' => PurchaseOrder::STATUS_AWAITING_AUTHORIZATION]);

        $this->actingAs($user)->get(route('warehouse.receipts.index'))->assertDontSee('PED-1226-0001');
        $this->receive($user, [1, 1])->assertStatus(422);
        $this->assertSame(0, WarehouseEntry::count());
    }

    public function test_entry_prints_material_receipt_with_supplier_order_and_signatures(): void
    {
        $user = $this->warehouseUser();
        $this->receive($user, [4, 0])->assertSessionHas('printEntryId');
        $entry = WarehouseEntry::firstOrFail();

        $this->actingAs($user)->get(route('warehouse.receipts.index'))->assertSee('Imprimir entrada');
        $this->actingAs($user)->get(route('warehouse.entries.print', $entry))->assertOk()
            ->assertSee('Entrada de material a almacén')->assertSee($entry->entry_key)->assertSee('Refacciones del Norte')
            ->assertSee('PED-1226-0001')->assertSee('MAC-1226-0001')->assertSee('F-123')->assertSee('Filtro hidráulico')
            ->assertSee('$400.00 MXN')->assertSee('Recibido por almacén');
        $this->actingAs($user)->get(route('warehouse.entry-report', ['cost_center_id' => $this->costCenter->id, 'desde' => '2026-12-01', 'hasta' => '2026-12-31']))
            ->assertSee(route('warehouse.entries.print', $entry), false);

        // Otro almacén no lo ve.
        $other = CostCenter::create(['code' => 'OTRO', 'name' => 'Otro almacén', 'active' => true]);
        $outsider = User::create(['name' => 'Ajeno', 'username' => 'ajeno', 'password' => 'secret', 'role' => 'user', 'department' => 'almacen', 'active' => true,
            'module_actions' => ['almacen' => ['ver']]]);
        $outsider->costCenters()->sync([$other->id]);
        $this->actingAs($outsider)->get(route('warehouse.entries.print', $entry))->assertForbidden();
    }
}
