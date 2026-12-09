<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Conteo de inventario físico de un almacén; al aplicarse genera entradas y salidas de ajuste. */
class InventoryCount extends Model
{
    public const STATUS_COUNTING = 'counting';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_COUNTING => 'En conteo',
        self::STATUS_APPLIED => 'Aplicado',
        self::STATUS_CANCELLED => 'Cancelado',
    ];

    public const ADJUSTMENT = 'Ajuste de inventario';

    protected $fillable = [
        'folio', 'cost_center_id', 'status', 'description', 'category', 'started_by_user_id',
        'applied_by_user_id', 'applied_at', 'notes',
    ];

    protected $casts = ['applied_at' => 'datetime'];

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InventoryCountLine::class);
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by_user_id');
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by_user_id');
    }

    public function isCounting(): bool
    {
        return $this->status === self::STATUS_COUNTING;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function nextFolio(): string
    {
        $prefix = 'INV-'.now()->format('my').'-';
        $last = static::where('folio', 'like', $prefix.'%')->lockForUpdate()->max('folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, -3) + 1), 3, '0', STR_PAD_LEFT);
    }
}
