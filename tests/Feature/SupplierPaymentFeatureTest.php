<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\PettyCashEntry;
use App\Models\PettyCashFund;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierPaymentFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supplier = Supplier::create(['rfc' => 'ABC010203XY1', 'business_name' => 'Refacciones del Norte', 'active' => true]);
    }

    private function order(string $folio, float $total, array $extra = []): PurchaseOrder
    {
        return PurchaseOrder::create(array_merge([
            'folio' => $folio, 'supplier_id' => $this->supplier->id, 'ordered_on' => '2026-12-01',
            'status' => PurchaseOrder::STATUS_AUTHORIZED, 'currency' => 'MXN', 'total' => $total,
        ], $extra));
    }

    private function user(string $username, string $role, array $actions = []): User
    {
        return User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret',
            'role' => $role, 'department' => 'compras', 'active' => true, 'module_actions' => $actions,
        ]);
    }

    public function test_partial_and_full_payment_across_orders(): void
    {
        $first = $this->order('PED-1226-0001', 1000);
        $second = $this->order('PED-1226-0002', 500);
        $aux = $this->user('aux-pagos', 'user', ['compras' => ['pagos']]);

        $this->actingAs($aux)->get(route('supplier-payments.payables'))->assertOk()->assertSee('Refacciones del Norte')->assertSee('1,500.00');
        $this->actingAs($aux)->get(route('supplier-payments.create', ['proveedor' => $this->supplier->id]))->assertOk()->assertSee('PED-1226-0002');

        $response = $this->actingAs($aux)->post(route('supplier-payments.store'), [
            'supplier_id' => $this->supplier->id, 'paid_on' => '2026-12-09', 'payment_method' => 'transferencia',
            'reference' => 'SPEI-1', 'allocations' => [$first->id => 400, $second->id => 500],
        ]);
        $payment = SupplierPayment::firstOrFail();
        $response->assertRedirect(route('supplier-payments.show', $payment));

        $this->assertSame('PAG-1226-0001', $payment->folio);
        $this->assertSame('900.00', $payment->amount);
        $this->assertSame('partial', $first->fresh()->payment_status);
        $this->assertSame('400.00', $first->fresh()->paid_amount);
        $this->assertSame('paid', $second->fresh()->payment_status);
        $this->assertSame('2026-12-09', $second->fresh()->paid_on->toDateString());

        // No se puede pagar más del saldo.
        $this->actingAs($aux)->post(route('supplier-payments.store'), [
            'supplier_id' => $this->supplier->id, 'paid_on' => '2026-12-10', 'payment_method' => 'cheque',
            'allocations' => [$first->id => 700],
        ])->assertSessionHasErrors("allocations.{$first->id}");

        $this->actingAs($aux)->post(route('supplier-payments.store'), [
            'supplier_id' => $this->supplier->id, 'paid_on' => '2026-12-10', 'payment_method' => 'cheque',
            'allocations' => [$first->id => 600],
        ])->assertRedirect();
        $this->assertSame('paid', $first->fresh()->payment_status);

        // El detalle del pedido muestra los pagos.
        $this->actingAs($aux)->get(route('purchase-orders.show', $first))->assertOk()->assertSee('PAG-1226-0001')->assertSee('PAG-1226-0002');
    }

    public function test_cancel_payment_restores_balance_and_needs_admin(): void
    {
        $order = $this->order('PED-1226-0001', 1000);
        $aux = $this->user('aux-pagos', 'user', ['compras' => ['pagos']]);
        $admin = $this->user('admin-compras', 'admin');

        $this->actingAs($aux)->post(route('supplier-payments.store'), [
            'supplier_id' => $this->supplier->id, 'paid_on' => '2026-12-09', 'payment_method' => 'transferencia',
            'allocations' => [$order->id => 1000],
        ]);
        $payment = SupplierPayment::firstOrFail();
        $this->assertSame('paid', $order->fresh()->payment_status);

        $this->actingAs($aux)->patch(route('supplier-payments.cancel', $payment), ['cancellation_reason' => 'Error'])->assertForbidden();
        $this->actingAs($admin)->patch(route('supplier-payments.cancel', $payment), ['cancellation_reason' => 'Duplicado'])->assertRedirect();

        $this->assertSame(SupplierPayment::STATUS_CANCELLED, $payment->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('0.00', $order->fresh()->paid_amount);
        $this->assertNull($order->fresh()->paid_on);
    }

    public function test_payables_excludes_sisad_by_default_and_cannot_mix_currencies(): void
    {
        $this->order('PED12260001', 300, ['legacy_source' => 'sisad', 'legacy_folio' => 'PED12260001']);
        $peso = $this->order('PED-1226-0001', 100);
        $dollar = $this->order('PED-1226-0002', 100, ['currency' => 'USD']);
        $this->order('PED-1226-0003', 100, ['status' => PurchaseOrder::STATUS_AWAITING_AUTHORIZATION]);
        $viewer = $this->user('viewer', 'user');
        $admin = $this->user('admin-compras', 'admin');

        $this->actingAs($viewer)->get(route('supplier-payments.payables'))
            ->assertOk()->assertDontSee('PED12260001')->assertSee('PED-1226-0001')->assertDontSee('PED-1226-0003');
        $this->actingAs($viewer)->get(route('supplier-payments.payables', ['sisad' => 1]))->assertSee('PED12260001');
        $this->actingAs($viewer)->post(route('supplier-payments.store'), [])->assertForbidden();

        $this->actingAs($admin)->post(route('supplier-payments.store'), [
            'supplier_id' => $this->supplier->id, 'paid_on' => '2026-12-09', 'payment_method' => 'transferencia',
            'allocations' => [$peso->id => 100, $dollar->id => 100],
        ])->assertSessionHasErrors('allocations');
        $this->assertSame(0, SupplierPayment::count());
    }

    public function test_mark_legacy_orders_paid_command(): void
    {
        $old = $this->order('PED10260001', 300, ['legacy_source' => 'sisad', 'ordered_on' => '2026-10-01']);
        $recent = $this->order('PED12260001', 200, ['legacy_source' => 'sisad', 'ordered_on' => '2026-12-01']);
        $local = $this->order('PED-1026-0001', 100, ['ordered_on' => '2026-10-01']);

        $this->artisan('compras:marcar-pagados-sisad', ['--hasta' => '2026-10-31'])->expectsOutputToContain('Simulación')->assertSuccessful();
        $this->assertSame('unpaid', $old->fresh()->payment_status);

        $this->artisan('compras:marcar-pagados-sisad', ['--hasta' => '2026-10-31', '--aplicar' => true])->assertSuccessful();
        $this->assertSame('paid', $old->fresh()->payment_status);
        $this->assertSame('300.00', $old->fresh()->paid_amount);
        $this->assertSame('unpaid', $recent->fresh()->payment_status);
        $this->assertSame('unpaid', $local->fresh()->payment_status);
    }

    public function test_petty_cash_fund_flow(): void
    {
        $aux = $this->user('aux-caja', 'user', ['compras' => ['caja_chica']]);
        $viewer = $this->user('viewer', 'user');

        $fund = PettyCashFund::create(['code' => PettyCashFund::nextCode(), 'budget' => 1000, 'name' => 'Diciembre', 'opened_on' => '2026-12-01', 'status' => 'open']);

        $this->actingAs($aux)->post(route('petty-cash.movements.store', $fund), [
            'given_on' => '2026-12-02', 'responsible' => 'Juan', 'description' => 'Viáticos', 'amount_given' => 600,
        ])->assertRedirect();
        $this->actingAs($aux)->post(route('petty-cash.movements.store', $fund), [
            'given_on' => '2026-12-02', 'responsible' => 'Ana', 'description' => 'Papelería', 'amount_given' => 500,
        ])->assertSessionHasErrors('amount_given');
        $this->assertSame(400.0, $fund->available());

        $movement = $fund->movements()->firstOrFail();
        $this->actingAs($aux)->patch(route('petty-cash.close', $fund))->assertSessionHasErrors('fund');

        $this->actingAs($aux)->patch(route('petty-cash.movements.settle', $movement), [
            'amount_spent' => 450, 'invoice_reference' => 'F-99', 'settled_on' => '2026-12-03',
        ])->assertRedirect();
        $movement->refresh();
        $this->assertSame('settled', $movement->status);
        $this->assertSame('150.00', $movement->amount_returned);
        $this->assertSame(550.0, $fund->available());

        $this->actingAs($viewer)->get(route('petty-cash.show', $fund))->assertOk()->assertSee('Viáticos')->assertDontSee('Registrar entrega');
        $this->actingAs($viewer)->post(route('petty-cash.movements.store', $fund), [])->assertForbidden();

        $this->actingAs($aux)->patch(route('petty-cash.close', $fund))->assertRedirect();
        $this->assertSame('closed', $fund->fresh()->status);
    }

    public function test_petty_cash_box_incomes_and_expenses(): void
    {
        $aux = $this->user('aux-caja', 'user', ['compras' => ['caja_chica']]);
        $viewer = $this->user('viewer', 'user');
        $center = CostCenter::create(['code' => 'CC-1', 'name' => 'Indirectos', 'active' => true]);
        $truck = Vehicle::create(['identifier' => 'CA-07', 'family' => 'CAMION', 'meter_type' => 'km', 'active' => true]);
        $order = $this->order('OC-0001', 900);

        $this->actingAs($aux)->post(route('petty-cash.incomes.store'), ['entry_date' => '2026-12-01', 'origin' => 'Retiro de banco', 'amount' => 1000])->assertRedirect();
        $expense = ['entry_date' => '2026-12-02', 'amount' => 300, 'description' => 'Manguera', 'purchase_order_id' => $order->id,
            'invoice_number' => 'F-123', 'cost_center_id' => $center->id, 'vehicle_id' => $truck->id, 'delivered_to' => 'Juan'];
        $this->actingAs($aux)->post(route('petty-cash.expenses.store'), $expense)->assertRedirect();
        $this->actingAs($aux)->post(route('petty-cash.expenses.store'), ['amount' => 200, 'invoice_number' => null, 'vehicle_id' => null, 'purchase_order_id' => null] + $expense)->assertRedirect();
        $this->actingAs($aux)->post(route('petty-cash.expenses.store'), ['amount' => 600] + $expense)->assertSessionHasErrors('amount');
        $this->actingAs($aux)->post(route('petty-cash.expenses.store'), ['cost_center_id' => null] + $expense)->assertSessionHasErrors('cost_center_id');
        $this->assertSame(500.0, PettyCashEntry::balance());

        $this->actingAs($viewer)->get(route('petty-cash.index'))->assertOk()
            ->assertSee('Retiro de banco')->assertSee('OC-0001')->assertSee('F-123')->assertSee('Sin factura')->assertSee('CA-07')->assertSee('Indirectos')
            ->assertDontSee('Registrar salida');
        $this->actingAs($viewer)->post(route('petty-cash.incomes.store'), [])->assertForbidden();
    }

    public function test_petty_cash_import_loads_closed_history(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sisad').'.json';
        file_put_contents($path, json_encode([
            'source' => 'sisad', 'type' => 'caja-chica',
            'funds' => [['caja' => 'CCH1025', 'presupuesto' => 31205], ['caja' => 'CCH0425', 'presupuesto' => 100]],
            'movements' => [
                ['caja' => 'CCH1025', 'movimiento' => 1, 'fecha' => '2025-10-02', 'responsable' => 'Ana', 'descripcion' => 'Desayuno',
                    'cant_entregada' => 105, 'diferencia' => 105, 'total_gastos' => 0, 'estado' => 1, 'departamento' => 'AUDITORIA', 'factura' => 'X'],
                ['caja' => 'CCH1025', 'movimiento' => 2, 'fecha' => '2025-10-03', 'responsable' => 'Luis', 'descripcion' => 'Garantía bomba',
                    'cant_entregada' => 9235, 'diferencia' => null, 'total_gastos' => null, 'estado' => 0, 'departamento' => 'MTTO'],
            ],
        ]));

        $this->artisan('sisad:importar-caja-chica', ['archivo' => $path])->expectsOutputToContain('Simulación')->assertSuccessful();
        $this->assertSame(0, PettyCashFund::count());

        $this->artisan('sisad:importar-caja-chica', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-caja-chica', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();

        $fund = PettyCashFund::where('code', 'CCH1025')->firstOrFail();
        $this->assertSame(1, PettyCashFund::count());
        $this->assertSame('closed', $fund->status);
        $this->assertSame('sisad', $fund->legacy_source);
        $this->assertSame('2025-10-03', $fund->closed_on->toDateString());
        $this->assertCount(2, $fund->movements);
        $this->assertSame(['settled', 'open'], $fund->movements->pluck('status')->all());
        $this->assertSame(9235.0, $fund->outstanding());
    }
}
