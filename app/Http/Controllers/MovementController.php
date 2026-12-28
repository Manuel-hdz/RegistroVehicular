<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use App\Models\Driver;
use App\Models\MeterReading;
use App\Models\Movement;
use App\Models\MovementPhoto;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleArrival;
use App\Models\VehicleArrivalPhoto;
use App\Support\FindingAlert;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MovementController extends Controller
{
    public function index(): View
    {
        $open = Movement::with(['vehicle', 'driver'])
            ->where('status', 'open')
            ->orderByDesc('departed_at')
            ->get();

        $recentClosed = Movement::with(['vehicle', 'driver', 'repair:id,folio', 'photos'])
            ->where('status', 'closed')
            ->orderByDesc('arrived_at')
            ->limit(50)
            ->get();

        $visitsInside = VehicleArrival::inside()->with('photos')->orderByDesc('arrived_at')->get();
        $recentArrivals = VehicleArrival::with(['vehicle:id,identifier,plate', 'originCostCenter:id,name', 'photos'])
            ->whereKeyNot($visitsInside->modelKeys())
            ->orderByDesc('arrived_at')
            ->limit(50)
            ->get();

        return view('movements.index', compact('open', 'recentClosed', 'visitsInside', 'recentArrivals'));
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
            'no_pass' => ['nullable', 'boolean'],
            'material_without_pass' => ['exclude_unless:no_pass,1', 'required', 'string', 'max:255'],
        ] + $this->photoRules(self::DEPARTURE_FIELDS), $this->photoMessages() + ['purpose.required' => 'Anota el motivo del viaje.',
            'material_without_pass.required' => 'Anota qué material sale sin pase.',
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
        unset($data['photos_out'], $data['photos_pass'], $data['no_pass']);
        $data['guard_out_id'] = $this->resolveGuardUserId();
        $data['status'] = 'open';
        $data['out_recorded_at'] = now();

        try {
            $movement = $this->savePhotos($request, self::DEPARTURE_FIELDS, function () use ($data) {
                return Movement::create($data);
            });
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

        $unit = (string) ($vehicle->identifier ?: $vehicle->plate);
        $rows = [
            'Conductor' => $driver->name, 'Salida' => $movement->departed_at->format('d/m/Y H:i'), 'Destino' => $movement->destination,
            'Motivo' => $movement->purpose, 'Autorizó' => $movement->authorized_by, 'Notas' => $movement->notes_out, 'Registró' => Auth::user()?->name,
        ];
        $links = $movement->photosOf(MovementPhoto::DEPARTURE)->mapWithKeys(fn ($photo, $i) => ['Ver foto '.($i + 1) => route('movements.photos.show', [$movement, $photo])])->all();
        FindingAlert::vehicle('salida', $unit, $movement->issues_out ?? [], $rows, $links);
        if ($movement->material_without_pass) {
            FindingAlert::send(FindingAlert::MATERIAL, 'Material sin pase de salida en '.$unit, ['Unidad' => $unit, 'Material' => $movement->material_without_pass] + $rows,
                $links + ['Ver Movimientos' => route('movements.index')]);
        }

        $late = $movement->lateCapture('out');

        return redirect()->route('movements.index')->with('status', 'Salida registrada.'.($movement->material_without_pass ? ' Quedó marcada con material sin pase.' : '').($late ? ' Quedó marcada como capturada '.$late.' después de la hora de salida.' : ''));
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
        ] + $this->photoRules(self::ARRIVAL_FIELDS), $this->photoMessages());

        if ($data['fuel_in_base'] === 'reserve' && empty($data['fuel_in_dir'])) {
            $data['fuel_in_dir'] = 'exact';
        }
        $data['fuel_in'] = $this->fuelToPercent($data['fuel_in_base'], $data['fuel_in_dir']);
        unset($data['fuel_in_base'], $data['fuel_in_dir']);

        $data['issues_in'] = array_values($data['issues_in'] ?? []);
        unset($data['photos_in']);
        $data['guard_in_id'] = $this->resolveGuardUserId();
        $data['status'] = 'closed';
        $data['in_recorded_at'] = now();

        $this->savePhotos($request, self::ARRIVAL_FIELDS, function () use ($movement, $data) {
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

            return $movement;
        });

        FindingAlert::vehicle('regreso', (string) ($movement->vehicle?->identifier ?: $movement->vehicle?->plate), $movement->newIssues(), [
            'Conductor' => $movement->driver?->name, 'Salida' => $movement->departed_at->format('d/m/Y H:i'), 'Regreso' => $movement->arrived_at->format('d/m/Y H:i'),
            'Destino' => $movement->destination, 'Orden de trabajo' => $movement->repair?->folio, 'Notas' => $movement->notes_in, 'Registró' => Auth::user()?->name,
        ], $movement->photosOf(MovementPhoto::ARRIVAL)->mapWithKeys(fn ($photo, $i) => ['Ver foto de entrada '.($i + 1) => route('movements.photos.show', [$movement, $photo])])->all());

        $late = $movement->lateCapture('in');

        return redirect()->route('movements.index')->with('status', 'Entrada registrada.'.($late ? ' Quedó marcada como capturada '.$late.' después de la hora de entrada.' : '').($movement->repair
            ? ' Regresó con anomalías que no tenía al salir: '.implode(', ', array_map(fn ($k) => Movement::INSPECTION_ITEMS[$k], $movement->newIssues()))
                .'. Se avisó a Mantenimiento con la orden '.$movement->repair->folio.'.' : ''));
    }

    /** Entrada de un vehículo que no salió de aquí: visita o unidad propia que llega de otro centro de costos. */
    public function arrivalForm(Request $request): View
    {
        $kind = $request->query('tipo') === VehicleArrival::OWN ? VehicleArrival::OWN : VehicleArrival::VISIT;

        return view('movements.arrival', ['kind' => $kind] + ($kind === VehicleArrival::OWN ? [
            'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->orderBy('plate')->get(['id', 'identifier', 'plate']),
            'drivers' => Driver::where('active', true)->orderBy('name')->pluck('name'),
            'costCenters' => CostCenter::where('active', true)->orderBy('name')->get(['id', 'name']),
        ] : []));
    }

    public function storeArrival(Request $request): RedirectResponse
    {
        $request->merge(['plate' => mb_strtoupper(trim((string) $request->input('plate')))]);
        $isVisit = $request->input('kind') === VehicleArrival::VISIT;
        $data = $request->validate([
            'kind' => ['required', \Illuminate\Validation\Rule::in(array_keys(VehicleArrival::KINDS))],
            'driver_name' => ['required', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'max:255'],
            'arrived_at' => ['required', 'date', 'before_or_equal:'.now()->addMinutes(5)],
        ] + $this->photoRules(self::ARRIVAL_FIELDS) + ($isVisit ? [
            'company' => ['required', 'string', 'max:150'],
            'plate' => ['required', 'string', 'max:20'],
            'vehicle_description' => ['nullable', 'string', 'max:150'],
            'visiting' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] : [
            'vehicle_id' => ['required', \Illuminate\Validation\Rule::exists('vehicles', 'id')->where('active', true)],
            'origin_cost_center_id' => ['nullable', 'exists:cost_centers,id'],
            'notes' => ['required_without:origin_cost_center_id', 'nullable', 'string', 'max:2000'],
            'odometer_in' => ['required', 'integer', 'min:0'],
            'fuel_in_base' => ['required', 'in:reserve,1/4,1/2,3/4,1'],
            'fuel_in_dir' => ['nullable', 'in:below,exact,above'],
            'issues_in' => ['nullable', 'array'],
            'issues_in.*' => [\Illuminate\Validation\Rule::in(array_keys(Movement::INSPECTION_ITEMS))],
        ]), [
            'company.required' => 'Anota la empresa o proveedor.', 'plate.required' => 'Anota las placas.', 'visiting.required' => 'Anota a quién visita.',
            'driver_name.required' => 'Anota el conductor.', 'purpose.required' => 'Anota el motivo.', 'vehicle_id.required' => 'Elige la unidad de la lista.',
            'notes.required_without' => 'Elige el centro de costos de donde viene o anota el lugar en Notas.',
            'arrived_at.before_or_equal' => 'La hora de entrada no puede ser futura.',
        ] + $this->photoMessages());

        if ($isVisit) {
            if (VehicleArrival::inside()->where('plate', $data['plate'])->exists()) {
                return back()->withInput()->withErrors(['plate' => 'El vehículo '.$data['plate'].' ya está dentro; registra primero su salida.']);
            }
        } else {
            $vehicle = Vehicle::find($data['vehicle_id']);
            if (Movement::where('vehicle_id', $vehicle->id)->where('status', 'open')->exists()) {
                return back()->withInput()->withErrors(['vehicle_id' => $vehicle->identifier.' tiene una salida abierta; usa «Registrar entrada» en Movimientos.']);
            }
            $lastReading = $this->lastOdometers([$vehicle->id])[$vehicle->id] ?? null;
            if ($lastReading !== null && $data['odometer_in'] < $lastReading) {
                return back()->withInput()->withErrors(['odometer_in' => 'El odómetro no puede ser menor a la última lectura de '.$vehicle->identifier.': '.number_format($lastReading).' km.']);
            }
            $data['fuel_in'] = $this->fuelToPercent($data['fuel_in_base'], $data['fuel_in_dir'] ?? 'exact');
            $data['issues_in'] = array_values($data['issues_in'] ?? []);
        }
        unset($data['fuel_in_base'], $data['fuel_in_dir'], $data['photos_in']);
        $data['guard_in_id'] = $this->resolveGuardUserId();
        $data['in_recorded_at'] = now();

        $arrival = $this->savePhotos($request, self::ARRIVAL_FIELDS, function () use ($data, $isVisit) {
            $arrival = VehicleArrival::create($data);
            // Igual que en una entrada normal: el odómetro es la lectura de la unidad para el preventivo por km.
            if (! $isVisit && $arrival->vehicle->meter_type !== 'horas') {
                MeterReading::create(['vehicle_id' => $arrival->vehicle_id, 'read_on' => $arrival->arrived_at->toDateString(),
                    'reading' => $arrival->odometer_in, 'notes' => 'Entrada de otro centro de costos (vigilancia)', 'user_id' => Auth::id()]);
            }

            return $arrival;
        });

        FindingAlert::vehicle('entrada', $arrival->vehicleLabel(), $arrival->issues_in ?? [], [
            'Viene de' => $arrival->originLabel(), 'Conductor' => $arrival->driver_name, 'Entrada' => $arrival->arrived_at->format('d/m/Y H:i'),
            'Motivo' => $arrival->purpose, 'Notas' => $arrival->notes, 'Registró' => Auth::user()?->name,
        ], $arrival->photos->mapWithKeys(fn ($photo, $i) => ['Ver foto de entrada '.($i + 1) => route('vehicle-arrivals.photos.show', [$arrival, $photo])])->all());

        return redirect()->route('movements.index')->with('status', 'Entrada de '.$arrival->vehicleLabel().' registrada.'
            .($isVisit ? ' Cuando se retire, pulsa «Registrar salida» en Visitas dentro.' : ''));
    }

    /** La visita se retira; sin hora capturada cuenta la actual. */
    public function leaveArrival(Request $request, VehicleArrival $arrival): RedirectResponse
    {
        abort_unless($arrival->isVisit(), 404);
        if ($arrival->left_at) {
            return redirect()->route('movements.index')->withErrors(['left_at' => 'La salida de '.$arrival->plate.' ya estaba registrada.']);
        }
        $data = $request->validate(
            ['left_at' => ['nullable', 'date', 'after_or_equal:'.$arrival->arrived_at, 'before_or_equal:'.now()->addMinutes(5)]],
            ['left_at.after_or_equal' => 'La salida no puede ser anterior a la entrada.', 'left_at.before_or_equal' => 'La hora de salida no puede ser futura.'],
        );
        $arrival->update(['left_at' => $data['left_at'] ?? now(), 'out_recorded_at' => now(), 'guard_out_id' => $this->resolveGuardUserId()]);

        return redirect()->route('movements.index')->with('status', 'Salida de '.$arrival->vehicleLabel().' registrada.');
    }

    /** Primera foto de la entrada: la abren los enlaces de avisos ya enviados. */
    public function arrivalPhoto(VehicleArrival $arrival)
    {
        return $this->photoResponse($arrival->photos->first()?->path);
    }

    public function showArrivalPhoto(VehicleArrival $arrival, VehicleArrivalPhoto $photo)
    {
        abort_unless((int) $photo->vehicle_arrival_id === (int) $arrival->id, 404);

        return $this->photoResponse($photo->path);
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

        $arrivals = VehicleArrival::with(['vehicle:id,identifier,plate', 'originCostCenter:id,name', 'guardIn:id,name', 'guardOut:id,name'])
            ->where(fn ($q) => $q->whereBetween('arrived_at', [$start, $end])->orWhereBetween('left_at', [$start, $end]))
            ->when($mine, fn ($q) => $q->where(fn ($q) => $q->where('guard_in_id', $userId)->orWhere('guard_out_id', $userId)))
            ->orderBy('arrived_at')
            ->get();
        $visitsAtClose = VehicleArrival::where('kind', VehicleArrival::VISIT)
            ->where('arrived_at', '<=', $end)
            ->where(fn ($q) => $q->whereNull('left_at')->orWhere('left_at', '>', $end))
            ->orderBy('arrived_at')
            ->get();

        return view('movements.shift-report', [
            'directArrivals' => $arrivals,
            'visitsAtClose' => $visitsAtClose,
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

    /** Hoja imprimible de un movimiento con sus notas, fotografías y pase de salida. */
    public function report(Movement $movement): View
    {
        $movement->load(['vehicle:id,identifier,plate', 'driver:id,name', 'guardOut:id,name', 'guardIn:id,name', 'photos']);

        return view('movements.report', ['movement' => $movement]);
    }

    /** Primera foto de la salida o de la entrada; $side coincide con el tipo en MovementPhoto. */
    public function photo(Movement $movement, string $side)
    {
        return $this->photoResponse($movement->photosOf($side)->first()?->path);
    }

    /** Una foto en particular: evidencia de la salida, de la entrada o pase. */
    public function showPhoto(Movement $movement, MovementPhoto $photo)
    {
        abort_unless((int) $photo->movement_id === (int) $movement->id, 404);

        return $this->photoResponse($photo->path);
    }

    private function photoResponse(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /** Campos de fotos del formulario => tipo con que se guardan. */
    private const DEPARTURE_FIELDS = ['photos_out' => MovementPhoto::DEPARTURE, 'photos_pass' => MovementPhoto::PASS];

    private const ARRIVAL_FIELDS = ['photos_in' => MovementPhoto::ARRIVAL];

    private const PHOTO_FIELDS = self::DEPARTURE_FIELDS + self::ARRIVAL_FIELDS;

    private function photoRules(array $fields): array
    {
        $rules = [];
        foreach ($fields as $field => $kind) {
            $rules[$field] = ['nullable', 'array', 'max:'.MovementPhoto::LIMITS[$kind]];
            $rules[$field.'.*'] = ['image', 'max:8192'];
        }

        return $rules;
    }

    private function photoMessages(): array
    {
        return ['photos_out.max' => 'Se permiten hasta '.MovementPhoto::LIMITS[MovementPhoto::DEPARTURE].' fotos de salida.',
            'photos_pass.max' => 'Se permiten hasta '.MovementPhoto::LIMITS[MovementPhoto::PASS].' fotos del pase.',
            'photos_in.max' => 'Se permiten hasta '.MovementPhoto::LIMITS[MovementPhoto::ARRIVAL].' fotos de entrada.',
            'photos_in.*.max' => 'Cada foto de entrada debe pesar menos de 8 MB.', 'photos_in.*.image' => 'Las fotos de entrada deben ser imágenes.',
            'photos_in.*.uploaded' => 'No se pudo subir una foto de entrada; puede ser demasiado pesada.',
            'photos_out.*.max' => 'Cada foto de salida debe pesar menos de 8 MB.', 'photos_pass.*.max' => 'Cada foto del pase debe pesar menos de 8 MB.',
            'photos_out.*.image' => 'Las fotos de salida deben ser imágenes.', 'photos_pass.*.image' => 'Las fotos del pase deben ser imágenes.',
            'photos_out.*.uploaded' => 'No se pudo subir una foto de salida; puede ser demasiado pesada.', 'photos_pass.*.uploaded' => 'No se pudo subir una foto del pase; puede ser demasiado pesada.'];
    }

    /** Guarda el movimiento o la entrada ($save lo devuelve) junto con sus fotos nuevas de $fields; si algo falla, no deja archivos sueltos. */
    private function savePhotos(Request $request, array $fields, \Closure $save): Model
    {
        $stored = [];
        try {
            return DB::transaction(function () use ($request, $fields, $save, &$stored) {
                $record = $save();
                foreach ($fields as $field => $kind) {
                    foreach ($request->file($field) ?? [] as $file) {
                        $stored[] = $path = $this->storePhoto($file);
                        $record->photos()->create(['path' => $path, 'user_id' => Auth::id()] + ($record instanceof Movement ? ['kind' => $kind] : []));
                    }
                }

                return $record;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($stored);

            throw $exception;
        }
    }

    private function storePhoto(UploadedFile $file): string
    {
        return $file->store('movements/photos', 'local') ?: throw new \RuntimeException('No se pudo guardar la foto del movimiento.');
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
            'material_without_pass' => ['nullable', 'string', 'max:255'],
            'odometer_in' => ['nullable','integer','min:0'],
            'fuel_in' => ['nullable','integer','min:0','max:100'],
            'fuel_in_base' => ['nullable','in:reserve,1/4,1/2,3/4,1'],
            'fuel_in_dir' => ['nullable','in:below,exact,above'],
            'arrived_at' => ['nullable','date'],
            'notes_in' => ['nullable','string'],
            'status' => ['required','string'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer', \Illuminate\Validation\Rule::exists('movement_photos', 'id')->where('movement_id', $movement->id)],
        ] + $this->photoRules(self::PHOTO_FIELDS), $this->photoMessages() + ['remove_photos.*.exists' => 'Una de las fotos por quitar ya no existe; recarga la página.']);
        $removed = $movement->photos->whereIn('id', $data['remove_photos'] ?? []);
        foreach (self::PHOTO_FIELDS as $field => $kind) {
            $new = count($data[$field] ?? []);
            if ($new && $movement->photosOf($kind)->count() - $removed->where('kind', $kind)->count() + $new > MovementPhoto::LIMITS[$kind]) {
                return back()->withInput()->withErrors([$field => $this->photoMessages()[$field.'.max'].' Quita alguna antes de agregar más.']);
            }
        }
        unset($data['remove_photos'], $data['photos_out'], $data['photos_pass'], $data['photos_in']);
        if (!empty($data['fuel_out_base']) && (!empty($data['fuel_out_dir']) || $data['fuel_out_base'] === 'reserve')) {
            $data['fuel_out'] = $this->fuelToPercent($data['fuel_out_base'], $data['fuel_out_dir'] ?? 'exact');
        }
        unset($data['fuel_out_base'], $data['fuel_out_dir']);

        if (!empty($data['fuel_in_base']) && (!empty($data['fuel_in_dir']) || $data['fuel_in_base'] === 'reserve')) {
            $data['fuel_in'] = $this->fuelToPercent($data['fuel_in_base'], $data['fuel_in_dir'] ?? 'exact');
        }
        unset($data['fuel_in_base'], $data['fuel_in_dir']);

        try {
            $this->savePhotos($request, self::PHOTO_FIELDS, function () use ($movement, $data, $removed) {
                $movement->update($data);
                $movement->photos()->whereKey($removed->modelKeys())->delete();

                return $movement;
            });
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

        // Los archivos se borran hasta que el cambio quedó guardado.
        Storage::disk('local')->delete($removed->pluck('path')->all());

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
