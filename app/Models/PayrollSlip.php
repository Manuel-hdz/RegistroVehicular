<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Recibo de un trabajador en una nómina, con copia de sus datos al calcularla. */
class PayrollSlip extends Model
{
    /** Incidencias que captura RH. */
    public const INPUTS = [
        'absences' => 'Faltas',
        'leave' => 'Permisos sin goce',
        'sick' => 'Incapacidad',
        'vacation' => 'Vacaciones',
        'double_hours' => 'Horas dobles',
        'triple_hours' => 'Horas triples',
        'rest_worked' => 'Descansos o festivos trabajados',
        'sundays' => 'Domingos trabajados',
    ];

    protected $guarded = ['id'];

    protected $casts = ['inputs' => 'array', 'employer_detail' => 'array', 'warnings' => 'array', 'daily_salary' => 'float', 'sbc' => 'float', 'days_paid' => 'float',
        'gross' => 'float', 'taxable' => 'float', 'isr' => 'float', 'subsidy' => 'float', 'imss' => 'float', 'deductions' => 'float', 'net' => 'float',
        'bank_amount' => 'float', 'cash_amount' => 'float', 'employer_cost' => 'float'];

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollSlipLine::class)->orderBy('id');
    }
}
