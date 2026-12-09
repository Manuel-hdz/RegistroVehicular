<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Mechanic extends Model
{
    use HasFactory;

    protected $fillable = ['personnel_id', 'name', 'daily_salary', 'active'];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function repairs(): BelongsToMany
    {
        return $this->belongsToMany(Repair::class, 'repair_mechanic')->withPivot('hours', 'hourly_cost')->withTimestamps();
    }

    /** Sueldo diario: el del expediente de RH; si RH no lo tiene, el capturado aquí. */
    public function effectiveDailySalary(): float
    {
        return (float) ($this->personnel?->daily_salary > 0 ? $this->personnel->daily_salary : $this->daily_salary);
    }

    /** Horas de su jornada según RH (8 si no está capturada). */
    public function workdayHours(): int
    {
        return (int) ($this->personnel?->workday_hours ?: 8);
    }

    /** Costo de mano de obra por hora: sueldo diario entre horas de jornada. */
    public function hourlyCost(): float
    {
        return round($this->effectiveDailySalary() / $this->workdayHours(), 2);
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
