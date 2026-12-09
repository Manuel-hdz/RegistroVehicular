<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\LegacyWarehouseMovement;
use App\Models\Part;
use App\Models\WarehouseEntryMaterial;
use App\Models\WarehouseMaterialExit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Kárdex: entradas y salidas de un material en un almacén, con saldo y costo. */
class WarehouseKardexController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View|StreamedResponse
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $from = ($request->date('desde') ?? now()->startOfYear())->startOfDay();
        $to = ($request->date('hasta') ?? now())->endOfDay();
        $search = trim((string) $request->query('buscar', ''));
        $part = $request->integer('part_id') ? Part::find($request->integer('part_id')) : null;

        $matches = ! $part && $search !== ''
            ? Part::where(fn ($q) => $q->where('clave', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('legacy_code', 'like', "%{$search}%")
                ->orWhereHas('equivalences', fn ($e) => $e->where('code', 'like', "%{$search}%")))
                ->orderBy('name')->limit(30)->get()
            : collect();

        $movements = collect();
        $opening = 0.0;
        $legacy = collect();
        if ($part) {
            [$opening, $movements] = $this->movements($part, $selectedCostCenter->id, $from, $to);
            $legacy = LegacyWarehouseMovement::where('part_id', $part->id)->orderByDesc('moved_on')->orderByDesc('id')->limit(100)->get();

            if ($request->query('exportar')) {
                return response()->streamDownload(function () use ($movements, $opening, $part, $from) {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['Kárdex', $part->clave, $part->name]);
                    fputcsv($out, ['Fecha', 'Movimiento', 'Folio', 'Concepto', 'Entrada', 'Salida', 'Saldo', 'Costo unitario', 'Importe', 'Moneda']);
                    fputcsv($out, [$from->format('Y-m-d'), 'Saldo inicial', '', '', '', '', round($opening, 2), '', '', '']);
                    foreach ($movements as $row) {
                        fputcsv($out, [$row['date']->format('Y-m-d H:i'), $row['type'], $row['folio'], $row['concept'], $row['in'] ?: '', $row['out'] ?: '',
                            round($row['balance'], 2), $row['unit_cost'] === null ? '' : round($row['unit_cost'], 4), $row['amount'] === null ? '' : round($row['amount'], 2), $row['currency']]);
                    }
                    fclose($out);
                }, 'kardex-'.($part->clave ?: $part->id).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            }
        }

        return view('warehouse.kardex', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'part' => $part,
            'matches' => $matches,
            'opening' => $opening,
            'movements' => $movements,
            'legacy' => $legacy,
        ]);
    }

    /** @return array{0: float, 1: Collection<int, array<string, mixed>>} */
    private function movements(Part $part, int $costCenterId, $from, $to): array
    {
        $entriesBefore = (float) WarehouseEntryMaterial::where('part_id', $part->id)
            ->whereHas('entry', fn ($q) => $q->where('cost_center_id', $costCenterId)->where('entry_date', '<', $from))->sum('quantity');
        $exitsBefore = (float) WarehouseMaterialExit::where('part_id', $part->id)->where('cost_center_id', $costCenterId)
            ->where('exit_date', '<', $from)->sum('quantity');
        $opening = round($entriesBefore - $exitsBefore, 2);

        $entries = WarehouseEntryMaterial::with(['entry.purchaseOrder.supplier'])
            ->where('part_id', $part->id)
            ->whereHas('entry', fn ($q) => $q->where('cost_center_id', $costCenterId)->whereBetween('entry_date', [$from, $to]))
            ->get()
            ->map(fn ($layer) => [
                'date' => $layer->entry->entry_date,
                'order' => 0,
                'type' => 'Entrada',
                'folio' => $layer->entry->entry_key,
                'concept' => trim(collect([
                    $layer->entry->entry_type,
                    $layer->entry->purchaseOrder ? 'Pedido '.$layer->entry->purchaseOrder->folio.' · '.$layer->entry->purchaseOrder->supplier?->business_name : null,
                    $layer->entry->invoice_number ? 'Doc. '.$layer->entry->invoice_number : null,
                ])->filter()->implode(' · ')),
                'in' => (float) $layer->quantity,
                'out' => 0.0,
                'unit_cost' => $layer->unit_cost === null ? null : (float) $layer->unit_cost,
                'amount' => $layer->unit_cost === null ? null : round((float) $layer->quantity * (float) $layer->unit_cost, 2),
                'currency' => $layer->currency,
                'link' => null,
            ]);

        $exits = WarehouseMaterialExit::where('part_id', $part->id)->where('cost_center_id', $costCenterId)
            ->whereBetween('exit_date', [$from, $to])->get()
            ->map(fn ($exit) => [
                'date' => $exit->exit_date,
                'order' => 1,
                'type' => 'Salida',
                'folio' => $exit->exit_folio ?: $exit->voucher_number,
                'concept' => trim(collect([$exit->destination, $exit->responsible, $exit->account, $exit->equipment])->filter()->implode(' · ')),
                'in' => 0.0,
                'out' => (float) $exit->quantity,
                'unit_cost' => $exit->unit_cost === null ? null : (float) $exit->unit_cost,
                'amount' => $exit->total_cost === null ? null : (float) $exit->total_cost,
                'currency' => $exit->currency,
                'link' => $exit->exit_folio ? route('warehouse.exits.voucher', $exit->exit_folio)
                    : ($exit->warehouse_transfer_id ? route('warehouse.transfers.show', $exit->warehouse_transfer_id) : null),
            ]);

        $balance = $opening;
        $rows = $entries->concat($exits)
            ->sortBy([fn ($a, $b) => $a['date'] <=> $b['date'], fn ($a, $b) => $a['order'] <=> $b['order']])
            ->values()
            ->map(function ($row) use (&$balance) {
                $balance = round($balance + $row['in'] - $row['out'], 2);

                return [...$row, 'balance' => $balance];
            });

        return [$opening, $rows];
    }
}
