<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'cost_center_id',
        'purchase_order_id',
        'registered_by_user_id',
        'registered_by_username',
        'entry_key',
        'entry_type',
        'entry_date',
        'invoice_path',
        'invoice_number',
        'warehouse_transfer_id',
        'inventory_count_id',
        'notes',
    ];

    public const TYPE_RETURN = 'Devolución';

    protected $casts = [
        'entry_date' => 'datetime',
    ];

    public function materials(): HasMany
    {
        return $this->hasMany(WarehouseEntryMaterial::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }
}
