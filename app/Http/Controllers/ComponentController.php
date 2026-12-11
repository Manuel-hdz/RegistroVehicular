<?php

namespace App\Http\Controllers;

use App\Models\Component;
use App\Models\MeterReading;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Componentes mayores: alta, montaje y desmontaje en equipos, horas acumuladas y vida útil. */
class ComponentController extends Controller
{
    public function index(Request $request): View
    {
        $kind = $request->string('tipo')->toString();
        $status = $request->string('estado')->toString();
        $search = trim($request->string('buscar')->toString());
        $tires = $request->routeIs('tires.*');
        $components = Component::with(['installs', 'vehicle:id,identifier,unit_name,meter_type'])
            ->when($tires, fn ($q) => $q->where('kind', Component::TIRE), fn ($q) => $q->where('kind', '!=', Component::TIRE))
            ->when(! $tires && array_key_exists($kind, Component::KINDS), fn ($q) => $q->where('kind', $kind))
            ->when(array_key_exists($status, Component::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('serial_number', 'like', "%{$search}%")->orWhere('make_model', 'like', "%{$search}%")
                ->orWhereHas('vehicle', fn ($v) => $v->where('identifier', 'like', "%{$search}%"))))
            ->orderBy('kind')->orderBy('serial_number')->get();
        $readings = self::readings($components->flatMap->installs->pluck('vehicle_id')->unique());
        $components->each(function (Component $c) use ($readings) {
            $c->setAttribute('hours', $c->hours($readings));
            $c->setAttribute('life', $c->lifeStatus($c->hours));
        });

        return view('components.index', [
            'components' => $components, 'kind' => $kind, 'status' => $status, 'search' => $search, 'tires' => $tires,
            // Costo por hora de las llantas que ya terminaron su vida (dadas de baja), por marca/modelo.
            'brands' => $tires ? $components->where('status', 'baja')->groupBy(fn ($c) => $c->make_model ?: 'Sin marca')->map(fn ($group) => [
                'count' => $group->count(), 'hours' => $group->avg('hours'),
                'costPerHour' => $group->whereNotNull('cost')->sum('hours') > 0 ? $group->whereNotNull('cost')->sum('cost') / $group->whereNotNull('cost')->sum('hours') : null,
            ])->sortBy(fn ($b) => $b['costPerHour'] ?? PHP_FLOAT_MAX) : collect(),
            'alerts' => $components->whereIn('life', ['vida_cumplida', 'proxima'])->where('status', '!=', 'baja')->sortByDesc(fn ($c) => $c->hours / $c->expected_life_hours),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'componentes'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('components.form', ['component' => new Component(['kind' => $request->query('tipo') === Component::TIRE ? Component::TIRE : 'motor'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $component = Component::create($this->validated($request) + ['status' => 'almacen']);

        return redirect()->route('components.show', $component)->with('status', ($component->isTire() ? 'Llanta registrada' : 'Componente registrado').'. Ya puedes montarlo en un equipo.');
    }

    public function show(Request $request, Component $component): View
    {
        $component->load(['installs.vehicle:id,identifier,unit_name,meter_type', 'installs.user:id,name', 'vehicle', 'repairs' => fn ($q) => $q->with(['parts', 'exits', 'mechanics.personnel', 'vehicle:id,identifier'])->latest('started_at')]);
        $readings = self::readings($component->installs->pluck('vehicle_id')->unique());
        $hours = $component->hours($readings);

        return view('components.show', [
            'component' => $component, 'hours' => $hours, 'life' => $component->lifeStatus($hours),
            'current' => $component->currentInstall(), 'readings' => $readings,
            'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->get(['id', 'identifier', 'unit_name']),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'componentes'),
        ]);
    }

    public function edit(Component $component): View
    {
        return view('components.form', ['component' => $component]);
    }

    public function update(Request $request, Component $component): RedirectResponse
    {
        $component->update($this->validated($request, $component));

        return redirect()->route('components.show', $component)->with('status', 'Componente actualizado.');
    }

    public function install(Request $request, Component $component): RedirectResponse
    {
        abort_if($component->vehicle_id || $component->status === 'baja', 422, 'El componente ya está montado o dado de baja.');
        $data = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where('active', true)],
            'position' => [Rule::requiredIf($component->isTire()), 'nullable', Rule::in(array_keys(Component::TIRE_POSITIONS))],
            'installed_on' => ['required', 'date', 'before_or_equal:today'],
            'install_reading' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if (! $component->isTire()) {
            $data['position'] = null;
        } elseif (\App\Models\ComponentInstall::where('vehicle_id', $data['vehicle_id'])->where('position', $data['position'])->whereNull('removed_on')->exists()) {
            throw ValidationException::withMessages(['position' => 'Ese equipo ya tiene una llanta montada en '.Component::TIRE_POSITIONS[$data['position']].'.']);
        }
        DB::transaction(function () use ($component, $data, $request) {
            $component->installs()->create($data + ['user_id' => $request->user()->id]);
            $component->update(['vehicle_id' => $data['vehicle_id'], 'status' => 'montado']);
        });

        return back()->with('status', 'Componente montado en '.Vehicle::find($data['vehicle_id'])->identifier.'.');
    }

    public function remove(Request $request, Component $component): RedirectResponse
    {
        $install = $component->installs()->whereNull('removed_on')->first();
        abort_unless($install, 422, 'El componente no está montado.');
        $data = $request->validate([
            'removed_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$install->installed_on->toDateString()],
            'remove_reading' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'remove_reason' => ['required', Rule::in(array_keys(Component::REMOVE_REASONS))],
            'status' => ['required', Rule::in(['almacen', 'reparacion', 'baja'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if (isset($data['remove_reading']) && $install->install_reading !== null && (float) $data['remove_reading'] < $install->install_reading) {
            throw ValidationException::withMessages(['remove_reading' => 'La lectura es menor que la del montaje ('.number_format($install->install_reading, 1).').']);
        }
        DB::transaction(function () use ($component, $install, $data) {
            $install->update(['removed_on' => $data['removed_on'], 'remove_reading' => $data['remove_reading'] ?? null, 'remove_reason' => $data['remove_reason'],
                'notes' => trim(($install->notes ? $install->notes.' · ' : '').($data['notes'] ?? '')) ?: null]);
            $component->update(['vehicle_id' => null, 'status' => $data['status']]);
        });

        return back()->with('status', 'Componente desmontado: '.mb_strtolower(Component::STATUSES[$data['status']]).'.');
    }

    /** Última lectura de cada equipo, para las horas del montaje vigente. */
    public static function readings($vehicleIds): array
    {
        return MeterReading::whereIn('vehicle_id', $vehicleIds)->groupBy('vehicle_id')->selectRaw('vehicle_id, MAX(reading) AS reading')
            ->pluck('reading', 'vehicle_id')->map(fn ($r) => (float) $r)->all();
    }

    private function validated(Request $request, ?Component $component = null): array
    {
        return $request->validate([
            'kind' => ['required', Rule::in(array_keys(Component::KINDS))],
            'serial_number' => ['required', 'string', 'max:100', Rule::unique('components', 'serial_number')->ignore($component?->id)],
            'make_model' => ['nullable', 'string', 'max:150'],
            'initial_hours' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'expected_life_hours' => ['nullable', 'numeric', 'min:1', 'max:9999999'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
