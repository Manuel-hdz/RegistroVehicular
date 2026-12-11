<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Componente mayor con número de serie; sus horas se suman de los equipos donde ha estado montado. */
class Component extends Model
{
    public const KINDS = [
        'motor' => 'Motor', 'transmision' => 'Transmisión', 'convertidor' => 'Convertidor de par',
        'diferencial_delantero' => 'Diferencial delantero', 'diferencial_trasero' => 'Diferencial trasero',
        'bomba_hidraulica' => 'Bomba hidráulica', 'mando_final' => 'Mando final', 'llanta' => 'Llanta', 'otro' => 'Otro',
    ];

    public const TIRE = 'llanta';

    /** Posiciones de llanta; una sola llanta montada por posición en cada equipo. */
    public const TIRE_POSITIONS = [
        'DI' => 'Delantera izquierda', 'DD' => 'Delantera derecha', 'TI' => 'Trasera izquierda', 'TD' => 'Trasera derecha',
        'TIE' => 'Trasera izq. exterior', 'TII' => 'Trasera izq. interior', 'TDI' => 'Trasera der. interior', 'TDE' => 'Trasera der. exterior',
        'REF' => 'Refacción',
    ];

    public const STATUSES = ['montado' => 'Montado', 'almacen' => 'En almacén', 'reparacion' => 'En reparación', 'baja' => 'Baja'];

    public const REMOVE_REASONS = ['falla' => 'Falla', 'reparacion_mayor' => 'Reparación mayor programada', 'reemplazo' => 'Reemplazo / intercambio',
        'desgaste' => 'Desgaste (llanta)', 'ponchadura' => 'Ponchadura / corte (llanta)', 'rotacion' => 'Rotación (llanta)', 'baja_equipo' => 'Baja del equipo', 'otro' => 'Otro'];

    /** Avisa cuando lleva este porcentaje de su vida útil. */
    public const WARN_SHARE = 0.9;

    protected $fillable = ['kind', 'serial_number', 'make_model', 'initial_hours', 'expected_life_hours', 'cost', 'vehicle_id', 'status', 'notes'];

    protected $casts = ['initial_hours' => 'float', 'expected_life_hours' => 'float', 'cost' => 'float'];

    public function isTire(): bool
    {
        return $this->kind === self::TIRE;
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }

    public function installs(): HasMany { return $this->hasMany(ComponentInstall::class)->orderByDesc('installed_on')->orderByDesc('id'); }

    public function repairs(): HasMany { return $this->hasMany(Repair::class); }

    public function currentInstall(): ?ComponentInstall
    {
        return $this->installs->firstWhere('removed_on', null);
    }

    /**
     * Horas acumuladas: las que traía más lo que avanzó el medidor de cada equipo mientras estuvo montado.
     * $currentReadings: última lectura por vehicle_id, para el montaje vigente.
     */
    public function hours(array $currentReadings): float
    {
        return $this->initial_hours + $this->installs->sum(function (ComponentInstall $install) use ($currentReadings) {
            $end = $install->removed_on ? $install->remove_reading : ($currentReadings[$install->vehicle_id] ?? null);

            return $install->install_reading !== null && $end !== null ? max(0, (float) $end - (float) $install->install_reading) : 0;
        });
    }

    /** vida_cumplida, proxima (≥ 90 %), ok, o null si no tiene vida útil capturada. */
    public function lifeStatus(float $hours): ?string
    {
        if (! $this->expected_life_hours) {
            return null;
        }

        return match (true) {
            $hours >= $this->expected_life_hours => 'vida_cumplida',
            $hours >= $this->expected_life_hours * self::WARN_SHARE => 'proxima',
            default => 'ok',
        };
    }

    public function label(): string
    {
        $position = $this->isTire() ? $this->currentInstall()?->position : null;

        return (self::KINDS[$this->kind] ?? $this->kind).' '.$this->serial_number.($position ? ' ('.$position.')' : '');
    }
}
