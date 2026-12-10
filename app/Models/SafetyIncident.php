<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Informe de accidente o incidente con sus acciones preventivas y correctivas. */
class SafetyIncident extends Model
{
    public const TYPES = ['accidente' => 'Accidente', 'incidente' => 'Incidente'];

    protected $fillable = ['folio', 'type', 'occurred_at', 'shift', 'area', 'place', 'vehicle_id', 'injured_name', 'injured_position', 'activity',
        'description', 'injury', 'causes', 'notes', 'reported_by', 'user_id'];

    protected $casts = ['occurred_at' => 'datetime'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(SafetyAction::class);
    }

    /** Folio al estilo SISAD: INF + mes y año + consecutivo, p. ej. INF1226001. */
    public static function nextFolio(\DateTimeInterface $date): string
    {
        return static::folioAfter(static::class, 'INF', $date);
    }

    /** @param class-string<Model> $model */
    public static function folioAfter(string $model, string $code, \DateTimeInterface $date): string
    {
        $prefix = $code.$date->format('my');
        $last = $model::where('folio', 'like', $prefix.'%')->orderByDesc('folio')->value('folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 3, '0', STR_PAD_LEFT);
    }
}
