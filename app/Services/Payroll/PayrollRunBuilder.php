<?php

namespace App\Services\Payroll;

use App\Models\HrUnit;
use App\Models\PayrollConcept;
use App\Models\PayrollParameter;
use App\Models\PayrollPresheet;
use App\Models\PayrollProfile;
use App\Models\PayrollRecurring;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\PayrollSlipLine;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Services\AttendanceCalculator;
use App\Services\SystemAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Arma los recibos de una nómina en borrador: quién entra, sus incidencias y el cálculo. */
class PayrollRunBuilder
{
    /** Código del kardex => incidencia. */
    private const CARDEX = ['F' => 'absences', 'PSG' => 'leave', 'I' => 'sick', 'V' => 'vacation'];

    public function __construct(private readonly PayrollCalculator $calculator, private readonly AttendanceCalculator $attendance, private readonly SystemAudit $audit) {}

    /** Agrega a quienes corresponden y aún no están; toma sus incidencias del kardex. */
    public function addPeople(PayrollRun $run): int
    {
        $people = $this->eligible($run)->get();
        $incidents = $run->type === 'ordinaria' ? $this->incidents($run->starts_on, $run->ends_on, $people) : [];
        foreach ($people as $person) {
            // Sin evento de bitácora: guardaría el sueldo de cada quien. Se registra la operación completa al recalcular.
            (new PayrollSlip(['payroll_run_id' => $run->id, 'personnel_id' => $person->id, 'name' => $person->full_name, 'inputs' => $incidents[$person->id] ?? []]))->saveQuietly();
        }

        return $people->count();
    }

    private function eligible(PayrollRun $run): Builder
    {
        $from = $run->starts_on->toDateString();
        $to = $run->ends_on->toDateString();
        $others = PayrollRun::where('type', $run->type)->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->pluck('id')->push($run->id);

        return $this->candidates($run)->whereNotIn('id', PayrollSlip::whereIn('payroll_run_id', $others)->whereNotNull('personnel_id')->select('personnel_id'));
    }

    /** Quiénes van en una nómina así, estén o no ya en otra. La pre-nómina usa la misma lista. */
    public function candidates(PayrollRun $run): Builder
    {
        $from = $run->starts_on->toDateString();
        $to = $run->ends_on->toDateString();

        return Personnel::with('workShift')
            ->where(fn ($q) => $q->where('active', true)->orWhereDate('terminated_at', '>=', $run->type === 'aguinaldo' ? $to : $from))
            ->where(fn ($q) => $q->whereNull('hire_date')->orWhereDate('hire_date', '<=', $to))
            ->when($run->unit, fn ($q, $unit) => $q->where('cost_control_name', $unit))
            // Quien no tiene perfil de nómina se paga semanal.
            ->whereNotIn('id', PayrollProfile::where('included', false)->select('personnel_id'))
            ->when($run->type === 'ordinaria', fn ($q) => $run->frequency === 'semanal'
                ? $q->whereNotIn('id', PayrollProfile::where('frequency', '<>', 'semanal')->select('personnel_id'))
                : $q->whereIn('id', PayrollProfile::where('frequency', $run->frequency)->select('personnel_id')));
    }

    /** @return array<int, array<string, float>> incidencias del kardex y sugerencia de horas extra del checador */
    public function incidents(Carbon $from, Carbon $to, Collection $people): array
    {
        $result = [];
        $entries = PersonnelCardexEntry::whereIn('personnel_id', $people->pluck('id'))->whereIn('code', array_keys(self::CARDEX))
            ->whereDate('entry_date', '>=', $from->toDateString())->whereDate('entry_date', '<=', $to->toDateString())->get(['personnel_id', 'code']);
        foreach ($entries as $entry) {
            $key = self::CARDEX[$entry->code];
            $result[$entry->personnel_id][$key] = ($result[$entry->personnel_id][$key] ?? 0) + 1;
        }
        $withShift = $people->filter(fn ($p) => $p->workShift);
        if ($withShift->isNotEmpty()) {
            foreach ($this->attendance->rows($withShift, $from, $to)->groupBy(fn ($row) => $row['personnel']->id) as $id => $days) {
                $extra = $days->sum(fn ($row) => $row['hours'] ? max(0, $row['hours'] - $row['shift']->startsAt($row['date'])->diffInMinutes($row['shift']->endsAt($row['date'])) / 60) : 0);
                $result[$id]['clock_extra'] = round($extra, 1);
                $result[$id]['clock_absences'] = $days->where('status', 'falta')->count();
            }
        }

        return $result;
    }

    /** Vuelve a leer el kardex: reemplaza faltas, permisos, incapacidad y vacaciones; conserva horas extra y lo demás. */
    public function reloadCardex(PayrollRun $run): void
    {
        $slips = $run->slips()->whereNotNull('personnel_id')->get();
        $incidents = $this->incidents($run->starts_on, $run->ends_on, Personnel::with('workShift')->whereIn('id', $slips->pluck('personnel_id'))->get());
        foreach ($slips as $slip) {
            $slip->inputs = array_diff_key($slip->inputs ?? [], array_flip([...self::CARDEX, 'clock_extra', 'clock_absences'])) + ($incidents[$slip->personnel_id] ?? []);
            $slip->saveQuietly();
        }
    }

