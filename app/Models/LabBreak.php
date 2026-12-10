<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ruptura a compresión de una muestra; la resistencia se calcula con la carga y el área de la muestra. */
class LabBreak extends Model
{
    protected $fillable = ['age_days', 'tested_on', 'load_kg', 'notes'];

    protected $casts = ['tested_on' => 'date', 'load_kg' => 'float'];

    public function sample(): BelongsTo
    {
        return $this->belongsTo(LabSample::class, 'lab_sample_id');
    }

    /** kg/cm². */
    public function strength(LabSample $sample): float
    {
        return $this->load_kg / $sample->area();
    }

    /** Porcentaje alcanzado del f'c de proyecto. */
    public function percent(LabSample $sample): float
    {
        return $sample->design_strength > 0 ? $this->strength($sample) / $sample->design_strength * 100 : 0;
    }
}
