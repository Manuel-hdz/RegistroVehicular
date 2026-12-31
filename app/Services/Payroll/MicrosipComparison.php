<?php

namespace App\Services\Payroll;

use App\Models\PayrollParameter;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\Personnel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Compara una nómina ordinaria con el listado de Microsip, persona por persona. No cambia ningún recibo. */
class MicrosipComparison
{
    /** Diferencia que se considera redondeo. */
    public const TOLERANCE = 1.0;

    public const GROUPS = [
        'sueldo' => 'Sueldo y vacaciones', 'extra' => 'Horas extra', 'festivo' => 'Descanso o festivo trabajado', 'dominical' => 'Prima dominical',
        'prima_vacacional' => 'Prima vacacional', 'otras_percepciones' => 'Despensa, premios y bonos',
        'isr' => 'ISR', 'imss' => 'IMSS', 'infonavit' => 'INFONAVIT', 'pension' => 'Pensión alimenticia', 'fonacot' => 'FONACOT', 'otros_descuentos' => 'Préstamos y otros descuentos',
    ];

    public const STATUSES = ['igual' => 'Coincide', 'sueldo' => 'Sueldo diario distinto', 'concepto' => 'Mismo sueldo, otro importe'];

    public function __construct(private readonly PayrollCalculator $calculator) {}

    /** Grupo de un concepto por su nombre: sirve igual para los de Microsip y los del recibo. */
    public static function group(string $name, string $kind): string
    {
        $name = Str::lower(Str::ascii(Str::squish($name)));
        $rules = $kind === 'deduccion'
            ? ['infonavit' => '/infonavit/', 'fonacot' => '/fonacot/', 'pension' => '/^pension/', 'isr' => '/^isr|subsidio/', 'imss' => '/seguro social|^imss/']
            : ['dominical' => '/^prima dominical/', 'prima_vacacional' => '/^prima vacacional/', 'extra' => '/^horas extra/', 'festivo' => '/festivo|^descanso/', 'sueldo' => '/^(sueldo|septimo dia|vacaciones$)/'];
        foreach ($rules as $group => $pattern) {
            if (preg_match($pattern, $name)) {
                return $group;
            }
        }

        return $kind === 'deduccion' ? 'otros_descuentos' : 'otras_percepciones';
    }

    /** Días de IMSS que cobra Microsip por semana: los del mes entre sus semanas de pago (31 / 5 = 6.2). */
    public static function imssDays(PayrollRun $run, ?string $date): float
    {
        if ($run->frequency !== 'semanal') {
            return $run->periodDays();
        }
        $pay = Carbon::parse($date ?? $run->ends_on);
        $weeks = intdiv($pay->day - 1, 7) + 1 + intdiv($pay->daysInMonth - $pay->day, 7);

        return $pay->daysInMonth / $weeks;
    }

