<?php

namespace Tests\Feature;

use App\Models\ConcretePour;
use App\Models\ProductionBudget;
use App\Models\ProductionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department, array $actions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => $department, 'active' => true, 'module_actions' => $actions ? ['produccion' => $actions] : null]);
    }

    public function test_daily_log_against_budget_and_pours(): void
    {
        $prod = $this->user('prod1', 'produccion', ['ver', 'bitacora', 'colados']);
        $viewer = $this->user('gerente', 'gerencia');
        $this->actingAs($this->user('compras1', 'compras'))->get(route('production.index'))->assertForbidden();
        $this->actingAs($viewer)->post(route('production.store'), [])->assertForbidden();

        $this->actingAs($prod)->post(route('production.budgets.store'), ['destination' => 'colados', 'starts_on' => now()->subDays(5)->toDateString(),
            'ends_on' => now()->addDays(24)->toDateString(), 'volume' => 1000])->assertRedirect();
        $this->actingAs($prod)->post(route('production.store'), ['produced_on' => now()->toDateString(), 'volumes' => ['COLADOS' => 0]])->assertSessionHasErrors('volumes');
        $this->actingAs($prod)->post(route('production.store'), ['produced_on' => now()->toDateString(), 'volumes' => ['COLADOS' => 83, 'ZARPEO MINERA SAUCITO' => 19.5, 'ZARPEO FRESNILLO' => ''],
            'destination_other' => 'obra norte', 'volume_other' => 4.5])->assertRedirect();
        $this->assertSame(3, ProductionLog::count());
        $this->assertSame('OBRA NORTE', ProductionLog::latest('id')->value('destination'));
        $this->actingAs($viewer)->get(route('production.index'))->assertOk()->assertSee('83.0 / 1,000 m³')->assertSee('107.0')->assertDontSee('Capturar producción');

        $this->actingAs($prod)->post(route('pours.store'), ['poured_on' => now()->toDateString(), 'client' => 'Victor de León', 'pour_type' => 'BOMBEO', 'volume' => 30,
            'amount' => 32100, 'with_invoice' => 1, 'paid' => 0])->assertRedirect();
        $pour = ConcretePour::firstOrFail();
        $this->actingAs($viewer)->get(route('pours.index', ['pago' => 'pendiente']))->assertOk()->assertSee('VICTOR DE LEÓN')->assertSee('$32,100.00');
        $this->actingAs($prod)->patch(route('pours.paid', $pour))->assertRedirect();
        $this->assertTrue($pour->fresh()->paid);
    }

    public function test_sisad_import_is_repeatable_and_keeps_local_payment(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pr');
        $pour = ['fecha' => '2016-03-02', 'concepto' => 1, 'cliente' => "SRA. MARTHA MADRID\t", 'colado' => "COL. PLAN DE AYALA\r\n", 'tipo' => 'TIRO DIRECTO',
            'volumen' => 47, 'remision' => '17100-17101-', 'factura' => 'N/A', 'pagado' => 'NO', 'costo' => 41380, 'observaciones' => "CONCRETO 200/20/NT\r\n"];
        file_put_contents($path, json_encode(['type' => 'produccion',
            'logs' => [['destino_id' => 4, 'destino' => 'COLADOS', 'fecha' => '2016-03-02', 'concepto' => 1, 'volumen' => 83, 'observaciones' => '']],
            'budgets' => [['id' => 24, 'destino' => 'COLADOS', 'inicio' => '2016-02-26', 'fin' => '2016-03-25', 'volumen' => 1000]],
            'pours' => [$pour, $pour],
        ]));

        $this->artisan('sisad:importar-produccion', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, ConcretePour::count());
        $this->artisan('sisad:importar-produccion', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        ConcretePour::first()->update(['paid' => true]);
        $this->artisan('sisad:importar-produccion', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $this->assertSame(2, ConcretePour::count(), 'Dos colados idénticos en SISAD siguen siendo dos.');
        $first = ConcretePour::orderBy('id')->first();
        $this->assertTrue($first->paid);
        $this->assertSame(['COL. PLAN DE AYALA', 'CONCRETO 200/20/NT', 'SRA. MARTHA MADRID', '17100-17101'], [$first->location, $first->mix, $first->client, $first->delivery_notes]);
        $this->assertSame(1, ProductionLog::count());
        $this->assertSame(1, ProductionBudget::count());
    }
}
