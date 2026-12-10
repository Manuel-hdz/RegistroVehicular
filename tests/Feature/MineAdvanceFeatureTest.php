<?php

namespace Tests\Feature;

use App\Models\MineAdvance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MineAdvanceFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department, array $actions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => $department, 'active' => true, 'module_actions' => $actions ? ['desarrollo' => $actions] : null]);
    }

    public function test_advance_with_explosives_and_totals(): void
    {
        $dev = $this->user('dev1', 'desarrollo', ['ver', 'capturar']);
        $this->actingAs($this->user('compras1', 'compras'))->get(route('mine.index'))->assertForbidden();
        $this->actingAs($this->user('gerente', 'gerencia'))->get(route('mine.create'))->assertForbidden();

        $payload = ['advanced_on' => now()->toDateString(), 'shift' => 'TURNO DE TERCERA', 'client' => 'peñoles plc', 'work' => 'rampa 460', 'advance' => 3.5, 'shots' => 1,
            'explosives' => [['product' => 'mexamon', 'quantity' => 38], ['product' => 'T-1', 'quantity' => 16], ['product' => '', 'quantity' => 5]]];
        $this->actingAs($dev)->post(route('mine.store'), $payload)->assertRedirect();
        $this->actingAs($dev)->post(route('mine.store'), ['explosives' => [['product' => 'MEXAMON', 'quantity' => 12]]] + $payload)->assertRedirect();

        $advance = MineAdvance::with('explosives')->firstOrFail();
        $this->assertSame('BAV'.now()->format('my').'001', $advance->folio);
        $this->assertSame(['MEXAMON' => 'KG', 'T-1' => 'PIEZA'], $advance->explosives->pluck('unit', 'product')->all());
        $this->assertSame('RAMPA 460', $advance->work);

        $this->actingAs($dev)->get(route('mine.index'))->assertOk()->assertSee('7.0 m')->assertSee('50.0 kg')->assertSee('RAMPA 460');
        $this->actingAs($dev)->put(route('mine.update', $advance), ['advance' => 4] + $payload)->assertRedirect();
        $this->assertSame(4.0, $advance->fresh()->advance);
    }

    public function test_sisad_import_is_repeatable(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'mn');
        file_put_contents($path, json_encode(['type' => 'desarrollo',
            'advances' => [
                ['id' => 'BAV1214236', 'fecha' => '2014-12-28', 'machote' => 2, 'avance' => 1.8, 'observaciones' => '', 'cliente' => 'PEÑOLES PLC', 'area' => 'SAN ALBERTO',
                    'bloque' => 'SAN ALBERTO', 'obra' => 'CALLE (4) POLVORíN 695', 'turno_voladura' => 'TERCERA', 'disparos' => 0, 'longitud' => 14, 'turno_jumbo' => 'SEGUNDA', 'barrenos' => 50, 'anclas' => 14],
                ['id' => 'BAV0000001', 'fecha' => '0000-00-00', 'machote' => 1, 'avance' => 1, 'observaciones' => '', 'cliente' => null, 'area' => null, 'bloque' => null, 'obra' => null,
                    'turno_voladura' => null, 'disparos' => null, 'longitud' => null, 'turno_jumbo' => null, 'barrenos' => null, 'anclas' => null],
            ],
            'explosives' => [['avance' => 'BAV1214236', 'nombre' => 'MEXAMON', 'medida' => 'KG', 'cantidad' => 38]],
        ]));

        $this->artisan('sisad:importar-desarrollo', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, MineAdvance::count());
        $this->artisan('sisad:importar-desarrollo', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-desarrollo', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $advance = MineAdvance::with('explosives')->sole();
        $this->assertSame(['TURNO DE TERCERA', 'CALLE (4) POLVORÍN 695', 50], [$advance->shift, $advance->work, $advance->holes_drilled]);
        $this->assertSame(1, $advance->explosives->count());
    }
}
