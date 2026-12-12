<?php

namespace App\Services;

use App\Models\FluidDispense;
use App\Models\MeterReading;
use App\Models\Repair;
use App\Models\WarehouseMaterialExit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Costo de mantenimiento por equipo en un periodo, en pesos: órdenes de trabajo (mano de obra y refacciones),
 * salidas de almacén al equipo sin orden, servicios externos y combustible. Lo que está en otra moneda no se suma y se informa aparte.
 */
class MaintenanceCost
{
    public const PARTS = ['labor' => 'Mano de obra', 'parts' => 'Refacciones de órdenes', 'warehouse' => 'Almacén directo', 'external' => 'Servicios externos', 'fuel' => 'Combustible'];

    /** @return array{rows: Collection<int, array>, foreign: Collection<string, float>} filas por vehicle_id con cada concepto, total y uso. */
    public function byVehicle(Collection $vehicleIds, Carbon $from, Carbon $to): array
    {
        $rows = $vehicleIds->mapWithKeys(fn ($id) => [$id => array_fill_keys(array_keys(self::PARTS), 0.0)]);
        $foreign = collect();
        $add = function ($id, string $part, float $amount) use (&$rows) {
            if ($rows->has($id)) {
                $rows[$id] = array_merge($rows[$id], [$part => $rows[$id][$part] + $amount]);
            }
        };

        Repair::with(['parts', 'exits', 'mechanics.personnel'])->whereIn('vehicle_id', $vehicleIds)->whereBetween('started_at', [$from, $to])->get()
            ->each(function (Repair $repair) use ($add, $foreign) {
                $add($repair->vehicle_id, 'labor', $repair->laborCost());
                $add($repair->vehicle_id, 'parts', $repair->partsCost());
                $repair->exits->where('currency', '!=', 'MXN')->each(fn ($exit) => $foreign[$exit->currency ?? 'Varias'] = ($foreign[$exit->currency ?? 'Varias'] ?? 0) + (float) $exit->total_cost - (float) $exit->returned_cost);
            });

        WarehouseMaterialExit::whereIn('vehicle_id', $vehicleIds)->whereNull('repair_id')->whereBetween('exit_date', [$from, $to])
            ->selectRaw('vehicle_id, currency, SUM(total_cost) AS amount')->groupBy('vehicle_id', 'currency')->get()
            ->each(fn ($row) => $row->currency === 'MXN' ? $add($row->vehicle_id, 'warehouse', (float) $row->amount)
                : $foreign[$row->currency ?? 'Varias'] = ($foreign[$row->currency ?? 'Varias'] ?? 0) + (float) $row->amount);

        DB::table('service_order_activities')->join('service_orders', 'service_orders.id', '=', 'service_order_activities.service_order_id')
            ->whereIn('service_order_activities.vehicle_id', $vehicleIds)->whereBetween('service_orders.created_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('service_order_activities.vehicle_id AS vehicle_id, service_orders.currency AS currency, SUM(service_order_activities.cost) AS amount')
            ->groupBy('service_order_activities.vehicle_id', 'service_orders.currency')->get()
            ->each(fn ($row) => ($row->currency ?: 'MXN') === 'MXN' ? $add($row->vehicle_id, 'external', (float) $row->amount)
                : $foreign[$row->currency] = ($foreign[$row->currency] ?? 0) + (float) $row->amount);

        FluidDispense::whereIn('vehicle_id', $vehicleIds)->whereBetween('dispensed_on', [$from->toDateString(), $to->toDateString()])->whereNotNull('unit_cost')
            ->get(['vehicle_id', 'quantity', 'unit_cost'])->each(fn (FluidDispense $f) => $add($f->vehicle_id, 'fuel', (float) $f->cost()));

        // Uso del periodo: diferencia entre la lectura mayor y la menor del horómetro u odómetro.
        $usage = MeterReading::whereIn('vehicle_id', $vehicleIds)->whereBetween('read_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('vehicle_id, MAX(reading) - MIN(reading) AS used')->groupBy('vehicle_id')->pluck('used', 'vehicle_id');

        return [
            'rows' => $rows->map(fn (array $row, $id) => $row + ['total' => array_sum($row), 'usage' => (float) ($usage[$id] ?? 0)]),
            'foreign' => $foreign->filter(fn ($amount) => $amount > 0),
        ];
    }
}
