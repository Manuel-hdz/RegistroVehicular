<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Checada del reloj. Se identifica por número de empleado; personnel_id se liga cuando el número existe. */
class AttendancePunch extends Model
{
    protected $fillable = ['employee_number', 'personnel_id', 'punched_at', 'source'];

    protected $casts = ['punched_at' => 'datetime'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
