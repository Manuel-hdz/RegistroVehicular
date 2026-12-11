<?php

namespace App\Http\Controllers;

use App\Models\FluidDispense;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Rendimiento de combustible por equipo, de carga a carga: los litros cargados después de la primera lectura del periodo
 * entre las horas o kilómetros recorridos hasta la última. Se compara contra la mediana de su familia.
 */
class FuelEfficiencyController extends Controller
{
    /** Más de este porcentaje peor que la mediana de la familia se marca como consumo alto. */
    public const HIGH_SHARE = 0.25;

    public const FUELS = ['DIESEL', 'GASOLINA'];

    public function index(Request $request): View
    {
        $from = $request->date('desde')?->startOfDay() ?? now()->subMonthsNoOverflow(2)->startOfMonth();
        $to = ($request->date('hasta') ?? now())->endOfDay();
        $family = (string) $request->query('familia', '');
        $product = in_array($request->query('producto'), self::FUELS, true) ? $request->query('producto') : 'DIESEL';

        $vehicles = Vehicle::when($family !== '', fn ($q) => $q->where('family', $family))->get(['id', 'identifier', 'plate', 'family', 'meter_type'])->keyBy('id');
        $dispenses = FluidDispense::whereIn('vehicle_id', $vehicles->keys())->where('product', $product)
            ->whereBetween('dispensed_on', [$from->toDateString(), $to->toDateString()])->get(['vehicle_id', 'quantity', 'meter_reading', 'dispensed_on', 'id'])
            ->groupBy('vehicle_id');

        $rows = $dispenses->map(fn (Collection $loads, $id) => ['vehicle' => $vehicles[$id]] + self::efficiency($loads, $vehicles[$id]->meter_type === 'km'))->values();
        $medians = $rows->filter(fn ($row) => $row['rate'] !== null)->groupBy(fn ($row) => $row['vehicle']->family ?: 'SIN FAMILIA')
            ->map(fn (Collection $group) => $group->count() >= 3 ? $group->pluck('rate')->median() : null);
        $rows = $rows->map(function (array $row) use ($medians) {
            $median = $medians[$row['vehicle']->family ?: 'SIN FAMILIA'] ?? null;
            $row['median'] = $median;
            // En L/h más es peor; en km/L menos es peor.
            $row['deviation'] = $median && $row['rate'] !== null ? ($row['perKm'] ? $median / $row['rate'] - 1 : $row['rate'] / $median - 1) : null;
            $row['high'] = $row['deviation'] !== null && $row['deviation'] > self::HIGH_SHARE;

            return $row;
        })->sortByDesc(fn ($row) => [$row['high'], $row['deviation'] ?? -INF])->values();

        return view('maintenance.fuel-efficiency', [
            'from' => $from, 'to' => $to, 'family' => $family, 'product' => $product, 'rows' => $rows,
            'families' => Vehicle::whereNotNull('family')->distinct()->orderBy('family')->pluck('family'),
            'withReading' => $rows->sum('withReading'), 'loads' => $rows->sum('loads'), 'liters' => $rows->sum('liters'),
        ]);
    }

    /** Carga a carga: los litros de la primera carga con lectura no cuentan, porque se consumieron antes del periodo medido. */
    public static function efficiency(Collection $loads, bool $perKm = false): array
    {
        $read = $loads->filter(fn ($load) => $load->meter_reading > 0)->sortBy([['meter_reading', 'asc'], ['id', 'asc']])->values();
        $usage = $read->count() >= 2 ? (float) $read->last()->meter_reading - (float) $read->first()->meter_reading : 0.0;
        $fuel = (float) $read->slice(1)->sum('quantity');

        return [
            'loads' => $loads->count(), 'withReading' => $read->count(), 'liters' => (float) $loads->sum('quantity'), 'usage' => $usage, 'perKm' => $perKm,
            'rate' => $usage > 0 && $fuel > 0 ? ($perKm ? $usage / $fuel : $fuel / $usage) : null,
        ];
    }
}
