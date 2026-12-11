<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Código de falla de mantenimiento: problema, causa o solución. */
class FailureCode extends Model
{
    public const KINDS = ['problema' => 'Problema', 'causa' => 'Causa', 'solucion' => 'Solución'];

    /** Campo de la orden de trabajo que guarda cada tipo. */
    public const FIELDS = ['problema' => 'failure_problem_id', 'causa' => 'failure_cause_id', 'solucion' => 'failure_remedy_id'];

    protected $fillable = ['kind', 'name', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function problemRepairs(): HasMany { return $this->hasMany(Repair::class, 'failure_problem_id'); }
    public function causeRepairs(): HasMany { return $this->hasMany(Repair::class, 'failure_cause_id'); }
    public function remedyRepairs(): HasMany { return $this->hasMany(Repair::class, 'failure_remedy_id'); }

    public function usageCount(): int
    {
        return (int) ($this->problem_repairs_count + $this->cause_repairs_count + $this->remedy_repairs_count);
    }
}
