<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\JobCandidate;
use App\Models\JobVacancy;
use App\Models\Personnel;
use App\Models\PersonnelDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Postulantes: alta, seguimiento por etapas y contratación. */
class JobCandidateController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = array_key_exists((string) $request->query('estado', 'en_proceso'), JobCandidate::STATUSES + ['todos' => '']) ? $request->query('estado', 'en_proceso') : 'en_proceso';
        $search = trim((string) $request->query('buscar', ''));
        $position = trim((string) $request->query('puesto', ''));

        return view('recruitment.candidates', [
            'candidates' => HrUnit::limit(JobCandidate::query(), $user)->with(['unit', 'stages', 'medicalAppointments'])
                ->when($status !== 'todos', fn ($q) => $q->where('status', $status))
                ->when($request->integer('unidad'), fn ($q, $id) => $q->where('hr_unit_id', $id))
                ->when($request->integer('vacante'), fn ($q, $id) => $q->where('job_vacancy_id', $id))
                ->when($position !== '', fn ($q) => $q->where('position', $position))
                ->named($search)->orderByDesc('id')->paginate(25)->withQueryString(),
            'units' => HrUnit::visibleTo($user)->get(),
            'positions' => HrUnit::limit(JobCandidate::query(), $user)->distinct()->orderBy('position')->pluck('position'),
            'status' => $status, 'search' => $search, 'position' => $position,
            'canEdit' => $user->canPerform('reclutamiento', 'capturar'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new JobCandidate(['job_vacancy_id' => $request->integer('vacante') ?: null]));
    }

    public function store(Request $request): RedirectResponse
    {
        $candidate = JobCandidate::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('recruitment.candidates.show', $candidate)->with('status', 'Postulante registrado.');
    }

    public function show(Request $request, JobCandidate $candidate): View
    {
        $user = $request->user();
        HrUnit::authorize($user, $candidate->hr_unit_id);
        $candidate->load(['unit', 'vacancy', 'personnel', 'stages', 'medicalAppointments']);

        return view('recruitment.candidate', [
            'candidate' => $candidate,
            'existing' => $candidate->personnel_id ? null : $candidate->existingPersonnel(),
            'canEdit' => $user->canPerform('reclutamiento', 'capturar'),
            'canHire' => $user->canPerform('rrhh', 'personal'),
            'canDelete' => $user->canDeleteAnyRecord(),
        ]);
    }

    public function edit(Request $request, JobCandidate $candidate): View
    {
        HrUnit::authorize($request->user(), $candidate->hr_unit_id);

        return $this->form($request, $candidate);
    }

    public function update(Request $request, JobCandidate $candidate): RedirectResponse
    {
        HrUnit::authorize($request->user(), $candidate->hr_unit_id);
        $data = $this->validated($request, $candidate);
        DB::transaction(function () use ($candidate, $data) {
            $candidate->update($data);
            $candidate->medicalAppointments()->get()->each->update(['hr_unit_id' => $candidate->hr_unit_id]);
        });

        return redirect()->route('recruitment.candidates.show', $candidate)->with('status', 'Datos del postulante actualizados.');
    }

    /** Guarda juntas las fechas y resultados de las etapas; una etapa sin fecha se quita. */
    public function stages(Request $request, JobCandidate $candidate): RedirectResponse
    {
        HrUnit::authorize($request->user(), $candidate->hr_unit_id);
        $stages = collect(JobCandidate::STAGES)->except('medicos')->keys();
        $data = $request->validate($stages->flatMap(fn ($stage) => [
            "stages.{$stage}.stage_on" => ['nullable', 'date'],
            "stages.{$stage}.result" => ['required', Rule::in(array_keys(JobCandidate::RESULTS))],
            "stages.{$stage}.notes" => ['nullable', 'string', 'max:255'],
        ])->all() + ['documents' => ['array'], 'documents.*' => [Rule::in(array_keys(PersonnelDocument::TYPES))]])['stages'];
        foreach ($data as $stage => $row) {
            if (blank($row['stage_on'] ?? null) && ($row['result'] !== 'pendiente' || filled($row['notes'] ?? null))) {
                throw ValidationException::withMessages(["stages.{$stage}.stage_on" => 'Falta la fecha de '.JobCandidate::STAGES[$stage].'.']);
            }
        }
        DB::transaction(function () use ($request, $candidate, $data) {
            foreach ($data as $stage => $row) {
                $current = $candidate->stages()->where('stage', $stage)->first();
                if (blank($row['stage_on'] ?? null)) {
                    $current?->delete();
                } elseif ($current) {
                    $current->fill($row);
                    $current->isDirty() && $current->fill(['user_id' => $request->user()->id])->save();
                } else {
                    $candidate->stages()->create($row + ['stage' => $stage, 'user_id' => $request->user()->id]);
                }
            }
            $candidate->update(['documents_received' => array_values($request->input('documents', []))]);
        });

        return back()->with('status', 'Seguimiento guardado.');
    }

    public function status(Request $request, JobCandidate $candidate): RedirectResponse
    {
        HrUnit::authorize($request->user(), $candidate->hr_unit_id);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(JobCandidate::STATUSES))],
            'status_on' => ['required', 'date', 'before_or_equal:today'],
        ]);
        if ($candidate->personnel_id && $data['status'] !== 'contratado') {
            throw ValidationException::withMessages(['status' => 'Ya está dado de alta en Personal: la baja se registra en su expediente.']);
        }
        if ($data['status'] === 'contratado' && $candidate->status !== 'contratado' && $candidate->vacancy && $candidate->vacancy->status !== 'abierta') {
            throw ValidationException::withMessages(['status' => 'La requisición '.$candidate->vacancy->folio.' ya está '.$candidate->vacancy->status.'. Aumenta las personas requeridas o cambia al postulante de requisición.']);
        }
        DB::transaction(function () use ($candidate, $data) {
            $candidate->update(['status' => $data['status'], 'status_on' => $data['status'] === 'en_proceso' ? null : $data['status_on']]);
            // Quien ya no sigue en el proceso no va a su médico pendiente.
            if (in_array($data['status'], ['rechazado', 'desistio'], true)) {
                $candidate->medicalAppointments()->where('status', 'programado')->get()->each->update(['status' => 'cancelado']);
            }
        });

        return back()->with('status', 'Estado actualizado: '.JobCandidate::STATUSES[$data['status']].'.');
    }

    /** Reingreso: liga al contratado con el expediente que ya tenía (misma CURP). */
    public function link(Request $request, JobCandidate $candidate): RedirectResponse
    {
        HrUnit::authorize($request->user(), $candidate->hr_unit_id);
        $existing = $candidate->existingPersonnel();
        abort_unless($existing && $candidate->status === 'contratado' && ! $candidate->personnel_id, 404);
        $candidate->update(['personnel_id' => $existing->id]);

        return redirect()->route('personnel.index', ['personnel_id' => $existing->id, 'estado' => 'todos'])
            ->with('status', $existing->active ? 'Postulante ligado a su expediente.' : 'Postulante ligado a su expediente. Falta reactivarlo con su fecha de reingreso.');
    }

    public function destroy(Request $request, JobCandidate $candidate): RedirectResponse
    {
        abort_unless($request->user()->canDeleteAnyRecord(), 403);
        $candidate->delete();

        return redirect()->route('recruitment.candidates.index')->with('status', 'Postulante eliminado.');
    }

    private function form(Request $request, JobCandidate $candidate): View
    {
        return view('recruitment.candidate-form', [
            'candidate' => $candidate,
            'units' => HrUnit::options($request->user(), $candidate->hr_unit_id),
            'vacancies' => $this->vacancies($request, $candidate)->with('unit')->orderBy('position')->get(),
        ]);
    }

    /** Requisiciones que se pueden elegir: las abiertas de sus unidades y la que ya tenía. */
    private function vacancies(Request $request, ?JobCandidate $candidate)
    {
        return HrUnit::limit(JobVacancy::query(), $request->user())
            ->where(fn ($q) => $q->where('status', 'abierta')->when($candidate?->job_vacancy_id, fn ($w, $id) => $w->orWhere('id', $id)));
    }

    private function validated(Request $request, ?JobCandidate $candidate = null): array
    {
        $request->merge(array_map(fn ($value) => is_string($value) ? mb_strtoupper(preg_replace('/[\s-]+/', '', $value)) : $value, $request->only(['rfc', 'curp', 'nss'])));
        // Con requisición, la unidad, el área y el puesto son los de ella.
        if ($request->filled('job_vacancy_id') && ($vacancy = $this->vacancies($request, $candidate)->find($request->integer('job_vacancy_id')))) {
            $request->merge($vacancy->only(['hr_unit_id', 'area', 'position']));
        }
        $data = $request->validate([
            'job_vacancy_id' => ['nullable', Rule::in($this->vacancies($request, $candidate)->pluck('id')->all())],
            'hr_unit_id' => ['required', Rule::in(HrUnit::visibleTo($request->user())->pluck('id')->all())],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'rfc' => ['nullable', 'alpha_num:ascii', 'between:12,13'],
            'curp' => ['nullable', 'alpha_num:ascii', 'size:18'],
            'nss' => ['nullable', 'digits:11'],
            'area' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1920-01-01'],
            'birthplace' => ['nullable', 'string', 'max:120'],
            'education_level' => ['nullable', Rule::in(Personnel::EDUCATION_LEVELS)],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['curp.size' => 'La CURP lleva 18 caracteres.', 'nss.digits' => 'El NSS lleva 11 dígitos.', 'rfc.between' => 'El RFC lleva 12 o 13 caracteres.',
            'hr_unit_id.in' => 'Elige una de tus unidades.', 'job_vacancy_id.in' => 'Esa requisición ya no está abierta.']);
        if (filled($data['curp'] ?? null) && JobCandidate::where('curp', $data['curp'])->where('status', 'en_proceso')->when($candidate, fn ($q) => $q->whereKeyNot($candidate->id))->exists()) {
            throw ValidationException::withMessages(['curp' => 'Ya hay un postulante en proceso con esa CURP.']);
        }

        return $data;
    }
}
