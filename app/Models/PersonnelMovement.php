<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Alta, baja, reingreso o cambio de puesto de un colaborador. */
class PersonnelMovement extends Model
{
    public const TYPES = [
        'alta' => 'Alta',
        'baja' => 'Baja',
        'reingreso' => 'Reingreso',
        'cambio_puesto' => 'Cambio de puesto',
    ];

    protected $fillable = ['personnel_id', 'type', 'moved_on', 'department', 'position', 'notes', 'source', 'legacy_key', 'user_id'];

    protected $casts = ['moved_on' => 'date'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
