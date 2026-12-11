<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\MaintenanceCost;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Costo de mantenimiento por equipo y por familia, con costo por hora o kilómetro cuando hay lecturas. */
class MaintenanceCostController extends Controller
{
    public function index(Request $request, MaintenanceCost $costs): View
    {
        $from = $request->date('desde')?->startOfDay() ?? now()->startOfMonth();
        $to = ($request->date('hasta') ?? now())->endOfDay();
        $family = (string) $request->query('familia', '');
        $area = (string) $request->query('area', '');

        $vehicles = Vehicle::where('active', true)
            ->when($family !== '', fn ($q) => $q->where('family', $family))
            ->when($area !== '', fn ($q) => $q->where('area', $area))
            ->orderBy('identifier')->get(['id', 'identifier', 'plate', 'unit_name', 'family', 'area', 'meter_type'])->keyBy('id');
        ['rows' => $rows, 'foreign' => $foreign] = $costs->byVehicle($vehicles->keys(), $from, $to);
        $rows = $rows->map(fn (array $row, $id) => $row + ['vehicle' => $vehicles[$id]])->filter(fn ($row) => $row['total'] > 0)->sortByDesc('total')->values();
        $sum = fn ($group) => collect(array_keys(MaintenanceCost::PARTS) + [99 => 'total'])->mapWithKeys(fn ($key) => [$key => (float) $group->sum($key)])->all();

        return view('maintenance.costs', [
            'from' => $from, 'to' => $to, 'family' => $family, 'area' => $area,
            'families' => Vehicle::where('active', true)->whereNotNull('family')->distinct()->orderBy('family')->pluck('family'),
            'areas' => Vehicle::where('active', true)->whereNotNull('area')->distinct()->orderBy('area')->pluck('area'),
            'rows' => $rows,
            'totals' => $sum($rows),
            'byFamily' => $rows->groupBy(fn ($row) => $row['vehicle']->family ?: 'SIN FAMILIA')->map(fn ($group) => $sum($group) + ['vehicles' => $group->count()])->sortByDesc('total'),
            'foreign' => $foreign,
        ]);
    }
}
