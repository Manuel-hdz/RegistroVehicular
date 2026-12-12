<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Anomalía detectada en un recorrido; queda abierta hasta que se corrige. */
class SafetyFinding extends Model
{
    protected $fillable = ['safety_inspection_id', 'area', 'place', 'finding', 'photo_path', 'responsible', 'due_on', 'correction', 'correction_photo_path', 'closed_on', 'legacy_id'];

    protected $casts = ['closed_on' => 'date', 'due_on' => 'date'];

    private const PHOTOS = ['photo_path', 'correction_photo_path'];

    protected static function booted(): void
    {
        // Al reemplazar una foto o quitar la anomalía se borra el archivo, solo si el cambio quedó guardado.
        $remove = fn (array $paths) => DB::afterCommit(fn () => Storage::disk('local')->delete(array_filter($paths)));
        static::updated(fn (SafetyFinding $finding) => $remove(array_map(fn ($column) => $finding->wasChanged($column) ? $finding->getOriginal($column) : null, self::PHOTOS)));
        static::deleted(fn (SafetyFinding $finding) => $remove($finding->only(self::PHOTOS)));
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(SafetyInspection::class, 'safety_inspection_id');
    }
}
