<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Informe de accidente o incidente con sus acciones preventivas y correctivas. */
class SafetyIncident extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'INF';

    public const TYPES = ['accidente' => 'Accidente', 'incidente' => 'Incidente'];

    protected $fillable = ['folio', 'type', 'occurred_at', 'shift', 'area', 'place', 'vehicle_id', 'injured_name', 'injured_position', 'activity',
        'description', 'injury', 'causes', 'notes', 'reported_by', 'user_id'];

    protected $casts = ['occurred_at' => 'datetime'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(SafetyAction::class);
    }
}
