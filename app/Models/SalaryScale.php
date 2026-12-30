<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabulador: rango de sueldo diario de un puesto en una unidad. */
class SalaryScale extends Model
{
    protected $fillable = ['hr_unit_id', 'job_profile_id', 'daily_min', 'daily_max', 'effective_on', 'notes'];

    protected $casts = ['daily_min' => 'decimal:2', 'daily_max' => 'decimal:2', 'effective_on' => 'date'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HrUnit::class, 'hr_unit_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'job_profile_id');
    }
}
