<?php

namespace App\Http\Controllers;

use App\Models\PayrollConcept;
use App\Models\PayrollParameter;
use App\Models\PayrollProfile;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\Personnel;
use App\Services\Payroll\BbvaPayrollFile;
use App\Services\Payroll\MicrosipComparison;
use App\Services\Payroll\MicrosipListing;
use App\Services\Payroll\PayrollRunBuilder;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Nóminas: crear, capturar incidencias, calcular, cerrar, pagar y sacar recibos, dispersión y acumulados. */
class PayrollRunController extends Controller
{
    /** Billetes y monedas del desglose de efectivo. */
    private const CASH = [1000, 500, 200, 100, 50, 20, 10, 5, 2, 1, 0.5];

    public function __construct(private readonly PayrollRunBuilder $builder) {}

    public function index(): View
    {
        // La semana de pago va de jueves a miércoles, como el kardex.
        $start = today()->previous(Carbon::THURSDAY);
        if (today()->isThursday()) {
            $start = today();
        }

        return view('payroll.index', [
            'runs' => PayrollRun::withCount('slips')->withSum('slips as net', 'net')->withSum('slips as bank', 'bank_amount')->withSum('slips as cash', 'cash_amount')
                ->orderByDesc('pay_on')->orderByDesc('id')->paginate(20),
            'units' => Personnel::where('active', true)->whereNotNull('cost_control_name')->where('cost_control_name', '<>', '')->distinct()->orderBy('cost_control_name')->pluck('cost_control_name'),
            'start' => $start,
            'stale' => PayrollParameter::for(today())->staleReason(today()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(PayrollRun::TYPES))],
            'frequency' => ['required_if:type,ordinaria', 'nullable', Rule::in(array_keys(PayrollProfile::FREQUENCIES))],
            'starts_on' => ['required_if:type,ordinaria', 'nullable', 'date'],
            'pay_on' => ['required', 'date'],
            'unit' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['starts_on' => 'inicio del periodo', 'pay_on' => 'fecha de pago', 'frequency' => 'periodicidad']);

        if ($data['type'] === 'aguinaldo') {
            $pay = Carbon::parse($data['pay_on']);
            $data = ['frequency' => null, 'starts_on' => $pay->copy()->startOfYear(), 'ends_on' => $pay->copy()->endOfYear()->startOfDay()] + $data;
        } else {
            $start = Carbon::parse($data['starts_on']);
            $data = ['starts_on' => $start, 'ends_on' => self::periodEnd($start, $data['frequency'])] + $data;
        }

        $run = DB::transaction(function () use ($data, $request) {
            $run = PayrollRun::create($data + ['folio' => PayrollRun::nextFolio(Carbon::parse($data['pay_on'])), 'created_by' => $request->user()->id]);
            if ($this->builder->addPeople($run) === 0) {
                throw ValidationException::withMessages(['starts_on' => 'No hay trabajadores por agregar: revisa la periodicidad en Trabajadores, la unidad o si ya están en otra nómina de esas fechas.']);
            }
            $this->builder->recalculate($run);

            return $run;
        });

        return redirect()->route('payroll.show', $run)->with('status', 'Nómina '.$run->folio.' creada. Captura las incidencias y revisa los avisos.');
    }

    public static function periodEnd(Carbon $start, string $frequency): Carbon
    {
        return match ($frequency) {
            'semanal' => $start->copy()->addDays(6),
            'quincenal' => $start->day <= 15 ? $start->copy()->day(15) : $start->copy()->endOfMonth()->startOfDay(),
            default => $start->copy()->endOfMonth()->startOfDay(),
        };
    }

    public function show(PayrollRun $run): View
    {
        $slips = $run->slips()->get();

        return view('payroll.show', [
            'run' => $run,
            'slips' => $slips,
            'units' => $slips->groupBy(fn ($s) => $s->unit ?: 'Sin unidad')->sortKeys(),
            'employer' => $slips->reduce(function (array $sum, PayrollSlip $slip) {
                foreach ($slip->employer_detail ?? [] as $name => $amount) {
                    $sum[$name] = ($sum[$name] ?? 0) + $amount;
                }

                return $sum;
            }, []),
            'presheets' => $run->isDraft() ? $this->builder->presheets($run) : collect(),
            'parameter' => $parameter = PayrollParameter::for($run->pay_on),
            'stale' => $parameter->staleReason($run->pay_on),
        ]);
    }

