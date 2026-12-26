<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /** Turnos de vigilancia [inicio, fin] en horas; el de noche termina al día siguiente. */
    public const GUARD_SHIFTS = ['dia' => [6, 18], 'noche' => [18, 6]];

    /** Inicio y fin del turno ('dia' | 'noche') que empieza el día $date. */
    public static function shiftRange(\Illuminate\Support\Carbon $date, string $shift): array
    {
        [$from, $to] = self::GUARD_SHIFTS[$shift];
        $start = $date->copy()->setTime($from, 0);
        $end = $date->copy()->setTime($to, 0);

        return [$start, $end->lte($start) ? $end->addDay() : $end];
    }

    /** Turno en curso a la hora $at: [fecha en que empezó, 'dia' | 'noche']. */
    public static function currentShift(\Illuminate\Support\Carbon $at): array
    {
        $hour = (int) $at->format('G');
        if ($hour >= self::GUARD_SHIFTS['dia'][0] && $hour < self::GUARD_SHIFTS['dia'][1]) {
            return [$at->copy()->startOfDay(), 'dia'];
        }

        return [$hour < self::GUARD_SHIFTS['dia'][0] ? $at->copy()->subDay()->startOfDay() : $at->copy()->startOfDay(), 'noche'];
    }

    /** Minutos de tolerancia entre la hora del movimiento y su captura; después cuenta como capturado tarde. */
    public const LATE_MINUTES = 30;

    /** Cuánto después de la hora real se capturó la salida ('out') o la entrada ('in'); null si fue a tiempo. */
    public function lateCapture(string $side): ?string
    {
        return $side === 'out' ? self::lateness($this->departed_at, $this->out_recorded_at) : self::lateness($this->arrived_at, $this->in_recorded_at);
    }

    /** Tiempo entre la hora real $at y su captura $recorded; null si se capturó dentro de la tolerancia. */
    public static function lateness(?\Illuminate\Support\Carbon $at, ?\Illuminate\Support\Carbon $recorded): ?string
    {
        if (! $at || ! $recorded || $recorded->lte($at->copy()->addMinutes(self::LATE_MINUTES))) {
            return null;
        }
        $minutes = (int) $at->diffInMinutes($recorded);

        return $minutes >= 1440 ? intdiv($minutes, 1440).' d' : ($minutes >= 60 ? intdiv($minutes, 60).' h' : $minutes.' min');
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
        'material_without_pass',
        'odometer_in',
        'fuel_in',
        'arrived_at',
        'notes_in',
        'status',
        'issues_out',
        'issues_in',
        'photo_in_path',
        'repair_id',
        'out_recorded_at',
        'in_recorded_at',
    ];

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MovementPhoto::class)->orderBy('id');
    }

    /** Fotos de un tipo (MovementPhoto::DEPARTURE | PASS), en el orden en que se agregaron. */
    public function photosOf(string $kind): \Illuminate\Support\Collection
    {
        return $this->photos->where('kind', $kind)->values();
    }

    protected $casts = [
        'departed_at' => 'datetime',
        'issues_out' => 'array',
        'issues_in' => 'array',
        'arrived_at' => 'datetime',
        'out_recorded_at' => 'datetime',
        'in_recorded_at' => 'datetime',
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
