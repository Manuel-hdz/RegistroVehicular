<?php

namespace Tests\Feature;

use App\Models\FluidDispense;
use App\Models\Personnel;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FluidDispenseFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_capture_totals_and_equipment_summary(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $dispatcher = $this->user('despacho', ['ver', 'combustible']);
        $vehicle = Vehicle::create(['identifier' => 'TRP002', 'active' => true]);

        $this->actingAs($viewer)->post(route('fluids.store'), ['vehicle_id' => $vehicle->id])->assertForbidden();
        $this->actingAs($dispatcher)->post(route('fluids.store'), ['vehicle_id' => $vehicle->id, 'product' => ' diesel ', 'quantity' => 120.5,
            'unit_cost' => 24, 'dispensed_on' => now()->toDateString(), 'meter_reading' => 1200])->assertRedirect();
        $this->actingAs($dispatcher)->post(route('fluids.store'), ['vehicle_id' => $vehicle->id, 'product' => 'DIESEL', 'quantity' => 79.5,
            'dispensed_on' => now()->toDateString()])->assertRedirect();
        $this->actingAs($dispatcher)->post(route('fluids.store'), ['vehicle_id' => $vehicle->id, 'product' => 'DIESEL', 'quantity' => 0,
            'dispensed_on' => now()->addDay()->toDateString()])->assertSessionHasErrors(['quantity', 'dispensed_on']);

        $this->assertSame('TRP002', FluidDispense::first()->equipment_code);
        $this->actingAs($viewer)->get(route('fluids.index'))->assertOk()->assertSee('200.0 L')->assertSee('$2,892.00')->assertDontSee('Registrar despacho');
        $this->actingAs($viewer)->get(route('service-orders.equipment', $vehicle))->assertOk()->assertSee('Combustible y lubricantes')->assertSee('200.0 L');

        $this->actingAs($dispatcher)->delete(route('fluids.destroy', FluidDispense::first()))->assertRedirect();
        $this->assertSame(1, FluidDispense::count());
    }

    public function test_sisad_import_maps_equipment_and_responsible_and_is_repeatable(): void
    {
        $vehicle = Vehicle::create(['identifier' => 'CLF009', 'active' => true]);
        Personnel::create(['employee_number' => '77', 'first_name' => 'Carlos', 'last_name' => 'Gómez', 'rfc' => 'CAGC730614HA5', 'active' => true]);
        $path = tempnam(sys_get_temp_dir(), 'fu');
        file_put_contents($path, json_encode(['type' => 'combustible', 'dispenses' => [
            ['id' => 'BITGAS1116011', 'equipo' => 'clf009', 'producto' => 'GASOLINA', 'fecha' => '2016-11-12', 'turno' => null, 'litros' => 60.1,
                'lectura' => 252569, 'costo_litro' => 13.98, 'vale' => '53586', 'responsable' => null, 'rfc' => 'CAGC730614HA5', 'notas' => null],
            ['id' => 'ACE6134', 'equipo' => 'CVT004', 'producto' => 'DIESEL', 'fecha' => '2016-01-27', 'turno' => 'PRIMERA', 'litros' => 176.01,
                'lectura' => 40110, 'costo_litro' => null, 'vale' => null, 'responsable' => 'MIGUEL FLORES', 'rfc' => null, 'notas' => null],
        ]]));

        $this->artisan('sisad:importar-combustible', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, FluidDispense::count());
        $this->artisan('sisad:importar-combustible', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-combustible', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $this->assertSame(2, FluidDispense::count());
        $gas = FluidDispense::where('legacy_id', 'BITGAS1116011')->first();
        $this->assertSame($vehicle->id, $gas->vehicle_id);
        $this->assertSame('Carlos Gómez', $gas->responsible);
        $this->assertSame('TURNO DE PRIMERA', FluidDispense::where('legacy_id', 'ACE6134')->value('shift'));

        $admin = $this->user('jefe', ['ver', 'combustible']);
        $this->actingAs($admin)->delete(route('fluids.destroy', $gas))->assertForbidden();
    }

    public function test_fuel_for_metered_equipment_requires_the_reading(): void
    {
        $dispatcher = $this->user('despacho', ['ver', 'combustible']);
        $scoop = Vehicle::create(['identifier' => 'SCP001', 'active' => true, 'meter_type' => 'horas']);
        $load = ['vehicle_id' => $scoop->id, 'quantity' => 80, 'dispensed_on' => now()->toDateString()];

        $this->actingAs($dispatcher)->post(route('fluids.store'), $load + ['product' => ' diesel '])->assertSessionHasErrors('meter_reading');
        $this->actingAs($dispatcher)->post(route('fluids.store'), $load + ['product' => 'DIESEL', 'meter_reading' => 1520])->assertRedirect()->assertSessionHasNoErrors();
        // Los lubricantes no la piden.
        $this->actingAs($dispatcher)->post(route('fluids.store'), $load + ['product' => 'GRASA'])->assertSessionHasNoErrors();
        $this->assertSame(2, FluidDispense::count());
    }
}
