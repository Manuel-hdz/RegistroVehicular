<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Renglón del recibo. source: auto (cálculo), fijo (PayrollRecurring) o manual (capturado en esta nómina, se guarda en inputs del recibo). */
class PayrollSlipLine extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['quantity' => 'float', 'amount' => 'float', 'taxable' => 'float', 'exempt' => 'float'];

    public function slip(): BelongsTo
    {
        return $this->belongsTo(PayrollSlip::class, 'payroll_slip_id');
    }

    public function concept(): BelongsTo
    {
        return $this->belongsTo(PayrollConcept::class, 'payroll_concept_id');
    }
}
