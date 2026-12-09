<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Entrada o salida de almacén registrada en SISAD. Solo consulta: no afecta existencias. */
class LegacyWarehouseMovement extends Model
{
    public const TYPES = ['entrada' => 'Entrada', 'salida' => 'Salida'];

    protected $fillable = [
        'type', 'folio', 'moved_on', 'material_code', 'part_id', 'material_name', 'unit', 'quantity',
        'unit_cost', 'total_cost', 'currency', 'counterpart', 'destination', 'department', 'document',
        'related_folio', 'equipment',
    ];

    protected $casts = [
        'moved_on' => 'date',
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
    ];

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
