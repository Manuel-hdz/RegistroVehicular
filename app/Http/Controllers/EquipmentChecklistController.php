<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\EquipmentChecklist;
use App\Models\Repair;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Checklist diario del operador: se captura desde el QR del equipo; las fallas críticas dejan el equipo no disponible. */
class EquipmentChecklistController extends Controller
{
    public function index(Request $request): View
    {
        $day = Carbon::parse($request->date('fecha') ?? today())->startOfDay();
        $checklists = EquipmentChecklist::with('vehicle:id,identifier,unit_name,family', 'repair:id,folio')
            ->whereBetween('checked_at', [$day, $day->copy()->endOfDay()])->orderByDesc('failures')->orderByDesc('checked_at')->get();
        // Equipos que operan (con horómetro u odómetro) y no tienen checklist ese día.
        $missing = Vehicle::where('active', true)->whereNotNull('meter_type')->whereNotIn('id', $checklists->pluck('vehicle_id'))
            ->orderBy('identifier')->get(['id', 'identifier', 'unit_name']);
        // Agrupados por las letras antes del número (CLF001 → CLF); sin número van en Otros, al final.
        $missingGroups = $missing->groupBy(fn ($v) => preg_match('/^(\pL+)[\s-]*\d/u', $v->identifier, $m) ? mb_strtoupper($m[1]) : 'Otros')
            ->sortBy(fn ($group, $prefix) => [$prefix === 'Otros', $prefix]);

        return view('checklists.index', ['day' => $day, 'checklists' => $checklists, 'missing' => $missing, 'missingGroups' => $missingGroups]);
    }

