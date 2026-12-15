<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseMaterialExit extends Model
{
    use HasFactory;

    protected $fillable = [
        'cost_center_id',
        'registered_by_user_id',
        'registered_by_username',
        'part_id',
        'quantity',
        'exit_date',
        'source',
        'dispatched_by',
        'carried_by',
        'destination',
        'responsible',
        'invoice_path',
        'status',
        'delivered_at',
        'received_by',
        'receiver_signature_path',
        'receiver_signed_at',
        'voucher_number',
        'exit_folio',
        'department',
        'shift',
        'account',
        'subaccount',
        'equipment',
        'vehicle_id',
        'repair_id',
        'notes',
        'warehouse_transfer_id',
        'inventory_count_id',
        'personnel_id',
    ];

    protected static function booted(): void
    {
        // Costeo PEPS automático: al crear la salida consume capas; al borrarla las regresa.
        static::created(fn (WarehouseMaterialExit $exit) => \App\Services\WarehouseCosting::consume($exit));
        static::deleting(fn (WarehouseMaterialExit $exit) => \App\Services\WarehouseCosting::release($exit));
    }

    public const SHIFTS = ['Primera', 'Segunda', 'Tercera'];

    protected $casts = [
        'quantity' => 'decimal:2',
        'exit_date' => 'datetime',
        'delivered_at' => 'datetime',
        'receiver_signed_at' => 'datetime',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    public function costs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WarehouseExitCost::class);
    }

    /** Partidas de entrada con las que regresó material de esta salida. */
    public function returns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WarehouseEntryMaterial::class, 'returned_exit_id');
    }

    /** Salidas sencillas (un solo material): sin vale múltiple, traspaso ni ajuste de inventario. */
    public function scopeSimple(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->whereNull('exit_folio')->whereNull('warehouse_transfer_id')->whereNull('inventory_count_id');
    }

    /** Trabajador que recibió el material (EPP, herramienta personal). */
    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransfer::class, 'warehouse_transfer_id');
    }

    /** Siguiente folio de vale con varios materiales: SAL-MMAA-NNNN. */
    public static function nextFolio(): string
    {
        $prefix = 'SAL-'.now()->format('my').'-';
        $last = static::where('exit_folio', 'like', $prefix.'%')->lockForUpdate()->max('exit_folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, -4) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }
}
