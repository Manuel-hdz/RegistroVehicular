<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\CostCenter;
use App\Models\Vehicle;
use App\Models\WarehouseMaterialExit;
use App\Services\SystemAudit;
use App\Services\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Vale de salida con varios materiales (como en SISAD), con captura por clave o código de barras. */
class WarehouseExitController extends Controller
{
    use ManagesWarehouseEntries;

    public function create(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $previous = fn (string $column) => WarehouseMaterialExit::query()
            ->where('cost_center_id', $selectedCostCenter->id)->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->orderBy($column)->limit(300)->pluck($column);

        return view('warehouse.exits.create', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'materials' => WarehouseStock::availableMaterials($selectedCostCenter->id),
            'destinations' => CostCenter::where('active', true)->orderBy('name')->pluck('name')->merge($previous('destination'))->unique()->values(),
            'departments' => $previous('department'),
            'accounts' => $previous('account'),
            'subaccounts' => $previous('subaccount'),
            'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->get(['id', 'identifier', 'plate', 'unit_name']),
            'workOrders' => \App\Models\Repair::with('vehicle:id,identifier,plate')->whereIn('status', \App\Models\Repair::OPEN)->orderByDesc('started_at')->get(),
        ]);
    }

    /** Entrega de EPP: solo trabajador, fecha y material de las categorías de equipo de seguridad. */
    public function createEpp(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $all = $request->boolean('todos');
        $materials = WarehouseStock::availableMaterials($selectedCostCenter->id);
        if (! $all) {
            $epp = \App\Models\Part::whereIn('id', $materials->pluck('id'))->where('category', 'like', 'Equipo de Seguridad%')->pluck('id')->flip();
            $materials = $materials->filter(fn ($material) => $epp->has($material['id']))->values();
        }

        return view('warehouse.exits.epp', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'materials' => $materials,
            'showAll' => $all,
            'personnel' => \App\Models\Personnel::where('active', true)->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name', 'department', 'position']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Entrega de EPP: el vale se llena con los datos del trabajador.
        if ($person = \App\Models\Personnel::find($request->integer('personnel_id'))) {
            $request->mergeIfMissing([
                'responsible' => $person->full_name,
                'carried_by' => $person->full_name,
                'department' => \Illuminate\Support\Str::limit((string) $person->department, 60, '') ?: null,
                'destination' => 'Entrega de EPP',
            ]);
        }
        $data = $request->validate([
            'cost_center_id' => ['required', 'integer'],
            'exit_date' => ['required', 'date'],
            'responsible' => ['required', 'string', 'max:180'],
            'department' => ['nullable', 'string', 'max:60'],
            'destination' => ['required', 'string', 'max:180'],
            'shift' => ['nullable', Rule::in(WarehouseMaterialExit::SHIFTS)],
            'account' => ['nullable', 'string', 'max:80'],
            'subaccount' => ['nullable', 'string', 'max:80'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'repair_id' => ['nullable', 'integer', Rule::exists('repairs', 'id')->whereIn('status', \App\Models\Repair::OPEN)],
            'carried_by' => ['nullable', 'string', 'max:180'],
            'personnel_id' => ['nullable', 'integer', 'exists:personnels,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*.part_id' => ['required', 'integer', 'exists:parts,id'],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ], [
            'materials.required' => 'Agrega al menos un material al vale.',
            'responsible.required' => 'Indica quién solicita el material.',
            'destination.required' => 'Indica el destino del material.',
        ]);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);
        // La orden de trabajo manda el equipo; el texto se conserva para reportes y vales anteriores.
        $repair = isset($data['repair_id']) ? \App\Models\Repair::find($data['repair_id']) : null;
        $vehicle = Vehicle::find($repair?->vehicle_id ?? ($data['vehicle_id'] ?? null));
        $data['vehicle_id'] = $vehicle?->id;
        $data['equipment'] = $vehicle ? \Illuminate\Support\Str::limit(trim(($vehicle->identifier ?: $vehicle->plate).($vehicle->unit_name ? ' · '.$vehicle->unit_name : '')), 60, '') : null;

        $quantities = [];
        foreach ($data['materials'] as $line) {
            $quantities[(int) $line['part_id']] = ($quantities[(int) $line['part_id']] ?? 0) + round((float) $line['quantity'], 2);
        }

        $folio = DB::transaction(function () use ($request, $data, $costCenter, $quantities, $repair) {
            $shortages = WarehouseStock::shortages($costCenter->id, $quantities);
            if ($shortages) {
                $names = \App\Models\Part::whereIn('id', array_keys($shortages))->pluck('name', 'id');
                throw ValidationException::withMessages(['materials' => collect($shortages)
                    ->map(fn ($message, $partId) => ($names[$partId] ?? 'Material').': '.$message)->values()->all()]);
            }

            $folio = WarehouseMaterialExit::nextFolio();
            $line = 0;
            foreach ($quantities as $partId => $quantity) {
                $line++;
                WarehouseMaterialExit::create([
                    'cost_center_id' => $costCenter->id,
                    'registered_by_user_id' => $request->user()->id,
                    'registered_by_username' => $request->user()->username,
                    'part_id' => $partId,
                    'quantity' => $quantity,
                    'exit_date' => $data['exit_date'],
                    'source' => $request->user()->name,
                    'dispatched_by' => $request->user()->name,
                    'carried_by' => $data['carried_by'] ?? $data['responsible'],
                    'destination' => $data['destination'],
                    'responsible' => $data['responsible'],
                    'department' => $data['department'] ?? null,
                    'shift' => $data['shift'] ?? null,
                    'account' => $data['account'] ?? null,
                    'subaccount' => $data['subaccount'] ?? null,
                    'equipment' => $data['equipment'],
                    'vehicle_id' => $data['vehicle_id'],
                    'repair_id' => $repair?->id,
                    'notes' => $data['notes'] ?? null,
                    'personnel_id' => $data['personnel_id'] ?? null,
                    'status' => 'en_curso',
                    'exit_folio' => $folio,
                    'voucher_number' => $folio.'-'.$line,
                ]);
            }

            return $folio;
        });

        app(SystemAudit::class)->record('created', 'Vale de salida '.$folio.' en '.$costCenter->name.' ('.count($quantities).' materiales).', [
            'subject_type' => 'warehouse_material_exits',
        ]);

        return redirect()->route('warehouse.exits.voucher', $folio)->with('status', 'Salida registrada. Vale '.$folio.' generado.');
    }

    public function voucher(Request $request, string $folio): View
    {
        $lines = WarehouseMaterialExit::with(['part', 'costCenter', 'registeredBy', 'personnel'])->withSum('returns', 'quantity')->where('exit_folio', $folio)->orderBy('id')->get();
        abort_if($lines->isEmpty(), 404);
        $this->authorizedCostCenter($request, (int) $lines->first()->cost_center_id);

        return view('warehouse.exits.voucher', ['lines' => $lines, 'exit' => $lines->first(), 'folio' => $folio]);
    }

    /** Regresa al almacén material de un vale (sobrante o vale capturado por error), al costo con que salió. */
    public function returnMaterials(Request $request, string $folio): RedirectResponse
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Indica el motivo de la devolución.']);

        $quantities = collect($data['quantities'])->map(fn ($q) => round((float) $q, 2))->filter(fn ($q) => $q > 0);
        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages(['quantities' => 'Indica la cantidad que regresa de al menos un material.']);
        }

        [$total, $simpleExit] = DB::transaction(function () use ($request, $folio, $quantities, $data) {
            // La salida sencilla no tiene exit_folio: su folio es voucher_number. Traspasos y ajustes de inventario no se devuelven.
            $lines = WarehouseMaterialExit::where(fn ($query) => $query->where('exit_folio', $folio)
                ->orWhere(fn ($simple) => $simple->simple()->where('voucher_number', $folio)))->lockForUpdate()->withSum('returns', 'quantity')->with('costs')->get()->keyBy('id');
            abort_if($lines->isEmpty(), 404);
            $costCenter = $this->authorizedCostCenter($request, (int) $lines->first()->cost_center_id);

            foreach ($quantities as $lineId => $quantity) {
                $line = $lines->get($lineId);
                $pending = $line ? round((float) $line->quantity - (float) $line->returns_sum_quantity, 2) : 0;
                if ($quantity > $pending + 0.0001) {
                    throw ValidationException::withMessages(['quantities' => ($line?->part?->name ?? 'Material').': solo se pueden devolver '.rtrim(rtrim(number_format($pending, 2), '0'), '.').'.']);
                }
            }

            $entry = \App\Models\WarehouseEntry::create([
                'cost_center_id' => $costCenter->id,
                'entry_type' => \App\Models\WarehouseEntry::TYPE_RETURN,
                'entry_date' => now(),
                'invoice_number' => $folio,
                'notes' => $data['reason'],
                'registered_by_user_id' => $request->user()->id,
                'registered_by_username' => $request->user()->username,
            ]);
            $entry->update(['entry_key' => 'ENT-'.$entry->entry_date->format('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT)]);

            foreach ($quantities as $lineId => $quantity) {
                $line = $lines->get($lineId);
                $costQty = (float) $line->costs->sum('quantity');
                // Vuelve a la última ubicación donde se guardó ese material en este almacén.
                $location = \App\Models\WarehouseEntryMaterial::query()
                    ->join('warehouse_entries', 'warehouse_entries.id', '=', 'warehouse_entry_materials.warehouse_entry_id')
                    ->where('warehouse_entries.cost_center_id', $costCenter->id)
                    ->where('warehouse_entry_materials.part_id', $line->part_id)
                    ->whereNotNull('warehouse_entry_materials.warehouse_location_id')
                    ->orderByDesc('warehouse_entry_materials.id')
                    ->value('warehouse_entry_materials.warehouse_location_id');
                $returned = $entry->materials()->create([
                    'part_id' => $line->part_id,
                    'quantity' => $quantity,
                    'warehouse_location_id' => $location,
                    'returned_exit_id' => $line->id,
                    'unit_cost' => $costQty > 0 ? round($line->costs->sum(fn ($cost) => (float) $cost->quantity * (float) $cost->unit_cost) / $costQty, 4) : null,
                    'currency' => $line->costs->first()?->currency,
                ]);
                // Costo neto del vale: lo devuelto se descuenta en órdenes de trabajo, mantenimiento y reportes.
                $line->increment('returned_cost', round($quantity * (float) $returned->unit_cost, 2));
            }

            return [$quantities->count(), $lines->first()->exit_folio ? null : $lines->first()];
        });

        app(SystemAudit::class)->record('created', 'Devolución al almacén del vale '.$folio.' ('.$total.' materiales): '.$data['reason'], [
            'subject_type' => 'warehouse_entries',
        ]);

        return ($simpleExit
            ? redirect()->route('warehouse.material-exits.voucher', ['warehouseMaterialExit' => $simpleExit, 'cost_center_id' => $simpleExit->cost_center_id])
            : redirect()->route('warehouse.exits.voucher', $folio))->with('status', 'Devolución registrada: el material regresó al inventario.');
    }

    public function delivered(Request $request, string $folio): RedirectResponse
    {
        $lines = WarehouseMaterialExit::where('exit_folio', $folio)->get();
        abort_if($lines->isEmpty(), 404);
        $this->authorizedCostCenter($request, (int) $lines->first()->cost_center_id);

        $signed = $this->registerDelivery($request, $lines, $folio);

        return redirect()->route('warehouse.exits.voucher', $folio)->with('status', 'Vale '.$folio.($signed ? ' firmado de recibido.' : ' marcado como entregado.'));
    }
}