    public function create(Request $request, string $identifier): View
    {
        $vehicle = $this->vehicle($identifier);

        return view('checklists.create', [
            'vehicle' => $vehicle,
            'items' => ChecklistItem::forVehicle($vehicle),
            'lastReading' => $vehicle->meterReadings()->max('reading'),
        ]);
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $items = ChecklistItem::forVehicle($vehicle);
        abort_if($items->isEmpty(), 422, 'No hay puntos de checklist activos para este equipo.');
        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['in:ok,falla'],
            'comments' => ['array'],
            'comments.*' => ['nullable', 'string', 'max:300'],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ], ['photo.max' => 'La foto pesa más de 8 MB.', 'photo.image' => 'El archivo de la foto no es una imagen.']);
        $missing = $items->reject(fn ($item) => isset($data['answers'][$item->id]));
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['answers' => 'Falta revisar: '.$missing->pluck('name')->implode(', ').'.']);
        }
        $failed = $items->filter(fn ($item) => $data['answers'][$item->id] === 'falla');
        $withoutComment = $failed->filter(fn ($item) => blank($data['comments'][$item->id] ?? null));
        if ($withoutComment->isNotEmpty()) {
            throw ValidationException::withMessages(['comments' => 'Describe la falla de: '.$withoutComment->pluck('name')->implode(', ').'.']);
        }
        $reading = $data['meter_reading'] ?? null;
        $last = $vehicle->meterReadings()->max('reading');
        if ($reading !== null && $last !== null && (float) $reading < (float) $last) {
            throw ValidationException::withMessages(['meter_reading' => 'La lectura es menor que la última ('.number_format((float) $last, 1).').']);
        }

        $photo = $request->file('photo')?->store('checklists/photos', 'local');
        $checklist = DB::transaction(function () use ($request, $vehicle, $items, $failed, $data, $reading, $photo) {
            $checklist = EquipmentChecklist::create([
                'vehicle_id' => $vehicle->id, 'user_id' => $request->user()->id, 'operator_name' => $request->user()->name,
                'checked_at' => now(), 'meter_reading' => $reading, 'failures' => $failed->count(),
                'critical_failure' => $failed->contains('critical', true), 'notes' => $data['notes'] ?? null, 'photo_path' => $photo,
            ]);
            $items->each(fn ($item) => $checklist->answers()->create([
                'checklist_item_id' => $item->id, 'item_name' => $item->name, 'critical' => $item->critical,
                'ok' => $data['answers'][$item->id] === 'ok', 'comment' => $data['comments'][$item->id] ?? null,
            ]));
            if ($reading !== null) {
                $vehicle->meterReadings()->create(['read_on' => today(), 'reading' => $reading, 'user_id' => $request->user()->id, 'notes' => 'Checklist diario']);
            }
            if ($checklist->critical_failure) {
                $vehicle->update(['availability' => 'unavailable', 'maintenance_note' => 'Checklist '.now()->format('d/m/Y H:i').': falla crítica en '
                    .$failed->where('critical', true)->pluck('name')->implode(', ').'.']);
            }

            return $checklist;
        });

        return redirect()->route('checklists.show', $checklist)->with('status', match (true) {
            $checklist->critical_failure => 'Checklist guardado. Falla crítica: el equipo quedó NO DISPONIBLE hasta que mantenimiento lo revise.',
            $checklist->failures > 0 => 'Checklist guardado con '.$checklist->failures.' falla(s); mantenimiento ya puede verlas.',
            default => 'Checklist guardado: todo bien.',
        });
    }

    public function show(Request $request, EquipmentChecklist $checklist): View
    {
        return view('checklists.show', [
            'checklist' => $checklist->load('vehicle', 'answers', 'repair:id,folio,status', 'user:id,name'),
            'canWorkOrders' => $request->user()->canPerform('mantenimiento', 'reparaciones'),
        ]);
    }

    public function photo(EquipmentChecklist $checklist): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($checklist->photo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($checklist->photo_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($checklist->photo_path);
    }

    /** Abre la orden correctiva con las fallas del checklist (una sola por checklist). */
    public function workOrder(Request $request, EquipmentChecklist $checklist): RedirectResponse
    {
        $checklist->load('answers');
        abort_if($checklist->failures === 0, 422, 'El checklist no tiene fallas.');
        if ($checklist->repair_id) {
            return redirect()->route('repairs.show', $checklist->repair_id);
        }
        $repair = DB::transaction(function () use ($request, $checklist) {
            $repair = Repair::create([
                'folio' => Repair::nextFolio(now()), 'vehicle_id' => $checklist->vehicle_id, 'type' => 'correctivo', 'status' => 'abierta',
                'started_at' => now(), 'meter_reading' => $checklist->meter_reading, 'reported_by' => $checklist->operator_name,
                'reported_issue' => 'Checklist del '.$checklist->checked_at->format('d/m/Y H:i').': '.$checklist->failureSummary(), 'user_id' => $request->user()->id,
            ]);
            $checklist->answers->where('ok', false)->each(fn ($a) => $repair->activities()->create(['description' => 'Revisar: '.$a->item_name.($a->comment ? ' — '.$a->comment : '')]));
            $checklist->update(['repair_id' => $repair->id]);

            return $repair;
        });

        return redirect()->route('repairs.show', $repair)->with('status', 'Orden de trabajo '.$repair->folio.' abierta con las fallas del checklist.');
    }

    public function items(Request $request): View
    {
        return view('checklists.items', [
            'items' => ChecklistItem::orderBy('active', 'desc')->orderBy('position')->orderBy('id')->get(),
            'families' => Vehicle::whereNotNull('family')->distinct()->orderBy('family')->pluck('family'),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'preventivo'),
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'family' => ['nullable', 'string', 'max:150'],
            'critical' => ['boolean'],
        ]);
        ChecklistItem::create($data + ['critical' => false, 'position' => (int) ChecklistItem::max('position') + 1]);

        return back()->with('status', 'Punto agregado al checklist.');
    }

    public function toggleItem(ChecklistItem $item): RedirectResponse
    {
        $item->update(['active' => ! $item->active]);

        return back()->with('status', $item->active ? 'Punto activado.' : 'Punto desactivado: ya no se pide en el checklist.');
    }

    private function vehicle(string $identifier): Vehicle
    {
        $vehicle = Vehicle::whereRaw('UPPER(TRIM(identifier)) = ?', [mb_strtoupper(trim($identifier))])->first();
        abort_unless($vehicle, 404, 'El equipo «'.$identifier.'» no está en el catálogo de unidades.');

        return $vehicle;
    }
}
