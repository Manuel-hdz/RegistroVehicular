<?php

namespace Tests\Feature;

use App\Mail\FindingAlertMail;
use App\Models\HrUnit;
use App\Models\PayrollPresheet;
use App\Models\PayrollPresheetDesignee;
use App\Models\PayrollRun;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Models\User;
use App\Support\PresheetDeadline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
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

    private function designate(HrUnit $unit, User $user, ?string $email = null): PayrollPresheetDesignee
    {
        return PayrollPresheetDesignee::create(['hr_unit_id' => $unit->id, 'user_id' => $user->id, 'email' => $email]);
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
        $this->designate($north, $boss);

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
        $this->designate($unit, $boss);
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
        $this->designate($north, $boss);
        $this->designate($south, $boss2);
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

    public function test_hr_designates_who_captures_and_the_permission_follows(): void
    {
        [$north, $south] = [HrUnit::create(['name' => 'NORTE']), HrUnit::create(['name' => 'SUR'])];
        $boss = $this->user('jefe', ['mantenimiento' => ['ver']]);
        $hr = $this->user('rh', ['prenomina' => ['configurar']], 'recursos humanos');
        // Capturar no basta para designar, ni estar marcado en Reclutamiento para capturar.
        $other = $this->user('otro', ['prenomina' => ['ver', 'capturar']]);
        $north->users()->attach($other);
        $this->actingAs($other)->get(route('presheets.settings'))->assertForbidden();
        $this->post(route('presheets.designees.store'), ['hr_unit_id' => $north->id, 'user_id' => $other->id])->assertForbidden();
        $this->get(route('presheets.edit', [$north, self::WEEK]))->assertForbidden();

        $this->actingAs($hr)->get(route('presheets.settings'))->assertOk()->assertSee('Nadie designado');
        foreach ([$north, $south] as $unit) {
            $this->post(route('presheets.designees.store'), ['hr_unit_id' => $unit->id, 'user_id' => $boss->id, 'email' => 'jefe@example.com'])->assertSessionHasNoErrors();
        }
        $this->assertEquals(['prenomina' => ['ver', 'capturar'], 'mantenimiento' => ['ver']], $boss->fresh()->module_actions);
        $this->get(route('presheets.settings'))->assertSee('jefe@example.com');
        $this->actingAs($boss->fresh())->get(route('presheets.edit', [$north, self::WEEK]))->assertOk();

        [$first, $second] = PayrollPresheetDesignee::orderBy('id')->get()->all();
        $this->actingAs($hr)->delete(route('presheets.designees.destroy', $first))->assertSessionHasNoErrors();
        $this->assertTrue($boss->fresh()->canPerform('prenomina', 'capturar'));
        $this->delete(route('presheets.designees.destroy', $second));
        $this->assertSame(['mantenimiento' => ['ver']], $boss->fresh()->module_actions);
    }

    public function test_deadline_warns_on_screen_and_by_mail_only_once(): void
    {
        Mail::fake();
        [$north, $empty] = [HrUnit::create(['name' => 'NORTE']), HrUnit::create(['name' => 'VACIA'])];
        $ana = $this->person('Ana', 'NORTE');
        $boss = $this->user('jefe', ['prenomina' => ['ver', 'capturar']]);
        $noMail = $this->user('sincorreo', ['prenomina' => ['ver', 'capturar']]);
        $this->designate($north, $boss, 'jefe@example.com');
        $this->designate($empty, $boss, 'jefe@example.com');
        $this->designate($north, $noMail);
        $hr = $this->user('rh', ['prenomina' => ['configurar']], 'recursos humanos');

        Carbon::setTestNow('2027-01-08 09:00:00');
        $this->assertSame(0, PresheetDeadline::remind());
        $this->actingAs($hr)->put(route('presheets.rule'), ['day' => 3, 'time' => '12:00', 'notice' => 1])->assertSessionHasErrors('day');
        $this->put(route('presheets.rule'), ['day' => 5, 'time' => '12:00', 'notice' => 1])->assertSessionHasNoErrors(); // martes 12 a las 12:00

        Carbon::setTestNow('2027-01-11 11:59:00');
        $this->assertCount(0, PresheetDeadline::pendingFor($boss));
        Carbon::setTestNow('2027-01-11 12:00:00');
        // Lo dispara el uso del sistema, sin tarea programada; la unidad sin gente no se avisa.
        $this->actingAs($noMail)->get(route('presheets.index'))->assertOk()->assertSee('Falta enviar la pre-nómina de NORTE');
        Mail::assertSentCount(1);
        Mail::assertSent(FindingAlertMail::class, fn ($mail) => $mail->hasTo('jefe@example.com') && $mail->title === 'Falta enviar la pre-nómina de NORTE');
        $this->assertSame(0, PresheetDeadline::remind());
        $this->actingAs($hr)->get(route('presheets.index'))->assertSee('12/01/2027 12:00')->assertDontSee('Falta enviar la pre-nómina');

        // Solo esta semana: miércoles a las 10:00.
        $this->put(route('presheets.week', self::WEEK), ['deadline' => '2027-02-10T10:00'])->assertSessionHasErrors('deadline');
        $this->put(route('presheets.week', self::WEEK), ['deadline' => '2027-01-13T10:00'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-19 12:00', PresheetDeadline::for(Carbon::parse('2027-01-14'))->format('Y-m-d H:i'));
        Carbon::setTestNow('2027-01-13 10:01:00');
        $this->assertSame([1, 0], [PresheetDeadline::remind(), PresheetDeadline::remind()]);
        $this->actingAs($boss)->get(route('presheets.index'))->assertSee('Venció la pre-nómina de NORTE');

        // Todavía puede enviarla y el aviso desaparece.
        $this->send($north, [$ana->id => ['sundays' => 1]])->assertSessionHasNoErrors();
        $this->get(route('presheets.index'))->assertDontSee('Venció la pre-nómina')->assertSee('Fuera de fecha');

        // Una semana con la nómina cerrada ya no se reclama.
        PayrollPresheet::query()->update(['status' => 'borrador']);
        $this->assertCount(1, PresheetDeadline::pendingFor($boss));
        PayrollRun::create(['folio' => 'N-1', 'type' => 'ordinaria', 'frequency' => 'semanal', 'starts_on' => self::WEEK, 'ends_on' => '2027-01-13', 'pay_on' => '2027-01-13', 'status' => 'cerrada']);
        $this->assertCount(0, PresheetDeadline::pendingFor($boss));
    }
}
