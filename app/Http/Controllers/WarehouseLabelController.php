<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\Part;
use App\Services\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Etiquetas con código de barras (Code 128) para los materiales: el código es el de barras o la clave. */
class WarehouseLabelController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View
    {
        $lines = collect($request->query('materials', []))
            ->filter(fn ($line) => is_array($line) && (int) ($line['part_id'] ?? 0) > 0)
            ->map(fn ($line) => ['part_id' => (int) $line['part_id'], 'copies' => min(100, max(1, (int) ($line['quantity'] ?? 1)))]);

        if ($lines->isNotEmpty()) {
            $parts = Part::whereIn('id', $lines->pluck('part_id'))->get()->keyBy('id');
            $labels = $lines->flatMap(function ($line) use ($parts) {
                $part = $parts->get($line['part_id']);

                return $part ? array_fill(0, $line['copies'], [
                    'code' => (string) ($part->barcode ?: $part->clave ?: 'ID'.$part->id),
                    'clave' => $part->clave,
                    'name' => $part->name,
                    'characteristics' => is_array($part->characteristics) ? implode(', ', $part->characteristics) : '',
                    'unit' => $part->unit,
                ]) : [];
            })->values();

            return view('warehouse.labels-print', ['labels' => $labels]);
        }

        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);

        return view('warehouse.labels', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'materials' => WarehouseStock::availableMaterials($selectedCostCenter->id),
        ]);
    }
}
