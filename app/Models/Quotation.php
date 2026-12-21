<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cotización de un proveedor para una requisición; una por proveedor. */
class Quotation extends Model
{
    protected $fillable = ['requisition_id', 'supplier_id', 'quoted_on', 'valid_until', 'currency', 'exchange_rate', 'delivery_days', 'payment_terms', 'notes', 'file_path', 'user_id'];

    protected $casts = ['quoted_on' => 'date', 'valid_until' => 'date', 'exchange_rate' => 'float'];

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function isExpired(): bool
    {
        return $this->valid_until?->lt(today()) === true;
    }

    /** Precio unitario en pesos de un material, o null si no lo cotizó. */
    public function priceInPesos(int $requisitionItemId): ?float
    {
        $item = $this->items->firstWhere('requisition_item_id', $requisitionItemId);

        return $item ? $item->unit_price * $this->exchange_rate : null;
    }
}
