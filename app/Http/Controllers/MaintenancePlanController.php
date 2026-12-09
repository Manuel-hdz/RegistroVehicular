<?php

namespace App\Http\Controllers;

use App\Models\MaintenancePlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Catálogo de gamas de mantenimiento preventivo. */
class MaintenancePlanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('buscar', ''));

        return view('preventive.plans', [
            'plans' => MaintenancePlan::withCount('tasks')
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('family', 'like', "%{$search}%")))
                ->orderBy('family')->orderBy('step')->get(),
            'search' => $search,
            'canEdit' => $request->user()->canPerform('mantenimiento', 'preventivo'),
        ]);
    }

    public function create(): View
    {
        return view('preventive.plan-form', ['plan' => new MaintenancePlan(['active' => true, 'step' => 250])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $plan = MaintenancePlan::create($data['plan']);
            $this->saveTasks($plan, $data['tasks']);
        });

        return redirect()->route('maintenance-plans.index')->with('status', 'Gama registrada.');
    }

    public function edit(MaintenancePlan $plan): View
    {
        return view('preventive.plan-form', ['plan' => $plan->load('tasks')]);
    }

    public function update(Request $request, MaintenancePlan $plan): RedirectResponse
    {
        $data = $this->validated($request, $plan);
        DB::transaction(function () use ($plan, $data) {
            $plan->update($data['plan']);
            $this->saveTasks($plan, $data['tasks']);
        });

        return redirect()->route('maintenance-plans.index')->with('status', 'Gama '.$plan->code.' actualizada.');
    }

    public function destroy(MaintenancePlan $plan): RedirectResponse
    {
        $plan->delete();

        return redirect()->route('maintenance-plans.index')->with('status', 'Gama '.$plan->code.' eliminada.');
    }

    private function validated(Request $request, ?MaintenancePlan $plan = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('maintenance_plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'area' => ['nullable', 'string', 'max:60'],
            'family' => ['required', 'string', 'max:120'],
            'step' => ['required', 'integer', 'min:1', 'max:1000000'],
            'active' => ['nullable', 'boolean'],
            'tasks' => ['required', 'array'],
            'tasks.*.system' => ['nullable', 'string', 'max:120'],
            'tasks.*.application' => ['nullable', 'string', 'max:120'],
            'tasks.*.description' => ['nullable', 'string', 'max:2000'],
        ]);
        $tasks = array_values(array_filter($data['tasks'], fn ($row) => filled($row['description'] ?? null)));
        if ($tasks === []) {
            throw ValidationException::withMessages(['tasks' => 'Agrega al menos una tarea.']);
        }

        return ['plan' => ['code' => trim($data['code']), 'name' => $data['name'], 'description' => $data['description'] ?? null,
            'area' => filled($data['area'] ?? null) ? trim($data['area']) : null, 'family' => trim($data['family']), 'step' => $data['step'],
            'active' => $request->boolean('active')], 'tasks' => $tasks];
    }

    private function saveTasks(MaintenancePlan $plan, array $tasks): void
    {
        $plan->tasks()->delete();
        foreach ($tasks as $index => $task) {
            $plan->tasks()->create(['line' => $index + 1, 'system' => $task['system'] ?? null, 'application' => $task['application'] ?? null,
                'description' => $task['description']]);
        }
    }
}
