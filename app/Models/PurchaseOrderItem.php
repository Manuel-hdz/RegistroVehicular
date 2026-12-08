<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    public const STATUSES = [
        'pending' => 'Por recibir',
        'received' => 'Recibido',
        'cancelled' => 'Cancelado',
    ];

    protected $fillable = [
        'purchase_order_id',
        'requisition_item_id',
        'line_number',
        'description',
        'unit',
        'quantity',
        'unit_price',
        'amount',
        'received_quantity',
        'status',
        'equipment',
        'cost_account',
        'legacy_requisition_line',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:4',
        'amount' => 'decimal:2',
        'received_quantity' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function requisitionItem(): BelongsTo
    {
        return $this->belongsTo(RequisitionItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
