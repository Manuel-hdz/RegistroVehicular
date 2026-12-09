<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Repair extends Model
{
    use HasFactory;

    protected $fillable = ['vehicle_id','started_at','duration_hours','notes'];

    protected $casts = [
        'started_at' => 'datetime',
        'duration_hours' => 'decimal:2',
    ];

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function parts(): BelongsToMany { return $this->belongsToMany(Part::class, 'repair_part')->withPivot('quantity')->withTimestamps(); }
    public function mechanics(): BelongsToMany { return $this->belongsToMany(Mechanic::class, 'repair_mechanic')->withPivot('hours', 'hourly_cost')->withTimestamps(); }

    public function partsCost(): float
    {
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
