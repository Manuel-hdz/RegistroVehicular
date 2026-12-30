<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bono o descuento que se repite cada nómina; con total (préstamo) se detiene al cubrirlo. */
class PayrollRecurring extends Model
{
    protected $fillable = ['personnel_id', 'payroll_concept_id', 'amount', 'total', 'starts_on', 'ends_on', 'notes', 'active'];

    protected $casts = ['amount' => 'float', 'total' => 'float', 'starts_on' => 'date', 'ends_on' => 'date', 'active' => 'boolean'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function concept(): BelongsTo
    {
        return $this->belongsTo(PayrollConcept::class, 'payroll_concept_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollSlipLine::class);
    }
}
