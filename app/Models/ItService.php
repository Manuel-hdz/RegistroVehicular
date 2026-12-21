<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Servicio o solicitud que atiende Sistemas. */
class ItService extends Model
{
    use HasProgressNotes;

    public const COST_CENTERS = ['San Martín', 'Charcas', 'Asientos', 'Matriz', 'Varias unidades', 'Por confirmar'];

    public const SUPPORT = 'Solicitudes de soporte';

    public const INSTALLATIONS = 'Instalaciones';

    public const CATEGORIES = [self::SUPPORT, 'Solicitudes de equipos', 'Fallas de internet', 'Atención de detectores', self::INSTALLATIONS, 'Diseño'];

    public const MODALITIES = ['Remota', 'Presencial', 'Por confirmar', 'No aplica'];

    public const RESOLVED = 'Resuelto';

    public const COMPLETED = self::RESOLVED;

    public const CLOSED = [self::RESOLVED];

    public const STATUSES = ['Pendiente', 'En proceso', 'En espera', self::RESOLVED];

    protected $fillable = ['reported_on', 'cost_center', 'category', 'type', 'asset', 'request', 'modality', 'action', 'status', 'closed_on',
        'responsible', 'evidence', 'user_id'];

    protected $casts = ['reported_on' => 'date', 'closed_on' => 'date'];

    /** Folio del Excel original: REG-001 es el registro 1. */
    public function getFolioAttribute(): string
    {
        return sprintf('REG-%03d', $this->id);
    }

    /** Modalidad cuando no se indica. */
    public static function defaultModality(string $category): string
    {
        return match ($category) {
            self::SUPPORT => 'Por confirmar',
            self::INSTALLATIONS => 'Presencial',
            default => 'No aplica',
        };
    }
}
