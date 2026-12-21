<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Quotation;
use App\Models\Requisition;
use App\Models\Supplier;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $selectedStatus = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());

        $orders = PurchaseOrder::with(['supplier', 'requisition'])
            ->when(array_key_exists($selectedStatus, PurchaseOrder::STATUSES), fn ($query) => $query->where('status', $selectedStatus))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('folio', 'like', '%'.$search.'%')
                ->orWhereHas('supplier', fn ($supplier) => $supplier
                    ->where('business_name', 'like', '%'.$search.'%')
                    ->orWhere('rfc', 'like', '%'.$search.'%'))
                ->orWhereHas('requisition', fn ($requisition) => $requisition->where('folio', 'like', '%'.$search.'%'))))
            ->orderByDesc('ordered_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($request->query());

        return view('purchase-orders.index', [
            'orders' => $orders,
            'statuses' => PurchaseOrder::STATUSES,
            'selectedStatus' => $selectedStatus,
            'search' => $search,
            'awaitingCount' => PurchaseOrder::where('status', PurchaseOrder::STATUS_AWAITING_AUTHORIZATION)->count(),
            'canCreate' => $request->user()->canPerform('compras', 'pedidos'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $requisition = Requisition::with(['items', 'costCenter'])->find($request->integer('requisicion'));
        if (! $requisition) {
            return redirect()->route('requisitions.pending')
                ->with('status', 'Elige la requisición para la que vas a generar el pedido.');
        }

        if ($message = $this->requisitionBlocker($requisition)) {
            return redirect()->route('requisitions.pending')->with('status', $message);
        }

        // Desde el cuadro comparativo: proveedor, condiciones y precios de la cotización; "materiales" limita a los elegidos.
        $quotation = Quotation::with('items')->where('requisition_id', $requisition->id)->find($request->integer('cotizacion'));

        return view('purchase-orders.create', [
            'requisition' => $requisition,
            'quotation' => $quotation,
            'quotedPrices' => $quotation?->items->pluck('unit_price', 'requisition_item_id')
                ->when($request->filled('materiales'), fn ($prices) => $prices->only(explode(',', (string) $request->query('materiales')))) ?? collect(),
            'items' => $this->orderableItems($requisition),
            'suppliers' => Supplier::where('active', true)->orderBy('business_name')->get(['id', 'rfc', 'business_name']),
            'needsAuthorization' => ! PurchaseOrder::userCanAuthorize($request->user()),
            'defaultTaxRate' => (float) config('compras.tax_rate', 0.16) * 100,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['requisition_id' => ['required', 'exists:requisitions,id'],
            'quotation_id' => ['nullable', Rule::exists('quotations', 'id')->where('requisition_id', $request->input('requisition_id'))->where('supplier_id', $request->input('supplier_id'))], 'ordered_on' => ['required', 'date']] + self::orderRules(), self::orderMessages());

        $requisition = Requisition::with('items')->findOrFail($data['requisition_id']);
        if ($message = $this->requisitionBlocker($requisition)) {
            throw ValidationException::withMessages(['requisition_id' => $message]);
        }

        $allowedItems = $this->orderableItems($requisition)->keyBy('id');
        $lines = collect($data['items'])
            ->filter(fn ($item) => filter_var($item['include'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->values();
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Selecciona al menos un material para el pedido.']);
        }
        foreach ($lines as $line) {
            if (! empty($line['requisition_item_id']) && ! $allowedItems->has((int) $line['requisition_item_id'])) {
                throw ValidationException::withMessages(['items' => 'Uno de los materiales ya no está disponible para pedir. Recarga la página.']);
            }
        }

        $user = $request->user();
        $authorizes = PurchaseOrder::userCanAuthorize($user);
        $taxRate = round((float) $data['tax_percent'] / 100, 4);
        $discount = (float) ($data['discount_percent'] ?? 0);

        $order = DB::transaction(function () use ($data, $requisition, $lines, $allowedItems, $user, $authorizes, $taxRate, $discount) {
            $orderedOn = Carbon::parse($data['ordered_on']);
            $order = PurchaseOrder::create([
                'folio' => PurchaseOrder::nextFolio($orderedOn),
                'supplier_id' => $data['supplier_id'],
                'requisition_id' => $requisition->id,
                'quotation_id' => $data['quotation_id'] ?? null,
                'department' => $requisition->department,
                'requesting_area' => $requisition->department ? ucwords($requisition->department) : null,
                'ordered_on' => $orderedOn->toDateString(),
                'status' => $authorizes ? PurchaseOrder::STATUS_AUTHORIZED : PurchaseOrder::STATUS_AWAITING_AUTHORIZATION,
                'currency' => $data['currency'],
                'tax_rate' => $taxRate,
                'discount_percent' => $discount,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'delivery_time' => $data['delivery_time'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'order_channel' => $data['order_channel'] ?? null,
                'expected_delivery_on' => $data['expected_delivery_on'] ?? null,
                'comments' => $data['comments'] ?? null,
                'created_by_user_id' => $user->id,
                'prepared_by_name' => $user->name,
                'authorized_by_user_id' => $authorizes ? $user->id : null,
                'authorized_by_name' => $authorizes ? $user->name : null,
                'authorized_at' => $authorizes ? now() : null,
            ]);

            $order->items()->createMany($lines->map(function ($line, $index) use ($allowedItems) {
                $requisitionItem = $allowedItems->get((int) ($line['requisition_item_id'] ?? 0));
                $quantity = round((float) $line['quantity'], 2);
                $price = round((float) $line['unit_price'], 4);

                return [
                    'requisition_item_id' => $requisitionItem?->id,
                    'line_number' => $index + 1,
                    'description' => $line['description'],
                    'unit' => $line['unit'] ?? $requisitionItem?->unit,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'amount' => round($quantity * $price, 2),
                    'equipment' => $line['equipment'] ?? $requisitionItem?->legacy_equipment,
                    'cost_account' => $requisitionItem?->legacy_cost_account,
                    'legacy_requisition_line' => $requisitionItem?->line_number,
                ];
            })->all());

            $order->update(PurchaseOrder::computeTotals($lines->all(), $discount, $taxRate));
            if ($authorizes) {
                $order->syncRequisition();
            }

            return $order;
        });

        $this->audit('created', 'Pedido '.$order->folio.' generado para la requisición '.$requisition->folio.'.', $order);

        return redirect()->route('purchase-orders.show', $order)
            ->with('status', 'Pedido '.$order->folio.($authorizes ? ' autorizado.' : ' guardado. Queda por autorizar por el administrador de Compras.'));
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'requisition', 'items', 'createdBy', 'authorizedBy', 'warehouseEntries.materials', 'paymentAllocations.payment']);

        return view('purchase-orders.show', ['order' => $purchaseOrder]);
    }

    public function print(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'requisition', 'items']);

        return view('purchase-orders.print', ['order' => $purchaseOrder, 'company' => config('compras.company')]);
    }

    public function authorizeOrder(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_unless($purchaseOrder->canBeAuthorizedBy($request->user()), 403);

        DB::transaction(function () use ($purchaseOrder, $request) {
            $purchaseOrder->update([
                'status' => PurchaseOrder::STATUS_AUTHORIZED,
                'authorized_by_user_id' => $request->user()->id,
                'authorized_by_name' => $request->user()->name,
                'authorized_at' => now(),
            ]);
            $purchaseOrder->syncRequisition();
        });
        $this->audit('updated', 'Pedido '.$purchaseOrder->folio.' autorizado.', $purchaseOrder);

        return back()->with('status', 'Pedido '.$purchaseOrder->folio.' autorizado.');
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_unless($purchaseOrder->canBeCancelledBy($request->user()), 403);
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:255']], [
            'cancellation_reason.required' => 'Indica el motivo de la cancelación.',
        ]);

        DB::transaction(function () use ($purchaseOrder, $data) {
            $purchaseOrder->update([
                'status' => PurchaseOrder::STATUS_CANCELLED,
                'cancellation_reason' => $data['cancellation_reason'],
            ]);
            $purchaseOrder->items()->update(['status' => 'cancelled']);
            $purchaseOrder->syncRequisition();
        });
        $this->audit('updated', 'Pedido '.$purchaseOrder->folio.' cancelado.', $purchaseOrder);

        return back()->with('status', 'Pedido '.$purchaseOrder->folio.' cancelado.');
    }

    public function edit(Request $request, PurchaseOrder $purchaseOrder): View
    {
        abort_unless($purchaseOrder->canBeEditedBy($request->user()), 403, 'Este pedido ya no se puede modificar: tiene entradas o pagos, o está cerrado.');
        $purchaseOrder->load(['items', 'requisition', 'supplier']);
        $suppliers = Supplier::where('active', true)->orWhere('id', $purchaseOrder->supplier_id)->orderBy('business_name')->get(['id', 'rfc', 'business_name']);

        return view('purchase-orders.create', [
            'order' => $purchaseOrder,
            'requisition' => $purchaseOrder->requisition,
            'items' => $purchaseOrder->items,
            'suppliers' => $suppliers,
            'needsAuthorization' => ! PurchaseOrder::userCanAuthorize($request->user()),
            'defaultTaxRate' => round((float) $purchaseOrder->tax_rate * 100, 2),
        ]);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_unless($purchaseOrder->canBeEditedBy($request->user()), 403, 'Este pedido ya no se puede modificar: tiene entradas o pagos, o está cerrado.');
        $rules = self::orderRules();
        // Se conserva el proveedor actual aunque después se haya desactivado.
        $rules['supplier_id'] = ['required', Rule::exists('suppliers', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $purchaseOrder->supplier_id))];
        $data = $request->validate($rules + ['items.*.id' => ['required', 'integer']], self::orderMessages());

        $current = $purchaseOrder->items()->get()->keyBy('id');
        $lines = collect($data['items'])->filter(fn ($item) => filter_var($item['include'] ?? false, FILTER_VALIDATE_BOOLEAN))->values();
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'El pedido debe quedar con al menos un material. Si ya no se necesita, cancélalo.']);
        }
        if ($lines->contains(fn ($line) => ! $current->has((int) $line['id']))) {
            throw ValidationException::withMessages(['items' => 'Uno de los materiales ya no pertenece al pedido. Recarga la página.']);
        }

        $user = $request->user();
        $authorizes = PurchaseOrder::userCanAuthorize($user);
        $taxRate = round((float) $data['tax_percent'] / 100, 4);
        $discount = (float) ($data['discount_percent'] ?? 0);
        $before = (float) $purchaseOrder->total;
        $reauthorize = ! $authorizes && $purchaseOrder->status === PurchaseOrder::STATUS_AUTHORIZED;

        DB::transaction(function () use ($purchaseOrder, $data, $lines, $current, $taxRate, $discount, $reauthorize) {
            $keep = $lines->map(fn ($line) => (int) $line['id']);
            $purchaseOrder->items()->whereNotIn('id', $keep)->delete();
            foreach ($lines as $index => $line) {
                $quantity = round((float) $line['quantity'], 2);
                $price = round((float) $line['unit_price'], 4);
                $current[(int) $line['id']]->update([
                    'line_number' => $index + 1,
                    'description' => $line['description'],
                    'unit' => $line['unit'] ?? null,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'amount' => round($quantity * $price, 2),
                    'equipment' => $line['equipment'] ?? null,
                ]);
            }

            $purchaseOrder->update([
                'supplier_id' => $data['supplier_id'],
                'currency' => $data['currency'],
                'tax_rate' => $taxRate,
                'discount_percent' => $discount,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'delivery_time' => $data['delivery_time'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'order_channel' => $data['order_channel'] ?? null,
                'expected_delivery_on' => $data['expected_delivery_on'] ?? null,
                'comments' => $data['comments'] ?? null,
            ] + PurchaseOrder::computeTotals($lines->all(), $discount, $taxRate) + ($reauthorize ? [
                'status' => PurchaseOrder::STATUS_AWAITING_AUTHORIZATION,
                'authorized_by_user_id' => null,
                'authorized_by_name' => null,
                'authorized_at' => null,
            ] : []));
            // Los materiales que se quitaron (o el pedido que vuelve a autorización) se liberan en la requisición.
            $purchaseOrder->syncRequisition();
        });

        $this->audit('updated', 'Pedido '.$purchaseOrder->folio.' modificado: total de $'.number_format($before, 2).' a $'.number_format((float) $purchaseOrder->total, 2)
            .($reauthorize ? '; vuelve a autorización.' : '.'), $purchaseOrder);

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('status', 'Pedido '.$purchaseOrder->folio.' modificado.'.($reauthorize ? ' Queda otra vez por autorizar por el administrador de Compras.' : ''));
    }

    /** Reglas comunes de alta y modificación de pedido. */
    private static function orderRules(): array
    {
        return [
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('active', true)],
            'currency' => ['required', Rule::in(array_keys(PurchaseOrder::CURRENCIES))],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'delivery_terms' => ['nullable', 'string', 'max:120'],
            'payment_terms' => ['nullable', 'string', 'max:150'],
            'delivery_time' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'order_channel' => ['nullable', Rule::in(array_keys(PurchaseOrder::ORDER_CHANNELS))],
            'expected_delivery_on' => ['nullable', 'date'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.include' => ['nullable', 'boolean'],
            'items.*.requisition_item_id' => ['nullable', 'integer'],
            'items.*.description' => ['required_if_accepted:items.*.include', 'nullable', 'string', 'max:400'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required_if_accepted:items.*.include', 'nullable', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required_if_accepted:items.*.include', 'nullable', 'numeric', 'min:0'],
            'items.*.equipment' => ['nullable', 'string', 'max:30'],
        ];
    }

    private static function orderMessages(): array
    {
        return [
            'supplier_id.required' => 'Elige el proveedor.',
            'quotation_id.exists' => 'La cotización es de otro proveedor. Genera el pedido desde el comparativo o desde la requisición.',
            'supplier_id.exists' => 'El proveedor no existe o está inactivo.',
        ];
    }

    private function requisitionBlocker(Requisition $requisition): ?string
    {
        if ($requisition->isAwaitingAuthorization()) {
            return 'La requisición '.$requisition->folio.' aún no está autorizada.';
        }
        if ($requisition->isFinalStatus()) {
            return 'La requisición '.$requisition->folio.' ya está cerrada.';
        }

        return null;
    }

    /** Materiales de la requisición que siguen abiertos y no están en otro pedido vigente. */
    private function orderableItems(Requisition $requisition)
    {
        $inActiveOrders = PurchaseOrderItem::query()
            ->whereIn('requisition_item_id', $requisition->items->pluck('id'))
            ->whereHas('purchaseOrder', fn ($query) => $query->where('status', '!=', PurchaseOrder::STATUS_CANCELLED))
            ->pluck('requisition_item_id')
            ->all();

        return $requisition->items
            ->reject(fn ($item) => in_array($item->status, ['cancelled', 'delivered'], true) || in_array($item->id, $inActiveOrders, true))
            ->values();
    }

    private function audit(string $action, string $description, PurchaseOrder $order): void
    {
        app(SystemAudit::class)->record($action, $description, [
            'subject_type' => 'purchase_orders',
            'subject_id' => $order->id,
        ]);
    }
}
