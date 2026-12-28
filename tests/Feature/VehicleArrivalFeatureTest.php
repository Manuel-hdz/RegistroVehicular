<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Driver;
use App\Models\MeterReading;
use App\Models\Movement;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleArrival;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleArrivalFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 10:00:00');
        $this->guard = User::create(['name' => 'Guardia Uno', 'username' => 'guardia', 'password' => 'secret', 'role' => 'user', 'department' => 'vigilancia', 'active' => true]);
        $this->actingAs($this->guard);
    }

    private function visit(array $data = []): array
    {
        return $data + ['kind' => 'visita', 'company' => 'Proveedor SA', 'plate' => ' abc-123 ', 'driver_name' => 'Chofer Externo',
            'visiting' => 'Almacén', 'purpose' => 'Entrega de material', 'arrived_at' => '2026-12-24T09:50'];
    }

    private function own(Vehicle $vehicle, array $data = []): array
    {
        return $data + ['kind' => 'propia', 'vehicle_id' => $vehicle->id, 'driver_name' => 'Conductor Uno', 'purpose' => 'Traslado',
            'odometer_in' => 5000, 'fuel_in_base' => '1/2', 'fuel_in_dir' => 'exact', 'arrived_at' => '2026-12-24T09:50'];
    }

    public function test_a_visit_enters_shows_as_inside_and_leaves(): void
    {
        Storage::fake('local');
        $this->get(route('vehicle-arrivals.create'))->assertOk()->assertSee('name="plate"', false)->assertDontSee('name="vehicle_id"', false);
        $this->post(route('vehicle-arrivals.store'), $this->visit(['photos_in' => [UploadedFile::fake()->image('placas.jpg'), UploadedFile::fake()->image('caja.jpg')]]))
            ->assertSessionHasNoErrors()->assertRedirect(route('movements.index'));

        $arrival = VehicleArrival::sole();
        $this->assertSame('ABC-123', $arrival->plate);
        $this->assertTrue($arrival->guardIn->is($this->guard));
        $this->assertCount(2, $arrival->photos);
        $this->get(route('vehicle-arrivals.photo', $arrival))->assertOk();
        $this->get(route('vehicle-arrivals.photos.show', [$arrival, $arrival->photos[1]]))->assertOk();
        $other = VehicleArrival::create(['kind' => 'propia', 'driver_name' => 'Otro', 'purpose' => 'Otro', 'arrived_at' => now(), 'in_recorded_at' => now()]);
        $this->get(route('vehicle-arrivals.photos.show', [$other, $arrival->photos[1]]))->assertNotFound();
        $other->delete();
        $this->post(route('vehicle-arrivals.store'), $this->visit(['plate' => 'otra-1', 'photos_in' => array_fill(0, 8, UploadedFile::fake()->image('x.jpg'))]))->assertSessionHasErrors('photos_in');
        $this->get(route('movements.index'))->assertOk()->assertSee('ABC-123')->assertSee(route('vehicle-arrivals.photos.show', [$arrival, $arrival->photos[1]]), false)
            ->assertViewHas('visitsInside', fn ($v) => $v->count() === 1)->assertViewHas('recentArrivals', fn ($v) => $v->isEmpty());
        $this->assertSame(0, Movement::count());

        // Las mismas placas no pueden entrar dos veces sin salir.
        $this->post(route('vehicle-arrivals.store'), $this->visit(['plate' => 'abc-123']))->assertSessionHasErrors('plate');

        $this->put(route('vehicle-arrivals.leave', $arrival), ['left_at' => '2026-12-24T09:00'])->assertSessionHasErrors('left_at');
        $this->travelTo('2026-12-24 11:00:00');
        $this->put(route('vehicle-arrivals.leave', $arrival))->assertSessionHasNoErrors();
        $this->assertSame('2026-12-24 11:00:00', $arrival->fresh()->left_at->format('Y-m-d H:i:s'));
        $this->put(route('vehicle-arrivals.leave', $arrival))->assertSessionHasErrors('left_at');
        $this->get(route('movements.index'))->assertViewHas('visitsInside', fn ($v) => $v->isEmpty())->assertViewHas('recentArrivals', fn ($v) => $v->count() === 1);
        $this->post(route('vehicle-arrivals.store'), $this->visit())->assertSessionHasNoErrors();
    }

    public function test_an_own_unit_arrives_from_another_cost_center_and_can_depart_afterwards(): void
    {
        $vehicle = Vehicle::create(['plate' => 'CLF-1', 'identifier' => 'CLF-01', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Uno', 'active' => true]);
        $center = CostCenter::create(['code' => 'SAU', 'name' => 'Saucito', 'active' => true]);

        $this->get(route('vehicle-arrivals.create', ['tipo' => 'propia']))->assertOk()->assertSee('CLF-01')->assertSee('Saucito');
        $this->post(route('vehicle-arrivals.store'), $this->own($vehicle))->assertSessionHasErrors('notes');
        $this->post(route('vehicle-arrivals.store'), $this->own($vehicle, ['origin_cost_center_id' => $center->id, 'issues_in' => ['golpe']]))->assertSessionHasNoErrors();

        $arrival = VehicleArrival::sole();
        $this->assertSame(['Saucito', 50, ['golpe'], null], [$arrival->originLabel(), $arrival->fuel_in, $arrival->issues_in, $arrival->plate]);
        $this->assertSame(5000, (int) MeterReading::sole()->reading);
        $this->get(route('movements.index'))->assertOk()->assertViewHas('visitsInside', fn ($v) => $v->isEmpty())->assertSee('Saucito');
        $this->put(route('vehicle-arrivals.leave', $arrival))->assertNotFound();
        $this->post(route('vehicle-arrivals.store'), $this->own($vehicle, ['notes' => 'Taller', 'odometer_in' => 4999]))->assertSessionHasErrors('odometer_in');

        $this->post(route('movements.store'), ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 5000, 'fuel_out_base' => '1/2',
            'fuel_out_dir' => 'exact', 'purpose' => 'Regreso', 'departed_at' => '2026-12-24 10:00:00'])->assertSessionHasNoErrors();
        // Con una salida abierta se usa la entrada normal.
        $this->post(route('vehicle-arrivals.store'), $this->own($vehicle, ['notes' => 'Taller', 'odometer_in' => 5100]))->assertSessionHasErrors('vehicle_id');
        $this->assertSame(1, VehicleArrival::count());
    }

    public function test_shift_report_lists_arrivals_and_visits_still_inside(): void
    {
        $this->post(route('vehicle-arrivals.store'), $this->visit(['arrived_at' => '2026-12-24T08:00']))->assertSessionHasNoErrors();
        $this->get(route('movements.shift-report', ['fecha' => '2026-12-24', 'turno' => 'dia']))->assertOk()
            ->assertSee('Proveedor SA')->assertSee('Capturada 2 h después')->assertSee('Visitas que se entregan dentro al cierre');
        $this->get(route('movements.shift-report', ['fecha' => '2026-12-23', 'turno' => 'dia']))->assertOk()->assertDontSee('Proveedor SA');
    }

    public function test_arrival_time_cannot_be_in_the_future_and_kind_must_be_known(): void
    {
        $this->post(route('vehicle-arrivals.store'), $this->visit(['arrived_at' => '2026-12-24T12:00']))->assertSessionHasErrors('arrived_at');
        $this->post(route('vehicle-arrivals.store'), $this->visit(['kind' => 'otra']))->assertSessionHasErrors('kind');
        $this->assertSame(0, VehicleArrival::count());
    }
}
