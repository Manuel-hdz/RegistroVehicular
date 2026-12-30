<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Valores de la nómina desde una fecha: UMA, salario mínimo, subsidio y políticas de la empresa. */
class PayrollParameter extends Model
{
    protected $fillable = ['effective_on', 'uma', 'minimum_wage', 'subsidy_percent', 'subsidy_limit', 'risk_premium', 'state_tax_percent',
        'vacation_bonus_percent', 'aguinaldo_days', 'seventh_day', 'overtime_day_hours'];

    protected $casts = ['effective_on' => 'date', 'uma' => 'float', 'minimum_wage' => 'float', 'subsidy_percent' => 'float', 'subsidy_limit' => 'float',
        'risk_premium' => 'float', 'state_tax_percent' => 'float', 'vacation_bonus_percent' => 'float', 'aguinaldo_days' => 'float',
        'seventh_day' => 'boolean', 'overtime_day_hours' => 'float'];

    public static function for(Carbon $date): self
    {
        return self::whereDate('effective_on', '<=', $date->toDateString())->orderByDesc('effective_on')->first()
            ?? self::orderBy('effective_on')->firstOrFail();
    }

    /** Lo que falta actualizar para pagar en esa fecha: salario mínimo en enero, UMA y subsidio en febrero. */
    public function staleReason(Carbon $payOn): ?string
    {
        return match (true) {
            $this->effective_on->year < $payOn->year && $payOn->month === 1 => "Faltan los valores de {$payOn->year} (salario mínimo y subsidio).",
            $payOn->month > 1 && $this->effective_on->lt(Carbon::create($payOn->year, 2, 1)) => "Falta capturar la UMA y el subsidio vigentes desde el 1 de febrero de {$payOn->year}.",
            ! isset(config('nomina.isr')[$payOn->year]) => "El sistema aún no tiene la tarifa de ISR de {$payOn->year}; se usa la última disponible.",
            default => null,
        };
    }
}
