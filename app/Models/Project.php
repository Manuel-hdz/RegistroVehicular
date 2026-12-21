<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Proyecto con su avance por conceptos (departamentos, etapas, equipos…). */
class Project extends Model
{
    public const ACTIVE = 'En curso';

    public const FINISHED = 'Terminado';

    public const STATUSES = [self::ACTIVE, 'En pausa', self::FINISHED];

    protected $fillable = ['name', 'description', 'responsible', 'unit', 'status', 'due_on', 'user_id'];

    protected $casts = ['due_on' => 'date'];

    public function items(): HasMany
    {
        return $this->hasMany(ProjectItem::class)->orderBy('name');
    }

    /** Hecho ÷ total de todos los conceptos, en porcentaje; null si aún no tiene conceptos. */
    public function progress(): ?float
    {
        $total = $this->items->sum('total');

        return $total ? round($this->items->sum('done') / $total * 100, 1) : null;
    }

    public function overdue(): bool
    {
        return $this->status !== self::FINISHED && $this->due_on?->lt(today()) === true;
    }
}
