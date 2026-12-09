<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenancePlanTask extends Model
{
    protected $fillable = ['maintenance_plan_id', 'line', 'system', 'application', 'description'];
}
