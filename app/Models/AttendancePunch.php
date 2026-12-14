<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Checada del reloj. Se identifica por número de empleado; personnel_id se liga cuando el número existe. */
class AttendancePunch extends Model
{
    protected $fillable = ['employee_number', 'personnel_id', 'punched_at', 'source', 'attendance_device_id', 'photo_path'];

    protected $casts = ['punched_at' => 'datetime'];

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
