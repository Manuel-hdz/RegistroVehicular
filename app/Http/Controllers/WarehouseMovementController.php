<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\CostCenter;
use App\Models\Part;
use App\Models\WarehouseEntry;
use App\Models\WarehouseEntryMaterial;
use App\Models\WarehouseLocation;
use App\Models\WarehouseMaterialExit;
use App\Services\WarehouseStock;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseMovementController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $costCenterId = $selectedCostCenter->id;
        $warehouseLocations = $selectedCostCenter->warehouseLocations()
            ->where('active', true)
            ->orderBy('name')
            ->orderBy('level')
            ->get();
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();
        $monthStart = now()->startOfYear();

        $weeklyEntries = WarehouseEntry::where('cost_center_id', $costCenterId)
            ->whereBetween('entry_date', [$weekStart, $weekEnd])
            ->count();
        $weeklyDepartures = WarehouseMaterialExit::where('cost_center_id', $costCenterId)
            ->whereBetween('exit_date', [$weekStart, $weekEnd])
            ->count();
        $latestEntries = WarehouseEntry::query()
            ->with('registeredBy')
            ->where('cost_center_id', $costCenterId)
            ->orderByDesc('entry_date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
        $registeredEntries = WarehouseEntry::with(['materials.part', 'materials.location', 'registeredBy'])
            ->where('cost_center_id', $costCenterId)
            ->orderByDesc('entry_date')
            ->orderByDesc('created_at')
            ->get();
        $latestDepartures = WarehouseMaterialExit::query()
            ->with('registeredBy')
            ->where('cost_center_id', $costCenterId)
            ->orderByDesc('exit_date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
        $registeredDepartures = WarehouseMaterialExit::with(['part', 'registeredBy'])
            ->where('cost_center_id', $costCenterId)
            ->orderByDesc('exit_date')
            ->orderByDesc('created_at')
            ->get();
        $materialOptions = Part::query()
            ->whereHas('entryMaterials.entry', fn ($query) => $query->where('cost_center_id', $costCenterId))
            ->withSum([
                'entryMaterials as total_entries' => fn ($query) => $query->whereHas(
                    'entry',
                    fn ($entryQuery) => $entryQuery->where('cost_center_id', $costCenterId)
                ),
            ], 'quantity')
            ->withSum([
                'materialExits as total_exits' => fn ($query) => $query->where('cost_center_id', $costCenterId),
            ], 'quantity')
            ->orderBy('name')
            ->get(['id', 'clave', 'name', 'characteristics'])
            ->map(function (Part $part): Part {
                $part->stock_quantity = max(0, (float) ($part->total_entries ?? 0) - (float) ($part->total_exits ?? 0));

                return $part;
            })
            ->values();
        $lastLocationIds = WarehouseEntryMaterial::query()
            ->whereIn('part_id', $materialOptions->pluck('id'))
            ->whereNotNull('warehouse_location_id')
            ->whereHas('entry', fn ($query) => $query->where('cost_center_id', $costCenterId))
            ->orderByDesc('id')
            ->get(['part_id', 'warehouse_location_id'])
            ->unique('part_id')
            ->pluck('warehouse_location_id', 'part_id');
        $entryMaterialSuggestions = $materialOptions
            ->map(fn (Part $part) => [
                'id' => $part->id,
                'name' => $part->name,
                'clave' => $part->clave,
                'characteristics' => is_array($part->characteristics) ? array_values($part->characteristics) : [],
                'warehouse_location_id' => $lastLocationIds->get($part->id),
            ])
            ->values();

        $departuresByMonth = WarehouseMaterialExit::where('cost_center_id', $costCenterId)
            ->where('exit_date', '>=', $monthStart)
            ->get(['exit_date'])
            ->countBy(fn (WarehouseMaterialExit $exit) => $exit->exit_date->month);

        $entriesByMonth = WarehouseEntry::where('cost_center_id', $costCenterId)
            ->where('entry_date', '>=', $monthStart)
            ->get(['entry_date'])
            ->countBy(fn (WarehouseEntry $entry) => $entry->entry_date->month);

        $monthlyLabels = [];
        $monthlyEntries = [];
        $monthlyDepartures = [];

        foreach (CarbonPeriod::create($monthStart, '1 month', now()->startOfMonth()) as $month) {
            $monthNumber = $month->month;
            $monthlyLabels[] = Carbon::create(null, $monthNumber, 1)->locale('es')->translatedFormat('M');
            $monthlyEntries[] = (int) ($entriesByMonth[$monthNumber] ?? 0);
            $monthlyDepartures[] = (int) ($departuresByMonth[$monthNumber] ?? 0);
        }

        return view('warehouse.movements', [
            'weeklyEntries' => $weeklyEntries,
            'weeklyDepartures' => $weeklyDepartures,
            'latestEntries' => $latestEntries,
            'registeredEntries' => $registeredEntries,
            'latestDepartures' => $latestDepartures,
            'registeredDepartures' => $registeredDepartures,
            'materialOptions' => $materialOptions,
            'entryMaterialSuggestions' => $entryMaterialSuggestions,
            'warehouseLocations' => $warehouseLocations,
            'monthlyLabels' => $monthlyLabels,
            'monthlyEntries' => $monthlyEntries,
            'monthlyDepartures' => $monthlyDepartures,
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
        ]);
    }

    public function inventory(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $costCenterId = $selectedCostCenter->id;
        $search = trim((string) $request->query('search', ''));

        $materials = Part::query()
            ->whereHas('entryMaterials.entry', fn ($query) => $query->where('cost_center_id', $costCenterId))
            ->with([
                'latestMaterialExit' => fn ($query) => $query->where('cost_center_id', $costCenterId),
                'entryMaterials' => fn ($query) => $query
                    ->whereHas('entry', fn ($entryQuery) => $entryQuery->where('cost_center_id', $costCenterId))
                    ->with($request->user()?->role === 'superadmin' ? ['location', 'entry.registeredBy'] : ['location']),
            ])
            ->withSum([
                'entryMaterials as total_entries' => fn ($query) => $query->whereHas(
                    'entry',
                    fn ($entryQuery) => $entryQuery->where('cost_center_id', $costCenterId)
                ),
            ], 'quantity')
            ->withSum([
                'materialExits as total_exits' => fn ($query) => $query->where('cost_center_id', $costCenterId),
            ], 'quantity')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('clave', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%')
                        ->orWhere('characteristics', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $materials->getCollection()->transform(function (Part $part): Part {
            $part->stock_quantity = max(0, (float) ($part->total_entries ?? 0) - (float) ($part->total_exits ?? 0));

            return $part;
        });

        return view('warehouse.inventory', [
            'materials' => $materials,
            'search' => $search,
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'warehouseLocations' => $selectedCostCenter->warehouseLocations()->where('active', true)->orderBy('name')->orderBy('level')->get(),
        ]);
    }

    public function updateMaterialLocation(Request $request, WarehouseEntryMaterial $entryMaterial): RedirectResponse
    {
        abort_unless($request->user()?->canManageWarehouseLocations(), 403);
        $costCenter = $this->authorizedCostCenter($request, (int) $entryMaterial->entry->cost_center_id);
        $data = $request->validate([
            'warehouse_location_id' => [
                'required', 'integer',
                Rule::exists('warehouse_locations', 'id')->where('cost_center_id', $costCenter->id)->where('active', true),
            ],
        ]);
        $entryMaterial->update($data);

        return redirect()->route('warehouse.inventory', ['cost_center_id' => $costCenter->id])
            ->with('status', 'Ubicación del material actualizada.');
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_type' => ['nullable', 'string', 'in:Pase de salida,Compra'],
            'cost_center_id' => ['required', 'integer'],
            'entry_date' => ['required', 'date'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*.part_id' => ['nullable', 'integer', 'exists:parts,id'],
            'materials.*.warehouse_location_id' => ['required', 'integer', 'exists:warehouse_locations,id'],
            'materials.*.name' => ['required', 'string', 'max:150'],
            'materials.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'materials.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'materials.*.characteristics' => ['nullable', 'string', 'max:1000'],
            'materials.*.duplicate_authorized_by' => ['nullable', 'string', 'max:180'],
        ]);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);
        $locationIds = collect($data['materials'])->pluck('warehouse_location_id')->map(fn ($id) => (int) $id)->unique();
        $authorizedLocationCount = WarehouseLocation::query()
            ->where('cost_center_id', $costCenter->id)
            ->where('active', true)
            ->whereIn('id', $locationIds)
            ->count();

        if ($authorizedLocationCount !== $locationIds->count()) {
            throw ValidationException::withMessages([
                'materials' => 'Selecciona ubicaciones activas que pertenezcan al centro de costos actual.',
            ]);
        }

        $registeredBy = $request->user();
        $entry = DB::transaction(function () use ($data, $request, $costCenter, $registeredBy): WarehouseEntry {
            // Serialize entries in this warehouse, including names first used in this request.
            CostCenter::whereKey($costCenter->id)->lockForUpdate()->firstOrFail();
            $data['materials'] = $this->validateDuplicateMaterials($data['materials'], $costCenter->id);
            $invoicePath = $request->hasFile('invoice_file')
                ? $request->file('invoice_file')->store('facturas-compras', 'public')
                : null;
            $entry = WarehouseEntry::create([
                'cost_center_id' => $costCenter->id,
                'registered_by_user_id' => $registeredBy?->id,
                'registered_by_username' => $registeredBy?->username,
                'entry_type' => $data['entry_type'] ?? null,
                'entry_date' => $data['entry_date'],
                'invoice_path' => $invoicePath,
            ]);

            $entry->update([
                'entry_key' => 'ENT-'.$entry->entry_date->format('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT),
            ]);

            $groupedMaterials = [];

            foreach ($data['materials'] as $materialData) {
                $characteristics = $this->normalizeCharacteristics((string) ($materialData['characteristics'] ?? ''));
                $part = $this->resolveMaterialPart($materialData, $characteristics);
                $locationId = (int) $materialData['warehouse_location_id'];
                $groupKey = $part->id.':'.$locationId;
                $groupedMaterials[$groupKey] ??= [
                    'part_id' => $part->id,
                    'warehouse_location_id' => $locationId,
                    'quantity' => 0,
                    'duplicate_authorized_by' => $materialData['duplicate_authorized_by'],
                    'unit_cost' => null,
                ];
                $groupedMaterials[$groupKey]['quantity'] += (float) $materialData['quantity'];
                if (($materialData['unit_cost'] ?? null) !== null && $materialData['unit_cost'] !== '') {
                    $groupedMaterials[$groupKey]['unit_cost'] ??= round((float) $materialData['unit_cost'], 4);
                }
            }

            foreach ($groupedMaterials as $groupedMaterial) {
                $entry->materials()->create($groupedMaterial);
                if ($groupedMaterial['unit_cost'] !== null) {
                    // El último costo capturado queda como costo de referencia del material.
                    Part::whereKey($groupedMaterial['part_id'])->update(['unit_cost' => round($groupedMaterial['unit_cost'], 2)]);
                }
            }

            return $entry;
        });

        return redirect()
            ->route('warehouse.movements', ['cost_center_id' => $costCenter->id])
            ->with('status', 'Entrada registrada con folio '.$entry->entry_key.'.')
            ->with('printEntryId', $entry->id);
    }

    public function storeMaterialExit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'part_id' => ['required', 'exists:parts,id'],
            'cost_center_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'exit_date' => ['nullable', 'date'],
            'dispatched_by' => ['nullable', 'string', 'max:180'],
            'carried_by' => ['nullable', 'string', 'max:180'],
            'destination' => ['nullable', 'string', 'max:180'],
            'responsible' => ['nullable', 'string', 'max:180'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'part_id.required' => 'Selecciona un material existente en el inventario.',
            'part_id.exists' => 'El material seleccionado no existe en el inventario.',
        ]);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);

        $data['quantity'] = round((float) ($data['quantity'] ?? 1), 2);
        $data['exit_date'] = $data['exit_date'] ?? now();
        unset($data['invoice_file']);

        $exit = DB::transaction(function () use ($request, $data, $costCenter) {
            // Va primero: bloquea el material para que dos salidas simultáneas no usen la misma existencia.
            $shortages = WarehouseStock::shortages($costCenter->id, [(int) $data['part_id'] => $data['quantity']]);
            if ($shortages) {
                throw ValidationException::withMessages(['quantity' => array_values($shortages)]);
            }

            $exit = WarehouseMaterialExit::create([
                ...$data,
                'cost_center_id' => $costCenter->id,
                'registered_by_user_id' => $request->user()?->id,
                'registered_by_username' => $request->user()?->username,
                'source' => $data['dispatched_by'] ?? '',
                'destination' => $data['destination'] ?? '',
                'responsible' => $data['responsible'] ?? '',
                'invoice_path' => $request->hasFile('invoice_file')
                    ? $request->file('invoice_file')->store('facturas-salidas', 'public')
                    : null,
                'status' => 'en_curso',
            ]);
            $exit->update([
                'voucher_number' => 'VALE-'.$exit->exit_date->format('Ymd').'-'.str_pad((string) $exit->id, 5, '0', STR_PAD_LEFT),
            ]);

            return $exit;
        });

        return redirect()
            ->route('warehouse.material-exits.voucher', [
                'warehouseMaterialExit' => $exit,
                'cost_center_id' => $costCenter->id,
            ])
            ->with('status', 'Salida registrada. Vale generado.');
    }

    public function markExitDelivered(Request $request, WarehouseMaterialExit $warehouseMaterialExit): RedirectResponse
    {
        $costCenter = $this->authorizedCostCenter($request, (int) $warehouseMaterialExit->cost_center_id);

        if ($request->boolean('signing')) {
            $this->registerDelivery($request, collect([$warehouseMaterialExit]), $warehouseMaterialExit->voucher_number ?: 'VALE-'.$warehouseMaterialExit->id);

            return redirect()
                ->route('warehouse.material-exits.voucher', ['warehouseMaterialExit' => $warehouseMaterialExit, 'cost_center_id' => $costCenter->id])
                ->with('status', 'Vale firmado de recibido.');
        }

        if ($warehouseMaterialExit->status !== 'en_curso') {
            return redirect()
                ->route('warehouse.inventory', ['cost_center_id' => $costCenter->id])
                ->with('status', 'La salida ya fue marcada como entregada.');
        }

        $warehouseMaterialExit->update([
            'status' => 'entregado',
            'delivered_at' => now(),
        ]);

        return redirect()
            ->route('warehouse.inventory', ['cost_center_id' => $costCenter->id])
            ->with('status', 'Material marcado como entregado.');
    }

    public function voucher(Request $request, WarehouseMaterialExit $warehouseMaterialExit): View|RedirectResponse
    {
        $this->authorizedCostCenter($request, (int) $warehouseMaterialExit->cost_center_id);
        if ($warehouseMaterialExit->exit_folio) {
            return redirect()->route('warehouse.exits.voucher', $warehouseMaterialExit->exit_folio);
        }
        if ($warehouseMaterialExit->warehouse_transfer_id) {
            return redirect()->route('warehouse.transfers.show', $warehouseMaterialExit->warehouse_transfer_id);
        }
        $warehouseMaterialExit->load(['part', 'costCenter', 'registeredBy'])->loadSum('returns', 'quantity');

        return view('warehouse.exit-voucher', ['exit' => $warehouseMaterialExit]);
    }

    /**
     * @param  array{name:string, quantity:mixed, characteristics?:string|null, part_id?:mixed, warehouse_location_id:mixed}  $materialData
     * @param  array<int, string>  $characteristics
     */

    public function updateMaterial(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        $part->update($data);

        return redirect()
            ->route('warehouse.movements')
            ->with('status', 'Material actualizado.');
    }

    public function destroyMaterial(Request $request, Part $part): RedirectResponse
    {
        abort_unless($request->user()?->canDeleteAnyRecord(), 403);
        [, $costCenter] = $this->warehouseContext($request);
        app(\App\Services\WarehouseMaterialDeletion::class)->delete($part);

        return redirect()
            ->route('warehouse.inventory', ['cost_center_id' => $costCenter->id])
            ->with('status', 'Material eliminado junto con sus entradas, salidas y vínculos con reparaciones.');
    }

    /**
     * @return array{0: \Illuminate\Support\Collection<int, CostCenter>, 1: CostCenter}
     */

}
