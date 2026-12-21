<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Compromiso de la reunión diaria. Los textos vienen del Excel; el avance, la fecha límite y el asignado se capturan aquí. */
class Commitment extends Model
{
    public const RED = 'Rojo';

    public const DONE = 'Verde';

    public const STATUSES = [self::RED, 'Amarillo', self::DONE];

    public const UNITS = ['Matriz', 'Charcas', 'San Martín', 'Asientos', 'Por confirmar'];

    /** Área en el Excel => departamentos del sistema que la atienden. */
    public const DEPARTMENTS = [
        'Almacén' => ['almacen'],
        'Calidad' => ['calidad', 'laboratorio'],
        'Compras' => ['compras'],
        'Dirección General' => ['gerencia'],
        'Gerencia Administrativa' => ['gerencia'],
        'Mantenimiento' => ['mantenimiento', 'lampisteria', 'paileria'],
        'Operación' => ['produccion', 'desarrollo'],
        'Premezclado' => ['produccion'],
        'RRHH' => ['recursos humanos', 'rrhh'],
        'Salud Ocupacional' => ['clinica'],
        'Seguridad' => ['seguridad industrial', 'seguridad'],
        'Sistemas' => ['sistemas'],
    ];

    protected $fillable = ['code', 'number', 'department', 'unit', 'status', 'sheet_status', 'title', 'responsible', 'due_text', 'description', 'week_notes',
        'evidence', 'previous_due', 'due_on', 'assigned_to', 'opened_on', 'closed_on'];

    protected $casts = ['due_on' => 'date', 'opened_on' => 'date', 'closed_on' => 'date'];

    public function notes(): HasMany
    {
        return $this->hasMany(CommitmentNote::class)->orderByDesc('id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Áreas que lleva el administrador de un departamento. */
    public static function departmentsOf(User $user): array
    {
        return $user->active === false || $user->role === 'user' ? []
            : array_keys(array_filter(self::DEPARTMENTS, fn (array $departments) => $user->belongsToDepartment(...$departments)));
    }

    public static function hasAccess(User $user): bool
    {
        // El menú lo consulta en cada página: al publicar, entre el código nuevo y la migración la tabla aún no existe.
        return $user->canPerform('compromisos') || self::departmentsOf($user) !== []
            || rescue(fn () => self::where('assigned_to', $user->id)->exists(), false, false);
    }

    /** Con permiso, todos; el administrador de un área, los suyos; cualquiera, los que tiene asignados. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->canPerform('compromisos') ? $query
            : $query->where(fn ($q) => $q->whereIn('department', self::departmentsOf($user))->orWhere('assigned_to', $user->id));
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '<>', self::DONE);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->open()->whereDate('due_on', '<', today()->toDateString());
    }

    public function scopeInUnit(Builder $query, string $unit): Builder
    {
        return $query->where('unit', 'like', '%'.$unit.'%');
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::DONE && $this->due_on?->lt(today()) === true;
    }

    /** Puede cambiar fecha límite y asignado. */
    public function managedBy(User $user): bool
    {
        return $user->canPerform('compromisos', 'capturar') || in_array($this->department, self::departmentsOf($user), true);
    }

    public function updatableBy(User $user): bool
    {
        return $this->managedBy($user) || ($this->assigned_to !== null && $this->assigned_to === $user->id);
    }
}
