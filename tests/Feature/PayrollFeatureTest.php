<?php

namespace Tests\Feature;

use App\Http\Controllers\PayrollRunController;
use App\Models\AuditLog;
use App\Models\PayrollConcept;
use App\Models\PayrollParameter;
use App\Models\PayrollProfile;
use App\Models\PayrollRecurring;
use App\Models\PayrollRun;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Models\User;
use App\Services\Payroll\BbvaPayrollFile;
use App\Services\Payroll\PayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PayrollFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = ['ver', 'calcular', 'cerrar', 'configurar']): User
    {
        return User::firstOrCreate(['username' => 'nom-'.implode('-', $actions)], ['name' => 'Nominista', 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['nominas' => $actions]]);
    }

    private function person(float $daily, array $extra = []): Personnel
    {
        return Personnel::create($extra + ['employee_number' => 'T'.(Personnel::count() + 1), 'first_name' => 'Persona'.(Personnel::count() + 1), 'last_name' => 'Prueba',
            'hire_date' => '2026-06-01', 'active' => true, 'daily_salary' => $daily, 'workday_hours' => '8', 'account_number' => '1234567890', 'cost_control_name' => 'CHARCAS']);
    }

    private function payroll(array $data = []): PayrollRun
    {
        $this->actingAs($this->user())->post(route('payroll.store'), $data + ['type' => 'ordinaria', 'frequency' => 'semanal', 'starts_on' => '2027-01-07', 'pay_on' => '2027-01-13'])
            ->assertSessionHasNoErrors()->assertRedirect();

        return PayrollRun::latest('id')->first();
    }

    private function input(array $data = []): array
    {
        return $data + ['type' => 'ordinaria', 'frequency' => 'semanal', 'year' => 2027, 'daily_salary' => 500.0, 'day_hours' => 8, 'base_days' => 7, 'calendar_days' => 7, 'year_days' => 7,
            'weeks' => 1, 'service_years' => 1, 'payment_mode' => 'banco', 'payment_value' => null, 'registered_sbc' => null, 'infonavit_type' => null, 'infonavit_value' => 0.0,
            'alimony_percent' => 0.0, 'account_number' => '1', 'movements' => [], 'absences' => 0, 'leave' => 0, 'sick' => 0, 'vacation' => 0, 'double_hours' => 0, 'triple_hours' => 0,
            'rest_worked' => 0, 'sundays' => 0, 'used_aguinaldo' => 0, 'used_vacation_bonus' => 0, 'used_subsidy' => 0];
    }

    private function calculate(array $data = []): array
    {
        return app(PayrollCalculator::class)->calculate($this->input($data), PayrollParameter::for(Carbon::parse('2027-01-13')));
    }

    private function line(array $result, string $code): ?array
    {
        return collect($result['lines'])->firstWhere('code', $code);
    }

    public function test_week_with_mixed_payment_taxes_the_full_salary(): void
    {
        $bank = $this->calculate();
        // ISR: 308.35 + (3,500 - 3,372.12) x 17.92 %. SBC: 500 x 1.0493. IMSS: excedente de 3 UMA 0.4 %, 0.625 % y 1.75 % por 7 días.
        $this->assertSame([3500.0, 331.27, 524.65, 92.06, 3076.67], [$bank['gross'], $bank['isr'], $bank['sbc'], $bank['imss'], $bank['net']]);
        $this->assertSame([3076.67, 0.0], [$bank['bank_amount'], $bank['cash_amount']]);

        // Con parte en efectivo cambia el reparto, no los impuestos ni el costo patronal.
        $mixed = $this->calculate(['payment_mode' => 'porcentaje', 'payment_value' => 40]);
        $this->assertSame([1846.67, 1230.0], [$mixed['bank_amount'], $mixed['cash_amount']]);
        foreach (['isr', 'imss', 'sbc', 'taxable', 'employer_cost', 'net'] as $key) {
            $this->assertSame($bank[$key], $mixed[$key]);
        }
        $this->assertStringContainsString('menor al que resulta de su sueldo completo', implode(' ', $this->calculate(['registered_sbc' => 350])['warnings']));
        $this->assertSame(524.65, $this->calculate(['registered_sbc' => 350])['sbc']);
    }

    public function test_split_modes_never_exceed_the_net(): void
    {
        $this->assertSame([0.0, 1000.55], PayrollCalculator::split(1000.55, 'efectivo', null));
        $this->assertSame([500.55, 500.0], PayrollCalculator::split(1000.55, 'monto_efectivo', 500));
        $this->assertSame([800.55, 200.0], PayrollCalculator::split(1000.55, 'monto_banco', 800));
        $this->assertSame([0.55, 1000.0], PayrollCalculator::split(1000.55, 'monto_efectivo', 5000));
        $this->assertSame([1000.55, 0.0], PayrollCalculator::split(1000.55, 'monto_banco', 5000));
    }

    public function test_absences_overtime_and_minimum_wage(): void
    {
        // Una falta quita el día y 1/6 del séptimo.
        $this->assertEqualsWithDelta(5.833, $this->calculate(['absences' => 1])['days_paid'], 0.001);

        // 4 h dobles: 62.50 x 2 x 4 = 500, mitad exenta. 1 triple: 187.50, toda gravada.
        $extra = $this->calculate(['double_hours' => 4, 'triple_hours' => 1]);
        $this->assertSame([500.0, 250.0], [$this->line($extra, 'extra_doble')['amount'], $this->line($extra, 'extra_doble')['exempt']]);
        $this->assertSame([187.5, 187.5], [$this->line($extra, 'extra_triple')['amount'], $this->line($extra, 'extra_triple')['taxable']]);

        // Salario mínimo: sin retención y la cuota obrera la paga el patrón.
        $minimum = $this->calculate(['daily_salary' => 348.12]);
        $this->assertSame([0.0, 0.0, 2436.84], [$minimum['isr'], $minimum['imss'], $minimum['net']]);
        $this->assertArrayHasKey('Cuota obrera a cargo del patrón', $minimum['employer_detail']);

        // 400 diarios: ISR 217.80... menos subsidio de 635.50 / 30.4 x 7.
        $low = $this->calculate(['daily_salary' => 400.0]);
        $this->assertSame(146.33, $low['subsidy']);
        $this->assertSame(round(96.95 + (2800 - 1650.68) * 0.1088 - 146.33, 2), $low['isr']);
        $this->assertSame(5.5, $this->calculate(['daily_salary' => 400.0, 'used_subsidy' => 630])['subsidy']);
    }

    public function test_aguinaldo_uses_the_annual_exemption(): void
    {
        $result = $this->calculate(['type' => 'aguinaldo', 'frequency' => 'mensual', 'year_days' => 365]);
        $this->assertSame(7500.0, $result['gross']);
        $this->assertSame(round(7500 - 30 * 117.31, 2), $result['taxable']);
        // Promedio mensual 331.55 sobre 15,200: tasa marginal 17.92 %.
        $this->assertEqualsWithDelta(3980.70 * 0.1792, $result['isr'], 0.2);
        $this->assertSame(0.0, $result['imss']);
    }

    public function test_full_cycle_from_draft_to_paid(): void
    {
        $ana = $this->person(500);
        $luis = $this->person(600);
        $this->person(700, ['active' => false, 'terminated_at' => '2026-12-01']);
        $quincenal = $this->person(800);
        PayrollProfile::create(['personnel_id' => $quincenal->id, 'frequency' => 'quincenal']);
        PayrollProfile::create(['personnel_id' => $luis->id, 'payment_mode' => 'efectivo']);
        PersonnelCardexEntry::create(['personnel_id' => $ana->id, 'entry_date' => '2027-01-08', 'code' => 'F']);
        $loan = PayrollRecurring::create(['personnel_id' => $ana->id, 'payroll_concept_id' => PayrollConcept::where('name', 'Préstamo de la empresa')->value('id'),
            'amount' => 300, 'total' => 500, 'starts_on' => '2027-01-01']);

        $run = $this->payroll();
        $this->assertSame('2027-01-13', $run->ends_on->toDateString());
        $this->assertEqualsCanonicalizing([$ana->id, $luis->id], $run->slips->pluck('personnel_id')->all());
        $slip = $run->slips->firstWhere('personnel_id', $ana->id);
        $this->assertEqualsWithDelta(5.833, $slip->days_paid, 0.001);
        $this->assertSame(300.0, $slip->lines->firstWhere('payroll_recurring_id', $loan->id)->amount);

        // Incidencias capturadas y un bono de esta nómina sobreviven al recálculo.
        $this->put(route('payroll.incidents', $run), ['rows' => json_encode([$slip->id => ['absences' => 0, 'double_hours' => 2]])])->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('payroll.slips.movement', [$run, $slip]), ['concept_id' => PayrollConcept::where('name', 'Bonificación')->value('id'), 'amount' => 100])->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('payroll.recalculate', $run))->assertRedirect();
        $slip->refresh();
        $this->assertSame([7.0, 3850.0], [$slip->days_paid, $slip->gross]);
        $this->put(route('payroll.incidents', $run), ['rows' => json_encode([$slip->id => ['absences' => -1]])])->assertSessionHasErrors();

        foreach (['payroll.index', 'payroll.workers', 'payroll.recurrings', 'payroll.settings', 'payroll.accumulated'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('payroll.workers', ['editar' => $ana->id]))->assertOk()->assertSee('SBC registrado');
        $this->get(route('payroll.show', $run))->assertOk()->assertSee($ana->full_name);
        $this->get(route('payroll.slip', [$run, $slip]))->assertOk()->assertSee('Bonificación');
        $this->get(route('payroll.receipts', $run))->assertOk()->assertSee('BORRADOR');
        $this->get(route('payroll.cash', $run))->assertOk()->assertSee($luis->full_name)->assertDontSee($ana->full_name);
        $this->assertStringContainsString($ana->full_name, $bank = $this->get(route('payroll.export', [$run, 'banco']))->streamedContent());
        $this->assertStringNotContainsString($luis->full_name, $bank);
        $this->assertStringContainsString('Bonificación', $this->get(route('payroll.export', [$run, 'detalle']))->streamedContent());

        $this->patch(route('payroll.status', $run), ['status' => 'cerrada'])->assertSessionHasNoErrors()->assertRedirect();
        $this->put(route('payroll.incidents', $run), ['rows' => json_encode([$slip->id => ['absences' => 1]])])->assertStatus(422);
        $this->delete(route('payroll.destroy', $run))->assertStatus(422);
        $this->patch(route('payroll.status', $run), ['status' => 'pagada'])->assertRedirect();
        $this->patch(route('payroll.status', $run), ['status' => 'borrador'])->assertStatus(422);
        $this->get(route('payroll.accumulated', ['anio' => 2027]))->assertOk()->assertSee($ana->full_name);

        // El préstamo se detiene al llegar a su total.
        $next = $this->payroll(['starts_on' => '2027-01-14', 'pay_on' => '2027-01-20']);
        $this->assertSame(200.0, $next->slips->firstWhere('personnel_id', $ana->id)->lines->firstWhere('payroll_recurring_id', $loan->id)->amount);

        // Nadie entra dos veces en las mismas fechas, y la bitácora no guarda importes.
        $this->post(route('payroll.store'), ['type' => 'ordinaria', 'frequency' => 'semanal', 'starts_on' => '2027-01-14', 'pay_on' => '2027-01-20'])->assertSessionHasErrors('starts_on');
        $this->assertSame(2, PayrollRun::count());
        $this->assertFalse(AuditLog::where('subject_type', 'payroll_slips')->whereNotNull('after_values')->exists());
        $this->assertTrue(AuditLog::where('action', 'payroll.calculated')->exists());
    }

    public function test_bbva_file_has_108_positions_and_leaves_out_unusable_accounts(): void
    {
        $this->person(500, ['first_name' => 'José', 'last_name' => 'Muñoz', 'rfc' => 'MUPJ-800101-AB1']);
        $this->person(500, ['account_number' => '032180000118359719']);
        $this->person(500, ['account_number' => '012180001234567899']);
        $short = $this->person(500, ['account_number' => '12345678901']);
        $run = $this->payroll();

        $lines = explode("\r\n", trim($this->get(route('payroll.export', [$run, 'bbva']))->assertDownload('BORRADOR-'.$run->folio.'-bbva.txt')->streamedContent(), "\r\n"));
        $this->assertCount(2, $lines);
        $line = collect($lines)->first(fn ($l) => str_contains($l, 'MUNOZ'));
        $this->assertSame(108, strlen($line));
        $this->assertSame(['MUPJ800101AB1   ', '99', '1234567890          ', '000000000307667', '001001'],
            [substr($line, 9, 16), substr($line, 25, 2), substr($line, 27, 20), substr($line, 47, 15), substr($line, 102)]);
        $this->assertSame(['000000001', '000000002'], array_map(fn ($l) => substr($l, 0, 9), $lines));

        $other = $this->get(route('payroll.export', [$run, 'otros']))->assertOk()->streamedContent();
        $this->assertSame([110, '40032180000118359719  ', '032180'], [strlen($other), substr($other, 25, 22), substr($other, 102, 6)]);
        $this->get(route('payroll.show', $run))->assertOk()->assertSee('la cuenta tiene 11 dígitos')->assertSee($short->full_name);

        $this->assertSame('0123456789', BbvaPayrollFile::account('012180001234567899')['number']);
        $this->assertSame('la CLABE no es válida', BbvaPayrollFile::account('032180000118359710'));
        $this->assertSame('la cuenta tiene letras o signos', BbvaPayrollFile::account('NA'));
    }

    public function test_cannot_close_with_missing_salary(): void
    {
        $this->person(0);
        $run = $this->payroll();
        $this->from(route('payroll.show', $run))->patch(route('payroll.status', $run), ['status' => 'cerrada'])->assertSessionHasErrors('status');
        $this->assertTrue($run->fresh()->isDraft());
    }

    public function test_worker_payment_settings(): void
    {
        $ana = $this->person(500);
        $luis = $this->person(500);
        $this->actingAs($this->user())->put(route('payroll.workers.bulk'), ['personnel' => [$ana->id, $luis->id], 'frequency' => 'quincenal', 'payment_mode' => 'porcentaje', 'payment_value' => 120])
            ->assertSessionHasErrors('payment_value');
        $this->put(route('payroll.workers.bulk'), ['personnel' => [$ana->id, $luis->id], 'frequency' => 'quincenal', 'payment_mode' => 'monto_banco', 'payment_value' => 2500])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, PayrollProfile::where('payment_mode', 'monto_banco')->where('payment_value', 2500)->count());
        $this->put(route('payroll.workers.update', $ana), ['frequency' => 'semanal', 'payment_mode' => 'banco', 'included' => '0'])->assertSessionHasNoErrors()->assertRedirect();
        $profile = PayrollProfile::where('personnel_id', $ana->id)->first();
        $this->assertNull($profile->payment_value);
        $this->assertFalse($profile->included);
    }

    public function test_only_people_with_the_permission_see_payroll(): void
    {
        $run = tap($this->person(500), fn () => null) ? $this->payroll() : null;
        $make = fn (string $role, string $department) => User::create(['name' => 'X', 'username' => $role.$department, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true]);
        foreach ([$make('user', 'recursos humanos'), $make('admin', 'recursos humanos'), $make('admin', 'sistemas'), $make('admin', 'gerencia')] as $user) {
            $this->actingAs($user)->get(route('payroll.show', $run))->assertForbidden();
        }
        $this->actingAs($make('superadmin', 'sistemas'))->get(route('payroll.show', $run))->assertOk();
        $reader = $this->user(['ver']);
        $this->actingAs($reader)->get(route('payroll.show', $run))->assertOk()->assertDontSee('id="payIncidents"', false);
        $this->post(route('payroll.recalculate', $run))->assertForbidden();
        $this->patch(route('payroll.status', $run), ['status' => 'cerrada'])->assertForbidden();
        $this->get(route('payroll.workers'))->assertForbidden();
    }

    public function test_warns_when_yearly_values_are_missing_and_counts_bills(): void
    {
        $january = PayrollParameter::for(Carbon::parse('2027-01-15'));
        $this->assertNull($january->staleReason(Carbon::parse('2027-01-15')));
        $this->assertStringContainsString('UMA', $january->staleReason(Carbon::parse('2027-02-03')));
        $this->assertStringContainsString('2028', PayrollParameter::for(Carbon::parse('2028-01-05'))->staleReason(Carbon::parse('2028-01-05')));

        $pieces = array_filter(PayrollRunController::denominations(1786.5));
        $this->assertSame(['1000' => 1, '500' => 1, '200' => 1, '50' => 1, '20' => 1, '10' => 1, '5' => 1, '1' => 1, '0.5' => 1], $pieces);
        $this->assertSame('2027-02-28', PayrollRunController::periodEnd(Carbon::parse('2027-02-16'), 'quincenal')->toDateString());
    }
}
