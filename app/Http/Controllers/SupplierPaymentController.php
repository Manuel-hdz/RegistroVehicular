<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        $payments = SupplierPayment::with(['supplier', 'allocations.purchaseOrder'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('folio', 'like', '%'.$search.'%')
                ->orWhere('reference', 'like', '%'.$search.'%')
                ->orWhere('invoice_number', 'like', '%'.$search.'%')
                ->orWhereHas('supplier', fn ($supplier) => $supplier
                    ->where('business_name', 'like', '%'.$search.'%')
                    ->orWhere('rfc', 'like', '%'.$search.'%'))))
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($request->query());

        return view('supplier-payments.index', [
            'payments' => $payments,
            'search' => $search,
            'canPay' => $request->user()->canPerform('compras', 'pagos'),
        ]);
    }

    /** Pedidos por pagar agrupados por proveedor. Por omisión sin los pedidos importados de SISAD. */
    public function payables(Request $request): View
    {
        $includeLegacy = $request->boolean('sisad');
        $search = trim($request->string('search')->toString());

        $orders = $this->payableOrders()
            ->with('supplier')
            ->when(! $includeLegacy, fn ($query) => $query->whereNull('legacy_source'))
            ->when($search !== '', fn ($query) => $query->whereHas('supplier', fn ($supplier) => $supplier
                ->where('business_name', 'like', '%'.$search.'%')
                ->orWhere('rfc', 'like', '%'.$search.'%')))
            ->orderBy('ordered_on')
            ->get();

        $groups = $orders->groupBy('supplier_id')->map(fn ($supplierOrders) => [
            'supplier' => $supplierOrders->first()->supplier,
            'orders' => $supplierOrders,
            'totals' => $supplierOrders->groupBy('currency')->map(fn ($byCurrency) => round($byCurrency->sum(fn ($order) => $order->balance), 2)),
        ])->sortBy(fn ($group) => $group['supplier']?->business_name)->values();

        return view('supplier-payments.payables', [
            'groups' => $groups,
            'grandTotals' => $orders->groupBy('currency')->map(fn ($byCurrency) => round($byCurrency->sum(fn ($order) => $order->balance), 2)),
            'includeLegacy' => $includeLegacy,
            'search' => $search,
            'canPay' => $request->user()->canPerform('compras', 'pagos'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $supplier = Supplier::find($request->integer('proveedor'));
        if (! $supplier) {
            return redirect()->route('supplier-payments.payables')->with('status', 'Elige el proveedor al que vas a pagar.');
        }

        $orders = $this->payableOrders()->where('supplier_id', $supplier->id)->orderBy('ordered_on')->get();
        if ($orders->isEmpty()) {
            return redirect()->route('supplier-payments.payables')->with('status', $supplier->business_name.' no tiene pedidos por pagar.');
        }

        return view('supplier-payments.create', [
            'supplier' => $supplier,
            'orders' => $orders,
            'preselected' => collect($request->input('pedidos', []))->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'paid_on' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(array_keys(SupplierPayment::METHODS))],
            'reference' => ['nullable', 'string', 'max:80'],
            'invoice_number' => ['nullable', 'string', 'max:120'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'allocations' => ['required', 'array'],
            'allocations.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $allocations = collect($data['allocations'])
            ->map(fn ($amount) => round((float) $amount, 2))
            ->filter(fn ($amount) => $amount > 0);
        if ($allocations->isEmpty()) {
            throw ValidationException::withMessages(['allocations' => 'Captura el importe a pagar de al menos un pedido.']);
        }

        $orders = $this->payableOrders()
            ->where('supplier_id', $data['supplier_id'])
            ->whereIn('id', $allocations->keys())
            ->get()
            ->keyBy('id');
        foreach ($allocations as $orderId => $amount) {
            $order = $orders->get((int) $orderId);
            if (! $order) {
                throw ValidationException::withMessages(["allocations.$orderId" => 'Ese pedido ya no está pendiente de pago. Recarga la página.']);
            }
            if ($amount > $order->balance + 0.009) {
                throw ValidationException::withMessages(["allocations.$orderId" => 'El pedido '.$order->folio.' solo debe $'.number_format($order->balance, 2).'.']);
            }
        }
        if ($orders->pluck('currency')->unique()->count() > 1) {
            throw ValidationException::withMessages(['allocations' => 'Un pago no puede mezclar pedidos en pesos y en dólares.']);
        }

        $payment = DB::transaction(function () use ($data, $allocations, $orders, $request) {
            $payment = SupplierPayment::create([
                'folio' => SupplierPayment::nextFolio(Carbon::parse($data['paid_on'])),
                'supplier_id' => $data['supplier_id'],
                'paid_on' => $data['paid_on'],
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'invoice_number' => $data['invoice_number'] ?? null,
                'currency' => $orders->first()->currency,
                'amount' => round($allocations->sum(), 2),
                'comments' => $data['comments'] ?? null,
                'status' => SupplierPayment::STATUS_APPLIED,
                'created_by_user_id' => $request->user()->id,
            ]);

            foreach ($allocations as $orderId => $amount) {
                $payment->allocations()->create(['purchase_order_id' => (int) $orderId, 'amount' => $amount]);
                $orders->get((int) $orderId)->refreshPayment();
            }

            return $payment;
        });

        $this->audit('created', 'Pago '.$payment->folio.' registrado por $'.number_format((float) $payment->amount, 2).'.', $payment);

        return redirect()->route('supplier-payments.show', $payment)->with('status', 'Pago '.$payment->folio.' registrado.');
    }

    public function show(SupplierPayment $supplierPayment): View
    {
        $supplierPayment->load(['supplier', 'allocations.purchaseOrder', 'createdBy']);

        return view('supplier-payments.show', ['payment' => $supplierPayment]);
    }

    public function cancel(Request $request, SupplierPayment $supplierPayment): RedirectResponse
    {
        abort_unless($supplierPayment->status === SupplierPayment::STATUS_APPLIED && $request->user()->hasFullModuleAccess('compras'), 403);
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:255']], [
            'cancellation_reason.required' => 'Indica el motivo de la cancelación.',
        ]);

        DB::transaction(function () use ($supplierPayment, $data) {
            $supplierPayment->update(['status' => SupplierPayment::STATUS_CANCELLED, 'cancellation_reason' => $data['cancellation_reason']]);
            foreach ($supplierPayment->allocations()->with('purchaseOrder')->get() as $allocation) {
                $allocation->purchaseOrder->refreshPayment();
            }
        });
        $this->audit('updated', 'Pago '.$supplierPayment->folio.' cancelado.', $supplierPayment);

        return back()->with('status', 'Pago '.$supplierPayment->folio.' cancelado; los pedidos vuelven a quedar por pagar.');
    }

    private function payableOrders()
    {
        return PurchaseOrder::query()
            ->whereIn('status', [PurchaseOrder::STATUS_AUTHORIZED, PurchaseOrder::STATUS_RECEIVED])
            ->where('payment_status', '!=', 'paid')
            ->whereColumn('paid_amount', '<', 'total');
    }

    private function audit(string $action, string $description, SupplierPayment $payment): void
    {
        app(SystemAudit::class)->record($action, $description, [
            'subject_type' => 'supplier_payments',
            'subject_id' => $payment->id,
        ]);
    }
}
