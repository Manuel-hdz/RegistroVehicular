<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Proyectos y su avance por conceptos. */
class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        return view('projects.index', [
            'projects' => Project::with('items')->when($request->filled('estado'), fn ($q) => $q->where('status', $request->string('estado')))->orderBy('name')->get(),
            'project' => new Project(['status' => Project::ACTIVE]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = Project::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('projects.show', $project)->with('status', 'Proyecto creado. Agrega los conceptos para medir su avance.');
    }

    public function show(Project $project): View
    {
        return view('projects.show', ['project' => $project->load('items', 'authorizations')]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($this->validated($request, $project));

        return back()->with('status', 'Proyecto actualizado.');
    }

    public function storeItem(Request $request, Project $project): RedirectResponse
    {
        $project->items()->create($this->validatedItem($request, $project));

        return back()->with('status', 'Concepto agregado.');
    }

    public function updateItem(Request $request, Project $project, ProjectItem $item): RedirectResponse
    {
        $item->update($this->validatedItem($request, $project, $item));

        return back()->with('status', 'Avance de '.$item->name.' actualizado.');
    }

    public function destroyItem(Project $project, ProjectItem $item): RedirectResponse
    {
        $item->delete();

        return back()->with('status', 'Concepto '.$item->name.' eliminado.');
    }

    private function validated(Request $request, ?Project $project = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('projects', 'name')->ignore($project)],
            'description' => ['nullable', 'string', 'max:2000'],
            'responsible' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in($project ? $project->editableStatuses() : Project::STATUSES)],
            'due_on' => ['nullable', 'date'],
        ]);
    }

    private function validatedItem(Request $request, Project $project, ?ProjectItem $item = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('project_items', 'name')->where('project_id', $project->id)->ignore($item)],
            'total' => ['required', 'integer', 'min:1', 'max:60000'],
            'done' => ['required', 'integer', 'min:0', 'lte:total'],
        ], ['done.lte' => 'Lo hecho no puede ser mayor que el total.']);
    }
}
