<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\Supplier;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Órdenes de servicio externo: trabajos que hace un proveedor a los equipos, y el historial de cada equipo. */
class ServiceOrderController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->date('desde') ?? now()->subMonths(3)->startOfMonth();
        $to = $request->date('hasta') ?? now();
        $status = (string) $request->query('estado', '');
        $department = (string) $request->query('departamento', '');
        $search = trim((string) $request->query('buscar', ''));

        $orders = ServiceOrder::query()
            ->with('activities:id,service_order_id,equipment_code')
            ->where('created_on', '>=', $from->toDateString())
            ->where('created_on', '<', $to->copy()->addDay()->toDateString())
            ->when($status === 'pendientes', fn ($q) => $q->where('completed', false))
            ->when($status === 'complementadas', fn ($q) => $q->where('completed', true))
            ->when($department !== '', fn ($q) => $q->where('department', $department))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', "%{$search}%")->orWhere('supplier_name', 'like', "%{$search}%")
                ->orWhereHas('activities', fn ($a) => $a->where('equipment_code', $search)->orWhere('description', 'like', "%{$search}%"))))
            ->orderByDesc('created_on')->orderByDesc('folio');

        return view('service-orders.index', [
            'orders' => (clone $orders)->paginate(25)->withQueryString(),
            'totals' => (clone $orders)->reorder()->select('currency', DB::raw('SUM(total_cost) AS amount'), DB::raw('COUNT(*) AS orders_count'))->groupBy('currency')->get(),
            'from' => $from, 'to' => $to, 'status' => $status, 'department' => $department, 'search' => $search,
            'canEdit' => $request->user()->canPerform('mantenimiento', 'servicios'),
        ]);
    }

    public function create(Request $request): View
    {
        $order = new ServiceOrder(['created_on' => now(), 'sent_on' => now(), 'classification' => 'servicios', 'currency' => 'MXN',
            'department' => $request->user()->department === 'mantenimiento' ? 'mtto_concreto' : 'produccion', 'requested_by' => $request->user()->name]);
        if ($request->integer('vehicle_id')) {
            $order->setRelation('activities', collect([new \App\Models\ServiceOrderActivity(['vehicle_id' => $request->integer('vehicle_id')])]));
        }

        return view('service-orders.form', $this->formData($order));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $order = DB::transaction(function () use ($data, $request) {
            $order = ServiceOrder::create($data['order'] + [
                'folio' => ServiceOrder::nextFolio($data['order']['department'], now()->parse($data['order']['created_on'])),
                'user_id' => $request->user()->id,
            ]);
            $this->saveLines($order, $data);

            return $order;
        });

        return redirect()->route('service-orders.show', $order)->with('status', 'Orden '.$order->folio.' registrada.');
    }

    public function show(Request $request, ServiceOrder $serviceOrder): View
    {
        $serviceOrder->load(['activities.vehicle', 'materials', 'supplier', 'user']);

        return view('service-orders.show', ['order' => $serviceOrder, 'canEdit' => $request->user()->canPerform('mantenimiento', 'servicios'),
            'canComplete' => self::canComplete($request->user())]);
    }

    public function edit(ServiceOrder $serviceOrder): View
    {
        return view('service-orders.form', $this->formData($serviceOrder->load(['activities', 'materials'])));
    }

    public function update(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($serviceOrder, $data) {
            $serviceOrder->update($data['order']);
            $this->saveLines($serviceOrder, $data);
        });

        return redirect()->route('service-orders.show', $serviceOrder)->with('status', 'Orden actualizada.');
    }

    /** Complementar: fecha de recepción, costo por actividad, factura. El total es la suma de las actividades. */
    /** Complementar (costos, factura, recepción) lo hace Mantenimiento o quien hace pedidos en Compras. */
    public static function canComplete(\App\Models\User $user): bool
    {
        return $user->canPerform('mantenimiento', 'servicios') || $user->canPerform('compras', 'pedidos');
    }

    public function complete(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        abort_unless(self::canComplete($request->user()), 403, 'No tienes permiso para complementar órdenes de servicio.');
        $data = $request->validate([
            'received_on' => ['required', 'date', 'after_or_equal:'.$serviceOrder->created_on->toDateString()],
            'invoice' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', Rule::in(array_keys(ServiceOrder::CURRENCIES))],
            'costs' => ['required', 'array'],
            'costs.*' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'done' => ['nullable', 'array'],
        ]);
        DB::transaction(function () use ($serviceOrder, $data) {
            foreach ($serviceOrder->activities as $activity) {
                $activity->update(['cost' => (float) ($data['costs'][$activity->id] ?? 0), 'done' => isset($data['done'][$activity->id])]);
            }
            $serviceOrder->update(['received_on' => $data['received_on'], 'invoice' => $data['invoice'] ?? null, 'currency' => $data['currency'],
                'total_cost' => $serviceOrder->activities()->sum('cost'), 'completed' => true]);
        });

        return back()->with('status', 'Orden '.$serviceOrder->folio.' complementada.');
    }

    public function destroy(ServiceOrder $serviceOrder): RedirectResponse
    {
        $serviceOrder->delete();

        return redirect()->route('service-orders.index')->with('status', 'Orden '.$serviceOrder->folio.' eliminada.');
    }

    public function print(ServiceOrder $serviceOrder): View
    {
        return view('service-orders.print', ['order' => $serviceOrder->load(['activities.vehicle', 'materials', 'supplier']), 'company' => config('compras.company')]);
    }

    /** Historial de servicios externos de un equipo. */
    public function equipment(Request $request, Vehicle $vehicle, \App\Services\PreventiveSchedule $schedule): View
    {
        $activities = $vehicle->serviceActivities()->with('serviceOrder')
            ->join('service_orders', 'service_orders.id', '=', 'service_order_activities.service_order_id')
            ->orderByDesc('service_orders.created_on')->select('service_order_activities.*')
            ->paginate(30)->withQueryString();

        return view('service-orders.equipment', [
            'vehicle' => $vehicle,
            'activities' => $activities,
            'totals' => $vehicle->serviceActivities()->join('service_orders', 'service_orders.id', '=', 'service_order_activities.service_order_id')
                ->select('service_orders.currency', DB::raw('SUM(service_order_activities.cost) AS amount'), DB::raw('COUNT(*) AS lines_count'))
                ->groupBy('service_orders.currency')->get(),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'servicios'),
            'preventive' => $schedule->rows(collect([$vehicle]))->first(),
            'plans' => \App\Models\MaintenancePlan::where('active', true)->orderBy('step')->get()->filter(fn ($plan) => $plan->appliesTo($vehicle))->values(),
            'readings' => $vehicle->meterReadings()->with('user:id,name')->latest('read_on')->latest('id')->limit(10)->get(),
            'services' => $vehicle->preventiveServices()->with(['plan:id,name', 'user:id,name'])->latest('done_on')->latest('id')->limit(15)->get(),
            'canPreventive' => $request->user()->canPerform('mantenimiento', 'preventivo'),
            'workOrders' => $vehicle->repairs()->with(['activities', 'parts', 'exits', 'mechanics.personnel'])->latest('started_at')->latest('id')->limit(10)->get(),
            'workOrderCount' => $vehicle->repairs()->count(),
            'canWorkOrders' => $request->user()->canPerform('mantenimiento', 'reparaciones'),
            'components' => $vehicle->components()->with('installs')->get()->each(function ($c) {
                $c->setAttribute('hours', $c->hours(ComponentController::readings($c->installs->pluck('vehicle_id')->unique())));
            }),
            'fluids' => $vehicle->fluidDispenses()->latest('dispensed_on')->latest('id')->limit(8)->get(),
            'fluidTotals' => $vehicle->fluidDispenses()->select('product', DB::raw('SUM(quantity) AS liters'))->groupBy('product')->orderByDesc('liters')->get(),
            'legacyLogs' => $vehicle->legacyMaintenanceLogs()->orderByDesc('done_on')->orderByDesc('id')->paginate(15, ['*'], 'sisad')->withQueryString(),
        ]);
    }

    private function formData(ServiceOrder $order): array
    {
        return [
            'order' => $order,
            'suppliers' => Supplier::where('active', true)->orderBy('business_name')->get(['id', 'business_name']),
            'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->get(['id', 'identifier', 'unit_name']),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'department' => ['required', Rule::in(array_keys(ServiceOrder::DEPARTMENTS))],
            'classification' => ['required', Rule::in(array_keys(ServiceOrder::CLASSIFICATIONS))],
            'created_on' => ['required', 'date'],
            'sent_on' => ['nullable', 'date'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'supplier_name' => ['required_without:supplier_id', 'nullable', 'string', 'max:200'],
            'requested_by' => ['nullable', 'string', 'max:120'],
            'authorized_by' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'activities' => ['required', 'array', 'min:1'],
            'activities.*.vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'activities.*.system' => ['nullable', 'string', 'max:120'],
            'activities.*.application' => ['nullable', 'string', 'max:120'],
            'activities.*.description' => ['nullable', 'string', 'max:2000'],
            'materials' => ['nullable', 'array'],
            'materials.*.description' => ['nullable', 'string', 'max:250'],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0.01', 'max:99999'],
        ]);
        $data['activities'] = array_values(array_filter($data['activities'], fn ($row) => filled($row['description'] ?? null)));
        if ($data['activities'] === []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['activities' => 'Describe al menos una actividad.']);
        }
        $supplier = isset($data['supplier_id']) ? Supplier::find($data['supplier_id']) : null;

        return [
            'order' => [
                'department' => $data['department'], 'classification' => $data['classification'], 'created_on' => $data['created_on'],
                'sent_on' => $data['sent_on'] ?? null, 'supplier_id' => $supplier?->id, 'supplier_name' => $supplier?->business_name ?? $data['supplier_name'],
                'requested_by' => $data['requested_by'] ?? null, 'authorized_by' => $data['authorized_by'] ?? null, 'notes' => $data['notes'] ?? null,
            ],
            'activities' => $data['activities'],
            'materials' => array_values(array_filter($data['materials'] ?? [], fn ($row) => filled($row['description'] ?? null))),
        ];
    }

    /** Reemplaza actividades y materiales; conserva el costo y estado de una actividad que sigue en la misma línea. */
    private function saveLines(ServiceOrder $order, array $data): void
    {
        $previous = $order->activities()->get()->keyBy('line');
        $codes = Vehicle::whereIn('id', array_filter(array_column($data['activities'], 'vehicle_id')))->pluck('identifier', 'id');
        $order->activities()->delete();
        foreach ($data['activities'] as $index => $row) {
            $old = $previous->get($index + 1);
            $order->activities()->create([
                'line' => $index + 1,
                'vehicle_id' => $row['vehicle_id'] ?? null,
                'equipment_code' => isset($row['vehicle_id']) ? $codes[$row['vehicle_id']] ?? null : null,
                'system' => $row['system'] ?? null,
                'application' => $row['application'] ?? null,
                'description' => $row['description'],
                'cost' => $old?->cost ?? 0,
                'done' => $old?->done ?? false,
            ]);
        }
        $order->materials()->delete();
        foreach ($data['materials'] as $row) {
            $order->materials()->create(['description' => $row['description'], 'quantity' => $row['quantity'] ?? 1]);
        }
        $order->update(['total_cost' => $order->activities()->sum('cost')]);
    }
}
