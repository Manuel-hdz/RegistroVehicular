<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Proyecto con su avance por conceptos (departamentos, etapas, equipos…). */
class Project extends Model
{
    public const ACTIVE = 'En curso';

    public const FINISHED = 'Terminado';

    /** Los pone la autorización, no se eligen a mano. */
    public const PENDING = 'Por autorizar';

    public const REJECTED = 'No autorizado';

    public const STATUSES = [self::ACTIVE, 'En pausa', self::FINISHED];

    protected $fillable = ['name', 'description', 'responsible', 'unit', 'status', 'due_on', 'user_id'];

    protected $casts = ['due_on' => 'date'];

    public function items(): HasMany
    {
        return $this->hasMany(ProjectItem::class)->orderBy('name');
    }

    public function authorizations(): HasMany
    {
        return $this->hasMany(ProjectAuthorization::class)->latest('id');
    }

    /** Estados que se pueden elegir al editar: sin autorización firmada, solo el que ya tiene. */
    public function editableStatuses(): array
    {
        return in_array($this->status, [self::PENDING, self::REJECTED], true) ? [$this->status] : self::STATUSES;
    }

    /** Hecho ÷ total de todos los conceptos, en porcentaje; null si aún no tiene conceptos. */
    public function progress(): ?float
    {
        $total = $this->items->sum('total');

        return $total ? round($this->items->sum('done') / $total * 100, 1) : null;
    }

    public function overdue(): bool
    {
        return ! in_array($this->status, [self::FINISHED, self::REJECTED], true) && $this->due_on?->lt(today()) === true;
    }
}
