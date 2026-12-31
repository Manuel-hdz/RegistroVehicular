<?php

namespace App\Http\Controllers;

use App\Models\PayrollConcept;
use App\Models\PayrollParameter;
use App\Models\PayrollProfile;
use App\Models\PayrollRecurring;
use App\Models\Personnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Configuración de nómina: forma de pago por trabajador, bonos y descuentos fijos, conceptos y valores del año. */
class PayrollSettingsController extends Controller
{
    private const PAYMENT_MESSAGES = ['payment_value.lte' => 'Lo que va al banco no puede ser más que el neto a pagar.'];

    public function workers(Request $request): View
    {
        $search = trim((string) $request->query('buscar'));

        return view('payroll.workers', [
            'people' => Personnel::where('active', true)
                ->when($request->query('unidad'), fn ($q, $unit) => $q->where('cost_control_name', $unit))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => collect(explode(' ', $search))->filter()->each(fn ($word) => $w->where(fn ($x) => $x
                    ->where('first_name', 'like', "%$word%")->orWhere('last_name', 'like', "%$word%")->orWhere('middle_name', 'like', "%$word%")->orWhere('employee_number', 'like', "%$word%")))))
                ->when($request->query('ver') === 'sin_sueldo', fn ($q) => $q->where(fn ($w) => $w->whereNull('daily_salary')->orWhere('daily_salary', '<=', 0)))
                ->orderBy('last_name')->orderBy('first_name')->paginate(50)->withQueryString(),
            'profiles' => PayrollProfile::all()->keyBy('personnel_id'),
            'units' => Personnel::where('active', true)->whereNotNull('cost_control_name')->where('cost_control_name', '<>', '')->distinct()->orderBy('cost_control_name')->pluck('cost_control_name'),
            'editing' => ($person = Personnel::find($request->integer('editar'))) ? (PayrollProfile::where('personnel_id', $person->id)->first() ?? new PayrollProfile(['personnel_id' => $person->id])) : null,
            'person' => $person,
        ]);
    }

    public function saveWorker(Request $request, Personnel $personnel): RedirectResponse
    {
        $data = $request->validate($this->paymentRules() + [
            'registered_sbc' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'infonavit_type' => ['nullable', Rule::in(array_keys(PayrollProfile::INFONAVIT_TYPES))],
            'infonavit_value' => ['required_with:infonavit_type', 'nullable', 'numeric', 'min:0.01', $request->input('infonavit_type') === 'porcentaje' ? 'max:30' : 'max:99999'],
            'alimony_percent' => ['nullable', 'numeric', 'min:0', 'max:90'],
        ], self::PAYMENT_MESSAGES, ['payment_value' => 'cantidad', 'agreed_net' => 'neto a pagar', 'infonavit_value' => 'valor del INFONAVIT', 'registered_sbc' => 'SBC registrado', 'alimony_percent' => 'pensión alimenticia']);
        PayrollProfile::updateOrCreate(['personnel_id' => $personnel->id], ['included' => $request->boolean('included')] + $this->withoutUnusedValue($data));

        return redirect()->route('payroll.workers', $request->only('unidad', 'buscar', 'page'))->with('status', 'Datos de nómina de '.$personnel->full_name.' guardados.');
    }

    /** Misma periodicidad y forma de pago para los marcados; no toca su INFONAVIT, SBC ni pensión. */
    public function saveWorkers(Request $request): RedirectResponse
    {
        $data = $request->validate(['personnel' => ['required', 'array', 'max:300'], 'personnel.*' => ['integer', 'exists:personnels,id']] + $this->paymentRules(),
            ['personnel.required' => 'Marca al menos a un trabajador.'] + self::PAYMENT_MESSAGES, ['payment_value' => 'cantidad', 'agreed_net' => 'neto a pagar']);
        $ids = $data['personnel'];
        unset($data['personnel']);
        foreach ($ids as $id) {
            PayrollProfile::updateOrCreate(['personnel_id' => $id], $this->withoutUnusedValue($data));
        }

        return back()->with('status', 'Forma de pago aplicada a '.count($ids).' trabajador(es).');
    }

    private function paymentRules(): array
    {
        return [
            'frequency' => ['required', Rule::in(array_keys(PayrollProfile::FREQUENCIES))],
            'payment_mode' => ['required', Rule::in(array_keys(PayrollProfile::PAYMENT_MODES))],
            'payment_value' => ['required_if:payment_mode,'.implode(',', PayrollProfile::MODES_WITH_VALUE), 'nullable', 'numeric', request('payment_mode') === 'neto' ? 'min:0' : 'min:0.01', request('payment_mode') === 'porcentaje' ? 'max:100' : 'max:999999',
                ...(request('payment_mode') === 'neto' ? ['lte:agreed_net'] : [])],
            'agreed_net' => ['required_if:payment_mode,neto', 'nullable', 'numeric', 'min:0.01', 'max:999999'],
        ];
    }

    private function withoutUnusedValue(array $data): array
    {
        return ($data['payment_mode'] === 'neto' ? [] : ['agreed_net' => null])
            + (in_array($data['payment_mode'], PayrollProfile::MODES_WITH_VALUE, true) ? [] : ['payment_value' => null]) + $data;
    }

    public function recurrings(): View
    {
        return view('payroll.recurrings', [
            'recurrings' => PayrollRecurring::with(['personnel', 'concept'])->withSum(['lines as applied' => fn ($q) => $q->whereHas('slip.run', fn ($r) => $r->where('status', '<>', 'borrador'))], 'amount')
                ->orderByDesc('active')->orderByDesc('id')->paginate(50),
            'people' => Personnel::where('active', true)->orderBy('last_name')->orderBy('first_name')->get(),
            'concepts' => PayrollConcept::where('active', true)->orderBy('kind')->orderBy('name')->get(),
        ]);
    }

    public function storeRecurring(Request $request): RedirectResponse
    {
        PayrollRecurring::create($request->validate([
            'personnel_id' => ['required', 'exists:personnels,id'],
            'payroll_concept_id' => ['required', Rule::exists('payroll_concepts', 'id')->where('active', true)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'total' => ['nullable', 'numeric', 'gte:amount', 'max:9999999'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], ['total.gte' => 'El total no puede ser menor que el importe por nómina.'], ['personnel_id' => 'trabajador', 'payroll_concept_id' => 'concepto', 'amount' => 'importe', 'starts_on' => 'fecha de inicio', 'ends_on' => 'fecha de fin']));

        return back()->with('status', 'Movimiento fijo guardado. Entra en la próxima nómina que calcules.');
    }

    public function toggleRecurring(PayrollRecurring $recurring): RedirectResponse
    {
        $recurring->update(['active' => ! $recurring->active]);

        return back()->with('status', $recurring->active ? 'Movimiento reactivado.' : 'Movimiento detenido.');
    }

    public function settings(): View
    {
        return view('payroll.settings', [
            'parameters' => PayrollParameter::orderByDesc('effective_on')->get(),
            'concepts' => PayrollConcept::orderByDesc('active')->orderBy('kind')->orderBy('name')->get(),
            'current' => $current = PayrollParameter::for(today()),
            'stale' => $current->staleReason(today()),
        ]);
    }

    /** Un renglón por fecha de vigencia: repetir la fecha lo corrige. */
    public function saveParameters(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'effective_on' => ['required', 'date'],
            'uma' => ['required', 'numeric', 'min:1', 'max:9999'],
            'minimum_wage' => ['required', 'numeric', 'min:1', 'max:99999'],
            'subsidy_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'subsidy_limit' => ['required', 'numeric', 'min:0', 'max:999999'],
            'risk_premium' => ['nullable', 'numeric', 'min:0.5', 'max:15'],
            'state_tax_percent' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'vacation_bonus_percent' => ['required', 'numeric', 'min:25', 'max:500'],
            'aguinaldo_days' => ['required', 'numeric', 'min:15', 'max:365'],
            'overtime_day_hours' => ['nullable', 'numeric', 'min:1', 'max:12'],
        ], ['vacation_bonus_percent.min' => 'La prima vacacional no puede ser menor a 25% (LFT art. 80).', 'aguinaldo_days.min' => 'El aguinaldo no puede ser menor a 15 días (LFT art. 87).'],
            ['effective_on' => 'fecha de vigencia', 'uma' => 'UMA', 'minimum_wage' => 'salario mínimo', 'subsidy_percent' => 'porcentaje del subsidio', 'subsidy_limit' => 'tope del subsidio', 'risk_premium' => 'prima de riesgo']);
        $data['seventh_day'] = $request->boolean('seventh_day');
        $row = PayrollParameter::whereDate('effective_on', $data['effective_on'])->first();
        $row ? $row->update($data) : PayrollParameter::create($data);

        return back()->with('status', 'Valores guardados. Recalcula las nóminas en borrador para que los tomen.');
    }

    public function saveConcept(Request $request, ?PayrollConcept $concept = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('payroll_concepts', 'name')->ignore($concept)],
            'kind' => [$concept ? 'exclude' : 'required', Rule::in(array_keys(PayrollConcept::KINDS))],
            'sat_code' => ['nullable', 'digits:3'],
        ], ['name.unique' => 'Ya existe un concepto con ese nombre.'], ['name' => 'nombre', 'sat_code' => 'clave SAT']) + ['taxable' => $request->boolean('taxable'), 'integrates' => $request->boolean('integrates')];
        $concept ? $concept->update($data + ['active' => $request->boolean('active')]) : PayrollConcept::create($data);

        return back()->with('status', 'Concepto guardado.');
    }
}