    /** Gente de pago semanal de una unidad: la de su pre-nómina. */
    public function unitPeople(HrUnit $unit, Carbon $start): Builder
    {
        return $this->candidates(new PayrollRun(['type' => 'ordinaria', 'frequency' => 'semanal', 'unit' => $unit->name, 'starts_on' => $start, 'ends_on' => $start->copy()->addDays(6)]));
    }

    /** Pre-nóminas de la semana de esta nómina, por unidad. */
    public function presheets(PayrollRun $run): Collection
    {
        return $run->type !== 'ordinaria' || $run->frequency !== 'semanal' ? collect() : PayrollPresheet::with(['unit', 'submitter'])->withCount('entries')
            ->whereDate('starts_on', $run->starts_on->toDateString())->whereDate('ends_on', $run->ends_on->toDateString())
            ->when($run->unit, fn ($q, $unit) => $q->whereHas('unit', fn ($u) => $u->where('name', $unit)))->get()->sortBy('unit.name')->values();
    }

    /** Pasa a los recibos las incidencias de las pre-nóminas enviadas: sustituyen a las que tenían esas personas. */
    public function applyPresheets(PayrollRun $run): int
    {
        abort_unless($run->isDraft(), 422, 'La nómina ya está cerrada.');
        $sheets = $this->presheets($run)->filter->isSent()->load('entries');
        $entries = $sheets->flatMap->entries->keyBy('personnel_id');
        $slips = $run->slips()->whereIn('personnel_id', $entries->keys())->get();
        DB::transaction(function () use ($run, $sheets, $entries, $slips) {
            foreach ($slips as $slip) {
                $entry = $entries[$slip->personnel_id];
                $slip->inputs = array_filter(['unit_notes' => $entry->notes]) + ($entry->inputs ?? []) + array_diff_key($slip->inputs ?? [], PayrollSlip::INPUTS, ['unit_notes' => 1]);
                $slip->saveQuietly();
            }
            $sheets->each->update(['payroll_run_id' => $run->id, 'applied_at' => now()]);
            $this->recalculate($run, $slips->pluck('id')->all());
        });

        return $slips->count();
    }