    /** Incidencias de varios trabajadores. Llegan en un solo campo JSON: con toda la plantilla se pasaría del límite de campos de PHP. */
    public function incidents(Request $request, PayrollRun $run): RedirectResponse
    {
        $this->draft($run);
        $rows = json_decode((string) $request->input('rows'), true);
        validator(['rows' => $rows], ['rows' => ['required', 'array'], 'rows.*' => ['array']] + array_fill_keys(array_map(fn ($k) => "rows.*.$k", array_keys(PayrollSlip::INPUTS)), ['nullable', 'numeric', 'min:0', 'max:200']),
            ['rows.required' => 'No cambiaste ninguna incidencia.'])->validate();
        $slips = $run->slips()->whereIn('id', array_keys($rows))->get();
        foreach ($slips as $slip) {
            $slip->inputs = array_merge($slip->inputs ?? [], array_map('floatval', array_intersect_key($rows[$slip->id], PayrollSlip::INPUTS)));
            $slip->saveQuietly();
        }
        $this->builder->recalculate($run, $slips->pluck('id')->all());

        return back()->with('status', 'Incidencias guardadas y recibos recalculados ('.$slips->count().').');
    }

    public function recalculate(Request $request, PayrollRun $run): RedirectResponse
    {
        $this->draft($run);
        $added = $request->boolean('agregar') ? $this->builder->addPeople($run) : 0;
        if ($run->type === 'ordinaria' && $request->boolean('kardex')) {
            $this->builder->reloadCardex($run);
        }
        $this->builder->recalculate($run);

        return back()->with('status', 'Nómina recalculada.'.($added ? " Se agregaron $added trabajador(es)." : ''));
    }

    /** Trae las incidencias que enviaron las unidades. */
    public function applyPresheets(PayrollRun $run): RedirectResponse
    {
        $count = $this->builder->applyPresheets($run);

        return back()->with('status', $count ? "Incidencias de las unidades aplicadas a $count trabajador(es)." : 'No hay pre-nóminas enviadas con trabajadores de esta nómina.');
    }

