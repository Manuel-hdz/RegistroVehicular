<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Requisition;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Cuadro comparativo: cotizaciones de varios proveedores para una requisición. */
class QuotationController extends Controller
{
    public function index(Request $request, Requisition $requisition): View
    {
        $items = $requisition->items()->where('status', '!=', 'cancelled')->orderBy('line_number')->orderBy('id')->get();
        $quotations = Quotation::with(['items', 'supplier.latestEvaluation'])->where('requisition_id', $requisition->id)->orderBy('id')->get();
        $valid = $quotations->reject->isExpired();

        return view('quotations.index', [
            'requisition' => $requisition,
            'items' => $items,
            'quotations' => $quotations,
            // Mejor precio por material y mejor total entre las que cotizaron todo; las vencidas no compiten.
            'best' => $items->mapWithKeys(fn ($item) => [$item->id => $valid->map(fn ($q) => $q->priceInPesos($item->id))->whereNotNull()->min()]),
            'totals' => $totals = $quotations->mapWithKeys(fn ($q) => [$q->id => $items->sum(fn ($item) => (float) $item->quantity * ($q->priceInPesos($item->id) ?? 0))]),
            'bestTotal' => $valid->filter(fn ($q) => $items->every(fn ($item) => $q->priceInPesos($item->id) !== null))->map(fn ($q) => $totals[$q->id])->min(),
            'lastPrices' => $this->lastPrices($items),
            'orders' => PurchaseOrder::where('requisition_id', $requisition->id)->whereNotNull('quotation_id')->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)->get(['id', 'folio', 'quotation_id'])->groupBy('quotation_id'),
            'editing' => $quotations->firstWhere('id', $request->integer('editar')),
            'suppliers' => Supplier::where('active', true)->orderBy('business_name')->get(['id', 'rfc', 'business_name']),
            'canEdit' => $request->user()->canPerform('compras', 'pedidos') && $this->isOpen($requisition),
        ]);
    }

    /** Guarda la cotización del proveedor; si ya tenía una para esta requisición, la reemplaza. */
    public function store(Request $request, Requisition $requisition): RedirectResponse
    {
        abort_unless($this->isOpen($requisition), 409, 'La requisición no está abierta para cotizar.');
        $data = $request->validate([
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('active', true)],
            'quoted_on' => ['required', 'date', 'before_or_equal:today'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:quoted_on'],
            'currency' => ['required', Rule::in(array_keys(PurchaseOrder::CURRENCIES))],
            'exchange_rate' => ['nullable', 'required_unless:currency,MXN', 'numeric', 'gt:0', 'max:1000'],
            'delivery_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'payment_terms' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'prices' => ['required', 'array'],
            'prices.*' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
        ], ['exchange_rate.required_unless' => 'Escribe el tipo de cambio para comparar en pesos.', 'file.*' => 'El archivo debe ser PDF o foto de hasta 10 MB.']);

        $prices = collect($data['prices'])->filter(fn ($price) => filled($price))
            ->only($requisition->items()->where('status', '!=', 'cancelled')->pluck('id'));
        if ($prices->isEmpty()) {
            throw ValidationException::withMessages(['prices' => 'Escribe el precio de al menos un material.']);
        }
        if ($data['currency'] === 'MXN') {
            $data['exchange_rate'] = 1;
        }
        unset($data['prices'], $data['file']);

        $replaced = DB::transaction(function () use ($request, $requisition, $data, $prices) {
            $quotation = Quotation::firstOrNew(['requisition_id' => $requisition->id, 'supplier_id' => $data['supplier_id']]);
            $replaced = null;
            if ($request->hasFile('file')) {
                $replaced = $quotation->file_path;
                $data['file_path'] = $request->file('file')->store('quotations', 'local');
            }
            $quotation->fill($data + ['user_id' => $request->user()->id])->save();
            $quotation->items()->delete();
            $quotation->items()->createMany($prices->map(fn ($price, $id) => ['requisition_item_id' => $id, 'unit_price' => $price])->values()->all());
            if ($requisition->status === Requisition::STATUS_PENDING) {
                $requisition->update(['status' => Requisition::STATUS_REVIEWING]);
            }

            return $replaced;
        });
        if ($replaced) {
            Storage::disk('local')->delete($replaced);
        }

        return redirect()->route('quotations.index', $requisition)->with('status', 'Cotización guardada.');
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        abort_if(PurchaseOrder::where('quotation_id', $quotation->id)->exists(), 409, 'Esta cotización ya se usó en un pedido.');
        $quotation->delete();
        Storage::disk('local')->delete(array_filter([$quotation->file_path]));

        return redirect()->route('quotations.index', $quotation->requisition_id)->with('status', 'Cotización eliminada.');
    }

    public function file(Quotation $quotation): StreamedResponse
    {
        abort_unless($quotation->file_path && Storage::disk('local')->exists($quotation->file_path), 404);

        return Storage::disk('local')->response($quotation->file_path);
    }

    private function isOpen(Requisition $requisition): bool
    {
        return ! $requisition->isAwaitingAuthorization() && ! $requisition->isFinalStatus();
    }

    /** Último precio pagado por el mismo material del catálogo: [requisition_item_id => fila]. */
    private function lastPrices($items): array
    {
        // Las requisiciones nuevas guardan el nombre del catálogo, no su id.
        $byName = Part::whereIn('name', $items->whereNull('part_id')->pluck('material_name'))->pluck('id', 'name');
        $partOf = fn ($item) => $item->part_id ?? $byName[$item->material_name] ?? null;
        $parts = $items->map($partOf)->filter()->unique();
        $last = DB::table('warehouse_entry_materials as m')->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->whereIn('m.part_id', $parts)->where('m.unit_cost', '>', 0)->orderByDesc('m.id')
            ->get(['m.part_id', 'm.unit_cost', 'm.currency', 'e.entry_date'])->unique('part_id')->keyBy('part_id');

        return $items->mapWithKeys(fn ($item) => [$item->id => $last[$partOf($item)] ?? null])->filter()->all();
    }
}
