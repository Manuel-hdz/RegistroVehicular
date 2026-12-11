<?php

namespace App\Http\Controllers;

use App\Models\MaintenancePlan;
use App\Models\Mechanic;
use App\Models\Part;
use App\Models\Repair;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Órdenes de trabajo internas de mantenimiento (ruta y modelo conservan el nombre "reparaciones"). */
class RepairController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $repairs = Repair::with(['vehicle', 'parts', 'exits', 'mechanics.personnel', 'activities'])
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->integer('vehicle_id')))
            ->when(array_key_exists($request->string('status')->toString(), Repair::STATUSES), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when(array_key_exists($request->string('type')->toString(), Repair::TYPES), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('folio', 'like', "%{$search}%")
                ->orWhere('reported_issue', 'like', "%{$search}%")
                ->orWhereHas('activities', fn ($a) => $a->where('description', 'like', "%{$search}%"))))
            ->orderByRaw("CASE WHEN status = 'cerrada' THEN 1 ELSE 0 END")
            ->orderByDesc('started_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('repairs.index', [
            'repairs' => $repairs,
            'vehicles' => Vehicle::orderBy('identifier')->get(['id', 'identifier']),
            'openCount' => Repair::whereIn('status', Repair::OPEN)->count(),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'reparaciones'),
        ]);
    }

    public function create(Request $request): View
    {
        $repair = new Repair(['type' => 'correctivo', 'started_at' => now(), 'vehicle_id' => $request->integer('vehicle_id') ?: null]);

        return view('repairs.form', $this->formData($repair));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $repair = DB::transaction(function () use ($data, $request) {
            $started = Carbon::parse($data['started_at'] ?? now());
            $repair = Repair::create($this->attributes($data) + [
                'folio' => Repair::nextFolio($started), 'status' => 'abierta', 'user_id' => $request->user()->id,
            ]);
            $this->syncLines($repair, $data);

            return $repair;
        });

        return redirect()->route('repairs.show', $repair)->with('status', 'Orden de trabajo '.$repair->folio.' registrada.');
    }

    public function show(Repair $repair): View
    {
        return view('repairs.show', [
            'repair' => $repair->load(['vehicle', 'plan', 'user', 'activities', 'parts', 'exits.part:id,name,unit', 'mechanics.personnel', 'problem', 'cause', 'remedy', 'statusChanges.user:id,name', 'component']),
            'vehicleComponents' => \App\Models\Component::where('vehicle_id', $repair->vehicle_id)->orderBy('kind')->get(),
            'canEdit' => request()->user()->canPerform('mantenimiento', 'reparaciones'),
            'failureCodes' => \App\Models\FailureCode::where('active', true)->orderBy('name')->get()->groupBy('kind'),
        ]);
    }

    public function edit(Repair $repair): View
    {
        return view('repairs.form', $this->formData($repair->load(['activities', 'parts', 'mechanics'])));
    }

    public function update(Request $request, Repair $repair): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($repair, $data) {
            $repair->update($this->attributes($data));
            $this->syncLines($repair, $data);
        });

        return redirect()->route('repairs.show', $repair)->with('status', 'Orden de trabajo actualizada.');
    }

    /** Cierra la orden. Si es preventiva con gama y lectura, también registra el servicio en el tablero de preventivo. */
    public function close(Request $request, Repair $repair): RedirectResponse
    {
        abort_unless($repair->isOpen(), 422, 'La orden ya está cerrada.');
        $data = $request->validate([
            'finished_at' => ['required', 'date', 'before_or_equal:now'],
            'duration_hours' => ['required', 'numeric', 'min:0', 'max:9999'],
        ] + $this->failureRules($repair));
        if ($repair->activities()->doesntExist()) {
            return back()->withErrors(['activities' => 'Registra al menos una actividad realizada antes de cerrar la orden.']);
        }

        DB::transaction(function () use ($repair, $data, $request) {
            $repair->update(['status' => 'cerrada', 'finished_at' => $data['finished_at'], 'duration_hours' => $data['duration_hours']]
                + \Illuminate\Support\Arr::only($data, \App\Models\FailureCode::FIELDS));
            $repair->statusChanges()->create(['status' => 'cerrada', 'changed_at' => $data['finished_at'], 'user_id' => $request->user()->id]);
            if ($repair->type === 'preventivo' && $repair->maintenance_plan_id && $repair->meter_reading !== null) {
                $vehicle = $repair->vehicle;
                $doneOn = Carbon::parse($data['finished_at'])->toDateString();
                $vehicle->preventiveServices()->create(['maintenance_plan_id' => $repair->maintenance_plan_id, 'done_on' => $doneOn,
                    'reading' => $repair->meter_reading, 'notes' => 'Orden de trabajo '.$repair->folio, 'user_id' => $request->user()->id]);
                if ($repair->meter_reading > (float) ($vehicle->meterReadings()->max('reading') ?? -1)) {
                    $vehicle->meterReadings()->create(['read_on' => $doneOn, 'reading' => $repair->meter_reading,
                        'notes' => 'Orden de trabajo '.$repair->folio, 'user_id' => $request->user()->id]);
                }
            }
        });

        return back()->with('status', 'Orden de trabajo '.$repair->folio.' cerrada.');
    }

    /** Pasa una orden abierta a "esperando refacción" (con qué falta) o la regresa a "en proceso" cuando llega. */
    public function changeStatus(Request $request, Repair $repair): RedirectResponse
    {
        abort_unless($repair->isOpen(), 422, 'La orden ya está cerrada.');
        $data = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(array_diff(Repair::OPEN, [$repair->status]))],
            'notes' => ['nullable', 'required_if:status,'.Repair::WAITING, 'string', 'max:300'],
        ], ['notes.required_if' => 'Indica qué refacción falta (y su requisición, si ya se pidió).']);

        DB::transaction(function () use ($repair, $data, $request) {
            $repair->update(['status' => $data['status']]);
            $repair->statusChanges()->create(['status' => $data['status'], 'changed_at' => now(), 'notes' => $data['notes'] ?? null, 'user_id' => $request->user()->id]);
        });

        return redirect()->route('repairs.show', $repair)->with('status', 'Orden '.$repair->folio.': '.mb_strtolower(Repair::STATUSES[$data['status']]).'.');
    }

    /** Liga la orden con un componente mayor del equipo (o la desliga), para su historial y su costo. */
    public function assignComponent(Request $request, Repair $repair): RedirectResponse
    {
        $data = $request->validate(['component_id' => ['nullable', \Illuminate\Validation\Rule::exists('components', 'id')->where('vehicle_id', $repair->vehicle_id)]],
            ['component_id.exists' => 'El componente ya no está montado en '.$repair->vehicle?->identifier.'.']);
        $repair->update(['component_id' => $data['component_id'] ?? null]);

        return back()->with('status', $repair->component_id ? 'Orden ligada al componente.' : 'Orden desligada del componente.');
    }

    /** Clasificar o corregir la falla de una orden correctiva ya cerrada (también para las anteriores al catálogo). */
    public function classify(Request $request, Repair $repair): RedirectResponse
    {
        abort_unless($repair->type === 'correctivo', 422, 'Solo las órdenes correctivas llevan código de falla.');
        $repair->update($request->validate($this->failureRules($repair)));

        return redirect()->route('repairs.show', $repair)->with('status', 'Falla clasificada.');
    }

    /** Una correctiva se cierra con problema, causa y solución del catálogo activo. */
    private function failureRules(Repair $repair): array
    {
        if ($repair->type !== 'correctivo') {
            return [];
        }

        return collect(\App\Models\FailureCode::FIELDS)->mapWithKeys(fn ($field, $kind) => [$field => ['required',
            \Illuminate\Validation\Rule::exists('failure_codes', 'id')->where('kind', $kind)->where('active', true)]])->all();
    }

    public function print(Repair $repair): View
    {
        return view('repairs.print', [
            'repair' => $repair->load(['vehicle', 'plan.tasks', 'activities', 'parts', 'mechanics.personnel']),
            'company' => config('compras.company'),
        ]);
    }

    private function formData(Repair $repair): array
    {
        return [
            'repair' => $repair,
            'vehicles' => Vehicle::where('active', true)->orWhere('id', $repair->vehicle_id)->orderBy('identifier')->get(['id', 'identifier', 'unit_name', 'meter_type']),
            'plans' => MaintenancePlan::where('active', true)->orderBy('family')->orderBy('step')->get(['id', 'name', 'family', 'step']),
            'parts' => Part::where('active', true)->orderBy('name')->get(['id', 'name', 'unit_cost']),
            'mechanics' => Mechanic::with('personnel')->where('active', true)->orWhereIn('id', $repair->mechanics->pluck('id'))->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'type' => ['required', Rule::in(array_keys(Repair::TYPES))],
            'maintenance_plan_id' => ['nullable', 'required_if:type,preventivo', 'exists:maintenance_plans,id'],
            'started_at' => ['required', 'date'],
            'shift' => ['nullable', Rule::in(array_keys(Repair::SHIFTS))],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'reported_by' => ['nullable', 'string', 'max:120'],
            'reported_issue' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'activities' => ['array'],
            'activities.*.system' => ['nullable', 'string', 'max:120'],
            'activities.*.application' => ['nullable', 'string', 'max:120'],
            'activities.*.description' => ['nullable', 'string', 'max:1000'],
            'parts' => ['array'],
            'parts.*.id' => ['nullable', 'exists:parts,id'],
            'parts.*.qty' => ['nullable', 'integer', 'min:1'],
            'mechanics' => ['array'],
            'mechanics.*.id' => ['nullable', 'exists:mechanics,id'],
            'mechanics.*.hours' => ['nullable', 'numeric', 'min:0', 'max:999'],
        ], ['maintenance_plan_id.required_if' => 'Elige la gama del servicio preventivo.']);
        if ($data['type'] !== 'preventivo') {
            $data['maintenance_plan_id'] = null;
        }

        return $data;
    }

    private function attributes(array $data): array
    {
        return collect($data)->only(['vehicle_id', 'type', 'maintenance_plan_id', 'started_at', 'shift', 'meter_reading', 'reported_by',
            'reported_issue', 'notes'])->all();
    }

    private function syncLines(Repair $repair, array $data): void
    {
        $repair->activities()->delete();
        foreach ($data['activities'] ?? [] as $row) {
            if (filled($row['description'] ?? null)) {
                $repair->activities()->create($row);
            }
        }

        $parts = [];
        foreach ($data['parts'] ?? [] as $row) {
            if (! empty($row['id']) && ! empty($row['qty'])) {
                $parts[$row['id']] = ['quantity' => ($parts[$row['id']]['quantity'] ?? 0) + (int) $row['qty']];
            }
        }
        $repair->parts()->sync($parts);

        // Un mecánico que ya estaba conserva el costo por hora con que se registró.
        $previous = $repair->mechanics()->get()->mapWithKeys(fn ($m) => [$m->id => $m->pivot->hourly_cost]);
        $mechanics = [];
        foreach ($data['mechanics'] ?? [] as $row) {
            if (! empty($row['id']) && isset($row['hours']) && $row['hours'] !== '') {
                $mechanics[$row['id']] = ['hours' => ($mechanics[$row['id']]['hours'] ?? 0) + (float) $row['hours'],
                    'hourly_cost' => $previous[$row['id']] ?? Mechanic::with('personnel')->find($row['id'])->hourlyCost()];
            }
        }
        $repair->mechanics()->sync($mechanics);
    }
}
