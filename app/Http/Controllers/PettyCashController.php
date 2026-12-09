<?php

namespace App\Http\Controllers;

use App\Models\PettyCashFund;
use App\Models\PettyCashMovement;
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
        $funds = PettyCashFund::query()
            ->withCount(['movements as open_movements_count' => fn ($query) => $query->where('status', 'open')])
            ->withSum(['movements as outstanding_sum' => fn ($query) => $query->where('status', 'open')], 'amount_given')
            ->withSum(['movements as spent_sum' => fn ($query) => $query->where('status', 'settled')], 'amount_spent')
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('opened_on')
            ->orderByDesc('id')
            ->paginate(20);

        return view('petty-cash.index', [
            'funds' => $funds,
            'canManage' => $request->user()->canPerform('compras', 'caja_chica'),
            'nextCode' => PettyCashFund::nextCode(),
        ]);
    }

    public function storeFund(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'budget' => ['required', 'numeric', 'gt:0'],
            'opened_on' => ['required', 'date'],
        ]);

        $fund = PettyCashFund::create($data + [
            'code' => PettyCashFund::nextCode(),
            'status' => 'open',
            'created_by_user_id' => $request->user()->id,
        ]);
        $this->audit('created', 'Fondo de caja chica '.$fund->code.' abierto.', 'petty_cash_funds', $fund->id);

        return redirect()->route('petty-cash.show', $fund)->with('status', 'Fondo '.$fund->code.' abierto.');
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
