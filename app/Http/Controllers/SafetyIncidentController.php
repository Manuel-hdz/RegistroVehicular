<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\SafetyAction;
use App\Models\SafetyIncident;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Informes de accidentes e incidentes con sus acciones preventivas y correctivas. */
class SafetyIncidentController extends Controller
{
    public function index(Request $request): View
    {
        return view('safety.incidents.index', [
            'incidents' => SafetyIncident::withCount(['actions', 'actions as pending_count' => fn ($q) => $q->whereNull('done_on')])
                ->when($request->filled('tipo'), fn ($q) => $q->where('type', $request->tipo))
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', '%'.$request->q.'%')
                    ->orWhere('injured_name', 'like', '%'.$request->q.'%')->orWhere('description', 'like', '%'.$request->q.'%')->orWhere('area', 'like', '%'.$request->q.'%')))
                ->orderByDesc('occurred_at')->paginate(25)->withQueryString(),
            'canEdit' => $request->user()->canPerform('seguridad', 'accidentes'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new SafetyIncident(['type' => 'accidente', 'occurred_at' => now()]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $incident = DB::transaction(function () use ($data, $request) {
            $incident = SafetyIncident::create($data + ['folio' => SafetyIncident::nextFolio(now()->parse($data['occurred_at'])), 'user_id' => $request->user()->id]);
            $this->syncActions($incident, $data['actions']);

            return $incident;
        });

        return redirect()->route('safety.incidents.show', $incident)->with('status', 'Informe '.$incident->folio.' registrado.');
    }

    public function show(Request $request, SafetyIncident $incident): View
    {
        return view('safety.incidents.show', ['incident' => $incident->load(['actions', 'vehicle']), 'canEdit' => $request->user()->canPerform('seguridad', 'accidentes')]);
    }

    public function edit(SafetyIncident $incident): View
    {
        return $this->form($incident->load('actions'));
    }

    public function update(Request $request, SafetyIncident $incident): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($incident, $data) {
            $incident->update($data);
            $this->syncActions($incident, $data['actions']);
        });

        return redirect()->route('safety.incidents.show', $incident)->with('status', 'Informe actualizado.');
    }

    public function completeAction(SafetyAction $action): RedirectResponse
    {
        $action->update(['done_on' => now()->toDateString()]);

        return back()->with('status', 'Acción marcada como cumplida.');
    }

    private function form(SafetyIncident $incident): View
    {
        return view('safety.incidents.form', ['incident' => $incident, 'vehicles' => Vehicle::where('active', true)->orderBy('identifier')->get(['id', 'identifier', 'unit_name'])]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(SafetyIncident::TYPES))],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'shift' => ['nullable', Rule::in(array_keys(Repair::SHIFTS))],
            'area' => ['nullable', 'string', 'max:80'],
            'place' => ['nullable', 'string', 'max:120'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'injured_name' => ['nullable', 'string', 'max:120'],
            'injured_position' => ['nullable', 'string', 'max:120'],
            'activity' => ['nullable', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:5000'],
            'injury' => ['nullable', 'string', 'max:2000'],
            'causes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reported_by' => ['nullable', 'string', 'max:120'],
            'actions' => ['nullable', 'array'],
            'actions.*.id' => ['nullable', 'integer'],
            'actions.*.action' => ['nullable', 'string', 'max:500'],
            'actions.*.responsible' => ['nullable', 'string', 'max:120'],
            'actions.*.due_on' => ['nullable', 'date'],
        ]) + ['actions' => []];
    }

    /** Igual que en recorridos: conserva las acciones enviadas (y su fecha de cumplimiento), crea las nuevas y borra las quitadas. */
    private function syncActions(SafetyIncident $incident, array $rows): void
    {
        $keep = [];
        foreach (array_filter($rows, fn ($r) => filled($r['action'] ?? null)) as $row) {
            $values = array_intersect_key($row, array_flip(['action', 'responsible', 'due_on']));
            $action = $incident->actions()->whereKey($row['id'] ?? 0)->first();
            $action ? $action->update($values) : $action = $incident->actions()->create($values);
            $keep[] = $action->id;
        }
        $incident->actions()->whereNotIn('id', $keep)->delete();
    }
}
