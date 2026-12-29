<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\CostCenter;
use App\Models\Part;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use App\Models\WarehouseTransfer;
use App\Services\SystemAudit;
use App\Services\WarehouseStock;
use App\Support\FindingAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Traspasos entre almacenes. Al enviarse, el material sale del almacén de origen y queda en tránsito;
 * al recibirse entra al almacén de destino con la cantidad que realmente llegó.
 */
class WarehouseTransferController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $status = array_key_exists((string) $request->query('status'), WarehouseTransfer::STATUSES) ? $request->query('status') : '';

        $base = fn () => WarehouseTransfer::with(['origin', 'destination', 'sentBy'])->withCount('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'in_transit' THEN 0 ELSE 1 END")->orderByDesc('sent_at');

        return view('warehouse.transfers.index', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'status' => $status,
            'incoming' => $base()->where('destination_cost_center_id', $selectedCostCenter->id)->paginate(20, ['*'], 'recibidos')->withQueryString(),
            'outgoing' => $base()->where('origin_cost_center_id', $selectedCostCenter->id)->paginate(20, ['*'], 'enviados')->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);

        return view('warehouse.transfers.create', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'destinations' => CostCenter::where('active', true)->where('id', '!=', $selectedCostCenter->id)->orderBy('name')->get(),
            'materials' => WarehouseStock::availableMaterials($selectedCostCenter->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cost_center_id' => ['required', 'integer'],
            'destination_cost_center_id' => ['required', 'integer', 'different:cost_center_id', Rule::exists('cost_centers', 'id')->where('active', true)],
            'sent_at' => ['required', 'date'],
            'carried_by' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*.part_id' => ['required', 'integer', 'exists:parts,id'],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ], [
            'materials.required' => 'Agrega al menos un material al traspaso.',
            'destination_cost_center_id.different' => 'El almacén de destino debe ser distinto al de origen.',
        ]);
        $origin = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);
        $destination = CostCenter::findOrFail($data['destination_cost_center_id']);

        $quantities = [];
        foreach ($data['materials'] as $line) {
            $quantities[(int) $line['part_id']] = ($quantities[(int) $line['part_id']] ?? 0) + round((float) $line['quantity'], 2);
        }

        $transfer = DB::transaction(function () use ($request, $data, $origin, $destination, $quantities) {
            $shortages = WarehouseStock::shortages($origin->id, $quantities);
            if ($shortages) {
                $names = Part::whereIn('id', array_keys($shortages))->pluck('name', 'id');
                throw ValidationException::withMessages(['materials' => collect($shortages)
                    ->map(fn ($message, $partId) => ($names[$partId] ?? 'Material').': '.$message)->values()->all()]);
            }

            $transfer = WarehouseTransfer::create([
                'folio' => WarehouseTransfer::nextFolio(),
                'origin_cost_center_id' => $origin->id,
                'destination_cost_center_id' => $destination->id,
                'status' => WarehouseTransfer::STATUS_IN_TRANSIT,
                'sent_at' => $data['sent_at'],
                'carried_by' => $data['carried_by'] ?? null,
                'notes' => $data['notes'] ?? null,
                'sent_by_user_id' => $request->user()->id,
            ]);

            $line = 0;
            foreach ($quantities as $partId => $quantity) {
                $line++;
                $transfer->items()->create(['part_id' => $partId, 'quantity_sent' => $quantity]);
                WarehouseMaterialExit::create([
                    'cost_center_id' => $origin->id,
                    'registered_by_user_id' => $request->user()->id,
                    'registered_by_username' => $request->user()->username,
                    'part_id' => $partId,
                    'quantity' => $quantity,
                    'exit_date' => $data['sent_at'],
                    'source' => $request->user()->name,
                    'dispatched_by' => $request->user()->name,
                    'carried_by' => $data['carried_by'] ?? null,
                    'destination' => 'Traspaso a '.$destination->name,
                    'responsible' => $data['carried_by'] ?? $request->user()->name,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'entregado',
                    'delivered_at' => now(),
                    'voucher_number' => $transfer->folio.'-'.$line,
                    'warehouse_transfer_id' => $transfer->id,
                ]);
            }

            return $transfer;
        });

        app(SystemAudit::class)->record('created', 'Traspaso '.$transfer->folio.' de '.$origin->name.' a '.$destination->name.'.', [
            'subject_type' => 'warehouse_transfers', 'subject_id' => $transfer->id,
        ]);

        FindingAlert::send(FindingAlert::transferKind($destination->id), 'Traspaso '.$transfer->folio.' en camino a '.$destination->name, [
            'Origen' => $origin->name,
            'Destino' => $destination->name,
            'Enviado' => $transfer->sent_at->format('d/m/Y H:i'),
            'Registró' => $request->user()->name,
            'Lo lleva' => $transfer->carried_by,
            'Material' => $transfer->items()->with('part')->get()
                ->map(fn ($item) => trim((float) $item->quantity_sent.' '.$item->part->unit).' — '.$item->part->name)->implode("\n"),
            'Observaciones' => $transfer->notes,
        ], ['Ver y recibir el traspaso' => route('warehouse.transfers.show', $transfer)]);

        return redirect()->route('warehouse.transfers.show', $transfer)->with('status', 'Traspaso '.$transfer->folio.' enviado. El material queda en tránsito hasta que '.$destination->name.' lo reciba.');
    }

    public function show(Request $request, WarehouseTransfer $warehouseTransfer): View
    {
        $allowed = $this->accessibleCostCenterIds($request);
        abort_unless($allowed->contains($warehouseTransfer->origin_cost_center_id) || $allowed->contains($warehouseTransfer->destination_cost_center_id), 403);

        $warehouseTransfer->load(['origin', 'destination', 'items.part', 'items.location', 'sentBy', 'receivedBy', 'entry']);
        $user = $request->user();

        return view('warehouse.transfers.show', [
            'transfer' => $warehouseTransfer,
            'canReceive' => $warehouseTransfer->isInTransit() && $allowed->contains($warehouseTransfer->destination_cost_center_id) && $user->canPerform('almacen', 'entradas'),
            'canCancel' => $warehouseTransfer->isInTransit() && $allowed->contains($warehouseTransfer->origin_cost_center_id) && $user->canPerform('almacen', 'salidas'),
            'locations' => $warehouseTransfer->destination->warehouseLocations()->where('active', true)->orderBy('name')->orderBy('level')->get(),
        ]);
    }

    public function receive(Request $request, WarehouseTransfer $warehouseTransfer): RedirectResponse
    {
        $destination = $this->authorizedCostCenter($request, (int) $warehouseTransfer->destination_cost_center_id);
        if (! $warehouseTransfer->isInTransit()) {
            return back()->withErrors(['transfer' => 'Este traspaso ya no está en tránsito.']);
        }

        $itemIds = $warehouseTransfer->items()->pluck('id')->all();
        $data = $request->validate([
            'received_at' => ['required', 'date'],
            'receipt_notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
            'items.*.quantity_received' => ['required', 'numeric', 'min:0'],
            'items.*.warehouse_location_id' => ['nullable', 'integer', Rule::exists('warehouse_locations', 'id')->where('cost_center_id', $destination->id)],
        ]);

        $errors = [];
        foreach ($warehouseTransfer->items as $item) {
            $received = (float) ($data['items'][$item->id]['quantity_received'] ?? -1);
            if ($received < 0) {
                $errors["items.{$item->id}.quantity_received"] = 'Indica la cantidad recibida de '.$item->part->name.'.';
            } elseif ($received > (float) $item->quantity_sent) {
                $errors["items.{$item->id}.quantity_received"] = 'No puedes recibir más de lo enviado de '.$item->part->name.'.';
            }
        }
        if (array_diff(array_keys($data['items']), $itemIds)) {
            $errors['items'] = 'Hay partidas que no pertenecen a este traspaso.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($request, $warehouseTransfer, $destination, $data) {
            $transfer = WarehouseTransfer::whereKey($warehouseTransfer->id)->lockForUpdate()->firstOrFail();
            if (! $transfer->isInTransit()) {
                throw ValidationException::withMessages(['transfer' => 'Este traspaso ya no está en tránsito.']);
            }

            $entry = WarehouseEntry::create([
                'cost_center_id' => $destination->id,
                'entry_type' => 'Traspaso',
                'entry_date' => $data['received_at'],
                'invoice_number' => $transfer->folio,
                'registered_by_user_id' => $request->user()->id,
                'registered_by_username' => $request->user()->username,
                'warehouse_transfer_id' => $transfer->id,
            ]);
            $entry->update(['entry_key' => 'ENT-'.$entry->entry_date->format('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT)]);

            // El material llega con el costo que tenía en el almacén de origen (promedio de lo que consumió su salida).
            $originCosts = \App\Models\WarehouseExitCost::query()
                ->join('warehouse_material_exits', 'warehouse_material_exits.id', '=', 'warehouse_exit_costs.warehouse_material_exit_id')
                ->where('warehouse_material_exits.warehouse_transfer_id', $transfer->id)
                ->groupBy('warehouse_material_exits.part_id', 'warehouse_exit_costs.currency')
                ->selectRaw('warehouse_material_exits.part_id AS part_id, warehouse_exit_costs.currency AS currency, SUM(warehouse_exit_costs.quantity * warehouse_exit_costs.unit_cost) AS amount, SUM(warehouse_exit_costs.quantity) AS qty')
                ->get()->groupBy('part_id');

            $difference = false;
            foreach ($transfer->items as $item) {
                $line = $data['items'][$item->id];
                $received = round((float) $line['quantity_received'], 2);
                $difference = $difference || $received < (float) $item->quantity_sent;
                $item->update(['quantity_received' => $received, 'warehouse_location_id' => $line['warehouse_location_id'] ?? null]);
                if ($received > 0) {
                    $cost = $originCosts->get($item->part_id)?->sortByDesc('qty')->first();
                    $entry->materials()->create([
                        'part_id' => $item->part_id,
                        'quantity' => $received,
                        'warehouse_location_id' => $line['warehouse_location_id'] ?? null,
                        'unit_cost' => $cost && (float) $cost->qty > 0 ? round((float) $cost->amount / (float) $cost->qty, 4) : null,
                        'currency' => $cost?->currency,
                    ]);
                }
            }

            $transfer->update([
                'status' => $difference ? WarehouseTransfer::STATUS_RECEIVED_WITH_DIFFERENCE : WarehouseTransfer::STATUS_RECEIVED,
                'received_at' => $data['received_at'],
                'received_by_user_id' => $request->user()->id,
                'receipt_notes' => $data['receipt_notes'] ?? null,
                'warehouse_entry_id' => $entry->id,
            ]);
        });

        $warehouseTransfer->refresh();
        app(SystemAudit::class)->record('updated', 'Traspaso '.$warehouseTransfer->folio.' recibido en '.$destination->name.' ('.$warehouseTransfer->status_label.').', [
            'subject_type' => 'warehouse_transfers', 'subject_id' => $warehouseTransfer->id,
        ]);

        return redirect()->route('warehouse.transfers.show', $warehouseTransfer)->with('status', 'Traspaso '.$warehouseTransfer->folio.' recibido: '.$warehouseTransfer->status_label.'.');
    }

    public function cancel(Request $request, WarehouseTransfer $warehouseTransfer): RedirectResponse
    {
        $this->authorizedCostCenter($request, (int) $warehouseTransfer->origin_cost_center_id);
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($request, $warehouseTransfer, $data) {
            $transfer = WarehouseTransfer::whereKey($warehouseTransfer->id)->lockForUpdate()->firstOrFail();
            if (! $transfer->isInTransit()) {
                throw ValidationException::withMessages(['transfer' => 'Solo se puede cancelar un traspaso en tránsito.']);
            }
            // El material regresa al almacén de origen.
            $transfer->exits()->get()->each->delete();
            $transfer->update([
                'status' => WarehouseTransfer::STATUS_CANCELLED,
                'cancelled_by_user_id' => $request->user()->id,
                'cancellation_reason' => $data['cancellation_reason'],
            ]);
        });

        app(SystemAudit::class)->record('updated', 'Traspaso '.$warehouseTransfer->folio.' cancelado: '.$data['cancellation_reason'], [
            'subject_type' => 'warehouse_transfers', 'subject_id' => $warehouseTransfer->id,
        ]);

        return redirect()->route('warehouse.transfers.show', $warehouseTransfer)->with('status', 'Traspaso cancelado. El material regresó al almacén de origen.');
    }

    private function accessibleCostCenterIds(Request $request)
    {
        [$costCenters] = $this->warehouseContext($request);

        return $costCenters->pluck('id');
    }
}
