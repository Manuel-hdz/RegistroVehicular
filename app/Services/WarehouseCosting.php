<?php

namespace App\Services;

use App\Models\WarehouseEntryMaterial;
use App\Models\WarehouseExitCost;
use App\Models\WarehouseMaterialExit;
use Illuminate\Support\Facades\DB;

/**
 * Costeo PEPS (primeras entradas, primeras salidas) por almacén y material.
 * Cada partida de entrada es una capa con costo y cantidad restante; cada salida consume las capas
 * más antiguas y guarda lo que consumió en warehouse_exit_costs.
 */
class WarehouseCosting
{
    /** Costo por omisión de una capa nueva: precio del pedido, si viene de uno; si no, costo del material. */
    public static function fillLayerDefaults(WarehouseEntryMaterial $layer): void
    {
        if ($layer->unit_cost === null) {
            $item = $layer->purchase_order_item_id ? $layer->purchaseOrderItem()->with('purchaseOrder')->first() : null;
            $part = $layer->part()->first();
            $layer->unit_cost = $item?->unit_price ?? $part?->unit_cost ?? 0;
            $layer->currency = $item?->purchaseOrder?->currency ?? ($part?->currency ?: 'MXN');
        }
        $layer->currency = $layer->currency ?: ($layer->part()->value('currency') ?: 'MXN');
        $layer->remaining_quantity = $layer->quantity;
    }

    public static function consume(WarehouseMaterialExit $exit): void
    {
        $need = round((float) $exit->quantity, 2);
        $layers = WarehouseEntryMaterial::query()
            ->select('warehouse_entry_materials.*')
            ->join('warehouse_entries', 'warehouse_entries.id', '=', 'warehouse_entry_materials.warehouse_entry_id')
            ->where('warehouse_entries.cost_center_id', $exit->cost_center_id)
            ->where('warehouse_entry_materials.part_id', $exit->part_id)
            ->where('warehouse_entry_materials.remaining_quantity', '>', 0)
            ->orderBy('warehouse_entries.entry_date')
            ->orderBy('warehouse_entry_materials.id')
            ->lockForUpdate()
            ->get();

        $allocations = [];
        foreach ($layers as $layer) {
            if ($need <= 0) {
                break;
            }
            $take = min($need, (float) $layer->remaining_quantity);
            $layer->remaining_quantity = round((float) $layer->remaining_quantity - $take, 2);
            $layer->saveQuietly();
            $need = round($need - $take, 2);
            $allocations[] = ['warehouse_entry_material_id' => $layer->id, 'quantity' => $take, 'unit_cost' => (float) $layer->unit_cost, 'currency' => $layer->currency];
        }

        if ($need > 0) {
            // Sin capas suficientes (datos anteriores incompletos): se cobra al costo del material.
            $part = $exit->part()->first();
            $allocations[] = ['warehouse_entry_material_id' => null, 'quantity' => $need, 'unit_cost' => (float) ($part?->unit_cost ?? 0), 'currency' => $part?->currency ?: 'MXN'];
        }

        foreach ($allocations as $allocation) {
            $exit->costs()->create($allocation);
        }

        $currencies = array_unique(array_column($allocations, 'currency'));
        $total = round(array_sum(array_map(fn ($a) => $a['quantity'] * $a['unit_cost'], $allocations)), 2);
        $single = count($currencies) === 1;
        $exit->forceFill([
            'total_cost' => $single ? $total : null,
            'unit_cost' => $single && (float) $exit->quantity > 0 ? round($total / (float) $exit->quantity, 4) : null,
            'currency' => $single ? $currencies[0] : null,
        ])->saveQuietly();
    }

    /** Regresa a sus capas lo que consumió una salida (al borrarla). */
    public static function release(WarehouseMaterialExit $exit): void
    {
        foreach ($exit->costs()->whereNotNull('warehouse_entry_material_id')->get() as $cost) {
            WarehouseEntryMaterial::whereKey($cost->warehouse_entry_material_id)->increment('remaining_quantity', (float) $cost->quantity);
        }
        $exit->costs()->delete();
    }

    /**
     * Vuelve a calcular todo: capas llenas y salidas repetidas en orden de fecha.
     *
     * @return array{layers:int, exits:int, uncovered:int}
     */
    public static function rebuild(?int $costCenterId = null): array
    {
        return DB::transaction(function () use ($costCenterId) {
            $layers = WarehouseEntryMaterial::query()
                ->when($costCenterId, fn ($q) => $q->whereHas('entry', fn ($e) => $e->where('cost_center_id', $costCenterId)));
            $layerCount = (clone $layers)->count();
            (clone $layers)->update(['remaining_quantity' => DB::raw('quantity')]);

            $exits = WarehouseMaterialExit::query()->when($costCenterId, fn ($q) => $q->where('cost_center_id', $costCenterId));
            WarehouseExitCost::whereIn('warehouse_material_exit_id', (clone $exits)->select('id'))->delete();

            $count = 0;
            (clone $exits)->orderBy('exit_date')->orderBy('id')->chunk(500, function ($chunk) use (&$count) {
                foreach ($chunk as $exit) {
                    self::consume($exit);
                    $count++;
                }
            });

            $uncovered = WarehouseExitCost::whereNull('warehouse_entry_material_id')
                ->whereIn('warehouse_material_exit_id', (clone $exits)->select('id'))->count();

            return ['layers' => $layerCount, 'exits' => $count, 'uncovered' => $uncovered];
        });
    }
}
