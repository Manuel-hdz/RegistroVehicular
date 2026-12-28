<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Entrada de un vehículo que no tenía una salida registrada: visita o unidad propia que llega de otro centro de costos. */
class VehicleArrival extends Model
{
    public const VISIT = 'visita';

    public const OWN = 'propia';

    public const KINDS = [self::VISIT => 'Proveedor o visita', self::OWN => 'Unidad de la empresa'];

    protected $fillable = [
        'kind', 'vehicle_id', 'origin_cost_center_id', 'company', 'plate', 'vehicle_description', 'driver_name', 'visiting', 'purpose',
        'odometer_in', 'fuel_in', 'issues_in', 'notes', 'arrived_at', 'in_recorded_at', 'guard_in_id',
        'left_at', 'out_recorded_at', 'guard_out_id',
    ];

    protected $casts = [
        'issues_in' => 'array', 'arrived_at' => 'datetime', 'in_recorded_at' => 'datetime', 'left_at' => 'datetime', 'out_recorded_at' => 'datetime',
    ];

    /** Visitas que siguen dentro de las instalaciones. */
    public function scopeInside(Builder $query): void
    {
        $query->where('kind', self::VISIT)->whereNull('left_at');
    }

    public function isVisit(): bool
    {
        return $this->kind === self::VISIT;
    }

    public function isOverdue(): bool
    {
        return $this->isVisit() && ! $this->left_at && $this->arrived_at->lte(now()->subHours(Movement::OVERDUE_HOURS));
    }

    /** Placas y descripción de la visita, o el identificador de la unidad propia. */
    public function vehicleLabel(): string
    {
        return $this->isVisit()
            ? $this->plate.($this->vehicle_description ? ' · '.$this->vehicle_description : '')
            : (string) ($this->vehicle?->identifier ?: $this->vehicle?->plate);
    }

    /** De quién es la visita o de qué centro de costos llega la unidad. */
    public function originLabel(): string
    {
        return $this->isVisit() ? (string) $this->company : ($this->originCostCenter?->name ?? 'Otro lugar');
    }

    public function lateCapture(string $side): ?string
    {
        return $side === 'out' ? Movement::lateness($this->left_at, $this->out_recorded_at) : Movement::lateness($this->arrived_at, $this->in_recorded_at);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehicleArrivalPhoto::class)->orderBy('id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function originCostCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class, 'origin_cost_center_id');
    }

    public function guardIn(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_in_id');
    }

    public function guardOut(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_out_id');
    }
}
