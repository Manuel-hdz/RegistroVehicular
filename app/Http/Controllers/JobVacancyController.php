<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\JobProfile;
use App\Models\JobVacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Requisiciones de personal (vacantes) de cada unidad. */
class JobVacancyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = array_key_exists((string) $request->query('estado', 'abierta'), JobVacancy::STATUSES + ['todas' => '']) ? $request->query('estado', 'abierta') : 'abierta';
        $search = trim((string) $request->query('buscar', ''));

        return view('recruitment.vacancies', [
            'vacancies' => HrUnit::limit(JobVacancy::query(), $user)->with('unit')->withCount(['hires', 'candidates'])
                ->when($status !== 'todas', fn ($q) => $q->where('status', $status))
                ->when($request->integer('unidad'), fn ($q, $id) => $q->where('hr_unit_id', $id))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('position', 'like', "%{$search}%")->orWhere('area', 'like', "%{$search}%")->orWhere('folio', 'like', "%{$search}%")))
                ->orderByDesc('requested_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'units' => HrUnit::visibleTo($user)->get(),
            'status' => $status, 'search' => $search,
            'canEdit' => $user->canPerform('reclutamiento', 'capturar'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new JobVacancy(['requested_on' => today(), 'positions' => 1]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $vacancy = JobVacancy::create($data + ['folio' => JobVacancy::nextFolio(Carbon::parse($data['requested_on'])), 'user_id' => $request->user()->id]);

        return redirect()->route('recruitment.vacancies.index')->with('status', "Requisición {$vacancy->folio} registrada.");
    }

    public function edit(Request $request, JobVacancy $vacancy): View
    {
        HrUnit::authorize($request->user(), $vacancy->hr_unit_id);

        return $this->form($request, $vacancy);
    }

    public function update(Request $request, JobVacancy $vacancy): RedirectResponse
    {
        HrUnit::authorize($request->user(), $vacancy->hr_unit_id);
        $cancelled = $request->boolean('cancelled');
        $data = $this->validated($request, $vacancy);
        $vacancy->update($data + ['status' => $cancelled ? 'cancelada' : 'abierta', 'closed_on' => $cancelled ? ($vacancy->status === 'cancelada' ? $vacancy->closed_on : today()) : null]);
        $vacancy->syncCoverage();
        $vacancy->candidates()->where('status', 'en_proceso')->get()->each->update(['area' => $data['area'], 'position' => $data['position']]);

        return redirect()->route('recruitment.vacancies.index')->with('status', "Requisición {$vacancy->folio} actualizada.");
    }

    private function form(Request $request, JobVacancy $vacancy): View
    {
        return view('recruitment.vacancy-form', [
            'vacancy' => $vacancy,
            'units' => HrUnit::options($request->user(), $vacancy->hr_unit_id),
            'profiles' => JobProfile::where('active', true)->orWhere('id', $vacancy->job_profile_id)->orderBy('name')->get(),
            'locked' => $vacancy->exists && $vacancy->candidates()->exists(),
        ]);
    }

    private function validated(Request $request, ?JobVacancy $vacancy = null): array
    {
        // Con postulantes la unidad ya no cambia: ellos pertenecen a la misma.
        $units = $vacancy?->candidates()->exists() ? [$vacancy->hr_unit_id] : HrUnit::options($request->user(), $vacancy?->hr_unit_id)->pluck('id')->all();

        return $request->validate([
            'hr_unit_id' => ['required', Rule::in($units)],
            'job_profile_id' => ['nullable', 'exists:job_profiles,id'],
            'area' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:120'],
            'positions' => ['required', 'integer', 'min:1', 'max:500'],
            'requested_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['hr_unit_id.in' => 'Elige una de tus unidades. Si la requisición ya tiene postulantes, su unidad no se puede cambiar.']);
    }
}
