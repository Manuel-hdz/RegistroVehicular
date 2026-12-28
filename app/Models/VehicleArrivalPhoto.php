<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de una entrada sin salida previa; admite hasta MovementPhoto::LIMITS[ARRIVAL] por entrada. */
class VehicleArrivalPhoto extends Model
{
    protected $fillable = ['vehicle_arrival_id', 'path', 'user_id'];

    public function arrival(): BelongsTo
    {
        return $this->belongsTo(VehicleArrival::class, 'vehicle_arrival_id');
    }
}
