<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\Vehicle;
use App\Services\PreventiveSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Indicadores de mantenimiento: disponibilidad mecánica, MTBF, MTTR, preventivo contra correctivo, cumplimiento del
 * preventivo y Pareto de fallas. El tiempo parado es el que se captura al cerrar cada orden; las abiertas cuentan hasta hoy.
 */
class MaintenanceKpiController extends Controller
{
    public function index(Request $request, PreventiveSchedule $schedule): View
    {
        // Por omisión: el mes actual y los dos anteriores.
        $from = $request->date('desde')?->startOfDay() ?? now()->subMonthsNoOverflow(2)->startOfMonth();
        $to = ($request->date('hasta') ?? now())->endOfDay();
        $family = (string) $request->query('familia', '');
        $area = (string) $request->query('area', '');

        $vehicles = Vehicle::where('active', true)
            ->when($family !== '', fn ($q) => $q->where('family', $family))
            ->when($area !== '', fn ($q) => $q->where('area', $area))
            ->orderBy('identifier')->get();
        $repairs = Repair::with(['problem:id,name', 'cause:id,name', 'statusChanges'])->whereIn('vehicle_id', $vehicles->pluck('id'))
            ->where('started_at', '>=', $from)->where('started_at', '<=', $to)->get()
            ->each(fn (Repair $r) => $r->setAttribute('down', $this->downtime($r, $to))->setAttribute('waiting', $r->waitingHours($to)));

        // shortcut: horas calendario del periodo; con horómetro confiable en todos los equipos se puede usar horas trabajadas.
        $hours = max(1, $from->diffInHours($to->copy()->addSecond()));
        $byVehicle = $repairs->groupBy('vehicle_id');
        $rows = $vehicles->map(fn (Vehicle $v) => ['vehicle' => $v] + $this->kpis($byVehicle->get($v->id, collect()), $hours));
        $preventive = $schedule->rows($vehicles)->reject(fn ($row) => $row['status'] === 'sin_lectura');

        return view('maintenance.kpis', [
            'from' => $from, 'to' => $to, 'family' => $family, 'area' => $area,
            'families' => Vehicle::where('active', true)->whereNotNull('family')->distinct()->orderBy('family')->pluck('family'),
            'areas' => Vehicle::where('active', true)->whereNotNull('area')->distinct()->orderBy('area')->pluck('area'),
            'fleet' => $this->kpis($repairs, $hours * max(1, $vehicles->count())) + ['vehicles' => $vehicles->count()],
            'preventiveCompliance' => $preventive->isEmpty() ? null : $preventive->whereIn('status', ['al_dia', 'proximo'])->count() / $preventive->count() * 100,
            'preventiveTotal' => $preventive->count(),
            'byFamily' => $rows->groupBy(fn ($row) => $row['vehicle']->family ?: 'SIN FAMILIA')->map(fn (Collection $group) => $this->kpis(
                $repairs->whereIn('vehicle_id', $group->pluck('vehicle.id')), $hours * $group->count()) + ['vehicles' => $group->count()])->sortKeys(),
            'worst' => $rows->filter(fn ($row) => $row['orders'] > 0)->sortBy('availability')->values(),
            'problems' => $this->pareto($repairs->where('type', 'correctivo'), 'problem'),
            'causes' => $this->pareto($repairs->where('type', 'correctivo'), 'cause'),
        ]);
    }

    /** Horas paradas de una orden: la capturada al cerrar; si sigue abierta, desde que empezó hasta hoy (o el fin del periodo). */
    private function downtime(Repair $repair, Carbon $to): float
    {
        if (! $repair->isOpen()) {
            return (float) $repair->duration_hours;
        }

        return max(0, $repair->started_at->diffInMinutes(now()->min($to)) / 60);
    }

    /** @param Collection<int, Repair> $repairs */
    private function kpis(Collection $repairs, float $hours): array
    {
        $down = min($hours, (float) $repairs->sum('down'));
        $corrective = $repairs->where('type', 'correctivo');
        $failures = $corrective->count();

        return [
            'orders' => $repairs->count(), 'failures' => $failures, 'preventive' => $repairs->where('type', 'preventivo')->count(), 'down' => $down,
            'waiting' => (float) $repairs->sum('waiting'),
            'availability' => ($hours - $down) / $hours * 100,
            'mttr' => $failures ? (float) $corrective->sum('down') / $failures : null,
            'mtbf' => $failures ? ($hours - $down) / $failures : null,
        ];
    }

    /** Fallas por problema o causa: cuántas, horas paradas y porcentaje acumulado. */
    private function pareto(Collection $corrective, string $relation): Collection
    {
        $total = max(1, $corrective->count());
        $running = 0;

        return $corrective->groupBy(fn (Repair $r) => $r->{$relation}?->name ?? 'SIN CLASIFICAR')
            ->map(fn (Collection $group, string $name) => ['name' => $name, 'count' => $group->count(), 'down' => (float) $group->sum('down')])
            ->sortByDesc('count')->values()
            ->map(function (array $row) use ($total, &$running) {
                $running += $row['count'];

                return $row + ['share' => $row['count'] / $total * 100, 'cumulative' => $running / $total * 100];
            });
    }
}
