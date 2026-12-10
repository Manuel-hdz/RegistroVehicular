<?php

namespace Tests\Feature;

use App\Models\ItConsumable;
use App\Models\ItConsumableMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItConsumableFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'admin',
            'department' => $department, 'active' => true]);
    }

    public function test_stock_moves_and_cannot_go_negative(): void
    {
        $it = $this->user('sistemas1', 'sistemas');
        $this->actingAs($this->user('compras1', 'compras'))->get(route('it-consumables.index'))->assertForbidden();

        $this->actingAs($it)->post(route('it-consumables.store'), ['description' => 'hp 85a', 'type' => 'toner', 'color' => 'negro'])->assertRedirect();
        $toner = ItConsumable::firstOrFail();
        $this->assertSame('HP 85A', $toner->description);

        $move = fn (array $data) => $this->actingAs($it)->post(route('it-consumables.move'), $data + ['it_consumable_id' => $toner->id, 'moved_on' => now()->toDateString()]);
        $move(['direction' => 'entrada', 'quantity' => 3])->assertSessionHasNoErrors();
        $move(['direction' => 'salida', 'quantity' => 1])->assertSessionHasErrors('department');
        $move(['direction' => 'salida', 'quantity' => 2, 'department' => 'compras', 'employee' => 'Luis'])->assertSessionHasNoErrors();
        $move(['direction' => 'salida', 'quantity' => 2, 'department' => 'COMPRAS'])->assertSessionHasErrors('quantity');

        $this->assertSame(1, $toner->fresh()->stock);
        $this->assertSame(2, ItConsumableMovement::count());
        $this->actingAs($it)->get(route('it-consumables.index'))->assertOk()->assertSee('HP 85A')->assertSee('COMPRAS');
    }

    public function test_sisad_import_is_repeatable(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'ic');
        file_put_contents($path, json_encode(['type' => 'consumibles',
            'consumables' => [['id' => 'CONS0001', 'descripcion' => 'HP 85A', 'tipo' => 'TONER', 'color' => 'NEGRO', 'impresora' => 'HP P1102', 'cantidad' => 4]],
            'movements' => [
                ['id' => 'BIT0001', 'consumible' => 'CONS0001', 'fecha' => '2020-09-23', 'tipo' => 'S', 'departamento' => 'COMPRAS', 'empleado' => 'LUIS  DAVALOS', 'cantidad' => 1],
                ['id' => 'BIT0002', 'consumible' => 'CONS9999', 'fecha' => '2020-09-23', 'tipo' => 'E', 'departamento' => 'SISTEMAS', 'empleado' => 'X', 'cantidad' => 1],
            ]]));

        $this->artisan('sisad:importar-consumibles', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, ItConsumable::count());
        $this->artisan('sisad:importar-consumibles', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-consumibles', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $this->assertSame(4, ItConsumable::where('legacy_id', 'CONS0001')->value('stock'));
        $this->assertSame(1, ItConsumableMovement::count());
        $this->assertSame('LUIS DAVALOS', ItConsumableMovement::value('employee'));
    }
}
