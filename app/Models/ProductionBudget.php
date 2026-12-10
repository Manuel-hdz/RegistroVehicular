<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Volumen presupuestado de un destino entre dos fechas (el periodo de corte, p. ej. del 26 al 25). */
class ProductionBudget extends Model
{
    protected $fillable = ['destination', 'starts_on', 'ends_on', 'volume', 'legacy_id'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'volume' => 'float'];
}
