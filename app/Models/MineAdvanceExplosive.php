<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Explosivo consumido en un avance. */
class MineAdvanceExplosive extends Model
{
    protected $fillable = ['product', 'unit', 'quantity'];

    protected $casts = ['quantity' => 'float'];
}
