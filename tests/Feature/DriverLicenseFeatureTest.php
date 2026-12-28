<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverLicenseFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_captured_in_personnel_updates_drivers_and_alerts(): void
    {
        $admin = User::create(['name' => 'Admin RRHH', 'username' => 'admin-rrhh', 'password' => 'secret', 'role' => 'admin', 'department' => 'rrhh', 'active' => true]);
        $base = ['employee_number' => '501', 'first_name' => 'JUAN', 'last_name' => 'PEREZ', 'active' => '1'];

        $this->actingAs($admin)->post(route('personnel.store'), $base + ['driver_license' => 'C'])->assertSessionHasErrors('driver_license_expires_at');
        $this->actingAs($admin)->post(route('personnel.store'), $base + ['driver_license' => 'C', 'driver_license_expires_at' => today()->addDays(10)->toDateString()])->assertRedirect();
        $juan = Personnel::where('employee_number', '501')->firstOrFail();
        $driver = $juan->drivers()->firstOrFail();
        $this->assertSame(['C', true, 'JUAN PEREZ'], [$driver->license, $driver->active, $driver->name]);

        $ana = Personnel::create(['employee_number' => '502', 'first_name' => 'ANA', 'last_name' => 'LOPEZ', 'active' => true]);
        $ana->syncDriverLicense('B', today()->subDay()->toDateString());
        Driver::create(['name' => 'SIN ALERTA', 'license' => 'A', 'license_expires_at' => today()->addYear(), 'active' => true]);
        $this->assertSame(['overdue' => 1, 'missing' => 0, 'upcoming' => 1], Driver::licenseAlerts());

        $this->actingAs($admin)->get(route('personnel.index'))->assertOk()->assertSee('licencia de conducir próxima a vencer')->assertSee('vencida');
        $this->actingAs($admin)->get(route('drivers.index', ['licencia' => 'alerta']))->assertOk()
            ->assertSee('JUAN PEREZ')->assertSee('ANA LOPEZ')->assertDontSee('SIN ALERTA');

        // Renovar desde el expediente actualiza el mismo conductor; dar de baja al colaborador lo desactiva.
        $this->actingAs($admin)->put(route('personnel.update', $juan), $base + ['driver_license' => 'C', 'driver_license_expires_at' => today()->addYears(3)->toDateString()])->assertRedirect();
        $this->assertSame(1, $juan->drivers()->count());
        $this->assertSame('vigente', $driver->refresh()->licenseStatus());
        $this->actingAs($admin)->patch(route('personnel.deactivate', $juan))->assertRedirect();
        $this->assertFalse($driver->refresh()->active);

        // Sin tipo de licencia deja de ser conductor activo; un formulario que no trae la licencia no toca al conductor.
        $this->actingAs($admin)->put(route('personnel.update', $ana), ['employee_number' => '502', 'first_name' => 'ANA', 'last_name' => 'LOPEZ', 'active' => '1'])->assertRedirect();
        $this->assertTrue($ana->drivers()->first()->active);
        $this->actingAs($admin)->put(route('personnel.update', $ana), ['employee_number' => '502', 'first_name' => 'ANA', 'last_name' => 'LOPEZ', 'active' => '1', 'driver_license' => ''])->assertRedirect();
        $this->assertFalse($ana->drivers()->first()->active);
    }

    public function test_active_personnel_can_be_added_as_temporary_drivers_until_their_license_is_captured(): void
    {
        $admin = User::create(['name' => 'Admin RRHH', 'username' => 'admin-rrhh', 'password' => 'secret', 'role' => 'admin', 'department' => 'rrhh', 'active' => true]);
        $luis = Personnel::create(['employee_number' => '601', 'first_name' => 'LUIS', 'last_name' => 'RUIZ', 'cost_control_name' => 'MINA', 'active' => true]);
        Personnel::create(['employee_number' => '602', 'first_name' => 'EVA', 'last_name' => 'DE BAJA', 'cost_control_name' => 'MINA', 'active' => false]);
        Personnel::create(['employee_number' => '603', 'first_name' => 'IVAN', 'last_name' => 'OFICINA', 'cost_control_name' => 'MATRIZ', 'active' => true]);
        Personnel::create(['employee_number' => '604', 'first_name' => 'SARA', 'last_name' => 'LICENCIA', 'cost_control_name' => 'MINA', 'active' => true])
            ->syncDriverLicense('C', today()->addYear()->toDateString());

        $this->artisan('conductores:alta-temporal')->assertSuccessful();
        $this->assertSame(1, Driver::count());
        $this->artisan('conductores:alta-temporal', ['--sin' => ['MATRIZ'], '--aplicar' => true])->assertSuccessful();
        $this->artisan('conductores:alta-temporal', ['--sin' => ['MATRIZ'], '--aplicar' => true])->assertSuccessful();
        $this->assertSame(['LUIS RUIZ', 'SARA LICENCIA'], Driver::orderBy('name')->pluck('name')->all());

        $this->actingAs($admin)->get(route('movements.create'))->assertOk()->assertSee('LUIS RUIZ (falta registro de licencia)')->assertDontSee('SARA LICENCIA (');
        $this->assertSame(1, Driver::licenseAlerts()['missing']);
        $this->actingAs($admin)->get(route('drivers.index'))->assertOk()->assertSee('Falta registrar la licencia');
        $this->actingAs($admin)->get(route('personnel.index'))->assertOk()->assertSee('Falta registrar la licencia');
        $listed = $this->actingAs($admin)->get(route('drivers.index', ['licencia' => 'falta']))->assertOk()->viewData('drivers');
        $this->assertSame(['LUIS RUIZ'], $listed->pluck('name')->all());

        // Guardar el expediente con la licencia vacía no lo desactiva; al capturarla deja de ser temporal.
        $form = ['employee_number' => '601', 'first_name' => 'LUIS', 'last_name' => 'RUIZ', 'active' => '1'];
        $this->actingAs($admin)->put(route('personnel.update', $luis), $form + ['driver_license' => ''])->assertSessionHasNoErrors();
        $this->assertTrue($luis->drivers()->sole()->active);
        $this->actingAs($admin)->put(route('personnel.update', $luis), $form + ['driver_license' => 'B', 'driver_license_expires_at' => today()->addYear()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('B', $luis->drivers()->sole()->license);
        $this->assertSame(0, Driver::licenseAlerts()['missing']);
    }

    public function test_driver_with_expired_license_cannot_leave_with_a_vehicle(): void
    {
        $user = User::create(['name' => 'Caseta', 'username' => 'caseta', 'password' => 'secret', 'role' => 'admin', 'department' => 'almacen', 'active' => true]);
        $vehicle = \App\Models\Vehicle::create(['plate' => 'LIC-1', 'identifier' => 'Unidad L1', 'active' => true]);
        $expired = Driver::create(['name' => 'LICENCIA VENCIDA', 'license' => 'C', 'license_expires_at' => today()->subDay(), 'active' => true]);
        $payload = ['vehicle_id' => $vehicle->id, 'odometer_out' => 1000, 'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s')];

        $this->actingAs($user)->get(route('movements.create'))->assertOk()->assertSee('LICENCIA VENCIDA (licencia vencida)');
        $this->actingAs($user)->post(route('movements.store'), $payload + ['driver_id' => $expired->id])->assertSessionHasErrors('driver_id');
        $this->assertSame(0, \App\Models\Movement::count());

        // Una salida registrada con fecha anterior al vencimiento sí procede.
        $this->actingAs($user)->post(route('movements.store'), ['driver_id' => $expired->id, 'departed_at' => today()->subDays(2)->format('Y-m-d 08:00:00')] + $payload)
            ->assertRedirect(route('movements.index'));
        $this->assertSame(1, \App\Models\Movement::count());
    }
}
