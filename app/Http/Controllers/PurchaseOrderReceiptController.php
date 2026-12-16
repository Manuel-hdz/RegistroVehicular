<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\CostCenter;
use App\Models\PurchaseOrder;
use App\Models\WarehouseEntry;
use App\Models\WarehouseLocation;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Recepción en almacén de lo que llega de un pedido: genera una entrada de almacén
 * ("Compra") ligada al pedido y actualiza pedido y requisición.
 */
class PurchaseOrderReceiptController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        $orders = PurchaseOrder::with(['supplier', 'requisition'])
            ->withCount(['items as pending_items_count' => fn ($query) => $query->where('status', 'pending')])
            ->where('status', PurchaseOrder::STATUS_AUTHORIZED)
            ->whereHas('items', fn ($query) => $query->where('status', 'pending'))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('folio', 'like', '%'.$search.'%')
                ->orWhereHas('supplier', fn ($supplier) => $supplier->where('business_name', 'like', '%'.$search.'%'))
                ->orWhereHas('requisition', fn ($requisition) => $requisition->where('folio', 'like', '%'.$search.'%'))))
            ->orderBy('expected_delivery_on')
            ->orderBy('ordered_on')
            ->paginate(20)
            ->appends($request->query());

        return view('warehouse.receipts.index', [
            'orders' => $orders,
            'search' => $search,
            'canReceive' => $request->user()->canPerform('almacen', 'entradas'),
        ]);
    }

    public function create(Request $request, PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        if (! $purchaseOrder->isReceivable()) {
            return redirect()->route('warehouse.receipts.index')
                ->with('status', 'El pedido '.$purchaseOrder->folio.' no tiene nada pendiente por recibir.');
        }

        [$costCenters, $costCenter] = $this->receiptCostCenter($request, $purchaseOrder);
        $purchaseOrder->load(['supplier', 'requisition', 'items' => fn ($query) => $query->where('status', 'pending')]);

        return view('warehouse.receipts.create', [
            'order' => $purchaseOrder,
            'costCenters' => $costCenters,
            'costCenter' => $costCenter,
            'locations' => WarehouseLocation::where('cost_center_id', $costCenter->id)->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_unless($purchaseOrder->isReceivable(), 422, 'El pedido no tiene nada pendiente por recibir.');

        $data = $request->validate([
            'cost_center_id' => ['required', 'integer'],
            'entry_date' => ['required', 'date'],
            'invoice_number' => ['nullable', 'string', 'max:40'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*.purchase_order_item_id' => ['required', 'integer'],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'materials.*.name' => ['required', 'string', 'max:150'],
            'materials.*.characteristics' => ['nullable', 'string', 'max:1000'],
            'materials.*.warehouse_location_id' => ['nullable', 'integer'],
            'materials.*.duplicate_authorized_by' => ['nullable', 'string', 'max:180'],
        ]);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);

        $pendingItems = $purchaseOrder->items()->where('status', 'pending')->get()->keyBy('id');
        $materials = array_filter($data['materials'], fn ($material) => (float) ($material['quantity'] ?? 0) > 0);
        if ($materials === []) {
            throw ValidationException::withMessages(['materials' => 'Captura la cantidad recibida de al menos un material.']);
        }

        $activeLocations = WarehouseLocation::where('cost_center_id', $costCenter->id)->where('active', true)->pluck('id')->all();
        foreach ($materials as $index => $material) {
            $item = $pendingItems->get((int) $material['purchase_order_item_id']);
            if (! $item) {
                throw ValidationException::withMessages(["materials.$index.quantity" => 'Esta partida ya no está pendiente. Recarga la página.']);
            }
            $pending = round((float) $item->quantity - (float) $item->received_quantity, 2);
            if ((float) $material['quantity'] > $pending) {
                throw ValidationException::withMessages(["materials.$index.quantity" => "Solo quedan {$pending} por recibir de esta partida."]);
            }
            if (! in_array((int) ($material['warehouse_location_id'] ?? 0), $activeLocations, true)) {
                throw ValidationException::withMessages(["materials.$index.warehouse_location_id" => 'Elige una ubicación activa del centro de costos.']);
            }
        }

        $user = $request->user();
        $entry = DB::transaction(function () use ($request, $data, $materials, $costCenter, $purchaseOrder, $pendingItems, $user) {
            CostCenter::whereKey($costCenter->id)->lockForUpdate()->firstOrFail();
            $materials = $this->validateDuplicateMaterials($materials, $costCenter->id);

            $entry = WarehouseEntry::create([
                'cost_center_id' => $costCenter->id,
                'purchase_order_id' => $purchaseOrder->id,
                'registered_by_user_id' => $user?->id,
                'registered_by_username' => $user?->username,
                'entry_type' => 'Compra',
                'entry_date' => $data['entry_date'],
                'invoice_number' => $data['invoice_number'] ?? null,
                'invoice_path' => $request->hasFile('invoice_file')
                    ? $request->file('invoice_file')->store('facturas-compras', 'public')
                    : null,
            ]);
            $entry->update([
                'entry_key' => 'ENT-'.$entry->entry_date->format('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT),
            ]);

            foreach ($materials as $material) {
                $part = $this->resolveMaterialPart($material, $this->normalizeCharacteristics((string) ($material['characteristics'] ?? '')));
                $item = $pendingItems->get((int) $material['purchase_order_item_id']);

                $entry->materials()->create([
                    'part_id' => $part->id,
                    'purchase_order_item_id' => $item->id,
                    'warehouse_location_id' => (int) $material['warehouse_location_id'],
                    'quantity' => (float) $material['quantity'],
                    'duplicate_authorized_by' => $material['duplicate_authorized_by'],
                ]);
                $item->update(['received_quantity' => round((float) $item->received_quantity + (float) $material['quantity'], 2)]);
            }

            $purchaseOrder->syncReceipts();

            return $entry;
        });

        app(SystemAudit::class)->record('created', 'Recepción '.$entry->entry_key.' del pedido '.$purchaseOrder->folio.'.', [
            'subject_type' => 'warehouse_entries',
            'subject_id' => $entry->id,
        ]);

        $purchaseOrder->refresh();

        return redirect()->route('warehouse.receipts.index')
            ->with('status', 'Entrada '.$entry->entry_key.' registrada. Pedido '.$purchaseOrder->folio
                .($purchaseOrder->status === PurchaseOrder::STATUS_RECEIVED ? ' recibido completo.' : ' con partidas pendientes.'))
            ->with('printEntryId', $entry->id);
    }

    /** Centro de costos de la recepción: el elegido, o el de la requisición si el usuario lo tiene. */
    private function receiptCostCenter(Request $request, PurchaseOrder $purchaseOrder): array
    {
        if (! $request->has('cost_center_id') && $purchaseOrder->requisition?->cost_center_id) {
            $request->query->set('cost_center_id', $purchaseOrder->requisition->cost_center_id);
            try {
                return $this->warehouseContext($request);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException) {
                $request->query->remove('cost_center_id');
            }
        }

        return $this->warehouseContext($request);
    }
}
