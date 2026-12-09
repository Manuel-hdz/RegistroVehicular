<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreventiveService extends Model
{
    protected $fillable = ['vehicle_id', 'maintenance_plan_id', 'done_on', 'reading', 'notes', 'user_id'];

    protected $casts = ['done_on' => 'date', 'reading' => 'float'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
