<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Minuta de una reunión: renglones ['h' => es título, 't' => texto] y folios incorporados. */
class CommitmentMinute extends Model
{
    protected $fillable = ['meeting_on', 'title', 'lines', 'codes'];

    protected $casts = ['meeting_on' => 'date', 'lines' => 'array', 'codes' => 'array'];
}
