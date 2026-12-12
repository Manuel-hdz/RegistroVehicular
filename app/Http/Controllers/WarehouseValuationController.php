<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Inventario valorizado (PEPS) a cualquier fecha y costo de las salidas por destino, cuenta, equipo, etc. */
class WarehouseValuationController extends Controller
{
    use ManagesWarehouseEntries;

    public const GROUPS = [
        'destination' => 'Destino',
        'account' => 'Cuenta',
        'subaccount' => 'Subcuenta',
        'department' => 'Departamento',
        'equipment' => 'Equipo',
        'material' => 'Material',
    ];

    public function index(Request $request): View|StreamedResponse
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $date = $request->date('fecha') ?? now();
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('categoria', ''));
        $query = $this->valuationQuery($selectedCostCenter->id, $date->copy()->endOfDay(), $search, $category);

        if ($request->query('exportar')) {
            $rows = $query->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Clave', 'Material', 'Categoría', 'Unidad', 'Existencia', 'Costo promedio', 'Valor', 'Moneda']);
                foreach ($rows as $row) {
                    fputcsv($out, [$row->clave, $row->name, $row->category, $row->unit, round($row->quantity, 2), round($row->total_value / max($row->quantity, 0.0001), 4), round($row->total_value, 2), $row->currency]);
                }
                fclose($out);
            }, 'inventario-valorizado-'.$date->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $totals = DB::query()->fromSub($this->valuationQuery($selectedCostCenter->id, $date->copy()->endOfDay(), $search, $category), 'v')
            ->groupBy('currency')->selectRaw('currency, SUM(total_value) AS total_value, COUNT(*) AS materials')->get();

        return view('warehouse.valuation', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'date' => $date,
            'search' => $search,
            'category' => $category,
            'categories' => DB::table('parts')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'rows' => $query->paginate(50)->withQueryString(),
            'totals' => $totals,
        ]);
    }

    public function exitCosts(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $from = $request->date('desde') ?? now()->startOfMonth();
        $to = $request->date('hasta') ?? now();
        $group = array_key_exists((string) $request->query('agrupar'), self::GROUPS) ? $request->query('agrupar') : 'destination';
        $withTransfers = $request->boolean('traspasos');

        // Salidas del periodo (por fecha del vale) menos lo que se devolvió de esos mismos vales.
        $grouped = fn (string $table, string $alias, string $exitKey) => DB::table($table.' as '.$alias)
            ->join('warehouse_material_exits as x', 'x.id', '=', $alias.'.'.$exitKey)
            ->join('parts as p', 'p.id', '=', 'x.part_id')
            ->where('x.cost_center_id', $selectedCostCenter->id)
            ->whereBetween('x.exit_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when(! $withTransfers, fn ($q) => $q->whereNull('x.warehouse_transfer_id'))
            ->when($group === 'material',
                fn ($q) => $q->groupBy('p.id', 'p.clave', 'p.name', $alias.'.currency')->selectRaw('p.name AS grupo, p.clave AS clave'),
                fn ($q) => $q->groupBy('x.'.$group, $alias.'.'.'currency')->selectRaw('x.'.$group.' AS grupo, NULL AS clave'))
            ->selectRaw($alias.'.currency AS currency, SUM('.$alias.'.quantity * COALESCE('.$alias.'.unit_cost, 0)) AS amount, SUM('.$alias.'.quantity) AS quantity, COUNT(DISTINCT x.id) AS line_count')
            ->get();
        $returns = $grouped('warehouse_entry_materials', 'r', 'returned_exit_id')->keyBy(fn ($row) => $row->grupo.'|'.$row->clave.'|'.$row->currency);
        $rows = $grouped('warehouse_exit_costs', 'c', 'warehouse_material_exit_id')
            ->map(function ($row) use ($returns) {
                $returned = $returns->get($row->grupo.'|'.$row->clave.'|'.$row->currency);
                $row->returned = (float) ($returned->amount ?? 0);
                $row->amount = (float) $row->amount - $row->returned;
                $row->quantity = (float) $row->quantity - (float) ($returned->quantity ?? 0);

                return $row;
            })
            ->sortByDesc('amount')->values();

        return view('warehouse.exit-costs', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'from' => $from,
            'to' => $to,
            'group' => $group,
            'withTransfers' => $withTransfers,
            'rows' => $rows,
            'totals' => $rows->groupBy('currency')->map(fn ($items) => $items->sum('amount')),
        ]);
    }

    private function valuationQuery(int $costCenterId, Carbon $at, string $search, string $category = ''): Builder
    {
        $used = DB::table('warehouse_exit_costs as c')
            ->join('warehouse_material_exits as x', 'x.id', '=', 'c.warehouse_material_exit_id')
            ->whereNotNull('c.warehouse_entry_material_id')
            ->where('x.exit_date', '<=', $at)
            ->groupBy('c.warehouse_entry_material_id')
            ->selectRaw('c.warehouse_entry_material_id AS layer_id, SUM(c.quantity) AS used');

        return DB::table('warehouse_entry_materials as m')
            ->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->join('parts as p', 'p.id', '=', 'm.part_id')
            ->leftJoinSub($used, 'u', 'u.layer_id', '=', 'm.id')
            ->where('e.cost_center_id', $costCenterId)
            ->where('e.entry_date', '<=', $at)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('p.clave', 'like', "%{$search}%")->orWhere('p.name', 'like', "%{$search}%")))
            ->when($category !== '', fn ($q) => $q->where('p.category', $category))
            ->groupBy('m.part_id', 'p.clave', 'p.name', 'p.category', 'p.unit', 'm.currency')
            ->havingRaw('SUM(m.quantity - COALESCE(u.used, 0)) > 0.004')
            ->selectRaw('m.part_id, p.clave, p.name, p.category, p.unit, m.currency AS currency,
                SUM(m.quantity - COALESCE(u.used, 0)) AS quantity,
                SUM((m.quantity - COALESCE(u.used, 0)) * COALESCE(m.unit_cost, 0)) AS total_value')
            ->orderBy('p.name');
    }
}
