<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Otra clave o número de parte del mismo material. */
class PartEquivalence extends Model
{
    protected $fillable = ['part_id', 'code', 'description', 'supplier'];

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
