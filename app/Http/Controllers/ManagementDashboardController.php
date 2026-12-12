<?php

namespace App\Http\Controllers;

use App\Models\ConcretePour;
use App\Models\FluidDispense;
use App\Models\LabBreak;
use App\Models\MineAdvance;
use App\Models\Personnel;
use App\Models\ProductionLog;
use App\Models\PurchaseOrder;
use App\Models\Repair;
use App\Models\Requisition;
use App\Models\SafetyFinding;
use App\Models\SafetyIncident;
use App\Models\WarehouseMaterialExit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Panel de Gerencia: indicadores del mes de cada área y comparativo de los últimos 6 meses. Solo lectura. */
class ManagementDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mes')) ? Carbon::parse($request->query('mes').'-01') : now()->startOfMonth();
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();
        // >= inicio y < día siguiente al fin: sirve igual para columnas de fecha y de fecha y hora.
        $in = fn ($query, string $column, Carbon $a, Carbon $b) => $query->where($column, '>=', $a->toDateString())->where($column, '<', $b->copy()->addDay()->toDateString());
        $closed = [Requisition::STATUS_DELIVERED, Requisition::STATUS_CANCELLED, Requisition::STATUS_REJECTED];

        $trend = collect(range(5, 0))->map(function (int $back) use ($month, $in) {
            $a = $month->copy()->subMonthsNoOverflow($back)->startOfMonth();
            $b = $a->copy()->endOfMonth();

            return [
                'month' => $a,
                'production' => (float) $in(ProductionLog::query(), 'produced_on', $a, $b)->sum('volume'),
                'pours' => (float) $in(ConcretePour::query(), 'poured_on', $a, $b)->sum('volume'),
                'advance' => (float) $in(MineAdvance::query(), 'advanced_on', $a, $b)->sum('advance'),
                'purchases' => (float) $in(PurchaseOrder::query(), 'ordered_on', $a, $b)->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)->where('currency', 'MXN')->sum('total'),
                'exits' => (float) $in(WarehouseMaterialExit::query(), 'exit_date', $a, $b)->where(fn ($q) => $q->whereNull('currency')->orWhere('currency', 'MXN'))->sum(\Illuminate\Support\Facades\DB::raw('total_cost - returned_cost')),
            ];
        });

        return view('management.index', [
            'month' => $month, 'trend' => $trend, 'current' => $trend->last(),
            'pendingCollection' => (float) ConcretePour::where('paid', false)->sum('amount'),
            'fuel' => $in(FluidDispense::query(), 'dispensed_on', $from, $to)->selectRaw('product, SUM(quantity) AS total')->groupBy('product')->orderByDesc('total')->get(),
            'openRequisitions' => Requisition::whereNotIn('status', $closed)->count(),
            'awaitingAuthorization' => Requisition::where('status', Requisition::STATUS_AWAITING_AUTHORIZATION)->count()
                + PurchaseOrder::where('status', PurchaseOrder::STATUS_AWAITING_AUTHORIZATION)->count(),
            'openRepairs' => Repair::whereIn('status', Repair::OPEN)->count(),
            'monthRepairs' => $in(Repair::query(), 'started_at', $from, $to)->count(),
            'maintenanceCost' => app(\App\Services\MaintenanceCost::class)->byVehicle(\App\Models\Vehicle::pluck('id'), $from, $to)['rows']->sum('total'),
            'openFindings' => SafetyFinding::whereNull('closed_on')->count(),
            'monthIncidents' => $in(SafetyIncident::query(), 'occurred_at', $from, $to)->count(),
            'yearIncidents' => $in(SafetyIncident::query(), 'occurred_at', $month->copy()->startOfYear(), $to)->count(),
            'monthBreaks' => $in(LabBreak::query(), 'tested_on', $from, $to)->count(),
            'activePersonnel' => Personnel::where('active', true)->count(),
        ]);
    }
}
