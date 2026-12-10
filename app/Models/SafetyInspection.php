<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Recorrido de seguridad: quién lo hizo, cuándo y las anomalías que encontró. */
class SafetyInspection extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'REC';

    protected $fillable = ['folio', 'inspected_on', 'responsible', 'notes', 'user_id'];

    protected $casts = ['inspected_on' => 'date'];

    public function findings(): HasMany
    {
        return $this->hasMany(SafetyFinding::class);
    }
}
