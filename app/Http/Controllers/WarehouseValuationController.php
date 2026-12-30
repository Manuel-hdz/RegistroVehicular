<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public const IDLE_MONTHS = [6, 12, 24];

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

    /** Material con existencia que no ha tenido salidas en los últimos meses, del más valioso al menos. */
    public function idle(Request $request): View|StreamedResponse
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $months = in_array((int) $request->query('meses'), self::IDLE_MONTHS, true) ? (int) $request->query('meses') : self::IDLE_MONTHS[0];
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('categoria', ''));
        $cutoff = now()->subMonthsNoOverflow($months)->toDateString();

        // No cuentan como uso los ajustes de inventario ni los vales devueltos completos.
        $exits = DB::table('warehouse_material_exits as x')->where('x.cost_center_id', $selectedCostCenter->id)->whereNull('x.inventory_count_id')
            ->whereRaw('x.quantity > (SELECT COALESCE(SUM(r.quantity), 0) FROM warehouse_entry_materials r WHERE r.returned_exit_id = x.id)')
            ->groupBy('x.part_id')->selectRaw('x.part_id, MAX(x.exit_date) AS last_exit')->pluck('last_exit', 'part_id');
        $entries = DB::table('warehouse_entry_materials as m')->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->where('e.cost_center_id', $selectedCostCenter->id)->whereNull('m.returned_exit_id')
            ->groupBy('m.part_id')->selectRaw('m.part_id, MIN(e.entry_date) AS first_entry, MAX(e.entry_date) AS last_entry')->get()->keyBy('part_id');

        $rows = $this->valuationQuery($selectedCostCenter->id, now()->endOfDay(), $search, $category)->get()
            ->reject(fn ($row) => substr((string) $exits->get($row->part_id), 0, 10) > $cutoff);
        // El historial de SISAD no distingue almacén: una salida de allá cuenta como uso del material en cualquiera.
        $legacy = DB::table('legacy_warehouse_movements')->whereIn('part_id', $rows->pluck('part_id')->unique()->values())
            ->groupBy('part_id')->selectRaw("part_id, MAX(CASE WHEN type = 'salida' THEN moved_on END) AS last_exit, MIN(moved_on) AS first_move")
            ->get()->keyBy('part_id');

        $rows = $rows->map(function ($row) use ($exits, $entries, $legacy) {
            $old = $legacy->get($row->part_id);
            $day = fn ($value) => $value ? substr((string) $value, 0, 10) : null;
            $row->last_exit = max($day($exits->get($row->part_id)), $day($old?->last_exit));
            $row->last_entry = $day($entries->get($row->part_id)?->last_entry);
            $row->idle_since = $row->last_exit ?? collect([$day($entries->get($row->part_id)?->first_entry), $day($old?->first_move)])->filter()->min();

            return $row;
        })->filter(fn ($row) => $row->idle_since !== null && $row->idle_since <= $cutoff)->sortByDesc(fn ($row) => (float) $row->total_value)->values();

        if ($request->query('exportar')) {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Clave', 'Material', 'Categoría', 'Unidad', 'Existencia', 'Valor', 'Moneda', 'Última salida', 'Última entrada']);
                foreach ($rows as $row) {
                    fputcsv($out, [$row->clave, $row->name, $row->category, $row->unit, round($row->quantity, 2), round($row->total_value, 2), $row->currency, $row->last_exit ? Carbon::parse($row->last_exit)->format('d/m/Y') : 'Nunca',
                        $row->last_entry ? Carbon::parse($row->last_entry)->format('d/m/Y') : '']);
                }
                fclose($out);
            }, 'material-sin-movimiento-'.$months.'-meses-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('warehouse.idle', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'months' => $months,
            'search' => $search,
            'category' => $category,
            'categories' => DB::table('parts')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'rows' => (new LengthAwarePaginator($rows->forPage($page, 50), $rows->count(), 50, $page, ['path' => $request->url()]))->withQueryString(),
            'totals' => $rows->groupBy('currency')->map(fn ($items) => (object) ['value' => $items->sum('total_value'), 'materials' => $items->count()]),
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
