<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Movement;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_departure_form_lists_active_vehicles_and_drivers(): void
    {
        $user = User::create([
            'name' => 'Usuario Formulario',
            'username' => 'usuario-formulario',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'almacen',
            'active' => true,
        ]);

        $activeVehicle = Vehicle::create([
            'plate' => 'ACT-100',
            'identifier' => 'Unidad Activa',
            'active' => true,
        ]);
        Vehicle::create([
            'plate' => 'INA-100',
            'identifier' => 'Unidad Inactiva',
            'active' => false,
        ]);

        $activeDriver = Driver::create([
            'name' => 'Conductor Activo',
            'active' => true,
        ]);
        Driver::create([
            'name' => 'Conductor Inactivo',
            'active' => false,
        ]);

        $response = $this->actingAs($user)->get(route('movements.create'));

        $response
            ->assertOk()
            ->assertSee('name="vehicle_id"', false)
            ->assertSee('value="'.$activeVehicle->id.'"', false)
            ->assertSee('Unidad Activa')
            ->assertDontSee('Unidad Inactiva')
            ->assertSee('name="driver_id"', false)
            ->assertSee('value="'.$activeDriver->id.'"', false)
            ->assertSee('Conductor Activo')
            ->assertDontSee('Conductor Inactivo');
    }

    public function test_user_role_can_register_departure_without_guard_foreign_key_conflict(): void
    {
        $user = User::create([
            'name' => 'Usuario Operativo',
            'username' => 'usuario-operativo',
            'password' => 'secret',
            'role' => 'user',
            'department' => 'almacen',
            'active' => true,
        ]);

        $vehicle = Vehicle::create([
            'plate' => 'USR-100',
            'identifier' => 'Unidad U100',
            'active' => true,
        ]);

        $driver = Driver::create([
            'name' => 'Conductor Uno',
            'active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('movements.store'), [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'odometer_out' => 1000,
            'fuel_out_base' => '1/2',
            'fuel_out_dir' => 'exact',
            'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s'),
            'destination' => 'Patio principal',
            'notes_out' => 'Salida normal',
        ]);

        $response->assertRedirect(route('movements.index'));

        $movement = Movement::firstOrFail();
        $this->assertNull($movement->guard_out_id);
        $this->assertSame('open', $movement->status);
    }

    public function test_admin_role_keeps_guard_id_when_registering_departure(): void
    {
        $admin = User::create([
            'name' => 'Admin Operativo',
            'username' => 'admin-operativo',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'almacen',
            'active' => true,
        ]);

        $vehicle = Vehicle::create([
            'plate' => 'ADM-100',
            'identifier' => 'Unidad A100',
            'active' => true,
        ]);

        $driver = Driver::create([
            'name' => 'Conductor Dos',
            'active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('movements.store'), [
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'odometer_out' => 2000,
            'fuel_out_base' => '3/4',
            'fuel_out_dir' => 'exact',
            'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s'),
            'destination' => 'Planta',
            'notes_out' => 'Salida admin',
        ]);

        $response->assertRedirect(route('movements.index'));

        $movement = Movement::firstOrFail();
        $this->assertSame($admin->id, $movement->guard_out_id);
    }

    public function test_guard_lands_on_movements_sees_only_vehicle_menu_and_is_recorded_as_guard(): void
    {
        $guard = User::create(['name' => 'Vigilante Uno', 'username' => 'vigilante1', 'password' => 'secret', 'role' => 'user', 'department' => 'Vigilancia', 'active' => true]);
        $this->assertTrue($guard->isGuard());

        $this->post(route('login.post'), ['username' => 'vigilante1', 'password' => 'secret'])->assertRedirect(route('movements.index'));
        $menu = collect(\App\Support\Navigation::for($guard))->pluck('items')->flatten(1)->pluck('route')->all();
        $this->assertSame(['movements.create', 'vehicle-arrivals.create', 'movements.index', 'movements.shift-report', 'tickets.index', 'tutorials.index'], $menu);

        $vehicle = Vehicle::create(['plate' => 'VIG-1', 'identifier' => 'Unidad V1', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Dos', 'active' => true]);
        $this->actingAs($guard)->post(route('movements.store'), ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 500,
            'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s'), 'destination' => 'Mina'])
            ->assertRedirect(route('movements.index'));
        $this->assertSame($guard->id, Movement::firstOrFail()->guard_out_id);
    }

    public function test_departure_blocks_vehicle_or_driver_already_out_unavailable_vehicle_and_lower_odometer(): void
    {
        $guard = User::create(['name' => 'Vigilante Dos', 'username' => 'vigilante2', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $v1 = Vehicle::create(['plate' => 'VAL-1', 'identifier' => 'Unidad A', 'active' => true]);
        $v2 = Vehicle::create(['plate' => 'VAL-2', 'identifier' => 'Unidad B', 'active' => true]);
        $v3 = Vehicle::create(['plate' => 'VAL-3', 'identifier' => 'Unidad C', 'active' => true, 'availability' => 'unavailable', 'maintenance_note' => 'Falla de frenos']);
        $d1 = Driver::create(['name' => 'Conductor A', 'active' => true]);
        $d2 = Driver::create(['name' => 'Conductor B', 'active' => true]);
        $out = fn (Vehicle $v, Driver $d, int $km) => $this->actingAs($guard)->post(route('movements.store'), ['vehicle_id' => $v->id, 'driver_id' => $d->id,
            'odometer_out' => $km, 'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s')]);

        $out($v1, $d1, 1000)->assertRedirect(route('movements.index'));
        $out($v1, $d2, 1000)->assertSessionHasErrors(['vehicle_id' => 'Unidad A ya está fuera; registra primero su entrada.']);
        $out($v2, $d1, 500)->assertSessionHasErrors(['driver_id' => 'Conductor A ya va en Unidad A; registra primero esa entrada.']);
        $out($v3, $d2, 10)->assertSessionHasErrors('vehicle_id');

        $this->actingAs($guard)->put(route('movements.checkin', Movement::firstOrFail()), ['odometer_in' => 1200, 'fuel_in_base' => '1/4', 'fuel_in_dir' => 'exact',
            'arrived_at' => now()->addHour()->format('Y-m-d H:i:s')])->assertRedirect();
        $this->assertSame(1200.0, \App\Models\MeterReading::where('vehicle_id', $v1->id)->value('reading'));
        $out($v1, $d2, 1100)->assertSessionHasErrors('odometer_out');
        $out($v1, $d2, 1200)->assertRedirect(route('movements.index'));
        $this->assertSame(2, Movement::count());

        // Una lectura capturada en el preventivo también cuenta como último kilometraje.
        \App\Models\MeterReading::create(['vehicle_id' => $v2->id, 'read_on' => now()->toDateString(), 'reading' => 5000]);
        $out($v2, $d1, 4000)->assertSessionHasErrors('odometer_out');
        $this->actingAs($guard)->get(route('movements.create'))->assertOk()->assertSee('data-odometer="5000"', false);
        // Las unidades por horas no reciben lectura del odómetro.
        $hours = Vehicle::create(['plate' => 'VAL-H', 'identifier' => 'Scoop H', 'active' => true, 'meter_type' => 'horas']);
        $out($hours, $d1, 10)->assertRedirect(route('movements.index'));
        $this->actingAs($guard)->put(route('movements.checkin', Movement::where('vehicle_id', $hours->id)->firstOrFail()), ['odometer_in' => 20, 'fuel_in_base' => '1/4',
            'fuel_in_dir' => 'exact', 'arrived_at' => now()->addHour()->format('Y-m-d H:i:s')])->assertRedirect();
        $this->assertFalse(\App\Models\MeterReading::where('vehicle_id', $hours->id)->exists());
    }

    public function test_movements_page_flags_vehicles_out_longer_than_the_limit(): void
    {
        $guard = User::create(['name' => 'Vigilante Tres', 'username' => 'vigilante3', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $late = Vehicle::create(['plate' => 'OUT-1', 'identifier' => 'Pickup Tarde', 'active' => true]);
        $fine = Vehicle::create(['plate' => 'OUT-2', 'identifier' => 'Pickup Bien', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Tarde', 'active' => true]);
        $other = Driver::create(['name' => 'Conductor Bien', 'active' => true]);
        foreach ([[$late, $driver, 15], [$fine, $other, 2]] as [$v, $d, $hours]) {
            Movement::create(['vehicle_id' => $v->id, 'driver_id' => $d->id, 'odometer_out' => 100, 'fuel_out' => 50, 'departed_at' => now()->subHours($hours), 'status' => 'open']);
        }

        $this->actingAs($guard)->get(route('movements.index'))->assertOk()
            ->assertSee('1 unidad(es) con más de 12 h fuera:')
            ->assertSee('Pickup Tarde (Conductor Tarde, 15 h)')
            ->assertSee('15 h fuera')
            ->assertDontSee('>2 h fuera', false);
    }

    public function test_expired_insurance_blocks_departure_and_expiring_documents_are_listed(): void
    {
        $guard = User::create(['name' => 'Vigilante Cuatro', 'username' => 'vigilante4', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $expired = Vehicle::create(['plate' => 'DOC-1', 'identifier' => 'Pickup Vencida', 'active' => true, 'insurance_expires_at' => today()->subDay()]);
        $soon = Vehicle::create(['plate' => 'DOC-2', 'identifier' => 'Pickup Pronto', 'active' => true, 'insurance_expires_at' => today()->addYear(), 'verification_expires_at' => today()->addDays(10)]);
        Vehicle::create(['plate' => 'DOC-3', 'identifier' => 'Pickup Al Dia', 'active' => true, 'insurance_expires_at' => today()->addYear()]);
        $driver = Driver::create(['name' => 'Conductor Docs', 'active' => true]);
        $out = fn (Vehicle $v) => $this->actingAs($guard)->post(route('movements.store'), ['vehicle_id' => $v->id, 'driver_id' => $driver->id,
            'odometer_out' => 100, 'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s')]);

        $out($expired)->assertSessionHasErrors(['vehicle_id' => 'La póliza de seguro de Pickup Vencida venció el '.today()->subDay()->format('d/m/Y').'. Actualízala en Vehículos.']);
        $out($soon)->assertRedirect(route('movements.index'));

        $this->actingAs($guard)->get(route('movements.index'))->assertOk()
            ->assertSee('Pickup Vencida — Póliza venció el')
            ->assertSee('Pickup Pronto — Verificación vence el '.today()->addDays(10)->format('d/m/Y'))
            ->assertDontSee('Pickup Al Dia —');
    }

    public function test_inspection_at_departure_and_return_flags_new_damage_and_keeps_photos(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $guard = User::create(['name' => 'Vigilante Cinco', 'username' => 'vigilante5', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $vehicle = Vehicle::create(['plate' => 'REV-1', 'identifier' => 'Pickup Revisión', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Revisión', 'active' => true]);

        $this->actingAs($guard)->post(route('movements.store'), ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100,
            'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s'), 'issues_out' => ['limpieza'],
            'photos_out' => [\Illuminate\Http\UploadedFile::fake()->image('salida.jpg')]])->assertRedirect(route('movements.index'));
        $movement = Movement::firstOrFail();
        $this->assertSame(['limpieza'], $movement->issues_out);
        $this->actingAs($guard)->get(route('movements.checkin.form', $movement))->assertOk()->assertSee('Así salió:')->assertSee('Unidad sucia');

        $this->actingAs($guard)->put(route('movements.checkin', $movement), ['odometer_in' => 150, 'fuel_in_base' => '1/4', 'fuel_in_dir' => 'exact',
            'arrived_at' => now()->addHour()->format('Y-m-d H:i:s'), 'issues_in' => ['limpieza', 'golpe'],
            'photos_in' => $this->fakeImages(2)])
            ->assertSessionHas('status', 'Entrada registrada. Regresó con anomalías que no tenía al salir: Golpe o rayón. Se avisó a Mantenimiento con la orden '.\App\Models\Repair::first()->folio.'.');

        $this->assertSame(['golpe'], $movement->refresh()->newIssues());
        // Daño nuevo → orden de trabajo correctiva para Mantenimiento, con una actividad por anomalía.
        $repair = $movement->repair;
        $this->assertSame([$vehicle->id, 'correctivo', 'abierta'], [$repair->vehicle_id, $repair->type, $repair->status]);
        $this->assertStringContainsString('con: Golpe o rayón', $repair->reported_issue);
        $this->assertSame(['Revisar: Golpe o rayón'], $repair->activities()->pluck('description')->all());
        $this->actingAs($guard)->get(route('movements.index'))->assertOk()->assertSee('pill-danger">Golpe o rayón', false);
        $this->actingAs($guard)->get(route('movements.photo', [$movement, 'entrada']))->assertOk();
        $this->assertCount(2, $movement->photosOf('entrada'));
        $page = $this->get(route('movements.index'));
        foreach ($movement->photosOf('entrada') as $photo) {
            $page->assertSee(route('movements.photos.show', [$movement, $photo]), false);
        }
        $this->actingAs($guard)->post(route('movements.store'), ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 150,
            'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->addHours(2)->format('Y-m-d H:i:s'), 'issues_out' => ['inventado']])
            ->assertSessionHasErrors('issues_out.0');
    }

    public function test_movements_captured_after_the_real_time_are_flagged_and_photo_opens_camera(): void
    {
        $guard = User::create(['name' => 'Vigilante Seis', 'username' => 'vigilante6', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $late = Vehicle::create(['plate' => 'TAR-1', 'identifier' => 'Pickup Tarde', 'active' => true]);
        $onTime = Vehicle::create(['plate' => 'TIE-1', 'identifier' => 'Pickup Tiempo', 'active' => true]);
        $driverA = Driver::create(['name' => 'Conductor A', 'active' => true]);
        $driverB = Driver::create(['name' => 'Conductor B', 'active' => true]);
        $trip = fn ($vehicle, $driver, $at) => ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100, 'fuel_out_base' => '1/2',
            'fuel_out_dir' => 'exact', 'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => $at->format('Y-m-d H:i:s')];

        // Desde PC, tres horas después de la salida real.
        $this->actingAs($guard)->post(route('movements.store'), $trip($late, $driverA, now()->subHours(3)))
            ->assertSessionHas('status', 'Salida registrada. Quedó marcada como capturada 3 h después de la hora de salida.');
        // En la tablet, al momento.
        $this->actingAs($guard)->post(route('movements.store'), $trip($onTime, $driverB, now()))->assertSessionHas('status', 'Salida registrada.');

        $lateTrip = Movement::where('vehicle_id', $late->id)->firstOrFail();
        $this->assertSame('3 h', $lateTrip->lateCapture('out'));
        $this->assertNull(Movement::where('vehicle_id', $onTime->id)->firstOrFail()->lateCapture('out'));
        $html = $this->actingAs($guard)->get(route('movements.index'))->assertOk()->assertSee('Capturada 3 h después')->getContent();
        $this->assertSame(1, substr_count($html, 'después</span>'));

        $this->actingAs($guard)->get(route('movements.checkin.form', $lateTrip))->assertOk()->assertSee('capture="environment"', false)->assertSee('Agregar foto')->assertSee('photo-picker-webcam" hidden', false)->assertSee('id="webcamDialog"', false);
        $this->actingAs($guard)->put(route('movements.checkin', $lateTrip), ['odometer_in' => 150, 'fuel_in_base' => '1/4', 'fuel_in_dir' => 'exact',
            'arrived_at' => now()->format('Y-m-d H:i:s')])->assertSessionHas('status', 'Entrada registrada.');
        $this->assertNotNull($lateTrip->refresh()->in_recorded_at);
        $this->assertNull($lateTrip->lateCapture('in'));
    }

    public function test_guard_prints_shift_report_with_movements_units_still_out_and_signatures(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-16 21:00:00');
        $guard = User::create(['name' => 'Vigilante Turno', 'username' => 'vigilante7', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $other = User::create(['name' => 'Vigilante Otro', 'username' => 'vigilante8', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Turno', 'active' => true]);
        $trip = function (string $plate, string $out, ?string $in, User $by) use ($driver) {
            $vehicle = Vehicle::create(['plate' => $plate, 'identifier' => 'Unidad '.$plate, 'active' => true]);

            return Movement::create(['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100, 'fuel_out' => 50, 'departed_at' => $out,
                'purpose' => 'Viaje '.$plate, 'status' => $in ? 'closed' : 'open', 'arrived_at' => $in, 'odometer_in' => $in ? 130 : null, 'fuel_in' => $in ? 40 : null,
                'guard_out_id' => $by->id, 'guard_in_id' => $in ? $by->id : null]);
        };
        $trip('DIA-1', '2026-12-16 08:00', '2026-12-16 12:00', $guard);       // turno de día, completo
        $trip('NOC-1', '2026-12-16 20:00', '2026-12-16 23:00', $guard);       // turno de noche, completo
        $trip('NOC-2', '2026-12-17 02:00', null, $other);                     // noche, sigue fuera
        $trip('CRU-1', '2026-12-16 15:00', '2026-12-16 22:00', $other);       // salió de día, regresó de noche

        $this->actingAs($guard)->get(route('movements.index'))->assertSee('Reporte de turno');
        // Sin parámetros: el turno en curso (noche del 16).
        $this->actingAs($guard)->get(route('movements.shift-report'))->assertOk()
            ->assertSee('Turno de noche')->assertSee('Del 16/12/2026 18:00 al 17/12/2026 06:00')
            ->assertSee('Unidad NOC-1')->assertSee('Unidad NOC-2')->assertSee('Unidad CRU-1')->assertDontSee('Unidad DIA-1')
            ->assertSee('Sigue fuera')->assertSee('Entrega: nombre y firma')->assertSee('Recibe: nombre y firma');

        $day = $this->actingAs($guard)->get(route('movements.shift-report', ['fecha' => '2026-12-16', 'turno' => 'dia']))->assertOk()
            ->assertSee('Unidad DIA-1')->assertSee('Unidad CRU-1')->assertDontSee('Unidad NOC-1');
        // CRU-1 seguía fuera a las 18:00: se entrega al turno de noche.
        $this->assertSame(1, $day->viewData('stillOut')->count());

        $this->actingAs($guard)->get(route('movements.shift-report', ['mios' => 1]))->assertOk()
            ->assertSee('Unidad NOC-1')->assertDontSee('Unidad CRU-1');
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_departure_requires_purpose_and_off_hours_requires_who_authorized(): void
    {
        $guard = User::create(['name' => 'Vigilante Seis', 'username' => 'vigilante6', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $vehicle = Vehicle::create(['plate' => 'AUT-1', 'identifier' => 'Pickup Autorizada', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Autorizado', 'active' => true]);
        $base = ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100, 'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact'];
        $night = today()->subDay()->setTime(22, 30)->format('Y-m-d H:i:s');

        $this->actingAs($guard)->post(route('movements.store'), $base + ['departed_at' => today()->setTime(10, 0)->format('Y-m-d H:i:s')])
            ->assertSessionHasErrors(['purpose' => 'Anota el motivo del viaje.']);
        $this->actingAs($guard)->post(route('movements.store'), $base + ['departed_at' => $night, 'purpose' => 'Traslado de personal'])
            ->assertSessionHasErrors('authorized_by');
        $this->actingAs($guard)->post(route('movements.store'), $base + ['departed_at' => $night, 'purpose' => 'Traslado de personal', 'authorized_by' => 'Ing. Pérez'])
            ->assertRedirect(route('movements.index'));
        $this->assertSame(['Traslado de personal', 'Ing. Pérez'], [Movement::first()->purpose, Movement::first()->authorized_by]);
        $this->actingAs($guard)->get(route('movements.index'))->assertSee('Traslado de personal · Autorizó: Ing. Pérez');
    }

    public function test_the_single_departure_photo_is_copied_and_the_old_column_stays(): void
    {
        $guard = User::create(['name' => 'Vigilante Copia', 'username' => 'vigilantecopia', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $this->actingAs($guard)->post(route('movements.store'), $this->departurePayload())->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\DB::table('movements')->update(['photo_out_path' => 'movements/photos/vieja.jpg']);

        (require database_path('migrations/122_2027_02_14_110000_copy_departure_photos_to_movement_photos.php'))->up();

        $this->assertSame([['salida', 'movements/photos/vieja.jpg']], Movement::first()->photos->map(fn ($p) => [$p->kind, $p->path])->all());
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('movements', 'photo_out_path'));
    }

    private function departurePayload(array $extra = []): array
    {
        $vehicle = Vehicle::create(['plate' => 'FOT-'.(Vehicle::count() + 1), 'identifier' => 'Pickup Fotos '.(Vehicle::count() + 1), 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Fotos '.(Driver::count() + 1), 'active' => true]);

        return $extra + ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100, 'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact',
            'purpose' => 'Prueba', 'authorized_by' => 'Jefe de turno', 'departed_at' => now()->format('Y-m-d H:i:s')];
    }

    private function fakeImages(int $count): array
    {
        return array_map(fn ($i) => \Illuminate\Http\UploadedFile::fake()->image("foto{$i}.jpg"), range(1, $count));
    }

    public function test_departure_keeps_several_photos_and_the_pass_without_showing_them_in_the_shift_report(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $guard = User::create(['name' => 'Vigilante Fotos', 'username' => 'vigilantefotos', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $this->actingAs($guard)->get(route('movements.create'))->assertOk()
            ->assertSee('name="photos_out[]"', false)->assertSee('name="photos_pass[]"', false)->assertSee('Pase de salida');

        $this->post(route('movements.store'), $this->departurePayload(['photos_out' => $this->fakeImages(3), 'photos_pass' => $this->fakeImages(1)]))
            ->assertRedirect(route('movements.index'));
        $movement = Movement::firstOrFail();
        $this->assertSame(['salida', 'salida', 'salida', 'pase'], $movement->photos->pluck('kind')->all());
        $disk->assertExists($movement->photos->pluck('path')->all());

        $this->get(route('movements.photos.show', [$movement, $movement->photos->last()]))->assertOk();
        $this->get(route('movements.photo', [$movement, 'salida']))->assertOk();
        $this->get(route('movements.checkin.form', $movement))->assertOk()->assertSee('Ver foto de salida 3')->assertDontSee('Ver foto de salida 4')
            ->assertSee('Ver pase de salida')->assertSee(route('movements.photos.show', [$movement, $movement->photos->last()]), false);
        $movement->update(['status' => 'closed', 'arrived_at' => now()]);
        $this->get(route('movements.index'))->assertOk()->assertSee('title="Pase de salida"', false);
        $this->get(route('movements.shift-report'))->assertOk()->assertDontSee('/fotos/', false)->assertDontSee('/foto/', false);

        // Sin fotos ni pase también se registra; una foto no se abre desde otro movimiento.
        $this->post(route('movements.store'), $this->departurePayload())->assertSessionHasNoErrors();
        $other = Movement::orderByDesc('id')->first();
        $this->assertCount(0, $other->photos);
        $this->get(route('movements.photos.show', [$other, $movement->photos->first()]))->assertNotFound();

        $this->post(route('movements.store'), $this->departurePayload(['photos_out' => $this->fakeImages(11)]))->assertSessionHasErrors('photos_out');
        $this->post(route('movements.store'), $this->departurePayload(['photos_pass' => [\Illuminate\Http\UploadedFile::fake()->create('pase.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('photos_pass.0');
        $this->assertSame(2, Movement::count());
    }

    public function test_superadmin_adds_and_removes_photos_and_pass_when_editing(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $admin = User::create(['name' => 'Super Fotos', 'username' => 'superfotos', 'password' => 'secret', 'role' => 'superadmin', 'active' => true]);
        $this->actingAs($admin)->post(route('movements.store'), $this->departurePayload(['photos_out' => $this->fakeImages(2)]))->assertSessionHasNoErrors();
        $this->post(route('movements.store'), $this->departurePayload(['photos_out' => $this->fakeImages(1)]))->assertSessionHasNoErrors();
        [$movement, $other] = Movement::orderBy('id')->get()->all();
        [$drop, $keep] = $movement->photos->all();
        $data = $movement->only(['vehicle_id', 'driver_id', 'odometer_out', 'status']) + ['departed_at' => $movement->departed_at->format('Y-m-d H:i:s')];

        $this->get(route('movements.edit', $movement))->assertOk()->assertSee(route('movements.photos.show', [$movement, $drop]), false)->assertSee('name="photos_pass[]"', false);

        $this->put(route('movements.update', $movement), $data + ['remove_photos' => [$drop->id], 'photos_out' => $this->fakeImages(1), 'photos_pass' => $this->fakeImages(1)])
            ->assertSessionHas('status', 'Movimiento actualizado.');
        $movement->refresh();
        $this->assertSame(['salida', 'salida', 'pase'], $movement->photos->pluck('kind')->all());
        $this->assertTrue($movement->photos->contains($keep));
        $disk->assertMissing($drop->path);
        $disk->assertExists($movement->photos->pluck('path')->all());

        // El tope cuenta las guardadas, y no se pueden quitar fotos de otro movimiento.
        $this->put(route('movements.update', $movement), $data + ['photos_pass' => $this->fakeImages(3)])->assertSessionHasErrors('photos_pass');
        $this->put(route('movements.update', $movement), $data + ['remove_photos' => [$other->photos->first()->id]])->assertSessionHasErrors('remove_photos.0');
        $this->assertSame(3, $movement->photos()->count());
        $disk->assertExists($other->photos->first()->path);

        // Guardar sin tocar fotos las conserva.
        $this->put(route('movements.update', $movement), $data)->assertSessionHasNoErrors();
        $this->assertSame(3, $movement->photos()->count());
    }

    public function test_superadmin_prints_the_report_of_one_movement_with_notes_photos_and_pass(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = User::create(['name' => 'Super Reporte', 'username' => 'superreporte', 'password' => 'secret', 'role' => 'superadmin', 'active' => true]);
        $guard = User::create(['name' => 'Vigilante Reporte', 'username' => 'vigilantereporte', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $this->actingAs($guard)->post(route('movements.store'), $this->departurePayload(['notes_out' => 'Lleva <b>lona</b> amarrada',
            'issues_out' => ['golpe'], 'photos_out' => $this->fakeImages(2), 'photos_pass' => $this->fakeImages(1)]))->assertSessionHasNoErrors();
        $this->post(route('movements.store'), $this->departurePayload())->assertSessionHasNoErrors();
        [$movement, $empty] = Movement::orderBy('id')->get()->all();
        $this->get(route('movements.report', $movement))->assertForbidden();

        $this->actingAs($admin)->get(route('movements.edit', $movement))->assertOk()->assertSee(route('movements.report', $movement), false);
        $page = $this->get(route('movements.report', $movement))->assertOk()->assertSee('CONCRETO LANZADO DE FRESNILLO MARCA')
            ->assertSee('Folio '.$movement->id)->assertSee('Impreso por Super Reporte el')->assertSee('logo_marca_oscuro.png', false)
            ->assertSee($movement->driver->name)->assertSee('Vigilante Reporte')->assertSee('Golpe o rayón')
            ->assertSee('Lleva <b>lona</b> amarrada')->assertSee('Sin entrada registrada.')
            ->assertSeeInOrder(['Fotografías de salida', 'Foto 2 de 2', 'Pase 1 de 1', 'Entrada']);
        foreach ($movement->photos as $photo) {
            $page->assertSee(route('movements.photos.show', [$movement, $photo]), false);
        }

        $empty->update(['status' => 'closed', 'arrived_at' => now(), 'odometer_in' => $empty->odometer_out + 25, 'fuel_in' => 50,
            'issues_in' => ['llantas'], 'notes_in' => 'Regresó sin novedad']);
        $entry = collect(['a', 'b'])->map(fn ($name) => $empty->photos()->create(['kind' => 'entrada', 'path' => "movements/{$name}.jpg"]));
        $this->get(route('movements.report', $empty))->assertOk()->assertSee('Sin fotografías.')->assertSee('Sin pase de salida.')
            ->assertSee('Regresó sin novedad')->assertSee('Nuevo en el viaje: Llanta dañada o baja')->assertSee('Entrada 2 de 2')
            ->assertSee(route('movements.photos.show', [$empty, $entry[0]]), false)->assertSee(route('movements.photos.show', [$empty, $entry[1]]), false);
    }

    public function test_entry_accepts_several_photos_and_only_superadmin_changes_them_afterwards(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $guard = User::create(['name' => 'Vigilante Entrada', 'username' => 'vigilanteentrada', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $admin = User::create(['name' => 'Super Entrada', 'username' => 'superentrada', 'password' => 'secret', 'role' => 'superadmin', 'active' => true]);
        // En la salida no se aceptan fotos de entrada.
        $this->actingAs($guard)->post(route('movements.store'), $this->departurePayload(['photos_in' => $this->fakeImages(1)]))->assertSessionHasNoErrors();
        $movement = Movement::firstOrFail();
        $this->assertSame(0, $movement->photos()->count());

        $this->get(route('movements.checkin.form', $movement))->assertOk()->assertSee('name="photos_in[]"', false)->assertDontSee('name="photo_in"', false)
            ->assertDontSee('Sin fotos guardadas.');
        $entry = ['odometer_in' => 150, 'fuel_in_base' => '1/4', 'fuel_in_dir' => 'exact', 'arrived_at' => now()->addHour()->format('Y-m-d H:i:s')];
        $this->put(route('movements.checkin', $movement), $entry + ['photos_in' => $this->fakeImages(8)])->assertSessionHasErrors('photos_in');
        $this->assertSame('open', $movement->fresh()->status);
        $this->put(route('movements.checkin', $movement), $entry + ['photos_in' => $this->fakeImages(3)])->assertSessionHasNoErrors();
        $movement = $movement->fresh();
        $this->assertSame(['entrada', 'entrada', 'entrada'], $movement->photos->pluck('kind')->all());
        [$drop, $keep] = $movement->photos->all();

        // Después de registrada, Vigilancia las ve pero no las cambia.
        $data = $movement->only(['vehicle_id', 'driver_id', 'odometer_out', 'status']) + ['departed_at' => $movement->departed_at->format('Y-m-d H:i:s')];
        $this->get(route('movements.photos.show', [$movement, $keep]))->assertOk();
        $this->get(route('movements.edit', $movement))->assertForbidden();
        $this->put(route('movements.update', $movement), $data + ['remove_photos' => [$drop->id]])->assertForbidden();
        $this->put(route('movements.checkin', $movement), $entry + ['photos_in' => $this->fakeImages(1)])->assertNotFound();
        $this->assertSame(3, $movement->photos()->count());

        $this->actingAs($admin)->get(route('movements.edit', $movement))->assertOk()->assertSee('name="photos_in[]"', false)
            ->assertSee(route('movements.photos.show', [$movement, $drop]), false);
        $this->put(route('movements.update', $movement), $data + ['photos_in' => $this->fakeImages(5)])->assertSessionHasErrors('photos_in');
        $this->put(route('movements.update', $movement), $data + ['remove_photos' => [$drop->id], 'photos_in' => $this->fakeImages(2)])->assertSessionHasNoErrors();
        $movement = $movement->fresh();
        $this->assertCount(4, $movement->photosOf('entrada'));
        $disk->assertMissing($drop->path);
        $disk->assertExists($movement->photos->pluck('path')->all());
    }

    public function test_the_single_entry_photos_are_copied_and_the_old_columns_stay(): void
    {
        $guard = User::create(['name' => 'Vigilante Copia', 'username' => 'vigilantecopia2', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $this->actingAs($guard)->post(route('movements.store'), $this->departurePayload())->assertSessionHasNoErrors();
        $arrival = \App\Models\VehicleArrival::create(['kind' => 'visita', 'company' => 'Proveedor', 'plate' => 'AAA-1', 'driver_name' => 'Chofer', 'visiting' => 'Almacén',
            'purpose' => 'Entrega', 'arrived_at' => now(), 'in_recorded_at' => now(), 'guard_in_id' => $guard->id]);
        \Illuminate\Support\Facades\DB::table('movements')->update(['photo_in_path' => 'movements/photos/regreso.jpg']);
        \Illuminate\Support\Facades\DB::table('vehicle_arrivals')->update(['photo_in_path' => 'movements/photos/visita.jpg']);

        $migration = require database_path('migrations/126_2027_02_17_110000_copy_entry_photos_to_photo_tables.php');
        $migration->up();
        $this->assertSame([['entrada', 'movements/photos/regreso.jpg']], Movement::first()->photos->map(fn ($p) => [$p->kind, $p->path])->all());
        $this->assertSame(['movements/photos/visita.jpg'], $arrival->photos()->pluck('path')->all());
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('movements', 'photo_in_path') && \Illuminate\Support\Facades\Schema::hasColumn('vehicle_arrivals', 'photo_in_path'));

        $migration->down();
        $this->assertSame([0, 0], [Movement::first()->photos()->count(), $arrival->photos()->count()]);
    }
}
