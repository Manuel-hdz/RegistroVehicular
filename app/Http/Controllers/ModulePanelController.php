<?php

namespace App\Http\Controllers;

use App\Models\AttendancePunch;
use App\Models\ComedorRecord;
use App\Models\Commitment;
use App\Models\ConcretePour;
use App\Models\DetectorFailure;
use App\Models\EquipmentChecklist;
use App\Models\FluidDispense;
use App\Models\ItService;
use App\Models\LabBreak;
use App\Models\LabSample;
use App\Models\MaintenanceBacklogItem;
use App\Models\MedicalConsultation;
use App\Models\MedicalExam;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MineAdvance;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Models\PersonnelMovement;
use App\Models\ProductionLog;
use App\Models\PurchaseOrder;
use App\Models\Repair;
use App\Models\Requisition;
use App\Models\SafetyFinding;
use App\Models\SafetyIncident;
use App\Models\SafetyInspection;
use App\Models\ServiceOrder;
use App\Models\SupplierPayment;
use App\Models\TopographyEstimate;
use App\Models\Training;
use App\Models\Vehicle;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use App\Models\WarehouseTransfer;
use App\Models\WorkPermit;
use App\Support\Recruitment;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Pantalla principal de cada módulo: indicadores del periodo elegido (por omisión el mes en curso) y pendientes al día de hoy.
 * Cada método arma secciones de mosaicos [etiqueta, valor, ruta]; la vista es la misma para todos.
 */
class ModulePanelController extends Controller
{
    /** Módulo (sección de permisos) => título. El orden es el del menú. */
    public const MODULES = [
        'mantenimiento' => 'Mantenimiento',
        'rrhh' => 'Recursos Humanos',
        'seguridad' => 'Seguridad',
        'laboratorio' => 'Laboratorio',
        'produccion' => 'Producción',
        'desarrollo' => 'Desarrollo',
        'clinica' => 'Clínica',
        'almacen' => 'Almacén',
        'compras' => 'Compras',
        'sistemas' => 'Sistemas',
        'compromisos' => 'Compromisos',
    ];

    private Carbon $from;

    private Carbon $to;

    /** Periodos rápidos del filtro => nombre. */
    public const PERIODS = ['semana' => 'Esta semana', 'semana_pasada' => 'Semana pasada', 'mes' => 'Este mes', 'mes_pasado' => 'Mes pasado', 'rango' => 'Otras fechas'];

    private string $period;

    /** El periodo se toma en cada petición: Laravel reutiliza la instancia del controlador de una ruta. */
    public function callAction($method, $parameters)
    {
        $this->period = array_key_exists(request('periodo'), self::PERIODS) ? request('periodo') : 'mes';
        [$this->from, $this->to] = match ($this->period) {
            'semana' => [now()->startOfWeek(), now()->endOfWeek()],
            'semana_pasada' => [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()],
            'mes_pasado' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'rango' => $this->range(),
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };

        return $this->{$method}(...array_values($parameters));
    }

    /** Fechas libres del filtro; si faltan o no son válidas, el mes en curso. Máximo un año. */
    private function range(): array
    {
        try {
            $from = Carbon::createFromFormat('!Y-m-d', (string) request('desde'));
            $to = Carbon::createFromFormat('!Y-m-d', (string) request('hasta'))->endOfDay();
        } catch (\Throwable) {
            $from = $to = null;
        }
        if (! $from || ! $to || $from > $to || $from->diffInDays($to) > 366) {
            $this->period = 'mes';

            return [now()->startOfMonth(), now()->endOfMonth()];
        }

        return [$from, $to];
    }

    /** Hasta dos semanas: las gráficas van por semana; si no, por mes. */
    private function weekly(): bool
    {
        return $this->from->diffInDays($this->to) < 14;
    }

    private function periodLabel(): string
    {
        $d = fn (Carbon $date) => $date->locale('es')->isoFormat('D MMM YYYY');

        return match (true) {
            $this->from->isSameDay($this->from->copy()->startOfMonth()) && $this->to->isSameDay($this->from->copy()->endOfMonth()) => ucfirst($this->from->locale('es')->isoFormat('MMMM YYYY')),
            default => 'del '.$d($this->from).' al '.$d($this->to),
        };
    }

    /** Al entrar: el panel del módulo del departamento del usuario; si no tiene, el de control vehicular. */
    public function home(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        if ($user->isGuard()) {
            return redirect()->route('movements.index');
        }
        $module = collect($user->homeModules())->first(fn ($m) => $m !== 'compromisos' && isset(self::MODULES[$m]) && $user->canAccessSection($m));

        return redirect()->route($module ? 'panels.'.$module : 'public.dashboard');
    }

