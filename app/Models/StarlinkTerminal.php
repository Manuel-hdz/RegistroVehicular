<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Antena Starlink de un sitio. Su agente local manda el estado cada 5 minutos con su propia clave. */
class StarlinkTerminal extends Model
{
    /** Sin reporte en este tiempo = enlace caído (el agente reporta por la misma antena) o PC del sitio apagada. */
    public const STALE_MINUTES = 15;

    public const CONNECTED = 'CONECTADA';

    protected $fillable = ['name', 'site', 'token_hash', 'dish_id', 'software_version', 'last_report_at', 'state', 'latency_ms', 'drop_rate', 'obstruction',
        'downlink_bps', 'uplink_bps', 'uptime_s', 'alerts'];

    protected $hidden = ['token_hash'];

    protected $casts = ['last_report_at' => 'datetime', 'latency_ms' => 'float', 'drop_rate' => 'float', 'obstruction' => 'float', 'alerts' => 'array'];

    public function readings(): HasMany
    {
        return $this->hasMany(StarlinkReading::class);
    }

    public function isReporting(): bool
    {
        return $this->last_report_at !== null && $this->last_report_at->gt(now()->subMinutes(self::STALE_MINUTES));
    }
}
