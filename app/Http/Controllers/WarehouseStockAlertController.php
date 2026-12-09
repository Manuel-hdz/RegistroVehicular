<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\Part;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\WarehouseStockLevel;
use App\Services\SystemAudit;
use App\Services\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Mínimos y máximos por almacén, alertas de reorden y requisición de reposición. */
class WarehouseStockAlertController extends Controller
{
    use ManagesWarehouseEntries;

    public function index(Request $request): View
    {
        [$costCenters, $selectedCostCenter] = $this->warehouseContext($request);
        $onlyAlerts = $request->query('ver', 'alertas') === 'alertas';
        $withInactive = $request->boolean('sin_movimiento');
        $search = trim((string) $request->query('search', ''));
        $active = $withInactive ? null : $this->activePartIds($selectedCostCenter->id);

        $rows = $this->rows($selectedCostCenter->id)
            ->when($active !== null, fn ($rows) => $rows->filter(fn ($row) => $row['stock'] > 0 || isset($active[$row['id']])))
            ->when($onlyAlerts, fn ($rows) => $rows->filter(fn ($row) => $row['alert']))
            ->when($search !== '', fn ($rows) => $rows->filter(fn ($row) => str_contains(mb_strtolower($row['clave'].' '.$row['name']), mb_strtolower($search))))
            ->sortBy([['alert', 'desc'], ['name', 'asc']])->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator($rows->forPage($page, 50)->values(), $rows->count(), 50, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('warehouse.stock-alerts', [
            'costCenters' => $costCenters,
            'selectedCostCenter' => $selectedCostCenter,
            'rows' => $paginator,
            'onlyAlerts' => $onlyAlerts,
            'withInactive' => $withInactive,
            'search' => $search,
            'alertCount' => $onlyAlerts ? $rows->count() : $rows->where('alert', true)->count(),
            'canManage' => $request->user()->canPerform('almacen', 'inventario'),
        ]);
    }

    public function updateLevel(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'cost_center_id' => ['required', 'integer'],
            'min_quantity' => ['required', 'numeric', 'min:0'],
            'max_quantity' => ['required', 'numeric', 'min:0', 'gte:min_quantity'],
        ], ['max_quantity.gte' => 'El máximo no puede ser menor que el mínimo.']);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);

        WarehouseStockLevel::updateOrCreate(
            ['cost_center_id' => $costCenter->id, 'part_id' => $part->id],
            ['min_quantity' => $data['min_quantity'], 'max_quantity' => $data['max_quantity']],
        );

        return back()->with('status', 'Mínimo y máximo de '.$part->name.' guardados.');
    }

    public function requisition(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cost_center_id' => ['required', 'integer'],
            'priority' => ['required', 'in:'.implode(',', array_keys(Requisition::PRIORITIES))],
            'items' => ['required', 'array', 'min:1'],
            'items.*.selected' => ['nullable'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
        ]);
        $costCenter = $this->authorizedCostCenter($request, (int) $data['cost_center_id']);
        $user = $request->user();

        $selected = collect($data['items'])->filter(fn ($item) => ! empty($item['selected']) && (float) ($item['quantity'] ?? 0) > 0);
        if ($selected->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Selecciona al menos un material con cantidad a pedir.']);
        }
        $parts = Part::whereIn('id', $selected->keys())->get()->keyBy('id');
        $needsAuthorization = ! ($user->isSystemsUser() || $user->role === 'admin');
        $department = $user->normalizedDepartment() ?: 'almacen';

        $requisition = DB::transaction(function () use ($selected, $parts, $costCenter, $user, $needsAuthorization, $department, $data) {
            $requisition = Requisition::create([
                'folio' => Requisition::nextFolio($department),
                'department' => $department,
                'cost_center_id' => $costCenter->id,
                'requester_name' => $user->name,
                'requested_by_user_id' => $user->id,
                'prepared_by_name' => $user->name,
                'requested_on' => now()->toDateString(),
                'priority' => $data['priority'],
                'justification' => 'Reposición de materiales en o por debajo del mínimo en el almacén '.$costCenter->name.'.',
                'status' => $needsAuthorization ? Requisition::STATUS_AWAITING_AUTHORIZATION : Requisition::STATUS_PENDING,
                'authorized_by_user_id' => $needsAuthorization ? null : $user->id,
                'authorized_at' => $needsAuthorization ? null : now(),
            ]);

            $line = 0;
            foreach ($selected as $partId => $item) {
                $part = $parts->get($partId);
                if (! $part) {
                    continue;
                }
                $requisition->items()->create([
                    'line_number' => ++$line,
                    'material_name' => mb_substr(trim(($part->clave ? $part->clave.' · ' : '').$part->name), 0, 180),
                    'quantity' => round((float) $item['quantity'], 2),
                    'unit' => $part->unit,
                    'application' => 'Reposición de almacén',
                    'status' => 'pending',
                    'part_id' => $part->id,
                ]);
            }

            return $requisition;
        });

        app(SystemAudit::class)->record('created', 'Requisición de reposición '.$requisition->folio.' desde alertas de mínimo de '.$costCenter->name.'.', [
            'subject_type' => 'requisitions', 'subject_id' => $requisition->id,
        ]);

        return redirect()->route('warehouse.stock-alerts', ['cost_center_id' => $costCenter->id])
            ->with('status', 'Requisición '.$requisition->folio.' generada con '.$selected->count().' materiales'
                .($needsAuthorization ? '; queda por autorizar por el administrador de tu departamento.' : ' y enviada a Compras.'));
    }

    /**
     * Materiales con movimiento en los últimos 12 meses en el almacén (incluye el historial de SISAD
     * cuando el almacén recibió su saldo inicial). Los que no tienen existencia ni movimiento no alertan.
     *
     * @return array<int, true>
     */
    private function activePartIds(int $costCenterId): array
    {
        $since = now()->subYear();
        $ids = DB::table('warehouse_entry_materials as m')->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->where('e.cost_center_id', $costCenterId)->where('e.entry_date', '>=', $since)
            ->where('e.entry_type', '!=', \App\Console\Commands\SisadImportWarehouse::OPENING_TYPE)->distinct()->pluck('m.part_id')
            ->merge(DB::table('warehouse_material_exits')->where('cost_center_id', $costCenterId)->where('exit_date', '>=', $since)->distinct()->pluck('part_id'));

        $receivedSisad = DB::table('warehouse_entries')->where('cost_center_id', $costCenterId)
            ->where('entry_type', \App\Console\Commands\SisadImportWarehouse::OPENING_TYPE)->exists();
        if ($receivedSisad) {
            $ids = $ids->merge(DB::table('legacy_warehouse_movements')->whereNotNull('part_id')->where('moved_on', '>=', $since->toDateString())->distinct()->pluck('part_id'));
        }

        return $ids->unique()->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function rows(int $costCenterId): Collection
    {
        $stock = WarehouseStock::forCostCenter($costCenterId);
        $levels = WarehouseStockLevel::where('cost_center_id', $costCenterId)->get()->keyBy('part_id');
        $partIds = $stock->filter(fn ($quantity) => $quantity > 0)->keys()->merge($levels->keys())->unique();

        $open = RequisitionItem::query()
            ->whereIn('part_id', $partIds)
            ->whereNotIn('requisition_items.status', ['delivered', 'cancelled'])
            ->whereHas('requisition', fn ($q) => $q->whereNotIn('status', [Requisition::STATUS_CANCELLED, Requisition::STATUS_REJECTED, Requisition::STATUS_DELIVERED]))
            ->with('requisition:id,folio')
            ->get()->groupBy('part_id');

        return Part::whereIn('id', $partIds)->get(['id', 'clave', 'name', 'unit', 'characteristics'])
            ->map(function (Part $part) use ($stock, $levels, $open) {
                $level = $levels->get($part->id);
                $quantity = (float) ($stock[$part->id] ?? 0);
                $min = (float) ($level?->min_quantity ?? 0);
                $max = (float) ($level?->max_quantity ?? 0);
                $requisitions = $open->get($part->id, collect());

                return [
                    'id' => $part->id,
                    'clave' => (string) $part->clave,
                    'name' => $part->name.(is_array($part->characteristics) && $part->characteristics ? ' ('.implode(', ', $part->characteristics).')' : ''),
                    'unit' => $part->unit,
                    'stock' => $quantity,
                    'min' => $min,
                    'max' => $max,
                    'alert' => $min > 0 && $quantity <= $min,
                    'suggested' => ($suggested = max(0, round(($max > 0 ? $max : $min) - $quantity, 2))) > 0 ? $suggested : $min,
                    'requisitions' => $requisitions->pluck('requisition.folio')->filter()->unique()->values()->all(),
                ];
            });
    }
}
