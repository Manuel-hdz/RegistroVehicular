<?php

namespace App\Http\Controllers;

use App\Models\ConcretePour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Colados de concreto vendidos a clientes, con remisión y cobranza. */
class ConcretePourController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->date('desde') ?? now()->startOfMonth();
        $to = $request->date('hasta') ?? now();
        $filtered = ConcretePour::whereDate('poured_on', '>=', $from)->whereDate('poured_on', '<=', $to)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('client', 'like', '%'.$request->q.'%')->orWhere('delivery_notes', 'like', '%'.$request->q.'%')))
            ->when($request->input('pago') === 'pendiente', fn ($q) => $q->where('paid', false))
            ->when($request->input('pago') === 'pagado', fn ($q) => $q->where('paid', true));

        return view('production.pours', [
            'pours' => (clone $filtered)->orderByDesc('poured_on')->orderByDesc('id')->paginate(30)->withQueryString(),
            'summary' => (clone $filtered)->selectRaw('COUNT(*) AS pours, SUM(volume) AS volume, SUM(amount) AS amount, SUM(CASE WHEN paid = 0 THEN amount ELSE 0 END) AS pending')->first(),
            'clients' => ConcretePour::distinct()->orderBy('client')->limit(500)->pluck('client'),
            'mixes' => ConcretePour::whereNotNull('mix')->distinct()->orderBy('mix')->pluck('mix'),
            'from' => $from, 'to' => $to,
            'canEdit' => $request->user()->canPerform('produccion', 'colados'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'poured_on' => ['required', 'date', 'before_or_equal:today'],
            'client' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:150'],
            'mix' => ['nullable', 'string', 'max:60'],
            'pour_type' => ['required', Rule::in(ConcretePour::TYPES)],
            'volume' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'delivery_notes' => ['nullable', 'string', 'max:60'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'with_invoice' => ['boolean'],
            'paid' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);
        $data['client'] = mb_strtoupper(trim($data['client']));
        ConcretePour::create($data + ['with_invoice' => false, 'paid' => false, 'user_id' => $request->user()->id]);

        return back()->with('status', 'Colado de '.number_format($data['volume'], 1).' m³ para '.$data['client'].' registrado.');
    }

    public function togglePaid(ConcretePour $pour): RedirectResponse
    {
        $pour->update(['paid' => ! $pour->paid]);

        return back()->with('status', $pour->paid ? 'Colado marcado como pagado.' : 'Colado marcado como pendiente de pago.');
    }

    public function destroy(ConcretePour $pour): RedirectResponse
    {
        abort_if($pour->legacy_id !== null, 403, 'Los registros traídos de SISAD no se borran.');
        $pour->delete();

        return back()->with('status', 'Colado eliminado.');
    }
}
