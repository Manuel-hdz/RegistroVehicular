<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Volumen de concreto producido en un día para un destino (zarpeo en mina, colados…), en m³. */
class ProductionLog extends Model
{
    /** Destinos de SISAD; se puede capturar otro. */
    public const DESTINATIONS = ['ZARPEO FRESNILLO', 'ZARPEO MINERA SAUCITO', 'COLADOS'];

    protected $fillable = ['produced_on', 'destination', 'volume', 'notes', 'legacy_id', 'user_id'];

    protected $casts = ['produced_on' => 'date', 'volume' => 'float'];
}
