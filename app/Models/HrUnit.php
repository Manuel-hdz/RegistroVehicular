<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/** Unidad de RH. Su nombre es el centro de costos del expediente (personnels.cost_control_name), por eso no se renombra. */
class HrUnit extends Model
{
    protected $fillable = ['name', 'active'];

    protected $casts = ['active' => 'boolean'];

    /** Usuarios que capturan el reclutamiento de esta unidad. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** RH, Sistemas y Gerencia ven todas las unidades; los demás, solo las que tienen asignadas. */
    public static function seesAll(User $user): bool
    {
        return $user->hasFullModuleAccess('reclutamiento') || $user->isHomeModule('reclutamiento')
            || $user->belongsToDepartment(...config('modules.read_all_departments', []));
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! self::seesAll($user)) {
            $query->whereHas('users', fn ($q) => $q->whereKey($user->id));
        }
        $query->orderBy('name');
    }

    /** Limita una consulta con hr_unit_id a lo que ve el usuario; lo que no tiene unidad solo lo ve quien ve todas. */
    public static function limit(Builder $query, User $user): Builder
    {
        return self::seesAll($user) ? $query : $query->whereIn('hr_unit_id', self::visibleTo($user)->pluck('id'));
    }

    public static function authorize(User $user, ?int $unitId): void
    {
        abort_unless(self::seesAll($user) || self::visibleTo($user)->pluck('id')->contains($unitId), 403);
    }

    /** Unidades donde se puede capturar. */
    public static function options(User $user, ?int $current = null): Collection
    {
        return self::visibleTo($user)->where(fn ($q) => $q->where('active', true)->when($current, fn ($w) => $w->orWhere('id', $current)))->get();
    }
}
