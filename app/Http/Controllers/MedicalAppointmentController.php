<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\JobCandidate;
use App\Models\MedicalAppointment;
use App\Models\Personnel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Programación de médicos de postulantes y trabajadores. Solo la cita: el resultado es de Clínica. */
class MedicalAppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = array_key_exists((string) $request->query('estado', 'programado'), MedicalAppointment::STATUSES + ['todos' => '']) ? $request->query('estado', 'programado') : 'programado';
        $type = array_key_exists((string) $request->query('tipo'), MedicalAppointment::TYPES) ? $request->query('tipo') : '';
        $search = trim((string) $request->query('buscar', ''));
        $canEdit = $user->canPerform('reclutamiento', 'capturar');

        return view('recruitment.exams', [
            'appointments' => HrUnit::limit(MedicalAppointment::query(), $user)->with(['unit', 'candidate', 'personnel'])
                ->when($status !== 'todos', fn ($q) => $q->where('status', $status))
                ->when($type !== '', fn ($q) => $q->where('exam_type', $type))
                ->when($request->integer('unidad'), fn ($q, $id) => $q->where('hr_unit_id', $id))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereHas('candidate', fn ($c) => $c->named($search))
                    ->orWhereHas('personnel', function ($p) use ($search) {
                        foreach (preg_split('/\s+/', $search) as $word) {
                            $p->where(fn ($n) => $n->where('first_name', 'like', "%{$word}%")->orWhere('last_name', 'like', "%{$word}%")->orWhere('middle_name', 'like', "%{$word}%"));
                        }
                    })))
                // Lo programado, de lo más próximo a lo más lejano; lo demás, lo más reciente primero.
                ->orderBy('scheduled_on', $status === 'programado' ? 'asc' : 'desc')->orderByDesc('id')->paginate(25)->withQueryString(),
            'units' => HrUnit::visibleTo($user)->get(),
            'status' => $status, 'type' => $type, 'search' => $search, 'canEdit' => $canEdit,
            'candidates' => $canEdit ? $this->candidates($user)->with('unit')->orderBy('first_name')->get() : collect(),
            'people' => $canEdit ? $this->people($user)->orderBy('first_name')->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name', 'position', 'cost_control_name', 'birth_date', 'nss', 'phone']) : collect(),
            'selected' => old('person', $request->integer('candidato') ? 'candidato:'.$request->integer('candidato') : ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'person' => ['required', 'regex:/^(candidato|personal):\d+$/'],
            'exam_type' => ['required', Rule::in(array_keys(MedicalAppointment::TYPES))],
            'scheduled_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], ['person.*' => 'Elige a la persona de la lista.']);
        [$kind, $id] = explode(':', $data['person']);
        $person = ($kind === 'candidato' ? $this->candidates($request->user()) : $this->people($request->user()))->find($id);
        if (! $person) {
            throw ValidationException::withMessages(['person' => 'Elige a la persona de la lista.']);
        }
        if ($kind === 'candidato' && $data['exam_type'] === 'periodico') {
            throw ValidationException::withMessages(['exam_type' => 'El examen periódico es para personal activo.']);
        }
        MedicalAppointment::create([
            'job_candidate_id' => $kind === 'candidato' ? $person->id : null,
            'personnel_id' => $kind === 'personal' ? $person->id : null,
            'hr_unit_id' => $kind === 'candidato' ? $person->hr_unit_id : HrUnit::where('name', trim((string) $person->cost_control_name))->value('id'),
            'exam_type' => $data['exam_type'], 'scheduled_on' => $data['scheduled_on'], 'notes' => $data['notes'] ?? null, 'user_id' => $request->user()->id,
        ]);

        return redirect()->route('recruitment.exams.index')->with('status', 'Médico programado para '.$person->full_name.'.');
    }

    /** Cambia el estatus. Reprogramar cierra esta cita y crea otra con la nueva fecha, para conservar el historial. */
    public function update(Request $request, MedicalAppointment $appointment): RedirectResponse
    {
        HrUnit::authorize($request->user(), $appointment->hr_unit_id);
        abort_if($appointment->status === 'reprogramado', 422, 'Esta cita ya se reprogramó: cambia la nueva.');
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(MedicalAppointment::STATUSES))],
            'new_date' => ['nullable', 'required_if:status,reprogramado', 'date'],
        ], ['new_date.required_if' => 'Para reprogramar indica la nueva fecha.']);
        DB::transaction(function () use ($appointment, $data, $request) {
            $appointment->update(['status' => $data['status']]);
            if ($data['status'] === 'reprogramado') {
                MedicalAppointment::create($appointment->only(['hr_unit_id', 'job_candidate_id', 'personnel_id', 'exam_type', 'notes'])
                    + ['scheduled_on' => $data['new_date'], 'user_id' => $request->user()->id]);
            }
        });

        return back()->with('status', $data['status'] === 'reprogramado' ? 'Cita reprogramada.' : 'Estatus actualizado.');
    }

    private function candidates(User $user)
    {
        return HrUnit::limit(JobCandidate::query(), $user)->whereIn('status', ['en_proceso', 'contratado'])->whereNull('personnel_id');
    }

    private function people(User $user)
    {
        return Personnel::where('active', true)
            ->when(! HrUnit::seesAll($user), fn ($q) => $q->whereIn('cost_control_name', HrUnit::visibleTo($user)->pluck('name')));
    }
}