    /** Accesos directos de cada panel: [etiqueta, icono, ruta, módulo, acción que se necesita]. */
    private const SHORTCUTS = [
        'mantenimiento' => [
            ['Nueva orden de trabajo', 'bi-clipboard2-plus', 'repairs.create', 'mantenimiento', 'reparaciones'],
            ['Escanear QR', 'bi-qr-code-scan', 'equipment-qr.scan', 'mantenimiento', 'ver'],
            ['Tablero de unidades', 'bi-grid-3x3-gap', 'maintenance.index', 'mantenimiento', 'ver'],
            ['Combustible', 'bi-fuel-pump', 'fluids.index', 'mantenimiento', 'ver'],
            ['Servicio externo', 'bi-building-gear', 'service-orders.create', 'mantenimiento', 'servicios'],
            ['Indicadores', 'bi-graph-up-arrow', 'maintenance.kpis', 'mantenimiento', 'ver'],
        ],
        'rrhh' => [
            ['Personal', 'bi-person-lines-fill', 'personnel.index', 'rrhh', 'ver'],
            ['Nueva alta', 'bi-person-plus', 'personnel.create', 'rrhh', 'personal'],
            ['Asistencia', 'bi-fingerprint', 'attendance.daily', 'rrhh', 'ver'],
            ['Kardex', 'bi-calendar3-week', 'cardex.index', 'rrhh', 'ver'],
            ['Nueva capacitación', 'bi-mortarboard', 'trainings.create', 'rrhh', 'personal'],
            ['Reportes', 'bi-bar-chart', 'hr-reports.files', 'rrhh', 'ver'],
        ],
        'seguridad' => [
            ['Nuevo recorrido', 'bi-signpost-2', 'safety.inspections.create', 'seguridad', 'recorridos'],
            ['Reportar accidente', 'bi-exclamation-octagon', 'safety.incidents.create', 'seguridad', 'accidentes'],
            ['Nuevo permiso de trabajo', 'bi-clipboard-check', 'safety.permits.create', 'seguridad', 'permisos'],
            ['Pendientes', 'bi-list-check', 'safety.pending', 'seguridad', 'ver'],
        ],
        'laboratorio' => [
            ['Nueva muestra', 'bi-eyedropper', 'lab.create', 'laboratorio', 'capturar'],
            ['Pruebas de resistencia', 'bi-bar-chart-steps', 'lab.index', 'laboratorio', 'ver'],
        ],
        'produccion' => [
            ['Producción diaria', 'bi-graph-up', 'production.index', 'produccion', 'ver'],
            ['Colados', 'bi-truck', 'pours.index', 'produccion', 'ver'],
        ],
        'desarrollo' => [
            ['Capturar avance', 'bi-plus-circle', 'mine.create', 'desarrollo', 'capturar'],
            ['Avance de obra', 'bi-signpost-split', 'mine.index', 'desarrollo', 'ver'],
            ['Estimaciones', 'bi-rulers', 'mine.estimates', 'desarrollo', 'ver'],
        ],
        'clinica' => [
            ['Nueva consulta', 'bi-clipboard2-pulse', 'clinic.consultations.create', 'clinica', 'capturar'],
            ['Nuevo historial', 'bi-file-earmark-medical', 'clinic.create', 'clinica', 'capturar'],
            ['Periódicos', 'bi-calendar-check', 'clinic.periodic', 'clinica', 'ver'],
            ['Reportes', 'bi-bar-chart', 'clinic.reports', 'clinica', 'ver'],
        ],
        'almacen' => [
            ['Nuevo vale de salida', 'bi-box-arrow-right', 'warehouse.exits.create', 'almacen', 'salidas'],
            ['Entrega de EPP', 'bi-shield-check', 'warehouse.epp.create', 'almacen', 'salidas'],
            ['Recepción de pedidos', 'bi-box-arrow-in-down', 'warehouse.receipts.index', 'almacen', 'ver'],
            ['Nuevo traspaso', 'bi-truck', 'warehouse.transfers.create', 'almacen', 'salidas'],
            ['Inventario', 'bi-boxes', 'warehouse.inventory', 'almacen', 'ver'],
            ['Mínimos y máximos', 'bi-exclamation-triangle', 'warehouse.stock-alerts', 'almacen', 'ver'],
        ],
        'compras' => [
            ['Requisiciones pendientes', 'bi-hourglass-split', 'requisitions.pending', 'compras', 'ver'],
            ['Nuevo pedido', 'bi-receipt', 'purchase-orders.create', 'compras', 'pedidos'],
            ['Por pagar', 'bi-cash-stack', 'supplier-payments.payables', 'compras', 'ver'],
            ['Registrar pago', 'bi-credit-card', 'supplier-payments.create', 'compras', 'pagos'],
            ['Caja chica', 'bi-wallet2', 'petty-cash.index', 'compras', 'ver'],
        ],
        'sistemas' => [
            ['Servicios', 'bi-headset', 'it-services.index', 'configuracion', 'ver'],
            ['Detectores', 'bi-activity', 'detector-failures.index', 'configuracion', 'ver'],
            ['Resguardo de equipos', 'bi-laptop', 'equipment-custodies.index', 'configuracion', 'ver'],
            ['Consumibles', 'bi-printer', 'it-consumables.index', 'configuracion', 'ver'],
            ['Starlink', 'bi-broadcast-pin', 'starlink.index', 'configuracion', 'ver'],
        ],
    ];

    /** $filters: filtros propios del panel [parámetro => [etiqueta, opciones, elegida]]. $extra: datos de apartados de un solo panel. */
    private function render(string $module, array $sections, array $charts = [], array $filters = [], array $extra = []): View
    {
        $user = request()->user();

        // Los textos "del mes" se refieren al periodo elegido.
        $periodic = fn (string $text) => str_replace(['del mes', '(mes)', '(mes /', ' por mes'], ['del periodo', '(periodo)', '(periodo /', $this->weekly() ? ' por semana' : ' por mes'], $text);
        $sections = array_map(fn ($s) => [$periodic($s[0]), $s[1], array_map(fn ($t) => ['label' => $periodic($t['label'])] + $t, $s[2])], $sections);
        $charts = array_map(fn ($c) => ['title' => $periodic($c['title'])] + $c, $charts);

        return view('panels.show', [
            'title' => self::MODULES[$module], 'periodLabel' => $this->periodLabel(), 'period' => $this->period, 'periods' => self::PERIODS,
            'from' => $this->from, 'to' => $this->to, 'sections' => $sections, 'charts' => $charts, 'filters' => $filters,
            'shortcuts' => array_filter(self::SHORTCUTS[$module] ?? [], fn (array $s) => $user->canPerform($s[3], $s[4])),
        ] + $extra);
    }

