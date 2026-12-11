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
}
