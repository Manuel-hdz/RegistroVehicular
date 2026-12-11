<?php

namespace Tests\Feature;

use App\Models\FluidDispense;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuelEfficiencyFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_fill_to_fill_rate_and_high_consumption_against_the_family(): void
    {
        $viewer = User::create(['name' => 'Consulta', 'username' => 'consulta', 'password' => 'secret', 'role' => 'user', 'department' => 'mantenimiento',
            'active' => true, 'module_actions' => ['mantenimiento' => ['ver']]]);
        $load = fn (Vehicle $v, string $on, float $liters, ?float $reading) => FluidDispense::create(['vehicle_id' => $v->id, 'product' => 'DIESEL',
            'dispensed_on' => $on, 'quantity' => $liters, 'meter_reading' => $reading]);

        // Tres scoops: 10 L/h, 10 L/h y 15 L/h (50% arriba de la mediana). La primera carga no cuenta.
        foreach (['SC-1' => 100, 'SC-2' => 100, 'SC-3' => 150] as $name => $liters) {
            $v = Vehicle::create(['identifier' => $name, 'family' => 'SCOOP', 'active' => true, 'meter_type' => 'horas']);
            $load($v, '2026-12-01', 999, 1000);
            $load($v, '2026-12-05', $liters / 2, 1005);
            $load($v, '2026-12-09', $liters / 2, 1010);
            $load($v, '2026-12-09', 40, null); // sin lectura: no entra al cálculo
        }
        // Camioneta en km/L: 400 km con 40 L = 10 km/L.
        $pickup = Vehicle::create(['identifier' => 'CLF-1', 'family' => 'CLF', 'active' => true, 'meter_type' => 'km']);
        $load($pickup, '2026-12-02', 30, 50000);
        $load($pickup, '2026-12-08', 40, 50400);

        $this->actingAs($viewer)->get(route('maintenance.fuel-efficiency', ['desde' => '2026-12-01', 'hasta' => '2026-12-10']))->assertOk()
            ->assertSee('10.00 L/h')->assertSee('15.00 L/h')->assertSee('Consumo alto · +50%')->assertSee('10.00 km/L')
            ->assertSee('3 despachos no tienen lectura')->assertSeeInOrder(['SC-3', 'SC-1']);
    }
}
