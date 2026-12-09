<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrderActivity extends Model
{
    protected $fillable = ['service_order_id', 'line', 'vehicle_id', 'equipment_code', 'system', 'application', 'description', 'cost', 'done'];

    protected $casts = ['cost' => 'decimal:2', 'done' => 'boolean'];

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
