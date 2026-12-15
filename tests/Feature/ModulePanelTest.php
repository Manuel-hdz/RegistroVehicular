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
}
