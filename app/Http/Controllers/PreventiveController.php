<?php

namespace App\Http\Controllers;

use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\PreventiveService;
use App\Models\Vehicle;
use App\Services\PreventiveSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Mantenimiento preventivo: lecturas de horómetro/odómetro, servicios hechos y qué equipos ya les toca. */
class PreventiveController extends Controller
{
    public function index(Request $request, PreventiveSchedule $schedule): View
    {
        $area = (string) $request->query('area', '');
        $status = (string) $request->query('estado', '');
        $search = trim((string) $request->query('buscar', ''));

        $vehicles = Vehicle::where('active', true)
            ->when($area !== '', fn ($q) => $q->where('area', 'like', $area.'%'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('identifier', 'like', "%{$search}%")->orWhere('unit_name', 'like', "%{$search}%")
                ->orWhere('family', 'like', "%{$search}%")))
            ->orderBy('identifier')->get(['id', 'identifier', 'unit_name', 'area', 'family', 'meter_type']);
        $rows = $schedule->rows($vehicles);
        $counts = $rows->countBy('status');
        $order = array_flip(array_keys(PreventiveSchedule::STATUSES));

        return view('preventive.index', [
            'rows' => $rows->when($status !== '', fn ($c) => $c->where('status', $status))
                ->sortBy(fn ($row) => [$order[$row['status']], $row['remaining'] ?? 0])->values(),
            'counts' => $counts, 'area' => $area, 'status' => $status, 'search' => $search,
            'withoutPlan' => $vehicles->count() - $rows->count(),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'preventivo'),
        ]);
    }

    /** Captura de varias lecturas a la vez, desde la tabla de preventivo. */
    public function storeReadings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'read_on' => ['required', 'date', 'before_or_equal:today'],
            'readings' => ['required', 'array'],
            'readings.*' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);
        $readings = array_filter($data['readings'], fn ($value) => $value !== null && $value !== '');
        if ($readings === []) {
            throw ValidationException::withMessages(['readings' => 'Escribe al menos una lectura.']);
        }
        $vehicles = Vehicle::whereIn('id', array_keys($readings))->pluck('identifier', 'id');
        $max = MeterReading::whereIn('vehicle_id', array_keys($readings))->groupBy('vehicle_id')->selectRaw('vehicle_id, MAX(reading) AS reading')->pluck('reading', 'vehicle_id');
        $errors = [];
        foreach ($readings as $id => $value) {
            if (! $vehicles->has($id)) {
                $errors["readings.$id"] = 'Equipo no encontrado.';
            } elseif (isset($max[$id]) && (float) $value < (float) $max[$id]) {
                $errors["readings.$id"] = $vehicles[$id].': la lectura es menor que la última ('.number_format((float) $max[$id], 1).').';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        DB::transaction(function () use ($readings, $data, $request) {
            foreach ($readings as $id => $value) {
                MeterReading::create(['vehicle_id' => $id, 'read_on' => $data['read_on'], 'reading' => $value, 'user_id' => $request->user()->id]);
            }
        });

        return back()->with('status', count($readings).' lectura(s) guardada(s).');
    }

    public function storeReading(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate([
            'read_on' => ['required', 'date', 'before_or_equal:today'],
            'reading' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);
        $last = $vehicle->meterReadings()->max('reading');
        if ($last !== null && (float) $data['reading'] < (float) $last) {
            throw ValidationException::withMessages(['reading' => 'La lectura es menor que la última ('.number_format((float) $last, 1).'). Si se cambió el medidor, borra las lecturas anteriores.']);
        }
        $vehicle->meterReadings()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('status', 'Lectura guardada.');
    }

    public function destroyReading(Vehicle $vehicle, MeterReading $reading): RedirectResponse
    {
        abort_unless($reading->vehicle_id === $vehicle->id, 404);
        $reading->delete();

        return back()->with('status', 'Lectura eliminada.');
    }

    /** Registrar un servicio preventivo hecho. Si su lectura es mayor que la última, también queda como lectura. */
    public function storeService(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate([
            'maintenance_plan_id' => ['nullable', 'exists:maintenance_plans,id'],
            'done_on' => ['required', 'date', 'before_or_equal:today'],
            'reading' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($vehicle, $data, $request) {
            $vehicle->preventiveServices()->create($data + ['user_id' => $request->user()->id]);
            if ((float) $data['reading'] > (float) ($vehicle->meterReadings()->max('reading') ?? -1)) {
                $vehicle->meterReadings()->create(['read_on' => $data['done_on'], 'reading' => $data['reading'], 'notes' => 'Servicio preventivo',
                    'user_id' => $request->user()->id]);
            }
        });

        return back()->with('status', 'Servicio preventivo registrado.');
    }

    public function destroyService(Vehicle $vehicle, PreventiveService $service): RedirectResponse
    {
        abort_unless($service->vehicle_id === $vehicle->id, 404);
        $service->delete();

        return back()->with('status', 'Servicio eliminado.');
    }

    /** Hoja de trabajo imprimible de una gama para un equipo. */
    public function sheet(Request $request, Vehicle $vehicle, MaintenancePlan $plan): View
    {
        return view('preventive.sheet', [
            'vehicle' => $vehicle, 'plan' => $plan->load('tasks'), 'company' => config('compras.company'),
            'reading' => $vehicle->meterReadings()->max('reading'), 'next' => $request->integer('a') ?: null,
        ]);
    }
}
