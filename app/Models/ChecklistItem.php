<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Punto a revisar en el checklist diario; sin familia aplica a todos los equipos. */
class ChecklistItem extends Model
{
    protected $fillable = ['name', 'family', 'critical', 'position', 'active'];

    protected $casts = ['critical' => 'boolean', 'active' => 'boolean'];

    /** Puntos activos que le tocan al equipo: los generales y los de su familia. */
    public static function forVehicle(Vehicle $vehicle): Collection
    {
        $family = mb_strtoupper(trim((string) $vehicle->family));

        return self::where('active', true)->orderBy('position')->orderBy('id')->get()
            ->filter(fn (self $item) => $item->family === null || mb_strtoupper(trim($item->family)) === $family)->values();
    }
}