    /** @param array<string, mixed> $listing lo que regresa MicrosipListing::read() */
    public function compare(PayrollRun $run, array $listing): array
    {
        $slips = $run->slips()->with(['lines', 'personnel'])->get();
        $people = Personnel::get(['id', 'first_name', 'last_name', 'middle_name', 'active', 'cost_control_name']);
        [$pairs, $similar] = $this->match(array_column($listing['rows'], 'name'), $slips->pluck('name', 'id')->all());
        $imssDays = self::imssDays($run, $listing['date']);
        $factor = $run->periodDays() ? $imssDays / $run->periodDays() : 1;
        $parameter = PayrollParameter::for(Carbon::parse($listing['date'] ?? $run->pay_on));

        $rows = [];
        $missing = [];
        foreach ($listing['rows'] as $i => $theirs) {
            if (isset($pairs[$i])) {
                $slip = $slips->firstWhere('id', $pairs[$i]);
                $rows[] = $this->row($theirs, $slip, $factor, $listing['full']) + ['similar' => isset($similar[$i]) ? $theirs['name'] : null,
                    'check' => $listing['full'] ? $this->check($run, $theirs, $slip, $parameter, $factor) : null];
            } else {
                $missing[] = $theirs;
            }
        }
        [$known] = $this->match(array_column($missing, 'name'), $people->pluck('full_name', 'id')->all());
        $onlyMicrosip = collect($missing)->map(function ($row, $i) use ($known, $people, $run) {
            $person = isset($known[$i]) ? $people->firstWhere('id', $known[$i]) : null;
            $other = $person && $run->unit && $person->cost_control_name !== $run->unit;

            return ['name' => $row['name'], 'net' => $row['net'], 'other_unit' => $other, 'reason' => match (true) {
                ! $person => 'No está en Personal con ese nombre',
                $other => 'Es de otra unidad: '.($person->cost_control_name ?: 'sin unidad'),
                ! $person->active => 'Está dado de baja en Personal',
                default => 'Está en Personal, pero no en esta nómina',
            }];
        });
        $rows = collect($rows)->sortByDesc(fn ($r) => abs($r['net_diff']))->values();
        $checks = $rows->pluck('check')->filter();

        return [
            'rows' => $rows,
            'counts' => $rows->countBy('status'),
            'only_microsip' => $onlyMicrosip->where('other_unit', false)->values(),
            'other_units' => $onlyMicrosip->where('other_unit', true)->count(),
            'only_system' => $slips->whereNotIn('id', $pairs)->values(),
            'totals' => collect(self::GROUPS)->map(fn ($label, $key) => ['label' => $label, 'theirs' => round($rows->sum("groups.$key.theirs"), 2), 'ours' => round($rows->sum("groups.$key.ours"), 2)])
                ->filter(fn ($t, $key) => $rows->contains(fn ($r) => isset($r['groups'][$key])) && ($t['theirs'] || $t['ours'])),
            'net' => ['theirs' => round($rows->sum('net_theirs'), 2), 'ours' => round($rows->sum('net_ours'), 2)],
            'imss_days' => round($imssDays, 2),
            'period_days' => $run->periodDays(),
            'checks' => ['people' => $checks->count(), 'isr' => $checks->filter(fn ($c) => abs($c['isr'][0] - $c['isr'][1]) <= self::TOLERANCE)->count(),
                'imss' => $checks->filter(fn ($c) => abs($c['imss'][0] - $c['imss'][1]) <= self::TOLERANCE)->count()],
        ];
    }

    private function row(array $theirs, PayrollSlip $slip, float $factor, bool $full): array
    {
        $groups = [];
        foreach ($theirs['concepts'] as $concept) {
            $key = self::group($concept['name'], $concept['kind']);
            $groups[$key]['theirs'] = ($groups[$key]['theirs'] ?? 0) + $concept['amount'];
        }
        // Microsip omite las columnas en cero; un listado recortado a mano, además, pierde columnas que sí tenían importe: esas no se comparan.
        foreach ($slip->lines as $line) {
            $key = self::group($line->name, $line->kind);
            if ($full || isset($groups[$key])) {
                $groups[$key]['ours'] = ($groups[$key]['ours'] ?? 0) + (float) $line->amount * ($line->code === 'imss' ? $factor : 1);
            }
        }
        $groups = array_map(function ($g) {
            $pair = ['theirs' => round($g['theirs'] ?? 0, 2), 'ours' => round($g['ours'] ?? 0, 2)];

            return $pair + ['diff' => round($pair['ours'] - $pair['theirs'], 2)];
        }, $groups);
        $ours = round($slip->net + $slip->imss * (1 - $factor), 2);
        $theirNet = $theirs['net'] ?? $ours;
        $differs = abs($ours - $theirNet) > self::TOLERANCE || collect($groups)->contains(fn ($g) => abs($g['diff']) > self::TOLERANCE);

        return ['slip_id' => $slip->id, 'name' => $slip->name, 'number' => $slip->employee_number, 'unit' => $slip->unit, 'daily_theirs' => $theirs['daily'], 'daily_ours' => $slip->daily_salary,
            'groups' => array_replace(array_intersect_key(array_fill_keys(array_keys(self::GROUPS), null), $groups), $groups),
            'net_theirs' => $theirNet, 'net_ours' => $ours, 'net_diff' => round($ours - $theirNet, 2),
            'status' => ! $differs ? 'igual' : ($theirs['daily'] !== null && abs($theirs['daily'] - $slip->daily_salary) > 0.01 ? 'sueldo' : 'concepto')];
    }

