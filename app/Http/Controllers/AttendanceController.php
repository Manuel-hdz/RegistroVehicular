<?php

namespace App\Http\Controllers;

use App\Models\AttendancePunch;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Models\WorkShift;
use App\Services\AttendanceCalculator;
use App\Services\SystemAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Asistencia a partir del checador: día, periodo, pase al cardex y turnos. */
class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceCalculator $calculator)
    {
    }

    public function daily(Request $request): View
    {
        $date = ($request->date('fecha') ?? now())->startOfDay();
        $department = trim((string) $request->query('departamento', ''));
        $status = (string) $request->query('estado', '');
        $people = $this->people($date, $date, $department, trim((string) $request->query('buscar', '')));
        $rows = $this->calculator->rows($people, $date, $date);
        $counts = $rows->countBy('status');
        if ($status !== '') {
            $rows = $rows->where('status', $status);
        }

        return view('attendance.daily', [
            'date' => $date,
            'department' => $department,
            'status' => $status,
            'search' => trim((string) $request->query('buscar', '')),
            'departments' => $this->departments(),
            'rows' => $rows->sortBy([fn ($a, $b) => array_search($a['status'], AttendanceCalculator::PRIORITY) <=> array_search($b['status'], AttendanceCalculator::PRIORITY),
                fn ($a, $b) => strcmp($a['personnel']->full_name, $b['personnel']->full_name)])->values(),
            'counts' => $counts,
            'lastPunch' => AttendancePunch::max('punched_at'),
            'canCardex' => $request->user()->canPerform('rrhh', 'cardex'),
            // Fotos del checador web, por colaborador y hora exacta, para ligarlas a su entrada o salida.
            'photos' => AttendancePunch::whereNotNull('photo_path')->whereIn('personnel_id', $people->pluck('id'))
                ->whereBetween('punched_at', [$date->copy()->subDay(), $date->copy()->addDays(2)])
                ->get(['id', 'personnel_id', 'punched_at'])
                ->keyBy(fn ($punch) => $punch->personnel_id.'|'.$punch->punched_at->format('Y-m-d H:i:s')),
        ]);
    }

    public function period(Request $request): View|StreamedResponse
    {
        $from = ($request->date('desde') ?? now()->startOfMonth())->startOfDay();
        $to = ($request->date('hasta') ?? now())->startOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 62) {
            $to = $from->copy()->addDays(62);
        }
        $department = trim((string) $request->query('departamento', ''));
        $person = $request->integer('personnel_id') ? Personnel::with('workShift')->find($request->integer('personnel_id')) : null;
        $people = $person ? collect([$person]) : $this->people($from, $to, $department, trim((string) $request->query('buscar', '')));
        $rows = $this->calculator->rows($people, $from, $to);
        $summary = $this->calculator->summary($rows)->sortBy(fn ($row) => $row['personnel']->full_name)->values();

        if ($request->query('exportar')) {
            return $this->export($person ? $rows : $summary, (bool) $person, $from, $to);
        }

        return view('attendance.period', [
            'from' => $from,
            'to' => $to,
            'department' => $department,
            'search' => trim((string) $request->query('buscar', '')),
            'departments' => $this->departments(),
            'person' => $person,
            'rows' => $person ? $rows : collect(),
            'summary' => $summary,
        ]);
    }

    /** Pasa al cardex la asistencia calculada de un día: A a quien checó y F a quien faltó. No toca lo ya capturado. */
    public function toCardex(Request $request): RedirectResponse
    {
        $data = $request->validate(['fecha' => ['required', 'date', 'before_or_equal:today']]);
        $date = Carbon::parse($data['fecha'])->startOfDay();
        $rows = $this->calculator->rows($this->people($date, $date), $date, $date);
        $created = ['A' => 0, 'F' => 0];

        DB::transaction(function () use ($rows, $date, $request, &$created) {
            foreach ($rows as $row) {
                $code = match ($row['status']) {
                    'asistencia', 'retardo', 'incompleta', 'sin_turno' => 'A',
                    'falta' => 'F',
                    default => null,
                };
                if (! $code || $row['cardex']) {
                    continue;
                }
                PersonnelCardexEntry::create([
                    'personnel_id' => $row['personnel']->id,
                    'entry_date' => $date->toDateString(),
                    'code' => $code,
                    'notes' => $row['status'] === 'retardo' ? 'Retardo de '.$row['late_minutes'].' min (checador)' : 'Desde el checador',
                    'updated_by' => $request->user()->id,
                ]);
                $created[$code]++;
            }
        });

        app(SystemAudit::class)->record('created', 'Asistencia del '.$date->format('d/m/Y').' pasada al cardex: '.$created['A'].' asistencias, '.$created['F'].' faltas.', ['subject_type' => 'personnel_cardex_entries']);

        return back()->with('status', 'Cardex del '.$date->format('d/m/Y').': '.$created['A'].' asistencias y '.$created['F'].' faltas registradas. Lo ya capturado no se modificó.');
    }

    public function shifts(Request $request): View
    {
        return view('attendance.shifts', [
            'shifts' => WorkShift::withCount(['personnel' => fn ($q) => $q->where('active', true)])->orderByDesc('active')->orderBy('start_time')->get(),
            'departments' => $this->departments(),
            'unassigned' => Personnel::where('active', true)->whereNull('work_shift_id')->count(),
            'people' => Personnel::where('active', true)->with('workShift')->orderBy('last_name')->orderBy('first_name')->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name', 'department', 'work_shift_id']),
            'canEdit' => $request->user()->canPerform('rrhh', 'personal'),
        ]);
    }

    public function storeShift(Request $request): RedirectResponse
    {
        WorkShift::create($this->validateShift($request));

        return back()->with('status', 'Turno creado.');
    }

    public function updateShift(Request $request, WorkShift $shift): RedirectResponse
    {
        $shift->update($this->validateShift($request, $shift));

        return back()->with('status', 'Turno actualizado.');
    }

    /** Asigna un turno a un departamento completo o a colaboradores seleccionados. */
    public function assignShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'work_shift_id' => ['nullable', 'exists:work_shifts,id'],
            'department' => ['nullable', 'string', 'max:120'],
            'personnel_ids' => ['nullable', 'array'],
            'personnel_ids.*' => ['integer'],
        ]);
        $query = Personnel::where('active', true);
        if (! empty($data['personnel_ids'])) {
            $query->whereIn('id', $data['personnel_ids']);
        } elseif (! empty($data['department'])) {
            $query->where('department', $data['department']);
        } else {
            return back()->withErrors(['department' => 'Elige un departamento o selecciona colaboradores.']);
        }
        $count = $query->update(['work_shift_id' => $data['work_shift_id'] ?? null]);
        $shift = isset($data['work_shift_id']) ? WorkShift::find($data['work_shift_id'])?->name : 'sin turno';
        app(SystemAudit::class)->record('updated', $count.' colaboradores asignados a '.$shift.'.', ['subject_type' => 'personnels']);

        return back()->with('status', $count.' colaboradores quedaron en '.$shift.'.');
    }

    private function validateShift(Request $request, ?WorkShift $shift = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('work_shifts', 'name')->ignore($shift?->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'rest_days' => ['nullable', 'array'],
            'rest_days.*' => ['integer', 'between:1,7'],
            'notes' => ['nullable', 'string', 'max:255'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['rest_days'] = collect($data['rest_days'] ?? [])->unique()->sort()->implode(',');
        $data['active'] = $request->boolean('active');

        return $data;
    }

    /**
     * Colaboradores a considerar: activos con turno asignado o con checadas en el periodo.
     *
     * @return Collection<int, Personnel>
     */
    private function people(Carbon $from, Carbon $to, string $department = '', string $search = ''): Collection
    {
        return Personnel::query()
            ->with('workShift')
            ->where(fn (Builder $q) => $q->where(fn ($w) => $w->where('active', true)->whereNotNull('work_shift_id'))
                ->orWhereHas('punches', fn ($p) => $p->whereBetween('punched_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()->addHours(8)])))
            ->when($department !== '', fn ($q) => $q->where('department', $department))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('employee_number', $search)
                ->orWhere(function ($names) use ($search) {
                    // Cada palabra debe aparecer en el nombre o en algún apellido.
                    foreach (preg_split('/\s+/', $search) as $word) {
                        $names->where(fn ($n) => $n->where('first_name', 'like', "%{$word}%")->orWhere('last_name', 'like', "%{$word}%")->orWhere('middle_name', 'like', "%{$word}%"));
                    }
                })))
            ->orderBy('last_name')->orderBy('first_name')
            ->get();
    }

    /** @return Collection<int, string> */
    private function departments(): Collection
    {
        return Personnel::where('active', true)->whereNotNull('department')->distinct()->orderBy('department')->pluck('department');
    }

    private function export(Collection $rows, bool $detail, Carbon $from, Carbon $to): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows, $detail) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($detail) {
                fputcsv($out, ['Fecha', 'No. empleado', 'Nombre', 'Turno', 'Entrada', 'Salida', 'Horas', 'Retardo (min)', 'Estado', 'Cardex']);
                foreach ($rows as $row) {
                    fputcsv($out, [$row['date']->format('Y-m-d'), $row['personnel']->employee_number, $row['personnel']->full_name, $row['shift']?->name,
                        $row['entry']?->format('Y-m-d H:i'), $row['exit']?->format('Y-m-d H:i'), $row['hours'], $row['late_minutes'] ?: '',
                        AttendanceCalculator::STATUSES[$row['status']], $row['cardex']]);
                }
            } else {
                fputcsv($out, ['No. empleado', 'Nombre', 'Departamento', 'Turno', 'Días trabajados', 'Retardos', 'Minutos de retardo', 'Sin salida', 'Faltas', 'Justificadas', 'Horas']);
                foreach ($rows as $row) {
                    fputcsv($out, [$row['personnel']->employee_number, $row['personnel']->full_name, $row['personnel']->department, $row['shift']?->name,
                        $row['worked'], $row['late'], $row['late_minutes'], $row['incomplete'], $row['absences'], $row['justified'], $row['hours']]);
                }
            }
            fclose($out);
        }, 'asistencia-'.$from->format('Y-m-d').'-a-'.$to->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
