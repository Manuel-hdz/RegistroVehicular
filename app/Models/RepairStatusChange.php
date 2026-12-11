<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cambio de estado de una orden de trabajo (en proceso, esperando refacción, cerrada). */
class RepairStatusChange extends Model
{
    protected $fillable = ['repair_id', 'status', 'changed_at', 'notes', 'user_id'];

    protected $casts = ['changed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
