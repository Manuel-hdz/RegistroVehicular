<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'NOM';

    public const TYPES = ['ordinaria' => 'Ordinaria', 'aguinaldo' => 'Aguinaldo'];

    public const STATUSES = ['borrador' => 'Borrador', 'cerrada' => 'Cerrada', 'pagada' => 'Pagada'];

    protected $attributes = ['type' => 'ordinaria', 'status' => 'borrador'];

    protected $fillable = ['folio', 'type', 'frequency', 'unit', 'starts_on', 'ends_on', 'pay_on', 'status', 'notes', 'created_by', 'closed_by', 'closed_at', 'paid_at'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'pay_on' => 'date', 'closed_at' => 'datetime', 'paid_at' => 'datetime'];

    public function slips(): HasMany
    {
        return $this->hasMany(PayrollSlip::class)->orderBy('name');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'borrador';
    }

    public function getLabelAttribute(): string
    {
        return ($this->type === 'aguinaldo' ? 'Aguinaldo '.$this->ends_on->year
            : PayrollProfile::FREQUENCIES[$this->frequency].' del '.$this->starts_on->format('d/m/Y').' al '.$this->ends_on->format('d/m/Y'))
            .($this->unit ? ' · '.$this->unit : '');
    }

    /** Días que se pagan completos en el periodo. */
    public function periodDays(): int
    {
        return ['semanal' => 7, 'quincenal' => 15, 'mensual' => 30][$this->frequency] ?? 0;
    }
}
