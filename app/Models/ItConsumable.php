<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Consumible de impresión que controla Sistemas. */
class ItConsumable extends Model
{
    protected $fillable = ['description', 'type', 'color', 'printer', 'stock', 'legacy_id'];

    public function movements(): HasMany
    {
        return $this->hasMany(ItConsumableMovement::class);
    }
}
