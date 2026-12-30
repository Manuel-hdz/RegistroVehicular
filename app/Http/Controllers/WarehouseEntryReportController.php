<?php

namespace App\Http\Controllers;

use App\Console\Commands\SisadImportWarehouse;
use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\WarehouseEntry;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Entradas por periodo (REA): partidas recibidas con proveedor, pedido, documento y costo. */
class WarehouseEntryReportController extends Controller
{
    use ManagesWarehouseEntries;

    public const GROUPS = [
        'detalle' => 'Detalle por partida',
        'proveedor' => 'Proveedor',
        'material' => 'Material',
        'tipo' => 'Tipo de entrada',
        'categoria' => 'Categoría',
    ];

    public function index(Request $request): View|StreamedResponse
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $from = ($request->date('desde') ?? now()->startOfMonth())->startOfDay();
        $to = ($request->date('hasta') ?? now())->endOfDay();
        $type = trim((string) $request->query('tipo', ''));
        $search = trim((string) $request->query('buscar', ''));
        $group = array_key_exists((string) $request->query('agrupar'), self::GROUPS) ? $request->query('agrupar') : 'detalle';

        $base = DB::table('warehouse_entry_materials as m')
            ->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->join('parts as p', 'p.id', '=', 'm.part_id')
            ->leftJoin('purchase_orders as o', 'o.id', '=', 'e.purchase_order_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'o.supplier_id')
            ->where('e.cost_center_id', $selectedCostCenter->id)
            ->whereBetween('e.entry_date', [$from, $to])
            ->when($type !== '',
                fn ($q) => $q->where('e.entry_type', $type),
                // Por omisión, solo lo que entra de fuera: sin saldo inicial ni traspasos.
                fn ($q) => $q->whereNull('e.warehouse_transfer_id')->where(fn ($w) => $w->whereNull('e.entry_type')->orWhere('e.entry_type', '!=', SisadImportWarehouse::OPENING_TYPE)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('p.clave', 'like', "%{$search}%")->orWhere('p.name', 'like', "%{$search}%")
                ->orWhere('s.business_name', 'like', "%{$search}%")->orWhere('o.folio', 'like', "%{$search}%")->orWhere('e.invoice_number', 'like', "%{$search}%")->orWhere('e.entry_key', 'like', "%{$search}%")));

        $totals = (clone $base)->groupBy('m.currency')
            ->selectRaw("COALESCE(m.currency, 'MXN') AS currency, SUM(m.quantity * COALESCE(m.unit_cost, 0)) AS amount, COUNT(*) AS line_count")->get();

        if ($request->query('exportar')) {
            $rows = $this->detail(clone $base)->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Fecha', 'Folio', 'Tipo', 'Proveedor', 'Pedido', 'Documento', 'Clave', 'Material', 'Categoría', 'Unidad', 'Cantidad', 'Costo unitario', 'Importe', 'Moneda']);
                foreach ($rows as $row) {
                    fputcsv($out, [Carbon::parse($row->entry_date)->format('d/m/Y H:i'), $row->entry_key, $row->entry_type, $row->supplier, $row->order_folio, $row->invoice_number,
                        $row->clave, $row->name, $row->category, $row->unit, round((float) $row->quantity, 2),
                        $row->unit_cost === null ? '' : round((float) $row->unit_cost, 4), round((float) $row->amount, 2), $row->currency]);
                }
                fclose($out);
            }, 'entradas-'.$from->format('Y-m-d').'-a-'.$to->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $rows = $group === 'detalle'
            ? $this->detail(clone $base)->paginate(50)->withQueryString()
            : $this->grouped(clone $base, $group)->get();

        return view('warehouse.entry-report', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'from' => $from,
            'to' => $to,
            'type' => $type,
            'search' => $search,
            'group' => $group,
            'types' => DB::table('warehouse_entries')->where('cost_center_id', $selectedCostCenter->id)->whereNotNull('entry_type')->distinct()->orderBy('entry_type')->pluck('entry_type'),
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    /** Formato "Entrada de material a almacén" (el REA de SISAD) para imprimir y firmar. */
    public function print(Request $request, WarehouseEntry $warehouseEntry): View
    {
        $this->authorizedCostCenter($request, (int) $warehouseEntry->cost_center_id);

        return view('warehouse.entry-print', [
            'entry' => $warehouseEntry->load(['materials.part', 'materials.location', 'costCenter', 'registeredBy', 'purchaseOrder.supplier', 'purchaseOrder.requisition']),
            'company' => config('compras.company'),
        ]);
    }

    private function detail(Builder $query): Builder
    {
        return $query->orderBy('e.entry_date')->orderBy('m.id')
            ->selectRaw("e.id AS entry_id, e.entry_date, e.entry_key, e.entry_type, e.invoice_number, o.id AS order_id, o.folio AS order_folio, s.business_name AS supplier,
                p.id AS part_id, p.clave, p.name, p.category, p.unit, m.quantity, m.unit_cost, COALESCE(m.currency, 'MXN') AS currency,
                m.quantity * COALESCE(m.unit_cost, 0) AS amount");
    }

    private function grouped(Builder $query, string $group): Builder
    {
        [$columns, $label] = match ($group) {
            'proveedor' => [['s.id', 's.business_name'], "COALESCE(s.business_name, 'Sin proveedor (entrada directa)')"],
            'material' => [['p.id', 'p.clave', 'p.name'], 'p.name'],
            'tipo' => [['e.entry_type'], "COALESCE(e.entry_type, 'Sin tipo')"],
            'categoria' => [['p.category'], "COALESCE(p.category, 'Sin categoría')"],
        };

        return $query->groupBy(...[...$columns, 'm.currency'])
            ->selectRaw($label.' AS grupo, '.($group === 'material' ? 'p.clave' : 'NULL').' AS clave,
                COALESCE(m.currency, \'MXN\') AS currency, SUM(m.quantity) AS quantity, SUM(m.quantity * COALESCE(m.unit_cost, 0)) AS amount,
                COUNT(*) AS line_count, COUNT(DISTINCT e.id) AS entry_count')
            ->orderByDesc('amount');
    }
}
