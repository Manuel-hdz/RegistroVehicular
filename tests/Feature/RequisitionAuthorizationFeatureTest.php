<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequisitionAuthorizationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $costCenter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->costCenter = CostCenter::create(['code' => 'CC-AUT', 'name' => 'Indirectos', 'active' => true]);
    }

    private function user(string $username, string $role, string $department): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'password' => 'secret',
            'role' => $role,
            'department' => $department,
            'active' => true,
        ]);
    }

    private function submit(User $user, string $material = 'Filtro de aceite')
    {
        return $this->actingAs($user)->post(route('requisitions.store'), [
            'requester_name' => $user->name,
            'cost_center_id' => $this->costCenter->id,
            'priority' => 'media',
            'justification' => 'Reposición de consumibles.',
            'items' => [
                ['material_name' => $material, 'quantity' => '3', 'unit' => 'PZA', 'application' => 'Unidad 12'],
            ],
        ]);
    }

    public function test_auxiliar_requisition_waits_for_authorization_with_department_folio(): void
    {
        $aux = $this->user('aux-mtto', 'user', 'mantenimiento');

        $this->submit($aux)->assertRedirect(route('requisitions.index'));
        $this->submit($aux, 'Banda')->assertRedirect(route('requisitions.index'));

        $requisitions = Requisition::with('items')->orderBy('id')->get();
        $this->assertSame(Requisition::STATUS_AWAITING_AUTHORIZATION, $requisitions[0]->status);
        $this->assertNull($requisitions[0]->authorized_by_user_id);
        $this->assertSame('MAC-'.now()->format('my').'-0001', $requisitions[0]->folio);
        $this->assertSame('MAC-'.now()->format('my').'-0002', $requisitions[1]->folio);
        $this->assertSame('PZA', $requisitions[0]->items[0]->unit);
        $this->assertSame('Unidad 12', $requisitions[0]->items[0]->application);
        $this->assertSame('pending', $requisitions[0]->items[0]->status);
    }

    public function test_admin_and_sistemas_requisitions_go_straight_to_compras(): void
    {
        $admin = $this->user('admin-alm', 'admin', 'almacen');
        $sistemas = $this->user('sis', 'superadmin', 'sistemas');

        $this->submit($admin);
        $this->submit($sistemas);

        foreach (Requisition::all() as $requisition) {
            $this->assertSame(Requisition::STATUS_PENDING, $requisition->status);
            $this->assertNotNull($requisition->authorized_at);
        }
        $this->assertStringStartsWith('ALM-', Requisition::where('department', 'almacen')->value('folio'));
    }

    public function test_department_admin_authorizes_and_other_department_cannot(): void
    {
        $aux = $this->user('aux-mtto', 'user', 'mantenimiento');
        $mttoAdmin = $this->user('admin-mtto', 'admin', 'mantenimiento');
        $almacenAdmin = $this->user('admin-alm', 'admin', 'almacen');
        $this->submit($aux);
        $requisition = Requisition::firstOrFail();

        $this->actingAs($almacenAdmin)->patch(route('requisitions.authorize', $requisition))->assertForbidden();
        $this->actingAs($aux)->patch(route('requisitions.authorize', $requisition))->assertForbidden();

        $this->actingAs($mttoAdmin)->get(route('requisitions.index'))->assertOk()->assertSee($requisition->folio);
        $this->actingAs($mttoAdmin)->patch(route('requisitions.authorize', $requisition), ['authorization_comment' => 'Ok'])
            ->assertRedirect();

        $requisition->refresh();
        $this->assertSame(Requisition::STATUS_PENDING, $requisition->status);
        $this->assertSame($mttoAdmin->id, $requisition->authorized_by_user_id);
        $this->assertSame('Ok', $requisition->authorization_comment);
        $this->assertDatabaseHas('audit_logs', ['description' => 'Requisición '.$requisition->folio.' autorizada.']);

        // Una vez autorizada ya no se puede volver a autorizar ni rechazar.
        $this->actingAs($mttoAdmin)->patch(route('requisitions.reject', $requisition), ['authorization_comment' => 'x'])
            ->assertForbidden();
    }

    public function test_reject_requires_reason_and_cancels_items(): void
    {
        $aux = $this->user('aux-mtto', 'user', 'mantenimiento');
        $mttoAdmin = $this->user('admin-mtto', 'admin', 'mantenimiento');
        $this->submit($aux);
        $requisition = Requisition::firstOrFail();

        $this->actingAs($mttoAdmin)->patch(route('requisitions.reject', $requisition), [])
            ->assertSessionHasErrors('authorization_comment');
        $this->assertSame(Requisition::STATUS_AWAITING_AUTHORIZATION, $requisition->fresh()->status);

        $this->actingAs($mttoAdmin)->patch(route('requisitions.reject', $requisition), ['authorization_comment' => 'Hay existencia'])
            ->assertRedirect();

        $this->assertSame(Requisition::STATUS_REJECTED, $requisition->fresh()->status);
        $this->assertSame(['cancelled'], $requisition->items()->pluck('status')->unique()->values()->all());
    }

    public function test_compras_only_sees_authorized_requisitions_and_cannot_move_unauthorized(): void
    {
        $aux = $this->user('aux-mtto', 'user', 'mantenimiento');
        $comprasAdmin = $this->user('admin-compras', 'admin', 'compras');
        $this->submit($aux, 'Material sin autorizar');
        $awaiting = Requisition::firstOrFail();
        $this->submit($comprasAdmin, 'Material autorizado');

        $this->actingAs($comprasAdmin)->get(route('requisitions.pending'))
            ->assertOk()
            ->assertSee('Material autorizado')
            ->assertDontSee('Material sin autorizar');

        $this->actingAs($comprasAdmin)->patch(route('requisitions.status', $awaiting), ['status' => Requisition::STATUS_PURCHASED]);
        $this->assertSame(Requisition::STATUS_AWAITING_AUTHORIZATION, $awaiting->fresh()->status);
    }

    public function test_status_change_cascades_to_open_items(): void
    {
        $comprasAdmin = $this->user('admin-compras', 'admin', 'compras');
        $this->submit($comprasAdmin);
        $requisition = Requisition::firstOrFail();
        $requisition->items()->create(['material_name' => 'Cancelada', 'quantity' => '1', 'status' => 'cancelled']);

        $this->actingAs($comprasAdmin)->patch(route('requisitions.status', $requisition), ['status' => Requisition::STATUS_IN_TRANSIT])
            ->assertRedirect();

        $items = $requisition->items()->get()->keyBy('material_name');
        $this->assertSame('in_transit', $items['Filtro de aceite']->status);
        $this->assertTrue($items['Filtro de aceite']->is_ordered);
        $this->assertSame('cancelled', $items['Cancelada']->status);
    }

    public function test_index_only_shows_own_requisitions_and_those_awaiting_my_authorization(): void
    {
        $mttoAux = $this->user('aux-mtto', 'user', 'mantenimiento');
        $coworker = $this->user('aux-mtto2', 'user', 'mantenimiento');
        $mttoAdmin = $this->user('admin-mtto', 'admin', 'mantenimiento');
        $almacenAux = $this->user('aux-alm', 'user', 'almacen');
        $sistemas = $this->user('sis', 'superadmin', 'sistemas');
        $this->submit($mttoAux, 'Pieza de mantenimiento');
        $this->submit($almacenAux, 'Pieza de almacen');

        $this->actingAs($mttoAux)->get(route('requisitions.index'))
            ->assertOk()->assertSee('Pieza de mantenimiento')->assertDontSee('Pieza de almacen');
        $this->actingAs($coworker)->get(route('requisitions.index'))
            ->assertOk()->assertDontSee('Pieza de mantenimiento');
        $this->actingAs($mttoAdmin)->get(route('requisitions.index'))
            ->assertOk()->assertSee('Pieza de mantenimiento')->assertDontSee('Pieza de almacen');

        // Ya autorizada deja de aparecerle a quien no la hizo, aunque sea Sistemas.
        Requisition::query()->update(['status' => Requisition::STATUS_PENDING]);
        $this->actingAs($mttoAdmin)->get(route('requisitions.index'))->assertOk()->assertDontSee('Pieza de mantenimiento');
        $this->actingAs($sistemas)->get(route('requisitions.index'))
            ->assertOk()->assertDontSee('Pieza de mantenimiento')->assertDontSee('Pieza de almacen');
    }
}