    /**
     * ISR e IMSS que daría la calculadora con el sueldo y las percepciones de Microsip: separa un error de cálculo de una diferencia de captura.
     * Solo semanas completas y sin partes de finiquito.
     */
    private function check(PayrollRun $run, array $theirs, PayrollSlip $slip, PayrollParameter $parameter, float $factor): ?array
    {
        $daily = $theirs['daily'];
        $sum = array_fill_keys(array_keys(self::GROUPS), 0.0);
        $vacation = 0.0;
        foreach ($theirs['concepts'] as $concept) {
            if ($concept['amount'] > 0 && preg_match('/^P\.P\.|pendientes$/i', $concept['name'])) {
                return null;
            }
            $sum[self::group($concept['name'], $concept['kind'])] += $concept['amount'];
            $vacation += Str::lower($concept['name']) === 'vacaciones' ? $concept['amount'] : 0;
        }
        if ($daily <= 0 || abs($sum['sueldo'] / $daily - $run->periodDays()) > 0.02) {
            return null;
        }
        $years = $slip->personnel?->hire_date ? max(1, (int) floor($slip->personnel->hire_date->diffInYears($run->ends_on)) + 1) : 1;
        $movement = ['name' => 'Otras percepciones', 'kind' => 'percepcion', 'sat_code' => null, 'taxable' => true, 'integrates' => false, 'amount' => $sum['otras_percepciones'], 'link' => ['source' => 'manual']];
        $result = $this->calculator->calculate(['type' => 'ordinaria', 'frequency' => $run->frequency, 'year' => $run->pay_on->year, 'daily_salary' => $daily, 'day_hours' => 8,
            'base_days' => $run->periodDays(), 'calendar_days' => $run->periodDays(), 'year_days' => 0, 'weeks' => max(1, $run->periodDays() / 7), 'service_years' => $years,
            'payment_mode' => 'banco', 'payment_value' => null, 'registered_sbc' => null, 'infonavit_type' => null, 'infonavit_value' => 0, 'alimony_percent' => 0, 'account_number' => null,
            'used_aguinaldo' => 0, 'used_vacation_bonus' => 0, 'used_subsidy' => 0, 'absences' => 0, 'leave' => 0, 'sick' => 0, 'vacation' => $vacation / $daily,
            'double_hours' => $sum['extra'] / ($daily / 8 * 2), 'triple_hours' => 0, 'rest_worked' => $sum['festivo'] / ($daily * 2), 'sundays' => $sum['dominical'] / ($daily * 0.25),
            'movements' => $sum['otras_percepciones'] > 0 ? [$movement] : []], $parameter);

        return ['isr' => [round($sum['isr'], 2), $result['isr']], 'imss' => [round($sum['imss'], 2), round($result['imss'] * $factor, 2)]];
    }

    /**
     * Une por nombre sin importar el orden de las palabras. Lo que no coincide exacto se une solo si hay un único nombre casi igual, y se marca para revisarlo.
     *
     * @param  array<int, string>  $names
     * @param  array<int, string>  $targets  id => nombre
     * @return array{0: array<int, int>, 1: array<int, true>} [posición => id, posiciones unidas por parecido]
     */
    private function match(array $names, array $targets): array
    {
        $words = fn (string $name) => collect(preg_split('/[^A-Z0-9]+/', Str::upper(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY))->sort(SORT_STRING)->values()->all();
        $names = array_map($words, $names);
        $targets = array_map($words, $targets);
        $pairs = [];
        $similar = [];
        $exact = collect($targets)->map(fn ($w) => implode(' ', $w));
        $repeated = array_count_values($exact->all());
        $byKey = $exact->filter(fn ($key) => $repeated[$key] === 1)->flip();
        foreach ($names as $i => $name) {
            $id = $byKey->pull(implode(' ', $name));
            if ($id !== null) {
                $pairs[$i] = $id;
            }
        }
        $near = fn (array $a, array $b) => (min(count($a), count($b)) >= 3 && (! array_diff($a, $b) || ! array_diff($b, $a))) || levenshtein(implode(' ', $a), implode(' ', $b)) <= 2;
        $left = array_diff_key($names, $pairs);
        $free = array_diff_key($targets, array_flip($pairs));
        foreach ($left as $i => $name) {
            $options = array_keys(array_filter($free, fn ($target) => $near($name, $target)));
            if (count($options) === 1 && count(array_filter($left, fn ($other) => $near($other, $free[$options[0]]))) === 1) {
                $pairs[$i] = $options[0];
                $similar[$i] = true;
            }
        }

        return [$pairs, $similar];
    }
}
