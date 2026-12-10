<?php

namespace App\Http\Controllers;

use App\Models\MedicalExam;
use App\Models\Personnel;
use App\Support\MedicalExamForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Clínica: historiales clínicos (exámenes de ingreso, periódicos y de empresas externas). Cada consulta queda en la bitácora. */
class MedicalExamController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('buscar', ''));
        $type = (string) $request->query('tipo', '');
        $year = $request->integer('anio') ?: null;
        $status = (string) $request->query('estado', 'activos');

        $exams = MedicalExam::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%")
                ->orWhere('employee_number', $search)
                ->orWhere(function ($names) use ($search) {
                    foreach (preg_split('/\s+/', $search) as $word) {
                        $names->where('full_name', 'like', "%{$word}%");
                    }
                })))
            ->when($type !== '', fn ($q) => $q->where('exam_type', $type))
            ->when($year, fn ($q) => $q->where('examined_on', '>=', "$year-01-01")->where('examined_on', '<', ($year + 1).'-01-01'))
            // Inactivo = ligado a un empleado dado de baja; los externos y los no ligados cuentan como activos.
            ->when($status === 'activos', fn ($q) => $q->where(fn ($w) => $w->whereNull('personnel_id')->orWhereHas('personnel', fn ($p) => $p->where('active', true))))
            ->when($status === 'inactivos', fn ($q) => $q->whereHas('personnel', fn ($p) => $p->where('active', false)))
            ->orderByDesc('examined_on')->orderByDesc('folio')
            ->paginate(25, ['id', 'folio', 'exam_type', 'full_name', 'employee_number', 'company', 'position', 'examined_on', 'doctor', 'next_exam_on'])
            ->withQueryString();

        $today = now()->toDateString();

        return view('clinic.index', [
            'exams' => $exams, 'search' => $search, 'type' => $type, 'year' => $year, 'status' => $status,
            'overdue' => $this->pendingPeriodics()->where('next_exam_on', '<', $today)->count(),
            'upcoming' => $this->pendingPeriodics()->where('next_exam_on', '>=', $today)->where('next_exam_on', '<=', now()->addDays(30)->toDateString())->count(),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
        ]);
    }

    /** Pestaña Periódicos: todos los periódicos programados de personal activo, agrupados por unidad. */
    public function periodic(Request $request): View
    {
        return view('clinic.periodic', [
            'groups' => $this->pendingPeriodics()->with('personnel:id,department')->orderBy('next_exam_on')
                ->get(['id', 'folio', 'full_name', 'employee_number', 'position', 'examined_on', 'next_exam_on', 'personnel_id'])
                ->groupBy(fn ($exam) => $exam->personnel?->department ?: 'SIN UNIDAD')->sortKeys(),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
        ]);
    }

    /** Reportes de SISAD: exámenes por empresa, actividad diaria y resultados de periódicos. */
    public function reports(Request $request): View
    {
        $report = in_array($request->query('reporte'), ['examenes', 'semanal', 'resultados'], true) ? $request->query('reporte') : 'examenes';
        $from = $request->date('desde') ?? now()->startOfMonth();
        $to = $request->date('hasta') ?? now();
        $exams = MedicalExam::where('examined_on', '>=', $from->toDateString())->where('examined_on', '<=', $to->toDateString())
            ->when($report === 'resultados', fn ($q) => $q->where('exam_type', 'periodico'))
            ->orderBy('examined_on')->orderBy('folio')
            ->get($report === 'resultados' ? ['*'] : ['id', 'folio', 'exam_type', 'full_name', 'company', 'position', 'examined_on']);

        return view('clinic.reports', ['report' => $report, 'from' => $from, 'to' => $to, 'exams' => $exams]);
    }

    public function create(Request $request): View
    {
        $exam = new MedicalExam(['examined_on' => now(), 'exam_type' => 'ingreso', 'company' => config('compras.company.name'),
            'doctor' => \App\Models\ClinicDoctor::designated()?->name ?? $request->user()->name]);
        if ($person = Personnel::find($request->integer('personnel_id'))) {
            $exam->fill(['personnel_id' => $person->id, 'employee_number' => $person->employee_number, 'full_name' => $person->full_name,
                'position' => $person->position, 'exam_type' => 'periodico']);
        }

        return view('clinic.form', $this->formData($exam));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $exam = DB::transaction(function () use ($data, $request) {
            $exam = MedicalExam::create($data + ['folio' => MedicalExam::nextFolio(now()->parse($data['examined_on'])), 'user_id' => $request->user()->id]);
            // El examen anterior de la misma persona ya no espera su periódico: lo reemplaza este.
            $this->samePerson($exam)->update(['next_exam_on' => null]);

            return $exam;
        });

        return redirect()->route('clinic.show', $exam)->with('status', 'Historial '.$exam->folio.' registrado.');
    }

    public function show(Request $request, MedicalExam $exam): View
    {
        return view('clinic.show', [
            'exam' => $exam->load(['personnel:id,employee_number,first_name,last_name,middle_name', 'user:id,name']),
            'history' => $this->samePerson($exam)->orderByDesc('examined_on')->get(['id', 'folio', 'exam_type', 'examined_on']),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
            'canDelete' => $request->user()->canDeleteAnyRecord(),
        ]);
    }

    public function edit(MedicalExam $exam): View
    {
        return view('clinic.form', $this->formData($exam));
    }

    public function update(Request $request, MedicalExam $exam): RedirectResponse
    {
        // Ya editado aquí: una nueva importación de SISAD no lo sobrescribe.
        $exam->update($this->validated($request) + ['legacy_source' => null]);

        return redirect()->route('clinic.show', $exam)->with('status', 'Historial actualizado.');
    }

    public function destroy(Request $request, MedicalExam $exam): RedirectResponse
    {
        abort_unless($request->user()->canDeleteAnyRecord(), 403);
        $exam->delete();

        return redirect()->route('clinic.index')->with('status', 'Historial '.$exam->folio.' eliminado.');
    }

    public function print(MedicalExam $exam): View
    {
        return view('clinic.print', ['exam' => $exam, 'company' => config('compras.company'),
            'doctor' => \App\Models\ClinicDoctor::where('name', $exam->doctor)->first()]);
    }

    private function pendingPeriodics()
    {
        // Los dados de baja ya no necesitan su periódico.
        return MedicalExam::whereNotNull('next_exam_on')
            ->where(fn ($q) => $q->whereNull('personnel_id')->orWhereHas('personnel', fn ($p) => $p->where('active', true)));
    }

    private function samePerson(MedicalExam $exam)
    {
        return MedicalExam::whereKeyNot($exam->id)->where(fn ($q) => $exam->personnel_id
            ? $q->where('personnel_id', $exam->personnel_id)
            : $q->whereNull('personnel_id')->where('full_name', $exam->full_name));
    }

    private function formData(MedicalExam $exam): array
    {
        return ['exam' => $exam, 'companies' => \App\Models\ClinicCompany::where('active', true)->orderBy('name')->pluck('name'), 'people' => Personnel::orderBy('first_name')->orderBy('last_name')
            ->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name', 'position'])];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'exam_type' => ['required', Rule::in(array_keys(MedicalExamForm::EXAM_TYPES))],
            'examined_on' => ['required', 'date', 'before_or_equal:today'],
            'personnel_id' => ['nullable', 'exists:personnels,id'],
            'employee_number' => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'position' => ['nullable', 'string', 'max:120'],
            'doctor' => ['nullable', 'string', 'max:120'],
            'next_exam_on' => ['nullable', 'date', 'after:examined_on'],
        ] + MedicalExamForm::rules());

        return [
            'exam_type' => $data['exam_type'], 'examined_on' => $data['examined_on'], 'personnel_id' => $data['personnel_id'] ?? null,
            'employee_number' => $data['employee_number'] ?? null, 'full_name' => trim($data['full_name']), 'company' => $data['company'] ?? null,
            'position' => $data['position'] ?? null, 'doctor' => \App\Models\ClinicDoctor::forExam($data['examined_on'], $data['doctor'] ?? null), 'next_exam_on' => $data['next_exam_on'] ?? null,
            'data' => MedicalExamForm::clean($data['data'] ?? [], $data['work_history'] ?? []),
        ];
    }
}
