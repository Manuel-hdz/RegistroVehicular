<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de un movimiento: evidencia de cómo salió o regresó la unidad, o el pase de salida en papel. */
class MovementPhoto extends Model
{
    public const DEPARTURE = 'salida';

    public const PASS = 'pase';

    public const ARRIVAL = 'entrada';

    /** Fotos que admite cada tipo por movimiento; juntas no pasan de 20, el tope de archivos de PHP por envío. */
    public const LIMITS = [self::DEPARTURE => 10, self::PASS => 3, self::ARRIVAL => 7];

    protected $fillable = ['movement_id', 'kind', 'path', 'user_id'];

    public function movement(): BelongsTo
    {
        return $this->belongsTo(Movement::class);
    }
}
