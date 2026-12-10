<?php

namespace Tests\Feature;

use App\Models\ConcretePour;
use App\Models\MineAdvance;
use App\Models\ProductionLog;
use App\Models\SafetyFinding;
use App\Models\SafetyInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementDashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department, string $role = 'user'): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true]);
    }

    public function test_management_sees_month_indicators_and_others_do_not(): void
    {
        ProductionLog::create(['produced_on' => '2026-11-30', 'destination' => 'COLADOS', 'volume' => 120.5]);
        ProductionLog::create(['produced_on' => '2026-10-31', 'destination' => 'COLADOS', 'volume' => 999]);
        ConcretePour::create(['poured_on' => '2026-11-03', 'client' => 'X', 'pour_type' => 'BOMBEO', 'volume' => 7, 'amount' => 15000, 'paid' => false]);
        MineAdvance::create(['folio' => 'BAV1126001', 'advanced_on' => '2026-11-04', 'work' => 'RAMPA', 'advance' => 3.25]);
        $inspection = SafetyInspection::create(['folio' => 'REC1126001', 'inspected_on' => '2026-11-02', 'responsible' => 'Y']);
        SafetyFinding::create(['safety_inspection_id' => $inspection->id, 'finding' => 'Sin guarda']);

        $page = $this->actingAs($this->user('gerente', 'gerencia'))->get(route('management.index', ['mes' => '2026-11']))->assertOk();
        $page->assertSee('120.5 m³')->assertSee('3.3 m')->assertSee('$15,000')->assertSee('999.0')->assertSee('Noviembre 2026');
        $this->assertSame(1, $page->viewData('openFindings'));
        $this->actingAs($this->user('root', 'sistemas', 'superadmin'))->get(route('management.index', ['mes' => 'basura']))->assertOk();
        $this->actingAs($this->user('compras1', 'compras'))->get(route('management.index'))->assertForbidden();
    }
}
