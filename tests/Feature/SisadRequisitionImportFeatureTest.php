<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisadRequisitionImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos matriz', 'active' => true]);
    }

    private function exportFile(array $requisitions): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sisad').'.json';
        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'requisiciones',
            'generated_at' => now()->toIso8601String(),
            'requisitions' => $requisitions,
        ]));

        return $path;
    }

    private function sample(string $estado = 'PEDIDO', int $itemState = 2): array
    {
        return [
            [
                'base' => 'bd_mantenimiento', 'folio' => 'MAC1226092', 'fecha_req' => '2026-11-20',
                'area_solicitante' => 'MTTO MINA', 'justificacion_tec' => 'Reparación de cargador',
                'elaborador_req' => 'Ana Pérez', 'solicitante_req' => 'Jefe de Mina',
                'estado' => $estado, 'comentario_compras' => 'Cotizado con proveedor', 'prioridad' => 'URGENTE',
                'observaciones' => null, 'comentario_aut' => 'N/A',
                'partidas' => [
                    ['partida' => 1, 'cant_req' => 2, 'unidad_medida' => 'PZA', 'descripcion' => 'Filtro hidráulico',
                        'aplicacion' => 'Cargador 5', 'estado' => $itemState, 'material' => 'MAT-001', 'precio_unit' => 350.5,
                        'tipo_moneda' => 'MN', 'id_control_costos' => '10', 'id_cuentas' => '200', 'id_subcuentas' => null,
                        'id_equipo' => 'CF-05', 'fecha_estado' => '2026-11-25'],
                    ['partida' => 2, 'cant_req' => 1, 'unidad_medida' => 'LT', 'descripcion' => 'Aceite',
                        'aplicacion' => 'Cargador 5', 'estado' => 3, 'id_equipo' => 'N/A'],
                ],
            ],
            // Mismo folio en otra base: no debe chocar.
            [
                'base' => 'bd_mantenimientoe', 'folio' => 'MAC1226092', 'fecha_req' => '2026-11-21',
                'elaborador_req' => 'Otro', 'estado' => 'ENVIADA', 'prioridad' => 'MEDIA', 'partidas' => [],
            ],
            // Base sin departamento y estado desconocido.
            [
                'base' => 'bd_comaro', 'folio' => 'COM0001', 'fecha_req' => '2025-05-01',
                'estado' => 'RARO', 'partidas' => [],
            ],
        ];
    }

    public function test_simulation_saves_nothing(): void
    {
        $this->artisan('sisad:importar-requisiciones', ['archivo' => $this->exportFile($this->sample())])
            ->expectsOutputToContain('Simulación')
            ->expectsOutputToContain('bd_comaro (1)')
            ->expectsOutputToContain('RARO (1)')
            ->assertSuccessful();

        $this->assertSame(0, Requisition::count());
    }

    public function test_apply_maps_requisitions_and_items(): void
    {
        $author = User::create([
            'name' => 'ANA PEREZ', 'username' => 'ana', 'password' => 'secret',
            'role' => 'user', 'department' => 'mantenimiento', 'active' => true,
        ]);

        $this->artisan('sisad:importar-requisiciones', ['archivo' => $this->exportFile($this->sample()), '--aplicar' => true])
            ->assertSuccessful();

        $this->assertSame(3, Requisition::count());

        $requisition = Requisition::where('legacy_database', 'bd_mantenimiento')->with('items')->firstOrFail();
        $this->assertSame('MAC1226092', $requisition->folio);
        $this->assertSame('mantenimiento', $requisition->department);
        $this->assertSame(Requisition::STATUS_PURCHASED, $requisition->status);
        $this->assertSame('urgente', $requisition->priority);
        $this->assertSame($author->id, $requisition->requested_by_user_id);
        $this->assertSame('Jefe de Mina', $requisition->requester_name);
        $this->assertNull($requisition->authorization_comment);
        $this->assertSame('Cotizado con proveedor', $requisition->purchasing_comment);
        $this->assertSame('2026-11-20', $requisition->requested_on->toDateString());

        [$filter, $oil] = $requisition->items;
        $this->assertSame('ordered', $filter->status);
        $this->assertTrue($filter->is_ordered);
        $this->assertSame('CF-05', $filter->legacy_equipment);
        $this->assertSame('10-200', $filter->legacy_cost_account);
        $this->assertSame('MAT-001', $filter->legacy_material_code);
        $this->assertSame('cancelled', $oil->status);
        $this->assertNull($oil->legacy_equipment);

        $this->assertSame('MAC1226092-2', Requisition::where('legacy_database', 'bd_mantenimientoe')->value('folio'));
        $unmapped = Requisition::where('legacy_database', 'bd_comaro')->firstOrFail();
        $this->assertNull($unmapped->department);
        $this->assertSame(Requisition::STATUS_PENDING, $unmapped->status);

        // Las importadas no esperan autorización: Compras las ve.
        $compras = User::create([
            'name' => 'Compras', 'username' => 'compras', 'password' => 'secret',
            'role' => 'admin', 'department' => 'compras', 'active' => true,
        ]);
        $this->actingAs($compras)->get(route('requisitions.pending'))->assertOk()->assertSee('Filtro hidráulico');
    }

    public function test_reimport_updates_status_without_duplicating(): void
    {
        $this->artisan('sisad:importar-requisiciones', ['archivo' => $this->exportFile($this->sample()), '--aplicar' => true]);
        $this->artisan('sisad:importar-requisiciones', ['archivo' => $this->exportFile($this->sample('ENTREGADA', 7)), '--aplicar' => true])
            ->assertSuccessful();

        $this->assertSame(3, Requisition::count());
        $requisition = Requisition::where('legacy_database', 'bd_mantenimiento')->with('items')->firstOrFail();
        $this->assertSame(Requisition::STATUS_DELIVERED, $requisition->status);
        $this->assertSame('MAC1226092', $requisition->folio);
        $this->assertCount(2, $requisition->items);
        $this->assertSame('delivered', $requisition->items[0]->status);
    }

    public function test_rejects_files_that_are_not_requisition_exports(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sisad').'.json';
        file_put_contents($path, json_encode(['source' => 'sisad', 'type' => 'usuarios', 'users' => []]));

        $this->artisan('sisad:importar-requisiciones', ['archivo' => $path])->assertFailed();
    }
}
