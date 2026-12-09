<?php

namespace App\Services;

use App\Models\Part;
use App\Models\WarehouseMaterialExit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Existencias por almacén (centro de costos) = entradas − salidas. */
class WarehouseStock
{
    /**
     * @param  array<int, int>|null  $partIds  null = todos los materiales con movimientos en el almacén
     * @return Collection<int, float> part_id => existencia
     */
    public static function forCostCenter(int $costCenterId, ?array $partIds = null): Collection
    {
        $entries = DB::table('warehouse_entry_materials as m')
            ->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->where('e.cost_center_id', $costCenterId)
            ->when($partIds !== null, fn ($query) => $query->whereIn('m.part_id', $partIds))
            ->groupBy('m.part_id')
            ->selectRaw('m.part_id AS part_id, SUM(m.quantity) AS total')
            ->pluck('total', 'part_id');

        $exits = WarehouseMaterialExit::query()
            ->where('cost_center_id', $costCenterId)
            ->when($partIds !== null, fn ($query) => $query->whereIn('part_id', $partIds))
            ->groupBy('part_id')
            ->selectRaw('part_id, SUM(quantity) AS total')
            ->pluck('total', 'part_id');

        return $entries->keys()->merge($exits->keys())->unique()
            ->mapWithKeys(fn ($id) => [(int) $id => round((float) ($entries[$id] ?? 0) - (float) ($exits[$id] ?? 0), 2)]);
    }

    /**
     * Materiales con existencia en el almacén, con los datos que usan las pantallas de salida y traspaso.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function availableMaterials(int $costCenterId): Collection
    {
        $stock = self::forCostCenter($costCenterId)->filter(fn ($quantity) => $quantity > 0);

        return Part::query()->whereIn('id', $stock->keys())->orderBy('name')
            ->with('equivalences:id,part_id,code')
            ->get(['id', 'clave', 'legacy_code', 'barcode', 'name', 'characteristics', 'unit'])
            ->map(fn (Part $part) => [
                'id' => $part->id,
                'clave' => $part->clave,
                'codes' => collect([$part->clave, $part->legacy_code, $part->barcode])->merge($part->equivalences->pluck('code'))->filter()->map(fn ($code) => mb_strtoupper(trim($code)))->unique()->values()->all(),
                'name' => $part->name,
                'characteristics' => is_array($part->characteristics) ? implode(', ', $part->characteristics) : '',
                'unit' => $part->unit,
                'stock' => $stock[$part->id],
            ])->values();
    }

    /**
     * Revisa que haya existencia para todas las partidas (sumando las repetidas).
     *
     * @param  array<int, float>  $quantities  part_id => cantidad pedida
     * @return array<int, string> part_id => mensaje de error
     */
    public static function shortages(int $costCenterId, array $quantities): array
    {
        Part::whereIn('id', array_keys($quantities))->lockForUpdate()->get(['id']);
        $stock = self::forCostCenter($costCenterId, array_keys($quantities));
        $errors = [];
        foreach ($quantities as $partId => $quantity) {
            $available = (float) ($stock[$partId] ?? 0);
            if ($quantity > $available + 0.0001) {
                $errors[$partId] = 'Existencia insuficiente: hay '.rtrim(rtrim(number_format($available, 2), '0'), '.').' y se piden '.rtrim(rtrim(number_format($quantity, 2), '0'), '.').'.';
            }
        }

        return $errors;
    }
}
