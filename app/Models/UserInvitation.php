<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Invitación para registrarse y, cuando la persona llena el formulario, su solicitud de cuenta. */
class UserInvitation extends Model
{
    public const INVITED = 'invitada';

    public const PENDING = 'pendiente';

    public const ACCEPTED = 'aceptada';

    public const REJECTED = 'rechazada';

    public const VALID_DAYS = 15;

    protected $fillable = ['email', 'token', 'status', 'sent_at', 'expires_at', 'name', 'username', 'password', 'department', 'cost_center_id',
        'registered_at', 'rejection_reason', 'resolved_at', 'invited_by', 'resolved_by', 'user_id'];

    protected $hidden = ['password', 'token'];

    protected $casts = ['password' => 'hashed', 'sent_at' => 'datetime', 'expires_at' => 'datetime', 'registered_at' => 'datetime', 'resolved_at' => 'datetime'];

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** Enlace y vigencia nuevos: el enlace anterior deja de servir. */
    public static function freshLink(): array
    {
        return ['token' => Str::random(48), 'expires_at' => now()->addDays(self::VALID_DAYS)];
    }

    public function isOpen(): bool
    {
        return $this->status === self::INVITED && $this->expires_at?->isFuture();
    }

    /** Solicitudes por revisar. Sin la tabla (minutos entre desplegar y migrar) queda en 0 en vez de tirar todas las pantallas. */
    public static function pendingCount(): int
    {
        return rescue(fn () => self::where('status', self::PENDING)->count(), 0, false);
    }
}
