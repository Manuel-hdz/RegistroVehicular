<?php

namespace Tests\Feature;

use App\Http\Controllers\ModulePanelController;
use App\Models\Personnel;
use App\Models\SafetyFinding;
use App\Models\SafetyIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulePanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_module_has_its_panel_and_login_lands_on_the_users_module(): void
    {
        $this->travelTo('2027-03-10 10:00');
        Personnel::create(['employee_number' => '1', 'first_name' => 'Ana', 'last_name' => 'Ruiz', 'active' => true, 'contract_ends_on' => '2027-03-20']);
        SafetyIncident::create(['folio' => 'INF0327001', 'type' => 'accidente', 'occurred_at' => '2027-03-01 08:00', 'description' => 'Golpe']);
        $inspection = \App\Models\SafetyInspection::create(['folio' => 'REC0327001', 'inspected_on' => '2027-03-02', 'responsible' => 'Y']);
        SafetyFinding::create(['safety_inspection_id' => $inspection->id, 'finding' => 'Sin guarda', 'due_on' => '2027-03-05']);

        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);
        foreach (array_keys(ModulePanelController::MODULES) as $module) {
            $this->actingAs($admin)->get(route('panels.'.$module))->assertOk()->assertSee('Panel de');
        }
        $this->actingAs($admin)->get(route('panels.rrhh'))->assertSee('Contratos por vencer (30 días)');
        $this->actingAs($admin)->get(route('panels.seguridad'))->assertSee('Días sin accidentes')->assertSee('Anomalías vencidas');

        $hr = User::create(['name' => 'Rh', 'username' => 'rh', 'password' => 'secret', 'role' => 'admin', 'department' => 'recursos humanos', 'active' => true]);
        $this->actingAs($hr)->get(route('home'))->assertRedirect(route('panels.rrhh'));
        $this->actingAs($hr)->get(route('panels.compras'))->assertForbidden();
        // Accesos directos según permisos y gráficas con datos.
        $this->actingAs($hr)->get(route('panels.rrhh'))->assertSee('Nueva alta')->assertSee('data-chart', false)->assertSee('Personal activo por departamento');
        $viewer = User::create(['name' => 'Ve', 'username' => 've', 'password' => 'secret', 'role' => 'user', 'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => ['ver']]]);
        $this->actingAs($viewer)->get(route('panels.rrhh'))->assertOk()->assertSee('Asistencia')->assertDontSee('Nueva alta');

        // Sin módulo propio con panel: el panel de control vehicular.
        $other = User::create(['name' => 'Otro', 'username' => 'otro', 'password' => 'secret', 'role' => 'user', 'department' => 'contabilidad', 'active' => true]);
        $this->actingAs($other)->get(route('home'))->assertRedirect(route('public.dashboard'));
    }

    public function test_hr_panel_lists_the_latest_hires_regardless_of_the_period(): void
    {
        $this->travelTo('2027-03-10 10:00');
        $person = fn (int $n, ?string $hired, bool $active = true) => Personnel::create(['employee_number' => (string) $n, 'first_name' => 'Persona'.$n, 'last_name' => 'Ruiz', 'active' => $active, 'hire_date' => $hired]);
        foreach (range(11, 21) as $n) {
            $person($n, '2027-01-'.$n);
        }
        $person(30, '2027-03-10', false);
        $person(31, '2027-03-11'); // ingreso programado: todavía no entra
        $person(32, null);
        $hr = User::create(['name' => 'Rh', 'username' => 'rh', 'password' => 'secret', 'role' => 'admin', 'department' => 'recursos humanos', 'active' => true]);

        $response = $this->actingAs($hr)->get(route('panels.rrhh', ['periodo' => 'semana']))->assertOk()
            ->assertSeeInOrder(['Últimos ingresos', '10/03/2027', 'Persona30', '(baja)', '21/01/2027', 'Persona21', 'Persona13']);
        $this->assertSame(['30', '21', '20', '19', '18', '17', '16', '15', '14', '13'], $response->viewData('hires')->pluck('employee_number')->all());

        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);
        $this->actingAs($admin)->get(route('panels.seguridad'))->assertDontSee('Últimos ingresos');
    }

    public function test_period_filter_weekly_summary_and_pdf_selection(): void
    {
        $this->travelTo('2027-03-10 10:00'); // miércoles
        SafetyIncident::create(['folio' => 'INF0327001', 'type' => 'accidente', 'occurred_at' => '2027-03-01 08:00', 'description' => 'Golpe']);
        SafetyIncident::create(['folio' => 'INF0327002', 'type' => 'accidente', 'occurred_at' => '2027-03-09 08:00', 'description' => 'Corte']);
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'secret', 'role' => 'superadmin', 'department' => 'sistemas', 'active' => true]);

        $this->actingAs($admin)->get(route('panels.seguridad', ['periodo' => 'semana']))->assertOk()
            ->assertSee('del 8 mar. 2027 al 14 mar. 2027')->assertSee('Accidentes (periodo / año)')->assertSee('1 / 2')
            ->assertSee('Accidentes e incidentes por semana')->assertSee('Sem 8 mar.')->assertSee('Generar PDF')->assertSee('Incluir Días sin accidentes en el PDF');
        $this->actingAs($admin)->get(route('panels.seguridad', ['periodo' => 'semana_pasada']))->assertSee('del 1 mar. 2027 al 7 mar. 2027')->assertSee('1 / 2');
        $this->actingAs($admin)->get(route('panels.seguridad'))->assertSee('Marzo 2027')->assertSee('2 / 2')->assertSee('Accidentes e incidentes por mes');
        $this->actingAs($admin)->get(route('panels.seguridad', ['periodo' => 'rango', 'desde' => '2027-03-05', 'hasta' => '2027-03-20']))
            ->assertSee('del 5 mar. 2027 al 20 mar. 2027')->assertSee('1 / 2');
        // Fechas no válidas o de más de un año: el mes en curso.
        $this->actingAs($admin)->get(route('panels.seguridad', ['periodo' => 'rango', 'desde' => '2025-01-01', 'hasta' => '2027-03-20']))->assertSee('Marzo 2027')->assertSee('2 / 2');
        $this->actingAs($admin)->get(route('panels.seguridad', ['periodo' => 'rango', 'desde' => 'x']))->assertOk()->assertSee('Marzo 2027');
    }
}
