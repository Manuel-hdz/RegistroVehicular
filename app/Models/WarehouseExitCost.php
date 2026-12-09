<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Parte del costo de una salida: cuánto tomó de qué capa (entrada) y a qué costo. */
class WarehouseExitCost extends Model
{
    protected $fillable = ['warehouse_material_exit_id', 'warehouse_entry_material_id', 'quantity', 'unit_cost', 'currency'];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:4',
    ];

    public function exit(): BelongsTo
    {
        return $this->belongsTo(WarehouseMaterialExit::class, 'warehouse_material_exit_id');
    }

    public function layer(): BelongsTo
    {
        return $this->belongsTo(WarehouseEntryMaterial::class, 'warehouse_entry_material_id');
    }
}
