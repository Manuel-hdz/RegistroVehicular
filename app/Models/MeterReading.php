<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    protected $fillable = ['vehicle_id', 'read_on', 'reading', 'notes', 'user_id'];

    protected $casts = ['read_on' => 'date', 'reading' => 'float'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
