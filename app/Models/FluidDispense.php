<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Despacho de combustible o lubricante a un equipo, en litros. */
class FluidDispense extends Model
{
    /** Sugerencias para el campo producto; se puede escribir otro. */
    public const PRODUCTS = ['DIESEL', 'GASOLINA', 'ACEITE MOTOR 15W40', 'ACEITE HIDRAULICO', 'ACEITE TRANSMISION', 'ANTICONGELANTE', 'GRASA'];

    protected $fillable = ['vehicle_id', 'equipment_code', 'product', 'dispensed_on', 'shift', 'quantity', 'meter_reading', 'unit_cost', 'voucher',
        'responsible', 'notes', 'legacy_id', 'user_id'];

    protected $casts = ['dispensed_on' => 'date', 'quantity' => 'float', 'meter_reading' => 'float', 'unit_cost' => 'float'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cost(): ?float
    {
        return $this->unit_cost !== null ? round($this->unit_cost * $this->quantity, 2) : null;
    }
}
