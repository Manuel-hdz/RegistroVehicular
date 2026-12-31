<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\PayrollPresheet;
use App\Models\PayrollPresheetDesignee;
use App\Models\PayrollPresheetEntry;
use App\Models\PayrollSlip;
use App\Services\Payroll\PayrollRunBuilder;
use App\Support\PresheetDeadline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Pre-nómina: cada unidad captura las incidencias de su gente y las envía a RH. Aquí nunca se muestran sueldos ni importes. */
class PayrollPresheetController extends Controller
{
    public function __construct(private readonly PayrollRunBuilder $builder) {}

    public function index(Request $request): View
    {
        $request->validate(['semana' => ['nullable', 'date']]);
        $start = self::weekStart($request->query('semana') ? Carbon::parse($request->query('semana')) : today());

        return view('presheets.index', [
            'start' => $start,
            'units' => PayrollPresheetDesignee::units($request->user())->get(),
            'deadline' => PresheetDeadline::for($start),
            'custom' => PresheetDeadline::isCustom($start),
            'sheets' => PayrollPresheet::with('submitter')->withCount('entries')->whereDate('starts_on', $start->toDateString())->get()->keyBy('hr_unit_id'),
        ]);
    }

    public function edit(Request $request, HrUnit $unit, string $week): View
    {
        $start = $this->week($request, $unit, $week);
        $sheet = $this->find($unit, $start);
        $people = $this->people($unit, $start);
        $entries = $sheet?->entries()->get()->keyBy('personnel_id') ?? collect();

        return view('presheets.edit', [
            'unit' => $unit, 'start' => $start, 'end' => $start->copy()->addDays(6), 'sheet' => $sheet, 'people' => $people, 'entries' => $entries,
            // Quien aún no se ha guardado toma lo del kardex; el checador siempre se muestra como referencia.
            'suggested' => $this->builder->incidents($start, $start->copy()->addDays(6), $people),
            'deadline' => PresheetDeadline::for($start),
            'canCapture' => ! $sheet?->isSent() && $request->user()->canPerform('prenomina', 'capturar'),
        ]);
    }

    /** Guarda a toda la unidad; con «enviar» queda cerrada para la unidad. Llega en un solo campo JSON, como las incidencias de la nómina. */
    public function update(Request $request, HrUnit $unit, string $week): RedirectResponse
    {
        $start = $this->week($request, $unit, $week);
        $people = $this->people($unit, $start)->keyBy('id');
        $rows = json_decode((string) $request->input('rows'), true);
        $rules = ['rows' => ['required', 'array'], 'rows.*' => ['array'], 'rows.*.notes' => ['nullable', 'string', 'max:255']];
        foreach (array_keys(PayrollSlip::INPUTS) as $key) {
            $rules["rows.*.$key"] = ['nullable', 'numeric', 'min:0', str_contains($key, 'hours') ? 'max:100' : 'max:7'];
        }
        validator(['rows' => $rows], $rules, ['rows.required' => 'No hay trabajadores que guardar.', 'rows.*.*.max' => 'Hay una cantidad fuera de rango: los días van de 0 a 7 y las observaciones, hasta 255 letras.'])->validate();
        $rows = array_intersect_key($rows, $people->all());
        foreach ($rows as $id => $row) {
            if (array_sum(array_map('floatval', array_intersect_key($row, array_flip(['absences', 'leave', 'sick', 'vacation'])))) > 7) {
                throw ValidationException::withMessages(['rows' => $people[$id]->full_name.': faltas, permisos, incapacidad y vacaciones suman más de 7 días.']);
            }
        }
        $send = $request->boolean('enviar');
        if ($send && $people->keys()->diff(array_keys($rows))->isNotEmpty()) {
            throw ValidationException::withMessages(['rows' => 'La lista de trabajadores cambió: vuelve a abrir la pantalla y revisa antes de enviar.']);
        }

        DB::transaction(function () use ($unit, $start, $rows, $send, $request) {
            PayrollPresheet::firstOrCreate(['hr_unit_id' => $unit->id, 'starts_on' => $start], ['ends_on' => $start->copy()->addDays(6)]);
            $sheet = PayrollPresheet::where('hr_unit_id', $unit->id)->whereDate('starts_on', $start->toDateString())->lockForUpdate()->first();
            abort_if($sheet->isSent(), 422, 'Esta pre-nómina ya se envió. Pide a Recursos Humanos que la devuelva.');
            $sheet->entries()->whereNotIn('personnel_id', array_keys($rows))->delete();
            foreach ($rows as $id => $row) {
                PayrollPresheetEntry::updateOrCreate(['payroll_presheet_id' => $sheet->id, 'personnel_id' => $id], [
                    'inputs' => array_filter(array_map('floatval', array_intersect_key($row, PayrollSlip::INPUTS))), 'notes' => trim((string) ($row['notes'] ?? '')) ?: null]);
            }
            if ($send) {
                $sheet->update(['status' => 'enviada', 'submitted_by' => $request->user()->id, 'submitted_at' => now()]);
            }
        });

        return $send ? redirect()->route('presheets.index', ['semana' => $start->toDateString()])->with('status', 'Pre-nómina de '.$unit->name.' enviada a Recursos Humanos.')
            : back()->with('status', 'Pre-nómina guardada. Todavía no se envía.');
    }

    /** La regresa a captura para que la unidad corrija. */
    public function reopen(Request $request, HrUnit $unit, string $week): RedirectResponse
    {
        $sheet = $this->find($unit, $this->week($request, $unit, $week));
        abort_unless($sheet?->isSent(), 422, 'Esta pre-nómina no se ha enviado.');
        $sheet->update(['status' => 'borrador', 'submitted_by' => null, 'submitted_at' => null]);

        return back()->with('status', 'Pre-nómina devuelta a '.$unit->name.' para corregir.');
    }

    /** La semana de pago va de jueves a miércoles. */
    public static function weekStart(Carbon $date): Carbon
    {
        return $date->isThursday() ? $date->copy()->startOfDay() : $date->copy()->previous(Carbon::THURSDAY);
    }

    private function week(Request $request, HrUnit $unit, string $week): Carbon
    {
        abort_unless(PayrollPresheetDesignee::units($request->user())->whereKey($unit->id)->exists(), 403);
        abort_unless(Carbon::canBeCreatedFromFormat($week, 'Y-m-d'), 404);
        $start = Carbon::createFromFormat('Y-m-d', $week)->startOfDay();
        abort_unless($start->isThursday() && $start->lte(today()->addWeek()), 404);

        return $start;
    }

    private function find(HrUnit $unit, Carbon $start): ?PayrollPresheet
    {
        return PayrollPresheet::with('submitter')->where('hr_unit_id', $unit->id)->whereDate('starts_on', $start->toDateString())->first();
    }

    /** Los mismos que entrarían a la nómina semanal de la unidad. */
    private function people(HrUnit $unit, Carbon $start): Collection
    {
        return $this->builder->unitPeople($unit, $start)->orderBy('last_name')->orderBy('middle_name')->orderBy('first_name')->get();
    }
}
