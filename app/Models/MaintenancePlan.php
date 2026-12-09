<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Gama de mantenimiento preventivo: lista de tareas para una familia de equipos "a las N" horas o km. */
class MaintenancePlan extends Model
{
    protected $fillable = ['code', 'name', 'description', 'area', 'family', 'step', 'active'];

    protected $casts = ['active' => 'boolean', 'step' => 'integer'];

    public function tasks(): HasMany
    {
        return $this->hasMany(MaintenancePlanTask::class)->orderBy('line');
    }

    /** ¿Aplica a este equipo? Misma familia y, si la gama tiene área, misma área. */
    public function appliesTo(Vehicle $vehicle): bool
    {
        $norm = fn ($value) => mb_strtoupper(trim((string) $value));

        return $norm($this->family) === $norm($vehicle->family) && ($this->area === null || $norm($this->area) === $norm($vehicle->area));
    }
}
