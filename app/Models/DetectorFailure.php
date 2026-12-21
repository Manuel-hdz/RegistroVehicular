<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Falla de un detector de gas, por número de serie. */
class DetectorFailure extends Model
{
    use HasProgressNotes;

    public const COST_CENTERS = ['San Martín', 'Charcas', 'Asientos', 'Matriz'];

    public const FAILURES = ['Batería / alimentación', 'Sensor', 'Calibración', 'Alarma', 'Pantalla', 'Daño físico', 'Comunicación', 'Otra'];

    public const REPAIRED = 'Reparado';

    public const UNREPAIRABLE = 'No reparable';

    public const COMPLETED = self::REPAIRED;

    public const CLOSED = [self::REPAIRED, self::UNREPAIRABLE];

    public const STATUSES = [self::REPAIRED, self::UNREPAIRABLE, 'En reparación', 'Pendiente'];

    protected $fillable = ['failed_on', 'serial', 'failure', 'repair', 'status', 'closed_on', 'cost_center', 'user_id'];

    protected $casts = ['failed_on' => 'date', 'closed_on' => 'date'];

    /** Reincidencia: la misma serie tuvo antes la misma falla, ya reparada (y cerrada antes de esta, si tiene cierre). */
    public function scopeRecurrent(Builder $query): Builder
    {
        return $query->whereExists(fn ($prev) => $prev->selectRaw('1')->from('detector_failures as prev')
            ->whereColumn('prev.serial', 'detector_failures.serial')
            ->whereColumn('prev.failure', 'detector_failures.failure')
            ->where('prev.status', self::REPAIRED)
            ->whereColumn('prev.failed_on', '<', 'detector_failures.failed_on')
            ->where(fn ($q) => $q->whereNull('prev.closed_on')->orWhereColumn('prev.closed_on', '<', 'detector_failures.failed_on')));
    }
}
