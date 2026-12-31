<?php

namespace App\Services\Payroll;

use App\Models\PayrollParameter;

/**
 * Cálculo de un recibo, sin tocar la base de datos.
 * El reparto banco/efectivo se hace al final, sobre el neto: ISR, IMSS y prestaciones se calculan sobre todo el sueldo,
 * porque la forma de pago no cambia lo que grava ni lo que cotiza (LISR art. 94; LSS art. 27).
 */
class PayrollCalculator
{
    private const DAYS_PER_MONTH = 30.4;

    /** LFT art. 76: días de vacaciones por año de servicio cumplido. */
    public static function vacationDays(int $years): int
    {
        return $years <= 5 ? 10 + 2 * max(1, $years) : 22 + 2 * intdiv($years - 6, 5);
    }

    /** Factor de integración: sueldo + aguinaldo + prima vacacional. */
    public static function integrationFactor(int $years, PayrollParameter $p): float
    {
        return round(1 + ($p->aguinaldo_days + self::vacationDays($years) * $p->vacation_bonus_percent / 100) / 365, 4);
    }

    public static function isr(float $base, string $frequency, int $year): float
    {
        if ($base <= 0) {
            return 0;
        }
        $tables = config('nomina.isr');
        $row = collect(($tables[$year] ?? end($tables))[$frequency])->last(fn ($r) => $base >= $r[0]) ?? [0, 0, 1.92];

        return round($row[1] + ($base - $row[0]) * $row[2] / 100, 2);
    }

    /** @return array{0: float, 1: float} [banco, efectivo] */
    public static function split(float $net, string $mode, ?float $value): array
    {
        $net = max(0, round($net, 2));
        $cash = match ($mode) {
            'efectivo' => $net,
            'porcentaje' => $net * min(100, max(0, (float) $value)) / 100,
            'monto_efectivo' => min($net, (float) $value),
            'neto', 'monto_banco' => max(0, $net - (float) $value),
            default => 0,
        };
        // Con pago mixto el sobre lleva pesos cerrados y los centavos van al banco.
        $cash = $mode === 'efectivo' ? $cash : floor(round($cash, 2));

        return [round($net - $cash, 2), round($cash, 2)];
    }

    /**
     * Percepción que falta para que un periodo sin incidencias dé el neto pactado, ya con su ISR e IMSS.
     * El neto pactado es antes de INFONAVIT, pensión, FONACOT, préstamos y bonos; si entró o salió a medio periodo, va en proporción.
     */
    private function complement(array $in, PayrollParameter $p, array &$warnings): float
    {
        $target = round((float) ($in['agreed_net'] ?? 0) * $in['base_days'] / max(1, $in['period_days'] ?? $in['base_days']), 2);
        if ($target <= 0) {
            return 0;
        }
        $plain = ['agreed_net' => null, 'movements' => [], 'infonavit_type' => null, 'alimony_percent' => 0]
            + array_fill_keys(['absences', 'leave', 'sick', 'vacation', 'double_hours', 'triple_hours', 'rest_worked', 'sundays'], 0) + $in;
        $net = fn (int $cents) => $this->calculate(['complement' => $cents / 100] + $plain, $p)['net'];
        if (($alone = $net(0)) >= $target) {
            if ($alone > $target) {
                $warnings[] = 'Su sueldo diario da un neto de $'.number_format($alone, 2).', más que el pactado ($'.number_format($target, 2).'): se paga el de su sueldo.';
            }

            return 0;
        }
        // Bisección en centavos: el neto sube con el complemento, salvo saltos hacia abajo al perder el subsidio, que no la confunden.
        [$low, $high] = [0, (int) round($target * 200)];
        while ($high - $low > 1) {
            $middle = intdiv($low + $high, 2);
            $net($middle) < $target ? $low = $middle : $high = $middle;
        }

        return $high / 100;
    }

