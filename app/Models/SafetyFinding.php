<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Anomalía detectada en un recorrido; queda abierta hasta que se corrige. */
class SafetyFinding extends Model
{
    protected $fillable = ['safety_inspection_id', 'area', 'place', 'finding', 'responsible', 'due_on', 'correction', 'closed_on', 'legacy_id'];

    protected $casts = ['closed_on' => 'date', 'due_on' => 'date'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(SafetyInspection::class, 'safety_inspection_id');
    }
}
