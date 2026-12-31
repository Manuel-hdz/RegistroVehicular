<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Datos de nómina del trabajador. El sueldo diario y la cuenta están en su expediente (Personnel). */
class PayrollProfile extends Model
{
    public const FREQUENCIES = ['semanal' => 'Semanal', 'quincenal' => 'Quincenal', 'mensual' => 'Mensual'];

    /** Reparto del neto. Solo decide por dónde se paga: impuestos y cuotas se calculan siempre sobre el sueldo completo. */
    public const PAYMENT_MODES = [
        'neto' => 'Neto pactado: una parte al banco y el resto en efectivo',
        'banco' => 'Todo al banco',
        'efectivo' => 'Todo en efectivo',
        'porcentaje' => '% en efectivo',
        'monto_efectivo' => 'Cantidad fija en efectivo',
        'monto_banco' => 'Cantidad fija al banco',
    ];

    public const MODES_WITH_VALUE = ['neto', 'porcentaje', 'monto_efectivo', 'monto_banco'];

    public const INFONAVIT_TYPES = ['porcentaje' => '% del SBC', 'cuota_fija' => 'Cuota fija mensual ($)'];

    protected $attributes = ['included' => true, 'frequency' => 'semanal', 'payment_mode' => 'banco'];

    protected $fillable = ['personnel_id', 'included', 'frequency', 'payment_mode', 'payment_value', 'agreed_net', 'registered_sbc', 'infonavit_type', 'infonavit_value', 'alimony_percent'];

    protected $casts = ['included' => 'boolean', 'payment_value' => 'float', 'agreed_net' => 'float', 'registered_sbc' => 'float', 'infonavit_value' => 'float', 'alimony_percent' => 'float'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function getPaymentLabelAttribute(): string
    {
        return match ($this->payment_mode) {
            'neto' => 'Neto $'.number_format((float) $this->agreed_net, 2).': $'.number_format((float) $this->payment_value, 2).' al banco, $'.number_format((float) $this->agreed_net - (float) $this->payment_value, 2).' en efectivo',
            'porcentaje' => rtrim(rtrim(number_format((float) $this->payment_value, 2), '0'), '.').'% en efectivo',
            'monto_efectivo' => '$'.number_format((float) $this->payment_value, 2).' en efectivo, resto al banco',
            'monto_banco' => '$'.number_format((float) $this->payment_value, 2).' al banco, resto en efectivo',
            default => self::PAYMENT_MODES[$this->payment_mode],
        };
    }
}
