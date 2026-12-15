<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use App\Models\PettyCashEntry;
use App\Models\PettyCashFund;
use App\Models\PettyCashMovement;
use App\Models\PurchaseOrder;
use App\Models\Vehicle;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PettyCashController extends Controller
{
    public function index(Request $request): View
    {
        $canManage = $request->user()->canPerform('compras', 'caja_chica');

        return view('petty-cash.index', [
            'entries' => PettyCashEntry::with(['purchaseOrder:id,folio', 'costCenter:id,name', 'vehicle:id,identifier,plate,unit_name'])
                ->orderByDesc('entry_date')->orderByDesc('id')->paginate(30),
            'balance' => PettyCashEntry::balance(),
            'monthIn' => (float) PettyCashEntry::where('type', 'ingreso')->where('entry_date', '>=', now()->startOfMonth()->toDateString())->sum('amount'),
            'monthOut' => (float) PettyCashEntry::where('type', 'salida')->where('entry_date', '>=', now()->startOfMonth()->toDateString())->sum('amount'),
            'canManage' => $canManage,
            'orders' => $canManage ? PurchaseOrder::with('supplier:id,business_name')->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)
                ->orderByDesc('id')->limit(300)->get(['id', 'folio', 'supplier_id']) : collect(),
            'costCenters' => $canManage ? CostCenter::where('active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'vehicles' => $canManage ? Vehicle::where('active', true)->orderBy('identifier')->get(['id', 'identifier', 'plate', 'unit_name']) : collect(),
            'hasFunds' => PettyCashFund::exists(),
        ]);
    }

    public function storeIncome(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'origin' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $entry = PettyCashEntry::create($data + ['type' => 'ingreso', 'created_by_user_id' => $request->user()->id]);
        $this->audit('created', 'Caja chica: ingreso de $'.number_format((float) $entry->amount, 2).' ('.$entry->origin.').', 'petty_cash_entries', $entry->id);

        return back()->with('status', 'Ingreso registrado.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['required', 'string', 'max:255'],
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],
            'invoice_number' => ['nullable', 'string', 'max:60'],
            'cost_center_id' => ['required', 'integer', 'exists:cost_centers,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'delivered_to' => ['required', 'string', 'max:120'],
        ]);

        // shortcut: dos salidas simultáneas pueden pasar el saldo; con un solo capturista no ocurre.
        $balance = PettyCashEntry::balance();
        if ((float) $data['amount'] > $balance + 0.009) {
            throw ValidationException::withMessages(['amount' => 'En caja solo hay $'.number_format($balance, 2).'.']);
        }

        $entry = PettyCashEntry::create($data + ['type' => 'salida', 'created_by_user_id' => $request->user()->id]);
        $this->audit('created', 'Caja chica: salida de $'.number_format((float) $entry->amount, 2).' a '.$entry->delivered_to.'.', 'petty_cash_entries', $entry->id);

        return back()->with('status', 'Salida registrada.');
    }

    /** Fondos del esquema anterior (incluye el historial de SISAD). */
    public function funds(): View
    {
        $funds = PettyCashFund::query()
            ->withCount(['movements as open_movements_count' => fn ($query) => $query->where('status', 'open')])
            ->withSum(['movements as outstanding_sum' => fn ($query) => $query->where('status', 'open')], 'amount_given')
            ->withSum(['movements as spent_sum' => fn ($query) => $query->where('status', 'settled')], 'amount_spent')
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('opened_on')
            ->orderByDesc('id')
            ->paginate(20);

        return view('petty-cash.funds', ['funds' => $funds]);
    }

    public function show(Request $request, PettyCashFund $pettyCashFund): View
    {
        $pettyCashFund->load('movements');

        return view('petty-cash.show', [
            'fund' => $pettyCashFund,
            'canManage' => $request->user()->canPerform('compras', 'caja_chica'),
            'available' => $pettyCashFund->available(),
            'outstanding' => $pettyCashFund->outstanding(),
            'spent' => $pettyCashFund->spent(),
        ]);
    }

    public function storeMovement(Request $request, PettyCashFund $pettyCashFund): RedirectResponse
    {
        abort_unless($pettyCashFund->isOpen(), 422, 'El fondo está cerrado.');

        $data = $request->validate([
            'given_on' => ['required', 'date'],
            'responsible' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:255'],
            'amount_given' => ['required', 'numeric', 'gt:0'],
        ]);

        $movement = DB::transaction(function () use ($pettyCashFund, $data, $request) {
            PettyCashFund::whereKey($pettyCashFund->id)->lockForUpdate()->first();
            $available = $pettyCashFund->available();
            if ($available !== null && (float) $data['amount_given'] > $available + 0.009) {
                throw ValidationException::withMessages(['amount_given' => 'El fondo solo tiene $'.number_format($available, 2).' disponibles.']);
            }

            return $pettyCashFund->movements()->create($data + [
                'number' => (int) $pettyCashFund->movements()->max('number') + 1,
                'status' => 'open',
                'created_by_user_id' => $request->user()->id,
            ]);
        });
        $this->audit('created', 'Caja chica '.$pettyCashFund->code.': entrega #'.$movement->number.' a '.$movement->responsible.'.', 'petty_cash_movements', $movement->id);

        return back()->with('status', 'Entrega #'.$movement->number.' registrada.');
    }

    public function settle(Request $request, PettyCashMovement $pettyCashMovement): RedirectResponse
    {
        abort_unless($pettyCashMovement->status === 'open', 422, 'La entrega ya está comprobada.');

        $data = $request->validate([
            'amount_spent' => ['required', 'numeric', 'min:0'],
            'invoice_reference' => ['nullable', 'string', 'max:120'],
            'settled_on' => ['required', 'date'],
        ]);

        $pettyCashMovement->update([
            'amount_spent' => round((float) $data['amount_spent'], 2),
            // Positivo: el responsable devuelve; negativo: se le reembolsa lo que puso de más.
            'amount_returned' => round((float) $pettyCashMovement->amount_given - (float) $data['amount_spent'], 2),
            'invoice_reference' => $data['invoice_reference'] ?? null,
            'settled_on' => $data['settled_on'],
            'status' => 'settled',
            'settled_by_user_id' => $request->user()->id,
        ]);
        $this->audit('updated', 'Caja chica: entrega #'.$pettyCashMovement->number.' comprobada.', 'petty_cash_movements', $pettyCashMovement->id);

        return back()->with('status', 'Entrega #'.$pettyCashMovement->number.' comprobada.');
    }

    public function close(Request $request, PettyCashFund $pettyCashFund): RedirectResponse
    {
        abort_unless($pettyCashFund->isOpen(), 422, 'El fondo ya está cerrado.');
        if ($pettyCashFund->movements()->where('status', 'open')->exists()) {
            return back()->withErrors(['fund' => 'No se puede cerrar: hay entregas sin comprobar.']);
        }

        $pettyCashFund->update(['status' => 'closed', 'closed_on' => now()->toDateString()]);
        $this->audit('updated', 'Fondo de caja chica '.$pettyCashFund->code.' cerrado.', 'petty_cash_funds', $pettyCashFund->id);

        return back()->with('status', 'Fondo '.$pettyCashFund->code.' cerrado.');
    }

    private function audit(string $action, string $description, string $type, int $id): void
    {
        app(SystemAudit::class)->record($action, $description, ['subject_type' => $type, 'subject_id' => $id]);
    }
}
