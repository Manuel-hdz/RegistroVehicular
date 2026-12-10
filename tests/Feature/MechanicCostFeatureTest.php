<?php

namespace Tests\Feature;

use App\Models\Mechanic;
use App\Models\Personnel;
use App\Models\Repair;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MechanicCostFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_sync_from_hr_and_hourly_cost_from_salary(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $chief = $this->user('jefe', ['ver', 'mecanicos', 'reparaciones']);
        $ana = Personnel::create(['employee_number' => '10', 'first_name' => 'Ana', 'last_name' => 'Ruiz', 'position' => 'MECANICO', 'daily_salary' => 600, 'workday_hours' => 12, 'active' => true]);
        $leo = Personnel::create(['employee_number' => '11', 'first_name' => 'Leo', 'last_name' => 'Paz', 'position' => 'Ayudante de mecánico', 'daily_salary' => 400, 'active' => true]);
        Personnel::create(['employee_number' => '12', 'first_name' => 'Otro', 'last_name' => 'Puesto', 'position' => 'OPERADOR', 'daily_salary' => 500, 'active' => true]);
        $gone = Personnel::create(['employee_number' => '13', 'first_name' => 'Baja', 'last_name' => 'RH', 'position' => 'MECANICO', 'daily_salary' => 500, 'active' => true]);
        $manual = Mechanic::create(['name' => 'Externo', 'daily_salary' => 800, 'active' => true]); // sin RH: usa su sueldo capturado

        $this->actingAs($viewer)->post(route('mechanics.sync'))->assertForbidden();
        $this->actingAs($chief)->get(route('mechanics.index'))->assertOk()->assertSee('3 por agregar');
        $this->actingAs($chief)->post(route('mechanics.sync'))->assertRedirect()->assertSessionHas('status', 'Lista actualizada con RH: 3 alta(s), 0 baja(s).');

        $gone->update(['active' => false]);
        $this->actingAs($chief)->post(route('mechanics.sync'))->assertSessionHas('status', 'Lista actualizada con RH: 0 alta(s), 1 baja(s).');
        $this->assertSame(4, Mechanic::count());
        $this->assertFalse(Mechanic::where('personnel_id', $gone->id)->value('active'));

        $anaMechanic = Mechanic::where('personnel_id', $ana->id)->firstOrFail();
        $this->assertSame(50.0, $anaMechanic->hourlyCost()); // 600 / 12 h
        $this->assertSame(50.0, Mechanic::where('personnel_id', $leo->id)->firstOrFail()->hourlyCost()); // 400 / 8 h (sin jornada en RH)
        $this->assertSame(100.0, $manual->hourlyCost()); // 800 / 8 h

        $this->actingAs($viewer)->get(route('mechanics.index'))->assertOk()->assertSee('$50.00')->assertSee('12 h')->assertSee('de RH')
            ->assertDontSee('Actualizar desde RH');

        // La reparación guarda el costo por hora del día: un aumento después no la cambia.
        $vehicle = Vehicle::create(['identifier' => 'CLF1', 'availability' => 'available', 'active' => true]);
        $this->actingAs($chief)->post(route('repairs.store'), ['vehicle_id' => $vehicle->id, 'type' => 'correctivo', 'started_at' => now()->format('Y-m-d H:i'),
            'mechanics' => [['id' => $anaMechanic->id, 'hours' => 3]]])->assertRedirect();
        $ana->update(['daily_salary' => 1200]);
        $this->assertSame(100.0, $anaMechanic->refresh()->hourlyCost());
        $this->assertSame(150.0, Repair::with('mechanics.personnel')->firstOrFail()->laborCost());
    }
}
