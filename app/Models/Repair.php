<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Orden de trabajo interna de mantenimiento (antes "reparación"): actividades, refacciones y horas de mecánico. */
class Repair extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'ORT';

    use HasFactory;

    public const TYPES = ['correctivo' => 'Correctivo', 'preventivo' => 'Preventivo'];

    public const STATUSES = ['abierta' => 'En proceso', 'esperando_refaccion' => 'Esperando refacción', 'cerrada' => 'Cerrada'];

    /** Estados de una orden que sigue abierta. */
    public const OPEN = ['abierta', 'esperando_refaccion'];

    public const WAITING = 'esperando_refaccion';

    public const SHIFTS = ['TURNO DE PRIMERA' => 'Primera', 'TURNO DE SEGUNDA' => 'Segunda', 'TURNO DE TERCERA' => 'Tercera'];

    protected $fillable = ['folio', 'vehicle_id', 'type', 'status', 'maintenance_plan_id', 'component_id', 'started_at', 'shift', 'meter_reading', 'reported_by',
        'reported_issue', 'duration_hours', 'finished_at', 'notes', 'user_id', 'failure_problem_id', 'failure_cause_id', 'failure_remedy_id'];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'duration_hours' => 'decimal:2',
        'meter_reading' => 'float',
    ];

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function plan(): BelongsTo { return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id'); }

    public function component(): BelongsTo { return $this->belongsTo(Component::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function problem(): BelongsTo { return $this->belongsTo(FailureCode::class, 'failure_problem_id'); }
    public function cause(): BelongsTo { return $this->belongsTo(FailureCode::class, 'failure_cause_id'); }
    public function remedy(): BelongsTo { return $this->belongsTo(FailureCode::class, 'failure_remedy_id'); }
    public function activities(): HasMany { return $this->hasMany(RepairActivity::class)->orderBy('id'); }
    public function exits(): HasMany { return $this->hasMany(WarehouseMaterialExit::class)->orderBy('id'); }
    public function parts(): BelongsToMany { return $this->belongsToMany(Part::class, 'repair_part')->withPivot('quantity')->withTimestamps(); }
    public function mechanics(): BelongsToMany { return $this->belongsToMany(Mechanic::class, 'repair_mechanic')->withPivot('hours', 'hourly_cost')->withTimestamps(); }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function statusPill(): string
    {
        return ['abierta' => 'pill-warn', self::WAITING => 'pill-danger'][$this->status] ?? 'pill-ok';
    }

    public function statusChanges(): HasMany { return $this->hasMany(RepairStatusChange::class)->orderBy('changed_at')->orderBy('id'); }

    /** Horas que la orden estuvo esperando refacción: cada espera dura hasta el siguiente cambio, el cierre o ahora. */
    public function waitingHours(?\DateTimeInterface $until = null): float
    {
        $changes = $this->statusChanges->values();
        $end = $until ? \Illuminate\Support\Carbon::instance($until) : now();

        return (float) $changes->map(function (RepairStatusChange $change, int $i) use ($changes, $end) {
            if ($change->status !== self::WAITING) {
                return 0;
            }
            $next = $changes->get($i + 1)?->changed_at ?? ($this->finished_at && ! $this->isOpen() ? $this->finished_at : $end);

            return max(0, $change->changed_at->diffInMinutes($next->min($end)) / 60);
        })->sum();
    }

    /** Con salidas de almacén ligadas, su costo real en pesos (PEPS); si no, el estimado a costo de catálogo. */
    public function partsCost(): float
    {
        if ($this->exits->isNotEmpty()) {
            $exits = $this->exits->where('currency', 'MXN');

            return (float) $exits->sum('total_cost') - (float) $exits->sum('returned_cost');
        }

        return (float) $this->parts->sum(fn($p) => $p->pivot->quantity * (float) $p->unit_cost);
    }

    public function laborCost(): float
    {
        // Reparaciones anteriores a guardar el costo por hora usan el costo vigente del mecánico.
        return (float) $this->mechanics->sum(fn($m) => (float) ($m->pivot->hourly_cost ?? $m->hourlyCost()) * (float) $m->pivot->hours);
    }

    public function totalCost(): float
    {
        return $this->partsCost() + $this->laborCost();
    }
}
