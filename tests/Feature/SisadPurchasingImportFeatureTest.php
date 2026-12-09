<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisadPurchasingImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Requisition $requisition;

    protected function setUp(): void
    {
        parent::setUp();

        $costCenter = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos', 'active' => true]);
        $this->requisition = Requisition::create([
            'folio' => 'MAC1226112', 'legacy_folio' => 'MAC1226112', 'legacy_source' => 'sisad', 'legacy_database' => 'bd_mantenimiento',
            'department' => 'mantenimiento', 'cost_center_id' => $costCenter->id, 'requester_name' => 'Mina', 'status' => 'purchased',
        ]);
        $this->requisition->items()->createMany([
            ['line_number' => 1, 'material_name' => 'Filtro', 'quantity' => 2, 'status' => 'ordered'],
            ['line_number' => 2, 'material_name' => 'Banda', 'quantity' => 1, 'status' => 'delivered'],
        ]);
    }

    private function file(string $estado = 'NO PAGADO', int $lineState = 1): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sisad').'.json';
        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'compras',
            'suppliers' => [
                ['rfc' => 'ABC010203XY1', 'razon_social' => 'Refacciones del Norte', 'relevancia' => 'CRITICO', 'contacto' => 'Ana', 'ultimo_pedido' => now()->toDateString()],
                ['rfc' => 'OLD9901019Z9', 'razon_social' => 'Proveedor viejo', 'ultimo_pedido' => '2019-01-01'],
            ],
            'orders' => [
                [
                    'folio' => 'PED12260102', 'rfc' => 'ABC010203XY1', 'requisicion' => 'MAC1226112', 'fecha' => '2026-12-08',
                    'subtotal' => 300, 'iva' => 48, 'pctje_descto' => 0, 'total' => 348, 'tipo_moneda' => 'PESOS',
                    'solicitor' => 'Compras Aux', 'revisor' => 'Jefe', 'autorizador' => 'Gerente', 'via_pedido' => 'ELECTRONICA',
                    'estado' => $estado, 'depto_solicitor' => 'CHARCAS', 'fecha_entrega' => '0000-00-00',
                    'partidas' => [
                        ['partida' => 1, 'unidad' => 'PZA', 'cantidad' => 2, 'descripcion' => 'Filtro', 'precio_unitario' => 100, 'importe' => 200,
                            'estado' => $lineState, 'equipo' => 'CF-05', 'partida_requisicion' => 1, 'id_control_costos' => '10', 'id_cuentas' => '20', 'id_subcuentas' => '30'],
                        ['partida' => 2, 'unidad' => 'PZA', 'cantidad' => 1, 'descripcion' => 'Banda', 'precio_unitario' => 100, 'importe' => 100,
                            'estado' => 2, 'equipo' => 'N/A', 'partida_requisicion' => 2],
                    ],
                ],
                // RFC que no está en el catálogo y requisición que no existe.
                ['folio' => 'PED11260001', 'rfc' => 'ZZZ', 'requisicion' => 'ALM0000001', 'fecha' => '2026-11-01',
                    'subtotal' => 10, 'iva' => 1.6, 'total' => 11.6, 'estado' => 'CANCELADO', 'partidas' => []],
            ],
        ]));

        return $path;
    }

    public function test_simulation_saves_nothing_and_reports(): void
    {
        $this->artisan('sisad:importar-compras', ['archivo' => $this->file()])
            ->expectsOutputToContain('Simulación')
            ->expectsOutputToContain('ZZZ (1)')
            ->expectsOutputToContain('1 pedidos citan una requisición')
            ->assertSuccessful();

        $this->assertSame(0, Supplier::count());
        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_apply_loads_suppliers_and_orders_linked_to_requisitions(): void
    {
        $this->artisan('sisad:importar-compras', ['archivo' => $this->file(), '--aplicar' => true])->assertSuccessful();

        $this->assertTrue(Supplier::where('rfc', 'ABC010203XY1')->value('active'));
        $this->assertTrue(Supplier::where('rfc', 'ABC010203XY1')->value('is_critical'));
        $this->assertFalse(Supplier::where('rfc', 'OLD9901019Z9')->value('active'));
        $this->assertFalse(Supplier::where('rfc', 'ZZZ')->value('active'));

        $order = PurchaseOrder::where('legacy_folio', 'PED12260102')->with('items')->firstOrFail();
        $this->assertSame('PED12260102', $order->folio);
        $this->assertSame(PurchaseOrder::STATUS_AUTHORIZED, $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame($this->requisition->id, $order->requisition_id);
        $this->assertSame('mantenimiento', $order->department);
        $this->assertSame('CHARCAS', $order->requesting_area);
        $this->assertSame('0.1600', $order->tax_rate);
        $this->assertSame('348.00', $order->total);
        $this->assertSame('electronica', $order->order_channel);
        $this->assertNull($order->expected_delivery_on);
        $this->assertSame('Gerente', $order->authorized_by_name);

        [$filter, $band] = $order->items;
        $this->assertSame($this->requisition->items()->where('line_number', 1)->value('id'), $filter->requisition_item_id);
        $this->assertSame('pending', $filter->status);
        $this->assertSame('10-20-30', $filter->cost_account);
        $this->assertSame('CF-05', $filter->equipment);
        $this->assertSame('received', $band->status);
        $this->assertNull($band->equipment);

        $cancelled = PurchaseOrder::where('legacy_folio', 'PED11260001')->firstOrFail();
        $this->assertSame(PurchaseOrder::STATUS_CANCELLED, $cancelled->status);
        $this->assertNull($cancelled->requisition_id);

        // La importación no toca la requisición: su estado viene de SISAD.
        $this->assertSame('purchased', $this->requisition->fresh()->status);
    }

    public function test_reimport_updates_without_duplicates_and_keeps_local_suppliers(): void
    {
        Supplier::create(['rfc' => 'ABC010203XY1', 'business_name' => 'Nombre capturado aquí', 'active' => true]);

        $this->artisan('sisad:importar-compras', ['archivo' => $this->file(), '--aplicar' => true]);
        $this->artisan('sisad:importar-compras', ['archivo' => $this->file('PAGADO', 2), '--aplicar' => true])->assertSuccessful();

        $this->assertSame(2, PurchaseOrder::count());
        $this->assertSame(3, Supplier::count());
        $this->assertSame('Nombre capturado aquí', Supplier::where('rfc', 'ABC010203XY1')->value('business_name'));

        $order = PurchaseOrder::where('legacy_folio', 'PED12260102')->firstOrFail();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(PurchaseOrder::STATUS_RECEIVED, $order->status);
        $this->assertCount(2, $order->items);
    }

    public function test_reimport_keeps_payments_and_receipts_captured_here(): void
    {
        $this->artisan('sisad:importar-compras', ['archivo' => $this->file(), '--aplicar' => true]);
        $order = PurchaseOrder::where('legacy_folio', 'PED12260102')->firstOrFail();

        // Aquí se pagó una parte y se recibió en almacén.
        $order->update(['payment_status' => 'partial', 'paid_amount' => 100]);
        \App\Models\WarehouseEntry::create([
            'cost_center_id' => \App\Models\CostCenter::where('code', 'INDIRECTOS-MATRIZ')->value('id'),
            'purchase_order_id' => $order->id, 'entry_type' => 'Compra', 'entry_date' => now(),
        ]);
        $order->items()->where('line_number', 1)->update(['status' => 'received', 'received_quantity' => 2]);
        $order->update(['status' => PurchaseOrder::STATUS_RECEIVED]);

        // SISAD sigue diciendo "NO PAGADO" y la partida 1 por recibir.
        $this->artisan('sisad:importar-compras', ['archivo' => $this->file(), '--aplicar' => true])->assertSuccessful();

        $order->refresh();
        $this->assertSame('partial', $order->payment_status);
        $this->assertSame('100.00', $order->paid_amount);
        $this->assertSame(PurchaseOrder::STATUS_RECEIVED, $order->status);
        $this->assertSame('received', $order->items()->where('line_number', 1)->value('status'));
        $this->assertSame('2.00', $order->items()->where('line_number', 1)->value('received_quantity'));
    }
}
