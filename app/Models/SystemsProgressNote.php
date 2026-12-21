<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Avance de un reporte de Sistemas y el estado en que quedó. */
class SystemsProgressNote extends Model
{
    protected $fillable = ['noted_on', 'note', 'status', 'user_id'];

    protected $casts = ['noted_on' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
