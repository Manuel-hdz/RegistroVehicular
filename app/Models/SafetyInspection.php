<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Recorrido de seguridad: quién lo hizo, cuándo y las anomalías que encontró. */
class SafetyInspection extends Model
{
    protected $fillable = ['folio', 'inspected_on', 'responsible', 'notes', 'user_id'];

    protected $casts = ['inspected_on' => 'date'];

    public function findings(): HasMany
    {
        return $this->hasMany(SafetyFinding::class);
    }

    /** Folio al estilo SISAD: REC + mes y año + consecutivo, p. ej. REC1226001. */
    public static function nextFolio(\DateTimeInterface $date): string
    {
        return SafetyIncident::folioAfter(static::class, 'REC', $date);
    }
}
