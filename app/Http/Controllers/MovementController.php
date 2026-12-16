<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\MeterReading;
use App\Models\Movement;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MovementController extends Controller
{
    public function index(): View
    {
        $open = Movement::with(['vehicle', 'driver'])
            ->where('status', 'open')
            ->orderByDesc('departed_at')
            ->get();

        $recentClosed = Movement::with(['vehicle', 'driver', 'repair:id,folio'])
            ->where('status', 'closed')
            ->orderByDesc('arrived_at')
            ->limit(50)
            ->get();

        return view('movements.index', compact('open', 'recentClosed'));
    }

    public function create(): View
    {
        $vehicles = Vehicle::where('active', true)->orderBy('identifier')->orderBy('plate')->get();
        $drivers = Driver::where('active', true)->orderBy('name')->get();
        $lastOdometers = $this->lastOdometers($vehicles->pluck('id')->all());

        return view('movements.create', compact('vehicles', 'drivers', 'lastOdometers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_id' => ['required', 'exists:drivers,id'],
            'odometer_out' => ['required', 'integer', 'min:0'],
            // combustible vía medida fraccional
            'fuel_out_base' => ['required', 'in:reserve,1/4,1/2,3/4,1'],
            'fuel_out_dir' => ['required_unless:fuel_out_base,reserve', 'in:below,exact,above', 'nullable'],
            'departed_at' => ['required', 'date'],
            'destination' => ['nullable', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:255'],
            'authorized_by' => [\Illuminate\Validation\Rule::requiredIf(fn () => $request->filled('departed_at') && strtotime($request->input('departed_at'))
                && Movement::isOffHours(\Illuminate\Support\Carbon::parse($request->input('departed_at')))), 'nullable', 'string', 'max:150'],
            'notes_out' => ['nullable', 'string'],
            'issues_out' => ['nullable', 'array'],
            'issues_out.*' => [\Illuminate\Validation\Rule::in(array_keys(Movement::INSPECTION_ITEMS))],
            'photo_out' => ['nullable', 'image', 'max:8192'],
        ], ['photo_out.max' => 'La foto pesa más de 8 MB.', 'purpose.required' => 'Anota el motivo del viaje.',
            'authorized_by.required' => 'Fuera del horario ('.Movement::WORK_HOURS[0].':00 a '.Movement::WORK_HOURS[1].':00) anota quién autorizó la salida.']);
        // Solo salidas nuevas: corregir un movimiento viejo (edit) no se bloquea si la licencia venció después.
        $driver = Driver::find($data['driver_id']);
        if (! $driver->active) {
            return back()->withInput()->withErrors(['driver_id' => 'El conductor no está activo.']);
        }
        if ($driver->license_expires_at?->lt(\Illuminate\Support\Carbon::parse($data['departed_at'])->startOfDay())) {
            return back()->withInput()->withErrors(['driver_id' => 'La licencia de '.$driver->name.' venció el '.$driver->license_expires_at->format('d/m/Y').'. Actualízala en Personal o Conductores.']);
        }
        $vehicle = Vehicle::find($data['vehicle_id']);
        if ($vehicle->insurance_expires_at?->lt(\Illuminate\Support\Carbon::parse($data['departed_at'])->startOfDay())) {
            return back()->withInput()->withErrors(['vehicle_id' => 'La póliza de seguro de '.$vehicle->identifier.' venció el '.$vehicle->insurance_expires_at->format('d/m/Y').'. Actualízala en Vehículos.']);
        }
        if (Movement::where('vehicle_id', $vehicle->id)->where('status', 'open')->exists()) {
            return back()->withInput()->withErrors(['vehicle_id' => $vehicle->identifier.' ya está fuera; registra primero su entrada.']);
        }
        if ($vehicle->availability === 'unavailable') {
            return back()->withInput()->withErrors(['vehicle_id' => $vehicle->identifier.' no está disponible'.($vehicle->maintenance_note ? ': '.$vehicle->maintenance_note : '.').' Mantenimiento debe liberarla.']);
        }
        if ($trip = Movement::with('vehicle:id,identifier')->where('driver_id', $driver->id)->where('status', 'open')->first()) {
            return back()->withInput()->withErrors(['driver_id' => $driver->name.' ya va en '.$trip->vehicle?->identifier.'; registra primero esa entrada.']);
        }
        $lastReading = $this->lastOdometers([$vehicle->id])[$vehicle->id] ?? null;
        if ($lastReading !== null && $data['odometer_out'] < $lastReading) {
            return back()->withInput()->withErrors(['odometer_out' => 'El odómetro no puede ser menor a la última lectura de '.$vehicle->identifier.': '.number_format($lastReading).' km.']);
        }

        if ($data['fuel_out_base'] === 'reserve' && empty($data['fuel_out_dir'])) {
            $data['fuel_out_dir'] = 'exact';
        }
        $data['fuel_out'] = $this->fuelToPercent($data['fuel_out_base'], $data['fuel_out_dir']);
        unset($data['fuel_out_base'], $data['fuel_out_dir']);

        $data['issues_out'] = array_values($data['issues_out'] ?? []);
        $data['photo_out_path'] = $request->file('photo_out')?->store('movements/photos', 'local');
        unset($data['photo_out']);
        $data['guard_out_id'] = $this->resolveGuardUserId();
        $data['status'] = 'open';
        $data['out_recorded_at'] = now();

        try {
            $movement = Movement::create($data);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1452) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'vehicle_id' => 'No se pudo registrar la salida por una relación inválida de unidad o conductor. Actualiza la base de datos y vuelve a intentar.',
                    ]);
            }

            throw $exception;
        }

        $late = $movement->lateCapture('out');

        return redirect()->route('movements.index')->with('status', 'Salida registrada.'.($late ? ' Quedó marcada como capturada '.$late.' después de la hora de salida.' : ''));
    }

    public function checkinForm(Movement $movement): View
    {
        abort_unless($movement->status === 'open', 404);
        return view('movements.checkin', compact('movement'));
    }

    public function checkin(Request $request, Movement $movement): RedirectResponse
    {
        abort_unless($movement->status === 'open', 404);

        $data = $request->validate([
            'odometer_in' => ['required', 'integer', 'min:' . $movement->odometer_out],
            'fuel_in_base' => ['required', 'in:reserve,1/4,1/2,3/4,1'],
            'fuel_in_dir' => ['required_unless:fuel_in_base,reserve', 'in:below,exact,above', 'nullable'],
            'arrived_at' => ['required', 'date', 'after_or_equal:' . $movement->departed_at],
            'notes_in' => ['nullable', 'string'],
            'issues_in' => ['nullable', 'array'],
            'issues_in.*' => [\Illuminate\Validation\Rule::in(array_keys(Movement::INSPECTION_ITEMS))],
            'photo_in' => ['nullable', 'image', 'max:8192'],
        ], ['photo_in.max' => 'La foto pesa más de 8 MB.']);

        if ($data['fuel_in_base'] === 'reserve' && empty($data['fuel_in_dir'])) {
            $data['fuel_in_dir'] = 'exact';
        }
        $data['fuel_in'] = $this->fuelToPercent($data['fuel_in_base'], $data['fuel_in_dir']);
        unset($data['fuel_in_base'], $data['fuel_in_dir']);

        $data['issues_in'] = array_values($data['issues_in'] ?? []);
        $data['photo_in_path'] = $request->file('photo_in')?->store('movements/photos', 'local');
        unset($data['photo_in']);
        $data['guard_in_id'] = $this->resolveGuardUserId();
        $data['status'] = 'closed';
        $data['in_recorded_at'] = now();

        DB::transaction(function () use ($movement, $data) {
            $movement->update($data);
            // El odómetro de la entrada es la lectura de la unidad para el preventivo por km.
            if ($movement->vehicle?->meter_type !== 'horas') {
                MeterReading::create(['vehicle_id' => $movement->vehicle_id, 'read_on' => $movement->arrived_at->toDateString(),
                    'reading' => $movement->odometer_in, 'notes' => 'Entrada de vehículo (vigilancia)', 'user_id' => Auth::id()]);
            }
            // Daño nuevo: se avisa a Mantenimiento con una orden de trabajo correctiva.
            if ($new = $movement->newIssues()) {
                $labels = array_map(fn ($k) => Movement::INSPECTION_ITEMS[$k], $new);
                $repair = \App\Models\Repair::create(['folio' => \App\Models\Repair::nextFolio(now()), 'vehicle_id' => $movement->vehicle_id, 'type' => 'correctivo',
                    'status' => 'abierta', 'started_at' => now(), 'meter_reading' => $movement->odometer_in, 'reported_by' => 'Vigilancia — conductor '.$movement->driver?->name,
                    'reported_issue' => 'Regresó del viaje del '.$movement->departed_at->format('d/m/Y H:i').' con: '.implode(', ', $labels).($movement->notes_in ? '. Notas: '.$movement->notes_in : ''),
                    'user_id' => Auth::id()]);
                foreach ($labels as $label) {
                    $repair->activities()->create(['description' => 'Revisar: '.$label]);
                }
                $movement->update(['repair_id' => $repair->id]);
            }
        });

        $late = $movement->lateCapture('in');

        return redirect()->route('movements.index')->with('status', 'Entrada registrada.'.($late ? ' Quedó marcada como capturada '.$late.' después de la hora de entrada.' : '').($movement->repair
            ? ' Regresó con anomalías que no tenía al salir: '.implode(', ', array_map(fn ($k) => Movement::INSPECTION_ITEMS[$k], $movement->newIssues()))
                .'. Se avisó a Mantenimiento con la orden '.$movement->repair->folio.'.' : ''));
    }

    /** Hoja de entrega de turno de vigilancia: salidas y entradas del turno y unidades que siguen fuera. */
    public function shiftReport(Request $request): View
    {
        [$defaultDate, $defaultShift] = Movement::currentShift(now());
        $data = $request->validate([
            'fecha' => ['nullable', 'date'],
            'turno' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Movement::GUARD_SHIFTS))],
            'mios' => ['nullable', 'boolean'],
        ]);
        $date = isset($data['fecha']) ? \Illuminate\Support\Carbon::parse($data['fecha'])->startOfDay() : $defaultDate;
        $shift = $data['turno'] ?? $defaultShift;
        [$start, $end] = Movement::shiftRange($date, $shift);
        $mine = (bool) ($data['mios'] ?? false);
        $userId = Auth::id();

        $movements = Movement::with(['vehicle:id,identifier,plate', 'driver:id,name', 'guardOut:id,name', 'guardIn:id,name'])
            ->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->whereBetween('departed_at', [$start, $end])->orWhereBetween('arrived_at', [$start, $end]))
            ->when($mine, fn ($q) => $q->where(fn ($q) => $q->where('guard_out_id', $userId)->orWhere('guard_in_id', $userId)))
            ->orderBy('departed_at')
            ->get();

        // Lo que se entrega al siguiente turno: unidades que salieron antes del cierre y no habían regresado.
        $stillOut = Movement::with(['vehicle:id,identifier,plate', 'driver:id,name'])
            ->where('status', '!=', 'cancelled')
            ->where('departed_at', '<=', $end)
            ->where(fn ($q) => $q->whereNull('arrived_at')->orWhere('arrived_at', '>', $end))
            ->orderBy('departed_at')
            ->get();

        return view('movements.shift-report', [
            'movements' => $movements,
            'stillOut' => $stillOut,
            'start' => $start,
            'end' => $end,
            'date' => $date,
            'shift' => $shift,
            'mine' => $mine,
            'departures' => $movements->filter(fn ($m) => $m->departed_at->between($start, $end))->count(),
            'arrivals' => $movements->filter(fn ($m) => $m->arrived_at?->between($start, $end))->count(),
            'company' => config('compras.company'),
        ]);
    }

    public function photo(Movement $movement, string $side)
    {
        $path = $side === 'salida' ? $movement->photo_out_path : ($side === 'entrada' ? $movement->photo_in_path : null);
        abort_unless($path && \Illuminate\Support\Facades\Storage::disk('local')->exists($path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($path);
    }

    // Solo SuperAdmin
    public function edit(Movement $movement): View
    {
        if (!Auth::user() || Auth::user()->role !== 'superadmin') {
            abort(403);
        }
        $vehicles = Vehicle::orderBy('identifier')->orderBy('plate')->get();
        $drivers = Driver::orderBy('name')->get();
        return view('movements.edit', compact('movement','vehicles','drivers'));
    }

    public function update(Request $request, Movement $movement): RedirectResponse
    {
        if (!Auth::user() || Auth::user()->role !== 'superadmin') {
            abort(403);
        }
        $data = $request->validate([
            'vehicle_id' => ['required','exists:vehicles,id'],
            'driver_id' => ['required','exists:drivers,id'],
            'odometer_out' => ['required','integer','min:0'],
            'fuel_out' => ['nullable','integer','min:0','max:100'],
            'fuel_out_base' => ['nullable','in:reserve,1/4,1/2,3/4,1'],
            'fuel_out_dir' => ['nullable','in:below,exact,above'],
            'departed_at' => ['required','date'],
            'destination' => ['nullable','string','max:255'],
            'notes_out' => ['nullable','string'],
            'odometer_in' => ['nullable','integer','min:0'],
            'fuel_in' => ['nullable','integer','min:0','max:100'],
            'fuel_in_base' => ['nullable','in:reserve,1/4,1/2,3/4,1'],
            'fuel_in_dir' => ['nullable','in:below,exact,above'],
            'arrived_at' => ['nullable','date'],
            'notes_in' => ['nullable','string'],
            'status' => ['required','string'],
        ]);
        if (!empty($data['fuel_out_base']) && (!empty($data['fuel_out_dir']) || $data['fuel_out_base'] === 'reserve')) {
            $data['fuel_out'] = $this->fuelToPercent($data['fuel_out_base'], $data['fuel_out_dir'] ?? 'exact');
        }
        unset($data['fuel_out_base'], $data['fuel_out_dir']);

        if (!empty($data['fuel_in_base']) && (!empty($data['fuel_in_dir']) || $data['fuel_in_base'] === 'reserve')) {
            $data['fuel_in'] = $this->fuelToPercent($data['fuel_in_base'], $data['fuel_in_dir'] ?? 'exact');
        }
        unset($data['fuel_in_base'], $data['fuel_in_dir']);

        try {
            $movement->update($data);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1452) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'vehicle_id' => 'No se pudo actualizar el movimiento por una relación inválida de unidad o conductor.',
                    ]);
            }

            throw $exception;
        }

        return redirect()->route('movements.index')->with('status', 'Movimiento actualizado.');
    }

    public function cancel(Movement $movement): RedirectResponse
    {
        if (!Auth::user() || Auth::user()->role !== 'superadmin') {
            abort(403);
        }
        if ($movement->status !== 'open') {
            return back()->withErrors(['status' => 'Solo se pueden cancelar salidas abiertas.']);
        }
        $movement->update(['status' => 'cancelled']);
        return redirect()->route('movements.index')->with('status', 'Salida cancelada.');
    }
    private function fuelToPercent(string $base, string $dir): int
    {
        $map = [
            'reserve' => 5,
            '1/4' => 25,
            '1/2' => 50,
            '3/4' => 75,
            '1' => 100,
        ];
        $pct = $map[$base] ?? 50;
        $delta = 10; // ajuste aproximado
        if ($base !== 'reserve') {
            if ($dir === 'above') {
                $pct = min(100, $pct + $delta);
            } elseif ($dir === 'below') {
                $pct = max(0, $pct - $delta);
            }
        }
        return (int) $pct;
    }

    /** Último kilometraje por unidad: el mayor entre sus movimientos y sus lecturas del preventivo (solo unidades por km). */
    private function lastOdometers(array $vehicleIds): array
    {
        $fromMovements = Movement::whereIn('vehicle_id', $vehicleIds)->groupBy('vehicle_id')
            ->selectRaw('vehicle_id, MAX(COALESCE(odometer_in, odometer_out)) AS reading')->pluck('reading', 'vehicle_id');
        $fromReadings = MeterReading::whereIn('meter_readings.vehicle_id', $vehicleIds)
            ->join('vehicles', 'vehicles.id', '=', 'meter_readings.vehicle_id')
            ->where(fn ($q) => $q->whereNull('vehicles.meter_type')->orWhere('vehicles.meter_type', '!=', 'horas'))
            ->groupBy('meter_readings.vehicle_id')->selectRaw('meter_readings.vehicle_id, MAX(meter_readings.reading) AS reading')
            ->pluck('reading', 'vehicle_id');

        $last = [];
        foreach ($fromMovements->union($fromReadings)->keys() as $id) {
            $last[$id] = (int) max($fromMovements[$id] ?? 0, $fromReadings[$id] ?? 0);
        }

        return $last;
    }

    private function resolveGuardUserId(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        // Los usuarios operativos pueden registrar salidas sin quedar como guardia en la FK.
        if ($user->role === 'user' && ! $user->isGuard()) {
            return null;
        }

        return User::query()->whereKey($user->id)->exists() ? (int) $user->id : null;
    }
}
