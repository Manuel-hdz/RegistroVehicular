<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** Reporte con avances. El modelo define COMPLETED (estado al completarlo) y CLOSED (estados finales). */
trait HasProgressNotes
{
    public function progressNotes(): HasMany
    {
        return $this->hasMany(SystemsProgressNote::class)->orderByDesc('noted_on')->orderByDesc('id');
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED, true);
    }

    public static function openStatuses(): array
    {
        return array_values(array_diff(self::STATUSES, self::CLOSED));
    }
}
