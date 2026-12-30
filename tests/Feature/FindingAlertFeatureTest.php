<?php

namespace Tests\Feature;

use App\Mail\FindingAlertMail;
use App\Models\AppSetting;
use App\Models\CostCenter;
use App\Models\Driver;
use App\Models\Movement;
use App\Models\Part;
use App\Models\SafetyInspection;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WarehouseEntry;
use App\Support\FindingAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FindingAlertFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 10:00:00');
        $this->admin = User::create(['name' => 'Super', 'username' => 'super', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);
        $this->actingAs($this->admin);
    }

    private function departure(Vehicle $vehicle, Driver $driver, array $data = []): array
    {
        return $data + ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100, 'fuel_out_base' => '1/2', 'fuel_out_dir' => 'exact',
            'purpose' => 'Viaje', 'departed_at' => '2026-12-24 09:55:00'];
    }

    public function test_directory_emails_are_suggested_and_a_microsoft_failure_does_not_break_the_screens(): void
    {
        config(['services.microsoft_graph' => ['tenant_id' => 't', 'client_id' => 'c', 'client_secret' => 's']]);
        $ok = false;
        \Illuminate\Support\Facades\Http::fake([
            'login.microsoftonline.com/*' => function () use (&$ok) {
                return $ok ? \Illuminate\Support\Facades\Http::response(['access_token' => 'tok']) : \Illuminate\Support\Facades\Http::response([], 500);
            },
            'graph.microsoft.com/*' => \Illuminate\Support\Facades\Http::response(['value' => [['displayName' => 'Ana Rios', 'mail' => 'Ana.Rios@example.com', 'jobTitle' => 'Compras']]]),
        ]);

        // Sin respuesta de Microsoft las pantallas abren igual, y no se vuelve a esperar en la siguiente visita.
        $this->get(route('notification-settings.index'))->assertOk()->assertDontSee('data-add-email="', false);
        $this->get(route('equipment-custodies.index'))->assertOk();
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        $ok = true;
        $this->travel(6)->minutes();
        $option = '[{"name":"Ana Rios","email":"ana.rios@example.com","title":"Compras"}]';
        $this->get(route('notification-settings.index'))->assertOk()->assertSee($option, false)->assertSee('data-add-email="emails_vehiculos"', false);
        $this->get(route('equipment-custodies.index'))->assertOk()->assertSee($option, false)->assertSee('data-directory-email', false);
    }

    public function test_superadmin_sets_recipients_and_sends_a_test(): void
    {
        Mail::fake();
        $this->get(route('notification-settings.index'))->assertOk()->assertSee('Golpes y hallazgos en vehículos')->assertSee('Apagado');
        $this->post(route('notification-settings.test', 'vehiculos'))->assertSessionHasErrors('emails.vehiculos');
        $this->put(route('notification-settings.update'), ['emails' => ['vehiculos' => 'bien@example.com, mal']])->assertSessionHasErrors('emails.vehiculos');
        $this->assertSame([], FindingAlert::recipients('vehiculos'));

        $this->put(route('notification-settings.update'), ['emails' => ['vehiculos' => "Uno@example.com\r\ndos@example.com\r\n", 'seguridad' => '']])->assertSessionHasNoErrors();
        $this->assertSame(['uno@example.com', 'dos@example.com'], FindingAlert::recipients('vehiculos'));
        $this->get(route('notification-settings.index'))->assertOk()->assertSee("uno@example.com\ndos@example.com")->assertSee('2 correos');
        $this->post(route('notification-settings.test', 'vehiculos'))->assertSessionHasNoErrors();
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => $mail->hasTo('uno@example.com') && $mail->hasTo('dos@example.com'));

        $user = User::create(['name' => 'Otro', 'username' => 'otro', 'password' => 'secret', 'role' => 'admin', 'department' => 'sistemas', 'active' => true]);
        $this->actingAs($user)->get(route('notification-settings.index'))->assertForbidden();
        $this->actingAs($user)->put(route('notification-settings.update'), ['emails' => ['vehiculos' => '']])->assertForbidden();
    }

    public function test_vehicle_inspections_alert_only_what_is_new(): void
    {
        Mail::fake();
        $vehicle = Vehicle::create(['plate' => 'CLF-1', 'identifier' => 'CLF-01', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Uno', 'active' => true]);
        $back = ['odometer_in' => 150, 'fuel_in_base' => '1/2', 'fuel_in_dir' => 'exact', 'arrived_at' => '2026-12-24 10:00:00'];

        // Sin correos configurados no se envía nada.
        $this->post(route('movements.store'), $this->departure($vehicle, $driver, ['issues_out' => ['llantas']]))->assertSessionHasNoErrors();
        Mail::assertNothingSent();

        AppSetting::set(FindingAlert::settingKey('vehiculos'), 'avisos@example.com');
        // Regresa igual que salió: sin aviso.
        $this->put(route('movements.checkin', Movement::sole()), $back + ['issues_in' => ['llantas']])->assertSessionHasNoErrors();
        Mail::assertNothingSent();

        $this->post(route('movements.store'), $this->departure($vehicle, $driver, ['odometer_out' => 150, 'issues_out' => ['llantas']]))->assertSessionHasNoErrors();
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => $mail->title === 'Hallazgo en CLF-01 — salida' && $mail->hasTo('avisos@example.com'));
        $this->put(route('movements.checkin', Movement::latest('id')->first()), $back + ['issues_in' => ['llantas', 'golpe'], 'notes_in' => 'Defensa <b>rota</b>'])->assertSessionHasNoErrors();
        Mail::assertSent(FindingAlertMail::class, function ($mail) {
            return $mail->title === 'Golpe en CLF-01 — regreso' && $mail->rows['Hallazgos'] === 'Golpe o rayón' && filled($mail->rows['Orden de trabajo'])
                && str_contains($mail->render(), 'Defensa &lt;b&gt;rota');
        });

        $this->post(route('vehicle-arrivals.store'), ['kind' => 'propia', 'vehicle_id' => $vehicle->id, 'driver_name' => 'Ana', 'purpose' => 'Traslado', 'notes' => 'Taller',
            'odometer_in' => 200, 'fuel_in_base' => '1/2', 'arrived_at' => '2026-12-24T10:00', 'issues_in' => ['luces']])->assertSessionHasNoErrors();
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => $mail->title === 'Hallazgo en CLF-01 — entrada');
        Mail::assertSentCount(3);
    }

    public function test_material_without_pass_is_saved_and_alerted(): void
    {
        Mail::fake();
        AppSetting::set(FindingAlert::settingKey('material'), 'almacen@example.com,jefe@example.com');
        $vehicle = Vehicle::create(['plate' => 'CLF-3', 'identifier' => 'CLF-03', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Tres', 'active' => true]);
        $this->get(route('movements.create'))->assertOk()->assertSee('name="no_pass"', false);

        $this->post(route('movements.store'), $this->departure($vehicle, $driver, ['no_pass' => '1']))->assertSessionHasErrors('material_without_pass');
        $this->assertSame(0, Movement::count());

        // Sin la casilla, el texto se ignora y no hay aviso.
        $this->post(route('movements.store'), $this->departure($vehicle, $driver, ['material_without_pass' => 'Nada']))->assertSessionHasNoErrors();
        $this->assertNull(Movement::sole()->material_without_pass);
        Mail::assertNothingSent();
        Movement::sole()->update(['status' => 'cancelled']);

        $this->post(route('movements.store'), $this->departure($vehicle, $driver, ['no_pass' => '1', 'material_without_pass' => '2 tambos de aditivo']))->assertSessionHasNoErrors();
        Mail::assertSentCount(1);
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => $mail->title === 'Material sin pase de salida en CLF-03' && $mail->rows['Material'] === '2 tambos de aditivo'
            && $mail->hasTo('almacen@example.com') && $mail->hasTo('jefe@example.com'));
        $this->get(route('movements.index'))->assertOk()->assertSee('Sin pase: 2 tambos de aditivo');
        $this->get(route('movements.shift-report'))->assertOk()->assertSee('Material sin pase: 2 tambos de aditivo');

        $movement = Movement::latest('id')->first();
        $this->put(route('movements.update', $movement), ['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'odometer_out' => 100,
            'departed_at' => '2026-12-24 09:55:00', 'status' => 'open', 'material_without_pass' => ''])->assertSessionHasNoErrors();
        $this->assertNull($movement->fresh()->material_without_pass);
        Mail::assertSentCount(1);
    }

    public function test_a_mail_failure_does_not_stop_the_departure(): void
    {
        AppSetting::set(FindingAlert::settingKey('vehiculos'), 'avisos@example.com');
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('sin correo'));
        $vehicle = Vehicle::create(['plate' => 'CLF-2', 'identifier' => 'CLF-02', 'active' => true]);
        $driver = Driver::create(['name' => 'Conductor Dos', 'active' => true]);
        $this->post(route('movements.store'), $this->departure($vehicle, $driver, ['issues_out' => ['golpe']]))->assertRedirect(route('movements.index'));
        $this->assertSame(1, Movement::count());
    }

    public function test_transfers_alert_only_the_destination_warehouse(): void
    {
        Mail::fake();
        [$origin, $charcas, $saucito] = array_map(fn ($name) => CostCenter::create(['code' => 'ZZ-'.$name, 'name' => 'ZZ '.$name, 'active' => true]), ['Origen', 'Charcas', 'Saucito']);
        $part = Part::create(['name' => 'Dado 9/16', 'unit' => 'PZA', 'unit_cost' => 40, 'active' => true]);
        WarehouseEntry::create(['cost_center_id' => $origin->id, 'entry_type' => 'Compra', 'entry_date' => now()->subDay()])->materials()->create(['part_id' => $part->id, 'quantity' => 10]);
        $this->admin->costCenters()->sync([$origin->id]);
        $send = fn ($to, $quantity = 2) => $this->post(route('warehouse.transfers.store'), ['cost_center_id' => $origin->id, 'destination_cost_center_id' => $to->id,
            'sent_at' => '2026-12-24 09:00', 'carried_by' => 'Chofer', 'materials' => [['part_id' => $part->id, 'quantity' => $quantity]]]);

        $this->get(route('notification-settings.index'))->assertOk()->assertSee('Traspasos a ZZ Charcas');
        $this->put(route('notification-settings.update'), ['emails' => ['traspaso_'.$charcas->id => 'charcas@example.com', 'traspaso_'.$origin->id => 'origen@example.com']])->assertSessionHasNoErrors();
        // Un formulario sin ese almacén no borra sus correos.
        $this->put(route('notification-settings.update'), ['emails' => ['vehiculos' => '']])->assertSessionHasNoErrors();

        $send($saucito)->assertSessionHasNoErrors()->assertRedirect();
        $send($charcas, 50)->assertSessionHasErrors('materials');
        Mail::assertNothingSent();

        $send($charcas)->assertSessionHasNoErrors()->assertRedirect();
        Mail::assertSentCount(1);
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => $mail->hasTo('charcas@example.com') && ! $mail->hasTo('origen@example.com')
            && str_ends_with($mail->title, 'en camino a ZZ Charcas') && $mail->rows['Material'] === '2 PZA — Dado 9/16' && $mail->rows['Lo lleva'] === 'Chofer');
    }

    public function test_safety_inspections_alert_new_findings_once(): void
    {
        Mail::fake();
        AppSetting::set(FindingAlert::settingKey('seguridad'), 'seguridad@example.com');
        $form = ['inspected_on' => '2026-12-24', 'responsible' => 'Supervisor'];
        $this->post(route('safety.inspections.store'), $form + ['findings' => [['area' => 'Taller', 'finding' => 'Extintor vacío'], ['finding' => 'Cable suelto']]])->assertSessionHasNoErrors();
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => str_starts_with($mail->title, 'Seguridad: 2 hallazgos nuevos en ') && str_contains($mail->rows['Hallazgo 1'], 'Extintor'));

        $inspection = SafetyInspection::sole();
        $same = $inspection->findings->map(fn ($f) => ['id' => $f->id, 'area' => $f->area, 'finding' => $f->finding])->all();
        $this->put(route('safety.inspections.update', $inspection), $form + ['findings' => $same])->assertSessionHasNoErrors();
        Mail::assertSentCount(1);
        $this->put(route('safety.inspections.update', $inspection), $form + ['findings' => [...$same, ['finding' => 'Piso mojado']]])->assertSessionHasNoErrors();
        Mail::assertSentCount(2);
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => str_contains($mail->rows['Hallazgo 1'], 'Piso mojado'));
    }
}