    public function status(Request $request, PayrollRun $run): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(PayrollRun::STATUSES))]])['status'];
        $allowed = ['borrador' => ['cerrada'], 'cerrada' => ['pagada', 'borrador'], 'pagada' => []];
        abort_unless(in_array($status, $allowed[$run->status], true), 422, 'Ese cambio no aplica a esta nómina.');
        if ($status === 'cerrada') {
            if ($run->slips()->where('daily_salary', '<=', 0)->exists()) {
                return back()->withErrors(['status' => 'Hay trabajadores sin sueldo diario: captúralo en Personal y recalcula, o quítalos de la nómina.']);
            }
            if ($run->slips()->doesntExist()) {
                return back()->withErrors(['status' => 'La nómina no tiene trabajadores.']);
            }
        }
        $run->update(match ($status) {
            'cerrada' => ['status' => $status, 'closed_at' => now(), 'closed_by' => $request->user()->id],
            'pagada' => ['status' => $status, 'paid_at' => now()],
            default => ['status' => $status, 'closed_at' => null, 'closed_by' => null],
        });

        return back()->with('status', ['cerrada' => 'Nómina cerrada: ya no se puede modificar.', 'pagada' => 'Nómina marcada como pagada.', 'borrador' => 'Nómina reabierta.'][$status]);
    }

    public function destroy(PayrollRun $run): RedirectResponse
    {
        $this->draft($run);
        $run->delete();

        return redirect()->route('payroll.index')->with('status', 'Borrador '.$run->folio.' eliminado.');
    }

    public function slip(PayrollRun $run, PayrollSlip $slip): View
    {
        return view('payroll.slip', ['run' => $run, 'slip' => $slip->load('lines'), 'concepts' => PayrollConcept::where('active', true)->orderBy('kind')->orderBy('name')->get(),
            'conceptNames' => PayrollConcept::pluck('name', 'id')]);
    }

    /** Agrega (o quita con remove) un bono o descuento solo para esta nómina. */
    public function movement(Request $request, PayrollRun $run, PayrollSlip $slip): RedirectResponse
    {
        $this->draft($run);
        $inputs = $slip->inputs ?? [];
        if ($request->filled('remove')) {
            unset($inputs['manual'][$request->integer('remove')]);
            $inputs['manual'] = array_values($inputs['manual'] ?? []);
        } else {
            $data = $request->validate(['concept_id' => ['required', Rule::exists('payroll_concepts', 'id')->where('active', true)], 'amount' => ['required', 'numeric', 'min:0.01', 'max:999999']],
                [], ['concept_id' => 'concepto', 'amount' => 'importe']);
            $inputs['manual'][] = ['concept_id' => (int) $data['concept_id'], 'amount' => round((float) $data['amount'], 2)];
        }
        $slip->inputs = $inputs;
        $slip->saveQuietly();
        $this->builder->recalculate($run, [$slip->id]);

        return back()->with('status', 'Recibo recalculado.');
    }

    public function removeSlip(PayrollRun $run, PayrollSlip $slip): RedirectResponse
    {
        $this->draft($run);
        $slip->deleteQuietly();

        return redirect()->route('payroll.show', $run)->with('status', $slip->name.' ya no está en esta nómina. Para regresarlo, recalcula con «Agregar a quienes falten».');
    }

    /** Recibos para imprimir: todos, una unidad o uno. */
    public function receipts(Request $request, PayrollRun $run): View
    {
        return view('payroll.receipts', ['run' => $run, 'slips' => $run->slips()->with('lines')
            ->when($request->integer('recibo'), fn ($q, $id) => $q->whereKey($id))->when($request->query('unidad'), fn ($q, $unit) => $q->where('unit', $unit))->where('net', '>', 0)->get()]);
    }

    /** Lista de pago en efectivo con firmas y desglose de billetes. */
    public function cash(PayrollRun $run): View
    {
        $slips = $run->slips()->where('cash_amount', '>', 0)->get();
        $total = array_fill_keys(array_map('strval', self::CASH), 0);
        foreach ($slips as $slip) {
            foreach (self::denominations($slip->cash_amount) as $value => $count) {
                $total[$value] += $count;
            }
        }

        return view('payroll.cash', ['run' => $run, 'units' => $slips->groupBy(fn ($s) => $s->unit ?: 'Sin unidad')->sortKeys(), 'denominations' => $total, 'total' => $slips->sum('cash_amount')]);
    }

    /** @return array<string, int> piezas por denominación (clave en texto: 0.5 no puede ser clave numérica) */
    public static function denominations(float $amount): array
    {
        $cents = (int) round($amount * 100);
        $pieces = [];
        foreach (self::CASH as $value) {
            $pieces[(string) $value] = intdiv($cents, (int) ($value * 100));
            $cents %= (int) ($value * 100);
        }

        return $pieces;
    }

    public function export(PayrollRun $run, string $kind): StreamedResponse
    {
        abort_unless(in_array($kind, ['banco', 'detalle', 'bbva', 'otros'], true), 404);
        if (in_array($kind, ['bbva', 'otros'], true)) {
            $rows = BbvaPayrollFile::groups($run->slips()->get())[$kind];
            abort_if($rows->isEmpty(), 404);

            return response()->streamDownload(fn () => print (BbvaPayrollFile::render($rows)), ($run->isDraft() ? 'BORRADOR-' : '').$run->folio.'-'.$kind.'.txt', ['Content-Type' => 'text/plain']);
        }
        $text = fn (?string $value) => filled($value) ? '="'.str_replace('"', '', $value).'"' : ''; // Que Excel no convierta cuentas y NSS en números.
        if ($kind === 'banco') {
            $rows = $run->slips()->where('bank_amount', '>', 0)->get()
                ->map(fn ($s) => [$s->employee_number, $s->name, $s->rfc, $text($s->account_number), number_format($s->bank_amount, 2, '.', '')]);
            $head = ['No. empleado', 'Nombre', 'RFC', 'Cuenta', 'Importe'];
        } else {
            $slips = $run->slips()->with('lines')->get();
            $columns = $slips->flatMap->lines->sortBy(fn ($l) => $l->kind === 'percepcion' ? 0 : 1)->map(fn ($l) => $l->name)->unique()->values();
            $head = ['No. empleado', 'Nombre', 'RFC', 'NSS', 'Unidad', 'Departamento', 'Puesto', 'Sueldo diario', 'SBC', 'Días pagados', ...$columns,
                'Total percepciones', 'Gravado', 'Total deducciones', 'Neto', 'Banco', 'Efectivo', 'Costo patronal estimado'];
            $rows = $slips->map(function ($s) use ($columns, $text) {
                $amounts = $s->lines->groupBy('name')->map->sum('amount');

                return [$s->employee_number, $s->name, $s->rfc, $text($s->nss), $s->unit, $s->department, $s->position, $s->daily_salary, $s->sbc, $s->days_paid,
                    ...$columns->map(fn ($c) => round($amounts[$c] ?? 0, 2)), $s->gross, $s->taxable, $s->deductions, $s->net, $s->bank_amount, $s->cash_amount, $s->employer_cost];
            });
        }

        return $this->csv($run->folio.'-'.$kind.'.csv', $head, $rows);
    }

    public function compare(PayrollRun $run): View
    {
        abort_unless($run->type === 'ordinaria', 404);

        return view('payroll.compare', ['run' => $run, 'result' => null]);
    }

    /** Compara con el listado de Microsip. El archivo solo se lee: ni él ni el resultado se guardan. */
    public function compareFile(Request $request, PayrollRun $run, MicrosipListing $reader, MicrosipComparison $comparison, SystemAudit $audit): View|StreamedResponse
    {
        abort_unless($run->type === 'ordinaria', 404);
        $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'max:15360']], ['file.extensions' => 'El archivo debe ser un Excel .xlsx.'], ['file' => 'listado de Microsip']);
        try {
            $listing = $reader->read($request->file('file')->getRealPath(), array_unique([$run->ends_on->toDateString(), $run->pay_on->toDateString()]));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        $result = $comparison->compare($run, $listing);
        $audit->record('payroll.compared', 'Comparación de la nómina '.$run->folio.' con Microsip', ['subject_type' => 'payroll_runs', 'subject_id' => (string) $run->id]);
        if ($request->input('formato') !== 'csv') {
            return view('payroll.compare', ['run' => $run, 'listing' => $listing, 'result' => $result]);
        }
        $groups = MicrosipComparison::GROUPS;
        $head = ['No. empleado', 'Nombre', 'Unidad', 'Resultado', 'Sueldo diario Microsip', 'Sueldo diario sistema'];
        foreach ([...array_values($groups), 'Neto'] as $label) {
            array_push($head, "$label Microsip", "$label sistema");
        }
        $blank = array_fill(0, 2 * count($groups), '');
        $rows = $result['rows']->map(fn ($r) => [$r['number'], $r['name'], $r['unit'], MicrosipComparison::STATUSES[$r['status']], $r['daily_theirs'], $r['daily_ours'],
            ...collect($groups)->keys()->flatMap(fn ($key) => [$r['groups'][$key]['theirs'] ?? '', $r['groups'][$key]['ours'] ?? ''])->all(), $r['net_theirs'], $r['net_ours']])
            ->concat($result['only_microsip']->map(fn ($r) => ['', $r['name'], '', 'Solo en Microsip: '.$r['reason'], '', '', ...$blank, $r['net'], '']))
            ->concat($result['only_system']->map(fn ($s) => [$s->employee_number, $s->name, $s->unit, 'Solo en el sistema', '', $s->daily_salary, ...$blank, '', $s->net]));

        return $this->csv($run->folio.'-microsip.csv', $head, $rows);
    }

    /** Acumulado del año por trabajador; solo nóminas cerradas o pagadas. */
    public function accumulated(Request $request): View|StreamedResponse
    {
        $year = $request->integer('anio') ?: today()->year;
        $rows = PayrollSlip::whereHas('run', fn ($q) => $q->where('status', '<>', 'borrador')->whereDate('pay_on', '>=', "$year-01-01")->whereDate('pay_on', '<=', "$year-12-31"))
            ->selectRaw('personnel_id, MAX(employee_number) as employee_number, MAX(name) as name, MAX(unit) as unit, COUNT(*) as receipts, SUM(gross) as gross, SUM(taxable) as taxable,
                SUM(isr) as isr, SUM(subsidy) as subsidy, SUM(imss) as imss, SUM(net) as net, SUM(bank_amount) as bank_amount, SUM(cash_amount) as cash_amount, SUM(employer_cost) as employer_cost')
            ->groupBy('personnel_id')->orderByRaw('MAX(name)')->get();
        if ($request->query('formato') === 'csv') {
            return $this->csv("nomina-acumulado-$year.csv", ['No. empleado', 'Nombre', 'Unidad', 'Recibos', 'Percepciones', 'Gravado', 'ISR retenido', 'Subsidio', 'IMSS', 'Neto', 'Banco', 'Efectivo', 'Costo patronal estimado'],
                $rows->map(fn ($r) => [$r->employee_number, $r->name, $r->unit, $r->receipts, $r->gross, $r->taxable, $r->isr, $r->subsidy, $r->imss, $r->net, $r->bank_amount, $r->cash_amount, $r->employer_cost]));
        }

        return view('payroll.accumulated', ['rows' => $rows, 'year' => $year]);
    }

    private function csv(string $name, array $head, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function draft(PayrollRun $run): void
    {
        abort_unless($run->isDraft(), 422, 'La nómina ya está cerrada.');
    }
}
