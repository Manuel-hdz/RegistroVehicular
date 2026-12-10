<?php

namespace Tests\Feature;

use App\Models\TopographyEstimate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopographyEstimateFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_is_repeatable_and_history_is_filtered(): void
    {
        $row = fn (array $o) => array_merge(['id' => 'EST1014037', 'fecha' => '2014-09-10', 'quincena' => '1 OCTUBRE 2014', 'cantidad' => 6.5, 't_cambio' => 13.3789,
            'total_mn' => 23177.44, 'total_usd' => 24827.02, 'importe' => 48004.46, 'obra' => 'F-560-7615-E-SCR', 'tipo_obra' => 'FRENTE', 'categoria' => 'COSTOS',
            'seccion' => '5X4', 'unidad' => 'M.L.'], $o);
        $path = tempnam(sys_get_temp_dir(), 'topo');
        file_put_contents($path, json_encode(['type' => 'topografia', 'estimates' => [
            $row([]), $row(['id' => 'EST0313001', 'fecha' => '2013-03-01', 'obra' => 'nicho 12', 'importe' => 1000]), $row(['id' => 'EST0000001', 'fecha' => '0000-00-00']),
        ]]));
        $this->artisan('sisad:importar-topografia', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, TopographyEstimate::count());
        $this->artisan('sisad:importar-topografia', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-topografia', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);
        $this->assertSame(2, TopographyEstimate::count());

        $dev = User::create(['name' => 'Dev', 'username' => 'dev1', 'password' => 'secret', 'role' => 'user', 'department' => 'desarrollo', 'active' => true,
            'module_actions' => ['desarrollo' => ['ver']]]);
        $this->actingAs($dev)->get(route('mine.estimates', ['anio' => 2014]))->assertOk()->assertSee('F-560-7615-E-SCR')->assertSee('48,004.46')->assertDontSee('NICHO 12');
        $this->actingAs($dev)->get(route('mine.estimates', ['obra' => 'nicho']))->assertOk()->assertSee('NICHO 12')->assertDontSee('F-560-7615-E-SCR');
        $compras = User::create(['name' => 'C', 'username' => 'c1', 'password' => 'secret', 'role' => 'user', 'department' => 'compras', 'active' => true]);
        $this->actingAs($compras)->get(route('mine.estimates'))->assertForbidden();
    }
}
