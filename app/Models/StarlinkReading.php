<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StarlinkReading extends Model
{
    public $timestamps = false;

    protected $fillable = ['starlink_terminal_id', 'reported_at', 'state', 'latency_ms', 'drop_rate', 'obstruction', 'downlink_bps', 'uplink_bps'];

    protected $casts = ['reported_at' => 'datetime', 'latency_ms' => 'float', 'drop_rate' => 'float', 'obstruction' => 'float'];
}