    /**
     * @param  array<string, mixed>  $in  ver PayrollRunBuilder::input()
     * @return array<string, mixed> columnas del recibo, más 'lines'
     */
    public function calculate(array $in, PayrollParameter $p): array
    {
        $daily = (float) $in['daily_salary'];
        $lines = [];
        $warnings = [];
        $add = function (string $code, string $name, string $kind, ?string $sat, float $amount, float $taxable = 0, ?float $quantity = null, array $extra = []) use (&$lines) {
            $amount = round($amount, 2);
            if ($amount > 0) {
                $taxable = min($amount, round($taxable, 2));
                $lines[] = $extra + ['code' => $code, 'name' => $name, 'kind' => $kind, 'sat_code' => $sat, 'amount' => $amount, 'taxable' => $kind === 'percepcion' ? $taxable : 0,
                    'exempt' => $kind === 'percepcion' ? round($amount - $taxable, 2) : 0, 'quantity' => $quantity, 'source' => 'auto', 'payroll_concept_id' => null, 'payroll_recurring_id' => null];
            }
        };
        // Con salario mínimo: tiempo extra exento, sin retención si solo gana eso, y la cuota obrera la paga el patrón (LISR 93-I y 96; LSS 36).
        $aguinaldo = $in['type'] === 'aguinaldo';
        // Lo que falta para el neto pactado es parte del sueldo: grava y cotiza como lo demás.
        $complement = $in['complement'] ?? ($aguinaldo || $daily <= 0 ? 0.0 : $this->complement($in, $p, $warnings));
        $complementPerDay = $in['calendar_days'] > 0 ? $complement / $in['calendar_days'] : 0;
        $minimum = $daily + $complementPerDay <= $p->minimum_wage;
        if ($daily <= 0) {
            $warnings[] = 'Sin sueldo diario en su expediente.';
        } elseif ($daily < $p->minimum_wage) {
            $warnings[] = 'Sueldo diario menor al salario mínimo ($'.number_format($p->minimum_wage, 2).').';
        }

        $daysPaid = 0.0;
        if ($aguinaldo) {
            $daysPaid = round($p->aguinaldo_days * min(365, $in['year_days']) / 365, 3);
            $amount = round($daily * $daysPaid, 2);
            $add('aguinaldo', 'Aguinaldo', 'percepcion', '002', $amount, $amount - min($amount, max(0, 30 * $p->uma - $in['used_aguinaldo'])), $daysPaid);
        } else {
            $off = ($in['absences'] + $in['leave']) * ($p->seventh_day ? 7 / 6 : 1) + $in['sick'];
            $daysPaid = round(max(0, $in['base_days'] - $off), 3);
            $vacation = min($in['vacation'], $daysPaid);
            $add('sueldo', 'Sueldo', 'percepcion', '001', $daily * ($daysPaid - $vacation), $daily * ($daysPaid - $vacation), round($daysPaid - $vacation, 3));
            $add('vacaciones', 'Vacaciones', 'percepcion', '001', $daily * $vacation, $daily * $vacation, $vacation);

            $part = $in['base_days'] > 0 ? round($complement * $daysPaid / $in['base_days'], 2) : 0;
            $add('complemento', 'Complemento a neto pactado', 'percepcion', '038', $part, $part);

            $bonus = round($daily * $in['vacation'] * $p->vacation_bonus_percent / 100, 2);
            $add('prima_vacacional', 'Prima vacacional', 'percepcion', '021', $bonus, $bonus - min($bonus, max(0, 15 * $p->uma - $in['used_vacation_bonus'])), $in['vacation']);

            $hour = $in['day_hours'] > 0 ? $daily / $in['day_hours'] : 0;
            $double = round($hour * 2 * $in['double_hours'], 2);
            $rest = round($daily * 2 * $in['rest_worked'], 2);
            // Exento: la mitad de dobles y descansos trabajados, hasta 5 UMA por semana; las triples gravan completas.
            $exempt = $minimum ? $double + $rest : min(($double + $rest) / 2, 5 * $p->uma * $in['weeks']);
            $share = $double + $rest > 0 ? $exempt / ($double + $rest) : 0;
            $add('extra_doble', 'Horas extra dobles', 'percepcion', '019', $double, $double * (1 - $share), $in['double_hours']);
            $add('extra_triple', 'Horas extra triples', 'percepcion', '019', $hour * 3 * $in['triple_hours'], $hour * 3 * $in['triple_hours'], $in['triple_hours']);
            $add('descanso_trabajado', 'Descanso o festivo trabajado', 'percepcion', '001', $rest, $rest * (1 - $share), $in['rest_worked']);
            $sunday = round($daily * 0.25 * $in['sundays'], 2);
            $add('prima_dominical', 'Prima dominical', 'percepcion', '020', $sunday, $sunday - min($sunday, $p->uma * $in['sundays']), $in['sundays']);

            $limit = config('nomina.double_hours_per_week.'.$in['year'], 9) * $in['weeks'];
            if ($in['double_hours'] > $limit) {
                $warnings[] = 'Pasa de '.round($limit, 1).' horas dobles en el periodo: el excedente se paga triple.';
            }
            if ($in['calendar_days'] < $in['absences'] + $in['leave'] + $in['sick'] + $in['vacation']) {
                $warnings[] = 'Las faltas, permisos, incapacidad y vacaciones suman más días que el periodo.';
            }
        }

        $fixedPerDay = $complementPerDay;
        foreach ($in['movements'] as $m) {
            if ($m['kind'] === 'percepcion') {
                $add('concepto', $m['name'], 'percepcion', $m['sat_code'], $m['amount'], $m['taxable'] ? $m['amount'] : 0, null, $m['link']);
                if ($m['integrates'] && $m['link']['source'] === 'fijo' && $in['calendar_days'] > 0) {
                    $fixedPerDay += $m['amount'] / $in['calendar_days'];
                }
            }
        }
        $sum = function (string $key, string $kind) use (&$lines) {
            return round(array_sum(array_column(array_filter($lines, fn ($l) => $l['kind'] === $kind), $key)), 2);
        };
        $gross = $sum('amount', 'percepcion');
        $taxable = $sum('taxable', 'percepcion');

        // Salario base de cotización
        $computed = round($daily * self::integrationFactor($in['service_years'], $p) + $fixedPerDay, 2);
        $registered = (float) ($in['registered_sbc'] ?? 0);
        $sbc = $daily > 0 ? round(min(25 * $p->uma, max($p->minimum_wage, $computed, $registered)), 2) : 0;
        if ($registered > 0 && $registered < min($computed, 25 * $p->uma) - 0.05) {
            $warnings[] = 'El SBC registrado en el IMSS ($'.number_format($registered, 2).') es menor al que resulta de su sueldo completo ($'.number_format($computed, 2).'): falta la modificación de salario.';
        }

        // ISR y subsidio
        $isr = 0.0;
        $subsidy = 0.0;
        if ($aguinaldo) {
            // Reglamento de la LISR, art. 174: tasa del promedio mensual.
            $month = $daily * self::DAYS_PER_MONTH;
            $average = $taxable / 365 * self::DAYS_PER_MONTH;
            if ($average > 0) {
                $isr = round($taxable * (self::isr($month + $average, 'mensual', $in['year']) - self::isr($month, 'mensual', $in['year'])) / $average, 2);
            }
        } elseif (! ($minimum && $taxable <= round($daily * $daysPaid, 2) + 0.01)) {
            $isr = self::isr($taxable, $in['frequency'], $in['year']);
            if ($in['base_days'] > 0 && $taxable / $in['base_days'] * self::DAYS_PER_MONTH <= $p->subsidy_limit) {
                $monthly = round($p->uma * self::DAYS_PER_MONTH, 2) * $p->subsidy_percent / 100;
                $subsidy = round(min($isr, $monthly / self::DAYS_PER_MONTH * $in['base_days'], max(0, $monthly - $in['used_subsidy'])), 2);
            }
        }
        $add('isr', 'ISR', 'deduccion', '002', $isr - $subsidy);

        // IMSS: en el aguinaldo no hay cuotas
        $imss = 0.0;
        $employer = [];
        if (! $aguinaldo && $sbc > 0) {
            $rates = config('nomina.imss');
            $sickDays = max(0, $in['calendar_days'] - $in['sick']);
            $workDays = max(0, $sickDays - $in['absences'] - $in['leave']); // Con faltas solo se cotiza enfermedades y maternidad (LSS art. 31).
            $excess = max(0, $sbc - 3 * $p->uma);
            $quota = fn (array $r) => round(($excess * $r['excess'] + $sbc * ($r['medical'] + $r['cash'])) / 100 * $sickDays, 2);
            $imss = $quota($rates['worker']) + round($sbc * ($rates['worker']['disability'] + $rates['worker']['old_age']) / 100 * $workDays, 2);
            $e = $rates['employer'];
            $oldAge = $rates['old_age'][$in['year']] ?? end($rates['old_age']);
            $oldAgeRate = $sbc <= $p->minimum_wage ? $rates['old_age_minimum'] : (collect($oldAge)->first(fn ($r) => $sbc <= $r[0] * $p->uma) ?? end($oldAge))[1];
            $employer = [
                'IMSS patronal' => round($p->uma * $e['fixed'] / 100 * $sickDays + $quota($e) + $sbc * ($e['disability'] + $e['childcare'] + (float) $p->risk_premium) / 100 * $workDays, 2),
                'Retiro, cesantía y vejez' => round($sbc * ($e['retirement'] + $oldAgeRate) / 100 * $workDays, 2),
                'INFONAVIT patronal' => round($sbc * $e['housing'] / 100 * $workDays, 2),
            ];
            if ($minimum) {
                $employer['Cuota obrera a cargo del patrón'] = round($imss, 2);
                $imss = 0.0;
            }
            $imss = round(min($imss, max(0, $gross - $isr + $subsidy)), 2);
            $add('imss', 'IMSS', 'deduccion', '001', $imss);
        }
        if ($p->state_tax_percent) {
            $employer['Impuesto sobre nómina'] = round($gross * $p->state_tax_percent / 100, 2);
        }

        // Demás descuentos, en orden y sin dejar el neto en negativo
        $left = round($gross - ($isr - $subsidy) - $imss, 2);
        $base = $left;
        $take = function (string $code, string $name, ?string $sat, float $amount, array $extra = []) use (&$left, &$warnings, $add) {
            $applied = round(min($amount, max(0, $left)), 2);
            if ($applied < round($amount, 2)) {
                $warnings[] = 'No alcanzó para descontar completo: '.$name.' (faltaron $'.number_format($amount - $applied, 2).').';
            }
            $left = round($left - $applied, 2);
            $add($code, $name, 'deduccion', $sat, $applied, 0, null, $extra);
        };
        if ($in['alimony_percent'] > 0) {
            $take('pension', 'Pensión alimenticia', '007', $base * $in['alimony_percent'] / 100);
        }
        if (! $aguinaldo && $in['infonavit_type'] && $in['infonavit_value'] > 0) {
            $take('infonavit', 'Crédito INFONAVIT', '010', $in['infonavit_type'] === 'porcentaje'
                ? $sbc * $in['infonavit_value'] / 100 * $in['calendar_days']
                : $in['infonavit_value'] * 12 / 365 * $in['calendar_days']);
        }
        foreach ($in['movements'] as $m) {
            if ($m['kind'] === 'deduccion') {
                $take('concepto', $m['name'], $m['sat_code'], $m['amount'], $m['link']);
            }
        }

        $deductions = $sum('amount', 'deduccion');
        $net = round($gross - $deductions, 2);
        [$bank, $cash] = self::split($net, $in['payment_mode'], $in['payment_value']);
        if ($bank > 0 && blank($in['account_number'])) {
            $warnings[] = 'Tiene pago al banco y no hay cuenta en su expediente.';
        }

        return ['sbc' => $sbc, 'days_paid' => $daysPaid, 'gross' => $gross, 'taxable' => $taxable, 'isr' => round($isr - $subsidy, 2), 'subsidy' => $subsidy, 'imss' => $imss,
            'deductions' => $deductions, 'net' => $net, 'bank_amount' => $bank, 'cash_amount' => $cash, 'employer_cost' => round(array_sum($employer), 2),
            'employer_detail' => $employer, 'warnings' => $warnings, 'lines' => $lines];
    }
}
