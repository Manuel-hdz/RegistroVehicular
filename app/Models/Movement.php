<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class Movement extends Model
{
    use HasFactory;

    /** Horas fuera a partir de las cuales una salida abierta se marca como fuera de tiempo. */
    public const OVERDUE_HOURS = 12;

    /** Horario normal de salidas [desde, hasta); fuera de él hay que anotar quién autorizó. */
    public const WORK_HOURS = [6, 19];

    public static function isOffHours(\DateTimeInterface $at): bool
    {
        $hour = (int) $at->format('G');

        return $hour < self::WORK_HOURS[0] || $hour >= self::WORK_HOURS[1];
    }

    /** Revisión rápida al salir y al regresar: se guarda solo lo que se marcó como mal. */
    public const INSPECTION_ITEMS = [
        'golpe' => 'Golpe o rayón', 'llantas' => 'Llanta dañada o baja', 'luces' => 'Luces o direccionales fallando',
        'cristales' => 'Cristal o espejo roto', 'testigos' => 'Testigo encendido en el tablero', 'herramienta' => 'Falta gato, llave o refacción',
        'limpieza' => 'Unidad sucia',
    ];

    /** Lo que regresó mal y no estaba marcado al salir: daño o faltante durante el viaje. */
    public function newIssues(): array
    {
        return array_values(array_diff($this->issues_in ?? [], $this->issues_out ?? []));
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->departed_at?->lte(now()->subHours(self::OVERDUE_HOURS));
    }

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'guard_out_id',
        'guard_in_id',
        'odometer_out',
        'fuel_out',
        'departed_at',
        'destination',
        'purpose',
        'authorized_by',
        'notes_out',
        'odometer_in',
        'fuel_in',
        'arrived_at',
        'notes_in',
        'status',
        'issues_out',
        'photo_out_path',
        'issues_in',
        'photo_in_path',
        'repair_id',
    ];

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    protected $casts = [
        'departed_at' => 'datetime',
        'issues_out' => 'array',
        'issues_in' => 'array',
        'arrived_at' => 'datetime',
        'odometer_out' => 'integer',
        'odometer_in' => 'integer',
        'fuel_out' => 'integer',
        'fuel_in' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function guardOut(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_out_id');
    }

    public function guardIn(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_in_id');
    }
}
