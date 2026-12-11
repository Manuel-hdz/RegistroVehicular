<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComponentInstall extends Model
{
    protected $fillable = ['component_id', 'vehicle_id', 'position', 'installed_on', 'install_reading', 'removed_on', 'remove_reading', 'remove_reason', 'notes', 'user_id'];

    protected $casts = ['installed_on' => 'date', 'removed_on' => 'date', 'install_reading' => 'float', 'remove_reading' => 'float'];

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
