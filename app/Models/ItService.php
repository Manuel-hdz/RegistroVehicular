<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /** Las categorías como las entiende quien levanta un ticket. */
    public const TICKET_CATEGORIES = [
        self::SUPPORT => 'Algo no funciona (computadora, impresora, programa, contraseña)',
        'Fallas de internet' => 'No hay internet o está lento',
        'Solicitudes de equipos' => 'Pedir equipo, accesorio o tóner',
        'Atención de detectores' => 'Falla de un detector',
        self::INSTALLATIONS => 'Instalar o mover algo',
        'Diseño' => 'Un diseño',
    ];

    public const TICKET_CENTERS = ['San Martín', 'Charcas', 'Asientos', 'Matriz'];

    protected $fillable = ['reported_on', 'cost_center', 'category', 'type', 'asset', 'request', 'description', 'modality', 'action', 'status', 'closed_on',
        'responsible', 'evidence', 'user_id', 'requester_id', 'urgent', 'attachment_path', 'attachment_name', 'it_unread', 'requester_unread'];

    protected $casts = ['reported_on' => 'date', 'closed_on' => 'date', 'urgent' => 'boolean', 'it_unread' => 'boolean', 'requester_unread' => 'boolean'];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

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
