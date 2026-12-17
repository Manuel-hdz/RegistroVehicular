<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\SystemAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RequisitionController extends Controller
{
    /** Estado de requisición => estado que reciben sus partidas abiertas. */
    private const ITEM_STATUS_FOR = [
        Requisition::STATUS_PENDING => 'pending',
        Requisition::STATUS_REVIEWING => 'quoting',
        Requisition::STATUS_IN_PROCESS => 'in_process',
        Requisition::STATUS_IN_TRANSIT => 'in_transit',
        Requisition::STATUS_PURCHASED => 'ordered',
        Requisition::STATUS_DELIVERED => 'delivered',
        Requisition::STATUS_CANCELLED => 'cancelled',
    ];

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('requisitions.create', [
            'costCenters' => CostCenter::where('active', true)->orderBy('code')->get(),
            'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->orderBy('plate')->get(),
            'partSuggestions' => Part::where('active', true)->orderBy('name')->pluck('name'),
            'departmentLabel' => $user->department ? ucwords($user->department) : 'Sin departamento',
            'needsAuthorization' => $this->needsAuthorization($user),
        ]);
    }

    /** Busca en el catálogo por nombre, claves, número de parte, equivalencias, marca o modelo; cada palabra debe coincidir. */
    public function searchParts(Request $request): JsonResponse
    {
        $terms = collect(preg_split('/\s+/', trim($request->string('q')->toString())))
            ->filter(fn ($term) => mb_strlen($term) >= 2)->take(6);
        if ($terms->isEmpty()) {
            return response()->json(['parts' => []]);
        }

        $parts = Part::where('active', true)
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $like = '%'.$term.'%';
                    $query->where(fn ($match) => $match
                        ->where('name', 'like', $like)->orWhere('clave', 'like', $like)->orWhere('legacy_code', 'like', $like)
                        ->orWhere('barcode', 'like', $like)->orWhere('brand', 'like', $like)->orWhere('part_number', 'like', $like)
                        ->orWhere('compatible_models', 'like', $like)->orWhere('application', 'like', $like)
                        ->orWhere('characteristics', 'like', $like)
                        ->orWhereHas('equivalences', fn ($equivalence) => $equivalence->where('code', 'like', $like)));
                }
            })
            ->with('equivalences')
            ->orderBy('name')
            ->limit(15)
            ->get();
        $ids = $parts->pluck('id')->all();

        $entered = DB::table('warehouse_entry_materials')->whereIn('part_id', $ids)->groupBy('part_id')
            ->selectRaw('part_id, SUM(quantity) AS total')->pluck('total', 'part_id');
        $issued = DB::table('warehouse_material_exits')->whereIn('part_id', $ids)->groupBy('part_id')
            ->selectRaw('part_id, SUM(quantity) AS total')->pluck('total', 'part_id');
        // Última entrada de cada material, con el proveedor de su orden de compra si la tuvo.
        $lastEntries = DB::table('warehouse_entry_materials as m')
            ->join('warehouse_entries as e', 'e.id', '=', 'm.warehouse_entry_id')
            ->leftJoin('purchase_orders as o', 'o.id', '=', 'e.purchase_order_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'o.supplier_id')
            ->whereIn('m.part_id', $ids)
            ->orderByDesc('m.id')
            ->get(['m.part_id', 'm.unit_cost', 'm.currency', 'e.entry_date', 's.business_name'])
            ->unique('part_id')->keyBy('part_id');

        return response()->json(['parts' => $parts->map(function (Part $part) use ($entered, $issued, $lastEntries) {
            $last = $lastEntries->get($part->id);

            return [
                'name' => $part->name,
                'clave' => $part->clave,
                'unit' => $part->unit,
                'brand' => $part->brand,
                'part_number' => $part->part_number,
                'compatible_models' => $part->compatible_models,
                'application' => $part->application,
                'characteristics' => implode(', ', (array) $part->characteristics),
                'equivalences' => $part->equivalences->pluck('code')->all(),
                'photo' => $part->photo_path ? asset('storage/'.$part->photo_path) : null,
                'stock' => round((float) ($entered[$part->id] ?? 0) - (float) ($issued[$part->id] ?? 0), 2),
                'last_cost' => $last ? (float) $last->unit_cost : null,
                'last_currency' => $last?->currency ?: 'MXN',
                'last_supplier' => $last?->business_name,
                'last_date' => $last ? substr((string) $last->entry_date, 0, 10) : null,
            ];
        })->values()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'cost_center_id' => ['required', 'exists:cost_centers,id'],
            'requester_name' => ['required', 'string', 'max:150'],
            'priority' => ['required', Rule::in(array_keys(Requisition::PRIORITIES))],
            'justification' => ['required', 'string', 'max:1000'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_name' => ['required', 'string', 'max:180'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.application' => ['nullable', 'string', 'max:150'],
            'items.*.equipment_vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'items.*.justification' => ['nullable', 'string', 'max:255'],
        ]);

        $needsAuthorization = $this->needsAuthorization($user);

        $requisition = DB::transaction(function () use ($data, $user, $needsAuthorization) {
            $requisition = Requisition::create([
                'folio' => Requisition::nextFolio($user->department),
                'department' => $user->department,
                'cost_center_id' => $data['cost_center_id'],
                'requester_name' => $data['requester_name'],
                'requested_by_user_id' => $user->id,
                'prepared_by_name' => $user->name,
                'requested_on' => now()->toDateString(),
                'priority' => $data['priority'],
                'justification' => $data['justification'],
                'observations' => $data['observations'] ?? null,
                'vehicle_id' => null,
                'status' => $needsAuthorization ? Requisition::STATUS_AWAITING_AUTHORIZATION : Requisition::STATUS_PENDING,
                // Lo que captura un administrador (o Sistemas) queda autorizado por él mismo.
                'authorized_by_user_id' => $needsAuthorization ? null : $user->id,
                'authorized_at' => $needsAuthorization ? null : now(),
            ]);

            foreach (array_values($data['items']) as $index => $item) {
                $requisition->items()->create([
                    'line_number' => $index + 1,
                    'material_name' => $item['material_name'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? null,
                    'application' => $item['application'] ?? null,
                    'equipment_vehicle_id' => $item['equipment_vehicle_id'] ?? null,
                    'justification' => $item['justification'] ?? null,
                    'status' => 'pending',
                ]);
            }

            return $requisition;
        });

        return redirect()
            ->route('requisitions.index')
            ->with('status', 'Requisición '.$requisition->folio.($needsAuthorization
                ? ' guardada. Queda por autorizar por el administrador de tu departamento.'
                : ' enviada a Compras.'));
    }

    /** Requisiciones del departamento del usuario (Sistemas ve todas). */
    public function index(Request $request): View
    {
        $user = $request->user();
        $selectedStatus = $request->string('status')->toString();
        $statuses = Requisition::allStatuses();
        $search = trim($request->string('search')->toString());

        $requisitions = Requisition::with(['costCenter', 'items.equipmentVehicle', 'authorizedBy'])
            // Solo las propias, más las que esperan la autorización de este usuario (jefes de área).
            ->where(fn ($query) => $query->where('requested_by_user_id', $user->id)
                ->orWhereIn('id', $this->awaitingFor($user)->select('id')))
            ->when($selectedStatus !== '' && array_key_exists($selectedStatus, $statuses), fn ($query) => $query->where('status', $selectedStatus))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('folio', 'like', '%'.$search.'%')
                ->orWhere('requester_name', 'like', '%'.$search.'%')
                ->orWhereHas('items', fn ($items) => $items->where('material_name', 'like', '%'.$search.'%'))))
            ->orderByDesc('requested_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->query());

        return view('requisitions.index', [
            'requisitions' => $requisitions,
            'statuses' => $statuses,
            'selectedStatus' => $selectedStatus,
            'search' => $search,
            'awaitingCount' => $this->awaitingFor($user)->count(),
        ]);
    }

    public function authorizeRequisition(Request $request, Requisition $requisition): RedirectResponse
    {
        abort_unless($requisition->canBeAuthorizedBy($request->user()), 403);
        $data = $request->validate(['authorization_comment' => ['nullable', 'string', 'max:255']]);

        $requisition->update([
            'status' => Requisition::STATUS_PENDING,
            'authorized_by_user_id' => $request->user()->id,
            'authorized_at' => now(),
            'authorization_comment' => $data['authorization_comment'] ?? null,
        ]);
        $this->audit('updated', 'Requisición '.$requisition->folio.' autorizada.', $requisition);

        return back()->with('status', 'Requisición '.$requisition->folio.' autorizada y enviada a Compras.');
    }

    public function reject(Request $request, Requisition $requisition): RedirectResponse
    {
        abort_unless($requisition->canBeAuthorizedBy($request->user()), 403);
        $data = $request->validate(['authorization_comment' => ['required', 'string', 'max:255']], [
            'authorization_comment.required' => 'Indica el motivo para no autorizar.',
        ]);

        DB::transaction(function () use ($requisition, $request, $data) {
            $requisition->update([
                'status' => Requisition::STATUS_REJECTED,
                'authorized_by_user_id' => $request->user()->id,
                'authorized_at' => now(),
                'authorization_comment' => $data['authorization_comment'],
            ]);
            $requisition->items()->update(['status' => 'cancelled', 'status_changed_on' => now()->toDateString()]);
        });
        $this->audit('updated', 'Requisición '.$requisition->folio.' no autorizada.', $requisition);

        return back()->with('status', 'Requisición '.$requisition->folio.' no autorizada.');
    }

    /** Vista de Compras: solo requisiciones autorizadas. */
    public function pending(): View
    {
        $selectedStatus = request()->string('status')->toString();
        $statuses = Requisition::statuses();

        $requisitions = Requisition::with(['costCenter', 'vehicle', 'items.equipmentVehicle', 'authorizedBy', 'purchaseOrders'])
            ->whereNotIn('status', [Requisition::STATUS_AWAITING_AUTHORIZATION, Requisition::STATUS_REJECTED])
            ->when(
                $selectedStatus !== '' && array_key_exists($selectedStatus, $statuses),
                fn ($query) => $query->where('status', $selectedStatus)
            )
            ->orderByDesc('created_at')
            ->paginate(12)
            ->appends(request()->query());

        return view('requisitions.pending', [
            'requisitions' => $requisitions,
            'statuses' => $statuses,
            'selectedStatus' => $selectedStatus,
            'canManageRequisitionItems' => request()->user()?->canManageRequisitionItems() ?? false,
            'canManageRequisitionStatus' => request()->user()?->canManageRequisitionStatus() ?? false,
            'canCreatePurchaseOrders' => request()->user()?->canPerform('compras', 'pedidos') ?? false,
        ]);
    }

    public function updateStatus(Request $request, Requisition $requisition): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Requisition::statuses()))],
        ]);

        if ($requisition->isFinalStatus() || $requisition->isAwaitingAuthorization()) {
            return redirect()
                ->route('requisitions.pending', array_filter([
                    'status' => $request->input('status_context'),
                ]))
                ->with('status', $requisition->isAwaitingAuthorization()
                    ? 'Esta requisicion aun no esta autorizada.'
                    : 'Esta requisicion ya esta cerrada y no permite mas cambios de estatus.');
        }

        DB::transaction(function () use ($requisition, $data) {
            $requisition->update(['status' => $data['status']]);

            // Como en SISAD: las partidas abiertas toman el estado de la requisición.
            $itemStatus = self::ITEM_STATUS_FOR[$data['status']] ?? null;
            if ($itemStatus) {
                $requisition->items()
                    ->whereNotIn('status', ['cancelled', 'delivered'])
                    ->update([
                        'status' => $itemStatus,
                        'status_changed_on' => now()->toDateString(),
                        'is_ordered' => in_array($itemStatus, ['ordered', 'in_transit', 'delivered'], true),
                        'is_in_storage' => $itemStatus === 'delivered',
                    ]);
            }
        });

        return redirect()
            ->route('requisitions.pending', array_filter([
                'status' => $request->input('status_context'),
            ]))
            ->with('status', 'Estatus actualizado correctamente.');
    }

    public function updateItemChecks(Request $request, RequisitionItem $requisitionItem): RedirectResponse
    {
        $data = $request->validate([
            'field' => ['required', Rule::in(['is_ordered', 'is_in_storage'])],
            'value' => ['required', 'boolean'],
        ]);

        $changes = [$data['field'] => (bool) $data['value']];
        $isOrdered = $data['field'] === 'is_ordered' ? (bool) $data['value'] : $requisitionItem->is_ordered;
        $isInStorage = $data['field'] === 'is_in_storage' ? (bool) $data['value'] : $requisitionItem->is_in_storage;
        if ($requisitionItem->status !== 'cancelled') {
            $changes['status'] = $isInStorage ? 'delivered' : ($isOrdered ? 'ordered' : 'pending');
            $changes['status_changed_on'] = now()->toDateString();
        }

        $requisitionItem->update($changes);

        return redirect()
            ->route('requisitions.pending', array_filter([
                'status' => $request->input('status_context'),
            ]))
            ->with('status', 'Verificacion del material actualizada correctamente.');
    }

    private function needsAuthorization(User $user): bool
    {
        return ! ($user->isSystemsUser() || $user->role === 'admin');
    }

    private function awaitingFor(User $user)
    {
        return Requisition::query()
            ->where('status', Requisition::STATUS_AWAITING_AUTHORIZATION)
            ->when(! $user->isSystemsUser(), fn ($query) => $user->role === 'admin' && $user->normalizedDepartment() !== ''
                ? $query->whereRaw('LOWER(department) = ?', [$user->normalizedDepartment()])
                : $query->whereRaw('1 = 0'));
    }

    private function audit(string $action, string $description, Requisition $requisition): void
    {
        app(SystemAudit::class)->record($action, $description, [
            'subject_type' => 'requisitions',
            'subject_id' => $requisition->id,
        ]);
    }
}
