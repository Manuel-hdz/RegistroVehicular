<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequisitionFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_from_requisition_form(): void
    {
        $this->get(route('requisitions.create'))->assertRedirect(route('login'));
        $this->post(route('requisitions.store'), [])->assertRedirect(route('login'));
        $this->assertSame(0, Requisition::count());
    }

    public function test_requisition_form_finds_parts_by_number_brand_model_or_equivalence(): void
    {
        $user = User::create(['name' => 'Ana', 'username' => 'ana-aux', 'password' => 'secret', 'role' => 'user', 'active' => true]);
        $filter = Part::create(['name' => 'Filtro de aceite', 'clave' => 'FIL-01', 'unit' => 'PZA', 'brand' => 'Fleetguard',
            'part_number' => 'LF3349', 'compatible_models' => 'Cat 416F, Normet Spraymec', 'active' => true]);
        $filter->equivalences()->create(['code' => '1R-0739', 'supplier' => 'Caterpillar']);
        Part::create(['name' => 'Filtro de aire', 'clave' => 'FIL-02', 'brand' => 'Donaldson', 'active' => true]);
        Part::create(['name' => 'Filtro viejo', 'clave' => 'FIL-03', 'brand' => 'Fleetguard', 'active' => false]);

        $this->get(route('requisitions.parts', ['q' => 'filtro']))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('requisitions.create'))->assertOk()->assertSee('Buscar pieza en el catálogo');

        $names = fn (string $q) => $this->actingAs($user)->getJson(route('requisitions.parts', ['q' => $q]))->assertOk()->json('parts.*.name');
        $this->assertSame(['Filtro de aceite', 'Filtro de aire'], $names('filtro'));
        $this->assertSame(['Filtro de aceite'], $names('lf3349'));
        $this->assertSame(['Filtro de aceite'], $names('fleetguard 416F'));
        $this->assertSame(['Filtro de aceite'], $names('1R-0739'));
        $this->assertSame([], $names('filtro komatsu'));
        $this->assertSame([], $names('f'));

        $this->actingAs($user)->getJson(route('requisitions.parts', ['q' => 'LF3349']))
            ->assertJsonPath('parts.0.equivalences', ['1R-0739'])->assertJsonPath('parts.0.stock', 0)->assertJsonPath('parts.0.last_cost', null);
    }

    public function test_logged_user_can_submit_requisition_with_items(): void
    {
        $user = User::create([
            'name' => 'Luis Herrera',
            'username' => 'luis-aux',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'mantenimiento',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-01',
            'name' => 'Mantenimiento planta',
            'active' => true,
        ]);

        $vehicle = Vehicle::create([
            'plate' => 'ABC-100',
            'identifier' => 'Unidad 100',
            'active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('requisitions.store'), [
            'requester_name' => 'Luis Herrera',
            'cost_center_id' => $costCenter->id,
            'priority' => 'urgente',
            'justification' => 'Mantenimiento preventivo de la unidad 100.',
            'items' => [
                [
                    'material_name' => 'Balatas delanteras',
                    'quantity' => '2',
                    'equipment_vehicle_id' => $vehicle->id,
                    'justification' => 'Se requiere cambio por desgaste.',
                ],
                [
                    'material_name' => 'Aceite hidraulico',
                    'quantity' => '1',
                    'equipment_vehicle_id' => '',
                    'justification' => 'Reposicion de almacen.',
                ],
            ],
        ]);

        $requisition = Requisition::with('items')->firstOrFail();

        $response->assertRedirect(route('requisitions.index'));
        $this->assertSame('Luis Herrera', $requisition->requester_name);
        $this->assertSame($costCenter->id, $requisition->cost_center_id);
        $this->assertNull($requisition->vehicle_id);
        $this->assertSame(Requisition::STATUS_AWAITING_AUTHORIZATION, $requisition->status);
        $this->assertSame('mantenimiento', $requisition->department);
        $this->assertSame($user->id, $requisition->requested_by_user_id);
        $this->assertMatchesRegularExpression('/^MAC-\d{4}-0001$/', $requisition->folio);
        $this->assertCount(2, $requisition->items);
        $this->assertSame('Balatas delanteras', $requisition->items[0]->material_name);
    }

    public function test_admin_can_create_cost_center(): void
    {
        $admin = User::create([
            'name' => 'Admin Sistemas',
            'username' => 'admin-sistemas-cost-centers',
            'password' => 'secret',
            'role' => 'superadmin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('cost-centers.store'), [
            'code' => 'CC-02',
            'name' => 'Obra civil',
            'active' => '1',
        ]);

        $response->assertRedirect(route('cost-centers.index'));
        $this->assertDatabaseHas('cost_centers', [
            'code' => 'CC-02',
            'name' => 'Obra civil',
            'active' => true,
        ]);
    }

    public function test_admin_can_see_pending_requisitions(): void
    {
        $admin = User::create([
            'name' => 'Admin Compras',
            'username' => 'admin-pendientes',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'compras',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-03',
            'name' => 'Produccion',
            'active' => true,
        ]);

        $requisition = Requisition::create([
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Maria Soto',
            'status' => 'pending',
        ]);

        $requisition->items()->create([
            'material_name' => 'Manguera industrial',
            'quantity' => '3',
            'justification' => 'Remplazo de material danado.',
        ]);

        $response = $this->actingAs($admin)->get(route('requisitions.pending'));

        $response->assertOk();
        $response->assertSee('Pendientes');
        $response->assertSee('Maria Soto');
        $response->assertSee('Manguera industrial');
    }

    public function test_admin_can_update_requisition_status(): void
    {
        $admin = User::create([
            'name' => 'Admin Compras',
            'username' => 'admin-status',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'compras',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-04',
            'name' => 'Taller',
            'active' => true,
        ]);

        $requisition = Requisition::create([
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Jose Luis',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->patch(route('requisitions.status', $requisition), [
            'status' => Requisition::STATUS_REVIEWING,
            'status_context' => 'pending',
        ]);

        $response->assertRedirect(route('requisitions.pending', ['status' => 'pending']));
        $this->assertSame(Requisition::STATUS_REVIEWING, $requisition->fresh()->status);
    }

    public function test_admin_can_update_material_check_flags(): void
    {
        $admin = User::create([
            'name' => 'Admin Almacen',
            'username' => 'admin-checks',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'almacen',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-05',
            'name' => 'Operacion',
            'active' => true,
        ]);

        $requisition = Requisition::create([
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Pedro Nava',
            'status' => 'pending',
        ]);

        $item = $requisition->items()->create([
            'material_name' => 'Filtro de aire',
            'quantity' => '1',
            'is_ordered' => false,
            'is_in_storage' => false,
        ]);

        $orderedResponse = $this->actingAs($admin)->patch(route('requisitions.items.checks', $item), [
            'field' => 'is_ordered',
            'value' => '1',
            'status_context' => 'pending',
        ]);

        $orderedResponse->assertRedirect(route('requisitions.pending', ['status' => 'pending']));
        $this->assertTrue($item->fresh()->is_ordered);

        $storageResponse = $this->actingAs($admin)->patch(route('requisitions.items.checks', $item), [
            'field' => 'is_in_storage',
            'value' => '1',
            'status_context' => 'pending',
        ]);

        $storageResponse->assertRedirect(route('requisitions.pending', ['status' => 'pending']));
        $this->assertTrue($item->fresh()->is_in_storage);
    }

    public function test_final_requisition_status_cannot_be_changed_again(): void
    {
        $admin = User::create([
            'name' => 'Admin Compras',
            'username' => 'admin-final-status',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'compras',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-06',
            'name' => 'Patio',
            'active' => true,
        ]);

        $requisition = Requisition::create([
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Ramon Silva',
            'status' => Requisition::STATUS_DELIVERED,
        ]);

        $response = $this->actingAs($admin)->patch(route('requisitions.status', $requisition), [
            'status' => Requisition::STATUS_IN_PROCESS,
            'status_context' => 'delivered',
        ]);

        $response->assertRedirect(route('requisitions.pending', ['status' => 'delivered']));
        $this->assertSame(Requisition::STATUS_DELIVERED, $requisition->fresh()->status);
    }

    public function test_maintenance_user_can_view_pending_but_cannot_edit_shared_requisition_controls(): void
    {
        $viewer = User::create([
            'name' => 'Mantenimiento',
            'username' => 'maintenance-viewer',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'mantenimiento',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-07',
            'name' => 'Mantenimiento',
            'active' => true,
        ]);

        $requisition = Requisition::create([
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Rosa Villa',
            'status' => 'pending',
        ]);

        $item = $requisition->items()->create([
            'material_name' => 'Bandas',
            'quantity' => '2',
            'is_ordered' => false,
            'is_in_storage' => false,
        ]);

        $this->actingAs($viewer)->get(route('requisitions.pending'))
            ->assertOk()
            ->assertSee('Vista compartida en modo consulta');

        $this->actingAs($viewer)->patch(route('requisitions.status', $requisition), [
            'status' => 'approved',
        ])->assertForbidden();

        $this->actingAs($viewer)->patch(route('requisitions.items.checks', $item), [
            'field' => 'is_ordered',
            'value' => '1',
        ])->assertForbidden();
    }

    public function test_purchases_user_cannot_update_warehouse_checks(): void
    {
        $user = User::create([
            'name' => 'Compras',
            'username' => 'purchases-readonly-checks',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'compras',
            'active' => true,
        ]);

        $costCenter = CostCenter::create([
            'code' => 'CC-08',
            'name' => 'Compras',
            'active' => true,
        ]);

        $requisition = Requisition::create([
            'cost_center_id' => $costCenter->id,
            'requester_name' => 'Laura Diaz',
            'status' => 'pending',
        ]);

        $item = $requisition->items()->create([
            'material_name' => 'Tornillos',
            'quantity' => '10',
            'is_ordered' => false,
            'is_in_storage' => false,
        ]);

        $this->actingAs($user)->patch(route('requisitions.items.checks', $item), [
            'field' => 'is_ordered',
            'value' => '1',
        ])->assertForbidden();
    }
}
