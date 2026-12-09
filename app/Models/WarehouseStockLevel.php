<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mínimo y máximo de un material en un almacén. */
class WarehouseStockLevel extends Model
{
    protected $fillable = ['cost_center_id', 'part_id', 'min_quantity', 'max_quantity'];

    protected $casts = [
        'min_quantity' => 'decimal:2',
        'max_quantity' => 'decimal:2',
    ];

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }
}
