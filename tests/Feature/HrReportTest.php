<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\PersonnelDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_reports(): void
    {
        $this->travelTo('2027-03-10 10:00');
        $user = User::create(['name' => 'Rh', 'username' => 'rh', 'password' => 'secret', 'role' => 'user', 'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => ['ver']]]);
        $complete = Personnel::create(['employee_number' => '1', 'first_name' => 'Ana', 'last_name' => 'Completa', 'department' => 'ZARPEO', 'position' => 'Operador', 'active' => true,
            'documents_not_applicable' => array_keys(PersonnelDocument::TYPES), 'birth_date' => '1990-03-05', 'hire_date' => '2020-03-20',
            'contract_type' => 'Determinado', 'contract_ends_on' => '2027-03-25']);
        $pending = Personnel::create(['employee_number' => '2', 'first_name' => 'Beto', 'last_name' => 'Pendiente', 'department' => 'ZARPEO', 'position' => 'Ayudante', 'active' => true,
            'birth_date' => '1985-07-01', 'hire_date' => '2027-01-15', 'contract_ends_on' => '2027-06-30']);
        $pending->documents()->create(['type' => 'ine', 'original_name' => 'ine.pdf', 'path' => 'x']);
        Personnel::create(['employee_number' => '3', 'first_name' => 'Ciro', 'last_name' => 'Baja', 'department' => 'MAC', 'active' => false]);
        $pending->movements()->create(['type' => 'alta', 'moved_on' => '2027-01-15', 'department' => 'ZARPEO', 'source' => 'sistema']);
        $pending->movements()->create(['type' => 'baja', 'moved_on' => '2027-02-01', 'department' => 'MAC', 'notes' => 'Renuncia voluntaria', 'source' => 'sistema']);
        $pending->movements()->create(['type' => 'baja', 'moved_on' => '2026-11-01', 'department' => 'MAC', 'notes' => 'Fuera de periodo', 'source' => 'sistema']);

        $this->actingAs($user)->get(route('hr-reports.files'))->assertOk()
            ->assertSee('Beto')->assertSee('1 de 15')->assertDontSee('Completa')->assertDontSee('Ciro');
        $this->actingAs($user)->get(route('hr-reports.files', ['todos' => 1]))->assertOk()->assertSee('Completa')->assertSee('15 de 15');
        $this->actingAs($user)->get(route('hr-reports.movements'))->assertOk()
            ->assertSee('Renuncia voluntaria')->assertDontSee('Fuera de periodo')->assertSee('50.0%');
        $this->actingAs($user)->get(route('hr-reports.headcount'))->assertOk()->assertSee('ZARPEO')->assertSee('Ayudante')->assertDontSee('MAC');
        $this->actingAs($user)->get(route('hr-reports.contracts'))->assertOk()->assertSee('25/03/2027')->assertDontSee('30/06/2027')->assertSee('Sin capturar');
        $this->actingAs($user)->get(route('hr-reports.birthdays'))->assertOk()->assertSee('Completa')->assertSee('37 años')->assertSee('7 años')->assertDontSee('Pendiente');
        $this->actingAs($user)->get(route('hr-reports.birthdays', ['mes' => 7]))->assertOk()->assertSee('Pendiente');
    }
}
