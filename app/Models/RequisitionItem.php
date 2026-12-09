<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisitionItem extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pendiente',
        'quoting' => 'Cotizando',
        'in_process' => 'En proceso',
        'in_transit' => 'En tránsito',
        'ordered' => 'Pedido',
        'delivered' => 'Entregada',
        'cancelled' => 'Cancelada',
    ];

    protected $fillable = [
        'requisition_id',
        'line_number',
        'material_name',
        'quantity',
        'unit',
        'application',
        'equipment_vehicle_id',
        'is_ordered',
        'is_in_storage',
        'justification',
        'status',
        'status_changed_on',
        'unit_price',
        'currency',
        'delivered_quantity',
        'comments',
        'part_id',
        'legacy_material_code',
        'legacy_equipment',
        'legacy_cost_account',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'delivered_quantity' => 'decimal:2',
        'unit_price' => 'decimal:4',
        'is_ordered' => 'boolean',
        'is_in_storage' => 'boolean',
        'status_changed_on' => 'date',
    ];

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    public function equipmentVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'equipment_vehicle_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
