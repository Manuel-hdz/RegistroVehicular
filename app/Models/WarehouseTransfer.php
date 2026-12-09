<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Traspaso de material de un almacén (centro de costos) a otro: sale al enviarse y entra al recibirse. */
class WarehouseTransfer extends Model
{
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_RECEIVED_WITH_DIFFERENCE = 'received_with_difference';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_IN_TRANSIT => 'En tránsito',
        self::STATUS_RECEIVED => 'Recibido',
        self::STATUS_RECEIVED_WITH_DIFFERENCE => 'Recibido con diferencia',
        self::STATUS_CANCELLED => 'Cancelado',
    ];

    protected $fillable = [
        'folio', 'origin_cost_center_id', 'destination_cost_center_id', 'status', 'sent_at', 'carried_by', 'notes',
        'sent_by_user_id', 'received_at', 'received_by_user_id', 'receipt_notes', 'warehouse_entry_id',
        'cancelled_by_user_id', 'cancellation_reason',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function origin(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class, 'origin_cost_center_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class, 'destination_cost_center_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WarehouseTransferItem::class);
    }

    public function exits(): HasMany
    {
        return $this->hasMany(WarehouseMaterialExit::class);
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(WarehouseEntry::class, 'warehouse_entry_id');
    }

    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function isInTransit(): bool
    {
        return $this->status === self::STATUS_IN_TRANSIT;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function nextFolio(): string
    {
        $prefix = 'TRA-'.now()->format('my').'-';
        $last = static::where('folio', 'like', $prefix.'%')->lockForUpdate()->max('folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, -4) + 1), 4, '0', STR_PAD_LEFT);
    }
}
