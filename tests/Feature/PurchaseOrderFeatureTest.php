<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PurchaseOrderFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Supplier $supplier;

    private Requisition $requisition;

    protected function setUp(): void
    {
        parent::setUp();

        $costCenter = CostCenter::firstOrCreate(['code' => 'CC-PO'], ['name' => 'Taller', 'active' => true]);
        $this->supplier = Supplier::create(['rfc' => 'ABC010203XY1', 'business_name' => 'Refacciones del Norte', 'active' => true]);
        $this->requisition = Requisition::create([
            'folio' => 'MAC-1226-0001',
            'department' => 'mantenimiento',
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Jefe de taller',
            'status' => Requisition::STATUS_PENDING,
        ]);
        $this->requisition->items()->createMany([
            ['line_number' => 1, 'material_name' => 'Filtro', 'quantity' => 2, 'unit' => 'PZA', 'status' => 'pending'],
            ['line_number' => 2, 'material_name' => 'Aceite', 'quantity' => 4, 'unit' => 'LT', 'status' => 'pending'],
        ]);
    }

    private function user(string $username, string $role, string $department, array $actions = []): User
    {
        return User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret',
            'role' => $role, 'department' => $department, 'active' => true,
            'module_actions' => $actions,
        ]);
    }

    private function payload(array $override = []): array
    {
        $items = $this->requisition->items()->get();

        return array_merge([
            'requisition_id' => $this->requisition->id,
            'supplier_id' => $this->supplier->id,
            'ordered_on' => '2026-12-08',
            'currency' => 'MXN',
            'tax_percent' => 16,
            'discount_percent' => 10,
            'order_channel' => 'electronica',
            'items' => [
                ['include' => '1', 'requisition_item_id' => $items[0]->id, 'description' => 'Filtro hidráulico', 'unit' => 'PZA', 'quantity' => 2, 'unit_price' => 100],
                ['include' => '1', 'requisition_item_id' => $items[1]->id, 'description' => 'Aceite 15W40', 'unit' => 'LT', 'quantity' => 4, 'unit_price' => 50],
            ],
        ], $override);
    }

    public function test_compras_auxiliar_order_waits_for_admin_authorization(): void
    {
        $aux = $this->user('aux-compras', 'user', 'compras', ['compras' => ['pedidos']]);
        $admin = $this->user('admin-compras', 'admin', 'compras');

        $this->actingAs($aux)->get(route('purchase-orders.create', ['requisicion' => $this->requisition->id]))
            ->assertOk()->assertSee('Refacciones del Norte')->assertSee('por autorizar');

        $response = $this->actingAs($aux)->post(route('purchase-orders.store'), $this->payload());
        $order = PurchaseOrder::with('items')->firstOrFail();
        $response->assertRedirect(route('purchase-orders.show', $order));

        $this->assertSame(PurchaseOrder::STATUS_AWAITING_AUTHORIZATION, $order->status);
        $this->assertSame('PED-1226-0001', $order->folio);
        $this->assertSame('400.00', $order->subtotal);
        $this->assertSame('40.00', $order->discount_amount);
        $this->assertSame('57.60', $order->tax_amount);
        $this->assertSame('417.60', $order->total);
        $this->assertCount(2, $order->items);
        // Sin autorizar, la requisición no cambia.
        $this->assertSame(Requisition::STATUS_PENDING, $this->requisition->fresh()->status);

        $this->actingAs($aux)->patch(route('purchase-orders.authorize', $order))->assertForbidden();
        $this->actingAs($admin)->patch(route('purchase-orders.authorize', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame(PurchaseOrder::STATUS_AUTHORIZED, $order->status);
        $this->assertSame($admin->id, $order->authorized_by_user_id);
        $this->assertSame(Requisition::STATUS_PURCHASED, $this->requisition->fresh()->status);
        $this->assertSame(['ordered'], $this->requisition->items()->pluck('status')->unique()->values()->all());
    }

    public function test_admin_order_is_authorized_and_partial_order_leaves_requisition_in_process(): void
    {
        $admin = $this->user('admin-compras', 'admin', 'compras');
        $payload = $this->payload();
        $payload['items'][1]['include'] = '0';

        $this->actingAs($admin)->post(route('purchase-orders.store'), $payload)->assertRedirect();

        $order = PurchaseOrder::firstOrFail();
        $this->assertSame(PurchaseOrder::STATUS_AUTHORIZED, $order->status);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(Requisition::STATUS_IN_PROCESS, $this->requisition->fresh()->status);

        // El material ya pedido no se puede volver a pedir.
        $this->actingAs($admin)->post(route('purchase-orders.store'), $this->payload())
            ->assertSessionHasErrors('items');
        $this->assertSame(1, PurchaseOrder::count());
    }

    public function test_cancel_requires_reason_and_returns_items_to_pending(): void
    {
        $admin = $this->user('admin-compras', 'admin', 'compras');
        $this->actingAs($admin)->post(route('purchase-orders.store'), $this->payload());
        $order = PurchaseOrder::firstOrFail();

        $this->actingAs($admin)->patch(route('purchase-orders.cancel', $order), [])->assertSessionHasErrors('cancellation_reason');
        $this->actingAs($admin)->patch(route('purchase-orders.cancel', $order), ['cancellation_reason' => 'Proveedor sin existencia'])
            ->assertRedirect();

        $this->assertSame(PurchaseOrder::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(['pending'], $this->requisition->items()->pluck('status')->unique()->values()->all());
        $this->assertSame(Requisition::STATUS_IN_PROCESS, $this->requisition->fresh()->status);

        // Ya cancelado, los materiales vuelven a estar disponibles para otro pedido.
        $this->actingAs($admin)->post(route('purchase-orders.store'), $this->payload())->assertRedirect();
        $this->assertSame(2, PurchaseOrder::count());
    }

    public function test_cannot_order_unauthorized_requisition_or_without_permission(): void
    {
        $admin = $this->user('admin-compras', 'admin', 'compras');
        $viewer = $this->user('aux-compras', 'user', 'compras');
        $mtto = $this->user('admin-mtto', 'admin', 'mantenimiento');

        $this->actingAs($viewer)->get(route('purchase-orders.index'))->assertOk();
        $this->actingAs($viewer)->post(route('purchase-orders.store'), $this->payload())->assertForbidden();
        $this->actingAs($mtto)->get(route('purchase-orders.index'))->assertForbidden();

        $this->requisition->update(['status' => Requisition::STATUS_AWAITING_AUTHORIZATION]);
        $this->actingAs($admin)->post(route('purchase-orders.store'), $this->payload())->assertSessionHasErrors('requisition_id');
        $this->assertSame(0, PurchaseOrder::count());
    }

    public function test_print_view_shows_order_and_watermark_until_authorized(): void
    {
        $aux = $this->user('aux-compras', 'user', 'compras', ['compras' => ['pedidos']]);
        $this->actingAs($aux)->post(route('purchase-orders.store'), $this->payload());
        $order = PurchaseOrder::firstOrFail();

        $this->actingAs($aux)->get(route('purchase-orders.print', $order))
            ->assertOk()->assertSee('PED-1226-0001')->assertSee('Refacciones del Norte')->assertSee('POR AUTORIZAR')
            ->assertSee('417.60');
        $this->actingAs($aux)->get(route('purchase-orders.show', $order))->assertOk()->assertSee('Filtro hidráulico');
    }

    public function test_supplier_catalog_permissions_and_rfc_validation(): void
    {
        $admin = $this->user('admin-compras', 'admin', 'compras');
        $viewer = $this->user('aux-compras', 'user', 'compras');

        $this->actingAs($viewer)->get(route('suppliers.index'))->assertOk()->assertSee('Refacciones del Norte');
        $this->actingAs($viewer)->get(route('suppliers.create'))->assertForbidden();

        $this->actingAs($admin)->post(route('suppliers.store'), ['rfc' => 'malo', 'business_name' => 'X'])
            ->assertSessionHasErrors('rfc');
        $this->actingAs($admin)->post(route('suppliers.store'), ['rfc' => 'abc010203xy1', 'business_name' => 'Duplicado', 'active' => '1'])
            ->assertSessionHasErrors('rfc');
        $this->actingAs($admin)->post(route('suppliers.store'), ['rfc' => 'xyz9901015a3', 'business_name' => 'Ferretera', 'active' => '1'])
            ->assertRedirect();
        $this->assertDatabaseHas('suppliers', ['rfc' => 'XYZ9901015A3', 'active' => true]);

        // Un RFC heredado de SISAD que no cumple el formato se puede seguir editando si no se cambia.
        $legacy = Supplier::create(['rfc' => 'X1', 'business_name' => 'Viejo', 'active' => true, 'legacy_source' => 'sisad']);
        $this->actingAs($admin)->put(route('suppliers.update', $legacy), ['rfc' => 'X1', 'business_name' => 'Viejo SA'])
            ->assertRedirect();
        $this->assertSame('Viejo SA', $legacy->fresh()->business_name);
        $this->assertFalse($legacy->fresh()->active);
    }

    public function test_import_supplier_banks_fills_only_empty_and_valid(): void
    {
        $empty = Supplier::create(['rfc' => 'AAA010101AA1', 'business_name' => 'Uno', 'active' => true]);
        $bbva = Supplier::create(['rfc' => 'BBB010101BB2', 'business_name' => 'Dos', 'active' => true]);
        $captured = Supplier::create(['rfc' => 'CCC010101CC3', 'business_name' => 'Tres', 'active' => true, 'bank' => 'HSBC', 'clabe' => '002010077777777771']);
        $path = tempnam(sys_get_temp_dir(), 'bancos');
        file_put_contents($path, json_encode([
            ['rfc' => 'aaa010101aa1', 'bank' => 'Banamex', 'account_number' => null, 'clabe' => '002010077777777771'],
            ['rfc' => 'BBB010101BB2', 'bank' => 'BBVA Bancomer', 'account_number' => '0146322190', 'clabe' => null],
            ['rfc' => 'CCC010101CC3', 'bank' => 'Banorte', 'account_number' => null, 'clabe' => '002010077777777771'],
            ['rfc' => 'DDD010101DD4', 'bank' => 'Banorte', 'account_number' => null, 'clabe' => '002010077777777771'],
            ['rfc' => 'AAA010101AA1', 'bank' => 'Banorte', 'account_number' => null, 'clabe' => '002010077777777772'],
        ]));

        $this->artisan('proveedores:importar-bancos', ['archivo' => $path])->expectsOutputToContain('Simulación')->assertSuccessful();
        $this->assertNull($empty->fresh()->bank);

        $this->artisan('proveedores:importar-bancos', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);
        $this->assertSame(['Banamex', null, '002010077777777771'], [$empty->fresh()->bank, $empty->fresh()->account_number, $empty->fresh()->clabe]);
        $this->assertSame(['BBVA Bancomer', '0146322190', null], [$bbva->fresh()->bank, $bbva->fresh()->account_number, $bbva->fresh()->clabe]);
        $this->assertSame('HSBC', $captured->fresh()->bank);

        $web = Supplier::create(['rfc' => 'EEE010101EE5', 'business_name' => 'Cinco', 'active' => true]);
        $file = fn () => UploadedFile::fake()->createWithContent('bancos.json', json_encode([['rfc' => 'EEE010101EE5', 'bank' => 'HSBC', 'clabe' => '002010077777777771']]));
        $admin = $this->user('compras-banco', 'user', 'compras', ['compras' => ['proveedores']]);
        $viewer = $this->user('ver-banco', 'user', 'compras');

        $this->actingAs($admin)->post(route('suppliers.import-banks'), ['archivo' => $file()])->assertSessionHas('bankImport.summary.cargado', 1);
        $this->assertNull($web->fresh()->bank);
        $this->actingAs($admin)->post(route('suppliers.import-banks'), ['archivo' => $file(), 'aplicar' => 1])->assertSessionHas('bankImport.applied', true);
        $this->assertSame('HSBC', $web->fresh()->bank);
        $this->actingAs($admin)->post(route('suppliers.import-banks'), ['archivo' => UploadedFile::fake()->createWithContent('x.json', 'nada')])->assertSessionHasErrors('archivo');
        $this->actingAs($viewer)->post(route('suppliers.import-banks'), ['archivo' => $file()])->assertForbidden();
        $this->actingAs($admin)->get(route('suppliers.index'))->assertSee('Cargar datos bancarios desde archivo');
    }

    public function test_supplier_evaluation_scores_and_sisad_import_without_duplicates(): void
    {
        $supplier = Supplier::create(['rfc' => 'AAA010101AA1', 'business_name' => 'Aceros Uno', 'active' => true]);
        $admin = $this->user('compras-eval', 'user', 'compras', ['compras' => ['proveedores']]);
        $viewer = $this->user('ver-eval', 'user', 'compras');
        $scores = ['period_start' => '2026-11-01', 'period_end' => '2026-11-30', 'delivery_points' => 6, 'quality_points' => 4, 'certificate_points' => 0];

        $this->actingAs($admin)->post(route('suppliers.evaluations.store', $supplier), ['quality_points' => 5] + $scores)->assertSessionHasErrors('quality_points');
        $this->actingAs($admin)->post(route('suppliers.evaluations.store', $supplier), ['period_end' => '2026-10-01'] + $scores)->assertSessionHasErrors('period_end');
        $this->actingAs($admin)->post(route('suppliers.evaluations.store', $supplier), $scores + ['comments' => 'Entregó tarde una vez'])
            ->assertSessionHasNoErrors()->assertSessionHas('status', 'Evaluación guardada: 10 de 18 puntos.');
        $this->assertDatabaseHas('supplier_evaluations', ['supplier_id' => $supplier->id, 'total_points' => 10, 'evaluated_by_user_id' => $admin->id]);
        $this->actingAs($viewer)->post(route('suppliers.evaluations.store', $supplier), $scores)->assertForbidden();
        $this->actingAs($viewer)->get(route('suppliers.evaluations', $supplier))->assertOk()
            ->assertSee('Entregó tarde una vez')->assertSee('Confiable condicionado')->assertDontSee('Guardar evaluación');
        $this->actingAs($viewer)->get(route('suppliers.index'))->assertSee('10 / 18');

        $file = fn () => UploadedFile::fake()->createWithContent('evaluaciones.json', json_encode(['evaluations' => [
            ['rfc' => 'aaa010101aa1', 'periodo' => '02/07/2012 - 01/08/2012', 'tiempo_entrega' => 6, 'servicio_producto' => 6, 'cert_calidad_prod' => 6, 'comentarios' => 'OK', 'fecha_evaluacion' => '2012-08-01'],
            ['rfc' => 'ZZZ010101ZZ9', 'periodo' => '02/07/2012 - 01/08/2012', 'tiempo_entrega' => 6, 'servicio_producto' => 6, 'cert_calidad_prod' => 0, 'comentarios' => '', 'fecha_evaluacion' => '2012-08-01'],
            ['rfc' => 'AAA010101AA1', 'periodo' => '', 'tiempo_entrega' => 5, 'servicio_producto' => 6, 'cert_calidad_prod' => 0, 'comentarios' => '', 'fecha_evaluacion' => '2012-08-01'],
        ]]));

        $this->actingAs($admin)->post(route('suppliers.import-evaluations'), ['archivo_evaluaciones' => $file()])
            ->assertSessionHas('evaluationImport.summary', ['cargada' => 1, 'ya estaba' => 0, 'proveedor no existe' => 1, 'dato inválido' => 1]);
        $this->assertSame(1, $supplier->evaluations()->count());
        $this->actingAs($admin)->post(route('suppliers.import-evaluations'), ['archivo_evaluaciones' => $file(), 'aplicar' => 1])->assertSessionHas('evaluationImport.applied', true);
        $this->actingAs($admin)->post(route('suppliers.import-evaluations'), ['archivo_evaluaciones' => $file(), 'aplicar' => 1])->assertSessionHas('evaluationImport.summary.ya estaba', 1);
        $this->assertDatabaseHas('supplier_evaluations', ['supplier_id' => $supplier->id, 'total_points' => 18, 'legacy_source' => 'sisad', 'comments' => 'OK']);
        $this->assertSame(2, $supplier->evaluations()->count());
        $this->assertSame('2012-07-02', $supplier->evaluations()->where('legacy_source', 'sisad')->first()->period_start->toDateString());
        $this->actingAs($admin)->post(route('suppliers.import-evaluations'), ['archivo_evaluaciones' => UploadedFile::fake()->createWithContent('x.json', '[]')])->assertSessionHasErrors('archivo_evaluaciones');
        $this->actingAs($viewer)->post(route('suppliers.import-evaluations'), ['archivo_evaluaciones' => $file()])->assertForbidden();
        // La más reciente manda en el listado, aunque la de SISAD se cargó después.
        $this->actingAs($viewer)->get(route('suppliers.index'))->assertSee('10 / 18');
    }

    public function test_order_is_modified_keeping_folio_and_returns_to_authorization_for_auxiliar(): void
    {
        $aux = $this->user('aux-mod', 'user', 'compras', ['compras' => ['pedidos']]);
        $admin = $this->user('admin-mod', 'admin', 'compras');
        $viewer = $this->user('ver-mod', 'user', 'compras');
        $this->actingAs($admin)->post(route('purchase-orders.store'), $this->payload())->assertRedirect();
        $order = PurchaseOrder::with('items')->firstOrFail();
        $other = Supplier::create(['rfc' => 'XYZ010203AB1', 'business_name' => 'Ferretera Sur', 'active' => true]);
        [$filter, $oil] = $order->items;
        $payload = fn (array $items) => ['supplier_id' => $other->id, 'currency' => 'MXN', 'tax_percent' => 16, 'discount_percent' => 0,
            'payment_terms' => 'Crédito 15 días', 'order_channel' => 'telefonica', 'items' => $items];
        $line = fn ($item, $include, $qty, $price) => ['id' => $item->id, 'include' => $include, 'description' => $item->description, 'unit' => $item->unit, 'quantity' => $qty, 'unit_price' => $price];

        $this->actingAs($viewer)->get(route('purchase-orders.edit', $order))->assertForbidden();
        $this->actingAs($aux)->get(route('purchase-orders.show', $order))->assertSee('Modificar');
        $this->actingAs($aux)->get(route('purchase-orders.edit', $order))->assertOk()->assertSee('Modificar pedido '.$order->folio)->assertSee('vuelve a quedar');
        $this->actingAs($aux)->put(route('purchase-orders.update', $order), $payload([$line($filter, '0', 2, 100), $line($oil, '0', 4, 50)]))->assertSessionHasErrors('items');

        // Se quita el aceite y cambia el precio del filtro.
        $this->actingAs($aux)->put(route('purchase-orders.update', $order), $payload([$line($filter, '1', 3, 120), $line($oil, '0', 4, 50)]))
            ->assertRedirect(route('purchase-orders.show', $order));
        $order->refresh();
        $this->assertSame($other->id, $order->supplier_id);
        $this->assertSame('Crédito 15 días', $order->payment_terms);
        $this->assertSame('417.60', $order->total);
        $this->assertSame(PurchaseOrder::STATUS_AWAITING_AUTHORIZATION, $order->status);
        $this->assertNull($order->authorized_by_user_id);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame('3.00', $order->items()->value('quantity'));
        $requisitionItems = $this->requisition->items()->get()->keyBy('material_name');
        $this->assertSame('pending', $requisitionItems['Aceite']->status);
        $this->assertSame('pending', $requisitionItems['Filtro']->status);

        // El administrador lo autoriza; si él lo modifica, sigue autorizado.
        $this->actingAs($admin)->patch(route('purchase-orders.authorize', $order))->assertRedirect();
        $this->actingAs($admin)->put(route('purchase-orders.update', $order), $payload([$line($filter->fresh(), '1', 3, 110)]))->assertRedirect();
        $this->assertSame(PurchaseOrder::STATUS_AUTHORIZED, $order->refresh()->status);
        $this->assertSame('ordered', $this->requisition->items()->where('material_name', 'Filtro')->value('status'));

        // Con una entrada de almacén ya no se modifica.
        \App\Models\WarehouseEntry::create(['cost_center_id' => $this->requisition->cost_center_id, 'purchase_order_id' => $order->id, 'entry_date' => now()]);
        $this->actingAs($admin)->get(route('purchase-orders.edit', $order))->assertForbidden();
        $this->actingAs($admin)->get(route('purchase-orders.show', $order))->assertDontSee(route('purchase-orders.edit', $order));
    }

    public function test_supplier_bank_details_account_for_bbva_and_clabe_for_other_banks(): void
    {
        $admin = $this->user('admin-compras', 'admin', 'compras');
        $base = ['business_name' => 'Ferretera', 'active' => '1'];

        $this->actingAs($admin)->post(route('suppliers.store'), $base + ['rfc' => 'xyz9901015a3', 'bank' => Supplier::BBVA, 'account_number' => '123'])
            ->assertSessionHasErrors('account_number');
        $this->actingAs($admin)->post(route('suppliers.store'), $base + ['rfc' => 'xyz9901015a3', 'bank' => 'Banorte', 'clabe' => '002010077777777772'])
            ->assertSessionHasErrors('clabe');

        // Lo que queda oculto en el formulario no se valida ni se guarda.
        $this->actingAs($admin)->post(route('suppliers.store'), $base + ['rfc' => 'xyz9901015a3', 'bank' => Supplier::BBVA, 'account_number' => '0123456789', 'clabe' => 'basura'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', ['rfc' => 'XYZ9901015A3', 'account_number' => '0123456789', 'clabe' => null]);

        $this->actingAs($admin)->post(route('suppliers.store'), $base + ['rfc' => 'abd9901015a3', 'bank' => 'Banamex', 'clabe' => '002010077777777771', 'account_number' => '0123456789'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', ['rfc' => 'ABD9901015A3', 'clabe' => '002010077777777771', 'account_number' => null]);

        $this->actingAs($admin)->get(route('suppliers.index'))->assertSee('Cuenta')->assertSee('0123456789')->assertSee('CLABE')->assertSee('002010077777777771');
    }

    public function test_pagination_uses_bootstrap_style(): void
    {
        foreach (range(1, 30) as $n) {
            Supplier::create(['rfc' => sprintf('PAG%06dAA1', $n), 'business_name' => 'Proveedor '.$n, 'active' => true]);
        }
        $viewer = $this->user('aux-compras', 'user', 'compras');

        $this->actingAs($viewer)->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('class="page-link"', false)
            ->assertDontSee('w-5 h-5', false);
    }
}
