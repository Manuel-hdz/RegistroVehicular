<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Muestra (cilindro o núcleo) de concreto colado en obra; se rompe a distintas edades para medir su resistencia. */
class LabSample extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'PBM';

    /** Edades de ruptura habituales, en días. */
    public const AGES = [3, 7, 14, 28];

    protected $fillable = ['folio', 'location', 'mix', 'sample_type', 'cast_on', 'slump', 'design_strength', 'diameter', 'notes', 'legacy_id', 'user_id'];

    protected $casts = ['cast_on' => 'date', 'slump' => 'float', 'design_strength' => 'float', 'diameter' => 'float'];

    public function breaks(): HasMany
    {
        return $this->hasMany(LabBreak::class)->orderBy('age_days');
    }

    /** Área de la cara del cilindro en cm². */
    public function area(): float
    {
        return M_PI * ($this->diameter / 2) ** 2;
    }
}
