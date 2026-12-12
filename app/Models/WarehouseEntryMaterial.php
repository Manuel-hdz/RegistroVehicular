<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseEntryMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_entry_id', 'part_id', 'purchase_order_item_id', 'warehouse_location_id', 'quantity', 'duplicate_authorized_by',
        'unit_cost', 'currency', 'returned_exit_id',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:4',
        'remaining_quantity' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(fn (WarehouseEntryMaterial $layer) => \App\Services\WarehouseCosting::fillLayerDefaults($layer));
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(WarehouseEntry::class, 'warehouse_entry_id');
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }
}
