<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\PersonnelDocument;
use App\Models\PersonnelMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Reportes de Recursos Humanos: expedientes, altas y bajas, plantilla, contratos y cumpleaños. */
class HrReportController extends Controller
{
    public function files(Request $request): View
    {
        $department = (string) $request->query('departamento', '');
        $all = $request->boolean('todos');
        $required = collect(PersonnelDocument::TYPES)->except('otros');

        $rows = $this->active()
            ->when($department !== '', fn ($q) => $q->where('department', $department))
            ->with(['documents' => fn ($q) => $q->select('id', 'personnel_id', 'type')])
            ->get()
            ->map(function (Personnel $person) use ($required) {
                $delivered = $person->documents->pluck('type')->merge($person->documents_not_applicable ?? [])->unique();
                $missing = $required->except($delivered->all());

                return ['person' => $person, 'missing' => $missing, 'complete' => $required->count() - $missing->count()];
            })
            ->when(! $all, fn ($rows) => $rows->filter(fn ($row) => $row['missing']->isNotEmpty()))
            ->sortBy([['complete', 'asc'], [fn ($a, $b) => strcmp($a['person']->full_name, $b['person']->full_name)]])
            ->values();

        return view('hr.reports.files', [
            'rows' => $rows,
            'total' => $required->count(),
            'department' => $department,
            'all' => $all,
            'departments' => $this->departments(),
        ]);
    }

    public function movements(Request $request): View
    {
        $from = $this->date($request->query('desde'), now()->startOfYear());
        $to = $this->date($request->query('hasta'), now());

        $movements = PersonnelMovement::with('personnel')
            ->whereBetween('moved_on', [$from->toDateString(), $to->toDateString()])
            ->whereIn('type', ['alta', 'baja', 'reingreso'])
            ->orderBy('moved_on')
            ->get();
        $byDepartment = $movements->groupBy(fn ($m) => $m->department ?: 'Sin departamento')
            ->map(fn ($items) => ['altas' => $items->whereIn('type', ['alta', 'reingreso'])->count(), 'bajas' => $items->where('type', 'baja')->count()])
            ->sortKeys();
        $active = $this->active()->count();

        return view('hr.reports.movements', [
            'from' => $from,
            'to' => $to,
            'movements' => $movements,
            'byDepartment' => $byDepartment,
            'hires' => $movements->whereIn('type', ['alta', 'reingreso'])->count(),
            'exits' => $movements->where('type', 'baja')->count(),
            'active' => $active,
        ]);
    }

    public function headcount(): View
    {
        $people = $this->active()->get(['id', 'department', 'position', 'cost_control_name']);
        $byDepartment = $people->groupBy(fn ($p) => $p->department ?: 'Sin departamento')
            ->map(fn ($items) => $items->countBy(fn ($p) => $p->position ?: 'Sin puesto')->sortDesc())
            ->sortKeys();

        return view('hr.reports.headcount', [
            'total' => $people->count(),
            'byDepartment' => $byDepartment,
            'byCostCenter' => $people->countBy(fn ($p) => $p->cost_control_name ?: 'Sin centro de costos')->sortKeys(),
        ]);
    }

    public function contracts(Request $request): View
    {
        $days = max(1, min(365, (int) $request->query('dias', 30)));
        $people = $this->active()->get();

        return view('hr.reports.contracts', [
            'days' => $days,
            'expiring' => $people->filter(fn ($p) => $p->contract_ends_on && $p->contract_ends_on->lte(now()->addDays($days)))->sortBy('contract_ends_on')->values(),
            'byType' => $people->countBy(fn ($p) => $p->contract_type ?: 'Sin capturar')->sortKeys(),
        ]);
    }

    public function birthdays(Request $request): View
    {
        $month = max(1, min(12, (int) $request->query('mes', now()->month)));
        $people = $this->active()->get();
        $day = fn (?Carbon $date) => $date?->day;

        return view('hr.reports.birthdays', [
            'month' => $month,
            'birthdays' => $people->filter(fn ($p) => $p->birth_date?->month === $month)->sortBy(fn ($p) => $day($p->birth_date))->values(),
            'anniversaries' => $people->filter(fn ($p) => $p->hire_date?->month === $month && $p->hire_date->year < now()->year)
                ->sortBy(fn ($p) => $day($p->hire_date))->values(),
        ]);
    }

    private function active()
    {
        return Personnel::query()->where('active', true)->orderBy('last_name')->orderBy('first_name');
    }

    private function departments()
    {
        return Personnel::where('active', true)->whereNotNull('department')->distinct()->orderBy('department')->pluck('department');
    }

    private function date(mixed $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse((string) $value) : $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}
