<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\CostCenter;
use App\Models\InventoryCount;
use App\Models\InventoryCountLine;
use App\Models\Part;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use App\Services\SystemAudit;
use App\Services\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Inventario físico: se abre un conteo (foto de la existencia del sistema), se captura lo contado
 * en pantalla o con CSV, y el administrador aplica los ajustes (sobrantes = entrada, faltantes = salida).
 */
class InventoryCountController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);

        return view('warehouse.inventory-counts.index', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'counts' => InventoryCount::with('startedBy')->withCount([
                'lines', 'lines as counted_count' => fn ($q) => $q->whereNotNull('counted_quantity'),
            ])->where('cost_center_id', $selectedCostCenter->id)->latest('id')->paginate(20)->withQueryString(),
            'categories' => Part::whereIn('id', WarehouseStock::forCostCenter($selectedCostCenter->id)->filter(fn ($q) => $q > 0)->keys())
                ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'canCount' => $request->user()->canPerform('almacen', 'inventario'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cost_center_id' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:180'],
            'category' => ['nullable', 'string', 'max:100'],
            'include_zero' => ['nullable', 'boolean'],
        ]);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);
        if (InventoryCount::where('cost_center_id', $costCenter->id)->where('status', InventoryCount::STATUS_COUNTING)->exists()) {
            throw ValidationException::withMessages(['count' => 'Ya hay un conteo abierto en este almacén. Aplícalo o cancélalo antes de abrir otro.']);
        }

        $stock = WarehouseStock::forCostCenter($costCenter->id);
        if (empty($data['include_zero'])) {
            $stock = $stock->filter(fn ($quantity) => $quantity > 0);
        }
        $partIds = Part::whereIn('id', $stock->keys())
            ->when($data['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->pluck('id');
        if ($partIds->isEmpty()) {
            throw ValidationException::withMessages(['count' => 'No hay materiales para contar con esos filtros.']);
        }

        $count = DB::transaction(function () use ($request, $data, $costCenter, $stock, $partIds) {
            $count = InventoryCount::create([
                'folio' => InventoryCount::nextFolio(),
                'cost_center_id' => $costCenter->id,
                'status' => InventoryCount::STATUS_COUNTING,
                'description' => $data['description'] ?? null,
                'category' => $data['category'] ?? null,
                'started_by_user_id' => $request->user()->id,
            ]);
            foreach ($partIds->chunk(500) as $chunk) {
                DB::table('inventory_count_lines')->insert($chunk->map(fn ($id) => [
                    'inventory_count_id' => $count->id, 'part_id' => $id, 'system_quantity' => max(0, (float) $stock[$id]),
                    'created_at' => now(), 'updated_at' => now(),
                ])->values()->all());
            }

            return $count;
        });

        app(SystemAudit::class)->record('created', 'Conteo de inventario '.$count->folio.' en '.$costCenter->name.' ('.$partIds->count().' materiales).', [
            'subject_type' => 'inventory_counts', 'subject_id' => $count->id,
        ]);

        return redirect()->route('warehouse.counts.show', $count)->with('status', 'Conteo '.$count->folio.' abierto con '.$partIds->count().' materiales.');
    }

    public function show(Request $request, InventoryCount $inventoryCount): View
    {
        $this->authorizedCostCenter($request, (int) $inventoryCount->cost_center_id);
        $filter = in_array($request->query('filtro'), ['pendientes', 'diferencias'], true) ? $request->query('filtro') : '';
        $search = trim((string) $request->query('search', ''));
        $current = $inventoryCount->isCounting() ? WarehouseStock::forCostCenter($inventoryCount->cost_center_id) : collect();

        $lines = $inventoryCount->lines()->with('part')
            ->join('parts', 'parts.id', '=', 'inventory_count_lines.part_id')
            ->select('inventory_count_lines.*')
            ->when($filter === 'pendientes', fn ($q) => $q->whereNull('counted_quantity'))
            ->when($filter === 'diferencias', fn ($q) => $q->whereNotNull('counted_quantity')->whereColumn('counted_quantity', '!=', 'system_quantity'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('parts.clave', 'like', "%{$search}%")->orWhere('parts.name', 'like', "%{$search}%")))
            ->orderBy('parts.name')
            ->paginate(50)->withQueryString();

        $summary = $inventoryCount->lines()->selectRaw('COUNT(*) AS total, SUM(CASE WHEN counted_quantity IS NULL THEN 0 ELSE 1 END) AS counted,
            SUM(CASE WHEN counted_quantity IS NOT NULL AND counted_quantity <> system_quantity THEN 1 ELSE 0 END) AS differences')->first();

        return view('warehouse.inventory-counts.show', [
            'count' => $inventoryCount->load(['costCenter', 'startedBy', 'appliedBy']),
            'lines' => $lines,
            'current' => $current,
            'summary' => $summary,
            'filter' => $filter,
            'search' => $search,
            'canCount' => $inventoryCount->isCounting() && $request->user()->canPerform('almacen', 'inventario'),
            'canApply' => $inventoryCount->isCounting() && $request->user()->hasFullModuleAccess('almacen'),
        ]);
    }

    public function saveLines(Request $request, InventoryCount $inventoryCount): RedirectResponse
    {
        $this->authorizedCostCenter($request, (int) $inventoryCount->cost_center_id);
        $this->ensureCounting($inventoryCount);
        $data = $request->validate([
            'lines' => ['required', 'array'],
            'lines.*.counted_quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.comments' => ['nullable', 'string', 'max:255'],
        ]);

        $lines = $inventoryCount->lines()->whereIn('id', array_keys($data['lines']))->get();
        foreach ($lines as $line) {
            $input = $data['lines'][$line->id];
            $line->update([
                'counted_quantity' => ($input['counted_quantity'] ?? '') === '' || ! isset($input['counted_quantity']) ? null : round((float) $input['counted_quantity'], 2),
                'comments' => $input['comments'] ?? null,
            ]);
        }

        return back()->with('status', $lines->count().' partidas guardadas.');
    }

    public function export(Request $request, InventoryCount $inventoryCount): StreamedResponse
    {
        $this->authorizedCostCenter($request, (int) $inventoryCount->cost_center_id);
        $lines = $inventoryCount->lines()->with('part')->get()->sortBy(fn ($line) => $line->part->name);

        return response()->streamDownload(function () use ($lines) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Clave', 'Material', 'Unidad', 'Existencia sistema', 'Contado', 'Comentarios']);
            foreach ($lines as $line) {
                fputcsv($out, [$line->id, $line->part->clave, $line->part->name, $line->part->unit, (float) $line->system_quantity,
                    $line->counted_quantity === null ? '' : (float) $line->counted_quantity, $line->comments]);
            }
            fclose($out);
        }, 'conteo-'.$inventoryCount->folio.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, InventoryCount $inventoryCount): RedirectResponse
    {
        $this->authorizedCostCenter($request, (int) $inventoryCount->cost_center_id);
        $this->ensureCounting($inventoryCount);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $first = (string) fgets($handle);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => mb_strtolower(trim(str_replace("\xEF\xBB\xBF", '', $h))), str_getcsv($first, $delimiter));
        $idIndex = array_search('id', $header, true);
        $claveIndex = array_search('clave', $header, true);
        $countedIndex = array_search('contado', $header, true);
        $commentsIndex = array_search('comentarios', $header, true);
        if ($countedIndex === false || ($idIndex === false && $claveIndex === false)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'El archivo debe tener las columnas "ID" o "Clave", y "Contado". Usa el CSV que descargas de este conteo.']);
        }

        $lines = $inventoryCount->lines()->with('part:id,clave')->get();
        $byId = $lines->keyBy('id');
        $byClave = $lines->groupBy(fn ($line) => mb_strtoupper(trim((string) $line->part->clave)))->filter(fn ($group) => $group->count() === 1)->map->first();
        $updated = 0;
        $unknown = 0;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $value = trim((string) ($row[$countedIndex] ?? ''));
            if ($value === '') {
                continue;
            }
            $line = ($idIndex !== false ? $byId->get((int) ($row[$idIndex] ?? 0)) : null)
                ?? ($claveIndex !== false ? $byClave->get(mb_strtoupper(trim((string) ($row[$claveIndex] ?? '')))) : null);
            $quantity = (float) str_replace(',', '.', $value);
            if (! $line || ! is_numeric(str_replace(',', '.', $value)) || $quantity < 0) {
                $unknown++;

                continue;
            }
            $line->update([
                'counted_quantity' => round($quantity, 2),
                'comments' => $commentsIndex !== false && trim((string) ($row[$commentsIndex] ?? '')) !== '' ? mb_substr(trim($row[$commentsIndex]), 0, 255) : $line->comments,
            ]);
            $updated++;
        }
        fclose($handle);

        return back()->with('status', "{$updated} partidas cargadas del archivo.".($unknown ? " {$unknown} renglones no coincidieron con el conteo o tenían una cantidad inválida." : ''));
    }

    public function apply(Request $request, InventoryCount $inventoryCount): RedirectResponse
    {
        abort_unless($request->user()->hasFullModuleAccess('almacen'), 403);
        $costCenter = $this->authorizedCostCenter($request, (int) $inventoryCount->cost_center_id);

        $result = DB::transaction(function () use ($request, $inventoryCount, $costCenter) {
            CostCenter::whereKey($costCenter->id)->lockForUpdate()->first();
            $count = InventoryCount::whereKey($inventoryCount->id)->lockForUpdate()->firstOrFail();
            $this->ensureCounting($count);
            $lines = $count->lines()->whereNotNull('counted_quantity')->get();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['count' => 'No hay partidas contadas para aplicar.']);
            }

            // La diferencia se calcula contra la existencia actual, por si hubo movimientos durante el conteo.
            $stock = WarehouseStock::forCostCenter($costCenter->id, $lines->pluck('part_id')->all());
            $entry = null;
            $exitLine = 0;
            $plus = 0;
            $minus = 0;
            foreach ($lines as $line) {
                $difference = round((float) $line->counted_quantity - (float) ($stock[$line->part_id] ?? 0), 2);
                $line->update(['adjustment_quantity' => $difference]);
                if ($difference > 0) {
                    $entry ??= tap(WarehouseEntry::create([
                        'cost_center_id' => $costCenter->id, 'entry_type' => InventoryCount::ADJUSTMENT, 'entry_date' => now(),
                        'invoice_number' => $count->folio, 'inventory_count_id' => $count->id,
                        'registered_by_user_id' => $request->user()->id, 'registered_by_username' => $request->user()->username,
                    ]), fn ($entry) => $entry->update(['entry_key' => 'ENT-'.now()->format('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT)]));
                    $entry->materials()->create(['part_id' => $line->part_id, 'quantity' => $difference]);
                    $plus++;
                } elseif ($difference < 0) {
                    WarehouseMaterialExit::create([
                        'cost_center_id' => $costCenter->id, 'part_id' => $line->part_id, 'quantity' => abs($difference),
                        'exit_date' => now(), 'source' => $request->user()->name, 'dispatched_by' => $request->user()->name,
                        'destination' => InventoryCount::ADJUSTMENT, 'responsible' => $request->user()->name,
                        'notes' => $line->comments, 'status' => 'entregado', 'delivered_at' => now(),
                        'voucher_number' => $count->folio.'-'.(++$exitLine), 'inventory_count_id' => $count->id,
                        'registered_by_user_id' => $request->user()->id, 'registered_by_username' => $request->user()->username,
                    ]);
                    $minus++;
                }
            }

            $count->update(['status' => InventoryCount::STATUS_APPLIED, 'applied_by_user_id' => $request->user()->id, 'applied_at' => now()]);

            return ['plus' => $plus, 'minus' => $minus, 'lines' => $lines->count()];
        });

        app(SystemAudit::class)->record('updated', "Conteo {$inventoryCount->folio} aplicado: {$result['plus']} sobrantes y {$result['minus']} faltantes ajustados.", [
            'subject_type' => 'inventory_counts', 'subject_id' => $inventoryCount->id,
        ]);

        return redirect()->route('warehouse.counts.show', $inventoryCount)
            ->with('status', "Conteo aplicado: {$result['lines']} partidas contadas, {$result['plus']} con sobrante y {$result['minus']} con faltante ajustadas.");
    }

    public function cancel(Request $request, InventoryCount $inventoryCount): RedirectResponse
    {
        $this->authorizedCostCenter($request, (int) $inventoryCount->cost_center_id);
        $this->ensureCounting($inventoryCount);
        $inventoryCount->update(['status' => InventoryCount::STATUS_CANCELLED]);

        return redirect()->route('warehouse.counts.index', ['cost_center_id' => $inventoryCount->cost_center_id])->with('status', 'Conteo '.$inventoryCount->folio.' cancelado.');
    }

    private function ensureCounting(InventoryCount $count): void
    {
        if (! $count->isCounting()) {
            throw ValidationException::withMessages(['count' => 'Este conteo ya fue '.mb_strtolower($count->status_label).'.']);
        }
    }
}
