<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class WorkShift extends Model
{
    public const DAYS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    protected $fillable = ['name', 'start_time', 'end_time', 'tolerance_minutes', 'rest_days', 'notes', 'active'];

    protected $casts = ['active' => 'boolean', 'tolerance_minutes' => 'integer'];

    public function personnel(): HasMany
    {
        return $this->hasMany(Personnel::class);
    }

    /** Termina al día siguiente (turno nocturno). */
    public function crossesMidnight(): bool
    {
        return substr($this->end_time, 0, 5) <= substr($this->start_time, 0, 5);
    }

    /** @return array<int, int> */
    public function restDays(): array
    {
        return collect(explode(',', (string) $this->rest_days))->map(fn ($day) => (int) $day)->filter()->values()->all();
    }

    public function isRestDay(Carbon $date): bool
    {
        return in_array($date->isoWeekday(), $this->restDays(), true);
    }

    public function startsAt(Carbon $date): Carbon
    {
        return $date->copy()->setTimeFromTimeString($this->start_time);
    }

    public function endsAt(Carbon $date): Carbon
    {
        $end = $date->copy()->setTimeFromTimeString($this->end_time);

        return $this->crossesMidnight() ? $end->addDay() : $end;
    }

    public function getScheduleLabelAttribute(): string
    {
        return substr($this->start_time, 0, 5).' a '.substr($this->end_time, 0, 5);
    }
}
