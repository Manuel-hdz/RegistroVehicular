<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Entrada (compra) o salida (entrega a un departamento) de un consumible de Sistemas. */
class ItConsumableMovement extends Model
{
    protected $fillable = ['it_consumable_id', 'direction', 'moved_on', 'department', 'employee', 'quantity', 'legacy_id', 'user_id'];

    protected $casts = ['moved_on' => 'date'];

    public function consumable(): BelongsTo
    {
        return $this->belongsTo(ItConsumable::class, 'it_consumable_id');
    }
}
