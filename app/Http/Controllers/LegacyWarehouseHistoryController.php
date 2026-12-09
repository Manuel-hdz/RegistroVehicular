<?php

namespace App\Http\Controllers;

use App\Models\LegacyWarehouseMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Consulta del historial de entradas y salidas que se capturaron en SISAD. */
class LegacyWarehouseHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'type' => in_array($request->query('type'), array_keys(LegacyWarehouseMovement::TYPES), true) ? $request->query('type') : '',
            'from' => $request->date('from')?->toDateString(),
            'to' => $request->date('to')?->toDateString(),
        ];

        $movements = LegacyWarehouseMovement::query()
            ->when($filters['type'], fn ($query, $type) => $query->where('type', $type))
            ->when($filters['from'], fn ($query, $from) => $query->whereDate('moved_on', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->whereDate('moved_on', '<=', $to))
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where(fn ($query) => $query->where('material_code', 'like', $term)
                    ->orWhere('material_name', 'like', $term)
                    ->orWhere('folio', 'like', $term)
                    ->orWhere('counterpart', 'like', $term)
                    ->orWhere('destination', 'like', $term)
                    ->orWhere('document', 'like', $term)
                    ->orWhere('equipment', 'like', $term));
            })
            ->orderByDesc('moved_on')->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('warehouse.legacy-history', ['movements' => $movements, 'filters' => $filters]);
    }
}
