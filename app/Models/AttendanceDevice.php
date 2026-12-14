<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Dispositivo autorizado para el checador web. Se activa abriendo un enlace de un solo uso en el dispositivo;
 * eso guarda una clave en una cookie. En la base solo queda el sha256 de cada clave.
 */
class AttendanceDevice extends Model
{
    public const COOKIE = 'checador_dispositivo';

    public const ACTIVATION_HOURS = 24;

    protected $fillable = ['name', 'created_by'];

    protected $casts = [
        'activation_expires_at' => 'datetime',
        'activated_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function punches(): HasMany
    {
        return $this->hasMany(AttendancePunch::class);
    }

    /** Genera un enlace de activación nuevo y devuelve su clave (solo se muestra una vez). */
    public function newActivationToken(): string
    {
        $token = Str::random(48);
        $this->forceFill([
            'activation_hash' => hash('sha256', $token),
            'activation_expires_at' => now()->addHours(self::ACTIVATION_HOURS),
        ])->save();

        return $token;
    }

    /** Usa el enlace de activación: deja una clave nueva para la cookie y anula la anterior. */
    public function activate(): string
    {
        $secret = Str::random(64);
        $this->forceFill([
            'device_hash' => hash('sha256', $secret),
            'activation_hash' => null,
            'activation_expires_at' => null,
            'activated_at' => now(),
        ])->save();

        return $secret;
    }

    /** Revoca el dispositivo: su cookie deja de servir y el enlace pendiente se anula. */
    public function revoke(): void
    {
        $this->forceFill(['device_hash' => null, 'activation_hash' => null, 'activation_expires_at' => null])->save();
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->device_hash) {
            return 'Activo';
        }

        return $this->activation_expires_at?->isFuture() ? 'Esperando activación' : 'Revocado';
    }

    public static function findByActivationToken(string $token): ?self
    {
        return self::where('activation_hash', hash('sha256', $token))
            ->where('activation_expires_at', '>', now())
            ->first();
    }

    public static function findBySecret(?string $secret): ?self
    {
        if (! $secret) {
            return null;
        }

        return self::where('device_hash', hash('sha256', $secret))->first();
    }
}
