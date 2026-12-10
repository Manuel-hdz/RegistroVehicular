<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Acción preventiva o correctiva derivada de un accidente o incidente. */
class SafetyAction extends Model
{
    protected $fillable = ['action', 'responsible', 'due_on', 'done_on'];

    protected $casts = ['due_on' => 'date', 'done_on' => 'date'];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(SafetyIncident::class, 'safety_incident_id');
    }
}