    /** Filtro del periodo que sirve para columnas de fecha y de fecha y hora. */
    private function inMonth($query, string $column)
    {
        return $query->where($column, '>=', $this->from->toDateString())->where($column, '<', $this->to->copy()->addDay()->toDateString());
    }

    /** Tramos de las gráficas [inicio, fin exclusivo]: 8 semanas o 6 meses que terminan con el periodo. */
    private function buckets(): \Illuminate\Support\Collection
    {
        return $this->weekly()
            ? collect(range(7, 0))->map(fn (int $back) => [$a = $this->to->copy()->startOfWeek()->subWeeks($back), $a->copy()->addWeek()])
            : collect(range(5, 0))->map(fn (int $back) => [$a = $this->to->copy()->startOfMonth()->subMonthsNoOverflow($back), $a->copy()->addMonthNoOverflow()]);
    }

    /** Un valor por tramo de la gráfica: $value(consulta filtrada al tramo). */
    private function monthly(callable $query, string $column, callable $value): array
    {
        return $this->buckets()->map(fn (array $b) => round((float) $value($query()->where($column, '>=', $b[0]->toDateString())
            ->where($column, '<', $b[1]->toDateString())), 1))->all();
    }

    /** Gráfica: tipo line, bar, pie o doughnut, etiquetas y series [nombre => valores]. */
    private function chart(string $title, string $type, array $labels, array $series): array
    {
        return compact('title', 'type', 'labels', 'series');
    }

    private function monthLabels(): array
    {
        return $this->buckets()->map(fn (array $b) => $this->weekly() ? 'Sem '.$b[0]->locale('es')->isoFormat('D MMM') : ucfirst($b[0]->locale('es')->isoFormat('MMM YY')))->all();
    }

    /** Top N de una consulta agrupada: [etiquetas, [serie => valores]] para chart(). */
    private static function top($rows, string $label, string $value): array
    {
        return [$rows->pluck($label)->map(fn ($l) => (string) ($l ?: 'Sin dato'))->all(), ['Total' => $rows->pluck($value)->map(fn ($v) => round((float) $v, 1))->all()]];
    }

    /**
     * Pastel o dona: [opción => casos] con el número y el porcentaje en la etiqueta, para que también se lean en el PDF.
     * El color va por el lugar de la opción en $options, para que sea el mismo en todas las gráficas.
     */
    private function shareChart(string $title, string $type, array $options, \Illuminate\Support\Collection $counts): array
    {
        $shown = collect($options)->filter(fn ($option) => ($counts[$option] ?? 0) > 0);

        return $this->chart($title, $type, $shown->map(fn ($option) => $option.': '.$counts[$option].' ('.round($counts[$option] / $counts->sum() * 100).'%)')->values()->all(),
            ['Casos' => $shown->map(fn ($option) => (int) $counts[$option])->values()->all()]) + ['colors' => $shown->keys()->all()];
    }

    /** Colores del semáforo de compromisos, en el orden de Commitment::STATUSES. */
    private const TRAFFIC_LIGHT = ['#dc2626', '#eab308', '#0d8a5f'];

    public function compromisos(): View
    {
        $user = request()->user();
        abort_unless(Commitment::hasAccess($user), 403);

        $filters = [
            'area' => ['Área', Commitment::visibleTo($user)->distinct()->orderBy('department')->pluck('department')->all()],
            'unidad' => ['Unidad', Commitment::UNITS],
        ];
        foreach ($filters as $name => [, $options]) {
            $filters[$name][] = in_array(request($name), $options, true) ? request($name) : null;
        }
        $query = fn () => Commitment::visibleTo($user)->when($filters['area'][2], fn ($q, $v) => $q->where('department', $v))->when($filters['unidad'][2], fn ($q, $v) => $q->inUnit($v));

        $all = $query()->get(['department', 'unit', 'status']);
        $open = $all->where('status', '<>', Commitment::DONE);
        $params = array_filter(['area' => $filters['area'][2], 'unidad' => $filters['unidad'][2]]);
        $tile = fn (string $label, $value, string $status = '', ?string $tone = null) => self::tile($label, $value, 'commitments.index', $params + array_filter(['estado' => $status]), $tone);
        $areas = $open->countBy('department')->sortDesc()->keys()->all();
        // Un compromiso de varias unidades cuenta en cada una.
        $units = array_values(array_filter(Commitment::UNITS, fn ($unit) => $open->contains(fn ($c) => str_contains($c->unit, $unit))));
        $byStatus = fn (array $labels, callable $match) => collect(Commitment::STATUSES)->take(2)
            ->mapWithKeys(fn ($status) => [$status => array_map(fn ($label) => $open->where('status', $status)->filter(fn ($c) => $match($c, $label))->count(), $labels)])->all();

        return $this->render('compromisos', [
            ['Compromisos (al día de hoy)', 'bi-check2-square', [
                $tile('Abiertos', $open->count()),
                $tile('Rojos', $open->where('status', Commitment::RED)->count(), Commitment::RED, 'warn'),
                $tile('Vencidos', $query()->overdue()->count(), 'vencidos', 'warn'),
                $tile('Sin fecha límite', $query()->open()->whereNull('due_on')->count(), 'sin_fecha', 'warn'),
                $tile('% completado', $all->count() ? number_format(($all->count() - $open->count()) / $all->count() * 100, 1).'%' : '—', 'todos'),
            ]],
            ['Movimiento del mes', 'bi-arrow-left-right', [
                $tile('Nuevos', $this->inMonth($query(), 'opened_on')->count(), 'todos'),
                $tile('Cerrados', $this->inMonth($query(), 'closed_on')->count(), Commitment::DONE),
            ]],
        ], [
            $this->chart('Abiertos por área', 'bar', $areas, $byStatus($areas, fn ($c, $area) => $c->department === $area)) + ['tones' => self::TRAFFIC_LIGHT],
            $this->chart('Abiertos por unidad', 'bar', $units, $byStatus($units, fn ($c, $unit) => str_contains($c->unit, $unit))) + ['tones' => self::TRAFFIC_LIGHT],
            $this->chart('Nuevos y cerrados por mes', 'bar', $this->monthLabels(), ['Nuevos' => $this->monthly($query, 'opened_on', fn ($q) => $q->count()), 'Cerrados' => $this->monthly($query, 'closed_on', fn ($q) => $q->count())]),
            $this->shareChart('Semáforo', 'doughnut', Commitment::STATUSES, $all->countBy('status')) + ['tones' => self::TRAFFIC_LIGHT],
        ], $filters);
    }

