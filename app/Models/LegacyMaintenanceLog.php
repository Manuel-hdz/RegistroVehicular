<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Intervención de mantenimiento registrada en SISAD (bitacora_mtto, 2012-2021). Solo consulta. */
class LegacyMaintenanceLog extends Model
{
    protected $fillable = ['legacy_id', 'vehicle_id', 'equipment_code', 'type', 'done_on', 'shift', 'meter_reading', 'duration', 'cost', 'invoice',
        'work_order', 'mechanics', 'activities', 'notes'];

    protected $casts = ['done_on' => 'date', 'activities' => 'array', 'cost' => 'decimal:2', 'meter_reading' => 'float'];
}
