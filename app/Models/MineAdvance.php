<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Avance de una obra de mina en un turno: metros, voladura, barrenación y explosivos consumidos. */
class MineAdvance extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'BAV';

    /** Explosivos del catálogo de SISAD (nombre => unidad); se puede escribir otro. */
    public const EXPLOSIVES = ['MEXAMON' => 'KG', 'BOMBILLO DE 7/8 X 8' => 'PIEZA', 'BOMBILLOS DE 1 1/2 X 16' => 'CAJA', 'NONELES L.P.' => 'PIEZA',
        'T-1' => 'PIEZA', 'CORDON DETONANTE' => 'METRO', 'CAÑUELA' => 'METRO'];

    protected $fillable = ['folio', 'advanced_on', 'shift', 'client', 'area', 'block', 'work', 'section', 'advance', 'shots', 'hole_length', 'holes_drilled',
        'anchors', 'notes', 'user_id'];

    protected $casts = ['advanced_on' => 'date', 'section' => 'float', 'advance' => 'float', 'hole_length' => 'float'];

    public function explosives(): HasMany
    {
        return $this->hasMany(MineAdvanceExplosive::class);
    }
}
