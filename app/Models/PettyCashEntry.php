<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Movimiento de la caja chica de efectivo: ingreso o salida. */
class PettyCashEntry extends Model
{
    protected $fillable = [
        'type', 'entry_date', 'amount', 'origin', 'description', 'purchase_order_id',
        'invoice_number', 'cost_center_id', 'vehicle_id', 'delivered_to', 'created_by_user_id',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function isIncome(): bool
    {
        return $this->type === 'ingreso';
    }

    /** Efectivo en caja: ingresos menos salidas. */
    public static function balance(): float
    {
        return round((float) self::where('type', 'ingreso')->sum('amount') - (float) self::where('type', 'salida')->sum('amount'), 2);
    }
}
