<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Checklist diario que hizo el operador a un equipo. */
class EquipmentChecklist extends Model
{
    protected $fillable = ['vehicle_id', 'user_id', 'operator_name', 'checked_at', 'meter_reading', 'failures', 'critical_failure', 'notes', 'photo_path', 'repair_id'];

    protected $casts = ['checked_at' => 'datetime', 'meter_reading' => 'decimal:1', 'critical_failure' => 'boolean'];

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function repair(): BelongsTo { return $this->belongsTo(Repair::class); }

    public function answers(): HasMany { return $this->hasMany(EquipmentChecklistAnswer::class); }

    /** Texto de las fallas para la orden de trabajo y el estado del equipo. */
    public function failureSummary(): string
    {
        return $this->answers->where('ok', false)->map(fn ($a) => $a->item_name.($a->comment ? ' ('.$a->comment.')' : ''))->implode('; ');
    }
}
