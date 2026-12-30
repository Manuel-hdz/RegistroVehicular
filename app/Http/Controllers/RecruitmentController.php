<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\JobCandidate;
use App\Models\JobVacancy;
use App\Models\PersonnelMovement;
use App\Support\Recruitment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Menú principal, altas y bajas por unidad y reportes de reclutamiento. */
class RecruitmentController extends Controller
{
    public function index(Request $request): View
    {
        return view('recruitment.index', [
            'summary' => Recruitment::summary($request->user()),
            'withoutUnits' => ! HrUnit::seesAll($request->user()) && HrUnit::visibleTo($request->user())->doesntExist(),
            'canEdit' => $request->user()->canPerform('reclutamiento', 'capturar'),
        ]);
    }

    public function movements(Request $request): View
    {
        [$from, $to, $units, $unit] = $this->filters($request, now()->subMonthsNoOverflow(2)->startOfMonth());
        $movements = $this->movementQuery($request, $unit)->with('personnel')
            ->whereDate('moved_on', '>=', $from)->whereDate('moved_on', '<=', $to)->orderByDesc('moved_on')->orderByDesc('id')->get();

        return view('recruitment.movements', [
            'from' => $from, 'to' => $to, 'units' => $units, 'unit' => $unit, 'movements' => $movements,
            'hires' => $movements->where('type', '!=', 'baja')->count(),
            'exits' => $movements->where('type', 'baja')->count(),
            'pending' => Recruitment::withoutFile($request->user())->when($unit, fn ($q) => $q->where('hr_unit_id', $unit->id))->with('unit')->orderBy('status_on')->get(),
            'canSeeFile' => $request->user()->canAccessModule('rrhh'),
            'canHire' => $request->user()->canPerform('rrhh', 'personal'),
        ]);
    }

    public function reports(Request $request): View
    {
        [$from, $to, $units, $unit] = $this->filters($request, now()->subMonthsNoOverflow(11)->startOfMonth());
        $scope = fn ($query) => HrUnit::limit($query, $request->user())->when($unit, fn ($q) => $q->where('hr_unit_id', $unit->id));
        $tracking = ['unit', 'stages', 'medicalAppointments'];
        $vacancies = $scope(JobVacancy::query())->with(['unit', 'candidates' => fn ($q) => $q->with($tracking)])->withCount('hires')
            ->whereDate('requested_on', '>=', $from)->whereDate('requested_on', '<=', $to)->orderBy('requested_on')->orderBy('id')->get();
        $loose = $scope(JobCandidate::query())->whereNull('job_vacancy_id')->with($tracking)
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->orderBy('id')->get();
        $counted = $vacancies->where('status', '!=', 'cancelada');
        $totals = fn (Collection $rows) => ['requested' => $rows->sum('positions'), 'hired' => $rows->sum('hires_count'), 'pending' => $rows->sum->pending];
        $candidates = $vacancies->flatMap->candidates->concat($loose);
        $byUnit = $counted->groupBy(fn ($v) => $v->unit->name)->sortKeys()->map($totals);

        $months = collect();
        for ($month = $from->copy()->startOfMonth(); $month <= $to; $month->addMonth()) {
            $months[$month->format('Y-m')] = ucfirst($month->locale('es')->isoFormat('MMM YY'));
        }
        $moves = $this->movementQuery($request, $unit)->whereDate('moved_on', '>=', $from)->whereDate('moved_on', '<=', $to)->get(['type', 'moved_on'])
            ->groupBy(fn ($m) => $m->type === 'baja' ? 'Bajas' : 'Altas')->map(fn ($rows) => $rows->countBy(fn ($m) => $m->moved_on->format('Y-m')));
        $monthly = fn (string $key) => $months->keys()->map(fn ($m) => $moves->get($key)?->get($m) ?? 0)->all();

        return view('recruitment.reports', [
            'from' => $from, 'to' => $to, 'units' => $units, 'unit' => $unit,
            'detailed' => $request->query('reporte') === 'detallado',
            'total' => $totals($counted), 'byUnit' => $byUnit,
            'byPosition' => $counted->groupBy(fn ($v) => $v->unit->name.'|'.$v->position)->sortKeys()->map(fn ($rows) => $totals($rows) + ['unit' => $rows[0]->unit->name, 'position' => $rows[0]->position]),
            'vacancies' => $vacancies, 'loose' => $loose,
            'charts' => [
                ['title' => 'Solicitado, contratado y pendiente por unidad', 'type' => 'bar', 'labels' => $byUnit->keys()->all(), 'series' => [
                    'Solicitado' => $byUnit->pluck('requested')->all(), 'Contratado' => $byUnit->pluck('hired')->all(), 'Pendiente' => $byUnit->pluck('pending')->all()]],
                ['title' => 'Postulantes que aprobaron cada etapa', 'type' => 'bar', 'labels' => ['Postulantes', ...array_values(JobCandidate::STAGES), 'Contratados'], 'series' => [
                    'Postulantes' => [$candidates->count(), ...array_map(fn ($stage) => $candidates->filter(fn ($c) => ($c->stageInfo($stage)[2] ?? null) === 'pill-ok')->count(), array_keys(JobCandidate::STAGES)), $candidates->where('status', 'contratado')->count()]]],
                ['title' => 'Estado de los postulantes', 'type' => 'doughnut', 'labels' => array_values(JobCandidate::STATUSES), 'series' => [
                    'Postulantes' => array_map(fn ($status) => $candidates->where('status', $status)->count(), array_keys(JobCandidate::STATUSES))]],
                ['title' => 'Altas y bajas de personal por mes', 'type' => 'bar', 'labels' => $months->values()->all(), 'series' => ['Altas' => $monthly('Altas'), 'Bajas' => $monthly('Bajas')]],
            ],
        ]);
    }

    /** Altas, reingresos y bajas del personal de las unidades visibles (o de una). */
    private function movementQuery(Request $request, ?HrUnit $unit)
    {
        $names = $unit ? [$unit->name] : (HrUnit::seesAll($request->user()) ? null : HrUnit::visibleTo($request->user())->pluck('name'));

        return PersonnelMovement::whereIn('type', ['alta', 'reingreso', 'baja'])
            ->when($names !== null, fn ($q) => $q->whereHas('personnel', fn ($p) => $p->whereIn('cost_control_name', $names)));
    }

    /** @return array{0: Carbon, 1: Carbon, 2: Collection, 3: ?HrUnit} */
    private function filters(Request $request, Carbon $default): array
    {
        $request->validate(['desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde']]);
        $to = Carbon::parse($request->query('hasta') ?: today())->startOfDay();
        $from = Carbon::parse($request->query('desde') ?: $default)->startOfDay();
        // Tope de tres años: la gráfica por mes deja de leerse y la consulta crece sin necesidad.
        $from = $from->max($to->copy()->subYears(3))->min($to);
        $units = HrUnit::visibleTo($request->user())->get();

        return [$from, $to, $units, $units->firstWhere('id', $request->integer('unidad'))];
    }
}