    /** Recalcula los recibos (todos o los indicados) con el sueldo, perfil y descuentos actuales. */
    public function recalculate(PayrollRun $run, ?array $slipIds = null): void
    {
        abort_unless($run->isDraft(), 422, 'La nómina ya está cerrada.');
        $parameter = PayrollParameter::for($run->pay_on);
        $slips = $run->slips()->when($slipIds !== null, fn ($q) => $q->whereIn('id', $slipIds))->get();
        $concepts = PayrollConcept::all()->keyBy('id');
        $ids = $slips->pluck('personnel_id')->filter();
        $people = Personnel::whereIn('id', $ids)->get()->keyBy('id');
        $profiles = PayrollProfile::whereIn('personnel_id', $ids)->get()->keyBy('personnel_id');
        $recurrings = $run->type === 'aguinaldo' ? collect() : PayrollRecurring::with('concept')->whereIn('personnel_id', $ids)->where('active', true)
            ->whereDate('starts_on', '<=', $run->ends_on->toDateString())
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $run->starts_on->toDateString()))
            ->withSum(['lines as applied' => fn ($q) => $q->whereHas('slip', fn ($s) => $s->where('payroll_run_id', '<>', $run->id))], 'amount')
            ->orderBy('id')->get()->groupBy('personnel_id');
        // Lo ya usado este año (exenciones anuales) y este mes (tope del subsidio) en las demás nóminas.
        $year = $run->pay_on->year;
        $used = PayrollSlipLine::whereIn('code', ['aguinaldo', 'prima_vacacional'])
            ->join('payroll_slips', 'payroll_slips.id', '=', 'payroll_slip_lines.payroll_slip_id')->join('payroll_runs', 'payroll_runs.id', '=', 'payroll_slips.payroll_run_id')
            ->where('payroll_runs.id', '<>', $run->id)->whereDate('pay_on', '>=', "$year-01-01")->whereDate('pay_on', '<=', "$year-12-31")
            ->whereIn('personnel_id', $ids)->groupBy('personnel_id', 'code')->selectRaw('personnel_id, code, SUM(exempt) as total')->get()
            ->mapWithKeys(fn ($r) => [$r->personnel_id.'|'.$r->code => (float) $r->total]);
        $subsidies = PayrollSlip::whereIn('personnel_id', $ids)->whereHas('run', fn ($q) => $q->where('id', '<>', $run->id)
            ->whereDate('pay_on', '>=', $run->pay_on->copy()->startOfMonth()->toDateString())->whereDate('pay_on', '<=', $run->pay_on->copy()->endOfMonth()->toDateString()))
            ->groupBy('personnel_id')->selectRaw('personnel_id, SUM(subsidy) as total')->pluck('total', 'personnel_id');

        DB::transaction(function () use ($run, $slips, $people, $profiles, $recurrings, $used, $subsidies, $parameter, $concepts) {
            $rows = [];
            foreach ($slips as $slip) {
                $person = $people->get($slip->personnel_id);
                if (! $person) {
                    continue; // Expediente eliminado: se conserva lo ya calculado.
                }
                $profile = $profiles->get($person->id) ?? new PayrollProfile;
                $result = $this->calculator->calculate($this->input($run, $slip, $person, $profile, $recurrings->get($person->id, collect()), $concepts) + [
                    'day_hours' => $parameter->overtime_day_hours ?: ((int) $person->workday_hours ?: 8),
                    'used_aguinaldo' => $used[$person->id.'|aguinaldo'] ?? 0, 'used_vacation_bonus' => $used[$person->id.'|prima_vacacional'] ?? 0,
                    'used_subsidy' => (float) ($subsidies[$person->id] ?? 0),
                ], $parameter);
                foreach ($result['lines'] as $line) {
                    $rows[] = $line + ['payroll_slip_id' => $slip->id, 'created_at' => now(), 'updated_at' => now()];
                }
                unset($result['lines']);
                $slip->fill($result + ['employee_number' => $person->employee_number, 'name' => $person->full_name, 'position' => $person->position, 'department' => $person->department,
                    'unit' => $person->cost_control_name, 'rfc' => $person->rfc, 'nss' => $person->nss, 'account_number' => $person->account_number, 'daily_salary' => (float) $person->daily_salary])->saveQuietly();
            }
            $done = $slips->filter(fn ($slip) => $people->has($slip->personnel_id))->pluck('id');
            PayrollSlipLine::whereIn('payroll_slip_id', $done)->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                PayrollSlipLine::insert($chunk);
            }
        });
        $this->audit->record('payroll.calculated', 'Cálculo de la nómina '.$run->folio.' ('.$slips->count().' recibos)', ['subject_type' => 'payroll_runs', 'subject_id' => (string) $run->id]);
    }

    /** @return array<string, mixed> datos que pide PayrollCalculator::calculate() */
    private function input(PayrollRun $run, PayrollSlip $slip, Personnel $person, PayrollProfile $profile, Collection $recurrings, Collection $concepts): array
    {
        $hired = $person->hire_date && $person->hire_date->gt($run->starts_on) ? $person->hire_date : $run->starts_on;
        $left = ! $person->active && $person->terminated_at && $person->terminated_at->lt($run->ends_on) ? $person->terminated_at : $run->ends_on;
        $all = (int) $run->starts_on->diffInDays($run->ends_on) + 1;
        $calendar = max(0, (int) $hired->diffInDays($left, false) + 1);

        $movements = $recurrings->map(fn (PayrollRecurring $r) => $this->movement($r->concept,
            $r->total === null ? $r->amount : max(0, min($r->amount, round($r->total - (float) $r->applied, 2))), 'fijo', $r->id));
        $manual = collect($slip->inputs['manual'] ?? [])->filter(fn ($m) => $concepts->has($m['concept_id']))
            ->map(fn ($m) => $this->movement($concepts[$m['concept_id']], (float) $m['amount'], 'manual', null));

        return [
            'type' => $run->type,
            'frequency' => $run->frequency ?? 'mensual',
            'year' => $run->pay_on->year,
            'daily_salary' => (float) $person->daily_salary,
            'base_days' => $calendar >= $all ? $run->periodDays() : min($run->periodDays(), $calendar),
            'calendar_days' => $calendar,
            'year_days' => $calendar,
            'weeks' => max(1, $all / 7),
            'service_years' => $person->hire_date ? max(1, (int) floor($person->hire_date->diffInYears($run->ends_on)) + 1) : 1,
            'payment_mode' => $profile->payment_mode,
            'payment_value' => $profile->payment_value,
            'agreed_net' => $profile->payment_mode === 'neto' ? $profile->agreed_net : null,
            'period_days' => $run->periodDays(),
            'registered_sbc' => $profile->registered_sbc,
            'infonavit_type' => $profile->infonavit_type,
            'infonavit_value' => (float) $profile->infonavit_value,
            'alimony_percent' => (float) $profile->alimony_percent,
            'account_number' => $person->account_number,
            'movements' => $movements->merge($manual)->filter(fn ($m) => $m['amount'] > 0)->values()->all(),
        ] + array_map(fn ($key) => (float) ($slip->inputs[$key] ?? 0), array_combine(array_keys(PayrollSlip::INPUTS), array_keys(PayrollSlip::INPUTS)));
    }

    private function movement($concept, float $amount, string $source, ?int $recurringId): array
    {
        return ['name' => $concept->name, 'kind' => $concept->kind, 'sat_code' => $concept->sat_code, 'taxable' => $concept->taxable, 'integrates' => $concept->integrates,
            'amount' => $amount, 'link' => ['source' => $source, 'payroll_concept_id' => $concept->id, 'payroll_recurring_id' => $recurringId]];
    }
}
