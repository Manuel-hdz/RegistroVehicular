<?php

namespace App\Http\Controllers;

use App\Models\ClinicCompany;
use App\Models\MedicalConsultation;
use App\Models\MedicalExam;
use App\Models\Medicine;
use App\Models\Personnel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Consultas de la clínica; los medicamentos entregados se descuentan de la existencia. */
class MedicalConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('buscar', ''));

        return view('clinic.consultations.index', [
            'consultations' => MedicalConsultation::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', "%{$search}%")->orWhere('employee_number', $search)
                    ->orWhere(function ($names) use ($search) {
                        foreach (preg_split('/\s+/', $search) as $word) {
                            $names->where('full_name', 'like', "%{$word}%");
                        }
                    })))
                ->when(isset(MedicalConsultation::KINDS[$request->query('tipo')]), fn ($q) => $q->where('kind', $request->query('tipo')))
                ->when($request->date('desde'), fn ($q, $date) => $q->whereDate('consulted_at', '>=', $date->toDateString()))
                ->when($request->date('hasta'), fn ($q, $date) => $q->whereDate('consulted_at', '<=', $date->toDateString()))
                ->orderByDesc('consulted_at')->orderByDesc('id')
                ->paginate(25, ['id', 'folio', 'consulted_at', 'kind', 'full_name', 'company', 'disposition', 'attended_by'])->withQueryString(),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
        ]);
    }

    public function create(Request $request): View
    {
        $consultation = new MedicalConsultation(['consulted_at' => now(), 'kind' => 'general', 'disposition' => 'labora',
            'company' => config('compras.company.name'), 'attended_by' => $request->user()->name, 'data' => []]);
        if ($previous = MedicalConsultation::find($request->integer('anterior'))) {
            $consultation->fill($previous->only(['personnel_id', 'full_name', 'employee_number', 'company']) + ['kind' => 'seguimiento', 'data' => ['allergies' => $previous->data['allergies'] ?? null]]);
        }

        return $this->form($consultation);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $request->validate([
            'medicines' => ['nullable', 'array', 'max:30'],
            'medicines.*.id' => ['nullable', Rule::exists('medicines', 'id')->where('active', true)],
            'medicines.*.quantity' => ['nullable', 'required_with:medicines.*.id', 'integer', 'min:1', 'max:10000'],
        ], ['medicines.*.quantity.*' => 'Escribe la cantidad entregada de cada medicamento.']);

        $consultation = DB::transaction(function () use ($data, $request) {
            $consultation = MedicalConsultation::create($data + ['folio' => MedicalConsultation::nextFolio(now()->parse($data['consulted_at'])), 'user_id' => $request->user()->id]);
            $rows = collect($request->input('medicines', []))->filter(fn ($row) => filled($row['id'] ?? null))->groupBy('id')->sortKeys();
            foreach ($rows as $id => $row) {
                Medicine::findOrFail($id)->dispense((int) $row->sum('quantity'), $consultation, $request->user()->id);
            }

            return $consultation;
        });

        return redirect()->route('clinic.consultations.show', $consultation)->with('status', 'Consulta '.$consultation->folio.' registrada.');
    }

    public function show(Request $request, MedicalConsultation $consultation): View
    {
        return view('clinic.consultations.show', [
            'consultation' => $consultation->load(['medicines.medicine:id,name,unit', 'medicines.batch:id,lot']),
            'previous' => $this->samePerson(MedicalConsultation::whereKeyNot($consultation->id), $consultation)->orderByDesc('consulted_at')->limit(20)->get(['id', 'folio', 'consulted_at', 'kind']),
            'exams' => $this->samePerson(MedicalExam::query(), $consultation)->orderByDesc('examined_on')->limit(5)->get(['id', 'folio', 'examined_on', 'exam_type']),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
        ]);
    }

    public function edit(MedicalConsultation $consultation): View
    {
        return $this->form($consultation);
    }

    /** Lo entregado no se cambia aquí: se corrige con un ajuste en Medicamentos. */
    public function update(Request $request, MedicalConsultation $consultation): RedirectResponse
    {
        $consultation->update($this->validated($request));

        return redirect()->route('clinic.consultations.show', $consultation)->with('status', 'Consulta actualizada.');
    }

    private function samePerson(Builder $query, MedicalConsultation $consultation): Builder
    {
        return $consultation->personnel_id ? $query->where('personnel_id', $consultation->personnel_id)
            : $query->whereNull('personnel_id')->where('full_name', $consultation->full_name)->where('company', $consultation->company);
    }

    private function form(MedicalConsultation $consultation): View
    {
        return view('clinic.consultations.form', [
            'consultation' => $consultation,
            'people' => Personnel::where('active', true)->orWhere('id', $consultation->personnel_id)->orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name']),
            'companies' => ClinicCompany::where('active', true)->orderBy('name')->pluck('name'),
            'medicines' => Medicine::where('active', true)->withStock()->orderBy('name')->get()->filter(fn ($medicine) => $medicine->stock > 0),
        ]);
    }

    private function validated(Request $request): array
    {
        $rules = ['data' => ['required', 'array']];
        $names = [];
        foreach (MedicalConsultation::FIELDS as $key => [$label, $max]) {
            $rules["data.$key"] = [in_array($key, MedicalConsultation::REQUIRED, true) ? 'required' : 'nullable', 'string', 'max:'.$max];
            $names["data.$key"] = mb_strtolower($label);
        }
        $data = $request->validate([
            'consulted_at' => ['required', 'date', 'before_or_equal:now'],
            'kind' => ['required', Rule::in(array_keys(MedicalConsultation::KINDS))],
            'personnel_id' => ['nullable', 'exists:personnels,id'],
            'full_name' => ['required', 'string', 'max:120'],
            'employee_number' => ['nullable', 'string', 'max:20'],
            'company' => ['nullable', 'string', 'max:120'],
            'disposition' => ['required', Rule::in(array_keys(MedicalConsultation::DISPOSITIONS))],
            'attended_by' => ['required', 'string', 'max:120'],
        ] + $rules, ['consulted_at.before_or_equal' => 'La consulta no puede tener fecha futura.', 'data.allergies.required' => 'Pregunta por alergias; si no tiene, escribe «Ninguna».'], $names);
        $data['data'] = array_intersect_key($data['data'], MedicalConsultation::FIELDS);

        return $data;
    }
}
