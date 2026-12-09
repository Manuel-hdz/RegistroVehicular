<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Capacitaciones: catálogo de cursos, asistentes y constancia DC-3 de la STPS. */
class TrainingController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('buscar', ''));
        $year = $request->integer('anio') ?: null;

        return view('trainings.index', [
            'trainings' => Training::query()
                ->withCount('personnel')
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('standard', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")->orWhere('instructor', 'like', "%{$search}%")->orWhere('legacy_code', $search)))
                ->when($year, fn ($q) => $q->whereYear('starts_on', $year))
                ->orderByDesc('starts_on')->orderByDesc('id')
                ->paginate(25)->withQueryString(),
            'years' => Training::whereNotNull('starts_on')->orderByDesc('starts_on')->pluck('starts_on')->map->year->unique()->values(),
            'search' => $search,
            'year' => $year,
            'canEdit' => $request->user()->canPerform('rrhh', 'personal'),
        ]);
    }

    public function create(): View
    {
        return view('trainings.form', ['training' => new Training(['modality' => 1, 'instructor_type' => 'interno'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $training = Training::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('trainings.show', $training)->with('status', 'Capacitación registrada. Agrega a los asistentes.');
    }

    public function show(Request $request, Training $training): View
    {
        $training->load('personnel');

        return view('trainings.show', [
            'training' => $training,
            'candidates' => Personnel::where('active', true)->whereNotIn('id', $training->personnel->pluck('id'))
                ->orderBy('last_name')->orderBy('first_name')->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name', 'department', 'position']),
            'canEdit' => $request->user()->canPerform('rrhh', 'personal'),
        ]);
    }

    public function edit(Training $training): View
    {
        return view('trainings.form', ['training' => $training]);
    }

    public function update(Request $request, Training $training): RedirectResponse
    {
        $training->update($this->validated($request));

        return redirect()->route('trainings.show', $training)->with('status', 'Capacitación actualizada.');
    }

    public function destroy(Training $training): RedirectResponse
    {
        $training->delete();

        return redirect()->route('trainings.index')->with('status', 'Capacitación eliminada.');
    }

    public function addAttendees(Request $request, Training $training): RedirectResponse
    {
        $data = $request->validate(['personnel_ids' => ['required', 'array'], 'personnel_ids.*' => ['integer', 'exists:personnels,id']]);
        $added = count($training->personnel()->syncWithoutDetaching($data['personnel_ids'])['attached']);

        return back()->with('status', $added.' asistentes agregados.');
    }

    public function removeAttendee(Training $training, Personnel $personnel): RedirectResponse
    {
        $training->personnel()->detach($personnel->id);

        return back()->with('status', $personnel->full_name.' se quitó de la capacitación.');
    }

    /** Constancia DC-3 de un asistente (?personnel_id=) o de todos. */
    public function dc3(Request $request, Training $training): View
    {
        $people = $training->personnel()->when($request->integer('personnel_id'), fn ($q, $id) => $q->whereKey($id))->get();
        abort_if($people->isEmpty(), 404);

        return view('trainings.dc3', ['training' => $training, 'people' => $people, 'company' => config('compras.company')]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'standard' => ['nullable', 'string', 'max:60'],
            'topic' => ['nullable', 'string', 'max:250'],
            'description' => ['nullable', 'string', 'max:500'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:9999'],
            'modality' => ['required', Rule::in(array_keys(Training::MODALITIES))],
            'objective' => ['required', Rule::in(array_keys(Training::OBJECTIVES))],
            'thematic_area' => ['nullable', Rule::in(array_keys(Training::THEMATIC_AREAS))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'instructor_type' => ['required', 'in:interno,externo'],
            'instructor' => ['required', 'string', 'max:160'],
            'instructor_registry' => ['nullable', 'string', 'max:30'],
        ]);
    }
}
