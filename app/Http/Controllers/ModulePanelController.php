<?php

namespace App\Http\Controllers;

use App\Models\AttendancePunch;
use App\Models\ComedorRecord;
use App\Models\ConcretePour;
use App\Models\EquipmentChecklist;
use App\Models\FluidDispense;
use App\Models\LabBreak;
use App\Models\LabSample;
use App\Models\MaintenanceBacklogItem;
use App\Models\MedicalExam;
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
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Pantalla principal de cada módulo: indicadores del mes en curso y pendientes al día de hoy.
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
    ];

    private Carbon $from;

    private Carbon $to;

    public function __construct()
    {
        $this->from = now()->startOfMonth();
        $this->to = now()->endOfMonth();
    }

    /** Al entrar: el panel del módulo del departamento del usuario; si no tiene, el de control vehicular. */
    public function home(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        if ($user->isGuard()) {
            return redirect()->route('movements.index');
        }
        $module = collect($user->homeModules())->first(fn ($m) => isset(self::MODULES[$m]) && $user->canAccessSection($m));

        return redirect()->route($module ? 'panels.'.$module : 'public.dashboard');
    }

    private function render(string $module, array $sections): View
    {
        return view('panels.show', ['title' => self::MODULES[$module], 'month' => $this->from, 'sections' => $sections]);
    }

    /** Filtro del mes en curso que sirve para columnas de fecha y de fecha y hora. */
    private function inMonth($query, string $column)
    {
        return $query->where($column, '>=', $this->from->toDateString())->where($column, '<', $this->to->copy()->addDay()->toDateString());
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
        ]);
    }

    public function rrhh(): View
    {
        $active = Personnel::where('active', true)->count();
        $moves = $this->inMonth(PersonnelMovement::query(), 'moved_on')->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type');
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
            ['Capacitación y cumpleaños', 'bi-mortarboard', [
                self::tile('Capacitaciones del mes', $this->inMonth(Training::query(), 'starts_on')->count(), 'trainings.index'),
                self::tile('Cumpleaños del mes', Personnel::where('active', true)->whereMonth('birth_date', $this->from->month)->count(), 'hr-reports.birthdays'),
            ]],
        ]);
    }

    public function seguridad(): View
    {
        $lastAccident = SafetyIncident::where('type', 'accidente')->max('occurred_at');
        $incidents = fn (Carbon $from) => SafetyIncident::where('occurred_at', '>=', $from->toDateString())->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type');
        $month = $incidents($this->from);
        $year = $incidents(now()->startOfYear());

        return $this->render('seguridad', [
            ['Accidentabilidad', 'bi-exclamation-octagon', [
                self::tile('Días sin accidentes', $lastAccident ? (int) Carbon::parse($lastAccident)->startOfDay()->diffInDays(today()) : '—', 'safety.incidents.index'),
                self::tile('Accidentes (mes / año)', (int) ($month['accidente'] ?? 0).' / '.(int) ($year['accidente'] ?? 0), 'safety.incidents.index', [], 'warn'),
                self::tile('Incidentes (mes / año)', (int) ($month['incidente'] ?? 0).' / '.(int) ($year['incidente'] ?? 0), 'safety.incidents.index'),
            ]],
            ['Recorridos y anomalías', 'bi-signpost-2', [
                self::tile('Recorridos del mes', $this->inMonth(SafetyInspection::query(), 'inspected_on')->count(), 'safety.inspections.index'),
                self::tile('Anomalías abiertas', SafetyFinding::whereNull('closed_on')->count(), 'safety.pending'),
                self::tile('Anomalías vencidas', SafetyFinding::whereNull('closed_on')->whereDate('due_on', '<', today())->count(), 'safety.pending', [], 'warn'),
                self::tile('Anomalías cerradas del mes', $this->inMonth(SafetyFinding::query(), 'closed_on')->count(), 'safety.pending'),
            ]],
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
        ]);
    }

    public function clinica(): View
    {
        // Vigencia del examen periódico: la del examen más reciente de cada colaborador activo.
        $nextByPerson = MedicalExam::whereNotNull('personnel_id')->whereIn('personnel_id', Personnel::where('active', true)->select('id'))
            ->groupBy('personnel_id')->selectRaw('personnel_id, MAX(next_exam_on) AS next_on')->pluck('next_on')->filter();

        return $this->render('clinica', [
            ['Exámenes médicos', 'bi-file-medical', [
                self::tile('Exámenes del mes', $this->inMonth(MedicalExam::query(), 'examined_on')->count(), 'clinic.index'),
                self::tile('Periódicos vencidos', $nextByPerson->filter(fn ($date) => $date < today()->toDateString())->count(), 'clinic.periodic', [], 'warn'),
                self::tile('Periódicos por vencer (30 días)', $nextByPerson->filter(fn ($date) => $date >= today()->toDateString() && $date <= today()->addDays(30)->toDateString())->count(), 'clinic.periodic'),
            ]],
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
        ]);
    }
}
