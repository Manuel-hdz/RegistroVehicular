<?php

namespace App\Http\Controllers;

use App\Models\ProductionBudget;
use App\Models\ProductionLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Bitácora diaria de producción (m³ por destino) con avance contra el presupuesto del periodo. */
class ProductionController extends Controller
{
    public function index(Request $request): View
    {
        // Sin fechas: el periodo de presupuesto vigente (o el mes en curso si no hay).
        $current = ProductionBudget::whereDate('starts_on', '<=', now())->whereDate('ends_on', '>=', now())->orderBy('starts_on')->first();
        $from = $request->date('desde') ?? $current?->starts_on ?? now()->startOfMonth();
        $to = $request->date('hasta') ?? $current?->ends_on ?? now()->endOfMonth();

        $logs = ProductionLog::whereDate('produced_on', '>=', $from)->whereDate('produced_on', '<=', $to)->orderByDesc('produced_on')->orderBy('id')->get();
        $destinations = collect(ProductionLog::DESTINATIONS)->merge($logs->pluck('destination'))->unique()->values();
        $budgets = ProductionBudget::whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->orderBy('destination')->get()
            ->map(function (ProductionBudget $b) {
                $done = (float) ProductionLog::where('destination', $b->destination)
                    ->whereDate('produced_on', '>=', $b->starts_on)->whereDate('produced_on', '<=', $b->ends_on)->sum('volume');
                $elapsed = min(1, max(0, ($b->starts_on->diffInDays(now()->startOfDay()) + 1) / ($b->starts_on->diffInDays($b->ends_on) + 1)));

                return ['budget' => $b, 'done' => $done, 'percent' => $b->volume > 0 ? $done / $b->volume * 100 : 0, 'expected' => $elapsed * 100];
            });

        return view('production.index', [
            'days' => $logs->groupBy(fn ($l) => $l->produced_on->toDateString()),
            'totals' => $logs->groupBy('destination')->map->sum('volume'),
            'destinations' => $destinations, 'budgets' => $budgets, 'from' => $from, 'to' => $to,
            'canEdit' => $request->user()->canPerform('produccion', 'bitacora'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produced_on' => ['required', 'date', 'before_or_equal:today'],
            'volumes' => ['required', 'array'],
            'volumes.*' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'destination_other' => ['nullable', 'string', 'max:60'],
            'volume_other' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);
        $volumes = collect($data['volumes'])->filter(fn ($v, $d) => in_array($d, ProductionLog::DESTINATIONS, true));
        if (filled($data['destination_other'] ?? null)) {
            $volumes[mb_strtoupper(trim($data['destination_other']))] = $data['volume_other'] ?? 0;
        }
        $volumes = $volumes->filter(fn ($v) => (float) $v > 0);
        if ($volumes->isEmpty()) {
            return back()->withInput()->withErrors(['volumes' => 'Captura el volumen de al menos un destino.']);
        }
        foreach ($volumes as $destination => $volume) {
            ProductionLog::create(['produced_on' => $data['produced_on'], 'destination' => $destination, 'volume' => $volume, 'notes' => $data['notes'] ?? null,
                'user_id' => $request->user()->id]);
        }

        return back()->with('status', number_format($volumes->sum(), 1).' m³ registrados el '.now()->parse($data['produced_on'])->format('d/m/Y').'.');
    }

    public function destroy(ProductionLog $log): RedirectResponse
    {
        abort_if($log->legacy_id !== null, 403, 'Los registros traídos de SISAD no se borran.');
        $log->delete();

        return back()->with('status', 'Registro eliminado.');
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'destination' => ['required', 'string', 'max:60'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'volume' => ['required', 'numeric', 'gt:0', 'max:9999999'],
        ]);
        ProductionBudget::create(['destination' => mb_strtoupper(trim($data['destination']))] + $data);

        return redirect()->route('production.index', ['desde' => $data['starts_on'], 'hasta' => $data['ends_on']])->with('status', 'Presupuesto registrado.');
    }
}
