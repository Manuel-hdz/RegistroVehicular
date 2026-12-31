<?php

namespace Tests\Feature;

use App\Models\HrUnit;
use App\Models\PayrollPresheet;
use App\Models\PayrollRun;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PayrollPresheetFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const WEEK = '2027-01-07';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-13 10:00:00');
    }

    private function user(string $name, array $modules, string $department = 'produccion'): User
    {
        return User::create(['username' => $name, 'name' => $name, 'password' => 'secret', 'role' => 'user', 'department' => $department, 'active' => true, 'module_actions' => $modules]);
    }

    private function person(string $name, string $unit, array $extra = []): Personnel
    {
        return Personnel::create($extra + ['employee_number' => 'T-'.$name, 'first_name' => $name, 'last_name' => 'Prueba', 'hire_date' => '2026-06-01', 'active' => true,
            'daily_salary' => 543.21, 'workday_hours' => '8', 'account_number' => '1234567890', 'cost_control_name' => $unit]);
    }

    private function send(HrUnit $unit, array $rows, bool $send = true)
    {
        return $this->put(route('presheets.update', [$unit, self::WEEK]), ['rows' => json_encode($rows), 'enviar' => $send ? '1' : '0']);
    }

    public function test_the_unit_captures_only_its_people_and_never_sees_salaries(): void
    {
        [$north, $south] = [HrUnit::create(['name' => 'NORTE']), HrUnit::create(['name' => 'SUR'])];
        $ana = $this->person('Ana', 'NORTE');
        $luis = $this->person('Luis', 'SUR');
        $this->person('Vieja', 'NORTE', ['active' => false, 'terminated_at' => '2026-12-01']);
        PersonnelCardexEntry::create(['personnel_id' => $ana->id, 'entry_date' => '2027-01-08', 'code' => 'F']);
        $boss = $this->user('jefe', ['prenomina' => ['ver', 'capturar']]);
        $north->users()->attach($boss);

        $this->actingAs($boss)->get(route('presheets.index'))->assertOk()->assertSee('NORTE')->assertDontSee('SUR');
        $page = $this->get(route('presheets.edit', [$north, self::WEEK]))->assertOk()->assertSee('Ana Prueba')->assertDontSee('Luis')->assertDontSee('Vieja')->assertDontSee('543.21');
        $this->assertSame(1, $page->viewData('suggested')[$ana->id]['absences']);
        $this->get(route('presheets.edit', [$south, self::WEEK]))->assertForbidden();
        $this->get(route('presheets.edit', [$north, '2027-01-08']))->assertNotFound();
        $this->get(route('payroll.index'))->assertForbidden();

        // Alguien de otra unidad en los datos enviados se ignora; más de 7 días se rechaza.
        $this->send($north, [$ana->id => ['absences' => 5, 'vacation' => 4]])->assertSessionHasErrors('rows');
        $this->send($north, [$ana->id => ['absences' => 1, 'double_hours' => 4], $luis->id => ['absences' => 3]], false)->assertSessionHasNoErrors();
        $sheet = PayrollPresheet::first();
        $this->assertSame(['borrador', [$ana->id]], [$sheet->status, $sheet->entries()->pluck('personnel_id')->all()]);
        $this->assertStringNotContainsString('543.21', json_encode($sheet->entries()->get()));
    }

    public function test_sent_sheet_is_locked_until_hr_returns_it(): void
    {
        $unit = HrUnit::create(['name' => 'NORTE']);
        $ana = $this->person('Ana', 'NORTE');
        $boss = $this->user('jefe', ['prenomina' => ['ver', 'capturar']]);
        $unit->users()->attach($boss);
        $hr = $this->user('rh', ['prenomina' => ['ver', 'devolver']], 'recursos humanos');

        $this->actingAs($boss)->send($unit, [$ana->id => ['sundays' => 1]])->assertSessionHasNoErrors()->assertRedirect(route('presheets.index', ['semana' => self::WEEK]));
        $this->send($unit, [$ana->id => ['sundays' => 0]])->assertStatus(422);
        $this->patch(route('presheets.reopen', [$unit, self::WEEK]))->assertForbidden();
        $this->actingAs($hr)->get(route('presheets.edit', [$unit, self::WEEK]))->assertOk()->assertSee('Devolver a la unidad');
        $this->patch(route('presheets.reopen', [$unit, self::WEEK]))->assertSessionHasNoErrors();
        $this->assertSame('borrador', PayrollPresheet::first()->status);

        // Entró alguien después de abrir la pantalla: no se envía incompleta.
        $this->person('Nueva', 'NORTE');
        $this->actingAs($boss)->send($unit, [$ana->id => ['sundays' => 1]])->assertSessionHasErrors('rows');
        $this->assertSame('borrador', PayrollPresheet::first()->status);
    }

    public function test_payroll_brings_the_sent_sheets(): void
    {
        [$north, $south] = [HrUnit::create(['name' => 'NORTE']), HrUnit::create(['name' => 'SUR'])];
        $ana = $this->person('Ana', 'NORTE');
        $luis = $this->person('Luis', 'SUR');
        $boss = $this->user('jefe', ['prenomina' => ['ver', 'capturar']]);
        $boss2 = $this->user('jefe2', ['prenomina' => ['ver', 'capturar']]);
        $north->users()->attach($boss);
        $south->users()->attach($boss2);
        $payer = $this->user('nominista', ['nominas' => ['ver', 'calcular', 'cerrar']], 'recursos humanos');
        $this->actingAs($payer)->post(route('payroll.store'), ['type' => 'ordinaria', 'frequency' => 'semanal', 'starts_on' => self::WEEK, 'pay_on' => '2027-01-13'])->assertSessionHasNoErrors();
        $run = PayrollRun::first();
        $slip = fn ($person) => $run->slips()->where('personnel_id', $person->id)->first();
        $this->put(route('payroll.incidents', $run), ['rows' => json_encode([$slip($ana)->id => ['absences' => 2]])]);

        $this->actingAs($boss)->send($north, [$ana->id => ['double_hours' => 4, 'notes' => 'Una guardia el sábado']])->assertSessionHasNoErrors();
        $this->actingAs($boss2)->send($south, [$luis->id => ['absences' => 1]], false)->assertSessionHasNoErrors();
        $this->post(route('payroll.presheets', $run))->assertForbidden();

        $this->actingAs($payer)->get(route('payroll.show', $run))->assertOk()->assertSee('Falta traerla');
        $this->post(route('payroll.presheets', $run))->assertSessionHasNoErrors();
        $this->assertEquals(['double_hours' => 4, 'unit_notes' => 'Una guardia el sábado'], $slip($ana)->inputs);
        $this->assertEquals([7, 543.21], [$slip($ana)->days_paid, $slip($ana)->lines()->where('code', 'extra_doble')->value('amount')]);
        $this->assertEquals(7, $slip($luis)->days_paid); // La del sur no se ha enviado.
        $this->get(route('payroll.show', $run))->assertSee('Ya está en esta nómina')->assertSee('Una guardia el sábado');

        $this->patch(route('payroll.status', $run), ['status' => 'cerrada'])->assertSessionHasNoErrors();
        $this->post(route('payroll.presheets', $run))->assertStatus(422);
    }
}
