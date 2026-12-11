<?php

namespace Tests\Feature;

use App\Models\FailureCode;
use App\Models\Repair;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceKpiFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_corrective_close_needs_failure_codes_and_feeds_the_kpis(): void
    {
        $viewer = User::create(['name' => 'Consulta', 'username' => 'consulta', 'password' => 'secret', 'role' => 'user', 'department' => 'mantenimiento',
            'active' => true, 'module_actions' => ['mantenimiento' => ['ver']]]);
        $chief = User::create(['name' => 'Jefe', 'username' => 'jefe', 'password' => 'secret', 'role' => 'user', 'department' => 'mantenimiento',
            'active' => true, 'module_actions' => ['mantenimiento' => ['ver', 'reparaciones']]]);
        $vehicle = Vehicle::create(['identifier' => 'ALP001', 'family' => 'ALPHA', 'active' => true, 'meter_type' => 'horas']);
        Vehicle::create(['identifier' => 'ALP002', 'family' => 'ALPHA', 'active' => true, 'meter_type' => 'horas']);
        $code = fn (string $kind, string $name) => FailureCode::where('kind', $kind)->where('name', $name)->value('id');
        $codes = ['failure_problem_id' => $code('problema', 'SOBRECALENTAMIENTO'), 'failure_cause_id' => $code('causa', 'FALTA DE MANTENIMIENTO'),
            'failure_remedy_id' => $code('solucion', 'REEMPLAZO DE COMPONENTE')];
        $this->assertNotContains(null, $codes, 'La migración debe sembrar el catálogo inicial.');

        $order = Repair::create(['vehicle_id' => $vehicle->id, 'type' => 'correctivo', 'status' => 'abierta', 'started_at' => '2026-12-01 08:00']);
        $order->activities()->create(['description' => 'Cambio de bomba de agua']);
        $close = ['finished_at' => '2026-12-01 18:00', 'duration_hours' => 10];

        $this->actingAs($chief)->patch(route('repairs.close', $order), $close)->assertSessionHasErrors(['failure_problem_id', 'failure_cause_id', 'failure_remedy_id']);
        // Un código de otro tipo o inactivo no se acepta.
        $this->actingAs($chief)->patch(route('repairs.close', $order), $close + ['failure_problem_id' => $codes['failure_cause_id']] + $codes)
            ->assertSessionHasErrors('failure_problem_id');
        $this->actingAs($chief)->patch(route('repairs.close', $order), $close + $codes)->assertRedirect();
        $this->assertSame('cerrada', $order->refresh()->status);
        $this->assertSame($codes['failure_problem_id'], $order->failure_problem_id);

        // Catálogo: agregar y desactivar.
        $this->actingAs($viewer)->post(route('failure-codes.store'), ['kind' => 'causa', 'name' => 'x'])->assertForbidden();
        $this->actingAs($chief)->post(route('failure-codes.store'), ['kind' => 'causa', 'name' => ' falla de turbo '])->assertRedirect();
        $turbo = FailureCode::where('name', 'FALLA DE TURBO')->firstOrFail();
        $this->actingAs($chief)->patch(route('failure-codes.toggle', $turbo))->assertRedirect();
        $this->assertFalse($turbo->refresh()->active);
        $this->actingAs($chief)->patch(route('repairs.classify', $order), ['failure_cause_id' => $turbo->id] + $codes)->assertSessionHasErrors('failure_cause_id');

        // 2 equipos × 10 días = 480 h; 10 h paradas → disponibilidad 97.9 %, MTTR 10 h, MTBF 470 h.
        $this->actingAs($viewer)->get(route('maintenance.kpis', ['desde' => '2026-12-01', 'hasta' => '2026-12-10']))->assertOk()
            ->assertSee('97.9%')->assertSee('10.0 h')->assertSee('470.0 h')->assertSee('SOBRECALENTAMIENTO')->assertSee('ALP001');
        $this->actingAs($viewer)->get(route('failure-codes.index'))->assertOk()->assertSee('FALLA DE TURBO')->assertDontSee('Agregar');
    }
}
