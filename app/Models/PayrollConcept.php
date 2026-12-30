<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Percepción o deducción que captura RH. Sueldo, horas extra, ISR, IMSS, etc. los pone el cálculo. */
class PayrollConcept extends Model
{
    public const KINDS = ['percepcion' => 'Percepción', 'deduccion' => 'Deducción'];

    protected $fillable = ['name', 'kind', 'sat_code', 'taxable', 'integrates', 'active'];

    protected $casts = ['taxable' => 'boolean', 'integrates' => 'boolean', 'active' => 'boolean'];
}
