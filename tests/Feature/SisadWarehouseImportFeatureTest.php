<?php

namespace Tests\Feature;

use App\Console\Commands\SisadImportWarehouse;
use App\Models\CostCenter;
use App\Models\LegacyWarehouseMovement;
use App\Models\Part;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisadWarehouseImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $costCenter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->costCenter = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos Matriz', 'active' => true]);
    }

    private function file(): string
    {
        $material = fn (string $code, string $name, float $stock, float $cost, ?string $location = '10-F') => [
            'id_material' => $code, 'nom_material' => $name, 'existencia' => $stock, 'nivel_minimo' => 2, 'nivel_maximo' => 10,
            'costo_unidad' => $cost, 'linea_articulo' => 'FERRETERIA Y HERRAMIENTAS', 'ubicacion' => $location, 'codigo_barras' => null,
            'moneda' => 'PESOS', 'categoria' => 'HERRAMIENTA', 'unidad_medida' => 'PZA',
        ];

        $path = tempnam(sys_get_temp_dir(), 'sisad').'.json';
        file_put_contents($path, json_encode([
            'source' => 'sisad', 'type' => 'almacen', 'generated_at' => '2026-12-09T18:00:00-06:00', 'since' => '2024-01-01',
            'materials' => [
                $material('DADO916', 'DADO 9/16', 5, 40),
                $material('DADO916B', 'Dado 9/16', 3, 42, '10-f'),
                $material('GUANTE', 'GUANTE DE CARNAZA', 0, 55),
                $material('MOUSEP', 'MOUSEPAD', -2, 36, null),
            ],
            'entries' => [
                ['folio' => 'EM12260104', 'fecha' => '2026-12-08', 'proveedor' => 'TRACSA', 'no_factura' => 'F-1', 'requisicion' => 'MAC12260001',
                    'material' => 'DADO916', 'nom_material' => 'DADO 9/16', 'unidad' => 'PZA', 'cantidad' => 5, 'costo_unidad' => 40, 'costo_total' => 200, 'moneda' => 'PESOS'],
            ],
            'exits' => [
                ['folio' => 'SM12260138', 'fecha' => '2026-12-08', 'solicitante' => 'JOAQUIN', 'destino' => 'CONT008', 'departamento' => 'INDIRECTOS MATRIZ',
                    'no_vale' => 'SM12260138', 'material' => 'BORRADO', 'nom_material' => 'MATERIAL DADO DE BAJA', 'unidad' => 'PZA',
                    'cantidad' => 1, 'costo_unidad' => 10, 'costo_total' => 10, 'moneda' => 'PESOS', 'equipo' => 'JUMBO-3'],
            ],
        ]));

        return $path;
    }

    public function test_import_loads_catalog_opening_balance_and_history_once(): void
    {
        // Material capturado antes aquí con el mismo nombre: se vincula en lugar de duplicarse.
        $local = Part::create(['name' => 'Guante de carnaza', 'clave' => 'GUA-01', 'unit_cost' => 50, 'active' => true]);
        $path = $this->file();

        $this->artisan('sisad:importar-almacen', ['archivo' => $path])->expectsOutputToContain('Simulación')->assertSuccessful();
        $this->assertSame(1, Part::count());

        $this->artisan('sisad:importar-almacen', ['archivo' => $path, '--aplicar' => true])
            ->expectsOutputToContain('2 materiales con existencia')->assertSuccessful();

        $this->assertSame(4, Part::count());
        $this->assertSame('GUANTE', $local->fresh()->legacy_code);
        $this->assertSame('GUA-01', $local->fresh()->clave);
        $twin = Part::where('legacy_code', 'DADO916B')->firstOrFail();
        $this->assertSame(['Clave SISAD DADO916B'], $twin->characteristics);
        $this->assertSame('PZA', $twin->unit);
        $this->assertSame('MXN', $twin->currency);

        $entry = WarehouseEntry::where('entry_type', SisadImportWarehouse::OPENING_TYPE)->firstOrFail();
        $this->assertSame($this->costCenter->id, $entry->cost_center_id);
        $this->assertSame('2026-12-09', $entry->entry_date->toDateString());
        $this->assertSame([5.0, 3.0], $entry->materials()->orderBy('id')->pluck('quantity')->map(fn ($q) => (float) $q)->all());
        $this->assertSame(1, WarehouseLocation::where('cost_center_id', $this->costCenter->id)->where('normalized_name', '10-f')->count());

        $this->assertSame(2, LegacyWarehouseMovement::count());
        $this->assertNull(LegacyWarehouseMovement::where('type', 'salida')->value('part_id'));

        // Repetir no duplica catálogo, saldo ni historial.
        $this->artisan('sisad:importar-almacen', ['archivo' => $path, '--aplicar' => true])
            ->expectsOutputToContain('ya estaba cargado')->assertSuccessful();
        $this->assertSame(4, Part::count());
        $this->assertSame(1, WarehouseEntry::where('entry_type', SisadImportWarehouse::OPENING_TYPE)->count());
        $this->assertSame(2, LegacyWarehouseMovement::count());

        // El inventario del almacén muestra la existencia cargada.
        $user = User::create([
            'name' => 'Almacenista', 'username' => 'almacenista', 'password' => 'secret',
            'role' => 'admin', 'department' => 'almacen', 'active' => true,
        ]);
        $user->costCenters()->sync([$this->costCenter->id]);
        $this->actingAs($user)->get(route('warehouse.inventory', ['cost_center_id' => $this->costCenter->id]))
            ->assertOk()->assertSee('DADO916');

        $this->actingAs($user)->get(route('warehouse.legacy-history', ['search' => 'JUMBO-3']))
            ->assertOk()->assertSee('SM12260138')->assertDontSee('EM12260104');
        $this->actingAs($user)->get(route('warehouse.legacy-history', ['type' => 'entrada']))
            ->assertOk()->assertSee('EM12260104')->assertDontSee('SM12260138');
    }

    public function test_import_rejects_unknown_cost_center_and_can_skip_opening(): void
    {
        $path = $this->file();

        $this->artisan('sisad:importar-almacen', ['archivo' => $path, '--almacen' => 'NO-EXISTE'])->assertFailed();

        $this->artisan('sisad:importar-almacen', ['archivo' => $path, '--sin-saldo' => true, '--aplicar' => true])->assertSuccessful();
        $this->assertSame(4, Part::count());
        $this->assertSame(0, WarehouseEntry::count());
    }
}
