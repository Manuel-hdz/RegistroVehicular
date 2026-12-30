<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Requisición de personal de una unidad: es la vacante. Se cierra sola al contratar a las personas requeridas. */
class JobVacancy extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'RP';

    public const STATUSES = ['abierta' => 'Abierta', 'cubierta' => 'Cubierta', 'cancelada' => 'Cancelada'];

    protected $fillable = ['folio', 'hr_unit_id', 'job_profile_id', 'area', 'position', 'positions', 'requested_on', 'closed_on', 'status', 'notes', 'user_id'];

    protected $casts = ['requested_on' => 'date', 'closed_on' => 'date', 'positions' => 'integer'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HrUnit::class, 'hr_unit_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'job_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(JobCandidate::class)->orderBy('id');
    }

    public function hires(): HasMany
    {
        return $this->hasMany(JobCandidate::class)->where('status', 'contratado');
    }

    /** Personas que faltan; usa hires_count (withCount) si ya viene cargado. */
    public function getPendingAttribute(): int
    {
        return $this->status === 'cancelada' ? 0 : max(0, $this->positions - (int) ($this->hires_count ?? $this->hires()->count()));
    }

    /** Cierra la vacante con la fecha de la última contratación, o la reabre si deja de estar cubierta. */
    public function syncCoverage(): void
    {
        if ($this->status === 'cancelada') {
            return;
        }
        $covered = $this->hires()->count() >= $this->positions;
        $this->update(['status' => $covered ? 'cubierta' : 'abierta', 'closed_on' => $covered ? $this->hires()->max('status_on') : null]);
    }
}