    private static function tile(string $label, $value, ?string $route = null, array $params = [], ?string $tone = null): array
    {
        return compact('label', 'value', 'route', 'params', 'tone');
    }

    private static function money(float $value): string
    {
        return '$'.number_format($value, 0);
    }

    public function mantenimiento(): View
    {
        $active = Vehicle::where('active', true);
        $total = (clone $active)->count();
        $available = (clone $active)->where('availability', 'available')->count();
        $monthRepairs = $this->inMonth(Repair::query(), 'started_at')->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type');

        return $this->render('mantenimiento', [
            ['Equipos', 'bi-truck', [
                self::tile('Disponibilidad física', $total ? number_format($available / $total * 100, 1).'%' : '—', 'maintenance.index'),
                self::tile('Equipos disponibles', $available.' de '.$total, 'maintenance.index'),
                self::tile('Checklists de hoy', EquipmentChecklist::whereDate('checked_at', today())->count(), 'checklists.index'),
                self::tile('Checklists con falla crítica (mes)', $this->inMonth(EquipmentChecklist::query(), 'checked_at')->where('critical_failure', true)->count(), 'checklists.index', [], 'warn'),
            ]],
            ['Órdenes de trabajo', 'bi-clipboard2-pulse', [
                self::tile('Abiertas', Repair::whereIn('status', Repair::OPEN)->count(), 'repairs.index'),
                self::tile('Esperando refacción', Repair::where('status', Repair::WAITING)->count(), 'repairs.index', [], 'warn'),
                self::tile('Correctivas del mes', (int) ($monthRepairs['correctivo'] ?? 0), 'maintenance.kpis'),
                self::tile('Preventivas del mes', (int) ($monthRepairs['preventivo'] ?? 0), 'maintenance.kpis'),
                self::tile('Servicios externos abiertos', ServiceOrder::where('completed', false)->count(), 'service-orders.index'),
                self::tile('Backlog por comprar', MaintenanceBacklogItem::where('status', 'required')->count(), 'maintenance.backlog.index'),
            ]],
            ['Costos y combustible del mes', 'bi-cash-stack', [
                self::tile('Costo de mantenimiento', self::money(app(\App\Services\MaintenanceCost::class)->byVehicle(Vehicle::pluck('id'), $this->from, $this->to)['rows']->sum('total')),
                    'maintenance.costs', ['desde' => $this->from->toDateString(), 'hasta' => $this->to->toDateString()]),
                ...$this->inMonth(FluidDispense::query(), 'dispensed_on')->selectRaw('product, SUM(quantity) AS total')->groupBy('product')->orderByDesc('total')->limit(3)->get()
                    ->map(fn ($row) => self::tile($row->product.' entregado', number_format((float) $row->total, 0).' L', 'fluids.index'))->all(),
            ]],
        ], [
            $this->chart('Órdenes de trabajo por mes', 'bar', $this->monthLabels(), [
                'Correctivas' => $this->monthly(fn () => Repair::where('type', 'correctivo'), 'started_at', fn ($q) => $q->count()),
                'Preventivas' => $this->monthly(fn () => Repair::where('type', 'preventivo'), 'started_at', fn ($q) => $q->count()),
            ]),
            $this->chart('Equipos con más órdenes del mes', 'bar', ...self::top($this->inMonth(Repair::query(), 'started_at')->join('vehicles', 'vehicles.id', '=', 'repairs.vehicle_id')
                ->selectRaw('vehicles.identifier AS equipo, COUNT(*) AS total')->groupBy('vehicles.identifier')->orderByDesc('total')->limit(5)->get(), 'equipo', 'total')),
            $this->chart('Diésel entregado por mes (L)', 'line', $this->monthLabels(), [
                'Diésel' => $this->monthly(fn () => FluidDispense::where('product', 'DIESEL'), 'dispensed_on', fn ($q) => $q->sum('quantity')),
            ]),
        ]);
    }

