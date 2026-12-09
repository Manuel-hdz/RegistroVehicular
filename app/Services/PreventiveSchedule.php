<?php

namespace App\Services;

use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\PreventiveService;
use Illuminate\Support\Collection;

/**
 * Cuándo le toca servicio a cada equipo. Las gamas de una familia se rotan como en SISAD: el servicio es cada
 * "paso" más chico (p. ej. 250 h) y en cada múltiplo toca la gama más grande que lo divide (250, 500, 750, 1000, 1250 = 250…).
 */
class PreventiveSchedule
{
    public const STATUSES = ['vencido' => 'Vencido', 'proximo' => 'Próximo', 'al_dia' => 'Al día', 'sin_lectura' => 'Sin lectura'];

    /** Avisa cuando falta este porcentaje del intervalo o menos. */
    private const WARN_SHARE = 0.10;

    /** @return Collection<int, array> un renglón por equipo con gama; los equipos sin gama no aparecen. */
    public function rows(Collection $vehicles): Collection
    {
        $plans = MaintenancePlan::where('active', true)->get();
        $ids = $vehicles->pluck('id');
        $readings = MeterReading::whereIn('vehicle_id', $ids)->selectRaw('vehicle_id, MAX(reading) AS reading, MAX(read_on) AS read_on')
            ->groupBy('vehicle_id')->get()->keyBy('vehicle_id');
        // shortcut: carga todos los servicios de los equipos; pasar a un MAX por equipo si la tabla crece a cientos de miles.
        $services = PreventiveService::with('plan:id,name')->whereIn('vehicle_id', $ids)->orderBy('reading')->orderBy('id')->get()->keyBy('vehicle_id');

        return $vehicles->map(function ($vehicle) use ($plans, $readings, $services) {
            $own = $plans->filter(fn ($plan) => $plan->appliesTo($vehicle));
            if ($own->isEmpty()) {
                return null;
            }
            $reading = $readings->get($vehicle->id);

            return ['vehicle' => $vehicle, 'reading' => $reading ? (float) $reading->reading : null, 'read_on' => $reading?->read_on]
                + self::due($own, $reading ? (float) $reading->reading : null, $services->get($vehicle->id));
        })->filter()->values();
    }

    /** Cálculo puro de un equipo: siguiente servicio, gama que toca, cuánto falta y estado. */
    public static function due(Collection $plans, ?float $reading, ?PreventiveService $last): array
    {
        $interval = (int) $plans->min('step');
        // Un servicio hecho un poco antes o después cuenta como el del múltiplo más cercano (1240 o 1260 = el de 1250).
        $next = $last
            ? (int) (round($last->reading / $interval) + 1) * $interval
            : (int) (floor(($reading ?? 0) / $interval) + 1) * $interval;
        $cycle = (int) $plans->max('step');
        $position = $next % $cycle ?: $cycle;
        $plan = $plans->filter(fn ($p) => $position % $p->step === 0)->sortByDesc('step')->first() ?? $plans->sortBy('step')->first();
        $remaining = $reading === null ? null : $next - $reading;
        $status = match (true) {
            $remaining === null => 'sin_lectura',
            $remaining < 0 => 'vencido',
            $remaining <= $interval * self::WARN_SHARE => 'proximo',
            default => 'al_dia',
        };

        return ['interval' => $interval, 'next' => $next, 'plan' => $plan, 'remaining' => $remaining, 'status' => $status, 'last' => $last];
    }
}
