<?php

namespace Tests\Feature;

use App\Models\MeterReading;
use App\Models\Repair;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentQrFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_scanning_the_qr_opens_the_equipment_page_and_its_quick_actions(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $operator = $this->user('operador', ['ver', 'preventivo', 'reparaciones']);
        $scoop = Vehicle::create(['identifier' => 'SC-03', 'unit_name' => 'SCOOP 3', 'family' => 'SCOOP', 'meter_type' => 'horas', 'active' => true]);
        MeterReading::create(['vehicle_id' => $scoop->id, 'read_on' => '2026-12-01', 'reading' => 1200]);
        Repair::create(['folio' => 'ORT1226001', 'vehicle_id' => $scoop->id, 'type' => 'correctivo', 'status' => 'esperando_refaccion', 'started_at' => '2026-12-02 08:00']);

        // Sin sesión manda al login y después regresa al equipo.
        $this->get('/mantenimiento/equipo/SC-03')->assertRedirect();
        $this->actingAs($viewer)->get('/mantenimiento/equipo/sc-03')->assertOk()->assertSee('SCOOP 3')->assertSee('1,200.0 h')->assertSee('ORT1226001')
            ->assertDontSee('Guardar lectura')->assertDontSee('Abrir orden de trabajo');
        $this->actingAs($viewer)->get('/mantenimiento/equipo/NOEXISTE')->assertNotFound();

        $this->actingAs($operator)->get(route('equipment-qr.show', 'SC-03'))->assertOk()->assertSee('Guardar lectura')->assertSee('Abrir orden de trabajo');
        $this->actingAs($operator)->from(route('equipment-qr.show', 'SC-03'))
            ->post(route('preventive.reading.store', $scoop), ['read_on' => now()->toDateString(), 'reading' => 1210])->assertRedirect(route('equipment-qr.show', 'SC-03'));
        $this->assertSame(1210.0, (float) $scoop->meterReadings()->max('reading'));

        $this->actingAs($viewer)->get(route('equipment-qr.labels', ['buscar' => 'SC']))->assertOk()
            ->assertSee('data-qr="'.route('equipment-qr.show', 'SC-03').'"', false);
    }

    public function test_scanner_web_app_and_hour_alerts_on_the_preventive_board(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $this->get(route('equipment-qr.manifest'))->assertOk()->assertJsonPath('display', 'standalone')->assertJsonPath('start_url', route('equipment-qr.scan'));
        $this->get(route('equipment-qr.scan'))->assertRedirect();
        $this->actingAs($viewer)->get(route('equipment-qr.scan'))->assertOk()->assertSee('jsQR.js')->assertSee(route('equipment-qr.manifest'));

        $this->assertSame([null, 50, 50, 20, 20, null, null], [
            \App\Services\PreventiveSchedule::hourAlert('horas', 51), \App\Services\PreventiveSchedule::hourAlert('horas', 50),
            \App\Services\PreventiveSchedule::hourAlert('horas', 20.5), \App\Services\PreventiveSchedule::hourAlert('horas', 20),
            \App\Services\PreventiveSchedule::hourAlert('horas', 0), \App\Services\PreventiveSchedule::hourAlert('horas', -1),
            \App\Services\PreventiveSchedule::hourAlert('km', 10),
        ]);

        \App\Models\MaintenancePlan::create(['code' => 'SC500', 'name' => 'Scoop 500', 'family' => 'SCOOP', 'step' => 500, 'active' => true]);
        foreach (['SC-01' => 455, 'SC-02' => 485, 'SC-03' => 300] as $id => $reading) {
            $v = Vehicle::create(['identifier' => $id, 'family' => 'SCOOP', 'meter_type' => 'horas', 'active' => true]);
            MeterReading::create(['vehicle_id' => $v->id, 'read_on' => '2026-12-01', 'reading' => $reading]);
        }
        $this->actingAs($viewer)->get(route('preventive.index'))->assertOk()
            ->assertSee('1 equipo(s) a 20 h o menos de su servicio:')->assertSee('SC-02 (15.0 h, Scoop 500)')
            ->assertSee('1 equipo(s) a 50 h o menos de su servicio:')->assertSee('SC-01 (45.0 h, Scoop 500)')
            ->assertDontSee('SC-03 (');
        // A 45 h de un intervalo de 500 ya cuenta como próximo (antes era solo con 10%: 50 h).
        $this->actingAs($viewer)->get(route('preventive.index', ['estado' => 'proximo']))->assertSee('SC-01')->assertSee('SC-02')->assertDontSee('SC-03');
    }
}
