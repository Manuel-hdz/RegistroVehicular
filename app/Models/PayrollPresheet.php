<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pre-nómina de una unidad en una semana (jueves a miércoles). No guarda sueldos ni importes. */
class PayrollPresheet extends Model
{
    public const STATUSES = ['borrador' => 'En captura', 'enviada' => 'Enviada'];

    protected $attributes = ['status' => 'borrador'];

    protected $fillable = ['hr_unit_id', 'starts_on', 'ends_on', 'status', 'submitted_by', 'submitted_at', 'payroll_run_id', 'applied_at'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'submitted_at' => 'datetime', 'applied_at' => 'datetime'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HrUnit::class, 'hr_unit_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(PayrollPresheetEntry::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isSent(): bool
    {
        return $this->status === 'enviada';
    }
}
