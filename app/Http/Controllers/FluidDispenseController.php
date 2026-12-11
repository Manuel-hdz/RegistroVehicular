<?php

namespace App\Http\Controllers;

use App\Models\FluidDispense;
use App\Models\Repair;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Despachos de combustible y lubricantes por equipo, con captura rápida en la misma pantalla. */
class FluidDispenseController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->date('desde') ?? now()->startOfMonth();
        $to = $request->date('hasta') ?? now();
        $filtered = FluidDispense::query()
            ->where('dispensed_on', '>=', $from->toDateString())->where('dispensed_on', '<', $to->copy()->addDay()->toDateString())
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('producto'), fn ($q) => $q->where('product', $request->string('producto')->toString()));

        return view('fluids.index', [
            'dispenses' => (clone $filtered)->with(['vehicle:id,identifier', 'user:id,name'])->orderByDesc('dispensed_on')->orderByDesc('id')
                ->paginate(30)->withQueryString(),
            'totals' => (clone $filtered)->select('product', DB::raw('SUM(quantity) AS liters'), DB::raw('SUM(quantity * unit_cost) AS amount'), DB::raw('COUNT(*) AS loads'))
                ->groupBy('product')->orderByDesc('liters')->get(),
            'from' => $from, 'to' => $to,
            'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->get(['id', 'identifier', 'unit_name']),
            'products' => collect(FluidDispense::PRODUCTS)->merge(FluidDispense::distinct()->pluck('product'))->unique()->sort()->values(),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'combustible'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'product' => ['required', 'string', 'max:60'],
            'dispensed_on' => ['required', 'date', 'before_or_equal:today'],
            'shift' => ['nullable', Rule::in(array_keys(Repair::SHIFTS))],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'voucher' => ['nullable', 'string', 'max:30'],
            'responsible' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);
        $data['product'] = mb_strtoupper(trim($data['product']));
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        // Sin lectura en cada carga no se puede medir el rendimiento de combustible.
        if (in_array($data['product'], FuelEfficiencyController::FUELS, true) && $vehicle->meter_type && ($data['meter_reading'] ?? null) === null) {
            return back()->withInput()->withErrors(['meter_reading' => 'Captura el '.($vehicle->meter_type === 'km' ? 'odómetro' : 'horómetro').' de '.$vehicle->identifier
                .': es obligatorio al cargar '.mb_strtolower($data['product']).'.']);
        }
        FluidDispense::create($data + ['equipment_code' => $vehicle->identifier, 'user_id' => $request->user()->id]);

        return back()->withInput($request->only('dispensed_on', 'shift', 'product', 'responsible', 'unit_cost'))
            ->with('status', number_format($data['quantity'], 2).' L de '.$data['product'].' registrados a '.$vehicle->identifier.'.');
    }

    public function destroy(FluidDispense $dispense): RedirectResponse
    {
        abort_if($dispense->legacy_id !== null, 403, 'Los registros traídos de SISAD no se borran.');
        $dispense->delete();

        return back()->with('status', 'Despacho eliminado.');
    }
}