    public function rrhh(): View
    {
        $active = Personnel::where('active', true)->count();
        $moves = $this->inMonth(PersonnelMovement::query(), 'moved_on')->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type');
        $recruitment = request()->user()->canAccessSection('reclutamiento') ? Recruitment::summary(request()->user()) : null;
        $punchedToday = AttendancePunch::whereDate('punched_at', today())->whereNotNull('personnel_id')->distinct()->count('personnel_id');

        return $this->render('rrhh', [
            ['Plantilla', 'bi-people', [
                self::tile('Personal activo', number_format($active), 'hr-reports.headcount'),
                self::tile('Altas y reingresos del mes', (int) ($moves['alta'] ?? 0) + (int) ($moves['reingreso'] ?? 0), 'hr-reports.movements'),
                self::tile('Bajas del mes', (int) ($moves['baja'] ?? 0), 'hr-reports.movements'),
                self::tile('Contratos por vencer (30 días)', Personnel::where('active', true)->whereBetween('contract_ends_on', [today(), today()->addDays(30)])->count(), 'hr-reports.contracts', [], 'warn'),
            ]],
            ['Asistencia', 'bi-fingerprint', [
                self::tile('Checaron hoy', $punchedToday.' de '.$active, 'attendance.daily'),
                self::tile('Faltas del mes', $this->inMonth(PersonnelCardexEntry::query(), 'entry_date')->where('code', 'F')->count(), 'cardex.index', [], 'warn'),
                self::tile('Incapacidades del mes', $this->inMonth(PersonnelCardexEntry::query(), 'entry_date')->where('code', 'I')->count(), 'cardex.index'),
                self::tile('Vacaciones del mes (días)', $this->inMonth(PersonnelCardexEntry::query(), 'entry_date')->where('code', 'V')->count(), 'cardex.index'),
                self::tile('Comidas de hoy', ComedorRecord::whereDate('recorded_at', today())->count(), 'comedor.records'),
            ]],
            ...($recruitment ? [['Reclutamiento (al día de hoy)', 'bi-person-plus', [
                self::tile('Vacantes abiertas', $recruitment['vacancies'], 'recruitment.vacancies.index'),
                self::tile('Personas por contratar', $recruitment['pending'], 'recruitment.reports'),
                self::tile('Postulantes en proceso', $recruitment['in_process'], 'recruitment.candidates.index'),
                self::tile('Contratados sin alta en Personal', $recruitment['without_file'], 'recruitment.movements', [], 'warn'),
                self::tile('Médicos programados hoy', $recruitment['exams_today'], 'recruitment.exams.index'),
            ]]] : []),
            ['Capacitación y cumpleaños', 'bi-mortarboard', [
                self::tile('Capacitaciones del mes', $this->inMonth(Training::query(), 'starts_on')->count(), 'trainings.index'),
                self::tile('Cumpleaños de este mes', Personnel::where('active', true)->whereMonth('birth_date', now()->month)->count(), 'hr-reports.birthdays'),
            ]],
        ], [
            $this->chart('Altas y bajas por mes', 'bar', $this->monthLabels(), [
                'Altas' => $this->monthly(fn () => PersonnelMovement::whereIn('type', ['alta', 'reingreso']), 'moved_on', fn ($q) => $q->count()),
                'Bajas' => $this->monthly(fn () => PersonnelMovement::where('type', 'baja'), 'moved_on', fn ($q) => $q->count()),
            ]),
            $this->chart('Personal activo por departamento', 'bar', ...self::top(Personnel::where('active', true)->selectRaw('department, COUNT(*) AS total')
                ->groupBy('department')->orderByDesc('total')->limit(8)->get(), 'department', 'total')),
        ], [], [
            // Los 10 ingresos más recientes a hoy, sin importar el periodo; el reingreso cambia hire_date, así que también cuenta.
            'hires' => Personnel::whereNotNull('hire_date')->whereDate('hire_date', '<=', today())
                ->orderByDesc('hire_date')->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    public function seguridad(): View
    {
        $lastAccident = SafetyIncident::where('type', 'accidente')->max('occurred_at');
        $incidents = fn ($query) => $query->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type');
        $month = $incidents($this->inMonth(SafetyIncident::query(), 'occurred_at'));
        $year = $incidents(SafetyIncident::where('occurred_at', '>=', now()->startOfYear()->toDateString()));

        return $this->render('seguridad', [
            ['Accidentabilidad', 'bi-exclamation-octagon', [
                self::tile('Días sin accidentes', $lastAccident ? (int) Carbon::parse($lastAccident)->startOfDay()->diffInDays(today()) : '—', 'safety.incidents.index'),
                self::tile('Accidentes (mes / año)', (int) ($month['accidente'] ?? 0).' / '.(int) ($year['accidente'] ?? 0), 'safety.incidents.index', [], 'warn'),
                self::tile('Incidentes (mes / año)', (int) ($month['incidente'] ?? 0).' / '.(int) ($year['incidente'] ?? 0), 'safety.incidents.index'),
            ]],
            ['Permisos de trabajo', 'bi-clipboard-check', [
                self::tile('Vigentes', WorkPermit::active()->count(), 'safety.permits.index', ['estado' => 'vigente']),
                self::tile('Por autorizar', WorkPermit::where('status', WorkPermit::DRAFT)->count(), 'safety.permits.index', ['estado' => WorkPermit::DRAFT]),
                self::tile('Vencidos sin cerrar', WorkPermit::expired()->count(), 'safety.permits.index', ['estado' => 'vencido'], 'warn'),
            ]],
            ['Recorridos y anomalías', 'bi-signpost-2', [
                self::tile('Recorridos del mes', $this->inMonth(SafetyInspection::query(), 'inspected_on')->count(), 'safety.inspections.index'),
                self::tile('Anomalías abiertas', SafetyFinding::whereNull('closed_on')->count(), 'safety.pending'),
                self::tile('Anomalías vencidas', SafetyFinding::whereNull('closed_on')->whereDate('due_on', '<', today())->count(), 'safety.pending', [], 'warn'),
                self::tile('Anomalías cerradas del mes', $this->inMonth(SafetyFinding::query(), 'closed_on')->count(), 'safety.pending'),
            ]],
        ], [
            $this->chart('Accidentes e incidentes por mes', 'bar', $this->monthLabels(), [
                'Accidentes' => $this->monthly(fn () => SafetyIncident::where('type', 'accidente'), 'occurred_at', fn ($q) => $q->count()),
                'Incidentes' => $this->monthly(fn () => SafetyIncident::where('type', 'incidente'), 'occurred_at', fn ($q) => $q->count()),
            ]),
            $this->chart('Anomalías abiertas por área', 'bar', ...self::top(SafetyFinding::whereNull('closed_on')->selectRaw('area, COUNT(*) AS total')
                ->groupBy('area')->orderByDesc('total')->limit(8)->get(), 'area', 'total')),
        ]);
    }

    public function laboratorio(): View
    {
        return $this->render('laboratorio', [
            ['Pruebas de resistencia', 'bi-bar-chart-steps', [
                self::tile('Muestras del mes', $this->inMonth(LabSample::query(), 'cast_on')->count(), 'lab.index'),
                self::tile('Rupturas del mes', $this->inMonth(LabBreak::query(), 'tested_on')->count(), 'lab.index'),
                self::tile('Sin ruptura a 28 días', LabSample::whereDate('cast_on', '<=', today()->subDays(28))->whereDate('cast_on', '>=', today()->subDays(90))
                    ->whereDoesntHave('breaks', fn ($q) => $q->where('age_days', 28))->count(), 'lab.index', [], 'warn'),
            ]],
        ], [
            $this->chart('Muestras y rupturas por mes', 'bar', $this->monthLabels(), [
                'Muestras' => $this->monthly(fn () => LabSample::query(), 'cast_on', fn ($q) => $q->count()),
                'Rupturas' => $this->monthly(fn () => LabBreak::query(), 'tested_on', fn ($q) => $q->count()),
            ]),
        ]);
    }

    public function produccion(): View
    {
        $byDestination = $this->inMonth(ProductionLog::query(), 'produced_on')->selectRaw('destination, SUM(volume) AS total')->groupBy('destination')->pluck('total', 'destination');

        return $this->render('produccion', [
            ['Producción', 'bi-graph-up', [
                self::tile('Producción del mes', number_format((float) $byDestination->sum(), 1).' m³', 'production.index'),
                self::tile('Producción de hoy', number_format((float) ProductionLog::whereDate('produced_on', today())->sum('volume'), 1).' m³', 'production.index'),
                ...$byDestination->map(fn ($total, $destination) => self::tile($destination, number_format((float) $total, 1).' m³', 'production.index'))->values()->all(),
            ]],
            ['Colados', 'bi-truck', [
                self::tile('Colados del mes', number_format((float) $this->inMonth(ConcretePour::query(), 'poured_on')->sum('volume'), 1).' m³', 'pours.index'),
                self::tile('Cobranza pendiente', self::money((float) ConcretePour::where('paid', false)->sum('amount')), 'pours.index', [], 'warn'),
            ]],
        ], [
            $this->chart('Producción por mes (m³)', 'line', $this->monthLabels(), [
                'Producción' => $this->monthly(fn () => ProductionLog::query(), 'produced_on', fn ($q) => $q->sum('volume')),
                'Colados' => $this->monthly(fn () => ConcretePour::query(), 'poured_on', fn ($q) => $q->sum('volume')),
            ]),
            $this->chart('Producción del mes por destino (m³)', 'bar', $byDestination->keys()->all(), ['m³' => $byDestination->map(fn ($v) => round((float) $v, 1))->values()->all()]),
        ]);
    }

    public function desarrollo(): View
    {
        $advances = $this->inMonth(MineAdvance::query(), 'advanced_on');

        return $this->render('desarrollo', [
            ['Avance de obra del mes', 'bi-signpost-split', [
                self::tile('Avance', number_format((float) (clone $advances)->sum('advance'), 1).' m', 'mine.index'),
                self::tile('Avance de hoy', number_format((float) MineAdvance::whereDate('advanced_on', today())->sum('advance'), 1).' m', 'mine.index'),
                self::tile('Disparos', (int) (clone $advances)->sum('shots'), 'mine.index'),
                self::tile('Anclas', (int) (clone $advances)->sum('anchors'), 'mine.index'),
                self::tile('Estimado de topografía', self::money((float) $this->inMonth(TopographyEstimate::query(), 'estimated_on')->sum('total_mn')), 'mine.estimates'),
            ]],
        ], [
            $this->chart('Avance por mes (m)', 'line', $this->monthLabels(), [
                'Avance' => $this->monthly(fn () => MineAdvance::query(), 'advanced_on', fn ($q) => $q->sum('advance')),
            ]),
            $this->chart('Avance del mes por área (m)', 'bar', ...self::top((clone $advances)->selectRaw('area, SUM(advance) AS total')
                ->groupBy('area')->orderByDesc('total')->limit(8)->get(), 'area', 'total')),
        ]);
    }

    public function clinica(): View
    {
        // Vigencia del examen periódico: la del examen más reciente de cada colaborador activo.
        $nextByPerson = MedicalExam::whereNotNull('personnel_id')->whereIn('personnel_id', Personnel::where('active', true)->select('id'))
            ->groupBy('personnel_id')->selectRaw('personnel_id, MAX(next_exam_on) AS next_on')->pluck('next_on')->filter();

        return $this->render('clinica', [
            ['Consultas y medicamentos', 'bi-clipboard2-pulse', [
                self::tile('Consultas del mes', $this->inMonth(MedicalConsultation::query(), 'consulted_at')->count(), 'clinic.consultations.index'),
                self::tile('Por accidente', $this->inMonth(MedicalConsultation::where('kind', 'accidente'), 'consulted_at')->count(), 'clinic.consultations.index', ['tipo' => 'accidente'], 'warn'),
                self::tile('Medicamentos en el mínimo', Medicine::low()->count(), 'clinic.medicines.index', ['ver' => 'minimo'], 'warn'),
                self::tile('Lotes por caducar (60 días)', MedicineBatch::expiring()->count(), 'clinic.medicines.index', ['ver' => 'por_caducar'], 'warn'),
                self::tile('Lotes caducados', MedicineBatch::expired()->count(), 'clinic.medicines.index', ['ver' => 'caducado'], 'warn'),
            ]],
            ['Exámenes médicos', 'bi-file-medical', [
                self::tile('Exámenes del mes', $this->inMonth(MedicalExam::query(), 'examined_on')->count(), 'clinic.index'),
                self::tile('Periódicos vencidos', $nextByPerson->filter(fn ($date) => $date < today()->toDateString())->count(), 'clinic.periodic', [], 'warn'),
                self::tile('Periódicos por vencer (30 días)', $nextByPerson->filter(fn ($date) => $date >= today()->toDateString() && $date <= today()->addDays(30)->toDateString())->count(), 'clinic.periodic'),
            ]],
        ], [
            $this->chart('Consultas por mes', 'bar', $this->monthLabels(), collect(MedicalConsultation::KINDS)->mapWithKeys(fn ($label, $kind) => [$label => $this->monthly(fn () => MedicalConsultation::where('kind', $kind), 'consulted_at', fn ($q) => $q->count())])->all()),
            $this->chart('Exámenes por mes', 'bar', $this->monthLabels(), [
                'Exámenes' => $this->monthly(fn () => MedicalExam::query(), 'examined_on', fn ($q) => $q->count()),
            ]),
        ]);
    }

    public function almacen(): View
    {
        $exits = $this->inMonth(WarehouseMaterialExit::query(), 'exit_date');

        return $this->render('almacen', [
            ['Movimientos del mes', 'bi-arrow-left-right', [
                self::tile('Costo de salidas', self::money((float) (clone $exits)->where(fn ($q) => $q->whereNull('currency')->orWhere('currency', 'MXN'))
                    ->sum(\Illuminate\Support\Facades\DB::raw('total_cost - returned_cost'))), 'warehouse.exit-costs'),
                self::tile('Vales de salida', (clone $exits)->whereNotNull('exit_folio')->distinct()->count('exit_folio'), 'warehouse.movements'),
                self::tile('Entregas de EPP', (clone $exits)->whereNotNull('personnel_id')->distinct()->count('exit_folio'), 'warehouse.epp.create'),
                self::tile('Entradas', $this->inMonth(WarehouseEntry::query(), 'entry_date')->count(), 'warehouse.movements'),
            ]],
            ['Pendientes', 'bi-hourglass-split', [
                self::tile('Salidas sin entregar', WarehouseMaterialExit::where('status', 'en_curso')->count(), 'warehouse.movements', [], 'warn'),
                self::tile('Traspasos en camino', WarehouseTransfer::where('status', WarehouseTransfer::STATUS_IN_TRANSIT)->count(), 'warehouse.transfers.index'),
                self::tile('Pedidos por recibir', PurchaseOrder::where('status', PurchaseOrder::STATUS_AUTHORIZED)->count(), 'warehouse.receipts.index'),
                self::tile('Mínimos y máximos', 'Ver alertas', 'warehouse.stock-alerts'),
            ]],
        ], [
            $this->chart('Costo de salidas por mes', 'line', $this->monthLabels(), [
                'Costo' => $this->monthly(fn () => WarehouseMaterialExit::where(fn ($q) => $q->whereNull('currency')->orWhere('currency', 'MXN')), 'exit_date',
                    fn ($q) => $q->sum(\Illuminate\Support\Facades\DB::raw('total_cost - returned_cost'))),
            ]),
            $this->chart('Materiales con más costo de salida del mes', 'bar', ...self::top((clone $exits)->join('parts', 'parts.id', '=', 'warehouse_material_exits.part_id')
                ->selectRaw('parts.name AS material, SUM(total_cost - returned_cost) AS total')->groupBy('parts.name')->orderByDesc('total')->limit(5)->get(), 'material', 'total')),
        ]);
    }

    public function compras(): View
    {
        $closed = [Requisition::STATUS_DELIVERED, Requisition::STATUS_CANCELLED, Requisition::STATUS_REJECTED];
        $mxn = fn ($query) => $query->where('currency', 'MXN');

        return $this->render('compras', [
            ['Requisiciones', 'bi-clipboard-check', [
                self::tile('Abiertas', Requisition::whereNotIn('status', $closed)->count(), 'requisitions.pending'),
                self::tile('Urgentes abiertas', Requisition::whereNotIn('status', $closed)->where('priority', 'urgente')->count(), 'requisitions.pending', [], 'warn'),
                self::tile('Por autorizar (requisiciones y pedidos)', Requisition::where('status', Requisition::STATUS_AWAITING_AUTHORIZATION)->count()
                    + PurchaseOrder::where('status', PurchaseOrder::STATUS_AWAITING_AUTHORIZATION)->count(), 'requisitions.pending'),
            ]],
            ['Pedidos y pagos (M.N.)', 'bi-receipt', [
                self::tile('Pedidos del mes', self::money((float) $mxn($this->inMonth(PurchaseOrder::query(), 'ordered_on'))->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)->sum('total')), 'purchase-orders.index'),
                self::tile('Pedidos por recibir', PurchaseOrder::where('status', PurchaseOrder::STATUS_AUTHORIZED)->count(), 'purchase-orders.index'),
                self::tile('Por pagar', self::money((float) $mxn(PurchaseOrder::query())->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)->where('payment_status', '!=', 'paid')
                    ->sum(\Illuminate\Support\Facades\DB::raw('total - paid_amount'))), 'supplier-payments.payables', [], 'warn'),
                self::tile('Pagado en el mes', self::money((float) $mxn($this->inMonth(SupplierPayment::query(), 'paid_on'))->where('status', SupplierPayment::STATUS_APPLIED)->sum('amount')), 'supplier-payments.payables'),
            ]],
        ], [
            $this->chart('Pedidos por mes (M.N.)', 'line', $this->monthLabels(), [
                'Pedidos' => $this->monthly(fn () => PurchaseOrder::where('currency', 'MXN')->where('status', '!=', PurchaseOrder::STATUS_CANCELLED), 'ordered_on', fn ($q) => $q->sum('total')),
            ]),
            $this->chart('Requisiciones abiertas por departamento', 'bar', ...self::top(Requisition::whereNotIn('status', $closed)->selectRaw('department, COUNT(*) AS total')
                ->groupBy('department')->orderByDesc('total')->limit(8)->get(), 'department', 'total')),
        ]);
    }

    /** Tablero de Sistemas (antes Dashboard_Sistemas_Final.xlsx). */
    public function sistemas(): View
    {
        $filters = [
            'centro' => ['Centro de costo', ItService::COST_CENTERS],
            'estado' => ['Estado del servicio', ItService::STATUSES],
            'tipo' => ['Tipo de servicio', ItService::whereNotNull('type')->distinct()->orderBy('type')->pluck('type')->all()],
            'modalidad' => ['Modalidad', ItService::MODALITIES],
        ];
        foreach ($filters as $name => [, $options]) {
            $filters[$name][] = in_array(request($name), $options, true) ? request($name) : null;
        }

        $query = fn () => ItService::query()->when($filters['centro'][2], fn ($q, $v) => $q->where('cost_center', $v))->when($filters['estado'][2], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['tipo'][2], fn ($q, $v) => $q->where('type', $v))->when($filters['modalidad'][2], fn ($q, $v) => $q->where('modality', $v));
        $services = $this->inMonth($query(), 'reported_on')->get(['category', 'cost_center', 'modality', 'status']);
        $byStatus = $services->countBy('status');

        // A los detectores solo les aplican el periodo y el centro de costo.
        $detectors = fn () => $this->inMonth(DetectorFailure::query(), 'failed_on')->when($filters['centro'][2], fn ($q, $v) => $q->where('cost_center', $v));
        $results = $detectors()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $failures = $detectors()->selectRaw('failure, COUNT(*) AS total')->groupBy('failure')->pluck('total', 'failure');
        $repaired = (int) ($results[DetectorFailure::REPAIRED] ?? 0);
        $finished = $repaired + (int) ($results[DetectorFailure::UNREPAIRABLE] ?? 0);

        $statusTile = fn (string $status, string $label, ?string $tone = null) => self::tile($label, (int) ($byStatus[$status] ?? 0), 'it-services.index', ['estado' => $status], $tone);

        return $this->render('sistemas', [
            ['Servicios del mes', 'bi-headset', [
                self::tile('Casos', $services->count(), 'it-services.index'),
                $statusTile(ItService::RESOLVED, 'Resueltos'),
                $statusTile('En proceso', 'En proceso'),
                $statusTile('En espera', 'En espera', 'warn'),
                $statusTile('Pendiente', 'Pendientes', 'warn'),
            ]],
            ['Detectores del mes', 'bi-activity', [
                self::tile('Fallas registradas', (int) $results->sum(), 'detector-failures.index'),
                self::tile('Reparados', $repaired, 'detector-failures.index', ['estado' => DetectorFailure::REPAIRED]),
                self::tile('% de reparación', $finished ? number_format($repaired / $finished * 100, 1).'%' : '—', 'detector-failures.index'),
                self::tile('Reincidencias', $detectors()->recurrent()->count(), 'detector-failures.index', ['reincidencias' => 1], 'warn'),
            ]],
        ], [
            $this->chart('Servicios por mes', 'bar', $this->monthLabels(), ['Casos' => $this->monthly($query, 'reported_on', fn ($q) => $q->count())]),
            $this->chart('Servicios por categoría y estado', 'bar', ItService::CATEGORIES, collect(ItService::STATUSES)->mapWithKeys(fn ($status) => [$status => collect(ItService::CATEGORIES)
                ->map(fn ($category) => $services->where('category', $category)->where('status', $status)->count())->all()])->all()),
            ...collect(ItService::CATEGORIES)->map(fn ($category) => $this->shareChart($category.' por centro de costo', 'pie', ItService::COST_CENTERS, $services->where('category', $category)->countBy('cost_center')))->all(),
            $this->shareChart('Soporte por modalidad', 'pie', ItService::MODALITIES, $services->where('category', ItService::SUPPORT)->whereIn('modality', ['Remota', 'Presencial'])->countBy('modality')),
            $this->chart('Fallas de detectores por tipo', 'bar', DetectorFailure::FAILURES, ['Casos' => collect(DetectorFailure::FAILURES)->map(fn ($f) => (int) ($failures[$f] ?? 0))->all()]),
            $this->shareChart('Resultado de atención de detectores', 'doughnut', DetectorFailure::STATUSES, $results),
        ], $filters);
    }
}
